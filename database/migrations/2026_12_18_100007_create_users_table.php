<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id('id_users');
            $table->foreignId('id_role')->constrained('role', 'id_role');
            // hanya diisi untuk akun siswa; satu siswa hanya punya satu akun
            $table->foreignId('id_siswa')->nullable()->unique()->constrained('siswa', 'id_siswa');
            // hanya diisi untuk akun guru, supaya guru hanya melihat siswa sekolahnya
            $table->foreignId('id_instansi')->nullable()->constrained('instansi', 'id_instansi');
            $table->string('nama', 100);
            $table->string('email')->unique();         // dipakai untuk login (kalau maunya username, ganti nama kolom ini)
            $table->string('password');                // disimpan dalam bentuk hash oleh Laravel
            $table->boolean('is_active')->default(true);
            $table->rememberToken();                   // untuk fitur "ingat saya" saat login
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
