<?php

namespace App\Console\Commands;

use App\Domain\Tasks\Actions\SendTaskReminders;
use Illuminate\Console\Command;

/** RF-TAR-06, spec §6.4: daily at 07:00 (routes/console.php). */
class SendTaskRemindersCommand extends Command
{
    protected $signature = 'dual:task-reminders';

    protected $description = 'Email the tutors about pending tasks due in 2 days (once per task)';

    public function handle(SendTaskReminders $send): int
    {
        $count = $send();
        $this->info("Reminders queued: {$count}");

        return self::SUCCESS;
    }
}
