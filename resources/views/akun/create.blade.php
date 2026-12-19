@extends('layouts.app')

@section('title', 'Tambah Akun')
@section('judul', 'Tambah Akun')
@section('subjudul', 'Buat akun login baru untuk pengguna')

@section('isi')
    <div class="card form-card">
        @if ($errors->any())
            <div class="alert alert-error">
                <strong>Periksa lagi:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('akun.store') }}">
            @csrf
            @include('akun._form')
        </form>
    </div>
@endsection
