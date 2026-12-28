<?php

declare(strict_types=1);

/**
 * Blok kontak admin lewat WhatsApp. Aturan mainnya ada di wa_admin_state():
 * H-1 dan sebelumnya tombolnya dikunci, baru pada hari-H customer boleh WA admin.
 * Butuh $booking yang sudah digabung dengan room_name + session_name.
 */
$waState = wa_admin_state((string) $booking['booking_date']);
$waDayLabel = format_date_id((string) $booking['booking_date']);

$waMessage = 'Halo Kantin Pusat ITS, saya ' . $booking['customer_name']
    . ' (kode booking ' . $booking['code'] . ') untuk ' . $booking['room_name']
    . ', ' . $waDayLabel . ' sesi ' . $booking['session_name'] . '.'
    . ' Kegiatan "' . $booking['activity_title'] . '".';

$waLink = $waState === 'open' ? wa_admin_link($waMessage) : null;
?>
<div class="wa-box">
    <div class="wa-head">
        <div>
            <span class="eyebrow">Hari-H Booking</span>
            <strong><?= e($booking['customer_name']) ?></strong>
        </div>
        <span class="badge badge-<?= $waState === 'open' ? 'success' : 'muted' ?>">
            <?= $waState === 'open' ? 'Chat admin dibuka' : ($waState === 'before' ? 'Belum bisa WA admin' : 'Tanggal sudah lewat') ?>
        </span>
    </div>

    <p class="wa-note">
        Kalau ada perubahan pesanan, sampaikan langsung ke admin lewat WhatsApp pada hari-H
        (<?= e($waDayLabel) ?>). Sebelum hari-H, booking dan pesanan menu sudah tercatat aman.
    </p>

    <?php if ($waState === 'open' && $waLink !== null): ?>
        <a class="button button-primary wa-button" href="<?= e($waLink) ?>" target="_blank" rel="noopener noreferrer">
            Hubungi Admin via WhatsApp
        </a>
    <?php elseif ($waState === 'open'): ?>
        <p class="wa-note">
            Nomor WhatsApp admin belum diatur di <code>.env</code> (variabel <code>ADMIN_WHATSAPP</code>),
            jadi silakan hubungi langsung ke kantin pada <?= e($waDayLabel) ?>.
        </p>
    <?php else: ?>
        <button class="button button-primary wa-button" type="button" disabled>
            Hubungi Admin via WhatsApp
        </button>
        <p class="wa-hint">
            <?php if ($waState === 'before'): ?>
                Tombol baru terbuka pada <?= e($waDayLabel) ?>.
            <?php else: ?>
                Tanggal booking sudah lewat, kontaknya ditutup. Booking lain silakan dibuat dari halaman awal.
            <?php endif; ?>
        </p>
    <?php endif; ?>
</div>
