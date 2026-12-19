<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presensi', function (Blueprint $table) {
            $table->id('id_presensi');
            $table->foreignId('id_siswa')->constrained('siswa', 'id_siswa');
            $table->foreignId('id_jadwal')->constrained('jadwal', 'id_jadwal');
            $table->date('tanggal');
            $table->time('jam_masuk')->nullable();     // absen datang
            $table->string('foto_masuk')->nullable();  // alamat file foto
            $table->time('jam_pulang')->nullable();    // absen pulang
            $table->string('foto_pulang')->nullable();
            $table->string('alasan', 2)->nullable();   // I = izin, S = sakit, TK = tanpa keterangan
            $table->string('bukti_surat')->nullable();
            $table->text('keterangan')->nullable();
            $table->tinyInteger('status')->nullable(); // 0 = menunggu, 1 = setuju, 2 = tolak
            $table->foreignId('id_penyetuju')->nullable()->constrained('users', 'id_users');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['id_siswa', 'tanggal']);   // satu siswa hanya punya satu baris per hari
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presensi');
    }
};
