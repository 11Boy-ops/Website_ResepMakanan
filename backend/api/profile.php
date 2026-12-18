<?php
/**
 * Profil pengguna.
 *   GET   data profil + ringkasan
 *   POST  (multipart) full_name, email, photo?, new_password?, current_password?
 */
require __DIR__ . '/bootstrap.php';

use ResepKita\Core\{Auth, Database, Format, Request, Response};
use ResepKita\Repository\{FavoriteRepository, RecipeRepository, UserRepository};
use ResepKita\Service\{ImageResizer, ImageUploader};

$method = Request::requireMethod('GET', 'POST');
$user = Auth::requireLogin();

$pdo = Database::connection();
$users = new UserRepository($pdo);

$payload = fn (array $u): array => [
    'success'        => true,
    'user'           => Auth::publicUser($u),
    'joined'         => Format::isoDate($u['created_at']),
    'recipe_count'   => (new RecipeRepository($pdo))->countByUser((int) $u['id']),
    'favorite_count' => (new FavoriteRepository($pdo))->countByUser((int) $u['id']),
];

if ($method === 'GET') { Response::json($payload($user)); }

$in = Request::input();
$name  = Request::text($in, 'full_name', 100);
$email = Request::text($in, 'email', 100);
$newPass = is_string($in['new_password'] ?? null) ? $in['new_password'] : '';
$curPass = is_string($in['current_password'] ?? null) ? $in['current_password'] : '';
$e = [];

if (mb_strlen($name) < 3) { $e['full_name'] = 'Nama lengkap minimal 3 karakter.'; }
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $e['email'] = 'Format email tidak valid.'; }
elseif ($users->emailUsedByOther($email, (int) $user['id'])) { $e['email'] = 'Email sudah dipakai akun lain.'; }
if ($newPass !== '') {
    if (strlen($newPass) < 6) { $e['new_password'] = 'Kata sandi baru minimal 6 karakter.'; }
    if (!password_verify($curPass, $users->passwordHash((int) $user['id']))) { $e['current_password'] = 'Kata sandi saat ini salah.'; }
}
if ($e) { Response::fail('Periksa kembali isian profil.', 422, $e); }

$photo = ImageUploader::store('photo', 'profiles');
if ($photo !== '') { ImageResizer::shrink(__DIR__ . '/../uploads/profiles/' . $photo, 256); }   // foto profil hanya tampil kecil
$users->updateProfile(
    (int) $user['id'], $name, $email,
    $newPass !== '' ? password_hash($newPass, PASSWORD_DEFAULT) : null,
    $photo !== '' ? $photo : null
);
if ($photo !== '') { ImageUploader::delete('profiles', $user['photo']); }

Response::json($payload($users->findWithRole((int) $user['id'])) + ['message' => 'Profil berhasil diperbarui.']);
