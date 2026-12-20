<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\AdvertisementStatus;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductCategories;
use App\Models\User;
use App\Models\Warehouses;
use Tests\TestCase;

class LiquidityMigrationTest extends TestCase
{
    public function test_existing_advertisements_remain_unclassified(): void
    {
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $migration = require database_path('migrations/2026_12_20_000002_add_liquidity_level_to_advertisements_table.php');
        $migration->down();
        $owner = User::factory()->create(['role_id' => 2]);
        $company = Company::factory()->create(['owner_user_id' => $owner->id, 'company_status_id' => 1]);
        $product = Product::create([
            'name' => 'Станок', 'sku' => uniqid('migration-'),
            'category_id' => ProductCategories::create(['name' => 'Категория'])->id,
            'company_id' => $company->id, 'owner_id' => $owner->id, 'regional_id' => $owner->id,
            'status_id' => 1, 'warehouse_id' => Warehouses::factory()->create()->id,
            'product_address' => 'Адрес', 'add_expenses' => 0, 'purchase_price' => '100000',
            'common_commentary_after' => '',
        ]);
        $ad = Advertisement::create([
            'product_id' => $product->id, 'title' => 'Объявление', 'category_id' => $product->category_id,
            'main_info' => '', 'adv_price' => '400000', 'adv_price_comment' => '',
            'product_state' => 1, 'product_available' => 1, 'created_by' => $owner->id,
            'status_id' => AdvertisementStatus::where('name', 'Ревизия')->firstOrFail()->id,
        ]);
        $migration->up();
        $this->assertNull($ad->fresh()->liquidity_level);
        $this->assertSame('M1', $ad->fresh()->margin_level);
    }
}
