<?php
/**
 * Moderasi resep (admin).
 *   GET   ?q=&status=pending|disetujui|ditolak   semua resep
 *   POST  action=approve|reject|delete, id, note (alasan, wajib minimal 10 karakter untuk reject)
 * Admin yang memoderasi dicatat di recipes.approved_by.
 */
require __DIR__ . '/../bootstrap.php';

use ResepKita\Core\{Auth, Database, Request, Response};
use ResepKita\Repository\RecipeRepository;
use ResepKita\Service\ImageUploader;

$method = Request::requireMethod('GET', 'POST');
$admin = Auth::requireAdmin();

$recipes = new RecipeRepository(Database::connection());

if ($method === 'GET') {
    $status = (string) ($_GET['status'] ?? '');
    $rows = $recipes->listForModeration(
        trim((string) ($_GET['q'] ?? '')),
        in_array($status, ['pending', 'disetujui', 'ditolak'], true) ? $status : ''
    );
    Response::json(['success' => true, 'recipes' => RecipeRepository::shapeAll($rows)]);
}

$in = Request::input();
$id = Request::integer($in, 'id');
$row = $recipes->find($id);
if (!$row) { Response::fail('Resep tidak ditemukan.', 404); }

switch (Request::text($in, 'action')) {
    case 'approve':
        $recipes->approve($id, (int) $admin['id']);
        break;
    case 'reject':
        $note = Request::text($in, 'note', 1000);
        if (mb_strlen($note) < 10) { Response::fail('Alasan penolakan minimal 10 karakter.', 422, ['note' => 'Alasan minimal 10 karakter.']); }
        $recipes->reject($id, $note, (int) $admin['id']);
        break;
    case 'delete':
        $recipes->delete($id);
        ImageUploader::delete('recipes', $row['photo']);
        break;
    default:
        Response::fail('Aksi tidak dikenal.', 400);
}
Response::json(['success' => true]);
