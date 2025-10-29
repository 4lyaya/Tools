# ⚙️ LARAVEL PROJECT COMMANDS REFERENCE

Dokumentasi lengkap untuk semua command kustom dalam project ini.  
Semua command dirancang modular, interaktif, dan efisien buat ningkatin workflow development & deployment.

---

# 🚀 DEVELOPMENT COMMANDS

## PROJECT SERVE

| Command                                 | Deskripsi                                    |
| --------------------------------------- | -------------------------------------------- |
| `php artisan project:serve`             | Jalankan server development (dengan animasi) |
| `php artisan project:serve --port=3000` | Jalankan di port custom                      |
| `php artisan project:serve --no-npm`    | Jalankan tanpa proses NPM                    |
| `php artisan project:serve --simple`    | Jalankan dalam mode sederhana                |

---

## PROJECT SETUP

| Command                                      | Deskripsi                               |
| -------------------------------------------- | --------------------------------------- |
| `php artisan project:setup`                  | Setup project lengkap dengan animasi    |
| `php artisan project:setup --simple`         | Setup dalam mode sederhana              |
| `php artisan project:setup --no-npm --fresh` | Setup tanpa NPM dan reset database      |
| `php artisan project:setup --no-npm`         | Setup hanya composer + migrasi database |

---

## PROJECT DEPLOY

| Command                                 | Deskripsi                                                             |
| --------------------------------------- | --------------------------------------------------------------------- |
| `php artisan project:deploy`            | Jalankan proses deployment production lengkap                         |
| `php artisan project:deploy --no-build` | Deploy tanpa proses build frontend                                    |
| `php artisan project:deploy --notify`   | Deploy dengan notifikasi simulasi (bisa dihubungkan ke Discord/Slack) |

> 🔧 Command ini otomatis:
>
> -   Menjalankan `composer install --no-dev`
> -   Menonaktifkan aplikasi (`down`)
> -   Membersihkan cache lama
> -   Migrasi database dengan `--force`
> -   Build frontend (bisa dilewati)
> -   Mengaktifkan kembali aplikasi (`up`)

---

# 💾 DATABASE MANAGEMENT COMMANDS

## DB REFRESH

| Command                            | Deskripsi                          |
| ---------------------------------- | ---------------------------------- |
| `php artisan db:refresh`           | Reset database dan seed ulang data |
| `php artisan db:refresh --no-seed` | Reset database tanpa seeding       |

> ⚙️ Command ini otomatis menjalankan:
>
> -   `migrate:fresh`
> -   `db:seed` (opsional)
> -   `cache:clear`, `config:clear`, `route:clear`

---

# 🧹 MAINTENANCE COMMANDS

## LOG CLEAR

| Command                         | Deskripsi                                |
| ------------------------------- | ---------------------------------------- |
| `php artisan log:clear`         | Hapus semua file log (dengan konfirmasi) |
| `php artisan log:clear --force` | Hapus semua file log tanpa konfirmasi    |

> 🧠 Aman: hanya menghapus file log, bukan folder-nya.  
> Cocok buat maintenance rutin atau sebelum deployment.

---

# 👥 USER MANAGEMENT COMMANDS

## USER CREATE

| Command                                                          | Deskripsi                      |
| ---------------------------------------------------------------- | ------------------------------ |
| `php artisan user:create`                                        | Mode interaktif normal         |
| `php artisan user:create --quick --name="John Doe" --role=admin` | Mode cepat (non-interaktif)    |
| `php artisan user:create --name="Budi Santoso"`                  | Buat user dengan nama spesifik |

---

## USER DELETE

| Command                                           | Deskripsi                         |
| ------------------------------------------------- | --------------------------------- |
| `php artisan user:delete --role=admin`            | Hapus user berdasarkan role       |
| `php artisan user:delete --search="john"`         | Hapus berdasarkan hasil pencarian |
| `php artisan user:delete --id=123 --force`        | Hapus langsung berdasarkan ID     |
| `php artisan user:delete --limit=100 --role=guru` | Custom limit dan filter role      |

---

## USER INSPECT

