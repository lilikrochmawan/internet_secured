@extends('layouts.admin')

@section('title', 'Client Buka Sementara')

@section('styles')
<style>
    .device-filter {
        background-color: white;
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 16px 20px;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }

    .form-control {
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        padding: 8px 14px;
        font-size: 0.9rem;
        outline: none;
        background-color: white;
    }

    .grid-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin-bottom: 24px;
    }

    .stat-card {
        background: white;
        border: 1px solid var(--border-color);
        border-radius: 20px;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 16px;
        box-shadow: var(--shadow-sm);
    }

    .stat-icon {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        flex-shrink: 0;
    }

    .card {
        background: white;
        border: 1px solid var(--border-color);
        border-radius: 20px;
        overflow: hidden;
        box-shadow: var(--shadow-sm);
    }

    .card-header {
        padding: 18px 22px;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .table-responsive {
        width: 100%;
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.88rem;
    }

    thead th {
        background: #f8fafc;
        color: #475569;
        font-weight: 700;
        text-align: left;
        padding: 13px 16px;
        border-bottom: 1px solid var(--border-color);
        white-space: nowrap;
    }

    tbody td {
        padding: 14px 16px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    tbody tr:hover {
        background-color: #f8fafc;
    }

    .badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 10px;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .badge-warning {
        background: #fef3c7;
        color: #b45309;
    }

    .badge-success {
        background: #dcfce7;
        color: #15803d;
    }

    .badge-secondary {
        background: #f1f5f9;
        color: #475569;
    }

    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        border: none;
        border-radius: 10px;
        padding: 9px 16px;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.18s ease;
        line-height: 1.2;
        white-space: nowrap;
    }

    .btn:active {
        transform: scale(0.97);
    }

    .btn-primary {
        background: linear-gradient(135deg, #4f46e5, #6366f1);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
    }

    .btn-primary:hover {
        background: linear-gradient(135deg, #4338ca, #4f46e5);
        box-shadow: 0 6px 16px rgba(79, 70, 229, 0.35);
    }

    .btn-danger {
        background: linear-gradient(135deg, #dc2626, #ef4444);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(220, 38, 38, 0.22);
    }

    .btn-danger:hover {
        background: linear-gradient(135deg, #b91c1c, #dc2626);
        box-shadow: 0 6px 16px rgba(220, 38, 38, 0.32);
    }

    .btn-danger-soft {
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
    }

    .btn-danger-soft:hover {
        background: #dc2626;
        color: #ffffff;
        border-color: #dc2626;
        box-shadow: 0 4px 12px rgba(220, 38, 38, 0.22);
    }

    .btn-secondary {
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
    }

    .btn-secondary:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
</style>
@endsection

@section('content')
    <div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--text-dark); margin: 0;">Client Buka Sementara</h1>
            <p style="font-size: 0.88rem; color: var(--text-gray); margin-top: 4px;">
                Daftar pelanggan yang belum membayar melewati jatuh tempo dan aksesnya masih terbuka sementara (akan otomatis terisolir kembali setelah pukul 00:00).
            </p>
        </div>
        <div>
            @if($mikrotikConnected)
                <span class="badge badge-success"><i class="fa-solid fa-circle-check"></i> Sinkron Live Mikrotik</span>
            @else
                <span class="badge badge-secondary"><i class="fa-solid fa-database"></i> Mode Database (Mikrotik Tidak Terjangkau)</span>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('admin.monitoring.buka_sementara') }}" class="device-filter">
        <div style="display: flex; align-items: center; gap: 8px;">
            <label for="device_id" style="font-weight: 600; font-size: 0.85rem; color: #334155;">Router:</label>
            <select name="device_id" id="device_id" class="form-control" onchange="this.form.submit()">
                <option value="all" {{ $selected_device_id === 'all' ? 'selected' : '' }}>Semua Mikrotik</option>
                @foreach($mikrotik_devices as $mik)
                    <option value="{{ $mik->id_mikrotik }}" {{ (string) $selected_device_id === (string) $mik->id_mikrotik ? 'selected' : '' }}>
                        {{ $mik->nama_mikrotik }} ({{ $mik->ip }})
                    </option>
                @endforeach
            </select>
        </div>

        <div style="flex: 1; min-width: 220px;">
            <input type="text" name="search" class="form-control" style="width: 100%;" value="{{ $search }}" placeholder="Cari nama, kode pelanggan, username PPPoE, atau no. WA...">
        </div>

        <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-magnifying-glass"></i> Cari
        </button>
        @if($search !== '' || $selected_device_id !== 'all')
            <a href="{{ route('admin.monitoring.buka_sementara') }}" class="btn btn-secondary">
                <i class="fa-solid fa-rotate-left"></i> Reset
            </a>
        @endif
    </form>

    <div class="grid-stats">
        <div class="stat-card" style="justify-content: space-between;">
            <div style="display: flex; align-items: center; gap: 16px;">
                <div class="stat-icon" style="background: #ffedd5; color: #ea580c;">
                    <i class="fa-solid fa-unlock-keyhole"></i>
                </div>
                <div>
                    <div style="font-size: 1.6rem; font-weight: 800; color: #ea580c; line-height: 1.1;">{{ $items->count() }}</div>
                    <div style="font-size: 0.82rem; font-weight: 600; color: #64748b; margin-top: 4px;">Total Client Buka Sementara</div>
                </div>
            </div>
            @if($items->isNotEmpty())
                <button type="button" class="btn btn-danger" onclick="document.getElementById('blokirSemuaModal').style.display='flex'">
                    <i class="fa-solid fa-ban"></i> Blokir Semua ({{ $items->count() }})
                </button>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 style="font-size: 1rem; font-weight: 700; color: var(--text-dark); margin: 0;">Daftar Pelanggan Buka Sementara</h3>
            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <span style="font-size: 0.8rem; color: #64748b;">Menampilkan {{ $items->count() }} pelanggan</span>
                @if($items->isNotEmpty())
                    <button type="button" class="btn btn-danger" style="padding: 7px 14px; font-size: 0.8rem;" onclick="document.getElementById('blokirSemuaModal').style.display='flex'">
                        <i class="fa-solid fa-ban"></i> Blokir Semua
                    </button>
                @endif
            </div>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Pelanggan</th>
                        <th>PPPoE / IP</th>
                        <th>Periode Tagihan</th>
                        <th>Jatuh Tempo</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th style="text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $index => $tx)
                        @php
                            $p = $tx->pelanggan;
                            $uname = $p?->users?->first()?->username ?? '-';
                            $periode = (is_string($tx->bulan_tahun) && strlen($tx->bulan_tahun) === 6)
                                ? substr($tx->bulan_tahun, 0, 2) . '-' . substr($tx->bulan_tahun, 2)
                                : ($tx->bulan_tahun ?? '-');
                            $dueFormatted = $tx->jatuh_tempo
                                ? \Carbon\Carbon::parse($tx->jatuh_tempo)->translatedFormat('d F Y')
                                : ($p?->jatuh_tempo ? \Carbon\Carbon::parse($p->jatuh_tempo)->translatedFormat('d F Y') : '-');
                        @endphp
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <div style="font-weight: 700; color: var(--text-dark);">{{ $p->nama_pelanggan ?? '-' }}</div>
                                <div style="font-size: 0.78rem; color: #64748b;">{{ $p->kode_pelanggan ?? '-' }} • {{ $p->no_telp ?? '-' }}</div>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #334155;">{{ $uname }}</div>
                                @if(!empty($p?->ip_address))
                                    <div style="font-size: 0.75rem; color: #64748b;">IP: {{ $p->ip_address }}</div>
                                @endif
                            </td>
                            <td>{{ $periode }}</td>
                            <td style="color: #dc2626; font-weight: 600;">{{ $dueFormatted }}</td>
                            <td style="font-weight: 700;">Rp {{ number_format($tx->jml_bayar ?? 0, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge badge-warning">
                                    <i class="fa-solid fa-unlock-keyhole"></i> Buka Sementara
                                </span>
                            </td>
                            <td style="text-align: center;">
                                <form action="{{ route('admin.transaksi.blokir') }}" method="POST" onsubmit="return confirm('Blokir/isolir akses internet pelanggan {{ addslashes($p->nama_pelanggan ?? '') }} di Mikrotik sekarang?')">
                                    @csrf
                                    <input type="hidden" name="id_tagihan" value="{{ $tx->id_tagihan }}">
                                    <button type="submit" class="btn btn-danger-soft" style="padding: 7px 13px; font-size: 0.8rem;">
                                        <i class="fa-solid fa-ban"></i> Blokir Sekarang
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 32px; color: #64748b;">
                                <i class="fa-solid fa-circle-check" style="font-size: 1.6rem; color: #22c55e; display: block; margin-bottom: 8px;"></i>
                                Tidak ada pelanggan berstatus Buka Sementara saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($items->isNotEmpty())
    <!-- Popup Konfirmasi Blokir Semua -->
    <div id="blokirSemuaModal" style="position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 9998; display: none; align-items: center; justify-content: center; padding: 16px;">
        <div style="background: #ffffff; border-radius: 18px; width: min(450px, 100%); box-shadow: 0 20px 45px rgba(15, 23, 42, 0.25); overflow: hidden;">
            <div style="padding: 18px 22px; background: #fef2f2; border-bottom: 1px solid #fecaca; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 10px; color: #b91c1c; font-weight: 800; font-size: 1rem;">
                    <i class="fa-solid fa-ban" style="font-size: 1.15rem;"></i>
                    <span>Konfirmasi Blokir Semua</span>
                </div>
                <button type="button" onclick="document.getElementById('blokirSemuaModal').style.display='none'" style="background: none; border: none; font-size: 1.4rem; line-height: 1; color: #991b1b; cursor: pointer;">&times;</button>
            </div>
            <form action="{{ route('admin.monitoring.buka_sementara.blokir_semua') }}" method="POST" onsubmit="var b=document.getElementById('btnSubmitBlokirSemua'); b.disabled=true; b.innerHTML='<i class=\'fa-solid fa-spinner fa-spin\'></i> Memproses...';">
                @csrf
                @foreach($items as $tx)
                    <input type="hidden" name="tagihan_ids[]" value="{{ $tx->id_tagihan }}">
                @endforeach
                <div style="padding: 20px 22px; color: #334155; font-size: 0.92rem; line-height: 1.6;">
                    <p style="margin: 0 0 12px 0; font-weight: 700; color: #0f172a;">
                        Apakah Anda yakin akan memblokir semua pelanggan Buka Sementara?
                    </p>
                    <div style="background: #fff7ed; border: 1px solid #fed7aa; border-radius: 12px; padding: 12px 14px; font-size: 0.85rem; color: #9a3412;">
                        Sebanyak <strong>{{ $items->count() }} pelanggan</strong> pada daftar ini akan langsung diisolir di Mikrotik dan koneksi aktifnya akan diputus.
                    </div>
                </div>
                <div style="padding: 0 22px 18px; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('blokirSemuaModal').style.display='none'">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmitBlokirSemua" class="btn btn-danger">
                        <i class="fa-solid fa-ban"></i> Ya, Blokir Semua
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    @if(!$mikrotikConnected || !empty($disconnectedRouters))
    <!-- Popup Peringatan Mikrotik Tidak Terhubung -->
    <div id="mikrotikDisconnectedModal" style="position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 16px;">
        <div style="background: #ffffff; border-radius: 18px; width: min(440px, 100%); box-shadow: 0 20px 45px rgba(15, 23, 42, 0.25); overflow: hidden;">
            <div style="padding: 18px 22px; background: #fef2f2; border-bottom: 1px solid #fecaca; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 10px; color: #b91c1c; font-weight: 800; font-size: 1rem;">
                    <i class="fa-solid fa-triangle-exclamation" style="font-size: 1.2rem;"></i>
                    <span>Mikrotik Tidak Terhubung</span>
                </div>
                <button type="button" onclick="document.getElementById('mikrotikDisconnectedModal').style.display='none'" style="background: none; border: none; font-size: 1.4rem; line-height: 1; color: #991b1b; cursor: pointer;">&times;</button>
            </div>
            <div style="padding: 20px 22px; color: #334155; font-size: 0.9rem; line-height: 1.55;">
                @if(!$mikrotikConnected)
                    <p style="margin: 0 0 10px 0; font-weight: 600; color: #0f172a;">
                        Koneksi ke Router Mikrotik gagal / tidak terhubung.
                    </p>
                    <p style="margin: 0 0 12px 0; color: #64748b; font-size: 0.84rem;">
                        Data yang ditampilkan saat ini menggunakan data fallback dari database. Harap periksa koneksi jaringan, IP, atau kredensial API Mikrotik Anda.
                    </p>
                @else
                    <p style="margin: 0 0 10px 0; font-weight: 600; color: #0f172a;">
                        Sebagian Router Mikrotik tidak terhubung:
                    </p>
                @endif

                @if(!empty($disconnectedRouters))
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 12px; font-size: 0.82rem; color: #475569;">
                        <strong>Router tidak terjangkau:</strong>
                        <ul style="margin: 6px 0 0 18px; padding: 0;">
                            @foreach($disconnectedRouters as $rName)
                                <li>{{ $rName }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
            <div style="padding: 0 22px 18px; display: flex; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('mikrotikDisconnectedModal').style.display='none'" class="btn btn-primary" style="padding: 8px 20px;">
                    Mengerti
                </button>
            </div>
        </div>
    </div>
    @endif
@endsection
