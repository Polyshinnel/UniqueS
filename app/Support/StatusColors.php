<?php

namespace App\Support;

final class StatusColors
{
    private const COLORS = [
        'В работе' => ['#28A745', '#FFFFFF'],
        'В продаже' => ['#28A745', '#FFFFFF'],
        'Активное' => ['#28A745', '#FFFFFF'],
        'Актуализация' => ['#FFA500', '#FFFFFF'],
        'Ревизия' => ['#DC3545', '#FFFFFF'],
        'Не создано' => ['#DC3545', '#FFFFFF'],
        'Резерв' => ['#17A2B8', '#FFFFFF'],
        'Холд' => ['#FFE082', '#292929'],
        'Вторая очередь' => ['#6F42C1', '#FFFFFF'],
        'Отказ' => ['#8B6B4E', '#FFFFFF'],
        'Продано' => ['#6C757D', '#FFFFFF'],
        'Архив' => ['#6C757D', '#FFFFFF'],
    ];

    public static function for(?string $status): array
    {
        return self::COLORS[$status] ?? ['#6C757D', '#FFFFFF'];
    }

    public static function style(?string $status): string
    {
        [$background, $text] = self::for($status);

        return "background-color: {$background}; color: {$text};";
    }
}
