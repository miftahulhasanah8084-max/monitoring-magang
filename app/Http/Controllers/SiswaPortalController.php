<?php

namespace App\Http\Controllers;

use App\Data\HariLiburNasional;
use App\Models\Jurnal;
use App\Models\User;
use App\Support\JadwalHariIni;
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
        $info = JadwalHariIni::untuk($hariIni);
        $libur = $info['libur'];
        $jadwal = $siswa ? $info['jadwal'] : null;

        $presensiHariIni = $siswa
            ? DB::table('presensi')->where('id_siswa', $siswa->id_siswa)->where('tanggal', $info['tanggal'])->first()
            : null;

        $rekap = $siswa ? $this->rekapBulanan($siswa->id_siswa, $hariIni) : $this->rekapKosong();

        Carbon::setLocale('id');
        $tanggalLabel = $hariIni->translatedFormat('l, d F Y');

        return view('portal.dashboard', compact(
            'user', 'siswa', 'libur', 'jadwal', 'presensiHariIni', 'rekap', 'tanggalLabel'
        ));
    }

    public function absen()
    {
        $user = auth()->user();
        $siswa = $user->siswa;
        $hariIni = Carbon::now();
        $info = JadwalHariIni::untuk($hariIni);
        $presensiHariIni = $siswa
            ? DB::table('presensi')->where('id_siswa', $siswa->id_siswa)->where('tanggal', $info['tanggal'])->first()
            : null;

        Carbon::setLocale('id');
        $tanggalLabel = $hariIni->translatedFormat('l, d F Y');

        return view('portal.absen', compact('user', 'siswa', 'info', 'presensiHariIni', 'tanggalLabel'));
    }

    public function simpanAbsen(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = auth()->user();
        $siswa = $user->siswa;

        if (! $siswa) {
            return response()->json(['success' => false, 'message' => 'Akun kamu belum terhubung dengan data siswa.'], 422);
        }

        $data = $request->validate([
            'jenis' => ['required', Rule::in(['masuk', 'pulang'])],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'jenis.required' => 'Jenis absen tidak valid.',
            'foto.required' => 'Foto wajah belum diambil.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 3 MB.',
        ]);

        $hariIni = Carbon::now();
        $info = JadwalHariIni::untuk($hariIni);

        if ($info['libur']) {
            return response()->json(['success' => false, 'message' => 'Hari ini tanggal merah (' . $info['libur']->keterangan . '), tidak perlu absen.'], 422);
        }
        if (! $info['jadwal']) {
            return response()->json(['success' => false, 'message' => 'Tidak ada jadwal magang untuk hari ini.'], 422);
        }

        $presensi = DB::table('presensi')
            ->where('id_siswa', $siswa->id_siswa)
            ->where('tanggal', $info['tanggal'])
            ->first();

        if ($presensi && $presensi->alasan) {
            return response()->json(['success' => false, 'message' => 'Kamu sudah mengajukan izin/sakit untuk hari ini.'], 422);
        }

        $jenis = $data['jenis'];
        $kolomJam = $jenis === 'masuk' ? 'jam_masuk' : 'jam_pulang';
        $kolomFoto = $jenis === 'masuk' ? 'foto_masuk' : 'foto_pulang';

        if ($presensi && $presensi->{$kolomJam}) {
            return response()->json(['success' => false, 'message' => 'Absen ' . $jenis . ' hari ini sudah tercatat.'], 422);
        }
        if ($jenis === 'pulang' && (! $presensi || ! $presensi->jam_masuk)) {
            return response()->json(['success' => false, 'message' => 'Absen masuk harus dilakukan terlebih dahulu.'], 422);
        }

        $folder = public_path('foto-absen');
        if (! is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $ekstensi = strtolower($request->file('foto')->getClientOriginalExtension());
        $namaFile = 'absen-' . $siswa->id_siswa . '-' . $info['tanggal'] . '-' . $jenis . '-' . Str::random(8) . '.' . $ekstensi;
        $request->file('foto')->move($folder, $namaFile);

        $jam = $hariIni->format('H:i:s');
        $payload = [
            $kolomJam => $jam,
            $kolomFoto => $namaFile,
            'updated_by' => $user->id_users,
            'updated_at' => $hariIni,
        ];

        if ($presensi) {
            DB::table('presensi')->where('id_presensi', $presensi->id_presensi)->update($payload);
            $idPresensi = $presensi->id_presensi;
        } else {
            $idPresensi = DB::table('presensi')->insertGetId($payload + [
                'id_siswa' => $siswa->id_siswa,
                'id_jadwal' => $info['jadwal']->id_jadwal,
                'tanggal' => $info['tanggal'],
                'created_by' => $user->id_users,
                'created_at' => $hariIni,
            ]);
        }

        $tersimpan = DB::table('presensi')->where('id_presensi', $idPresensi)->first();

        return response()->json([
            'success' => true,
            'message' => 'Absen ' . $jenis . ' berhasil tercatat pukul ' . JadwalHariIni::jam($jam) . '.',
            'jenis' => $jenis,
            'jam' => JadwalHariIni::jam($jam),
            'foto' => asset('foto-absen/' . $namaFile),
            'lengkap' => (bool) ($tersimpan->jam_masuk && $tersimpan->jam_pulang),
        ]);
    }

    public function riwayat(Request $request)
    {
        Carbon::setLocale('id');
        $user = auth()->user();
        $siswa = $user->siswa;

        $bulanInput = $request->query('bulan');
        try {
            $bulan = ($bulanInput && preg_match('/^\d{4}-\d{2}$/', $bulanInput))
                ? Carbon::createFromFormat('!Y-m', $bulanInput)->startOfMonth()
                : Carbon::now()->startOfMonth();
        } catch (\Throwable) {
            $bulan = Carbon::now()->startOfMonth();
        }

        $liburBulan = DB::table('hari_libur')
            ->whereBetween('tanggal', [$bulan->copy()->startOfMonth()->toDateString(), $bulan->copy()->endOfMonth()->toDateString()])
            ->pluck('keterangan', 'tanggal');

        $baris = $siswa
            ? DB::table('presensi')
                ->where('id_siswa', $siswa->id_siswa)
                ->whereBetween('tanggal', [$bulan->copy()->startOfMonth()->toDateString(), $bulan->copy()->endOfMonth()->toDateString()])
                ->orderByDesc('tanggal')
                ->get()
                ->keyBy('tanggal')
            : collect();

        $hariPertama = $bulan->copy()->startOfMonth();
        $hariTerakhir = $bulan->copy()->endOfMonth();
        $daftarHari = [];

        for ($tanggal = $hariPertama->copy(); $tanggal->lte($hariTerakhir); $tanggal->addDay()) {
            $tgl = $tanggal->toDateString();
            $libur = $liburBulan->get($tgl);
            $catatan = $baris->get($tgl);
            $minggu = $tanggal->dayOfWeek === 0;
            $masuk = $catatan?->jam_masuk;
            $pulang = $catatan?->jam_pulang;
            $alasan = $catatan?->alasan;
            $statusPersetujuan = $catatan?->status;

            if ($libur) {
                $status = 'Libur';
                $statusKelas = 'libur';
            } elseif ($alasan === 'I') {
                $status = (int) $statusPersetujuan === 2 ? 'Izin ditolak' : 'Izin';
                $statusKelas = (int) $statusPersetujuan === 2 ? 'tolak' : 'izin';
            } elseif ($alasan === 'S') {
                $status = (int) $statusPersetujuan === 2 ? 'Sakit ditolak' : 'Sakit';
                $statusKelas = (int) $statusPersetujuan === 2 ? 'tolak' : 'sakit';
            } elseif ($alasan === 'TK') {
                $status = 'Tanpa ket.';
                $statusKelas = 'tk';
            } elseif ($minggu || $tanggal->dayOfWeek === 6) {
                $status = 'Libur';
                $statusKelas = 'libur';
            } elseif ($masuk && $pulang) {
                $status = 'Hadir';
                $statusKelas = 'hadir';
            } elseif ($masuk) {
                $status = 'Belum pulang';
                $statusKelas = 'belum';
            } elseif ($tgl === Carbon::now()->toDateString()) {
                $status = 'Belum absen';
                $statusKelas = 'belum';
            } else {
                continue; // hari kerja yang belum tercatat tidak ditampilkan
            }

            $daftarHari[] = [
                'tanggal' => $tgl,
                'hari' => $tanggal->translatedFormat('d M'),
                'hari_lengkap' => $tanggal->translatedFormat('l, d F Y'),
                'masuk' => $libur ? 'Hari Libur' : ($alasan ? '-' : JadwalHariIni::jam($masuk)),
                'pulang' => ($libur || $alasan) ? '-' : JadwalHariIni::jam($pulang),
                'status' => $status,
                'status_kelas' => $statusKelas,
                'foto_masuk' => $catatan?->foto_masuk ? asset('foto-absen/' . $catatan->foto_masuk) : null,
                'foto_pulang' => $catatan?->foto_pulang ? asset('foto-absen/' . $catatan->foto_pulang) : null,
                'keterangan' => $catatan?->keterangan,
            ];
        }

        $daftarHari = array_reverse($daftarHari);
        $rekap = $siswa ? $this->rekapBulanan($siswa->id_siswa, $bulan) : $this->rekapKosong();

        $bulanLabel = $bulan->translatedFormat('F Y');
        $bulanSebelumnya = $bulan->copy()->subMonth()->format('Y-m');
        $bulanBerikutnya = $bulan->copy()->addMonth()->format('Y-m');
        $opsiBulan = [];
        for ($i = 0; $i < 12; $i++) {
            $b = Carbon::now()->startOfMonth()->subMonths($i);
            $opsiBulan[] = ['nilai' => $b->format('Y-m'), 'label' => $b->translatedFormat('F Y')];
        }

        return view('portal.riwayat', compact(
            'user', 'siswa', 'daftarHari', 'rekap', 'bulan', 'bulanLabel',
            'bulanSebelumnya', 'bulanBerikutnya', 'opsiBulan'
        ));
    }

    private function rekapKosong(): array
    {
        return ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'tanpa_ket' => 0];
    }

    private function rekapBulanan(int $idSiswa, Carbon $bulan): array
    {
        $rekap = $this->rekapKosong();
        $baris = DB::table('presensi')
            ->where('id_siswa', $idSiswa)
            ->whereBetween('tanggal', [$bulan->copy()->startOfMonth()->toDateString(), $bulan->copy()->endOfMonth()->toDateString()])
            ->get(['jam_masuk', 'alasan']);

        foreach ($baris as $row) {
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

        return $rekap;
    }

    public function izin()
    {
        Carbon::setLocale('id');
        $user = auth()->user();
        $siswa = $user->siswa;

        $pengajuan = $siswa
            ? DB::table('presensi')
                ->where('id_siswa', $siswa->id_siswa)
                ->whereIn('alasan', ['I', 'S'])
                ->orderByDesc('tanggal')
                ->orderByDesc('id_presensi')
                ->get()
                ->map(fn ($r) => $this->formatPengajuan($r))
                ->all()
            : [];

        return view('portal.izin', compact('user', 'siswa', 'pengajuan'));
    }

    public function simpanIzin(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = auth()->user();
        $siswa = $user->siswa;
        if (! $siswa) {
            return response()->json(['success' => false, 'message' => 'Akun kamu belum terhubung dengan data siswa.'], 422);
        }

        $data = $request->validate([
            'tanggal' => ['required', 'date', 'after_or_equal:2026-01-01', 'before_or_equal:2030-12-31'],
            'alasan' => ['required', Rule::in(['I', 'S'])],
            'keterangan' => ['required', 'string', 'max:500'],
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date' => 'Format tanggal tidak valid.',
            'tanggal.after_or_equal' => 'Tanggal harus mulai dari tahun 2026.',
            'tanggal.before_or_equal' => 'Tanggal maksimal sampai tahun 2030.',
            'alasan.required' => 'Pilih alasan izin atau sakit.',
            'alasan.in' => 'Alasan tidak valid.',
            'keterangan.required' => 'Keterangan wajib diisi.',
            'keterangan.max' => 'Keterangan maksimal 500 karakter.',
            'bukti.mimes' => 'File bukti harus berformat JPG, PNG, atau PDF.',
            'bukti.max' => 'Ukuran file bukti maksimal 2 MB.',
        ]);

        $tanggal = Carbon::parse($data['tanggal'])->toDateString();
        $ada = DB::table('presensi')
            ->where('id_siswa', $siswa->id_siswa)
            ->where('tanggal', $tanggal)
            ->first();

        if ($ada && (
            $ada->jam_masuk || $ada->jam_pulang ||
            ! in_array($ada->alasan, ['I', 'S'], true) ||
            (int) $ada->status !== 0
        )) {
            return response()->json([
                'success' => false,
                'message' => 'Sudah ada catatan presensi atau pengajuan yang diproses untuk tanggal ini.',
            ], 422);
        }

        $info = JadwalHariIni::untuk(Carbon::parse($tanggal));
        $idJadwal = $info['jadwal']?->id_jadwal
            ?? DB::table('jadwal')->orderBy('id_jadwal')->value('id_jadwal');

        if (! $idJadwal) {
            return response()->json(['success' => false, 'message' => 'Jadwal magang belum tersedia.'], 422);
        }

        $namaBukti = $ada?->bukti_surat;
        if ($request->hasFile('bukti')) {
            $folder = public_path('bukti-izin');
            if (! is_dir($folder)) {
                mkdir($folder, 0755, true);
            }
            $ekstensi = strtolower($request->file('bukti')->getClientOriginalExtension());
            $namaBukti = 'izin-' . $siswa->id_siswa . '-' . $tanggal . '-' . Str::random(6) . '.' . $ekstensi;
            $request->file('bukti')->move($folder, $namaBukti);

            if ($ada?->bukti_surat && is_file($folder . DIRECTORY_SEPARATOR . $ada->bukti_surat)) {
                @unlink($folder . DIRECTORY_SEPARATOR . $ada->bukti_surat);
            }
        }

        $payload = [
            'id_jadwal' => $idJadwal,
            'alasan' => $data['alasan'],
            'keterangan' => trim($data['keterangan']),
            'bukti_surat' => $namaBukti,
            'status' => 0,
            'id_penyetuju' => null,
            'updated_by' => $user->id_users,
            'updated_at' => Carbon::now(),
        ];

        if ($ada) {
            $idPresensi = $ada->id_presensi;
            DB::table('presensi')->where('id_presensi', $idPresensi)->update($payload);
        } else {
            $idPresensi = DB::table('presensi')->insertGetId($payload + [
                'id_siswa' => $siswa->id_siswa,
                'tanggal' => $tanggal,
                'created_by' => $user->id_users,
                'created_at' => Carbon::now(),
            ]);
        }

        $tersimpan = DB::table('presensi')->where('id_presensi', $idPresensi)->first();

        return response()->json([
            'success' => true,
            'message' => $ada ? 'Pengajuan berhasil diperbarui.' : 'Pengajuan izin/sakit berhasil dikirim.',
            'baris' => $this->formatPengajuan($tersimpan),
        ]);
    }

    public function batalkanIzin(int $presensi): JsonResponse
    {
        $user = auth()->user();
        $siswa = $user->siswa;
        $baris = $siswa
            ? DB::table('presensi')->where('id_presensi', $presensi)->where('id_siswa', $siswa->id_siswa)->first()
            : null;

        if (! $baris || ! in_array($baris->alasan, ['I', 'S'], true)) {
            return response()->json(['success' => false, 'message' => 'Pengajuan tidak ditemukan.'], 404);
        }
        if ((int) $baris->status !== 0) {
            return response()->json(['success' => false, 'message' => 'Pengajuan yang sudah diproses tidak bisa dibatalkan.'], 422);
        }

        if ($baris->bukti_surat) {
            $file = public_path('bukti-izin' . DIRECTORY_SEPARATOR . $baris->bukti_surat);
            if (is_file($file)) {
                @unlink($file);
            }
        }

        DB::table('presensi')->where('id_presensi', $presensi)->delete();

        return response()->json(['success' => true, 'message' => 'Pengajuan berhasil dibatalkan.']);
    }

    private function formatPengajuan(object $r): array
    {
        Carbon::setLocale('id');
        $tanggal = Carbon::parse($r->tanggal);
        $status = (int) $r->status;

        return [
            'id_presensi' => (int) $r->id_presensi,
            'tanggal' => $tanggal->translatedFormat('d M'),
            'tanggal_iso' => $tanggal->toDateString(),
            'tanggal_lengkap' => $tanggal->translatedFormat('l, d F Y'),
            'alasan' => $r->alasan,
            'alasan_label' => $r->alasan === 'S' ? 'Sakit' : 'Izin',
            'keterangan' => $r->keterangan,
            'bukti' => $r->bukti_surat ? asset('bukti-izin/' . $r->bukti_surat) : null,
            'status' => $status,
            'status_label' => $status === 1 ? 'Disetujui' : ($status === 2 ? 'Ditolak' : 'Menunggu'),
            'status_kelas' => $status === 1 ? 'setuju' : ($status === 2 ? 'tolak' : 'menunggu'),
        ];
    }

    public function jurnal()
    {
        Carbon::setLocale('id');
        $user = auth()->user();
        $siswa = $user->siswa;

        $semua = $siswa
            ? Jurnal::where('id_siswa', $siswa->id_siswa)->orderByDesc('tanggal')->get()
            : collect();

        $daftarJurnal = $semua->map(
            fn (Jurnal $j) => $this->formatJurnalSiswa(Carbon::parse($j->tanggal), $j)
        )->values()->all();

        $libur = collect(HariLiburNasional::semua())->mapWithKeys(
            fn (array $h) => [$h['tanggal'] => $h['keterangan']]
        )->all();

        return view('portal.jurnal', compact('user', 'siswa', 'daftarJurnal', 'libur'));
    }

    public function simpanJurnal(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = auth()->user();
        $siswa = $user->siswa;
        if (! $siswa) {
            return response()->json(['success' => false, 'message' => 'Akun kamu belum terhubung dengan data siswa.'], 422);
        }

        $data = $request->validate([
            'tanggal' => ['required', 'date', 'after_or_equal:2026-01-01', 'before_or_equal:2030-12-31'],
            'kegiatan' => ['required', 'string', 'min:5', 'max:5000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date' => 'Format tanggal tidak valid.',
            'tanggal.after_or_equal' => 'Tanggal harus mulai dari tahun 2026.',
            'tanggal.before_or_equal' => 'Tanggal maksimal sampai tahun 2030.',
            'kegiatan.required' => 'Kegiatan wajib diisi.',
            'kegiatan.min' => 'Kegiatan minimal 5 karakter.',
            'kegiatan.max' => 'Kegiatan maksimal 5000 karakter.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 3 MB.',
        ]);

        $tanggal = Carbon::parse($data['tanggal']);
        $sudahAda = Jurnal::where('id_siswa', $siswa->id_siswa)->where('tanggal', $tanggal->toDateString())->exists();
        if ($sudahAda) {
            return response()->json([
                'success' => false,
                'message' => 'Jurnal untuk tanggal ini sudah ada. Pilih tanggal lain atau ubah jurnal yang sudah ada.',
            ], 422);
        }

        $jurnal = Jurnal::create([
            'id_siswa' => $siswa->id_siswa,
            'tanggal' => $tanggal->toDateString(),
            'kegiatan' => trim($data['kegiatan']),
            'foto' => $this->simpanFotoJurnal($request, $siswa->id_siswa, null),
            'created_by' => $user->id_users,
            'updated_by' => $user->id_users,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Jurnal berhasil ditambahkan.',
            'baris' => $this->formatJurnalSiswa($tanggal, $jurnal),
        ]);
    }

    public function updateJurnal(Request $request, Jurnal $jurnal): JsonResponse
    {
        /** @var User $user */
        $user = auth()->user();
        $siswa = $user->siswa;
        if (! $siswa || (int) $jurnal->id_siswa !== (int) $siswa->id_siswa) {
            return response()->json(['success' => false, 'message' => 'Jurnal tidak ditemukan.'], 404);
        }

        $data = $request->validate([
            'kegiatan' => ['required', 'string', 'min:5', 'max:5000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'foto_hapus' => ['nullable', 'boolean'],
        ], [
            'kegiatan.required' => 'Kegiatan wajib diisi.',
            'kegiatan.min' => 'Kegiatan minimal 5 karakter.',
            'kegiatan.max' => 'Kegiatan maksimal 5000 karakter.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 3 MB.',
        ]);

        $jurnal->update([
            'kegiatan' => trim($data['kegiatan']),
            'foto' => $this->simpanFotoJurnal($request, $siswa->id_siswa, $jurnal->foto),
            'updated_by' => $user->id_users,
        ]);

        Carbon::setLocale('id');
        return response()->json([
            'success' => true,
            'message' => 'Jurnal berhasil diperbarui.',
            'baris' => $this->formatJurnalSiswa(Carbon::parse($jurnal->tanggal), $jurnal->fresh()),
        ]);
    }

    public function hapusJurnal(Jurnal $jurnal): JsonResponse
    {
        /** @var User $user */
        $user = auth()->user();
        $siswa = $user->siswa;
        if (! $siswa || (int) $jurnal->id_siswa !== (int) $siswa->id_siswa) {
            return response()->json(['success' => false, 'message' => 'Jurnal tidak ditemukan.'], 404);
        }

        Carbon::setLocale('id');
        $tanggal = Carbon::parse($jurnal->tanggal);
        $this->hapusFotoJurnal($jurnal->foto);
        $jurnal->delete();

        return response()->json([
            'success' => true,
            'message' => 'Jurnal berhasil dihapus.',
            'baris' => $this->formatJurnalSiswa($tanggal, null),
        ]);
    }

    private function simpanFotoJurnal(Request $request, int $idSiswa, ?string $fotoLama): ?string
    {
        $folder = public_path('foto-jurnal');
        if ($request->boolean('foto_hapus')) {
            $this->hapusFotoJurnal($fotoLama);
            return null;
        }
        if (! $request->hasFile('foto')) {
            return $fotoLama;
        }
        if (! is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $ekstensi = strtolower($request->file('foto')->getClientOriginalExtension());
        $namaFile = 'jurnal-' . $idSiswa . '-' . Str::random(10) . '.' . $ekstensi;
        $request->file('foto')->move($folder, $namaFile);
        $this->hapusFotoJurnal($fotoLama);

        return $namaFile;
    }

    private function hapusFotoJurnal(?string $namaFile): void
    {
        if (! $namaFile) {
            return;
        }
        $path = public_path('foto-jurnal' . DIRECTORY_SEPARATOR . $namaFile);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private function formatJurnalSiswa(Carbon $tanggal, ?Jurnal $jurnal): array
    {
        Carbon::setLocale('id');

        return [
            'id_jurnal' => $jurnal?->id_jurnal,
            'tanggal_iso' => $tanggal->toDateString(),
            'tanggal_pendek' => $tanggal->translatedFormat('d M'),
            'tanggal_lengkap' => $tanggal->translatedFormat('l, d F Y'),
            'kegiatan' => $jurnal?->kegiatan,
            'foto' => $jurnal?->foto ? asset('foto-jurnal/' . $jurnal->foto) : null,
            'ada_foto' => (bool) $jurnal?->foto,
            'catatan_pembimbing' => $jurnal?->catatan_pembimbing,
            'ada_catatan' => (bool) $jurnal?->catatan_pembimbing,
        ];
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
