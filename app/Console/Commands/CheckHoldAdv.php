<?php

namespace App\Console\Commands;

use App\Services\EquipmentLifecycle;
use Illuminate\Console\Command;

class CheckHoldAdv extends Command
{
    protected $signature = 'app:check-hold-adv';

    protected $description = 'Переводит оборудование из холда в ревизию через 30 дней';

    public function handle(EquipmentLifecycle $lifecycle): int
    {
        $lifecycle->expireLegacyStatus('Холд', 30);

        return self::SUCCESS;
    }
}
