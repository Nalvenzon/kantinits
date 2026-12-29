<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Seed stand hanya boleh dijalankan dari command line.\n");
}

require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/env.php';
require_once __DIR__ . '/../app/database.php';

/**
 * Preset stand & menu Kantin Pusat ITS — salinan persis dari database pengembangan,
 * supaya semua mesin punya daftar yang sama setelah satu perintah setup.
 * Key = nama stand (kolom `stands.name` unik), tiap item = [nama menu, deskripsi, harga].
 * Ubah daftar ini kalau stand/menu resmi berubah, lalu jalankan `php database/setup.php`.
 */
function stand_menu_data(): array
{
    return [
        'Bentok' => [
            'category' => 'Makanan',
            'items' => [
                ['Jasuke Moza Large', 'Jasuke moza dengan topping melimpah', 14000],
                ['Nasi Ayam Regular', 'Paket nasi ayam goreng khas Bentok', 14000],
            ],
        ],
        'Lumpia Semarang Om Dewo' => [
            'category' => 'Makanan',
            'items' => [
                ['Lumpia Original', 'Lumpia Semarang dengan saus khas', 12000],
                ['Lumpia Besar', 'Portion besar untuk sharing', 20000],
            ],
        ],
        'Sambel Mbok Noermah' => [
            'category' => 'Makanan',
            'items' => [
                ['Sambal Original', 'Sambal botol untuk pendamping makanan', 10000],
                ['Nasi Pecel Komplit', 'Nasi pecel dengan rempeyek', 13000],
            ],
        ],
        'Depot Es Teh Indonesia' => [
            'category' => 'Minuman',
            'items' => [
                ['Es Teh Original', 'Teh manis dingin ukuran reguler', 8000],
                ['Lemon Tea', 'Teh dengan perasan lemon segar', 10000],
            ],
        ],
        'Bu Fatmah Nasi Rames' => [
            'category' => 'Makanan',
            'items' => [
                ['Nasi Rames Ayam Bakar', 'Nasi, ayam bakar, sayur, dan lalapan', 15000],
                ['Nasi Rames Bandeng', 'Nasi dengan bandeng bakar khas Bu Fatmah', 18000],
            ],
        ],
        'Cendol Dawet Pak Sasawi' => [
            'category' => 'Minuman',
            'items' => [
                ['Cendol Dawet', 'Cendol, santan, dan gula aren', 9000],
                ['Es Gempol Pleret', 'Minuman tradisional dengan potongan gempol', 10000],
            ],
        ],
    ];
}

/**
 * Menanamkan preset di atas ke tabel `stands` dan `menu_items`.
 * Idempotent: nama stand dan (stand, nama menu) dipakai sebagai kunci, jadi dijalankan
 * berulang tidak melahirkan baris kembar. Yang ditimpa hanya kategori, deskripsi, dan harga;
 * `stock`, `active`, dan `sold_out` tidak disentuh supaya status operasional tiap mesin
 * (stok harian, menu habis, stand dinonaktifkan) tidak hilang saat setup diulang.
 */
function seed_stands(PDO $pdo): array
{
    $summary = ['stands' => 0, 'items' => 0];

    $findStand = $pdo->prepare('SELECT id FROM stands WHERE name = ?');
    $findItem = $pdo->prepare('SELECT id FROM menu_items WHERE stand_id = ? AND name = ?');
    $upsertStand = $pdo->prepare('
        INSERT INTO stands (name, category) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE category = VALUES(category)
    ');
    $upsertItem = $pdo->prepare('
        INSERT INTO menu_items (stand_id, name, description, price) VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE description = VALUES(description), price = VALUES(price)
    ');

    foreach (stand_menu_data() as $standName => $stand) {
        $findStand->execute([$standName]);
        $knownStand = $findStand->fetchColumn();
        $upsertStand->execute([$standName, $stand['category']]);

        if ($knownStand === false) {
            $summary['stands']++;
            $standId = (int) $pdo->lastInsertId();
        } else {
            $standId = (int) $knownStand;
        }

        foreach ($stand['items'] as [$itemName, $description, $price]) {
            $findItem->execute([$standId, $itemName]);
            if ($findItem->fetchColumn() === false) {
                $summary['items']++;
            }

            $upsertItem->execute([$standId, $itemName, $description, $price]);
        }
    }

    return $summary;
}

if (PHP_SAPI === 'cli' && realpath($argv[0] ?? '') === realpath(__FILE__)) {
    kantinits_load_env(__DIR__ . '/../.env');

    $summary = seed_stands(Database::connection());
    echo $summary['stands'] + $summary['items'] === 0
        ? "Stand dan menu sudah sesuai preset, tidak ada baris baru.\n"
        : "Seed stand selesai: {$summary['stands']} stand baru, {$summary['items']} menu baru.\n";
}
