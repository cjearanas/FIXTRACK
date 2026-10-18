<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // TV is technology now, so old TV reports go to ICTC
        DB::table('reports')->where('type', 'Electrical')->where('item', 'TV')
            ->update(['type' => 'Computer / Network']);
        // the whole "computer" is now split into equipment
        DB::table('reports')->where('type', 'Computer / Network')->whereIn('item', ['Desktop Computer', 'Computer'])
            ->update(['item' => 'System Unit (CPU)']);
    }

    public function down(): void
    {
    }
};
