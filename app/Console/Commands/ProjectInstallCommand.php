<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Question\ConfirmationQuestion;
use Illuminate\Support\Facades\File;

class ProjectInstallCommand extends Command
{
    protected $signature = 'project:install
                            {packages?* : Nama package atau preset yang akan diinstall}
                            {--pkg-version= : Tentukan versi spesifik}
                            {--npm : Gunakan npm install}
                            {--composer : Gunakan composer require}
                            {--update : Update package ke versi terbaru}
                            {--interactive : Mode interaktif penuh}
                            {--dry-run : Simulasi tanpa eksekusi}
                            {--dev : Install sebagai devDependency (NPM)}
                            {--skip-confirm : Lewati konfirmasi sebelum install}
                            {--uninstall : Hapus package yang sudah diinstal}';

    protected $description = 'Instalasi & manajemen cepat package frontend & backend (Tailwind, mPDF, dsb) secara interaktif dan terkontrol.';

    protected array $presets = [
        'ui' => [
            'npm' => [
                'tailwindcss@3.4.3',
                'autoprefixer@10.4.19',
                'postcss@8.4.31',
                'flowbite@2.5.0',
                'daisyui@4.11.1',
                'alpinejs@3.14.0',
                'sweetalert2@11.10.5',
                'chart.js@4.4.1',
                'apexcharts@3.49.1',
                'lucide-react@0.363.0',
                'framer-motion@11.0.10',
            ],
        ],

        'api' => [
            'composer' => [
                'laravel/sanctum:^3.3.0',
                'spatie/laravel-permission:^6.18.0',
                'guzzlehttp/guzzle:^7.9.0',
                'fruitcake/laravel-cors:^4.0.0',
                'spatie/laravel-query-builder:^6.0.0',
                'spatie/laravel-activitylog:^4.8.0',
            ],
        ],

        'pdf' => [
            'composer' => [
                'mpdf/mpdf:^8.2.0',
                'barryvdh/laravel-dompdf:^2.0.0',
                'knplabs/knp-snappy:^1.4.0',
                'spatie/browsershot:^3.63.0',
            ],
        ],

        'auth' => [
            'composer' => [
                'laravel/breeze:^2.1.0',
                'laravel/ui:^4.4.0',
                'laravel/sanctum:^3.3.0',
                'spatie/laravel-permission:^6.18.0',
                'spatie/laravel-activitylog:^4.8.0',
            ],
        ],

        'analytics' => [
            'npm' => [
                'chart.js@4.4.1',
                'apexcharts@3.49.1',
                'sweetalert2@11.10.5',
            ],
            'composer' => [
                'maatwebsite/excel:^3.1.0',
                'spatie/laravel-analytics:^4.2.0',
            ],
        ],

        'security' => [
            'composer' => [
                'spatie/laravel-honeypot:^4.0.0',
                'beyondcode/laravel-query-detector:^2.0.0',
                'laravel/telescope:^5.0.0',
                'spatie/laravel-health:^1.12.0',
            ],
        ],

        'log_health' => [
            'composer' => [
                'spatie/laravel-activitylog:^4.8.0',
                'spatie/laravel-health:^1.12.0',
                'laravel/telescope:^5.0.0',
                'spatie/laravel-backup:^8.1.0',
            ],
        ],

        'monitoring' => [
            'composer' => [
                'spatie/laravel-schedule-monitor:^3.2.0',
                'laravel/horizon:^5.18.0',
            ],
        ],

        'testing' => [
            'composer' => [
                'pestphp/pest:^3.2.0',
                'fakerphp/faker:^1.23.0',
                'nunomaduro/collision:^8.1.0',
            ],
        ],

        'notifications' => [
            'composer' => [
                'laravel-notification-channels/telegram:^3.0.0',
                'laravel/slack-notification-channel:^3.0.0',
                'twilio/sdk:^7.10.0',
            ],
        ],

        'qr_code' => [
            'composer' => [
                'simplesoftwareio/simple-qrcode:^5.0',
                'khanamiryan/qrcode-detector-decoder:^2.0',
            ],
            'npm' => [
                'qr-scanner@^1.4.0',
                'html5-qrcode@^2.3.8',
                'qrcode@^1.5.3',
            ],
        ],

        'full' => [
            'npm' => [
                'tailwindcss@3.4.3',
                'autoprefixer@10.4.19',
                'postcss@8.4.31',
                'flowbite@2.5.0',
                'daisyui@4.11.1',
                'alpinejs@3.14.0',
                'sweetalert2@11.10.5',
                'chart.js@4.4.1',
                'apexcharts@3.49.1',
                'lucide-react@0.363.0',
                'framer-motion@11.0.10',
                'qr-scanner@^1.4.0',
                'html5-qrcode@^2.3.8',
                'qrcode@^1.5.3',
            ],
            'composer' => [
                'laravel/sanctum:^3.3.0',
                'spatie/laravel-permission:^6.18.0',
                'guzzlehttp/guzzle:^7.9.0',
                'maatwebsite/excel:^3.1.0',
                'barryvdh/laravel-dompdf:^2.0.0',
                'mpdf/mpdf:^8.2.0',
                'spatie/browsershot:^3.63.0',
                'spatie/laravel-activitylog:^4.8.0',
                'spatie/laravel-health:^1.12.0',
                'spatie/laravel-schedule-monitor:^3.2.0',
                'spatie/laravel-backup:^8.1.0',
                'laravel/telescope:^5.0.0',
                'laravel-notification-channels/telegram:^3.0.0',
                'laravel/slack-notification-channel:^3.0.0',
                'pestphp/pest:^3.2.0',
                'fakerphp/faker:^1.23.0',
                'nunomaduro/collision:^8.1.0',
                'simplesoftwareio/simple-qrcode:^5.0',
                'khanamiryan/qrcode-detector-decoder:^2.0',
            ],
        ],
    ];

