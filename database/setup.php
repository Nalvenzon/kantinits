<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Setup hanya boleh dijalankan dari command line.\n");
}

require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/env.php';
require_once __DIR__ . '/../app/database.php';
require_once __DIR__ . '/vip-units.php';
require_once __DIR__ . '/seed-stands.php';

kantinits_load_env(__DIR__ . '/../.env');

/*
 * Satu perintah untuk semua kondisi database:
 *   php database/setup.php
 * Database belum ada  -> dibuat, schema ditambah, sesi/unit VIP/stand menu diisi.
 * Database lama      -> kolom yang ketinggalan ditambah lewat file migrasi, data lama tetap utuh.
 * Dijalankan berulang aman (idempotent); tabel bookings/orders/room_slots tidak pernah diubah.
 */

$database = config('database');
$dsn = sprintf('mysql:host=%s;port=%d;charset=%s', $database['host'], $database['port'], $database['charset']);
$safeName = str_replace('`', '``', $database['name']);

try {
    $pdo = new PDO(
        sprintf('%s;dbname=%s', $dsn, $database['name']),
        $database['username'],
        $database['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    echo "Database `{$database['name']}` sudah ada, struktur disesuaikan bila perlu.\n";
} catch (PDOException $exception) {
    if ((int) $exception->getCode() !== 1049) {
        fwrite(STDERR, 'Koneksi database gagal: ' . $exception->getMessage() . PHP_EOL);
        exit(1);
    }

    $pdo = new PDO($dsn, $database['username'], $database['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $safeName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `' . $safeName . '`');
    echo "Database `{$database['name']}` dibuat.\n";
}

$schema = file_get_contents(__DIR__ . '/schema.sql');

if ($schema === false) {
    fwrite(STDERR, "Schema database tidak ditemukan.\n");
    exit(1);
}

foreach (explode(";\n", $schema) as $query) {
    if (trim($query) !== '') {
        $pdo->exec($query);
    }
}

$runStep = static function (string $file) use ($pdo): void {
    $binary = PHP_BINARY !== '' ? PHP_BINARY : 'php';
    passthru(escapeshellarg($binary) . ' ' . escapeshellarg(__DIR__ . '/' . $file), $status);

    if ($status !== 0) {
        fwrite(STDERR, "Langkah {$file} gagal (kode {$status}), berhenti di sini.\n");
        exit(1);
    }
};

// Sesi resmi: Sesi 1 (09:00-11:30) dan Sesi 2 (13:00-15:30). Migrasi ini selalu dijalankan
// supaya sesi lama (Pagi/Siang/Sore) diganti, bukan ditambahkan di sampingnya, dan harga sesi
// yang ditarik ikut terhapus. Idempotent: kalau sudah sesuai, tidak ada yang diubah.
echo "Menyesuaikan sesi booking menjadi " . implode(' + ', array_keys(vip_session_definitions())) . ".\n";
$runStep('migrate-two-sessions.php');

$seedSessions = $pdo->prepare('
    INSERT INTO sessions (name, start_time, end_time, sort_order, active)
    VALUES (?, ?, ?, ?, 1)
    ON DUPLICATE KEY UPDATE start_time = VALUES(start_time), end_time = VALUES(end_time),
                            sort_order = VALUES(sort_order), active = 1
');
foreach (vip_session_definitions() as $name => $definition) {
    $seedSessions->execute([$name, $definition['start'], $definition['end'], $definition['sort']]);
}

// Kolom yang harus ada supaya halaman booking & order jalan, dipetakan ke file migrasinya.
$migrations = [
    'migrate-booking-biodata.php' => [
        ['bookings', 'department'],
        ['bookings', 'nip'],
        ['bookings', 'email'],
        ['bookings', 'purpose'],
    ],
    'migrate-kantin-revisi.php' => [
        ['bookings', 'visitor_type'],
        ['bookings', 'activity_title'],
        ['bookings', 'pic_phone'],
        ['menu_items', 'stock'],
        ['order_items', 'requested_quantity'],
        ['order_items', 'replaces_item'],
        ['order_items', 'substitute_note'],
    ],
    'migrate-rooms-gallery-price.php' => [
        ['rooms', 'image'],
        ['rooms', 'image_2'],
        ['room_session_prices', 'visitor_type'],
    ],
    'migrate-vip-units-pricing.php' => [
        ['rooms', 'vip_group'],
        ['rooms', 'unit_type'],
        ['rooms', 'facilities'],
    ],
    'migrate-order-confirmation.php' => [
        ['orders', 'confirmed_at'],
    ],
];

$columnCheck = $pdo->prepare('
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?
');

$missingColumns = static function (array $columns) use ($columnCheck): array {
    $missing = [];
    foreach ($columns as [$table, $column]) {
        $columnCheck->execute([$table, $column]);
        if ((int) $columnCheck->fetchColumn() === 0) {
            $missing[] = "{$table}.{$column}";
        }
    }

    return $missing;
};

$allExpected = array_merge(...array_values($migrations));

foreach ($migrations as $file => $columns) {
    $pending = $missingColumns($columns);
    if ($pending === []) {
        continue;
    }

    echo "Database lama terdeteksi, melengkapi: " . implode(', ', $pending) . ".\n";
    $runStep($file);
}

// Aksi ON DELETE disamakan supaya hapus booking/pesanan dari phpMyAdmin tidak error #1451.
$expectedRules = [
    'fk_slots_booking' => 'SET NULL',
    'fk_orders_booking' => 'CASCADE',
    'fk_order_items_order' => 'CASCADE',
    'fk_menu_stand' => 'CASCADE',
];

$ruleCheck = $pdo->prepare('
    SELECT DELETE_RULE FROM information_schema.referential_constraints
    WHERE constraint_schema = DATABASE() AND constraint_name = ?
');
$staleRules = [];
foreach ($expectedRules as $name => $rule) {
    $ruleCheck->execute([$name]);
    $current = $ruleCheck->fetchColumn();
    if ($current === false || strtoupper((string) $current) !== $rule) {
        $staleRules[] = $name;
    }
}

if ($staleRules !== []) {
    echo "Menyesuaikan foreign key: " . implode(', ', $staleRules) . ".\n";
    $runStep('migrate-fk-ondelete.php');
}

$stillMissing = $missingColumns($allExpected);
if ($stillMissing !== []) {
    fwrite(STDERR, 'Kolom berikut masih belum ada: ' . implode(', ', $stillMissing) . ".\n");
    exit(1);
}

// Unit VIP + harga per sesi per jenis pemesan (sumber: database/vip-units.php).
$units = vip_units_seed($pdo);
$stands = seed_stands($pdo);

$counts = [
    'room VIP aktif' => (int) $pdo->query('SELECT COUNT(*) FROM rooms WHERE active = 1')->fetchColumn(),
    'harga per sesi' => (int) $pdo->query('SELECT COUNT(*) FROM room_session_prices')->fetchColumn(),
    'stand' => (int) $pdo->query('SELECT COUNT(*) FROM stands')->fetchColumn(),
    'menu' => (int) $pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn(),
    'sesi' => (int) $pdo->query('SELECT COUNT(*) FROM sessions WHERE active = 1')->fetchColumn(),
];

echo "\nSetup selesai. Database: {$database['name']}\n";
echo "Unit VIP: {$units['rooms']} unit, harga per sesi: {$units['prices']} entri.\n";
echo $stands['stands'] + $stands['items'] === 0
    ? "Stand & menu: sudah sesuai preset.\n"
    : "Stand & menu: {$stands['stands']} stand baru, {$stands['items']} menu baru ditambahkan.\n";
echo "Hitungan akhir: " . implode(', ', array_map(
    static fn (string $label, int $value): string => "{$value} {$label}",
    array_keys($counts),
    $counts
)) . ".\n";
echo "Data booking, pesanan, dan slot room tidak disentuh.\n";
