<?php

namespace App\Console\Commands;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SetupSiteManager extends Command
{
    protected $signature = 'site-manager:setup';

    protected $description = 'Create the first trusted local administrator and owner workspace';

    public function handle(): int
    {
        if (User::exists()) {
            $this->error('Setup is closed because a user already exists.');

            return self::FAILURE;
        }

        $name = $this->ask('Your name');
        $email = $this->ask('Your email');
        $workspaceName = $this->ask('Workspace name', 'My workspace');
        $password = $this->secret('Password (at least 12 characters)');
        $confirmation = $this->secret('Confirm password');

        $validator = Validator::make([
            'name' => $name, 'email' => $email, 'workspace' => $workspaceName,
            'password' => $password, 'password_confirmation' => $confirmation,
        ], [
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:254',
            'workspace' => 'required|string|max:120',
            'password' => 'required|string|min:12|max:128|confirmed',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $created = Cache::lock('site-manager-initial-setup', 30)->block(5, function () use ($name, $email, $password, $workspaceName) {
            return DB::transaction(function () use ($name, $email, $password, $workspaceName) {
                if (User::exists()) {
                    return false;
                }

                $user = User::create(['name' => $name, 'email' => $email, 'password' => $password]);
                // The trusted server operator establishes the initial identity.
                $user->forceFill(['email_verified_at' => now()])->save();
                $workspace = Workspace::create(['name' => $workspaceName]);
                $workspace->members()->attach($user, ['role' => WorkspaceRole::Owner->value]);

                return true;
            });
        });

        if (! $created) {
            $this->error('Setup is already closed.');

            return self::FAILURE;
        }

        $this->info('Owner and workspace created. Sign in through the login page.');

        return self::SUCCESS;
    }
}
