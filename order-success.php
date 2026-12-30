<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/booking.php';
require_once __DIR__ . '/app/order.php';

$pageTitle = 'Pesanan Berhasil';
$code = isset($_GET['code']) && is_string($_GET['code']) ? trim($_GET['code']) : '';
$order = $code !== '' ? order_find_by_code($code) : null;

if ($order === null) {
    http_response_code(404);
    exit('Pesanan tidak ditemukan.');
}

$confirmedAt = order_confirmation_for((int) $order['booking_id']);
$booking = booking_find_by_code((string) $order['booking_code']);
$canOrder = $booking !== null && order_open_for($booking);
$sessionTime = session_time_label($order['start_time'] ?? null, $order['end_time'] ?? null);

require __DIR__ . '/app/views/public_header.php';
?>

<section class="ticket card">
    <div class="ticket-top">
        <span class="eyebrow" style="color: #ffb395">Pesanan Menu</span>
        <h1 style="margin: 0; font-size: 26px">Pesanan berhasil dikirim</h1>
        <div class="ticket-code"><?= e($order['code']) ?></div>
        <span class="badge badge-<?= e(order_status_class($order['status'])) ?>"><?= e(order_status_label($order['status'])) ?></span>
    </div>
    <div class="ticket-body">
        <div class="detail-grid" style="margin-bottom: 22px">
            <div class="detail-item"><span>Booking</span><strong><?= e($order['booking_code']) ?></strong></div>
            <div class="detail-item"><span>Customer</span><strong><?= e($order['customer_name']) ?></strong></div>
            <div class="detail-item"><span>VIP Room</span><strong><?= e($order['room_name']) ?></strong></div>
            <div class="detail-item"><span>Jadwal</span><strong><?= e(format_date_id($order['booking_date'])) ?> · <?= e($order['session_name']) ?><?= $sessionTime !== '' ? ' · ' . e($sessionTime . ' WIB') : '' ?></strong></div>
        </div>

        <div class="table-wrap">
            <table>
                <thead><tr><th>Menu</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th></tr></thead>
                <tbody>
                    <?php foreach ($order['items'] as $item): ?>
                        <tr>
                            <td>
                                <?= e($item['item_name']) ?>
                                <?php if ($item['replaces_item'] !== null): ?>
                                    <br><small style="color: var(--primary-dark)">Menu pengganti <?= e($item['replaces_item']) ?></small>
                                <?php endif; ?>
                                <?php if ($item['substitute_note'] !== null): ?>
                                    <br><small style="color: var(--muted)"><?= e($item['substitute_note']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= e(format_rupiah((int) $item['unit_price'])) ?></td>
                            <td><?= (int) $item['quantity'] ?></td>
                            <td><strong><?= e(format_rupiah((int) $item['subtotal'])) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="3" style="text-align: right"><strong>Total</strong></td>
                        <td><strong style="color: var(--primary-dark)"><?= e(format_rupiah((int) $order['total'])) ?></strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <?php if ($order['notes'] !== null): ?>
            <div class="alert alert-info" style="margin-top: 18px"><strong>Catatan:</strong> <?= e($order['notes']) ?></div>
        <?php endif; ?>

        <?php if ($confirmedAt !== null): ?>
            <div class="alert alert-success" style="margin-top: 18px">
                Pesanan <?= e($order['code']) ?> sudah kamu konfirmasi final pada
                <?= e(date('d/m/Y H:i', strtotime($confirmedAt))) ?> WIB. Menu terkunci supaya dapur tidak bingung —
                kalau ada perubahan mendesak, hubungi admin lewat WhatsApp pada hari-H.
            </div>
        <?php elseif ((string) ($order['booking_status'] ?? '') === 'pending'): ?>
            <div class="alert alert-info" style="margin-top: 18px">
                Pesanan sudah tercatat. Menu mulai diproses dapur setelah booking <?= e($order['booking_code']) ?> disetujui admin.
                Simpan kode pesanan untuk pengecekan.
            </div>
        <?php else: ?>
            <div class="alert alert-info" style="margin-top: 18px">
                Pesanan sudah masuk ke monitor dapur. Cek daftar menunya di bawah, lalu konfirmasi kalau sudah sesuai.
            </div>
        <?php endif; ?>

        <?php if ($confirmedAt === null): ?>
            <?php require __DIR__ . '/app/views/order-confirm.php'; ?>
        <?php endif; ?>

        <?php require __DIR__ . '/app/views/wa-contact.php'; ?>

        <div class="form-actions">
            <a class="button button-secondary" href="<?= e(url('check-booking.php?code=' . urlencode($order['booking_code']))) ?>">Cek Booking</a>
            <?php if ($canOrder): ?>
                <a class="button button-primary" href="<?= e(url('order-menu.php?code=' . urlencode($order['booking_code']))) ?>">Tambah Pesanan</a>
            <?php else: ?>
                <a class="button button-primary" href="<?= e(url('index.php')) ?>">Booking Lain</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/app/views/public_footer.php'; ?>
