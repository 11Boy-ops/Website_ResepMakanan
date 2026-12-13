<?php
/**
 * Autentikasi: ?action=me | login | register | logout
 * Peran (role) diambil dari tabel roles lewat users.role_id.
 */
require __DIR__ . '/bootstrap.php';

use ResepKita\Core\{Auth, Database, Request, Response};
use ResepKita\Repository\UserRepository;

const DUMMY_HASH = '$2y$10$P3NGGL28rKKzZHTz1oc5kugJFR7OG/sI8Zg5oaAOkBAx9RFA.EpVi';   // untuk menyamakan waktu respons

$users = new UserRepository(Database::connection());

switch ($_GET['action'] ?? 'me') {

    case 'me':
        Request::requireMethod('GET');
        $u = Auth::currentUser();
        Response::json(['success' => true, 'user' => $u ? Auth::publicUser($u) : null]);

    case 'login':
        Request::requireMethod('POST');
        $in = Request::input();
        $login = Request::text($in, 'username', 100);
        $pass  = is_string($in['password'] ?? null) ? $in['password'] : '';
        $errors = [];
        if ($login === '') { $errors['username'] = 'Username wajib diisi.'; }
        if ($pass === '')  { $errors['password'] = 'Kata sandi wajib diisi.'; }
        if ($errors) { Response::fail('Lengkapi data masuk.', 422, $errors); }

        $row = $users->findForLogin($login);
        $ok = password_verify($pass, $row['password'] ?? DUMMY_HASH) && $row;
        if (!$ok) {
            usleep(400000);   // perlambat tebakan kata sandi
            Response::fail('Username atau kata sandi salah.', 401);
        }
        if (password_needs_rehash($row['password'], PASSWORD_DEFAULT)) {
            $users->updatePasswordHash((int) $row['id'], password_hash($pass, PASSWORD_DEFAULT));
        }
        Auth::startSession((int) $row['id']);
        Response::json(['success' => true, 'user' => Auth::publicUser(Auth::currentUser()), 'is_admin' => $row['role'] === 'admin']);

    case 'register':
        Request::requireMethod('POST');
        $in = Request::input();
        $name  = Request::text($in, 'full_name', 100);
        $user  = Request::text($in, 'username', 50);
        $email = Request::text($in, 'email', 100);
        $pass  = is_string($in['password'] ?? null) ? $in['password'] : '';
        $pass2 = is_string($in['password2'] ?? null) ? $in['password2'] : '';
        $e = [];
        if (mb_strlen($name) < 3) { $e['full_name'] = 'Nama lengkap minimal 3 karakter.'; }
        if (!preg_match('/^[A-Za-z0-9_]{4,30}$/', $user)) { $e['username'] = 'Username 4-30 karakter: huruf, angka, atau garis bawah.'; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $e['email'] = 'Format email tidak valid.'; }
        if (strlen($pass) < 6) { $e['password'] = 'Kata sandi minimal 6 karakter.'; }
        elseif ($pass !== $pass2) { $e['password2'] = 'Konfirmasi kata sandi tidak sama.'; }
        if (!$e) {
            foreach ($users->findDuplicates($user, $email) as $dup) {
                if (strcasecmp($dup['username'], $user) === 0) { $e['username'] = 'Username sudah dipakai.'; }
                if (strcasecmp($dup['email'], $email) === 0) { $e['email'] = 'Email sudah terdaftar.'; }
            }
        }
        if ($e) { Response::fail('Periksa kembali isian pendaftaran.', 422, $e); }

        try {
            $newId = $users->createMember($name, $user, $email, password_hash($pass, PASSWORD_DEFAULT));
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') { Response::fail('Username atau email sudah dipakai.', 422); }
            throw $ex;
        }
        Auth::startSession($newId);
        Response::json(['success' => true, 'user' => Auth::publicUser(Auth::currentUser())], 201);

    case 'logout':
        Request::requireMethod('POST');
        Auth::logout();
        Response::json(['success' => true]);

    default:
        Response::fail('Aksi tidak dikenal.', 404);
}
