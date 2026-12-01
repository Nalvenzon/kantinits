<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/booking.php';
require_once __DIR__ . '/../app/admin.php';

$admin = require_admin();
$pageTitle = 'Dashboard';
$date = isset($_GET['date']) && is_string($_GET['date']) ? $_GET['date'] : date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = date('Y-m-d');
}

$stats = booking_dashboard_stats();
$schedule = booking_schedule($date);
$sessions = array_values(array_filter(admin_sessions(), static fn (array $session): bool => (int) $session['active'] === 1));
$rooms = array_values(array_filter(admin_rooms(), static fn (array $room): bool => (int) $room['active'] === 1));
$pending = booking_list(['status' => 'pending']);
$scheduleMap = [];

foreach ($schedule as $slot) {
    $scheduleMap[(int) $slot['session_id']][(int) $slot['room_id']] = $slot;
}

require __DIR__ . '/../app/views/admin_header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow">Ringkasan Operasional</span>
        <h1>Dashboard Kantin</h1>
        <p>Pantau persetujuan booking dan jadwal penggunaan VIP Room.</p>
    </div>
    <form method="get" action="<?= e(url('admin/dashboard.php')) ?>">
        <div class="field">
            <label for="date">Tanggal Jadwal</label>
            <input id="date" name="date" type="date" value="<?= e($date) ?>" required>
        </div>
        <button class="button button-secondary" type="submit" style="margin-top: 8px">Tampilkan Jadwal</button>
    </form>
</div>

<div class="stat-grid">
    <div class="stat-card accent"><span>Menunggu Persetujuan</span><strong><?= $stats['pending_bookings'] ?></strong></div>
    <div class="stat-card"><span>Booking Hari Ini</span><strong><?= $stats['today_bookings'] ?></strong></div>
    <div class="stat-card"><span>Booking Disetujui Hari Ini</span><strong><?= $stats['approved_today'] ?></strong></div>
    <div class="stat-card"><span>Pesanan Aktif</span><strong><?= $stats['active_orders'] ?></strong></div>
</div>

<section class="card card-pad section">
    <div class="section-title">
        <div>
            <h2>Jadwal VIP Room</h2>
            <p><?= e(format_date_id($date)) ?></p>
        </div>
        <a class="button button-small button-secondary" href="<?= e(url('admin/bookings.php?date=' . urlencode($date))) ?>">Daftar Booking</a>
    </div>

    <?php if ($sessions === [] || $rooms === []): ?>
        <div class="empty-state"><strong>Jadwal belum bisa ditampilkan</strong>Aktifkan minimal satu sesi dan satu VIP Room.</div>
    <?php else: ?>
        <div class="schedule-grid">
            <div class="schedule-head">Sesi / Room</div>
            <?php foreach ($rooms as $room): ?>
                <div class="schedule-head"><?= e($room['name']) ?></div>
            <?php endforeach; ?>

            <?php foreach ($sessions as $session): ?>
                <div class="schedule-head">
                    <?= e($session['name']) ?>
                    <?php if ($session['start_time'] !== null): ?>
                        <small style="display: block; font-weight: 500"><?= e(substr((string) $session['start_time'], 0, 5)) ?></small>
                    <?php endif; ?>
                </div>
                <?php foreach ($rooms as $room): ?>
                    <?php $slot = $scheduleMap[(int) $session['id']][(int) $room['id']] ?? null; ?>
                    <div class="schedule-cell">
                        <?php if ($slot === null || $slot['booking_id'] === null): ?>
                            <span class="schedule-empty">Tersedia</span>
                        <?php else: ?>
                            <strong><?= e($slot['customer_name']) ?></strong>
                            <small><?= e($slot['organization']) ?></small>
                            <div style="margin-top: 8px">
                                <span class="badge badge-<?= e(booking_status_class($slot['status'])) ?>"><?= e(booking_status_label($slot['status'])) ?></span>
                            </div>
                            <a href="<?= e(url('admin/booking-detail.php?id=' . (int) $slot['booking_id'])) ?>" style="display: inline-block; margin-top: 8px; color: var(--orange-dark); font-weight: 700">Detail</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="card card-pad section">
    <div class="section-title">
        <div>
            <h2>Booking Menunggu Persetujuan</h2>
            <p>Booking yang belum diacc atau ditolak.</p>
        </div>
        <a class="button button-small button-secondary" href="<?= e(url('admin/kitchen.php')) ?>">Monitor Pesanan</a>
    </div>

    <?php if ($pending === []): ?>
        <div class="empty-state"><strong>Tidak ada booking menunggu</strong>Semua booking sudah diproses.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Kode</th><th>Pemesan</th><th>Jadwal</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach (array_slice($pending, 0, 10) as $booking): ?>
                        <tr>
                            <td><strong><?= e($booking['code']) ?></strong></td>
                            <td><?= e($booking['customer_name']) ?><br><small style="color: var(--muted)"><?= e($booking['organization']) ?></small></td>
                            <td><?= e(format_date_id($booking['booking_date'])) ?><br><small style="color: var(--muted)"><?= e($booking['session_name']) ?> · <?= e($booking['room_name']) ?></small></td>
                            <td><span class="badge badge-warning">Menunggu Konfirmasi</span></td>
                            <td><a class="button button-small button-primary" href="<?= e(url('admin/booking-detail.php?id=' . (int) $booking['id'])) ?>">Proses</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../app/views/admin_footer.php'; ?>
