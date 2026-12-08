# acaraku.tech (Laravel 12)

Sistem Informasi Registrasi Event berbasis tiket digital dan QR Code, versi **Laravel 12** dari
implementasi PHP native. Mengikuti DPPL: proses **P01–P07**, **5 tabel** (`admin`, `event`,
`kategori_tiket`, `peserta`, `tiket`), dan UI Kit pada Lampiran B. Basis data **MySQL 8**.

Tampilan, data contoh (1 admin, 4 event, 512 peserta), dan aturan bisnis sama dengan versi PHP native.

---

## Panduan menjalankan di Windows (tanpa XAMPP)

### 1. Pasang perangkat yang dibutuhkan (sekali saja)

| Perangkat | Versi | Keterangan |
|---|---|---|
| PHP | 8.2 atau lebih baru (disarankan 8.3) | Unduh **VS16/VS17 x64 Thread Safe** zip di https://windows.php.net/download, ekstrak ke `C:\php`, tambahkan `C:\php` ke *PATH* |
| Composer | 2.x | Pasang dengan `Composer-Setup.exe` dari https://getcomposer.org/download/ |
| MySQL Server | 8.0 | Pasang dengan *MySQL Installer* dari https://dev.mysql.com/downloads/installer/ (catat kata sandi `root`) |

**Aktifkan ekstensi PHP.** Di `C:\php`, salin `php.ini-development` menjadi `php.ini`, buka dengan Notepad,
lalu hapus tanda `;` di depan baris berikut:

```
extension=curl
extension=fileinfo
extension=mbstring
extension=openssl
extension=pdo_mysql
extension=zip
extension=pdo_sqlite   ; hanya untuk menjalankan tes otomatis
```

Periksa dengan membuka **Command Prompt** baru:

```
php -v
composer -V
php -m
```

`php -m` harus memuat `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`.

### 2. Siapkan database MySQL

Buka Command Prompt, masuk ke MySQL (masukkan kata sandi root):

```
mysql -u root -p
```

Lalu jalankan:

```sql
CREATE DATABASE db_registrasi_event CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

(Alternatif: buat database dengan nama yang sama lewat MySQL Workbench.)

### 3. Siapkan proyek

Ekstrak `acaraku-laravel.zip` (misalnya ke `C:\acaraku-laravel`), lalu:

```
cd C:\acaraku-laravel
copy .env.example .env
notepad .env
```

Di `.env`, sesuaikan bagian ini dengan MySQL Anda:

```
DB_USERNAME=root
DB_PASSWORD=kata_sandi_mysql_anda
```

Kemudian:

```
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

* `composer install` mengunduh Laravel 12 dan pustakanya ke folder `vendor` (butuh internet).
* `php artisan migrate --seed` membuat 5 tabel dan mengisi data contoh.
  Untuk mengulang dari nol: `php artisan migrate:fresh --seed`.
* Buka **http://localhost:8000** di peramban.

### 4. Akun dan halaman penting

| Halaman | Alamat |
|---|---|
| Katalog event (P01) | http://localhost:8000/katalog |
| Login admin (P05) | http://localhost:8000/admin/login (juga lewat tombol **Masuk Admin**) |
| Panel admin (P06/P07) | http://localhost:8000/admin/event |

Akun admin contoh: **username `admin`** (atau email `admin@example.com`), kata sandi **`admin12345`**.
Ganti atau hapus akun ini bila aplikasi dipasang di server publik.

### 5. Email e-tiket

