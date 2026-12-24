<?php

namespace App\Support;

class LiquidityLevels
{
    public const LEVELS = [
        'L1' => ['name' => 'Отличная', 'description' => 'Уникальный, ликвидный, высокий потенциал маржи.'],
        'L2' => ['name' => 'Хорошая', 'description' => 'Неуникальный, ликвидный, хороший потенциал маржи.'],
        'L3' => ['name' => 'Средняя', 'description' => 'Неуникальный, ликвидный, средний потенциал маржи.'],
        'L4' => ['name' => 'Минимальная', 'description' => 'Неуникальный, ликвидный, реализация возможна при минимальной марже.'],
        'L5' => ['name' => 'Низкая', 'description' => 'Неуникальный, неликвидный, сложный в реализации даже при низкой марже.'],
    ];

    public static function color(string $level): ?string
    {
        return isset(self::LEVELS[$level]) ? PartnershipLevels::LEVELS['P'.substr($level, 1)]['color'] : null;
    }
}
