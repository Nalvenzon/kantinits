-- ============================================================================
-- SETUP DATABASE KANTINITS (versi copas, tanpa command line)
-- Cara pakai:
--   1. Buka phpMyAdmin (http://localhost) > tab SQL.
--   2. Copas seluruh isi file ini ke kotak SQL > klik Go / Kirim.
--   3. Buka http://localhost/kantinits dan langsung isi form booking.
-- Catatan:
--   - Aman dijalankan berulang (IF NOT EXISTS + upsert), tidak menghapus data booking,
--     pesanan, atau slot room yang sudah ada.
--   - Unit VIP (Full / Sub 1 / Sub 2), harga per sesi, serta daftar stand & menu di bawah
--     sama persis dengan database pengembangan. Harga tetap bisa diubah lewat tabel
--     room_session_prices, stok/sold_out lewat tabel menu_items.
--   - Versi command line (hasilnya identik): php database/setup.php
--   - Kalau database kantinits sudah ada dari versi lama dan kolomnya beda, file ini hanya
--     menambah tabel yang belum ada; kolom lama dilengkapi lewat php database/setup.php.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS kantinits CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kantinits;

CREATE TABLE IF NOT EXISTS rooms (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    capacity SMALLINT UNSIGNED NULL,
    image VARCHAR(255) NULL,
    image_2 VARCHAR(255) NULL,
    vip_group VARCHAR(20) NULL,
    unit_type ENUM('full', 'sub1', 'sub2') NULL,
    facilities VARCHAR(255) NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sessions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    start_time TIME NULL,
    end_time TIME NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    visitor_type ENUM('internal', 'external') NOT NULL DEFAULT 'internal',
    activity_title VARCHAR(150) NOT NULL DEFAULT '',
    nip VARCHAR(30) NOT NULL DEFAULT '',
    customer_name VARCHAR(100) NOT NULL,
    department VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    pic_phone VARCHAR(30) NOT NULL DEFAULT '',
    email VARCHAR(150) NOT NULL DEFAULT '',
    purpose VARCHAR(500) NOT NULL DEFAULT '',
    notes VARCHAR(500) NULL,
    booking_date DATE NOT NULL,
    session_id INT UNSIGNED NOT NULL,
    room_id INT UNSIGNED NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'cancelled', 'completed') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    decided_at TIMESTAMP NULL,
    INDEX idx_bookings_schedule (booking_date, session_id, room_id),
    INDEX idx_bookings_status (status, created_at),
    CONSTRAINT fk_bookings_room FOREIGN KEY (room_id) REFERENCES rooms (id),
    CONSTRAINT fk_bookings_session FOREIGN KEY (session_id) REFERENCES sessions (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS room_slots (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_id INT UNSIGNED NOT NULL,
    session_id INT UNSIGNED NOT NULL,
    slot_date DATE NOT NULL,
    booking_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_room_slot (room_id, session_id, slot_date),
    CONSTRAINT fk_slots_room FOREIGN KEY (room_id) REFERENCES rooms (id),
    CONSTRAINT fk_slots_session FOREIGN KEY (session_id) REFERENCES sessions (id),
    CONSTRAINT fk_slots_booking FOREIGN KEY (booking_id) REFERENCES bookings (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS room_session_prices (
    room_id INT UNSIGNED NOT NULL,
    session_id INT UNSIGNED NOT NULL,
    visitor_type ENUM('internal', 'external') NOT NULL DEFAULT 'internal',
    price BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (room_id, session_id, visitor_type),
    CONSTRAINT fk_rsp_room FOREIGN KEY (room_id) REFERENCES rooms (id) ON DELETE CASCADE,
    CONSTRAINT fk_rsp_session FOREIGN KEY (session_id) REFERENCES sessions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stands (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    category VARCHAR(50) NOT NULL DEFAULT 'Makanan',
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS menu_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stand_id INT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(255) NULL,
    price BIGINT UNSIGNED NOT NULL,
    stock SMALLINT UNSIGNED NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    sold_out TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_menu_item (stand_id, name),
    CONSTRAINT fk_menu_stand FOREIGN KEY (stand_id) REFERENCES stands (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    booking_id INT UNSIGNED NOT NULL,
    status ENUM('pending', 'cooking', 'ready', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    total BIGINT UNSIGNED NOT NULL DEFAULT 0,
    notes VARCHAR(500) NULL,
    confirmed_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_orders_status (status, created_at),
    CONSTRAINT fk_orders_booking FOREIGN KEY (booking_id) REFERENCES bookings (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    menu_item_id INT UNSIGNED NOT NULL,
    item_name VARCHAR(120) NOT NULL,
    unit_price BIGINT UNSIGNED NOT NULL,
    quantity SMALLINT UNSIGNED NOT NULL,
    requested_quantity SMALLINT UNSIGNED NULL,
    replaces_item VARCHAR(120) NULL,
    substitute_note VARCHAR(255) NULL,
    subtotal BIGINT UNSIGNED NOT NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id),
    CONSTRAINT fk_order_items_menu FOREIGN KEY (menu_item_id) REFERENCES menu_items (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Data awal: unit VIP (Full / Sub 1 / Sub 2) dan sesi
-- ---------------------------------------------------------------------------
INSERT INTO rooms (name, vip_group, unit_type, capacity, facilities, image, image_2, active) VALUES
    ('VIP 1 Full', 'VIP 1', 'full', NULL, 'TV 50 inch & speaker aktif', 'assets/images/rooms/vip-1-1.jpg', 'assets/images/rooms/vip-1-2.jpg', 1),
    ('VIP 1 Sub 1', 'VIP 1', 'sub1', 4, 'Tanpa fasilitas', 'assets/images/rooms/vip-1-1.jpg', 'assets/images/rooms/vip-1-2.jpg', 1),
    ('VIP 1 Sub 2', 'VIP 1', 'sub2', 6, 'Tanpa fasilitas', 'assets/images/rooms/vip-1-1.jpg', 'assets/images/rooms/vip-1-2.jpg', 1),
    ('VIP 2 Full', 'VIP 2', 'full', NULL, 'Proyektor & speaker', 'assets/images/rooms/vip-2-1.jpg', 'assets/images/rooms/vip-2-2.jpg', 1),
    ('VIP 2 Sub 1', 'VIP 2', 'sub1', NULL, 'Tanpa fasilitas', 'assets/images/rooms/vip-2-1.jpg', 'assets/images/rooms/vip-2-2.jpg', 1),
    ('VIP 2 Sub 2', 'VIP 2', 'sub2', NULL, 'Tanpa fasilitas', 'assets/images/rooms/vip-2-1.jpg', 'assets/images/rooms/vip-2-2.jpg', 1),
    ('VIP 3 Full', 'VIP 3', 'full', NULL, 'Proyektor & speaker aktif', 'assets/images/rooms/vip-3-1.jpg', 'assets/images/rooms/vip-3-2.jpg', 1),
    ('VIP 3 Sub 1', 'VIP 3', 'sub1', NULL, 'Tanpa fasilitas', 'assets/images/rooms/vip-3-1.jpg', 'assets/images/rooms/vip-3-2.jpg', 1),
    ('VIP 3 Sub 2', 'VIP 3', 'sub2', NULL, 'Tanpa fasilitas', 'assets/images/rooms/vip-3-1.jpg', 'assets/images/rooms/vip-3-2.jpg', 1)
ON DUPLICATE KEY UPDATE
    vip_group = VALUES(vip_group),
    unit_type = VALUES(unit_type),
    capacity = VALUES(capacity),
    facilities = VALUES(facilities),
    image = VALUES(image),
    image_2 = VALUES(image_2),
    active = VALUES(active);

-- Sesi resmi: Sesi 1 = 09:00-11:30 WIB, Sesi 2 = 13:00-15:30 WIB.
-- Baris lama Pagi/Siang diganti namanya (booking lama tetap terhubung), Sore dinonaktifkan.
UPDATE sessions SET name = 'Sesi 1', start_time = '09:00', end_time = '11:30', sort_order = 1, active = 1 WHERE name = 'Pagi';
UPDATE sessions SET name = 'Sesi 2', start_time = '13:00', end_time = '15:30', sort_order = 2, active = 1 WHERE name = 'Siang';
UPDATE sessions SET active = 0 WHERE name = 'Sore';
DELETE rp FROM room_session_prices rp
    JOIN sessions s ON s.id = rp.session_id
    WHERE s.name = 'Sore';

INSERT INTO sessions (name, start_time, end_time, sort_order, active) VALUES
    ('Sesi 1', '09:00', '11:30', 1, 1),
    ('Sesi 2', '13:00', '15:30', 2, 1)
ON DUPLICATE KEY UPDATE
    start_time = VALUES(start_time),
    end_time = VALUES(end_time),
    sort_order = VALUES(sort_order),
    active = 1;

-- Harga sewa per sesi per jenis pemesan (Sesi 1 = angka Pagi lama, Sesi 2 = angka Siang lama),
-- sumber angkanya sama dengan database/vip-units.php. Ubah harga:
-- UPDATE room_session_prices SET price = ? WHERE room_id = ? AND session_id = ? AND visitor_type = ?
INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'internal', CASE s.sort_order WHEN 1 THEN 300000 ELSE 350000 END
FROM rooms r JOIN sessions s ON s.active = 1 WHERE r.name = 'VIP 1 Full' ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'external', CASE s.sort_order WHEN 1 THEN 450000 ELSE 525000 END
FROM rooms r JOIN sessions s ON s.active = 1 WHERE r.name = 'VIP 1 Full' ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'internal', CASE s.sort_order WHEN 1 THEN 125000 ELSE 150000 END
FROM rooms r JOIN sessions s ON s.active = 1 WHERE r.name = 'VIP 1 Sub 1' ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'external', CASE s.sort_order WHEN 1 THEN 200000 ELSE 225000 END
FROM rooms r JOIN sessions s ON s.active = 1 WHERE r.name = 'VIP 1 Sub 1' ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'internal', CASE s.sort_order WHEN 1 THEN 175000 ELSE 200000 END
FROM rooms r JOIN sessions s ON s.active = 1 WHERE r.name = 'VIP 1 Sub 2' ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'external', CASE s.sort_order WHEN 1 THEN 250000 ELSE 300000 END
FROM rooms r JOIN sessions s ON s.active = 1 WHERE r.name = 'VIP 1 Sub 2' ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'internal', CASE s.sort_order WHEN 1 THEN 100000 ELSE 125000 END
FROM rooms r JOIN sessions s ON s.active = 1 WHERE r.name = 'VIP 2 Full' ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'external', CASE s.sort_order WHEN 1 THEN 150000 ELSE 190000 END
FROM rooms r JOIN sessions s ON s.active = 1 WHERE r.name = 'VIP 2 Full' ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'internal', CASE s.sort_order WHEN 1 THEN 50000 ELSE 65000 END
FROM rooms r JOIN sessions s ON s.active = 1 WHERE r.name = 'VIP 2 Sub 1' ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'external', CASE s.sort_order WHEN 1 THEN 75000 ELSE 100000 END
FROM rooms r JOIN sessions s ON s.active = 1 WHERE r.name = 'VIP 2 Sub 1' ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'internal', CASE s.sort_order WHEN 1 THEN 65000 ELSE 85000 END
FROM rooms r JOIN sessions s ON s.active = 1 WHERE r.name = 'VIP 2 Sub 2' ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'external', CASE s.sort_order WHEN 1 THEN 100000 ELSE 125000 END
FROM rooms r JOIN sessions s ON s.active = 1 WHERE r.name = 'VIP 2 Sub 2' ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'internal', CASE s.sort_order WHEN 1 THEN 150000 ELSE 200000 END
FROM rooms r JOIN sessions s ON s.active = 1 WHERE r.name = 'VIP 3 Full' ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'external', CASE s.sort_order WHEN 1 THEN 225000 ELSE 300000 END
FROM rooms r JOIN sessions s ON s.active = 1 WHERE r.name = 'VIP 3 Full' ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'internal', CASE s.sort_order WHEN 1 THEN 75000 ELSE 100000 END
FROM rooms r JOIN sessions s ON s.active = 1 WHERE r.name = 'VIP 3 Sub 1' ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'external', CASE s.sort_order WHEN 1 THEN 115000 ELSE 150000 END
FROM rooms r JOIN sessions s ON s.active = 1 WHERE r.name = 'VIP 3 Sub 1' ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'internal', CASE s.sort_order WHEN 1 THEN 100000 ELSE 125000 END
FROM rooms r JOIN sessions s ON s.active = 1 WHERE r.name = 'VIP 3 Sub 2' ON DUPLICATE KEY UPDATE price = VALUES(price);

INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'external', CASE s.sort_order WHEN 1 THEN 150000 ELSE 190000 END
FROM rooms r JOIN sessions s ON s.active = 1 WHERE r.name = 'VIP 3 Sub 2' ON DUPLICATE KEY UPDATE price = VALUES(price);

-- ---------------------------------------------------------------------------
-- Stand dan menu (daftar sama dengan database pengembangan).
-- Stok/sold_out tidak ditimpa: isi lewat tabel menu_items.
-- ---------------------------------------------------------------------------
INSERT INTO stands (name, category) VALUES
    ('Bentok', 'Makanan'),
    ('Lumpia Semarang Om Dewo', 'Makanan'),
    ('Sambel Mbok Noermah', 'Makanan'),
    ('Depot Es Teh Indonesia', 'Minuman'),
    ('Bu Fatmah Nasi Rames', 'Makanan'),
    ('Cendol Dawet Pak Sasawi', 'Minuman')
ON DUPLICATE KEY UPDATE category = VALUES(category);

INSERT INTO menu_items (stand_id, name, description, price)
SELECT id, 'Jasuke Moza Large', 'Jasuke moza dengan topping melimpah', 14000
FROM stands WHERE name = 'Bentok' ON DUPLICATE KEY UPDATE description = VALUES(description), price = VALUES(price);

INSERT INTO menu_items (stand_id, name, description, price)
SELECT id, 'Nasi Ayam Regular', 'Paket nasi ayam goreng khas Bentok', 14000
FROM stands WHERE name = 'Bentok' ON DUPLICATE KEY UPDATE description = VALUES(description), price = VALUES(price);

INSERT INTO menu_items (stand_id, name, description, price)
SELECT id, 'Lumpia Original', 'Lumpia Semarang dengan saus khas', 12000
FROM stands WHERE name = 'Lumpia Semarang Om Dewo' ON DUPLICATE KEY UPDATE description = VALUES(description), price = VALUES(price);

INSERT INTO menu_items (stand_id, name, description, price)
SELECT id, 'Lumpia Besar', 'Portion besar untuk sharing', 20000
FROM stands WHERE name = 'Lumpia Semarang Om Dewo' ON DUPLICATE KEY UPDATE description = VALUES(description), price = VALUES(price);

INSERT INTO menu_items (stand_id, name, description, price)
SELECT id, 'Sambal Original', 'Sambal botol untuk pendamping makanan', 10000
FROM stands WHERE name = 'Sambel Mbok Noermah' ON DUPLICATE KEY UPDATE description = VALUES(description), price = VALUES(price);

INSERT INTO menu_items (stand_id, name, description, price)
SELECT id, 'Nasi Pecel Komplit', 'Nasi pecel dengan rempeyek', 13000
FROM stands WHERE name = 'Sambel Mbok Noermah' ON DUPLICATE KEY UPDATE description = VALUES(description), price = VALUES(price);

INSERT INTO menu_items (stand_id, name, description, price)
SELECT id, 'Es Teh Original', 'Teh manis dingin ukuran reguler', 8000
FROM stands WHERE name = 'Depot Es Teh Indonesia' ON DUPLICATE KEY UPDATE description = VALUES(description), price = VALUES(price);

INSERT INTO menu_items (stand_id, name, description, price)
SELECT id, 'Lemon Tea', 'Teh dengan perasan lemon segar', 10000
FROM stands WHERE name = 'Depot Es Teh Indonesia' ON DUPLICATE KEY UPDATE description = VALUES(description), price = VALUES(price);

INSERT INTO menu_items (stand_id, name, description, price)
SELECT id, 'Nasi Rames Ayam Bakar', 'Nasi, ayam bakar, sayur, dan lalapan', 15000
FROM stands WHERE name = 'Bu Fatmah Nasi Rames' ON DUPLICATE KEY UPDATE description = VALUES(description), price = VALUES(price);

INSERT INTO menu_items (stand_id, name, description, price)
SELECT id, 'Nasi Rames Bandeng', 'Nasi dengan bandeng bakar khas Bu Fatmah', 18000
FROM stands WHERE name = 'Bu Fatmah Nasi Rames' ON DUPLICATE KEY UPDATE description = VALUES(description), price = VALUES(price);

INSERT INTO menu_items (stand_id, name, description, price)
SELECT id, 'Cendol Dawet', 'Cendol, santan, dan gula aren', 9000
FROM stands WHERE name = 'Cendol Dawet Pak Sasawi' ON DUPLICATE KEY UPDATE description = VALUES(description), price = VALUES(price);

INSERT INTO menu_items (stand_id, name, description, price)
SELECT id, 'Es Gempol Pleret', 'Minuman tradisional dengan potongan gempol', 10000
FROM stands WHERE name = 'Cendol Dawet Pak Sasawi' ON DUPLICATE KEY UPDATE description = VALUES(description), price = VALUES(price);

