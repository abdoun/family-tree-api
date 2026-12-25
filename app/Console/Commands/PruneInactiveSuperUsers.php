<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class PruneInactiveSuperUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:prune-inactive-supers {--days=90 : Inactive days threshold} {--dry-run : List users that would be removed without deleting them}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove super users who have not logged in for the configured number of days';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $threshold = now()->subDays($days);
        $dryRun = (bool) $this->option('dry-run');

        $users = User::query()
            ->where('role', 'super')
            ->where(function ($query) use ($threshold): void {
                $query->where('last_login_at', '<', $threshold)
                    ->orWhere(function ($query) use ($threshold): void {
                        $query->whereNull('last_login_at')
                            ->where('created_at', '<', $threshold);
                    });
            })
            ->get();

        if ($users->isEmpty()) {
            $this->info('No inactive super users found.');

            return self::SUCCESS;
        }

        foreach ($users as $user) {
            $lastActivity = $user->last_login_at?->toDateTimeString() ?? $user->created_at?->toDateTimeString() ?? 'never';

            if ($dryRun) {
                $this->line("[dry-run] Would remove super user #{$user->id} (last activity: {$lastActivity}).");

                continue;
            }

            $user->delete();
            $this->info("Removed inactive super user #{$user->id} (last activity: {$lastActivity}).");
        }

        if ($dryRun) {
            $this->warn('Dry run complete. No users were deleted.');
        }

        return self::SUCCESS;
    }
}
