<?php
/** Dashboard admin: jumlah resep per status, pengguna, kategori, dan resep terbaru. */
require __DIR__ . '/../bootstrap.php';

use ResepKita\Core\{Auth, Database, Request, Response};
use ResepKita\Repository\{CategoryRepository, RecipeRepository, UserRepository};

Request::requireMethod('GET');
Auth::requireAdmin();

$pdo = Database::connection();
$recipes = new RecipeRepository($pdo);

Response::json([
    'success'    => true,
    'counts'     => $recipes->countByStatus(),
    'users'      => (new UserRepository($pdo))->countAll(),
    'categories' => (new CategoryRepository($pdo))->count(),
    'latest'     => RecipeRepository::shapeAll($recipes->latest(5)),
]);
