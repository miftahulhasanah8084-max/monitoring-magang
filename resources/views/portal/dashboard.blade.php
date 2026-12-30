@extends('layouts.app')

@php
    $namaDepan = explode(' ', trim(auth()->user()->nama))[0];
    $jam = function ($nilai) {
        return $nilai ? str_replace(':', '.', substr($nilai, 0, 5)) : 'Belum';
    };
@endphp

@section('title', 'Dashboard Siswa')
@section('judul', 'Halo, ' . $namaDepan)
@section('subjudul', 'Selamat datang di aplikasi Monitoring Magang')

@section('isi')
    <style>
        .dasar-row { display: grid; grid-template-columns: 1.5fr 1fr 1fr; gap: 18px; margin-bottom: 22px; }
        .jam-card { background: linear-gradient(135deg, #0b2a6b 0%, #1d438f 100%); color: #fff; border: 0; display: flex; flex-direction: column; justify-content: space-between; min-height: 156px; }
        .jam-card .lbl { font-size: 13px; font-weight: 600; color: #c7d6f2; display: flex; align-items: center; gap: 8px; }
        .jam-card .jam { font-size: 34px; font-weight: 800; letter-spacing: .01em; margin: 12px 0 4px; }
        .jam-card .ket { font-size: 12.5px; color: #d9e5fb; }
        .absen-card { min-height: 156px; display: flex; flex-direction: column; justify-content: space-between; }
        .absen-card .lbl { font-size: 13px; font-weight: 700; color: #64748b; display: flex; align-items: center; gap: 8px; }
        .absen-card .lbl i { font-size: 19px; color: #1d438f; }
        .absen-card .waktu { font-size: 32px; font-weight: 800; color: #0b2a6b; margin: 10px 0 2px; }
        .absen-card .waktu.kosong { color: #94a3b8; font-size: 24px; }
        .absen-card .ket { font-size: 12px; color: #64748b; }
        .rekap-card { padding: 22px 24px; }
        .rekap-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-top: 16px; }
        .rekap-item { display: flex; align-items: center; gap: 14px; padding: 16px; border-radius: 12px; border: 1px solid #e8edf7; background: #fafcff; }
        .rekap-item .ico { width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex: 0 0 46px; }
        .rekap-item .lbl { font-size: 12.5px; font-weight: 600; color: #64748b; }
        .rekap-item .num { font-size: 26px; font-weight: 800; color: #0b2a6b; line-height: 1.15; }
        .r-hadir .ico { background: #d1fae5; color: #059669; }
        .r-izin .ico { background: #dbeafe; color: #2563eb; }
        .r-sakit .ico { background: #fef3c7; color: #d97706; }
        .r-tk .ico { background: #fee2e2; color: #dc2626; }
        @media (max-width: 980px) { .dasar-row { grid-template-columns: 1fr 1fr; } .jam-card { grid-column: 1 / -1; } .rekap-grid { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 560px) { .dasar-row, .rekap-grid { grid-template-columns: 1fr; } }
    </style>

    <div class="page-head">
        <div>
            <h2>Dashboard</h2>
            <p>Ringkasan aktivitas magang kamu</p>
        </div>
        <span class="date-pill"><i class="ti ti-calendar-event"></i> {{ $tanggalLabel }}</span>
    </div>

    <div class="dasar-row">
        <div class="card jam-card">
            <div class="lbl"><i class="ti ti-clock"></i> Jam kerja hari ini</div>
            @if ($libur)
                <div class="jam">Hari Libur</div>
                <div class="ket">{{ $libur->keterangan }}</div>
            @elseif (! $jadwal)
                <div class="jam">Tidak ada jadwal</div>
                <div class="ket">Hari istirahat / jadwal belum ditetapkan</div>
            @else
                <div class="jam">{{ $jam($jadwal->jam_masuk) }} - {{ $jam($jadwal->jam_pulang) }}</div>
                <div class="ket">{{ $jadwal->nama_jadwal }}</div>
            @endif
        </div>

        <div class="card absen-card">
            <div class="lbl"><i class="ti ti-login"></i> Absen masuk</div>
            <div class="waktu {{ $presensiHariIni && $presensiHariIni->jam_masuk ? '' : 'kosong' }}">
                {{ $presensiHariIni && $presensiHariIni->jam_masuk ? $jam($presensiHariIni->jam_masuk) : 'Belum' }}
            </div>
            <div class="ket">{{ $libur ? 'Hari libur' : ($presensiHariIni && $presensiHariIni->jam_masuk ? 'Tercatat hari ini' : 'Belum ada catatan') }}</div>
        </div>

        <div class="card absen-card">
            <div class="lbl"><i class="ti ti-logout"></i> Absen pulang</div>
            <div class="waktu {{ $presensiHariIni && $presensiHariIni->jam_pulang ? '' : 'kosong' }}">
                {{ $presensiHariIni && $presensiHariIni->jam_pulang ? $jam($presensiHariIni->jam_pulang) : 'Belum' }}
            </div>
            <div class="ket">{{ $libur ? 'Hari libur' : ($presensiHariIni && $presensiHariIni->jam_pulang ? 'Tercatat hari ini' : 'Belum ada catatan') }}</div>
        </div>
    </div>

    <div class="card rekap-card">
        <div class="card-head" style="margin-bottom:0;">
            <div>
                <h3>Rekap bulan ini</h3>
                <p>Ringkasan kehadiran {{ \Carbon\Carbon::now()->translatedFormat('F Y') }}</p>
            </div>
            <a href="{{ route('portal.riwayat') }}" class="btn btn-secondary btn-sm"><i class="ti ti-history"></i> Lihat riwayat</a>
        </div>

        <div class="rekap-grid">
            <div class="rekap-item r-hadir">
                <span class="ico"><i class="ti ti-circle-check"></i></span>
                <div><div class="lbl">Hadir</div><div class="num">{{ $rekap['hadir'] }}</div></div>
            </div>
            <div class="rekap-item r-izin">
                <span class="ico"><i class="ti ti-file-check"></i></span>
                <div><div class="lbl">Izin</div><div class="num">{{ $rekap['izin'] }}</div></div>
            </div>
            <div class="rekap-item r-sakit">
                <span class="ico"><i class="ti ti-heart-rate-monitor"></i></span>
                <div><div class="lbl">Sakit</div><div class="num">{{ $rekap['sakit'] }}</div></div>
            </div>
            <div class="rekap-item r-tk">
                <span class="ico"><i class="ti ti-alert-triangle"></i></span>
                <div><div class="lbl">Tanpa ket.</div><div class="num">{{ $rekap['tanpa_ket'] }}</div></div>
            </div>
        </div>
    </div>
@endsection
