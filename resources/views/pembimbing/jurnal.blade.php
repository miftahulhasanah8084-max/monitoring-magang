@extends('layouts.app')

@section('title', 'Jurnal Peserta')
@section('judul', 'Jurnal peserta')
@section('subjudul', 'Lihat kegiatan dan foto kegiatan yang diunggah siswa')

@section('isi')
    @php
        $routeIndex = route('pembimbing.jurnal', ['q' => $q]);
    @endphp

    <form method="GET" action="{{ route('pembimbing.jurnal') }}" class="filter-bar">
        <div class="filter-field filter-search">
            <label for="qPembimbing">Cari siswa</label>
            <input type="text" id="qPembimbing" name="q" value="{{ $q }}" placeholder="Nama atau NIS siswa...">
        </div>
        <div class="filter-field">
            <label for="bulanPembimbing">Bulan</label>
            <input type="month" id="bulanPembimbing" name="bulan" value="{{ $bulan->format('Y-m') }}" min="2026-01" max="2030-12">
        </div>
        <div class="filter-field">
            <button type="submit" class="btn btn-primary"><i class="ti ti-search"></i> Tampilkan</button>
        </div>
    </form>

    <div class="card p-card">
        <h3><i class="ti ti-notebook" style="color:#1d438f;"></i> Jurnal &amp; Foto Kegiatan</h3>
        <p class="p-sub">Foto yang diposting siswa tampil di kalender; klik foto untuk melihat detail dan memberi catatan — {{ $bulan->translatedFormat('F Y') }}</p>
        @include('partials.jurnal-pemantauan', [
            'dataJurnal' => $jurnal,
            'bulan' => $bulan,
            'routeIndex' => $routeIndex,
            'routeCatatan' => route('pembimbing.jurnal.catatan', ['jurnal' => '__ID__']),
        ])
    </div>
@endsection
