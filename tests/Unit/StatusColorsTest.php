<?php

namespace Tests\Unit;

use App\Support\StatusColors;
use PHPUnit\Framework\TestCase;

class StatusColorsTest extends TestCase
{
    public function test_status_palette(): void
    {
        $expected = [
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

        foreach ($expected as $status => $colors) {
            $this->assertSame($colors, StatusColors::for($status), $status);
            $this->assertSame("background-color: {$colors[0]}; color: {$colors[1]};", StatusColors::style($status));
        }
    }

    public function test_product_and_advertisement_colors_are_independent(): void
    {
        foreach ([
            ['В продаже', 'Не создано', '#28A745', '#DC3545'],
            ['Вторая очередь', 'Архив', '#6F42C1', '#6C757D'],
            ['Отказ', 'Архив', '#8B6B4E', '#6C757D'],
            ['Актуализация', 'Актуализация', '#FFA500', '#FFA500'],
            ['Ревизия', 'Ревизия', '#DC3545', '#DC3545'],
        ] as [$product, $advertisement, $productColor, $advertisementColor]) {
            $this->assertSame($productColor, StatusColors::for($product)[0]);
            $this->assertSame($advertisementColor, StatusColors::for($advertisement)[0]);
        }
    }
}
