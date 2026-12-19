<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('siswa', function (Blueprint $table) {
            $table->id('id_siswa');
            $table->string('nis', 30);                 // NIS untuk siswa, NIM untuk mahasiswa
            $table->string('nama_siswa', 100);
            $table->foreignId('id_instansi')->constrained('instansi', 'id_instansi');
            $table->string('email')->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->string('instagram', 50)->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('siswa');
    }
};
