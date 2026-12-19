<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jurnal', function (Blueprint $table) {
            $table->id('id_jurnal');
            $table->foreignId('id_siswa')->constrained('siswa', 'id_siswa');
            $table->date('tanggal');
            $table->text('kegiatan');
            $table->text('catatan_pembimbing')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['id_siswa', 'tanggal']);   // satu jurnal per siswa per hari
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jurnal');
    }
};