| Command                                                            | Deskripsi                            |
| ------------------------------------------------------------------ | ------------------------------------ |
| `php artisan user:inspect --id=1`                                  | Tampilkan detail user berdasarkan ID |
| `php artisan user:inspect --email=admin@domain.com`                | Cari user berdasarkan email          |
| `php artisan user:inspect --search="john" --role=admin --limit=20` | Filter dengan pencarian dan role     |
| `php artisan user:inspect --role=guru --limit=50`                  | List user dengan role tertentu       |
| `php artisan user:inspect --export=json --role=admin`              | Export hasil ke format JSON          |
| `php artisan user:inspect --export=csv --limit=1000`               | Export hasil ke CSV                  |

---

# 💾 BACKUP COMMANDS

## BACKUP ALL DATA

| Command                                                          | Deskripsi                        |
| ---------------------------------------------------------------- | -------------------------------- |
| `php artisan backup:all excel`                                   | Backup data ke Excel             |
| `php artisan backup:all pdf`                                     | Backup data ke PDF               |
| `php artisan backup:all both`                                    | Backup ke kedua format           |
| `php artisan backup:all excel --compress`                        | Backup Excel dengan kompresi ZIP |
| `php artisan backup:all both --path=mybackup/ --filename=report` | Custom path & filename           |
| `php artisan backup:all excel --chunk-size=5000`                 | Optimasi untuk data besar        |

---

# 🧩 MODULE MANAGEMENT COMMANDS

## MAKE MODULE

| Command                                           | Deskripsi                               |
| ------------------------------------------------- | --------------------------------------- |
| `php artisan make:module {name} --level=basic`    | Buat modul dasar                        |
| `php artisan make:module {name} --level=advanced` | Buat modul tingkat lanjut               |
| `php artisan make:module {name} --level=premium`  | Buat modul lengkap dengan fitur premium |

---

## DELETE MODULE

| Command                                                      | Deskripsi                               |
| ------------------------------------------------------------ | --------------------------------------- |
| `php artisan delete:module Product --dry-run`                | Simulasi penghapusan (tanpa eksekusi)   |
| `php artisan delete:module Product --keep-migration`         | Hapus modul tapi simpan migrasi         |
| `php artisan delete:module Product --force`                  | Force delete tanpa konfirmasi           |
| `php artisan delete:module Product`                          | Hapus modul dengan konfirmasi           |
| `php artisan delete:module Product --force --keep-migration` | Hapus tanpa konfirmasi & simpan migrasi |

---

# 🩺 DOCTOR CHECK-UP

| Command                                | Deskripsi                   |
| -------------------------------------- | --------------------------- |
| `php artisan project:doctor`           | Cek kesehatan project       |
| `php artisan project:doctor --fix`     | Cek & auto-fix masalah      |
| `php artisan project:doctor --verbose` | Tampilkan hasil detail      |
| `php artisan project:doctor --skip-db` | Lewati pemeriksaan database |

---

# 🎯 QUICK REFERENCE BY CATEGORY

| Kategori        | Command          | Deskripsi                   |
| --------------- | ---------------- | --------------------------- |
| DEVELOPMENT     | `project:serve`  | Jalankan server development |
|                 | `project:setup`  | Setup project otomatis      |
|                 | `project:deploy` | Deployment siap produksi    |
| DATABASE        | `db:refresh`     | Reset database              |
| MAINTENANCE     | `log:clear`      | Hapus semua log             |
| USER MANAGEMENT | `user:create`    | Buat user baru              |
|                 | `user:delete`    | Hapus user                  |
|                 | `user:inspect`   | Lihat atau cari user        |
| DATA MANAGEMENT | `backup:all`     | Backup data ke Excel/PDF    |
| MODULE SYSTEM   | `make:module`    | Buat modul baru             |
|                 | `delete:module`  | Hapus modul                 |
| SYSTEM HEALTH   | `project:doctor` | Cek & perbaiki project      |

---

✨ **Catatan Akhir**
Semua command ini punya:

-   Error handling elegan
-   Animasi CLI profesional
-   Opsi fleksibel untuk semua kebutuhan dev & deploy

Gunakan dengan bijak. Satu typo bisa berarti seharian debugging.
