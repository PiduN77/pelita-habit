<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use App\Services\WebPushService;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Kirim pengingat harian yang sudah waktunya';

    public function handle(ReminderService $reminders, WebPushService $push): int
    {
        if ($push->configured()) {
            $this->info($reminders->sendDue().' pengingat terkirim.');
        }

        return self::SUCCESS;
    }
}
