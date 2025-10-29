<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB, Cache, Storage, File, Http};
use Carbon\Carbon;

class ProjectMonitorCommand extends Command
{
    protected $signature = 'project:monitor 
                            {--details : Tampilkan informasi tambahan} 
                            {--notify : Kirim notifikasi Telegram jika ada error}';

    protected $description = 'Memantau kesehatan sistem (database, cache, storage, log, queue, environment) secara detail.';

    protected array $results = [];

    public function handle(): void
    {
        $this->title("🩺 PROJECT HEALTH MONITOR");

        $this->section("1️⃣ Environment Info", $this->checkEnvironment());
        $this->section("2️⃣ Database Connection", $this->checkDatabase());
        $this->section("3️⃣ Cache System", $this->checkCache());
        $this->section("4️⃣ Storage Usage", $this->checkStorage());
        $this->section("5️⃣ Log Analysis (24 jam terakhir)", $this->checkLogs());
        $this->section("6️⃣ Queue Health", $this->checkQueue());

        $this->line(str_repeat("─", 60));
        $this->info("✅ Pemeriksaan selesai pada " . now()->format('d M Y H:i:s'));
        $this->line(str_repeat("─", 60));

        if ($this->option('notify') && $this->hasErrors()) {
            $this->sendTelegramAlert();
        }
    }

    /* -------------------------- CHECK SECTIONS -------------------------- */

    protected function checkEnvironment(): array
    {
        return [
            ['PHP Version', phpversion()],
            ['Laravel Version', app()->version()],
            ['App Env', config('app.env')],
            ['Debug Mode', config('app.debug') ? 'ON' : 'OFF'],
            ['Cache Driver', config('cache.default')],
            ['Queue Driver', config('queue.default')],
        ];
    }

    protected function checkDatabase(): array
    {
        try {
            $pdo = DB::connection()->getPdo();
            $dbName = DB::connection()->getDatabaseName();
            $driver = DB::connection()->getDriverName();
            $this->results['database'] = true;

            return [
                ['Status', '✅ Connected'],
                ['Driver', ucfirst($driver)],
                ['Database', $dbName],
            ];
        } catch (\Throwable $e) {
            $this->results['database'] = false;
            return [['Status', '❌ ' . $e->getMessage()]];
        }
    }

    protected function checkCache(): array
    {
        try {
            Cache::put('health_check', true, 10);
            $ok = Cache::get('health_check');
            $this->results['cache'] = $ok;
            return [['Status', $ok ? '✅ Cache aktif' : '❌ Tidak responsif']];
        } catch (\Throwable $e) {
            $this->results['cache'] = false;
            return [['Status', '❌ ' . $e->getMessage()]];
        }
    }

    protected function checkStorage(): array
    {
        $storagePath = storage_path();
        $size = $this->getFolderSize($storagePath);
        $usage = number_format($size / 1024 / 1024, 2) . ' MB';
        $free = $this->getFreeDiskSpace();
        return [
            ['Storage Path', $storagePath],
            ['Total Used', $usage],
            ['Free Disk Space', $free],
        ];
    }

    protected function checkLogs(): array
    {
        $logPath = storage_path('logs/laravel.log');
        if (!File::exists($logPath)) {
            $this->results['logs'] = true;
            return [['Status', '⚠️ Log file tidak ditemukan']];
        }

        $content = File::get($logPath);
        $yesterday = Carbon::now()->subDay();
        preg_match_all('/\[(.*?)\].*?(ERROR|CRITICAL|ALERT|EMERGENCY)/', $content, $matches);

        $recent = array_filter($matches[1], fn($t) => Carbon::parse($t)->greaterThan($yesterday));
        $count = count($recent);
        $this->results['logs'] = $count === 0;

        $output = [['Jumlah Error (24h)', $count > 0 ? "❌ {$count}" : "✅ 0"]];
        if ($count > 0 && $this->option('details')) {
            foreach (array_slice($recent, -5) as $time) {
                $output[] = ['Error', $time];
            }
        }
        return $output;
    }

    protected function checkQueue(): array
    {
        try {
            $pending = DB::table('jobs')->count();
            $failed = DB::table('failed_jobs')->count();
            $this->results['queue'] = $failed === 0;
            return [
                ['Pending Jobs', $pending],
                ['Failed Jobs', $failed > 0 ? "❌ {$failed}" : "✅ 0"],
            ];
        } catch (\Throwable $e) {
            $this->results['queue'] = false;
            return [['Status', '⚠️ Tidak bisa membaca tabel queue']];
        }
    }

