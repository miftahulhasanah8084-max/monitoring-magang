<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PembimbingController extends Controller
{
    public function jurnal(Request $request)
    {
        Carbon::setLocale('id');

        $bulanInput = $request->query('bulan');
        try {
            $bulan = ($bulanInput && preg_match('/^\d{4}-\d{2}$/', $bulanInput))
                ? Carbon::createFromFormat('!Y-m', $bulanInput)->startOfMonth()
                : Carbon::now()->startOfMonth();
        } catch (\Throwable) {
            $bulan = Carbon::now()->startOfMonth();
        }
        if ($bulan->year < 2026 || $bulan->year > 2030) {
            $bulan = Carbon::now()->startOfMonth();
        }
        $q = trim((string) $request->query('q'));
        $mulai = $bulan->copy()->startOfMonth()->toDateString();
        $selesai = $bulan->copy()->endOfMonth()->toDateString();

        $jurnal = DB::table('jurnal as j')
            ->join('siswa as s', 's.id_siswa', '=', 'j.id_siswa')
            ->leftJoin('instansi as i', 'i.id_instansi', '=', 's.id_instansi')
            ->select('j.id_jurnal', 'j.id_siswa', 'j.tanggal', 'j.kegiatan', 'j.foto', 'j.catatan_pembimbing',
                's.nama_siswa', 's.nis', 'i.nama_instansi')
            ->whereBetween('j.tanggal', [$mulai, $selesai])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('s.nama_siswa', 'like', '%' . $q . '%')
                        ->orWhere('s.nis', 'like', '%' . $q . '%');
                });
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

        return view('pembimbing.jurnal', compact('jurnal', 'bulan', 'q'));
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
}
