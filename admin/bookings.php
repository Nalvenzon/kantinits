<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/booking.php';

$admin = require_admin();
$pageTitle = 'Daftar Booking VIP';
$filters = [
    'date' => isset($_GET['date']) && is_string($_GET['date']) ? $_GET['date'] : '',
    'status' => isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '',
    'search' => isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '',
];
$bookings = booking_list($filters);

require __DIR__ . '/../app/views/admin_header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow">Reservasi</span>
        <h1>Daftar Booking VIP</h1>
        <p>Cari, filter, dan proses persetujuan pemesanan VIP Room.</p>
    </div>
    <a class="button button-secondary" href="<?= e(url('admin/export.php?' . http_build_query($filters))) ?>">Export CSV</a>
</div>

<section class="card card-pad section">
    <form class="toolbar" method="get" action="<?= e(url('admin/bookings.php')) ?>" style="margin-bottom: 0">
        <div class="field">
            <label for="search">Pencarian</label>
            <input id="search" name="search" value="<?= e($filters['search']) ?>" placeholder="Kode, NIP, nama, department, judul kegiatan, atau email">
        </div>
        <div class="field">
            <label for="date">Tanggal</label>
            <input id="date" name="date" type="date" value="<?= e($filters['date']) ?>">
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua Status</option>
                <?php foreach (['pending', 'approved', 'rejected', 'cancelled', 'completed'] as $status): ?>
                    <option value="<?= e($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= e(booking_status_label($status)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="button button-primary" type="submit">Filter</button>
        <a class="button button-secondary" href="<?= e(url('admin/bookings.php')) ?>">Reset</a>
    </form>
</section>

<section class="card card-pad section">
    <?php if ($bookings === []): ?>
        <div class="empty-state"><strong>Booking tidak ditemukan</strong>Coba ubah filter atau kata kunci pencarian.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Kode</th><th>Pemesan</th><th>Jadwal</th><th>Kontak</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td><strong><?= e($booking['code']) ?></strong></td>
                            <td>
                                <?= e($booking['customer_name']) ?>
                                <span class="badge badge-<?= (string) $booking['visitor_type'] === 'external' ? 'muted' : 'info' ?>"><?= e(visitor_type_label((string) $booking['visitor_type'])) ?></span>
                                <br><small style="color: var(--muted)"><?= e($booking['department']) ?></small>
                                <br><small style="color: var(--muted)"><?= e($booking['activity_title']) ?></small>
                            </td>
                            <td><?= e(format_date_id($booking['booking_date'])) ?><br><small style="color: var(--muted)"><?= e($booking['session_name']) ?> · <?= e($booking['room_name']) ?></small></td>
                            <td><?= e($booking['phone']) ?><br><small style="color: var(--muted)"><?= e($booking['email']) ?></small></td>
                            <td><span class="badge badge-<?= e(booking_status_class($booking['status'])) ?>"><?= e(booking_status_label($booking['status'])) ?></span></td>
                            <td><a class="button button-small button-secondary" href="<?= e(url('admin/booking-detail.php?id=' . (int) $booking['id'])) ?>">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../app/views/admin_footer.php'; ?>
