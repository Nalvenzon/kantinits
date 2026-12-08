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
    nip VARCHAR(30) NOT NULL DEFAULT '',
    customer_name VARCHAR(100) NOT NULL,
    department VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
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
    subtotal BIGINT UNSIGNED NOT NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id),
    CONSTRAINT fk_order_items_menu FOREIGN KEY (menu_item_id) REFERENCES menu_items (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Data awal: VIP Room dan sesi
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO rooms (name, capacity) VALUES
    ('VIP Room 1', NULL),
    ('VIP Room 2', NULL),
    ('VIP Room 3', NULL),
    ('VIP Room 4', NULL);

INSERT IGNORE INTO sessions (name, sort_order) VALUES
    ('Pagi', 1),
    ('Siang', 2),
    ('Sore', 3);

-- ---------------------------------------------------------------------------
-- Akun admin default (password: kantinits123) - SEGERA GANTI LEWAT MENU AKUN ADMIN
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO admins (username, password_hash, name) VALUES
    ('admin', '$2y$10$1mTSrvALVtJZbm9gGZ2H/eUapb5aw05Dz8TFS4vvDUyQSBnCJIA4m', 'Admin Kantin');

-- ---------------------------------------------------------------------------
-- Preset contoh stand dan menu
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO stands (name, category) VALUES
    ('Bentok', 'Makanan'),
    ('Lumpia Semarang Om Dewo', 'Makanan'),
    ('Sambel Mbok Noermah', 'Makanan'),
    ('Depot Es Teh Indonesia', 'Minuman'),
    ('Bu Fatmah Nasi Rames', 'Makanan'),
    ('Cendol Dawet Pak Sasawi', 'Minuman');

INSERT IGNORE INTO menu_items (stand_id, name, description, price)
SELECT id, 'Jasuke Moza Large', 'Jasuke moza dengan topping melimpah', 14000 FROM stands WHERE name = 'Bentok';
INSERT IGNORE INTO menu_items (stand_id, name, description, price)
SELECT id, 'Nasi Ayam Regular', 'Paket nasi ayam goreng khas Bentok', 14000 FROM stands WHERE name = 'Bentok';
INSERT IGNORE INTO menu_items (stand_id, name, description, price)
SELECT id, 'Lumpia Original', 'Lumpia Semarang dengan saus khas', 12000 FROM stands WHERE name = 'Lumpia Semarang Om Dewo';
INSERT IGNORE INTO menu_items (stand_id, name, description, price)
SELECT id, 'Lumpia Besar', 'Portion besar untuk sharing', 20000 FROM stands WHERE name = 'Lumpia Semarang Om Dewo';
INSERT IGNORE INTO menu_items (stand_id, name, description, price)
SELECT id, 'Sambal Original', 'Sambal botol untuk pendamping makanan', 10000 FROM stands WHERE name = 'Sambel Mbok Noermah';
INSERT IGNORE INTO menu_items (stand_id, name, description, price)
SELECT id, 'Nasi Pecel Komplit', 'Nasi pecel dengan rempeyek', 13000 FROM stands WHERE name = 'Sambel Mbok Noermah';
INSERT IGNORE INTO menu_items (stand_id, name, description, price)
SELECT id, 'Es Teh Original', 'Teh manis dingin ukuran reguler', 8000 FROM stands WHERE name = 'Depot Es Teh Indonesia';
INSERT IGNORE INTO menu_items (stand_id, name, description, price)
SELECT id, 'Lemon Tea', 'Teh dengan perasan lemon segar', 10000 FROM stands WHERE name = 'Depot Es Teh Indonesia';
INSERT IGNORE INTO menu_items (stand_id, name, description, price)
SELECT id, 'Nasi Rames Ayam Bakar', 'Nasi, ayam bakar, sayur, dan lalapan', 15000 FROM stands WHERE name = 'Bu Fatmah Nasi Rames';
INSERT IGNORE INTO menu_items (stand_id, name, description, price)
SELECT id, 'Nasi Rames Bandeng', 'Nasi dengan bandeng bakar khas Bu Fatmah', 18000 FROM stands WHERE name = 'Bu Fatmah Nasi Rames';
INSERT IGNORE INTO menu_items (stand_id, name, description, price)
SELECT id, 'Cendol Dawet', 'Cendol, santan, dan gula aren', 9000 FROM stands WHERE name = 'Cendol Dawet Pak Sasawi';
INSERT IGNORE INTO menu_items (stand_id, name, description, price)
SELECT id, 'Es Gempol Pleret', 'Minuman tradisional dengan potongan gempol', 10000 FROM stands WHERE name = 'Cendol Dawet Pak Sasawi';
