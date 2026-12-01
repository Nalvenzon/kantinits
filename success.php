<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/booking.php';

$pageTitle = 'Booking Berhasil Diajukan';
$code = isset($_GET['code']) && is_string($_GET['code']) ? trim($_GET['code']) : '';
$booking = $code !== '' ? booking_find_by_code($code) : null;

if ($booking === null) {
    http_response_code(404);
    exit('Booking tidak ditemukan.');
}

require __DIR__ . '/app/views/public_header.php';
?>

<section class="ticket card">
    <div class="ticket-top">
        <span class="eyebrow" style="color: #ffb395">Booking VIP Room</span>
        <h1 style="margin: 0; font-size: 26px">Booking berhasil diajukan</h1>
        <div class="ticket-code"><?= e($booking['code']) ?></div>
        <span class="badge badge-<?= e(booking_status_class($booking['status'])) ?>">
            <?= e(booking_status_label($booking['status'])) ?>
        </span>
    </div>
    <div class="ticket-body">
        <div class="detail-grid">
            <div class="detail-item">
                <span>Tanggal</span>
                <strong><?= e(format_date_id($booking['booking_date'])) ?></strong>
            </div>
            <div class="detail-item">
                <span>Sesi</span>
                <strong>
                    <?= e($booking['session_name']) ?>
                    <?= $booking['start_time'] !== null ? '· ' . e(substr((string) $booking['start_time'], 0, 5)) : '' ?>
                </strong>
            </div>
            <div class="detail-item">
                <span>VIP Room</span>
                <strong><?= e($booking['room_name']) ?></strong>
            </div>
            <div class="detail-item">
                <span>NIP</span>
                <strong><?= e($booking['nip']) ?></strong>
            </div>
            <div class="detail-item">
                <span>Nama</span>
                <strong><?= e($booking['customer_name']) ?></strong>
            </div>
            <div class="detail-item">
                <span>Dari Department</span>
                <strong><?= e($booking['department']) ?></strong>
            </div>
            <div class="detail-item">
                <span>No. Telepon</span>
                <strong><?= e($booking['phone']) ?></strong>
            </div>
            <div class="detail-item">
                <span>Email</span>
                <strong><?= e($booking['email']) ?></strong>
            </div>
            <div class="detail-item full">
                <span>Keperluan</span>
                <strong><?= nl2br(e($booking['purpose'])) ?></strong>
            </div>
        </div>

        <div class="alert alert-info" style="margin-top: 22px">
            Simpan kode booking ini. Gunakan kode tersebut untuk mengecek status pada halaman <strong>Cek Booking</strong>.
            Pemesanan menu akan terbuka setelah admin menyetujui booking.
        </div>

        <div class="form-actions">
            <a class="button button-secondary" href="<?= e(url('check-booking.php?code=' . urlencode($booking['code']))) ?>">Cek Status Booking</a>
            <?php if ($booking['status'] === 'approved'): ?>
                <a class="button button-primary" href="<?= e(url('order-menu.php?code=' . urlencode($booking['code']))) ?>">Pesan Menu</a>
            <?php else: ?>
                <a class="button button-primary" href="<?= e(url('index.php')) ?>">Booking Lain</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/app/views/public_footer.php'; ?>
