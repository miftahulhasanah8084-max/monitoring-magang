@extends('layouts.app')

@section('title', 'Data Siswa')
@section('judul', 'Data Siswa')
@section('subjudul', 'Kelola data peserta magang dari sekolah dan universitas')

@section('isi')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif

    <div id="siswaToast" class="toast" hidden></div>

    <div class="card">
        <div class="card-head">
            <h3>Daftar Siswa / Peserta Magang</h3>
            <button type="button" class="btn btn-primary" id="btnTambahSiswa">
                <i class="ti ti-plus"></i> Tambah Siswa
            </button>
        </div>

        <div class="table-wrap">
            <table id="siswa-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIS/NIM</th>
                        <th>Nama</th>
                        <th>Instansi</th>
                        <th>Periode</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($siswa as $item)
                        <tr data-id="{{ $item->id_siswa }}">
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $item->nis }}</td>
                            <td><strong>{{ $item->nama_siswa }}</strong></td>
                            <td>{{ $item->instansi?->nama_instansi ?? '-' }}</td>
                            <td>{{ optional($item->tanggal_mulai)->format('d/m/Y') }} - {{ optional($item->tanggal_selesai)->format('d/m/Y') }}</td>
                            <td>
                                <span class="badge {{ $item->is_active ? 'badge-green' : 'badge-gray' }}">
                                    {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <button type="button" class="btn btn-sm btn-edit"
                                        data-id="{{ $item->id_siswa }}"
                                        data-nis="{{ $item->nis }}"
                                        data-nama="{{ $item->nama_siswa }}"
                                        data-instansi="{{ $item->id_instansi }}"
                                        data-email="{{ $item->email }}"
                                        data-nohp="{{ $item->no_hp }}"
                                        data-ig="{{ $item->instagram }}"
                                        data-mulai="{{ optional($item->tanggal_mulai)->format('Y-m-d') }}"
                                        data-selesai="{{ optional($item->tanggal_selesai)->format('Y-m-d') }}"
                                        data-active="{{ $item->is_active ? 1 : 0 }}">
                                        <i class="ti ti-edit"></i> Ubah
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger btn-delete"
                                        data-id="{{ $item->id_siswa }}"
                                        data-nama="{{ $item->nama_siswa }}">
                                        <i class="ti ti-ban"></i> Nonaktifkan
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">Belum ada data siswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal-backdrop" id="siswaModal" hidden>
        <div class="modal-card">
            <div class="modal-head">
                <h3 id="modalTitle">Tambah Siswa</h3>
                <button type="button" class="modal-close" id="btnTutupModal" aria-label="Tutup">&times;</button>
            </div>

            <div class="alert alert-error" id="modalErrors" hidden></div>

            <form id="siswaForm" method="POST">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div class="form-grid">
                    <div class="field-group">
                        <label for="f_nis">NIS / NIM <span class="req">*</span></label>
                        <input type="text" id="f_nis" name="nis" required maxlength="30">
                    </div>
                    <div class="field-group">
                        <label for="f_nama">Nama Siswa <span class="req">*</span></label>
                        <input type="text" id="f_nama" name="nama_siswa" required maxlength="100">
                    </div>
                    <div class="field-group">
                        <label for="f_instansi">Instansi <span class="req">*</span></label>
                        <select id="f_instansi" name="id_instansi" required>
                            <option value="">-- Pilih instansi --</option>
                            @foreach ($instansi as $i)
                                <option value="{{ $i->id_instansi }}">{{ $i->nama_instansi }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field-group">
                        <label for="f_email">Email</label>
                        <input type="email" id="f_email" name="email" placeholder="opsional">
                    </div>
                    <div class="field-group">
                        <label for="f_nohp">No. HP</label>
                        <input type="text" id="f_nohp" name="no_hp" maxlength="20" placeholder="opsional">
                    </div>
                    <div class="field-group">
                        <label for="f_ig">Instagram</label>
                        <input type="text" id="f_ig" name="instagram" maxlength="50" placeholder="opsional">
                    </div>
                    <div class="field-group">
                        <label for="f_mulai">Tanggal Mulai <span class="req">*</span></label>
                        <input type="date" id="f_mulai" name="tanggal_mulai" required>
                    </div>
                    <div class="field-group">
                        <label for="f_selesai">Tanggal Selesai <span class="req">*</span></label>
                        <input type="date" id="f_selesai" name="tanggal_selesai" required>
                    </div>
                    <div class="field-group field-full">
                        <label class="check">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" id="f_active" name="is_active" value="1" checked>
                            Siswa aktif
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
            const baseUrl = '{{ url('siswa') }}';
            const csrf = '{{ csrf_token() }}';
            const modal = document.getElementById('siswaModal');
            const form = document.getElementById('siswaForm');
            const title = document.getElementById('modalTitle');
            const methodInput = document.getElementById('formMethod');
            const submitBtn = document.getElementById('modalSubmit');
            const errorsBox = document.getElementById('modalErrors');
            const tbody = document.querySelector('#siswa-table tbody');
            let editId = null;

            function setField(id, value) { document.getElementById(id).value = value ?? ''; }
            function clearErrors() { errorsBox.hidden = true; errorsBox.innerHTML = ''; }

            function openModal(mode, btn) {
                clearErrors(); form.reset();
                if (mode === 'edit') {
                    editId = btn.dataset.id;
                    title.textContent = 'Ubah Siswa';
                    setField('f_nis', btn.dataset.nis);
                    setField('f_nama', btn.dataset.nama);
                    setField('f_instansi', btn.dataset.instansi);
                    setField('f_email', btn.dataset.email);
                    setField('f_nohp', btn.dataset.nohp);
                    setField('f_ig', btn.dataset.ig);
                    setField('f_mulai', btn.dataset.mulai);
                    setField('f_selesai', btn.dataset.selesai);
                    document.getElementById('f_active').checked = btn.dataset.active === '1';
                    form.action = baseUrl + '/' + editId;
                    methodInput.value = 'PUT';
                    submitBtn.innerHTML = '<i class="ti ti-device-floppy"></i> Simpan Perubahan';
                } else {
                    editId = null;
                    title.textContent = 'Tambah Siswa';
                    document.getElementById('f_active').checked = true;
                    form.action = baseUrl;
                    methodInput.value = 'POST';
                    submitBtn.innerHTML = '<i class="ti ti-device-floppy"></i> Simpan';
                }
                modal.hidden = false;
                document.getElementById('f_nis').focus();
            }

            function closeModal() { modal.hidden = true; editId = null; clearErrors(); }
            function showErrors(errors) {
                errorsBox.innerHTML = '<ul>' + Object.values(errors || {}).flat().map(function (e) { return '<li>' + e + '</li>'; }).join('') + '</ul>';
                errorsBox.hidden = false;
            }
            function toast(message, type) {
                const el = document.getElementById('siswaToast');
                el.textContent = message; el.className = 'toast toast-' + (type || 'success'); el.hidden = false;
                setTimeout(function () { el.hidden = true; }, 3200);
            }
            async function refreshTable() {
                const res = await fetch(baseUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const fresh = doc.querySelector('#siswa-table tbody');
                if (fresh) tbody.innerHTML = fresh.innerHTML;
            }

            document.getElementById('btnTambahSiswa').addEventListener('click', function () { openModal('create'); });
            document.getElementById('btnTutupModal').addEventListener('click', closeModal);
            document.getElementById('btnBatalModal').addEventListener('click', closeModal);
            modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });

            tbody.addEventListener('click', function (e) {
                const editBtn = e.target.closest('.btn-edit');
                if (editBtn) { openModal('edit', editBtn); return; }
                const delBtn = e.target.closest('.btn-delete');
                if (delBtn) {
                    if (!confirm('Nonaktifkan siswa "' + delBtn.dataset.nama + '"?')) return;
                    fetch(baseUrl + '/' + delBtn.dataset.id, {
                        method: 'DELETE',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf }
                    })
                    .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
                    .then(function (r) {
                        if (!r.ok || !r.data.success) { toast(r.data.message || 'Gagal.', 'error'); return; }
                        toast(r.data.message); refreshTable();
                    })
                    .catch(function () { toast('Gagal menonaktifkan siswa.', 'error'); });
                }
            });

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                clearErrors();
                const payload = new FormData(form);
                payload.set('_method', methodInput.value);
                fetch(form.action, {
                    method: 'POST', body: payload,
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf }
                })
                .then(async function (res) {
                    const data = await res.json().catch(function () { return null; });
                    if (!res.ok) {
                        if (data && data.errors) showErrors(data.errors);
                        else toast((data && data.message) || 'Gagal menyimpan.', 'error');
                        return;
                    }
                    closeModal(); toast(data.message); refreshTable();
                })
                .catch(function () { toast('Gagal menyimpan siswa.', 'error'); });
            });
        })();
    </script>
@endsection
