<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\AdvertisementStatus;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductCategories;
use App\Models\User;
use App\Models\Warehouses;
use App\Support\MarginLevels;
use App\Support\PartnershipLevels;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MarginClassificationTest extends TestCase
{
    use RefreshDatabase;

    private function product(?string $price = '100000.00'): Product
    {
        $user = User::factory()->create(['role_id' => 2]);
        $company = Company::factory()->create(['owner_user_id' => $user->id, 'company_status_id' => 1]);
        return Product::create([
            'name' => 'Товар', 'sku' => uniqid('margin-'),
            'category_id' => ProductCategories::create(['name' => 'Категория'])->id,
            'company_id' => $company->id, 'owner_id' => $user->id, 'regional_id' => $user->id,
            'status_id' => 1, 'warehouse_id' => Warehouses::factory()->create()->id,
            'product_address' => 'Адрес', 'add_expenses' => 0, 'purchase_price' => $price,
            'common_commentary_after' => '',
        ]);
    }

    private function advertisement(Product $product, ?string $price): Advertisement
    {
        return Advertisement::create([
            'product_id' => $product->id, 'title' => 'Объявление', 'category_id' => $product->category_id,
            'main_info' => '', 'adv_price' => $price, 'adv_price_comment' => '',
            'product_state' => 1, 'product_available' => 1, 'created_by' => $product->owner_id,
            'status_id' => AdvertisementStatus::where('name', 'Ревизия')->firstOrFail()->id,
        ]);
    }

    public function test_ranges_boundaries_and_missing_prices(): void
    {
        $product = $this->product();
        $ad = $this->advertisement($product, '400000');
        foreach (['400000.00' => 'M1', '399999.99' => 'M2', '250000.00' => 'M2',
            '249999.99' => 'M3', '180000.00' => 'M3', '179999.99' => 'M4',
            '150000.00' => 'M4', '149999.99' => 'M5', '100000.00' => 'M5', '0.00' => 'M5'] as $price => $expected) {
            DB::table('advertisements')->where('id', $ad->id)->update(['adv_price' => $price]);
            $this->assertSame($expected, MarginLevels::forAdvertisement($ad->id));
        }
        DB::table('advertisements')->where('id', $ad->id)->update(['adv_price' => null]);
        $this->assertNull(MarginLevels::forAdvertisement($ad->id));
        $ad->update(['adv_price' => '500000']);
        $product->update(['purchase_price' => null]);
        $this->assertNull($ad->margin_level);
        DB::table('products')->where('id', $product->id)->update(['purchase_price' => '200000']);
        $this->assertSame('M1', $ad->margin_level);
        $ad->update(['adv_price' => '250000']);
        $this->assertSame('M4', $ad->margin_level);
        $other = $this->advertisement($product, '500000');
        $this->assertSame('M1', $other->margin_level);
        $this->assertSame(PartnershipLevels::LEVELS['P4']['color'], MarginLevels::color('M4'));
    }

    public function test_threshold_settings_validate_and_apply_immediately(): void
    {
        $admin = User::factory()->create(['role_id' => 1]);
        $other = User::factory()->create(['role_id' => 2]);
        $ad = $this->advertisement($this->product(), '400000');
        $url = route('margin-settings.update');
        $values = ['m1' => '400000', 'm2' => '200000', 'm3' => '100000', 'm4' => '20000'];
        $this->actingAs($other)->get(route('margin-settings.edit'))->assertRedirect('/company');
        $this->actingAs($other)->put($url, $values)->assertRedirect('/company');
        $this->actingAs($admin)->get(route('margin-settings.edit'))->assertOk()->assertSee('Маркетинговая классификация');
        $this->assertSame('M1', $ad->margin_level);
        $this->actingAs($admin)->put($url, $values)->assertSessionHasNoErrors();
        $this->assertSame('M2', $ad->margin_level);
        $this->actingAs($admin)->put($url, array_merge($values, ['m2' => '400000']))->assertSessionHasErrors('m1');
        $this->actingAs($admin)->put($url, array_merge($values, ['m4' => '1.001']))->assertSessionHasErrors('m4');
        $this->assertSame('M2', $ad->margin_level);
    }

    public function test_publication_requires_both_prices_but_does_not_unpublish_existing_ads(): void
    {
        $product = $this->product(null);
        $ad = $this->advertisement($product, '100000');
        $sale = AdvertisementStatus::where('name', 'В продаже')->firstOrFail();
        try {
            $ad->update(['status_id' => $sale->id]);
            $this->fail('Publication must require purchase price');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('adv_price', $exception->errors());
        }
        $product->update(['purchase_price' => '0']);
        $ad->refresh()->update(['adv_price' => null]);
        try {
            $ad->update(['status_id' => $sale->id]);
            $this->fail('Publication must require sale price');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('adv_price', $exception->errors());
        }
        $ad->refresh()->update(['adv_price' => '0', 'status_id' => $sale->id]);
        $product->update(['purchase_price' => null]);
        $this->assertSame($sale->id, $ad->fresh()->status_id);
        $this->assertNull($ad->margin_level);
    }
    public function test_publication_endpoints_reject_missing_prices(): void
    {
        $product = $this->product(null);
        $ad = $this->advertisement($product, '100000');
        $user = User::findOrFail($product->owner_id);
        $sale = AdvertisementStatus::where('name', 'В продаже')->firstOrFail();
        $this->actingAs($user)->patchJson('/advertisements/'.$ad->id.'/activate', [])->assertUnprocessable();
        $this->actingAs($user)->patchJson('/advertisements/'.$ad->id.'/status', [
            'status_id' => $sale->id, 'comment' => 'Публикация',
        ])->assertUnprocessable();
        $this->assertSame('Ревизия', $ad->fresh()->status->name);
        DB::table('products')->where('id', $product->id)->update(['status_id' => DB::table('product_statuses')->where('name', 'В продаже')->value('id')]);
        $this->actingAs($user)->postJson(route('advertisements.store'), [
            'product_id' => $product->id, 'title' => 'Новое объявление',
            'category_id' => $product->category_id, 'adv_price' => '100000',
            'adv_price_comment' => 'Цена',
        ])->assertUnprocessable();
        $this->assertSame(1, Advertisement::where('product_id', $product->id)->count());
    }

    public function test_advertisement_list_shows_current_levels_without_per_row_queries(): void
    {
        $this->withoutExceptionHandling();
        $product = $this->product();
        $first = $this->advertisement($product, '400000');
        $second = $this->advertisement($product, '150000');
        $missing = $this->advertisement($product, null);
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            if (str_contains($query->sql, 'advertisement_margin_levels')) {
                $queries[] = $query->sql;
            }
        });

        $response = $this->actingAs(User::findOrFail($product->owner_id))
            ->get(route('advertisements.index'));
        $response->assertOk()->assertSee('Уровень M1')->assertSee('Уровень M4')
            ->assertSee('M не определён')->assertSee(PartnershipLevels::LEVELS['P1']['color']);
        $this->assertCount(2, $queries); // Pagination count and page query.
        $this->assertTrue(collect($queries)->every(fn ($sql) => str_contains($sql, 'join')));

        $first->update(['adv_price' => '200000']);
        $response = $this->get(route('advertisements.index', ['search' => $first->title]));
        $response->assertOk()->assertSee('Уровень M3')->assertDontSee('Уровень M1');
    }

    public function test_margin_descriptions_on_list_and_details_follow_settings_and_sale_updates(): void
    {
        $this->withoutExceptionHandling();
        $product = $this->product();
        $ad = $this->advertisement($product, '400000');
        $this->actingAs(User::findOrFail($product->owner_id));
        $details = $this->get(route('advertisements.show', $ad))->assertOk();
        $details->assertSee('Уровень M1 — Отличная')->assertSee('от 300 000 ₽ включительно');
        $this->assertSame(2, substr_count($details->getContent(), 'Уровень M1 — Отличная'));
        $this->get(route('advertisements.index'))->assertOk()
            ->assertSee('M1 — Отличная. Потенциальная маржа (цена продажи минус цена закупки): от 300 000 ₽ включительно.');

        DB::table('margin_classification_settings')->where('id', 1)->update(['m1' => '450000.25']);
        $this->get(route('advertisements.show', $ad))->assertOk()
            ->assertSee('Уровень M2 — Хорошая')
            ->assertSee('до 450 000,25 ₽ не включительно');
        $this->get(route('advertisements.index'))->assertOk()
            ->assertSee('M2 — Хорошая. Потенциальная маржа (цена продажи минус цена закупки): от 150 000 ₽ включительно до 450 000,25 ₽ не включительно.');

        $this->patchJson('/advertisements/'.$ad->id.'/sale-info', [
            'adv_price' => '600000.00', 'adv_price_comment' => 'Цена продажи', 'show_price' => true,
        ])->assertOk()->assertJsonPath('data.margin.level', 'M1')
            ->assertJsonPath('data.margin.description', 'M1 — Отличная. Потенциальная маржа (цена продажи минус цена закупки): от 450 000,25 ₽ включительно.');
        $ad->update(['adv_price' => null]);
        $this->get(route('advertisements.show', $ad))->assertOk()
            ->assertSee('M не определён')->assertSee('Укажите закупочную и продажную цены.');
    }

}
