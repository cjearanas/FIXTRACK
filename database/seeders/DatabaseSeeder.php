<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** The starter accounts (two administrators, one user, one maintenance staff). Change the passwords after the first login. */
    public function run(): void
    {
        $accounts = [
            // admin-ICTC: technology concerns (Computer / Network), manages the User and Maintenance Staff accounts
            ['role' => 'Administrator', 'last_name' => 'Admin', 'first_name' => 'admin-ICTC', 'mi' => '',
             'email' => 'admin@pcu.edu.ph', 'school_id' => 'ADMIN-001', 'department' => 'ICTC', 'password' => 'admin123'],
            // admin-GSO: every other concern (electrical, plumbing, cleaning ...), no User / Maintenance Staff pages
            ['role' => 'Administrator', 'last_name' => 'Admin', 'first_name' => 'admin-GSO', 'mi' => '',
             'email' => 'admingso@pcu.edu.ph', 'school_id' => 'ADMIN-002', 'department' => 'GSO', 'password' => 'gso12345'],
            ['role' => 'Student', 'last_name' => 'User', 'first_name' => 'User', 'mi' => 'U',
             'email' => 'user@pcu.edu.ph', 'school_id' => '2026-001', 'department' => 'COI', 'password' => 'user123'],
            ['role' => 'Staff', 'last_name' => 'maintenance', 'first_name' => 'Staff', 'mi' => 'M',
             'email' => 'mstaff@pcu.edu.ph', 'school_id' => 'STF-001', 'department' => 'GSO', 'password' => 'staff123'],
        ];

        foreach ($accounts as $a) {
            User::updateOrCreate(['email' => $a['email']], $a + ['contact' => '09XX-XXX-XXXX', 'active' => true]);
        }
    }
}