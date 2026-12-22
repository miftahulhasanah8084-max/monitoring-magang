<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Jadwal extends Model
{
    protected $table = 'jadwal';
    protected $primaryKey = 'id_jadwal';

    protected $fillable = [
        'id_group', 'nama_jadwal', 'hari', 'jam_masuk', 'jam_pulang', 'created_by', 'updated_by',
    ];

    public function groupJadwal()
    {
        return $this->belongsTo(GroupJadwal::class, 'id_group', 'id_group');
    }

    public static function namaHari(int $hari): string
    {
        return [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat'][$hari] ?? '-';
    }
}
