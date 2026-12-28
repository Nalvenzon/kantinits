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

$visitorType = old_input('visitor_type', 'internal') === 'external' ? 'external' : 'internal';
$schedule = $selectedSession !== null ? booking_room_schedule($date) : [];

// Unit VIP dikelompokkan per room (VIP 1 / VIP 2 / VIP 3); tiap grup punya 2 foto yang sama.
$groups = [];
$availableUnits = 0;
foreach ($schedule as $room) {
    $slot = null;
    foreach ($room['slots'] as $candidate) {
        if ((int) $candidate['session_id'] === $sessionId) {
            $slot = $candidate;
            break;
        }
    }
    $slot ??= $room['slots'][0] ?? null;
    $room['active_slot'] = $slot;

    $key = ($room['vip_group'] !== null && $room['vip_group'] !== '') ? $room['vip_group'] : $room['room_name'];
    if (!isset($groups[$key])) {
        $groups[$key] = ['name' => $key, 'image' => null, 'image_2' => null, 'units' => []];
    }
    foreach (['image', 'image_2'] as $photo) {
        if (empty($groups[$key][$photo]) && !empty($room[$photo])) {
            $groups[$key][$photo] = $room[$photo];
        }
    }
    $groups[$key]['units'][] = $room;

    if (($slot['is_available'] ?? false) === true) {
        $availableUnits++;
    }
}

require __DIR__ . '/app/views/public_header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow">Reservasi Ruang VIP</span>
        <h1>Booking VIP Room Kantin Pusat ITS</h1>
        <p>Isi data pemesan lebih dulu, lalu pilih tanggal, sesi, dan unit VIP. Setelah terkirim langsung lanjut pilih stand dan menu.</p>
    </div>
</div>

<div class="step-bar" aria-label="Tahapan pemesanan">
    <div class="step active"><span class="step-number">1</span><span>Isi Form &amp; Pilih Jadwal</span></div>
    <div class="step"><span class="step-number">2</span><span>Pilih Stand &amp; Pesan Menu</span></div>
    <div class="step"><span class="step-number">3</span><span>Hari-H: Hubungi Admin &amp; Ambil Pesanan</span></div>
</div>

<?php if ($selectedSession === null): ?>
    <section class="card card-pad section">
        <div class="empty-state">
            <strong>Sesi booking belum diatur</strong>
            Aktifkan sesi Pagi, Siang, atau Sore pada tabel sessions sebelum booking bisa dipakai.
        </div>
    </section>
