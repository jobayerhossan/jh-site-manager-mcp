<?php

namespace Tests\Feature;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WorkspaceIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_only_exposes_the_users_workspaces(): void
    {
        $user = User::factory()->create();
        $own = Workspace::create(['name' => 'Own']);
        $other = Workspace::create(['name' => 'Private']);
        $own->members()->attach($user, ['role' => WorkspaceRole::Owner->value]);
        $this->actingAs($user)->withSession(['workspace_id' => $other->id])
            ->get('/dashboard')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('activeWorkspace.id', $own->id)
                ->where('activeWorkspace.role', 'owner')
                ->where('activeWorkspace.members', 1)
                ->has('workspaces', 1)
                ->where('workspaces.0.id', $own->id)->etc());
    }

    public function test_cannot_switch_to_another_workspace(): void
    {
        $user = User::factory()->create();
        $own = Workspace::create(['name' => 'Own']);
        $other = Workspace::create(['name' => 'Other']);
        $own->members()->attach($user, ['role' => 'developer']);
        $this->actingAs($user)->withSession(['workspace_id' => $own->id])
            ->post('/workspace/switch', ['workspace_id' => $other->id])->assertNotFound();
        $this->assertEquals($own->id, session('workspace_id'));
    }

    public function test_can_switch_to_an_authorized_workspace(): void
    {
        $user = User::factory()->create();
        $a = Workspace::create(['name' => 'First']);
        $b = Workspace::create(['name' => 'Second']);
        $a->members()->attach($user, ['role' => 'owner']);
        $b->members()->attach($user, ['role' => 'viewer']);
        $this->actingAs($user)->withSession(['workspace_id' => $a->id])
            ->post('/workspace/switch', ['workspace_id' => $b->id])->assertRedirect('/dashboard');
        $this->assertEquals($b->id, session('workspace_id'));
        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('activeWorkspace.id', $b->id)->etc());
    }

    public function test_roles_are_enforced_by_workspace_policy(): void
    {
        $workspace = Workspace::create(['name' => 'Workspace']);
        foreach (WorkspaceRole::cases() as $role) {
            $user = User::factory()->create();
            $workspace->members()->attach($user, ['role' => $role->value]);
            $this->assertTrue(Gate::forUser($user)->allows('view', $workspace));
            $this->assertSame($role->canManage(), Gate::forUser($user)->allows('manage', $workspace));
        }
        $outside = User::factory()->create();
        $this->assertFalse(Gate::forUser($outside)->allows('view', $workspace));
        $this->assertFalse(Gate::forUser($outside)->allows('manage', $workspace));
    }

    public function test_revoked_membership_cannot_access_modules(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::create(['name' => 'Workspace']);
        $workspace->members()->attach($user, ['role' => 'viewer']);
        $workspace->members()->detach($user);
        $this->actingAs($user)->withSession(['workspace_id' => $workspace->id])
            ->get('/modules/websites')->assertForbidden();
    }

    public function test_public_registration_is_closed(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'unauthorized@example.test'])->assertNotFound();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_setup_creates_one_owner_and_refuses_repeat(): void
    {
        $this->artisan('site-manager:setup')
            ->expectsQuestion('Your name', 'Owner')
            ->expectsQuestion('Your email', 'owner@example.test')
            ->expectsQuestion('Workspace name', 'Agency')
            ->expectsQuestion('Password (at least 12 characters)', 'long-test-password')
            ->expectsQuestion('Confirm password', 'long-test-password')
            ->assertSuccessful();
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('workspaces', 1);
        $this->assertDatabaseHas('workspace_members', ['role' => 'owner']);
        $this->artisan('site-manager:setup')->assertFailed();
    }
}
