<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Setup hanya boleh dijalankan dari command line.\n");
}

require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/env.php';

kantinits_load_env(__DIR__ . '/../.env');

$database = config('database');
$dsn = sprintf('mysql:host=%s;port=%d;charset=%s', $database['host'], $database['port'], $database['charset']);

try {
    $pdo = new PDO(
        sprintf('%s;dbname=%s', $dsn, $database['name']),
        $database['username'],
        $database['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $exception) {
    if ((int) $exception->getCode() !== 1049) {
        fwrite(STDERR, 'Koneksi database gagal: ' . $exception->getMessage() . PHP_EOL);
        exit(1);
    }

    $pdo = new PDO($dsn, $database['username'], $database['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '``', $database['name']) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `' . str_replace('`', '``', $database['name']) . '`');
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

$seedRooms = $pdo->prepare('INSERT IGNORE INTO rooms (name, capacity) VALUES (?, NULL)');
foreach (['VIP Room 1', 'VIP Room 2', 'VIP Room 3', 'VIP Room 4'] as $room) {
    $seedRooms->execute([$room]);
}

$seedSessions = $pdo->prepare('INSERT IGNORE INTO sessions (name, start_time, end_time, sort_order) VALUES (?, ?, ?, ?)');
foreach ([
    'Pagi' => ['08:00', '12:00', 1],
    'Siang' => ['12:00', '15:00', 2],
    'Sore' => ['15:00', '18:00', 3],
] as $name => [$start, $end, $sortOrder]) {
    $seedSessions->execute([$name, $start, $end, $sortOrder]);
}

$generatedPassword = null;
$adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();

if ($adminCount === 0) {
    $username = getenv('ADMIN_USERNAME') ?: 'admin';
    $password = getenv('ADMIN_PASSWORD') ?: substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789'), 0, 14);

    if (getenv('ADMIN_PASSWORD') === false) {
        $generatedPassword = $password;
    }

    $statement = $pdo->prepare('INSERT INTO admins (username, password_hash, name) VALUES (?, ?, ?)');
    $statement->execute([$username, password_hash($password, PASSWORD_DEFAULT), 'Admin Kantin']);
}

if (in_array('--demo', $argv, true)) {
    require_once __DIR__ . '/seed-demo-stands.php';
    $summary = seed_demo_stands($pdo);
}

echo "Setup selesai. Database: {$database['name']}\n";
echo "Username admin: " . (getenv('ADMIN_USERNAME') ?: 'admin') . "\n";

if ($generatedPassword !== null) {
    echo "Password admin: {$generatedPassword}\n";
    echo "Simpan password ini; password tidak akan ditampilkan lagi.\n";
}

if (isset($summary)) {
    echo "Data demo: {$summary['stands']} stand baru, {$summary['items']} menu baru ditambahkan.\n";
}

$expectedColumns = [
    ['bookings', 'visitor_type'],
    ['bookings', 'activity_title'],
    ['bookings', 'pic_phone'],
    ['menu_items', 'stock'],
    ['order_items', 'requested_quantity'],
];

$columnCheck = $pdo->prepare('
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?
');
$missingColumns = [];

foreach ($expectedColumns as [$table, $column]) {
    $columnCheck->execute([$table, $column]);
    if ((int) $columnCheck->fetchColumn() === 0) {
        $missingColumns[] = "{$table}.{$column}";
    }
}

if ($missingColumns !== []) {
    echo "\nDatabase lama terdeteksi, kolom berikut belum ada: " . implode(', ', $missingColumns) . ".\n";
    echo "Jalankan: php database/migrate-kantin-revisi.php\n";
}
