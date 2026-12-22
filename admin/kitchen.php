<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/order.php';

$admin = require_admin();
$pageTitle = 'Monitor Pesanan';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();

    if (!verify_csrf()) {
        flash('error', 'Sesi form sudah kedaluwarsa.');
        redirect('admin/kitchen.php');
    }

    try {
        $order = order_update_status((int) input_string('order_id', 10), input_string('status', 20));
        flash('success', 'Pesanan ' . $order['code'] . ' diperbarui menjadi ' . order_status_label($order['status']) . '.');
    } catch (OrderException $exception) {
        flash('error', $exception->getMessage());
    } catch (Throwable $exception) {
        error_log((string) $exception);
        flash('error', 'Status pesanan gagal diperbarui.');
    }

    redirect('admin/kitchen.php');
}

$filters = [
    'status' => isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '',
    'date' => isset($_GET['date']) && is_string($_GET['date']) ? $_GET['date'] : '',
];
$orders = order_list($filters);

require __DIR__ . '/../app/views/admin_header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow">Dapur & Kasir</span>
        <h1>Monitor Pesanan</h1>
        <p>Perbarui status pesanan dari menunggu konfirmasi sampai selesai.</p>
    </div>
</div>

<section class="card card-pad section">
    <form class="toolbar" method="get" action="<?= e(url('admin/kitchen.php')) ?>" style="margin-bottom: 0">
        <div class="field">
            <label for="date">Tanggal Booking</label>
            <input id="date" name="date" type="date" value="<?= e($filters['date']) ?>">
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua Status</option>
                <?php foreach (['pending', 'cooking', 'ready', 'completed', 'cancelled'] as $status): ?>
                    <option value="<?= e($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= e(order_status_label($status)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="button button-primary" type="submit">Filter</button>
        <a class="button button-secondary" href="<?= e(url('admin/kitchen.php')) ?>">Reset</a>
    </form>
</section>

<section class="card card-pad section">
    <?php if ($orders === []): ?>
        <div class="empty-state"><strong>Belum ada pesanan</strong>Pesanan menu dari customer akan muncul di sini.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Pesanan</th><th>Booking</th><th>Customer</th><th>Item</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><strong><?= e($order['code']) ?></strong><br><small style="color: var(--muted)"><?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></small></td>
                            <td><?= e($order['booking_code']) ?> <span class="badge badge-<?= e(booking_status_class((string) $order['booking_status'])) ?>"><?= e(booking_status_label((string) $order['booking_status'])) ?></span><br><small style="color: var(--muted)"><?= e($order['room_name']) ?> · <?= e($order['session_name']) ?><?= $order['activity_title'] !== '' ? ' · ' . e($order['activity_title']) : '' ?></small></td>
                            <td><?= e($order['customer_name']) ?><br><small style="color: var(--muted)"><?= e($order['department']) ?></small></td>
                            <td>
                                <details>
                                    <summary style="cursor: pointer; color: var(--primary-dark); font-weight: 700">
                                        <?= (int) $order['item_count'] ?> item
                                        <?php if ((int) $order['shortage_count'] > 0): ?>
                                            <span class="badge badge-warning">Stok Kurang</span>
                                        <?php endif; ?>
                                    </summary>
                                    <?php $detail = order_find_by_id((int) $order['id']); ?>
                                    <ul style="padding-left: 18px; margin-top: 8px; font-size: 12px">
                                        <?php foreach ($detail['items'] as $item): ?>
                                            <li>
                                                <?= e($item['item_name']) ?> × <?= (int) $item['quantity'] ?>
                                                <?php if ($item['replaces_item'] !== null): ?>
                                                    <br><small style="color: var(--primary-dark)">pengganti <?= e($item['replaces_item']) ?></small>
                                                <?php elseif ((int) $item['requested_quantity'] > (int) $item['quantity']): ?>
                                                    <br><small style="color: var(--primary-dark)">dipesan <?= (int) $item['requested_quantity'] ?></small>
                                                <?php endif; ?>
                                                <?php if ($item['substitute_note'] !== null): ?>
                                                    <br><small style="color: var(--muted)"><?= e($item['substitute_note']) ?></small>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                    <?php if ($order['notes'] !== null): ?><p style="max-width: 220px; font-size: 12px; color: var(--muted)">Catatan: <?= e($order['notes']) ?></p><?php endif; ?>
                                </details>
                            </td>
                            <td><strong><?= e(format_rupiah((int) $order['total'])) ?></strong></td>
                            <td><span class="badge badge-<?= e(order_status_class($order['status'])) ?>"><?= e(order_status_label($order['status'])) ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <?php if ($order['status'] === 'pending'): ?>
                                        <form class="inline-form" method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><input type="hidden" name="status" value="cooking"><button class="button button-small button-primary" type="submit">Masak</button></form>
                                        <form class="inline-form" method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><input type="hidden" name="status" value="cancelled"><button class="button button-small button-danger" type="submit">Batal</button></form>
                                    <?php elseif ($order['status'] === 'cooking'): ?>
                                        <form class="inline-form" method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><input type="hidden" name="status" value="ready"><button class="button button-small button-success" type="submit">Siap</button></form>
                                        <form class="inline-form" method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><input type="hidden" name="status" value="cancelled"><button class="button button-small button-danger" type="submit">Batal</button></form>
                                    <?php elseif ($order['status'] === 'ready'): ?>
                                        <form class="inline-form" method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><input type="hidden" name="status" value="completed"><button class="button button-small button-success" type="submit">Selesai</button></form>
                                    <?php else: ?>
                                        <span style="color: var(--muted); font-size: 12px">Tidak ada aksi</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../app/views/admin_footer.php'; ?>
