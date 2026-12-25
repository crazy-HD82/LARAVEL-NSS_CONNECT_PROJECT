<?php

namespace App\Console\Commands;

use App\Models\PointTransaction;
use App\Services\Gamification\PointLedger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class GamifyVerifyLedger extends Command
{
    protected $signature = 'gamify:verify-ledger';

    protected $description = 'Check every point-ledger row against its HMAC checksum and look for impossible reversals.';

    public function handle(PointLedger $ledger): int
    {
        $bad = $ledger->verifyAll();
        $odd = $ledger->inconsistentReversals();
        $rows = PointTransaction::count();
        Cache::forever('gamification.verify', ['at' => now()->toDateTimeString(), 'rows' => $rows, 'tampered' => count($bad), 'inconsistent' => count($odd)]);

        if ($bad || $odd) {
            Log::critical('Point ledger integrity problem', ['tampered_ids' => array_slice($bad, 0, 50), 'inconsistent_reversals' => $odd]);
            $this->error('LEDGER PROBLEM: '.count($bad).' row(s) fail the checksum (ids: '.implode(', ', array_slice($bad, 0, 20)).'); '.count($odd).' inconsistent reversal(s).');

            return self::FAILURE;
        }
        $this->info("Ledger intact: {$rows} rows verified.");

        return self::SUCCESS;
    }
}
