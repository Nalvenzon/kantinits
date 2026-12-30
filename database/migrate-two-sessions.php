<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Migrasi sesi hanya boleh dijalankan dari command line.\n");
}

require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/env.php';
require_once __DIR__ . '/../app/database.php';
require_once __DIR__ . '/vip-units.php';

kantinits_load_env(__DIR__ . '/../.env');

/*
 * Mengubah sesi Pagi/Siang/Sore menjadi dua sesi resmi:
 *   Sesi 1 = 09:00-11:30 WIB (memakai baris sesi "Pagi" lama, harga ikut angka Pagi)
 *   Sesi 2 = 13:00-15:30 WIB (memakai baris sesi "Siang" lama)
 *   Sore  = dinonaktifkan (barisnya tetap ada supaya booking lama masih punya nama sesi)
 *
 * Idempotent: dijalankan ulang aman, dan pada database baru hanya membuat dua baris sesi.
 * Tabel bookings/room_slots tidak diubah — baris sesi lama dipertahankan id-nya.
 */

$pdo = db();
$findId = $pdo->prepare('SELECT id FROM sessions WHERE name = ? LIMIT 1');

$findById = static function (string $name) use ($findId) {
    $findId->execute([$name]);
    $id = $findId->fetchColumn();

    return $id === false ? null : (int) $id;
};

$updateRow = $pdo->prepare('
    UPDATE sessions SET name = ?, start_time = ?, end_time = ?, sort_order = ?, active = 1 WHERE id = ?
');
$insertRow = $pdo->prepare('
    INSERT INTO sessions (name, start_time, end_time, sort_order, active) VALUES (?, ?, ?, ?, 1)
');
$deactivate = $pdo->prepare('UPDATE sessions SET active = 0 WHERE id = ?');
$movePrices = $pdo->prepare('
    INSERT IGNORE INTO room_session_prices (room_id, session_id, visitor_type, price)
    SELECT room_id, ?, visitor_type, price FROM room_session_prices WHERE session_id = ?
');
$dropPrices = $pdo->prepare('DELETE FROM room_session_prices WHERE session_id = ?');
$countSlots = $pdo->prepare('SELECT COUNT(*) FROM room_slots WHERE session_id = ?');
$countBookings = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE session_id = ?');
$retireState = $pdo->prepare('
    SELECT s.active, (SELECT COUNT(*) FROM room_session_prices p WHERE p.session_id = s.id) AS price_rows
    FROM sessions s WHERE s.name = ?
');

$changed = [];

foreach (vip_session_definitions() as $name => $definition) {
    $targetId = $findById($name);
    $legacyId = $definition['legacy'] !== '' && $definition['legacy'] !== $name ? $findById($definition['legacy']) : null;

    if ($targetId === null) {
        $sourceId = $legacyId ?? null;

        if ($sourceId === null) {
            $insertRow->execute([$name, $definition['start'], $definition['end'], $definition['sort']]);
            $targetId = (int) $pdo->lastInsertId();
            $changed[] = "{$name} dibuat";
        } else {
            $updateRow->execute([$name, $definition['start'], $definition['end'], $definition['sort'], $sourceId]);
            $changed[] = "{$definition['legacy']} → {$name}";
        }

        continue;
    }

    // Baris dengan nama target sudah ada lebih dulu (misal setup versi sebelumnya jalan sebagian):
    // pindahkan harganya ke baris target, lalu baris sesi lama dinonaktifkan.
    if ($legacyId !== null && $legacyId !== $targetId) {
        $countSlots->execute([$legacyId]);
        $countBookings->execute([$legacyId]);
        $usedSlots = (int) $countSlots->fetchColumn();
        $usedBookings = (int) $countBookings->fetchColumn();

        if ($usedSlots === 0 && $usedBookings === 0) {
            $movePrices->execute([$targetId, $legacyId]);
            $dropPrices->execute([$legacyId]);
            $pdo->exec('DELETE FROM sessions WHERE id = ' . $legacyId);
            $changed[] = "sesi {$definition['legacy']} ganda digabung ke {$name}";
        } else {
            $deactivate->execute([$legacyId]);
            $changed[] = "sesi {$definition['legacy']} ganda dinonaktifkan (dipakai {$usedBookings} booking)";
        }
    }

    $updateRow->execute([$name, $definition['start'], $definition['end'], $definition['sort'], $targetId]);
}

foreach (vip_retired_sessions() as $name) {
    $legacyId = $findById($name);

    if ($legacyId === null) {
        continue;
    }

    $retireState->execute([$name]);
    $state = $retireState->fetch(PDO::FETCH_ASSOC);

    if ($state === false || ((int) $state['active'] === 0 && (int) $state['price_rows'] === 0)) {
        continue;
    }

    // Harga sesi yang ditarik dihapus supaya jumlah barisnya sama dengan instalasi baru.
    // Kalau nanti sesinya diaktifkan lagi, `php database/setup.php` mengisi angkanya dari vip-units.php.
    $deactivate->execute([$legacyId]);
    $dropPrices->execute([$legacyId]);
    $changed[] = "{$name} dinonaktifkan";
}

$active = $pdo->query('SELECT name, start_time, end_time FROM sessions WHERE active = 1 ORDER BY sort_order, name')->fetchAll();
$labels = array_map(
    static fn (array $row): string => sprintf(
        '%s %s–%s',
        $row['name'],
        substr((string) $row['start_time'], 0, 5),
        substr((string) $row['end_time'], 0, 5)
    ),
    $active
);

echo $changed === []
    ? "Sesi sudah sesuai (tidak ada yang diubah).\n"
    : "Sesi diperbarui: " . implode('; ', $changed) . ".\n";
echo 'Sesi aktif: ' . (count($labels) > 0 ? implode(' | ', $labels) : 'belum ada') . ".\n";
echo count($active) > 2
    ? "PERHATIAN: lebih dari 2 sesi aktif — set active = 0 pada sesi yang tidak dipakai.\n"
    : '';
