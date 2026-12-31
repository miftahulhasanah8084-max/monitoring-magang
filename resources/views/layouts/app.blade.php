<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Monitoring Magang')</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.19.0/dist/tabler-icons.min.css">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Plus Jakarta Sans', Arial, sans-serif; color: #0b2a6b; background: #f4f6fb; min-height: 100vh; }

        /* Kerangka biru tua: sidebar + topbar + area konten */
        .sidebar { position: fixed; top: 0; left: 0; bottom: 0; width: 248px; background: #0b2a6b; display: flex; flex-direction: column; padding: 22px 14px; overflow-y: auto; z-index: 50; }
        .brand { display: flex; align-items: center; gap: 12px; color: #fff; font-weight: 800; font-size: 18px; line-height: 1.2; padding: 6px 12px 26px; }
        .brand i { font-size: 36px; color: #fff; }
        .menu { flex: 1; }
        .menu-title { padding: 18px 14px 8px; font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #89a5df; }
        .menu a { display: flex; align-items: center; gap: 13px; padding: 11px 14px; margin-bottom: 5px; border-radius: 10px; color: #c7d6f2; text-decoration: none; font-weight: 600; font-size: 14.5px; transition: background .18s ease, color .18s ease; }
        .menu a i { font-size: 20px; }
        .menu a:hover { background: rgba(255,255,255,.09); color: #fff; }
        .menu a.active { background: #375086; color: #fff; box-shadow: 0 6px 14px rgba(0,0,0,.16); }

        .main { margin-left: 248px; min-height: 100vh; display: flex; flex-direction: column; }
        .topbar { position: sticky; top: 0; z-index: 40; height: 74px; flex: 0 0 74px; background: #fff; border-bottom: 1px solid #e5eaf4; display: flex; justify-content: space-between; align-items: center; padding: 0 34px; }
        .topbar h1 { margin: 0; font-size: 20px; font-weight: 800; color: #0b2a6b; }
        .topbar p { margin: 3px 0 0; font-size: 12.5px; color: #64748b; }
        .content { padding: 28px 34px 44px; flex: 1; }

        /* Dropdown profil di topbar */
        .user-wrap { position: relative; }
        .user-btn { display: flex; align-items: center; gap: 10px; padding: 6px 12px 6px 6px; background: #f4f6fb; border: 1px solid #e2e8f0; border-radius: 40px; cursor: pointer; color: #0b2a6b; font: 700 14px 'Plus Jakarta Sans', Arial, sans-serif; transition: background .18s ease, border-color .18s ease; }
        .user-btn:hover { background: #e9effc; border-color: #c7d6f2; }
        .user-btn .chevron { font-size: 18px; transition: transform .2s ease; }
        .user-wrap.open .user-btn .chevron { transform: rotate(180deg); }
        .avatar { width: 38px; height: 38px; border-radius: 50%; background: #0b2a6b; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 15px; overflow: hidden; flex: 0 0 38px; }
        .avatar img { width: 100%; height: 100%; object-fit: cover; }
        .user-dropdown { position: absolute; top: calc(100% + 10px); right: 0; width: 260px; background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; box-shadow: 0 18px 44px rgba(11,42,107,.16); overflow: hidden; animation: dropdownIn .18s ease; }
        .user-dropdown[hidden] { display: none; }
        @keyframes dropdownIn { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: translateY(0); } }
        .dropdown-head { padding: 16px 18px 14px; display: flex; align-items: center; gap: 12px; border-bottom: 1px solid #eef2f8; }
        .dropdown-head .avatar { width: 42px; height: 42px; flex-basis: 42px; }
        .dropdown-info { min-width: 0; }
        .dropdown-info strong { display: block; font-size: 14px; color: #0b2a6b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .dropdown-info span { display: block; font-size: 12px; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px; }
        .dropdown-body { padding: 8px; }
        .dropdown-body a, .dropdown-body button { width: 100%; display: flex; align-items: center; gap: 10px; padding: 10px 12px; border: 0; border-radius: 9px; background: none; text-align: left; text-decoration: none; color: #1e293b; font: 600 13.5px 'Plus Jakarta Sans', Arial, sans-serif; cursor: pointer; }
        .dropdown-body a i, .dropdown-body button i { font-size: 18px; color: #3b5bb0; }
        .dropdown-body a:hover { background: #f1f5ff; }
        .dropdown-body button:hover { background: #fef2f2; color: #b91c1c; }
        .dropdown-body button:hover i { color: #dc2626; }

        /* Komponen umum halaman */
        .card { background: #fff; border: 1px solid #e8edf7; border-radius: 14px; padding: 22px; box-shadow: 0 4px 16px rgba(11,42,107,.04); }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px; margin-bottom: 22px; }
        .stat { display: flex; align-items: center; gap: 16px; min-height: 112px; }
        .stat .ico { width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; }
        .stat .label { font-size: 15px; }
        .stat .num { font-size: 34px; font-weight: 800; line-height: 1.1; color: #1d438f; }
        .welcome { border-left: 6px solid #1d438f; background: linear-gradient(90deg, #f6f8fe 0%, #fff 100%); }
        .welcome h3 { margin: 0 0 6px; font-size: 20px; }
        .welcome p { margin: 0; }

        .page-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 22px; }
        .page-head h2 { margin: 0; font-size: 26px; font-weight: 800; color: #0b2a6b; }
        .page-head p { margin: 5px 0 0; font-size: 14px; color: #64748b; }
        .date-pill { display: inline-flex; align-items: center; gap: 8px; padding: 9px 14px; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; font-size: 13px; font-weight: 700; color: #1d438f; box-shadow: 0 2px 8px rgba(11,42,107,.04); }

        .card-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 16px; flex-wrap: wrap; }
        .card-head h3 { margin: 0; font-size: 18px; font-weight: 800; color: #0b2a6b; }
        .card-head p { margin: 4px 0 0; font-size: 13px; color: #64748b; }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; border: 1px solid transparent; border-radius: 10px; font: 600 14px 'Plus Jakarta Sans', Arial, sans-serif; text-decoration: none; cursor: pointer; }
        .btn-primary { background: #0b2a6b; color: #fff; }
        .btn-primary:hover { background: #12378a; }
        .btn-secondary { background: #e3ecff; color: #0b2a6b; }
        .btn-danger { background: #fee2e2; color: #b91c1c; }
        .btn-danger:hover { background: #fecaca; }
        .btn-sm { padding: 7px 11px; font-size: 13px; background: #e3ecff; color: #0b2a6b; }
        .btn:disabled { opacity: .45; cursor: not-allowed; }
        .filter-bar { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; padding: 14px 16px; margin-bottom: 16px; background: #f4f8ff; border: 1px solid #e3ecff; border-radius: 14px; }
        .filter-field { display: flex; flex-direction: column; gap: 5px; }
        .filter-field label { font-weight: 700; font-size: 12px; color: #3b5bb0; }
        .filter-field input, .filter-field select { padding: 9px 12px; border: 1.5px solid #c7d2fe; border-radius: 10px; font: 14px 'Plus Jakarta Sans', Arial, sans-serif; color: #0b2a6b; background: #fff; min-height: 39px; }
        .filter-field input:focus, .filter-field select:focus { outline: 0; border-color: #1d4ed8; box-shadow: 0 0 0 3px rgba(29,78,216,.12); }
        .filter-field.filter-search { flex: 1 1 240px; max-width: 340px; }
        .filter-info { margin-left: auto; align-self: center; font-size: 13px; font-weight: 600; color: #3b5bb0; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 11px 12px; text-align: left; border-bottom: 1px solid #e3ecff; vertical-align: middle; }
        th { color: #3b5bb0; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; background: #f3f7ff; }
        tbody tr:hover { background: #f8faff; }
        .empty { text-align: center; color: #3b5bb0; padding: 24px; }
        .actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; }
        .badge-green { background: #d1fae5; color: #047857; }
        .badge-gray { background: #e5e7eb; color: #4b5563; }
        .alert { display: flex; align-items: flex-start; gap: 12px; padding: 14px 16px; border-radius: 14px; margin-bottom: 18px; font-size: 14px; border: 1px solid transparent; box-shadow: 0 8px 18px rgba(15, 23, 42, .05); animation: alertIn .25s ease; }
        .alert-success { background: #ecfdf5; color: #065f46; border-color: #a7f3d0; }
        .alert-error { background: #fef2f2; color: #991b1b; border-color: #fecaca; }
        .alert-icon { width: 28px; height: 28px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; font-size: 16px; flex: 0 0 28px; margin-top: 1px; }
        .alert-success .alert-icon { background: #d1fae5; color: #059669; }
        .alert-error .alert-icon { background: #fee2e2; color: #dc2626; }
        .alert ul { margin: 0; padding-left: 18px; }
        @keyframes alertIn { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: translateY(0); } }
        .form-card { max-width: 760px; }
        .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
        .field-group { display: flex; flex-direction: column; gap: 6px; }
        .field-full { grid-column: 1 / -1; }
        .field-group label { font-weight: 700; font-size: 14px; }
        .field-group label small { font-weight: 500; color: #3b5bb0; }
        .req { color: #dc2626; }
        .field-group input, .field-group select {
            width: 100%; padding: 11px 13px; border: 1.5px solid #c7d2fe; border-radius: 10px;
            font: 14px 'Plus Jakarta Sans', Arial, sans-serif; color: #0b2a6b; background: #fff;
        }
        .field-group input:focus, .field-group select:focus { outline: 0; border-color: #1d4ed8; box-shadow: 0 0 0 3px rgba(29,78,216,.12); }
        .field-group input[readonly] { background: #f4f6fb; color: #475569; }
        .check { display: flex; align-items: center; gap: 10px; font-weight: 600; }
        .check input { width: 18px; height: 18px; accent-color: #0b2a6b; }
        .err { color: #b91c1c; font-size: 12px; }
        .form-actions { display: flex; gap: 10px; margin-top: 24px; }
        .form-error { display: none; margin-bottom: 14px; }
        .form-error.show { display: flex; }

        /* Modal form (tambah/ubah tanpa pindah halaman) */
        .modal-backdrop { position: fixed; inset: 0; z-index: 1000; display: flex; align-items: center; justify-content: center; padding: 24px; background: rgba(11,42,107,.45); backdrop-filter: blur(3px); }
        .modal-backdrop[hidden] { display: none; }
        .modal-card { width: 100%; max-width: 720px; max-height: 90vh; overflow: auto; background: #fff; border-radius: 20px; padding: 26px 28px; box-shadow: 0 24px 60px rgba(0,0,0,.3); border: 1px solid #edf2fe; }
        .modal-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; }
        .modal-head h3 { margin: 0; font-size: 22px; color: #1d438f; }
        .modal-close { border: 0; background: #e3ecff; color: #0b2a6b; width: 34px; height: 34px; border-radius: 50%; font-size: 24px; line-height: 1; cursor: pointer; }
        .modal-close:hover { background: #fee2e2; color: #b91c1c; }
        .toast { position: fixed; top: 24px; right: 28px; z-index: 1200; display: flex; align-items: center; gap: 12px; min-width: 300px; max-width: 420px; padding: 14px 18px; border-radius: 16px; color: #fff; font: 600 14px 'Plus Jakarta Sans', Arial, sans-serif; box-shadow: 0 16px 34px rgba(0,0,0,.18); animation: toastIn .35s ease; backdrop-filter: blur(6px); }
        .toast[hidden] { display: none !important; }
        .toast-success { background: linear-gradient(135deg, #059669, #10b981); border: 1px solid rgba(255,255,255,.18); }
        .toast-error { background: linear-gradient(135deg, #dc2626, #ef4444); border: 1px solid rgba(255,255,255,.18); }
        .toast-icon { width: 30px; height: 30px; border-radius: 50%; background: rgba(255,255,255,.22); display: inline-flex; align-items: center; justify-content: center; font-size: 17px; flex: 0 0 30px; }
        .toast-msg { line-height: 1.4; }
        @keyframes toastIn { from { opacity: 0; transform: translateY(-18px) scale(.96); } to { opacity: 1; transform: translateY(0) scale(1); } }
        .confirm-backdrop { position: fixed; inset: 0; z-index: 1300; display: flex; align-items: center; justify-content: center; padding: 24px; background: rgba(11,42,107,.48); backdrop-filter: blur(4px); }
        .confirm-backdrop[hidden] { display: none !important; }
        .confirm-card { width: 100%; max-width: 430px; background: #fff; border-radius: 20px; padding: 28px; box-shadow: 0 24px 60px rgba(0,0,0,.28); animation: confirmIn .22s ease; text-align: center; }
        .confirm-icon { width: 56px; height: 56px; margin: 0 auto 14px; border-radius: 50%; background: #e3ecff; color: #0b2a6b; display: flex; align-items: center; justify-content: center; font-size: 28px; }
        .confirm-card h3 { margin: 0 0 8px; font-size: 20px; color: #1d438f; }
        .confirm-card p { margin: 0 0 22px; font-size: 14px; color: #475569; line-height: 1.5; }
        .confirm-actions { display: flex; gap: 10px; justify-content: center; }
        .confirm-actions .btn { min-width: 120px; justify-content: center; }
        @keyframes confirmIn { from { opacity: 0; transform: translateY(12px) scale(.96); } to { opacity: 1; transform: translateY(0) scale(1); } }

        @media (max-width: 860px) {
            .sidebar { width: 72px; padding: 18px 8px; align-items: center; }
            .brand span, .menu-title, .menu a span.label { display: none; }
            .brand { padding: 6px 0 20px; }
            .menu a { justify-content: center; padding: 12px; }
            .main { margin-left: 72px; }
            .topbar, .content { padding-left: 18px; padding-right: 18px; }
        }
        @media (max-width: 700px) { .form-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    @php
        $user = auth()->user();
        $fotoProfil = $user->foto ? asset('foto-profil/' . $user->foto) : null;
        $inisial = strtoupper(mb_substr($user->nama, 0, 1));
    @endphp

    <aside class="sidebar">
        <div class="brand">
            <i class="ti ti-school"></i>
            <span>Monitoring<br>Magang</span>
        </div>

        <nav class="menu">
            @if ($user->id_role == 1)
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><i class="ti ti-home"></i> <span class="label">Dashboard</span></a>
                <div class="menu-title">Data Master</div>
                <a href="{{ route('instansi.index') }}" class="{{ request()->routeIs('instansi.*') ? 'active' : '' }}"><i class="ti ti-building"></i> <span class="label">Instansi</span></a>
                <a href="{{ route('siswa.index') }}" class="{{ request()->routeIs('siswa.*') ? 'active' : '' }}"><i class="ti ti-users"></i> <span class="label">Siswa</span></a>
                <a href="{{ route('group-jadwal.index') }}" class="{{ request()->routeIs('group-jadwal.*') ? 'active' : '' }}"><i class="ti ti-users-group"></i> <span class="label">Group Jadwal</span></a>
                <a href="{{ route('jadwal.index') }}" class="{{ request()->routeIs('jadwal.*') ? 'active' : '' }}"><i class="ti ti-calendar-time"></i> <span class="label">Jadwal</span></a>
                <a href="{{ route('hari-libur.index') }}" class="{{ request()->routeIs('hari-libur.*') ? 'active' : '' }}"><i class="ti ti-calendar-event"></i> <span class="label">Hari Libur</span></a>
                <div class="menu-title">Pemantauan</div>
                <a href="{{ route('pemantauan.index', ['tab' => 'absen']) }}" class="{{ request()->routeIs('pemantauan.index') && request()->query('tab', 'absen') === 'absen' ? 'active' : '' }}"><i class="ti ti-camera"></i> <span class="label">Absen &amp; Foto</span></a>
                <a href="{{ route('pemantauan.index', ['tab' => 'izin']) }}" class="{{ request()->routeIs('pemantauan.index') && request()->query('tab') === 'izin' ? 'active' : '' }}"><i class="ti ti-file-description"></i> <span class="label">Izin / Sakit</span></a>
                <a href="{{ route('pemantauan.index', ['tab' => 'jurnal']) }}" class="{{ request()->routeIs('pemantauan.index') && request()->query('tab') === 'jurnal' ? 'active' : '' }}"><i class="ti ti-notebook"></i> <span class="label">Jurnal Siswa</span></a>
                <a href="{{ route('pemantauan.index', ['tab' => 'rekap']) }}" class="{{ request()->routeIs('pemantauan.index') && request()->query('tab') === 'rekap' ? 'active' : '' }}"><i class="ti ti-chart-bar"></i> <span class="label">Rekap Kehadiran</span></a>
                <div class="menu-title">Pengguna</div>
                <a href="{{ route('akun.index') }}" class="{{ request()->routeIs('akun.*') ? 'active' : '' }}"><i class="ti ti-user"></i> <span class="label">Akun</span></a>
            @elseif ($user->id_role == 2)
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard', 'portal.dashboard') ? 'active' : '' }}"><i class="ti ti-home"></i> <span class="label">Dashboard</span></a>
                <div class="menu-title">Magang</div>
                <a href="{{ route('portal.absen') }}" class="{{ request()->routeIs('portal.absen*') ? 'active' : '' }}"><i class="ti ti-camera"></i> <span class="label">Absen</span></a>
                <a href="{{ route('portal.izin') }}" class="{{ request()->routeIs('portal.izin*') ? 'active' : '' }}"><i class="ti ti-file-description"></i> <span class="label">Izin / sakit</span></a>
                <a href="{{ route('portal.jurnal') }}" class="{{ request()->routeIs('portal.jurnal*') ? 'active' : '' }}"><i class="ti ti-notebook"></i> <span class="label">Jurnal</span></a>
                <a href="{{ route('portal.riwayat') }}" class="{{ request()->routeIs('portal.riwayat*') ? 'active' : '' }}"><i class="ti ti-history"></i> <span class="label">Riwayat</span></a>
            @elseif ($user->id_role == 3)
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><i class="ti ti-home"></i> <span class="label">Dashboard</span></a>
                <div class="menu-title">Pembimbing</div>
                <a href="#"><i class="ti ti-users"></i> <span class="label">Peserta Bimbingan</span></a>
                <a href="{{ route('pembimbing.jurnal') }}" class="{{ request()->routeIs('pembimbing.jurnal*') ? 'active' : '' }}"><i class="ti ti-notebook"></i> <span class="label">Jurnal Peserta</span></a>
                <a href="#"><i class="ti ti-history"></i> <span class="label">Riwayat Absensi</span></a>
            @elseif ($user->id_role == 4)
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><i class="ti ti-home"></i> <span class="label">Dashboard</span></a>
                <div class="menu-title">Guru</div>
                <a href="#"><i class="ti ti-users"></i> <span class="label">Siswa Sekolah</span></a>
                <a href="#"><i class="ti ti-history"></i> <span class="label">Riwayat Absensi</span></a>
            @endif
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <div>
                <h1>@yield('judul', 'Dashboard')</h1>
                <p>@yield('subjudul')</p>
            </div>

            <div class="user-wrap" id="userMenuWrap">
                <button type="button" class="user-btn" id="userMenuBtn" aria-expanded="false" aria-haspopup="true">
                    <span class="avatar" id="topbarAvatar">
                        @if ($fotoProfil)
                            <img src="{{ $fotoProfil }}" alt="Foto profil">
                        @else
                            {{ $inisial }}
                        @endif
                    </span>
                    <span class="user-nama" id="topbarNama">{{ explode(' ', trim($user->nama))[0] }}</span>
                    <i class="ti ti-chevron-down chevron"></i>
                </button>

                <div class="user-dropdown" id="userDropdown" hidden>
                    <div class="dropdown-head">
                        <span class="avatar" id="dropdownAvatar">
                            @if ($fotoProfil)
                                <img src="{{ $fotoProfil }}" alt="Foto profil">
                            @else
                                {{ $inisial }}
                            @endif
                        </span>
                        <div class="dropdown-info">
                            <strong id="dropdownNama">{{ $user->nama }}</strong>
                            <span id="dropdownEmail">{{ $user->email }}</span>
                        </div>
                    </div>
                    <div class="dropdown-body">
                        @if ($user->id_role == 2)
                            <a href="{{ route('portal.profil') }}" class="{{ request()->routeIs('portal.profil') ? 'active' : '' }}"><i class="ti ti-user-circle"></i> Profil</a>
                        @elseif ($user->id_role == 1)
                            <a href="{{ route('akun.index') }}"><i class="ti ti-user-circle"></i> Kelola Akun</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"><i class="ti ti-logout"></i> Logout</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <div class="content">
            @if (session('error'))
                <div class="alert alert-error"><span class="alert-icon"><i class="ti ti-alert-circle"></i></span><span>{{ session('error') }}</span></div>
            @endif
            @yield('isi')
        </div>
    </div>

    <div id="appToast" class="toast toast-success" hidden>
        <span class="toast-icon"><i class="ti ti-circle-check"></i></span>
        <span class="toast-msg" id="appToastPesan"></span>
    </div>

    <div id="appConfirm" class="confirm-backdrop" hidden>
        <div class="confirm-card">
            <div class="confirm-icon"><i class="ti ti-question-mark"></i></div>
            <h3>Konfirmasi</h3>
            <p id="appConfirmPesan"></p>
            <div class="confirm-actions">
                <button type="button" class="btn btn-secondary" id="appConfirmBatal">Batal</button>
                <button type="button" class="btn btn-primary" id="appConfirmYa">Ya, lanjutkan</button>
            </div>
        </div>
    </div>

    <script>
        window.notifikasi = function (pesan, tipe) {
            const el = document.getElementById('appToast');
            if (!el) return;
            el.className = 'toast ' + (tipe === 'error' ? 'toast-error' : 'toast-success');
            el.querySelector('.toast-icon i').className = tipe === 'error' ? 'ti ti-alert-circle' : 'ti ti-circle-check';
            document.getElementById('appToastPesan').textContent = pesan;
            el.hidden = false;
            clearTimeout(window.notifikasiTimer);
            window.notifikasiTimer = setTimeout(function () { el.hidden = true; }, 3800);
        };

        (function () {
            const wrap = document.getElementById('userMenuWrap');
            const btn = document.getElementById('userMenuBtn');
            const drop = document.getElementById('userDropdown');
            if (!wrap || !btn || !drop) return;

            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                const buka = drop.hidden;
                drop.hidden = !buka;
                wrap.classList.toggle('open', buka);
                btn.setAttribute('aria-expanded', String(buka));
            });
            document.addEventListener('click', function (e) {
                if (!wrap.contains(e.target)) {
                    drop.hidden = true;
                    wrap.classList.remove('open');
                    btn.setAttribute('aria-expanded', 'false');
                }
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !drop.hidden) {
                    drop.hidden = true;
                    wrap.classList.remove('open');
                    btn.setAttribute('aria-expanded', 'false');
                }
            });
        })();

        window.konfirmasi = function (pesan, opsi) {
            return new Promise(function (resolve) {
                const el = document.getElementById('appConfirm');
                if (!el) { resolve(window.confirm(pesan)); return; }
                document.getElementById('appConfirmPesan').textContent = pesan;
                const btnYa = document.getElementById('appConfirmYa');
                const btnBatal = document.getElementById('appConfirmBatal');
                btnYa.textContent = (opsi && opsi.ya) || 'Ya, lanjutkan';
                el.hidden = false;
                function tutup(hasil) {
                    el.hidden = true;
                    btnYa.removeEventListener('click', ya);
                    btnBatal.removeEventListener('click', batal);
                    el.removeEventListener('click', luar);
                    resolve(hasil);
                }
                function ya() { tutup(true); }
                function batal() { tutup(false); }
                function luar(e) { if (e.target === el) tutup(false); }
                btnYa.addEventListener('click', ya);
                btnBatal.addEventListener('click', batal);
                el.addEventListener('click', luar);
            });
        };
    </script>
    @stack('scripts')
</body>
</html>
