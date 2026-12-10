<?php

declare(strict_types=1);

namespace Cafenapele\IngredientStock\Listeners;

use Igniter\Admin\Widgets\Form;
use Igniter\Cart\Models\Ingredient;

class AddsIngredientPackFields
{
    public function __invoke(Form $form): void
    {
        if (!$form->model instanceof Ingredient) {
            return;
        }

        $form->addFields([
            'pack_size' => [
                'label' => 'Pack size',
                'type' => 'number',
                'span' => 'left',
                'attributes' => [
                    'min' => 1,
                ],
                'comment' => 'Units in one pack, e.g. 8 slices per loaf. Stock is tracked in single units.',
            ],
            'restock_packs' => [
                'label' => 'Restock packs',
                'type' => 'number',
                'span' => 'right',
                'default' => 0,
                'attributes' => [
                    'min' => 0,
                ],
                'context' => ['create', 'edit'],
                'comment' => 'Number of packs received. Adds packs × pack size to stock at each location. Not saved as a value.',
            ],
        ], 'primary');
    }
}
