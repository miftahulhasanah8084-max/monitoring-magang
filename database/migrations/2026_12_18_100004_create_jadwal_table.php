<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal', function (Blueprint $table) {
            $table->id('id_jadwal');
            // menunjuk ke tabel group_jadwal, kolom id_group
            $table->foreignId('id_group')->constrained('group_jadwal', 'id_group');
            $table->string('nama_jadwal', 50);         // contoh: Senin normal
            $table->tinyInteger('hari');               // 1 = Senin sampai 5 = Jumat
            $table->time('jam_masuk');                 // contoh: 07:30
            $table->time('jam_pulang');                // contoh: 16:00
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['id_group', 'hari']);      // satu group hanya boleh punya satu jadwal per hari
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal');
    }
};
