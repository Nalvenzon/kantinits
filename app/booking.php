<?php

declare(strict_types=1);

final class BookingException extends RuntimeException
{
}

function booking_active_sessions(): array
{
    return db()->query('
        SELECT id, name, start_time, end_time
        FROM sessions
        WHERE active = 1
        ORDER BY sort_order, name
    ')->fetchAll();
}

function booking_active_rooms(): array
{
    return db()->query('
        SELECT id, name, capacity, image, image_2
        FROM rooms
        WHERE active = 1
        ORDER BY name
    ')->fetchAll();
}

function booking_ensure_slots(PDO $pdo, string $date, int $sessionId): void
{
    $statement = $pdo->prepare('
        INSERT IGNORE INTO room_slots (room_id, session_id, slot_date)
        SELECT id, ?, ? FROM rooms WHERE active = 1
    ');
    $statement->execute([$sessionId, $date]);
}

function booking_availability(string $date, int $sessionId): array
{
    $pdo = db();
    $pdo->beginTransaction();
    booking_ensure_slots($pdo, $date, $sessionId);
    $pdo->commit();

    $statement = $pdo->prepare('
        SELECT r.id, r.name, r.capacity, r.image, r.image_2, p.price,
               b.id AS booking_id, b.status
        FROM rooms r
        LEFT JOIN room_session_prices p ON p.room_id = r.id AND p.session_id = ?
        LEFT JOIN room_slots s
            ON s.room_id = r.id AND s.session_id = ? AND s.slot_date = ?
        LEFT JOIN bookings b ON b.id = s.booking_id
        WHERE r.active = 1
        ORDER BY r.name
    ');
    $statement->execute([$sessionId, $sessionId, $date]);

    return array_map(static function (array $room): array {
        $room['is_available'] = $room['booking_id'] === null;
        $room['availability_label'] = $room['is_available']
            ? 'Tersedia'
            : ($room['status'] === 'pending' ? 'Menunggu Konfirmasi' : 'Sudah Dibooking');
        $room['price'] = $room['price'] !== null ? (int) $room['price'] : null;

        return $room;
    }, $statement->fetchAll());
}

function booking_find_by_code(string $code): ?array
{
    $statement = db()->prepare('
        SELECT b.*, r.name AS room_name, r.capacity, s.name AS session_name,
               s.start_time, s.end_time
        FROM bookings b
        INNER JOIN rooms r ON r.id = b.room_id
        INNER JOIN sessions s ON s.id = b.session_id
        WHERE b.code = ?
        LIMIT 1
    ');
    $statement->execute([strtoupper(trim($code))]);

    return $statement->fetch() ?: null;
}

function booking_find_by_id(int $id): ?array
{
    $statement = db()->prepare('
        SELECT b.*, r.name AS room_name, r.capacity, s.name AS session_name,
               s.start_time, s.end_time
        FROM bookings b
        INNER JOIN rooms r ON r.id = b.room_id
        INNER JOIN sessions s ON s.id = b.session_id
        WHERE b.id = ?
        LIMIT 1
    ');
    $statement->execute([$id]);

    return $statement->fetch() ?: null;
}

function booking_create(array $input): array
{
    $date = (string) ($input['booking_date'] ?? '');
    $sessionId = (int) ($input['session_id'] ?? 0);
    $roomId = (int) ($input['room_id'] ?? 0);
    $visitorType = strtolower(trim((string) ($input['visitor_type'] ?? 'internal')));
    $activityTitle = trim((string) ($input['activity_title'] ?? ''));
    $nip = trim((string) ($input['nip'] ?? ''));
    $customerName = trim((string) ($input['customer_name'] ?? ''));
    $department = trim((string) ($input['department'] ?? ''));
    $phone = trim((string) ($input['phone'] ?? ''));
    $picPhone = trim((string) ($input['pic_phone'] ?? ''));
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $purpose = trim((string) ($input['purpose'] ?? ''));
    $notes = trim((string) ($input['notes'] ?? ''));

    if (!in_array($visitorType, ['internal', 'external'], true)) {
        throw new BookingException('Jenis pemesan tidak valid.');
    }

    if (!valid_future_date($date)) {
        throw new BookingException('Tanggal booking tidak valid.');
    }

    if ($activityTitle === '' || mb_strlen($activityTitle) < 3) {
        throw new BookingException('Judul kegiatan wajib diisi.');
    }

    if (mb_strlen($activityTitle) > 150) {
        throw new BookingException('Judul kegiatan maksimal 150 karakter.');
    }

    // NIP hanya berlaku untuk warga ITS (internal). Pemesan eksternal tidak pakai NIP.
    if ($visitorType === 'internal' && ($nip === '' || !preg_match('/^[A-Za-z0-9\-\/.]{5,30}$/', $nip))) {
        throw new BookingException('NIP wajib diisi dengan benar untuk pemesan internal.');
    }

    if ($visitorType === 'external') {
        $nip = '';
    }

    if ($customerName === '' || mb_strlen($customerName) < 2) {
        throw new BookingException('Nama wajib diisi.');
    }

    if ($department === '' || mb_strlen($department) < 2) {
        throw new BookingException($visitorType === 'internal'
            ? 'Unit atau fakultas asal wajib diisi.'
            : 'Instansi atau perusahaan asal wajib diisi.');
    }

    if (!preg_match('/^[0-9+()\-\s]{8,30}$/', $phone)) {
        throw new BookingException('Nomor telepon tidak valid.');
    }

    if ($picPhone === '') {
        $picPhone = $phone;
    }

    if (!preg_match('/^[0-9+()\-\s]{8,30}$/', $picPhone)) {
        throw new BookingException('Nomor PIC tidak valid.');
    }

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        throw new BookingException('Email tidak valid.');
    }

    if (mb_strlen($purpose) > 500) {
        throw new BookingException('Detail kegiatan maksimal 500 karakter.');
    }

    if (mb_strlen($notes) > 500) {
        throw new BookingException('Catatan maksimal 500 karakter.');
    }

    $pdo = db();
    $check = $pdo->prepare('SELECT id FROM sessions WHERE id = ? AND active = 1 LIMIT 1');
    $check->execute([$sessionId]);
    if (!$check->fetch()) {
        throw new BookingException('Sesi booking tidak tersedia.');
    }

    $check = $pdo->prepare('SELECT id FROM rooms WHERE id = ? AND active = 1 LIMIT 1');
    $check->execute([$roomId]);
    if (!$check->fetch()) {
        throw new BookingException('VIP Room tidak tersedia.');
    }

    $pdo->beginTransaction();

    try {
        booking_ensure_slots($pdo, $date, $sessionId);
        $slot = $pdo->prepare('
            SELECT id, booking_id FROM room_slots
            WHERE room_id = ? AND session_id = ? AND slot_date = ?
            FOR UPDATE
        ');
        $slot->execute([$roomId, $sessionId, $date]);
        $slotData = $slot->fetch();

        if (!$slotData || $slotData['booking_id'] !== null) {
            throw new BookingException('Maaf, VIP Room ini baru saja dibooking. Silakan pilih room atau sesi lain.');
        }

        $code = booking_code();
        $insert = $pdo->prepare('
            INSERT INTO bookings (
                code, visitor_type, activity_title, nip, customer_name, department,
                phone, pic_phone, email, purpose, notes,
                booking_date, session_id, room_id, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $insert->execute([
            $code,
            $visitorType,
            $activityTitle,
            $nip,
            $customerName,
            $department,
            $phone,
            $picPhone,
            $email,
            $purpose,
            $notes !== '' ? $notes : null,
            $date,
            $sessionId,
            $roomId,
            'pending',
        ]);
        $bookingId = (int) $pdo->lastInsertId();

        $update = $pdo->prepare('UPDATE room_slots SET booking_id = ? WHERE id = ?');
        $update->execute([$bookingId, (int) $slotData['id']]);

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }

    return booking_find_by_id($bookingId);
}

function booking_update_status(int $bookingId, string $newStatus): array
{
    $allowed = match ($newStatus) {
        'approved' => ['pending'],
        'rejected' => ['pending'],
        'cancelled' => ['pending', 'approved'],
        'completed' => ['approved'],
        default => [],
    };

    if ($allowed === []) {
        throw new BookingException('Status booking tidak valid.');
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $statement = $pdo->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
        $statement->execute([$bookingId]);
        $booking = $statement->fetch();

        if (!$booking || !in_array($booking['status'], $allowed, true)) {
            throw new BookingException('Booking tidak ditemukan atau statusnya sudah berubah.');
        }

        if ($newStatus === 'approved') {
            $slot = $pdo->prepare('
                SELECT booking_id FROM room_slots
                WHERE room_id = ? AND session_id = ? AND slot_date = ?
                FOR UPDATE
            ');
            $slot->execute([$booking['room_id'], $booking['session_id'], $booking['booking_date']]);
            $slotData = $slot->fetch();

            if (!$slotData || (int) $slotData['booking_id'] !== $bookingId) {
                throw new BookingException('Slot ruang sudah tidak tersedia. Booking tidak dapat disetujui.');
            }
        }

        $update = $pdo->prepare('
            UPDATE bookings
            SET status = ?, decided_at = NOW()
            WHERE id = ?
        ');
        $update->execute([$newStatus, $bookingId]);

        if (in_array($newStatus, ['rejected', 'cancelled'], true)) {
            $release = $pdo->prepare('
                UPDATE room_slots SET booking_id = NULL
                WHERE booking_id = ?
            ');
            $release->execute([$bookingId]);
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }

    return booking_find_by_id($bookingId);
}

function booking_list(array $filters = []): array
{
    $where = [];
    $params = [];

    if (!empty($filters['date'])) {
        $where[] = 'b.booking_date = ?';
        $params[] = $filters['date'];
    }

    if (!empty($filters['status'])) {
        $where[] = 'b.status = ?';
        $params[] = $filters['status'];
    }

    if (!empty($filters['search'])) {
        $where[] = '(b.code LIKE ? OR b.nip LIKE ? OR b.customer_name LIKE ? OR b.department LIKE ? OR b.email LIKE ? OR b.activity_title LIKE ?)';
        $search = '%' . $filters['search'] . '%';
        $params[] = $search;
        $params[] = $search;
        $params[] = $search;
        $params[] = $search;
        $params[] = $search;
        $params[] = $search;
    }

    $sql = '
        SELECT b.*, r.name AS room_name, s.name AS session_name
        FROM bookings b
        INNER JOIN rooms r ON r.id = b.room_id
        INNER JOIN sessions s ON s.id = b.session_id
    ';

    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= ' ORDER BY b.booking_date DESC, s.sort_order, b.created_at DESC LIMIT 200';
    $statement = db()->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll();
}

function booking_room_schedule(string $date): array
{
    $pdo = db();
    $pdo->beginTransaction();
    foreach (booking_active_sessions() as $session) {
        booking_ensure_slots($pdo, $date, (int) $session['id']);
    }
    $pdo->commit();

    $statement = $pdo->prepare('
        SELECT r.id AS room_id, r.name AS room_name, r.capacity, r.image, r.image_2,
               s.id AS session_id, s.name AS session_name, s.start_time, s.end_time,
               p.price,
               b.id AS booking_id, b.status
        FROM rooms r
        CROSS JOIN sessions s
        LEFT JOIN room_session_prices p ON p.room_id = r.id AND p.session_id = s.id
        LEFT JOIN room_slots slots
            ON slots.room_id = r.id AND slots.session_id = s.id AND slots.slot_date = ?
        LEFT JOIN bookings b ON b.id = slots.booking_id
        WHERE r.active = 1 AND s.active = 1
        ORDER BY r.name, s.sort_order
    ');
    $statement->execute([$date]);

    $rooms = [];
    foreach ($statement->fetchAll() as $row) {
        $roomId = (int) $row['room_id'];
        if (!isset($rooms[$roomId])) {
            $rooms[$roomId] = [
                'room_id' => $roomId,
                'room_name' => $row['room_name'],
                'capacity' => $row['capacity'] !== null ? (int) $row['capacity'] : null,
                'image' => $row['image'],
                'image_2' => $row['image_2'],
                'slots' => [],
            ];
        }

        $isAvailable = $row['booking_id'] === null;
        $rooms[$roomId]['slots'][] = [
            'session_id' => (int) $row['session_id'],
            'session_name' => $row['session_name'],
            'start_time' => $row['start_time'],
            'end_time' => $row['end_time'],
            'price' => $row['price'] !== null ? (int) $row['price'] : null,
            'is_available' => $isAvailable,
            'status_label' => $isAvailable
                ? 'Kosong'
                : ($row['status'] === 'pending' ? 'Menunggu Konfirmasi' : 'Sudah Dibooking'),
        ];
    }

    return array_values($rooms);
}

function booking_schedule(string $date): array
{
    $pdo = db();
    $pdo->beginTransaction();
    foreach (booking_active_sessions() as $session) {
        booking_ensure_slots($pdo, $date, (int) $session['id']);
    }
    $pdo->commit();

    $statement = $pdo->prepare('
        SELECT r.id AS room_id, r.name AS room_name, r.capacity,
               s.id AS session_id, s.name AS session_name, s.start_time, s.end_time,
               p.price,
               b.id AS booking_id, b.code, b.customer_name, b.department, b.status
        FROM rooms r
        CROSS JOIN sessions s
        LEFT JOIN room_session_prices p ON p.room_id = r.id AND p.session_id = s.id
        LEFT JOIN room_slots slots
            ON slots.room_id = r.id AND slots.session_id = s.id AND slots.slot_date = ?
        LEFT JOIN bookings b ON b.id = slots.booking_id
        WHERE r.active = 1 AND s.active = 1
        ORDER BY s.sort_order, r.name
    ');
    $statement->execute([$date]);

    return $statement->fetchAll();
}

function booking_dashboard_stats(): array
{
    $row = db()->query("
        SELECT
            (SELECT COUNT(*) FROM bookings WHERE status = 'pending') AS pending_bookings,
            (SELECT COUNT(*) FROM bookings WHERE booking_date = CURDATE() AND status IN ('pending', 'approved')) AS today_bookings,
            (SELECT COUNT(*) FROM orders WHERE status IN ('pending', 'cooking', 'ready')) AS active_orders,
            (SELECT COUNT(*) FROM bookings WHERE status = 'approved' AND booking_date = CURDATE()) AS approved_today
    ")->fetch();

    return [
        'pending_bookings' => (int) $row['pending_bookings'],
        'today_bookings' => (int) $row['today_bookings'],
        'active_orders' => (int) $row['active_orders'],
        'approved_today' => (int) $row['approved_today'],
    ];
}
