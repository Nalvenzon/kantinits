<?php

declare(strict_types=1);

function config(string $key, mixed $default = null): mixed
{
    static $config = null;

    if ($config === null) {
        $config = require __DIR__ . '/config.php';
    }

    return data_get($config, $key, $default);
}

function data_get(array $array, string $key, mixed $default = null): mixed
{
    $value = $array;

    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }

        $value = $value[$segment];
    }

    return $value;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $base = rtrim((string) config('app.base_url'), '/');

    if ($base === '') {
        $base = app_base_path();
    }

    return $base . '/' . ltrim($path, '/');
}

function app_base_path(): string
{
    static $base = null;

    if ($base !== null) {
        return $base;
    }

    $documentRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $appRoot = realpath(dirname(__DIR__));

    if ($documentRoot === false || $appRoot === false) {
        return $base = '';
    }

    $documentRoot = str_replace('\\', '/', $documentRoot);
    $appRoot = str_replace('\\', '/', $appRoot);

    if (stripos($appRoot, $documentRoot) !== 0) {
        return $base = '';
    }

    return $base = rtrim(substr($appRoot, strlen($documentRoot)), '/');
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    $relative = str_starts_with($path, 'assets/') ? $path : 'assets/' . $path;
    $url = url($relative);

    if (!preg_match('/\.(css|js)$/i', $relative)) {
        return $url;
    }

    // Stempel versi dari mtime file: tanpa ini browser tetap memakai CSS/JS lama di cache
    // setelah git pull, jadi tampilan terlihat berantakan (markup baru, stylesheet lama).
    $version = @filemtime(dirname(__DIR__) . '/' . $relative);

    return $version ? $url . '?v=' . $version : $url;
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][$type][] = $message;
}

function flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';

    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method not allowed.');
    }
}

function input_string(string $key, int $maxLength = 255): string
{
    $value = $_POST[$key] ?? '';

    return trim(is_string($value) ? mb_substr($value, 0, $maxLength) : '');
}

function valid_future_date(string $date): bool
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    $today = new DateTimeImmutable('today');
    $latest = $today->modify('+' . (int) config('app.max_advance_days') . ' days');

    return $parsed instanceof DateTimeImmutable
        && $parsed->format('Y-m-d') === $date
        && $parsed >= $today
        && $parsed <= $latest;
}

function format_rupiah(int $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function format_date_id(string $date): string
{
    $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $months = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    $parsed = new DateTimeImmutable($date);

    return $days[(int) $parsed->format('w')] . ', ' . $parsed->format('j') . ' '
        . $months[(int) $parsed->format('n') - 1] . ' ' . $parsed->format('Y');
}

function day_short_id(string $date): string
{
    $days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    return $days[(int) (new DateTimeImmutable($date))->format('w')];
}

function month_short_id(string $date): string
{
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $parsed = new DateTimeImmutable($date);

    return $parsed->format('j') . ' ' . $months[(int) $parsed->format('n') - 1];
}

function session_time_label(?string $start, ?string $end): string
{
    if ($start === null || $start === '' || $end === null || $end === '') {
        return '';
    }

    return substr($start, 0, 5) . ' - ' . substr($end, 0, 5);
}

function visitor_type_label(string $type): string
{
    return $type === 'external' ? 'Eksternal' : 'Internal';
}

function unit_type_label(?string $unit): string
{
    return match ($unit) {
        'full' => 'Full',
        'sub1' => 'Sub 1',
        'sub2' => 'Sub 2',
        default => '',
    };
}

/**
 * Aturan kontak admin: H-1 dan sebelumnya tidak lewat WA, baru pada hari-H
 * customer boleh WA admin (misal ada perubahan pesanan).
 */
function wa_admin_state(string $bookingDate): string
{
    $today = date('Y-m-d');

    return match (true) {
        $bookingDate === '' || $today < $bookingDate => 'before',
        $today === $bookingDate => 'open',
        default => 'closed',
    };
}

function wa_admin_link(string $message): ?string
{
    $number = (string) config('contact.whatsapp', '');

    return $number === '' ? null : 'https://wa.me/' . $number . '?text=' . rawurlencode($message);
}

function booking_status_label(string $status): string
{
    return match ($status) {
        'pending' => 'Menunggu Konfirmasi',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
        'completed' => 'Selesai',
        default => ucfirst($status),
    };
}

function booking_status_class(string $status): string
{
    return match ($status) {
        'pending' => 'warning',
        'approved' => 'success',
        'rejected', 'cancelled' => 'danger',
        'completed' => 'muted',
        default => 'muted',
    };
}

function order_status_label(string $status): string
{
    return match ($status) {
        'pending' => 'Menunggu Konfirmasi',
        'cooking' => 'Dimasak',
        'ready' => 'Siap Disajikan',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        default => ucfirst($status),
    };
}

function order_status_class(string $status): string
{
    return match ($status) {
        'pending' => 'warning',
        'cooking' => 'info',
        'ready' => 'success',
        'completed', 'cancelled' => 'muted',
        default => 'muted',
    };
}

function booking_code(): string
{
    return 'VIP-' . strtoupper(bin2hex(random_bytes(4)));
}

function order_code(): string
{
    return 'ORD-' . strtoupper(bin2hex(random_bytes(4)));
}

function set_old_input(array $input): void
{
    unset($input['csrf_token']);
    $_SESSION['old_input'] = $input;
}

function old_input(string $key, string $default = ''): string
{
    $old = $_SESSION['old_input'] ?? [];

    return e(is_string($old[$key] ?? null) ? $old[$key] : $default);
}

function clear_old_input(): void
{
    unset($_SESSION['old_input']);
}
