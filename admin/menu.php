<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/admin.php';

$admin = require_admin();
$pageTitle = 'Stand & Menu';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();

    if (!verify_csrf()) {
        flash('error', 'Sesi form sudah kedaluwarsa.');
        redirect('admin/menu.php');
    }

    $type = input_string('type', 10);

    try {
        if ($type === 'stand') {
            admin_save_stand(
                (int) input_string('stand_id', 10),
                input_string('name', 100),
                input_string('category', 50),
                isset($_POST['active'])
            );
            flash('success', 'Data stand berhasil disimpan.');
        } elseif ($type === 'item') {
            $stockInput = input_string('stock', 5);
            if ($stockInput !== '' && !ctype_digit($stockInput)) {
                throw new AdminDataException('Stok menu harus berupa angka, atau dikosongkan jika tidak dibatasi.');
            }

            admin_save_menu_item(
                (int) input_string('item_id', 10),
                (int) input_string('stand_id', 10),
                input_string('name', 120),
                input_string('description', 255),
                (int) input_string('price', 9),
                $stockInput === '' ? null : (int) $stockInput,
                isset($_POST['active']),
                isset($_POST['sold_out'])
            );
            flash('success', 'Data menu berhasil disimpan.');
        } else {
            throw new AdminDataException('Jenis data tidak valid.');
        }
    } catch (AdminDataException $exception) {
        flash('error', $exception->getMessage());
    } catch (PDOException $exception) {
        error_log((string) $exception);
        flash('error', 'Data tidak dapat disimpan. Nama stand atau menu mungkin sudah digunakan.');
    }

    redirect('admin/menu.php');
}

$stands = admin_stands();
$items = admin_menu_items();

require __DIR__ . '/../app/views/admin_header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow">Katalog</span>
        <h1>Stand & Menu</h1>
        <p>Kelola daftar stand, harga menu, stok harian, ketersediaan, dan status terjual habis.</p>
    </div>
</div>

<section class="card card-pad section">
    <div class="section-title"><div><h2>Tambah Stand</h2><p>Stand nonaktif tidak tampil di halaman pemesanan menu.</p></div></div>
    <form method="post" action="<?= e(url('admin/menu.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="stand">
        <input type="hidden" name="stand_id" value="0">
        <div class="form-grid">
            <div class="field"><label for="stand_name">Nama Stand</label><input id="stand_name" name="name" maxlength="100" placeholder="Nama stand kantin" required></div>
            <div class="field"><label for="stand_category">Kategori</label><input id="stand_category" name="category" maxlength="50" value="Makanan" required></div>
            <div class="field full"><label style="display: flex; align-items: center; gap: 8px"><input type="checkbox" name="active" checked style="width: 18px; min-height: 18px"> Stand aktif</label></div>
        </div>
        <button class="button button-primary" type="submit" style="margin-top: 18px">Tambah Stand</button>
    </form>
</section>

<section class="card card-pad section">
    <div class="section-title"><div><h2>Tambah Menu</h2><p>Harga dalam rupiah tanpa titik atau koma.</p></div></div>
    <?php if ($stands === []): ?>
        <div class="empty-state"><strong>Belum ada stand</strong>Tambahkan stand terlebih dahulu sebelum menambahkan menu.</div>
    <?php else: ?>
        <form method="post" action="<?= e(url('admin/menu.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="type" value="item">
            <input type="hidden" name="item_id" value="0">
            <div class="form-grid">
                <div class="field"><label for="item_stand">Stand</label><select id="item_stand" name="stand_id" required><?php foreach ($stands as $stand): ?><option value="<?= (int) $stand['id'] ?>"><?= e($stand['name']) ?></option><?php endforeach; ?></select></div>
                <div class="field"><label for="item_name">Nama Menu</label><input id="item_name" name="name" maxlength="120" required></div>
                <div class="field"><label for="item_price">Harga</label><input id="item_price" name="price" type="number" min="0" max="100000000" required></div>
                <div class="field">
                    <label for="item_stock">Stok</label>
                    <input id="item_stock" name="stock" type="number" min="0" max="9999" placeholder="Kosongkan = tidak dibatasi">
                </div>
                <div class="field"><label for="item_description">Deskripsi</label><input id="item_description" name="description" maxlength="255"></div>
                <div class="field full" style="display: flex; gap: 20px; flex-wrap: wrap">
                    <label style="display: flex; align-items: center; gap: 8px"><input type="checkbox" name="active" checked style="width: 18px; min-height: 18px"> Menu aktif</label>
                    <label style="display: flex; align-items: center; gap: 8px"><input type="checkbox" name="sold_out" style="width: 18px; min-height: 18px"> Terjual habis</label>
                </div>
            </div>
            <button class="button button-primary" type="submit" style="margin-top: 18px">Tambah Menu</button>
        </form>
    <?php endif; ?>
</section>

