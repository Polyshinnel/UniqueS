<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\AdvertisementStatus;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductCategories;
use App\Models\User;
use App\Models\Warehouses;
use App\Support\LiquidityLevels;
use App\Support\PartnershipLevels;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LiquidityClassificationTest extends TestCase
{
    use RefreshDatabase;

    private function advertisement(): Advertisement
    {
        $owner = User::factory()->create(['role_id' => 2]);
        $company = Company::factory()->create(['owner_user_id' => $owner->id, 'company_status_id' => 1, 'partnership_level' => 'P2']);
        $product = Product::create([
            'name' => 'Станок', 'sku' => uniqid('liquidity-'),
            'category_id' => ProductCategories::create(['name' => 'Категория'])->id,
            'company_id' => $company->id, 'owner_id' => $owner->id, 'regional_id' => $owner->id,
            'status_id' => 1, 'warehouse_id' => Warehouses::factory()->create()->id,
            'product_address' => 'Адрес', 'add_expenses' => 0, 'purchase_price' => '100000',
            'common_commentary_after' => '',
        ]);
        return Advertisement::create([
            'product_id' => $product->id, 'title' => 'Объявление', 'category_id' => $product->category_id,
            'main_info' => '', 'adv_price' => '400000', 'adv_price_comment' => '',
            'product_state' => 1, 'product_available' => 1, 'created_by' => $owner->id,
            'status_id' => AdvertisementStatus::where('name', 'Ревизия')->firstOrFail()->id,
        ]);
    }

    public function test_levels_can_be_saved_changed_and_reopened_without_affecting_p_or_m(): void
    {
        $ad = $this->advertisement();
        $this->assertNull($ad->product->fresh()->liquidity_level);
        $this->actingAs(User::findOrFail($ad->created_by));
        foreach (LiquidityLevels::LEVELS as $level => $details) {
            $this->patch(route('advertisements.update-liquidity', $ad), ['liquidity_level' => $level])
                ->assertRedirect(route('advertisements.show', $ad));
            $this->assertSame($level, $ad->product->fresh()->liquidity_level);
            $this->assertSame('M1', $ad->fresh()->margin_level);
            $this->assertSame('P2', $ad->product->company->fresh()->partnership_level);
            $this->assertSame('400000.00', $ad->fresh()->adv_price);
            $this->assertSame('100000.00', $ad->product->fresh()->purchase_price);
            $this->get(route('advertisements.show', $ad))->assertOk()
                ->assertSee($level.' — '.$details['name'])->assertSee($details['description'])
                ->assertSee(PartnershipLevels::LEVELS['P'.substr($level, 1)]['color'])
                ->assertSee('value="'.$level.'" selected', false);
        }
        $this->patch(route('advertisements.update-liquidity', $ad), ['liquidity_level' => null])->assertRedirect();
        $this->assertNull($ad->product->fresh()->liquidity_level);
        $this->patchJson(route('advertisements.update-liquidity', $ad), ['liquidity_level' => 'L3'])
            ->assertOk()->assertJsonPath('liquidity_level', 'L3');
        $this->patchJson(route('advertisements.update-liquidity', $ad), ['liquidity_level' => null])
            ->assertOk()->assertJsonPath('liquidity_level', null);
        $this->patchJson(route('advertisements.update-liquidity', $ad), ['liquidity_level' => 'L6'])->assertUnprocessable();
        $this->patchJson(route('advertisements.update-liquidity', $ad), [])->assertUnprocessable();
        $this->assertNull($ad->product->fresh()->liquidity_level);
    }

    public function test_edit_permissions_are_enforced_on_form_and_server(): void
    {
        $ad = $this->advertisement();
        $url = route('advertisements.update-liquidity', $ad);
        $outsider = User::factory()->create(['role_id' => 2]);
        $this->actingAs($outsider)->get(route('advertisements.show', $ad))->assertOk()->assertDontSee('name="liquidity_level"', false);
        $this->patch($url, ['liquidity_level' => 'L1'])->assertForbidden();
        $this->assertNull($ad->product->fresh()->liquidity_level);
        $this->actingAs(User::factory()->create(['role_id' => 1]))->patch($url, ['liquidity_level' => 'L2'])->assertRedirect();
        $creator = User::factory()->create(['role_id' => 2]);
        $ad->update(['created_by' => $creator->id]);
        $this->actingAs($creator)->patch($url, ['liquidity_level' => 'L3'])->assertRedirect();
        $this->actingAs(User::findOrFail($ad->product->owner_id))->patch($url, ['liquidity_level' => 'L4'])->assertRedirect();
        $this->assertSame('L4', $ad->product->fresh()->liquidity_level);
    }

    public function test_unified_block_uses_current_values_and_handles_missing_data(): void
    {
        $ad = $this->advertisement();
        $user = User::findOrFail($ad->created_by);
        $ad->product->update(['liquidity_level' => 'L3']);
        $this->actingAs($user)->get(route('advertisements.show', $ad))->assertOk()
            ->assertSee('Маркетинговая классификация P/M/L')
            ->assertSee('P2 — Надёжный партнёр')->assertSee('Уровень M1 — Отличная')
            ->assertSee('L3 — Средняя')->assertSee(LiquidityLevels::LEVELS['L3']['description']);
        $ad->product->company->update(['partnership_level' => 'P4']);
        $this->get(route('advertisements.show', $ad))->assertOk()->assertSee('P4 — Ненадёжный партнёр');
        $ad->product->setRelation('company', null);
        $this->view('Advertisement.partials.marketing-classification', [
            'advertisement' => $ad, 'margin' => \App\Support\MarginLevels::presentation(null, \App\Support\MarginLevels::descriptions()),
        ])->assertSee('Классификация поставщика не указана');
        $ad->product->update(['liquidity_level' => null]);
        $ad->update(['adv_price' => null]);
        $this->get(route('advertisements.show', $ad))->assertOk()
            ->assertSee('M не определён')->assertSee('Не оценено');
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('advertisements', 'partnership_level'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('advertisements', 'margin_level'));
    }

    public function test_product_list_uses_ad_margin_in_one_eager_load_and_omits_missing_indices(): void
    {
        $ad = $this->advertisement();
        $ad->product->update(['liquidity_level' => 'L4']);
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            if (str_contains($query->sql, 'advertisement_margin_levels')) {
                $queries[] = $query->sql;
            }
        });
        $this->actingAs(User::findOrFail($ad->created_by))->get(route('products.index'))
            ->assertOk()->assertSee('>P2</span>', false)->assertSee('>M1</span>', false)
            ->assertSee('>L4</span>', false)->assertDontSee('Уровень M');
        $this->assertCount(1, $queries);
        $ad->update(['adv_price' => null]);
        $ad->product->update(['liquidity_level' => null]);
        $this->get(route('products.index'))->assertOk()->assertSee('>P2</span>', false)
            ->assertDontSee('>M1</span>', false)->assertDontSee('>L4</span>', false);
    }

    public function test_form_offers_existing_liquidity_and_three_independent_explanations(): void
    {
        $ad = $this->advertisement();
        $ad->product->update(['liquidity_level' => 'L4']);
        $this->actingAs(User::findOrFail($ad->created_by));
        $this->get(route('advertisements.create', ['product_id' => $ad->product_id]))->assertOk()
            ->assertSee('Выберите ликвидность')->assertSee('value="L4" selected', false)
            ->assertSee('Субъективная оценка менеджера');
        $html = $this->get(route('advertisements.show', $ad))->assertOk()->getContent();
        $this->assertSame(3, substr_count($html, '<summary>Пояснения к уровням</summary>'));
    }

    public function test_purchase_update_refreshes_margin_without_changing_sale_price(): void
    {
        $ad = $this->advertisement();
        $this->actingAs(User::findOrFail($ad->created_by))
            ->patchJson(route('advertisements.update-payment-info', $ad), [
                'purchase_price' => '300000', 'payment_types' => [], 'payment_comment' => '',
            ])->assertOk()->assertJsonPath('margin.level', 'M3');
        $this->assertSame('400000.00', $ad->fresh()->adv_price);
        $this->get(route('advertisements.show', $ad))->assertOk()->assertSee('Уровень M3 — Средняя');
        $this->actingAs(User::factory()->create(['role_id' => 2]))
            ->patchJson(route('advertisements.update-payment-info', $ad), ['purchase_price' => '1'])->assertForbidden();
    }

    public function test_new_advertisement_requires_liquidity_and_stores_it_on_product(): void
    {
        $ad = $this->advertisement();
        $product = $ad->product;
        $ad->delete();
        DB::table('products')->where('id', $product->id)->update(['status_id' => DB::table('product_statuses')->where('name', 'В продаже')->value('id')]);
        $this->actingAs(User::findOrFail($product->owner_id))->postJson(route('advertisements.store'), [
            'product_id' => $product->id, 'title' => 'Новое объявление', 'category_id' => $product->category_id,
            'adv_price' => '400000', 'adv_price_comment' => 'Цена',
        ])->assertUnprocessable()->assertJsonValidationErrors('liquidity_level');
        $this->post(route('advertisements.store'), [
            'liquidity_level' => 'L2',
            'product_id' => $product->id, 'title' => 'Новое объявление', 'category_id' => $product->category_id,
            'adv_price' => '400000', 'adv_price_comment' => 'Цена', 'main_info' => 'Информация',
            'product_state' => 1, 'product_available' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect(route('advertisements.index'));
        $created = Advertisement::where('product_id', $product->id)->firstOrFail();
        $this->assertSame('L2', $product->fresh()->liquidity_level);
        $this->assertSame('Ревизия', $created->status->name);
        $this->get(route('advertisements.show', $created))->assertOk()->assertSee('onclick="activateAdvertisement()"', false);
        $this->patchJson(route('advertisements.activate', $created))->assertOk();
        $this->assertSame('В продаже', $created->fresh()->status->name);
        $this->get(route('advertisements.show', $created))->assertOk()->assertDontSee('onclick="activateAdvertisement()"', false);
    }
}
