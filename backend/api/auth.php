<?php
/**
 * Autentikasi: ?action=me | login | register | logout
 * Peran (role) diambil dari tabel roles lewat users.role_id.
 */
require __DIR__ . '/bootstrap.php';

const DUMMY_HASH = '$2y$10$P3NGGL28rKKzZHTz1oc5kugJFR7OG/sI8Zg5oaAOkBAx9RFA.EpVi';   // untuk menyamakan waktu respons

function start_session_for(int $userId): void
{
    session_regenerate_id(true);   // cegah session fixation
    $_SESSION['user_id'] = $userId;
}

switch ($_GET['action'] ?? 'me') {

    case 'me':
        require_method('GET');
        $u = current_user();
        json_out(['success' => true, 'user' => $u ? public_user($u) : null]);

    case 'login':
        require_method('POST');
        $in = input();
        $login = str_in($in, 'username', 100);
        $pass  = is_string($in['password'] ?? null) ? $in['password'] : '';
        $errors = [];
        if ($login === '') { $errors['username'] = 'Username wajib diisi.'; }
        if ($pass === '')  { $errors['password'] = 'Kata sandi wajib diisi.'; }
        if ($errors) { fail('Lengkapi data masuk.', 422, $errors); }

        $st = db()->prepare('SELECT u.id, u.password, r.role_name AS role FROM users u
                             JOIN roles r ON r.id = u.role_id WHERE u.username = ? OR u.email = ? LIMIT 1');
        $st->execute([$login, $login]);
        $row = $st->fetch();
        $ok = password_verify($pass, $row['password'] ?? DUMMY_HASH) && $row;
        if (!$ok) {
            usleep(400000);   // perlambat tebakan kata sandi
            fail('Username atau kata sandi salah.', 401);
        }
        if (password_needs_rehash($row['password'], PASSWORD_DEFAULT)) {
            db()->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([password_hash($pass, PASSWORD_DEFAULT), $row['id']]);
        }
        start_session_for((int) $row['id']);
        json_out(['success' => true, 'user' => public_user(current_user()), 'is_admin' => $row['role'] === 'admin']);

    case 'register':
        require_method('POST');
        $in = input();
        $name  = str_in($in, 'full_name', 100);
        $user  = str_in($in, 'username', 50);
        $email = str_in($in, 'email', 100);
        $pass  = is_string($in['password'] ?? null) ? $in['password'] : '';
        $pass2 = is_string($in['password2'] ?? null) ? $in['password2'] : '';
        $e = [];
        if (mb_strlen($name) < 3) { $e['full_name'] = 'Nama lengkap minimal 3 karakter.'; }
        if (!preg_match('/^[A-Za-z0-9_]{4,30}$/', $user)) { $e['username'] = 'Username 4-30 karakter: huruf, angka, atau garis bawah.'; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $e['email'] = 'Format email tidak valid.'; }
        if (strlen($pass) < 6) { $e['password'] = 'Kata sandi minimal 6 karakter.'; }
        elseif ($pass !== $pass2) { $e['password2'] = 'Konfirmasi kata sandi tidak sama.'; }
        if (!$e) {
            $st = db()->prepare('SELECT username, email FROM users WHERE username = ? OR email = ?');
            $st->execute([$user, $email]);
            foreach ($st->fetchAll() as $dup) {
                if (strcasecmp($dup['username'], $user) === 0) { $e['username'] = 'Username sudah dipakai.'; }
                if (strcasecmp($dup['email'], $email) === 0) { $e['email'] = 'Email sudah terdaftar.'; }
            }
        }
        if ($e) { fail('Periksa kembali isian pendaftaran.', 422, $e); }

        try {
            db()->prepare('INSERT INTO users (role_id, full_name, username, email, password)
                           VALUES ((SELECT id FROM roles WHERE role_name = ?), ?, ?, ?, ?)')
                ->execute(['member', $name, $user, $email, password_hash($pass, PASSWORD_DEFAULT)]);
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') { fail('Username atau email sudah dipakai.', 422); }
            throw $ex;
        }
        start_session_for((int) db()->lastInsertId());
        json_out(['success' => true, 'user' => public_user(current_user())], 201);

    case 'logout':
        require_method('POST');
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'httponly' => true, 'samesite' => 'Lax']);
        }
        session_destroy();
        json_out(['success' => true]);

    default:
        fail('Aksi tidak dikenal.', 404);
}
