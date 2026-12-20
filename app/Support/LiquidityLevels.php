<?php

namespace App\Support;

class LiquidityLevels
{
    public const LEVELS = [
        'L1' => ['name' => 'Отличная', 'description' => 'Уникальное, ликвидное оборудование, высокий потенциал реализации.'],
        'L2' => ['name' => 'Хорошая', 'description' => 'Неуникальное, ликвидное оборудование, хороший потенциал маржи.'],
        'L3' => ['name' => 'Средняя', 'description' => 'Неуникальное, ликвидное оборудование, средний потенциал маржи.'],
        'L4' => ['name' => 'Минимальная', 'description' => 'Неуникальное, ликвидное оборудование, реализация возможна при минимальной марже.'],
        'L5' => ['name' => 'Низкая', 'description' => 'Неуникальное, неликвидное оборудование, сложное в реализации даже при низкой марже.'],
    ];

    public static function color(string $level): ?string
    {
        return isset(self::LEVELS[$level]) ? PartnershipLevels::LEVELS['P'.substr($level, 1)]['color'] : null;
    }
}
