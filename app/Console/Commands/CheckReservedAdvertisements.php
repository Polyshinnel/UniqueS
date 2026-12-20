<?php

namespace App\Console\Commands;

use App\Services\EquipmentLifecycle;
use Illuminate\Console\Command;

class CheckReservedAdvertisements extends Command
{
    protected $signature = 'advertisements:check-reserved';

    protected $description = 'Переводит оборудование из резерва в ревизию через 7 дней';

    public function handle(EquipmentLifecycle $lifecycle): int
    {
        $lifecycle->expireLegacyStatus('Резерв', 7);

        return self::SUCCESS;
    }
}
