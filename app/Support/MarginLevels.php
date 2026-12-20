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

    public static function descriptions(): array
    {
        $settings = DB::table('margin_classification_settings')->where('id', 1)->first();
        $format = static function (string $value): string {
            [$rubles, $kopecks] = explode('.', $value);
            $rubles = preg_replace('/\B(?=(\d{3})+(?!\d))/', ' ', $rubles);
            return $rubles.($kopecks === '00' ? '' : ','.$kopecks).' ₽';
        };
        $m1 = $format($settings->m1);
        $m2 = $format($settings->m2);
        $m3 = $format($settings->m3);
        $m4 = $format($settings->m4);
        $ranges = [
            'M1' => "от {$m1} включительно",
            'M2' => "от {$m2} включительно до {$m1} не включительно",
            'M3' => "от {$m3} включительно до {$m2} не включительно",
            'M4' => "от {$m4} включительно до {$m3} не включительно",
            'M5' => "менее {$m4}",
        ];
        $descriptions = [];
        foreach ($ranges as $level => $range) {
            $descriptions[$level] = $level.' — '.self::NAMES[$level].'. Потенциальная маржа (цена продажи минус цена закупки): '.$range.'.';
        }
        return $descriptions;
    }

    public static function presentation(?string $level, array $descriptions): array
    {
        return [
            'level' => $level,
            'label' => $level ? 'Уровень '.$level.' — '.self::NAMES[$level] : 'M не определён',
            'description' => $level ? $descriptions[$level] : 'Укажите закупочную и продажную цены.',
            'color' => $level ? self::color($level) : null,
        ];
    }

    public static function color(string $level): ?string
    {
        $partnerLevel = 'P'.substr($level, 1);
        return isset(self::NAMES[$level]) ? PartnershipLevels::LEVELS[$partnerLevel]['color'] : null;
    }
}
