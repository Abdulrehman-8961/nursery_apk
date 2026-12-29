<?php

namespace App\Console\Commands;

use App\Models\Child;
use App\Models\Nursery;
use App\Models\Room;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Spam sign-ups (client fix list 5): deletes sign-up accounts that never verified their email.
 *
 * Only self sign-ups (role "nursery") that are unverified, older than --days, and either have
 * no nursery or an empty one (no children, rooms or staff). Staff, parents, the super admin and
 * anything with data are never touched. Run with --dry-run to only list what would go.
 */
class PruneUnverifiedUsers extends Command
{
    protected $signature = 'users:prune-unverified {--days=7 : Days an account may stay unverified} {--dry-run : Only list the accounts, delete nothing}';

    protected $description = 'Delete sign-up accounts that have not verified their email after 7 days';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $dryRun = (bool) $this->option('dry-run');

        $candidates = User::query()
            ->where('role', 'nursery')
            ->whereNull('email_verified_at')
            ->where('created_at', '<=', now()->subDays($days))
            ->orderBy('id')
            ->get();

        $deleted = 0;
        foreach ($candidates as $user) {
            $nursery = Nursery::where('user_id', $user->id)->first()
                ?? ($user->nursery_id ? Nursery::find($user->nursery_id) : null);

            if ($nursery && !$this->nurseryIsEmpty($nursery, $user)) {
                $this->line("kept    #{$user->id} {$user->email} (nursery #{$nursery->id} has data)");
                continue;
            }

            $label = "#{$user->id} {$user->email} signed up {$user->created_at?->toDateString()}" . ($nursery ? " (empty nursery #{$nursery->id})" : '');
            if ($dryRun) {
                $this->line("would delete {$label}");
                $deleted++;
                continue;
            }

            try {
                DB::transaction(function () use ($user, $nursery) {
                    DB::table('personal_access_tokens')->where('tokenable_type', User::class)->where('tokenable_id', $user->id)->delete();
                    if ($nursery) {
                        $nursery->delete();
                    }
                    $user->delete();
                });
                Log::info('Deleted unverified sign-up account.', ['user_id' => $user->id, 'email' => $user->email, 'created_at' => (string) $user->created_at]);
                $this->line("deleted {$label}");
                $deleted++;
            } catch (\Throwable $e) {
                report($e);
                $this->error("could not delete #{$user->id}: {$e->getMessage()}");
            }
        }

        $this->info(($dryRun ? 'Would delete ' : 'Deleted ') . $deleted . ' account(s).');

        return self::SUCCESS;
    }

    private function nurseryIsEmpty(Nursery $nursery, User $owner): bool
    {
        return !Child::where('nursery_id', $nursery->id)->exists()
            && !Room::where('nursery_id', $nursery->id)->exists()
            && !User::where('nursery_id', $nursery->id)->where('id', '!=', $owner->id)->exists();
    }
}
