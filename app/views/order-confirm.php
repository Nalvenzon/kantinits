<?php

/**
 * Blok Konfirmasi Pesanan: customer menandai menunya sudah final.
 * Setelah dikonfirmasi, pemesanan menu untuk booking itu dikunci (order_open_for = false)
 * dan perubahan berikutnya hanya lewat WhatsApp admin pada hari-H.
 *
 * Variabel: $order (baris orders dengan code), $confirmedAt (waktu konfirmasi level booking,
 *           boleh null), $confirmView ('order' | 'booking'),
 *           $confirmSize ('' tombol besar | 'button-small' untuk di dalam tabel).
 */
$confirmView = isset($confirmView) && $confirmView === 'booking' ? 'booking' : 'order';
$confirmSize = $confirmSize ?? '';
$confirmedAt = $confirmedAt ?? ($order['confirmed_at'] ?? null);
?>
<?php if ($confirmedAt !== null && $confirmedAt !== ''): ?>
    <div class="alert alert-success confirm-note">
        <strong>Pesanan dikonfirmasi final</strong>
        Dikonfirmasi customer pada <?= e(date('d/m/Y H:i', strtotime((string) $confirmedAt))) ?> WIB.
        Daftar menu sudah terkunci, tidak ada perubahan pesanan lagi — kalau mendesak, hubungi admin lewat WhatsApp pada hari-H.
    </div>
<?php else: ?>
    <form class="confirm-block" method="post" action="<?= e(url('process-confirm-order.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="code" value="<?= e($order['code']) ?>">
        <input type="hidden" name="view" value="<?= e($confirmView) ?>">
        <p class="confirm-note-text">
            Cek lagi jumlah dan nama menu di atas. Setelah ditekan, pesanan dianggap <strong>final</strong> dan
            menunya tidak bisa diubah lagi supaya dapur tidak bingung.
        </p>
        <button class="button button-primary <?= e($confirmSize) ?>" type="submit">Konfirmasi Pesanan</button>
    </form>
<?php endif; ?>
