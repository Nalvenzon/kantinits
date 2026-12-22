<?php

declare(strict_types=1);

final class AdminDataException extends RuntimeException
{
}

function admin_rooms(): array
{
    return db()->query('SELECT * FROM rooms ORDER BY name')->fetchAll();
}

function admin_save_room(
    int $roomId,
    string $name,
    ?int $capacity,
    string $image,
    string $image2,
    array $sessionPrices,
    bool $active
): void {
    $name = trim($name);
    $image = trim($image);
    $image2 = trim($image2);

    if ($name === '' || mb_strlen($name) > 50) {
        throw new AdminDataException('Nama room harus diisi, maksimal 50 karakter.');
    }

    if ($capacity !== null && ($capacity < 1 || $capacity > 500)) {
        throw new AdminDataException('Kapasitas room harus antara 1 sampai 500 orang.');
    }

    foreach ([$image, $image2] as $path) {
        if ($path !== '' && (mb_strlen($path) > 255 || preg_match('/[\r\n"\'<>]/', $path))) {
            throw new AdminDataException('Path gambar tidak valid.');
        }
    }

    foreach ($sessionPrices as $sessionId => $price) {
        if ($price === null) {
            continue;
        }
        if ($price < 0 || $price > 100000000) {
            throw new AdminDataException('Harga sewa harus antara 0 sampai 100.000.000.');
        }
    }

    $pdo = db();

    if ($roomId > 0) {
        $statement = $pdo->prepare('UPDATE rooms SET name = ?, capacity = ?, image = ?, image_2 = ?, active = ? WHERE id = ?');
        $statement->execute([
            $name,
            $capacity,
            $image !== '' ? $image : null,
            $image2 !== '' ? $image2 : null,
            $active ? 1 : 0,
            $roomId,
        ]);
    } else {
        $statement = $pdo->prepare('INSERT INTO rooms (name, capacity, image, image_2, active) VALUES (?, ?, ?, ?, ?)');
        $statement->execute([
            $name,
            $capacity,
            $image !== '' ? $image : null,
            $image2 !== '' ? $image2 : null,
            $active ? 1 : 0,
        ]);
        $roomId = (int) $pdo->lastInsertId();
    }

    $upsert = $pdo->prepare('
        INSERT INTO room_session_prices (room_id, session_id, price)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE price = VALUES(price)
    ');
    $remove = $pdo->prepare('DELETE FROM room_session_prices WHERE room_id = ? AND session_id = ?');

    foreach ($sessionPrices as $sessionId => $price) {
        if ($price === null) {
            $remove->execute([$roomId, $sessionId]);
            continue;
        }
        $upsert->execute([$roomId, $sessionId, $price]);
    }
}

function admin_room_prices(int $roomId): array
{
    $statement = db()->prepare('SELECT session_id, price FROM room_session_prices WHERE room_id = ?');
    $statement->execute([$roomId]);

    $prices = [];
    foreach ($statement->fetchAll() as $row) {
        $prices[(int) $row['session_id']] = (int) $row['price'];
    }

    return $prices;
}

function admin_sessions(): array
{
    return db()->query('SELECT * FROM sessions ORDER BY sort_order, name')->fetchAll();
}

function admin_save_session(
    int $sessionId,
    string $name,
    ?string $startTime,
    ?string $endTime,
    int $sortOrder,
    bool $active
): void {
    $name = trim($name);

    if ($name === '' || mb_strlen($name) > 50) {
        throw new AdminDataException('Nama sesi harus diisi, maksimal 50 karakter.');
    }

    $startTime = $startTime !== '' ? $startTime : null;
    $endTime = $endTime !== '' ? $endTime : null;

    foreach ([$startTime, $endTime] as $time) {
        if ($time !== null && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time)) {
            throw new AdminDataException('Format jam tidak valid.');
        }
    }

    if ($startTime !== null && $endTime !== null && $endTime <= $startTime) {
        throw new AdminDataException('Jam selesai harus lebih akhir dari jam mulai.');
    }

    if ($sortOrder < 0 || $sortOrder > 999) {
        throw new AdminDataException('Urutan sesi tidak valid.');
    }

    if ($sessionId > 0) {
        $statement = db()->prepare('
            UPDATE sessions
            SET name = ?, start_time = ?, end_time = ?, sort_order = ?, active = ?
            WHERE id = ?
        ');
        $statement->execute([$name, $startTime, $endTime, $sortOrder, $active ? 1 : 0, $sessionId]);
        return;
    }

    $statement = db()->prepare('
        INSERT INTO sessions (name, start_time, end_time, sort_order, active)
        VALUES (?, ?, ?, ?, ?)
    ');
    $statement->execute([$name, $startTime, $endTime, $sortOrder, $active ? 1 : 0]);
}

function admin_stands(): array
{
    return db()->query('
        SELECT st.*, (SELECT COUNT(*) FROM menu_items mi WHERE mi.stand_id = st.id) AS item_count
        FROM stands st
        ORDER BY st.name
    ')->fetchAll();
}

function admin_save_stand(int $standId, string $name, string $category, bool $active): void
{
    $name = trim($name);
    $category = trim($category);

    if ($name === '' || mb_strlen($name) > 100 || $category === '' || mb_strlen($category) > 50) {
        throw new AdminDataException('Nama dan kategori stand wajib diisi.');
    }

    if ($standId > 0) {
        $statement = db()->prepare('UPDATE stands SET name = ?, category = ?, active = ? WHERE id = ?');
        $statement->execute([$name, $category, $active ? 1 : 0, $standId]);
        return;
    }

    $statement = db()->prepare('INSERT INTO stands (name, category, active) VALUES (?, ?, ?)');
    $statement->execute([$name, $category, $active ? 1 : 0]);
}

function admin_menu_items(): array
{
    return db()->query('
        SELECT mi.*, st.name AS stand_name
        FROM menu_items mi
        INNER JOIN stands st ON st.id = mi.stand_id
        ORDER BY st.name, mi.name
    ')->fetchAll();
}

function admin_save_menu_item(
    int $itemId,
    int $standId,
    string $name,
    string $description,
    int $price,
    ?int $stock,
    bool $active,
    bool $soldOut
): void {
    $name = trim($name);
    $description = trim($description);

    if ($standId <= 0 || $name === '' || mb_strlen($name) > 120) {
        throw new AdminDataException('Stand dan nama menu wajib diisi.');
    }

    if (mb_strlen($description) > 255) {
        throw new AdminDataException('Deskripsi menu maksimal 255 karakter.');
    }

    if ($price < 0 || $price > 100000000) {
        throw new AdminDataException('Harga menu tidak valid.');
    }

    if ($stock !== null && ($stock < 0 || $stock > 9999)) {
        throw new AdminDataException('Stok menu harus antara 0 sampai 9999 porsi, atau dikosongkan.');
    }

    $check = db()->prepare('SELECT id FROM stands WHERE id = ? LIMIT 1');
    $check->execute([$standId]);
    if (!$check->fetch()) {
        throw new AdminDataException('Stand tidak ditemukan.');
    }

    if ($itemId > 0) {
        $statement = db()->prepare('
            UPDATE menu_items
            SET stand_id = ?, name = ?, description = ?, price = ?, stock = ?, active = ?, sold_out = ?
            WHERE id = ?
        ');
        $statement->execute([
            $standId,
            $name,
            $description !== '' ? $description : null,
            $price,
            $stock,
            $active ? 1 : 0,
            $soldOut ? 1 : 0,
            $itemId,
        ]);
        return;
    }

    $statement = db()->prepare('
        INSERT INTO menu_items (stand_id, name, description, price, stock, active, sold_out)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ');
    $statement->execute([
        $standId,
        $name,
        $description !== '' ? $description : null,
        $price,
        $stock,
        $active ? 1 : 0,
        $soldOut ? 1 : 0,
    ]);
}

function admin_accounts(): array
{
    return db()->query('SELECT id, username, name, created_at FROM admins ORDER BY username')->fetchAll();
}

function admin_create_account(string $username, string $password, string $name): void
{
    $username = trim($username);
    $name = trim($name);

    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
        throw new AdminDataException('Username harus 3-50 karakter dan hanya boleh huruf, angka, titik, garis bawah, atau strip.');
    }

    if (mb_strlen($password) < 8 || mb_strlen($password) > 255) {
        throw new AdminDataException('Password minimal 8 karakter.');
    }

    if ($name === '' || mb_strlen($name) > 100) {
        throw new AdminDataException('Nama admin wajib diisi, maksimal 100 karakter.');
    }

    $statement = db()->prepare('INSERT INTO admins (username, password_hash, name) VALUES (?, ?, ?)');
    $statement->execute([$username, password_hash($password, PASSWORD_DEFAULT), $name]);
}

function admin_update_account(int $adminId, string $name, string $password): void
{
    $name = trim($name);

    if ($adminId <= 0) {
        throw new AdminDataException('Admin tidak ditemukan.');
    }

    if ($name === '' || mb_strlen($name) > 100) {
        throw new AdminDataException('Nama admin wajib diisi, maksimal 100 karakter.');
    }

    if ($password === '') {
        $statement = db()->prepare('UPDATE admins SET name = ? WHERE id = ?');
        $statement->execute([$name, $adminId]);
        return;
    }

    if (mb_strlen($password) < 8 || mb_strlen($password) > 255) {
        throw new AdminDataException('Password baru minimal 8 karakter, atau kosongkan jika tidak diganti.');
    }

    $statement = db()->prepare('UPDATE admins SET password_hash = ?, name = ? WHERE id = ?');
    $statement->execute([password_hash($password, PASSWORD_DEFAULT), $name, $adminId]);
}

function admin_delete_account(int $adminId, int $currentAdminId): void
{
    if ($adminId === $currentAdminId) {
        throw new AdminDataException('Tidak bisa menghapus akun yang sedang dipakai login.');
    }

    $total = (int) db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();

    if ($total <= 1) {
        throw new AdminDataException('Minimal harus ada satu akun admin.');
    }

    $statement = db()->prepare('DELETE FROM admins WHERE id = ?');
    $statement->execute([$adminId]);

    if ($statement->rowCount() === 0) {
        throw new AdminDataException('Admin tidak ditemukan.');
    }
}
