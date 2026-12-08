<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Kelola admin hanya boleh dijalankan dari command line.\n");
}

require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/env.php';
require_once __DIR__ . '/../app/database.php';
require_once __DIR__ . '/../app/admin.php';

kantinits_load_env(__DIR__ . '/../.env');

function cli_admin_usage(): void
{
    echo <<<TEXT
    Penggunaan:
      php database/admin-account.php list
      php database/admin-account.php create <username> <password> [nama]
      php database/admin-account.php passwd <username> <password-baru>

    Catatan: username dan password boleh dibaca dari .env (ADMIN_USERNAME / ADMIN_PASSWORD).

    TEXT;
}

$command = $argv[1] ?? 'list';
$username = $argv[2] ?? (getenv('ADMIN_USERNAME') ?: '');
$password = $argv[3] ?? (getenv('ADMIN_PASSWORD') ?: '');
$name = $argv[4] ?? ($username !== '' ? $username : 'Admin Kantin');

try {
    if ($command === 'list') {
        $accounts = admin_accounts();

        if ($accounts === []) {
            echo "Belum ada akun admin. Jalankan: php database/setup.php\n";
            exit(0);
        }

        foreach ($accounts as $account) {
            printf(
                "%-4s %-25s %-25s %s\n",
                $account['id'],
                $account['username'],
                $account['name'] !== '' ? $account['name'] : '-',
                $account['created_at']
            );
        }

        exit(0);
    }

    if ($command === 'create') {
        admin_create_account($username, $password, $name);
        echo "Akun admin '{$username}' berhasil dibuat.\n";
        exit(0);
    }

    if ($command === 'passwd') {
        $statement = db()->prepare('SELECT id, name FROM admins WHERE username = ? LIMIT 1');
        $statement->execute([$username]);
        $account = $statement->fetch();

        if ($account === false) {
            fwrite(STDERR, "Username '{$username}' tidak ditemukan.\n");
            exit(1);
        }

        admin_update_account((int) $account['id'], (string) ($account['name'] !== '' ? $account['name'] : $username), $password);
        echo "Password untuk '{$username}' berhasil diganti.\n";
        exit(0);
    }

    fwrite(STDERR, "Perintah tidak dikenal: {$command}\n\n");
    cli_admin_usage();
    exit(1);
} catch (AdminDataException $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}
