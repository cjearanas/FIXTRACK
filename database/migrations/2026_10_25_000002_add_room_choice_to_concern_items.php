<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // scope: 'all' = offered wherever its concern type is, 'selected' = only the rooms listed in concern_item_rooms
        Schema::table('concern_items', function (Blueprint $table) {
            $table->string('scope', 10)->default('all');
        });
        Schema::create('concern_item_rooms', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('item_id')->index();
            $table->unsignedBigInteger('room_id')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('concern_item_rooms');
        Schema::table('concern_items', function (Blueprint $table) {
            $table->dropColumn('scope');
        });
    }
};
