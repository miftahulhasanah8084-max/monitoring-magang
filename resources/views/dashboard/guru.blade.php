@extends('layouts.app')

@section('title', 'Dashboard Guru')
@section('judul', 'Dashboard Guru')
@section('subjudul', 'Halo, ' . auth()->user()->nama)

@section('isi')
    <div class="card welcome">
        <h3>Selamat datang, {{ auth()->user()->nama }}</h3>
        <p>Gunakan menu di kiri untuk memantau siswa dari sekolah Anda (fitur lanjutan).</p>
    </div>
@endsection
