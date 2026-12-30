<?php

declare(strict_types=1);

/**
 * Daftar unit VIP yang bisa dipesan: tiap VIP punya 3 unit (Full, Sub 1, Sub 2)
 * yang berdiri bebas. Nama lama ("VIP Room 1") dipetakan ke nama baru supaya
 * booking yang sudah ada tidak kehilangan room-nya.
 */
function vip_unit_definitions(): array
{
    return [
        [
            'name' => 'VIP 1 Full',
            'group' => 'VIP 1',
            'unit' => 'full',
            'capacity' => null,
            'facilities' => 'TV 50 inch & speaker aktif',
            'image' => 'assets/images/rooms/vip-1-1.jpg',
            'image_2' => 'assets/images/rooms/vip-1-2.jpg',
            'aliases' => ['VIP Room 1', 'VIP 1'],
        ],
        [
            'name' => 'VIP 1 Sub 1',
            'group' => 'VIP 1',
            'unit' => 'sub1',
            'capacity' => 4,
            'facilities' => 'Tanpa fasilitas',
            'image' => 'assets/images/rooms/vip-1-1.jpg',
            'image_2' => 'assets/images/rooms/vip-1-2.jpg',
            'aliases' => [],
        ],
        [
            'name' => 'VIP 1 Sub 2',
            'group' => 'VIP 1',
            'unit' => 'sub2',
            'capacity' => 6,
            'facilities' => 'Tanpa fasilitas',
            'image' => 'assets/images/rooms/vip-1-1.jpg',
            'image_2' => 'assets/images/rooms/vip-1-2.jpg',
            'aliases' => [],
        ],
        [
            'name' => 'VIP 2 Full',
            'group' => 'VIP 2',
            'unit' => 'full',
            'capacity' => null,
            'facilities' => 'Proyektor & speaker',
            'image' => 'assets/images/rooms/vip-2-1.jpg',
            'image_2' => 'assets/images/rooms/vip-2-2.jpg',
            'aliases' => ['VIP Room 2', 'VIP 2'],
        ],
        [
            'name' => 'VIP 2 Sub 1',
            'group' => 'VIP 2',
            'unit' => 'sub1',
            'capacity' => null,
            'facilities' => 'Tanpa fasilitas',
            'image' => 'assets/images/rooms/vip-2-1.jpg',
            'image_2' => 'assets/images/rooms/vip-2-2.jpg',
            'aliases' => [],
        ],
        [
            'name' => 'VIP 2 Sub 2',
            'group' => 'VIP 2',
            'unit' => 'sub2',
            'capacity' => null,
            'facilities' => 'Tanpa fasilitas',
            'image' => 'assets/images/rooms/vip-2-1.jpg',
            'image_2' => 'assets/images/rooms/vip-2-2.jpg',
            'aliases' => [],
        ],
        [
            'name' => 'VIP 3 Full',
            'group' => 'VIP 3',
            'unit' => 'full',
            'capacity' => null,
            'facilities' => 'Proyektor & speaker aktif',
            'image' => 'assets/images/rooms/vip-3-1.jpg',
            'image_2' => 'assets/images/rooms/vip-3-2.jpg',
            'aliases' => ['VIP Room 3', 'VIP 3'],
        ],
        [
            'name' => 'VIP 3 Sub 1',
            'group' => 'VIP 3',
            'unit' => 'sub1',
            'capacity' => null,
            'facilities' => 'Tanpa fasilitas',
            'image' => 'assets/images/rooms/vip-3-1.jpg',
            'image_2' => 'assets/images/rooms/vip-3-2.jpg',
            'aliases' => [],
        ],
        [
            'name' => 'VIP 3 Sub 2',
            'group' => 'VIP 3',
            'unit' => 'sub2',
            'capacity' => null,
            'facilities' => 'Tanpa fasilitas',
            'image' => 'assets/images/rooms/vip-3-1.jpg',
            'image_2' => 'assets/images/rooms/vip-3-2.jpg',
            'aliases' => [],
        ],
    ];
}

/**
 * Harga per sesi [Sesi 1, Sesi 2] per jenis pemesan — angka yang dipakai di database utama
 * (Sesi 1 = 09:00-11:30 memakai angka Pagi lama, Sesi 2 = 13:00-15:30 memakai angka Siang lama).
 * Ubah di sini kalau harga resmi berubah, lalu jalankan `php database/setup.php`
 * (setup dan migrasi memakai file ini sebagai satu-satunya sumber), atau lewat SQL:
 * UPDATE room_session_prices SET price = ? WHERE room_id = ? AND session_id = ? AND visitor_type = ?
 */
