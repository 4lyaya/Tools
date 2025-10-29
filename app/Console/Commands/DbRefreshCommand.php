<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use Illuminate\Support\Facades\Http;

class DbRefreshCommand extends Command
{
    protected $signature = 'db:refresh 
                            {--no-seed : Jalankan migrate tanpa seeding}
                            {--notify : Kirim notifikasi Telegram setelah selesai}';

    protected $description = 'Reset database (migrate:fresh) dan seed ulang data, lalu bersihkan cache.';

    protected array $executionLog = [];
    protected float $startTime;

    public function handle(): void
    {
        $this->startTime = microtime(true);
        $this->info('🚀 Memulai refresh database...');
        $noSeed = $this->option('no-seed');
        $notify = $this->option('notify');

        $this->logStep('start', 'Memulai proses refresh database');

        try {
            // Jalankan migrate fresh
            $this->runArtisanCommand('migrate:fresh', 'Menghapus dan membuat ulang semua tabel');

            // Jalankan seeding jika tidak menggunakan --no-seed
            if (! $noSeed) {
                $this->runArtisanCommand('db:seed', 'Menjalankan database seeder');
            }

            // Bersihkan cache
            $this->runArtisanCommand('cache:clear', 'Membersihkan cache aplikasi');
            $this->runArtisanCommand('config:clear', 'Membersihkan cache konfigurasi');
            $this->runArtisanCommand('route:clear', 'Membersihkan cache route');

            $executionTime = round(microtime(true) - $this->startTime, 2);
            $this->logStep('success', "Proses selesai dalam {$executionTime} detik");

            $this->info("✅ Database berhasil di-refresh dalam {$executionTime} detik.");

            if ($notify) {
                $this->sendTelegramSuccessAlert($noSeed, $executionTime);
            }
        } catch (\Throwable $e) {
            $executionTime = round(microtime(true) - $this->startTime, 2);
            $this->logStep('error', "Error: " . $e->getMessage());

            $this->error("❌ Gagal refresh database. Error: " . $e->getMessage());

            if ($notify) {
                $this->sendTelegramErrorAlert($e->getMessage(), $executionTime);
            }

            throw $e;
        }
    }

    protected function runArtisanCommand(string $command, string $message): void
    {
        $this->line("⏳ {$message}...");
        $this->logStep('command', "Menjalankan: {$command}");

        $process = Process::fromShellCommandline("php artisan {$command}");
        $process->setTimeout(300); // Timeout 5 menit
        $process->run(function ($type, $buffer) {
            echo $buffer;
        });

        if (!$process->isSuccessful()) {
            $this->logStep('error', "Gagal menjalankan: {$command}");
            throw new \RuntimeException("Command {$command} failed: " . $process->getErrorOutput());
        }

        $this->logStep('success', "Berhasil: {$command}");
    }

    protected function logStep(string $type, string $message): void
    {
        $timestamp = now()->format('H:i:s');
        $this->executionLog[] = [
            'timestamp' => $timestamp,
            'type' => $type,
            'message' => $message
        ];
    }

    protected function sendTelegramSuccessAlert(bool $noSeed, float $executionTime): void
    {
        $botToken = env('TELEGRAM_BOT_TOKEN');
        $chatId = env('TELEGRAM_CHAT_ID');

        if (!$botToken || !$chatId) {
            $this->warn("⚠️ Telegram credentials tidak diset di .env");
            return;
        }

        $text = "✅ *DATABASE REFRESH BERHASIL*\n\n";

        // Project Info
        $text .= "📋 *PROJECT INFO*\n";
        $text .= "• Nama: `" . config('app.name') . "`\n";
        $text .= "• Environment: `" . config('app.env') . "`\n";
        $text .= "• Waktu: " . now()->format('d M Y H:i:s') . "\n\n";

        // Execution Summary
        $text .= "📊 *EXECUTION SUMMARY*\n";
        $text .= "• Status: ✅ BERHASIL\n";
        $text .= "• Durasi: {$executionTime} detik\n";
        $text .= "• Seeding: " . ($noSeed ? 'TIDAK' : 'YA') . "\n";
        $text .= "• Cache: ✅ DIBERSIHKAN\n\n";

        // Steps Completed
        $text .= "🔄 *TAHAPAN YANG DILAKUKAN*\n";
        foreach ($this->executionLog as $log) {
            if (in_array($log['type'], ['command', 'success'])) {
                $icon = $log['type'] === 'command' ? '⚡' : '✅';
                $text .= "• {$icon} {$log['message']}\n";
            }
        }

        $text .= "\n📍 *SERVER*\n";
        $text .= "• PHP: " . phpversion() . "\n";
        $text .= "• Laravel: " . app()->version() . "\n";

        $this->sendTelegramMessage($botToken, $chatId, $text);
        $this->info("📩 Notifikasi sukses dikirim ke Telegram.");
    }

    protected function sendTelegramErrorAlert(string $errorMessage, float $executionTime): void
    {
        $botToken = env('TELEGRAM_BOT_TOKEN');
        $chatId = env('TELEGRAM_CHAT_ID');

        if (!$botToken || !$chatId) {
            $this->warn("⚠️ Telegram credentials tidak diset di .env");
            return;
        }

        $text = "🚨 *DATABASE REFRESH GAGAL*\n\n";

        // Project Info
        $text .= "📋 *PROJECT INFO*\n";
        $text .= "• Nama: `" . config('app.name') . "`\n";
        $text .= "• Environment: `" . config('app.env') . "`\n";
        $text .= "• Waktu: " . now()->format('d M Y H:i:s') . "\n\n";

        // Error Summary
        $text .= "❌ *ERROR SUMMARY*\n";
        $text .= "• Status: 🚨 GAGAL\n";
        $text .= "• Durasi: {$executionTime} detik\n";
        $text .= "• Error: `{$errorMessage}`\n\n";

        // Last Steps
        $text .= "📝 *LOG EXECUTION*\n";
        $lastLogs = array_slice($this->executionLog, -5); // Ambil 5 log terakhir
        foreach ($lastLogs as $log) {
            $icon = match ($log['type']) {
                'success' => '✅',
                'error' => '❌',
                'command' => '⚡',
                default => '📌'
            };
            $text .= "• {$icon} [{$log['timestamp']}] {$log['message']}\n";
        }

        $text .= "\n🛠️ *TROUBLESHOOTING*\n";
        $text .= "1. Periksa koneksi database\n";
        $text .= "2. Verifikasi file migration\n";
        $text .= "3. Cek permission database user\n";
        $text .= "4. Periksa log aplikasi\n";

        $this->sendTelegramMessage($botToken, $chatId, $text);
        $this->info("📩 Notifikasi error dikirim ke Telegram.");
    }

    protected function sendTelegramMessage(string $botToken, string $chatId, string $text): void
    {
        try {
            $response = Http::timeout(10)
                ->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $text,
                    'parse_mode' => 'Markdown',
                ]);

            if (!$response->successful()) {
                $this->warn("⚠️ Gagal mengirim notifikasi Telegram: " . $response->body());
            }
        } catch (\Throwable $e) {
            $this->warn("⚠️ Error mengirim notifikasi Telegram: " . $e->getMessage());
        }
    }
}
