<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Setup hanya boleh dijalankan dari command line.\n");
}

require __DIR__ . '/../app/config.php';
require __DIR__ . '/../app/helpers.php';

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

$seedSessions = $pdo->prepare('INSERT IGNORE INTO sessions (name, sort_order) VALUES (?, ?)');
foreach (['Pagi' => 1, 'Siang' => 2, 'Sore' => 3] as $name => $sortOrder) {
    $seedSessions->execute([$name, $sortOrder]);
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
    $stands = [
        ['Bentok', 'Makanan'],
        ['Lumpia Semarang Om Dewo', 'Makanan'],
        ['Sambel Mbok Noermah', 'Makanan'],
    ];

    $standStatement = $pdo->prepare('INSERT IGNORE INTO stands (name, category) VALUES (?, ?)');
    foreach ($stands as [$name, $category]) {
        $standStatement->execute([$name, $category]);
    }

    $menu = [
        ['Bentok', 'Jasuke Moza Large', 'Jasuke moza dengan topping melimpah', 14000],
        ['Bentok', 'Nasi Ayam Regular', 'Paket nasi ayam goreng khas Bentok', 14000],
        ['Lumpia Semarang Om Dewo', 'Lumpia Original', 'Lumpia Semarang dengan saus khas', 12000],
        ['Sambel Mbok Noermah', 'Sambal Original', 'Sambal botol untuk pendamping makanan', 10000],
    ];

    $itemStatement = $pdo->prepare('
        INSERT IGNORE INTO menu_items (stand_id, name, description, price)
        SELECT id, ?, ?, ? FROM stands WHERE name = ?
    ');
    foreach ($menu as [$stand, $name, $description, $price]) {
        $itemStatement->execute([$name, $description, $price, $stand]);
    }
}

echo "Setup selesai. Database: {$database['name']}\n";
echo "Username admin: " . (getenv('ADMIN_USERNAME') ?: 'admin') . "\n";

if ($generatedPassword !== null) {
    echo "Password admin: {$generatedPassword}\n";
    echo "Simpan password ini; password tidak akan ditampilkan lagi.\n";
}

if (in_array('--demo', $argv, true)) {
    echo "Data demo stand dan menu sudah ditambahkan.\n";
}
