# Kantin Pusat ITS — Booking VIP Room & Pemesanan Menu

Aplikasi PHP native + MySQL untuk reservasi VIP Room (RPL) dan pemesanan menu stand kantin.
Halaman yang dipakai customer saja — **panel admin sudah dihapus**, semua pengelolaan data lewat database.

## Kebutuhan

- Laragon (Apache + PHP >= 8.1 + MySQL >= 8)
- Composer tidak diperlukan (tanpa dependency eksternal)

## Instalasi Lokal

1. Clone repo ke folder www Laragon:

   ```bash
   git clone https://github.com/Nalvenzon/kantinits.git C:\laragon\www\kantinits
   cd C:\laragon\www\kantinits
   ```

2. Buka terminal dari folder project (Laragon > Terminal, atau `cd C:\laragon\www\kantinits`),
   pastikan MySQL berjalan (Laragon > Start All), lalu jalankan **satu perintah ini saja**:

   ```bash
   php database/setup.php
   ```

   Nggak mau repot `cd`? Jalankan dengan path absolut, hasilnya sama (ganti folder `php-8.3.30-...`
   sesuai versi PHP di mesinmu, cek di `C:\laragon\bin\php\`):

   ```bash
   "C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe" "C:\laragon\www\kantinits\database\setup.php"
   ```

   Perintah itu menangani semua kondisi database, jadi hasilnya sama di setiap mesin:

   - database belum ada → dibuat otomatis lalu schema dijalankan;
   - database lama → kolom/tabel yang ketinggalan dilengkapi lewat file migrasi
     (`migrate-booking-biodata.php`, `migrate-kantin-revisi.php`, `migrate-rooms-gallery-price.php`,
     `migrate-vip-units-pricing.php` dipanggil otomatis berurutan);
   - data referensi disamakan: sesi Pagi/Siang/Sore, 9 unit VIP (Full/Sub 1/Sub 2 untuk VIP 1-3)
     beserta harga internal & eksternal per sesi, lalu 6 stand + 12 menu kantin.

   Tabel `bookings`, `orders`, `order_items`, dan `room_slots` tidak pernah diubah atau dihapus,
   jadi `php database/setup.php` aman dijalankan berulang — termasuk setiap habis `git pull`.
   Sumber data referensinya: `database/vip-units.php` (unit + harga) dan `stand_menu_data()`
   di `database/seed-stands.php` (stand + menu).

   **Alternatif tanpa command line:** buka phpMyAdmin > tab SQL > copas seluruh isi
   `database/setup-full.sql` > Go. Data referensinya identik (unit VIP, harga, stand, menu) dan
   juga aman di-paste ulang; hanya saja file SQL tidak menambahkan kolom yang hilang di database
   versi lama — untuk kasus itu pakai `php database/setup.php`.

3. Buka `http://localhost/kantinits` untuk halaman booking, atau buat virtual host
   `kantinits.test` lewat menu Laragon > www > Add (Alias/Vhost) agar sesuai dengan pengembangan utama.
   Keduanya sama-sama didukung: link, CSS, dan redirect otomatis menyesuaikan diri apakah app
   dijalankan dari subfolder atau dari document root.

4. Opsional — jalankan migrasi tertentu saja kalau ada error spesifik (semuanya sudah dijalankan
   oleh langkah 2 dan masing-masing idempotent):

   ```bash
   php database/migrate-booking-biodata.php
   php database/migrate-kantin-revisi.php
   php database/migrate-rooms-gallery-price.php
   php database/migrate-vip-units-pricing.php
   php database/migrate-vip-units-pricing.php --prices   # cetak daftar 54 harga
   php database/seed-stands.php                          # tanam ulang preset stand/menu
   ```

   - `migrate-booking-biodata.php` menambahkan `department` (dari kolom lama `organization`),
     `nip`, `email`, dan `purpose` di tabel `bookings`.
   - `migrate-kantin-revisi.php` menambahkan kolom `visitor_type`, `activity_title`, dan `pic_phone`
     di tabel `bookings`, kolom `stock` di `menu_items`, serta kolom `requested_quantity`,
     `replaces_item`, dan `substitute_note` di `order_items`.
   - `migrate-rooms-gallery-price.php` menambahkan kolom `image`/`image_2` di tabel `rooms` dan
     membuat tabel `room_session_prices`.
   - `migrate-vip-units-pricing.php` menambahkan kolom `vip_group`, `unit_type`, dan `facilities`
     di tabel `rooms`, menambah kolom `visitor_type` di `room_session_prices` (primary key jadi
     `room_id + session_id + visitor_type`), lalu membuat/memperbarui 9 unit VIP beserta harganya.
     Room lama (`VIP Room 1-3`) dipertahankan id-nya dan diganti namanya jadi `VIP 1 Full` dst,
     sehingga booking lama tidak kehilangan room.

   Seeder stand/menu hanya menimpa `category`, `description`, dan `price`; kolom `stock`,
   `active`, dan `sold_out` dibiarkan supaya status operasional tiap mesin tidak hilang.

## Alur Booking & Pemesanan

1. **Form booking paling atas.** Isian dimulai dari **Jenis Pemesanan** (paling atas), lanjut
   Data Pemesan, Kegiatan, baru memilih tanggal/sesi/unit VIP — semuanya di satu form.
   - **Internal ITS** (warga ITS) — NIP wajib diisi.
   - **Eksternal** (umum/instansi) — NIP tidak dipakai, field NIP otomatis disembunyikan.
   Field lain: **Judul Kegiatan** (wajib), **No. PIC** (kalau dikosongkan otomatis sama dengan
   No. Telepon), nama, unit/instansi, email, detail kegiatan (opsional), dan catatan.
   Ringkasan di samping form menampilkan tanggal, sesi, unit VIP, harga sewa, dan jenis pemesan.
2. **Tanggal & sesi tidak membuat halaman melompat.** Perpindah tanggal/sesi/unit diambil lewat
   `index.php?partial=schedule` (HTTP fetch) lalu hanya blok **Tanggal & Sesi**, **Pilih Unit VIP**, dan
   tabel jadwal yang diganti, jadi posisi scroll tetap dan isian form di atas tidak hilang. Kalau fetch
   gagal atau JS mati, halaman fallback ke reload biasa dan isian tetap disimpan di `sessionStorage`
   (termasuk posisi scroll). Panah `‹ ›` hanya menggeser minggu yang tampil tanpa mengubah tanggal terpilih,
   tombol **Hari Ini** muncul saat tanggal terpilih bukan hari ini, dan input tanggal otomatis menggeser
   strip supaya tanggal itu ikut terlihat.
3. **Unit VIP berdiri bebas.** Tiap VIP punya 3 unit yang bisa dipesan terpisah:

   | Unit | Fasilitas | Kapasitas |
   | --- | --- | --- |
   | VIP 1 Full | TV 50 inch & speaker aktif | bebas (diisi di `rooms.capacity`) |
   | VIP 1 Sub 1 | tanpa fasilitas | 4 seat |
   | VIP 1 Sub 2 | tanpa fasilitas | 6 seat |
   | VIP 2 Full | proyektor & speaker | bebas |
   | VIP 2 Sub 1 / Sub 2 | tanpa fasilitas | bebas |
   | VIP 3 Full | proyektor & speaker aktif | bebas |
   | VIP 3 Sub 1 / Sub 2 | tanpa fasilitas | bebas |

   Setiap grup VIP menampilkan 2 foto room (`rooms.image` + `rooms.image_2`) dan harga internal
   & eksternal. Harga yang tampil ikut jenis pemesanan yang dipilih; angka aktualnya tetap bisa
   diubah lewat tabel `room_session_prices`.
   Unit terpilih ditandai jelas: badge **Pilihan Anda** pada baris unit, sel tabel jadwal
   berbingkai biru dengan status "Pilihan Anda", kolom unit di header tabel ikut menandai,
   dan ringkasan di samping form langsung menampilkan unit + harganya. Di tabel jadwal, sel yang
   kosong seluruhnya bisa diklik (bukan cuma tombol kecil), dan sesi aktif ditandai "Sesi aktif"
   lengkap dengan jumlah unit kosong per sesi pada tombol sesi.
4. **Booking langsung disetujui.** Tidak ada lagi tahap persetujuan, jadi status booking langsung
   `approved` begitu form dikirim dan customer diteruskan ke `order-menu.php?code=...` untuk
   memilih stand dan menu.
5. **Kontak admin hanya pada hari-H.** Di halaman struk booking (`success.php`) dan `check-booking.php`
   ada tombol **Hubungi Admin via WhatsApp** yang terkunci sampai tanggal booking tiba. Pada hari-H
   tombolnya aktif dan pesannya otomatis berisi kode booking, nama pemesan, unit, tanggal, dan sesi.
   Kalau `ADMIN_WHATSAPP` kosong, tombolnya tidak muncul dan pengunjung diarahkan menghubungi langsung.
6. **Stok dan penggantian menu.** Menu bisa diberi **stok** lewat kolom `menu_items.stock`.
   Sisa stok dihitung per tanggal booking: `stok - porsi yang sudah dipesan pada tanggal itu`
   (pesanan dibatalkan tidak dihitung). Kalau customer memesan 10 soto padahal sisa 5, pesanan tetap
   diproses: 5 porsi sesuai menu asal, 5 porsi diganti menu lain yang dipilih customer di keranjang.
   Kalau customer tidak memilih pengganti, barisnya ditandai "menunggu pengganti dari dapur"
   (`order_items.substitute_note`) dan muncul sebagai badge **Sebagian Diganti** di cek booking.

## Kelola Data (tanpa panel admin)

Semua perubahan data dilakukan lewat phpMyAdmin / SQL:

| Kebutuhan | Tabel / kolom |
| --- | --- |
| Harga sewa per sesi & jenis pemesan | `room_session_prices (room_id, session_id, visitor_type, price)` |
| Fasilitas, kapasitas, foto unit VIP | `rooms (facilities, capacity, image, image_2, vip_group, unit_type, active)` |
| Jam sesi Pagi/Siang/Sore | `sessions (name, start_time, end_time, sort_order, active)` |
| Stand & menu | `stands`, `menu_items (name, description, price, stock, active, stand_id)` |
| Status pesanan dapur | `orders.status` → `pending` / `cooking` / `ready` / `completed` / `cancelled` |
| Batalkan booking & lepas slot | `bookings.status = 'cancelled'` lalu `UPDATE room_slots SET booking_id = NULL WHERE booking_id = ?` |

Tabel `admins` lama dibiarkan ada di database yang sudah terlanjur dibuat (tidak dipakai aplikasi);
boleh di-`DROP TABLE admins` kalau mau dibersihkan.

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
| `ADMIN_WHATSAPP` | *(kosong)* | Nomor WA admin untuk tombol hari-H, format `628...` tanpa `+`/spasi |

Environment variable yang sudah diset di sistem (misalnya lewat menu Laragon > Environment) lebih didahulukan
 daripada isi `.env`.

## Struktur

```
index.php               Form booking (jenis pemesan, data pemesan, kegiatan) + tanggal/sesi/unit VIP + jadwal & harga.
                        ?partial=schedule mengembalikan blok pemilih & jadwal saja untuk update tanpa reload.
check-booking.php       Cek status booking via kode + kontak admin hari-H
success.php             Struk booking setelah form dikirim + tombol WA hari-H
order-menu.php          Pilihan stand (dropdown) + menu + keranjang, termasuk menu pengganti saat stok kurang
order-success.php       Struk pesanan
process-booking.php     Pengolah form booking (status langsung approved), redirect ke order-menu.php
process-order.php       Pengolah keranjang pesanan (termasuk `substitutes_json`)
app/                    Bootstrap, config, env, helpers, database, booking, order
app/views/              Header/footer publik, flash, blok pemilih jadwal/unit (booking-picker.php),
                        tabel jadwal (booking-jadwal.php), dan blok kontak WA admin
database/               schema.sql, setup-full.sql, setup.php (satu perintah untuk semua),
                        vip-units.php (unit + harga), seed-stands.php (stand + menu),
                        migrate-booking-biodata.php, migrate-kantin-revisi.php,
                        migrate-rooms-gallery-price.php, migrate-vip-units-pricing.php
assets/                 CSS, JS, dan foto room (assets/images/rooms/)
```

## Catatan

- Folder `app/` dan `database/` dilindungi `.htaccess` (403 jika diakses langsung via Apache).
- `.env` dipakai bila ada; kalau tidak ada, default lokal di `app/config.php` yang jalan.
- Kalau muncul `Unknown database 'kantinits'`, berarti langkah `php database/setup.php`
  belum dijalankan di mesin tersebut.
- Kalau muncul `Could not open input file: database/setup.php`, perintahnya dijalankan dari luar
  folder project. `cd` dulu ke `C:\laragon\www\kantinits` (cek nama foldernya juga — hasil clone kadang
  `kantinits-main` atau ada folder bersarang), atau pakai path absolut seperti di langkah 2.
- Kalau muncul `'php' is not recognized` / `php: command not found`, pakai terminal bawaan Laragon
  (menu **Laragon > Terminal**) atau panggil `php.exe` dengan path lengkap dari `C:\laragon\bin\php\`.
- Kalau muncul `Unknown column ...` atau `Table 'kantinits.room_session_prices' doesn't exist`,
  jalankan `php database/setup.php` — migrasi yang kurang otomatis dijalankan di dalam perintah itu.
- Habis `git pull`, buka aplikasi lalu **hard reload sekali** (Ctrl+F9 / Ctrl+Shift+R). CSS dan JS
  di-cache 7 hari; `asset()` menempelkan `?v=<mtime>` sehingga browser otomatis menarik versi baru,
  tapi halaman PHP-nya dikirim dengan `Cache-Control: no-cache` lewat `.htaccess`.
- Unit VIP, harga, stand, dan menu diambil dari repo (`database/vip-units.php` dan
  `database/seed-stands.php`). Kalau data di salah satu mesin diubah lewat phpMyAdmin dan tidak
  diubah di repo, `php database/setup.php` berikutnya akan mengembalikan ke angka preset.