    public function handle(): void
    {
        if ($this->option('uninstall')) {
            $this->uninstallPackages();
            return;
        }

        $interactive = $this->option('interactive') || empty($this->argument('packages'));

        if ($interactive) {
            $this->interactiveMode();
        } else {
            $this->directMode();
        }
    }

    protected function interactiveMode(): void
    {
        $helper = $this->getHelper('question');
        $presets = array_keys($this->presets);

        do {
            $this->info("\n🎯 <comment>PILIH PRESET INSTALASI</comment>");
            $this->line("═══════════════════════════════════════");

            $presetQuestion = new ChoiceQuestion(
                'Pilih preset instalasi (bisa lebih dari satu):',
                $presets,
                0
            );
            $presetQuestion->setMultiselect(true);
            $selectedPresets = $helper->ask($this->input, $this->output, $presetQuestion);

            $this->info("\n📋 <comment>PRESET YANG DIPILIH:</comment>");
            foreach ($selectedPresets as $preset) {
                $this->line("   • {$preset}");
            }

            $confirmQuestion = new ConfirmationQuestion(
                "\n" . '🎯 Apakah Anda sudah selesai memilih? (y=yes, n=no) [Y/n] ',
                true
            );

            $confirmed = $helper->ask($this->input, $this->output, $confirmQuestion);

            if ($confirmed) {
                break;
            } else {
                $this->info("🔄 Mengulang pemilihan preset...");
            }
        } while (true);

        foreach ($selectedPresets as $preset) {
            $this->installPresetInteractive($preset);
        }

        $this->info('🎉 Instalasi interaktif selesai.');
    }

    protected function installPresetInteractive(string $preset): void
    {
        $this->line("\n📦 Preset terpilih: <info>{$preset}</info>");
        $this->line("───────────────────────────────────");

        $data = $this->presets[$preset] ?? null;
        if (!$data) {
            $this->warn("Preset {$preset} tidak ditemukan.");
            return;
        }

        $helper = $this->getHelper('question');

        foreach ($data as $type => $packages) {
            $this->line("\n🔹 <comment>Tipe: {$type}</comment>");

            // Pagination untuk packages
            $pageSize = 10;
            $totalPages = ceil(count($packages) / $pageSize);
            $selectedPackages = [];

            for ($page = 0; $page < $totalPages; $page++) {
                $start = $page * $pageSize;
                $pagePackages = array_slice($packages, $start, $pageSize);

                $this->info("\n📄 Halaman " . ($page + 1) . " dari {$totalPages}");

                $choices = array_merge($pagePackages, ['📜 Halaman berikutnya', '🟢 Install semua di halaman ini']);

                if ($page > 0) {
                    array_unshift($choices, '⬅️ Kembali ke halaman sebelumnya');
                }

                $question = new ChoiceQuestion(
                    "Pilih package {$type} (halaman " . ($page + 1) . " dari {$totalPages}):",
                    $choices
                );
                $question->setMultiselect(true);

                $selected = $helper->ask($this->input, $this->output, $question);

                if (in_array('📜 Halaman berikutnya', $selected)) {
                    continue; // Lanjut ke halaman berikutnya
                }

                if (in_array('⬅️ Kembali ke halaman sebelumnya', $selected)) {
                    $page = max(0, $page - 2); // Kembali ke halaman sebelumnya
                    continue;
                }

                if (in_array('🟢 Install semua di halaman ini', $selected)) {
                    $selectedPackages = array_merge($selectedPackages, $pagePackages);
                } else {
                    // Filter hanya package yang dipilih (bukan opsi navigasi)
                    $packageSelections = array_filter($selected, function ($item) use ($pagePackages) {
                        return in_array($item, $pagePackages);
                    });
                    $selectedPackages = array_merge($selectedPackages, $packageSelections);
                }

                // Konfirmasi untuk melanjutkan atau berhenti di halaman ini
                if ($page < $totalPages - 1) {
                    $continueQuestion = new ConfirmationQuestion(
                        "\n" . '🎯 Lanjut ke halaman berikutnya? (y=yes, n=no) [Y/n] ',
                        true
                    );
                    $continue = $helper->ask($this->input, $this->output, $continueQuestion);

                    if (!$continue) {
                        break;
                    }
                }
            }

            // Konfirmasi final sebelum install
            if (!empty($selectedPackages)) {
                $this->info("\n📋 <comment>PACKAGE YANG AKAN DIINSTAL ({$type}):</comment>");
                foreach ($selectedPackages as $pkg) {
                    $this->line("   • {$pkg}");
                }

                $finalConfirm = new ConfirmationQuestion(
                    "\n" . '🎯 Apakah Anda yakin ingin menginstal package di atas? (y=yes, n=no) [Y/n] ',
                    true
                );

                $confirmed = $helper->ask($this->input, $this->output, $finalConfirm);

                if ($confirmed) {
                    foreach ($selectedPackages as $pkg) {
                        $this->installPackage($pkg, $type);
                    }
                } else {
                    $this->info("⏭️  Melewati instalasi package {$type} untuk preset {$preset}");
                }
            } else {
                $this->info("ℹ️  Tidak ada package {$type} yang dipilih untuk preset {$preset}");
            }
        }
    }

