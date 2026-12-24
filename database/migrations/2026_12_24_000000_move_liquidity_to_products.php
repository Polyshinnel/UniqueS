<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $conflicts = DB::table('advertisements')->whereNotNull('product_id')->whereNotNull('liquidity_level')
            ->select('product_id')->groupBy('product_id')->havingRaw('COUNT(DISTINCT liquidity_level) > 1')->pluck('product_id');
        if ($conflicts->isNotEmpty()) {
            throw new \RuntimeException('Противоречивые оценки L у товаров: '.$conflicts->implode(', '));
        }
        $orphaned = DB::table('advertisements as a')->leftJoin('products as p', 'p.id', '=', 'a.product_id')
            ->whereNotNull('a.liquidity_level')->whereNull('p.id')->pluck('a.id');
        if ($orphaned->isNotEmpty()) {
            throw new \RuntimeException('Оценки L объявлений без товара: '.$orphaned->implode(', '));
        }
        if (Schema::hasColumn('products', 'liquidity_level')) {
            $mismatches = DB::table('advertisements as a')->join('products as p', 'p.id', '=', 'a.product_id')
                ->whereNotNull('a.liquidity_level')->whereNotNull('p.liquidity_level')
                ->whereColumn('a.liquidity_level', '<>', 'p.liquidity_level')->distinct()->pluck('p.id');
            if ($mismatches->isNotEmpty()) {
                throw new \RuntimeException('Различающиеся оценки L товаров и объявлений: '.$mismatches->implode(', '));
            }
        }
        if (!Schema::hasColumn('products', 'liquidity_level')) {
            Schema::table('products', fn (Blueprint $table) => $table->string('liquidity_level', 2)->nullable());
        }
        DB::transaction(function () {
            DB::statement("UPDATE products p SET p.liquidity_level = (SELECT MAX(a.liquidity_level) FROM advertisements a WHERE a.product_id = p.id AND a.liquidity_level IS NOT NULL) WHERE p.liquidity_level IS NULL AND EXISTS (SELECT 1 FROM advertisements a WHERE a.product_id = p.id AND a.liquidity_level IS NOT NULL)");
            DB::table('products')->whereNull('liquidity_level')->update(['liquidity_level' => 'L3']);
        });
        Schema::table('advertisements', fn (Blueprint $table) => $table->dropColumn('liquidity_level'));
    }

    public function down(): void
    {
        if (!Schema::hasColumn('advertisements', 'liquidity_level')) {
            Schema::table('advertisements', fn (Blueprint $table) => $table->string('liquidity_level', 2)->nullable());
        }
        DB::statement('UPDATE advertisements a JOIN products p ON p.id = a.product_id SET a.liquidity_level = p.liquidity_level');
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('liquidity_level'));
    }
};
