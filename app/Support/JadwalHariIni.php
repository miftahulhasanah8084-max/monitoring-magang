<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class JadwalHariIni
{
    public static function untuk(Carbon $hariIni): array
    {
        $tanggal = $hariIni->toDateString();
        $hari = (int) $hariIni->format('N'); // 1 = Senin ... 7 = Minggu

        $libur = DB::table('hari_libur')->where('tanggal', $tanggal)->first();

        $group = DB::table('group_jadwal')
            ->where(function ($q) use ($tanggal) {
                $q->whereNull('tanggal_mulai')->orWhere('tanggal_mulai', '<=', $tanggal);
            })
            ->where(function ($q) use ($tanggal) {
                $q->whereNull('tanggal_selesai')->orWhere('tanggal_selesai', '>=', $tanggal);
            })
            ->orderByDesc('id_group')
            ->first() ?? DB::table('group_jadwal')->orderBy('id_group')->first();

        $jadwal = null;
        if ($group && $hari <= 5 && ! $libur) {
            $jadwal = DB::table('jadwal')
                ->where('id_group', $group->id_group)
                ->where('hari', $hari)
                ->first();
        }

        return [
            'tanggal' => $tanggal,
            'hari' => $hari,
            'libur' => $libur,
            'group' => $group,
            'jadwal' => $jadwal,
        ];
    }

    public static function jam($nilai): string
    {
        return $nilai ? str_replace(':', '.', substr($nilai, 0, 5)) : '-';
    }
}
