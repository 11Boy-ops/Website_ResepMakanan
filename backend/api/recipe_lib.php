<?php
/**
 * Lapisan kompatibilitas untuk endpoint resep: meneruskan ke RecipeRepository dan RecipeValidator.
 * Dimuat setelah bootstrap.php.
 */
declare(strict_types=1);

use ResepKita\Repository\RecipeRepository;
use ResepKita\Service\RecipeValidator;

const DIFFICULTIES = RecipeValidator::DIFFICULTIES;

function recipes_repo(): RecipeRepository
{
    static $repo = null;
    return $repo ??= new RecipeRepository(db());
}

function recipe_select_sql(): string { return RecipeRepository::selectSql(); }
function shape_recipe(array $r): array { return RecipeRepository::shape($r); }
function find_recipe_row(int $id): ?array { return recipes_repo()->find($id); }
function fetch_ingredients(int $recipeId): array { return recipes_repo()->ingredients($recipeId); }
function fetch_steps(int $recipeId): array { return recipes_repo()->steps($recipeId); }
function replace_recipe_children(int $recipeId, array $ingredients, array $steps): void { recipes_repo()->replaceChildren($recipeId, $ingredients, $steps); }
function validate_recipe_input(array $in): array { return (new RecipeValidator(db()))->validate($in); }