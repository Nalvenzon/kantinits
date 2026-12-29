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

$seedSessions = $pdo->prepare('INSERT IGNORE INTO sessions (name, start_time, end_time, sort_order) VALUES (?, ?, ?, ?)');
foreach ([
    'Pagi' => ['08:00', '12:00', 1],
    'Siang' => ['12:00', '15:00', 2],
    'Sore' => ['15:00', '18:00', 3],
] as $name => [$start, $end, $sortOrder]) {
    $seedSessions->execute([$name, $start, $end, $sortOrder]);
}

// Kolom yang harus ada supaya halaman booking & order jalan.
$expectedColumns = [
    ['bookings', 'visitor_type'],
    ['bookings', 'activity_title'],
    ['bookings', 'pic_phone'],
    ['bookings', 'department'],
    ['bookings', 'nip'],
    ['bookings', 'email'],
    ['bookings', 'purpose'],
    ['menu_items', 'stock'],
    ['order_items', 'requested_quantity'],
    ['order_items', 'replaces_item'],
    ['order_items', 'substitute_note'],
    ['rooms', 'image'],
    ['rooms', 'image_2'],
    ['rooms', 'vip_group'],
    ['rooms', 'unit_type'],
    ['rooms', 'facilities'],
    ['room_session_prices', 'visitor_type'],
];

$columnCheck = $pdo->prepare('
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?
');

$missingColumns = static function () use ($expectedColumns, $columnCheck): array {
    $missing = [];
    foreach ($expectedColumns as [$table, $column]) {
        $columnCheck->execute([$table, $column]);
        if ((int) $columnCheck->fetchColumn() === 0) {
            $missing[] = "{$table}.{$column}";
        }
    }

    return $missing;
};

$runStep = static function (string $file) use ($pdo): void {
    $binary = PHP_BINARY !== '' ? PHP_BINARY : 'php';
    passthru(escapeshellarg($binary) . ' ' . escapeshellarg(__DIR__ . '/' . $file), $status);

    if ($status !== 0) {
        fwrite(STDERR, "Langkah {$file} gagal (kode {$status}), berhenti di sini.\n");
        exit(1);
    }
};

$pending = $missingColumns();
if ($pending !== []) {
    echo "Database lama terdeteksi, melengkapi: " . implode(', ', $pending) . ".\n";
    foreach ([
        'migrate-booking-biodata.php',
        'migrate-kantin-revisi.php',
        'migrate-rooms-gallery-price.php',
        'migrate-vip-units-pricing.php',
    ] as $file) {
        $runStep($file);
    }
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

$stillMissing = $missingColumns();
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
