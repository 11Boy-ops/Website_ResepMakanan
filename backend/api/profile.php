<?php
/**
 * Profil pengguna.
 *   GET   data profil + ringkasan
 *   POST  (multipart) full_name, email, photo?, new_password?, current_password?
 */
require __DIR__ . '/bootstrap.php';
use ResepKita\Service\ImageResizer;

$method = require_method('GET', 'POST');
$user = require_login();

function profile_payload(array $user): array
{
    $pdo = db();
    $recipes = $pdo->prepare('SELECT COUNT(*) FROM recipes WHERE user_id = ?');
    $recipes->execute([$user['id']]);
    $favs = $pdo->prepare('SELECT COUNT(*) FROM favorites WHERE user_id = ?');
    $favs->execute([$user['id']]);
    return ['success' => true, 'user' => public_user($user), 'joined' => iso_date($user['created_at']),
            'recipe_count' => (int) $recipes->fetchColumn(), 'favorite_count' => (int) $favs->fetchColumn()];
}

if ($method === 'GET') { json_out(profile_payload($user)); }

$in = input();
$name  = str_in($in, 'full_name', 100);
$email = str_in($in, 'email', 100);
$newPass = is_string($in['new_password'] ?? null) ? $in['new_password'] : '';
$curPass = is_string($in['current_password'] ?? null) ? $in['current_password'] : '';
$e = [];

if (mb_strlen($name) < 3) { $e['full_name'] = 'Nama lengkap minimal 3 karakter.'; }
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $e['email'] = 'Format email tidak valid.'; }
else {
    $st = db()->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ?');
    $st->execute([$email, $user['id']]);
    if ($st->fetchColumn()) { $e['email'] = 'Email sudah dipakai akun lain.'; }
}
if ($newPass !== '') {
    if (strlen($newPass) < 6) { $e['new_password'] = 'Kata sandi baru minimal 6 karakter.'; }
    $st = db()->prepare('SELECT password FROM users WHERE id = ?');
    $st->execute([$user['id']]);
    if (!password_verify($curPass, (string) $st->fetchColumn())) { $e['current_password'] = 'Kata sandi saat ini salah.'; }
}
if ($e) { fail('Periksa kembali isian profil.', 422, $e); }

$photo = store_uploaded_image('photo', 'profiles');
if ($photo !== '') { ImageResizer::shrink(__DIR__ . '/../uploads/profiles/' . $photo, 256); }   // foto profil hanya tampil kecil
$sets = ['full_name = ?', 'email = ?']; $args = [$name, $email];
if ($newPass !== '') { $sets[] = 'password = ?'; $args[] = password_hash($newPass, PASSWORD_DEFAULT); }
if ($photo !== '')   { $sets[] = 'photo = ?';    $args[] = $photo; }
$args[] = $user['id'];
db()->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($args);
if ($photo !== '') { delete_uploaded_image('profiles', $user['photo']); }

$fresh = db()->prepare('SELECT u.id, u.full_name, u.username, u.email, u.photo, u.created_at, r.role_name AS role
                        FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?');
$fresh->execute([$user['id']]);
json_out(profile_payload($fresh->fetch()) + ['message' => 'Profil berhasil diperbarui.']);
