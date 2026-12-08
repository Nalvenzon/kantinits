<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Seed demo hanya boleh dijalankan dari command line.\n");
}

require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/env.php';
require_once __DIR__ . '/../app/database.php';

function demo_stand_data(): array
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

function seed_demo_stands(PDO $pdo): array
{
    $summary = ['stands' => 0, 'items' => 0];

    $standStatement = $pdo->prepare('INSERT IGNORE INTO stands (name, category) VALUES (?, ?)');
    $itemStatement = $pdo->prepare('
        INSERT IGNORE INTO menu_items (stand_id, name, description, price)
        SELECT id, ?, ?, ? FROM stands WHERE name = ?
    ');

    foreach (demo_stand_data() as $standName => $stand) {
        $standStatement->execute([$standName, $stand['category']]);
        $summary['stands'] += $standStatement->rowCount();

        foreach ($stand['items'] as [$itemName, $description, $price]) {
            $itemStatement->execute([$itemName, $description, $price, $standName]);
            $summary['items'] += $itemStatement->rowCount();
        }
    }

    return $summary;
}

if (PHP_SAPI === 'cli' && realpath($argv[0] ?? '') === realpath(__FILE__)) {
    $summary = seed_demo_stands(Database::connection());
    echo "Seed demo selesai: {$summary['stands']} stand baru, {$summary['items']} menu baru.\n";
}
