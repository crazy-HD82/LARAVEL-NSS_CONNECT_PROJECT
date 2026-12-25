<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'nss:send-reminders';

    protected $description = 'Send event-start and registration-deadline reminders (idempotent; scheduled hourly).';

    public function handle(ReminderService $reminders): int
    {
        $sent = $reminders->run();

        if (! $sent) {
            $this->info('No reminders due.');

            return self::SUCCESS;
        }
        foreach ($sent as $type => $count) {
            $this->info("{$type}: {$count} notification(s) sent");
        }

        return self::SUCCESS;
    }
}
