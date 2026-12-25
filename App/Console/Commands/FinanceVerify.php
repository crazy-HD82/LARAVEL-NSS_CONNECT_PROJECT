<?php

namespace App\Console\Commands;

use App\Models\FinancialAuditEntry;
use App\Services\Finance\FinancialAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class FinanceVerify extends Command
{
    protected $signature = 'nss:finance-verify';

    protected $description = 'Check the financial audit history against its hash chain (detects edited, removed or re-ordered rows).';

    public function handle(FinancialAudit $audit): int
    {
        $bad = $audit->verify();
        $rows = FinancialAuditEntry::count();

        if ($bad) {
            Log::critical('Financial audit chain broken', ['row_ids' => array_slice($bad, 0, 50)]);
            $this->error('AUDIT PROBLEM: '.count($bad).' row(s) do not match the hash chain (ids: '.implode(', ', array_slice($bad, 0, 20)).').');

            return self::FAILURE;
        }
        $this->info("Financial audit history intact: {$rows} rows verified.");

        return self::SUCCESS;
    }
}
