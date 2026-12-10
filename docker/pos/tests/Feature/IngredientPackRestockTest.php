<?php

namespace Tests\Feature;

use Igniter\Cart\Models\Ingredient;
use Igniter\Cart\Models\Stock;
use Igniter\Flame\Exception\ApplicationException;
use Igniter\Local\Models\Location;
use Tests\TestCase;

class IngredientPackRestockTest extends TestCase
{
    protected Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->location = Location::factory()->create();
    }

    protected function tearDown(): void
    {
        Stock::where('location_id', $this->location->getKey())->delete();
        $this->location->delete();

        parent::tearDown();
    }

    public function test_restock_packs_adds_pack_size_multiplied_units_and_tracks_stock(): void
    {
        $ingredient = Ingredient::factory()->create();
        $ingredient->locations()->attach($this->location);

        try {
            $ingredient->fill(['pack_size' => 8, 'restock_packs' => 2])->save();

            $stock = $ingredient->getStockByLocation($this->location)->fresh();
            $this->assertSame(16, $stock->quantity);
            $this->assertTrue($stock->is_tracked);
        } finally {
            Stock::where('stockable_type', 'ingredients')->where('stockable_id', $ingredient->getKey())->delete();
            $ingredient->locations()->detach();
            $ingredient->delete();
        }
    }

    public function test_restock_packs_is_not_saved_as_an_ingredient_column(): void
    {
        $ingredient = Ingredient::factory()->create();

        try {
            $ingredient->fill(['pack_size' => 4, 'restock_packs' => 0])->save();

            $this->assertArrayNotHasKey('restock_packs', $ingredient->fresh()->getAttributes());
            $this->assertSame(4, $ingredient->fresh()->pack_size);
        } finally {
            $ingredient->delete();
        }
    }

    public function test_restock_packs_requires_a_pack_size(): void
    {
        $ingredient = Ingredient::factory()->create();

        try {
            $this->expectException(ApplicationException::class);

            $ingredient->fill(['restock_packs' => 1])->save();
        } finally {
            $ingredient->delete();
        }
    }
}
