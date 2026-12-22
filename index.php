<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/booking.php';

$pageTitle = 'Booking VIP Room';
$sessions = booking_active_sessions();
$today = date('Y-m-d');
$maxDate = date('Y-m-d', strtotime('+' . (int) config('app.max_advance_days') . ' days'));
$date = isset($_GET['date']) && is_string($_GET['date']) ? $_GET['date'] : $today;
$sessionId = isset($_GET['session_id']) ? (int) $_GET['session_id'] : (int) ($sessions[0]['id'] ?? 0);

if (!valid_future_date($date)) {
    flash('error', 'Tanggal tidak valid. Pilih tanggal mulai hari ini sampai ' . format_date_id($maxDate) . '.');
    $date = $today;
}

if ($sessionId <= 0 || !in_array($sessionId, array_map(static fn (array $item): int => (int) $item['id'], $sessions), true)) {
    $sessionId = (int) ($sessions[0]['id'] ?? 0);
}

$selectedSession = null;
foreach ($sessions as $session) {
    if ((int) $session['id'] === $sessionId) {
        $selectedSession = $session;
        break;
    }
}

$weekStart = isset($_GET['start']) && is_string($_GET['start']) ? $_GET['start'] : $today;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $weekStart) || $weekStart < $today || $weekStart > $maxDate) {
    $weekStart = $today;
}

$dayList = [];
for ($offset = 0; $offset < 7; $offset++) {
    $day = date('Y-m-d', strtotime($weekStart . ' +' . $offset . ' days'));
    if ($day > $maxDate) {
        break;
    }
    $dayList[] = $day;
}

$weekPrev = date('Y-m-d', strtotime($weekStart . ' -7 days'));
$weekNext = date('Y-m-d', strtotime($weekStart . ' +7 days'));
if ($weekPrev < $today) {
    $weekPrev = '';
}
if ($weekNext > $maxDate) {
    $weekNext = '';
}

$schedule = $selectedSession !== null ? booking_room_schedule($date) : [];

$priceMap = [];
foreach ($schedule as $room) {
    foreach ($room['slots'] as $slot) {
        $priceMap[(string) $room['room_id']][(string) $slot['session_id']] = $slot['price'];
    }
}

require __DIR__ . '/app/views/public_header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow">Reservasi Ruang VIP</span>
        <h1>Pilih tanggal, sesi, dan VIP Room Anda</h1>
        <p>Cek ketersediaan, lihat jadwal dan harga sewa, lalu langsung pilih stand dan menu untuk sesi Anda.</p>
    </div>
</div>

<div class="step-bar" aria-label="Tahapan pemesanan">
    <div class="step active"><span class="step-number">1</span><span>Isi Form Booking VIP Room</span></div>
    <div class="step"><span class="step-number">2</span><span>Pilih Stand &amp; Pesan Menu</span></div>
    <div class="step"><span class="step-number">3</span><span>Persetujuan Admin &amp; Ambil Pesanan</span></div>
</div>

<?php if ($selectedSession === null): ?>
    <section class="card card-pad section">
        <div class="empty-state">
            <strong>Sesi booking belum diatur</strong>
            Hubungi admin kantin untuk mengaktifkan sesi Pagi, Siang, atau Sore.
        </div>
    </section>
