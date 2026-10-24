<?php

use App\Support\Campus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Concern types and their items (edited on the Facilities page)
        Schema::create('concern_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 40)->unique();
            $table->string('department', 10)->default('GSO');      // ICTC or GSO: who handles this type
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
        Schema::create('concern_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('type_id')->index();
            $table->string('name', 50);
            $table->string('base', 50)->nullable();               // the original name of a standard item (null = added by an admin)
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        $now = now()->format('Y-m-d H:i:s');
        $ts = 0;
        foreach (Campus::seedTypes() as $name => [$dept, $items]) {
            $tid = DB::table('concern_types')->insertGetId(['name' => $name, 'department' => $dept, 'active' => true, 'sort' => ++$ts, 'created_at' => $now, 'updated_at' => $now]);
            $is = 0;
            foreach ($items as $item) {
                DB::table('concern_items')->insert(['type_id' => $tid, 'name' => $item, 'base' => $item, 'active' => true, 'sort' => ++$is, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        // Stairs and Hallway on every floor, Elevator in the New Academic Building (remove the ones that do not exist)
        $add = function (int $floorId, string $name) use ($now) {
            if (DB::table('rooms')->where('floor_id', $floorId)->where('name', $name)->exists()) {
                return;
            }
            $sort = (int) DB::table('rooms')->where('floor_id', $floorId)->max('sort') + 1;
            DB::table('rooms')->insert(['floor_id' => $floorId, 'name' => $name, 'active' => true, 'sort' => $sort, 'created_at' => $now, 'updated_at' => $now]);
        };
        foreach (DB::table('floors')->where('name', '!=', 'College Grounds')->get() as $f) {
            $b = DB::table('buildings')->where('id', $f->building_id)->first();
            $add((int) $f->id, 'Stairs');
            $add((int) $f->id, 'Hallway');
            if ($b && $b->name === 'New Academic Building') {
                $add((int) $f->id, 'Elevator');
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('concern_items');
        Schema::dropIfExists('concern_types');
    }
};
