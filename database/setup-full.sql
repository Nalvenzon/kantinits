-- ============================================================================
-- SETUP DATABASE KANTINITS (versi copas, tanpa command line)
-- Cara pakai:
--   1. Buka phpMyAdmin (http://localhost) > tab SQL.
--   2. Copas seluruh isi file ini ke kotak SQL > klik Go / Kirim.
--   3. Buka http://localhost/kantinits dan langsung isi form booking.
-- Catatan:
--   - Aman dijalankan berulang (IF NOT EXISTS / INSERT IGNORE).
--   - Unit VIP (Full / Sub 1 / Sub 2) dan harga per sesi sudah termasuk di bawah;
--     angkanya masih placeholder, ubah lewat tabel room_session_prices.
--   - Kalau database kantinits sudah ada dari versi lama dan kolomnya beda,
--     drop database-nya dulu di phpMyAdmin (data booking ikut terhapus),
--     atau jalankan php database/migrate-vip-units-pricing.php.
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
INSERT IGNORE INTO rooms (name, vip_group, unit_type, capacity, facilities, image, image_2, active) VALUES
    ('VIP 1 Full', 'VIP 1', 'full', NULL, 'TV 50 inch & speaker aktif', 'assets/images/rooms/vip-1-1.jpg', 'assets/images/rooms/vip-1-2.jpg', 1),
    ('VIP 1 Sub 1', 'VIP 1', 'sub1', 4, 'Tanpa fasilitas', 'assets/images/rooms/vip-1-1.jpg', 'assets/images/rooms/vip-1-2.jpg', 1),
    ('VIP 1 Sub 2', 'VIP 1', 'sub2', 6, 'Tanpa fasilitas', 'assets/images/rooms/vip-1-1.jpg', 'assets/images/rooms/vip-1-2.jpg', 1),
    ('VIP 2 Full', 'VIP 2', 'full', NULL, 'Proyektor & speaker', 'assets/images/rooms/vip-2-1.jpg', 'assets/images/rooms/vip-2-2.jpg', 1),
    ('VIP 2 Sub 1', 'VIP 2', 'sub1', NULL, 'Tanpa fasilitas', 'assets/images/rooms/vip-2-1.jpg', 'assets/images/rooms/vip-2-2.jpg', 1),
    ('VIP 2 Sub 2', 'VIP 2', 'sub2', NULL, 'Tanpa fasilitas', 'assets/images/rooms/vip-2-1.jpg', 'assets/images/rooms/vip-2-2.jpg', 1),
    ('VIP 3 Full', 'VIP 3', 'full', NULL, 'Proyektor & speaker aktif', 'assets/images/rooms/vip-3-1.jpg', 'assets/images/rooms/vip-3-2.jpg', 1),
    ('VIP 3 Sub 1', 'VIP 3', 'sub1', NULL, 'Tanpa fasilitas', 'assets/images/rooms/vip-3-1.jpg', 'assets/images/rooms/vip-3-2.jpg', 1),
    ('VIP 3 Sub 2', 'VIP 3', 'sub2', NULL, 'Tanpa fasilitas', 'assets/images/rooms/vip-3-1.jpg', 'assets/images/rooms/vip-3-2.jpg', 1);

INSERT IGNORE INTO sessions (name, start_time, end_time, sort_order) VALUES
    ('Pagi', '08:00', '12:00', 1),
    ('Siang', '12:00', '15:00', 2),
    ('Sore', '15:00', '18:00', 3);

-- Harga sewa per sesi per jenis pemesan. ANGKA MASIH CONTOH —
-- sesuaikan lewat tabel room_session_prices di phpMyAdmin.
INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'internal', CASE s.sort_order WHEN 1 THEN 300000 WHEN 2 THEN 350000 ELSE 350000 END
FROM rooms r JOIN sessions s WHERE r.name = 'VIP 1 Full';

INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'external', CASE s.sort_order WHEN 1 THEN 450000 WHEN 2 THEN 525000 ELSE 525000 END
FROM rooms r JOIN sessions s WHERE r.name = 'VIP 1 Full';

INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'internal', CASE s.sort_order WHEN 1 THEN 125000 WHEN 2 THEN 150000 ELSE 150000 END
FROM rooms r JOIN sessions s WHERE r.name = 'VIP 1 Sub 1';

INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'external', CASE s.sort_order WHEN 1 THEN 200000 WHEN 2 THEN 225000 ELSE 225000 END
FROM rooms r JOIN sessions s WHERE r.name = 'VIP 1 Sub 1';

INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'internal', CASE s.sort_order WHEN 1 THEN 175000 WHEN 2 THEN 200000 ELSE 200000 END
FROM rooms r JOIN sessions s WHERE r.name = 'VIP 1 Sub 2';

INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'external', CASE s.sort_order WHEN 1 THEN 250000 WHEN 2 THEN 300000 ELSE 300000 END
FROM rooms r JOIN sessions s WHERE r.name = 'VIP 1 Sub 2';

INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'internal', CASE s.sort_order WHEN 1 THEN 100000 WHEN 2 THEN 125000 ELSE 125000 END
FROM rooms r JOIN sessions s WHERE r.name = 'VIP 2 Full';

INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'external', CASE s.sort_order WHEN 1 THEN 150000 WHEN 2 THEN 190000 ELSE 190000 END
FROM rooms r JOIN sessions s WHERE r.name = 'VIP 2 Full';

INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'internal', CASE s.sort_order WHEN 1 THEN 50000 WHEN 2 THEN 65000 ELSE 65000 END
FROM rooms r JOIN sessions s WHERE r.name = 'VIP 2 Sub 1';

INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'external', CASE s.sort_order WHEN 1 THEN 75000 WHEN 2 THEN 100000 ELSE 100000 END
FROM rooms r JOIN sessions s WHERE r.name = 'VIP 2 Sub 1';

INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'internal', CASE s.sort_order WHEN 1 THEN 65000 WHEN 2 THEN 85000 ELSE 85000 END
FROM rooms r JOIN sessions s WHERE r.name = 'VIP 2 Sub 2';

INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'external', CASE s.sort_order WHEN 1 THEN 100000 WHEN 2 THEN 125000 ELSE 125000 END
FROM rooms r JOIN sessions s WHERE r.name = 'VIP 2 Sub 2';

INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'internal', CASE s.sort_order WHEN 1 THEN 150000 WHEN 2 THEN 200000 ELSE 200000 END
FROM rooms r JOIN sessions s WHERE r.name = 'VIP 3 Full';

INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'external', CASE s.sort_order WHEN 1 THEN 225000 WHEN 2 THEN 300000 ELSE 300000 END
FROM rooms r JOIN sessions s WHERE r.name = 'VIP 3 Full';

INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'internal', CASE s.sort_order WHEN 1 THEN 75000 WHEN 2 THEN 100000 ELSE 100000 END
FROM rooms r JOIN sessions s WHERE r.name = 'VIP 3 Sub 1';

INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'external', CASE s.sort_order WHEN 1 THEN 115000 WHEN 2 THEN 150000 ELSE 150000 END
FROM rooms r JOIN sessions s WHERE r.name = 'VIP 3 Sub 1';

INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'internal', CASE s.sort_order WHEN 1 THEN 100000 WHEN 2 THEN 125000 ELSE 125000 END
FROM rooms r JOIN sessions s WHERE r.name = 'VIP 3 Sub 2';

INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
SELECT r.id, s.id, 'external', CASE s.sort_order WHEN 1 THEN 150000 WHEN 2 THEN 190000 ELSE 190000 END
FROM rooms r JOIN sessions s WHERE r.name = 'VIP 3 Sub 2';

-- Stand dan menu diisi lewat tabel stands / menu_items di phpMyAdmin.

