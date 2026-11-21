<?php
/**
 * Moderasi resep (admin).
 *   GET   ?q=&status=pending|disetujui|ditolak   semua resep
 *   POST  action=approve|reject|delete, id, note (alasan, wajib minimal 10 karakter untuk reject)
 * Admin yang memoderasi dicatat di recipes.approved_by.
 */
require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../recipe_lib.php';

$method = require_method('GET', 'POST');
$admin = require_admin();

if ($method === 'GET') {
    $where = []; $args = [];
    $q = trim((string) ($_GET['q'] ?? ''));
    if ($q !== '') {
        $kw = '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], mb_substr($q, 0, 100)) . '%';
        $where[] = "(r.title LIKE ? ESCAPE '|' OR u.full_name LIKE ? ESCAPE '|')";
        array_push($args, $kw, $kw);
    }
    $status = (string) ($_GET['status'] ?? '');
    if (in_array($status, ['pending', 'disetujui', 'ditolak'], true)) { $where[] = 'r.status = ?'; $args[] = $status; }

    $sql = recipe_select_sql() . ($where ? 'WHERE ' . implode(' AND ', $where) . ' ' : '') . 'ORDER BY r.created_at DESC, r.id DESC';
    $st = db()->prepare($sql);
    $st->execute($args);
    json_out(['success' => true, 'recipes' => array_map('shape_recipe', $st->fetchAll())]);
}

$in = input();
$id = int_in($in, 'id');
$row = find_recipe_row($id);
if (!$row) { fail('Resep tidak ditemukan.', 404); }

switch (str_in($in, 'action')) {
    case 'approve':
        db()->prepare("UPDATE recipes SET status = 'disetujui', rejection_note = NULL, approved_by = ? WHERE id = ?")
            ->execute([$admin['id'], $id]);
        break;
    case 'reject':
        $note = str_in($in, 'note', 1000);
        if (mb_strlen($note) < 10) { fail('Alasan penolakan minimal 10 karakter.', 422, ['note' => 'Alasan minimal 10 karakter.']); }
        db()->prepare("UPDATE recipes SET status = 'ditolak', rejection_note = ?, approved_by = ? WHERE id = ?")
            ->execute([$note, $admin['id'], $id]);
        break;
    case 'delete':
        db()->prepare('DELETE FROM recipes WHERE id = ?')->execute([$id]);
        delete_uploaded_image('recipes', $row['photo']);
        break;
    default:
        fail('Aksi tidak dikenal.', 400);
}
json_out(['success' => true]);
