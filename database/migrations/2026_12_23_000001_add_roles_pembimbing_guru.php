<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $roles = [
            ['id_role' => 3, 'nama_role' => 'pembimbing', 'created_at' => $now, 'updated_at' => $now],
            ['id_role' => 4, 'nama_role' => 'guru',       'created_at' => $now, 'updated_at' => $now],
        ];

        foreach ($roles as $role) {
            $exists = DB::table('role')->where('id_role', $role['id_role'])->exists();
            if (! $exists) {
                DB::table('role')->insert($role);
            }
        }
    }

    public function down(): void
    {
        DB::table('role')->whereIn('id_role', [3, 4])->delete();
    }
};
