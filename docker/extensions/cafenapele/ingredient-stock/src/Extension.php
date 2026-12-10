<?php

declare(strict_types=1);

namespace Cafenapele\IngredientStock;

use Cafenapele\IngredientStock\Listeners\AddsIngredientPackFields;
use Cafenapele\IngredientStock\Observers\IngredientPackObserver;
use Igniter\Cart\Http\Controllers\Ingredients;
use Igniter\Cart\Models\Ingredient;
use Igniter\System\Classes\BaseExtension;
use Override;

class Extension extends BaseExtension
{
    #[Override]
    public function boot(): void
    {
        Ingredients::extendFormFields(new AddsIngredientPackFields);

        Ingredient::observe(IngredientPackObserver::class);
    }
}
