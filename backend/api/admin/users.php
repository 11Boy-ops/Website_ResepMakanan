<?php
/**
 * Kelola pengguna (admin).
 *   GET   daftar pengguna
 *   POST  action=set_role (id, role admin|member) | delete (id)
 * Admin tidak dapat mengubah atau menghapus akunnya sendiri.
 */
require __DIR__ . '/../bootstrap.php';

$method = require_method('GET', 'POST');
$admin = require_admin();

if ($method === 'GET') {
    $rows = db()->query('SELECT u.id, u.full_name, u.username, u.email, u.photo, u.created_at, r.role_name AS role,
                                (SELECT COUNT(*) FROM recipes x WHERE x.user_id = u.id) AS recipe_count
                         FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.id')->fetchAll();
    foreach ($rows as &$r) {
        $r['id'] = (int) $r['id']; $r['recipe_count'] = (int) $r['recipe_count'];
        $r['created_at'] = iso_date($r['created_at']);
        $r['avatar'] = $r['photo'] ? upload_url('profiles', $r['photo']) : null;
        unset($r['photo']);
    }
    json_out(['success' => true, 'users' => $rows, 'me' => (int) $admin['id']]);
}

$in = input();
$id = int_in($in, 'id');
if ($id === (int) $admin['id']) { fail('Anda tidak dapat mengubah atau menghapus akun sendiri.', 409); }

$st = db()->prepare('SELECT id, photo FROM users WHERE id = ?');
$st->execute([$id]);
$target = $st->fetch();
if (!$target) { fail('Pengguna tidak ditemukan.', 404); }

switch (str_in($in, 'action')) {
    case 'set_role':
        $role = str_in($in, 'role');
        if (!in_array($role, ['admin', 'member'], true)) { fail('Peran tidak valid.', 422); }
        db()->prepare('UPDATE users SET role_id = (SELECT id FROM roles WHERE role_name = ?) WHERE id = ?')->execute([$role, $id]);
        break;
    case 'delete':
        // Foto resep pengguna ikut dibersihkan; barisnya terhapus otomatis lewat ON DELETE CASCADE.
        $st = db()->prepare('SELECT photo FROM recipes WHERE user_id = ?');
        $st->execute([$id]);
        $photos = array_column($st->fetchAll(), 'photo');
        db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        foreach ($photos as $p) { delete_uploaded_image('recipes', $p); }
        delete_uploaded_image('profiles', $target['photo']);
        break;
    default:
        fail('Aksi tidak dikenal.', 400);
}
json_out(['success' => true]);
