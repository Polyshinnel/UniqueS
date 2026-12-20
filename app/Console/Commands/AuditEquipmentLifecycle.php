<?php

namespace App\Console\Commands;

use App\Models\Advertisement;
use App\Models\Product;
use Illuminate\Console\Command;

class AuditEquipmentLifecycle extends Command
{
    protected $signature = 'equipment:lifecycle-audit';

    protected $description = 'Показывает источники дат для первичной инициализации без записи в БД';

    public function handle(): int
    {
        $statuses = ['В продаже', 'Ревизия', 'Резерв', 'Холд'];
        $this->table(['Статус', 'Товары', 'Объявления', 'С датой публикации', 'С журналом активации на дату публикации'], array_map(
            function (string $status): array {
                $products = Product::whereHas('status', fn ($query) => $query->where('name', $status));
                $ads = Advertisement::whereHas('status', fn ($query) => $query->where('name', $status));
                $dated = (clone $ads)->whereNotNull('published_at');
                $confirmed = (clone $dated)->whereExists(function ($query) {
                    $query->selectRaw('1')->from('adv_logs')
                        ->whereColumn('adv_logs.advertisement_id', 'advertisements.id')
                        ->whereColumn('adv_logs.created_at', 'advertisements.published_at')
                        ->whereNotNull('adv_logs.user_id')
                        ->where('adv_logs.log', 'like', '% активировал объявление,%');
                });

                return [$status, $products->count(), $ads->count(), $dated->count(), $confirmed->count()];
            },
            $statuses,
        ));

        return self::SUCCESS;
    }
}
