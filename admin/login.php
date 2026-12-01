<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

if (current_admin() !== null) {
    redirect('admin/dashboard.php');
}

$error = '';
$locked = login_is_locked();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sesi form sudah kedaluwarsa. Silakan coba lagi.';
    } elseif (login_is_locked()) {
        $error = 'Terlalu banyak percobaan masuk. Coba lagi dalam 5 menit.';
    } else {
        $username = input_string('username', 50);
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

        if ($username === '' || $password === '' || !attempt_admin_login($username, $password)) {
            $error = login_is_locked()
                ? 'Terlalu banyak percobaan masuk. Coba lagi dalam 5 menit.'
                : 'Username atau password salah.';
        } else {
            flash('success', 'Selamat datang, ' . current_admin()['name'] . '.');
            redirect('admin/dashboard.php');
        }
    }
}

$pageTitle = 'Login Admin';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#10243e">
    <title>Login Admin | <?= e(config('app.name')) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<div class="login-wrap">
    <section class="login-card">
        <span class="eyebrow">Panel Pengelola</span>
        <h1>Masuk sebagai Admin</h1>
        <p>Kelola booking VIP Room, stand, menu, dan pesanan kantin.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('admin/login.php')) ?>">
            <?= csrf_field() ?>
            <div class="field">
                <label for="username">Username</label>
                <input id="username" name="username" value="<?= e(input_string('username', 50)) ?>" maxlength="50" autocomplete="username" required autofocus <?= $locked ? 'disabled' : '' ?>>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" maxlength="255" autocomplete="current-password" required <?= $locked ? 'disabled' : '' ?>>
            </div>
            <button class="button button-primary" type="submit" <?= $locked ? 'disabled' : '' ?>>Masuk</button>
        </form>
        <a class="login-back" href="<?= e(url('index.php')) ?>">Kembali ke halaman booking</a>
    </section>
</div>
</body>
</html>
