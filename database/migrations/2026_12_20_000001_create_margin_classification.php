<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('margin_classification_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            foreach (['m1', 'm2', 'm3', 'm4'] as $level) {
                $table->decimal($level, 15, 2);
            }
            $table->timestamps();
        });
        DB::table('margin_classification_settings')->insert([
            'id' => 1, 'm1' => '300000.00', 'm2' => '150000.00',
            'm3' => '80000.00', 'm4' => '50000.00',
        ]);
        Schema::table('advertisements', function (Blueprint $table) {
            $table->decimal('adv_price', 15, 2)->nullable()->change();
        });
        DB::statement("CREATE OR REPLACE VIEW advertisement_margin_levels AS
            SELECT a.id AS advertisement_id,
                CASE
                    WHEN a.adv_price IS NULL OR p.purchase_price IS NULL THEN NULL
                    WHEN a.adv_price - p.purchase_price >= s.m1 THEN 'M1'
                    WHEN a.adv_price - p.purchase_price >= s.m2 THEN 'M2'
                    WHEN a.adv_price - p.purchase_price >= s.m3 THEN 'M3'
                    WHEN a.adv_price - p.purchase_price >= s.m4 THEN 'M4'
                    ELSE 'M5'
                END AS margin_level
            FROM advertisements a
            LEFT JOIN products p ON p.id = a.product_id
            CROSS JOIN margin_classification_settings s WHERE s.id = 1");
    }

    public function down(): void
    {
        if (DB::table('advertisements')->whereNull('adv_price')->exists()) {
            throw new \RuntimeException('Невозможно откатить миграцию: есть объявления без продажной цены.');
        }
        DB::statement('DROP VIEW IF EXISTS advertisement_margin_levels');
        Schema::dropIfExists('margin_classification_settings');
        Schema::table('advertisements', function (Blueprint $table) {
            $table->decimal('adv_price', 15, 2)->nullable(false)->change();
        });
    }
};
