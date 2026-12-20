<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('companies', 'partnership_level')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->enum('partnership_level', ['P1', 'P2', 'P3', 'P4', 'P5'])->default('P3');
            });
        }

        DB::table('companies')->whereNull('partnership_level')->update(['partnership_level' => 'P3']);
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('partnership_level');
        });
    }
};
