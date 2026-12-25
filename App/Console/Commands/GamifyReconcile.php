<?php

namespace App\Console\Commands;

use App\Models\Volunteer;
use App\Services\Gamification\GamificationService;
use Illuminate\Console\Command;

class GamifyReconcile extends Command
{
    protected $signature = 'gamify:reconcile {--dry-run : Report what would change, save nothing} {--approve-legacy : Approve pending hour entries created from attendance recorded before this feature existed} {--volunteer= : Only this volunteer id}';

    protected $description = 'Make points, service hours and badges match the verified attendance records (idempotent; also run nightly).';

    public function handle(GamificationService $svc): int
    {
        $only = $this->option('volunteer') ? Volunteer::findOrFail($this->option('volunteer')) : null;
        $r = $svc->reconcile((bool) $this->option('dry-run'), (bool) $this->option('approve-legacy'), $only);

        $this->info(($this->option('dry-run') ? '[dry run] ' : '').'Reconciliation finished.');
        foreach ($r as $k => $v) {
            $this->line('  '.str_pad(str_replace('_', ' ', $k), 24).$v);
        }

        return self::SUCCESS;
    }
}
