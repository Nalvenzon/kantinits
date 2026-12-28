<?php

/**
 * Blok "Tanggal & Sesi" + "Pilih Unit VIP".
 * Dibungkus #picker-block supaya bisa diambil ulang lewat index.php?partial=schedule
 * tanpa reload halaman (isian form di atasnya tetap utuh, scroll tidak melompat).
 *
 * Variabel dari index.php (global scope): $date, $today, $maxDate, $weekStart, $weekPrev,
 * $weekNext, $dayList, $sessionId, $selectedSession, $sessions, $sessionCounts, $groups, $visitorType.
 */
?>
<div class="picker-block" id="picker-block"
     data-date="<?= e($date) ?>"
     data-date-label="<?= e(format_date_id($date)) ?>"
     data-session="<?= (int) $sessionId ?>"
     data-session-label="<?= e($sessionRecapLabel) ?>">
    <div class="form-section">
        <h3 class="form-section-title">4. Tanggal &amp; Sesi</h3>
        <p class="form-section-note">
            <strong><?= e(format_date_id($date)) ?></strong> — ganti tanggal atau sesi di sini, isian form di atas dan posisi halaman tetap sama.
        </p>

        <div class="date-strip">
            <?php if ($weekPrev !== ''): ?>
                <a class="date-strip-arrow" href="<?= e(url('index.php?date=' . $date . '&start=' . $weekPrev . '&session_id=' . $sessionId)) ?>"
                   aria-label="Geser 7 hari ke belakang" title="Geser 7 hari ke belakang">&lsaquo;</a>
            <?php else: ?>
                <span class="date-strip-arrow is-off" aria-hidden="true">&lsaquo;</span>
            <?php endif; ?>

            <div class="date-strip-days" role="group" aria-label="Pilih tanggal">
                <?php foreach ($dayList as $day): ?>
                    <a
                        class="date-chip <?= $day === $date ? 'is-active' : '' ?> <?= $day === $today ? 'is-today' : '' ?>"
                        href="<?= e(url('index.php?date=' . $day . '&start=' . $weekStart . '&session_id=' . $sessionId)) ?>"
                        <?= $day === $date ? 'aria-current="date"' : '' ?>
                        <?= $day === $today ? 'title="Hari ini"' : '' ?>
                    >
                        <span class="dow"><?= e(day_short_id($day)) ?></span>
                        <span class="day"><?= e(month_short_id($day)) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($weekNext !== ''): ?>
                <a class="date-strip-arrow" href="<?= e(url('index.php?date=' . $date . '&start=' . $weekNext . '&session_id=' . $sessionId)) ?>"
                   aria-label="Geser 7 hari ke depan" title="Geser 7 hari ke depan">&rsaquo;</a>
            <?php else: ?>
                <span class="date-strip-arrow is-off" aria-hidden="true">&rsaquo;</span>
            <?php endif; ?>

            <input class="date-strip-jump" type="date" data-date-jump value="<?= e($date) ?>" min="<?= e($today) ?>" max="<?= e($maxDate) ?>" aria-label="Lompat ke tanggal lain">

            <?php if ($date !== $today): ?>
                <a class="date-strip-today" href="<?= e(url('index.php?date=' . $today . '&start=' . $today . '&session_id=' . $sessionId)) ?>">Hari Ini</a>
            <?php endif; ?>
        </div>

        <div class="segmented" style="margin-top: 14px" role="group" aria-label="Sesi booking">
            <?php foreach ($sessions as $session): ?>
                <?php
                $isActive = (int) $session['id'] === $sessionId;
                $counts = $sessionCounts[(int) $session['id']] ?? ['free' => 0, 'total' => 0];
                $timeLabel = session_time_label($session['start_time'], $session['end_time']);
                ?>
                <a
                    class="segment <?= $isActive ? 'is-active' : '' ?>"
                    href="<?= e(url('index.php?date=' . $date . '&start=' . $weekStart . '&session_id=' . (int) $session['id'])) ?>"
                    data-session-pick="<?= (int) $session['id'] ?>"
                    aria-pressed="<?= $isActive ? 'true' : 'false' ?>"
                >
                    <span class="segment-body">
                        <span class="segment-head">
                            <span class="segment-mark" aria-hidden="true"></span><?= e($session['name']) ?>
                            <?php if ($isActive): ?><span class="segment-flag">Dipilih</span><?php endif; ?>
                        </span>
                        <small><?= $timeLabel !== '' ? e($timeLabel) : 'Jam sesi belum diatur' ?></small>
                        <span class="segment-count <?= $counts['free'] > 0 ? 'ok' : '' ?>">
                            <?= $counts['free'] > 0 ? $counts['free'] . ' unit kosong' : 'semua terisi' ?>
                        </span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="form-section">
        <h3 class="form-section-title">5. Pilih Unit VIP</h3>
        <p class="form-section-note">
            Harga mengikuti jenis pemesanan dan sesi terpilih (<strong><?= e($selectedSession['name']) ?></strong>).
            Klik salah satu unit, atau klik <em>Pilih</em> di tabel jadwal bawah.
        </p>
        <p class="picker-hint" id="picker-hint" role="status" aria-live="polite"></p>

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
                                        <span class="unit-picked" aria-hidden="true">Pilihan Anda</span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
