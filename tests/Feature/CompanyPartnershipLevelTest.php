<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\ProductCategories;
use App\Models\Regions;
use App\Models\Sources;
use App\Models\User;
use App\Models\Warehouses;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CompanyPartnershipLevelTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_created_through_form_gets_default_level(): void
    {
        $manager = User::factory()->create(['role_id' => 2]);
        $regional = User::factory()->create(['role_id' => 3, 'active' => true]);
        $warehouse = Warehouses::factory()->create();
        $region = Regions::factory()->create();
        $warehouse->regions()->attach($region);
        $manager->warehouses()->attach($warehouse);
        $regional->warehouses()->attach($warehouse);
        $source = Sources::factory()->create();

        $response = $this->actingAs($manager)->post(route('companies.store'), [
            'sku' => 'TEST-NEW', 'warehouse_id' => $warehouse->id, 'source_id' => $source->id,
            'region_id' => $regional->id, 'region' => $region->id, 'name' => 'Новый поставщик',
            'inn' => null, 'email' => null, 'phone' => null, 'site' => null, 'common_info' => 'Описание',
            'addresses' => ['Адрес'], 'main_address' => ['1'], 'contact_name' => ['Контакт'],
            'phones' => [['123456']], 'position' => ['Менеджер'], 'main_contact' => ['1'],
        ]);

        $response->assertSessionHasNoErrors();
        $company = Company::where('sku', 'TEST-NEW')->firstOrFail();
        $response->assertRedirect(route('companies.show', $company));
        $this->assertSame('P3', $company->partnership_level);
    }

    public function test_default_manual_update_and_product_relationship(): void
    {
        $manager = User::factory()->create(['role_id' => 2]);
        $company = Company::factory()->create(['owner_user_id' => $manager->id, 'company_status_id' => 1]);
        $this->assertSame('P3', $company->fresh()->partnership_level);

        $product = Product::create([
            'name' => 'Тестовый товар',
            'category_id' => ProductCategories::create(['name' => 'Категория'])->id,
            'company_id' => $company->id,
            'owner_id' => $manager->id,
            'regional_id' => $manager->id,
            'status_id' => 1,
            'warehouse_id' => Warehouses::factory()->create()->id,
            'sku' => 'TEST-PRODUCT',
            'product_address' => 'Адрес',
            'add_expenses' => 0,
            'common_commentary_after' => '',
        ]);

        $this->actingAs($manager)->patchJson(route('companies.update-partnership-level', $company), [
            'partnership_level' => 'P1',
        ])->assertOk()->assertJsonPath('partnership_level', 'P1');

        $this->assertSame('P1', $product->fresh()->company->partnership_level);
        $this->assertFalse(Schema::hasColumn('products', 'partnership_level'));
        $this->get(route('companies.show', $company))->assertOk()
            ->assertSee('Уровень партнёрства (P)')
            ->assertSee('value="P1" selected', false)
            ->assertSee('Стратегический партнёр');
    }

    public function test_validation_and_permissions(): void
    {
        $manager = User::factory()->create(['role_id' => 2]);
        $other = User::factory()->create(['role_id' => 2]);
        $company = Company::factory()->create(['owner_user_id' => $manager->id, 'company_status_id' => 1]);
        $url = route('companies.update-partnership-level', $company);

        $this->actingAs($manager)->patchJson($url, ['partnership_level' => 'P6'])->assertUnprocessable();
        $this->actingAs($manager)->patchJson($url, ['partnership_level' => null])->assertUnprocessable();
        $this->actingAs($other)->patchJson($url, ['partnership_level' => 'P5'])->assertForbidden();
        $this->assertSame('P3', $company->fresh()->partnership_level);
    }

    public function test_company_list_displays_level_with_its_description(): void
    {
        $this->withoutExceptionHandling();
        $manager = User::factory()->create(['role_id' => 2]);
        Company::factory()->create([
            'owner_user_id' => $manager->id,
            'company_status_id' => 1,
            'sku' => 'TEST-PARTNER',
            'partnership_level' => 'P4',
        ]);

        $this->actingAs($manager)->get(route('companies.index'))
            ->assertOk()
            ->assertSeeInOrder(['TEST-PARTNER', 'Уровень P4'])
            ->assertSee('title="Ненадёжный партнёр: Низкий уровень доверия и повышенный риск обхода компании', false)
            ->assertSee('#e57218');
    }

    public function test_database_rejects_null(): void
    {
        $company = Company::factory()->create(['company_status_id' => 1]);
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('companies')->where('id', $company->id)->update(['partnership_level' => null]);
    }
}
