<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/order.php';

require_post();

$bookingCode = input_string('booking_code', 20);
$returnUrl = 'order-menu.php?code=' . urlencode($bookingCode);

if (!verify_csrf()) {
    flash('error', 'Sesi form sudah kedaluwarsa. Silakan coba lagi.');
    redirect($returnUrl);
}

try {
    $rawItems = isset($_POST['items_json']) && is_string($_POST['items_json'])
        ? json_decode($_POST['items_json'], true, 512, JSON_THROW_ON_ERROR)
        : [];

    $rawSubstitutes = isset($_POST['substitutes_json']) && is_string($_POST['substitutes_json'])
        ? json_decode($_POST['substitutes_json'], true, 512, JSON_THROW_ON_ERROR)
        : [];

    if (!is_array($rawSubstitutes) || count($rawSubstitutes) > 50) {
        throw new OrderException('Data menu pengganti tidak valid.');
    }

    $order = order_create($bookingCode, $rawItems, input_string('notes', 500), $rawSubstitutes);
    redirect('order-success.php?code=' . urlencode($order['code']));
} catch (OrderException $exception) {
    flash('error', $exception->getMessage());
    redirect($returnUrl);
} catch (JsonException $exception) {
    flash('error', 'Data keranjang tidak valid. Silakan pilih menu kembali.');
    redirect($returnUrl);
} catch (Throwable $exception) {
    error_log((string) $exception);
    flash('error', 'Pesanan gagal diproses. Silakan coba beberapa saat lagi.');
    redirect($returnUrl);
}
