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

4. Kalau database-nya dibuat dari versi repo lama, jalankan migrasi ini (aman dijalankan ulang):

   ```bash
   php database/migrate-booking-biodata.php
   php database/migrate-kantin-revisi.php
   php database/migrate-rooms-gallery-price.php
   ```

   `migrate-kantin-revisi.php` menambahkan kolom `visitor_type`, `activity_title`, dan `pic_phone`
   di tabel `bookings`, kolom `stock` di `menu_items`, serta kolom `requested_quantity`,
   `replaces_item`, dan `substitute_note` di `order_items`.

   `migrate-rooms-gallery-price.php` menambahkan kolom `image`/`image_2` di tabel `rooms`,
   membuat tabel `room_session_prices` (harga sewa room per sesi, bisa beda tiap sesi),
   melengkapi jam sesi (Pagi 08–12, Siang 12–15, Sore 15–18), mengaktifkan VIP Room 1–3
   beserta foto dan harga sewa contoh, dan menonaktifkan VIP Room 4/5. Foto room tersimpan
   di `assets/images/rooms/`; path foto dan harga bisa diubah lewat panel admin
   (VIP Room > Edit).

   Seeder preset stand/menu (`database/seed-demo-stands.php`) masih ada tapi array
   `demo_stand_data()` sedang kosong. Kalau daftar stand dan menu sudah fix, isi array itu
   lalu jalankan:

   ```bash
   php database/seed-demo-stands.php
   ```

5. Login admin di `http://localhost/kantinits/admin/login.php`
   (atau `http://kantinits.test/admin/login.php` kalau pakai vhost) memakai username dan
   password yang dicetak saat setup. Password tidak tersimpan di repo.

## Alur Booking & Pemesanan

1. **Pilih tanggal & sesi.** Halaman utama menampilkan strip tanggal 7 hari (navigasi minggu
   sebelumnya/berikutnya + date picker), pilihan sesi Pagi/Siang/Sore lengkap dengan jamnya,
   preview foto tiap VIP Room, harga sewa per sesi, serta tombol **Lihat Jadwal** dan
   **Pilih Room**. Tabel **Jadwal & Harga Sewa** menampilkan grid sesi × room beserta status
   (Kosong / Menunggu Konfirmasi / Sudah Dibooking) dan harga; klik **Pilih** pada slot
   langsung mengisi form booking.
2. **Form booking VIP Room.** Pemesan memilih **Jenis Pemesan** (card besar di bagian atas form):
   - **Internal ITS** (warga ITS) — NIP wajib diisi.
   - **Eksternal** (umum/instansi) — NIP tidak dipakai, field NIP otomatis disembunyikan.
   Field lain: **Judul Kegiatan** (wajib), **No. PIC** (kalau dikosongkan otomatis sama dengan No. Telepon),
   nama, unit/instansi, email, detail kegiatan (opsional), dan catatan. Ringkasan di samping
   form menampilkan sesi, room, harga sewa, dan jenis pemesan secara langsung.
3. **Langsung diarahkan ke stand.** Setelah form dikirim, customer tidak lagi disuruh "cek booking" —
   halaman nextnya adalah daftar stand + menu untuk jadwal tersebut (`order-menu.php?code=...`).
   Pesanan yang dibuat saat booking masih `pending` tetap tersimpan dan baru diproses dapur
   setelah admin menyetujui booking (monitor dapur menampilkan status booking tiap pesanan).
4. **Stok dan penggantian menu.** Menu bisa diberi **stok** lewat panel admin (Menu > Edit > Stok).
   Sisa stok dihitung per tanggal booking: `stok - porsi yang sudah dipesan pada tanggal itu`
   (pesanan dibatalkan tidak dihitung). Kalau customer memesan 10 soto padahal sisa 5, pesanan tetap diproses:
   5 porsi sesuai menu asal, 5 porsi diganti menu lain yang dipilih customer di keranjang.
   Kalau customer tidak memilih pengganti, baris itu ditandai "menunggu pengganti dari dapur"
   dan muncul sebagai badge **Stok Kurang** di monitor dapur serta di detail booking admin.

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
index.php            Halaman utama: tanggal & sesi, preview foto room, jadwal + harga sewa, form booking (internal/eksternal, judul kegiatan, No. PIC)
check-booking.php    Cek status booking via kode
success.php          Struk booking setelah form dikirim
order-menu.php       Pilihan stand (dropdown) + menu + keranjang, termasuk menu pengganti saat stok kurang
process-booking.php  Pengolah form booking, lalu redirect ke order-menu.php
process-order.php    Pengolah keranjang pesanan (termasuk `substitutes_json`)
admin/               Dashboard, bookings, rooms (foto + harga per sesi), sessions, menu, kitchen, accounts, export
app/                 Bootstrap, config, env, helpers, auth, booking, order, admin
database/            schema.sql, setup-full.sql, setup.php, migrate-booking-biodata.php, migrate-kantin-revisi.php, migrate-rooms-gallery-price.php, seed-demo-stands.php, admin-account.php
assets/              CSS, JS, dan foto room (assets/images/rooms/)
```

## Catatan

- Folder `app/` dan `database/` dilindungi `.htaccess` (403 jika diakses langsung via Apache).
- `.env` dipakai bila ada; kalau tidak ada, default lokal di `app/config.php` yang jalan.
- Kalau muncul `Unknown database 'kantinits'`, berarti langkah `php database/setup.php`
  belum dijalankan di mesin tersebut.
- Kalau muncul `Unknown column ...`, jalankan migrasi di langkah 4.
