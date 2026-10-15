<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();             // RPT-001
            $table->string('type', 40);                       // concern type
            $table->string('item', 60)->default('');
            $table->string('building', 60);
            $table->string('floor', 40);
            $table->string('room', 120);
            $table->string('location', 255);
            $table->text('description')->nullable();
            $table->json('files')->nullable();                // photos / videos from the reporters
            $table->json('notes')->nullable();                // extra descriptions from later reporters
            $table->json('reporters')->nullable();            // user ids
            $table->unsignedInteger('count')->default(1);     // how many people reported it
            $table->string('status', 20)->default('Under Review')->index();
            $table->date('filed_on');
            $table->date('last_reported_on');
            $table->unsignedBigInteger('assigned_to')->nullable()->index();
            $table->date('assigned_on')->nullable();
            $table->unsignedBigInteger('request_from')->nullable();   // staff who asked to take the task
            $table->json('resolve_request')->nullable();      // finished work waiting for the admin
            $table->date('sent_back_on')->nullable();
            $table->date('resolved_on')->nullable();
            $table->json('proof')->nullable();                // proof of work (kept after resolving)
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
