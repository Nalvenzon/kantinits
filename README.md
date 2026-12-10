# Kantin Pusat ITS — Booking VIP Room & Pemesanan Menu

Aplikasi PHP native + MySQL untuk reservasi VIP Room (RPL) dan pemesanan menu stand kantin.

## Kebutuhan

- Laragon (Apache + PHP >= 8.1 + MySQL >= 8)
- Composer tidak diperlukan (tanpa dependency eksternal)

## Instalasi Lokal

1. Clone repo ke folder www Laragon:

   ```bash
   git clone https://github.com/Nalvenzon/kantinits.git C:\laragon\www\kantinits
   cd C:\laragon\www\kantinits
   ```

2. Pastikan MySQL berjalan (Laragon > Start All), lalu jalankan setup database:

   ```bash
   php database/setup.php
   ```

   Perintah ini membuat database `kantinits`, schema, sesi Pagi/Siang/Sore, VIP Room 1-4,
   dan akun admin. Data stand dan menu sengaja dikosongkan sampai datanya fix; isi lewat
   halaman Menu di panel admin. Setup bersifat idempotent, jadi aman dijalankan ulang.

   **Alternatif tanpa command line:** buka phpMyAdmin > tab SQL > copas seluruh isi
   `database/setup-full.sql` > Go. Hasilnya sama, termasuk akun admin default
   (`admin` / `kantinits123` — segera diganti lewat menu Akun Admin).

3. Buka `http://localhost/kantinits` untuk halaman publik, atau buat virtual host
   `kantinits.test` lewat menu Laragon >www > Add (Alias/Vhost) agar sesuai dengan pengembangan utama.
   Keduanya sama-sama didukung: link, CSS, dan redirect otomatis menyesuaikan diri apakah app
   dijalankan dari subfolder atau dari document root.

4. Kalau database-nya dibuat dari versi repo lama (misalnya kolom `nip`, `department`,
   `email`, `purpose` belum ada), jalankan migrasi:

   ```bash
   php database/migrate-booking-biodata.php
   ```

   Seeder preset stand/menu (`database/seed-demo-stands.php`) masih ada tapi array
   `demo_stand_data()` sedang kosong. Kalau daftar stand dan menu sudah fix, isi array itu
   lalu jalankan:

   ```bash
   php database/seed-demo-stands.php
   ```

5. Login admin di `http://localhost/kantinits/admin/login.php`
   (atau `http://kantinits.test/admin/login.php` kalau pakai vhost) memakai username dan
   password yang dicetak saat setup. Password tidak tersimpan di repo.

## Akun Admin

- Tambah/ubah/hapus akun lewat halaman **Akun Admin** di panel (`admin/accounts.php`) setelah login.
- Lewat command line:

  ```bash
  php database/admin-account.php list
  php database/admin-account.php create staff_kantin passwordMinimal8 "Nama Staff"
  php database/admin-account.php passwd staff_kantin passwordBaru
  ```

- Jangan mengisi kolom `password_hash` manual dengan password polos lewat database. Kalau terlanjur,
  login tetap bisa memakai password polos tersebut dan otomatis langsung dikonversi jadi hash bcrypt
  setelah berhasil masuk.
- Password minimal 8 karakter, username 3-50 karakter (`huruf/angka/._-`).

## Konfigurasi

Aplikasi membaca environment variable, dengan default yang cocok untuk Laragon lokal. Untuk menyesuaikan,
salin `.env.example` menjadi `.env` di root project (file `.env` sudah di-gitignore):

| Variabel | Default | Keterangan |
| --- | --- | --- |
| `APP_NAME` | `Kantin Pusat ITS` | Nama aplikasi |
| `APP_URL` | *(kosong)* | Base URL, kosong berarti relatif terhadap folder |
| `APP_TIMEZONE` | `Asia/Jakarta` | Zona waktu |
| `DB_HOST` | `127.0.0.1` | Host MySQL |
| `DB_PORT` | `3306` | Port MySQL |
| `DB_NAME` | `kantinits` | Nama database |
| `DB_USER` | `root` | User MySQL |
| `DB_PASSWORD` | *(kosong)* | Password MySQL |
| `ADMIN_USERNAME` | `admin` | Username admin saat setup pertama |
| `ADMIN_PASSWORD` | *(random)* | Password admin saat setup pertama |

Environment variable yang sudah diset di sistem (misalnya lewat menu Laragon > Environment) lebih didahulukan
 daripada isi `.env`.

## Struktur

```
index.php            Halaman utama: cek ketersediaan + form booking
check-booking.php    Cek status booking via kode
order-menu.php       Pemesanan menu dengan dropdown stand (hanya untuk booking yang disetujui)
admin/               Dashboard, bookings, rooms, sessions, menu, kitchen, accounts, export
app/                 Bootstrap, config, env, helpers, auth, booking, order, admin
database/            schema.sql, setup-full.sql, setup.php, migrate-booking-biodata.php, seed-demo-stands.php, admin-account.php
assets/              CSS dan JS
```

## Catatan

- Folder `app/` dan `database/` dilindungi `.htaccess` (403 jika diakses langsung via Apache).
- `.env` dipakai bila ada; kalau tidak ada, default lokal di `app/config.php` yang jalan.
- Kalau muncul `Unknown database 'kantinits'`, berarti langkah `php database/setup.php`
  belum dijalankan di mesin tersebut.
- Kalau muncul `Unknown column ...`, jalankan migrasi di langkah 4.
