<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/admin.php';

$admin = require_admin();
$pageTitle = 'Pengaturan Sesi';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();

    if (!verify_csrf()) {
        flash('error', 'Sesi form sudah kedaluwarsa.');
        redirect('admin/sessions.php');
    }

    try {
        admin_save_session(
            (int) input_string('session_id', 10),
            input_string('name', 50),
            input_string('start_time', 5),
            input_string('end_time', 5),
            (int) input_string('sort_order', 3),
            isset($_POST['active'])
        );
        flash('success', 'Data sesi berhasil disimpan.');
    } catch (AdminDataException $exception) {
        flash('error', $exception->getMessage());
    } catch (PDOException $exception) {
        error_log((string) $exception);
        flash('error', 'Nama sesi mungkin sudah digunakan.');
    }

    redirect('admin/sessions.php');
}

$sessions = admin_sessions();

require __DIR__ . '/../app/views/admin_header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow">Konfigurasi</span>
        <h1>Pengaturan Sesi</h1>
        <p>Atur sesi Pagi, Siang, dan Sore beserta jam pelaksanaannya.</p>
    </div>
</div>

<section class="card card-pad section">
    <div class="section-title"><div><h2>Tambah Sesi</h2><p>Jam boleh dikosongkan jika belum ditentukan.</p></div></div>
    <form method="post" action="<?= e(url('admin/sessions.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="session_id" value="0">
        <div class="form-grid">
            <div class="field"><label for="new_name">Nama Sesi</label><input id="new_name" name="name" maxlength="50" placeholder="Malam" required></div>
            <div class="field"><label for="new_sort">Urutan</label><input id="new_sort" name="sort_order" type="number" min="0" max="999" value="4" required></div>
            <div class="field"><label for="new_start">Jam Mulai</label><input id="new_start" name="start_time" type="time"></div>
            <div class="field"><label for="new_end">Jam Selesai</label><input id="new_end" name="end_time" type="time"></div>
            <div class="field full"><label style="display: flex; align-items: center; gap: 8px"><input type="checkbox" name="active" checked style="width: 18px; min-height: 18px"> Sesi aktif</label></div>
        </div>
        <button class="button button-primary" type="submit" style="margin-top: 18px">Tambah Sesi</button>
    </form>
</section>

<section class="card card-pad section">
    <div class="section-title"><div><h2>Daftar Sesi</h2><p>Urutan menentukan tampilan sesi pada kiosk.</p></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Nama</th><th>Jam</th><th>Urutan</th><th>Status</th><th>Pengaturan</th></tr></thead>
            <tbody>
                <?php foreach ($sessions as $session): ?>
                    <tr>
                        <td><strong><?= e($session['name']) ?></strong></td>
                        <td><?= $session['start_time'] !== null ? e(substr((string) $session['start_time'], 0, 5)) . ' - ' . e(substr((string) $session['end_time'], 0, 5)) : 'Belum diatur' ?></td>
                        <td><?= (int) $session['sort_order'] ?></td>
                        <td><span class="badge badge-<?= (int) $session['active'] === 1 ? 'success' : 'muted' ?>"><?= (int) $session['active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                        <td>
                            <details>
                                <summary style="cursor: pointer; color: var(--primary-dark); font-weight: 700">Edit</summary>
                                <form method="post" action="<?= e(url('admin/sessions.php')) ?>" style="margin-top: 12px; min-width: 300px">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="session_id" value="<?= (int) $session['id'] ?>">
                                    <div class="field"><label>Nama Sesi</label><input name="name" value="<?= e($session['name']) ?>" maxlength="50" required></div>
                                    <div class="form-grid" style="margin-top: 9px">
                                        <div class="field"><label>Jam Mulai</label><input name="start_time" type="time" value="<?= $session['start_time'] !== null ? e(substr((string) $session['start_time'], 0, 5)) : '' ?>"></div>
                                        <div class="field"><label>Jam Selesai</label><input name="end_time" type="time" value="<?= $session['end_time'] !== null ? e(substr((string) $session['end_time'], 0, 5)) : '' ?>"></div>
                                    </div>
                                    <div class="field" style="margin-top: 9px"><label>Urutan</label><input name="sort_order" type="number" min="0" max="999" value="<?= (int) $session['sort_order'] ?>" required></div>
                                    <label style="display: flex; align-items: center; gap: 8px; margin-top: 9px; font-size: 13px"><input type="checkbox" name="active" style="width: 18px; min-height: 18px" <?= (int) $session['active'] === 1 ? 'checked' : '' ?>> Aktif</label>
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
