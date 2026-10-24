<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // CCTV: a technology item (ICTC) offered for stairs, elevators and hallways
        $type = DB::table('concern_types')->where('name', 'Device / Network')->first();
        if ($type && !DB::table('concern_items')->where('type_id', $type->id)->where('name', 'CCTV')->exists()) {
            $now = now()->format('Y-m-d H:i:s');
            DB::table('concern_items')->insert([
                'type_id' => $type->id, 'name' => 'CCTV', 'base' => 'CCTV', 'active' => true,
                'sort' => (int) DB::table('concern_items')->where('type_id', $type->id)->max('sort') + 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('concern_items')->where('base', 'CCTV')->delete();
    }
};
