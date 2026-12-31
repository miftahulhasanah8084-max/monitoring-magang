<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PemantauanController extends Controller
{
    private const TAB = ['absen', 'izin', 'jurnal', 'rekap'];

    public function index(Request $request)
    {
        Carbon::setLocale('id');

        $tab = in_array($request->query('tab'), self::TAB, true) ? $request->query('tab') : 'absen';
        $bulanInput = $request->query('bulan');
        try {
            $bulan = ($bulanInput && preg_match('/^\d{4}-\d{2}$/', $bulanInput))
                ? Carbon::createFromFormat('!Y-m', $bulanInput)->startOfMonth()
                : Carbon::now()->startOfMonth();
        } catch (\Throwable) {
            $bulan = Carbon::now()->startOfMonth();
        }
        $q = trim((string) $request->query('q'));

        $opsiBulan = [];
        for ($t = 2026; $t <= 2030; $t++) {
            for ($b = 1; $b <= 12; $b++) {
                $c = Carbon::create($t, $b, 1);
                $opsiBulan[] = ['nilai' => $c->format('Y-m'), 'label' => $c->translatedFormat('F Y')];
            }
        }

        $mulai = $bulan->copy()->startOfMonth()->toDateString();
        $selesai = $bulan->copy()->endOfMonth()->toDateString();

        $basePresensi = DB::table('presensi as p')
            ->join('siswa as s', 's.id_siswa', '=', 'p.id_siswa')
            ->leftJoin('instansi as i', 'i.id_instansi', '=', 's.id_instansi')
            ->select(
                'p.id_presensi', 'p.id_siswa', 'p.tanggal', 'p.jam_masuk', 'p.jam_pulang',
                'p.foto_masuk', 'p.foto_pulang', 'p.alasan', 'p.bukti_surat', 'p.keterangan', 'p.status',
                's.nama_siswa', 's.nis', 'i.nama_instansi'
            );

        $queryCari = function ($query) use ($q) {
            if ($q !== '') {
                $query->where(function ($w) use ($q) {
                    $w->where('s.nama_siswa', 'like', '%' . $q . '%')
                        ->orWhere('s.nis', 'like', '%' . $q . '%');
                });
            }
        };

        $absen = (clone $basePresensi)
            ->whereBetween('p.tanggal', [$mulai, $selesai])
            ->when(true, $queryCari)
            ->orderByDesc('p.tanggal')
            ->orderByDesc('p.id_presensi')
            ->get()
            ->map(fn ($r) => $this->formatAbsen($r))
            ->all();

        $izin = (clone $basePresensi)
            ->whereIn('p.alasan', ['I', 'S'])
            ->when(true, $queryCari)
            ->orderByDesc('p.tanggal')
            ->orderByDesc('p.id_presensi')
            ->get()
            ->map(fn ($r) => $this->formatIzin($r))
            ->all();

        $jurnal = DB::table('jurnal as j')
            ->join('siswa as s', 's.id_siswa', '=', 'j.id_siswa')
            ->leftJoin('instansi as i', 'i.id_instansi', '=', 's.id_instansi')
            ->select('j.id_jurnal', 'j.id_siswa', 'j.tanggal', 'j.kegiatan', 'j.foto', 'j.catatan_pembimbing',
                's.nama_siswa', 's.nis', 'i.nama_instansi')
            ->whereBetween('j.tanggal', [$mulai, $selesai])
            ->when(true, function ($query) use ($q) {
                if ($q !== '') {
                    $query->where(function ($w) use ($q) {
                        $w->where('s.nama_siswa', 'like', '%' . $q . '%')
                            ->orWhere('s.nis', 'like', '%' . $q . '%');
                    });
                }
            })
            ->orderByDesc('j.tanggal')
            ->orderByDesc('j.id_jurnal')
            ->get()
            ->map(function ($r) {
                $t = Carbon::parse($r->tanggal);
                return [
                    'id_jurnal' => (int) $r->id_jurnal,
                    'id_siswa' => (int) $r->id_siswa,
                    'tanggal' => $t->toDateString(),
                    'tanggal_label' => $t->translatedFormat('d M Y'),
                    'nama_siswa' => $r->nama_siswa,
                    'nis' => $r->nis,
                    'nama_instansi' => $r->nama_instansi,
                    'kegiatan' => $r->kegiatan,
                    'foto' => $r->foto ? asset('foto-jurnal/' . $r->foto) : null,
                    'catatan_pembimbing' => $r->catatan_pembimbing,
                ];
            })
            ->all();

        $namaInstansi = DB::table('instansi')->pluck('nama_instansi', 'id_instansi');
        $presensiBulan = DB::table('presensi')->whereBetween('tanggal', [$mulai, $selesai])->get()->groupBy('id_siswa');
        $jurnalBulan = DB::table('jurnal')->whereBetween('tanggal', [$mulai, $selesai])->get()->countBy('id_siswa');

        $rekap = DB::table('siswa')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nama_siswa', 'like', '%' . $q . '%')->orWhere('nis', 'like', '%' . $q . '%');
                });
            })
            ->orderBy('nama_siswa')
            ->get()
            ->map(function ($s) use ($presensiBulan, $jurnalBulan, $namaInstansi) {
                $baris = $presensiBulan->get($s->id_siswa, collect());
                return [
                    'id_siswa' => (int) $s->id_siswa,
                    'nama_siswa' => $s->nama_siswa,
                    'nis' => $s->nis,
                    'nama_instansi' => $namaInstansi->get($s->id_instansi),
                    'hadir' => $baris->filter(fn ($p) => ! $p->alasan && $p->jam_masuk)->count(),
                    'izin' => $baris->filter(fn ($p) => $p->alasan === 'I')->count(),
                    'sakit' => $baris->filter(fn ($p) => $p->alasan === 'S')->count(),
                    'tanpa_ket' => $baris->filter(fn ($p) => $p->alasan === 'TK')->count(),
                    'jurnal' => (int) ($jurnalBulan->get($s->id_siswa, 0) ?? 0),
                ];
            })
            ->all();

        $bulanLabel = $bulan->translatedFormat('F Y');

        return view('pemantauan.index', compact(
            'tab', 'bulan', 'bulanLabel', 'opsiBulan', 'q', 'absen', 'izin', 'jurnal', 'rekap'
        ));
    }

    public function putuskanIzin(Request $request, int $presensi): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'integer', 'in:1,2'],
        ], [
            'status.required' => 'Pilih setujui atau tolak.',
            'status.in' => 'Status tidak valid.',
        ]);

        $baris = DB::table('presensi')->where('id_presensi', $presensi)->first();
        if (! $baris || ! in_array($baris->alasan, ['I', 'S'], true)) {
            return response()->json(['success' => false, 'message' => 'Pengajuan tidak ditemukan.'], 404);
        }
        if ((int) $baris->status !== 0) {
            return response()->json(['success' => false, 'message' => 'Pengajuan ini sudah diproses.'], 422);
        }

        DB::table('presensi')->where('id_presensi', $presensi)->update([
            'status' => (int) $data['status'],
            'id_penyetuju' => auth()->id(),
            'updated_by' => auth()->id(),
            'updated_at' => Carbon::now(),
        ]);

        $status = (int) $data['status'];
        return response()->json([
            'success' => true,
            'message' => $status === 1 ? 'Pengajuan berhasil disetujui.' : 'Pengajuan berhasil ditolak.',
            'status' => $status,
            'status_label' => $status === 1 ? 'Disetujui' : 'Ditolak',
            'status_kelas' => $status === 1 ? 'setuju' : 'tolak',
        ]);
    }

    public function catatanJurnal(Request $request, int $jurnal): JsonResponse
    {
        $data = $request->validate([
            'catatan_pembimbing' => ['nullable', 'string', 'max:2000'],
        ], [
            'catatan_pembimbing.max' => 'Catatan maksimal 2000 karakter.',
        ]);

        $baris = DB::table('jurnal')->where('id_jurnal', $jurnal)->first();
        if (! $baris) {
            return response()->json(['success' => false, 'message' => 'Jurnal tidak ditemukan.'], 404);
        }

        $catatan = trim((string) ($data['catatan_pembimbing'] ?? '')) ?: null;
        DB::table('jurnal')->where('id_jurnal', $jurnal)->update([
            'catatan_pembimbing' => $catatan,
            'updated_by' => auth()->id(),
            'updated_at' => Carbon::now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => $catatan ? 'Catatan pembimbing berhasil disimpan.' : 'Catatan pembimbing berhasil dihapus.',
            'catatan_pembimbing' => $catatan,
        ]);
    }

    private function formatAbsen(object $r): array
    {
        $t = Carbon::parse($r->tanggal);
        $alasan = $r->alasan;
        $status = $alasan === 'I' ? 'Izin'
            : ($alasan === 'S' ? 'Sakit'
                : ($alasan === 'TK' ? 'Tanpa ket.'
                    : ($r->jam_masuk && $r->jam_pulang ? 'Hadir'
                        : ($r->jam_masuk ? 'Belum pulang' : 'Belum absen'))));
        $kelas = $alasan === 'I' ? 'izin'
            : ($alasan === 'S' ? 'sakit'
                : ($alasan === 'TK' ? 'tk'
                    : ($r->jam_masuk && $r->jam_pulang ? 'hadir' : 'belum')));

        return [
            'id_presensi' => (int) $r->id_presensi,
            'id_siswa' => (int) $r->id_siswa,
            'tanggal' => $t->toDateString(),
            'tanggal_label' => $t->translatedFormat('d M Y'),
            'nama_siswa' => $r->nama_siswa,
            'nis' => $r->nis,
            'nama_instansi' => $r->nama_instansi,
            'jam_masuk' => $r->jam_masuk ? preg_replace('/:00$/', '.', $r->jam_masuk) : '-',
            'jam_pulang' => $r->jam_pulang ? preg_replace('/:00$/', '.', $r->jam_pulang) : '-',
            'status' => $status,
            'status_kelas' => $kelas,
            'foto_masuk' => $r->foto_masuk ? asset('foto-absen/' . $r->foto_masuk) : null,
            'foto_pulang' => $r->foto_pulang ? asset('foto-absen/' . $r->foto_pulang) : null,
        ];
    }

    private function formatIzin(object $r): array
    {
        $t = Carbon::parse($r->tanggal);
        $status = (int) $r->status;
        return [
            'id_presensi' => (int) $r->id_presensi,
            'tanggal' => $t->toDateString(),
            'tanggal_label' => $t->translatedFormat('d M Y'),
            'nama_siswa' => $r->nama_siswa,
            'nis' => $r->nis,
            'nama_instansi' => $r->nama_instansi,
            'alasan' => $r->alasan,
            'alasan_label' => $r->alasan === 'S' ? 'Sakit' : 'Izin',
            'keterangan' => $r->keterangan,
            'bukti' => $r->bukti_surat ? asset('bukti-izin/' . $r->bukti_surat) : null,
            'status' => $status,
            'status_label' => $status === 1 ? 'Disetujui' : ($status === 2 ? 'Ditolak' : 'Menunggu'),
            'status_kelas' => $status === 1 ? 'setuju' : ($status === 2 ? 'tolak' : 'menunggu'),
        ];
    }
}
