@extends('layouts.admin')

@section('title', 'Pengaturan Umum')

@section('styles')
<style>
    /* Toggle switch styles */
    .switch {
        position: relative;
        display: inline-block;
        width: 46px;
        height: 24px;
    }
    .switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    .slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #cbd5e1;
        transition: .3s;
        border-radius: 24px;
    }
    .slider:before {
        position: absolute;
        content: "";
        height: 18px;
        width: 18px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: .3s;
        border-radius: 50%;
    }
    input:checked + .slider {
        background-color: #4f46e5;
    }
    input:checked + .slider:before {
        transform: translateX(22px);
    }

    .settings-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 24px;
    }

    .btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 18px;
        border-radius: 12px;
        font-size: 0.9rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        border: none;
        text-decoration: none;
    }

    .btn-primary {
        background: var(--primary-gradient);
        color: white;
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.15);
    }
    .btn-primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 15px rgba(79, 70, 229, 0.25);
    }

    .btn-info {
        background-color: #eff6ff;
        color: #2563eb;
    }
    .btn-info:hover {
        background-color: #dbeafe;
    }

    .btn-danger {
        background-color: #fef2f2;
        color: #dc2626;
    }
    .btn-danger:hover {
        background-color: #fee2e2;
    }

    .btn-default {
        background-color: #f1f5f9;
        color: #475569;
        border: 1px solid #e2e8f0;
    }
    .btn-default:hover {
        background-color: #e2e8f0;
    }

    .btn-xs {
        padding: 4px 8px;
        font-size: 0.72rem;
        border-radius: 6px;
    }

    .form-group {
        margin-bottom: 18px;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .form-group label {
        font-size: 0.85rem;
        font-weight: 600;
        color: #334155;
    }

    .form-control {
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        padding: 10px 14px;
        font-size: 0.95rem;
        outline: none;
        width: 100%;
        transition: border 0.2s;
        background-color: #f8fafc;
    }

    .form-control:focus {
        border-color: #4f46e5;
        background-color: white;
    }

    .backup-banner {
        background-color: #faf5ff;
        border: 1px solid #e9d5ff;
        border-radius: 20px;
        padding: 24px;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
    }

    .backup-info {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .backup-icon {
        width: 50px;
        height: 50px;
        border-radius: 14px;
        background-color: #f3e8ff;
        color: #7c3aed;
        display: grid;
        place-items: center;
        font-size: 1.5rem;
    }

    /* Modal dialog styling */
    .modal-backdrop {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background-color: rgba(0,0,0,0.5);
        z-index: 1000;
        display: none;
        align-items: center;
        justify-content: center;
    }

    .modal-backdrop.show {
        display: flex;
    }

    .modal-content {
        background: white;
        border-radius: 20px;
        padding: 24px;
        width: 100%;
        max-width: 480px;
        box-shadow: var(--shadow-lg);
        display: flex;
        flex-direction: column;
        gap: 16px;
        animation: slideDown 0.2s ease;
    }

    .modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid var(--border-color);
        padding-bottom: 12px;
    }

    .modal-title {
        font-family: 'Outfit', sans-serif;
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--text-dark);
    }

    .modal-close {
        background: none;
        border: none;
        font-size: 1.25rem;
        cursor: pointer;
        color: var(--text-gray);
    }

    .table {
        width: 100%;
        border-collapse: collapse;
    }

    .table th, .table td {
        padding: 10px 12px;
        font-size: 0.85rem;
        border-bottom: 1px solid var(--border-color);
    }

    .table th {
        background-color: #f8fafc;
        font-weight: 600;
        color: var(--text-gray);
        text-align: left;
    }

    @media (max-width: 991px) {
        .settings-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endsection

@section('content')
<!-- Bagian Backup Database -->
<div class="backup-banner">
    <div class="backup-info">
        <div class="backup-icon"><i class="fa-solid fa-database"></i></div>
        <div>
            <h4 style="font-family:'Outfit', sans-serif; font-size:1.05rem; font-weight:700; color:#581c87; margin-bottom:4px;">Cadangkan Basis Data Sistem (Database SQL)</h4>
            <p style="font-size:0.85rem; color:#6b21a8; max-width:600px; line-height:1.4;">Unduh salinan penuh database tagihan billing internet Anda secara langsung untuk kebutuhan backup berkala, pemulihan data, atau relokasi hosting server.</p>
        </div>
    </div>
    <a href="{{ route('admin.pengaturan.backup') }}" class="btn btn-primary" style="background:linear-gradient(135deg, #7c3aed 0%, #a855f7 100%);">
        <i class="fa-solid fa-download"></i> Unduh File Backup SQL
    </a>
</div>

<div class="settings-grid">
    <!-- Column 1: Profil, Jatuh Tempo, Pajak & Lisensi -->
    <div style="display: flex; flex-direction: column; gap: 24px;">
        <!-- Card 1: Profil Usaha -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">
                <i class="fa-solid fa-hotel"></i>
                <span>Profil Lembaga & Usaha Billing</span>
            </div>
        </div>
        
        <form action="{{ route('admin.pengaturan.profile') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label for="nama_sekolah">Nama Usaha / Lembaga *</label>
                <input type="text" id="nama_sekolah" name="nama_sekolah" class="form-control" value="{{ $profile->nama_sekolah ?? '' }}" required>
            </div>

            <div class="form-group">
                <label for="telepon">Nomor Telepon Kontak *</label>
                <input type="text" id="telepon" name="telepon" class="form-control" value="{{ $profile->telepon ?? '' }}" required>
            </div>

            <div class="form-group">
                <label for="email">Alamat Email *</label>
                <input type="email" id="email" name="email" class="form-control" value="{{ $profile->email ?? '' }}" required>
            </div>

            <div class="form-group">
                <label for="alamat">Alamat Kantor Lengkap *</label>
                <textarea id="alamat" name="alamat" class="form-control" rows="3" required>{{ $profile->alamat ?? '' }}</textarea>
            </div>

            <div class="form-group">
                <label for="logo">Logo  (Format: PNG, JPG, JPEG - Maks. 2MB)</label>
                <div style="display:flex; align-items:center; gap:16px; margin-top:6px;">
                    @if(!empty($profile->foto) && file_exists(public_path('images/' . $profile->foto)))
                        <img id="logo-preview" src="{{ asset('images/' . $profile->foto) }}?v={{ time() }}" alt="Logo Usaha" style="width:70px; height:70px; object-fit:contain; border-radius:12px; border:1px solid var(--border-color); padding: 4px; background: #fafafa;">
                    @else
                        <img id="logo-preview" src="{{ asset('images/ion.png') }}" alt="Default Logo" style="width:70px; height:70px; object-fit:contain; border-radius:12px; border:1px solid var(--border-color); padding: 4px; background: #fafafa;">
                    @endif
                    <input type="file" id="logo" name="logo" class="form-control" accept="image/*" style="padding: 8px 12px; height: auto;" onchange="previewImage(this)">
                </div>
            </div>

            <div style="display:flex; justify-content:flex-end; margin-top:20px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Profil & Logo
                </button>
            </div>
        </form>
    </div>

    <!-- Card: Waktu Jatuh Tempo -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">
                <i class="fa-solid fa-calendar-days"></i>
                <span>Pengaturan Waktu Jatuh Tempo</span>
            </div>
        </div>
        
        <form action="{{ route('admin.pengaturan.jatuh_tempo') }}" method="POST">
            @csrf
            <div class="form-group">
                <label for="sistem_billing">Sistem Billing Pembayaran *</label>
                <select id="sistem_billing" name="sistem_billing" class="form-control" style="padding: 10px 14px; height: auto; border-radius: 12px; font-size: 0.95rem; width: 100%; margin: 0; background-color: #f8fafc;" required>
                    <option value="prabayar" {{ ($profile->sistem_billing ?? 'prabayar') === 'prabayar' ? 'selected' : '' }}>Prabayar (Bayar Dulu Baru Pakai - Jatuh Tempo Bulan Ini)</option>
                    <option value="pascabayar" {{ ($profile->sistem_billing ?? '') === 'pascabayar' ? 'selected' : '' }}>Pascabayar (Pakai Dulu Baru Bayar - Jatuh Tempo Bulan Depan)</option>
                </select>
                <small style="color:var(--text-gray); margin-top:4px;">Tentukan apakah tagihan jatuh tempo pada bulan penagihan yang sama (Prabayar) atau pada bulan berikutnya (Pascabayar).</small>
            </div>

            <div class="form-group">
                <label for="tipe_jatuh_tempo">Tipe Tanggal Jatuh Tempo *</label>
                <select id="tipe_jatuh_tempo" name="tipe_jatuh_tempo" class="form-control" style="padding: 10px 14px; height: auto; border-radius: 12px; font-size: 0.95rem; width: 100%; margin: 0; background-color: #f8fafc;" required>
                    <option value="tanggal_tetap" {{ ($profile->tipe_jatuh_tempo ?? 'tanggal_tetap') === 'tanggal_tetap' ? 'selected' : '' }}>Tanggal Tetap Setiap Bulan (Flat)</option>
                    <option value="tanggal_pasang" {{ ($profile->tipe_jatuh_tempo ?? '') === 'tanggal_pasang' ? 'selected' : '' }}>Sesuai Tanggal Pemasangan Pelanggan</option>
                </select>
                <small style="color:var(--text-gray); margin-top:4px;">Pilih apakah tanggal jatuh tempo tagihan diatur seragam setiap bulannya atau mengikuti tanggal pasang masing-masing pelanggan.</small>
            </div>

            <div class="form-group" id="group_hari_jatuh_tempo" style="{{ ($profile->tipe_jatuh_tempo ?? 'tanggal_tetap') === 'tanggal_pasang' ? 'display:none;' : '' }}">
                <label for="hari_jatuh_tempo">Hari Jatuh Tempo Bulanan (Tanggal 1-31) *</label>
                <input type="number" id="hari_jatuh_tempo" name="hari_jatuh_tempo" class="form-control" min="1" max="31" value="{{ $profile->hari_jatuh_tempo ?? 10 }}">
                <small style="color:var(--text-gray); margin-top:4px;">Masukkan tanggal (1 sampai 31) untuk hari jatuh tempo flat setiap bulannya (misal: 10).</small>
            </div>

            <!-- Fitur Kirim Tagihan Otomatis -->
            <div class="form-group" style="margin-top: 15px; border-top: 1px solid #e2e8f0; padding-top: 15px;">
                <label for="auto_send_billing" style="font-weight: 700; color: #4f46e5;"><i class="fa-solid fa-paper-plane"></i> Pengiriman Tagihan Otomatis (WhatsApp)</label>
                <select id="auto_send_billing" name="auto_send_billing" class="form-control" style="padding: 10px 14px; height: auto; border-radius: 12px; font-size: 0.95rem; width: 100%; margin: 0; background-color: #f8fafc;" required>
                    <option value="0" {{ ($profile->auto_send_billing ?? 0) == 0 ? 'selected' : '' }}>Nonaktif</option>
                    <option value="1" {{ ($profile->auto_send_billing ?? 0) == 1 ? 'selected' : '' }}>Aktif</option>
                </select>
                <small style="color:var(--text-gray); margin-top:4px;">Pilih apakah tagihan bulanan akan otomatis dikirimkan ke WhatsApp pelanggan sesuai jadwal.</small>
            </div>

            <!-- Group Tanggal Kirim Otomatis (untuk tipe_jatuh_tempo = tanggal_tetap) -->
            <div class="form-group" id="group_auto_send_date" style="{{ (($profile->auto_send_billing ?? 0) == 1 && ($profile->tipe_jatuh_tempo ?? 'tanggal_tetap') === 'tanggal_tetap') ? '' : 'display:none;' }}">
                <label for="auto_send_date">Tanggal Kirim Tagihan Otomatis (Tanggal 1-31) *</label>
                <input type="number" id="auto_send_date" name="auto_send_date" class="form-control" min="1" max="31" value="{{ $profile->auto_send_date ?? 5 }}">
                <small style="color:var(--text-gray); margin-top:4px;">Masukkan tanggal (1 sampai 31) untuk pengiriman tagihan otomatis flat setiap bulannya (misal: 5).</small>
            </div>

            <!-- Group H-Minus Kirim Otomatis (untuk tipe_jatuh_tempo = tanggal_pasang) -->
            <div class="form-group" id="group_auto_send_h_minus" style="{{ (($profile->auto_send_billing ?? 0) == 1 && ($profile->tipe_jatuh_tempo ?? 'tanggal_tetap') === 'tanggal_pasang') ? '' : 'display:none;' }}">
                <label for="auto_send_h_minus">Kurang Berapa Hari Sebelum Jatuh Tempo (H-x) *</label>
                <input type="number" id="auto_send_h_minus" name="auto_send_h_minus" class="form-control" min="0" max="30" value="{{ $profile->auto_send_h_minus ?? 3 }}">
                <small style="color:var(--text-gray); margin-top:4px;">Masukkan jumlah hari sebelum tanggal jatuh tempo untuk mengirimkan tagihan secara otomatis (misal: 3 hari sebelum).</small>
            </div>

            <!-- Aturan Ubah Jatuh Tempo Berdasarkan Pembayaran Terakhir jika Terisolir -->
            <div class="form-group" style="margin-top: 15px; border-top: 1px solid #e2e8f0; padding-top: 15px;">
                <label for="adjust_due_date_late" style="font-weight: 700; color: #4f46e5;"><i class="fa-solid fa-clock-rotate-left"></i> Ubah Jatuh Tempo Berdasarkan Pembayaran Terakhir (Jika Terisolir) *</label>
                <select id="adjust_due_date_late" name="adjust_due_date_late" class="form-control" style="padding: 10px 14px; height: auto; border-radius: 12px; font-size: 0.95rem; width: 100%; margin: 0; background-color: #f8fafc;" required>
                    <option value="0" {{ ($profile->adjust_due_date_late ?? 0) == 0 ? 'selected' : '' }}>Tidak</option>
                    <option value="1" {{ ($profile->adjust_due_date_late ?? 0) == 1 ? 'selected' : '' }}>Ya</option>
                </select>
                <small style="color:var(--text-gray); margin-top:4px;">Apabila diatur "Ya", jika pelanggan terlambat/terisolir dan membayar di tanggal baru (misal jatuh tempo tanggal 10 tapi dibayar tanggal 12), maka jatuh tempo berikutnya otomatis menetap di tanggal 12. Jika dibayar sebelum jatuh tempo, jatuh tempo tetap di tanggal 10.</small>
            </div>

            <div style="display:flex; justify-content:flex-end; margin-top:20px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Jatuh Tempo
                </button>
            </div>
        </form>
    </div>

    <!-- Card: Pengaturan Pajak & PNBP (PPN, BHP, USO) -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">
                <i class="fa-solid fa-scale-balanced"></i>
                <span>Pengaturan Pajak & PNBP (PPN, BHP, USO)</span>
            </div>
        </div>
        
        <form action="{{ route('admin.pengaturan.tax_settings') }}" method="POST">
            @csrf
            
            <!-- PPN Section -->
            <div style="border: 1px solid #e2e8f0; border-radius: 16px; padding: 18px; margin-bottom: 15px; background: #ffffff;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <i class="fa-solid fa-percent" style="color: #4f46e5; font-size: 1.2rem;"></i>
                        <strong style="color: #0f172a;">Pajak Pertambahan Nilai (PPN)</strong>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="tax_ppn_status_chk" name="tax_ppn_status_chk" value="aktif" {{ ($profile->tax_ppn_status ?? 'tidak') === 'aktif' ? 'checked' : '' }} onchange="document.getElementById('tax_ppn_status').value = this.checked ? 'aktif' : 'tidak'; toggleTaxField('group_ppn_fields', this.checked);">
                        <span class="slider"></span>
                    </label>
                    <input type="hidden" name="tax_ppn_status" id="tax_ppn_status" value="{{ $profile->tax_ppn_status ?? 'tidak' }}">
                </div>
                
                <div id="group_ppn_fields" style="{{ ($profile->tax_ppn_status ?? 'tidak') === 'tidak' ? 'display:none;' : '' }}">
                    <div class="form-group" style="margin-top: 10px;">
                        <label for="tax_ppn_rate">Tarif PPN (%) *</label>
                        <input type="number" step="0.01" id="tax_ppn_rate" name="tax_ppn_rate" class="form-control" min="0" max="100" value="{{ $profile->tax_ppn_rate ?? 11.00 }}" required>
                        <small style="color:var(--text-gray); margin-top:4px;">Masukkan tarif PPN yang berlaku (contoh: 11 untuk PPN 11%).</small>
                    </div>

                    <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 15px; border-top: 1px dashed #e2e8f0; padding-top: 15px;">
                        <div>
                            <strong style="color: #0f172a; font-size: 0.9rem; display: block;">Bebankan PPN ke Pelanggan</strong>
                            <small style="color: var(--text-gray); font-size: 0.8rem;">Jika aktif, nominal PPN akan ditambahkan di atas harga paket internet pada tagihan pelanggan.</small>
                        </div>
                        <label class="switch">
                            <input type="checkbox" id="tax_ppn_charged_chk" name="tax_ppn_charged_chk" value="ya" {{ ($profile->tax_ppn_charged ?? 'ya') === 'ya' ? 'checked' : '' }} onchange="document.getElementById('tax_ppn_charged').value = this.checked ? 'ya' : 'tidak';">
                            <span class="slider"></span>
                        </label>
                        <input type="hidden" name="tax_ppn_charged" id="tax_ppn_charged" value="{{ $profile->tax_ppn_charged ?? 'ya' }}">
                    </div>
                </div>
            </div>

            <!-- BHP Section -->
            <div style="border: 1px solid #e2e8f0; border-radius: 16px; padding: 18px; margin-bottom: 15px; background: #ffffff;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <i class="fa-solid fa-tower-broadcast" style="color: #4f46e5; font-size: 1.2rem;"></i>
                        <strong style="color: #0f172a;">BHP Telekomunikasi (PNBP)</strong>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="tax_bhp_status_chk" name="tax_bhp_status_chk" value="aktif" {{ ($profile->tax_bhp_status ?? 'aktif') === 'aktif' ? 'checked' : '' }} onchange="document.getElementById('tax_bhp_status').value = this.checked ? 'aktif' : 'tidak'; toggleTaxField('group_bhp_fields', this.checked);">
                        <span class="slider"></span>
                    </label>
                    <input type="hidden" name="tax_bhp_status" id="tax_bhp_status" value="{{ $profile->tax_bhp_status ?? 'aktif' }}">
                </div>
                
                <div id="group_bhp_fields" style="{{ ($profile->tax_bhp_status ?? 'aktif') === 'tidak' ? 'display:none;' : '' }}">
                    <div class="form-group" style="margin-top: 10px;">
                        <label for="tax_bhp_rate">Tarif BHP Telekomunikasi (%) *</label>
                        <input type="number" step="0.01" id="tax_bhp_rate" name="tax_bhp_rate" class="form-control" min="0" max="100" value="{{ $profile->tax_bhp_rate ?? 0.50 }}" required>
                        <small style="color:var(--text-gray); margin-top:4px;">Masukkan tarif BHP Telekomunikasi (contoh: 0.5 untuk 0,5%). BHP dihitung dari DPP (Dasar Pengenaan Pajak).</small>
                    </div>
                </div>
            </div>

            <!-- USO Section -->
            <div style="border: 1px solid #e2e8f0; border-radius: 16px; padding: 18px; margin-bottom: 15px; background: #ffffff;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <i class="fa-solid fa-signal" style="color: #4f46e5; font-size: 1.2rem;"></i>
                        <strong style="color: #0f172a;">Kontribusi KPU / USO (PNBP)</strong>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="tax_uso_status_chk" name="tax_uso_status_chk" value="aktif" {{ ($profile->tax_uso_status ?? 'aktif') === 'aktif' ? 'checked' : '' }} onchange="document.getElementById('tax_uso_status').value = this.checked ? 'aktif' : 'tidak'; toggleTaxField('group_uso_fields', this.checked);">
                        <span class="slider"></span>
                    </label>
                    <input type="hidden" name="tax_uso_status" id="tax_uso_status" value="{{ $profile->tax_uso_status ?? 'aktif' }}">
                </div>
                
                <div id="group_uso_fields" style="{{ ($profile->tax_uso_status ?? 'aktif') === 'tidak' ? 'display:none;' : '' }}">
                    <div class="form-group" style="margin-top: 10px;">
                        <label for="tax_uso_rate">Tarif Kontribusi USO (%) *</label>
                        <input type="number" step="0.01" id="tax_uso_rate" name="tax_uso_rate" class="form-control" min="0" max="100" value="{{ $profile->tax_uso_rate ?? 1.25 }}" required>
                        <small style="color:var(--text-gray); margin-top:4px;">Masukkan tarif kontribusi pelayanan universal / USO (contoh: 1.25 untuk 1,25%). USO dihitung dari DPP.</small>
                    </div>
                </div>
            </div>

            <div style="display:flex; justify-content:flex-end; margin-top:20px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Setelan Pajak & PNBP
                </button>
            </div>
        </form>
    </div>

    <script>
        function toggleTaxField(elementId, isChecked) {
            const container = document.getElementById(elementId);
            if (container) {
                container.style.display = isChecked ? 'block' : 'none';
            }
        }
    </script>


    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const feeTypeSelect = document.getElementById('admin_fee_type');
            const flatGroup = document.getElementById('group_admin_fee_flat');
            const flatInput = document.getElementById('admin_fee_flat');
            const methodsGroup = document.getElementById('group_admin_fee_methods');
            
            const qrisStatusCheckbox = document.getElementById('admin_fee_qris_status');
            const qrisFields = document.getElementById('group_qris_fields');
            const qrisValInput = document.getElementById('admin_fee_qris_value');

            const vaStatusCheckbox = document.getElementById('admin_fee_va_status');
            const vaFields = document.getElementById('group_va_fields');
            const vaValInput = document.getElementById('admin_fee_va');

            const retailStatusCheckbox = document.getElementById('admin_fee_retail_status');
            const retailFields = document.getElementById('group_retail_fields');
            const retailValInput = document.getElementById('admin_fee_retail');

            function toggleFeeVisibility() {
                if (feeTypeSelect.value === 'payment_method') {
                    flatGroup.style.display = 'none';
                    flatInput.removeAttribute('required');
                    methodsGroup.style.display = 'block';
                    toggleQrisVisibility();
                    toggleVaVisibility();
                    toggleRetailVisibility();
                } else {
                    flatGroup.style.display = 'block';
                    flatInput.setAttribute('required', 'required');
                    methodsGroup.style.display = 'none';
                }
            }

            function toggleQrisVisibility() {
                if (qrisStatusCheckbox && qrisStatusCheckbox.checked) {
                    if (qrisFields) qrisFields.style.display = 'block';
                    if (qrisValInput) qrisValInput.setAttribute('required', 'required');
                } else {
                    if (qrisFields) qrisFields.style.display = 'none';
                    if (qrisValInput) qrisValInput.removeAttribute('required');
                }
            }

            function toggleVaVisibility() {
                if (vaStatusCheckbox && vaStatusCheckbox.checked) {
                    if (vaFields) vaFields.style.display = 'block';
                    if (vaValInput) vaValInput.setAttribute('required', 'required');
                } else {
                    if (vaFields) vaFields.style.display = 'none';
                    if (vaValInput) vaValInput.removeAttribute('required');
                }
            }

            function toggleRetailVisibility() {
                if (retailStatusCheckbox && retailStatusCheckbox.checked) {
                    if (retailFields) retailFields.style.display = 'block';
                    if (retailValInput) retailValInput.setAttribute('required', 'required');
                } else {
                    if (retailFields) retailFields.style.display = 'none';
                    if (retailValInput) retailValInput.removeAttribute('required');
                }
            }

            if (feeTypeSelect) {
                feeTypeSelect.addEventListener('change', toggleFeeVisibility);
                if (qrisStatusCheckbox) qrisStatusCheckbox.addEventListener('change', toggleQrisVisibility);
                if (vaStatusCheckbox) vaStatusCheckbox.addEventListener('change', toggleVaVisibility);
                if (retailStatusCheckbox) retailStatusCheckbox.addEventListener('change', toggleRetailVisibility);
                toggleFeeVisibility();
            }
        });
    </script>
    
    <script>
        function previewImage(input) {
            const preview = document.getElementById('logo-preview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const tipeSelect = document.getElementById('tipe_jatuh_tempo');
            const hariGroup = document.getElementById('group_hari_jatuh_tempo');
            const hariInput = document.getElementById('hari_jatuh_tempo');

            const autoSendSelect = document.getElementById('auto_send_billing');
            const autoSendDateGroup = document.getElementById('group_auto_send_date');
            const autoSendDateInput = document.getElementById('auto_send_date');
            const autoSendHMinusGroup = document.getElementById('group_auto_send_h_minus');
            const autoSendHMinusInput = document.getElementById('auto_send_h_minus');
            
            function updateVisibility() {
                const tipe = tipeSelect.value;
                const autoSend = autoSendSelect.value === '1';

                // Tipe Jatuh Tempo
                if (tipe === 'tanggal_pasang') {
                    hariGroup.style.display = 'none';
                    hariInput.removeAttribute('required');
                } else {
                    hariGroup.style.display = 'flex';
                    hariInput.setAttribute('required', 'required');
                }

                // Auto Send Billing
                if (autoSend) {
                    if (tipe === 'tanggal_tetap') {
                        autoSendDateGroup.style.display = 'flex';
                        autoSendDateInput.setAttribute('required', 'required');
                        autoSendHMinusGroup.style.display = 'none';
                        autoSendHMinusInput.removeAttribute('required');
                    } else {
                        autoSendHMinusGroup.style.display = 'flex';
                        autoSendHMinusInput.setAttribute('required', 'required');
                        autoSendDateGroup.style.display = 'none';
                        autoSendDateInput.removeAttribute('required');
                    }
                } else {
                    autoSendDateGroup.style.display = 'none';
                    autoSendDateInput.removeAttribute('required');
                    autoSendHMinusGroup.style.display = 'none';
                    autoSendHMinusInput.removeAttribute('required');
                }
            }

            if (tipeSelect && autoSendSelect) {
                tipeSelect.addEventListener('change', updateVisibility);
                autoSendSelect.addEventListener('change', updateVisibility);
                updateVisibility(); // initial call
            }
        });
    </script>

        <!-- Card 5: Pengaturan Lisensi Aplikasi -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">
                    <i class="fa-solid fa-key"></i>
                    <span>Lisensi Aplikasi Billing</span>
                </div>
            </div>
            
            <form action="{{ route('admin.pengaturan.license') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label for="license_key">License Key *</label>
                    <input type="text" id="license_key" name="license_key" class="form-control" value="{{ $profile->license_key ?? '' }}" required placeholder="BILL-XXXX-XXXX-XXXX-XXXX">
                </div>

                <div style="margin-top: 12px; display: flex; flex-direction: column; gap: 8px;">
                    <div style="display: flex; justify-content: space-between; font-size: 0.88rem; border-bottom: 1px solid var(--border-color); padding-bottom: 6px;">
                        <span style="color: var(--text-gray); font-weight: 500;">Status Lisensi:</span>
                        <span style="font-weight: 700; color: {{ ($profile->license_status ?? '') === 'active' ? '#10b981' : '#ef4444' }}; text-transform: uppercase;">
                            {{ $profile->license_status ?? 'INVALID' }}
                        </span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.88rem; border-bottom: 1px solid var(--border-color); padding-bottom: 6px;">
                        <span style="color: var(--text-gray); font-weight: 500;">Nama Pelanggan:</span>
                        <span style="font-weight: 700; color: #334155;">
                            {{ $profile->license_client_name ?? '-' }}
                        </span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.88rem; border-bottom: 1px solid var(--border-color); padding-bottom: 6px;">
                        <span style="color: var(--text-gray); font-weight: 500;">Paket Lisensi:</span>
                        <span style="font-weight: 700; color: var(--primary);">
                            {{ $profile->license_plan_name ?? 'Lite' }}
                        </span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.88rem; border-bottom: 1px solid var(--border-color); padding-bottom: 6px;">
                        <span style="color: var(--text-gray); font-weight: 500;">Batas Pelanggan:</span>
                        <span style="font-weight: 600; color: {{ (($profile->license_max_clients ?? 250) > 0 && DB::table('tb_pelanggan')->count() >= ($profile->license_max_clients ?? 250)) ? '#ef4444' : '#0f172a' }};">
                            {{ DB::table('tb_pelanggan')->count() }} / {{ ($profile->license_max_clients ?? 250) > 0 ? ($profile->license_max_clients ?? 250) : 'Unlimited' }}
                        </span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.88rem; border-bottom: 1px solid var(--border-color); padding-bottom: 6px;">
                        <span style="color: var(--text-gray); font-weight: 500;">Masa Berlaku:</span>
                        <span style="font-weight: 600;">
                            @if(empty($profile->license_expires_at))
                                {{ !empty($profile->license_key) && ($profile->license_status ?? '') === 'active' ? 'Lifetime (Seumur Hidup)' : '-' }}
                            @else
                                {{ \Carbon\Carbon::parse($profile->license_expires_at)->format('d-m-Y H:i') }}
                            @endif
                        </span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.88rem; padding-bottom: 6px;">
                        <span style="color: var(--text-gray); font-weight: 500;">Pengecekan Terakhir:</span>
                        <span style="font-weight: 500; color: var(--text-gray);">
                            {{ $profile->license_last_checked ? \Carbon\Carbon::parse($profile->license_last_checked)->format('d-m-Y H:i') : 'Belum pernah' }}
                        </span>
                    </div>
                </div>

                <div style="display:flex; justify-content:flex-end; margin-top:20px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-unlock"></i> Simpan & Verifikasi
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Column 2: Router, WA & Payment Gateway Settings -->
    <div style="display: flex; flex-direction: column; gap: 24px;">
        <!-- Card 2: Winbox Mikrotik API (Multiple Devices) -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">
                    <i class="fa-solid fa-circle-nodes"></i>
                    <span>Koneksi API Mikrotik Router</span>
                </div>
                <button type="button" class="btn btn-primary btn-xs id-btn-add-mikrotik">
                    <i class="fa-solid fa-plus"></i> Tambah Device
                </button>
            </div>
            
            <div style="overflow-x: auto; margin-top: 10px;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama Device</th>
                            <th>IP / Port</th>
                            <th>Username</th>
                            <th style="text-align: center; width: 100px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($mikrotik_devices as $dev)
                            <tr>
                                <td><strong>{{ $dev->nama_mikrotik ?: 'Unnamed' }}</strong></td>
                                <td><code>{{ $dev->ip }}:{{ $dev->port_mikrotik }}</code></td>
                                <td>{{ $dev->username }}</td>
                                <td style="text-align: center;">
                                    <div style="display: inline-flex; gap: 4px; justify-content: center; width: 100%;">
                                        <button type="button" class="btn btn-info btn-xs id-btn-edit-mikrotik"
                                            data-id="{{ $dev->id_mikrotik }}"
                                            data-nama="{{ $dev->nama_mikrotik }}"
                                            data-ip="{{ $dev->ip }}"
                                            data-port="{{ $dev->port_mikrotik }}"
                                            data-username="{{ $dev->username }}"
                                            data-password="{{ $dev->password }}">
                                            <i class="fa-solid fa-edit"></i>
                                        </button>
                                        <form action="{{ route('admin.pengaturan.mikrotik.delete') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus device Mikrotik ini?')" style="margin: 0;">
                                            @csrf
                                            <input type="hidden" name="id_mikrotik" value="{{ $dev->id_mikrotik }}">
                                            <button type="submit" class="btn btn-danger btn-xs">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 20px; color: var(--text-gray);">
                                    Belum ada device Mikrotik yang dikonfigurasi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Card 3: Konfigurasi WhatsApp Gateway -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">
                    <i class="fa-brands fa-whatsapp"></i>
                    <span>Konfigurasi WhatsApp Gateway</span>
                </div>
            </div>
            
            <form action="{{ route('admin.pengaturan.token') }}" method="POST">
                @csrf
                
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; border-bottom: 1px dashed var(--border-color); padding-bottom: 15px;">
                    <div>
                        <strong style="color: #0f172a; font-size: 0.95rem; display: block;">Status Gateway WhatsApp</strong>
                        <small style="color: var(--text-gray); font-size: 0.8rem;">Aktifkan atau nonaktifkan pengiriman WhatsApp.</small>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="status" name="status" value="aktif" {{ ($token->status ?? 'aktif') === 'aktif' ? 'checked' : '' }}>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="form-group">
                    <label for="wa_gateway">Pilih Provider WhatsApp *</label>
                    <select id="wa_gateway" name="wa_gateway" class="form-control" style="padding: 10px 14px; height: auto; border-radius: 12px; font-size: 0.95rem; width: 100%; margin: 0; background-color: #f8fafc;" required onchange="toggleWaGateway()">
                        <option value="fonnte" {{ ($token->wa_gateway ?? 'fonnte') === 'fonnte' ? 'selected' : '' }}>Fonnte API (Unofficial)</option>
                        <option value="bablast" {{ ($token->wa_gateway ?? '') === 'bablast' ? 'selected' : '' }}>Bablast WABA (Official)</option>
                    </select>
                </div>

                <div id="fonnte_config" style="display: {{ ($token->wa_gateway ?? 'fonnte') === 'fonnte' ? 'block' : 'none' }};">
                    <div class="form-group">
                        <label for="token">Token API Fonnte *</label>
                        <input type="text" id="token" name="token" class="form-control" value="{{ $token->token ?? '' }}" placeholder="Masukkan token fonnte Anda">
                        <small style="color:var(--text-gray); margin-top:4px;">Token ini digunakan oleh server untuk mengirim notifikasi tagihan ke no WhatsApp pelanggan via Fonnte.</small>
                    </div>
                    <div class="form-group">
                        <label for="fonnte_delay">Jeda Pengiriman Per Pesan (Detik)</label>
                        <input type="number" id="fonnte_delay" name="fonnte_delay" class="form-control" min="0" max="300" value="{{ $token->fonnte_delay ?? 5 }}" placeholder="Contoh: 5">
                        <small style="color:var(--text-gray); margin-top:4px;">Jeda waktu antar pesan saat broadcast/job harian Fonnte untuk mencegah spam/blokir nomor (0 = tanpa jeda, disarankan 3-10 detik).</small>
                    </div>
                </div>

                <div id="bablast_config" style="display: {{ ($token->wa_gateway ?? '') === 'bablast' ? 'block' : 'none' }};">
                    <div id="bablast_settings" class="gateway-settings">
                        <label for="bablast_token">Token API Bablast (Bearer) *</label>
                        <input type="text" id="bablast_token" name="bablast_token" class="form-control" value="{{ $token->bablast_token ?? '' }}" placeholder="Masukkan API Key Bablast Anda">
                        <small class="form-text text-muted">Contoh: in1ghmCSnnFTza75JETP9...</small>
                        <br>
                        <label for="bablast_media_token" class="mt-2">Token API Bablast (Media) *</label>
                        <input type="text" id="bablast_media_token" name="bablast_media_token" class="form-control" value="{{ $token->bablast_media_token ?? '' }}" placeholder="Masukkan Token untuk Download Media Bablast">
                    </div>
                    <small style="color:var(--text-gray); margin-top:4px;">Gunakan API Key WABA resmi dari panel Bablast.</small>
                </div>

                <div style="display:flex; justify-content:flex-end; margin-top:20px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Konfigurasi WA
                    </button>
                </div>
            </form>
            <script>
                function toggleWaGateway() {
                    const gateway = document.getElementById('wa_gateway').value;
                    if (gateway === 'fonnte') {
                        document.getElementById('fonnte_config').style.display = 'block';
                        document.getElementById('bablast_config').style.display = 'none';
                    } else {
                        document.getElementById('fonnte_config').style.display = 'none';
                        document.getElementById('bablast_config').style.display = 'block';
                    }
                }
            </script>
        </div>

        <!-- Card 4: Kredensial Payment Gateway (Midtrans / Duitku) -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">
                    <i class="fa-solid fa-credit-card"></i>
                    <span>Pengaturan Payment Gateway</span>
                </div>
            </div>
            
            @php
                $activePgProvider = old('provider', $midtrans->provider ?? 'midtrans');
            @endphp

            <form action="{{ route('admin.pengaturan.midtrans') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label for="pg_provider" style="font-weight: 700; color: #4f46e5;">Provider Payment Gateway Aktif *</label>
                    <select id="pg_provider" name="provider" class="form-control" style="padding: 10px 14px; height: auto; border-radius: 12px; font-size: 0.95rem; width: 100%; margin: 0; background-color: #f8fafc;" required>
                        <option value="midtrans" {{ $activePgProvider === 'midtrans' ? 'selected' : '' }}>Midtrans (Snap)</option>
                        <option value="duitku" {{ $activePgProvider === 'duitku' ? 'selected' : '' }}>Duitku Payment Gateway</option>
                    </select>
                </div>

                <!-- Midtrans Fields -->
                <div id="pg_midtrans_fields" style="{{ $activePgProvider === 'midtrans' ? '' : 'display:none;' }}">
                    <div class="form-group">
                        <label for="tclientkey">Midtrans Client Key *</label>
                        <input type="text" id="tclientkey" name="tclientkey" class="form-control" value="{{ old('tclientkey', $midtrans->tclientkey ?? '') }}" {{ $activePgProvider === 'midtrans' ? 'required' : '' }} placeholder="Masukkan Client Key Midtrans">
                    </div>

                    <div class="form-group">
                        <label for="tserverkey">Midtrans Server Key *</label>
                        <input type="text" id="tserverkey" name="tserverkey" class="form-control" value="{{ old('tserverkey', $midtrans->tserverkey ?? '') }}" {{ $activePgProvider === 'midtrans' ? 'required' : '' }} placeholder="Masukkan Server Key Midtrans">
                    </div>

                    <div class="form-group">
                        <label for="mode">Mode Transaksi Midtrans *</label>
                        <select id="mode" name="mode" class="form-control" style="padding: 10px 14px; height: auto; border-radius: 12px; font-size: 0.95rem; width: 100%; margin: 0; background-color: #f8fafc;" {{ $activePgProvider === 'midtrans' ? 'required' : '' }}>
                            <option value="sandbox" {{ old('mode', $midtrans->mode ?? 'sandbox') === 'sandbox' ? 'selected' : '' }}>Sandbox (Uji Coba)</option>
                            <option value="live" {{ old('mode', $midtrans->mode ?? '') === 'live' ? 'selected' : '' }}>Live (Produksi)</option>
                        </select>
                    </div>
                </div>

                <!-- Duitku Fields -->
                <div id="pg_duitku_fields" style="{{ $activePgProvider === 'duitku' ? '' : 'display:none;' }}">
                    <div class="form-group">
                        <label for="duitku_merchant_code">Duitku Merchant Code *</label>
                        <input type="text" id="duitku_merchant_code" name="duitku_merchant_code" class="form-control" value="{{ old('duitku_merchant_code', $midtrans->duitku_merchant_code ?? '') }}" {{ $activePgProvider === 'duitku' ? 'required' : '' }} placeholder="Contoh: DS12345 / D1234">
                    </div>

                    <div class="form-group">
                        <label for="duitku_api_key">Duitku API Key / Project Key *</label>
                        <input type="text" id="duitku_api_key" name="duitku_api_key" class="form-control" value="{{ old('duitku_api_key', $midtrans->duitku_api_key ?? '') }}" {{ $activePgProvider === 'duitku' ? 'required' : '' }} placeholder="Masukkan API Key dari Dashboard Duitku">
                    </div>

                    <div class="form-group">
                        <label for="duitku_mode">Mode Transaksi Duitku *</label>
                        <select id="duitku_mode" name="duitku_mode" class="form-control" style="padding: 10px 14px; height: auto; border-radius: 12px; font-size: 0.95rem; width: 100%; margin: 0; background-color: #f8fafc;" {{ $activePgProvider === 'duitku' ? 'required' : '' }}>
                            <option value="sandbox" {{ old('duitku_mode', $midtrans->duitku_mode ?? 'sandbox') === 'sandbox' ? 'selected' : '' }}>Sandbox (Uji Coba)</option>
                            <option value="live" {{ old('duitku_mode', $midtrans->duitku_mode ?? '') === 'live' ? 'selected' : '' }}>Live (Produksi)</option>
                        </select>
                    </div>

                    <small style="color: #64748b; display: block; margin-top: 8px;">
                        <i class="fa-solid fa-circle-info"></i> Callback URL Duitku: <code>{{ route('payment.duitku_callback') }}</code>
                    </small>
                </div>

                <!-- Pengaturan Channel Pembayaran & Biaya Admin Client (Midtrans & Duitku) -->
                <div style="margin-top: 20px; padding-top: 18px; border-top: 1px dashed #cbd5e1;">
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px;">
                        <i class="fa-solid fa-money-bill-wave" style="color: #4f46e5;"></i>
                        <strong style="color: #0f172a; font-size: 0.95rem;">Channel Pembayaran &amp; Biaya Admin Client</strong>
                    </div>

                    <div class="form-group">
                        <label for="admin_fee_type">Tipe Pembebanan Biaya Admin *</label>
                        <select id="admin_fee_type" name="admin_fee_type" class="form-control" style="padding: 10px 14px; height: auto; border-radius: 12px; font-size: 0.95rem; width: 100%; margin: 0; background-color: #f8fafc;" required>
                            <option value="flat" {{ ($profile->admin_fee_type ?? 'flat') === 'flat' ? 'selected' : '' }}>Biaya Admin Tetap (Custom Nominal)</option>
                            <option value="payment_method" {{ ($profile->admin_fee_type ?? '') === 'payment_method' ? 'selected' : '' }}>Sesuai Metode Pembayaran (QRIS, VA, Retail)</option>
                        </select>
                        <small style="color:var(--text-gray); margin-top:4px;">Aktifkan/nonaktifkan channel pembayaran dengan tombol saklar dan atur biaya layanan masing-masing metode.</small>
                    </div>

                    <!-- Group Biaya Admin Flat -->
                    <div class="form-group" id="group_admin_fee_flat" style="{{ ($profile->admin_fee_type ?? 'flat') === 'payment_method' ? 'display:none;' : '' }}">
                        <label for="admin_fee_flat">Biaya Admin Tetap (Rp) *</label>
                        <input type="number" id="admin_fee_flat" name="admin_fee_flat" class="form-control" min="0" value="{{ $profile->admin_fee_flat ?? 2000 }}">
                        <small style="color:var(--text-gray); margin-top:4px;">Masukkan nominal biaya admin flat yang diinginkan (semisal: 2000, 3000, 5000, dll).</small>
                    </div>

                    <!-- Group Biaya Admin Per Metode Pembayaran -->
                    <div id="group_admin_fee_methods" style="{{ ($profile->admin_fee_type ?? 'flat') === 'flat' ? 'display:none;' : '' }}">
                        <!-- QRIS Section -->
                        <div style="border: 1px solid #e2e8f0; border-radius: 16px; padding: 18px; margin-bottom: 15px; background: #ffffff;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="fa-solid fa-qrcode" style="color: #4f46e5; font-size: 1.2rem;"></i>
                                    <strong style="color: #0f172a;">Metode QRIS / E-Wallet</strong>
                                </div>
                                <label class="switch">
                                    <input type="checkbox" id="admin_fee_qris_status" name="admin_fee_qris_status" value="1" {{ ($profile->admin_fee_qris_status ?? 1) == 1 ? 'checked' : '' }}>
                                    <span class="slider"></span>
                                </label>
                            </div>
                            
                            <div id="group_qris_fields" style="{{ ($profile->admin_fee_qris_status ?? 1) == 0 ? 'display:none;' : '' }}">
                                <div class="form-group" style="margin-top: 10px;">
                                    <label for="admin_fee_qris_type">Tipe Biaya QRIS *</label>
                                    <select id="admin_fee_qris_type" name="admin_fee_qris_type" class="form-control" style="padding: 10px 14px; height: auto; border-radius: 12px; font-size: 0.95rem; width: 100%; margin: 0; background-color: #f8fafc;">
                                        <option value="percentage" {{ ($profile->admin_fee_qris_type ?? 'percentage') === 'percentage' ? 'selected' : '' }}>Persentase (%)</option>
                                        <option value="flat" {{ ($profile->admin_fee_qris_type ?? '') === 'flat' ? 'selected' : '' }}>Flat (Nominal Rp)</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="admin_fee_qris_value">Nilai Biaya QRIS (e.g. 0.7 atau 1000) *</label>
                                    <input type="number" step="0.01" id="admin_fee_qris_value" name="admin_fee_qris_value" class="form-control" min="0" value="{{ $profile->admin_fee_qris_value ?? 0.70 }}">
                                    <small style="color:var(--text-gray); margin-top:4px;">Gunakan titik (.) sebagai pemisah desimal jika memilih tipe persentase (contoh: 0.7 untuk 0,7%).</small>
                                </div>

                                <div class="form-group duitku-channel-field" style="{{ $activePgProvider === 'duitku' ? '' : 'display:none;' }}">
                                    <label for="duitku_qris_method">Channel QRIS Duitku</label>
                                    <select id="duitku_qris_method" name="duitku_qris_method" class="form-control" style="padding: 10px 14px; height: auto; border-radius: 12px; font-size: 0.9rem; width: 100%; margin: 0; background-color: #f8fafc;">
                                        <option value="SP" {{ old('duitku_qris_method', $midtrans->duitku_qris_method ?? 'SP') === 'SP' ? 'selected' : '' }}>SP - QRIS (ShopeePay)</option>
                                        <option value="NQ" {{ old('duitku_qris_method', $midtrans->duitku_qris_method ?? '') === 'NQ' ? 'selected' : '' }}>NQ - QRIS (Nobu)</option>
                                        <option value="LQ" {{ old('duitku_qris_method', $midtrans->duitku_qris_method ?? '') === 'LQ' ? 'selected' : '' }}>LQ - QRIS (LinkAja)</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- VA Section -->
                        <div style="border: 1px solid #e2e8f0; border-radius: 16px; padding: 18px; margin-bottom: 15px; background: #ffffff;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="fa-solid fa-building-columns" style="color: #4f46e5; font-size: 1.2rem;"></i>
                                    <strong style="color: #0f172a;">Metode Virtual Account (VA)</strong>
                                </div>
                                <label class="switch">
                                    <input type="checkbox" id="admin_fee_va_status" name="admin_fee_va_status" value="1" {{ ($profile->admin_fee_va_status ?? 1) == 1 ? 'checked' : '' }}>
                                    <span class="slider"></span>
                                </label>
                            </div>
                            
                            <div id="group_va_fields" style="{{ ($profile->admin_fee_va_status ?? 1) == 0 ? 'display:none;' : '' }}">
                                <div class="form-group" style="margin-top: 10px;">
                                    <label for="admin_fee_va">Biaya Admin Virtual Account (Rp) *</label>
                                    <input type="number" id="admin_fee_va" name="admin_fee_va" class="form-control" min="0" value="{{ $profile->admin_fee_va ?? 4000 }}">
                                    <small style="color:var(--text-gray); margin-top:4px;">Contoh bank transfer / VA: BNI, Mandiri, BCA, BRI (semisal: 4000).</small>
                                </div>

                                <div class="form-group duitku-channel-field" style="{{ $activePgProvider === 'duitku' ? '' : 'display:none;' }}">
                                    <label for="duitku_va_method">Channel VA Default Duitku</label>
                                    <select id="duitku_va_method" name="duitku_va_method" class="form-control" style="padding: 10px 14px; height: auto; border-radius: 12px; font-size: 0.9rem; width: 100%; margin: 0; background-color: #f8fafc;">
                                        <option value="BC" {{ old('duitku_va_method', $midtrans->duitku_va_method ?? 'BC') === 'BC' ? 'selected' : '' }}>BC - BCA VA</option>
                                        <option value="M2" {{ old('duitku_va_method', $midtrans->duitku_va_method ?? '') === 'M2' ? 'selected' : '' }}>M2 - Mandiri VA</option>
                                        <option value="I1" {{ old('duitku_va_method', $midtrans->duitku_va_method ?? '') === 'I1' ? 'selected' : '' }}>I1 - BNI VA</option>
                                        <option value="BR" {{ old('duitku_va_method', $midtrans->duitku_va_method ?? '') === 'BR' ? 'selected' : '' }}>BR - BRI VA</option>
                                        <option value="BT" {{ old('duitku_va_method', $midtrans->duitku_va_method ?? '') === 'BT' ? 'selected' : '' }}>BT - Permata VA</option>
                                        <option value="B1" {{ old('duitku_va_method', $midtrans->duitku_va_method ?? '') === 'B1' ? 'selected' : '' }}>B1 - CIMB Niaga VA</option>
                                        <option value="BV" {{ old('duitku_va_method', $midtrans->duitku_va_method ?? '') === 'BV' ? 'selected' : '' }}>BV - BSI VA</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Retail Section -->
                        <div style="border: 1px solid #e2e8f0; border-radius: 16px; padding: 18px; margin-bottom: 15px; background: #ffffff;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="fa-solid fa-shop" style="color: #4f46e5; font-size: 1.2rem;"></i>
                                    <strong style="color: #0f172a;">Metode Retail Store (Indomaret/Alfamart)</strong>
                                </div>
                                <label class="switch">
                                    <input type="checkbox" id="admin_fee_retail_status" name="admin_fee_retail_status" value="1" {{ ($profile->admin_fee_retail_status ?? 1) == 1 ? 'checked' : '' }}>
                                    <span class="slider"></span>
                                </label>
                            </div>
                            
                            <div id="group_retail_fields" style="{{ ($profile->admin_fee_retail_status ?? 1) == 0 ? 'display:none;' : '' }}">
                                <div class="form-group" style="margin-top: 10px;">
                                    <label for="admin_fee_retail">Biaya Admin Retail Store (Rp) *</label>
                                    <input type="number" id="admin_fee_retail" name="admin_fee_retail" class="form-control" min="0" value="{{ $profile->admin_fee_retail ?? 3000 }}">
                                    <small style="color:var(--text-gray); margin-top:4px;">Contoh outlet retail: Alfamart, Indomaret (semisal: 3000).</small>
                                </div>

                                <div class="form-group duitku-channel-field" style="{{ $activePgProvider === 'duitku' ? '' : 'display:none;' }}">
                                    <label for="duitku_retail_method">Channel Retail Default Duitku</label>
                                    <select id="duitku_retail_method" name="duitku_retail_method" class="form-control" style="padding: 10px 14px; height: auto; border-radius: 12px; font-size: 0.9rem; width: 100%; margin: 0; background-color: #f8fafc;">
                                        <option value="FT" {{ old('duitku_retail_method', $midtrans->duitku_retail_method ?? 'FT') === 'FT' ? 'selected' : '' }}>FT - Alfamart / Pegadaian</option>
                                        <option value="IR" {{ old('duitku_retail_method', $midtrans->duitku_retail_method ?? '') === 'IR' ? 'selected' : '' }}>IR - Indomaret</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="display:flex; justify-content:flex-end; margin-top:20px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Pengaturan Gateway
                    </button>
                </div>
            </form>

            <script>
                (function() {
                    const pgSelect = document.getElementById('pg_provider');
                    const midFields = document.getElementById('pg_midtrans_fields');
                    const duitkuFields = document.getElementById('pg_duitku_fields');
                    if (!pgSelect) return;

                    function syncPgProviderFields() {
                        const isDuitku = pgSelect.value === 'duitku';
                        midFields.style.display = isDuitku ? 'none' : '';
                        duitkuFields.style.display = isDuitku ? '' : 'none';

                        ['tclientkey', 'tserverkey', 'mode'].forEach(id => {
                            const el = document.getElementById(id);
                            if (el) el.required = !isDuitku;
                        });
                        ['duitku_merchant_code', 'duitku_api_key', 'duitku_mode'].forEach(id => {
                            const el = document.getElementById(id);
                            if (el) el.required = isDuitku;
                        });
                        document.querySelectorAll('.duitku-channel-field').forEach(el => {
                            el.style.display = isDuitku ? '' : 'none';
                        });
                    }

                    pgSelect.addEventListener('change', syncPgProviderFields);
                    syncPgProviderFields();
                })();
            </script>
        </div>
    </div>
