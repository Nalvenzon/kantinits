<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/booking.php';

require_post();

$date = input_string('booking_date', 10);
$sessionId = (int) input_string('session_id', 10);
$returnUrl = 'index.php?date=' . urlencode($date) . '&session_id=' . $sessionId;

if (!verify_csrf()) {
    flash('error', 'Sesi form sudah kedaluwarsa. Silakan coba lagi.');
    redirect($returnUrl);
}

try {
    $booking = booking_create([
        'booking_date' => $date,
        'session_id' => $sessionId,
        'room_id' => input_string('room_id', 10),
        'visitor_type' => input_string('visitor_type', 10),
        'activity_title' => input_string('activity_title', 150),
        'nip' => input_string('nip', 30),
        'customer_name' => input_string('customer_name', 100),
        'department' => input_string('department', 150),
        'phone' => input_string('phone', 30),
        'pic_phone' => input_string('pic_phone', 30),
        'email' => input_string('email', 150),
        'purpose' => input_string('purpose', 500),
        'notes' => input_string('notes', 500),
    ]);

    clear_old_input();
    flash('success', 'Booking ' . $booking['code'] . ' berhasil diajukan. Langsung pilih stand dan menu di bawah ya.');
    redirect('order-menu.php?code=' . urlencode($booking['code']));
} catch (BookingException $exception) {
    set_old_input($_POST);
    flash('error', $exception->getMessage());
    redirect($returnUrl);
} catch (Throwable $exception) {
    error_log((string) $exception);
    set_old_input($_POST);
    flash('error', 'Booking gagal diproses. Silakan coba beberapa saat lagi.');
    redirect($returnUrl);
}
