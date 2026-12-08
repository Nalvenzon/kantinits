<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#10243e">
    <title><?= e($pageTitle ?? 'Admin') ?> | <?= e(config('app.name')) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('admin/dashboard.php')) ?>">
            <span class="brand-mark">K</span>
            <span>
                <span class="brand-title"><?= e(config('app.name')) ?></span>
                <span class="brand-subtitle">Panel Pengelola Kantin</span>
            </span>
        </a>
        <nav class="admin-nav" aria-label="Navigasi admin">
            <span class="nav-link"><?= e($admin['name'] ?? 'Admin') ?></span>
            <a class="nav-link" href="<?= e(url('index.php')) ?>">Lihat Kiosk</a>
            <form class="inline-form" method="post" action="<?= e(url('admin/logout.php')) ?>">
                <?= csrf_field() ?>
                <button class="button button-small button-secondary" type="submit">Keluar</button>
            </form>
        </nav>
    </div>
</header>
<main>
    <div class="container">
        <?php require __DIR__ . '/flash.php'; ?>
        <nav class="admin-switch" aria-label="Menu admin">
            <a class="<?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>" href="<?= e(url('admin/dashboard.php')) ?>">Dashboard</a>
            <a class="<?= in_array(basename($_SERVER['PHP_SELF']), ['bookings.php', 'booking-detail.php'], true) ? 'active' : '' ?>" href="<?= e(url('admin/bookings.php')) ?>">Booking VIP</a>
            <a class="<?= basename($_SERVER['PHP_SELF']) === 'rooms.php' ? 'active' : '' ?>" href="<?= e(url('admin/rooms.php')) ?>">VIP Room</a>
            <a class="<?= basename($_SERVER['PHP_SELF']) === 'sessions.php' ? 'active' : '' ?>" href="<?= e(url('admin/sessions.php')) ?>">Sesi</a>
            <a class="<?= basename($_SERVER['PHP_SELF']) === 'menu.php' ? 'active' : '' ?>" href="<?= e(url('admin/menu.php')) ?>">Stand & Menu</a>
            <a class="<?= basename($_SERVER['PHP_SELF']) === 'kitchen.php' ? 'active' : '' ?>" href="<?= e(url('admin/kitchen.php')) ?>">Monitor Pesanan</a>
            <a class="<?= basename($_SERVER['PHP_SELF']) === 'accounts.php' ? 'active' : '' ?>" href="<?= e(url('admin/accounts.php')) ?>">Akun Admin</a>
        </nav>
