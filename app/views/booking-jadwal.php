<?php

/**
 * Tabel "Jadwal & Harga Semua Sesi" (langkah 5 form booking, duduk antara pemilih sesi
 * dan daftar unit VIP). Dibungkus section#jadwal supaya ikut diganti lewat
 * index.php?partial=schedule. Sel yang kosong dirender sebagai <button> penuh
 * supaya target kliknya sebesar sel (bukan cuma tombol kecil di tengahnya).
 *
 * Variabel dari index.php (global scope): $date, $sessions, $schedule, $sessionId.
 */
?>
<section class="card card-pad form-section schedule-block" id="jadwal">
    <h3 class="form-section-title">5. Jadwal &amp; Harga Semua Sesi</h3>
    <p class="form-section-note">
        <strong><?= e(format_date_id($date)) ?></strong> — status tiap sesi per unit VIP.
        Klik sel yang kosong untuk memilih; halaman tetap di tempat, unit terpilih ikut ditandai di langkah 6.
    </p>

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
                        <th data-header-room="<?= (int) $room['room_id'] ?>">
                            <?= e($room['vip_group'] !== null && $room['vip_group'] !== '' ? $room['vip_group'] : $room['room_name']) ?>
                            <small><?= e($room['unit_label'] !== '' ? $room['unit_label'] : 'Unit') ?></small>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sessions as $session): ?>
                    <?php $isCurrentSession = (int) $session['id'] === $sessionId; ?>
                    <tr class="<?= $isCurrentSession ? 'is-current' : '' ?>">
                        <th>
                            <strong><?= e($session['name']) ?></strong>
                            <small><?= e(session_time_label($session['start_time'], $session['end_time']) !== '' ? session_time_label($session['start_time'], $session['end_time']) . ' WIB' : 'Jam belum diatur') ?></small>
                            <?php if ($isCurrentSession): ?><span class="row-flag">Sesi aktif</span><?php endif; ?>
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
                            $slotClass = $slot === null ? '' : ($slot['is_available'] ? 'free' : 'booked');
                            $unitLabel = $room['unit_label'] !== '' ? $room['unit_label'] : $room['room_name'];
                            $timeText = session_time_label($session['start_time'], $session['end_time']);
                            $pickable = $slot !== null && $slot['is_available'];
                            ?>
                            <td
                                class="<?= $slotClass !== '' ? 'is-' . $slotClass : '' ?>"
                                data-slot-room="<?= (int) $room['room_id'] ?>"
                                data-slot-session="<?= (int) $session['id'] ?>"
                            >
                                <?php if ($pickable): ?>
                                    <button
                                        type="button"
                                        class="slot free"
                                        data-pick-room="<?= (int) $room['room_id'] ?>"
                                        data-pick-session="<?= (int) $session['id'] ?>"
                                        aria-label="Pilih <?= e($unitLabel) ?> sesi <?= e($session['name']) ?>"
                                    >
                                <?php else: ?>
                                    <div class="slot <?= $slotClass ?>">
                                <?php endif; ?>
                                        <span class="slot-status"><?= e($slot['status_label'] ?? '-') ?></span>
                                        <span class="slot-time"><?= e($timeText) ?></span>
                                        <span class="slot-price" data-price="internal">
                                            <?= $slot !== null && $slot['price_internal'] !== null ? e(format_rupiah($slot['price_internal'])) : '-' ?>
                                        </span>
                                        <span class="slot-price" data-price="external">
                                            <?= $slot !== null && $slot['price_external'] !== null ? e(format_rupiah($slot['price_external'])) : '-' ?>
                                        </span>
                                        <?php if ($pickable): ?>
                                            <span class="slot-pick" aria-hidden="true">Pilih</span>
                                        <?php endif; ?>
                                <?php if ($pickable): ?>
                                    </button>
                                <?php else: ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
