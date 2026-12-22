<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/admin.php';

$admin = require_admin();
$pageTitle = 'Akun Admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();

    if (!verify_csrf()) {
        flash('error', 'Sesi form sudah kedaluwarsa.');
        redirect('admin/accounts.php');
    }

    $action = input_string('action', 20);

    try {
        if ($action === 'create') {
            $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
            $passwordConfirm = isset($_POST['password_confirm']) && is_string($_POST['password_confirm']) ? $_POST['password_confirm'] : '';

            if ($password !== $passwordConfirm) {
                throw new AdminDataException('Password dan ulangi password tidak sama.');
            }

            admin_create_account(
                input_string('username', 50),
                $password,
                input_string('name', 100)
            );
            flash('success', 'Akun admin berhasil dibuat. Password disimpan sebagai hash, jadi login langsung bisa.');
        } elseif ($action === 'update') {
            admin_update_account(
                (int) input_string('admin_id', 10),
                input_string('name', 100),
                isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : ''
            );
            flash('success', 'Akun admin berhasil diperbarui.');
        } elseif ($action === 'delete') {
            admin_delete_account((int) input_string('admin_id', 10), (int) $admin['id']);
            flash('success', 'Akun admin berhasil dihapus.');
        } else {
            flash('error', 'Aksi tidak dikenal.');
        }
    } catch (AdminDataException $exception) {
        flash('error', $exception->getMessage());
    } catch (PDOException $exception) {
        error_log((string) $exception);
        flash('error', 'Username mungkin sudah digunakan.');
    }

    redirect('admin/accounts.php');
}

$accounts = admin_accounts();

require __DIR__ . '/../app/views/admin_header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow">Konfigurasi</span>
        <h1>Akun Admin</h1>
        <p>Buat akun pengelola baru lewat halaman ini, bukan lewat tabel database, supaya password langsung ter-hash.</p>
    </div>
</div>

<section class="card card-pad section">
    <div class="section-title">
        <div>
            <h2>Tambah Admin</h2>
            <p>Password minimal 8 karakter dan disimpan memakai <code>password_hash()</code>.</p>
        </div>
    </div>
    <form method="post" action="<?= e(url('admin/accounts.php')) ?>" data-admin-create-form>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
            <div class="field"><label for="new_username">Username</label><input id="new_username" name="username" maxlength="50" placeholder="contoh: staff_kantin" required autocomplete="off"></div>
            <div class="field"><label for="new_name">Nama Tampilan</label><input id="new_name" name="name" maxlength="100" placeholder="Nama lengkap / jabatan" required></div>
            <div class="field"><label for="new_password">Password</label><input id="new_password" name="password" type="password" minlength="8" maxlength="255" required autocomplete="new-password"></div>
            <div class="field"><label for="new_password_confirm">Ulangi Password</label><input id="new_password_confirm" name="password_confirm" type="password" minlength="8" maxlength="255" required autocomplete="new-password"></div>
        </div>
        <button class="button button-primary" type="submit" style="margin-top: 18px">Buat Akun Admin</button>
    </form>
</section>

<section class="card card-pad section">
    <div class="section-title">
        <div>
            <h2>Daftar Akun (<?= count($accounts) ?>)</h2>
            <p>Kosongkan kolom password kalau hanya ingin mengganti nama.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Username</th><th>Nama</th><th>Dibuat</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($accounts as $account): ?>
                    <tr>
                        <td><strong><?= e($account['username']) ?></strong><?= (int) $account['id'] === (int) $admin['id'] ? ' <span class="badge badge-info">Anda</span>' : '' ?></td>
                        <td><?= e($account['name'] !== '' ? $account['name'] : '-') ?></td>
                        <td><?= e(date('d/m/Y H:i', strtotime((string) $account['created_at']))) ?></td>
                        <td>
                            <details>
                                <summary style="cursor: pointer; color: var(--primary-dark); font-weight: 700">Edit</summary>
                                <form method="post" action="<?= e(url('admin/accounts.php')) ?>" style="margin-top: 12px; min-width: 300px">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="admin_id" value="<?= (int) $account['id'] ?>">
                                    <div class="field"><label>Nama</label><input name="name" value="<?= e($account['name']) ?>" maxlength="100" required></div>
                                    <div class="field" style="margin-top: 9px"><label>Password Baru</label><input name="password" type="password" minlength="8" maxlength="255" placeholder="Kosongkan jika tidak diganti" autocomplete="new-password"></div>
                                    <button class="button button-small button-primary" type="submit" style="margin-top: 12px">Simpan</button>
                                </form>
                            </details>
                            <?php if ((int) $account['id'] !== (int) $admin['id']): ?>
                                <form method="post" action="<?= e(url('admin/accounts.php')) ?>" style="margin-top: 8px" onsubmit="return confirm('Hapus akun <?= e($account['username']) ?>?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="admin_id" value="<?= (int) $account['id'] ?>">
                                    <button class="button button-small button-secondary" type="submit">Hapus</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../app/views/admin_footer.php'; ?>
