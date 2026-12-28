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

2. Pastikan MySQL berjalan (Laragon > Start All), lalu jalankan setup database:

   ```bash
   php database/setup.php
   ```

   Perintah ini membuat database `kantinits`, schema, sesi Pagi/Siang/Sore, dan 9 unit VIP
   (Full/Sub 1/Sub 2 untuk VIP 1-3) lengkap dengan harga per sesi untuk pemesan internal & eksternal.
   Data stand dan menu sengaja dikosongkan sampai datanya fix; isi lewat tabel `stands` / `menu_items`
   di phpMyAdmin. Setup bersifat idempotent, jadi aman dijalankan ulang.

   **Alternatif tanpa command line:** buka phpMyAdmin > tab SQL > copas seluruh isi
   `database/setup-full.sql` > Go. Hasilnya sama, termasuk 9 unit VIP dan harga placeholder.

3. Buka `http://localhost/kantinits` untuk halaman booking, atau buat virtual host
   `kantinits.test` lewat menu Laragon > www > Add (Alias/Vhost) agar sesuai dengan pengembangan utama.
   Keduanya sama-sama didukung: link, CSS, dan redirect otomatis menyesuaikan diri apakah app
   dijalankan dari subfolder atau dari document root.

4. Kalau database-nya dibuat dari versi repo lama, jalankan migrasi ini berurutan (aman dijalankan ulang):

   ```bash
   php database/migrate-booking-biodata.php
   php database/migrate-kantin-revisi.php
   php database/migrate-rooms-gallery-price.php
   php database/migrate-vip-units-pricing.php
   ```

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

   Definisi unit & harga ada satu tempat di `database/vip-units.php` (`vip_unit_definitions()` dan
   `vip_price_definitions()`), dipakai bersama oleh `setup.php` dan migrasi di atas.

   Seeder preset stand/menu (`database/seed-demo-stands.php`) masih ada tapi array
   `demo_stand_data()` sedang kosong. Kalau daftar stand dan menu sudah fix, isi array itu
   lalu jalankan:

   ```bash
   php database/seed-demo-stands.php
   ```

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
database/               schema.sql, setup-full.sql, setup.php, vip-units.php,
                        migrate-booking-biodata.php, migrate-kantin-revisi.php,
                        migrate-rooms-gallery-price.php, migrate-vip-units-pricing.php, seed-demo-stands.php
assets/                 CSS, JS, dan foto room (assets/images/rooms/)
```

## Catatan

- Folder `app/` dan `database/` dilindungi `.htaccess` (403 jika diakses langsung via Apache).
- `.env` dipakai bila ada; kalau tidak ada, default lokal di `app/config.php` yang jalan.
- Kalau muncul `Unknown database 'kantinits'`, berarti langkah `php database/setup.php`
  belum dijalankan di mesin tersebut.
- Kalau muncul `Unknown column ...` atau `Table 'kantinits.room_session_prices' doesn't exist`,
  jalankan migrasi di langkah 4.
