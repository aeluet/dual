<?php

namespace App\Console\Commands;

use App\Domain\Reflections\Actions\SendReflectionReminders;
use Illuminate\Console\Command;

/** RF-REF-04, spec §6.4: monthly on day 25 at 08:00 (routes/console.php). */
class SendReflectionRemindersCommand extends Command
{
    protected $signature = 'dual:reflection-reminders';

    protected $description = 'Remind the students who have not submitted this month\'s reflection (once per month)';

    public function handle(SendReflectionReminders $send): int
    {
        $count = $send();
        $this->info("Reflection reminders queued: {$count}");

        return self::SUCCESS;
    }
}
