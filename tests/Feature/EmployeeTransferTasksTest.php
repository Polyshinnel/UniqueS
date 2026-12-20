<?php

namespace Tests\Feature;

use App\Models\AdvAction;
use App\Models\Advertisement;
use App\Models\AdvertisementStatus;
use App\Models\Company;
use App\Models\CompanyActions;
use App\Models\CompanyStatuses;
use App\Models\Product;
use App\Models\ProductAction;
use App\Models\ProductCategories;
use App\Models\ProductStatus;
use App\Models\Regions;
use App\Models\RoleList;
use App\Models\Sources;
use App\Models\User;
use App\Models\Warehouses;
use App\Services\EmployeeTransferService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class EmployeeTransferTasksTest extends TestCase
{
    use RefreshDatabase;

    public static function roles(): array
    {
        return [['manager'], ['regional']];
    }

    /** @dataProvider roles */
    public function test_only_open_tasks_of_the_source_on_transferred_entities_move(string $role): void
    {
        $source = $this->employee(EmployeeTransferService::ROLES[$role]);
        $target = $this->employee(EmployeeTransferService::ROLES[$role]);
        $other = $this->employee('Администратор');
        $warehouse = Warehouses::create(['name' => 'Доступный склад']);
        $target->warehouses()->attach($warehouse);
        $entities = $this->entities($source, $warehouse);
        $excluded = $this->entities($source, Warehouses::create(['name' => 'Недоступный склад']));
        $moving = $unchanged = [];

        foreach ([$entities, $excluded] as $index => $group) {
            foreach ($group as [$model, $foreignKey, $entity]) {
                foreach ([now()->addDays(3), now()->subDays(3)] as $deadline) {
                    $task = $model::create([
                        $foreignKey => $entity->id, 'user_id' => $source->id,
                        'action' => 'Связаться с клиентом', 'status' => false, 'expired_at' => $deadline,
                    ]);
                    if ($index === 0) {
                        $moving[] = [$task, $task->getRawOriginal()];
                    } else {
                        $unchanged[] = [$task, $task->getRawOriginal()];
                    }
                }
                foreach ([[$source, true], [$other, false]] as [$assignee, $complete]) {
                    $task = $model::create([
                        $foreignKey => $entity->id, 'user_id' => $assignee->id,
                        'action' => 'История или задача коллеги', 'status' => $complete,
                        'expired_at' => now()->subDay(), 'completed_at' => $complete ? now() : null,
                    ]);
                    $unchanged[] = [$task, $task->getRawOriginal()];
                }
            }
        }

        $data = ['role' => $role, 'source_id' => $source->id, 'target_id' => $target->id, 'region_id' => null];
        $service = app(EmployeeTransferService::class);
        $result = $service->transfer($data, $service->snapshot($data)['fingerprint'], $other);
        $this->assertSame(['transferred' => 1, 'remaining' => 1], $result);

        foreach ($moving as [$task, $before]) {
            $task->refresh();
            $this->assertSame($target->id, (int) $task->user_id);
            foreach (['action', 'expired_at', 'status', 'completed_at', 'created_at'] as $field) {
                $this->assertSame($before[$field], $task->getRawOriginal($field));
            }
        }
        foreach ($unchanged as [$task, $before]) {
            $this->assertSame($before, $task->refresh()->getRawOriginal());
        }
        $column = $role === 'manager' ? 'owner_user_id' : 'regional_user_id';
        $this->assertSame($target->id, (int) $entities[0][2]->refresh()->{$column});
        $this->assertSame($source->id, (int) $excluded[0][2]->refresh()->{$column});
    }

    public function test_task_reassignment_rolls_back_with_the_company_transfer(): void
    {
        $source = $this->employee('Менеджер');
        $target = $this->employee('Менеджер');
        $admin = $this->employee('Администратор');
        $warehouse = Warehouses::create(['name' => 'Склад']);
        $target->warehouses()->attach($warehouse);
        $entities = $this->entities($source, $warehouse);
        $tasks = [];
        foreach ($entities as [$model, $foreignKey, $entity]) {
            $tasks[] = $model::create([
                $foreignKey => $entity->id, 'user_id' => $source->id,
                'action' => 'Позвонить', 'status' => false, 'expired_at' => now()->addDay(),
            ]);
        }
        $service = app(EmployeeTransferService::class);
        $data = ['role' => 'manager', 'source_id' => $source->id, 'target_id' => $target->id];
        $fingerprint = $service->snapshot($data)['fingerprint'];
        DB::listen(function ($query) {
            if (str_starts_with(strtolower($query->sql), 'insert into') && str_contains($query->sql, 'company_logs')) {
                throw new RuntimeException('Simulated history failure');
            }
        });

        try {
            $service->transfer($data, $fingerprint, $admin);
            $this->fail('The simulated failure should abort the transfer.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated history failure', $exception->getMessage());
        }
        foreach ($tasks as $task) {
            $this->assertSame($source->id, (int) $task->refresh()->user_id);
        }
        $this->assertSame($source->id, (int) $entities[0][2]->refresh()->owner_user_id);
        $this->assertSame($source->id, (int) $entities[1][2]->refresh()->owner_id);
        $this->assertSame($source->id, (int) $entities[2][2]->refresh()->created_by);
        $this->assertDatabaseCount('company_logs', 0);
    }

    /** @dataProvider roles */
    public function test_changing_a_company_assignee_transfers_only_their_open_tasks(string $role): void
    {
        $source = $this->employee(EmployeeTransferService::ROLES[$role]);
        $target = $this->employee(EmployeeTransferService::ROLES[$role]);
        $admin = $this->employee('Администратор');
        $warehouse = Warehouses::create(['name' => 'Склад']);
        $target->warehouses()->attach($warehouse);
        $entities = $this->entities($source, $warehouse);
        $otherEntities = $this->entities($source, $warehouse);
        $moving = $unchanged = [];

        foreach ([$entities, $otherEntities] as $index => $group) {
            foreach ($group as [$model, $foreignKey, $entity]) {
                foreach ([[$source, false, 3], [$source, false, -3], [$source, true, -1], [$admin, false, 1]] as [$assignee, $complete, $days]) {
                    $task = $model::create([
                        $foreignKey => $entity->id, 'user_id' => $assignee->id,
                        'action' => 'Задача', 'status' => $complete,
                        'expired_at' => now()->addDays($days), 'completed_at' => $complete ? now() : null,
                    ]);
                    if ($index === 0 && $assignee->id === $source->id && !$complete) {
                        $moving[] = [$task, $task->getRawOriginal()];
                    } else {
                        $unchanged[] = [$task, $task->getRawOriginal()];
                    }
                }
            }
        }

        $company = $entities[0][2];
        $endpoint = $role === 'manager' ? 'change-owner' : 'change-regional';
        $field = $role === 'manager' ? 'new_owner_id' : 'new_regional_id';
        $this->actingAs($admin)->patchJson("/company/{$company->id}/{$endpoint}", [$field => $target->id])->assertOk();

        foreach ($moving as [$task, $before]) {
            $task->refresh();
            $this->assertSame($target->id, (int) $task->user_id);
            foreach (['action', 'expired_at', 'status', 'completed_at', 'created_at'] as $attribute) {
                $this->assertSame($before[$attribute], $task->getRawOriginal($attribute));
            }
        }
        foreach ($unchanged as [$task, $before]) {
            $this->assertSame($before, $task->refresh()->getRawOriginal());
        }
    }

    private function employee(string $role): User
    {
        return User::factory()->create(['role_id' => RoleList::where('name', $role)->firstOrFail()->id, 'active' => true]);
    }

    private function entities(User $source, Warehouses $warehouse): array
    {
        $region = Regions::create(['name' => 'Регион', 'city_name' => 'Город']);
        $company = Company::create([
            'sku' => 'COMP-'.uniqid(), 'name' => 'Компания', 'email' => 'company@example.com',
            'site' => '', 'common_info' => '', 'source_id' => Sources::create(['name' => 'Источник'])->id,
            'region_id' => $region->id, 'owner_user_id' => $source->id, 'regional_user_id' => $source->id,
            'company_status_id' => CompanyStatuses::firstOrFail()->id,
        ]);
        $company->warehouses()->attach($warehouse);
        $category = ProductCategories::create(['name' => 'Категория']);
        $product = Product::create([
            'name' => 'Товар', 'sku' => 'PROD-'.uniqid(), 'company_id' => $company->id,
            'owner_id' => $source->id, 'regional_id' => $source->id, 'warehouse_id' => $warehouse->id,
            'category_id' => $category->id, 'status_id' => ProductStatus::firstOrFail()->id,
            'product_address' => '', 'add_expenses' => 0,
        ]);
        $advertisement = Advertisement::create([
            'product_id' => $product->id, 'title' => 'Объявление', 'category_id' => $category->id,
            'created_by' => $source->id, 'status_id' => AdvertisementStatus::firstOrFail()->id,
            'main_info' => '', 'adv_price' => 0, 'adv_price_comment' => '',
        ]);

        return [
            [CompanyActions::class, 'company_id', $company],
            [ProductAction::class, 'product_id', $product],
            [AdvAction::class, 'advertisement_id', $advertisement],
        ];
    }
}
