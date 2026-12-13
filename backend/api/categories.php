<?php
/** Daftar kategori (publik). recipe_count hanya menghitung resep yang sudah disetujui. */
require __DIR__ . '/bootstrap.php';

use ResepKita\Core\{Database, Request, Response};
use ResepKita\Repository\CategoryRepository;

Request::requireMethod('GET');

$categories = new CategoryRepository(Database::connection());
Response::json(['success' => true, 'categories' => $categories->listWithApprovedCount()]);
