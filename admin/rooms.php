<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/admin.php';

$admin = require_admin();
$pageTitle = 'Pengaturan VIP Room';

function room_price_inputs(array $sessions, array $prices, string $prefix): string
{
    $html = '';
    foreach ($sessions as $session) {
        $sessionId = (int) $session['id'];
        $value = $prices[$sessionId] ?? null;
        $html .= '<div class="field"><label for="' . e($prefix . $sessionId) . '">Harga Sesi ' . e($session['name']) . '</label>'
            . '<input id="' . e($prefix . $sessionId) . '" name="price[' . $sessionId . ']" type="number" min="0" max="100000000" step="1000" value="'
            . e($value !== null ? (string) $value : '') . '" placeholder="Kosongkan jika tidak disewakan"></div>';
    }

    return $html;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();

    if (!verify_csrf()) {
        flash('error', 'Sesi form sudah kedaluwarsa.');
        redirect('admin/rooms.php');
    }

    $capacity = input_string('capacity', 3);

    $sessionPrices = [];
    foreach (($_POST['price'] ?? []) as $sessionId => $price) {
        $sessionId = (int) $sessionId;
        $price = trim((string) $price);
        $sessionPrices[$sessionId] = $price === '' ? null : (int) $price;
    }

    try {
        admin_save_room(
            (int) input_string('room_id', 10),
            input_string('name', 50),
            $capacity !== '' ? (int) $capacity : null,
            input_string('image', 255),
            input_string('image_2', 255),
            $sessionPrices,
            isset($_POST['active'])
        );
        flash('success', 'Data VIP Room berhasil disimpan.');
    } catch (AdminDataException $exception) {
        flash('error', $exception->getMessage());
    } catch (PDOException $exception) {
        error_log((string) $exception);
        flash('error', 'Nama room mungkin sudah digunakan.');
    }

    redirect('admin/rooms.php');
}

$rooms = admin_rooms();
$sessions = admin_sessions();
$priceMap = [];
foreach ($rooms as $room) {
    $priceMap[(int) $room['id']] = admin_room_prices((int) $room['id']);
}

require __DIR__ . '/../app/views/admin_header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow">Konfigurasi</span>
        <h1>Pengaturan VIP Room</h1>
        <p>Atur nama, kapasitas, foto, harga sewa per sesi, dan status aktif setiap room.</p>
    </div>
</div>

<section class="card card-pad section">
    <div class="section-title"><div><h2>Tambah VIP Room</h2><p>Kapasitas, foto, dan harga boleh dikosongkan sampai informasi tersedia.</p></div></div>
    <form method="post" action="<?= e(url('admin/rooms.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="room_id" value="0">
        <div class="form-grid">
            <div class="field">
                <label for="new_name">Nama Room</label>
                <input id="new_name" name="name" maxlength="50" placeholder="VIP Room 5" required>
            </div>
            <div class="field">
                <label for="new_capacity">Kapasitas Orang</label>
                <input id="new_capacity" name="capacity" type="number" min="1" max="500" placeholder="Belum diatur">
            </div>
            <div class="field">
                <label for="new_image">Foto Utama</label>
                <input id="new_image" name="image" maxlength="255" placeholder="assets/images/rooms/vip-1-1.jpg">
                <small class="field-hint">Path relatif ke folder project, misalnya assets/images/rooms/...</small>
            </div>
            <div class="field">
                <label for="new_image_2">Foto Kedua</label>
                <input id="new_image_2" name="image_2" maxlength="255" placeholder="assets/images/rooms/vip-1-2.jpg">
            </div>
            <?= room_price_inputs($sessions, [], 'new_price_') ?>
            <div class="field full">
                <label style="display: flex; align-items: center; gap: 8px"><input type="checkbox" name="active" checked style="width: 18px; min-height: 18px"> Room aktif dan bisa dipilih customer</label>
            </div>
        </div>
        <button class="button button-primary" type="submit" style="margin-top: 18px">Tambah Room</button>
    </form>
</section>

<section class="card card-pad section">
    <div class="section-title"><div><h2>Daftar VIP Room</h2><p>Room nonaktif tidak ditampilkan pada halaman booking.</p></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Nama</th><th>Kapasitas</th><th>Foto</th><th>Harga / Sesi</th><th>Status</th><th>Pengaturan</th></tr></thead>
            <tbody>
                <?php foreach ($rooms as $room): ?>
                    <?php $roomId = (int) $room['id']; ?>
                    <tr>
                        <td><strong><?= e($room['name']) ?></strong></td>
                        <td><?= $room['capacity'] !== null ? (int) $room['capacity'] . ' orang' : 'Belum diatur' ?></td>
                        <td>
                            <?php if (!empty($room['image'])): ?>
                                <img src="<?= e(asset((string) $room['image'])) ?>" alt="<?= e($room['name']) ?>" style="width: 84px; height: 54px; object-fit: cover; border-radius: 8px">
                            <?php else: ?>
                                <span class="badge badge-muted">Tanpa foto</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php foreach ($sessions as $session): ?>
                                <?php $price = $priceMap[$roomId][(int) $session['id']] ?? null; ?>
                                <div style="font-size: 12px">
                                    <?= e($session['name']) ?>:
                                    <?= $price !== null ? e(format_rupiah($price)) : '-' ?>
                                </div>
                            <?php endforeach; ?>
                        </td>
                        <td><span class="badge badge-<?= (int) $room['active'] === 1 ? 'success' : 'muted' ?>"><?= (int) $room['active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                        <td>
                            <details>
                                <summary style="cursor: pointer; color: var(--primary-dark); font-weight: 700">Edit</summary>
                                <form method="post" action="<?= e(url('admin/rooms.php')) ?>" style="margin-top: 12px; min-width: 300px">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="room_id" value="<?= $roomId ?>">
                                    <div class="field"><label>Nama Room</label><input name="name" value="<?= e($room['name']) ?>" maxlength="50" required></div>
                                    <div class="field" style="margin-top: 9px"><label>Kapasitas</label><input name="capacity" type="number" min="1" max="500" value="<?= $room['capacity'] !== null ? (int) $room['capacity'] : '' ?>"></div>
                                    <div class="field" style="margin-top: 9px"><label>Foto Utama</label><input name="image" maxlength="255" value="<?= e((string) ($room['image'] ?? '')) ?>" placeholder="assets/images/rooms/..."></div>
                                    <div class="field" style="margin-top: 9px"><label>Foto Kedua</label><input name="image_2" maxlength="255" value="<?= e((string) ($room['image_2'] ?? '')) ?>" placeholder="assets/images/rooms/..."></div>
                                    <div style="margin-top: 9px; display: grid; gap: 9px">
                                        <?= room_price_inputs($sessions, $priceMap[$roomId], 'price_' . $roomId . '_') ?>
                                    </div>
                                    <label style="display: flex; align-items: center; gap: 8px; margin-top: 9px; font-size: 13px"><input type="checkbox" name="active" style="width: 18px; min-height: 18px" <?= (int) $room['active'] === 1 ? 'checked' : '' ?>> Aktif</label>
                                    <button class="button button-small button-primary" type="submit" style="margin-top: 12px">Simpan</button>
                                </form>
                            </details>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../app/views/admin_footer.php'; ?>