<section class="card card-pad section">
    <div class="section-title"><div><h2>Daftar Stand</h2><p>Klik Edit untuk mengubah data stand.</p></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Nama Stand</th><th>Kategori</th><th>Jumlah Menu</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($stands as $stand): ?>
                    <tr>
                        <td><strong><?= e($stand['name']) ?></strong></td>
                        <td><?= e($stand['category']) ?></td>
                        <td><?= (int) $stand['item_count'] ?></td>
                        <td><span class="badge badge-<?= (int) $stand['active'] === 1 ? 'success' : 'muted' ?>"><?= (int) $stand['active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                        <td>
                            <details>
                                <summary style="cursor: pointer; color: var(--primary-dark); font-weight: 700">Edit</summary>
                                <form method="post" action="<?= e(url('admin/menu.php')) ?>" style="margin-top: 12px; min-width: 280px">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="type" value="stand">
                                    <input type="hidden" name="stand_id" value="<?= (int) $stand['id'] ?>">
                                    <div class="field"><label>Nama Stand</label><input name="name" value="<?= e($stand['name']) ?>" maxlength="100" required></div>
                                    <div class="field" style="margin-top: 9px"><label>Kategori</label><input name="category" value="<?= e($stand['category']) ?>" maxlength="50" required></div>
                                    <label style="display: flex; align-items: center; gap: 8px; margin-top: 9px; font-size: 13px"><input type="checkbox" name="active" style="width: 18px; min-height: 18px" <?= (int) $stand['active'] === 1 ? 'checked' : '' ?>> Aktif</label>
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

<section class="card card-pad section">
    <div class="section-title"><div><h2>Daftar Menu</h2><p>Menu nonaktif atau terjual habis tidak bisa dipesan.</p></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Menu</th><th>Stand</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><strong><?= e($item['name']) ?></strong><br><small style="color: var(--muted)"><?= e($item['description'] ?: 'Tanpa deskripsi') ?></small></td>
                        <td><?= e($item['stand_name']) ?></td>
                        <td><?= e(format_rupiah((int) $item['price'])) ?></td>
                        <td><?= $item['stock'] === null ? '<span style="color: var(--muted)">Tidak dibatasi</span>' : e((int) $item['stock'] . ' porsi') ?></td>
                        <td>
                            <span class="badge badge-<?= (int) $item['sold_out'] === 1 ? 'danger' : ((int) $item['active'] === 1 ? 'success' : 'muted') ?>">
                                <?= (int) $item['sold_out'] === 1 ? 'Terjual Habis' : ((int) $item['active'] === 1 ? 'Tersedia' : 'Nonaktif') ?>
                            </span>
                        </td>
                        <td>
                            <details>
                                <summary style="cursor: pointer; color: var(--primary-dark); font-weight: 700">Edit</summary>
                                <form method="post" action="<?= e(url('admin/menu.php')) ?>" style="margin-top: 12px; min-width: 300px">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="type" value="item">
                                    <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                    <div class="field"><label>Stand</label><select name="stand_id"><?php foreach ($stands as $stand): ?><option value="<?= (int) $stand['id'] ?>" <?= (int) $stand['id'] === (int) $item['stand_id'] ? 'selected' : '' ?>><?= e($stand['name']) ?></option><?php endforeach; ?></select></div>
                                    <div class="field" style="margin-top: 9px"><label>Nama Menu</label><input name="name" value="<?= e($item['name']) ?>" maxlength="120" required></div>
                                    <div class="field" style="margin-top: 9px"><label>Harga</label><input name="price" type="number" min="0" max="100000000" value="<?= (int) $item['price'] ?>" required></div>
                                    <div class="field" style="margin-top: 9px">
                                        <label>Stok</label>
                                        <input name="stock" type="number" min="0" max="9999" value="<?= $item['stock'] === null ? '' : (int) $item['stock'] ?>" placeholder="Kosongkan = tidak dibatasi">
                                        <small style="color: var(--muted)">Sisa porsi untuk pemesanan harian. Pesanan yang melebihi stok akan diganti menu lain.</small>
                                    </div>
                                    <div class="field" style="margin-top: 9px"><label>Deskripsi</label><input name="description" value="<?= e($item['description'] ?? '') ?>" maxlength="255"></div>
                                    <div style="display: flex; gap: 16px; margin-top: 9px; flex-wrap: wrap">
                                        <label style="display: flex; align-items: center; gap: 7px; font-size: 13px"><input type="checkbox" name="active" style="width: 18px; min-height: 18px" <?= (int) $item['active'] === 1 ? 'checked' : '' ?>> Aktif</label>
                                        <label style="display: flex; align-items: center; gap: 7px; font-size: 13px"><input type="checkbox" name="sold_out" style="width: 18px; min-height: 18px" <?= (int) $item['sold_out'] === 1 ? 'checked' : '' ?>> Terjual habis</label>
                                    </div>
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
