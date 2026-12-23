<?php

namespace App\Http\Controllers;

use App\Models\GroupJadwal;
use App\Models\Jadwal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JadwalController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $groupId = $request->query('id_group', '');
        $hari = $request->query('hari', '');

        $query = Jadwal::with('groupJadwal');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('nama_jadwal', 'like', '%' . $q . '%')
                    ->orWhereHas('groupJadwal', fn ($g) => $g->where('nama_group', 'like', '%' . $q . '%'));
            });
        }

        if ($groupId !== '') {
            $query->where('id_group', $groupId);
        }

        if ($hari !== '') {
            $query->where('hari', $hari);
        }

        return view('jadwal.index', [
            'jadwal' => $query->orderBy('id_group')->orderBy('hari')->get(),
            'groups' => GroupJadwal::orderBy('nama_group')->get(),
            'hariList' => $this->hariList(),
            'filters' => ['q' => $q, 'id_group' => $groupId, 'hari' => $hari],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        $jadwal = Jadwal::create([
            'id_group' => $data['id_group'],
            'nama_jadwal' => $data['nama_jadwal'],
            'hari' => $data['hari'],
            'jam_masuk' => $data['jam_masuk'],
            'jam_pulang' => $data['jam_pulang'],
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);

        if ($this->isModal($request)) {
            return response()->json(['success' => true, 'message' => 'Jadwal berhasil ditambahkan.', 'jadwal' => $this->payload($jadwal)]);
        }

        return redirect()->route('jadwal.index')->with('success', 'Jadwal berhasil ditambahkan.');
    }

    public function update(Request $request, Jadwal $jadwal)
    {
        $data = $this->validateData($request, $jadwal);

        $jadwal->update([
            'id_group' => $data['id_group'],
            'nama_jadwal' => $data['nama_jadwal'],
            'hari' => $data['hari'],
            'jam_masuk' => $data['jam_masuk'],
            'jam_pulang' => $data['jam_pulang'],
            'updated_by' => auth()->id(),
        ]);

        if ($this->isModal($request)) {
            return response()->json(['success' => true, 'message' => 'Jadwal berhasil diubah.', 'jadwal' => $this->payload($jadwal->refresh())]);
        }

        return redirect()->route('jadwal.index')->with('success', 'Jadwal berhasil diubah.');
    }

    public function destroy(Request $request, Jadwal $jadwal)
    {
        $jadwal->delete();

        if ($this->isModal($request)) {
            return response()->json(['success' => true, 'message' => 'Jadwal berhasil dihapus.']);
        }

        return redirect()->route('jadwal.index')->with('success', 'Jadwal berhasil dihapus.');
    }

    private function isModal(Request $request): bool
    {
        return $request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest';
    }

    private function payload(Jadwal $j): array
    {
        $j->load('groupJadwal');

        return [
            'id_jadwal' => $j->id_jadwal,
            'id_group' => $j->id_group,
            'group' => $j->groupJadwal?->nama_group ?? '-',
            'nama_jadwal' => $j->nama_jadwal,
            'hari' => (int) $j->hari,
            'hari_nama' => Jadwal::namaHari((int) $j->hari),
            'jam_masuk' => substr($j->jam_masuk, 0, 5),
            'jam_pulang' => substr($j->jam_pulang, 0, 5),
        ];
    }

    private function hariList(): array
    {
        return [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat'];
    }

    private function validateData(Request $request, ?Jadwal $jadwal = null): array
    {
        return $request->validate([
            'id_group' => ['required', 'integer', Rule::exists('group_jadwal', 'id_group')],
            'nama_jadwal' => ['required', 'string', 'max:50'],
            'hari' => [
                'required', 'integer', 'between:1,5',
                Rule::unique('jadwal', 'hari')
                    ->where(fn ($q) => $q->where('id_group', $request->id_group))
                    ->ignore($jadwal?->id_jadwal, 'id_jadwal'),
            ],
            'jam_masuk' => ['required', 'date_format:H:i'],
            'jam_pulang' => ['required', 'date_format:H:i', 'after:jam_masuk'],
        ], [
            'id_group.required' => 'Group jadwal wajib dipilih.',
            'nama_jadwal.required' => 'Nama jadwal wajib diisi.',
            'hari.required' => 'Hari wajib dipilih.',
            'hari.unique' => 'Hari ini sudah ada di group jadwal tersebut.',
            'jam_masuk.required' => 'Jam masuk wajib diisi.',
            'jam_pulang.required' => 'Jam pulang wajib diisi.',
            'jam_pulang.after' => 'Jam pulang harus setelah jam masuk.',
        ]);
    }
}
