<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/booking.php';
require_once __DIR__ . '/app/order.php';

$pageTitle = 'Pesan Menu';
$bookingCode = isset($_GET['code']) && is_string($_GET['code']) ? trim($_GET['code']) : '';
$booking = $bookingCode !== '' ? booking_find_by_code($bookingCode) : null;

if ($booking === null) {
    http_response_code(404);
    exit('Booking tidak ditemukan.');
}

$canOrder = order_open_for($booking);
$confirmedAt = order_confirmation_for((int) $booking['id']);
$catalog = $canOrder ? menu_catalog((string) $booking['booking_date']) : [];

require __DIR__ . '/app/views/public_header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow">Pemesanan Menu</span>
        <h1>Pilih stand dan menu untuk VIP Room</h1>
        <p>Stand kantin yang tersedia untuk jadwal kamu. Pesanan diteruskan ke monitor dapur dan kasir.</p>
    </div>
    <span class="badge badge-<?= e(booking_status_class($booking['status'])) ?>"><?= e(booking_status_label($booking['status'])) ?></span>
</div>

<section class="card card-pad section">
    <div class="booking-summary" style="margin-bottom: 0">
        <div>
            <strong><?= e($booking['room_name']) ?> · <?= e($booking['session_name']) ?></strong>
            <span><?= e(format_date_id($booking['booking_date'])) ?> · <?= e($booking['customer_name']) ?> · Kode <?= e($booking['code']) ?></span>
        </div>
        <a class="button button-small button-secondary" href="<?= e(url('check-booking.php?code=' . urlencode($booking['code']))) ?>">Cek Status</a>
    </div>
</section>

<?php if (!$canOrder): ?>
    <section class="card card-pad section">
        <?php if ($confirmedAt !== null): ?>
            <div class="alert alert-success" style="margin-bottom: 18px">
                <strong>Menu sudah dikonfirmasi final</strong><br>
                Pesanan untuk booking <?= e($booking['code']) ?> kamu konfirmasi pada
                <?= e(date('d/m/Y H:i', strtotime($confirmedAt))) ?> WIB, jadi daftar menu dikunci dan tidak bisa
                ditambah atau diubah lagi. Kalau masih ada yang perlu diubah, hubungi admin lewat WhatsApp pada hari-H.
            </div>
            <?php require __DIR__ . '/app/views/wa-contact.php'; ?>
            <div style="text-align: center; margin-top: 18px">
                <a class="button button-secondary" href="<?= e(url('check-booking.php?code=' . urlencode($booking['code']))) ?>">Lihat Pesanan &amp; Status</a>
            </div>
        <?php elseif ($booking['booking_date'] < date('Y-m-d')): ?>
            <div class="empty-state">
                <strong>Tanggal booking sudah lewat</strong>
                Pemesanan menu tidak dapat dibuka untuk booking pada tanggal sebelumnya.
            </div>
        <?php else: ?>
            <div class="empty-state">
                <strong>Pemesanan menu tidak tersedia</strong>
                Status booking saat ini adalah <?= e(booking_status_label($booking['status'])) ?>.
            </div>
        <?php endif; ?>
        <?php if ($confirmedAt === null): ?>
            <div style="text-align: center">
                <a class="button button-secondary" href="<?= e(url('check-booking.php?code=' . urlencode($booking['code']))) ?>">Cek Status Booking</a>
            </div>
        <?php endif; ?>
    </section>
<?php elseif ($catalog === []): ?>
    <section class="card card-pad section">
        <div class="empty-state"><strong>Menu belum tersedia</strong>Belum ada stand atau menu aktif hari ini, silakan coba beberapa saat lagi.</div>
    </section>
