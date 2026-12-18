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

/**
 * Menambahkan kolom bila belum ada (idempotent).
 */
function add_column(PDO $pdo, string $table, string $column, string $definition, string $after = ''): bool
{
    $statement = $pdo->prepare('
        SELECT COUNT(*)
        FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?
    ');
    $statement->execute([$table, $column]);

    if ((int) $statement->fetchColumn() > 0) {
        return false;
    }

    $position = $after !== '' ? " AFTER {$after}" : '';
    $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}{$position}");

    return true;
}

function table_exists(PDO $pdo, string $table): bool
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

foreach (['bookings', 'menu_items', 'order_items'] as $table) {
    if (!table_exists($pdo, $table)) {
        fwrite(STDERR, "Tabel {$table} belum ada. Jalankan database/setup.php terlebih dahulu.\n");
        exit(1);
    }
}

$changed = [];

// Booking: pemisah Internal/External, judul kegiatan, dan nomor PIC.
$changed[] = add_column(
    $pdo,
    'bookings',
    'visitor_type',
    "ENUM('internal', 'external') NOT NULL DEFAULT 'internal'",
    'code'
) ? 'bookings.visitor_type' : null;

$changed[] = add_column(
    $pdo,
    'bookings',
    'activity_title',
    'VARCHAR(150) NOT NULL DEFAULT \'\'',
    'visitor_type'
) ? 'bookings.activity_title' : null;

$changed[] = add_column(
    $pdo,
    'bookings',
    'pic_phone',
    "VARCHAR(30) NOT NULL DEFAULT ''",
    'phone'
) ? 'bookings.pic_phone' : null;

// Menu: sisa porsi per hari supaya pesanan sebagian bisa diganti menu lain.
$changed[] = add_column($pdo, 'menu_items', 'stock', 'SMALLINT UNSIGNED NULL', 'price')
    ? 'menu_items.stock'
    : null;

// Order item: jumlah permintaan awal dan tautan ke menu pengganti.
$changed[] = add_column($pdo, 'order_items', 'requested_quantity', 'SMALLINT UNSIGNED NULL', 'quantity')
    ? 'order_items.requested_quantity'
    : null;

$changed[] = add_column($pdo, 'order_items', 'replaces_item', 'VARCHAR(120) NULL', 'requested_quantity')
    ? 'order_items.replaces_item'
    : null;

$changed[] = add_column($pdo, 'order_items', 'substitute_note', 'VARCHAR(255) NULL', 'replaces_item')
    ? 'order_items.substitute_note'
    : null;

$changed = array_values(array_filter($changed));

// NIP boleh kosong untuk pemesan eksternal.
$pdo->exec("ALTER TABLE bookings MODIFY COLUMN nip VARCHAR(30) NOT NULL DEFAULT ''");

echo $changed === []
    ? "Migrasi revisi kantin: tidak ada perubahan, struktur sudah sesuai.\n"
    : "Migrasi revisi kantin selesai. Kolom baru: " . implode(', ', $changed) . ".\n";
