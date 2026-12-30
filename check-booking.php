<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/booking.php';
require_once __DIR__ . '/app/order.php';

$pageTitle = 'Cek Booking';
$code = isset($_GET['code']) && is_string($_GET['code']) ? trim($_GET['code']) : '';
$booking = $code !== '' ? booking_find_by_code($code) : null;
$orders = $booking !== null ? orders_for_booking((int) $booking['id']) : [];
$confirmedAt = $booking !== null ? order_confirmation_for((int) $booking['id']) : null;
$canOrder = $booking !== null && order_open_for($booking);

require __DIR__ . '/app/views/public_header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow">Status Reservasi</span>
        <h1>Cek booking VIP Room</h1>
        <p>Masukkan kode booking yang kamu dapatkan saat mengajukan reservasi.</p>
    </div>
</div>

<section class="card card-pad" style="max-width: 620px; margin-bottom: 22px">
    <form method="get" action="<?= e(url('check-booking.php')) ?>">
        <div class="field">
            <label for="code">Kode Booking</label>
            <input id="code" name="code" value="<?= e($code) ?>" placeholder="VIP-XXXXXXXX" maxlength="20" required autofocus>
        </div>
        <button class="button button-primary" type="submit" style="width: 100%; margin-top: 15px">Cek Status</button>
    </form>
</section>

<?php if ($code !== '' && $booking === null): ?>
    <div class="alert alert-error">Kode booking tidak ditemukan. Periksa kembali kode yang kamu masukkan.</div>
<?php endif; ?>

<?php if ($booking !== null): ?>
    <section class="card card-pad" style="max-width: 820px">
        <div class="section-title">
            <div>
                <span class="eyebrow"><?= e($booking['code']) ?></span>
                <h2><?= e($booking['room_name']) ?></h2>
                <p>
                    <?= e(format_date_id($booking['booking_date'])) ?> · <?= e($booking['session_name']) ?>
                    <?php if (!empty($booking['start_time']) && !empty($booking['end_time'])): ?>
                        (<?= e(substr((string) $booking['start_time'], 0, 5)) ?>–<?= e(substr((string) $booking['end_time'], 0, 5)) ?> WIB)
                    <?php endif; ?>
                </p>
            </div>
            <span class="badge badge-<?= e(booking_status_class($booking['status'])) ?>">
                <?= e(booking_status_label($booking['status'])) ?>
            </span>
        </div>

        <div class="detail-grid">
            <div class="detail-item">
                <span>Jenis Pemesan</span>
                <strong><?= e(visitor_type_label((string) $booking['visitor_type'])) ?></strong>
            </div>
            <?php if ((string) $booking['visitor_type'] === 'internal'): ?>
                <div class="detail-item">
                    <span>NIP / NPP / NRP</span>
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
                <span>No. WA / HP</span>
                <strong><?= e($booking['phone']) ?></strong>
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

        <?php if ($booking['status'] === 'pending'): ?>
            <div class="alert alert-info" style="margin-top: 22px">
                Booking lama masih berstatus diperiksa. Booking baru langsung tercatat dan berstatus disetujui.
                Stand dan menu sudah bisa dipilih sekarang.
            </div>
            <?php if ($canOrder): ?>
                <a class="button button-primary" href="<?= e(url('order-menu.php?code=' . urlencode($booking['code']))) ?>">Pilih Stand &amp; Pesan Menu</a>
            <?php endif; ?>
        <?php elseif ($booking['status'] === 'approved'): ?>
            <div class="alert alert-success" style="margin-top: 22px">
                Booking <?= e($booking['code']) ?> atas nama <?= e($booking['customer_name']) ?> sudah tercatat.
                Unit VIP dan jadwal kamu sudah dikunci untuk sesi ini.
            </div>
            <?php if ($canOrder): ?>
                <a class="button button-primary" href="<?= e(url('order-menu.php?code=' . urlencode($booking['code']))) ?>">Pesan Menu Lagi</a>
            <?php endif; ?>
        <?php elseif ($booking['status'] === 'rejected'): ?>
            <div class="alert alert-error" style="margin-top: 22px">
                Booking ditolak. Silakan hubungi kantin untuk informasi lebih lanjut.
            </div>
        <?php elseif ($booking['status'] === 'cancelled'): ?>
            <div class="alert alert-warning" style="margin-top: 22px">
                Booking ini sudah dibatalkan dan slot ruang telah dibuka kembali.
            </div>
        <?php else: ?>
            <div class="alert alert-info" style="margin-top: 22px">Booking sudah selesai digunakan.</div>
        <?php endif; ?>

        <?php if (in_array($booking['status'], ['pending', 'approved'], true)): ?>
            <?php require __DIR__ . '/app/views/wa-contact.php'; ?>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($orders !== []): ?>
    <section class="card card-pad section" style="max-width: 820px">
        <div class="section-title">
            <div>
                <h2>Pesanan Menu</h2>
                <p>Riwayat pesanan yang terhubung dengan booking ini.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Kode</th><th>Item</th><th>Total</th><th>Status</th><th>Konfirmasi</th><th>Waktu</th></tr></thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><strong><?= e($order['code']) ?></strong></td>
                            <td>
                                <?= (int) $order['item_count'] ?> item
                                <?php if ((int) $order['shortage_count'] > 0): ?>
                                    <span class="badge badge-warning">Sebagian Diganti</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e(format_rupiah((int) $order['total'])) ?></td>
                            <td><span class="badge badge-<?= e(order_status_class($order['status'])) ?>"><?= e(order_status_label($order['status'])) ?></span></td>
                            <td>
                                <?php if (($order['confirmed_at'] ?? null) !== null): ?>
                                    <span class="badge badge-success">Final · <?= e(date('d/m/Y H:i', strtotime((string) $order['confirmed_at']))) ?></span>
                                <?php else: ?>
                                    <span class="badge badge-muted">Belum</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($orders !== []): ?>
            <?php
            $order = $orders[0];
            $confirmView = 'booking';
            require __DIR__ . '/app/views/order-confirm.php';
            ?>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/app/views/public_footer.php'; ?>
