@extends('layouts.app')

@section('title', 'Riwayat Kehadiran')
@section('judul', 'Riwayat')
@section('subjudul', 'Riwayat kehadiran')

@section('isi')
    <style>
        .bulan-bar { display: flex; align-items: center; gap: 10px; }
        .bulan-nav { width: 36px; height: 36px; border-radius: 10px; border: 1px solid #dbe6ff; background: #f4f8ff; color: #0b2a6b; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; font-size: 18px; }
        .bulan-nav:hover { background: #e3ecff; }
        .bulan-select { padding: 8px 34px 8px 14px; border: 1px solid #dbe6ff; border-radius: 10px; background: #fff; color: #0b2a6b; font: 700 13.5px 'Plus Jakarta Sans', Arial, sans-serif; cursor: pointer; }
        .rekap-riwayat { margin-bottom: 22px; }
        .rekap-sub { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .rekap-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-top: 18px; }
        .rekap-item { display: flex; align-items: center; gap: 14px; padding: 16px; border-radius: 12px; border: 1px solid #e8edf7; background: #fafcff; }
        .rekap-item .ico { width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex: 0 0 46px; }
        .rekap-item .lbl { font-size: 12.5px; font-weight: 600; color: #64748b; }
        .rekap-item .num { font-size: 26px; font-weight: 800; color: #0b2a6b; line-height: 1.15; }
        .r-hadir .ico { background: #d1fae5; color: #059669; }
        .r-izin .ico { background: #dbeafe; color: #2563eb; }
        .r-sakit .ico { background: #fef3c7; color: #d97706; }
        .r-tk .ico { background: #fee2e2; color: #dc2626; }
        .catatan-libur { margin: 12px 0 0; font-size: 12.5px; color: #64748b; display: flex; align-items: center; gap: 7px; }
        .catatan-libur i { color: #3b5bb0; font-size: 17px; }
        .status-pill { display: inline-block; padding: 5px 11px; border-radius: 20px; font-size: 12px; font-weight: 700; white-space: nowrap; }
        .s-hadir { background: #d1fae5; color: #047857; }
        .s-izin { background: #dbeafe; color: #1d4ed8; }
        .s-sakit { background: #fef3c7; color: #b45309; }
        .s-tk, .s-tolak { background: #fee2e2; color: #b91c1c; }
        .s-belum { background: #e0e7ff; color: #4338ca; }
        .s-libur { background: #e5e7eb; color: #4b5563; }
        .lihat-btn { padding: 6px 11px; border: 0; border-radius: 8px; background: #e3ecff; color: #0b2a6b; font: 700 12.5px 'Plus Jakarta Sans', Arial, sans-serif; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; }
        .lihat-btn:hover { background: #cddcfb; }
        .foto-modal { position: fixed; inset: 0; z-index: 1300; display: flex; align-items: center; justify-content: center; padding: 24px; background: rgba(11,42,107,.5); backdrop-filter: blur(4px); }
        .foto-modal[hidden] { display: none !important; }
        .foto-card { width: 100%; max-width: 760px; background: #fff; border-radius: 18px; padding: 22px 24px; box-shadow: 0 24px 60px rgba(0,0,0,.28); }
        .foto-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
        .foto-head h3 { margin: 0; font-size: 18px; color: #0b2a6b; }
        .foto-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .foto-slot { border: 1px solid #e8edf7; border-radius: 12px; overflow: hidden; background: #fafcff; }
        .foto-slot .lbl { padding: 9px 12px; font-size: 12.5px; font-weight: 700; color: #3b5bb0; background: #f3f7ff; }
        .foto-slot img { width: 100%; display: block; aspect-ratio: 4 / 3; object-fit: cover; }
        .foto-slot .tidak-ada { padding: 40px 12px; text-align: center; color: #94a3b8; font-size: 13px; }
        @media (max-width: 760px) { .rekap-grid, .foto-grid { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 560px) { .rekap-grid, .foto-grid { grid-template-columns: 1fr; } }
    </style>

    <div class="page-head">
        <div>
            <h2>Riwayat</h2>
            <p>Riwayat kehadiran</p>
        </div>
    </div>

    <div class="card rekap-riwayat">
        <div class="rekap-sub">
            <div>
                <h3 style="margin:0;font-size:18px;font-weight:800;color:#0b2a6b;">Rekap absen kamu per bulan</h3>
                <p style="margin:4px 0 0;font-size:13px;color:#64748b;">Ringkasan kehadiran {{ $bulanLabel }}</p>
            </div>
            <div class="bulan-bar">
                <a class="bulan-nav" href="{{ route('portal.riwayat', ['bulan' => $bulanSebelumnya]) }}" title="Bulan sebelumnya"><i class="ti ti-chevron-left"></i></a>
                <form method="GET" action="{{ route('portal.riwayat') }}">
                    <select class="bulan-select" name="bulan" onchange="this.form.submit()">
                        @foreach ($opsiBulan as $opsi)
                            <option value="{{ $opsi['nilai'] }}" {{ $opsi['nilai'] === $bulan->format('Y-m') ? 'selected' : '' }}>{{ $opsi['label'] }}</option>
                        @endforeach
                    </select>
                </form>
                <a class="bulan-nav" href="{{ route('portal.riwayat', ['bulan' => $bulanBerikutnya]) }}" title="Bulan berikutnya"><i class="ti ti-chevron-right"></i></a>
            </div>
        </div>

        <div class="rekap-grid">
            <div class="rekap-item r-hadir">
                <span class="ico"><i class="ti ti-circle-check"></i></span>
                <div><div class="lbl">Hadir</div><div class="num">{{ $rekap['hadir'] }}</div></div>
            </div>
            <div class="rekap-item r-izin">
                <span class="ico"><i class="ti ti-file-check"></i></span>
                <div><div class="lbl">Izin</div><div class="num">{{ $rekap['izin'] }}</div></div>
            </div>
            <div class="rekap-item r-sakit">
                <span class="ico"><i class="ti ti-heart-rate-monitor"></i></span>
                <div><div class="lbl">Sakit</div><div class="num">{{ $rekap['sakit'] }}</div></div>
            </div>
            <div class="rekap-item r-tk">
                <span class="ico"><i class="ti ti-alert-triangle"></i></span>
                <div><div class="lbl">Tanpa ket.</div><div class="num">{{ $rekap['tanpa_ket'] }}</div></div>
            </div>
        </div>
        <p class="catatan-libur"><i class="ti ti-info-circle"></i> Hari libur tidak dihitung</p>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h3>Daftar kehadiran</h3>
                <p>{{ $bulanLabel }}</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Masuk</th>
                        <th>Pulang</th>
                        <th>Status</th>
                        <th>Foto</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarHari as $row)
                        <tr>
                            <td><strong>{{ $row['hari'] }}</strong></td>
                            <td>{{ $row['masuk'] }}</td>
                            <td>{{ $row['pulang'] }}</td>
                            <td><span class="status-pill s-{{ $row['status_kelas'] }}">{{ $row['status'] }}</span></td>
                            <td>
                                @if ($row['foto_masuk'] || $row['foto_pulang'])
                                    <button type="button" class="lihat-btn" data-tanggal="{{ $row['hari_lengkap'] }}" data-masuk="{{ $row['foto_masuk'] ?? '' }}" data-pulang="{{ $row['foto_pulang'] ?? '' }}">
                                        <i class="ti ti-eye"></i> Lihat
                                    </button>
                                @else
                                    <span style="color:#94a3b8;">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">Belum ada catatan kehadiran untuk bulan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="foto-modal" id="fotoModal" hidden>
        <div class="foto-card">
            <div class="foto-head">
                <h3><i class="ti ti-camera" style="color:#1d438f;"></i> Foto absen <span id="fotoTanggal" style="color:#64748b;font-weight:600;font-size:14px;"></span></h3>
                <button type="button" class="modal-close" id="fotoTutup" aria-label="Tutup">&times;</button>
            </div>
            <div class="foto-grid">
                <div class="foto-slot">
                    <div class="lbl">Absen masuk</div>
                    <img id="fotoMasukImg" alt="Foto absen masuk" hidden>
                    <div class="tidak-ada" id="fotoMasukKosong">Tidak ada foto</div>
                </div>
                <div class="foto-slot">
                    <div class="lbl">Absen pulang</div>
                    <img id="fotoPulangImg" alt="Foto absen pulang" hidden>
                    <div class="tidak-ada" id="fotoPulangKosong">Tidak ada foto</div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('fotoModal');
    const imgMasuk = document.getElementById('fotoMasukImg');
    const imgPulang = document.getElementById('fotoPulangImg');
    const kosongMasuk = document.getElementById('fotoMasukKosong');
    const kosongPulang = document.getElementById('fotoPulangKosong');
    const labelTanggal = document.getElementById('fotoTanggal');

    function atur(img, kosong, url) {
        if (url) {
            img.src = url;
            img.hidden = false;
            kosong.hidden = true;
        } else {
            img.hidden = true;
            img.removeAttribute('src');
            kosong.hidden = false;
        }
    }
    function tutup() { modal.hidden = true; }

    document.querySelectorAll('.lihat-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            labelTanggal.textContent = '· ' + (btn.dataset.tanggal || '');
            atur(imgMasuk, kosongMasuk, btn.dataset.masuk || '');
            atur(imgPulang, kosongPulang, btn.dataset.pulang || '');
            modal.hidden = false;
        });
    });

    document.getElementById('fotoTutup').addEventListener('click', tutup);
    modal.addEventListener('click', function (e) { if (e.target === modal) tutup(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) tutup(); });
})();
</script>
@endpush
