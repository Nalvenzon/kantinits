<?php

/**
 * Blok "Pilih Unit VIP" (langkah 6 form booking), dipisah dari booking-picker.php supaya
 * tabel jadwal (#jadwal) bisa duduk di antara pemilih sesi dan daftar unit.
 * Dibungkus #units-block supaya ikut diganti lewat index.php?partial=schedule tanpa reload.
 *
 * Variabel dari index.php (global scope): $groups, $selectedSession, $sessionId.
 */
?>
<div class="units-block" id="units-block">
    <div class="form-section">
        <h3 class="form-section-title">6. Pilih Unit VIP <span class="required-mark" aria-hidden="true">*</span></h3>
        <p class="form-section-note">
            Harga mengikuti jenis pemesanan dan sesi terpilih (<strong><?= e($selectedSession['name']) ?></strong>).
            Klik salah satu unit di bawah, atau klik langsung di sel jadwal pada langkah 5 — halaman tidak melompat.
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
