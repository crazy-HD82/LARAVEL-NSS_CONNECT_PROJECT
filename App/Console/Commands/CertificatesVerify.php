<?php

namespace App\Console\Commands;

use App\Services\Certificates\CertificateService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CertificatesVerify extends Command
{
    protected $signature = 'nss:certificates-verify';

    protected $description = 'Re-check the integrity seal of every issued / revoked certificate (detects certificates edited directly in the database).';

    public function handle(CertificateService $certificates): int
    {
        $r = $certificates->scan();

        if ($r['tampered'] || $r['unsealed']) {
            Log::critical('Certificate integrity problem', ['tampered_ids' => array_slice($r['tampered'], 0, 50), 'unsealed_ids' => array_slice($r['unsealed'], 0, 50)]);
            if ($r['tampered']) {
                $this->error('TAMPERED: '.count($r['tampered']).' certificate(s) no longer match their seal (ids: '.implode(', ', array_slice($r['tampered'], 0, 20)).'). They verify as INVALID.');
            }
            if ($r['unsealed']) {
                $this->error('UNSEALED: '.count($r['unsealed']).' issued certificate(s) have no seal (ids: '.implode(', ', array_slice($r['unsealed'], 0, 20)).'). Run: php artisan migrate');
            }

            return self::FAILURE;
        }
        $this->info("Certificates intact: {$r['checked']} verified.");

        return self::SUCCESS;
    }
}
