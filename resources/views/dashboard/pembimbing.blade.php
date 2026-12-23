@extends('layouts.app')

@section('title', 'Dashboard Pembimbing')
@section('judul', 'Dashboard Pembimbing')
@section('subjudul', 'Halo, ' . auth()->user()->nama)

@section('isi')
    <div class="card welcome">
        <h3>Selamat datang, {{ auth()->user()->nama }}</h3>
        <p>Gunakan menu di kiri untuk memantau peserta bimbingan (fitur lanjutan).</p>
    </div>
@endsection
