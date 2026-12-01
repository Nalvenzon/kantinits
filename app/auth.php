<?php

declare(strict_types=1);

function current_admin(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }

    static $admin = null;
    static $loadedId = null;

    if ($admin === null || $loadedId !== (int) $_SESSION['admin_id']) {
        $statement = db()->prepare('SELECT id, username, name FROM admins WHERE id = ? LIMIT 1');
        $statement->execute([(int) $_SESSION['admin_id']]);
        $admin = $statement->fetch() ?: null;
        $loadedId = (int) $_SESSION['admin_id'];
    }

    return $admin;
}

function require_admin(): array
{
    $admin = current_admin();

    if ($admin === null) {
        flash('info', 'Silakan masuk sebagai admin terlebih dahulu.');
        redirect('admin/login.php');
    }

    return $admin;
}

function login_is_locked(): bool
{
    $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'locked_until' => 0];

    return $attempts['locked_until'] > time();
}

function attempt_admin_login(string $username, string $password): bool
{
    if (login_is_locked()) {
        return false;
    }

    $statement = db()->prepare('SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1');
    $statement->execute([$username]);
    $admin = $statement->fetch();

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'locked_until' => 0];
        $attempts['count']++;
        $attempts['locked_until'] = $attempts['count'] >= 5 ? time() + 300 : 0;
        $_SESSION['login_attempts'] = $attempts;

        return false;
    }

    session_regenerate_id(true);
    unset($_SESSION['login_attempts']);
    $_SESSION['admin_id'] = (int) $admin['id'];

    return true;
}

function logout_admin(): void
{
    unset($_SESSION['admin_id']);
    session_regenerate_id(true);
}
