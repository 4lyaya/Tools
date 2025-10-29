<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class LogClearCommand extends Command
{
    protected $signature = 'log:clear {--force : Lewati konfirmasi penghapusan log}';
    protected $description = 'Menghapus semua file log di storage/logs agar bersih dan ringan.';

    public function handle(): void
    {
        $logPath = storage_path('logs');

        if (! File::exists($logPath)) {
            $this->warn('⚠️  Folder logs tidak ditemukan.');
            return;
        }

        if (! $this->option('force') && ! $this->confirm('Yakin mau hapus semua log?')) {
            $this->info('❌ Dibatalkan. Tidak ada log yang dihapus.');
            return;
        }

        $files = File::files($logPath);
        $count = count($files);

        if ($count === 0) {
            $this->info('🧹 Tidak ada log untuk dihapus. Sudah bersih.');
            return;
        }

        foreach ($files as $file) {
            File::delete($file);
        }

        $this->info("✅ {$count} file log berhasil dihapus.");
    }
}
