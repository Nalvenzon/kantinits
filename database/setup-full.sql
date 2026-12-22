-- ============================================================================
-- SETUP DATABASE KANTINITS (versi copas, tanpa command line)
-- Cara pakai:
--   1. Buka phpMyAdmin (http://localhost) > tab SQL.
--   2. Copas seluruh isi file ini ke kotak SQL > klik Go / Kirim.
--   3. Login admin: http://localhost/kantinits/admin/login.php
--      username: admin   password: kantinits123
--      Ganti passwordnya segera lewat menu Akun Admin.
-- Catatan:
--   - Aman dijalankan berulang (IF NOT EXISTS / INSERT IGNORE).
--   - Kalau database kantinits sudah ada dari versi lama dan kolomnya beda,
--     drop database-nya dulu di phpMyAdmin (data booking ikut terhapus),
--     atau jalankan php database/migrate-booking-biodata.php.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS kantinits CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kantinits;

CREATE TABLE IF NOT EXISTS rooms (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    capacity SMALLINT UNSIGNED NULL,
    image VARCHAR(255) NULL,
    image_2 VARCHAR(255) NULL,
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

CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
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
    price BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (room_id, session_id),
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
-- Data awal: VIP Room dan sesi
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO rooms (name, capacity, image, image_2, active) VALUES
    ('VIP Room 1', NULL, 'assets/images/rooms/vip-1-1.jpg', 'assets/images/rooms/vip-1-2.jpg', 1),
    ('VIP Room 2', NULL, 'assets/images/rooms/vip-2-1.jpg', 'assets/images/rooms/vip-2-2.jpg', 1),
    ('VIP Room 3', NULL, 'assets/images/rooms/vip-3-1.jpg', 'assets/images/rooms/vip-3-2.jpg', 1),
    ('VIP Room 4', NULL, NULL, NULL, 0);

INSERT IGNORE INTO sessions (name, start_time, end_time, sort_order) VALUES
    ('Pagi', '08:00', '12:00', 1),
    ('Siang', '12:00', '15:00', 2),
    ('Sore', '15:00', '18:00', 3);

-- Harga sewa per sesi (contoh) - ubah lewat admin > VIP Room
INSERT IGNORE INTO room_session_prices (room_id, session_id, price)
SELECT r.id, s.id, CASE s.sort_order WHEN 1 THEN 300000 WHEN 2 THEN 350000 ELSE 350000 END
FROM rooms r JOIN sessions s
WHERE r.name = 'VIP Room 1';

INSERT IGNORE INTO room_session_prices (room_id, session_id, price)
SELECT r.id, s.id, CASE s.sort_order WHEN 1 THEN 100000 WHEN 2 THEN 125000 ELSE 125000 END
FROM rooms r JOIN sessions s
WHERE r.name = 'VIP Room 2';

INSERT IGNORE INTO room_session_prices (room_id, session_id, price)
SELECT r.id, s.id, CASE s.sort_order WHEN 1 THEN 150000 WHEN 2 THEN 200000 ELSE 200000 END
FROM rooms r JOIN sessions s
WHERE r.name = 'VIP Room 3';

-- ---------------------------------------------------------------------------
-- Akun admin default (password: kantinits123) - SEGERA GANTI LEWAT MENU AKUN ADMIN
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO admins (username, password_hash, name) VALUES
    ('admin', '$2y$10$1mTSrvALVtJZbm9gGZ2H/eUapb5aw05Dz8TFS4vvDUyQSBnCJIA4m', 'Admin Kantin');

-- Stand dan menu sengaja dikosongkan; isi lewat halaman Menu di panel admin.