    protected function directMode(): void
    {
        $packages = $this->argument('packages');

        foreach ($packages as $pkg) {
            if (isset($this->presets[$pkg])) {
                $this->installPresetInteractive($pkg);
            } else {
                $this->installSingle($pkg);
            }
        }

        $this->info('✅ Semua package berhasil diproses.');
    }

    protected function installSingle(string $pkg): void
    {
        if ($this->option('composer')) {
            $this->installPackage($pkg, 'composer');
        } elseif ($this->option('npm')) {
            $this->installPackage($pkg, 'npm');
        } else {
            $this->error("Tentukan tipe instalasi untuk {$pkg} (--npm atau --composer).");
        }
    }

    protected function installPackage(string $pkg, string $type): void
    {
        $cmd = match ($type) {
            'npm' => $this->option('dev')
                ? ['npm', 'install', $pkg, '-D']
                : ['npm', 'install', $pkg],
            'composer' => $this->option('update')
                ? ['composer', 'update', $pkg]
                : ['composer', 'require', $pkg],
            default => null,
        };

        if (!$cmd) return;

        $this->line("🔧 Menjalankan: <comment>" . implode(' ', $cmd) . "</comment>");

        if ($this->option('dry-run')) {
            $this->info("[Dry Run] Tidak dijalankan: " . implode(' ', $cmd));
            return;
        }

        $process = new Process($cmd, base_path());
        $process->setTimeout(7200);

        try {
            $process->run(function ($type, $buffer) {
                echo $buffer;
            });

            if ($process->isSuccessful()) {
                $this->info("✅ Sukses: {$pkg}");
                File::append(storage_path('logs/project-install.log'), "[OK] {$pkg}\n");
            } else {
                $this->error("❌ Gagal: {$pkg}");
                File::append(storage_path('logs/project-install.log'), "[FAIL] {$pkg}\n");
            }
        } catch (\Throwable $e) {
            $this->error("💥 Error saat eksekusi {$pkg}: {$e->getMessage()}");
            File::append(storage_path('logs/project-install.log'), "[ERROR] {$pkg} => {$e->getMessage()}\n");
        }
    }