<?php else: ?>
    <section class="card card-pad section" id="booking-form">
        <div class="section-title">
            <div>
                <h2>Form Booking</h2>
                <p>Satu unit VIP dipakai satu grup dalam satu sesi. Unit Full, Sub 1, dan Sub 2 bisa dipesan terpisah.</p>
            </div>
            <span class="badge badge-success"><?= $availableUnits ?> Unit Tersedia</span>
        </div>

        <div class="booking-layout">
            <form class="booking-form" id="booking-form-el" method="post" action="<?= e(url('process-booking.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="booking_date" value="<?= e($date) ?>">
                <input type="hidden" name="session_id" id="session_id" value="<?= $sessionId ?>">

                <div class="form-section">
                    <h3 class="form-section-title">1. Jenis Pemesanan</h3>
                    <div class="type-cards" role="radiogroup" aria-label="Jenis Pemesan">
                        <label class="type-card">
                            <input type="radio" name="visitor_type" value="internal" <?= $visitorType === 'external' ? '' : 'checked' ?>>
                            <span class="type-icon" aria-hidden="true">
                                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            </span>
                            <span>
                                <strong>Internal ITS</strong>
                                <small>Warga ITS — NIP wajib diisi.</small>
                            </span>
                        </label>
                        <label class="type-card">
                            <input type="radio" name="visitor_type" value="external" <?= $visitorType === 'external' ? 'checked' : '' ?>>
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
                    <h3 class="form-section-title">2. Data Pemesan</h3>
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
                    <h3 class="form-section-title">3. Kegiatan</h3>
                    <div class="form-grid">
                        <div class="field full">
                            <label for="activity_title">Judul Kegiatan</label>
                            <input id="activity_title" name="activity_title" value="<?= old_input('activity_title') ?>" maxlength="150" placeholder="Contoh: Rapat Koordinasi Kurikulum 2026" required>
                        </div>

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

                <div class="form-section">
                    <h3 class="form-section-title">4. Tanggal &amp; Sesi</h3>
                    <p class="form-section-note">
                        <?= e(format_date_id($date)) ?> — ganti tanggal atau sesinya di sini, isian form di atas tetap tersimpan.
                    </p>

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

                        <input class="date-strip-jump" type="date" data-date-jump value="<?= e($date) ?>" min="<?= e($today) ?>" max="<?= e($maxDate) ?>" aria-label="Lompat ke tanggal lain">
                    </div>

                    <div class="segmented" style="margin-top: 14px" role="group" aria-label="Sesi booking">
                        <?php foreach ($sessions as $session): ?>
                            <button
                                class="segment <?= (int) $session['id'] === $sessionId ? 'is-active' : '' ?>"
                                type="button"
                                data-session-pick="<?= (int) $session['id'] ?>"
                                aria-pressed="<?= (int) $session['id'] === $sessionId ? 'true' : 'false' ?>"
                            >
                                <span class="segment-body">
                                    <span class="segment-head"><span class="segment-mark"></span><?= e($session['name']) ?></span>
                                    <small>
                                        <?= $session['start_time'] !== null
                                            ? e(substr((string) $session['start_time'], 0, 5)) . ' - ' . e(substr((string) $session['end_time'], 0, 5))
                                            : 'Jam sesi belum diatur' ?>
                                    </small>
                                </span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-section">
                    <h3 class="form-section-title">5. Pilih Unit VIP</h3>
                    <p class="form-section-note">Harga mengikuti jenis pemesanan di atas. Sesi terpilih: <strong><?= e($selectedSession['name']) ?></strong>.</p>

                    <?php if ($groups === []): ?>
                        <div class="empty-state"><strong>Belum ada unit VIP</strong>Jalankan <code>php database/migrate-vip-units-pricing.php</code> untuk membuat 9 unit VIP beserta harganya.</div>
                    <?php else: ?>
                        <div class="vip-groups">
                            <?php foreach ($groups as $group): ?>
                                <?php $openUnits = array_filter($group['units'], static fn (array $unit): bool => ($unit['active_slot']['is_available'] ?? false) === true); ?>
                                <article class="vip-group">
                                    <div class="vip-group-media">
                                        <?php if (!empty($group['image'])): ?>
                                            <img src="<?= e(asset($group['image'])) ?>" alt="<?= e($group['name']) ?>" loading="lazy">
                                        <?php endif; ?>
                                        <?php if (!empty($group['image_2'])): ?>
                                            <img src="<?= e(asset($group['image_2'])) ?>" alt="<?= e($group['name']) ?> foto kedua" loading="lazy">
                                        <?php endif; ?>
                                    </div>
                                    <div class="vip-group-body">
                                        <div class="vip-group-head">
                                            <h3><?= e($group['name']) ?></h3>
                                            <span class="badge badge-<?= count($openUnits) > 0 ? 'success' : 'danger' ?>">
                                                <?= count($openUnits) > 0 ? count($openUnits) . ' unit kosong' : 'semua terisi' ?>
                                            </span>
                                        </div>

                                        <div class="unit-list">
                                            <?php foreach ($group['units'] as $unit): ?>
                                                <?php $slot = $unit['active_slot']; ?>
                                                <?php $isAvailable = ($slot['is_available'] ?? false) === true; ?>
                                                <label class="unit-row <?= $isAvailable ? '' : 'is-off' ?>" data-room-card="<?= (int) $unit['room_id'] ?>">
                                                    <input
                                                        type="radio"
                                                        name="room_id"
                                                        value="<?= (int) $unit['room_id'] ?>"
                                                        data-room-pick
                                                        data-room-name="<?= e($unit['room_name']) ?>"
                                                        data-price-internal="<?= $slot['price_internal'] !== null ? (int) $slot['price_internal'] : '' ?>"
                                                        data-price-external="<?= $slot['price_external'] !== null ? (int) $slot['price_external'] : '' ?>"
                                                        <?= $isAvailable ? '' : 'disabled' ?>
                                                    >
                                                    <span class="unit-row-body">
                                                        <span class="unit-top">
                                                            <strong class="unit-name"><?= e($unit['unit_label'] !== '' ? $unit['unit_label'] : $unit['room_name']) ?></strong>
                                                            <span class="unit-price" data-price="internal">
                                                                <?= $slot['price_internal'] !== null ? e(format_rupiah($slot['price_internal'])) : 'belum diatur' ?>
                                                            </span>
                                                            <span class="unit-price" data-price="external">
                                                                <?= $slot['price_external'] !== null ? e(format_rupiah($slot['price_external'])) : 'belum diatur' ?>
                                                            </span>
                                                        </span>
                                                        <small class="unit-fac"><?= e($unit['facilities'] ?: 'Tanpa fasilitas') ?></small>
                                                        <span class="unit-meta">
                                                            <span><?= $unit['capacity'] !== null ? (int) $unit['capacity'] . ' seat' : 'kapasitas bebas' ?></span>
                                                            <span class="unit-status <?= $isAvailable ? 'ok' : '' ?>"><?= e($slot['status_label'] ?? 'Tidak tersedia') ?></span>
                                                        </span>
                                                    </span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="form-actions">
                    <p>Setelah dikirim, booking langsung tercatat dan kamu diarahkan ke daftar stand untuk pesan menu.</p>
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
                    <span class="recap-label">Unit VIP</span>
                    <strong class="recap-value" id="recap-room">Belum dipilih</strong>
                </div>
                <div class="recap-item">
                    <span class="recap-label">Harga Sewa</span>
                    <strong class="recap-value" id="recap-price">-</strong>
                </div>
                <div class="recap-item">
                    <span class="recap-label">Jenis Pemesan</span>
                    <strong class="recap-value" id="recap-visitor"><?= e(visitor_type_label($visitorType)) ?></strong>
                </div>
                <p class="recap-note">
                    Booking langsung berstatus <strong>Disetujui</strong>. Kalau ada perubahan pesanan, hubungi admin lewat WhatsApp pada hari-H.
                </p>
            </aside>
        </div>
    </section>

    <section class="card card-pad section" id="jadwal">
        <div class="section-title">
            <div>
                <h2>Jadwal &amp; Harga Semua Sesi</h2>
                <p><?= e(format_date_id($date)) ?> — status tiap sesi per unit VIP.</p>
            </div>
        </div>

        <div class="schedule-legend">
            <span class="legend-item"><span class="legend-swatch free"></span> Kosong</span>
            <span class="legend-item"><span class="legend-swatch booked"></span> Sudah Dibooking</span>
            <span class="legend-item"><span class="legend-swatch chosen"></span> Pilihan Anda</span>
        </div>

        <div class="schedule-table-wrap">
            <table class="schedule-table">
                <thead>
                    <tr>
                        <th>Sesi</th>
                        <?php foreach ($schedule as $room): ?>
                            <th>
                                <?= e($room['vip_group'] !== null && $room['vip_group'] !== '' ? $room['vip_group'] : $room['room_name']) ?>
                                <small><?= e($room['unit_label'] !== '' ? $room['unit_label'] : 'Unit') ?></small>
                            </th>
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
                                $slotClass = $slot === null ? '' : ($slot['is_available'] ? 'free' : 'booked');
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
                                        <span class="slot-price" data-price="internal">
                                            <?= $slot !== null && $slot['price_internal'] !== null ? e(format_rupiah($slot['price_internal'])) : '-' ?>
                                        </span>
                                        <span class="slot-price" data-price="external">
                                            <?= $slot !== null && $slot['price_external'] !== null ? e(format_rupiah($slot['price_external'])) : '-' ?>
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
<?php endif; ?>

<script>
    window.KANTIN_SESSIONS = <?= json_encode(array_map(static fn (array $s): array => [
        'id' => (int) $s['id'],
        'label' => $s['name'] . ($s['start_time'] !== null ? ' · ' . substr((string) $s['start_time'], 0, 5) . '-' . substr((string) $s['end_time'], 0, 5) : ''),
    ], $sessions), JSON_UNESCAPED_SLASHES) ?>;
</script>

<?php require __DIR__ . '/app/views/public_footer.php'; ?>
