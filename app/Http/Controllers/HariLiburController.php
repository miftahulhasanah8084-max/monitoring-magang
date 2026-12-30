<?php

namespace App\Http\Controllers;

use App\Data\HariLiburNasional;
use App\Models\HariLibur;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HariLiburController extends Controller
{
    public function index()
    {
        return view('hari-libur.index', [
            'libur' => HariLibur::orderBy('tanggal', 'desc')->get(),
            'kalenderLibur' => HariLiburNasional::semua(),
            'tahunTersedia' => HariLiburNasional::tahunTersedia(),
        ]);
    }

    /** Simpan seluruh tanggal merah tahun tertentu yang belum tercatat. */
    public function simpanSemua(Request $request)
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', Rule::in(HariLiburNasional::tahunTersedia())],
        ]);

        $tahun = (int) $data['tahun'];

        return response()->json($this->simpanKatalog(HariLiburNasional::untukTahun($tahun), "tahun {$tahun}"));
    }

    /** Simpan seluruh tanggal merah dari semua tahun yang ada di katalog (2026–2030). */
    public function simpanSemuaTahun()
    {
        $tahun = HariLiburNasional::tahunTersedia();
        $rentang = $tahun[0] . '–' . end($tahun);

        return response()->json($this->simpanKatalog(HariLiburNasional::semua(), "tahun {$rentang}"));
    }

    private function simpanKatalog(array $katalog, string $label): array
    {
        $sudah = HariLibur::whereIn('tanggal', array_column($katalog, 'tanggal'))
            ->pluck('tanggal')
            ->map(fn ($t) => $t->format('Y-m-d'))
            ->all();

        $ditambahkan = 0;
        foreach ($katalog as $item) {
            if (in_array($item['tanggal'], $sudah, true)) {
                continue;
            }
            HariLibur::create([
                'tanggal' => $item['tanggal'],
                'keterangan' => $item['keterangan'],
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);
            $ditambahkan++;
        }

        $dilewati = count($katalog) - $ditambahkan;
        $pesan = $ditambahkan > 0
            ? "Berhasil menyimpan {$ditambahkan} tanggal merah {$label}." . ($dilewati ? " ({$dilewati} sudah tercatat)" : '')
            : "Semua tanggal merah {$label} sudah tercatat.";

        return [
            'success' => true,
            'message' => $pesan,
            'ditambahkan' => $ditambahkan,
            'dilewati' => $dilewati,
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'unique:hari_libur,tanggal'],
            'keterangan' => ['required', 'string', 'max:100'],
        ], [
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.unique' => 'Tanggal ini sudah terdaftar sebagai hari libur.',
            'keterangan.required' => 'Keterangan wajib diisi.',
        ]);

        $libur = HariLibur::create([
            'tanggal' => $data['tanggal'],
            'keterangan' => $data['keterangan'],
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);

        if ($this->isModal($request)) {
            return response()->json(['success' => true, 'message' => 'Hari libur berhasil ditambahkan.', 'libur' => $this->payload($libur)]);
        }

        return redirect()->route('hari-libur.index')->with('success', 'Hari libur berhasil ditambahkan.');
    }

    public function update(Request $request, HariLibur $hari_libur)
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date', Rule::unique('hari_libur', 'tanggal')->ignore($hari_libur->id_libur, 'id_libur')],
            'keterangan' => ['required', 'string', 'max:100'],
        ], [
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.unique' => 'Tanggal ini sudah terdaftar sebagai hari libur.',
            'keterangan.required' => 'Keterangan wajib diisi.',
        ]);

        $hari_libur->update([
            'tanggal' => $data['tanggal'],
            'keterangan' => $data['keterangan'],
            'updated_by' => auth()->id(),
        ]);

        if ($this->isModal($request)) {
            return response()->json(['success' => true, 'message' => 'Hari libur berhasil diubah.', 'libur' => $this->payload($hari_libur->refresh())]);
        }

        return redirect()->route('hari-libur.index')->with('success', 'Hari libur berhasil diubah.');
    }

    public function destroy(Request $request, HariLibur $hari_libur)
    {
        $hari_libur->delete();

        if ($this->isModal($request)) {
            return response()->json(['success' => true, 'message' => 'Hari libur berhasil dihapus.']);
        }

        return redirect()->route('hari-libur.index')->with('success', 'Hari libur berhasil dihapus.');
    }

    private function isModal(Request $request): bool
    {
        return $request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest';
    }

    private function payload(HariLibur $h): array
    {
        return [
            'id_libur' => $h->id_libur,
            'tanggal' => $h->tanggal->format('Y-m-d'),
            'tanggal_label' => $h->tanggal->format('d/m/Y'),
            'keterangan' => $h->keterangan,
        ];
    }
}
