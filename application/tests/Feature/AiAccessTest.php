<?php

namespace Tests\Feature;

use App\Models\AiApproval;
use App\Models\AiGrant;
use App\Models\Client;
use App\Models\MaintenanceRecord;
use App\Models\User;
use App\Models\Website;
use App\Models\Workspace;
use App\Services\AiAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AiAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Workspace $w;

    private Website $site;

    private MaintenanceRecord $task;

    protected function setUp(): void
    {
        parent::setUp();
        config(['site-manager.local_mcp' => true]);
        $this->owner = User::factory()->create();
        $this->w = Workspace::create(['name' => 'Agency']);
        $this->w->members()->attach($this->owner, ['role' => 'owner']);
        $this->site = Website::create(['workspace_id' => $this->w->id, 'name' => 'Test site', 'url' => 'https://example.test', 'platform' => 'wordpress', 'status' => 'active']);
        $this->task = MaintenanceRecord::create(['workspace_id' => $this->w->id, 'website_id' => $this->site->id, 'kind' => 'tasks', 'title' => 'Review logs', 'status' => 'open']);
        $this->actingAs($this->owner)->withSession(['workspace_id' => $this->w->id]);
    }

    private function grant(bool $write): AiGrant
    {
        return AiGrant::create(['workspace_id' => $this->w->id, 'website_id' => $this->site->id, 'user_id' => $this->owner->id, 'name' => 'Test', 'token_hash' => hash('sha256', str_repeat('a', 64)), 'can_write' => $write, 'expires_at' => now()->addHour()]);
    }

    private function rpc(string $method, array $params = [], ?string $token = null): TestResponse
    {
        return $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params ?: new \stdClass], ['Accept' => 'application/json, text/event-stream', 'MCP-Protocol-Version' => '2025-11-25', ...($token === null ? [] : ['Authorization' => 'Bearer '.$token])]);
    }

    public function test_sdk_http_requires_a_bound_grant_and_discovery_works(): void
    {
        $this->rpc('tools/list')->assertUnauthorized();
        $g = $this->grant(false);
        $token = str_repeat('a', 64);
        $this->rpc('initialize', ['protocolVersion' => '2025-11-25', 'capabilities' => new \stdClass, 'clientInfo' => ['name' => 'Test', 'version' => '1']], $token)->assertOk()->assertJsonPath('result.serverInfo.name', 'JH Site Manager');
        $this->rpc('tools/list', [], $token)->assertOk()->assertJsonPath('result.tools.0.name', 'get_website_overview');
        $response = $this->rpc('tools/call', ['name' => 'get_website_overview', 'arguments' => new \stdClass], $token)->assertOk();
        $text = $response->json('result.content.0.text');
        $this->assertIsString($text);
        $this->assertSame($this->site->id, json_decode($text, true)['website']['id']);
        $g->update(['revoked_at' => now()]);
        $this->rpc('tools/list', [], $token)->assertForbidden();
    }

    public function test_approval_exact_task_and_once_only(): void
    {
        $g = $this->grant(true);
        $this->post('/modules/mcp-connections/'.$g->id.'/approve', ['expected_workspace_id' => $this->w->id, 'task_id' => $this->task->id, 'authorized' => true])->assertRedirect();
        $a = AiApproval::firstOrFail();
        $payload = ['expected_workspace_id' => $this->w->id, 'grant_id' => $g->id, 'tool' => 'complete', 'task_id' => $this->task->id, 'approval_id' => $a->id];
        $this->postJson('/modules/mcp-playground', [...$payload, 'task_id' => $this->task->id + 1])->assertForbidden();
        $this->postJson('/modules/mcp-playground', $payload)->assertOk();
        $this->assertSame('completed', $this->task->fresh()->status);
        $this->assertNotNull($a->fresh()->consumed_at);
        $this->postJson('/modules/mcp-playground', $payload)->assertForbidden();
        $this->assertDatabaseCount('workspace_audits', 2);
    }

    public function test_readonly_and_membership_revocation_and_expiry(): void
    {
        $g = $this->grant(false);
        $this->post('/modules/mcp-connections/'.$g->id.'/approve', ['expected_workspace_id' => $this->w->id, 'task_id' => $this->task->id, 'authorized' => true])->assertForbidden();
        $this->w->members()->detach($this->owner);
        $this->rpc('tools/list', [], str_repeat('a', 64))->assertForbidden();
    }

    public function test_workspace_scope_includes_future_sites_but_not_other_workspaces_or_archived_sites(): void
    {
        $g = $this->grant(true);
        $g->update(['site_scope' => 'all', 'website_id' => null]);
        $other = Workspace::create(['name' => 'Other agency']);
        $other->members()->attach($this->owner, ['role' => 'owner']);
        $foreign = Website::create(['workspace_id' => $other->id, 'name' => 'Foreign', 'url' => 'https://foreign.test', 'platform' => 'wordpress', 'status' => 'active']);
        $future = Website::create(['workspace_id' => $this->w->id, 'name' => 'Future site', 'url' => 'https://future.test', 'platform' => 'wordpress', 'status' => 'active']);
        $paused = Website::create(['workspace_id' => $this->w->id, 'name' => 'Paused site', 'url' => 'https://paused.test', 'platform' => 'wordpress', 'status' => 'paused']);
        $task = MaintenanceRecord::create(['workspace_id' => $this->w->id, 'website_id' => $future->id, 'kind' => 'tasks', 'title' => 'Future task', 'status' => 'open']);
        $foreignTask = MaintenanceRecord::create(['workspace_id' => $other->id, 'website_id' => $foreign->id, 'kind' => 'tasks', 'title' => 'Foreign task', 'status' => 'open']);
        $access = app(AiAccess::class);
        $this->assertSame([$this->site->id, $future->id], $access->sites($g)->orderBy('id')->pluck('id')->all());
        $this->assertSame(2, $access->summary($g)['active_websites']);
        $this->assertSame([$this->task->id, $task->id], array_column($access->tasks($g)['tasks'], 'id'));
        $token = str_repeat('a', 64);
        $r = $this->rpc('tools/call', ['name' => 'list_websites', 'arguments' => ['limit' => 1]], $token)->assertOk();
        $res = json_decode($r->json('result.content.0.text'), true);
        $this->assertSame($this->site->id, $res['next_after_id']);
        $r = $this->rpc('tools/call', ['name' => 'list_websites', 'arguments' => ['after_id' => $res['next_after_id']]], $token)->assertOk();
        $this->assertSame([$future->id], array_column(json_decode($r->json('result.content.0.text'), true)['websites'], 'id'));
        $this->postJson('/modules/mcp-playground', ['expected_workspace_id' => $this->w->id, 'grant_id' => $g->id, 'tool' => 'overview', 'website_id' => $foreign->id])->assertForbidden();
        $this->postJson('/modules/mcp-playground', ['expected_workspace_id' => $this->w->id, 'grant_id' => $g->id, 'tool' => 'overview', 'website_id' => $paused->id])->assertForbidden();
        $this->post('/modules/mcp-connections/'.$g->id.'/approve', ['expected_workspace_id' => $this->w->id, 'task_id' => $foreignTask->id, 'authorized' => true])->assertNotFound();
        $this->post('/modules/mcp-connections/'.$g->id.'/approve', ['expected_workspace_id' => $this->w->id, 'task_id' => $task->id, 'authorized' => true])->assertRedirect();
        $a = AiApproval::firstOrFail();
        $this->postJson('/modules/mcp-playground', ['expected_workspace_id' => $this->w->id, 'grant_id' => $g->id, 'tool' => 'complete', 'task_id' => $task->id, 'approval_id' => $a->id])->assertOk();
        $this->assertSame('completed', $task->fresh()->status);
        $this->assertSame('open', $foreignTask->fresh()->status);
        $future->update(['status' => 'paused']);
        $this->assertSame([$this->site->id], $access->sites($g)->pluck('id')->all());
    }

    public function test_selected_grants_validate_ids_and_filter_clients_tasks_and_approvals(): void
    {
        $other = Workspace::create(['name' => 'Other']);
        $foreign = Website::create(['workspace_id' => $other->id, 'name' => 'Foreign', 'url' => 'https://foreign.test', 'platform' => 'wordpress', 'status' => 'active']);
        $client = Client::create(['workspace_id' => $this->w->id, 'name' => 'Allowed', 'status' => 'active']);
        $hidden = Client::create(['workspace_id' => $this->w->id, 'name' => 'Hidden', 'status' => 'active']);
        $this->site->update(['client_id' => $client->id]);
        $second = Website::create(['workspace_id' => $this->w->id, 'client_id' => $hidden->id, 'name' => 'Other site', 'url' => 'https://other.test', 'platform' => 'wordpress', 'status' => 'active']);
        $task = MaintenanceRecord::create(['workspace_id' => $this->w->id, 'website_id' => $second->id, 'kind' => 'tasks', 'title' => 'Other task', 'status' => 'open']);
        $payload = ['expected_workspace_id' => $this->w->id, 'name' => 'Selected', 'site_scope' => 'selected', 'selected_website_ids' => [$this->site->id, $foreign->id], 'can_write' => true, 'mode' => 'local', 'authorized' => true];
        $this->post('/modules/mcp-connections', $payload)->assertForbidden();
        $this->post('/modules/mcp-connections', [...$payload, 'selected_website_ids' => [$this->site->id]])->assertRedirect();
        $g = AiGrant::firstOrFail();
        $this->assertSame('selected', $g->site_scope);
        $this->assertNull($g->website_id);
        $access = app(AiAccess::class);
        $this->assertSame([$client->id], array_column($access->listClients($g)['clients'], 'id'));
        $this->assertSame([$this->task->id], array_column($access->tasks($g)['tasks'], 'id'));
        $this->post('/modules/mcp-connections/'.$g->id.'/approve', ['expected_workspace_id' => $this->w->id, 'task_id' => $task->id, 'authorized' => true])->assertNotFound();
        $this->postJson('/modules/mcp-playground', ['expected_workspace_id' => $this->w->id, 'grant_id' => $g->id, 'tool' => 'overview', 'website_id' => $second->id])->assertForbidden();
        $this->site->update(['status' => 'paused']);
        $this->assertSame([], $access->websites($g)['websites']);
    }

    public function test_all_grant_can_be_created_without_any_website_and_legacy_single_stays_single(): void
    {
        $legacy = $this->grant(false);
        $future = Website::create(['workspace_id' => $this->w->id, 'name' => 'Future', 'url' => 'https://future.test', 'platform' => 'wordpress', 'status' => 'active']);
        $access = app(AiAccess::class);
        $this->assertSame([$this->site->id], $access->sites($legacy)->pluck('id')->all());
        $this->site->update(['status' => 'paused']);
        $future->update(['status' => 'paused']);
        $this->post('/modules/mcp-connections', ['expected_workspace_id' => $this->w->id, 'name' => 'All', 'site_scope' => 'all', 'can_write' => false, 'mode' => 'local', 'authorized' => true])->assertRedirect();
        $g = AiGrant::where('name', 'All')->firstOrFail();
        $this->assertSame(0, $access->summary($g)['active_websites']);
        $future->update(['status' => 'active']);
        $this->assertSame([$future->id], $access->sites($g)->pluck('id')->all());
    }

    public function test_local_oauth_metadata_and_registration_of_exact_client(): void
    {
        $this->getJson('/.well-known/oauth-protected-resource/mcp')->assertOk()->assertJsonPath('resource', url('/mcp'));
        $this->post('/modules/mcp-connections', ['expected_workspace_id' => $this->w->id, 'name' => 'Test OAuth', 'website_id' => $this->site->id, 'can_write' => false, 'mode' => 'oauth', 'redirect_uri' => 'http://127.0.0.1:3333/callback', 'authorized' => true])->assertRedirect();
        $g = AiGrant::firstOrFail();
        $this->assertNotNull($g->oauth_client_id);
        $this->assertDatabaseHas('oauth_clients', ['id' => $g->oauth_client_id]);
    }

    public function test_local_oauth_pkce_consent_and_token_exchange(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        $this->assertNotFalse($key);
        openssl_pkey_export($key, $private);
        $public = openssl_pkey_get_details($key);
        config(['passport.private_key' => $private, 'passport.public_key' => $public['key']]);
        $this->post('/modules/mcp-connections', ['expected_workspace_id' => $this->w->id, 'name' => 'PKCE', 'website_id' => $this->site->id, 'can_write' => false, 'mode' => 'oauth', 'redirect_uri' => 'http://127.0.0.1:3333/callback', 'authorized' => true])->assertRedirect();
        $g = AiGrant::firstOrFail();
        $verifier = str_repeat('a', 64);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $params = ['client_id' => $g->oauth_client_id, 'redirect_uri' => 'http://127.0.0.1:3333/callback', 'response_type' => 'code', 'scope' => 'mcp:use', 'state' => 'local-state', 'code_challenge' => $challenge, 'code_challenge_method' => 'S256'];
        $this->get('/oauth/authorize?'.http_build_query($params))->assertOk();
        $authToken = session('authToken');
        $this->assertIsString($authToken);
        $response = $this->post('/oauth/authorize', ['auth_token' => $authToken])->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertSame('local-state', $query['state']);
        $data = ['grant_type' => 'authorization_code', 'client_id' => $g->oauth_client_id, 'redirect_uri' => $params['redirect_uri'], 'code' => $query['code'], 'code_verifier' => $verifier];
        $token = $this->postJson('/oauth/token', $data)->assertOk()->json('access_token');
        $this->assertIsString($token);
        $this->rpc('tools/list', [], $token)->assertOk()->assertJsonPath('result.tools.0.name', 'get_website_overview');
        $g->update(['revoked_at' => now()]);
        $this->rpc('tools/list', [], $token)->assertForbidden();
    }

    public function test_remote_oauth_binds_resource_and_rejects_unbound_tokens(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        $this->assertNotFalse($key);
        openssl_pkey_export($key, $private);
        $public = openssl_pkey_get_details($key);
        $base = 'https://manager.test';
        $resource = $base.'/mcp';
        config(['passport.private_key' => $private, 'passport.public_key' => $public['key'], 'site-manager.remote_mcp' => true, 'site-manager.mcp_origin' => $base, 'app.url' => $base]);
        $this->withServerVariables(['HTTPS' => 'on', 'SERVER_PORT' => 443, 'HTTP_HOST' => 'manager.test']);
        $redirect = 'https://claude.ai/api/mcp/auth_callback';
        $this->post($base.'/modules/mcp-connections', ['expected_workspace_id' => $this->w->id, 'name' => 'Remote OAuth', 'site_scope' => 'all', 'can_write' => false, 'mode' => 'oauth', 'redirect_uri' => $redirect, 'authorized' => true])->assertRedirect();
        $g = AiGrant::firstOrFail();
        $this->assertSame($resource, $g->resource);
        $this->assertSame('all', $g->site_scope);
        $verifier = str_repeat('b', 64);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $params = ['client_id' => $g->oauth_client_id, 'redirect_uri' => $redirect, 'response_type' => 'code', 'scope' => 'mcp:use', 'state' => 'remote-state', 'code_challenge' => $challenge, 'code_challenge_method' => 'S256', 'resource' => $resource];
        $this->get($base.'/oauth/authorize?'.http_build_query([...$params, 'resource' => 'https://foreign.test/mcp']))->assertStatus(400);
        $this->get($base.'/oauth/authorize?'.http_build_query($params))->assertOk();
        $response = $this->post($base.'/oauth/authorize', ['auth_token' => session('authToken')])->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $d = ['grant_type' => 'authorization_code', 'client_id' => $g->oauth_client_id, 'redirect_uri' => $redirect, 'code' => $query['code'], 'code_verifier' => $verifier, 'resource' => $resource];
        $this->postJson($base.'/oauth/token', [...$d, 'resource' => 'https://foreign.test/mcp'])->assertStatus(400);
        $issued = $this->postJson($base.'/oauth/token', $d)->assertOk();
        $token = $issued->json('access_token');
        $this->assertDatabaseHas('mcp_token_resources', ['ai_grant_id' => $g->id, 'resource' => $resource]);
        $rpc = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list', 'params' => new \stdClass];
        $headers = ['Accept' => 'application/json, text/event-stream', 'MCP-Protocol-Version' => '2025-11-25', 'Authorization' => 'Bearer '.$token];
        $this->postJson($base.'/mcp', $rpc, $headers)->assertOk();
        $this->postJson($base.'/oauth/token', $d)->assertStatus(400);
        $refresh = ['grant_type' => 'refresh_token', 'client_id' => $g->oauth_client_id, 'refresh_token' => $issued->json('refresh_token'), 'resource' => $resource];
        $this->postJson($base.'/oauth/token', [...$refresh, 'resource' => 'https://foreign.test/mcp'])->assertStatus(400);
        $next = $this->postJson($base.'/oauth/token', $refresh)->assertOk()->json('access_token');
        $this->assertDatabaseCount('mcp_token_resources', 2);
        auth()->forgetGuards();
        $this->postJson($base.'/mcp', $rpc, [...$headers, 'Authorization' => 'Bearer '.$next])->assertOk();
        DB::table('mcp_token_resources')->delete();
        auth()->forgetGuards();
        $this->postJson($base.'/mcp', $rpc, [...$headers, 'Authorization' => 'Bearer '.$next])->assertUnauthorized();
    }
}