</div>

<!-- Modal Form Device Mikrotik (Add / Edit) -->
<div class="modal-backdrop" id="modalMikrotik">
    <div class="modal-content">
        <div class="modal-header">
            <span class="modal-title" id="mikrotikModalTitle">Tambah Device Mikrotik</span>
            <button type="button" class="modal-close" id="btnCloseMikrotikModal">&times;</button>
        </div>
        <form id="mikrotikForm" action="{{ route('admin.pengaturan.mikrotik') }}" method="POST">
            @csrf
            <input type="hidden" name="id_mikrotik" id="modal_id_mikrotik">
            
            <div class="form-group">
                <label for="modal_nama_mikrotik">Nama / Lokasi Mikrotik *</label>
                <input type="text" name="nama_mikrotik" id="modal_nama_mikrotik" class="form-control" required placeholder="Contoh: Router Utama">
            </div>

            <div class="form-row-2-1">
                <div class="form-group">
                    <label for="modal_ip">IP Address Router *</label>
                    <input type="text" name="ip" id="modal_ip" class="form-control" required placeholder="Contoh: 192.168.88.1">
                </div>
                <div class="form-group">
                    <label for="modal_port_mikrotik">API Port *</label>
                    <input type="number" name="port_mikrotik" id="modal_port_mikrotik" class="form-control" required value="8728">
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="modal_username">Username Winbox *</label>
                    <input type="text" name="username" id="modal_username" class="form-control" required placeholder="admin">
                </div>
                <div class="form-group">
                    <label for="modal_password">Password Winbox *</label>
                    <input type="password" name="password" id="modal_password" class="form-control" required placeholder="password">
                </div>
            </div>

            <div style="display:flex; justify-content: flex-end; gap:8px; margin-top: 10px;">
                <button type="button" class="btn btn-default" id="btnCancelMikrotikModal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Device</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const modal = document.getElementById("modalMikrotik");
        const btnAdd = document.querySelector(".id-btn-add-mikrotik");
        const btnClose = document.getElementById("btnCloseMikrotikModal");
        const btnCancel = document.getElementById("btnCancelMikrotikModal");
        const form = document.getElementById("mikrotikForm");
        
        // Modal input elements
        const mTitle = document.getElementById("mikrotikModalTitle");
        const mId = document.getElementById("modal_id_mikrotik");
        const mNama = document.getElementById("modal_nama_mikrotik");
        const mIp = document.getElementById("modal_ip");
        const mPort = document.getElementById("modal_port_mikrotik");
        const mUser = document.getElementById("modal_username");
        const mPass = document.getElementById("modal_password");

        function openModal(isEdit = false, data = {}) {
            if (isEdit) {
                mTitle.textContent = "Ubah Device Mikrotik";
                mId.value = data.id || "";
                mNama.value = data.nama || "";
                mIp.value = data.ip || "";
                mPort.value = data.port || "8728";
                mUser.value = data.username || "";
                mPass.value = data.password || "";
            } else {
                mTitle.textContent = "Tambah Device Mikrotik";
                mId.value = "";
                mNama.value = "";
                mIp.value = "";
                mPort.value = "8728";
                mUser.value = "";
                mPass.value = "";
            }
            modal.classList.add("show");
        }

        function closeModal() {
            modal.classList.remove("show");
        }

        if (btnAdd) {
            btnAdd.addEventListener("click", () => openModal(false));
        }

        document.querySelectorAll(".id-btn-edit-mikrotik").forEach(btn => {
            btn.addEventListener("click", function () {
                const data = {
                    id: this.getAttribute("data-id"),
                    nama: this.getAttribute("data-nama"),
                    ip: this.getAttribute("data-ip"),
                    port: this.getAttribute("data-port"),
                    username: this.getAttribute("data-username"),
                    password: this.getAttribute("data-password")
                };
                openModal(true, data);
            });
        });

        if (btnClose) btnClose.addEventListener("click", closeModal);
        if (btnCancel) btnCancel.addEventListener("click", closeModal);

        // Click outside modal to close
        modal.addEventListener("click", function (e) {
            if (e.target === modal) {
                closeModal();
            }
        });
    });
</script>
@endsection