<?php else: ?>
    <section class="card card-pad section">
        <div class="section-title">
            <div>
                <h2>Pilih Tanggal &amp; Sesi</h2>
                <p>Ketersediaan dihitung per tanggal, sesi, dan room.</p>
            </div>
        </div>

        <div class="date-strip">
            <?php if ($weekPrev !== ''): ?>
                <a class="date-strip-arrow" href="<?= e(url('index.php?date=' . $weekPrev . '&start=' . $weekPrev . '&session_id=' . $sessionId)) ?>" aria-label="Minggu sebelumnya">&lsaquo;</a>
            <?php else: ?>
                <span class="date-strip-arrow" aria-hidden="true" style="opacity: .4; pointer-events: none">&lsaquo;</span>
            <?php endif; ?>

            <div class="date-strip-days">
                <?php foreach ($dayList as $day): ?>
                    <a
                        class="date-chip <?= $day === $date ? 'is-active' : '' ?>"
                        href="<?= e(url('index.php?date=' . $day . '&start=' . $weekStart . '&session_id=' . $sessionId)) ?>"
                    >
                        <span class="dow"><?= e(date('D', strtotime($day))) ?></span>
                        <span class="day"><?= e(date('j M', strtotime($day))) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($weekNext !== ''): ?>
                <a class="date-strip-arrow" href="<?= e(url('index.php?date=' . $weekNext . '&start=' . $weekNext . '&session_id=' . $sessionId)) ?>" aria-label="Minggu berikutnya">&rsaquo;</a>
            <?php else: ?>
                <span class="date-strip-arrow" aria-hidden="true" style="opacity: .4; pointer-events: none">&rsaquo;</span>
            <?php endif; ?>

            <form class="date-strip-calendar" method="get" action="<?= e(url('index.php')) ?>">
                <input type="hidden" name="start" value="<?= e($weekStart) ?>">
                <input type="hidden" name="session_id" value="<?= $sessionId ?>">
                <input type="date" name="date" value="<?= e($date) ?>" min="<?= e($today) ?>" max="<?= e($maxDate) ?>" aria-label="Pilih tanggal lain" onchange="this.form.submit()">
            </form>
        </div>

        <div class="segmented" style="margin-top: 16px" role="radiogroup" aria-label="Sesi booking">
            <?php foreach ($sessions as $session): ?>
                <label class="segment">
                    <input
                        type="radio"
                        name="session_pick"
                        value="<?= (int) $session['id'] ?>"
                        <?= (int) $session['id'] === $sessionId ? 'checked' : '' ?>
                        data-session-pick
                    >
                    <span class="segment-body">
                        <span class="segment-head"><span class="segment-mark"></span><?= e($session['name']) ?></span>
                        <small>
                            <?= $session['start_time'] !== null
                                ? e(substr((string) $session['start_time'], 0, 5)) . ' - ' . e(substr((string) $session['end_time'], 0, 5))
                                : 'Jam sesi belum diatur' ?>
                        </small>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="section" id="room-picker">
        <div class="section-title">
            <div>
                <h2>Pilih VIP Room</h2>
                <p><?= e(format_date_id($date)) ?> · Sesi <?= e($selectedSession['name']) ?></p>
            </div>
            <span class="badge badge-success"><?= count(array_filter($schedule, static fn (array $room): bool => $room['slots'][0]['is_available'] ?? false)) ?> Room Tersedia</span>
        </div>

        <div class="room-preview-grid">
            <?php foreach ($schedule as $room): ?>
                <?php
                $slot = null;
                foreach ($room['slots'] as $candidate) {
                    if ((int) $candidate['session_id'] === $sessionId) {
                        $slot = $candidate;
                        break;
                    }
                }
                $slot ??= $room['slots'][0] ?? null;
                $isAvailable = $slot !== null && $slot['is_available'];
                ?>
                <article class="room-preview <?= $isAvailable ? '' : 'is-disabled' ?>" data-room-card="<?= (int) $room['room_id'] ?>">
                    <div class="room-preview-media">
                        <?php if (!empty($room['image'])): ?>
                            <img src="<?= e(asset($room['image'])) ?>" alt="<?= e($room['room_name']) ?>">
                        <?php endif; ?>
                        <?php if (!empty($room['image_2'])): ?>
                            <img src="<?= e(asset($room['image_2'])) ?>" alt="<?= e($room['room_name']) ?> (foto kedua)">
                        <?php endif; ?>
                    </div>
                    <div class="room-preview-body">
                        <h3><?= e($room['room_name']) ?></h3>
                        <div class="room-meta">
                            <?= $room['capacity'] !== null ? 'Kapasitas ' . (int) $room['capacity'] . ' orang' : 'Kapasitas belum diatur' ?>
                        </div>
                        <div class="room-price">
                            <?= $slot !== null && $slot['price'] !== null ? e(format_rupiah($slot['price'])) : 'Harga belum diatur' ?>
                            <small>/ sesi</small>
                        </div>
                        <span class="badge badge-<?= $isAvailable ? 'success' : (($slot['status_label'] ?? '') === 'Menunggu Konfirmasi' ? 'warning' : 'danger') ?>">
                            <?= e($slot['status_label'] ?? 'Tidak tersedia') ?>
                        </span>
                        <div class="room-preview-actions">
                            <button class="button button-small button-secondary" type="button" data-schedule-room="<?= (int) $room['room_id'] ?>">Lihat Jadwal</button>
                            <button
                                class="button button-small <?= $isAvailable ? 'button-primary' : '' ?>"
                                type="button"
                                data-room-id="<?= (int) $room['room_id'] ?>"
                                <?= $isAvailable ? '' : 'disabled' ?>
                            >
                                <?= $isAvailable ? 'Pilih Room' : 'Tidak Tersedia' ?>
                            </button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="card card-pad section" id="jadwal">
        <div class="section-title">
            <div>
                <h2>Jadwal &amp; Harga Sewa</h2>
                <p><?= e(format_date_id($date)) ?> — status tiap sesi per VIP Room.</p>
            </div>
        </div>

        <div class="schedule-legend">
            <span class="legend-item"><span class="legend-swatch free"></span> Kosong</span>
            <span class="legend-item"><span class="legend-swatch pending"></span> Menunggu Konfirmasi</span>
            <span class="legend-item"><span class="legend-swatch booked"></span> Sudah Dibooking</span>
            <span class="legend-item"><span class="legend-swatch chosen"></span> Pilihan Anda</span>
        </div>

        <div class="schedule-table-wrap">
            <table class="schedule-table">
                <thead>
                    <tr>
                        <th>Sesi</th>
                        <?php foreach ($schedule as $room): ?>
                            <th><?= e($room['room_name']) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sessions as $session): ?>
                        <tr>
                            <th>
                                <strong><?= e($session['name']) ?></strong>
                                <small>
                                    <?= $session['start_time'] !== null
                                        ? e(substr((string) $session['start_time'], 0, 5)) . ' - ' . e(substr((string) $session['end_time'], 0, 5))
                                        : 'Jam belum diatur' ?>
                                </small>
                            </th>
                            <?php foreach ($schedule as $room): ?>
                                <?php
                                $slot = null;
                                foreach ($room['slots'] as $candidate) {
                                    if ((int) $candidate['session_id'] === (int) $session['id']) {
                                        $slot = $candidate;
                                        break;
                                    }
                                }
                                $statusLabel = $slot['status_label'] ?? '-';
                                $slotClass = $slot === null ? '' : ($slot['is_available'] ? 'free' : ($statusLabel === 'Menunggu Konfirmasi' ? 'pending' : 'booked'));
                                ?>
                                <td
                                    class="<?= $slotClass !== '' ? 'is-' . $slotClass : '' ?>"
                                    data-slot-room="<?= (int) $room['room_id'] ?>"
                                    data-slot-session="<?= (int) $session['id'] ?>"
                                >
                                    <div class="slot <?= $slotClass ?>">
                                        <span class="slot-status"><?= e($statusLabel) ?></span>
                                        <span class="slot-time">
                                            <?= $session['start_time'] !== null
                                                ? e(substr((string) $session['start_time'], 0, 5)) . ' - ' . e(substr((string) $session['end_time'], 0, 5))
                                                : '' ?>
                                        </span>
                                        <span class="slot-price">
                                            <?= $slot !== null && $slot['price'] !== null ? e(format_rupiah($slot['price'])) : '-' ?>
                                        </span>
                                        <?php if ($slot !== null && $slot['is_available']): ?>
                                            <button
                                                class="button button-small button-secondary"
                                                type="button"
                                                data-pick-room="<?= (int) $room['room_id'] ?>"
                                                data-pick-session="<?= (int) $session['id'] ?>"
                                            >Pilih</button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card card-pad section" id="booking-form">
        <div class="section-title">
            <div>
                <h2>Form Booking</h2>
                <p>Satu VIP Room digunakan oleh satu grup dalam satu sesi.</p>
            </div>
        </div>

        <div class="booking-layout">
            <form class="booking-form" method="post" action="<?= e(url('process-booking.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="booking_date" value="<?= e($date) ?>">
                <input type="hidden" name="session_id" id="session_id" value="<?= $sessionId ?>">

                <div class="form-section">
                    <h3 class="form-section-title">Jenis Pemesanan</h3>
                    <div class="type-cards" role="radiogroup" aria-label="Jenis Pemesan">
                        <label class="type-card">
                            <input type="radio" name="visitor_type" value="internal" <?= old_input('visitor_type', 'internal') === 'external' ? '' : 'checked' ?>>
                            <span class="type-icon" aria-hidden="true">
                                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            </span>
                            <span>
                                <strong>Internal ITS</strong>
                                <small>Warga ITS — NIP wajib diisi.</small>
                            </span>
                        </label>
                        <label class="type-card">
                            <input type="radio" name="visitor_type" value="external" <?= old_input('visitor_type', 'internal') === 'external' ? 'checked' : '' ?>>
                            <span class="type-icon" aria-hidden="true">
                                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"></path><path d="M5 21V7l7-4 7 4v14"></path><path d="M9 21v-6h6v6"></path></svg>
                            </span>
                            <span>
                                <strong>Eksternal</strong>
                                <small>Umum atau instansi — tanpa NIP.</small>
                            </span>
                        </label>
                    </div>
                </div>

                <div class="form-section">
                    <h3 class="form-section-title">Kegiatan</h3>
                    <div class="form-grid">
                        <div class="field full">
                            <label for="room_id">VIP Room</label>
                            <select id="room_id" name="room_id" required>
                                <option value="">Pilih VIP Room yang tersedia</option>
                                <?php foreach ($schedule as $room): ?>
                                    <option value="<?= (int) $room['room_id'] ?>">
                                        <?= e($room['room_name']) ?>
                                        <?= $room['capacity'] !== null ? '— ' . (int) $room['capacity'] . ' orang' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="field-hint">Pilih lewat tombol pada card room atau tabel jadwal, atau pilih manual di sini.</small>
                        </div>

                        <div class="field full">
                            <label for="activity_title">Judul Kegiatan</label>
                            <input id="activity_title" name="activity_title" value="<?= old_input('activity_title') ?>" maxlength="150" placeholder="Contoh: Rapat Koordinasi Kurikulum 2026" required>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h3 class="form-section-title">Data Pemesan</h3>

                    <div class="form-grid">
                        <div class="field">
                            <label for="customer_name">Nama Pemesan</label>
                            <input id="customer_name" name="customer_name" value="<?= old_input('customer_name') ?>" maxlength="100" placeholder="Contoh: Ahmad Fauzi" autocomplete="name" required>
                        </div>

                        <div class="field" data-visitor-only="internal">
                            <label for="nip">NIP</label>
                            <input id="nip" name="nip" value="<?= old_input('nip') ?>" maxlength="30" placeholder="Masukkan NIP" autocomplete="off">
                            <small class="field-hint">Hanya untuk pemesan internal ITS.</small>
                        </div>

                        <div class="field full">
                            <label for="department" data-department-label>Department / Unit</label>
                            <input id="department" name="department" value="<?= old_input('department') ?>" maxlength="150" placeholder="Contoh: Department Teknik Informasi" autocomplete="organization" required>
                        </div>

                        <div class="field">
                            <label for="phone">No. Telepon</label>
                            <input id="phone" name="phone" type="tel" value="<?= old_input('phone') ?>" maxlength="30" placeholder="08xxxxxxxxxx" autocomplete="tel" required>
                        </div>

                        <div class="field">
                            <label for="pic_phone">No. PIC <span class="label-optional">opsional</span></label>
                            <input id="pic_phone" name="pic_phone" type="tel" value="<?= old_input('pic_phone') ?>" maxlength="30" placeholder="08xxxxxxxxxx" autocomplete="tel">
                            <small class="field-hint">Kosongkan jika sama dengan No. Telepon.</small>
                        </div>

                        <div class="field full">
                            <label for="email">Email</label>
                            <input id="email" name="email" type="email" value="<?= old_input('email') ?>" maxlength="150" placeholder="nama@email.com" autocomplete="email" required>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h3 class="form-section-title">Keterangan Tambahan</h3>
                    <div class="form-grid">
                        <div class="field full">
                            <label for="purpose">Detail Kegiatan <span class="label-optional">opsional</span></label>
                            <textarea id="purpose" name="purpose" maxlength="500" placeholder="Tambahan penjelasan mengenai kegiatan"><?= old_input('purpose') ?></textarea>
                        </div>

                        <div class="field full">
                            <label for="notes">Catatan <span class="label-optional">opsional</span></label>
                            <input id="notes" name="notes" value="<?= old_input('notes') ?>" maxlength="500" placeholder="Kebutuhan khusus atau keterangan tambahan">
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <p>Setelah dikirim, kamu langsung diarahkan ke daftar stand untuk pesan menu.</p>
                    <button class="button button-primary" type="submit" <?= $schedule === [] ? 'disabled' : '' ?>>Ajukan Booking &amp; Pilih Menu</button>
                </div>
            </form>

            <aside class="recap">
                <h3 class="recap-title">Ringkasan Booking</h3>
                <div class="recap-item">
                    <span class="recap-label">Tanggal</span>
                    <strong class="recap-value"><?= e(format_date_id($date)) ?></strong>
                </div>
                <div class="recap-item">
                    <span class="recap-label">Sesi</span>
                    <strong class="recap-value" id="recap-session">
                        <?= e($selectedSession['name']) ?><?= $selectedSession['start_time'] !== null ? ' · ' . e(substr((string) $selectedSession['start_time'], 0, 5)) . '-' . e(substr((string) $selectedSession['end_time'], 0, 5)) : '' ?>
                    </strong>
                </div>
                <div class="recap-item">
                    <span class="recap-label">VIP Room</span>
                    <strong class="recap-value" id="recap-room">Belum dipilih</strong>
                </div>
                <div class="recap-item">
                    <span class="recap-label">Harga Sewa</span>
                    <strong class="recap-value" id="recap-price">-</strong>
                </div>
                <div class="recap-item">
                    <span class="recap-label">Jenis Pemesan</span>
                    <strong class="recap-value" id="recap-visitor">Internal ITS</strong>
                </div>
                <p class="recap-note">
                    Status awal <strong>Menunggu Konfirmasi</strong>. Pesanan menu langsung dibuat setelah form dikirim.
                </p>
            </aside>
        </div>
    </section>
<?php endif; ?>

<script>
    window.KANTIN_PRICES = <?= json_encode($priceMap, JSON_UNESCAPED_SLASHES) ?>;
    window.KANTIN_SESSIONS = <?= json_encode(array_map(static fn (array $s): array => [
        'id' => (int) $s['id'],
        'label' => $s['name'] . ($s['start_time'] !== null ? ' · ' . substr((string) $s['start_time'], 0, 5) . '-' . substr((string) $s['end_time'], 0, 5) : ''),
    ], $sessions), JSON_UNESCAPED_SLASHES) ?>;
</script>

<?php require __DIR__ . '/app/views/public_footer.php'; ?>
