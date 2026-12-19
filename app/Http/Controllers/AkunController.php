<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AkunController extends Controller
{
    public function index()
    {
        return view('akun.index', [
            'akun' => User::with(['role', 'siswa', 'instansi'])->orderBy('id_users')->get(),
            'roles' => DB::table('role')->orderBy('id_role')->get(),
            'siswa' => DB::table('siswa')->orderBy('nama_siswa')->get(),
            'instansi' => DB::table('instansi')->orderBy('nama_instansi')->get(),
        ]);
    }

    public function create()
    {
        return view('akun.create', [
            'akun' => new User(),
            'roles' => DB::table('role')->orderBy('id_role')->get(),
            'siswa' => DB::table('siswa')->orderBy('nama_siswa')->get(),
            'instansi' => DB::table('instansi')->orderBy('nama_instansi')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        $akun = User::create([
            'id_role' => $data['id_role'],
            'id_siswa' => $data['id_siswa'] ?: null,
            'id_instansi' => $data['id_instansi'] ?: null,
            'nama' => $data['nama'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'is_active' => $request->boolean('is_active', true),
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);

        if ($this->isModalRequest($request)) {
            return response()->json($this->payload($akun, 'Akun berhasil ditambahkan.'));
        }

        return redirect()->route('akun.index')->with('success', 'Akun berhasil ditambahkan.');
    }

    public function edit(User $akun)
    {
        return view('akun.edit', [
            'akun' => $akun,
            'roles' => DB::table('role')->orderBy('id_role')->get(),
            'siswa' => DB::table('siswa')->orderBy('nama_siswa')->get(),
            'instansi' => DB::table('instansi')->orderBy('nama_instansi')->get(),
        ]);
    }

    public function update(Request $request, User $akun)
    {
        $data = $this->validateData($request, $akun);

        $akun->update([
            'id_role' => $data['id_role'],
            'id_siswa' => $data['id_siswa'] ?: null,
            'id_instansi' => $data['id_instansi'] ?: null,
            'nama' => $data['nama'],
            'email' => $data['email'],
            'is_active' => $request->boolean('is_active', false),
            'updated_by' => auth()->id(),
        ]);

        if ($request->filled('password')) {
            $akun->update(['password' => Hash::make($request->password)]);
        }

        if ($this->isModalRequest($request)) {
            return response()->json($this->payload($akun->refresh(), 'Akun berhasil diubah.'));
        }

        return redirect()->route('akun.index')->with('success', 'Akun berhasil diubah.');
    }

    public function destroy(Request $request, User $akun)
    {
        if ($akun->id_users === auth()->id()) {
            if ($this->isModalRequest($request)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak bisa menonaktifkan akun sendiri.',
                ], 403);
            }

            return redirect()->route('akun.index')->with('error', 'Tidak bisa menonaktifkan akun sendiri.');
        }

        $akun->update([
            'is_active' => false,
            'updated_by' => auth()->id(),
        ]);

        if ($this->isModalRequest($request)) {
            return response()->json($this->payload($akun->refresh(), 'Akun berhasil dinonaktifkan.'));
        }

        return redirect()->route('akun.index')->with('success', 'Akun berhasil dinonaktifkan.');
    }

    private function isModalRequest(Request $request): bool
    {
        return $request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest';
    }

    private function payload(User $akun, string $message): array
    {
        $akun->load(['role', 'siswa', 'instansi']);

        return [
            'success' => true,
            'message' => $message,
            'akun' => [
                'id_users' => $akun->id_users,
                'nama' => $akun->nama,
                'email' => $akun->email,
                'role' => $akun->role?->nama_role ?? '-',
                'terhubung' => $akun->siswa?->nama_siswa ?? ($akun->instansi?->nama_instansi ?? '-'),
                'is_active' => (bool) $akun->is_active,
            ],
        ];
    }

    private function validateData(Request $request, ?User $akun = null): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($akun?->id_users, 'id_users'),
            ],
            'password' => [$akun ? 'nullable' : 'required', 'string', 'min:6'],
            'id_role' => ['required', 'integer', Rule::exists('role', 'id_role')],
            'id_siswa' => [
                'nullable', 'integer', Rule::exists('siswa', 'id_siswa'),
                Rule::unique('users', 'id_siswa')->ignore($akun?->id_users, 'id_users'),
            ],
            'id_instansi' => ['nullable', 'integer', Rule::exists('instansi', 'id_instansi')],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah dipakai akun lain.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'id_role.required' => 'Role wajib dipilih.',
            'id_siswa.unique' => 'Siswa ini sudah punya akun.',
        ]);
    }
}
