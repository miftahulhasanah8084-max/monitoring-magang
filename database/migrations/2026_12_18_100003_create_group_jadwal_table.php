<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_jadwal', function (Blueprint $table) {
            $table->id('id_group');                    // 1 = normal, 2 = ramadhan (diisi lewat seeder)
            $table->string('nama_group', 50);
            $table->date('tanggal_mulai')->nullable();   // kosong untuk jadwal normal
            $table->date('tanggal_selesai')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_jadwal');
    }
};