<?php else: ?>
    <?php if ($booking['status'] === 'pending'): ?>
        <div class="alert alert-info" role="status">
            Booking <?= e($booking['code']) ?> masih menunggu persetujuan admin, tapi stand dan menu sudah bisa dipilih sekarang.
            Pesanan otomatis masuk ke monitor dapur begitu booking disetujui.
        </div>
    <?php endif; ?>

    <div class="menu-layout section">
        <section class="menu-content">
            <div class="menu-toolbar card card-pad">
                <div class="field" style="margin: 0">
                    <label for="stand-filter">Stand</label>
                    <select id="stand-filter">
                        <option value="all">Semua Stand (<?= count($catalog) ?>)</option>
                        <?php foreach ($catalog as $stand): ?>
                            <option value="<?= (int) $stand['id'] ?>">
                                <?= e($stand['name']) ?> — <?= e($stand['category']) ?> (<?= count($stand['items']) ?> menu)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <p id="stand-summary" class="menu-toolbar-note"></p>
                <p class="menu-toolbar-note">Jumlah pesanan boleh melebihi sisa stok. Sisanya otomatis diganti menu lain atau kami carikan oleh dapur.</p>
                <p class="menu-toolbar-note">Setelah memesan, tekan <strong>Konfirmasi Pesanan</strong> di halaman struk supaya menunya final dan dapur tidak salah siapkan.</p>
            </div>

            <div class="menu-list">
                <?php foreach ($catalog as $stand): ?>
                    <?php foreach ($stand['items'] as $item): ?>
                        <?php $remaining = $item['remaining']; ?>
                        <article class="menu-card" data-item-stand="<?= (int) $stand['id'] ?>">
                            <small style="color: var(--primary-dark); font-weight: 800; margin-bottom: 5px"><?= e($stand['name']) ?></small>
                            <h3><?= e($item['name']) ?></h3>
                            <p><?= e($item['description'] ?: 'Menu pilihan kantin') ?></p>
                            <?php if ((int) $item['sold_out'] !== 1 && $remaining !== null): ?>
                                <small class="menu-stock <?= $remaining <= 5 ? 'is-low' : '' ?>">
                                    <?= $remaining > 0 ? 'Sisa ' . (int) $remaining . ' porsi untuk tanggal ini' : 'Stok tanggal ini sudah habis' ?>
                                </small>
                            <?php endif; ?>
                            <div class="menu-card-footer">
                                <span class="menu-price"><?= e(format_rupiah((int) $item['price'])) ?></span>
                                <?php if ((int) $item['sold_out'] === 1): ?>
                                    <span class="badge badge-danger">Terjual Habis</span>
                                <?php elseif (!$item['is_orderable']): ?>
                                    <span class="badge badge-muted">Stok Habis</span>
                                <?php else: ?>
                                    <button
                                        class="button button-small button-primary"
                                        type="button"
                                        data-menu-item="<?= (int) $item['id'] ?>"
                                        data-name="<?= e($item['name']) ?>"
                                        data-price="<?= (int) $item['price'] ?>"
                                        data-stand="<?= (int) $stand['id'] ?>"
                                        data-remaining="<?= $remaining === null ? '' : (int) $remaining ?>"
                                    >+ Pesan</button>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </div>
        </section>

        <aside class="card card-pad cart-card">
            <div class="section-title"><div><h2>Keranjang</h2><p>Pesanan untuk <?= e($booking['room_name']) ?></p></div></div>
            <div id="cart-empty" class="empty-state" style="padding: 24px 10px">
                <strong>Keranjang masih kosong</strong>
                Pilih menu untuk menambahkan pesanan.
            </div>
            <div id="cart-list" class="cart-list"></div>

            <form id="order-form" method="post" action="<?= e(url('process-order.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="booking_code" value="<?= e($booking['code']) ?>">
                <input type="hidden" name="items_json" id="items_json" value="[]">
                <input type="hidden" name="substitutes_json" id="substitutes_json" value="{}">
                <div class="field">
                    <label for="order_notes">Catatan Pesanan <span style="font-weight: 400; color: var(--muted)">(opsional)</span></label>
                    <textarea id="order_notes" name="notes" maxlength="500" placeholder="Contoh: tanpa sambal, level pedas"></textarea>
                </div>
                <div class="cart-total"><span>Total</span><strong id="cart-total">Rp 0</strong></div>
                <button class="button button-primary" id="submit-order" type="submit" style="width: 100%" disabled>Pilih Menu Dulu</button>
            </form>
        </aside>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/app/views/public_footer.php'; ?>
