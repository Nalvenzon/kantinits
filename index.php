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

$weekRequested = isset($_GET['start']) && is_string($_GET['start']) ? $_GET['start'] : '';
$weekExplicit = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $weekRequested)
    && $weekRequested >= $today && $weekRequested <= $maxDate;
$weekStart = $weekExplicit ? $weekRequested : $today;

// Kalau tanggal dipilih tanpa minta minggu tertentu (misal lewat input tanggal), geser strip-nya
// supaya tanggal itu ikut kelihatan. Navigasi panah minggu tetap menghormati minggu yang diminta.
if (!$weekExplicit) {
    $weekEnd = date('Y-m-d', strtotime($weekStart . ' +6 days'));
    if ($date < $weekStart || $date > $weekEnd) {
        $weekStart = $date < $today ? $today : $date;
    }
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

// Jumlah unit kosong per sesi dipakai untuk menandai tombol sesi sebelum user klik.
$sessionCounts = [];
foreach ($schedule as $room) {
    foreach ($room['slots'] as $slot) {
        $slotSession = (int) $slot['session_id'];
        $sessionCounts[$slotSession] ??= ['free' => 0, 'total' => 0];
        $sessionCounts[$slotSession]['total']++;
        if (($slot['is_available'] ?? false) === true) {
            $sessionCounts[$slotSession]['free']++;
        }
    }
}

$sessionTimeLabel = $selectedSession !== null
    ? session_time_label($selectedSession['start_time'], $selectedSession['end_time'])
    : '';
$sessionRecapLabel = $selectedSession === null ? '' : $selectedSession['name'] . ' · ' . ($sessionTimeLabel !== ''
    ? str_replace(' - ', '-', $sessionTimeLabel) . ' WIB'
    : 'jam belum diatur');

// Mode partial: hanya blok jadwal & pemilih unit yang dikirim, dipakai app.js supaya halaman tidak reload.
if (($_GET['partial'] ?? '') === 'schedule') {
    if ($selectedSession === null) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    require __DIR__ . '/app/views/booking-picker.php';
    require __DIR__ . '/app/views/booking-jadwal.php';
    require __DIR__ . '/app/views/booking-units.php';
    exit;
}

require __DIR__ . '/app/views/public_header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow">Reservasi Ruang VIP</span>
        <h1>Booking VIP Room Kantin Pusat ITS</h1>
        <p>Isi data pemesan lebih dulu, lalu pilih tanggal dan sesi, cek jadwal harga, baru pilih unit VIP. Setelah terkirim langsung lanjut pilih stand dan menu.</p>
    </div>
</div>

<div class="step-bar" aria-label="Tahapan pemesanan">
    <div class="step active"><span class="step-number">1</span><span>Isi Form &amp; Pilih Jadwal</span></div>
    <div class="step"><span class="step-number">2</span><span>Pilih Stand &amp; Pesan Menu</span></div>
    <div class="step"><span class="step-number">3</span><span>Konfirmasi Pesanan</span></div>
    <div class="step"><span class="step-number">4</span><span>Hari-H: Hubungi Admin &amp; Ambil Pesanan</span></div>
</div>

<?php if ($selectedSession === null): ?>
    <section class="card card-pad section">
        <div class="empty-state">
            <strong>Sesi booking belum diatur</strong>
            Aktifkan <strong>Sesi 1</strong> (09:00–11:30) dan <strong>Sesi 2</strong> (13:00–15:30) pada tabel
            <code>sessions</code>, atau jalankan <code>php database/setup.php</code>.
        </div>
    </section>
<?php else: ?>
    <section class="card card-pad section" id="booking-form">
        <div class="section-title">
            <div>
                <h2>Form Booking</h2>
                <p>
                    Satu unit VIP dipakai satu grup dalam satu sesi. Tanda <span class="required-mark">*</span> wajib diisi
                    — Unit Full, Sub 1, dan Sub 2 bisa dipesan terpisah.
                </p>
            </div>
            <span class="badge badge-success"><?= $availableUnits ?> Unit Tersedia</span>
        </div>

        <div class="booking-layout">
            <form class="booking-form" id="booking-form-el" method="post" action="<?= e(url('process-booking.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="booking_date" value="<?= e($date) ?>">
                <input type="hidden" name="session_id" id="session_id" value="<?= $sessionId ?>">

                <div class="form-section">
                    <h3 class="form-section-title">1. Jenis Pemesanan <span class="required-mark" aria-hidden="true">*</span></h3>
                    <div class="type-cards" role="radiogroup" aria-label="Jenis Pemesan">
                        <label class="type-card">
                            <input type="radio" name="visitor_type" value="internal" <?= $visitorType === 'external' ? '' : 'checked' ?>>
                            <span class="type-icon" aria-hidden="true">
                                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            </span>
                            <span>
                                <strong>Internal ITS</strong>
                                <small>Warga ITS — NIP / NPP / NRP wajib diisi.</small>
                            </span>
                        </label>
                        <label class="type-card">
                            <input type="radio" name="visitor_type" value="external" <?= $visitorType === 'external' ? 'checked' : '' ?>>
                            <span class="type-icon" aria-hidden="true">
                                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"></path><path d="M5 21V7l7-4 7 4v14"></path><path d="M9 21v-6h6v6"></path></svg>
                            </span>
                            <span>
                                <strong>Eksternal</strong>
                                <small>Umum atau instansi — tanpa NIP / NPP / NRP.</small>
                            </span>
                        </label>
                    </div>
                </div>

                <div class="form-section">
                    <h3 class="form-section-title">2. Data Pemesan</h3>
                    <div class="form-grid">
                        <div class="field">
                            <label for="customer_name">Nama Pemesan <span class="required-mark" aria-hidden="true">*</span></label>
                            <input id="customer_name" name="customer_name" value="<?= old_input('customer_name') ?>" maxlength="100" placeholder="Contoh: Ahmad Fauzi" autocomplete="name" required>
                        </div>

                        <div class="field" data-visitor-only="internal">
                            <label for="nip">NIP / NPP / NRP <span class="required-mark" aria-hidden="true">*</span></label>
                            <input id="nip" name="nip" value="<?= old_input('nip') ?>" maxlength="30" placeholder="Masukkan NIP / NPP / NRP" autocomplete="off">
                            <small class="field-hint">Wajib untuk pemesan internal ITS, otomatis disembunyikan untuk pemesan eksternal.</small>
                        </div>

                        <div class="field">
                            <label for="phone">No. WA / HP <span class="required-mark" aria-hidden="true">*</span></label>
                            <input id="phone" name="phone" type="tel" value="<?= old_input('phone') ?>" maxlength="30" placeholder="08xxxxxxxxxx" autocomplete="tel" inputmode="tel" required>
                            <small class="field-hint">Nomor yang aktif di WhatsApp untuk koordinasi hari-H.</small>
                        </div>

                        <div class="field full">
                            <label for="department"><span data-department-text>Dept / Unit</span> <span class="required-mark" aria-hidden="true">*</span></label>
                            <input id="department" name="department" value="<?= old_input('department') ?>" maxlength="150" placeholder="Contoh: Department Teknik Informasi" autocomplete="organization" required>
                        </div>

                        <div class="field full">
                            <label for="email">Email <span class="required-mark" aria-hidden="true">*</span></label>
                            <input id="email" name="email" type="email" value="<?= old_input('email') ?>" maxlength="150" placeholder="nama@email.com" autocomplete="email" required>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h3 class="form-section-title">3. Kegiatan</h3>
                    <div class="form-grid">
                        <div class="field full">
                            <label for="activity_title">Judul Kegiatan <span class="required-mark" aria-hidden="true">*</span></label>
                            <input id="activity_title" name="activity_title" value="<?= old_input('activity_title') ?>" maxlength="150" placeholder="Contoh: Rapat Koordinasi Kurikulum 2026" required>
                        </div>

                        <div class="field full">
                            <label for="purpose">Detail Kegiatan <span class="required-mark" aria-hidden="true">*</span></label>
                            <textarea id="purpose" name="purpose" maxlength="500" placeholder="Peserta, agenda, dan kebutuhan ruangan" required><?= old_input('purpose') ?></textarea>
                            <small class="field-hint">Contoh: rapat persiapan akreditasi, 12 peserta, butuh proyektor.</small>
                        </div>
                    </div>
                </div>

                <?php require __DIR__ . '/app/views/booking-picker.php'; ?>

                <?php require __DIR__ . '/app/views/booking-jadwal.php'; ?>

                <?php require __DIR__ . '/app/views/booking-units.php'; ?>

                <div class="form-actions form-actions-final">
                    <p>
                        Cek lagi ringkasan di samping, lalu kirim. Setelah dikirim, booking langsung tercatat dan
                        kamu diarahkan ke daftar stand untuk pesan menu.
                    </p>
                    <button class="button button-primary" type="submit" <?= $schedule === [] ? 'disabled' : '' ?>>Ajukan Booking &amp; Pilih Menu</button>
                </div>
            </form>

            <aside class="recap">
                <h3 class="recap-title">Ringkasan Booking</h3>
                <div class="recap-item">
                    <span class="recap-label">Tanggal</span>
                    <strong class="recap-value" id="recap-date"><?= e(format_date_id($date)) ?></strong>
                </div>
                <div class="recap-item">
                    <span class="recap-label">Sesi</span>
                    <strong class="recap-value" id="recap-session"><?= e($sessionRecapLabel) ?></strong>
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
                    Booking langsung berstatus <strong>Disetujui</strong>. Setelah pesanan menu kamu
                    <strong>konfirmasi</strong>, menu terkunci — kalau masih ada perubahan, hubungi admin lewat WhatsApp pada hari-H.
                </p>
            </aside>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/app/views/public_footer.php'; ?>
