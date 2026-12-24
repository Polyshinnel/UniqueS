<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\AdvertisementStatus;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductCategories;
use App\Models\User;
use App\Models\Warehouses;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LiquidityMigrationTest extends TestCase
{
    public function test_existing_values_are_moved_and_only_unset_products_are_filled(): void
    {
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $migration = require database_path('migrations/2026_12_24_000000_move_liquidity_to_products.php');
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
        $other = $product->replicate();
        $other->sku = uniqid('migration-');
        $other->save();
        $ad = Advertisement::create([
            'product_id' => $product->id, 'title' => 'Объявление', 'category_id' => $product->category_id,
            'main_info' => '', 'adv_price' => '400000', 'adv_price_comment' => '',
            'product_state' => 1, 'product_available' => 1, 'created_by' => $owner->id,
            'status_id' => AdvertisementStatus::where('name', 'Ревизия')->firstOrFail()->id,
        ]);
        DB::table('advertisements')->where('id', $ad->id)->update(['liquidity_level' => 'L1']);
        $secondAd = $ad->replicate();
        $secondAd->save();
        DB::table('advertisements')->where('id', $secondAd->id)->update(['liquidity_level' => 'L2']);
        try {
            $migration->up();
            $this->fail('Миграция должна остановиться при конфликтующих оценках.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Противоречивые оценки L', $exception->getMessage());
        }
        $this->assertFalse(Schema::hasColumn('products', 'liquidity_level'));
        DB::table('advertisements')->where('id', $secondAd->id)->update(['liquidity_level' => 'L1']);
        $migration->up();
        $this->assertSame('L1', $product->fresh()->liquidity_level);
        $this->assertSame('L3', $other->fresh()->liquidity_level);
        $this->assertFalse(Schema::hasColumn('advertisements', 'liquidity_level'));
        $new = $product->fresh()->replicate();
        $new->sku = uniqid('new-');
        unset($new->liquidity_level);
        $new->save();
        $this->assertNull($new->fresh()->liquidity_level);
        $this->assertSame('M1', $ad->fresh()->margin_level);
    }
}
