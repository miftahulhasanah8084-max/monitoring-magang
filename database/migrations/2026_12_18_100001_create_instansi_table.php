<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // up() = dijalankan saat "php artisan migrate": membuat tabel
    public function up(): void
    {
        Schema::create('instansi', function (Blueprint $table) {
            $table->id('id_instansi');                 // kunci utama, angka naik sendiri (1, 2, 3, ...)
            $table->string('nama_instansi', 150);      // teks maksimal 150 huruf
            $table->tinyInteger('jenis');              // 1 = sekolah, 2 = universitas
            $table->unsignedBigInteger('created_by')->nullable(); // akun yang membuat data
            $table->unsignedBigInteger('updated_by')->nullable(); // akun yang terakhir mengubah
            $table->timestamps();                      // created_at dan updated_at, diisi otomatis
        });
    }

    // down() = dijalankan saat rollback: menghapus tabel
    public function down(): void
    {
        Schema::dropIfExists('instansi');
    }
};
