<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/booking.php';

require_admin();

$filters = [
    'date' => isset($_GET['date']) && is_string($_GET['date']) ? $_GET['date'] : '',
    'status' => isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '',
    'search' => isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '',
];
$bookings = booking_list($filters);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="booking-vip-' . date('Y-m-d-His') . '.csv"');
header('Cache-Control: no-store');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF");
fputcsv($output, ['Kode', 'Nama', 'Unit/Sekolah', 'Kontak', 'Tanggal', 'Sesi', 'Room', 'Status', 'Catatan', 'Diajukan']);

$safe = static function (mixed $value): string {
    $text = (string) $value;
    return preg_match('/^[=+\-@]/', $text) ? "'" . $text : $text;
};

foreach ($bookings as $booking) {
    fputcsv($output, [
        $safe($booking['code']),
        $safe($booking['customer_name']),
        $safe($booking['organization']),
        $safe($booking['phone']),
        $safe($booking['booking_date']),
        $safe($booking['session_name']),
        $safe($booking['room_name']),
        $safe(booking_status_label($booking['status'])),
        $safe($booking['notes']),
        $safe($booking['created_at']),
    ]);
}

fclose($output);
exit;
