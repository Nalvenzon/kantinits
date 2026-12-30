<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Migrasi konfirmasi pesanan hanya boleh dijalankan dari command line.\n");
}

require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/env.php';
require_once __DIR__ . '/../app/database.php';

kantinits_load_env(__DIR__ . '/../.env');

/*
 * Menambah kolom orders.confirmed_at: penanda customer sudah mengonfirmasi kalau menunya
 * sudah final. Setelah barisnya terisi, halaman order untuk booking itu dikunci supaya
 * tidak ada perubahan menu yang membingungkan dapur/admin.
 *
 * Idempotent: kolom sudah ada -> tidak ada yang diubah. Data pesanan lama tetap NULL
 * (belum dikonfirmasi), status dapur di kolom orders.status tidak tersentuh.
 */

$pdo = db();

$columnCheck = $pdo->prepare('
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = \'orders\' AND column_name = \'confirmed_at\'
');
$columnCheck->execute();

if ((int) $columnCheck->fetchColumn() > 0) {
    echo "Kolom orders.confirmed_at sudah ada, tidak ada yang diubah.\n";
    exit(0);
}

$pdo->exec('ALTER TABLE orders ADD COLUMN confirmed_at TIMESTAMP NULL AFTER notes');
echo "Kolom orders.confirmed_at ditambahkan (isi = pesanan sudah dikonfirmasi customer).\n";
echo 'Untuk membatalkan konfirmasi lewat SQL: UPDATE orders SET confirmed_at = NULL WHERE code = ?' . "\n";
