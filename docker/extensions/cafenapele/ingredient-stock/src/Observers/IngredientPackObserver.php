<?php

declare(strict_types=1);

namespace Cafenapele\IngredientStock\Observers;

use Igniter\Cart\Models\Ingredient;
use Igniter\Cart\Models\Stock;
use Igniter\Flame\Exception\ApplicationException;
use Igniter\Local\Models\Location;
use Igniter\User\Facades\AdminAuth;
use Illuminate\Support\Collection;
use WeakMap;

/**
 * Turns the non-column `restock_packs` form value into a stock restock of
 * packs × pack_size units, once the ingredient has been saved.
 */
class IngredientPackObserver
{
    public const string RESTOCK_FIELD = 'restock_packs';

    protected static ?WeakMap $pendingPacks = null;

    public function saving(Ingredient $ingredient): void
    {
        $packs = (int)$ingredient->getAttribute(self::RESTOCK_FIELD);

        // Not a column, so keep it out of the INSERT/UPDATE.
        $ingredient->setRawAttributes(array_except($ingredient->getAttributes(), [self::RESTOCK_FIELD]));

        if ($packs <= 0) {
            return;
        }

        if (!$ingredient->pack_size) {
            throw new ApplicationException('Set a pack size before restocking this ingredient.');
        }

        self::pending()[$ingredient] = $packs;
    }

    public function saved(Ingredient $ingredient): void
    {
        $pending = self::pending();
        if (!isset($pending[$ingredient])) {
            return;
        }

        $units = $pending[$ingredient] * (int)$ingredient->pack_size;
        unset($pending[$ingredient]);

        foreach ($this->restockLocations($ingredient) as $location) {
            $stock = $ingredient->getStockByLocation($location);
            $stock->is_tracked = true;
            $stock->save();

            $stock->updateStock($units, Stock::STATE_RESTOCK, [
                'user_id' => AdminAuth::user()?->getKey(),
            ]);
        }
    }

    protected static function pending(): WeakMap
    {
        return self::$pendingPacks ??= new WeakMap;
    }

    /**
     * @return Collection<int, Location>
     */
    protected function restockLocations(Ingredient $ingredient): Collection
    {
        $locations = $ingredient->locations()->get();

        return $locations->isNotEmpty() ? $locations : Location::query()->get();
    }
}