Bawaan `MAIL_MAILER=eml` (mode simulasi): email beserta lampiran PDF disimpan sebagai berkas `.eml`
di `storage\app\mail` (bisa dibuka dengan Outlook/Thunderbird). Untuk mengirim sungguhan, ubah di `.env`:

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=alamat@gmail.com
MAIL_PASSWORD=app_password_gmail
MAIL_FROM_ADDRESS="alamat@gmail.com"
```

(Gmail memerlukan *App Password*.) Lalu jalankan `php artisan config:clear`.

### 6. Tes otomatis (opsional)

```
php artisan test
```

Tes memakai SQLite in-memory (butuh `pdo_sqlite`), jadi tidak menyentuh database MySQL Anda.

### 7. Masalah yang sering muncul

| Pesan / gejala | Penyebab dan solusi |
|---|---|
| `could not find driver` | `extension=pdo_mysql` belum aktif di `php.ini`. Aktifkan, lalu buka Command Prompt baru. |
| `SQLSTATE[HY000] [1045] Access denied` | `DB_USERNAME` / `DB_PASSWORD` di `.env` tidak cocok dengan MySQL. |
| `SQLSTATE[HY000] [1049] Unknown database` | Database `db_registrasi_event` belum dibuat (langkah 2). |
| `SQLSTATE[HY000] [2002]` | Layanan MySQL belum berjalan (buka *Services*, jalankan `MySQL80`). |
| `No application encryption key` | Jalankan `php artisan key:generate`. |
| Tautan tiket menjadi 403 setelah `key:generate` ulang | Tautan tiket ditandatangani dengan `APP_KEY`; tiket yang dibuka lewat halaman sukses/email lama tidak berlaku bila kunci diganti. |
| `php artisan serve` gagal karena port dipakai | `php artisan serve --port=8080`. |
| Font terlihat berbeda | Font Inter dimuat dari Google Fonts, butuh internet. |
| Perubahan `.env` tidak berpengaruh | `php artisan config:clear`. |

---

## Pemetaan DPPL → kode

| Proses | Rute | Controller / berkas |
|---|---|---|
| P01 Katalog Event | `GET /katalog` | `KatalogController`, `resources/views/peserta/katalog.blade.php` |
| P02 Detail Event | `GET /event/{id}` | `DetailEventController`, `peserta/detail.blade.php` |
| P03 Registrasi & Tiket | `GET/POST /event/{id}/registrasi` | `RegistrasiController`, `RegistrasiRequest`, `Services/RegistrasiService` |
| P04 E-Tiket, PDF, Email | `GET /tiket/{id}` (signed), `/unduh`, `POST /kirim-ulang` | `TiketController`, `Services/TiketMailer`, `Mail/TiketMail`, `Support/QrCode`, `Support/PdfTiket` |
| P05 Autentikasi Admin | `/admin/login`, `/admin/daftar`, `POST /admin/logout` | `Admin\AuthController`, `DaftarAdminRequest` |
| P06 Kelola Event | `/admin/event`, `/admin/event/buat`, `/admin/event/{id}/ubah` | `Admin\EventController`, `EventRequest`, `Services/EventService` |
| P07 Ekspor CSV | `GET /admin/ekspor[?id_event=]` | `Admin\EksporController` |
| Tabel (DPPL 3.1) | — | `database/migrations/*`, `app/Models/*` |
| UI Kit (Lampiran B) | — | `public/assets/style.css` |

## Keputusan implementasi

* **Laravel 12**, Eloquent, Blade, FormRequest. Kode QR dan PDF e-tiket dibuat oleh kelas sendiri
  (`App\Support\QrCode`, `App\Support\PdfTiket`), tanpa pustaka tambahan.
* **Hanya 5 tabel aplikasi** (+ tabel `migrations` milik Laravel). Sesi dan cache memakai file, bukan tabel `users`/`sessions`.
* **Login admin memakai username atau email**, guard khusus `admin` pada tabel `admin`
  (kolom `password_hash`, bcrypt). Username akun baru diambil dari bagian email sebelum `@`.
* **Sisa kuota tidak disimpan**, dihitung dari kuota dikurangi tiket berstatus ≠ `dibatalkan`.
* **Pendaftaran** berjalan dalam satu transaksi dengan `SELECT ... FOR UPDATE` sehingga kuota tidak terlewati
  saat pendaftar serentak. Kode tiket `EVTxx-nnnnnn`, token QR 32 byte acak (64 heksadesimal).
* **Tautan e-tiket memakai signed URL** Laravel agar tiket orang lain tidak bisa dibuka dengan menebak id.
* Percobaan login dibatasi 10 kali per menit per IP; kirim ulang e-tiket dibatasi 1 kali per menit.
* CSV memakai pemisah titik koma dan UTF-8 BOM agar rapi di Excel berlokal Indonesia.
* Narasumber dan fasilitas ditulis pada deskripsi (baris berawalan `- ` menjadi daftar fasilitas);
  chip filter topik bekerja sebagai pencarian kata kunci.
* Halaman daftar admin terbuka sesuai DPPL (admin hanya melihat event miliknya). Batasi halaman ini bila dipublikasikan.
* Di luar lingkup (sesuai DPPL): scanner/check-in, dashboard kehadiran, manajemen peserta.
