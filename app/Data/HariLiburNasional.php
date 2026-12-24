<?php

namespace App\Data;

/**
 * Katalog tanggal merah Indonesia (libur nasional & cuti bersama).
 *
 * 2026 : resmi sesuai SKB 3 Menteri No. 1497/2025, No. 2/2025, No. 5/2025
 *        (sumber: setneg.go.id, 19 September 2025).
 * 2027 : resmi sesuai SKB 3 Menteri No. 1205/2026, No. 3/2026, No. 2/2026
 *        (sumber: setneg.go.id, 15 September 2026).
 * 2028–2030: proyeksi karena SKB 3 Menteri untuk tahun tersebut belum terbit;
 *        tanggal keagamaan dapat bergeser setelah penetapan resmi.
 */
class HariLiburNasional
{
    public static function tahunTersedia(): array
    {
        return [2026, 2027, 2028, 2029, 2030];
    }

    public static function semua(): array
    {
        $daftar = [];

        foreach (self::data() as $tahun => $entri) {
            $status = in_array($tahun, [2026, 2027], true) ? 'resmi' : 'proyeksi';
            foreach ($entri as $item) {
                $daftar[] = [
                    'tanggal' => sprintf('%04d-%02d-%02d', $tahun, $item[0], $item[1]),
                    'keterangan' => $item[2],
                    'jenis' => $item[3] ?? 'nasional',
                    'status' => $status,
                    'tahun' => $tahun,
                ];
            }
        }

        usort($daftar, fn (array $a, array $b) => strcmp($a['tanggal'], $b['tanggal']));

        return $daftar;
    }

    public static function untukTahun(int $tahun): array
    {
        return array_values(array_filter(self::semua(), fn (array $item) => $item['tahun'] === $tahun));
    }

