<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SiswaPortalController extends Controller
{
    public function dashboard()
    {
        $user = auth()->user();
        $siswa = $user->siswa;
        $hariIni = Carbon::now();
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
        if ($siswa && $group && $hari <= 5 && ! $libur) {
            $jadwal = DB::table('jadwal')
                ->where('id_group', $group->id_group)
                ->where('hari', $hari)
                ->first();
        }

        $presensiHariIni = $siswa
            ? DB::table('presensi')->where('id_siswa', $siswa->id_siswa)->where('tanggal', $tanggal)->first()
            : null;

        $rekap = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'tanpa_ket' => 0];
        if ($siswa) {
            $bulanIni = DB::table('presensi')
                ->where('id_siswa', $siswa->id_siswa)
                ->whereBetween('tanggal', [$hariIni->copy()->startOfMonth()->toDateString(), $hariIni->copy()->endOfMonth()->toDateString()])
                ->get(['jam_masuk', 'alasan']);

            foreach ($bulanIni as $row) {
                if ($row->alasan === 'I') {
                    $rekap['izin']++;
                } elseif ($row->alasan === 'S') {
                    $rekap['sakit']++;
                } elseif ($row->alasan === 'TK') {
                    $rekap['tanpa_ket']++;
                } elseif ($row->jam_masuk) {
                    $rekap['hadir']++;
                }
            }
        }

        Carbon::setLocale('id');
        $tanggalLabel = $hariIni->translatedFormat('l, d F Y');

        return view('portal.dashboard', compact(
            'user', 'siswa', 'libur', 'jadwal', 'presensiHariIni', 'rekap', 'tanggalLabel'
        ));
    }

    public function profil()
    {
        $user = auth()->user();
        $siswa = $user->siswa;
        $instansi = $siswa?->instansi?->nama_instansi
            ?? $user->instansi?->nama_instansi
            ?? '-';

        return view('portal.profil', compact('user', 'siswa', 'instansi'));
    }

    public function updateProfil(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = auth()->user();
        $siswa = $user->siswa;

        $aturan = [
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id_users, 'id_users')],
        ];
        if ($siswa) {
            $aturan['nis'] = ['required', 'string', 'max:30', Rule::unique('siswa', 'nis')->ignore($siswa->id_siswa, 'id_siswa')];
            $aturan['no_hp'] = ['nullable', 'string', 'max:20'];
            $aturan['instagram'] = ['nullable', 'string', 'max:50'];
        }

        $data = $request->validate($aturan, [
            'nama.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah dipakai akun lain.',
            'nis.required' => 'NIS wajib diisi.',
            'nis.unique' => 'NIS sudah terdaftar.',
        ]);

        $user->update([
            'nama' => $data['nama'],
            'email' => $data['email'],
            'updated_by' => $user->id_users,
        ]);

        if ($siswa) {
            $siswa->update([
                'nis' => $data['nis'],
                'nama_siswa' => $data['nama'],
                'email' => $data['email'],
                'no_hp' => $data['no_hp'] ?? null,
                'instagram' => $data['instagram'] ?? null,
                'updated_by' => $user->id_users,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data diri berhasil disimpan.',
            'profil' => [
                'nama' => $user->nama,
                'email' => $user->email,
                'nis' => $siswa?->nis,
                'no_hp' => $siswa?->no_hp,
                'instagram' => $siswa?->instagram,
            ],
        ]);
    }

    public function updateFoto(Request $request): JsonResponse
    {
        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'foto.required' => 'Pilih file foto terlebih dahulu.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Foto harus berformat JPG atau PNG.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $user = auth()->user();
        $folder = public_path('foto-profil');
        if (! is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $ekstensi = strtolower($request->file('foto')->getClientOriginalExtension());
        $namaFile = 'profil-' . $user->id_users . '-' . Str::random(8) . '.' . $ekstensi;
        $request->file('foto')->move($folder, $namaFile);

        if ($user->foto && is_file($folder . DIRECTORY_SEPARATOR . $user->foto)) {
            @unlink($folder . DIRECTORY_SEPARATOR . $user->foto);
        }

        $user->update(['foto' => $namaFile, 'updated_by' => $user->id_users]);

        return response()->json([
            'success' => true,
            'message' => 'Foto profil berhasil diganti.',
            'foto' => asset('foto-profil/' . $namaFile),
            'inisial' => strtoupper(mb_substr($user->nama, 0, 1)),
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password_lama.required' => 'Password lama wajib diisi.',
            'password_baru.required' => 'Password baru wajib diisi.',
            'password_baru.min' => 'Password baru minimal 6 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user = auth()->user();
        if (! Hash::check($data['password_lama'], $user->password)) {
            return response()->json([
                'success' => false,
                'errors' => ['password_lama' => ['Password lama tidak sesuai.']],
            ], 422);
        }

        $user->update([
            'password' => Hash::make($data['password_baru']),
            'updated_by' => $user->id_users,
        ]);

        return response()->json(['success' => true, 'message' => 'Password berhasil diubah.']);
    }
}