    /* --------------------------- HELPER METHODS --------------------------- */

    protected function section(string $title, array $data): void
    {
        $this->line("\n" . $title);
        $this->table(['Key', 'Value'], $data);
    }

    protected function title(string $text): void
    {
        $this->line(str_repeat("=", 60));
        $this->info($text);
        $this->line(str_repeat("=", 60));
        $this->newLine();
    }

    protected function getFolderSize(string $dir): int
    {
        $size = 0;
        foreach (File::allFiles($dir) as $file) {
            $size += $file->getSize();
        }
        return $size;
    }

    protected function getFreeDiskSpace(): string
    {
        $bytes = disk_free_space(base_path());
        return number_format($bytes / 1024 / 1024 / 1024, 2) . ' GB';
    }

    protected function hasErrors(): bool
    {
        return in_array(false, $this->results, true);
    }

    protected function sendTelegramAlert(): void
    {
        $botToken = env('TELEGRAM_BOT_TOKEN');
        $chatId = env('TELEGRAM_CHAT_ID');

        if (!$botToken || !$chatId) {
            $this->warn("⚠️ Telegram credentials tidak diset di .env");
            return;
        }

        $failed = array_keys(array_filter($this->results, fn($v) => !$v));
        $successful = array_keys(array_filter($this->results, fn($v) => $v));

        // Build detailed message
        $text = "🚨 *LARAVEL HEALTH MONITOR ALERT*\n\n";

        // Project Info
        $text .= "📋 *PROJECT INFO*\n";
        $text .= "• Nama: `" . config('app.name') . "`\n";
        $text .= "• Environment: `" . config('app.env') . "`\n";
        $text .= "• Waktu: " . now()->format('d M Y H:i:s') . "\n\n";

        // Status Summary
        $text .= "📊 *STATUS SUMMARY*\n";
        $text .= "• ✅ Berhasil: " . count($successful) . " sistem\n";
        $text .= "• ❌ Gagal: " . count($failed) . " sistem\n\n";

        // Failed Systems Details
        $text .= "⚠️ *SISTEM YANG GAGAL*\n";
        foreach ($failed as $system) {
            $text .= "• ❌ " . ucfirst($system) . "\n";
        }

        // Successful Systems
        if (count($successful) > 0) {
            $text .= "\n✅ *SISTEM YANG BERHASIL*\n";
            foreach ($successful as $system) {
                $text .= "• ✅ " . ucfirst($system) . "\n";
            }
        }

        // Additional Details based on failed systems
        $text .= "\n🔍 *DETAIL MASALAH*\n";

        if (in_array('database', $failed)) {
            $text .= "• *Database*: Koneksi ke database gagal. Periksa konfigurasi database.\n";
        }

        if (in_array('cache', $failed)) {
            $text .= "• *Cache*: Sistem cache tidak responsif. Periksa driver cache (Redis/Memcached).\n";
        }

        if (in_array('logs', $failed)) {
            $text .= "• *Logs*: Ditemukan error dalam log 24 jam terakhir. Periksa file log.\n";
        }

        if (in_array('queue', $failed)) {
            $text .= "• *Queue*: Terdapat failed jobs atau queue tidak berfungsi.\n";
        }

        $text .= "\n🛠️ *REKOMENDASI*\n";
        $text .= "1. Periksa log aplikasi untuk detail error\n";
        $text .= "2. Verifikasi koneksi database dan cache\n";
        $text .= "3. Cek status server dan storage\n";
        $text .= "4. Monitor queue worker\n";

        $text .= "\n📍 *SERVER*\n";
        $text .= "• PHP: " . phpversion() . "\n";
        $text .= "• Laravel: " . app()->version() . "\n";
        $text .= "• Free Space: " . $this->getFreeDiskSpace() . "\n";

        try {
            $response = Http::timeout(10)
                ->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $text,
                    'parse_mode' => 'Markdown',
                ]);

            if ($response->successful()) {
                $this->info("📩 Notifikasi lengkap dikirim ke Telegram.");
            } else {
                $this->warn("⚠️ Gagal mengirim notifikasi Telegram: " . $response->body());
            }
        } catch (\Throwable $e) {
            $this->warn("⚠️ Error mengirim notifikasi Telegram: " . $e->getMessage());
        }
    }
}
