<?php
/**
 * Daftar resep berstatus disetujui (publik, tanpa login).
 * Parameter: q (judul/bahan), category_id, max_time, difficulty, sort (rating|time|newest|popular), limit
 */
require __DIR__ . '/bootstrap.php';

use ResepKita\Core\{Database, Request, Response};
use ResepKita\Repository\RecipeRepository;
use ResepKita\Service\RecipeValidator;

Request::requireMethod('GET');

$difficulty = (string) ($_GET['difficulty'] ?? '');
$recipes = new RecipeRepository(Database::connection());
$rows = $recipes->searchApproved(
    trim((string) ($_GET['q'] ?? '')),
    Request::integer($_GET, 'category_id'),
    Request::integer($_GET, 'max_time'),
    in_array($difficulty, RecipeValidator::DIFFICULTIES, true) ? $difficulty : '',
    (string) ($_GET['sort'] ?? 'rating'),
    min(max(Request::integer($_GET, 'limit', 100), 1), 100)
);
Response::json(['success' => true, 'recipes' => RecipeRepository::shapeAll($rows)]);
