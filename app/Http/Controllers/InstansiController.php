<?php

namespace App\Http\Controllers;

use App\Models\Instansi;
use Illuminate\Http\Request;

class InstansiController extends Controller
{
    public function index()
    {
        return view('instansi.index', [
            'instansi' => Instansi::orderBy('nama_instansi')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_instansi' => ['required', 'string', 'max:150'],
            'jenis' => ['required', 'in:1,2'],
        ], [
            'nama_instansi.required' => 'Nama instansi wajib diisi.',
            'jenis.required' => 'Jenis instansi wajib dipilih.',
        ]);

        $instansi = Instansi::create([
            'nama_instansi' => $data['nama_instansi'],
            'jenis' => (int) $data['jenis'],
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);

        if ($this->isModal($request)) {
            return response()->json(['success' => true, 'message' => 'Instansi berhasil ditambahkan.', 'instansi' => $this->payload($instansi)]);
        }

        return redirect()->route('instansi.index')->with('success', 'Instansi berhasil ditambahkan.');
    }

    public function update(Request $request, Instansi $instansi)
    {
        $data = $request->validate([
            'nama_instansi' => ['required', 'string', 'max:150'],
            'jenis' => ['required', 'in:1,2'],
        ], [
            'nama_instansi.required' => 'Nama instansi wajib diisi.',
            'jenis.required' => 'Jenis instansi wajib dipilih.',
        ]);

        $instansi->update([
            'nama_instansi' => $data['nama_instansi'],
            'jenis' => (int) $data['jenis'],
            'updated_by' => auth()->id(),
        ]);

        if ($this->isModal($request)) {
            return response()->json(['success' => true, 'message' => 'Instansi berhasil diubah.', 'instansi' => $this->payload($instansi->refresh())]);
        }

        return redirect()->route('instansi.index')->with('success', 'Instansi berhasil diubah.');
    }

    public function destroy(Request $request, Instansi $instansi)
    {
        if ($instansi->siswa()->exists() || \App\Models\User::where('id_instansi', $instansi->id_instansi)->exists()) {
            $msg = 'Instansi tidak bisa dihapus karena masih dipakai data lain.';
            if ($this->isModal($request)) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->route('instansi.index')->with('error', $msg);
        }

        $instansi->delete();

        if ($this->isModal($request)) {
            return response()->json(['success' => true, 'message' => 'Instansi berhasil dihapus.']);
        }

        return redirect()->route('instansi.index')->with('success', 'Instansi berhasil dihapus.');
    }

    private function isModal(Request $request): bool
    {
        return $request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest';
    }

    private function payload(Instansi $i): array
    {
        return [
            'id_instansi' => $i->id_instansi,
            'nama_instansi' => $i->nama_instansi,
            'jenis' => (int) $i->jenis,
            'jenis_label' => $i->jenis == 1 ? 'Sekolah' : 'Universitas',
        ];
    }
}
