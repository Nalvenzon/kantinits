<?php

declare(strict_types=1);

final class OrderException extends RuntimeException
{
}

function menu_catalog(): array
{
    $stands = db()->query('
        SELECT id, name, category
        FROM stands
        WHERE active = 1
        ORDER BY name
    ')->fetchAll();

    $items = db()->query('
        SELECT id, stand_id, name, description, price, sold_out
        FROM menu_items
        WHERE active = 1
        ORDER BY name
    ')->fetchAll();

    foreach ($stands as &$stand) {
        $stand['items'] = array_values(array_filter(
            $items,
            static fn (array $item): bool => (int) $item['stand_id'] === (int) $stand['id']
        ));
    }
    unset($stand);

    return array_values(array_filter($stands, static fn (array $stand): bool => $stand['items'] !== []));
}

function order_find_by_id(int $orderId): ?array
{
    $statement = db()->prepare('
        SELECT o.*, b.code AS booking_code, b.customer_name, b.organization,
               b.booking_date, r.name AS room_name, s.name AS session_name
        FROM orders o
        INNER JOIN bookings b ON b.id = o.booking_id
        INNER JOIN rooms r ON r.id = b.room_id
        INNER JOIN sessions s ON s.id = b.session_id
        WHERE o.id = ?
        LIMIT 1
    ');
    $statement->execute([$orderId]);
    $order = $statement->fetch();

    if (!$order) {
        return null;
    }

    $items = db()->prepare('
        SELECT item_name, unit_price, quantity, subtotal
        FROM order_items
        WHERE order_id = ?
        ORDER BY id
    ');
    $items->execute([$orderId]);
    $order['items'] = $items->fetchAll();

    return $order;
}

function order_find_by_code(string $code): ?array
{
    $statement = db()->prepare('SELECT id FROM orders WHERE code = ? LIMIT 1');
    $statement->execute([strtoupper(trim($code))]);
    $order = $statement->fetch();

    return $order ? order_find_by_id((int) $order['id']) : null;
}

function order_create(string $bookingCode, mixed $rawItems, string $notes = ''): array
{
    if (!is_array($rawItems) || count($rawItems) > 50) {
        throw new OrderException('Keranjang pesanan tidak valid.');
    }

    if (mb_strlen($notes) > 500) {
        throw new OrderException('Catatan pesanan maksimal 500 karakter.');
    }

    $normalized = [];
    foreach ($rawItems as $rawItem) {
        if (!is_array($rawItem)) {
            throw new OrderException('Item pesanan tidak valid.');
        }

        $itemId = (int) ($rawItem['id'] ?? 0);
        $quantity = (int) ($rawItem['quantity'] ?? 0);

        if ($itemId <= 0 || $quantity < 1 || $quantity > 20) {
            throw new OrderException('Jumlah item pesanan tidak valid.');
        }

        if (isset($normalized[$itemId])) {
            throw new OrderException('Item yang sama tidak boleh dikirim dua kali.');
        }

        $normalized[$itemId] = $quantity;
    }

    if ($normalized === []) {
        throw new OrderException('Pilih minimal satu menu.');
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $bookingStatement = $pdo->prepare('
            SELECT * FROM bookings
            WHERE code = ?
            FOR UPDATE
        ');
        $bookingStatement->execute([strtoupper(trim($bookingCode))]);
        $booking = $bookingStatement->fetch();

        if (!$booking) {
            throw new OrderException('Booking tidak ditemukan.');
        }

        if ($booking['status'] !== 'approved') {
            throw new OrderException('Pesanan menu hanya bisa dibuat setelah booking disetujui.');
        }

        if ($booking['booking_date'] < date('Y-m-d')) {
            throw new OrderException('Tanggal booking sudah lewat.');
        }

        $items = [];
        $total = 0;

        foreach ($normalized as $itemId => $quantity) {
            $itemStatement = $pdo->prepare('
                SELECT mi.id, mi.name, mi.price, mi.sold_out, st.active AS stand_active
                FROM menu_items mi
                INNER JOIN stands st ON st.id = mi.stand_id
                WHERE mi.id = ? AND mi.active = 1
                FOR UPDATE
            ');
            $itemStatement->execute([$itemId]);
            $item = $itemStatement->fetch();

            if (!$item || !$item['stand_active'] || $item['sold_out']) {
                throw new OrderException('Salah satu menu sudah tidak tersedia. Perbarui keranjang kamu.');
            }

            $subtotal = (int) $item['price'] * $quantity;
            $total += $subtotal;
            $items[] = [
                'id' => (int) $item['id'],
                'name' => $item['name'],
                'price' => (int) $item['price'],
                'quantity' => $quantity,
                'subtotal' => $subtotal,
            ];
        }

        $code = order_code();
        $insert = $pdo->prepare('
            INSERT INTO orders (code, booking_id, status, total, notes)
            VALUES (?, ?, ?, ?, ?)
        ');
        $insert->execute([
            $code,
            (int) $booking['id'],
            'pending',
            $total,
            $notes !== '' ? $notes : null,
        ]);
        $orderId = (int) $pdo->lastInsertId();

        $itemInsert = $pdo->prepare('
            INSERT INTO order_items (order_id, menu_item_id, item_name, unit_price, quantity, subtotal)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        foreach ($items as $item) {
            $itemInsert->execute([
                $orderId,
                $item['id'],
                $item['name'],
                $item['price'],
                $item['quantity'],
                $item['subtotal'],
            ]);
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }

    return order_find_by_id($orderId);
}

function order_list(array $filters = []): array
{
    $where = [];
    $params = [];

    if (!empty($filters['status'])) {
        $where[] = 'o.status = ?';
        $params[] = $filters['status'];
    }

    if (!empty($filters['date'])) {
        $where[] = 'b.booking_date = ?';
        $params[] = $filters['date'];
    }

    if (!empty($filters['booking_code'])) {
        $where[] = 'b.code = ?';
        $params[] = $filters['booking_code'];
    }

    $sql = '
        SELECT o.*, b.code AS booking_code, b.customer_name, b.organization,
               b.booking_date, r.name AS room_name, s.name AS session_name,
               (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
        FROM orders o
        INNER JOIN bookings b ON b.id = o.booking_id
        INNER JOIN rooms r ON r.id = b.room_id
        INNER JOIN sessions s ON s.id = b.session_id
    ';

    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= ' ORDER BY o.created_at DESC LIMIT 200';
    $statement = db()->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll();
}

function order_update_status(int $orderId, string $newStatus): array
{
    $allowed = match ($newStatus) {
        'cooking' => ['pending'],
        'ready' => ['cooking'],
        'completed' => ['ready'],
        'cancelled' => ['pending', 'cooking'],
        default => [],
    };

    if ($allowed === []) {
        throw new OrderException('Status pesanan tidak valid.');
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $statement = $pdo->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
        $statement->execute([$orderId]);
        $order = $statement->fetch();

        if (!$order || !in_array($order['status'], $allowed, true)) {
            throw new OrderException('Pesanan tidak ditemukan atau statusnya sudah berubah.');
        }

        $update = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $update->execute([$newStatus, $orderId]);
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }

    return order_find_by_id($orderId);
}

function orders_for_booking(int $bookingId): array
{
    $statement = db()->prepare('
        SELECT o.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
        FROM orders o
        WHERE o.booking_id = ?
        ORDER BY o.created_at DESC
    ');
    $statement->execute([$bookingId]);

    return $statement->fetchAll();
}
