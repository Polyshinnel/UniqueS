<?php

namespace App\Console\Commands;

use App\Services\EquipmentLifecycle;
use Illuminate\Console\Command;

class CheckActiveAdvertisements extends Command
{
    protected $signature = 'advertisements:check-active';

    protected $description = 'Проверяет сроки продажи и актуализации оборудования';

    public function handle(EquipmentLifecycle $lifecycle): int
    {
        $lifecycle->expireSales();

        return self::SUCCESS;
    }
}
