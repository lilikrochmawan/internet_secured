@extends('layouts.admin')

@section('title', 'Riwayat Promo Pelanggan')

@section('styles')
<style>
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 10px 18px;
        border-radius: 12px;
        font-weight: 600;
        font-size: 0.9rem;
        cursor: pointer;
        border: none;
        transition: all 0.2s ease;
        text-decoration: none;
    }

    .btn-primary {
        background: var(--primary-gradient);
        color: white;
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(79, 70, 229, 0.35);
    }

    .btn-danger {
        background-color: #fee2e2;
        color: var(--danger);
    }

    .btn-danger:hover {
        background-color: #fca5a5;
        color: #991b1b;
    }

    .table-container {
        width: 100%;
        overflow-x: auto;
        margin-top: 16px;
    }

    .table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.9rem;
    }

    .table th, .table td {
        padding: 14px 16px;
        text-align: left;
        border-bottom: 1px solid var(--border-color);
    }

    .table th {
        background-color: #f8fafc;
        color: var(--text-gray);
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.5px;
    }

    .table tr {
        transition: background-color 0.2s;
    }

    .table tr:hover {
        background-color: #f8fafc;
    }

    .form-control {
        width: 100%;
        padding: 10px 14px;
        border: 1px solid var(--border-color);
        border-radius: 12px;
        font-size: 0.95rem;
        color: var(--text-dark);
        background-color: #f8fafc;
        transition: all 0.2s;
        outline: none;
    }

    .form-control:focus {
        border-color: var(--primary);
        background-color: var(--bg-white);
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }
</style>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div class="card-title">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <span>Riwayat Promo (Sudah Habis)</span>
        </div>
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <a href="{{ route('admin.promo.index') }}" class="btn" style="background-color:#f1f5f9; color:#334155; border:1px solid #cbd5e1;">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Promo Aktif
            </a>
            <a href="{{ route('admin.promo.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Tambah Promo
            </a>
        </div>
    </div>

    <!-- Search Form -->
    <div style="display:flex; justify-content:space-between; align-items:center; margin-top: 10px; margin-bottom:16px; flex-wrap:wrap; gap:12px;">
        <div></div>
        <div>
            <form method="GET" action="{{ route('admin.promo.history') }}" style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                <div style="position:relative; min-width:260px;">
                    <i class="fa-solid fa-magnifying-glass" style="position:absolute; left:14px; top:50%; transform:translateY(-50%); color:var(--text-gray); font-size:0.9rem;"></i>
                    <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Cari nama promo / pelanggan..." style="padding-left:36px; height:40px; border-radius:10px; width:100%;">
                </div>
                <button type="submit" class="btn btn-primary" style="padding: 8px 14px; height:40px; border-radius:10px;">
                    Cari
                </button>
                @if(request('search'))
                    <a href="{{ route('admin.promo.history') }}" class="btn" style="padding: 8px 14px; height:40px; border-radius:10px; background-color:#e2e8f0; color:#334155;">
                        Reset
                    </a>
                @endif
            </form>
        </div>
    </div>

    <!-- Session Alerts -->
    @if(session('success'))
        <div style="background-color: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 12px; margin-bottom: 16px;">
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div style="background-color: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 12px 16px; border-radius: 12px; margin-bottom: 16px;">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Promo</th>
                    <th>Pelanggan</th>
                    <th>Paket Internet</th>
                    <th>Periode Promo</th>
                    <th>Status</th>
                    <th style="text-align: right;">Tagihan Awal</th>
                    <th>Tgl Dibuat</th>
                    <th style="text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($promos as $index => $promo)
                    @php
                        $mulaiDate = \Carbon\Carbon::create($promo->mulai_tahun, $promo->mulai_bulan, 1);
                        $selesaiDate = \Carbon\Carbon::create($promo->selesai_tahun, $promo->selesai_bulan, 1);
                    @endphp
                    <tr>
                        <td>{{ $promos->firstItem() + $index }}</td>
                        <td><strong>{{ $promo->nama_promo }}</strong></td>
                        <td>
                            @if($promo->pelanggan)
                                {{ $promo->pelanggan->nama_pelanggan }} <br>
                                <span style="font-size:0.75rem; color:var(--text-gray);">
                                    Kode: {{ $promo->pelanggan->kode_pelanggan }} | HP: {{ $promo->pelanggan->no_telp }}
                                </span>
                            @else
                                <span style="color:red; font-style:italic;">Data Pelanggan Dihapus</span>
                            @endif
                        </td>
                        <td>{{ $promo->paket->nama_paket ?? '-' }}</td>
                        <td>
                            <span style="background-color: #f1f5f9; color: #475569; padding: 3px 8px; border-radius: 6px; font-size: 0.8rem; font-weight: 600;">
                                {{ $mulaiDate->translatedFormat('F Y') }} - {{ $selesaiDate->translatedFormat('F Y') }}
                            </span>
                        </td>
                        <td>
                            <span style="background-color: #fee2e2; color: #b91c1c; padding: 3px 9px; border-radius: 9999px; font-size: 0.75rem; font-weight: 700;">
                                Sudah Habis
                            </span>
                        </td>
                        <td style="text-align: right; font-weight: 600;">Rp {{ number_format($promo->nominal_tagihan, 0, ',', '.') }}</td>
                        <td>{{ $promo->created_at ? $promo->created_at->format('d/m/Y H:i') : '-' }}</td>
                        <td style="text-align: center;">
                            <form action="{{ route('admin.promo.destroy', $promo->id_promo) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus riwayat promo ini? Tindakan ini tidak akan menghapus tagihan yang sudah terlanjur lunas.')" style="display:inline-block;">
                                @csrf
                                <button type="submit" class="btn btn-danger" style="padding: 6px 10px; border-radius:8px; font-size:0.8rem;" title="Hapus Promo">
                                    <i class="fa-solid fa-trash-can"></i> Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center; color: var(--text-gray); padding: 30px;">
                            Belum ada riwayat promo yang sudah habis.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($promos->total() > 0)
        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 24px; flex-wrap: wrap; gap: 12px;">
            <div style="font-size: 0.85rem; color: var(--text-gray); font-weight: 500;">
                Menampilkan {{ $promos->firstItem() ?? 0 }} - {{ $promos->lastItem() ?? 0 }} dari {{ $promos->total() }} Riwayat Promo
            </div>

            @if($promos->lastPage() > 1)
                <div style="display: flex; align-items: center; gap: 6px;">
                    @if($promos->onFirstPage())
                        <span style="padding: 8px 12px; border-radius: 8px; background: #f1f5f9; color: #94a3b8; font-size: 0.85rem; cursor: not-allowed; font-weight: 600;">
                            <i class="fa-solid fa-chevron-left"></i>
                        </span>
                    @else
                        <a href="{{ $promos->previousPageUrl() }}" style="padding: 8px 12px; border-radius: 8px; background: #e2e8f0; color: #334155; font-size: 0.85rem; text-decoration: none; font-weight: 600;">
                            <i class="fa-solid fa-chevron-left"></i>
                        </a>
                    @endif

                    @php
                        $start = max(1, $promos->currentPage() - 2);
                        $end = min($promos->lastPage(), $promos->currentPage() + 2);
                    @endphp

                    @for($p = $start; $p <= $end; $p++)
                        @if($p == $promos->currentPage())
                            <span style="padding: 8px 14px; border-radius: 8px; background: var(--primary-gradient); color: white; font-size: 0.85rem; font-weight: 700;">{{ $p }}</span>
                        @else
                            <a href="{{ $promos->url($p) }}" style="padding: 8px 14px; border-radius: 8px; background: #e2e8f0; color: #334155; font-size: 0.85rem; text-decoration: none; font-weight: 600;">{{ $p }}</a>
                        @endif
                    @endfor

                    @if($promos->hasMorePages())
                        <a href="{{ $promos->nextPageUrl() }}" style="padding: 8px 12px; border-radius: 8px; background: #e2e8f0; color: #334155; font-size: 0.85rem; text-decoration: none; font-weight: 600;">
                            <i class="fa-solid fa-chevron-right"></i>
                        </a>
                    @else
                        <span style="padding: 8px 12px; border-radius: 8px; background: #f1f5f9; color: #94a3b8; font-size: 0.85rem; cursor: not-allowed; font-weight: 600;">
                            <i class="fa-solid fa-chevron-right"></i>
                        </span>
                    @endif
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
