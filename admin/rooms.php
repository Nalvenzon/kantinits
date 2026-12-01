<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/admin.php';

$admin = require_admin();
$pageTitle = 'Pengaturan VIP Room';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();

    if (!verify_csrf()) {
        flash('error', 'Sesi form sudah kedaluwarsa.');
        redirect('admin/rooms.php');
    }

    $capacity = input_string('capacity', 3);

    try {
        admin_save_room(
            (int) input_string('room_id', 10),
            input_string('name', 50),
            $capacity !== '' ? (int) $capacity : null,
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

require __DIR__ . '/../app/views/admin_header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow">Konfigurasi</span>
        <h1>Pengaturan VIP Room</h1>
        <p>Atur nama, kapasitas, dan status aktif setiap room.</p>
    </div>
</div>

<section class="card card-pad section">
    <div class="section-title"><div><h2>Tambah VIP Room</h2><p>Kapasitas boleh dikosongkan sampai informasi tersedia.</p></div></div>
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
            <div class="field full">
                <label style="display: flex; align-items: center; gap: 8px"><input type="checkbox" name="active" checked style="width: 18px; min-height: 18px"> Room aktif dan bisa dipilih customer</label>
            </div>
        </div>
        <button class="button button-primary" type="submit" style="margin-top: 18px">Tambah Room</button>
    </form>
</section>

<section class="card card-pad section">
    <div class="section-title"><div><h2>Daftar VIP Room</h2><p>Room nonaktif tidak ditampilkan pada kiosk.</p></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Nama</th><th>Kapasitas</th><th>Status</th><th>Pengaturan</th></tr></thead>
            <tbody>
                <?php foreach ($rooms as $room): ?>
                    <tr>
                        <td><strong><?= e($room['name']) ?></strong></td>
                        <td><?= $room['capacity'] !== null ? (int) $room['capacity'] . ' orang' : 'Belum diatur' ?></td>
                        <td><span class="badge badge-<?= (int) $room['active'] === 1 ? 'success' : 'muted' ?>"><?= (int) $room['active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                        <td>
                            <details>
                                <summary style="cursor: pointer; color: var(--orange-dark); font-weight: 700">Edit</summary>
                                <form method="post" action="<?= e(url('admin/rooms.php')) ?>" style="margin-top: 12px; min-width: 280px">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>">
                                    <div class="field"><label>Nama Room</label><input name="name" value="<?= e($room['name']) ?>" maxlength="50" required></div>
                                    <div class="field" style="margin-top: 9px"><label>Kapasitas</label><input name="capacity" type="number" min="1" max="500" value="<?= $room['capacity'] !== null ? (int) $room['capacity'] : '' ?>"></div>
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
