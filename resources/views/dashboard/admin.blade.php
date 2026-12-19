@extends('layouts.app')

@section('title', 'Dashboard Admin')
@section('judul', 'Dashboard Admin')
@section('subjudul', 'Selamat datang, Admin!')

@section('isi')
    <div class="grid">
        <div class="card stat">
            <div class="ico" style="background:#dbeafe;color:#1d4ed8"><i class="ti ti-users"></i></div>
            <div>
                <div class="label">Total siswa</div>
                <div class="num">{{ \Illuminate\Support\Facades\DB::table('siswa')->count() }}</div>
            </div>
        </div>
        <div class="card stat">
            <div class="ico" style="background:#d1fae5;color:#059669"><i class="ti ti-building"></i></div>
            <div>
                <div class="label">Total instansi</div>
                <div class="num">{{ \Illuminate\Support\Facades\DB::table('instansi')->count() }}</div>
            </div>
        </div>
        <div class="card stat">
            <div class="ico" style="background:#fef3c7;color:#d97706"><i class="ti ti-user"></i></div>
            <div>
                <div class="label">Total akun</div>
                <div class="num">{{ \Illuminate\Support\Facades\DB::table('users')->count() }}</div>
            </div>
        </div>
    </div>

    <div class="card welcome">
        <h3>Selamat datang, {{ auth()->user()->nama }}</h3>
        <p>Gunakan menu di kiri untuk mengelola data master.</p>
    </div>
@endsection