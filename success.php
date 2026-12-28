<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/booking.php';
require_once __DIR__ . '/app/order.php';

$pageTitle = 'Booking Berhasil Diajukan';
$code = isset($_GET['code']) && is_string($_GET['code']) ? trim($_GET['code']) : '';
$booking = $code !== '' ? booking_find_by_code($code) : null;

if ($booking === null) {
    http_response_code(404);
    exit('Booking tidak ditemukan.');
}

$canOrder = order_open_for($booking);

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
                <span>Jenis Pemesan</span>
                <strong><?= e(visitor_type_label((string) $booking['visitor_type'])) ?></strong>
            </div>
            <?php if ((string) $booking['visitor_type'] === 'internal'): ?>
                <div class="detail-item">
                    <span>NIP</span>
                    <strong><?= e($booking['nip']) ?></strong>
                </div>
            <?php endif; ?>
            <div class="detail-item">
                <span>Judul Kegiatan</span>
                <strong><?= e($booking['activity_title']) ?></strong>
            </div>
            <div class="detail-item">
                <span>Nama</span>
                <strong><?= e($booking['customer_name']) ?></strong>
            </div>
            <div class="detail-item">
                <span><?= (string) $booking['visitor_type'] === 'external' ? 'Instansi / Perusahaan' : 'Dari Department' ?></span>
                <strong><?= e($booking['department']) ?></strong>
            </div>
            <div class="detail-item">
                <span>No. Telepon</span>
                <strong><?= e($booking['phone']) ?></strong>
            </div>
            <div class="detail-item">
                <span>No. PIC</span>
                <strong><?= e($booking['pic_phone'] ?: $booking['phone']) ?></strong>
            </div>
            <div class="detail-item">
                <span>Email</span>
                <strong><?= e($booking['email']) ?></strong>
            </div>
            <?php if ((string) $booking['purpose'] !== ''): ?>
                <div class="detail-item full">
                    <span>Detail Kegiatan</span>
                    <strong><?= nl2br(e($booking['purpose'])) ?></strong>
                </div>
            <?php endif; ?>
        </div>

        <div class="alert alert-success" style="margin-top: 22px">
            Booking <?= e($booking['code']) ?> sudah tercatat dan langsung berstatus disetujui. Simpan kode ini,
            lalu pilih stand dan menu — pesananmu masuk ke daftar kantin.
        </div>

        <?php require __DIR__ . '/app/views/wa-contact.php'; ?>

        <div class="form-actions">
            <a class="button button-secondary" href="<?= e(url('check-booking.php?code=' . urlencode($booking['code']))) ?>">Cek Status Booking</a>
            <?php if ($canOrder): ?>
                <a class="button button-primary" href="<?= e(url('order-menu.php?code=' . urlencode($booking['code']))) ?>">Pilih Stand &amp; Pesan Menu</a>
            <?php else: ?>
                <a class="button button-primary" href="<?= e(url('index.php')) ?>">Booking Lain</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/app/views/public_footer.php'; ?>
