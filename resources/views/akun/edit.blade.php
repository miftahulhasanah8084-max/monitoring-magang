@extends('layouts.app')

@section('title', 'Ubah Akun')
@section('judul', 'Ubah Akun')
@section('subjudul', 'Perbarui data dan status akun ' . $akun->nama)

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

        <form method="POST" action="{{ route('akun.update', $akun->id_users) }}">
            @csrf
            @method('PUT')
            @include('akun._form')
        </form>
    </div>
@endsection
