<?php
/**
 * Kelola pengguna (admin).
 *   GET   daftar pengguna
 *   POST  action=set_role (id, role admin|member) | delete (id)
 * Admin tidak dapat mengubah atau menghapus akunnya sendiri.
 */
require __DIR__ . '/../bootstrap.php';

use ResepKita\Core\{Auth, Database, Request, Response};
use ResepKita\Repository\{RecipeRepository, UserRepository};
use ResepKita\Service\ImageUploader;

$method = Request::requireMethod('GET', 'POST');
$admin = Auth::requireAdmin();

$pdo = Database::connection();
$users = new UserRepository($pdo);

if ($method === 'GET') {
    Response::json(['success' => true, 'users' => $users->listForAdmin(), 'me' => (int) $admin['id']]);
}

$in = Request::input();
$id = Request::integer($in, 'id');
if ($id === (int) $admin['id']) { Response::fail('Anda tidak dapat mengubah atau menghapus akun sendiri.', 409); }

$target = $users->findBasic($id);
if (!$target) { Response::fail('Pengguna tidak ditemukan.', 404); }

switch (Request::text($in, 'action')) {
    case 'set_role':
        $role = Request::text($in, 'role');
        if (!in_array($role, ['admin', 'member'], true)) { Response::fail('Peran tidak valid.', 422); }
        $users->setRole($id, $role);
        break;
    case 'delete':
        // Foto resep pengguna ikut dibersihkan; barisnya terhapus otomatis lewat ON DELETE CASCADE.
        $photos = (new RecipeRepository($pdo))->photosByUser($id);
        $users->delete($id);
        foreach ($photos as $p) { ImageUploader::delete('recipes', $p); }
        ImageUploader::delete('profiles', $target['photo']);
        break;
    default:
        Response::fail('Aksi tidak dikenal.', 400);
}
Response::json(['success' => true]);
