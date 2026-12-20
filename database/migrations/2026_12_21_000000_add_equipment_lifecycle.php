<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dateTime('status_entered_at')->nullable()->index();
            $table->dateTime('sale_cycle_started_at')->nullable()->index();
            $table->dateTime('actualization_started_at')->nullable()->index();
        });
        Schema::table('advertisements', function (Blueprint $table) {
            $table->boolean('manually_activated')->nullable();
        });
        Schema::table('product_actions', function (Blueprint $table) {
            $table->string('title')->nullable();
            $table->string('lifecycle_type')->nullable();
        });

        DB::table('product_statuses')->insert(['name' => 'Актуализация', 'color' => '#FFA500', 'active' => true, 'must_active_adv' => false, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('advertisement_statuses')->insert(['name' => 'Актуализация', 'color' => '#FFA500', 'is_published' => true, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('product_statuses')->where('name', 'Ревизия')->update(['color' => '#DC3545']);
        DB::table('advertisement_statuses')->where('name', 'Ревизия')->update(['color' => '#DC3545']);
    }

    public function down(): void
    {
        DB::table('product_statuses')->where('name', 'Ревизия')->update(['color' => '#FFA500']);
        DB::table('advertisement_statuses')->where('name', 'Ревизия')->update(['color' => '#FFA500']);
        DB::table('product_statuses')->where('name', 'Актуализация')->delete();
        DB::table('advertisement_statuses')->where('name', 'Актуализация')->delete();
        Schema::table('product_actions', fn (Blueprint $table) => $table->dropColumn(['title', 'lifecycle_type']));
        Schema::table('advertisements', fn (Blueprint $table) => $table->dropColumn('manually_activated'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['status_entered_at', 'sale_cycle_started_at', 'actualization_started_at']));
    }
};