function vip_price_definitions(): array
{
    return [
        'VIP 1' => [
            'full' => ['internal' => [300000, 350000], 'external' => [450000, 525000]],
            'sub1' => ['internal' => [125000, 150000], 'external' => [200000, 225000]],
            'sub2' => ['internal' => [175000, 200000], 'external' => [250000, 300000]],
        ],
        'VIP 2' => [
            'full' => ['internal' => [100000, 125000], 'external' => [150000, 190000]],
            'sub1' => ['internal' => [50000, 65000], 'external' => [75000, 100000]],
            'sub2' => ['internal' => [65000, 85000], 'external' => [100000, 125000]],
        ],
        'VIP 3' => [
            'full' => ['internal' => [150000, 200000], 'external' => [225000, 300000]],
            'sub1' => ['internal' => [75000, 100000], 'external' => [115000, 150000]],
            'sub2' => ['internal' => [100000, 125000], 'external' => [150000, 190000]],
        ],
    ];
}

/**
 * Daftar sesi resmi yang dipakai aplikasi. Sumber kebenaran untuk setup.php,
 * setup-full.sql, dan migrate-two-sessions.php.
 */
function vip_session_definitions(): array
{
    return [
        'Sesi 1' => ['start' => '09:00', 'end' => '11:30', 'sort' => 1, 'legacy' => 'Pagi'],
        'Sesi 2' => ['start' => '13:00', 'end' => '15:30', 'sort' => 2, 'legacy' => 'Siang'],
    ];
}

/** Nama sesi lama yang ditarik dari daftar booking (barisnya tetap ada untuk riwayat). */
function vip_retired_sessions(): array
{
    return ['Sore'];
}

/**
 * Membuat/memperbarui 9 unit VIP beserta harga per sesi per jenis pemesan.
 * Idempotent: dipanggil oleh setup.php dan migrate-vip-units-pricing.php.
 */
function vip_units_seed(PDO $pdo): array
{
    $sessions = $pdo->query('SELECT id FROM sessions WHERE active = 1 ORDER BY sort_order, name')->fetchAll();
    if ($sessions === []) {
        throw new RuntimeException('Tabel sessions masih kosong, jalankan setup.php dulu.');
    }

    $sessionIds = array_map(static fn (array $row): int => (int) $row['id'], $sessions);

    $findRoom = static function (array $names) use ($pdo): ?int {
        $placeholders = implode(',', array_fill(0, count($names), '?'));
        $statement = $pdo->prepare("SELECT id FROM rooms WHERE name IN ($placeholders) ORDER BY id LIMIT 1");
        $statement->execute($names);
        $id = $statement->fetchColumn();

        return $id === false ? null : (int) $id;
    };

    $updateRoom = $pdo->prepare('
        UPDATE rooms
        SET name = ?, capacity = ?, image = ?, image_2 = ?, active = 1, vip_group = ?, unit_type = ?, facilities = ?
        WHERE id = ?
    ');
    $insertRoom = $pdo->prepare('
        INSERT INTO rooms (name, capacity, image, image_2, active, vip_group, unit_type, facilities)
        VALUES (?, ?, ?, ?, 1, ?, ?, ?)
    ');

    $roomCount = 0;
    $roomIdByUnit = [];

    foreach (vip_unit_definitions() as $unit) {
        $roomId = $findRoom(array_merge([$unit['name']], $unit['aliases']));

        if ($roomId === null) {
            $insertRoom->execute([
                $unit['name'], $unit['capacity'], $unit['image'], $unit['image_2'],
                $unit['group'], $unit['unit'], $unit['facilities'],
            ]);
            $roomId = (int) $pdo->lastInsertId();
        } else {
            $updateRoom->execute([
                $unit['name'], $unit['capacity'], $unit['image'], $unit['image_2'],
                $unit['group'], $unit['unit'], $unit['facilities'], $roomId,
            ]);
        }

        $roomIdByUnit[$unit['group']][$unit['unit']] = $roomId;
        $roomCount++;
    }

    $upsertPrice = $pdo->prepare('
        INSERT INTO room_session_prices (room_id, session_id, visitor_type, price)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE price = VALUES(price)
    ');

    $priceCount = 0;
    foreach (vip_price_definitions() as $group => $units) {
        foreach ($units as $unitType => $byVisitor) {
            if (!isset($roomIdByUnit[$group][$unitType])) {
                continue;
            }

            foreach ($byVisitor as $visitorType => $perSession) {
                foreach ($perSession as $index => $price) {
                    if (!isset($sessionIds[$index])) {
                        continue;
                    }

                    $upsertPrice->execute([$roomIdByUnit[$group][$unitType], $sessionIds[$index], $visitorType, (int) $price]);
                    $priceCount++;
                }
            }
        }
    }

    return ['rooms' => $roomCount, 'prices' => $priceCount];
}
