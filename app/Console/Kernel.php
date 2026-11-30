<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [

        Commands\NotificationCron::class,

    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // $schedule->command('inspire')->hourly();
        $schedule->command('notification:cron')
                 ->everyMinute();

        // 26-week HappiLIFE retake reminder (SMS + push) for users with a phone number
        $schedule->command('happilife:retake-reminder')
                 ->dailyAt('10:00')
                 ->withoutOverlapping();

        // Nudge users with an unfinished HappiLIFE attempt (see config/happilife.php)
        $schedule->command('happilife:send-reminders')
                 ->dailyAt(config('happilife.reminder_time', '11:00'))
                 ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }




}






