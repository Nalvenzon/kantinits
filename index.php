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

$rooms = $sessionId > 0 ? booking_availability($date, $sessionId) : [];
$availableRooms = array_filter($rooms, static fn (array $room): bool => $room['is_available']);

require __DIR__ . '/app/views/public_header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow">Reservasi Ruang VIP</span>
        <h1>Pilih sesi dan VIP Room kamu</h1>
        <p>Cek ketersediaan, isi data pengaju, lalu langsung pilih stand dan menu untuk sesi kamu.</p>
    </div>
</div>

<div class="step-bar" aria-label="Tahapan pemesanan">
    <div class="step active"><span class="step-number">1</span><span>Isi Form Booking VIP Room</span></div>
    <div class="step"><span class="step-number">2</span><span>Pilih Stand &amp; Pesan Menu</span></div>
    <div class="step"><span class="step-number">3</span><span>Persetujuan Admin &amp; Ambil Pesanan</span></div>
</div>

<section class="card card-pad section">
    <div class="section-title">
        <div>
            <h2>Cek Ketersediaan</h2>
            <p>Ketersediaan dihitung per tanggal, sesi, dan room.</p>
        </div>
    </div>

    <?php if ($selectedSession === null): ?>
        <div class="empty-state">
            <strong>Sesi booking belum diatur</strong>
            Hubungi admin kantin untuk mengaktifkan sesi Pagi, Siang, atau Sore.
        </div>
    <?php else: ?>
        <form class="filter-bar" method="get" action="<?= e(url('index.php')) ?>">
            <div class="field">
                <label for="date">Tanggal Booking</label>
                <input id="date" name="date" type="date" value="<?= e($date) ?>" min="<?= e($today) ?>" max="<?= e($maxDate) ?>" required>
            </div>
            <div class="field">
                <label for="session_id">Sesi</label>
                <select id="session_id" name="session_id" required>
                    <?php foreach ($sessions as $session): ?>
                        <option value="<?= (int) $session['id'] ?>" <?= (int) $session['id'] === $sessionId ? 'selected' : '' ?>>
                            <?= e($session['name']) ?>
                            <?= $session['start_time'] !== null ? '(' . e(substr((string) $session['start_time'], 0, 5)) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="button button-primary" type="submit">Cek Ketersediaan</button>
        </form>
    <?php endif; ?>
</section>

<?php if ($selectedSession !== null): ?>
    <section class="section">
        <div class="section-title">
            <div>
                <h2>Pilih VIP Room</h2>
                <p><?= e(format_date_id($date)) ?> · Sesi <?= e($selectedSession['name']) ?></p>
            </div>
            <span class="badge badge-success"><?= count($availableRooms) ?> Room Tersedia</span>
        </div>

        <div class="room-grid">
            <?php foreach ($rooms as $room): ?>
                <?php
                $roomClass = $room['is_available'] ? 'available' : ($room['status'] === 'pending' ? 'pending' : 'booked');
                $badgeClass = $room['is_available'] ? 'success' : ($room['status'] === 'pending' ? 'warning' : 'danger');
                ?>
                <article class="room-card <?= e($roomClass) ?> <?= $room['is_available'] ? '' : 'is-disabled' ?>">
                    <h3><?= e($room['name']) ?></h3>
                    <p>
                        <?= $room['capacity'] !== null ? 'Kapasitas ' . (int) $room['capacity'] . ' orang' : 'Kapasitas belum diatur' ?>
                    </p>
                    <span class="badge badge-<?= e($badgeClass) ?>"><?= e($room['availability_label']) ?></span>
                    <button
                        class="button button-small <?= $room['is_available'] ? 'button-primary' : '' ?>"
                        type="button"
                        data-room-id="<?= (int) $room['id'] ?>"
                        <?= $room['is_available'] ? '' : 'disabled' ?>
                    >
                        <?= $room['is_available'] ? 'Pilih Room' : 'Tidak Tersedia' ?>
                    </button>
                </article>
            <?php endforeach; ?>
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
                <input type="hidden" name="session_id" value="<?= $sessionId ?>">

                <div class="form-section">
                    <h3 class="form-section-title">Kegiatan</h3>
                    <div class="form-grid">
                        <div class="field full">
                            <label for="room_id">VIP Room</label>
                            <select id="room_id" name="room_id" required>
                                <option value="">Pilih VIP Room yang tersedia</option>
                                <?php foreach ($availableRooms as $room): ?>
                                    <option value="<?= (int) $room['id'] ?>">
                                        <?= e($room['name']) ?>
                                        <?= $room['capacity'] !== null ? '— ' . (int) $room['capacity'] . ' orang' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($availableRooms === []): ?>
                                <small>Tidak ada room tersedia untuk tanggal dan sesi ini.</small>
                            <?php endif; ?>
                        </div>

                        <div class="field full">
                            <label for="activity_title">Judul Kegiatan</label>
                            <input id="activity_title" name="activity_title" value="<?= old_input('activity_title') ?>" maxlength="150" placeholder="Contoh: Rapat Koordinasi Kurikulum 2026" required>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h3 class="form-section-title">Data Pemesan</h3>

                    <div class="field" role="radiogroup" aria-label="Jenis Pemesan">
                        <span class="field-label">Jenis Pemesan</span>
                        <div class="segmented">
                            <label class="segment">
                                <input type="radio" name="visitor_type" value="internal" <?= old_input('visitor_type', 'internal') === 'external' ? '' : 'checked' ?>>
                                <span class="segment-body">
                                    <span class="segment-head"><span class="segment-mark"></span>Internal ITS</span>
                                    <small>Warga ITS — NIP wajib diisi.</small>
                                </span>
                            </label>
                            <label class="segment">
                                <input type="radio" name="visitor_type" value="external" <?= old_input('visitor_type', 'internal') === 'external' ? 'checked' : '' ?>>
                                <span class="segment-body">
                                    <span class="segment-head"><span class="segment-mark"></span>Eksternal</span>
                                    <small>Umum atau instansi — tanpa NIP.</small>
                                </span>
                            </label>
                        </div>
                    </div>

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
                    <button class="button button-primary" type="submit" <?= $availableRooms === [] ? 'disabled' : '' ?>>Ajukan Booking &amp; Pilih Menu</button>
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
                    <strong class="recap-value">
                        <?= e($selectedSession['name']) ?><?= $selectedSession['start_time'] !== null ? ' · ' . e(substr((string) $selectedSession['start_time'], 0, 5)) : '' ?>
                    </strong>
                </div>
                <div class="recap-item">
                    <span class="recap-label">VIP Room</span>
                    <strong class="recap-value" id="recap-room">Belum dipilih</strong>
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

<?php require __DIR__ . '/app/views/public_footer.php'; ?>
