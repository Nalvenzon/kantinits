<?php

declare(strict_types=1);

return [
    'app' => [
        'name' => getenv('APP_NAME') ?: 'Kantin Pusat ITS',
        'base_url' => rtrim((string) getenv('APP_URL'), '/'),
        'timezone' => getenv('APP_TIMEZONE') ?: 'Asia/Jakarta',
        'max_advance_days' => 60,
    ],
    'contact' => [
        // Nomor WhatsApp admin kantin, format 628... (kosong = tombol WA tidak ditampilkan).
        'whatsapp' => preg_replace('/\D/', '', (string) (getenv('ADMIN_WHATSAPP') ?: '')),
    ],
    'database' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('DB_PORT') ?: 3306),
        'name' => getenv('DB_NAME') ?: 'kantinits',
        'username' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASSWORD') ?: '',
        'charset' => 'utf8mb4',
    ],
];
