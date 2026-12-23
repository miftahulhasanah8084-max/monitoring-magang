<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SiswaController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $instansiId = $request->query('id_instansi', '');
        $status = $request->query('status', '');

        $query = Siswa::with('instansi');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('nama_siswa', 'like', '%' . $q . '%')
                    ->orWhere('nis', 'like', '%' . $q . '%')
                    ->orWhereHas('instansi', fn ($i) => $i->where('nama_instansi', 'like', '%' . $q . '%'));
            });
        }

        if ($instansiId !== '') {
            $query->where('id_instansi', $instansiId);
        }

        if ($status === '1' || $status === '0') {
            $query->where('is_active', $status);
        }

        return view('siswa.index', [
            'siswa' => $query->orderBy('nama_siswa')->get(),
            'instansi' => DB::table('instansi')->orderBy('nama_instansi')->get(),
            'filters' => ['q' => $q, 'id_instansi' => $instansiId, 'status' => $status],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        $siswa = Siswa::create([
            'nis' => $data['nis'],
            'nama_siswa' => $data['nama_siswa'],
            'id_instansi' => $data['id_instansi'],
            'email' => $data['email'] ?: null,
            'no_hp' => $data['no_hp'] ?: null,
            'instagram' => $data['instagram'] ?: null,
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'],
            'is_active' => $request->boolean('is_active', true),
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);

        if ($this->isModal($request)) {
            return response()->json(['success' => true, 'message' => 'Siswa berhasil ditambahkan.', 'siswa' => $this->payload($siswa)]);
        }

        return redirect()->route('siswa.index')->with('success', 'Siswa berhasil ditambahkan.');
    }

    public function update(Request $request, Siswa $siswa)
    {
        $data = $this->validateData($request, $siswa);

        $siswa->update([
            'nis' => $data['nis'],
            'nama_siswa' => $data['nama_siswa'],
            'id_instansi' => $data['id_instansi'],
            'email' => $data['email'] ?: null,
            'no_hp' => $data['no_hp'] ?: null,
            'instagram' => $data['instagram'] ?: null,
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'],
            'is_active' => $request->boolean('is_active', false),
            'updated_by' => auth()->id(),
        ]);

        if ($this->isModal($request)) {
            return response()->json(['success' => true, 'message' => 'Siswa berhasil diubah.', 'siswa' => $this->payload($siswa->refresh())]);
        }

        return redirect()->route('siswa.index')->with('success', 'Siswa berhasil diubah.');
    }

    public function destroy(Request $request, Siswa $siswa)
    {
        $siswa->update([
            'is_active' => false,
            'updated_by' => auth()->id(),
        ]);

        if ($this->isModal($request)) {
            return response()->json(['success' => true, 'message' => 'Siswa berhasil dinonaktifkan.', 'siswa' => $this->payload($siswa->refresh())]);
        }

        return redirect()->route('siswa.index')->with('success', 'Siswa berhasil dinonaktifkan.');
    }

    private function isModal(Request $request): bool
    {
        return $request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest';
    }

    private function payload(Siswa $s): array
    {
        $s->load('instansi');

        return [
            'id_siswa' => $s->id_siswa,
            'nis' => $s->nis,
            'nama_siswa' => $s->nama_siswa,
            'id_instansi' => $s->id_instansi,
            'instansi' => $s->instansi?->nama_instansi ?? '-',
            'email' => $s->email,
            'no_hp' => $s->no_hp,
            'instagram' => $s->instagram,
            'tanggal_mulai' => optional($s->tanggal_mulai)->format('Y-m-d'),
            'tanggal_selesai' => optional($s->tanggal_selesai)->format('Y-m-d'),
            'periode' => $this->fmtDate($s->tanggal_mulai) . ' - ' . $this->fmtDate($s->tanggal_selesai),
            'is_active' => (bool) $s->is_active,
        ];
    }

    private function fmtDate($date): string
    {
        return $date ? $date->format('d/m/Y') : '-';
    }

    private function validateData(Request $request, ?Siswa $siswa = null): array
    {
        return $request->validate([
            'nis' => ['required', 'string', 'max:30', Rule::unique('siswa', 'nis')->ignore($siswa?->id_siswa, 'id_siswa')],
            'nama_siswa' => ['required', 'string', 'max:100'],
            'id_instansi' => ['required', 'integer', Rule::exists('instansi', 'id_instansi')],
            'email' => ['nullable', 'email', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'instagram' => ['nullable', 'string', 'max:50'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'nis.required' => 'NIS/NIM wajib diisi.',
            'nis.unique' => 'NIS/NIM sudah terdaftar.',
            'nama_siswa.required' => 'Nama siswa wajib diisi.',
            'id_instansi.required' => 'Instansi wajib dipilih.',
            'email.email' => 'Format email tidak valid.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus setelah atau sama dengan tanggal mulai.',
        ]);
    }
}
