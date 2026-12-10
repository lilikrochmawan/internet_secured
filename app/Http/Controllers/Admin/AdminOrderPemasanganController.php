<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderPemasangan;
use App\Models\Pelanggan;
use App\Models\User;
use App\Models\Paket;
use App\Models\Odp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

class AdminOrderPemasanganController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        // Fetch options for the approval modal (Admin only)
        $pakets = Paket::all();
        $mikrotiks = [];
        $odps = [];
        $branches = [];
        $subBranches = [];
        $teknisis = [];
        $topTeknisi = [];
        $salesList = [];

        if ($user->level === 'admin' || $user->level === 'noc') {
            $salesList = User::where('level', '<>', 'user')->get();
            $mikrotiks = DB::table('tbl_mikrotik')->get();
            $odps = Odp::withCount('pelanggans')->get();
            $branches = DB::table('tb_branch')->get();
            $subBranches = DB::table('tb_sub_branch')->get();
            $teknisis = User::where('level', 'teknisi')->get()->map(function($tek) {
                $tek->active_orders_count = OrderPemasangan::where('id_teknisi', $tek->id)
                    ->whereIn('status', ['approved', 'installed'])
                    ->count();
                // Maksimal 2 order pemasangan aktif
                $tek->has_max_active_orders = ($tek->active_orders_count >= 2);
                $tek->has_active_order = $tek->has_max_active_orders;
                return $tek;
            });

            // Query top 10 technicians for the current month
            $currentMonthStart = Carbon::now()->startOfMonth()->toDateTimeString();
            $currentMonthEnd = Carbon::now()->endOfMonth()->toDateTimeString();

            $teknisiUsers = User::where('level', 'teknisi')->get();
            $topTeknisi = $teknisiUsers->map(function($t) use ($currentMonthStart, $currentMonthEnd) {
                // Count completed installations this month
                $installationsCount = DB::table('tbl_order_pemasangan')
                    ->where('id_teknisi', $t->id)
                    ->whereIn('status', ['installed', 'completed'])
                    ->whereBetween('updated_at', [$currentMonthStart, $currentMonthEnd])
                    ->count();

                // Count completed tickets this month
                $ticketsCount = DB::table('tbl_keluhan')
                    ->where('teknisi_id', $t->id)
                    ->where('status_keluhan', 'selesai')
                    ->whereBetween('tanggal', [$currentMonthStart, $currentMonthEnd])
                    ->count();

                return (object)[
                    'nama_user' => $t->nama_user,
                    'installations' => $installationsCount,
                    'tickets' => $ticketsCount,
                    'total' => $installationsCount + $ticketsCount
                ];
            })
            ->filter(function($t) {
                return $t->total > 0;
            })
            ->sortByDesc('total')
            ->take(10)
            ->values()
            ->all();
        }

        // Fetch orders based on role
        if (in_array($user->level, ['sales', 'supervisor_sales', 'mitra', 'kasir', 'teknisi'])) {
            if ($user->level === 'teknisi') {
                // Show orders created by the technician, assigned to the technician, or unassigned (id_teknisi = 0) with approved status
                $orders = OrderPemasangan::with(['sales', 'teknisi', 'paketDetail'])
                    ->where(function($query) use ($user) {
                        $query->where('id_sales', $user->id)
                              ->orWhere('id_teknisi', $user->id)
                              ->orWhere(function($sub) {
                                  $sub->where('id_teknisi', 0)
                                      ->where('status', 'approved');
                              });
                    })
                    ->whereNotIn('status', ['installed', 'completed'])
                    ->orderBy('id', 'desc')
                    ->get();
            } else {
                // Show only orders created by the logged in user
                $orders = OrderPemasangan::with(['sales', 'teknisi', 'paketDetail'])
                    ->where('id_sales', $user->id)
                    ->orderBy('id', 'desc')
                    ->get();
            }
        } else {
            // Admin and NOC see all orders
            $orders = OrderPemasangan::with(['sales', 'teknisi', 'paketDetail'])
                ->orderBy('id', 'desc')
                ->get();
        }

        // Check for matching deleted customer warnings (only for admin/noc)
        if ($user->level === 'admin' || $user->level === 'noc') {
            $deletedHistory = DB::table('tbl_deleted_pelanggan_history')->get();

            foreach ($orders as $order) {
                $warnings = [];
                foreach ($deletedHistory as $history) {
                    $matched = false;
                    
                    // 1. NIK Match (exact or cross-matched with Nama in history)
                    if (!empty($order->nik) && (
                        (!empty($history->nik) && strtolower(trim($order->nik)) === strtolower(trim($history->nik))) ||
                        (!empty($history->nama_pelanggan) && strtolower(trim($order->nik)) === strtolower(trim($history->nama_pelanggan)))
                    )) {
                        $warnings[] = [
                            'type' => 'NIK',
                            'matched_by' => 'Kecocokan NIK/Identitas (' . $order->nik . ')',
                            'nama_pelanggan' => $history->nama_pelanggan,
                            'alasan_hapus' => $history->alasan_hapus,
                            'created_at' => Carbon::parse($history->created_at)->format('d-m-Y H:i'),
                        ];
                        $matched = true;
                    }
                    
                    // 2. Nama Match (exact case-insensitive or cross-matched with NIK in history)
                    if (!empty($order->nama) && (
                        (!empty($history->nama_pelanggan) && strtolower(trim($order->nama)) === strtolower(trim($history->nama_pelanggan))) ||
                        (!empty($history->nik) && strtolower(trim($order->nama)) === strtolower(trim($history->nik)))
                    )) {
                        $warnings[] = [
                            'type' => 'Nama',
                            'matched_by' => 'Kecocokan Nama/Identitas (' . $order->nama . ')',
                            'nama_pelanggan' => $history->nama_pelanggan,
                            'alasan_hapus' => $history->alasan_hapus,
                            'created_at' => Carbon::parse($history->created_at)->format('d-m-Y H:i'),
                        ];
                        $matched = true;
                    }
                    
                    // 3. Alamat Match (containment) - only if not already matched by NIK/Nama to prevent duplicate warnings for same history record
                    if (!$matched && !empty($order->alamat_pemasangan) && !empty($history->alamat)) {
                        $a1 = strtolower(trim($order->alamat_pemasangan));
                        $a2 = strtolower(trim($history->alamat));
                        if ($a1 === $a2 || (strlen($a1) > 5 && strlen($a2) > 5 && (str_contains($a1, $a2) || str_contains($a2, $a1)))) {
                            $warnings[] = [
                                'type' => 'Alamat',
                                'matched_by' => 'Alamat mirip (' . $order->alamat_pemasangan . ')',
                                'nama_pelanggan' => $history->nama_pelanggan,
                                'alasan_hapus' => $history->alasan_hapus,
                                'created_at' => Carbon::parse($history->created_at)->format('d-m-Y H:i'),
                            ];
                            $matched = true;
                        }
                    }
                    
                    // 4. GPS Koordinat Match (< 10 meters)
                    if (!$matched && !empty($order->koordinat_pemasangan) && !empty($history->location)) {
                        $distance = self::calculateDistance($order->koordinat_pemasangan, $history->location);
                        if ($distance < 10) {
                            $warnings[] = [
                                'type' => 'Koordinat',
                                'matched_by' => sprintf('Koordinat berjarak %.2f meter dari lokasi lama', $distance),
                                'nama_pelanggan' => $history->nama_pelanggan,
                                'alasan_hapus' => $history->alasan_hapus,
                                'created_at' => Carbon::parse($history->created_at)->format('d-m-Y H:i'),
                            ];
                        }
                    }
                }
                $order->warnings = $warnings;
            }
        } else {
            foreach ($orders as $order) {
                $order->warnings = [];
            }
        }

        $lastPelangganId = Pelanggan::max('id_pelanggan') ?? 0;
        $nextKodePelanggan = "00003100" . ($lastPelangganId + 1);

        return view('admin.order_pemasangan.index', compact(
            'orders', 'pakets', 'mikrotiks', 'odps', 'branches', 'subBranches', 'teknisis', 'topTeknisi', 'salesList',
            'nextKodePelanggan', 'lastPelangganId'
        ));
    }

    public function getNextKode()
    {
        $lastId = Pelanggan::max('id_pelanggan') ?? 0;
        $nextId = $lastId + 1;
        return response()->json([
            'next_id' => $nextId,
            'next_kode' => "00003100" . $nextId,
        ]);
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'nik' => 'required|string|max:50',
                'nama' => 'required|string|max:255',
                'no_telp' => 'required|string|max:20',
                'paket' => 'required|integer|exists:tb_paket,id_paket',
                'alamat_ktp' => 'required|string',
                'alamat_pemasangan' => 'required|string',
                'koordinat_pemasangan' => 'required|string|max:100',
                'jadwal_pemasangan' => 'nullable|string',
                'foto_ktp' => 'required|image|mimes:jpeg,jpg,png,gif,webp|max:20480',
            ], [
                'foto_ktp.required' => 'Foto KTP wajib diunggah.',
                'foto_ktp.image' => 'File harus berupa gambar.',
                'foto_ktp.max' => 'Ukuran file foto KTP maksimal 20 MB.',
                'paket.required' => 'Paket internet wajib dipilih.',
            ]);

            $fotoName = '';
            if ($request->hasFile('foto_ktp')) {
                $uploadDir = base_path('administrator/page/order/images');
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $file = $request->file('foto_ktp');
                $fotoName = uniqid() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $file->getClientOriginalExtension();
                $file->move($uploadDir, $fotoName);
            }

            $jadwal = null;
            if (!empty($request->jadwal_pemasangan)) {
                try {
                    $jadwal = Carbon::parse($request->jadwal_pemasangan)->format('Y-m-d H:i:s');
                } catch (\Exception $e) {
                    $jadwal = null;
                }
            }

            OrderPemasangan::create([
                'nik' => htmlspecialchars(strip_tags($request->nik)),
                'nama' => htmlspecialchars(strip_tags($request->nama)),
                'no_telp' => htmlspecialchars(strip_tags($request->no_telp)),
                'paket' => intval($request->paket),
                'alamat_ktp' => htmlspecialchars(strip_tags($request->alamat_ktp)),
                'alamat_pemasangan' => htmlspecialchars(strip_tags($request->alamat_pemasangan)),
                'koordinat_pemasangan' => htmlspecialchars(strip_tags($request->koordinat_pemasangan)),
                'jadwal_pemasangan' => $jadwal,
                'foto_ktp' => $fotoName,
                'status' => 'pending',
                'id_sales' => Auth::id(),
            ]);

            return redirect()->route('admin.order_pemasangan.index')->with('success', 'Order pemasangan baru berhasil dikirim dan menunggu persetujuan admin!');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $firstError = collect($e->validator->errors()->all())->first();
            return back()->withErrors($e->validator)->withInput()->with('error', $firstError ?: 'Data yang diisi belum lengkap.');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error store order pemasangan: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Gagal mengirim order: ' . $e->getMessage()])->withInput();
        }
    }

    public function assign(Request $request)
    {
        $request->validate([
            'id_order' => 'required|integer|exists:tbl_order_pemasangan,id',
            'id_teknisi' => 'required|integer', // Allow 0 for "Semua Teknisi"
        ]);

        if ($request->id_teknisi > 0) {
            $activeCount = OrderPemasangan::where('id_teknisi', $request->id_teknisi)
                ->where('id', '!=', $request->id_order)
                ->whereIn('status', ['approved', 'installed'])
                ->count();
            if ($activeCount >= 2) {
                return back()->withErrors(['error' => 'Teknisi tersebut sudah mencapai batas maksimal 2 order pemasangan yang aktif atau menunggu verifikasi admin!']);
            }
        }

        $order = OrderPemasangan::with('paketDetail')->findOrFail($request->id_order);
        $order->update([
            'id_teknisi' => $request->id_teknisi,
        ]);

        // Send WhatsApp notification
        $tokenInfo = DB::table('tbl_token')->where('id_token', 1)->where('status', 'aktif')->first();
        if ($tokenInfo && !empty($tokenInfo->token)) {
            $paketNama = $order->paketDetail->nama_paket ?? '-';
            $jadwalPasang = $order->jadwal_pemasangan ? Carbon::parse($order->jadwal_pemasangan)->format('d-m-Y H:i') : 'Sesuai Antrean';
            
            // Get ODP from customer record
            $pelanggan = \App\Models\Pelanggan::with('odpDetail')->where('nik', $order->nik)->first();
            $odpNama = ($pelanggan && $pelanggan->odpDetail) ? $pelanggan->odpDetail->nama_odp : '-';
            
            if ($request->id_teknisi == 0) {
                // All Technicians
                $teknisiList = User::where('level', 'teknisi')->get();
                $pesan = "📢 *TUGAS PEMASANGAN BARU (SEMUA TEKNISI)*\n\n"
                       . "Halo Rekan Teknisi,\n"
                       . "Ada order pemasangan baru yang ditugaskan untuk *Semua Teknisi*:\n\n"
                       . "• *Nama Pelanggan:* {$order->nama}\n"
                       . "• *No. Telepon:* {$order->no_telp}\n"
                       . "• *Paket:* {$paketNama}\n"
                       . "• *Rekomendasi ODP:* {$odpNama}\n"
                       . "• *Alamat Pasang:* {$order->alamat_pemasangan}\n"
                       . "• *GPS:* " . ($order->koordinat_pemasangan ?? '-') . "\n"
                       . "• *Jadwal:* {$jadwalPasang}\n\n"
                       . "Silakan segera diambil/klaim order pemasangan ini di panel. Terima kasih!";

                foreach ($teknisiList as $t) {
                    if (!empty($t->phone_number)) {
                        app(\App\Services\WhatsAppService::class)->sendMessage($t->phone_number, $pesan);
                    }
                }
            } else {
                // Specific Technician
                $teknisi = User::find($request->id_teknisi);
                if ($teknisi && !empty($teknisi->phone_number)) {
                    $pesan = "📢 *TUGAS PEMASANGAN BARU*\n\n"
                           . "Halo *{$teknisi->nama_user}*,\n"
                           . "Ada order pemasangan baru yang ditugaskan khusus kepada Anda:\n\n"
                           . "• *Nama Pelanggan:* {$order->nama}\n"
                           . "• *No. Telepon:* {$order->no_telp}\n"
                           . "• *Paket:* {$paketNama}\n"
                           . "• *Rekomendasi ODP:* {$odpNama}\n"
                           . "• *Alamat Pasang:* {$order->alamat_pemasangan}\n"
                           . "• *GPS:* " . ($order->koordinat_pemasangan ?? '-') . "\n"
                           . "• *Jadwal:* {$jadwalPasang}\n\n"
                           . "Silakan segera diproses dan laporkan dokumentasi jika sudah selesai dipasang. Terima kasih!";

                    app(\App\Services\WhatsAppService::class)->sendMessage($teknisi->phone_number, $pesan);
                }
            }
        }

        return redirect()->route('admin.order_pemasangan.index')->with('success', 'Teknisi berhasil ditugaskan untuk order ini!');
    }

    public function approve(Request $request)
    {
        $request->validate([
            'id_order' => 'required|integer|exists:tbl_order_pemasangan,id',
        ]);

        $order = OrderPemasangan::findOrFail($request->id_order);

        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'no_telp' => 'required|string',
            'paket' => 'required|integer',
            'id_mikrotik' => 'required|integer',
            'id_branch' => 'nullable',
            'id_sub_branch' => 'nullable',
            'odp' => 'nullable',
        ]);

        $order = OrderPemasangan::findOrFail($request->id_order);

        $username = htmlspecialchars(strip_tags($request->username));
        $password = htmlspecialchars(strip_tags($request->password));
        $no_telp = htmlspecialchars(strip_tags($request->no_telp));
        $paketId = $request->paket;
        $id_mikrotik = intval($request->id_mikrotik);
        $odpId = ($request->filled('odp') && $request->odp !== '') ? intval($request->odp) : null;
        $id_branch = ($request->filled('id_branch') && $request->id_branch !== '') ? intval($request->id_branch) : null;
        $id_sub_branch = ($request->filled('id_sub_branch') && $request->id_sub_branch !== '') ? intval($request->id_sub_branch) : null;

        // Check if phone number already exists in pelanggan
        $existingPhone = Pelanggan::where('no_telp', $no_telp)->first();
        if ($existingPhone && !$request->has('confirm_same_phone')) {
            return back()->withErrors(['no_telp' => 'Nomor telepon sudah tercatat di database. Silakan gunakan nomor lain.'])->withInput();
        }

        // Generate customer code (format 000)
        $lastId = Pelanggan::max('id_pelanggan') ?? 0;
        $newId = $lastId + 1;
        $kode_pelanggan = "00003100" . $newId;

        // Username PPPoE disesuaikan menggunakan kode pelanggan
        if (empty($username) || str_starts_with($username, 'WNG') || str_starts_with($username, '00003100')) {
            $username = $kode_pelanggan;
        }

        // Check if username already exists in users
        $existingUser = User::where('username', $username)->first();
        if ($existingUser) {
            return back()->withErrors(['username' => 'Username (' . $username . ') sudah digunakan. Silakan cari username lain.'])->withInput();
        }

        // Check ODP port capacity
        if ($odpId) {
            $odpInfo = DB::table('tbl_odp')->where('id_odp', $odpId)->first();
            if ($odpInfo) {
                $maxPort = $odpInfo->port_odp;
                $currentPortUsage = Pelanggan::where('odp', $odpId)->count();
                if ($currentPortUsage >= $maxPort) {
                    return back()->withErrors(['odp' => 'Batas port ODP tersebut sudah penuh.'])->withInput();
                }
            }
        }

        // Date calculation for billing
        $tgl_pemasangan = Carbon::now()->format('Y-m-d H:i');
        $settings = DB::table('tb_profile')->first();
        $tipe = $settings->tipe_jatuh_tempo ?? 'tanggal_tetap';
        $default_hari = $settings->hari_jatuh_tempo ?? 10;
        $sistem = $settings->sistem_billing ?? 'prabayar';

        $targetBilling = ($sistem === 'pascabayar') ? Carbon::now()->addMonth() : Carbon::now();
        $next_year = $targetBilling->year;
        $next_month = $targetBilling->month;

        $due_day = $default_hari;
        if ($tipe === 'tanggal_pasang') {
            $due_day = (int) Carbon::now()->day;
        }

        $days_in_month = (int) date('t', strtotime($next_year . '-' . sprintf('%02d', $next_month) . '-01'));
        if ($due_day > $days_in_month) {
            $due_day = $days_in_month;
        }

        $tgl_jatuh_tempo = sprintf('%04d-%02d-%02d 23:59:00', $next_year, $next_month, $due_day);

        // Transaction DB
        DB::transaction(function() use (
            $order, $kode_pelanggan, $username, $password, $no_telp, $paketId, $id_mikrotik, 
            $odpId, $id_branch, $id_sub_branch, $tgl_pemasangan, $tgl_jatuh_tempo
        ) {
            // 1. Insert into tb_pelanggan
            $pelangganId = DB::table('tb_pelanggan')->insertGetId([
                'nik' => $order->nik,
                'kode_pelanggan' => $kode_pelanggan,
                'nama_pelanggan' => $order->nama,
                'alamat' => $order->alamat_pemasangan,
                'no_telp' => $no_telp,
                'paket' => $paketId,
                'ip_address' => null,
                'tgl_pemasangan' => $tgl_pemasangan,
                'jatuh_tempo' => $tgl_jatuh_tempo,
                'location' => $order->koordinat_pemasangan,
                'id_perangkat' => null,
                'odp' => $odpId,
                'id_mikrotik' => $id_mikrotik,
                'id_branch' => $id_branch,
                'id_sub_branch' => $id_sub_branch,
            ]);

            // 2. Insert into tb_user
            DB::table('tb_user')->insert([
                'username' => $username,
                'nama_user' => $order->nama,
                'password' => $password, // Plain text for legacy support
                'level' => 'user',
                'foto' => 'admin.png',
                'id_pelanggan' => $pelangganId,
            ]);

            // 3. Update order status to approved
            $order->update([
                'status' => 'approved',
            ]);

            // 4. Sync with Mikrotik if enabled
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

        // Kirim WhatsApp berisi Username & Password PPPoE ke Teknisi yang ditugaskan, NOC, dan Administrator
        try {
            $paketInfo = Paket::find($paketId);
            $paketNama = $paketInfo ? $paketInfo->nama_paket : '-';
            $odpInfoWa = $odpId ? DB::table('tbl_odp')->where('id_odp', $odpId)->first() : null;
            $odpNama = $odpInfoWa ? $odpInfoWa->nama_odp : '-';

            $waMessage = "✅ *ORDER PEMASANGAN DI-ACC*\n\n"
                       . "Pelanggan baru telah disetujui dan didaftarkan:\n"
                       . "• *Nama Pelanggan:* {$order->nama}\n"
                       . "• *Kode Pelanggan:* {$kode_pelanggan}\n"
                       . "• *No. Telepon:* {$no_telp}\n"
                       . "• *Paket:* {$paketNama}\n"
                       . "• *ODP:* {$odpNama}\n"
                       . "• *Alamat Pasang:* {$order->alamat_pemasangan}\n\n"
                       . "🔐 *Akun PPPoE Pelanggan:*\n"
                       . "• *Username PPPoE:* `{$username}`\n"
                       . "• *Password PPPoE:* `{$password}`\n\n"
                       . "Silakan gunakan kredensial di atas untuk konfigurasi perangkat pelanggan.";

            $recipients = collect();

            // 1. Teknisi yang ditugaskan
            if (!empty($order->id_teknisi) && (int) $order->id_teknisi > 0) {
                $assignedTeknisi = User::find($order->id_teknisi);
                if ($assignedTeknisi && !empty($assignedTeknisi->phone_number)) {
                    $recipients->push($assignedTeknisi);
                }
            }

            // 2. NOC & Administrator
            $nocAndAdmins = User::whereIn('level', ['noc', 'admin'])
                ->whereNotNull('phone_number')
                ->where('phone_number', '!=', '')
                ->get();

            $recipients = $recipients->merge($nocAndAdmins);

            $sentPhones = [];
            $waService = app(\App\Services\WhatsAppService::class);
            foreach ($recipients as $recipient) {
                $phone = trim((string) $recipient->phone_number);
                $normalized = preg_replace('/\D+/', '', $phone);
                if ($normalized === '' || isset($sentPhones[$normalized])) {
                    continue;
                }
                $sentPhones[$normalized] = true;
                $waService->sendMessage($phone, $waMessage);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('ACC Order WA Notification Error: ' . $e->getMessage());
        }

        return redirect()->route('admin.order_pemasangan.index')->with('success', 'Order berhasil disetujui (ACC) dan data pelanggan telah terdaftar!');
    }

    public function complete(Request $request)
    {
        $request->validate([
            'id_order' => 'required|integer|exists:tbl_order_pemasangan,id',
            'foto_dokumentasi' => 'required|array|min:1|max:4',
            'foto_dokumentasi.*' => 'image|mimes:jpeg,jpg,png,gif,webp|max:20480',
        ], [
            'foto_dokumentasi.required' => 'Wajib melampirkan foto bukti dokumentasi pemasangan!',
            'foto_dokumentasi.array' => 'Format file tidak valid.',
            'foto_dokumentasi.min' => 'Wajib melampirkan minimal 1 foto bukti dokumentasi!',
            'foto_dokumentasi.max' => 'Maksimal hanya boleh mengunggah 4 foto bukti dokumentasi!',
            'foto_dokumentasi.*.image' => 'File harus berupa gambar.',
            'foto_dokumentasi.*.max' => 'Ukuran setiap file gambar maksimal 20 MB.',
        ]);

        $uploadedFiles = [];
        if ($request->hasFile('foto_dokumentasi')) {
            $uploadDir = base_path('administrator/page/order/images');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            foreach ($request->file('foto_dokumentasi') as $index => $file) {
                $fotoName = 'doc_' . $request->id_order . '_' . $index . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move($uploadDir, $fotoName);
                $uploadedFiles[] = $fotoName;
            }
        }

        $order = OrderPemasangan::findOrFail($request->id_order);
        $order->update([
            'status' => 'installed',
            'foto_dokumentasi' => json_encode($uploadedFiles),
        ]);

        return redirect()->route('admin.order_pemasangan.index')->with('success', 'Pemasangan selesai dipasang dan bukti foto berhasil diunggah. Menunggu verifikasi admin!');
    }

    public function claim(Request $request)
    {
        $request->validate([
            'id_order' => 'required|integer|exists:tbl_order_pemasangan,id',
        ]);

        // Make sure technician doesn't have more than 2 active orders
        $activeCount = OrderPemasangan::where('id_teknisi', Auth::id())
            ->whereIn('status', ['approved', 'installed'])
            ->count();
        if ($activeCount >= 2) {
            return back()->withErrors(['error' => 'Anda sudah memiliki 2 order pemasangan yang aktif atau menunggu verifikasi admin! Selesaikan order Anda terlebih dahulu sebelum mengambil order baru.']);
        }

        $order = OrderPemasangan::findOrFail($request->id_order);

        // Make sure it is currently assigned to All (0)
        if ($order->id_teknisi !== 0) {
            return back()->withErrors(['error' => 'Order ini sudah diambil atau ditugaskan ke teknisi lain.']);
        }

        $order->update([
            'id_teknisi' => Auth::id(),
        ]);

        return redirect()->route('admin.order_pemasangan.index')->with('success', 'Order pemasangan berhasil Anda ambil!');
    }

    public function showKtp($filename)
    {
        $path = base_path('administrator/page/order/images/' . $filename);
        if (!file_exists($path)) {
            abort(404);
        }
        return response()->file($path);
    }

    public function confirm(Request $request)
    {
        $request->validate([
            'id_order' => 'required|integer|exists:tbl_order_pemasangan,id',
        ]);

        $order = OrderPemasangan::findOrFail($request->id_order);
        
        // Make sure it is currently 'installed'
        if ($order->status !== 'installed') {
            return back()->withErrors(['error' => 'Order ini belum dipasang oleh teknisi atau status tidak valid untuk konfirmasi.']);
        }

        $order->update([
            'status' => 'completed',
        ]);

        // Send WhatsApp notification after confirmation if enabled
        try {
            $pelanggan = DB::table('tb_pelanggan')->where('nik', $order->nik)->first();
            if ($pelanggan) {
                $userAccount = DB::table('tb_user')->where('id_pelanggan', $pelanggan->id_pelanggan)->first();
                $notifikasi = DB::table('tbl_npemasangan')->first();
                if ($notifikasi && $notifikasi->status_notif == 'aktif') {
                    $paket = DB::table('tb_paket')->where('id_paket', $pelanggan->paket)->first();
                    $namaPaket = $paket ? $paket->nama_paket : '';

                    $username = $userAccount ? $userAccount->username : '';
                    $password = $userAccount ? $userAccount->password : '';
                    $no_telp = $pelanggan->no_telp;
                    $tgl_pemasangan = $pelanggan->tgl_pemasangan;

                    $pesan = $notifikasi->pesan_notif;
                    $pesan = str_replace('$nama', $order->nama, $pesan);
                    $pesan = str_replace('$alamat', $order->alamat_pemasangan, $pesan);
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
                            if ($param === 'nama') $templateParams[] = $orderPemasangan->nama_pelanggan ?? $orderPemasangan->nama ?? '';
                            elseif ($param === 'no_telp') $templateParams[] = $orderPemasangan->no_telp ?? '';
                            elseif ($param === 'jatuh_tempo') $templateParams[] = \Carbon\Carbon::parse($orderPemasangan->jatuh_tempo)->translatedFormat('d F Y');
                                elseif ($param === 'tagihan') $templateParams[] = '0';
                            elseif ($param === 'hari_ini') $templateParams[] = \Carbon\Carbon::now()->translatedFormat('d F Y');
                            else $templateParams[] = $param;
                        }
                    }
                        app(\App\Services\WhatsAppService::class)->sendTemplateMessage($no_telp, $pesan, $notifikasi->template_name ?? null, $templateParams, $notifikasi->template_language ?? 'id');
                    }
                }
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Fonnte API Error Order Confirmed: ' . $e->getMessage());
        }

        return redirect()->route('admin.order_pemasangan.index')->with('success', 'Pemasangan berhasil dikonfirmasi selesai dan aktif!');
    }

    public function showDokumentasi($filename)
    {
        $path = base_path('administrator/page/order/images/' . $filename);
        if (!file_exists($path)) {
            abort(404);
        }
        return response()->file($path);
    }

    public static function calculateDistance($coord1, $coord2)
    {
        if (empty($coord1) || empty($coord2)) return 999999;
        
        $c1 = array_map('trim', explode(',', $coord1));
        $c2 = array_map('trim', explode(',', $coord2));
        if (count($c1) < 2 || count($c2) < 2) return 999999;
        
        $lat1 = deg2rad((float)$c1[0]);
        $lon1 = deg2rad((float)$c1[1]);
        $lat2 = deg2rad((float)$c2[0]);
        $lon2 = deg2rad((float)$c2[1]);
        
        $dlat = $lat2 - $lat1;
        $dlon = $lon2 - $lon1;
        
        $a = sin($dlat / 2) * sin($dlat / 2) + cos($lat1) * cos($lat2) * sin($dlon / 2) * sin($dlon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $r = 6371000; // Earth radius in meters
        
        return $r * $c;
    }

    public function printReport(Request $request)
    {
        $user = Auth::user();
        if ($user->level !== 'admin' && $user->level !== 'noc') {
            abort(403, 'Akses ditolak.');
        }

        $id_teknisi = $request->id_teknisi;
        $id_sales = $request->id_sales;
        $status = $request->status;
        $tgl_mulai = $request->tgl_mulai;
        $tgl_selesai = $request->tgl_selesai;

        $query = OrderPemasangan::with(['sales', 'teknisi', 'paketDetail']);

        // Filter by technician
        if ($id_teknisi !== 'semua') {
            $query->where('id_teknisi', intval($id_teknisi));
        }

        // Filter by sales
        if ($id_sales && $id_sales !== 'semua') {
            $query->where('id_sales', intval($id_sales));
        }

        // Filter by status
        if ($status !== 'semua') {
            $query->where('status', $status);
        }

        // Filter by date range
        if (!empty($tgl_mulai)) {
            $query->whereDate('created_at', '>=', $tgl_mulai);
        }
        if (!empty($tgl_selesai)) {
            $query->whereDate('created_at', '<=', $tgl_selesai);
        }

        $orders = $query->orderBy('id', 'desc')->get();

        // Get technician name
        $teknisiName = 'Semua Teknisi';
        if ($id_teknisi !== 'semua') {
            if ($id_teknisi == 0) {
                $teknisiName = 'Semua Teknisi (Unassigned)';
            } else {
                $tek = User::find($id_teknisi);
                $teknisiName = $tek->nama_user ?? 'Teknisi Tidak Dikenal';
            }
        }

        // Get sales name
        $salesName = 'Semua Sales';
        if ($id_sales && $id_sales !== 'semua') {
            $salesUser = User::find($id_sales);
            $salesName = $salesUser->nama_user ?? 'Sales Tidak Dikenal';
        }

        $profile = DB::table('tb_profile')->where('id_profile', 1)->first();

        return view('admin.order_pemasangan.print', compact('orders', 'teknisiName', 'salesName', 'status', 'tgl_mulai', 'tgl_selesai', 'profile'));
    }

    public function reject(Request $request)
    {
        $request->validate([
            'id_order' => 'required|integer|exists:tbl_order_pemasangan,id',
            'alasan_ditolak' => 'required|string',
        ]);

        $order = OrderPemasangan::findOrFail($request->id_order);
        $order->update([
            'status' => 'rejected',
            'alasan_ditolak' => htmlspecialchars(strip_tags($request->alasan_ditolak)),
        ]);

        return redirect()->route('admin.order_pemasangan.index')->with('success', 'Order pemasangan berhasil ditolak!');
    }

    public function cancel(Request $request)
    {
        $request->validate([
            'id_order' => 'required|integer|exists:tbl_order_pemasangan,id',
            'alasan_batal' => 'required|string',
        ]);

        $order = OrderPemasangan::findOrFail($request->id_order);

        // Transaction DB to cancel installation and delete the created customer & Mikrotik secret if exists
        DB::transaction(function() use ($order, $request) {
            $order->update([
                'status' => 'cancelled',
                'alasan_batal' => htmlspecialchars(strip_tags($request->alasan_batal)),
            ]);

            // Try to find registered customer by NIK
            $pelanggan = DB::table('tb_pelanggan')->where('nik', $order->nik)->first();
            if ($pelanggan) {
                $id = $pelanggan->id_pelanggan;
                $user = DB::table('tb_user')->where('id_pelanggan', $id)->first();

                // Delete from Mikrotik if enabled
                $checkUser = DB::table('tbl_penggunamikrotik')->first();
                if ($checkUser && $checkUser->addppsecret == 'ya' && $user) {
                    $mikrotik = DB::table('tbl_mikrotik')->where('id_mikrotik', $pelanggan->id_mikrotik)->first();
                    if ($mikrotik) {
                        try {
                            require_once base_path('include/routeros_api.php');
                            $API = new \RouterosAPI();
                            if ($API->connect($mikrotik->ip, $mikrotik->username, $mikrotik->password)) {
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
                        } catch (\Exception $e) {
                            \Illuminate\Support\Facades\Log::error("Mikrotik disconnect on cancel error: " . $e->getMessage());
                        }
                    }
                }

                // Delete from DB tables
                DB::table('tb_user')->where('id_pelanggan', $id)->delete();
                DB::table('tb_pelanggan')->where('id_pelanggan', $id)->delete();
            }
        });

        return redirect()->route('admin.order_pemasangan.index')->with('success', 'Pemasangan berhasil dibatalkan dan data pelanggan terkait telah dibersihkan!');
    }

    public function pendingOrder(Request $request)
    {
        $request->validate([
            'id_order' => 'required|integer|exists:tbl_order_pemasangan,id',
            'alasan_pending' => 'required|string',
        ]);

        $order = OrderPemasangan::findOrFail($request->id_order);

        // Transaction DB to set status back to pending, clear other reasons, and delete the created customer & Mikrotik secret if exists
        DB::transaction(function() use ($order, $request) {
            $order->update([
                'status' => 'pending',
                'alasan_pending' => htmlspecialchars(strip_tags($request->alasan_pending)),
                'alasan_ditolak' => null,
                'alasan_batal' => null,
            ]);

            // Try to find registered customer by NIK
            $pelanggan = DB::table('tb_pelanggan')->where('nik', $order->nik)->first();
            if ($pelanggan) {
                $id = $pelanggan->id_pelanggan;
                $user = DB::table('tb_user')->where('id_pelanggan', $id)->first();

                // Delete from Mikrotik if enabled
                $checkUser = DB::table('tbl_penggunamikrotik')->first();
                if ($checkUser && $checkUser->addppsecret == 'ya' && $user) {
                    $mikrotik = DB::table('tbl_mikrotik')->where('id_mikrotik', $pelanggan->id_mikrotik)->first();
                    if ($mikrotik) {
                        try {
                            require_once base_path('include/routeros_api.php');
                            $API = new \RouterosAPI();
                            if ($API->connect($mikrotik->ip, $mikrotik->username, $mikrotik->password)) {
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
                        } catch (\Exception $e) {
                            \Illuminate\Support\Facades\Log::error("Mikrotik disconnect on pending error: " . $e->getMessage());
                        }
                    }
                }

                // Delete from DB tables
                DB::table('tb_user')->where('id_pelanggan', $id)->delete();
                DB::table('tb_pelanggan')->where('id_pelanggan', $id)->delete();
            }
        });

        return redirect()->route('admin.order_pemasangan.index')->with('success', 'Order pemasangan berhasil dipending (ditunda) dan data pelanggan terkait telah dibersihkan!');
    }
}
