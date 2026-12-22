<?php

namespace App\Http\Controllers;

use App\Models\GroupJadwal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GroupJadwalController extends Controller
{
    public function index()
    {
        return view('group-jadwal.index', [
            'groups' => GroupJadwal::orderBy('id_group')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_group' => ['required', 'string', 'max:50'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ], [
            'nama_group.required' => 'Nama group wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus setelah atau sama dengan tanggal mulai.',
        ]);

        $group = GroupJadwal::create([
            'nama_group' => $data['nama_group'],
            'tanggal_mulai' => $data['tanggal_mulai'] ?: null,
            'tanggal_selesai' => $data['tanggal_selesai'] ?: null,
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);

        if ($this->isModal($request)) {
            return response()->json(['success' => true, 'message' => 'Group jadwal berhasil ditambahkan.', 'group' => $this->payload($group)]);
        }

        return redirect()->route('group-jadwal.index')->with('success', 'Group jadwal berhasil ditambahkan.');
    }

    public function update(Request $request, GroupJadwal $group_jadwal)
    {
        $data = $request->validate([
            'nama_group' => ['required', 'string', 'max:50'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ], [
            'nama_group.required' => 'Nama group wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus setelah atau sama dengan tanggal mulai.',
        ]);

        $group_jadwal->update([
            'nama_group' => $data['nama_group'],
            'tanggal_mulai' => $data['tanggal_mulai'] ?: null,
            'tanggal_selesai' => $data['tanggal_selesai'] ?: null,
            'updated_by' => auth()->id(),
        ]);

        if ($this->isModal($request)) {
            return response()->json(['success' => true, 'message' => 'Group jadwal berhasil diubah.', 'group' => $this->payload($group_jadwal->refresh())]);
        }

        return redirect()->route('group-jadwal.index')->with('success', 'Group jadwal berhasil diubah.');
    }

    public function destroy(Request $request, GroupJadwal $group_jadwal)
    {
        if ($group_jadwal->jadwal()->exists()) {
            $msg = 'Group jadwal tidak bisa dihapus karena masih punya jadwal.';
            if ($this->isModal($request)) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->route('group-jadwal.index')->with('error', $msg);
        }

        $group_jadwal->delete();

        if ($this->isModal($request)) {
            return response()->json(['success' => true, 'message' => 'Group jadwal berhasil dihapus.']);
        }

        return redirect()->route('group-jadwal.index')->with('success', 'Group jadwal berhasil dihapus.');
    }

    private function isModal(Request $request): bool
    {
        return $request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest';
    }

    private function payload(GroupJadwal $g): array
    {
        $mulai = $g->tanggal_mulai ? $g->tanggal_mulai->format('Y-m-d') : '';
        $selesai = $g->tanggal_selesai ? $g->tanggal_selesai->format('Y-m-d') : '';

        return [
            'id_group' => $g->id_group,
            'nama_group' => $g->nama_group,
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'periode' => $mulai ? ($this->fmt($g->tanggal_mulai) . ' - ' . $this->fmt($g->tanggal_selesai)) : '-',
        ];
    }

    private function fmt($date): string
    {
        return $date ? $date->format('d/m/Y') : '-';
    }
}