    protected function uninstallPackages(): void
    {
        $helper = $this->getHelper('question');

        $choices = [
            'npm' => $this->getInstalledNpmPackages(),
            'composer' => $this->getInstalledComposerPackages(),
        ];

        $totalPackages = count($choices['npm']) + count($choices['composer']);

        if ($totalPackages === 0) {
            $this->warn("❌ Tidak ada package yang terdeteksi untuk diuninstall.");
            return;
        }

        $this->info("\n🗑️  <comment>MODE UNINSTALL PACKAGE</comment>");
        $this->line("═══════════════════════════════════════");

        foreach ($choices as $type => $packages) {
            if (empty($packages)) {
                $this->info("ℹ️  Tidak ada package {$type} yang terdeteksi.");
                continue;
            }

            $this->info("\n📦 <comment>PACKAGE {$type} YANG TERINSTAL:</comment>");

            // Pagination untuk uninstall
            $pageSize = 10;
            $totalPages = ceil(count($packages) / $pageSize);
            $packagesToUninstall = [];

            for ($page = 0; $page < $totalPages; $page++) {
                $start = $page * $pageSize;
                $pagePackages = array_slice($packages, $start, $pageSize);

                $this->info("\n📄 Halaman " . ($page + 1) . " dari {$totalPages}");

                $choicesWithNav = array_merge($pagePackages, ['📜 Halaman berikutnya', '🧹 Hapus semua di halaman ini']);

                if ($page > 0) {
                    array_unshift($choicesWithNav, '⬅️ Kembali ke halaman sebelumnya');
                }

                $question = new ChoiceQuestion(
                    "Pilih package {$type} yang ingin dihapus (halaman " . ($page + 1) . " dari {$totalPages}):",
                    $choicesWithNav
                );
                $question->setMultiselect(true);

                $selected = $helper->ask($this->input, $this->output, $question);

                if (in_array('📜 Halaman berikutnya', $selected)) {
                    continue; // Lanjut ke halaman berikutnya
                }

                if (in_array('⬅️ Kembali ke halaman sebelumnya', $selected)) {
                    $page = max(0, $page - 2); // Kembali ke halaman sebelumnya
                    continue;
                }

                if (in_array('🧹 Hapus semua di halaman ini', $selected)) {
                    $packagesToUninstall = array_merge($packagesToUninstall, $pagePackages);
                } else {
                    // Filter hanya package yang dipilih (bukan opsi navigasi)
                    $packageSelections = array_filter($selected, function ($item) use ($pagePackages) {
                        return in_array($item, $pagePackages);
                    });
                    $packagesToUninstall = array_merge($packagesToUninstall, $packageSelections);
                }

                // Konfirmasi untuk melanjutkan atau berhenti di halaman ini
                if ($page < $totalPages - 1) {
                    $continueQuestion = new ConfirmationQuestion(
                        "\n" . '🎯 Lanjut ke halaman berikutnya? (y=yes, n=no) [Y/n] ',
                        true
                    );
                    $continue = $helper->ask($this->input, $this->output, $continueQuestion);

                    if (!$continue) {
                        break;
                    }
                }
            }

            // Konfirmasi final sebelum uninstall
            if (!empty($packagesToUninstall)) {
                $this->info("\n📋 <comment>PACKAGE YANG AKAN DIHAPUS ({$type}):</comment>");
                foreach ($packagesToUninstall as $pkg) {
                    $this->line("   • {$pkg}");
                }

                $finalConfirm = new ConfirmationQuestion(
                    "\n" . '🎯 Apakah Anda yakin ingin menghapus package di atas? (y=yes, n=no) [y/N] ',
                    false
                );

                $confirmed = $helper->ask($this->input, $this->output, $finalConfirm);

                if ($confirmed) {
                    foreach ($packagesToUninstall as $pkg) {
                        $this->uninstallPackage($pkg, $type);
                    }
                } else {
                    $this->info("⏭️  Melewati penghapusan package {$type}");
                }
            } else {
                $this->info("ℹ️  Tidak ada package {$type} yang dipilih untuk dihapus");
            }
        }

        $this->info("\n🧩 Proses uninstall selesai.");
    }

    protected function uninstallPackage(string $pkg, string $type): void
    {
        $cmd = match ($type) {
            'npm' => ['npm', 'uninstall', $pkg],
            'composer' => ['composer', 'remove', $pkg],
            default => null,
        };

        if (!$cmd) return;

        $this->line("🧹 Menghapus: <comment>" . implode(' ', $cmd) . "</comment>");

        $process = new Process($cmd, base_path());
        $process->setTimeout(7200);
        $process->run(function ($type, $buffer) {
            echo $buffer;
        });

        if ($process->isSuccessful()) {
            $this->info("✅ Terhapus: {$pkg}");
            File::append(storage_path('logs/project-install.log'), "[UNINSTALLED] {$pkg}\n");
        } else {
            $this->error("❌ Gagal hapus: {$pkg}");
        }
    }

    protected function getInstalledNpmPackages(): array
    {
        $packageJson = base_path('package.json');
        if (!File::exists($packageJson)) return [];

        $data = json_decode(File::get($packageJson), true);
        return array_keys(($data['dependencies'] ?? []) + ($data['devDependencies'] ?? []));
    }

    protected function getInstalledComposerPackages(): array
    {
        $composerLock = base_path('composer.lock');
        if (!File::exists($composerLock)) return [];

        $data = json_decode(File::get($composerLock), true);
        $packages = array_merge($data['packages'] ?? [], $data['packages-dev'] ?? []);

        return array_column($packages, 'name');
    }
}
