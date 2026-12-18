<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/booking.php';
require_once __DIR__ . '/../app/order.php';

$admin = require_admin();
$bookingId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$booking = booking_find_by_id($bookingId);

if ($booking === null) {
    http_response_code(404);
    exit('Booking tidak ditemukan.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();

    if (!verify_csrf()) {
        flash('error', 'Sesi form sudah kedaluwarsa.');
        redirect('admin/booking-detail.php?id=' . $bookingId);
    }

    $action = input_string('action', 20);
    $status = match ($action) {
        'approve' => 'approved',
        'reject' => 'rejected',
        'cancel' => 'cancelled',
        'complete' => 'completed',
        default => '',
    };

    try {
        if ($status === '') {
            throw new BookingException('Aksi tidak valid.');
        }

        booking_update_status($bookingId, $status);
        flash('success', 'Status booking diperbarui menjadi ' . booking_status_label($status) . '.');
    } catch (BookingException $exception) {
        flash('error', $exception->getMessage());
    } catch (Throwable $exception) {
        error_log((string) $exception);
        flash('error', 'Status booking gagal diperbarui.');
    }

    redirect('admin/booking-detail.php?id=' . $bookingId);
}

$orders = orders_for_booking($bookingId);
$pageTitle = 'Detail Booking ' . $booking['code'];

require __DIR__ . '/../app/views/admin_header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow"><?= e($booking['code']) ?></span>
        <h1>Detail Booking VIP</h1>
        <p>Periksa data pemesan dan tentukan persetujuan booking.</p>
    </div>
    <span class="badge badge-<?= e(booking_status_class($booking['status'])) ?>"><?= e(booking_status_label($booking['status'])) ?></span>
</div>

<section class="card card-pad section">
    <div class="section-title">
        <div>
            <h2>Data Pemesan</h2>
            <p>Diajukan pada <?= e(date('d/m/Y H:i', strtotime($booking['created_at']))) ?></p>
        </div>
    </div>

    <div class="detail-grid">
        <div class="detail-item"><span>Jenis Pemesan</span><strong><?= e(visitor_type_label((string) $booking['visitor_type'])) ?></strong></div>
        <div class="detail-item"><span>NIP</span><strong><?= e($booking['nip'] ?: '— (pemesan eksternal)') ?></strong></div>
        <div class="detail-item"><span>Nama</span><strong><?= e($booking['customer_name']) ?></strong></div>
        <div class="detail-item"><span><?= (string) $booking['visitor_type'] === 'external' ? 'Instansi / Perusahaan' : 'Dari Department' ?></span><strong><?= e($booking['department']) ?></strong></div>
        <div class="detail-item"><span>No. Telepon</span><strong><?= e($booking['phone']) ?></strong></div>
        <div class="detail-item"><span>No. PIC</span><strong><?= e($booking['pic_phone'] ?: $booking['phone']) ?></strong></div>
        <div class="detail-item"><span>Email</span><strong><?= e($booking['email']) ?></strong></div>
        <div class="detail-item"><span>VIP Room</span><strong><?= e($booking['room_name']) ?></strong></div>
        <div class="detail-item full"><span>Judul Kegiatan</span><strong><?= e($booking['activity_title']) ?></strong></div>
        <div class="detail-item full"><span>Detail Kegiatan</span><strong><?= nl2br(e($booking['purpose'] ?: 'Tidak ada detail tambahan')) ?></strong></div>
        <div class="detail-item"><span>Tanggal</span><strong><?= e(format_date_id($booking['booking_date'])) ?></strong></div>
        <div class="detail-item"><span>Sesi</span><strong><?= e($booking['session_name']) ?><?= $booking['start_time'] !== null ? ' · ' . e(substr((string) $booking['start_time'], 0, 5)) : '' ?></strong></div>
        <div class="detail-item full"><span>Catatan</span><strong><?= e($booking['notes'] ?: 'Tidak ada catatan') ?></strong></div>
    </div>
</section>

<section class="card card-pad section">
    <div class="section-title">
        <div>
            <h2>Persetujuan</h2>
            <p>Saat menyetujui, sistem mengecek ulang ketersediaan slot room.</p>
        </div>
    </div>

    <?php if ($booking['status'] === 'pending'): ?>
        <div class="table-actions">
            <form class="inline-form" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="approve">
                <button class="button button-success" type="submit">Setujui Booking</button>
            </form>
            <form class="inline-form" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reject">
                <button class="button button-danger" type="submit">Tolak Booking</button>
            </form>
        </div>
    <?php elseif ($booking['status'] === 'approved'): ?>
        <div class="table-actions">
            <form class="inline-form" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="complete">
                <button class="button button-success" type="submit">Tandai Selesai</button>
            </form>
            <form class="inline-form" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="cancel">
                <button class="button button-danger" type="submit">Batalkan Booking</button>
            </form>
        </div>
    <?php else: ?>
        <div class="empty-state"><strong>Tidak ada aksi tersedia</strong>Booking sudah berstatus <?= e(booking_status_label($booking['status'])) ?>.</div>
    <?php endif; ?>
</section>

<section class="card card-pad section">
    <div class="section-title">
        <div>
            <h2>Pesanan Menu</h2>
            <p>Pesanan yang terhubung dengan booking ini.</p>
        </div>
    </div>

    <?php if ($orders === []): ?>
        <div class="empty-state"><strong>Belum ada pesanan menu</strong>Customer bisa langsung memilih stand dan menu begitu booking diajukan.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Kode Pesanan</th><th>Item</th><th>Total</th><th>Status</th><th>Waktu</th></tr></thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <?php $detail = order_find_by_id((int) $order['id']); ?>
                        <tr>
                            <td><strong><?= e($order['code']) ?></strong></td>
                            <td>
                                <?= (int) $order['item_count'] ?> item
                                <?php if ((int) $order['shortage_count'] > 0): ?>
                                    <span class="badge badge-warning">Stok Kurang</span>
                                <?php endif; ?>
                                <?php foreach ($detail['items'] as $item): ?>
                                    <br><small style="color: var(--muted)">
                                        <?= e($item['item_name']) ?> × <?= (int) $item['quantity'] ?>
                                        <?php if ((int) $item['requested_quantity'] > (int) $item['quantity']): ?>
                                            (dipesan <?= (int) $item['requested_quantity'] ?>)
                                        <?php endif; ?>
                                        <?= $item['replaces_item'] !== null ? ' — pengganti ' . e($item['replaces_item']) : '' ?>
                                    </small>
                                <?php endforeach; ?>
                            </td>
                            <td><?= e(format_rupiah((int) $order['total'])) ?></td>
                            <td><span class="badge badge-<?= e(order_status_class($order['status'])) ?>"><?= e(order_status_label($order['status'])) ?></span></td>
                            <td><?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../app/views/admin_footer.php'; ?>
