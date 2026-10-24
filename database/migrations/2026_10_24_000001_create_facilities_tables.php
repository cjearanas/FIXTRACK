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
        // Facilities: buildings -> floors -> rooms. "active" = shown on Report an Issue.
        Schema::create('buildings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('photo', 120)->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
        Schema::create('floors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('building_id')->index();
            $table->string('name', 40);
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('floor_id')->index();
            $table->string('name', 120);
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        // Start with the campus that was built into the system, so nothing is lost
        $now = now()->format('Y-m-d H:i:s');
        $bs = 0;
        foreach (Campus::defaultLayout() as $building => $floors) {
            $bid = DB::table('buildings')->insertGetId(['name' => $building, 'active' => true, 'sort' => ++$bs, 'created_at' => $now, 'updated_at' => $now]);
            $fs = 0;
            foreach ($floors as $floor => $rooms) {
                $fid = DB::table('floors')->insertGetId(['building_id' => $bid, 'name' => $floor, 'active' => true, 'sort' => ++$fs, 'created_at' => $now, 'updated_at' => $now]);
                $rs = 0;
                foreach (array_values(array_unique($rooms)) as $room) {
                    DB::table('rooms')->insert(['floor_id' => $fid, 'name' => $room, 'active' => true, 'sort' => ++$rs, 'created_at' => $now, 'updated_at' => $now]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('floors');
        Schema::dropIfExists('buildings');
    }
};
