<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class ProjectDeployCommand extends Command
{
    protected $signature = 'project:deploy
                            {--no-build : Lewati proses build frontend (npm run build)}
                            {--notify : Kirim notifikasi setelah deploy (opsional)}';

    protected $description = 'Optimalkan dan siapkan aplikasi untuk production deployment.';

    public function handle(): void
    {
        $this->info('🚀 Memulai proses deployment...');
        $this->newLine();

        $steps = [
            'composer install --no-dev --optimize-autoloader' => 'Menginstall dependency composer (tanpa dev)',
            'php artisan down' => 'Menonaktifkan aplikasi sementara',
            'php artisan optimize:clear' => 'Membersihkan semua cache lama',
            'php artisan optimize' => 'Mengoptimalkan konfigurasi, route, dan view',
            'php artisan migrate --force' => 'Menjalankan migrasi dengan mode paksa',
        ];

        foreach ($steps as $command => $desc) {
            $this->executeShell($command, $desc);
        }

        if (! $this->option('no-build')) {
            $this->executeShell('npm run build', 'Membangun aset frontend');
        } else {
            $this->line('⚙️  Melewati proses build frontend...');
        }

        $this->executeShell('php artisan up', 'Mengaktifkan kembali aplikasi');

        if ($this->option('notify')) {
            $this->notifySuccess();
        }

        $this->newLine();
        $this->info('✅ Deployment selesai! Aplikasi siap digunakan.');
    }

    protected function executeShell(string $command, string $description): void
    {
        $this->line("⏳ {$description}...");
        $process = Process::fromShellCommandline($command);
        $process->run(function ($type, $buffer) {
            echo $buffer;
        });
        $this->newLine();
    }

    protected function notifySuccess(): void
    {
        // Bisa diganti dengan integrasi Discord/Slack/Email
        $this->info('📢 Notifikasi: Deployment berhasil dikirim (simulasi).');
    }
}
