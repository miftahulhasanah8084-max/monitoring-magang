<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GroupJadwal extends Model
{
    protected $table = 'group_jadwal';
    protected $primaryKey = 'id_group';

    protected $fillable = [
        'nama_group', 'tanggal_mulai', 'tanggal_selesai', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function jadwal()
    {
        return $this->hasMany(Jadwal::class, 'id_group', 'id_group');
    }
}
