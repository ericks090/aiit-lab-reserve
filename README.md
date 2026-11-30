# AIIT Lab Reserve (UKRIDA LabReserve)

**AIIT Lab Reserve** (*UKRIDA LabReserve*) adalah aplikasi web sistem reservasi jadwal, manajemen penggunaan komputer, dan pencatatan kegiatan (*logbook*) laboratorium yang dilengkapi dengan autentikasi biometrik **pengenalan wajah (*Facial Recognition*)** serta **deteksi kedipan mata (*Eye-Blink Liveness Detection*)**.

Sistem ini dirancang untuk mempermudah alur peminjaman fasilitas laboratorium komputer oleh Dosen maupun Tim Mahasiswa, mempercepat proses persetujuan jadwal melalui verifikasi wajah otomatis (*Instant Auto-Approval*), serta memastikan keabsahan kehadiran pengguna saat mengisi catatan kegiatan laboratorium.

---

## Fitur Utama

### 1. Autentikasi Bertahap & Biometrik Wajah
- **Registrasi Akun dengan Perekaman Wajah (`/register`):** Pendaftaran pengguna baru mewajibkan pemindaian wajah melalui kamera untuk mengekstrak vektor biometrik 128-dimensi sekaligus menyimpan *snapshot* wajah sebagai foto profil secara otomatis.
- **Login 2 Tahap Program Studi (`/login` → `/login/select`):** Pengguna masuk menggunakan kredensial email Program Studi pada tahap pertama, lalu memilih akun masing-masing dan memverifikasi wajah pada tahap kedua.
- **Pendaftaran Wajah Perdana (*First-Time Enrollment*):** Menyediakan alur *fallback* perekaman wajah langsung saat login bagi akun lama yang belum memiliki data *face descriptor*.
- **Portal Login Administrator (`/admin/login`):** Halaman autentikasi terpisah khusus pengelola/laboran menggunakan email dan kata sandi.

### 2. Eye-Blink Liveness Detection (Anti-Spoofing)
- Mengimplementasikan kalibrasi dinamis *Eye Aspect Ratio* (`baselineEAR`) berdasarkan 68 titik *facial landmarks* secara *real-time* di sisi klien.
- Mewajibkan pengguna berkedip secara alami di depan kamera sebelum ekstraksi *descriptor* dilakukan, sehingga mencegah penyalahgunaan menggunakan foto statis atau layar ponsel.
- Pencocokan identitas dilakukan di sisi server menggunakan perhitungan **Euclidean Distance** terhadap vektor 128-dimensi dengan ambang batas ketat (`threshold <= 0.45`).

### 3. Kalender Interaktif & Reservasi Laboratorium
- **Kalender Jadwal Mingguan & Harian (`/calendar`):** Menampilkan jadwal pemakaian ruang dan ketersediaan unit komputer (`PC-01` s/d `PC-09`) secara visual dan interaktif.
- **Fleksibilitas Mode Peminjaman:** Mendukung peminjaman *Komputer Saja*, *Ruang + Komputer*, *Ruang Berbagi*, maupun *Ruang Eksklusif*.
- **Dua Metode Persetujuan:**
  - *Reservasi Biasa:* Berstatus *Pending* dan menunggu tinjauan manual Administrator.
  - *Reservasi Instan (Verifikasi Wajah):* Langsung berstatus *Approved* secara otomatis setelah pemindaian wajah pemesan terverifikasi.

### 4. Logbook Penggunaan Laboratorium Terverifikasi
- Pencatatan progres kegiatan praktikum/riset serta pelaporan instalasi perangkat lunak tambahan pada setiap sesi reservasi (`/logbook` dan detail reservasi).
- Dilengkapi modal verifikasi wajah + *liveness check* sebelum catatan *logbook* disimpan sebagai bukti kehadiran sesi.

### 5. Panel Manajemen Administrator & Pelaporan PDF
- **Manajemen Pengajuan & Infrastruktur (`/admin/*`):** Persetujuan, penolakan, dan penyelesaian sesi reservasi, pengaturan status unit PC (*online*, *maintenance*, *offline*), serta pengelolaan data Dosen, Tim Mahasiswa, Program Studi, dan jam operasional laboratorium.
- **Laporan & Audit Log (`/admin/reports` & `/admin/audit-log`):** Rekapitulasi penggunaan laboratorium serta jejak audit aktivitas sistem (termasuk riwayat pendaftaran dan verifikasi wajah) yang dapat diekspor ke format **PDF**.

---

## Tech Stack

