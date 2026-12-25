<?php

namespace App\Console\Commands;

use App\Enums\WorkspaceRole;
use App\Models\Client;
use App\Models\User;
use App\Models\Website;
use App\Models\Workspace;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CreateDemoWorkspace extends Command
{
    protected $signature = 'site-manager:demo {userId : Existing local user ID}';

    protected $description = 'Create an isolated fictional inventory workspace for local demos';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Demo data is restricted to local and testing environments.');

            return self::FAILURE;
        }

        $user = User::find($this->argument('userId'));
        if ($user === null || $user->email_verified_at === null) {
            $this->error('An existing verified local user is required.');

            return self::FAILURE;
        }
        if ($user->workspaces()->where('workspaces.name', 'JH Site Manager Demo')->exists()) {
            $this->error('A demo workspace already exists for this user. No records changed.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($user) {
            $workspace = Workspace::create(['name' => 'JH Site Manager Demo']);
            $workspace->members()->attach($user, ['role' => WorkspaceRole::Owner->value]);
            $examples = [
                ['Northstar Studio', 'Morgan Ellis', 'northstar', ['Studio portfolio' => 'wordpress', 'Client portal' => 'other']],
                ['Harbor & Pine', 'Casey Brooks', 'harborpine', ['Online store' => 'woocommerce', 'Brand site' => 'wordpress']],
                ['Summit Legal Demo', 'Taylor Reed', 'summitlegal', ['Services website' => 'wordpress']],
                ['Cedar Home Services', 'Jordan Lane', 'cedarhome', ['Main website' => 'wordpress', 'Service booking' => 'other']],
                ['Atlas Creative Labs', 'Avery Quinn', 'atlascreative', ['Agency site' => 'wordpress']],
            ];
            foreach ($examples as $i => [$name, $contact, $slug, $sites]) {
                $client = Client::create(['workspace_id' => $workspace->id, 'name' => $name, 'contact_name' => $contact, 'email' => 'contact@'.$slug.'.test', 'status' => $i === 4 ? 'inactive' : 'active', 'notes' => 'Fictional demo record; not a real client.']);
                foreach ($sites as $label => $platform) {
                    $subdomain = strtolower(str_replace(' ', '-', $label));
                    Website::create(['workspace_id' => $workspace->id, 'client_id' => $client->id, 'name' => $name.' — '.$label, 'url' => 'https://'.$subdomain.'.'.$slug.'.test', 'platform' => $platform, 'status' => $i === 4 ? 'paused' : 'active', 'is_demo' => true]);
                }
            }
        });
        $this->info('Created an isolated fictional demo workspace. Switch to it from the workspace selector.');

        return self::SUCCESS;
    }
}
