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

// Data stand dan menu belum diputuskan. Isi array di bawah langsung lewat tabel
// atau kembalikan preset di sini kalau datanya sudah fix.
// Bentuk: 'Nama Stand' => ['category' => 'Makanan', 'items' => [['Nama Menu', 'Deskripsi', 15000], ...]]
function demo_stand_data(): array
{
    return [];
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
