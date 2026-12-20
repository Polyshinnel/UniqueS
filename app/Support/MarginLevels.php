<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class MarginLevels
{
    public const NAMES = ['M1' => 'Отличная', 'M2' => 'Хорошая', 'M3' => 'Средняя', 'M4' => 'Минимальная', 'M5' => 'Низкая'];

    public static function forAdvertisement(int $id): ?string
    {
        return DB::table('advertisement_margin_levels')->where('advertisement_id', $id)->value('margin_level');
    }

    public static function color(string $level): ?string
    {
        $partnerLevel = 'P'.substr($level, 1);
        return isset(self::NAMES[$level]) ? PartnershipLevels::LEVELS[$partnerLevel]['color'] : null;
    }
}