    /**
     * [bulan, hari, keterangan, jenis]
     */
    private static function data(): array
    {
        return [
            2026 => [
                [1, 1, 'Tahun Baru 2026 Masehi'],
                [1, 16, 'Isra Mikraj Nabi Muhammad SAW'],
                [2, 16, 'Cuti Bersama Tahun Baru Imlek 2577 Kongzili', 'cuti'],
                [2, 17, 'Tahun Baru Imlek 2577 Kongzili'],
                [3, 18, 'Cuti Bersama Hari Suci Nyepi', 'cuti'],
                [3, 19, 'Hari Suci Nyepi (Tahun Baru Saka 1948)'],
                [3, 20, 'Cuti Bersama Hari Raya Idul Fitri 1447 H', 'cuti'],
                [3, 21, 'Idulfitri 1447 Hijriah'],
                [3, 22, 'Idulfitri 1447 Hijriah'],
                [3, 23, 'Cuti Bersama Hari Raya Idul Fitri 1447 H', 'cuti'],
                [3, 24, 'Cuti Bersama Hari Raya Idul Fitri 1447 H', 'cuti'],
                [4, 3, 'Wafat Yesus Kristus'],
                [4, 5, 'Hari Kebangkitan Yesus Kristus (Paskah)'],
                [5, 1, 'Hari Buruh Internasional'],
                [5, 14, 'Kenaikan Yesus Kristus'],
                [5, 15, 'Cuti Bersama Kenaikan Yesus Kristus', 'cuti'],
                [5, 27, 'Iduladha 1447 Hijriah'],
                [5, 28, 'Cuti Bersama Hari Raya Idul Adha 1447 H', 'cuti'],
                [5, 31, 'Hari Raya Waisak 2570 BE'],
                [6, 1, 'Hari Lahir Pancasila'],
                [6, 16, '1 Muharam Tahun Baru Islam 1448 H'],
                [8, 17, 'Proklamasi Kemerdekaan'],
                [8, 25, 'Maulid Nabi Muhammad SAW'],
                [12, 24, 'Cuti Bersama Kelahiran Yesus Kristus (Natal)', 'cuti'],
                [12, 25, 'Kelahiran Yesus Kristus (Natal)'],
            ],
            2027 => [
                [1, 1, 'Tahun Baru 2027 Masehi'],
                [1, 5, 'Isra Mikraj Nabi Muhammad saw.'],
                [2, 5, 'Cuti Bersama Tahun Baru Imlek 2578 Kongzili', 'cuti'],
                [2, 6, 'Tahun Baru Imlek 2578 Kongzili'],
                [3, 8, 'Hari Suci Nyepi (Tahun Baru Saka 1949)'],
                [3, 9, 'Cuti Bersama Hari Raya Idulfitri 1448 Hijriah', 'cuti'],
                [3, 10, 'Idulfitri 1448 Hijriah'],
                [3, 11, 'Idulfitri 1448 Hijriah'],
                [3, 12, 'Cuti Bersama Hari Raya Idulfitri 1448 Hijriah', 'cuti'],
                [3, 15, 'Cuti Bersama Hari Raya Idulfitri 1448 Hijriah', 'cuti'],
                [3, 25, 'Cuti Bersama Wafat Yesus Kristus', 'cuti'],
                [3, 26, 'Wafat Yesus Kristus'],
                [3, 28, 'Hari Kebangkitan Yesus Kristus (Paskah)'],
                [5, 1, 'Hari Buruh Internasional'],
                [5, 6, 'Kenaikan Yesus Kristus'],
                [5, 17, 'Iduladha 1448 Hijriah'],
                [5, 18, 'Cuti Bersama Iduladha 1448 H', 'cuti'],
                [5, 19, 'Cuti Bersama Hari Raya Waisak 2571 BE', 'cuti'],
                [5, 20, 'Hari Raya Waisak 2571 BE'],
                [6, 1, 'Hari Lahir Pancasila'],
                [6, 6, '1 Muharam Tahun Baru Islam 1449 Hijriah'],
                [8, 15, 'Maulid Nabi Muhammad SAW'],
                [8, 17, 'Proklamasi Kemerdekaan'],
                [12, 24, 'Cuti Bersama Kelahiran Yesus Kristus (Natal)', 'cuti'],
                [12, 25, 'Kelahiran Yesus Kristus (Natal)'],
                [12, 26, 'Isra Mikraj Nabi Muhammad saw.'],
            ],
            2028 => [
                [1, 1, 'Tahun Baru Masehi'],
                [1, 26, 'Tahun Baru Imlek 2579 Kongzili'],
                [2, 27, 'Hari Raya Idul Fitri 1449 H'],
                [2, 28, 'Hari Raya Idul Fitri 1449 H'],
                [3, 26, 'Hari Suci Nyepi (Tahun Baru Saka 1950)'],
                [4, 14, 'Wafat Isa Almasih'],
                [4, 16, 'Kebangkitan Yesus Kristus (Paskah)'],
                [5, 1, 'Hari Buruh Internasional'],
                [5, 5, 'Hari Raya Idul Adha 1449 H'],
                [5, 9, 'Hari Raya Waisak 2572'],
                [5, 25, 'Kenaikan Isa Almasih'],
                [5, 26, 'Tahun Baru Islam 1450 H'],
                [6, 1, 'Hari Lahir Pancasila'],
                [8, 4, 'Maulid Nabi Muhammad SAW'],
                [8, 17, 'Hari Kemerdekaan RI'],
                [12, 14, 'Isra Miraj Nabi Muhammad SAW'],
                [12, 25, 'Hari Raya Natal'],
            ],
            2029 => [
                [1, 1, 'Tahun Baru Masehi'],
                [2, 13, 'Tahun Baru Imlek 2580 Kongzili'],
                [2, 15, 'Hari Raya Idul Fitri 1450 H'],
                [2, 16, 'Hari Raya Idul Fitri 1450 H'],
                [3, 15, 'Hari Suci Nyepi (Tahun Baru Saka 1951)'],
                [3, 30, 'Wafat Isa Almasih'],
                [4, 1, 'Kebangkitan Yesus Kristus (Paskah)'],
                [4, 24, 'Hari Raya Idul Adha 1450 H'],
                [5, 1, 'Hari Buruh Internasional'],
                [5, 10, 'Kenaikan Isa Almasih'],
                [5, 15, 'Tahun Baru Islam 1451 H'],
                [5, 28, 'Hari Raya Waisak 2573'],
                [6, 1, 'Hari Lahir Pancasila'],
                [7, 24, 'Maulid Nabi Muhammad SAW'],
                [8, 17, 'Hari Kemerdekaan RI'],
                [12, 4, 'Isra Miraj Nabi Muhammad SAW'],
                [12, 25, 'Hari Raya Natal'],
            ],
            2030 => [
                [1, 1, 'Tahun Baru Masehi'],
                [2, 2, 'Tahun Baru Imlek 2581 Kongzili'],
                [2, 4, 'Hari Raya Idul Fitri 1451 H'],
                [2, 5, 'Hari Raya Idul Fitri 1451 H'],
                [3, 5, 'Hari Suci Nyepi (Tahun Baru Saka 1952)'],
                [4, 13, 'Hari Raya Idul Adha 1451 H'],
                [4, 19, 'Wafat Isa Almasih'],
                [4, 21, 'Kebangkitan Yesus Kristus (Paskah)'],
                [5, 1, 'Hari Buruh Internasional'],
                [5, 3, 'Tahun Baru Hijriyah 1452 H'],
                [5, 17, 'Hari Raya Waisak 2574'],
                [5, 30, 'Kenaikan Isa Almasih'],
                [6, 1, 'Hari Lahirnya Pancasila'],
                [7, 15, 'Maulid Nabi Muhammad SAW'],
                [8, 17, 'Hari Kemerdekaan RI'],
                [11, 23, 'Isra Mi’raj Nabi Muhammad SAW'],
                [12, 25, 'Hari Raya Natal'],
            ],
        ];
    }
}
