<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Illuminate\Support\Facades\Http;

class ProjectSecurityCommand extends Command
{
    protected $signature = 'project:security
                            {--notify : Kirim hasil audit ke Telegram}';

    protected $description = 'Melakukan audit keamanan sistem Laravel & dependency';

    public function handle(): int
    {
        $this->info('🔒 Menjalankan audit keamanan proyek...');

        $issues = [];

        // 1️⃣ Cek file .env permissions
        $envPath = base_path('.env');
        if (File::exists($envPath)) {
            $perm = substr(sprintf('%o', fileperms($envPath)), -4);
            if ($perm !== '0640' && $perm !== '0600') {
                $issues[] = "File .env memiliki permission tidak aman: {$perm}";
            }
        } else {
            $issues[] = ".env tidak ditemukan! Ini bisa jadi masalah besar.";
        }

        // 2️⃣ Cek APP_KEY
        $appKey = config('app.key');
        if (empty($appKey) || strlen($appKey) < 32) {
            $issues[] = "APP_KEY kosong atau terlalu pendek. Jalankan: php artisan key:generate";
        }

        // 3️⃣ Cek APP_DEBUG
        if (config('app.debug') === true) {
            $issues[] = "APP_DEBUG aktif! Matikan di environment production.";
        }

        // 4️⃣ Cek session driver
        $sessionDriver = config('session.driver');
        if ($sessionDriver === 'file') {
            $issues[] = "Session driver masih 'file'. Gunakan 'database' atau 'redis' di production.";
        }

        // 5️⃣ Audit dependency menggunakan `composer audit`
        $this->info('🧩 Mengecek dependency Composer...');
        $process = new Process(['composer', 'audit']);
        $process->run();

        if ($process->getExitCode() !== 0) {
            $issues[] = "Composer audit menemukan kerentanan:\n" . $process->getOutput();
        }

        // 6️⃣ Cek direktori storage & bootstrap/cache
        $this->checkDirectoryPermissions($issues, storage_path('framework'));
        $this->checkDirectoryPermissions($issues, base_path('bootstrap/cache'));

        // 7️⃣ Cek CSRF middleware
        $csrfMiddleware = \App\Http\Middleware\VerifyCsrfToken::class;
        if (!class_exists($csrfMiddleware)) {
            $issues[] = "Middleware CSRF tidak ditemukan! Sangat berbahaya.";
        }

        // 8️⃣ Hasil audit
        if (empty($issues)) {
            $this->info("✅ Tidak ada masalah keamanan yang ditemukan. Sistem aman (untuk sekarang).");
        } else {
            $this->warn("⚠️ Ditemukan " . count($issues) . " potensi masalah keamanan:");
            foreach ($issues as $issue) {
                $this->line(" - {$issue}");
            }
        }

        // 9️⃣ Kirim notifikasi Telegram
        if ($this->option('notify')) {
            $this->sendTelegramNotification($issues);
        }

        return Command::SUCCESS;
    }

    protected function checkDirectoryPermissions(array &$issues, string $path)
    {
        if (File::exists($path)) {
            $perm = substr(sprintf('%o', fileperms($path)), -4);
            if ($perm !== '0755' && $perm !== '0700') {
                $issues[] = "Direktori {$path} memiliki permission tidak aman: {$perm}";
            }
        }
    }

    protected function sendTelegramNotification(array $issues)
    {
        $botToken = env('TELEGRAM_BOT_TOKEN');
        $chatId = env('TELEGRAM_CHAT_ID');

        if (!$botToken || !$chatId) {
            $this->error('❌ Token Telegram atau Chat ID belum dikonfigurasi di .env.');
            return;
        }

        $text = "<b>🔒 Laravel Security Audit Report</b>\n\n";
        if (empty($issues)) {
            $text .= "✅ Semua sistem aman.\n";
        } else {
            $text .= "⚠️ Ditemukan " . count($issues) . " isu:\n";
            foreach ($issues as $i => $issue) {
                $escaped = htmlspecialchars($issue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $text .= ($i + 1) . ". {$escaped}\n";
            }
        }

        $response = Http::post("https://api.telegram.org/bot{$botToken}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML'
        ]);

        if ($response->failed()) {
            $this->error("Gagal mengirim notifikasi Telegram: " . $response->body());
        } else {
            $this->info("📨 Laporan keamanan berhasil dikirim ke Telegram.");
        }
    }
}
