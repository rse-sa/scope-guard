<?php

namespace RSE\ScopeGuard\Console\Commands;

use Illuminate\Console\Command;

class CacheWarmCommand extends Command
{
    protected $signature = 'scope-guard:cache-warm {userId? : The user ID to warm cache for} {--all : Warm cache for all users}';

    protected $description = 'Warm the scope-guard permission cache';

    public function handle(): int
    {
        $userModel = config('scope-guard.user_model', \App\Models\User::class);

        if ($this->option('all')) {
            $this->info('Warming cache for all users...');

            $users = $userModel::pluck('id');
            $bar = $this->output->createProgressBar($users->count());

            foreach ($users as $userId) {
                $user = $userModel::find($userId);
                if ($user) {
                    app('scope-guard')->getUserPermissionsCached($user);
                }
                $bar->advance();
            }

            $bar->finish();
            $this->newLine();
            $this->info("Cache warmed for {$users->count()} users.");
        } else {
            $userId = $this->argument('userId');

            if (! $userId) {
                $userId = $this->ask('Enter user ID');
            }

            $user = $userModel::find($userId);

            if (! $user) {
                $this->error('User not found.');

                return Command::FAILURE;
            }

            // Warm the cache (don't clear first)
            $permissions = app('scope-guard')->getUserPermissionsCached($user);

            $this->info("Cache warmed for user: {$user->getKey()}");
            $this->info('Permissions loaded: '.count($permissions));
        }

        return Command::SUCCESS;
    }
}
