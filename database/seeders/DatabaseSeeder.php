<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** The three starter accounts. Change the passwords after the first login. */
    public function run(): void
    {
        $accounts = [
            ['role' => 'Administrator', 'last_name' => 'Admin', 'first_name' => 'Admin', 'mi' => '',
             'email' => 'admin@pcu.edu.ph', 'school_id' => 'ADMIN-001', 'department' => 'ICTC', 'password' => 'admin123'],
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
