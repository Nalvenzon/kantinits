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

function booking_column_exists(PDO $pdo, string $table, string $column): bool
{
    $statement = $pdo->prepare('
        SELECT COUNT(*)
        FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?
    ');
    $statement->execute([$table, $column]);

    return (int) $statement->fetchColumn() > 0;
}

$pdo = db();

$tableCheck = $pdo->prepare("
    SELECT COUNT(*)
    FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_name = 'bookings'
");
$tableCheck->execute();

if ((int) $tableCheck->fetchColumn() === 0) {
    fwrite(STDERR, "Tabel bookings belum ada. Jalankan database/setup.php terlebih dahulu.\n");
    exit(1);
}

if (!booking_column_exists($pdo, 'bookings', 'department')) {
    if (booking_column_exists($pdo, 'bookings', 'organization')) {
        $pdo->exec('ALTER TABLE bookings CHANGE COLUMN organization department VARCHAR(150) NOT NULL');
    } else {
        $pdo->exec("ALTER TABLE bookings ADD COLUMN department VARCHAR(150) NOT NULL DEFAULT '' AFTER customer_name");
    }
}

if (!booking_column_exists($pdo, 'bookings', 'nip')) {
    $pdo->exec("ALTER TABLE bookings ADD COLUMN nip VARCHAR(30) NOT NULL DEFAULT '' AFTER code");
}

if (!booking_column_exists($pdo, 'bookings', 'email')) {
    $pdo->exec("ALTER TABLE bookings ADD COLUMN email VARCHAR(150) NOT NULL DEFAULT '' AFTER phone");
}

if (!booking_column_exists($pdo, 'bookings', 'purpose')) {
    $pdo->exec("ALTER TABLE bookings ADD COLUMN purpose VARCHAR(500) NOT NULL DEFAULT '' AFTER email");
}

echo "Migrasi biodata booking selesai.\n";
