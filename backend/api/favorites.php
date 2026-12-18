<?php
/**
 * Resep favorit pengguna.
 *   GET   daftar resep favorit (yang masih disetujui)
 *   POST  {recipe_id} menambah atau menghapus dari favorit (toggle)
 */
require __DIR__ . '/bootstrap.php';

use ResepKita\Core\{Auth, Database, Request, Response};
use ResepKita\Repository\{FavoriteRepository, RecipeRepository};

$method = Request::requireMethod('GET', 'POST');
$user = Auth::requireLogin();

$pdo = Database::connection();
$favorites = new FavoriteRepository($pdo);

if ($method === 'GET') {
    Response::json(['success' => true, 'recipes' => RecipeRepository::shapeAll($favorites->recipesOf((int) $user['id']))]);
}

$recipeId = Request::integer(Request::input(), 'recipe_id');
$row = (new RecipeRepository($pdo))->find($recipeId);
if (!$row || $row['status'] !== 'disetujui') { Response::fail('Resep tidak ditemukan.', 404); }

Response::json(['success' => true, 'is_favorite' => $favorites->toggle((int) $user['id'], $recipeId)]);
