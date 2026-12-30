@extends('layouts.app')

@section('title', 'Profil Saya')
@section('judul', 'Profil saya')
@section('subjudul', 'Ubah data diri dan password')

@section('isi')
    @php
        $fotoProfil = $user->foto ? asset('foto-profil/' . $user->foto) : null;
        $inisial = strtoupper(mb_substr($user->nama, 0, 1));
    @endphp

    <style>
        .profil-hero { display: flex; align-items: center; gap: 20px; flex-wrap: wrap; margin-bottom: 22px; }
        .foto-besar { width: 84px; height: 84px; border-radius: 50%; background: #0b2a6b; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 30px; font-weight: 800; overflow: hidden; flex: 0 0 84px; box-shadow: 0 8px 20px rgba(11,42,107,.18); }
        .foto-besar img { width: 100%; height: 100%; object-fit: cover; }
        .profil-identitas { flex: 1; min-width: 220px; }
        .profil-identitas h3 { margin: 0; font-size: 21px; font-weight: 800; color: #0b2a6b; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .profil-identitas .email { margin: 5px 0 0; font-size: 13.5px; color: #64748b; }
        .profil-foto-aksi { display: flex; flex-direction: column; gap: 5px; }
        .profil-foto-aksi small { font-size: 11.5px; color: #64748b; text-align: right; }
        .profil-grid { display: grid; grid-template-columns: 1fr; gap: 20px; align-items: start; max-width: 980px; }
        .profil-grid .card h3 { margin: 0 0 4px; font-size: 18px; font-weight: 800; color: #0b2a6b; }
        .profil-grid .card .sub { margin: 0 0 20px; font-size: 13px; color: #64748b; }
        .profil-grid .form-actions { margin-top: 22px; display: flex; gap: 10px; flex-wrap: wrap; }
        .modal { position: fixed; inset: 0; background: rgba(15,23,42,.45); display: none; align-items: center; justify-content: center; padding: 20px; z-index: 200; }
        .modal.show { display: flex; }
        .modal-card { background: #fff; border-radius: 20px; width: min(100%, 520px); padding: 24px; box-shadow: 0 24px 60px rgba(0,0,0,.2); }
        .modal-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
        .modal-head h3 { margin: 0; font-size: 20px; font-weight: 800; color: #0b2a6b; }
        .modal-head p { margin: 4px 0 0; font-size: 13px; color: #64748b; }
        .modal-close { width: 36px; height: 36px; border: none; border-radius: 10px; background: #f1f5f9; color: #334155; cursor: pointer; font-size: 18px; display: flex; align-items: center; justify-content: center; flex: 0 0 36px; }
        .modal-close:hover { background: #e2e8f0; }
        .btn-secondary { background: #eef2ff; color: #1d438f; }
        .btn-secondary:hover { background: #dbeafe; }
        @media (max-width: 900px) { .profil-foto-aksi small { text-align: left; } }
    </style>

    <div class="page-head">
        <div>
            <h2>Profil saya</h2>
            <p>Ubah data diri dan password</p>
        </div>
    </div>

    <div class="card profil-hero">
        <span class="foto-besar" id="fotoBesar">
            @if ($fotoProfil)
                <img src="{{ $fotoProfil }}" alt="Foto profil">
            @else
                {{ $inisial }}
            @endif
        </span>
        <div class="profil-identitas">
            <h3>
                <span id="profilNama">{{ $user->nama }}</span>
                <span class="badge badge-green">Siswa</span>
            </h3>
            <p class="email" id="profilEmail">{{ $user->email }}</p>
        </div>
        <div class="profil-foto-aksi">
            <input type="file" id="inputFoto" accept=".jpg,.jpeg,.png,image/jpeg,image/png" hidden>
            <button type="button" class="btn btn-primary" id="btnGantiFoto"><i class="ti ti-camera"></i> Ganti foto</button>
            <small>JPG atau PNG, maksimal 2 MB</small>
        </div>
    </div>

    <div class="profil-grid">
        <div class="card">
            <h3>Data diri</h3>
            <p class="sub">Perbarui informasi data diri dan data magang kamu</p>
            <div class="alert alert-error form-error" id="errDataDiri"><span class="alert-icon"><i class="ti ti-alert-circle"></i></span><span id="errDataDiriPesan"></span></div>
            <form id="formDataDiri" method="POST" action="{{ route('portal.profil.update') }}">
                @csrf
                @method('PATCH')
                <div class="form-grid">
                    <div class="field-group">
                        <label for="f_nama">Nama <span class="req">*</span></label>
                        <input type="text" id="f_nama" name="nama" value="{{ old('nama', $user->nama) }}" required maxlength="100">
                    </div>
                    <div class="field-group">
                        <label for="f_email">Email <span class="req">*</span></label>
                        <input type="email" id="f_email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255">
                    </div>
                    @if ($siswa)
                        <div class="field-group">
                            <label for="f_nis">NIS <span class="req">*</span></label>
                            <input type="text" id="f_nis" name="nis" value="{{ old('nis', $siswa->nis) }}" required maxlength="30">
                        </div>
                        <div class="field-group">
                            <label for="f_no_hp">No HP</label>
                            <input type="text" id="f_no_hp" name="no_hp" value="{{ old('no_hp', $siswa->no_hp) }}" maxlength="20">
                        </div>
                        <div class="field-group">
                            <label for="f_instagram">Instagram</label>
                            <input type="text" id="f_instagram" name="instagram" value="{{ old('instagram', $siswa->instagram) }}" maxlength="50" placeholder="@username">
                        </div>
                        <div class="field-group">
                            <label for="f_instansi">Instansi</label>
                            <input type="text" id="f_instansi" value="{{ $instansi }}" readonly>
                        </div>
                    @endif
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" id="btnBukaPassword"><i class="ti ti-key"></i> Ubah password</button>
                    <button type="submit" class="btn btn-primary" id="btnSimpanProfil"><i class="ti ti-device-floppy"></i> Simpan perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="modalPassword" aria-hidden="true">
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="judulModalPassword">
            <div class="modal-head">
                <div>
                    <h3 id="judulModalPassword">Ganti password</h3>
                    <p>Pastikan password baru minimal 6 karakter</p>
                </div>
                <button type="button" class="modal-close" id="btnTutupPassword" aria-label="Tutup"><i class="ti ti-x"></i></button>
            </div>
            <div class="alert alert-error form-error" id="errPassword"><span class="alert-icon"><i class="ti ti-alert-circle"></i></span><span id="errPasswordPesan"></span></div>
            <form id="formPassword" method="POST" action="{{ route('portal.profil.password') }}">
                @csrf
                @method('PATCH')
                <div class="form-grid" style="grid-template-columns:1fr;">
                    <div class="field-group">
                        <label for="f_password_lama">Password lama <span class="req">*</span></label>
                        <input type="password" id="f_password_lama" name="password_lama" required autocomplete="current-password">
                    </div>
                    <div class="field-group">
                        <label for="f_password_baru">Password baru <span class="req">*</span></label>
                        <input type="password" id="f_password_baru" name="password_baru" required minlength="6" autocomplete="new-password">
                    </div>
                    <div class="field-group">
                        <label for="f_password_konfirmasi">Ulangi password baru <span class="req">*</span></label>
                        <input type="password" id="f_password_konfirmasi" name="password_baru_confirmation" required minlength="6" autocomplete="new-password">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" id="btnBatalPassword">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnUbahPassword"><i class="ti ti-key"></i> Simpan password</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content
                || document.querySelector('#formDataDiri input[name="_token"]').value;

            function tampilError(boxId, pesanId, data) {
                const box = document.getElementById(boxId);
                const el = document.getElementById(pesanId);
                let teks = (data && data.message) ? data.message : 'Terjadi kesalahan. Coba lagi.';
                if (data && data.errors) {
                    teks = Object.values(data.errors).flat().join(' ');
                }
                el.textContent = teks;
                box.classList.add('show');
            }
            function sembunyikanError(boxId) {
                document.getElementById(boxId).classList.remove('show');
            }
            function updateNamaTopbar(nama, email) {
                const depan = nama.trim().split(/\s+/)[0];
                const tn = document.getElementById('topbarNama');
                const dn = document.getElementById('dropdownNama');
                const de = document.getElementById('dropdownEmail');
                const pn = document.getElementById('profilNama');
                const pe = document.getElementById('profilEmail');
                if (tn) tn.textContent = depan;
                if (dn) dn.textContent = nama;
                if (de) de.textContent = email;
                if (pn) pn.textContent = nama;
                if (pe) pe.textContent = email;
            }
            function updateAvatar(url, inisial) {
                const isi = url ? '<img src="' + url + '" alt="Foto profil">' : inisial;
                ['topbarAvatar', 'dropdownAvatar', 'fotoBesar'].forEach(function (id) {
                    const el = document.getElementById(id);
                    if (el) el.innerHTML = isi;
                });
            }

            document.getElementById('formDataDiri').addEventListener('submit', async function (e) {
                e.preventDefault();
                sembunyikanError('errDataDiri');
                const btn = document.getElementById('btnSimpanProfil');
                const form = e.currentTarget;
                btn.disabled = true;
                try {
                    const res = await fetch(form.action, {
                        method: 'PATCH',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: new FormData(form),
                    });
                    const data = await res.json().catch(() => null);
                    if (!res.ok || !data || !data.success) {
                        tampilError('errDataDiri', 'errDataDiriPesan', data);
                        return;
                    }
                    updateNamaTopbar(data.profil.nama, data.profil.email);
                    window.notifikasi(data.message);
                } catch (err) {
                    tampilError('errDataDiri', 'errDataDiriPesan', null);
                } finally {
                    btn.disabled = false;
                }
            });

            const modalPassword = document.getElementById('modalPassword');
            function bukaPassword() {
                sembunyikanError('errPassword');
                modalPassword.classList.add('show');
                modalPassword.setAttribute('aria-hidden', 'false');
            }
            function tutupPassword() {
                modalPassword.classList.remove('show');
                modalPassword.setAttribute('aria-hidden', 'true');
                document.getElementById('formPassword').reset();
                sembunyikanError('errPassword');
            }
            document.getElementById('btnBukaPassword').addEventListener('click', bukaPassword);
            document.getElementById('btnTutupPassword').addEventListener('click', tutupPassword);
            document.getElementById('btnBatalPassword').addEventListener('click', tutupPassword);
            modalPassword.addEventListener('click', function (e) {
                if (e.target === modalPassword) tutupPassword();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && modalPassword.classList.contains('show')) tutupPassword();
            });

            document.getElementById('formPassword').addEventListener('submit', async function (e) {
                e.preventDefault();
                sembunyikanError('errPassword');
                const btn = document.getElementById('btnUbahPassword');
                const form = e.currentTarget;
                btn.disabled = true;
                try {
                    const res = await fetch(form.action, {
                        method: 'PATCH',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: new FormData(form),
                    });
                    const data = await res.json().catch(() => null);
                    if (!res.ok || !data || !data.success) {
                        tampilError('errPassword', 'errPasswordPesan', data);
                        return;
                    }
                    tutupPassword();
                    window.notifikasi(data.message);
                } catch (err) {
                    tampilError('errPassword', 'errPasswordPesan', null);
                } finally {
                    btn.disabled = false;
                }
            });

            const inputFoto = document.getElementById('inputFoto');
            document.getElementById('btnGantiFoto').addEventListener('click', function () { inputFoto.click(); });
            inputFoto.addEventListener('change', async function () {
                if (!inputFoto.files.length) return;
                sembunyikanError('errDataDiri');
                const body = new FormData();
                body.append('foto', inputFoto.files[0]);
                const btn = document.getElementById('btnGantiFoto');
                btn.disabled = true;
                try {
                    const res = await fetch('{{ route('portal.profil.foto') }}', {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: body,
                    });
                    const data = await res.json().catch(() => null);
                    if (!res.ok || !data || !data.success) {
                        tampilError('errDataDiri', 'errDataDiriPesan', data);
                        return;
                    }
                    updateAvatar(data.foto, data.inisial);
                    window.notifikasi(data.message);
                } catch (err) {
                    tampilError('errDataDiri', 'errDataDiriPesan', null);
                } finally {
                    btn.disabled = false;
                    inputFoto.value = '';
                }
            });
        })();
    </script>
@endpush