| Komponen | Teknologi / Versi |
|---|---|
| **Bahasa & Backend** | PHP `^8.2`, Laravel Framework `^12.0` |
| **Frontend & UI** | Blade Templates, Livewire `^4.3`, Alpine.js `^3.15`, Tailwind CSS `^3.1`, Vite `^7.0` |
| **Biometrik & Computer Vision** | `@vladmandic/face-api` (`TinyFaceDetector`, `FaceLandmark68TinyNet` / `FaceLandmark68Net`, `FaceRecognitionNet` 128-D) + *Euclidean Distance Matching* |
| **Ekspor Dokumen** | `barryvdh/laravel-dompdf` (cetak laporan & audit log PDF) |
| **Basis Data** | MariaDB `11` / MySQL |
| **Lingkungan & Deployment** | Docker & Docker Compose (`app`, `db`, `phpmyadmin`) |

---

## Prasyarat & Cara Menjalankan Proyek

> **Catatan Kamera & Model AI:** Fitur pemindaian wajah membutuhkan izin akses *webcam* pada browser (akses melalui `http://localhost:8000` agar WebRTC `getUserMedia` diizinkan oleh browser) serta koneksi internet untuk memuat bobot model `@vladmandic/face-api` dari CDN.

### Opsi A: Menggunakan Docker Compose (Direkomendasikan)

Prasyarat: **Docker Desktop** (atau Docker Engine + Compose plugin) sudah terpasang dan berjalan.

1. **Clone repository dan masuk ke direktori proyek:**
   ```bash
   git clone https://github.com/ericks090/aiit-lab-reserve.git
   cd aiit-lab-reserve
   ```

2. **Siapkan file environment untuk container Docker (`.env.docker`):**
   Salin `.env.example` menjadi `.env.docker` (file ini di-*mount* secara *read-only* oleh `docker-compose.yml` ke dalam container):
   ```bash
   cp .env.example .env.docker
   ```
   *(Pada Windows PowerShell gunakan `Copy-Item .env.example .env.docker`.)*
   Buka file `.env.docker` dan pastikan `APP_KEY` sudah terisi (jika belum memiliki PHP di host untuk `php artisan key:generate`, Anda dapat menghasilkan key acak 32-byte base64 dengan perintah berikut atau mengisinya secara manual):
   ```bash
   # Linux / macOS / Git Bash:
   sed -i "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" .env.docker
   ```
   *(Pada Windows PowerShell: `(Get-Content .env.docker) -replace '^APP_KEY=.*$', ('APP_KEY=base64:' + [Convert]::ToBase64String((1..32 | ForEach-Object { Get-Random -Max 256 }))) | Set-Content .env.docker`. Koneksi database akan otomatis diarahkan ke service `db` oleh `docker-compose.yml`.)*

3. **Bangun dan jalankan seluruh container:**
   ```bash
   docker compose up -d --build
   ```
   Saat pertama kali dijalankan, script `docker/entrypoint.sh` pada container `AIIT_Lab_Reserve-app` akan otomatis menjalankan:
   - `composer install` & pembuatan `APP_KEY` (bila belum terisi)
   - `npm install` & `npm run build` (kompilasi aset Vite/Tailwind)
   - `php artisan migrate --force` & `php artisan db:seed --force` (saat tabel `users` masih kosong)

4. **Pantau proses inisialisasi (opsional):**
   ```bash
   docker logs -f AIIT_Lab_Reserve-app
   ```
   Tunggu hingga muncul pesan `Starting Laravel on http://0.0.0.0:8000`.

5. **Akses layanan aplikasi:**
   - **Aplikasi Web (`AIIT_Lab_Reserve-app`):** http://localhost:8000
   - **phpMyAdmin (`AIIT_Lab_Reserve-pma`):** http://localhost:8080 *(Username: `labreserve` | Password: `secret`)*
   - **Database MariaDB (`AIIT_Lab_Reserve-db`):** `localhost:3307` *(Database: `UKRIDA_LabReserve`)*

   **Perintah tambahan di dalam container (jika diperlukan):**
   ```bash
   # Menjalankan ulang migrasi & seeder secara manual
   docker exec -it AIIT_Lab_Reserve-app php artisan migrate --seed

   # Mengompilasi ulang aset CSS/JS setelah perubahan tampilan
   docker exec -it AIIT_Lab_Reserve-app npm run build
   ```

---

### Opsi B: Instalasi Manual (Tanpa Docker / XAMPP / Laragon)

Prasyarat: **PHP >= 8.2** (ekstensi `pdo_mysql`, `gd`, `mbstring`, `zip`, `bcmath`, `exif`), **Composer**, **Node.js >= 20 & NPM**, serta **MySQL / MariaDB**.

