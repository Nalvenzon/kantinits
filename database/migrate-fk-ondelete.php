<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Migrasi foreign key hanya boleh dijalankan dari command line.\n");
}

require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/env.php';
require_once __DIR__ . '/../app/database.php';

kantinits_load_env(__DIR__ . '/../.env');

/*
 * Mengatur aksi hapus (ON DELETE) foreign key supaya menghapus satu baris booking/pesanan
 * lewat phpMyAdmin tidak lagi error #1451 "Cannot delete or update a parent row".
 *
 * Idempotent: hanya ALTER kalau aturannya belum sesuai. Data transaksi tidak diubah isinya,
 * struktur relasi saja yang disamakan, jadi aman dijalankan ulang / lewat setup.php.
 *
 * Yang sengaja TIDAK dibuat CASCADE:
 *   - order_items.fk_order_items_menu: baris pesanan tidak boleh ikut hilang saat menu dihapus.
 *     Untuk mematikan menu cukup set menu_items.active = 0 (halaman order menyaring active = 1).
 *   - fk_bookings_room / fk_bookings_session / fk_slots_room / fk_slots_session: room & sesi
 *     adalah data referensi, menghapusnya tidak boleh ikut menghapus riwayat booking.
 */

$pdo = db();

$targets = [
    // tabel, constraint, kolom, tabel referensi, kolom referensi, ON DELETE
    ['room_slots', 'fk_slots_booking', 'booking_id', 'bookings', 'id', 'SET NULL'],
    ['orders', 'fk_orders_booking', 'booking_id', 'bookings', 'id', 'CASCADE'],
    ['order_items', 'fk_order_items_order', 'order_id', 'orders', 'id', 'CASCADE'],
    ['menu_items', 'fk_menu_stand', 'stand_id', 'stands', 'id', 'CASCADE'],
];

$tableCheck = $pdo->prepare('
    SELECT COUNT(*) FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_name = ?
');
$columnCheck = $pdo->prepare('
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?
');
$ruleCheck = $pdo->prepare('
    SELECT DELETE_RULE FROM information_schema.referential_constraints
    WHERE constraint_schema = DATABASE() AND constraint_name = ?
');

$changed = [];

foreach ($targets as [$table, $constraint, $column, $refTable, $refColumn, $rule]) {
    $tableCheck->execute([$table]);
    if ((int) $tableCheck->fetchColumn() === 0) {
        echo "Tabel {$table} belum ada, dilewati (jalankan php database/setup.php dulu).\n";
        continue;
    }

    $columnCheck->execute([$table, $column]);
    if ((int) $columnCheck->fetchColumn() === 0) {
        echo "Kolom {$table}.{$column} belum ada, dilewati.\n";
        continue;
    }

    $ruleCheck->execute([$constraint]);
    $current = $ruleCheck->fetchColumn();

    if ($current !== false && strtoupper((string) $current) === $rule) {
        continue;
    }

    if ($current !== false) {
        $pdo->exec("ALTER TABLE {$table} DROP FOREIGN KEY {$constraint}");
    }

    $pdo->exec(sprintf(
        'ALTER TABLE %s ADD CONSTRAINT %s FOREIGN KEY (%s) REFERENCES %s (%s) ON DELETE %s',
        $table,
        $constraint,
        $column,
        $refTable,
        $refColumn,
        $rule
    ));

    $changed[] = "{$table}.{$constraint} → ON DELETE {$rule}";
}

echo $changed === []
    ? "Foreign key sudah sesuai, tidak ada yang diubah.\n"
    : "Foreign key diperbarui: " . implode('; ', $changed) . ".\n";
