<?php

declare(strict_types=1);

final class OrderException extends RuntimeException
{
}

/**
 * Porsi yang sudah dipesan pada satu tanggal booking (pesanan dibatalkan tidak dihitung).
 * Dipakai untuk menghitung sisa stok supaya beberapa customer tidak memakai jatah yang sama.
 */
function order_reserved_map(PDO $pdo, string $date): array
{
    $statement = $pdo->prepare('
        SELECT oi.menu_item_id, SUM(oi.quantity) AS reserved
        FROM order_items oi
        INNER JOIN orders o ON o.id = oi.order_id
        INNER JOIN bookings b ON b.id = o.booking_id
        WHERE b.booking_date = ? AND o.status <> \'cancelled\'
        GROUP BY oi.menu_item_id
    ');
    $statement->execute([$date]);

    $map = [];
    foreach ($statement->fetchAll() as $row) {
        $map[(int) $row['menu_item_id']] = (int) $row['reserved'];
    }

    return $map;
}

/**
 * sisa = stok - pesanan yang sudah masuk pada tanggal tersebut.
 * null berarti menu tidak dibatasi stok.
 */
function menu_remaining_quantity(?int $stock, int $reserved): ?int
{
    return $stock === null ? null : max(0, $stock - $reserved);
}

function menu_catalog(?string $date = null): array
{
    $pdo = db();
    $stands = $pdo->query('
        SELECT id, name, category
        FROM stands
        WHERE active = 1
        ORDER BY name
    ')->fetchAll();

    $items = $pdo->query('
        SELECT id, stand_id, name, description, price, sold_out, stock
        FROM menu_items
        WHERE active = 1
        ORDER BY name
    ')->fetchAll();

    $reserved = $date !== null ? order_reserved_map($pdo, $date) : [];

    foreach ($items as &$item) {
        $stock = $item['stock'] === null ? null : (int) $item['stock'];
        $item['remaining'] = menu_remaining_quantity($stock, $reserved[(int) $item['id']] ?? 0);
        $item['is_orderable'] = (int) $item['sold_out'] !== 1
            && ($item['remaining'] === null || $item['remaining'] > 0);
    }
    unset($item);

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
        SELECT o.*, b.code AS booking_code, b.status AS booking_status, b.customer_name, b.department,
               b.activity_title, b.booking_date, r.name AS room_name, s.name AS session_name,
               s.start_time, s.end_time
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
        SELECT item_name, unit_price, quantity, requested_quantity, replaces_item, substitute_note, subtotal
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

/**
 * Pesanan menu boleh dibuat begitu booking diajukan (status pending), jadi customer
 * langsung diarahkan ke stand setelah mengisi form. Dapur tetap menunggu booking disetujui.
 * Setelah customer menekan Konfirmasi Pesanan, pemesanan dikunci sampai hari-H
 * supaya tidak ada perubahan menu yang membingungkan admin/dapur.
 */
function order_open_for(array $booking): bool
{
    if (!in_array((string) $booking['status'], ['pending', 'approved'], true)) {
        return false;
    }

    if ((string) $booking['booking_date'] < date('Y-m-d')) {
        return false;
    }

    return order_confirmation_for((int) $booking['id']) === null;
}

/** Waktu konfirmasi pertama pada booking ini, null berarti menu masih boleh diubah. */
function order_confirmation_for(int $bookingId): ?string
{
    $statement = db()->prepare('
        SELECT MIN(confirmed_at) FROM orders WHERE booking_id = ? AND confirmed_at IS NOT NULL
    ');
    $statement->execute([$bookingId]);
    $confirmedAt = $statement->fetchColumn();

    return ($confirmedAt === null || $confirmedAt === false) ? null : (string) $confirmedAt;
}

/**
 * Menandai pesanan final oleh customer. Sekali dikonfirmasi tidak bisa dibatalkan dari
 * halaman publik — perubahan berikutnya lewat WhatsApp admin (kolom confirmed_at di SQL
 * tetap bisa di-null-kan kalau admin perlu membuka kembali pesanannya).
 */
function order_confirm(string $code): array
{
    $code = strtoupper(trim($code));
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $statement = $pdo->prepare('
            SELECT o.*, b.booking_date, b.status AS booking_state
            FROM orders o
            INNER JOIN bookings b ON b.id = o.booking_id
            WHERE o.code = ?
            LIMIT 1
            FOR UPDATE
        ');
        $statement->execute([strtoupper(trim($code))]);
        $order = $statement->fetch();

        if (!$order) {
            throw new OrderException('Pesanan tidak ditemukan.');
        }

        if ($order['confirmed_at'] !== null) {
            throw new OrderException('Pesanan ' . $order['code'] . ' sudah dikonfirmasi sebelumnya.');
        }

        if ((string) $order['status'] === 'cancelled' || (string) $order['booking_state'] === 'cancelled') {
            throw new OrderException('Pesanan yang dibatalkan tidak bisa dikonfirmasi.');
        }

        if ((string) $order['booking_date'] < date('Y-m-d')) {
            throw new OrderException('Tanggal pesanan sudah lewat, konfirmasi tidak diperlukan lagi.');
        }

        $update = $pdo->prepare('UPDATE orders SET confirmed_at = NOW() WHERE booking_id = ? AND confirmed_at IS NULL');
        $update->execute([(int) $order['booking_id']]);
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }

    return order_find_by_code((string) $order['code']);
}

function order_clip(string $text, int $max = 255): string
{
    return mb_strlen($text) > $max ? rtrim(mb_substr($text, 0, $max - 3)) . '...' : $text;
}

function order_create(string $bookingCode, mixed $rawItems, string $notes = '', array $substitutes = []): array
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

    $substituteMap = [];
    foreach ($substitutes as $itemId => $substituteId) {
        $itemId = (int) $itemId;
        $substituteId = (int) $substituteId;

        if ($substituteId > 0 && $itemId !== $substituteId && isset($normalized[$itemId])) {
            $substituteMap[$itemId] = $substituteId;
        }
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

        if (!order_open_for($booking)) {
            throw new OrderException(order_confirmation_for((int) $booking['id']) !== null
                ? 'Pesanan sudah kamu konfirmasi final, jadi menunya dikunci. Hubungi admin lewat WhatsApp pada hari-H kalau ada perubahan.'
                : 'Pesanan menu tidak dapat dibuat untuk booking ini.');
        }

        $reserved = order_reserved_map($pdo, (string) $booking['booking_date']);

        $loadItem = static function (int $itemId) use ($pdo): ?array {
            $statement = $pdo->prepare('
                SELECT mi.id, mi.name, mi.price, mi.sold_out, mi.stock, st.active AS stand_active
                FROM menu_items mi
                INNER JOIN stands st ON st.id = mi.stand_id
                WHERE mi.id = ? AND mi.active = 1
                FOR UPDATE
            ');
            $statement->execute([$itemId]);
            $item = $statement->fetch();

            return ($item && (int) $item['stand_active'] === 1) ? $item : null;
        };

        $remainingOf = static function (array $item) use (&$reserved): ?int {
            return menu_remaining_quantity($item['stock'] === null ? null : (int) $item['stock'], $reserved[(int) $item['id']] ?? 0);
        };

        $lines = [];
        $total = 0;

        $push = static function (array $item, int $quantity, ?string $replaces, ?string $note) use (&$lines, &$total): void {
            $subtotal = (int) $item['price'] * $quantity;
            $total += $subtotal;
            $lines[] = [
                'id' => (int) $item['id'],
                'name' => $item['name'],
                'price' => (int) $item['price'],
                'quantity' => $quantity,
                'requested_quantity' => null,
                'replaces_item' => $replaces,
                'note' => $note === null ? null : order_clip($note),
                'subtotal' => $subtotal,
            ];
        };

        foreach ($normalized as $itemId => $requested) {
            $item = $loadItem($itemId);

            if (!$item) {
                throw new OrderException('Salah satu menu sudah tidak tersedia. Perbarui keranjang kamu.');
            }

            if ((int) $item['sold_out'] === 1) {
                throw new OrderException('Menu ' . $item['name'] . ' sedang terjual habis. Pilih menu lain ya.');
            }

            $remaining = $remainingOf($item);
            $fulfilled = $remaining === null ? $requested : min($requested, $remaining);
            $shortfall = $requested - $fulfilled;
            $pending = $shortfall;
            $originalIndex = null;

            if ($fulfilled > 0) {
                $originalIndex = count($lines);
                $push($item, $fulfilled, null, null);
            }

            $replacementName = null;

            if ($pending > 0 && isset($substituteMap[$itemId])) {
                $substitute = $loadItem($substituteMap[$itemId]);

                if ($substitute !== null && (int) $substitute['sold_out'] !== 1) {
                    $subRemaining = $remainingOf($substitute);
                    $subQuantity = min($pending, $subRemaining ?? $pending);

                    if ($subQuantity > 0) {
                        $push(
                            $substitute,
                            $subQuantity,
                            $item['name'],
                            $subQuantity < $pending
                                ? "Pengganti {$item['name']}, baru tersedia {$subQuantity} dari {$pending} porsi"
                                : "Pengganti {$item['name']} (sisa stok {$fulfilled})"
                        );
                        $reserved[(int) $substitute['id']] = ($reserved[(int) $substitute['id']] ?? 0) + $subQuantity;
                        $pending -= $subQuantity;
                        $replacementName = $substitute['name'];
                    }
                }
            }

            if ($fulfilled === 0 && $pending > 0) {
                throw new OrderException(
                    'Stok ' . $item['name'] . ' sedang habis untuk tanggal ini. Pilih menu pengganti dulu ya.'
                );
            }

            if ($originalIndex !== null && $shortfall > 0) {
                $lines[$originalIndex]['requested_quantity'] = $requested;
                $note = "Pesan {$requested}, stok tersisa {$fulfilled}";

                if ($pending === 0) {
                    $note .= "; {$shortfall} porsi diganti {$replacementName}";
                } elseif ($replacementName !== null) {
                    $note .= '; ' . ($shortfall - $pending) . " porsi diganti {$replacementName}, {$pending} porsi menunggu dapur";
                } else {
                    $note .= "; {$shortfall} porsi menunggu pengganti dari dapur";
                }

                $lines[$originalIndex]['note'] = order_clip($note);
            }

            $reserved[$itemId] = ($reserved[$itemId] ?? 0) + $fulfilled;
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
            INSERT INTO order_items
                (order_id, menu_item_id, item_name, unit_price, quantity, requested_quantity, replaces_item, substitute_note, subtotal)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        foreach ($lines as $line) {
            $itemInsert->execute([
                $orderId,
                $line['id'],
                $line['name'],
                $line['price'],
                $line['quantity'],
                $line['requested_quantity'],
                $line['replaces_item'],
                $line['note'],
                $line['subtotal'],
            ]);
        }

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
        SELECT o.*,
               (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count,
               (SELECT COUNT(*) FROM order_items oi
                 WHERE oi.order_id = o.id AND oi.requested_quantity IS NOT NULL
                   AND oi.requested_quantity > oi.quantity) AS shortage_count
        FROM orders o
        WHERE o.booking_id = ?
        ORDER BY o.created_at DESC
    ');
    $statement->execute([$bookingId]);

    return $statement->fetchAll();
}