1. **Instal dependensi PHP dan Node.js:**
   ```bash
   composer install
   npm install
   ```

2. **Konfigurasi environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` pada file `.env` dengan konfigurasi MySQL/MariaDB lokal Anda, lalu buat database kosong bernama `UKRIDA_LabReserve`.

3. **Jalankan migrasi, seeder, symlink storage, dan build aset frontend:**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   npm run build
   ```

4. **Jalankan server aplikasi:**
   ```bash
   php artisan serve
   ```
   Buka http://localhost:8000 di browser.

---

## Akun Default (Data Seeder)

Setelah `db:seed` dijalankan, Anda dapat menguji aplikasi menggunakan kredensial bawaan berikut:

- **Administrator** (akses melalui http://localhost:8000/admin/login):
  - Email: `admin@ukrida.ac.id`
  - Kata Sandi: `Admin@123`

- **Kredensial Program Studi** (Tahap 1 pada http://localhost:8000/login):
  - Teknik Informatika: `ti.ukrida@gmail.com` | Kata Sandi: `Test@123`
  - Sistem Informasi: `si.ukrida@gmail.com` | Kata Sandi: `Test@123`
  - Teknik Elektro: `te.ukrida@gmail.com` | Kata Sandi: `Test@123`
  - Teknik Industri: `tk.ukrida@gmail.com` | Kata Sandi: `Test@123`

*(Untuk menambahkan akun pengguna Dosen/Tim baru beserta biometrik wajahnya, silakan gunakan menu **Daftar Akun Baru** di `/register`. Tersedia pula seeder akun pengujian opsional melalui `php artisan db:seed --class=TestLecturerSeeder`.)*

---

## Struktur Direktori Penting

```text
├── app/
│   ├── Http/
│   │   ├── Controllers/          # Controller pengguna (Calendar, Booking, Logbook, FaceRecognition)
│   │   │   ├── Admin/            # Controller panel admin (Requests, Computers, Users, Reports, AuditLog)
│   │   │   └── Auth/             # Autentikasi login 2 tahap, registrasi, & enrollment wajah
│   │   ├── Middleware/           # Proteksi akses role admin (AdminOnly) & status akun aktif (ActiveUserOnly)
│   │   └── Requests/             # Form Request validation untuk input autentikasi & manajemen data
│   ├── Models/                   # Model Eloquent (User, Booking, BookingLogbook, Computer, Team, AuditLog, dll.)
│   └── Services/
│       ├── FaceRecognitionService.php  # Kalkulasi Euclidean distance, simpan vektor 128-D & foto avatar
│       ├── BookingService.php          # Validasi konflik jadwal & aturan bisnis peminjaman lab
│       ├── ReportService.php           # Agregasi data laporan penggunaan laboratorium
│       └── AuditLogService.php         # Pencatatan log aktivitas pengguna & verifikasi biometrik
├── database/
│   ├── migrations/               # Skema tabel inti serta kolom face_descriptor & verifikasi wajah
│   └── seeders/                  # Data awal prodi, akun admin, 9 unit PC, & pengaturan jam lab
├── docker/
│   └── entrypoint.sh             # Script otomatis instalasi, build, migrasi, & seeder container
├── resources/
│   ├── css/ & js/                # Konfigurasi styling Tailwind CSS & inisialisasi Alpine.js
│   └── views/
│       ├── auth/                 # Halaman login bertahap, registrasi, & setup wajah perdana
│       ├── calendar/             # Antarmuka kalender interaktif & modal verifikasi reservasi instan
│       ├── components/           # Komponen reusable, termasuk face-autocapture.blade.php (EAR Liveness)
│       ├── logbook/              # Halaman pengisian catatan logbook sesi praktikum/riset
│       ├── profile/              # Pengaturan & pembaruan sampel wajah pengguna
│       └── admin/                # Halaman dashboard, persetujuan reservasi, & ekspor laporan PDF
├── routes/
│   ├── web.php                   # Definisi route aplikasi utama, API ketersediaan PC, & panel admin
│   └── auth.php                  # Definisi route registrasi, login 2 tahap, & endpoint biometrik
├── Dockerfile                    # Image aplikasi PHP 8.2 + ekstensi sistem + Composer + Node.js 20
└── docker-compose.yml            # Orkestrasi container aplikasi (app), MariaDB (db), & phpMyAdmin
```

---

## Keterangan Akademik

Proyek ini dikembangkan sebagai bagian dari pelaksanaan dan laporan **Kerja Praktek (KP)** pada **Program Studi Teknik Informatika, Fakultas Teknik dan Ilmu Komputer (FTIK), Universitas Kristen Krida Wacana (UKRIDA)**.
