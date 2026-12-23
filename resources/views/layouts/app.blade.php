<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Monitoring Magang')</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.19.0/dist/tabler-icons.min.css">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Plus Jakarta Sans', Arial, sans-serif; color: #0b2a6b; background: linear-gradient(160deg, #f5f6ff 0%, #edf2fe 100%); min-height: 100vh; }
        .sidebar { position: fixed; top: 0; left: 0; bottom: 0; width: 250px; background: #e8efff; border-right: 1px solid #d8e4fb; display: flex; flex-direction: column; padding: 18px 16px; }
        .brand { display: flex; align-items: center; gap: 12px; font-weight: 800; font-size: 17px; line-height: 1.2; padding: 8px 8px 20px; }
        .brand i { font-size: 38px; color: #1d438f; }
        .menu { flex: 1; overflow: auto; }
        .menu-title { padding: 18px 12px 6px; font-size: 12px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #3b5bb0; }
        .menu a { display: flex; align-items: center; gap: 14px; padding: 11px 14px; margin-bottom: 4px; border-radius: 12px; color: #0b2a6b; text-decoration: none; font-weight: 600; font-size: 15px; }
        .menu a i { font-size: 21px; }
        .menu a:hover { background: #e3ecff; }
        .menu a.active { background: #1d438f; color: #fff; box-shadow: 0 6px 14px rgba(29,67,143,.25); }
        .logout button { width: 100%; display: flex; align-items: center; gap: 14px; padding: 12px 14px; background: none; border: 0; border-radius: 12px; color: #0b2a6b; font: 600 15px 'Plus Jakarta Sans', Arial, sans-serif; cursor: pointer; }
        .logout button:hover { background: #fee2e2; color: #b91c1c; }
        .logout i { font-size: 21px; }
        .main { margin-left: 250px; padding: 28px 36px; }
        .topbar { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; }
        .topbar h1 { margin: 0; font-size: 30px; font-weight: 800; }
        .topbar p { margin: 4px 0 0; font-size: 16px; }
        .user { display: flex; align-items: center; gap: 10px; background: #f6f8fe; padding: 8px 18px 8px 8px; border-radius: 40px; font-weight: 600; font-size: 15px; box-shadow: 0 2px 10px rgba(11,42,107,.10); border: 1px solid #e8efff; }
        .avatar { width: 38px; height: 38px; border-radius: 50%; background: #0b2a6b; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; }
        .card { background: #fafcfe; border: 1px solid #edf2fe; border-radius: 18px; padding: 22px; box-shadow: 0 6px 18px rgba(11,42,107,.06); }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px; margin-bottom: 22px; }
        .stat { display: flex; align-items: center; gap: 16px; min-height: 112px; }
        .stat .ico { width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; }
        .stat .label { font-size: 15px; }
        .stat .num { font-size: 34px; font-weight: 800; line-height: 1.1; color: #1d438f; }
        .welcome { border-left: 6px solid #1d438f; background: linear-gradient(90deg, #f6f8fe 0%, #fafcfe 100%); }
        .welcome h3 { margin: 0 0 6px; font-size: 20px; }
        .welcome p { margin: 0; }

        /* Komponen untuk halaman data/master */
        .card-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 16px; flex-wrap: wrap; }
        .card-head h3 { margin: 0; font-size: 20px; }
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
        .check { display: flex; align-items: center; gap: 10px; font-weight: 600; }
        .check input { width: 18px; height: 18px; accent-color: #0b2a6b; }
        .err { color: #b91c1c; font-size: 12px; }
        .form-actions { display: flex; gap: 10px; margin-top: 24px; }
        /* Modal form (tambah/ubah tanpa pindah halaman) */
        .modal-backdrop { position: fixed; inset: 0; z-index: 1000; display: flex; align-items: center; justify-content: center; padding: 24px; background: rgba(11,42,107,.45); backdrop-filter: blur(3px); }
        .modal-backdrop[hidden] { display: none; }
        .modal-card { width: 100%; max-width: 720px; max-height: 90vh; overflow: auto; background: #fafcfe; border-radius: 20px; padding: 26px 28px; box-shadow: 0 24px 60px rgba(0,0,0,.3); border: 1px solid #edf2fe; }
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

        @media (max-width: 700px) { .form-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="brand">
            <i class="ti ti-school"></i>
            <span>Monitoring<br>Magang</span>
        </div>

        <nav class="menu">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="ti ti-home"></i> Dashboard
            </a>

            @if (auth()->user()->id_role == 1)
                <div class="menu-title">Data Master</div>
                <a href="{{ route('instansi.index') }}" class="{{ request()->routeIs('instansi.*') ? 'active' : '' }}"><i class="ti ti-building"></i> Instansi</a>
                <a href="{{ route('siswa.index') }}" class="{{ request()->routeIs('siswa.*') ? 'active' : '' }}"><i class="ti ti-users"></i> Siswa</a>
                <a href="{{ route('group-jadwal.index') }}" class="{{ request()->routeIs('group-jadwal.*') ? 'active' : '' }}"><i class="ti ti-users-group"></i> Group Jadwal</a>
                <a href="{{ route('jadwal.index') }}" class="{{ request()->routeIs('jadwal.*') ? 'active' : '' }}"><i class="ti ti-calendar-time"></i> Jadwal</a>
                <a href="{{ route('hari-libur.index') }}" class="{{ request()->routeIs('hari-libur.*') ? 'active' : '' }}"><i class="ti ti-calendar-event"></i> Hari Libur</a>
                <div class="menu-title">Pengguna</div>
                <a href="{{ route('akun.index') }}" class="{{ request()->routeIs('akun.*') ? 'active' : '' }}"><i class="ti ti-user"></i> Akun</a>
            @elseif (auth()->user()->id_role == 2)
                <div class="menu-title">Magang</div>
                <a href="#"><i class="ti ti-camera"></i> Absen</a>
                <a href="#"><i class="ti ti-notebook"></i> Jurnal</a>
                <a href="#"><i class="ti ti-history"></i> Riwayat</a>
            @elseif (auth()->user()->id_role == 3)
                <div class="menu-title">Pembimbing</div>
                <a href="#"><i class="ti ti-users"></i> Peserta Bimbingan</a>
                <a href="#"><i class="ti ti-notebook"></i> Jurnal Peserta</a>
                <a href="#"><i class="ti ti-history"></i> Riwayat Absensi</a>
            @elseif (auth()->user()->id_role == 4)
                <div class="menu-title">Guru</div>
                <a href="#"><i class="ti ti-users"></i> Siswa Sekolah</a>
                <a href="#"><i class="ti ti-history"></i> Riwayat Absensi</a>
            @endif
        </nav>

        <form method="POST" action="{{ route('logout') }}" class="logout">
            @csrf
            <button type="submit"><i class="ti ti-logout"></i> Logout</button>
        </form>
    </aside>

    <div class="main">
        <div class="topbar">
            <div>
                <h1>@yield('judul', 'Dashboard')</h1>
                <p>@yield('subjudul')</p>
            </div>
            <div class="user">
                <div class="avatar">{{ strtoupper(substr(auth()->user()->nama, 0, 1)) }}</div>
                {{ auth()->user()->nama }}
            </div>
        </div>

        @if (session('error'))
            <div class="alert alert-error"><span class="alert-icon"><i class="ti ti-alert-circle"></i></span><span>{{ session('error') }}</span></div>
        @endif
        @yield('isi')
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
</body>
</html>