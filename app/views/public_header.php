<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#10243e">
    <title><?= e($pageTitle ?? config('app.name')) ?> | <?= e(config('app.name')) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>">
            <span class="brand-mark">K</span>
            <span>
                <span class="brand-title"><?= e(config('app.name')) ?></span>
                <span class="brand-subtitle">Reservasi VIP Room & Pemesanan Menu</span>
            </span>
        </a>
        <nav class="main-nav" aria-label="Navigasi utama">
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>" href="<?= e(url('index.php')) ?>">Booking VIP</a>
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'check-booking.php' ? 'active' : '' ?>" href="<?= e(url('check-booking.php')) ?>">Cek Booking</a>
            <a class="nav-link" href="<?= e(url('admin/login.php')) ?>">Admin</a>
        </nav>
    </div>
</header>
<main>
    <div class="container">
        <?php require __DIR__ . '/flash.php'; ?>
