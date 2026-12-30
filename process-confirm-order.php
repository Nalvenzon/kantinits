<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/order.php';

require_post();

$code = isset($_POST['code']) && is_string($_POST['code']) ? trim($_POST['code']) : '';
$view = isset($_POST['view']) && $_POST['view'] === 'booking' ? 'booking' : 'order';

$statement = db()->prepare('
    SELECT o.code, b.code AS booking_code
    FROM orders o JOIN bookings b ON b.id = o.booking_id
    WHERE o.code = ? LIMIT 1
');
$statement->execute([strtoupper($code)]);
$found = $statement->fetch();

if (!$found) {
    flash('error', 'Pesanan tidak ditemukan. Cek kembali kode pesanan kamu.');
    redirect('check-booking.php');
}

$orderCode = (string) $found['code'];
$bookingCode = (string) $found['booking_code'];
$returnUrl = $view === 'booking'
    ? 'check-booking.php?code=' . urlencode($bookingCode)
    : 'order-success.php?code=' . urlencode($orderCode);

if (!verify_csrf()) {
    flash('error', 'Sesi form sudah kedaluwarsa. Silakan coba lagi.');
    redirect($returnUrl);
}

try {
    order_confirm($orderCode);
    flash('success', 'Pesanan ' . $orderCode . ' sudah dikonfirmasi final. Menu terkunci — kalau masih ada perubahan, hubungi admin lewat WhatsApp pada hari-H.');
} catch (OrderException $exception) {
    flash('error', $exception->getMessage());
} catch (Throwable $exception) {
    error_log((string) $exception);
    flash('error', 'Konfirmasi pesanan gagal diproses. Silakan coba beberapa saat lagi.');
}

redirect($returnUrl);
