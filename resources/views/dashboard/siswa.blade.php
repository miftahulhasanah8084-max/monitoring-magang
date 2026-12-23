@extends('layouts.app')

@section('title', 'Dashboard Siswa')
@section('judul', 'Dashboard Siswa')
@section('subjudul', 'Halo, ' . auth()->user()->nama)

@section('isi')
    @if (session('error'))
        <div class="alert alert-error"><span class="alert-icon"><i class="ti ti-alert-circle"></i></span><span>{{ session('error') }}</span></div>
    @endif

    <div class="card welcome">
        <h3>Selamat datang, {{ auth()->user()->nama }}</h3>
        <p>Gunakan menu di kiri untuk melihat absen, jurnal, dan riwayat magang Anda.</p>
    </div>
@endsection
