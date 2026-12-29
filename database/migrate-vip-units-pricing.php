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
require_once __DIR__ . '/vip-units.php';

kantinits_load_env(__DIR__ . '/../.env');

function vip_column_exists(PDO $pdo, string $table, string $column): bool
{
    $statement = $pdo->prepare('
        SELECT COUNT(*)
        FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?
    ');
    $statement->execute([$table, $column]);

    return (int) $statement->fetchColumn() > 0;
}

function vip_table_exists(PDO $pdo, string $table): bool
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

if (!vip_table_exists($pdo, 'rooms')) {
    fwrite(STDERR, "Tabel rooms belum ada. Jalankan php database/setup.php terlebih dahulu.\n");
    exit(1);
}

$changes = [];

foreach ([
    'image' => 'VARCHAR(255) NULL AFTER capacity',
    'image_2' => 'VARCHAR(255) NULL AFTER image',
    'vip_group' => "VARCHAR(20) NULL AFTER image_2",
    'unit_type' => "ENUM('full', 'sub1', 'sub2') NULL AFTER vip_group",
    'facilities' => 'VARCHAR(255) NULL AFTER unit_type',
] as $column => $definition) {
    if (!vip_column_exists($pdo, 'rooms', $column)) {
        $pdo->exec('ALTER TABLE rooms ADD COLUMN ' . $column . ' ' . $definition);
        $changes[] = "rooms.$column";
    }
}

if (!vip_table_exists($pdo, 'room_session_prices')) {
    $pdo->exec('
        CREATE TABLE room_session_prices (
            room_id INT UNSIGNED NOT NULL,
            session_id INT UNSIGNED NOT NULL,
            visitor_type ENUM(\'internal\', \'external\') NOT NULL DEFAULT \'internal\',
            price BIGINT UNSIGNED NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (room_id, session_id, visitor_type),
            CONSTRAINT fk_rsp_room FOREIGN KEY (room_id) REFERENCES rooms (id) ON DELETE CASCADE,
            CONSTRAINT fk_rsp_session FOREIGN KEY (session_id) REFERENCES sessions (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ');
    $changes[] = 'tabel room_session_prices baru';
} elseif (!vip_column_exists($pdo, 'room_session_prices', 'visitor_type')) {
    $pdo->exec("ALTER TABLE room_session_prices ADD COLUMN visitor_type ENUM('internal', 'external') NOT NULL DEFAULT 'internal' AFTER session_id");
    $pdo->exec('ALTER TABLE room_session_prices DROP PRIMARY KEY, ADD PRIMARY KEY (room_id, session_id, visitor_type)');
    $changes[] = 'room_session_prices.visitor_type + primary key baru';
}

$summary = vip_units_seed($pdo);

echo $changes === []
    ? "Struktur database sudah sesuai, tidak ada kolom baru.\n"
    : "Kolom baru ditambahkan: " . implode(', ', $changes) . ".\n";

echo "Unit VIP: {$summary['rooms']} unit (Full/Sub 1/Sub 2 untuk VIP 1-3), harga: {$summary['prices']} entri.\n";
echo "Angka harga diambil dari database/vip-units.php; ubah di sana atau lewat tabel room_session_prices.\n";

// Rincian 54 baris harga hanya dicetak kalau diminta supaya `php database/setup.php` tetap enak dibaca.
if (!in_array('--prices', $argv, true)) {
    exit(0);
}

$rows = $pdo->query("
    SELECT r.name AS room, s.name AS session, p.visitor_type, p.price
    FROM room_session_prices p
    INNER JOIN rooms r ON r.id = p.room_id
    INNER JOIN sessions s ON s.id = p.session_id
    ORDER BY r.name, s.sort_order, p.visitor_type
")->fetchAll();

foreach ($rows as $row) {
    echo sprintf(
        "  %-13s %-6s %-9s %s\n",
        $row['room'],
        $row['session'],
        $row['visitor_type'],
        number_format((int) $row['price'], 0, ',', '.')
    );
}
