<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        \App\Console\Commands\DbRefreshCommand::class,
        \App\Console\Commands\ProjectDeployCommand::class,
        \App\Console\Commands\LogClearCommand::class,
        \App\Console\Commands\ProjectInstallCommand::class,
        \App\Console\Commands\ProjectMonitorCommand::class,
        \App\Console\Commands\ProjectSecurityCommand::class,
    ];

    protected function schedule(Schedule $schedule): void
    {
        // $schedule->command('inspire')->hourly();
    }

    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
