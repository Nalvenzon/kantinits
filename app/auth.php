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

function attempt_admin_login(string $username, string $password): bool
{
    $username = trim($username);
    $admin = null;

    if ($username !== '' && $password !== '') {
        $statement = db()->prepare('SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1');
        $statement->execute([$username]);
        $admin = $statement->fetch();
    }

    if (!$admin || !admin_password_matches($password, (string) $admin['password_hash'])) {
        return false;
    }

    if (password_needs_rehash((string) $admin['password_hash'], PASSWORD_DEFAULT)) {
        $statement = db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
        $statement->execute([password_hash($password, PASSWORD_DEFAULT), (int) $admin['id']]);
    }

    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $admin['id'];

    return true;
}

function admin_password_matches(string $password, string $stored): bool
{
    if ($password === '' || $stored === '') {
        return false;
    }

    if (password_verify($password, $stored)) {
        return true;
    }

    // Password yang belum di-hash (misalnya diisi manual lewat database) ikut diterima
    // sekali, lalu langsung diganti dengan hash bcrypt di attempt_admin_login().
    return hash_equals($stored, $password);
}

function logout_admin(): void
{
    unset($_SESSION['admin_id']);
    session_regenerate_id(true);
}
