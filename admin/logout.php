<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

require_post();

if (!verify_csrf()) {
    flash('error', 'Sesi form sudah kedaluwarsa.');
    redirect('admin/dashboard.php');
}

logout_admin();
flash('success', 'Kamu sudah keluar dari panel admin.');
redirect('admin/login.php');
