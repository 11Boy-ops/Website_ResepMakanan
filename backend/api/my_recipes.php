<?php
/** Resep milik pengguna yang sedang login beserta status moderasinya (halaman "Resep Saya"). */
require __DIR__ . '/bootstrap.php';

use ResepKita\Core\{Auth, Database, Request, Response};
use ResepKita\Repository\RecipeRepository;

Request::requireMethod('GET');
$user = Auth::requireLogin();

$recipes = new RecipeRepository(Database::connection());
Response::json(['success' => true, 'recipes' => RecipeRepository::shapeAll($recipes->byUser((int) $user['id']))]);
