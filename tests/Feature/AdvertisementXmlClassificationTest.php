<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\AdvertisementStatus;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductCategories;
use App\Models\User;
use App\Models\Warehouses;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdvertisementXmlClassificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_reflects_current_classification_and_missing_values(): void
    {
        $owner = User::factory()->create(['role_id' => 2]);
        $company = Company::factory()->create(['owner_user_id' => $owner->id, 'company_status_id' => 1, 'partnership_level' => 'P2']);
        $other = Company::factory()->create(['owner_user_id' => $owner->id, 'company_status_id' => 1, 'partnership_level' => 'P5']);
        $product = Product::create([
            'name' => 'Станок', 'sku' => uniqid('xml-'),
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
        $product->update(['liquidity_level' => 'L3']);
        $path = sys_get_temp_dir().'/advertisement-classification-'.uniqid().'.xml';
        try {
            $check = function (array $expected) use ($ad, $path): void {
                $this->artisan('advertisements:export-xml', ['--path' => $path])->assertExitCode(0);
                $doc = new DOMDocument();
                $this->assertTrue($doc->load($path));
                $xpath = new DOMXPath($doc);
                $base = '/advertisements_export/advertisements/advertisement[@id="'.$ad->id.'"]';
                foreach (array_combine(['partnership_level', 'margin_level', 'liquidity_level'], $expected) as $name => $value) {
                    $nodes = $xpath->query($base.'/'.$name);
                    $this->assertCount(1, $nodes);
                    $this->assertSame($value, $nodes->item(0)->textContent);
                }
                $this->assertSame(0, $xpath->query($base.'//purchase_price | '.$base.'//margin_amount')->length);
            };
            $check(['P2', 'M1', 'L3']);
            $company->update(['partnership_level' => 'P4']);
            $check(['P4', 'M1', 'L3']);
            $product->update(['company_id' => $other->id]);
            $check(['P5', 'M1', 'L3']);
            $product->update(['purchase_price' => '200000']);
            $check(['P5', 'M2', 'L3']);
            $ad->update(['adv_price' => '250000']);
            $check(['P5', 'M4', 'L3']);
            DB::table('margin_classification_settings')->where('id', 1)->update(['m4' => '60000']);
            $check(['P5', 'M5', 'L3']);
            $product->update(['liquidity_level' => null]);
            $ad->update(['adv_price' => null]);
            $check(['P5', '', '']);
            $product->update(['liquidity_level' => 'L1']);
            $ad->update(['adv_price' => '250000']);
            $product->update(['purchase_price' => null]);
            $check(['P5', '', 'L1']);
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            DB::table('products')->where('id', $product->id)->update(['company_id' => 999999]);
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
            $check(['', '', 'L1']);
        } finally {
            @unlink($path);
        }
    }
}
