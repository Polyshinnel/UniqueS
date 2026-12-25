<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\AdvertisementStatus;
use App\Models\AdvAction;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductCategories;
use App\Models\ProductStatus;
use App\Models\User;
use App\Models\Warehouses;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_activation_and_both_deadlines_are_idempotent(): void
    {
        $this->travelTo(now()->startOfSecond());
        [$manager, $product, $ad] = $this->equipment();
        $this->actingAs($manager)->patchJson(route('advertisements.activate', $ad))->assertOk();
        $this->assertTrue($ad->fresh()->isPublished());
        $activatedAt = $product->fresh()->sale_cycle_started_at;
        $this->assertNotNull($activatedAt);

        $this->travel(29)->days();
        $product->update(['name' => 'Изменено']);
        $this->actingAs($manager)->patchJson(route('advertisements.activate', $ad))->assertUnprocessable();
        $this->artisan('advertisements:check-active')->assertSuccessful();
        $this->assertTrue($product->fresh()->sale_cycle_started_at->eq($activatedAt));

        $this->travel(1)->days();
        $this->artisan('advertisements:check-active')->assertSuccessful();
        $this->artisan('advertisements:check-active')->assertSuccessful();
        $this->assertSame('Актуализация', $product->fresh()->status->name);
        $this->assertSame('Актуализация', $ad->fresh()->status_name);
        $this->assertSame('#FFA500', $ad->fresh()->status->color);
        $this->assertSame('#FFA500', $product->fresh()->status->color);
        $this->assertTrue($ad->fresh()->isPublished());
        $this->assertTrue($ad->fresh()->show_price);

        $task = $product->actions()->sole();
        $this->assertSame('Актуализация', $task->title);
        $this->assertTrue($task->expired_at->eq(now()->addDay()));

        $path = tempnam(sys_get_temp_dir(), 'lifecycle-');
        try {
            $this->artisan('advertisements:export-xml', ['--path' => $path])->assertSuccessful();
            $xml = simplexml_load_file($path);
            $row = $xml->advertisements->advertisement[0];
            $this->assertSame('Актуализация', (string) $row->status);
            $this->assertSame('Актуализация', (string) $row->product_status);
            $this->assertSame('1', (string) $row->manually_activated);
        } finally {
            unlink($path);
        }

        $this->travel(6)->days();
        $this->artisan('advertisements:check-active')->assertSuccessful();
        $this->assertTrue($ad->fresh()->isPublished());
        $this->assertTrue($task->fresh()->expired_at->isPast());

        $this->travel(1)->days();
        $this->artisan('advertisements:check-active')->assertSuccessful();
        $this->artisan('advertisements:check-active')->assertSuccessful();
        $this->assertFalse($ad->fresh()->isPublished());
        $this->assertSame('#DC3545', $ad->fresh()->status->color);
        $this->assertSame('#DC3545', $product->fresh()->status->color);
        $this->assertSame(['Актуализация', 'Ревизия'], $product->actions()->orderBy('id')->pluck('title')->all());
        $this->assertFalse($task->fresh()->status);

        $this->patchJson(route('advertisements.activate', $ad))->assertOk();
        $this->assertTrue($product->fresh()->sale_cycle_started_at->eq(now()));
        $this->assertTrue($ad->fresh()->isPublished());
    }

    public function test_legacy_sale_advertisement_does_not_offer_activation(): void
    {
        [$manager, $product, $ad] = $this->equipment();
        $product->update(['status_id' => ProductStatus::where('name', 'В продаже')->value('id')]);
        $ad->update([
            'status_id' => AdvertisementStatus::where('name', 'В продаже')->value('id'),
            'published_at' => now()->subDays(5),
            'manually_activated' => null,
        ]);

        $this->actingAs($manager)->get(route('advertisements.show', $ad))
            ->assertOk()->assertDontSee('onclick="activateAdvertisement()"', false);
        $this->patchJson(route('advertisements.activate', $ad))->assertUnprocessable();
        $this->assertTrue($ad->fresh()->published_at->eq($ad->published_at->startOfSecond()));
        $this->assertNull($product->fresh()->sale_cycle_started_at);
    }

    public function test_correction_returns_only_explicitly_unactivated_sale_advertisements_to_revision(): void
    {
        [, , $ad] = $this->equipment();
        $saleStatusId = AdvertisementStatus::where('name', 'В продаже')->value('id');
        $ad->update(['status_id' => $saleStatusId]);
        $legacy = $ad->replicate();
        $legacy->manually_activated = null;
        $legacy->save();
        $activated = $ad->replicate();
        $activated->manually_activated = true;
        $activated->save();

        $migration = require database_path('migrations/2026_12_21_000001_move_unactivated_advertisements_to_revision.php');
        $migration->up();

        $this->assertSame('Ревизия', $ad->fresh()->status_name);
        $this->assertSame('В продаже', $legacy->fresh()->status_name);
        $this->assertSame('В продаже', $activated->fresh()->status_name);
    }

    public function test_product_status_does_not_activate_advertisement(): void
    {
        [$manager, $product, $ad] = $this->equipment();
        $this->actingAs($manager);
        $this->patchJson(route('products.update-status', $product), [
            'status_id' => ProductStatus::where('name', 'В продаже')->value('id'),
            'comment' => 'Проверено',
        ])->assertOk();
        $this->assertNull($product->fresh()->sale_cycle_started_at);
        $this->assertFalse($ad->fresh()->isPublished());
        $this->patchJson(route('advertisements.update-status', $ad), [
            'status_id' => AdvertisementStatus::where('name', 'В продаже')->value('id'),
            'comment' => 'Проверено',
        ])->assertUnprocessable();
        $this->patchJson(route('advertisements.activate', $ad))->assertOk();

        foreach (['Продано', 'Отказ'] as $terminalStatus) {
            $this->patchJson(route('products.update-status', $product), [
                'status_id' => ProductStatus::where('name', $terminalStatus)->value('id'),
                'comment' => 'Подтверждено',
            ])->assertOk();
            $this->assertFalse($ad->fresh()->isPublished());
            $this->patchJson(route('advertisements.activate', $ad))->assertUnprocessable();
        }
    }

    public function test_return_to_sale_creates_task_for_advertisement_already_in_review(): void
    {
        [$manager, $product, $ad] = $this->equipment();
        $statusId = ProductStatus::where('name', 'В продаже')->value('id');

        $this->actingAs($manager)->patchJson(route('products.update-status', $product), [
            'status_id' => $statusId,
            'comment' => 'Наличие подтверждено',
        ])->assertOk();

        $this->assertSame('Ревизия', $ad->fresh()->status_name);
        $this->assertFalse($ad->fresh()->isPublished());
        $task = AdvAction::where('advertisement_id', $ad->id)->sole();
        $this->assertSame($manager->id, $task->user_id);
        $this->assertSame('Актуализировать и опубликовать обьявление', $task->action);
        $this->assertFalse((bool) $task->status);

        $this->patchJson(route('products.update-status', $product), [
            'status_id' => $statusId,
            'comment' => 'Повторный запрос',
        ]);
        $this->assertSame(1, AdvAction::where('advertisement_id', $ad->id)->count());
    }

    public function test_reserve_and_hold_keep_their_deadlines(): void
    {
        foreach (['Резерв' => [7, 'advertisements:check-reserved'], 'Холд' => [30, 'app:check-hold-adv']] as $status => [$days, $command]) {
            [$manager, $product, $ad] = $this->equipment();
            $this->actingAs($manager)->patchJson(route('advertisements.activate', $ad))->assertOk();
            $this->patchJson(route('products.update-status', $product), [
                'status_id' => ProductStatus::where('name', $status)->value('id'),
                'comment' => 'Проверено',
            ])->assertOk();

            $this->travel($days - 1)->days();
            $this->artisan($command)->assertSuccessful();
            $this->assertSame($status, $product->fresh()->status->name);
            $this->travel(1)->days();
            $this->artisan($command)->assertSuccessful();
            $this->artisan($command)->assertSuccessful();
            $this->assertSame('Ревизия', $ad->fresh()->status_name);
            $this->assertSame('Ревизия', $product->actions()->sole()->title);
        }
    }

    public function test_manual_actualization_keeps_only_the_activated_advertisement_visible(): void
    {
        [$manager, $product, $ad] = $this->equipment();
        $sibling = $ad->replicate();
        $sibling->save();

        $this->actingAs($manager)->patchJson(route('advertisements.activate', $ad))->assertOk();
        $status = ProductStatus::where('name', 'Актуализация')->firstOrFail();
        $this->patchJson(route('products.update-status', $product), [
            'status_id' => $status->id, 'comment' => 'Проверка у поставщика',
        ])->assertOk();
        $enteredAt = $product->fresh()->actualization_started_at;
        $this->assertNotNull($enteredAt);
        $this->assertTrue($ad->fresh()->isPublished());
        $this->assertFalse($sibling->fresh()->isPublished());

        $this->travel(2)->days();
        $this->patchJson(route('products.update-status', $product), [
            'status_id' => $status->id, 'comment' => 'Повторное сохранение',
        ])->assertOk();
        $this->assertTrue($product->fresh()->actualization_started_at->eq($enteredAt));
        $this->assertSame('Актуализация', $product->actions()->sole()->title);

        $path = tempnam(sys_get_temp_dir(), 'lifecycle-siblings-');
        try {
            $this->artisan('advertisements:export-xml', ['--path' => $path])->assertSuccessful();
            $xml = simplexml_load_file($path);
            $this->assertSame('1', (string) $xml->xpath('//advertisement[@id="'.$ad->id.'"]/catalog_primary')[0]);
            $this->assertSame('0', (string) $xml->xpath('//advertisement[@id="'.$sibling->id.'"]/catalog_primary')[0]);
        } finally {
            unlink($path);
        }
    }

    public function test_regional_creation_keeps_original_initial_review_task(): void
    {
        $this->withoutExceptionHandling();
        [$manager, $product] = $this->equipment();
        $regional = User::factory()->create(['role_id' => 3]);
        $company = $product->company;
        $company->update(['regional_user_id' => $regional->id]);
        $company->warehouses()->attach($product->warehouse_id);

        $this->actingAs($regional)->postJson(route('products.store'), [
            'name' => 'Новый станок',
            'sku' => 'regional-new-equipment',
            'company_id' => $company->id,
            'category_id' => $product->category_id,
            'state_id' => 1,
            'available_id' => 1,
            'payment_types' => [1],
            'main_payment_method' => 1,
            'payment_comment' => 'Согласовать',
            'product_address' => 'Адрес',
            'main_chars' => 'Характеристики',
            'mark' => 'Модель',
            'complectation' => 'В комплекте',
            'purchase_price' => 100000,
            'common_commentary_after' => 'Осмотрено',
        ], ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();

        $created = Product::where('sku', 'regional-new-equipment')->firstOrFail();
        $this->assertSame('Ревизия', $created->status->name);
        $task = $created->actions()->sole();
        $this->assertSame($manager->id, $task->user_id);
        $this->assertSame('С поставщиком подтвердить цену, условия, принять решение о продаже.', $task->action);
        $this->assertNull($task->lifecycle_type);
    }

    private function equipment(): array
    {
        $manager = User::factory()->create(['role_id' => 1]);
        $company = Company::factory()->create(['owner_user_id' => $manager->id, 'company_status_id' => 1]);
        $product = Product::create([
            'name' => 'Станок', 'sku' => uniqid('lifecycle-'),
            'category_id' => ProductCategories::create(['name' => 'Категория'])->id,
            'company_id' => $company->id, 'owner_id' => $manager->id, 'regional_id' => $manager->id,
            'status_id' => ProductStatus::where('name', 'Ревизия')->value('id'),
            'warehouse_id' => Warehouses::factory()->create()->id,
            'product_address' => 'Адрес', 'add_expenses' => 0, 'purchase_price' => '100000',
            'common_commentary_after' => '',
        ]);
        $ad = Advertisement::create([
            'product_id' => $product->id, 'title' => 'Объявление', 'category_id' => $product->category_id,
            'main_info' => '', 'adv_price' => '400000', 'adv_price_comment' => '', 'show_price' => true,
            'product_state' => 1, 'product_available' => 1, 'created_by' => $manager->id,
            'status_id' => AdvertisementStatus::where('name', 'Ревизия')->value('id'),
            'manually_activated' => false,
        ]);

        return [$manager, $product, $ad];
    }
}
