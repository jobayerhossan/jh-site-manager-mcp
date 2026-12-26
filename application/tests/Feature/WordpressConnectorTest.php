<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use App\Models\WordpressConnection;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WordpressConnectorTest extends TestCase
{
    use RefreshDatabase;

    public function test_pairing_sync_replay_and_revocation(): void
    {
        $u = User::factory()->create();
        $w = Workspace::create(['name' => 'Agency']);
        $w->members()->attach($u, ['role' => 'owner']);
        $s = Website::create(['workspace_id' => $w->id, 'name' => 'Test', 'url' => 'https://example.test', 'platform' => 'wordpress', 'status' => 'active']);
        $this->actingAs($u)->withSession(['workspace_id' => $w->id]);
        $this->post('/modules/wordpress/'.$s->id, ['expected_workspace_id' => $w->id, 'action' => 'pair', 'authorized' => true])->assertRedirect('/modules/wordpress');
        $code = session('wordpress_pair_code.code');
        $this->assertIsString($code);
        $this->assertNotSame($code, WordpressConnection::firstOrFail()->pair_hash);
        $this->postJson('/api/wordpress/pair', ['code' => $code, 'site_url' => 'https://wrong.test'])->assertUnauthorized();
        $token = $this->postJson('/api/wordpress/pair', ['code' => $code, 'site_url' => $s->url])->assertOk()->json('token');
        $this->assertIsString($token);
        $this->assertNotSame($token, WordpressConnection::firstOrFail()->token_hash);
        $this->postJson('/api/wordpress/pair', ['code' => $code, 'site_url' => $s->url])->assertUnauthorized();
        $payload = ['site_url' => $s->url, 'sequence' => 1, 'snapshot' => ['wordpress' => '6.9', 'php' => '8.4', 'https' => true, 'plugins' => [], 'themes' => []]];
        $this->postJson('/api/wordpress/snapshot', $payload)->assertUnauthorized();
        $this->postJson('/api/wordpress/snapshot', $payload, ['Authorization' => 'Bearer '.$token])->assertOk();
        $this->postJson('/api/wordpress/snapshot', $payload, ['Authorization' => 'Bearer '.$token])->assertConflict();
        $this->post('/modules/wordpress/'.$s->id, ['expected_workspace_id' => $w->id, 'action' => 'revoke'])->assertRedirect();
        $this->postJson('/api/wordpress/snapshot', [...$payload, 'sequence' => 2], ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
    }

    public function test_pairing_requires_management_and_tenant(): void
    {
        $u = User::factory()->create();
        $w = Workspace::create(['name' => 'Agency']);
        $w->members()->attach($u, ['role' => 'viewer']);
        $foreign = Workspace::create(['name' => 'Other']);
        $s = Website::create(['workspace_id' => $foreign->id, 'name' => 'Other', 'url' => 'https://other.test', 'platform' => 'wordpress', 'status' => 'active']);
        $this->actingAs($u)->withSession(['workspace_id' => $w->id]);
        $this->post('/modules/wordpress/'.$s->id, ['expected_workspace_id' => $w->id, 'action' => 'pair', 'authorized' => true])->assertForbidden();
        $w->members()->updateExistingPivot($u, ['role' => 'owner']);
        $this->post('/modules/wordpress/'.$s->id, ['expected_workspace_id' => $w->id, 'action' => 'pair', 'authorized' => true])->assertNotFound();
    }
}
