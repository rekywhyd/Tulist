# Tulist — Aplikasi Manajemen Tugas & Kolaborasi Workspace

**Tulist** adalah aplikasi web manajemen tugas harian dan kolaborasi tim berbasis **Laravel 12**. Aplikasi ini membantu pengguna mengelola jadwal tugas pribadi maupun bersama tim dalam *workspace*, lengkap dengan prioritas, lampiran file, komentar `@mention`, tampilan kalender, laporan riwayat siap cetak, serta pengingat otomatis melalui notifikasi aplikasi dan email.

---

## Daftar Isi

- [Teknologi yang Digunakan](#teknologi-yang-digunakan)
- [Fitur Utama](#fitur-utama)
- [Persyaratan Sistem](#persyaratan-sistem)
- [Panduan Instalasi](#panduan-instalasi)
- [Konfigurasi Tambahan](#konfigurasi-tambahan)
  - [Google OAuth (Login dengan Google)](#1-konfigurasi-google-oauth-opsional)
  - [Email SMTP (Verifikasi, Undangan & Pengingat)](#2-konfigurasi-email-smtp)
  - [Scheduler Pengingat Otomatis](#3-scheduler-pengingat-otomatis)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Panduan Penggunaan & Rute Utama](#panduan-penggunaan--rute-utama)
- [Struktur Proyek](#struktur-proyek)
- [Pengujian](#pengujian)
- [Troubleshooting](#troubleshooting)
- [Lisensi](#lisensi)

---

## Teknologi yang Digunakan

| Komponen | Teknologi / Paket |
| --- | --- |
| **Backend Framework** | PHP ^8.2, Laravel Framework ^12.0 |
| **Autentikasi** | Laravel Breeze ^2.3 (Email Verification & Custom Password Reset), Laravel Socialite ^5.27 (Google OAuth) |
| **Frontend** | Blade Templates, Tailwind CSS ^3.1, Alpine.js ^3.4, Font Awesome ^7.1 |
| **Build Tool** | Vite ^6.0 (`laravel-vite-plugin`), PostCSS, Autoprefixer |
| **Task Scheduling & Mail** | Laravel Scheduler (`routes/console.php`), Laravel Mail (`SMTP` / `log`) |
| **Database** | MySQL / PostgreSQL / SQLite |
| **Testing & Dev Tools** | PHPUnit ^11.5, Laravel Pail, Laravel Pint, Concurrently |

---

## Fitur Utama

### 1. Manajemen Tugas Lanjutan
- **Detail Tugas Lengkap**: Judul, deskripsi, tanggal jatuh tempo (`due_date`), waktu mulai (`start_time`), waktu selesai (`end_time`), serta tingkat prioritas (**Urgent**, **High**, **Normal**, **Low**).
- **Kategorisasi Otomatis di Dashboard (`/home`)**:
  - **Today**: Tugas yang jatuh tempo hari ini dan belum melewati `end_time`.
  - **Tomorrow**: Tugas yang jatuh tempo besok.
  - **Upcoming**: Tugas untuk hari-hari berikutnya.
  - **Overdue**: Tugas yang belum selesai dan sudah melewati tanggal jatuh tempo atau melewati `end_time` pada hari ini.
  - **History**: Tugas yang telah ditandai selesai (`completed_at`).
- **Pengurutan Hirarki (`orderedHierarchy`)**: Tugas diurutkan otomatis berdasarkan status penyelesaian, kedekatan tenggat (`due_date`, `start_time`, `end_time`), dan prioritas (`Urgent` → `High` → `Normal` → `Low`).
- **Lampiran File (Attachments)**: Unggah banyak lampiran sekaligus per tugas (format: `jpg`, `jpeg`, `png`, `webp`, `pdf`, `doc`, `docx`, `xls`, `xlsx`, `ppt`, `pptx`, maksimal 10 MB per file).
- **Aksi Cepat & Pencarian**: Pencarian tugas *real-time* berdasarkan judul/deskripsi (`/tasks/search`), duplikasi tugas beserta penyalinan file lampirannya (`/tasks/{id}/duplicate`), serta edit/hapus tugas dengan pemeriksaan hak akses.

### 2. Workspace & Kolaborasi Tim (RBAC)
- **Multi-Workspace**: Satu tugas dapat ditautkan ke satu atau beberapa workspace sekaligus (`task_workspace`), atau disimpan sebagai tugas pribadi.
- **Undangan Anggota**: Undang anggota baru ke workspace melalui email (mendukung pengiriman email via `WorkspaceInvitationMail` dan notifikasi dalam aplikasi untuk menerima/menolak undangan).
- **Role-Based Access Control (RBAC)**:
  - Pembuat workspace otomatis menjadi **Admin**.
  - **Admin** dapat mengubah informasi workspace, menghapus workspace, mengundang/menghapus anggota, mengubah peran anggota (`admin` / `member`), serta memodifikasi semua tugas di dalam workspace.
  - **Member** dapat melihat tugas di workspace, berdiskusi di komentar, dan memodifikasi tugas yang dibuatnya sendiri.
- **Pelacakan Tugas Belum Dibaca**: Indikator tugas baru/belum dibaca per workspace (`task_reads` & `last_viewed_at`) lengkap dengan aksi tandai sudah dibaca.

### 3. Komentar Tugas & `@Mentions`
- **Diskusi Per Tugas**: Tambahkan komentar saat membuat tugas baru (*Initial Comments*) maupun di modal detail/edit tugas.
- **Autocomplete `@mention`**: Ketik `@` untuk memunculkan daftar saran anggota workspace terkait dan kirim notifikasi mention otomatis ke pengguna yang disebut.

### 4. Tampilan Jadwal / Kalender (`/schedule`)
- Visualisasi tugas dalam **kalender bulanan** interaktif (navigasi bulan dan tahun).
- Pengelompokan daftar tugas **Today**, **Upcoming**, **All**, dan **Completed** langsung di halaman jadwal.

### 5. Sistem Pengingat Otomatis & Notifikasi
- **Panel Notifikasi In-App**: Menampilkan jumlah notifikasi belum dibaca, notifikasi mention, undangan workspace (tombol *Accept* / *Decline*), dan pengingat tugas, dengan aksi tandai semua sudah dibaca atau hapus semua.
- **Pengingat Jadwal Tugas (`notifications:send-due-reminders`)**: Perintah Artisan yang berjalan setiap 10 menit untuk mengirim notifikasi in-app dan email (`TaskDueReminderMail`) pada 3 kondisi:
  1. **1 hari sebelum `start_time`** (`start_1_day`)
  2. **1 jam sebelum `start_time`** (`start_1_hour`)
  3. **1 jam sebelum `end_time`** (`end_1_hour`)

### 6. Laporan Riwayat, Profil, Bantuan & Onboarding
- **Laporan Riwayat (`/history/report`)**: Rekap tugas yang telah selesai, dapat difilter berdasarkan workspace, dicetak langsung / disimpan ke PDF (`window.print`), serta opsi bersihkan riwayat (*Clear History*) untuk tugas yang berhak dimodifikasi.
- **Manajemen Profil (`/profile`)**: Ubah nama, email, password, hapus akun, serta unggah/hapus foto profil (maksimal 2 MB).
- **Onboarding Tour Interaktif**: Panduan bertahap untuk pengguna baru yang melacak progres penyelesaian di halaman `home`, `schedule`, `workspace`, `workspace_selected`, `profile`, `help`, dan `privacy`.
- **Pusat Bantuan & Kebijakan (`/help`, `/privacy`, `/about`, `/contact`)**: Formulir bantuan mengirim laporan kendala langsung ke email admin (`HelpRequestMail`).

---

## Persyaratan Sistem

Pastikan perangkat Anda sudah terpasang:
- **PHP** >= 8.2 (beserta ekstensi umum Laravel seperti `pdo_mysql`/`pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `json`)
- **Composer**
- **Node.js** >= 18 & **npm**
- **Database**: MySQL, PostgreSQL, atau SQLite

Verifikasi versi tool yang terpasang:
```bash
php --version
composer --version
node --version
npm --version
```

---

## Panduan Instalasi

### 1. Clone Repository
```bash
git clone <URL_REPOSITORY_ANDA>
cd laravel_todolist
```

### 2. Install Dependensi PHP & JavaScript
```bash
composer install
npm install
```

### 3. Konfigurasi File `.env`
Jika file `.env` belum ada (atau tersedia `.env.example`), buat file `.env` pada root proyek dan pastikan konfigurasi utama seperti berikut:

```env
APP_NAME=Tulist
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_TIMEZONE=Asia/Jakarta
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tulist
DB_USERNAME=root
DB_PASSWORD=
```

> **Alternatif SQLite (Development Cepat):**
> ```env
> DB_CONNECTION=sqlite
> ```
> Lalu buat file kosong `database/database.sqlite` sebelum menjalankan migrasi.

### 4. Generate Application Key & Storage Link
```bash
php artisan key:generate
php artisan storage:link
```
> **Penting:** `php artisan storage:link` wajib dijalankan agar foto profil (`storage/app/public/profile-photos`) dan lampiran tugas (`storage/app/public/task_attachments`) dapat diakses dari browser melalui `/storage/...`.

### 5. Jalankan Migrasi Database
```bash
php artisan migrate
```

### 6. Build Assets Frontend
Untuk mode development:
```bash
npm run dev
```
Untuk mode production:
```bash
npm run build
```

---

## Konfigurasi Tambahan

### 1. Konfigurasi Google OAuth (Opsional)
Agar tombol **Login with Google** berfungsi:
1. Buka [Google Cloud Console](https://console.cloud.google.com/) dan buat atau pilih proyek.
2. Konfigurasikan **OAuth consent screen**, lalu buka **Credentials** → **Create Credentials** → **OAuth client ID** (*Web application*).
3. Tambahkan **Authorized redirect URI**:
   - `http://127.0.0.1:8000/auth/google/callback` (atau sesuaikan dengan `APP_URL` Anda).
4. Tambahkan kredensial berikut ke `.env`:

```env
GOOGLE_CLIENT_ID=your_google_client_id
GOOGLE_CLIENT_SECRET=your_google_client_secret
GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/auth/google/callback
```

### 2. Konfigurasi Email SMTP
Karena aplikasi menggunakan verifikasi email (`MustVerifyEmail`), reset password, undangan workspace, formulir bantuan, dan email pengingat tenggat tugas, atur konfigurasi mail di `.env`.

Contoh menggunakan **Gmail SMTP** (dengan *App Password* dari akun Google yang sudah mengaktifkan *2-Step Verification*):
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your_gmail@gmail.com
MAIL_PASSWORD=your_16_char_app_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=your_gmail@gmail.com
MAIL_FROM_NAME="${APP_NAME}"
```

> Untuk pengujian lokal tanpa mengirim email sungguhan, gunakan `MAIL_MAILER=log` (email tercatat di `storage/logs/laravel.log`) atau layanan sandbox seperti Mailtrap.

### 3. Scheduler Pengingat Otomatis
Di `routes/console.php`, command `notifications:send-due-reminders` dijadwalkan berjalan setiap 10 menit (`everyTenMinutes()`).

- **Jalankan manual (untuk testing):**
  ```bash
  php artisan notifications:send-due-reminders
  ```
- **Mode Development (berjalan terus di terminal):**
  ```bash
  php artisan schedule:work
  ```
- **Mode Production (Linux Cron):**
  ```cron
  * * * * * cd /path/to/laravel_todolist && php artisan schedule:run >> /dev/null 2>&1
  ```

---

## Menjalankan Aplikasi

### Opsi A — Menjalankan Semua Service Sekaligus (Direkomendasikan untuk Development)
`composer.json` sudah menyediakan script `dev` yang menjalankan Laravel server, queue listener, log viewer (`pail`), dan Vite secara bersamaan:
```bash
composer run dev
```
Jika ingin pengingat tugas berjalan otomatis selama development, buka terminal terpisah dan jalankan:
```bash
php artisan schedule:work
```

### Opsi B — Menjalankan Secara Terpisah
Terminal 1 (Backend):
```bash
php artisan serve
```
Terminal 2 (Frontend Vite):
```bash
npm run dev
```

Akses aplikasi di `http://localhost:8000` (atau `http://127.0.0.1:8000`).

---

## Panduan Penggunaan & Rute Utama

| Rute | Deskripsi | Akses |
| --- | --- | --- |
| `/` | Halaman landing (*welcome*) | Publik |
| `/about`, `/contact` | Halaman informasi & kontak | Publik |
| `/auth/google` | Login/registrasi menggunakan akun Google | Publik |
| `/home` | Dashboard utama tugas (Today, Tomorrow, Upcoming, Overdue, History) | Auth + Verified |
| `/schedule` | Kalender bulanan dan pengelompokan jadwal tugas | Auth + Verified |
| `/workspace` | Daftar workspace, undangan, manajemen anggota/peran, dan tugas tim | Auth + Verified |
| `/history/report` | Laporan tugas selesai dengan filter workspace dan dukungan cetak/PDF | Auth + Verified |
| `/profile` | Pengaturan profil, foto profil, password, dan penghapusan akun | Auth + Verified |
| `/help`, `/privacy` | Halaman bantuan (kirim tiket ke email admin) dan kebijakan privasi | Auth |

### Alur Kerja Singkat
1. **Daftar & Verifikasi**: Buat akun melalui `/register` (atau login dengan Google). Pastikan verifikasi email selesai agar bisa mengakses dashboard.
2. **Buat Tugas**: Klik tombol **New Task**, lalu isi field wajib bertanda `*` (**Title**, **Due Date**, **Start Time**, **End Time**, **Priority**). Anda juga bisa menambahkan **Description**, memilih **Workspaces**, mengunggah **Attachments**, dan menulis **Initial Comments**.
3. **Kolaborasi di Workspace**: Buat workspace di `/workspace`, undang anggota via email, dan kelola peran **Admin** atau **Member**. Gunakan `@` pada komentar tugas untuk melakukan *mention*.
4. **Pantau Jadwal & Laporan**: Gunakan `/schedule` untuk memantau kalender bulanan dan `/history/report` untuk mencetak rekap tugas selesai.

---

## Struktur Proyek

```text
laravel_todolist/
├── app/
│   ├── Console/Commands/
│   │   └── SendDueReminders.php         # Command pengingat tugas otomatis (in-app & email)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/                    # Autentikasi Breeze & GoogleAuthController
│   │   │   ├── NotificationController.php
│   │   │   ├── OnboardingController.php
│   │   │   ├── PageController.php       # Halaman about, contact, help, privacy
│   │   │   ├── ProfileController.php    # Profil & foto profil
│   │   │   ├── TaskCommentController.php# Komentar tugas & @mentions
│   │   │   ├── TaskController.php       # CRUD tugas, lampiran, duplikasi, jadwal, laporan
│   │   │   └── WorkspaceController.php  # Workspace, undangan, & RBAC anggota
│   │   └── Middleware/                  # RoleMiddleware, SetLocale
│   ├── Mail/                            # HelpRequestMail, TaskDueReminderMail, WorkspaceInvitationMail
│   ├── Models/                          # User, Task, TaskAttachment, TaskComment, TaskView, Workspace, WorkspaceInvitation, Notification
│   └── Notifications/                   # CustomResetPassword
├── config/                              # Konfigurasi app, auth, mail, services (Google OAuth), dll.
├── database/
│   └── migrations/                      # Skema tabel users, tasks, task_attachments, workspaces, task_comments, notifications, dll.
├── public/                              # Entry point publik & symlink storage
├── resources/
│   ├── css/ & js/                       # Sumber asset Tailwind CSS & Alpine.js
│   └── views/
│       ├── auth/                        # Halaman login, register, reset password, verifikasi email
│       ├── components/                  # Komponen Blade & onboarding-tour.blade.php
│       ├── emails/                      # Template email pengingat, undangan workspace, bantuan, verifikasi
│       ├── layouts/                     # Sidebar, navigation, notification-panel, dashboard layout
│       ├── profile/                     # Tampilan edit profil
│       ├── reports/                     # history.blade.php (laporan riwayat siap cetak)
│       ├── home.blade.php               # Dashboard tugas utama
│       ├── schedule.blade.php           # Tampilan kalender & jadwal
│       └── workspace.blade.php          # Halaman manajemen workspace & kolaborasi
├── routes/
│   ├── auth.php                         # Rute autentikasi Laravel Breeze
│   ├── console.php                      # Penjadwalan notifications:send-due-reminders (tiap 10 menit)
│   └── web.php                          # Rute web utama aplikasi
├── tests/                               # Feature & Unit tests (PHPUnit)
├── composer.json
├── package.json
└── vite.config.js
```

---

## Pengujian

Jalankan test suite menggunakan PHPUnit / Artisan:
```bash
php artisan test
```

Untuk merapikan format kode PHP dengan Laravel Pint:
```bash
./vendor/bin/pint
```

---

## Troubleshooting

- **Lampiran tugas atau foto profil tidak tampil (404):**
  Pastikan storage symlink sudah dibuat dengan `php artisan storage:link` dan hak akses tulis tersedia pada folder `storage/` dan `bootstrap/cache/`.
- **Error Vite manifest / CSS & JS tidak termuat:**
  Jalankan `npm run build` (untuk production) atau pastikan `npm run dev` sedang berjalan (untuk development).
- **Email verifikasi atau pengingat tidak terkirim:**
  Periksa konfigurasi `MAIL_*` di `.env` dan cek log error di `storage/logs/laravel.log`. Pastikan `php artisan schedule:work` (atau cron `schedule:run`) aktif agar pengingat otomatis berjalan.
- **Google OAuth error `redirect_uri_mismatch`:**
  Pastikan nilai `GOOGLE_REDIRECT_URI` di `.env` persis sama dengan *Authorized redirect URI* di Google Cloud Console serta host yang Anda akses (`localhost` vs `127.0.0.1`).
- **Error "Class not found" setelah update dependensi:**
  Jalankan `composer dump-autoload`.

---

## Lisensi

Proyek ini menggunakan lisensi **MIT**.
