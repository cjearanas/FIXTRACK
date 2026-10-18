<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('reports')->where('type', 'Computer / Network')->update(['type' => 'Device / Network']);
    }

    public function down(): void
    {
        DB::table('reports')->where('type', 'Device / Network')->update(['type' => 'Computer / Network']);
    }
};
