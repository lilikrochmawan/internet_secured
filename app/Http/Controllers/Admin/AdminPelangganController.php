<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Models\Paket;
use App\Models\User;
use App\Models\Branch;
use App\Models\SubBranch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class AdminPelangganController extends Controller
{
    public function index(Request $request)
    {
        $selected_device_id = $request->get('device_id', 1);
        $user = auth()->user();

        // 1. Build Query with automatic scoping
        $query = Pelanggan::with(['paketDetail', 'users', 'branch', 'subBranch'])->allowedForUser();

        // Apply filters if present
        if ($request->filled('branch_id')) {
            $query->where('id_branch', $request->branch_id);
        }
        if ($request->filled('sub_branch_id')) {
            $query->where('id_sub_branch', $request->sub_branch_id);
        }

        $pelanggan = $query->orderBy('id_pelanggan', 'desc')->get();
        
        // 2. Fetch allowed Branches and Sub-Branches for filters/forms
        if ($user->level === 'admin') {
            $branches = Branch::orderBy('nama_branch')->get();
            $subBranches = SubBranch::orderBy('nama_sub_branch')->get();
        } else {
            $allowedBranchIds = DB::table('tb_user_branch_access')
                ->where('id_user', $user->id)
                ->pluck('id_branch')
                ->unique();
                
            $branches = Branch::whereIn('id', $allowedBranchIds)->orderBy('nama_branch')->get();

            $allowedSubBranchIds = DB::table('tb_user_branch_access')
                ->where('id_user', $user->id)
                ->whereNotNull('id_sub_branch')
                ->pluck('id_sub_branch')
                ->unique();
                
            $fullyAllowedBranchIds = DB::table('tb_user_branch_access')
                ->where('id_user', $user->id)
                ->whereNull('id_sub_branch')
                ->pluck('id_branch')
                ->unique();

            $subBranches = SubBranch::whereIn('id', $allowedSubBranchIds)
                ->orWhereIn('id_branch', $fullyAllowedBranchIds)
                ->orderBy('nama_sub_branch')
                ->get();
        }
        
        // Fetch support data for modal forms
        $pakets = Paket::orderBy('id_paket')->get();
        $perangkats = DB::table('tb_perangkat')->orderBy('id_perangkat')->get();
        $odps = \App\Models\Odp::withCount('pelanggans')->orderBy('id_odp')->get();
        $mikrotiks = DB::table('tbl_mikrotik')->get();
        
        $checkUser = DB::table('tbl_penggunamikrotik')->first();

        // Data Mikrotik diset kosong untuk diload secara asinkron (AJAX) di halaman depan
        $pppSecret = [];
        $mikrotikError = null;

        $lastPelangganId = Pelanggan::max('id_pelanggan') ?? 0;
        $nextKodePelanggan = "00003100" . ($lastPelangganId + 1);

        return view('admin.pelanggan.index', compact(
            'pelanggan',
            'pakets',
            'perangkats',
            'odps',
            'mikrotiks',
            'branches',
            'subBranches',
            'pppSecret',
            'selected_device_id',
            'checkUser',
            'mikrotikError',
            'nextKodePelanggan'
        ));
    }

    public function getMikrotikSecrets(Request $request)
    {
        $selected_device_id = $request->get('device_id', 1);
        $checkUser = DB::table('tbl_penggunamikrotik')->first();

        if (!$checkUser || $checkUser->status != 'ya') {
            return response()->json([
                'success' => false,
                'message' => 'Integrasi Mikrotik tidak aktif.'
            ]);
        }

        $mikrotik = DB::table('tbl_mikrotik')->where('id_mikrotik', $selected_device_id)->first();
        if (!$mikrotik) {
            return response()->json([
                'success' => false,
                'message' => 'Konfigurasi router Mikrotik tidak ditemukan.'
            ]);
        }

        require_once base_path('include/routeros_api.php');
        $API = new \RouterosAPI();
        $API->timeout = 5;

        if ($API->connect($mikrotik->ip, $mikrotik->username, $mikrotik->password)) {
            $API->write('/ppp/secret/print');
            $allSecrets = $API->read();
            $API->disconnect();

            $pppSecret = [];
            if (is_array($allSecrets)) {
                $usedUsernames = DB::table('tb_user')
                    ->pluck('username')
                    ->map(fn($u) => strtolower($u))
                    ->toArray();

                foreach ($allSecrets as $secret) {
                    if (isset($secret['name'])) {
                        $nameLower = strtolower($secret['name']);
                        if (!in_array($nameLower, $usedUsernames)) {
                            $pppSecret[] = [
                                'name' => $secret['name'],
                                'profile' => $secret['profile'] ?? '',
                                'password' => $secret['password'] ?? '',
                            ];
                        }
                    }
                }
            }

            return response()->json([
                'success' => true,
                'secrets' => $pppSecret
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => "Gagal terhubung ke router Mikrotik \"" . ($mikrotik->nama_mikrotik ?? 'Router') . " (" . $mikrotik->ip . ")\"."
        ]);
    }

    public function checkPhone(Request $request)
    {
        $no_telp = preg_replace('/[^0-9+]/', '', $request->no_telp);
        $pelanggan = Pelanggan::where('no_telp', $no_telp)->first();
        if ($pelanggan) {
            return response()->json([
                'exists' => true,
                'nama_pelanggan' => $pelanggan->nama_pelanggan,
                'kode_pelanggan' => $pelanggan->kode_pelanggan,
            ]);
        }
        return response()->json([
            'exists' => false
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:100',
            'password' => 'required|string|max:100',
            'nama' => 'required|string|max:255',
            'no_telp' => 'required|string|max:20',
            'paket' => 'required|integer',
            'id_mikrotik' => 'required|integer',
            'id_branch' => 'nullable',
            'id_sub_branch' => 'nullable',
            'nik' => 'nullable|string|max:18',
            'alamat' => 'nullable|string|max:255',
        ]);

        // Cek limit maksimum pelanggan berdasarkan lisensi
        $profile = DB::table('tb_profile')->where('id_profile', 1)->first();
        if ($profile && $profile->license_status === 'active' && $profile->license_max_clients > 0) {
            $currentCustomersCount = DB::table('tb_pelanggan')->count();
            if ($currentCustomersCount >= $profile->license_max_clients) {
                return back()->withErrors(['error' => "Batas maksimum pelanggan untuk paket lisensi Anda ({$profile->license_plan_name}) telah tercapai ({$profile->license_max_clients} pelanggan). Silakan tingkatkan paket lisensi Anda."])->withInput();
            }
        }

        $username = strip_tags($request->username);
        $password = strip_tags($request->password);
        $nik = strip_tags($request->nik ?? '');
        $nama = strip_tags($request->nama);
        $alamat = strip_tags($request->alamat ?? '');
        $no_telp = preg_replace('/[^0-9+]/', '', $request->no_telp);
        $paketId = $request->paket;
        $id_mikrotik = intval($request->id_mikrotik);
        $odpId = ($request->filled('odp') && $request->odp !== '' && $request->odp !== 'NULL') ? intval($request->odp) : null;
        $perangkatId = ($request->nama_perangkat !== 'NULL' && $request->nama_perangkat !== '') ? $request->nama_perangkat : null;
        $ip_address = $request->ip_address;
        $mapping = $request->mapping;
        $id_branch = ($request->filled('id_branch') && $request->id_branch !== '') ? intval($request->id_branch) : null;
        $id_sub_branch = ($request->filled('id_sub_branch') && $request->id_sub_branch !== '') ? intval($request->id_sub_branch) : null;

        $tgl_pemasangan = Carbon::now()->format('Y-m-d H:i');

        // Ambil pengaturan jatuh tempo global
        $settings = DB::table('tb_profile')->first();
        $tipe = $settings->tipe_jatuh_tempo ?? 'tanggal_tetap';
        $default_hari = $settings->hari_jatuh_tempo ?? 10;
        $sistem = $settings->sistem_billing ?? 'prabayar';

        // Jika pascabayar, jatuh tempo pertama adalah bulan depan. Jika prabayar, jatuh tempo pertama adalah bulan ini.
        $targetBilling = ($sistem === 'pascabayar') ? Carbon::now()->addMonth() : Carbon::now();
        $next_year = $targetBilling->year;
        $next_month = $targetBilling->month;

        $due_day = $default_hari;
        if ($tipe === 'tanggal_pasang') {
            // Mengikuti tanggal pemasangan (hari ini)
            $due_day = (int) Carbon::now()->day;
        }

        // Cari jumlah hari maksimum di bulan target
        $days_in_month = (int) date('t', strtotime($next_year . '-' . sprintf('%02d', $next_month) . '-01'));
        if ($due_day > $days_in_month) {
            $due_day = $days_in_month;
        }

        $tgl_jatuh_tempo = sprintf('%04d-%02d-%02d 23:59:00', $next_year, $next_month, $due_day);

        // Check if phone number already exists in pelanggan
        $existingPhone = Pelanggan::where('no_telp', $no_telp)->first();
        if ($existingPhone && !$request->has('confirm_same_phone')) {
            return back()->withErrors(['no_telp' => 'Nomor telepon sudah tercatat di database. Silakan gunakan nomor lain.'])->withInput();
        }

        // Check if username already exists in users
        $existingUser = User::where('username', $username)->first();
        if ($existingUser) {
            return back()->withErrors(['username' => 'Username ini sudah digunakan. Silakan cari username lain.'])->withInput();
        }

        // Check ODP port capacity
        if ($odpId && $odpId !== 'NULL') {
            $odpInfo = DB::table('tbl_odp')->where('id_odp', $odpId)->first();
            if ($odpInfo) {
                $maxPort = $odpInfo->port_odp;
                $currentPortUsage = Pelanggan::where('odp', $odpId)->count();
                if ($currentPortUsage >= $maxPort) {
                    return back()->withErrors(['odp' => 'Batas port ODP tersebut sudah penuh.'])->withInput();
                }
            }
        }

        // Generate customer code (format 000)
        $lastId = Pelanggan::max('id_pelanggan') ?? 0;
        $newId = $lastId + 1;
        $kode_pelanggan = "00003100" . $newId;

        // PPPoE username disesuaikan menggunakan kode pelanggan jika default
        if (empty($username) || str_starts_with($username, 'WNG') || str_starts_with($username, '00003100')) {
            $username = $kode_pelanggan;
        }

        try {
            DB::transaction(function() use (
                $nik, $kode_pelanggan, $nama, $alamat, $no_telp, $paketId, $ip_address,
                $tgl_pemasangan, $tgl_jatuh_tempo, $mapping, $perangkatId, $odpId, $id_mikrotik,
                $id_branch, $id_sub_branch, $username, $password
            ) {
                // Insert into tb_pelanggan
                $pelangganId = DB::table('tb_pelanggan')->insertGetId([
                    'nik' => $nik,
                    'kode_pelanggan' => $kode_pelanggan,
                    'nama_pelanggan' => $nama,
                    'alamat' => $alamat,
                    'no_telp' => $no_telp,
                    'paket' => $paketId,
                    'ip_address' => $ip_address,
                    'tgl_pemasangan' => $tgl_pemasangan,
                    'jatuh_tempo' => $tgl_jatuh_tempo,
                    'location' => $mapping,
                    'id_perangkat' => $perangkatId,
                    'odp' => ($odpId !== 'NULL') ? $odpId : null,
                    'id_mikrotik' => $id_mikrotik,
                    'id_branch' => $id_branch,
                    'id_sub_branch' => $id_sub_branch,
                ]);

                \Illuminate\Support\Facades\Log::info("Staff [" . auth()->user()->nama_user . "] (level: " . auth()->user()->level . ") MENAMBAHKAN pelanggan baru: [" . $nama . "] dengan kode [" . $kode_pelanggan . "].");

                // Insert into tb_user
                DB::table('tb_user')->insert([
                    'username' => $username,
                    'nama_user' => $nama,
                    'password' => $password, // Plain text for legacy support
                    'level' => 'user',
                    'foto' => 'admin.png',
                    'id_pelanggan' => $pelangganId,
                ]);

                // Sync with Mikrotik if enabled
                $checkUser = DB::table('tbl_penggunamikrotik')->first();
                if ($checkUser && $checkUser->addppsecret == 'ya') {
                    $paket = Paket::find($paketId);
                    $id_profile = $paket ? $paket->id_pmikrotik : '';

                    $mikrotik = DB::table('tbl_mikrotik')->where('id_mikrotik', $id_mikrotik)->first();
                    if ($mikrotik) {
                        require_once base_path('include/routeros_api.php');
                        $API = new \RouterosAPI();
                        if ($API->connect($mikrotik->ip, $mikrotik->username, $mikrotik->password)) {
                            $API->comm("/ppp/secret/add", [
                                "name" => $username,
                                "password" => $password,
                                "service" => 'pppoe',
                                "profile" => $id_profile,
                            ]);
                            $API->disconnect();
                        }
                    }
                }
            });

            // WhatsApp notification if enabled (outside transaction so it doesn't slow down/block DB transaction)
            $notifikasi = DB::table('tbl_npemasangan')->first();
            if ($notifikasi && $notifikasi->status_notif == 'aktif') {
                $paket = Paket::find($paketId);
                $namaPaket = $paket ? $paket->nama_paket : '';

                $pesan = $notifikasi->pesan_notif;
                $pesan = str_replace('$nama', $nama, $pesan);
                $pesan = str_replace('$alamat', $alamat, $pesan);
                $pesan = str_replace('$no_telp', $no_telp, $pesan);
                $pesan = str_replace('$paket', $namaPaket, $pesan);
                $pesan = str_replace('$tgl_pemasangan', $tgl_pemasangan, $pesan);
                $pesan = str_replace('$username', $username, $pesan);
                $pesan = str_replace('$password', $password, $pesan);

                $tokenInfo = DB::table('tbl_token')->where('id_token', 1)->where('status', 'aktif')->first();
                if ($tokenInfo) {
                    $templateParams = [];
                    if (!empty($notifikasi->template_params)) {
                        $paramsList = explode(',', $notifikasi->template_params);
                        foreach ($paramsList as $param) {
                            $param = trim($param);
                            if ($param === 'nama') $templateParams[] = $pelanggan->nama_pelanggan ?? $pelanggan->nama ?? '';
                            elseif ($param === 'no_telp') $templateParams[] = $pelanggan->no_telp ?? '';
                            elseif ($param === 'jatuh_tempo') $templateParams[] = \Carbon\Carbon::parse($pelanggan->jatuh_tempo)->translatedFormat('d F Y');
                                elseif ($param === 'tagihan') $templateParams[] = '0';
                            elseif ($param === 'hari_ini') $templateParams[] = \Carbon\Carbon::now()->translatedFormat('d F Y');
                            else $templateParams[] = $param;
                        }
                    }
                    app(\App\Services\WhatsAppService::class)->sendTemplateMessage($no_telp, $pesan, $notifikasi->template_name ?? null, $templateParams, $notifikasi->template_language ?? 'id');
                }
            }

            return redirect()->route('admin.pelanggan.index')->with('success', 'Pelanggan berhasil ditambahkan!');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Error saat menyimpan pelanggan baru: " . $e->getMessage());
            return back()->withErrors(['error' => 'Gagal menyimpan data pelanggan: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Hitung nominal tagihan paket beserta PPN sesuai pengaturan tb_profile.
     */
    private function calculatePaketBillAmount(int $paketId): float
    {
        $settings = DB::table('tb_profile')->first();
        $ppn_aktif = (($settings->tax_ppn_status ?? 'tidak') === 'aktif') && (($settings->tax_ppn_charged ?? 'ya') === 'ya');
        $global_ppn_rate = (double) ($settings->tax_ppn_rate ?? 11.00) / 100;

        $paket = Paket::find($paketId);
        $harga_paket = $paket ? (float) $paket->harga : 0.0;
        $ppn_rate = $paket ? (float) $paket->ppn : 0.0;

        if ($ppn_rate <= 0) {
            $ppn_rate = $global_ppn_rate;
        } elseif ($ppn_rate > 1) {
            $ppn_rate = $ppn_rate / 100;
        }

        if ($ppn_aktif) {
            return $harga_paket + ($harga_paket * $ppn_rate);
        }

        return $harga_paket;
    }

    /**
     * Cek apakah pelanggan sudah melakukan pembayaran tagihan reguler bulan ini.
     */
    public function checkPaidCurrentMonth(Request $request)
    {
        $id = (int) $request->input('id_pelanggan', 0);
        $currentMonth = date('mY');

        $paidTagihan = DB::table('tb_tagihan')
            ->where('id_pelanggan', $id)
            ->where('bulan_tahun', $currentMonth)
            ->where('status_bayar', 1)
            ->where(function ($q) {
                $q->where('manual_invoice', 0)
                  ->orWhereNull('manual_invoice');
            })
            ->first();

        return response()->json([
            'paid' => (bool) $paidTagihan,
            'bulan_tahun' => $currentMonth,
            'jml_bayar' => $paidTagihan ? (float) $paidTagihan->jml_bayar : 0,
            'jml_bayar_formatted' => $paidTagihan ? 'Rp ' . number_format((float) $paidTagihan->jml_bayar, 0, ',', '.') : 'Rp 0',
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'id_pelanggan' => 'required|integer',
            'nama_pelanggan' => 'required|string|max:255',
            'no_telp' => 'required|string|max:20',
            'paket' => 'required|integer',
            'id_mikrotik' => 'required|integer',
            'id_branch' => 'nullable',
            'id_sub_branch' => 'nullable',
            'jatuh_tempo' => 'required|date',
            'nik' => 'nullable|string|max:18',
            'alamat' => 'nullable|string|max:255',
        ]);

        $id = $request->id_pelanggan;
        $pelanggan = Pelanggan::findOrFail($id);

        $nik = strip_tags($request->nik ?? '');
        $nama = strip_tags($request->nama_pelanggan);
        $alamat = strip_tags($request->alamat ?? '');
        $no_telp = preg_replace('/[^0-9+]/', '', $request->no_telp);
        $paketId = $request->paket;
        $id_mikrotik = intval($request->id_mikrotik);
        $odpId = ($request->filled('odp') && $request->odp !== '' && $request->odp !== 'NULL') ? intval($request->odp) : null;
        $perangkatId = ($request->nama_perangkat !== 'NULL' && $request->nama_perangkat !== '') ? $request->nama_perangkat : null;
        $ip_address = $request->ip_address;
        $mapping = $request->mapping;
        $id_branch = ($request->filled('id_branch') && $request->id_branch !== '') ? intval($request->id_branch) : null;
        $id_sub_branch = ($request->filled('id_sub_branch') && $request->id_sub_branch !== '') ? intval($request->id_sub_branch) : null;
        $new_jatuh_tempo = $request->jatuh_tempo . ' 23:59:00';

        try {
            $mikrotikMessage = '';

            $adjustPaidTagihan = $request->input('adjust_paid_tagihan') == '1';

            DB::transaction(function() use (
                $id, $nik, $nama, $alamat, $no_telp, $paketId, $ip_address, $mapping, $perangkatId,
                $odpId, $id_mikrotik, $id_branch, $id_sub_branch, $new_jatuh_tempo, $pelanggan,
                $adjustPaidTagihan, &$mikrotikMessage
            ) {
                // Update tb_pelanggan
                DB::table('tb_pelanggan')->where('id_pelanggan', $id)->update([
                    'nik' => $nik,
                    'nama_pelanggan' => $nama,
                    'alamat' => $alamat,
                    'no_telp' => $no_telp,
                    'paket' => $paketId,
                    'ip_address' => $ip_address,
                    'location' => $mapping,
                    'id_perangkat' => $perangkatId,
                    'odp' => ($odpId !== 'NULL') ? $odpId : null,
                    'id_mikrotik' => $id_mikrotik,
                    'id_branch' => $id_branch,
                    'id_sub_branch' => $id_sub_branch,
                    'jatuh_tempo' => $new_jatuh_tempo,
                ]);

                \Illuminate\Support\Facades\Log::info("Staff [" . auth()->user()->nama_user . "] (level: " . auth()->user()->level . ") MENGEDIT pelanggan [" . $pelanggan->nama_pelanggan . "] (kode: " . $pelanggan->kode_pelanggan . ") -> Nama baru: [" . $nama . "], Alamat: [" . $alamat . "], No Telp: [" . $no_telp . "], Paket ID: [" . $paketId . "], Jatuh Tempo: [" . $new_jatuh_tempo . "].");

                // Update unpaid bills' due dates to match the new due day
                $unpaidBills = DB::table('tb_tagihan')
                    ->where('id_pelanggan', $id)
                    ->whereNull('status_bayar')
                    ->get();

                $new_due_day = (int) date('d', strtotime($new_jatuh_tempo));

                foreach ($unpaidBills as $bill) {
                    if ($bill->jatuh_tempo) {
                        $bill_date = new \DateTime($bill->jatuh_tempo);
                        $bill_year = $bill_date->format('Y');
                        $bill_month = $bill_date->format('m');
                        
                        $days_in_month = (int) date('t', strtotime($bill_year . '-' . $bill_month . '-01'));
                        $adjusted_day = ($new_due_day > $days_in_month) ? $days_in_month : $new_due_day;
                        
                        $new_bill_due = sprintf('%04d-%02d-%02d 23:59:00', $bill_year, $bill_month, $adjusted_day);
                        
                        DB::table('tb_tagihan')
                            ->where('id_tagihan', $bill->id_tagihan)
                            ->update(['jatuh_tempo' => $new_bill_due]);
                    }
                }

                // Update tb_user name associated
                DB::table('tb_user')->where('id_pelanggan', $id)->update([
                    'nama_user' => $nama,
                ]);

                // Sync package change to Mikrotik if package changed and Mikrotik integration is active
                $oldPaketId = $pelanggan->paket;
                $paketChanged = intval($oldPaketId) !== intval($paketId);

                if ($paketChanged) {
                    $user = User::where('id_pelanggan', $id)->first();
                    $checkUser = DB::table('tbl_penggunamikrotik')->first();
                    if ($checkUser && $checkUser->addppsecret == 'ya' && $user) {
                        $paket = Paket::find($paketId);
                        $id_profile = $paket ? $paket->id_pmikrotik : '';

                        if ($id_profile) {
                            $mikrotik = DB::table('tbl_mikrotik')->where('id_mikrotik', $id_mikrotik)->first();
                            if ($mikrotik) {
                                require_once base_path('include/routeros_api.php');
                                $API = new \RouterosAPI();
                                if ($API->connect($mikrotik->ip, $mikrotik->username, $mikrotik->password)) {
                                    // 1. Update secret profile
                                    $secrets = $API->comm('/ppp/secret/print', ['?name' => $user->username]);
                                    if (!empty($secrets)) {
                                        $API->comm('/ppp/secret/set', [
                                            '.id' => $secrets[0]['.id'],
                                            'profile' => $id_profile
                                        ]);
                                    } else {
                                        $API->comm('/ppp/secret/add', [
                                            'name' => $user->username,
                                            'password' => $user->password,
                                            'service' => 'pppoe',
                                            'profile' => $id_profile
                                        ]);
                                    }

                                    // 2. Disconnect active connection
                                    $activeConnections = $API->comm('/ppp/active/print', ['?name' => $user->username]);
                                    if (!empty($activeConnections)) {
                                        foreach ($activeConnections as $connection) {
                                            $API->comm('/ppp/active/remove', [
                                                '.id' => $connection['.id']
                                            ]);
                                        }
                                    }
                                    $API->disconnect();
                                } else {
                                    $mikrotikMessage = ' Namun, gagal terhubung ke router Mikrotik untuk memperbarui profil PPPoE.';
                                }
                            } else {
                                $mikrotikMessage = ' Namun, konfigurasi router Mikrotik tidak ditemukan.';
                            }
                        }
                    }

                    // Adjust monthly bill/invoice for the current month
                    $currentMonth = date('mY');
                    $newJmlBayar = $this->calculatePaketBillAmount((int) $paketId);

                    $unpaidTagihan = DB::table('tb_tagihan')
                        ->where('id_pelanggan', $id)
                        ->where('bulan_tahun', $currentMonth)
                        ->where(function ($q) {
                            $q->whereNull('status_bayar')
                              ->orWhereIn('status_bayar', [0, '0', 'belum', '']);
                        })
                        ->where(function ($q) {
                            $q->where('manual_invoice', 0)
                              ->orWhereNull('manual_invoice');
                        })
                        ->first();

                    if ($unpaidTagihan) {
                        DB::table('tb_tagihan')
                            ->where('id_tagihan', $unpaidTagihan->id_tagihan)
                            ->update(['jml_bayar' => $newJmlBayar]);

                        $mikrotikMessage .= ' Tagihan bulan ini yang belum terbayar juga telah disesuaikan dengan nominal paket baru.';
                    } elseif ($adjustPaidTagihan) {
                        $paidTagihan = DB::table('tb_tagihan')
                            ->where('id_pelanggan', $id)
                            ->where('bulan_tahun', $currentMonth)
                            ->where('status_bayar', 1)
                            ->where(function ($q) {
                                $q->where('manual_invoice', 0)
                                  ->orWhereNull('manual_invoice');
                            })
                            ->first();

                        if ($paidTagihan) {
                            $oldJmlBayar = (float) ($paidTagihan->jml_bayar ?? 0);

                            $tagihanUpdate = ['jml_bayar' => $newJmlBayar];
                            if ($paidTagihan->terbayar !== null && (float) $paidTagihan->terbayar > 0) {
                                $tagihanUpdate['terbayar'] = $newJmlBayar;
                            }

                            DB::table('tb_tagihan')
                                ->where('id_tagihan', $paidTagihan->id_tagihan)
                                ->update($tagihanUpdate);

                            // Sesuaikan juga Buku Kas (tb_kas) agar tidak ada selisih
                            $newPaket = Paket::find($paketId);
                            $namaPaketBaru = $newPaket ? $newPaket->nama_paket : '';
                            $kasRow = DB::table('tb_kas')
                                ->where('id_tagihan', $paidTagihan->id_tagihan)
                                ->orderBy('id_kas', 'asc')
                                ->first();

                            if ($kasRow) {
                                $isSaldoKas = ((int) ($kasRow->is_saldo ?? 0) === 1) || (($kasRow->jenis_kas ?? '') === 'saldo');
                                $newKet = ($isSaldoKas ? '[SALDO] ' : '') . "Pembayaran Internet AN. " . $nama . ", Paket " . $namaPaketBaru;

                                $kasUpdate = [
                                    'penerimaan' => $newJmlBayar,
                                    'keterangan' => $newKet,
                                ];
                                if ($isSaldoKas) {
                                    $kasUpdate['bayar_saldo'] = $newJmlBayar;
                                }

                                DB::table('tb_kas')
                                    ->where('id_kas', $kasRow->id_kas)
                                    ->update($kasUpdate);
                            } else {
                                DB::table('tb_kas')->insert([
                                    'tgl_kas' => $paidTagihan->waktu_bayar ? date('Y-m-d', strtotime($paidTagihan->waktu_bayar)) : date('Y-m-d'),
                                    'keterangan' => "Pembayaran Internet AN. " . $nama . ", Paket " . $namaPaketBaru,
                                    'penerimaan' => $newJmlBayar,
                                    'bayar_saldo' => 0,
                                    'is_saldo' => 0,
                                    'jenis_kas' => 'tagihan',
                                    'id_tagihan' => $paidTagihan->id_tagihan,
                                    'status' => 1,
                                ]);
                            }

                            \Illuminate\Support\Facades\Log::info(
                                "Staff [" . (auth()->user()->nama_user ?? 'Unknown') . "] MENYESUAIKAN tagihan LUNAS bulan [{$currentMonth}] & Buku Kas (tb_kas) untuk pelanggan [{$nama}] (kode: {$pelanggan->kode_pelanggan}) dari Rp "
                                . number_format($oldJmlBayar, 0, ',', '.') . " menjadi Rp " . number_format($newJmlBayar, 0, ',', '.') . "."
                            );

                            $mikrotikMessage .= ' Tagihan bulan ini (sudah lunas) & Buku Kas telah disesuaikan dengan nominal paket baru.';
                        }
                    }
                }
            });

            return redirect()->route('admin.pelanggan.index')->with('success', 'Detail pelanggan berhasil diubah!' . $mikrotikMessage);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Error saat mengupdate data pelanggan: " . $e->getMessage());
            return back()->withErrors(['error' => 'Gagal mengubah data pelanggan: ' . $e->getMessage()])->withInput();
        }
    }

    public function destroy(Request $request)
    {
        $request->validate([
            'id_pelanggan' => 'required|integer',
            'alasan_hapus' => 'required|string',
        ]);

        $id = $request->id_pelanggan;
        $pelanggan = Pelanggan::findOrFail($id);
        $user = User::where('id_pelanggan', $id)->first();

        // Record customer deletion history
        DB::table('tbl_deleted_pelanggan_history')->insert([
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'nama_pelanggan' => $pelanggan->nama_pelanggan,
            'alamat' => $pelanggan->alamat,
            'nik' => $pelanggan->nik,
            'location' => $pelanggan->location,
            'alasan_hapus' => strip_tags($request->alasan_hapus),
            'deleted_by' => auth()->id(),
            'created_at' => now(),
        ]);

        // Delete from Mikrotik if enabled
        $checkUser = DB::table('tbl_penggunamikrotik')->first();
        if ($checkUser && $checkUser->addppsecret == 'ya' && $user) {
            $mikrotik = DB::table('tbl_mikrotik')->where('id_mikrotik', $pelanggan->id_mikrotik)->first();
            if ($mikrotik) {
                require_once base_path('include/routeros_api.php');
                $API = new \RouterosAPI();
                if ($API->connect($mikrotik->ip, $mikrotik->username, $mikrotik->password)) {
                    // Find secret
                    $API->write('/ppp/secret/print', false);
                    $API->write('?name=' . $user->username);
                    $secrets = $API->read();
                    if (!empty($secrets)) {
                        $API->write('/ppp/secret/remove', false);
                        $API->write('=.id=' . $secrets[0]['.id']);
                        $API->read();
                    }
                    $API->disconnect();
                }
            }
        }

        // Delete from DB tables
        DB::table('tb_user')->where('id_pelanggan', $id)->delete();
        DB::table('tb_pelanggan')->where('id_pelanggan', $id)->delete();

        \Illuminate\Support\Facades\Log::info("Staff [" . auth()->user()->nama_user . "] (level: " . auth()->user()->level . ") MENGHAPUS pelanggan [" . $pelanggan->nama_pelanggan . "] (kode: " . $pelanggan->kode_pelanggan . ") dengan alasan: " . $request->alasan_hapus);

        return redirect()->route('admin.pelanggan.index')->with('success', 'Pelanggan berhasil dihapus!');
    }

    public function exportContacts()
    {
        $pelanggans = Pelanggan::with('paketDetail')->get();
        
        $settings = DB::table('tb_profile')->first();
        $ppn_aktif = (($settings->tax_ppn_status ?? 'tidak') === 'aktif') && (($settings->tax_ppn_charged ?? 'ya') === 'ya');
        $global_ppn_rate = (double)($settings->tax_ppn_rate ?? 11.00) / 100;

        $filename = "kontak_pelanggan_" . date('Y-m-d') . ".csv";

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        $callback = function() use($pelanggans, $ppn_aktif, $global_ppn_rate) {
            $file = fopen('php://output', 'w');
            // Write standard headers based on requested format
            fputcsv($file, ['Nama', 'Phone', 'Email', 'Jenis Kelamin', 'Variable1', 'Variable2']);

            foreach ($pelanggans as $p) {
                // Kalkulasi tagihan
                $harga_paket = $p->paketDetail ? $p->paketDetail->harga : 0;
                $ppn_rate = $p->paketDetail ? $p->paketDetail->ppn : 0;
                
                if ($ppn_rate <= 0) {
                    $ppn_rate = $global_ppn_rate;
                } else if ($ppn_rate > 1) {
                    $ppn_rate = $ppn_rate / 100;
                }

                if ($ppn_aktif) {
                    $jmlBayar = $harga_paket + ($harga_paket * $ppn_rate);
                } else {
                    $jmlBayar = $harga_paket;
                }

                $tagihanStr = 'Rp ' . number_format($jmlBayar, 0, ',', '.');
                $jatuhTempoStr = \Carbon\Carbon::parse($p->jatuh_tempo)->translatedFormat('d F Y');

                fputcsv($file, [
                    $p->nama_pelanggan,
                    $p->no_telp,
                    '-', // Email
                    '-', // Jenis Kelamin
                    $tagihanStr, // Variable1 (Tagihan)
                    $jatuhTempoStr // Variable2 (Jatuh Tempo)
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
