<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Migrasi hanya boleh dijalankan dari command line.\n");
}

require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/env.php';
require_once __DIR__ . '/../app/database.php';

kantinits_load_env(__DIR__ . '/../.env');

function rooms_column_exists(PDO $pdo, string $column): bool
{
    $statement = $pdo->prepare('
        SELECT COUNT(*)
        FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?
    ');
    $statement->execute(['rooms', $column]);

    return (int) $statement->fetchColumn() > 0;
}

function rooms_table_exists(PDO $pdo, string $table): bool
{
    $statement = $pdo->prepare('
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = DATABASE() AND table_name = ?
    ');
    $statement->execute([$table]);

    return (int) $statement->fetchColumn() > 0;
}

$pdo = db();

if (!rooms_table_exists($pdo, 'rooms')) {
    fwrite(STDERR, "Tabel rooms belum ada. Jalankan database/setup.php terlebih dahulu.\n");
    exit(1);
}

if (!rooms_column_exists($pdo, 'image')) {
    $pdo->exec("ALTER TABLE rooms ADD COLUMN image VARCHAR(255) NULL AFTER capacity");
}

if (!rooms_column_exists($pdo, 'image_2')) {
    $pdo->exec("ALTER TABLE rooms ADD COLUMN image_2 VARCHAR(255) NULL AFTER image");
}

if (!rooms_table_exists($pdo, 'room_session_prices')) {
    $pdo->exec('
        CREATE TABLE room_session_prices (
            room_id INT UNSIGNED NOT NULL,
            session_id INT UNSIGNED NOT NULL,
            price BIGINT UNSIGNED NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (room_id, session_id),
            CONSTRAINT fk_rsp_room FOREIGN KEY (room_id) REFERENCES rooms (id) ON DELETE CASCADE,
            CONSTRAINT fk_rsp_session FOREIGN KEY (session_id) REFERENCES sessions (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ');
}

// Jam default sesi; hanya diisi kalau masih kosong supaya edit admin tidak tertimpa.
$sessionTimes = ['Pagi' => ['08:00', '12:00'], 'Siang' => ['12:00', '15:00'], 'Sore' => ['15:00', '18:00']];
$statement = $pdo->prepare('UPDATE sessions SET start_time = ?, end_time = ? WHERE name = ? AND start_time IS NULL');
foreach ($sessionTimes as $name => [$start, $end]) {
    $statement->execute([$start, $end, $name]);
}

// Fokus VIP 1-3: room 2 diaktifkan, hasil test (VIP Room 4 & 5) dinonaktifkan.
$pdo->exec("UPDATE rooms SET active = 1 WHERE id = 2");
$pdo->exec("UPDATE rooms SET active = 0 WHERE name IN ('VIP Room 4', 'VIP Room 5')");

// Dua foto per ruangan (urutan file sesuai galeri yang dikirim).
$roomImages = [
    1 => ['assets/images/rooms/vip-1-1.jpg', 'assets/images/rooms/vip-1-2.jpg'],
    2 => ['assets/images/rooms/vip-2-1.jpg', 'assets/images/rooms/vip-2-2.jpg'],
    3 => ['assets/images/rooms/vip-3-1.jpg', 'assets/images/rooms/vip-3-2.jpg'],
];

$imageStatement = $pdo->prepare('UPDATE rooms SET image = ?, image_2 = ? WHERE id = ?');
foreach ($roomImages as $roomId => [$primary, $secondary]) {
    $imageStatement->execute([$primary, $secondary, $roomId]);
}

// Harga sewa per sesi — nilai contoh, ubah lewat tabel room_session_prices di phpMyAdmin.
$prices = [
    1 => [300000, 350000, 350000],
    2 => [100000, 125000, 125000],
    3 => [150000, 200000, 200000],
];

$sessions = $pdo->query('SELECT id, name FROM sessions WHERE active = 1 ORDER BY sort_order, name')->fetchAll();
$priceStatement = $pdo->prepare('
    INSERT INTO room_session_prices (room_id, session_id, price)
    VALUES (?, ?, ?)
    ON DUPLICATE KEY UPDATE price = VALUES(price)
');
$roomExists = $pdo->prepare('SELECT 1 FROM rooms WHERE id = ?');

foreach ($prices as $roomId => $sessionPrices) {
    // Room lama bisa saja sudah dihapus; harga resmi tetap dibentuk ulang oleh
    // migrate-vip-units-pricing.php lewat database/vip-units.php.
    $roomExists->execute([$roomId]);
    if ($roomExists->fetchColumn() === false) {
        continue;
    }

    foreach ($sessions as $index => $session) {
        if (!isset($sessionPrices[$index])) {
            continue;
        }
        $priceStatement->execute([$roomId, (int) $session['id'], $sessionPrices[$index]]);
    }
}

$roomCount = (int) $pdo->query('SELECT COUNT(*) FROM rooms WHERE active = 1')->fetchColumn();
$priceCount = (int) $pdo->query('SELECT COUNT(*) FROM room_session_prices')->fetchColumn();

echo "Migrasi room selesai: {$roomCount} room aktif, {$priceCount} entri harga per sesi.\n";
echo "Foto room: {$pdo->query('SELECT COUNT(*) FROM rooms WHERE image IS NOT NULL')->fetchColumn()} room.\n";
