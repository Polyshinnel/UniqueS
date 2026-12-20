<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $statuses = DB::table('advertisement_statuses')->whereIn('name', ['В продаже', 'Ревизия'])->pluck('id', 'name');
        DB::table('advertisements')
            ->where('status_id', $statuses['В продаже'])
            ->where('manually_activated', false)
            ->update(['status_id' => $statuses['Ревизия']]);
    }

    public function down(): void
    {
        // Без истории перехода нельзя отличить исправленные записи от обычной ревизии.
    }
};
