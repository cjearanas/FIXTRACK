<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Two administrator accounts: admin-ICTC (the original admin, technology concerns, manages accounts)
 * and admin-GSO (all other concerns, no User / Maintenance Staff pages).
 * Runs on an existing database too, so no data is lost. Nothing is touched if the accounts were changed already.
 */
return new class extends Migration
{
    public function up(): void
    {
        // the original admin keeps its email and password; it becomes the ICTC admin
        DB::table('users')->where('email', 'admin@pcu.edu.ph')->where('first_name', 'Admin')->update([
            'first_name' => 'admin-ICTC',
            'department' => 'ICTC',
        ]);

        if (!DB::table('users')->where('email', 'admingso@pcu.edu.ph')->exists()) {
            DB::table('users')->insert([
                'role'       => 'Administrator',
                'last_name'  => 'Admin',
                'first_name' => 'admin-GSO',
                'mi'         => '',
                'email'      => 'admingso@pcu.edu.ph',
                'school_id'  => 'ADMIN-002',
                'department' => 'GSO',
                'contact'    => '09XX-XXX-XXXX',
                'active'     => 1,
                'password'   => Hash::make('gso12345'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('users')->where('email', 'admingso@pcu.edu.ph')->delete();
        DB::table('users')->where('email', 'admin@pcu.edu.ph')->update(['first_name' => 'Admin']);
    }
};
