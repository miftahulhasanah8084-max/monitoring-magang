@extends('layouts.app')

@section('title', 'Data Akun')
@section('judul', 'Data Akun')
@section('subjudul', 'Kelola akun login pengguna sistem')

@section('isi')
    @if (session('success'))
        <div class="alert alert-success"><span class="alert-icon"><i class="ti ti-circle-check"></i></span><span>{{ session('success') }}</span></div>
    @endif
    @if (session('error'))
        <div class="alert alert-error"><span class="alert-icon"><i class="ti ti-alert-circle"></i></span><span>{{ session('error') }}</span></div>
    @endif

    <div id="akunToast" class="toast" hidden></div>

    <div class="card">
        <div class="card-head">
            <h3>Daftar Akun</h3>
            <button type="button" class="btn btn-primary" id="btnTambahAkun">
                <i class="ti ti-plus"></i> Tambah Akun
            </button>
        </div>

        <div class="table-wrap">
            <table id="akun-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Terhubung</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($akun as $item)
                        <tr data-id="{{ $item->id_users }}">
                            <td>{{ $loop->iteration }}</td>
                            <td><strong>{{ $item->nama }}</strong></td>
                            <td>{{ $item->email }}</td>
                            <td>{{ $item->role?->nama_role ?? '-' }}</td>
                            <td>{{ $item->siswa?->nama_siswa ?? ($item->instansi?->nama_instansi ?? '-') }}</td>
                            <td>
                                <span class="badge {{ $item->is_active ? 'badge-green' : 'badge-gray' }}">
                                    {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <button type="button" class="btn btn-sm btn-edit"
                                        data-id="{{ $item->id_users }}"
                                        data-nama="{{ $item->nama }}"
                                        data-email="{{ $item->email }}"
                                        data-role="{{ $item->id_role }}"
                                        data-siswa="{{ $item->id_siswa }}"
                                        data-instansi="{{ $item->id_instansi }}"
                                        data-active="{{ $item->is_active ? 1 : 0 }}">
                                        <i class="ti ti-edit"></i> Ubah
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger btn-delete"
                                        data-id="{{ $item->id_users }}"
                                        data-nama="{{ $item->nama }}"
                                        {{ $item->id_users === auth()->id() ? 'disabled' : '' }}>
                                        <i class="ti ti-ban"></i> Nonaktifkan
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">Belum ada akun.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah / Ubah Akun --}}
    <div class="modal-backdrop" id="akunModal" hidden>
        <div class="modal-card">
            <div class="modal-head">
                <h3 id="modalTitle">Tambah Akun</h3>
                <button type="button" class="modal-close" id="btnTutupModal" aria-label="Tutup">&times;</button>
            </div>

            <div class="alert alert-error" id="modalErrors" hidden></div>

            <form id="akunForm" method="POST">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div class="form-grid">
                    <div class="field-group">
                        <label for="f_nama">Nama <span class="req">*</span></label>
                        <input type="text" id="f_nama" name="nama" required maxlength="100" placeholder="Nama pengguna">
                    </div>

                    <div class="field-group">
                        <label for="f_email">Email <span class="req">*</span></label>
                        <input type="email" id="f_email" name="email" required placeholder="nama@email.com">
                    </div>

                    <div class="field-group">
                        <label for="f_password">Password <span id="passwordHint"></span></label>
                        <input type="password" id="f_password" name="password" minlength="6" placeholder="Minimal 6 karakter">
                    </div>

                    <div class="field-group">
                        <label for="f_role">Role <span class="req">*</span></label>
                        <select id="f_role" name="id_role" required>
                            <option value="">-- Pilih role --</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id_role }}">{{ $role->nama_role }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field-group">
                        <label for="f_siswa">Siswa / Peserta <small>(opsional)</small></label>
                        <select id="f_siswa" name="id_siswa">
                            <option value="">-- Tidak ada --</option>
                            @foreach ($siswa as $s)
                                <option value="{{ $s->id_siswa }}">{{ $s->nama_siswa }} ({{ $s->nis }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field-group">
                        <label for="f_instansi">Instansi <small>(opsional)</small></label>
                        <select id="f_instansi" name="id_instansi">
                            <option value="">-- Tidak ada --</option>
                            @foreach ($instansi as $i)
                                <option value="{{ $i->id_instansi }}">{{ $i->nama_instansi }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field-group field-full">
                        <label class="check">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" id="f_active" name="is_active" value="1" checked>
                            Akun aktif (centang untuk mengizinkan login)
                        </label>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="modalSubmit"><i class="ti ti-device-floppy"></i> Simpan</button>
                    <button type="button" class="btn btn-secondary" id="btnBatalModal">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const baseUrl = '{{ url('akun') }}';
            const csrf = '{{ csrf_token() }}';
            const modal = document.getElementById('akunModal');
            const form = document.getElementById('akunForm');
            const title = document.getElementById('modalTitle');
            const methodInput = document.getElementById('formMethod');
            const submitBtn = document.getElementById('modalSubmit');
            const errorsBox = document.getElementById('modalErrors');
            const passwordHint = document.getElementById('passwordHint');
            const passwordInput = document.getElementById('f_password');
            const tbody = document.querySelector('#akun-table tbody');
            let editId = null;

            function setField(id, value) {
                document.getElementById(id).value = value ?? '';
            }

            function clearErrors() {
                errorsBox.hidden = true;
                errorsBox.innerHTML = '';
            }

            function openModal(mode, btn) {
                clearErrors();
                form.reset();

                if (mode === 'edit') {
                    editId = btn.dataset.id;
                    title.textContent = 'Ubah Akun';
                    setField('f_nama', btn.dataset.nama);
                    setField('f_email', btn.dataset.email);
                    setField('f_role', btn.dataset.role);
                    setField('f_siswa', btn.dataset.siswa);
                    setField('f_instansi', btn.dataset.instansi);
                    document.getElementById('f_active').checked = btn.dataset.active === '1';
                    passwordInput.required = false;
                    passwordHint.textContent = '(kosongkan jika tidak diubah)';
                    form.action = baseUrl + '/' + editId;
                    methodInput.value = 'PUT';
                    submitBtn.innerHTML = '<i class="ti ti-device-floppy"></i> Simpan Perubahan';
                } else {
                    editId = null;
                    title.textContent = 'Tambah Akun';
                    document.getElementById('f_active').checked = true;
                    passwordInput.required = true;
                    passwordHint.innerHTML = '<span class="req">*</span>';
                    form.action = baseUrl;
                    methodInput.value = 'POST';
                    submitBtn.innerHTML = '<i class="ti ti-device-floppy"></i> Simpan';
                }

                modal.hidden = false;
                document.getElementById('f_nama').focus();
            }

            function closeModal() {
                modal.hidden = true;
                editId = null;
                clearErrors();
            }

            function showErrors(errors) {
                const items = Object.values(errors || {}).flat();
                errorsBox.innerHTML = '<span class="alert-icon"><i class="ti ti-alert-circle"></i></span><div><strong>Periksa kembali:</strong><ul>' + items.map(function (e) { return '<li>' + e + '</li>'; }).join('') + '</ul></div>';
                errorsBox.hidden = false;
            }

            function toast(message, type) {
                const el = document.getElementById('akunToast');
                el.className = 'toast toast-' + (type || 'success');
                el.innerHTML = '<span class="toast-icon"><i class="ti ' + ((type === 'error') ? 'ti-alert-circle' : 'ti-circle-check') + '"></i></span>'
                    + '<span class="toast-msg">' + message + '</span>';
                el.hidden = false;
                clearTimeout(el._t);
                el._t = setTimeout(function () { el.hidden = true; }, 3200);
            }

            async function refreshTable() {
                const res = await fetch(baseUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const fresh = doc.querySelector('#akun-table tbody');
                if (fresh) tbody.innerHTML = fresh.innerHTML;
            }

            document.getElementById('btnTambahAkun').addEventListener('click', function () { openModal('create'); });
            document.getElementById('btnTutupModal').addEventListener('click', closeModal);
            document.getElementById('btnBatalModal').addEventListener('click', closeModal);
            modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });

            tbody.addEventListener('click', function (e) {
                const editBtn = e.target.closest('.btn-edit');
                if (editBtn) { openModal('edit', editBtn); return; }

                const delBtn = e.target.closest('.btn-delete');
                if (delBtn && !delBtn.disabled) {
                    konfirmasi('Nonaktifkan akun ' + delBtn.dataset.nama + '?', { ya: 'Ya, nonaktifkan' }).then(function (ok) {
                        if (!ok) return;
                        fetch(baseUrl + '/' + delBtn.dataset.id, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': csrf
                            }
                        })
                        .then(function (r) { return r.json(); })
                        .then(function (data) {
                            if (!data.success) { toast(data.message, 'error'); return; }
                            toast(data.message);
                            refreshTable();
                        })
                        .catch(function () { toast('Gagal menonaktifkan akun.', 'error'); });
                    });
                }
            });

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                clearErrors();

                const payload = new FormData(form);
                payload.set('_method', methodInput.value);

                fetch(form.action, {
                    method: 'POST',
                    body: payload,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf
                    }
                })
                .then(async function (res) {
                    const data = await res.json().catch(function () { return null; });
                    if (!res.ok) {
                        if (data && data.errors) showErrors(data.errors);
                        else toast((data && data.message) || 'Gagal menyimpan akun.', 'error');
                        return;
                    }
                    closeModal();
                    toast(data.message);
                    refreshTable();
                })
                .catch(function () { toast('Gagal menyimpan akun.', 'error'); });
            });
        })();
    </script>
@endsection
