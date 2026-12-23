<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('role')->insert([
            ['id_role' => 1, 'nama_role' => 'super_admin', 'created_at' => now(), 'updated_at' => now()],
            ['id_role' => 2, 'nama_role' => 'siswa',       'created_at' => now(), 'updated_at' => now()],
            ['id_role' => 3, 'nama_role' => 'pembimbing', 'created_at' => now(), 'updated_at' => now()],
            ['id_role' => 4, 'nama_role' => 'guru',       'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('users')->insert([
            'id_role' => 1,
            'nama' => 'Super Admin',
            'email' => 'admin@gmail.com',
            'password' => Hash::make('password123'),
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}