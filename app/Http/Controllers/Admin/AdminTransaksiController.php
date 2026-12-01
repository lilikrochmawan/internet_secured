<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tagihan;
use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class AdminTransaksiController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search');
        $status = $request->get('status'); // 'lunas', 'belum_bayar'
        $selectedMonth = $request->get('bulan');
        $selectedYear = $request->get('tahun');
        $selectedPelangganId = $request->get('id_pelanggan');

        $allowedPelangganIds = Pelanggan::allowedForUser()->pluck('id_pelanggan')->toArray();

        $query = Tagihan::with(['pelanggan'])->whereIn('id_pelanggan', $allowedPelangganIds);

        if (!empty($selectedYear)) {
            if (!empty($selectedMonth)) {
                $bulantahun = $selectedMonth . $selectedYear;
                $query->where('bulan_tahun', $bulantahun);
            } else {
                $query->where('bulan_tahun', 'like', '%' . $selectedYear);
            }
        } else {
            $currentMonth = date('mY');

            $query->where(function ($q) use ($currentMonth) {
                // 1. All bills of this month (both paid and unpaid, manual or regular)
                $q->where('bulan_tahun', $currentMonth)
                // 2. Unpaid manual invoices of any other period
                ->orWhere(function ($sub) {
                    $sub->where('manual_invoice', 1)
                        ->where(function ($inner) {
                            $inner->whereNull('status_bayar')
                                  ->orWhereIn('status_bayar', [0, '0', 'belum', '']);
                        });
                });
            });
        }

        if (!empty($selectedPelangganId)) {
            $query->where('id_pelanggan', $selectedPelangganId);
        }

        if (!empty($search)) {
            $query->whereHas('pelanggan', function ($q) use ($search) {
                $q->where('nama_pelanggan', 'like', '%' . $search . '%')
                  ->orWhere('kode_pelanggan', 'like', '%' . $search . '%');
            });
        }

        if ($status === 'lunas') {
            $query->where('status_bayar', 1);
        } elseif ($status === 'belum_bayar') {
            $query->where(function ($q) {
                $q->whereNull('status_bayar')
                  ->orWhereIn('status_bayar', [0, '0', 'belum', '']);
            });
        }

        $tagihan = $query->orderByRaw('CASE WHEN status_bayar = 1 THEN 1 ELSE 0 END ASC')
            ->orderBy('id_tagihan', 'desc')
            ->get();
        $pelanggan = Pelanggan::with(['paketDetail'])
            ->whereIn('id_pelanggan', $allowedPelangganIds)
            ->orderBy('nama_pelanggan')
            ->get(['id_pelanggan', 'kode_pelanggan', 'nama_pelanggan', 'no_telp', 'paket']);

        // Preload ID pelanggan yang memiliki piutang (status_bayar = 2) dalam 1 query untuk mencegah N+1 di view
        $piutangPelangganIds = DB::table('tb_tagihan')
            ->whereIn('id_pelanggan', $allowedPelangganIds)
            ->where('status_bayar', 2)
            ->pluck('id_pelanggan')
            ->unique()
            ->flip()
            ->all();

        $totalCount = $tagihan->count();
        $totalAmount = $tagihan->sum('jml_bayar');

        $paidCount = $tagihan->where('status_bayar', 1)->count();
        $paidAmount = $tagihan->where('status_bayar', 1)->sum('jml_bayar');

        // Pemisahan Akuntansi Transaksi Pembayaran: Saldo vs Non-Saldo
        $paidViaSaldoAmount = $tagihan->where('status_bayar', 1)->sum(function($item) {
            return (int) ($item->bayar_saldo ?? ($item->metode_pembayaran === 'Saldo' ? $item->jml_bayar : 0));
        });

        $paidViaNonSaldoAmount = $tagihan->where('status_bayar', 1)->sum(function($item) {
            if (isset($item->bayar_non_saldo) && $item->bayar_non_saldo > 0) {
                return (int) $item->bayar_non_saldo;
            }
            $s = (int) ($item->bayar_saldo ?? ($item->metode_pembayaran === 'Saldo' ? $item->jml_bayar : 0));
            return max(0, (int)$item->jml_bayar - $s);
        });

        $paidViaSaldoCount = $tagihan->where('status_bayar', 1)->filter(function($item) {
            $s = (int) ($item->bayar_saldo ?? ($item->metode_pembayaran === 'Saldo' ? $item->jml_bayar : 0));
            return $s > 0;
        })->count();

        $paidViaNonSaldoCount = $tagihan->where('status_bayar', 1)->filter(function($item) {
            $s = (int) ($item->bayar_saldo ?? ($item->metode_pembayaran === 'Saldo' ? $item->jml_bayar : 0));
            $non = (int) ($item->bayar_non_saldo ?? max(0, $item->jml_bayar - $s));
            return $non > 0;
        })->count();

        $unpaidCount = $totalCount - $paidCount;
        $unpaidAmount = $totalAmount - $paidAmount;

        // Calculate Today's Income
        $todayStart = Carbon::today()->startOfDay()->format('Y-m-d H:i:s');
        $todayEnd = Carbon::today()->endOfDay()->format('Y-m-d H:i:s');
        
        $todayPaymentsQuery = Tagihan::whereIn('id_pelanggan', $allowedPelangganIds)
            ->where('status_bayar', 1)
            ->whereBetween('waktu_bayar', [$todayStart, $todayEnd]);

        if (!empty($selectedPelangganId)) {
            $todayPaymentsQuery->where('id_pelanggan', $selectedPelangganId);
        }

        if (!empty($search)) {
            $todayPaymentsQuery->whereHas('pelanggan', function ($q) use ($search) {
                $q->where('nama_pelanggan', 'like', '%' . $search . '%')
                  ->orWhere('kode_pelanggan', 'like', '%' . $search . '%');
            });
        }

        $todayPaidCount = $todayPaymentsQuery->count();
        $todayPaidAmount = $todayPaymentsQuery->sum('jml_bayar');

        // 1. Ambil status dari database sebagai fallback
        $blockedClientIdsDB = DB::table('tb_tagihan')
            ->where('blokir_status', 1)
            ->pluck('id_pelanggan')
            ->unique()
            ->toArray();

        // 2. Ambil status live dari Mikrotik (di-cache 60 detik agar tidak lemot saat 1000+ pelanggan)
        $cacheKey = 'transaksi_mikrotik_blocked_ids';
        if ($request->boolean('refresh_mikrotik')) {
            \Illuminate\Support\Facades\Cache::forget($cacheKey);
        }

        $mikrotikLiveResult = \Illuminate\Support\Facades\Cache::remember($cacheKey, 60, function () {
            $blockedUsernames = [];
            $blockedIps = [];
            $routerSuccess = false;

            try {
                require_once base_path('include/routeros_api.php');
                $miks = DB::table('tbl_mikrotik')->get();
                foreach ($miks as $m) {
                    $API = new \RouterosAPI();
                    $API->timeout = 1;
                    $API->attempts = 1;
                    $API->delay = 0;

                    if ($API->connect($m->ip, $m->username, $m->password)) {
                        $routerSuccess = true;

                        // Cek pelanggan PPPoE yang terisolir (ambil properti seperlunya saja)
                        $secrets = $API->comm('/ppp/secret/print', [
                            '.proplist' => 'name,profile,disabled',
                        ]);
                        if (is_array($secrets)) {
                            foreach ($secrets as $s) {
                                if (str_contains(strtolower($s['profile'] ?? ''), 'isolir') || ($s['disabled'] ?? 'false') === 'true') {
                                    $blockedUsernames[] = $s['name'];
                                }
                            }
                        }

                        // Cek pelanggan Statik yang terblokir di firewall
                        $addressList = $API->comm('/ip/firewall/address-list/print', [
                            '.proplist' => 'address,comment',
                        ]);
                        if (is_array($addressList)) {
                            foreach ($addressList as $list) {
                                $comment = strtolower($list['comment'] ?? '');
                                if (str_contains($comment, 'blokir')) {
                                    $blockedIps[] = $list['address'] ?? '';
                                }
                            }
                        }

                        $API->disconnect();
                    }
                }
            } catch (\Exception $e) {}

            if (!$routerSuccess) {
                return ['success' => false, 'ids' => []];
            }

            $blockedClientIdsFromMikrotik = empty($blockedUsernames) ? [] : DB::table('tb_user')
                ->whereIn('username', $blockedUsernames)
                ->pluck('id_pelanggan')
                ->toArray();

            $blockedClientIdsFromIp = empty($blockedIps) ? [] : DB::table('tb_pelanggan')
                ->whereIn('ip_address', $blockedIps)
                ->pluck('id_pelanggan')
                ->toArray();

            return [
                'success' => true,
                'ids' => array_values(array_unique(array_merge($blockedClientIdsFromMikrotik, $blockedClientIdsFromIp))),
            ];
        });

        if (!empty($mikrotikLiveResult['success'])) {
            $blockedClientIds = $mikrotikLiveResult['ids'];
        } else {
            // Fallback ke database jika mikrotik mati/offline
            \Illuminate\Support\Facades\Cache::forget($cacheKey);
            $blockedClientIds = $blockedClientIdsDB;
        }

        return view('admin.transaksi.index', compact(
            'tagihan', 'search', 'status', 'pelanggan', 'selectedMonth', 'selectedYear',
            'totalCount', 'totalAmount', 'paidCount', 'paidAmount', 'unpaidCount', 'unpaidAmount',
            'paidViaSaldoAmount', 'paidViaNonSaldoAmount', 'paidViaSaldoCount', 'paidViaNonSaldoCount',
            'todayPaidCount', 'todayPaidAmount', 'blockedClientIds', 'piutangPelangganIds'
        ));
    }

    public function pembayaranJson(Request $request)
    {
        $startDate = Carbon::now()->subMonth()->startOfMonth()->format('Y-m-d H:i:s');
        $endDate = Carbon::now()->endOfMonth()->format('Y-m-d H:i:s');
        $search = $request->get('search');

        $allowedPelangganIds = Pelanggan::allowedForUser()->pluck('id_pelanggan');

        $query = Tagihan::with(['pelanggan', 'penerima'])
            ->whereIn('id_pelanggan', $allowedPelangganIds)
            ->where('status_bayar', 1)
            ->whereBetween('waktu_bayar', [$startDate, $endDate]);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('pelanggan', function ($sub) use ($search) {
                    $sub->where('nama_pelanggan', 'like', '%' . $search . '%')
                        ->orWhere('kode_pelanggan', 'like', '%' . $search . '%');
                })
                ->orWhereHas('penerima', function ($sub) use ($search) {
                    $sub->where('nama_user', 'like', '%' . $search . '%');
                });
            });
        }

        $transactions = $query->orderBy('waktu_bayar', 'desc')
            ->paginate(10);

        return response()->json($transactions);
    }

    public function setPiutang(Request $request)
    {
        $request->validate([
            'id_tagihan' => 'required|integer',
        ]);

        $tagihan = Tagihan::findOrFail($request->id_tagihan);
        
        if ($tagihan->status_bayar == 1) {
            return back()->with('error', 'Tagihan sudah lunas, tidak dapat diubah menjadi piutang.');
        }

        $tagihan->update([
            'status_bayar' => 2, // 2 = Piutang
        ]);

        $pelanggan = \App\Models\Pelanggan::find($tagihan->id_pelanggan);
        \Illuminate\Support\Facades\Log::info("Staff [" . auth()->user()->nama_user . "] (level: " . auth()->user()->level . ") MENCATAT PIUTANG untuk tagihan pelanggan [" . ($pelanggan->nama_pelanggan ?? 'Unknown') . "] (kode: " . ($pelanggan->kode_pelanggan ?? '-') . ") sebesar Rp " . number_format($tagihan->jml_bayar ?? 0, 0, ',', '.') . " untuk periode [" . $tagihan->bulan_tahun . "].");

        return back()->with('success', 'Tagihan berhasil dicatat sebagai Piutang.');
    }

    public function bayar(Request $request)
    {
        $request->validate([
            'id_tagihan' => 'required|integer',
        ]);

        $tagihan = Tagihan::findOrFail($request->id_tagihan);
        
        if ($tagihan->status_bayar == 1) {
            return redirect()->route('admin.transaksi.index')->with('info', 'Tagihan sudah lunas.');
        }

        $pelanggan = Pelanggan::find($tagihan->id_pelanggan);
        $metodePembayaran = $request->input('metode_pembayaran', 'Tunai');

        $isPaySaldo = ($metodePembayaran === 'Saldo');
        if ($isPaySaldo) {
            $customerSaldo = (int) ($pelanggan->saldo ?? 0);
            if ($customerSaldo < (int) $tagihan->jml_bayar) {
                return back()->with('error', 'Saldo pelanggan tidak mencukupi (Saldo: Rp ' . number_format($customerSaldo, 0, ',', '.') . ', Tagihan: Rp ' . number_format($tagihan->jml_bayar, 0, ',', '.') . '). Silakan gunakan pembayaran tunai atau top up saldo terlebih dahulu.');
            }

            // Potong saldo pelanggan
            $saldoAwal = $customerSaldo;
            $saldoAkhir = $saldoAwal - (int) $tagihan->jml_bayar;
            $pelanggan->update(['saldo' => $saldoAkhir]);

            \App\Models\SaldoMutasi::create([
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'user_id' => Auth::id(),
                'tipe' => 'keluar',
                'jumlah' => $tagihan->jml_bayar,
                'saldo_awal' => $saldoAwal,
                'saldo_akhir' => $saldoAkhir,
                'kategori' => 'bayar_tagihan',
                'keterangan' => 'Pembayaran Tagihan oleh Admin/Kasir menggunakan Saldo Pelanggan',
                'reference_id' => 'ADMIN-SALDO-' . $tagihan->id_tagihan . '-' . time(),
            ]);

            $tagihan->update([
                'status_bayar' => 1,
                'waktu_bayar' => Carbon::now()->format('Y-m-d H:i:s'),
                'user_id' => Auth::id(),
                'terbayar' => $tagihan->jml_bayar,
                'bayar_saldo' => $tagihan->jml_bayar,
                'bayar_non_saldo' => 0,
                'metode_pembayaran' => 'Saldo',
                'blokir_status' => null,
            ]);
        } else {
            $tagihan->update([
                'status_bayar' => 1,
                'waktu_bayar' => Carbon::now()->format('Y-m-d H:i:s'),
                'user_id' => Auth::id(),
                'terbayar' => $tagihan->jml_bayar,
                'bayar_saldo' => 0,
                'bayar_non_saldo' => $tagihan->jml_bayar,
                'metode_pembayaran' => $metodePembayaran,
                'blokir_status' => null,
            ]);
        }

        if ($pelanggan) {
            $tanggal_sekarang = date('Y-m-d');
            $jatuh_tempo = $pelanggan->jatuh_tempo;

            // Ambil pengaturan jatuh tempo global
            $settings = DB::table('tb_profile')->first();
            $tipe = $settings->tipe_jatuh_tempo ?? 'tanggal_tetap';
            $default_hari = $settings->hari_jatuh_tempo ?? 10;
            $adjust_late = $settings->adjust_due_date_late ?? 0;

            $due_day = $default_hari;
            if ($pelanggan->jatuh_tempo) {
                $due_day = (int) date('d', strtotime($pelanggan->jatuh_tempo));
            } elseif ($tipe === 'tanggal_pasang' && !empty($pelanggan->tgl_pemasangan)) {
                $due_day = (int) date('d', strtotime($pelanggan->tgl_pemasangan));
            }

            $is_late = false;
            if ($jatuh_tempo && $tanggal_sekarang > date('Y-m-d', strtotime($jatuh_tempo))) {
                $is_late = true;
            }

            if ($is_late && $adjust_late == 1) {
                // Bergeser ke tanggal pembayaran terakhir (hari ini)
                $due_day = (int) date('d', strtotime($tanggal_sekarang));
            }

            if ($jatuh_tempo && $tanggal_sekarang < date('Y-m-d', strtotime($jatuh_tempo))) {
                $jatuh_tempo_obj = new \DateTime($jatuh_tempo);
            } else {
                $jatuh_tempo_obj = new \DateTime($tanggal_sekarang);
            }
            $jatuh_tempo_obj->modify('+1 Month');
            $next_year = (int)$jatuh_tempo_obj->format('Y');
            $next_month = (int)$jatuh_tempo_obj->format('m');

            // Cari jumlah hari maksimum di bulan target
            $days_in_month = (int) date('t', strtotime($next_year . '-' . sprintf('%02d', $next_month) . '-01'));
            if ($due_day > $days_in_month) {
                $due_day = $days_in_month;
            }

            $tgl_jatuh_tempo = sprintf('%04d-%02d-%02d 23:59:00', $next_year, $next_month, $due_day);

            // Update jatuh tempo pelanggan
            $pelanggan->update([
                'jatuh_tempo' => $tgl_jatuh_tempo
            ]);

            // Otomatis unblock Mikrotik jika tagihan bulan berjalan sudah lunas, atau belum jatuh tempo
            $currentPeriod = now()->format('mY');
            $currentBill = DB::table('tb_tagihan')
                ->where('id_pelanggan', $pelanggan->id_pelanggan)
                ->where('bulan_tahun', $currentPeriod)
                ->first();

            $unblock = true;
            if ($currentBill && $currentBill->status_bayar != 1) {
                if (\Carbon\Carbon::parse($currentBill->jatuh_tempo)->isPast()) {
                    $unblock = false;
                }
            }

            if ($unblock) {
                try {
                    $user = User::where('id_pelanggan', $pelanggan->id_pelanggan)->first();
                    $checkUser = DB::table('tbl_penggunamikrotik')->first();
                    $id_mikrotik = $pelanggan->id_mikrotik ?: 1;
                    $mikrotik = DB::table('tbl_mikrotik')->where('id_mikrotik', $id_mikrotik)->first();

                    $ip_address = ($checkUser && ($checkUser->status == 'ya' || $checkUser->ippelanggan == 'dynamic'))
                        ? ($user ? $user->username : null)
                        : $pelanggan->ip_address;

                    if ($mikrotik && $ip_address) {
                        require_once base_path('include/routeros_api.php');
                        $API = new \RouterosAPI();
                        $API->timeout = 2;
                        $API->attempts = 1;
                        $API->delay = 1;

                        if ($API->connect($mikrotik->ip, $mikrotik->username, $mikrotik->password)) {
                            if ($checkUser && $checkUser->ippelanggan == 'statik') {
                                $commentToSearch = "Blokir Bulanan " . $ip_address;
                                $API->write('/ip/firewall/address-list/print', false);
                                $API->write('?comment=' . $commentToSearch);
                                $ips = $API->read();

                                if (!empty($ips)) {
                                    foreach ($ips as $ip_data) {
                                        $API->write('/ip/firewall/address-list/remove', false);
                                        $API->write('=.id=' . $ip_data['.id']);
                                        $API->read();
                                    }
                                }
                            } else {
                                if ($user) {
                                    $paket = DB::table('tb_paket')->where('id_paket', $pelanggan->paket)->first();
                                    $profile = $paket ? $paket->id_pmikrotik : 'default';

                                    $secrets = $API->comm('/ppp/secret/print', [
                                        '?name' => $ip_address,
                                    ]);

                                    $isCurrentlyBlocked = false;
                                    if (!empty($secrets)) {
                                        $secret = $secrets[0];
                                        $currentProfile = $secret['profile'] ?? '';
                                        $isDisabled = ($secret['disabled'] ?? 'false') === 'true';
                                        if ($currentProfile === 'pppoe-isolir' || $isDisabled) {
                                            $isCurrentlyBlocked = true;
                                        }
                                    }

                                    if ($isCurrentlyBlocked) {
                                        $API->comm('/ppp/secret/set', [
                                            'numbers' => $ip_address,
                                            'profile' => $profile
                                        ]);
                                        $API->comm('/ppp/secret/enable', ['numbers' => $ip_address]);

                                        // Putuskan koneksi aktif agar langsung dial ulang dengan profile baru
                                        $activeConnections = $API->comm('/ppp/active/print', [
                                            '?name' => $ip_address,
                                        ]);
                                        foreach ($activeConnections as $conn) {
                                            $API->comm('/ppp/active/remove', [
                                                '.id' => $conn['.id'],
                                            ]);
                                        }
                                    }
                                }
                            }
                            $API->disconnect();
                            DB::table('tb_tagihan')->where('id_pelanggan', $pelanggan->id_pelanggan)->update(['blokir_status' => null]);
                        }
                    }
                } catch (\Exception $e) {
                    \Log::error('Manual Payment Mikrotik Unblock Error: ' . $e->getMessage());
                }
            }
            
            // Catat di tb_kas jika belum ada
            $existsInKas = DB::table('tb_kas')->where('id_tagihan', $tagihan->id_tagihan)->exists();
            if (!$existsInKas) {
                $paket = DB::table('tb_paket')->where('id_paket', $pelanggan->paket)->first();
                $nama_paket = $paket ? $paket->nama_paket : '';
                if ($isPaySaldo) {
                    $ket = "[SALDO] Pembayaran Internet AN. " . $pelanggan->nama_pelanggan . ", Paket " . $nama_paket;
                    DB::table('tb_kas')->insert([
                        'tgl_kas' => date('Y-m-d'),
                        'keterangan' => $ket,
                        'penerimaan' => $tagihan->jml_bayar,
                        'bayar_saldo' => $tagihan->jml_bayar,
                        'is_saldo' => 1,
                        'jenis_kas' => 'saldo',
                        'id_tagihan' => $tagihan->id_tagihan,
                        'status' => 1
                    ]);
                } else {
                    $ket = "Pembayaran Internet AN. " . $pelanggan->nama_pelanggan . ", Paket " . $nama_paket;
                    DB::table('tb_kas')->insert([
                        'tgl_kas' => date('Y-m-d'),
                        'keterangan' => $ket,
                        'penerimaan' => $tagihan->jml_bayar,
                        'bayar_saldo' => 0,
                        'is_saldo' => 0,
                        'jenis_kas' => 'tagihan',
                        'id_tagihan' => $tagihan->id_tagihan,
                        'status' => 1
                    ]);
                }
                \App\Models\Tagihan::allocateMitraCommission($tagihan->id_tagihan);
            }

            // Kirim Notifikasi WhatsApp Pembayaran Sukses
            try {
                $row_token = DB::table('tbl_token')->where('id_token', 1)->where('status', 'aktif')->first();
                $bayar = DB::table('tbl_notifbayar')->first();

                if ($row_token && !empty($row_token->token) && $bayar && !empty($bayar->pesan_bayar) && !empty($pelanggan->no_telp)) {
                    $sekarangs = date('d F Y H:i:s');
                    $pesanBayar = $bayar->pesan_bayar;
                    $pesanBayar = str_replace('$nama', $pelanggan->nama_pelanggan, $pesanBayar);
                    $pesanBayar = str_replace('$tagihan', number_format($tagihan->jml_bayar ??  0, 0, ',', '.'), $pesanBayar);
                    $pesanBayar = str_replace('$harinin', $sekarangs, $pesanBayar);
                    $pesanBayar = str_replace('$no_telp', $pelanggan->no_telp, $pesanBayar);

                    $templateParams = [];
                    if (!empty($bayar->template_params)) {
                        $paramsList = explode(',', $bayar->template_params);
                        foreach ($paramsList as $param) {
                            $param = trim($param);
                            if ($param === 'nama') $templateParams[] = $pelanggan->nama_pelanggan ?? $pelanggan->nama ?? '';
                            elseif ($param === 'no_telp') $templateParams[] = $pelanggan->no_telp ?? '';
                            elseif ($param === 'jatuh_tempo') $templateParams[] = \Carbon\Carbon::parse($tagihan->jatuh_tempo ?? $pelanggan->jatuh_tempo)->translatedFormat('d F Y');
                                elseif ($param === 'tagihan') $templateParams[] = number_format($tagihan->jml_bayar ?? 0, 0, ',', '.');
                            elseif ($param === 'hari_ini') $templateParams[] = \Carbon\Carbon::now()->translatedFormat('d F Y');
                            else $templateParams[] = $param;
                        }
                    }
                    app(\App\Services\WhatsAppService::class)->sendTemplateMessage($pelanggan->no_telp, $pesanBayar, $bayar->template_name ?? null, $templateParams, $bayar->template_language ?? 'id');
                }
            } catch (\Exception $e) {
                \Log::error('Manual Payment WhatsApp Notification Error: ' . $e->getMessage());
            }
        }

        \Illuminate\Support\Facades\Cache::forget('transaksi_mikrotik_blocked_ids');
        \Illuminate\Support\Facades\Log::info("Staff [" . auth()->user()->nama_user . "] (level: " . auth()->user()->level . ") MENCATAT PEMBAYARAN tagihan pelanggan [" . ($pelanggan->nama_pelanggan ?? 'Unknown') . "] (kode: " . ($pelanggan->kode_pelanggan ?? '-') . ") sebesar Rp " . number_format($tagihan->jml_bayar ?? 0, 0, ',', '.') . " untuk periode [" . $tagihan->bulan_tahun . "].");

        return back()->with('success', 'Pembayaran tagihan berhasil dicatat!');
    }

    public function batal(Request $request)
    {
        $request->validate([
            'id_tagihan' => 'required|integer',
        ]);

        $tagihan = Tagihan::findOrFail($request->id_tagihan);
        
        if ($tagihan->status_bayar != 1) {
            return redirect()->route('admin.transaksi.index')->with('info', 'Tagihan belum lunas.');
        }

        $pelanggan = Pelanggan::find($tagihan->id_pelanggan);

        if (($tagihan->bayar_saldo ?? 0) > 0 && $pelanggan) {
            $saldoAwal = (int) ($pelanggan->saldo ?? 0);
            $refundAmount = (int) $tagihan->bayar_saldo;
            $saldoAkhir = $saldoAwal + $refundAmount;
            $pelanggan->update(['saldo' => $saldoAkhir]);

            \App\Models\SaldoMutasi::create([
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'user_id' => Auth::id(),
                'tipe' => 'masuk',
                'jumlah' => $refundAmount,
                'saldo_awal' => $saldoAwal,
                'saldo_akhir' => $saldoAkhir,
                'kategori' => 'refund',
                'keterangan' => 'Pengembalian saldo atas pembatalan invoice ID: ' . $tagihan->id_tagihan,
                'reference_id' => 'REFUND-' . $tagihan->id_tagihan . '-' . time(),
            ]);
        }

        // Batalkan pembayaran
        $tagihan->update([
            'status_bayar' => null,
            'waktu_bayar' => null,
            'user_id' => null,
            'terbayar' => null,
            'bayar_saldo' => 0,
            'bayar_non_saldo' => 0,
            'metode_pembayaran' => null,
        ]);

        if ($pelanggan && $pelanggan->jatuh_tempo) {
            $jatuh_tempo_obj = new \DateTime($pelanggan->jatuh_tempo);
            $jatuh_tempo_obj->modify('-1 Month');
            $prev_year = (int)$jatuh_tempo_obj->format('Y');
            $prev_month = (int)$jatuh_tempo_obj->format('m');

            // Ambil pengaturan jatuh tempo global
            $settings = DB::table('tb_profile')->first();
            $tipe = $settings->tipe_jatuh_tempo ?? 'tanggal_tetap';
            $default_hari = $settings->hari_jatuh_tempo ?? 10;

            $due_day = $default_hari;
            if ($pelanggan->jatuh_tempo) {
                $due_day = (int) date('d', strtotime($pelanggan->jatuh_tempo));
            } elseif ($tipe === 'tanggal_pasang' && !empty($pelanggan->tgl_pemasangan)) {
                $due_day = (int) date('d', strtotime($pelanggan->tgl_pemasangan));
            }

            // Cari jumlah hari maksimum di bulan target
            $days_in_month = (int) date('t', strtotime($prev_year . '-' . sprintf('%02d', $prev_month) . '-01'));
            if ($due_day > $days_in_month) {
                $due_day = $days_in_month;
            }

            $tgl_jatuh_tempo = sprintf('%04d-%02d-%02d 23:59:00', $prev_year, $prev_month, $due_day);

            // Update jatuh tempo pelanggan
            $pelanggan->update([
                'jatuh_tempo' => $tgl_jatuh_tempo
            ]);
        }

        // Hapus dari tb_kas
        DB::table('tb_kas')->where('id_tagihan', $tagihan->id_tagihan)->delete();

        \Illuminate\Support\Facades\Log::info("Staff [" . auth()->user()->nama_user . "] (level: " . auth()->user()->level . ") MEMBATALKAN PEMBAYARAN tagihan pelanggan [" . ($pelanggan->nama_pelanggan ?? 'Unknown') . "] (kode: " . ($pelanggan->kode_pelanggan ?? '-') . ") sebesar Rp " . number_format($tagihan->jml_bayar ?? 0, 0, ',', '.') . " untuk periode [" . $tagihan->bulan_tahun . "].");

        return redirect()->route('admin.transaksi.index')->with('success', 'Pembayaran tagihan berhasil dibatalkan!');
    }

    public function blokir(Request $request)
    {
        $request->validate([
            'id_tagihan' => 'required|integer',
        ]);

        $tagihan = Tagihan::findOrFail($request->id_tagihan);
        $pelanggan = Pelanggan::find($tagihan->id_pelanggan);
        if (!$pelanggan) {
            return back()->withErrors(['error' => 'Data pelanggan tidak ditemukan.']);
        }

        $user = User::where('id_pelanggan', $pelanggan->id_pelanggan)->first();

        $checkUser = DB::table('tbl_penggunamikrotik')->first();
        $id_mikrotik = $pelanggan->id_mikrotik ?: 1;

        $mikrotik = DB::table('tbl_mikrotik')->where('id_mikrotik', $id_mikrotik)->first();
        if (!$mikrotik) {
            return back()->withErrors(['error' => 'Koneksi router Mikrotik tidak ditemukan.']);
        }

        require_once base_path('include/routeros_api.php');
        $API = new \RouterosAPI();
        $API->timeout = 2;
        $API->attempts = 1;
        $API->delay = 1;

        if ($API->connect($mikrotik->ip, $mikrotik->username, $mikrotik->password)) {
            if ($checkUser && $checkUser->ippelanggan == 'statik') {
                // Blokir Statik: Tambah IP ke Address-List
                $API->comm("/ip/firewall/address-list/add", [
                    "list"     => "blocked_clients",
                    "address"  => $pelanggan->ip_address,
                    "comment"  => "Blokir Bulanan " . $pelanggan->ip_address
                ]);
            } else {
                // Blokir PPPOE: Disable Secret & Disconnect Active Connection
                if ($user) {
                    $API->comm("/ppp/secret/set", [
                        "numbers" => $user->username,
                        "profile" => "pppoe-isolir",
                    ]);
                    $API->comm("/ppp/secret/enable", [
                        "numbers" => $user->username,
                    ]);

                    // Cari koneksi pppoe aktif
                    $activeConnections = $API->comm("/ppp/active/print", [
                        "?name" => $user->username,
                    ]);

                    foreach ($activeConnections as $conn) {
                        $API->comm("/ppp/active/remove", [
                            ".id" => $conn['.id'],
                        ]);
                    }
                }
            }
            $API->disconnect();
            
            // Simpan status blokir di database
            $tagihan->update(['blokir_status' => 1]);

            // Kirim notifikasi WhatsApp jika fitur aktif dan token tersedia
            $waMessage = '';
            $blokirSetting = DB::table('tbl_blokir')->first();
            $tokenInfo = DB::table('tbl_token')->where('id_token', 1)->where('status', 'aktif')->first();

            if ($blokirSetting && $blokirSetting->status_blokir === 'aktif' && $tokenInfo && !empty($tokenInfo->token) && !empty($pelanggan->no_telp)) {
                $pesan = $blokirSetting->pesan_blokir;
                $pesan = str_replace('$nama', $pelanggan->nama_pelanggan, $pesan);
                $pesan = str_replace('$tagihan', number_format($tagihan->jml_bayar ??  0, 0, ',', '.'), $pesan);

                $templateParams = [];
                    if (!empty($blokirSetting->template_params)) {
                        $paramsList = explode(',', $blokirSetting->template_params);
                        foreach ($paramsList as $param) {
                            $param = trim($param);
                            if ($param === 'nama') $templateParams[] = $pelanggan->nama_pelanggan ?? $pelanggan->nama ?? '';
                            elseif ($param === 'no_telp') $templateParams[] = $pelanggan->no_telp ?? '';
                            elseif ($param === 'jatuh_tempo') $templateParams[] = \Carbon\Carbon::parse($tagihan->jatuh_tempo ?? $pelanggan->jatuh_tempo)->translatedFormat('d F Y');
                                elseif ($param === 'tagihan') $templateParams[] = number_format($tagihan->jml_bayar ?? 0, 0, ',', '.');
                            elseif ($param === 'hari_ini') $templateParams[] = \Carbon\Carbon::now()->translatedFormat('d F Y');
                            else $templateParams[] = $param;
                        }
                    }
                $isSent = app(\App\Services\WhatsAppService::class)->sendTemplateMessage($pelanggan->no_telp, $pesan, $blokirSetting->template_name ?? null, $templateParams, $blokirSetting->template_language ?? 'id');
                if ($isSent) {
                    $waMessage = ' & Notifikasi WhatsApp terkirim!';
                } else {
                    $waMessage = ' tetapi Gagal mengirim WA: Periksa log sistem.';
                }
            }
            
            \Illuminate\Support\Facades\Cache::forget('transaksi_mikrotik_blocked_ids');
            \Illuminate\Support\Facades\Log::info("Staff [" . auth()->user()->nama_user . "] (level: " . auth()->user()->level . ") MEMBLOKIR internet pelanggan [" . $pelanggan->nama_pelanggan . "] (kode: " . $pelanggan->kode_pelanggan . ") karena tagihan belum dibayar.");

            return redirect()->route('admin.transaksi.index')->with('success', 'Pelanggan berhasil diblokir di Mikrotik!' . $waMessage);
        }

        return back()->withErrors(['error' => 'Gagal terhubung ke Router Mikrotik. Harap periksa jaringan router Anda.']);
    }

    public function unblokir(Request $request)
    {
        $request->validate([
            'id_tagihan' => 'required|integer',
        ]);

        $tagihan = Tagihan::findOrFail($request->id_tagihan);
        $pelanggan = Pelanggan::find($tagihan->id_pelanggan);
        if (!$pelanggan) {
            return back()->withErrors(['error' => 'Data pelanggan tidak ditemukan.']);
        }

        $user = User::where('id_pelanggan', $pelanggan->id_pelanggan)->first();

        $checkUser = DB::table('tbl_penggunamikrotik')->first();
        $id_mikrotik = $pelanggan->id_mikrotik ?: 1;

        $mikrotik = DB::table('tbl_mikrotik')->where('id_mikrotik', $id_mikrotik)->first();
        if (!$mikrotik) {
            return back()->withErrors(['error' => 'Koneksi router Mikrotik tidak ditemukan.']);
        }

        require_once base_path('include/routeros_api.php');
        $API = new \RouterosAPI();
        $API->timeout = 2;
        $API->attempts = 1;
        $API->delay = 1;

        if ($API->connect($mikrotik->ip, $mikrotik->username, $mikrotik->password)) {
            if ($checkUser && $checkUser->ippelanggan == 'statik') {
                // Buka Blokir Statik: Hapus IP dari firewall Address-List
                $commentToSearch = "Blokir Bulanan " . $pelanggan->ip_address;
                $API->write('/ip/firewall/address-list/print', false);
                $API->write('?comment=' . $commentToSearch);
                $ips = $API->read();

                if (!empty($ips)) {
                    foreach ($ips as $ip_data) {
                        $API->write('/ip/firewall/address-list/remove', false);
                        $API->write('=.id=' . $ip_data['.id']);
                        $API->read();
                    }
                }
            } else {
                // Buka Blokir PPPOE: Restore Profile & Enable Secret
                if ($user) {
                    $paket = DB::table('tb_paket')->where('id_paket', $pelanggan->paket)->first();
                    $profile = $paket ? $paket->id_pmikrotik : 'default';

                    $secrets = $API->comm('/ppp/secret/print', [
                        '?name' => $user->username,
                    ]);

                    $isCurrentlyBlocked = false;
                    if (!empty($secrets)) {
                        $secret = $secrets[0];
                        $currentProfile = $secret['profile'] ?? '';
                        $isDisabled = ($secret['disabled'] ?? 'false') === 'true';
                        if ($currentProfile === 'pppoe-isolir' || $isDisabled) {
                            $isCurrentlyBlocked = true;
                        }
                    }

                    if ($isCurrentlyBlocked) {
                        $API->comm("/ppp/secret/set", [
                            "numbers" => $user->username,
                            "profile" => $profile,
                        ]);
                        $API->comm("/ppp/secret/enable", [
                            "numbers" => $user->username,
                        ]);

                        // Putuskan koneksi aktif agar langsung dial ulang dengan profile baru
                        $activeConnections = $API->comm("/ppp/active/print", [
                            "?name" => $user->username,
                        ]);
                        foreach ($activeConnections as $conn) {
                            $API->comm("/ppp/active/remove", [
                                ".id" => $conn['.id'],
                            ]);
                        }
                    }
                }
            }
            $API->disconnect();
            
            // Update status blokir di database untuk semua tagihan pelanggan ini
            DB::table('tb_tagihan')->where('id_pelanggan', $pelanggan->id_pelanggan)->update(['blokir_status' => null]);

            \Illuminate\Support\Facades\Cache::forget('transaksi_mikrotik_blocked_ids');
            \Illuminate\Support\Facades\Log::info("Staff [" . auth()->user()->nama_user . "] (level: " . auth()->user()->level . ") MEMBUKA BLOKIR internet pelanggan [" . $pelanggan->nama_pelanggan . "] (kode: " . $pelanggan->kode_pelanggan . ").");

            return redirect()->route('admin.transaksi.index')->with('success', 'Blokir pelanggan berhasil dibuka di Mikrotik!');
        }

        return back()->withErrors(['error' => 'Gagal terhubung ke Router Mikrotik. Harap periksa jaringan router Anda.']);
    }

    public function sendNotif(Request $request)
    {
        $request->validate([
            'id_tagihan' => 'required|integer',
        ]);

        $tagihan = Tagihan::findOrFail($request->id_tagihan);
        $pelanggan = Pelanggan::find($tagihan->id_pelanggan);
        if (!$pelanggan) {
            return back()->withErrors(['error' => 'Data pelanggan tidak ditemukan.']);
        }

        $notifSetting = DB::table('tbl_notif')->first();
        if (!$notifSetting || $notifSetting->status_notifikasi !== 'aktif') {
            return back()->withErrors(['error' => 'Fitur notifikasi WhatsApp belum diaktifkan di pengaturan.']);
        }

        $tokenInfo = DB::table('tbl_token')->where('id_token', 1)->where('status', 'aktif')->first();
        if (!$tokenInfo || empty($tokenInfo->token)) {
            return back()->withErrors(['error' => 'Token WhatsApp Fonnte belum dikonfigurasi.']);
        }

        // Siapkan pesan notifikasi
        $pesan = $notifSetting->pesan_notifikasi;
        $pesan = str_replace('$nama', $pelanggan->nama_pelanggan, $pesan);
        $pesan = str_replace('$no_telp', $pelanggan->no_telp, $pesan);
        $pesan = str_replace('$jatuh_tempo', \Carbon\Carbon::parse($tagihan->jatuh_tempo ?? $tx->jatuh_tempo ?? $pelanggan->jatuh_tempo)->translatedFormat('d F Y'), $pesan);
        $pesan = str_replace('$tagihan', number_format($tagihan->jml_bayar ??  0, 0, ',', '.'), $pesan);
        $pesan = str_replace('$hari_ini', \Carbon\Carbon::now()->translatedFormat('d F Y'), $pesan);

        // Menyiapkan Parameter Template WABA
        $templateParams = [];
        if (!empty($notifSetting->template_name) && !empty($notifSetting->template_params)) {
            $paramsList = explode(',', $notifSetting->template_params);
            foreach ($paramsList as $param) {
                $param = trim($param);
                if ($param === 'nama') $templateParams[] = $pelanggan->nama_pelanggan;
                elseif ($param === 'no_telp') $templateParams[] = $pelanggan->no_telp;
                elseif ($param === 'jatuh_tempo') $templateParams[] = \Carbon\Carbon::parse($tagihan->jatuh_tempo ?? $pelanggan->jatuh_tempo)->translatedFormat('d F Y');
                elseif ($param === 'tagihan') $templateParams[] = number_format($tagihan->jml_bayar ?? 0, 0, ',', '.');
                elseif ($param === 'hari_ini') $templateParams[] = \Carbon\Carbon::now()->translatedFormat('d F Y');
                else $templateParams[] = $param; 
            }
        }

        // Kirim via WhatsApp Service
        $isSent = app(\App\Services\WhatsAppService::class)->sendTemplateMessage($pelanggan->no_telp, $pesan, $notifSetting->template_name ?? null, $templateParams, $notifSetting->template_language ?? 'id');

        if ($isSent) {
            $tagihan->update(['terkirim' => 'terkirim']);
            return redirect()->route('admin.transaksi.index')->with('success', 'Notifikasi penagihan WhatsApp berhasil dikirim ke ' . $pelanggan->nama_pelanggan . '!');
        }

        return back()->withErrors(['error' => 'Gagal mengirim pesan WhatsApp. Silakan periksa log sistem.']);
    }

    public function showGenerate(Request $request)
    {
        $bulan = $request->get('bulan', date('m'));
        $tahun = $request->get('tahun', date('Y'));
        $bulantahun = $bulan . $tahun;

        // Cek apakah PPN aktif dan dibebankan ke pelanggan
        $settings = DB::table('tb_profile')->first();
        $ppn_aktif = (($settings->tax_ppn_status ?? 'tidak') === 'aktif') && (($settings->tax_ppn_charged ?? 'ya') === 'ya');
        $global_ppn_rate = (double)($settings->tax_ppn_rate ?? 11.00) / 100;

        // Cari pelanggan yang belum memiliki tagihan pada bulan & tahun tersebut
        $pelanggan = Pelanggan::with('paketDetail')
            ->allowedForUser()
            ->whereNotExists(function ($query) use ($bulantahun) {
                $query->select(DB::raw(1))
                    ->from('tb_tagihan')
                    ->whereColumn('tb_tagihan.id_pelanggan', 'tb_pelanggan.id_pelanggan')
                    ->where('tb_tagihan.bulan_tahun', $bulantahun);
            })
            ->get();

        return view('admin.transaksi.generate', compact('pelanggan', 'bulan', 'tahun', 'bulantahun', 'ppn_aktif', 'global_ppn_rate'));
    }

    public function generate(Request $request)
    {
        $request->validate([
            'id_pelanggan' => 'required|array',
            'bulan2' => 'required|array',
            'harga' => 'required|array',
        ]);

        $id_pelanggan = $request->id_pelanggan;
        $bulan2 = $request->bulan2;
        $harga = $request->harga;
        $count = count($harga);
        $generated = 0;

        // Ambil pengaturan jatuh tempo global
        $settings = DB::table('tb_profile')->first();
        $tipe = $settings->tipe_jatuh_tempo ?? 'tanggal_tetap';
        $default_hari = $settings->hari_jatuh_tempo ?? 10;
        $sistem = $settings->sistem_billing ?? 'prabayar';

        for ($i = 0; $i < $count; $i++) {
            $harga_oke = str_replace('.', '', $harga[$i]);
            
            // Check if exists
            $check = DB::table('tb_tagihan')
                ->where('id_pelanggan', $id_pelanggan[$i])
                ->where('bulan_tahun', $bulan2[$i])
                ->first();

            if (!$check) {
                $pelanggan_data = DB::table('tb_pelanggan')->where('id_pelanggan', $id_pelanggan[$i])->first();
                $target_year = substr($bulan2[$i], 2, 4);
                $target_month = substr($bulan2[$i], 0, 2);

                // Buat Carbon instance untuk bulan/tahun tagihan dasar
                $target_date = \Carbon\Carbon::create((int)$target_year, (int)$target_month, 1);
                
                // Jika pascabayar, jatuh tempo adalah di bulan selanjutnya (+1 bulan)
                if ($sistem === 'pascabayar') {
                    $target_date->addMonth();
                }

                $due_year = $target_date->year;
                $due_month = $target_date->month;

                $due_day = $default_hari;
                if ($pelanggan_data && !empty($pelanggan_data->jatuh_tempo)) {
                    $due_day = (int) date('d', strtotime($pelanggan_data->jatuh_tempo));
                } elseif ($tipe === 'tanggal_pasang' && $pelanggan_data && !empty($pelanggan_data->tgl_pemasangan)) {
                    $due_day = (int) date('d', strtotime($pelanggan_data->tgl_pemasangan));
                }

                // Cari jumlah hari maksimum di bulan target
                $days_in_month = (int) date('t', strtotime($due_year . '-' . sprintf('%02d', $due_month) . '-01'));
                if ($due_day > $days_in_month) {
                    $due_day = $days_in_month;
                }

                $due_day_str = str_pad($due_day, 2, '0', STR_PAD_LEFT);
                $tgl_jatuh_tempo = sprintf('%04d-%02d-%02d 23:59:00', $due_year, $due_month, $due_day);

                // Cek apakah pelanggan memiliki paket Free atau harga 0
                $paket_data = $pelanggan_data ? DB::table('tb_paket')->where('id_paket', $pelanggan_data->paket)->first() : null;
                $isFreePackage = ($paket_data && ((int)$paket_data->harga === 0 || strtolower(trim($paket_data->nama_paket)) === 'free')) || ((int)$harga_oke === 0);

                // Cek apakah pelanggan sedang dalam masa promo aktif pada bulan & tahun target
                $target_month = (int) substr($bulan2[$i], 0, 2);
                $target_year = (int) substr($bulan2[$i], 2, 4);
                $activePromo = \App\Models\Promo::getActivePromoForPeriod($id_pelanggan[$i], $target_month, $target_year);

                $status_bayar = ($activePromo || $isFreePackage) ? 1 : null;
                $terbayar = $activePromo ? $harga_oke : ($isFreePackage ? 0 : null);
                $waktu_bayar = ($activePromo || $isFreePackage) ? now()->format('Y-m-d H:i:s') : null;
                $metode_pembayaran = $isFreePackage ? 'Free' : ($activePromo ? 'Promo' : null);

                $no_invoice = null;
                if ($status_bayar == 1) {
                    $latestInvoice = DB::table('tb_tagihan')->orderBy('no_invoice', 'desc')->first();
                    $no_spt = $latestInvoice ? $latestInvoice->no_invoice : '00000.BLR.MST.';
                    $urut = (int) substr($no_spt, 0, 5);
                    $no_invoice = str_pad($urut + 1, 5, '0', STR_PAD_LEFT) . '.BLR.MST.';
                }

                // Buat tagihan baru
                DB::table('tb_tagihan')->insert([
                    'id_pelanggan' => $id_pelanggan[$i],
                    'bulan_tahun' => $bulan2[$i],
                    'jml_bayar' => $isFreePackage ? 0 : $harga_oke,
                    'terbayar' => $terbayar,
                    'bayar_saldo' => 0,
                    'bayar_non_saldo' => 0,
                    'metode_pembayaran' => $metode_pembayaran,
                    'status_bayar' => $status_bayar,
                    'waktu_bayar' => $waktu_bayar,
                    'no_invoice' => $no_invoice,
                    'blokir_status' => null,
                    'manual_invoice' => 0,
                    'jatuh_tempo' => $tgl_jatuh_tempo
                ]);

                // Update tanggal jatuh tempo pelanggan
                DB::table('tb_pelanggan')
                    ->where('id_pelanggan', $id_pelanggan[$i])
                    ->update(['jatuh_tempo' => $tgl_jatuh_tempo]);

                $generated++;
            }
        }

        \Illuminate\Support\Facades\Log::info("Staff [" . auth()->user()->nama_user . "] (level: " . auth()->user()->level . ") MEN-GENERATE massal sebanyak [" . $generated . "] tagihan baru untuk periode/bulan [" . $request->bulan . $request->tahun . "].");

        return redirect()->route('admin.transaksi.index')->with('success', $generated . ' tagihan baru berhasil digenerate untuk periode tersebut.');
    }

    public function storeManual(Request $request)
    {
        $request->validate([
            'id_pelanggan' => 'required|integer',
            'bulan' => 'required|string|size:2',
            'tahun' => 'required|string|size:4',
            'jml_bayar' => 'required|numeric',
            'item_tagihan' => 'nullable|string',
            'jatuh_tempo' => 'required|date',
        ]);

        $bulantahun = $request->bulan . $request->tahun;

        // Check if identical manual invoice already exists to prevent duplicate submissions
        $check = Tagihan::where('id_pelanggan', $request->id_pelanggan)
            ->where('bulan_tahun', $bulantahun)
            ->where('jml_bayar', $request->jml_bayar)
            ->where('item_tagihan', $request->item_tagihan)
            ->where('manual_invoice', 1)
            ->first();

        if ($check) {
            return back()->withErrors(['error' => 'Invoice manual yang identik untuk periode tersebut sudah ada.']);
        }

        Tagihan::create([
            'id_pelanggan' => $request->id_pelanggan,
            'bulan_tahun' => $bulantahun,
            'jml_bayar' => $request->jml_bayar,
            'status_bayar' => null,
            'manual_invoice' => 1,
            'item_tagihan' => $request->item_tagihan,
            'jatuh_tempo' => $request->jatuh_tempo . ' 23:59:00',
        ]);

        $pelanggan = Pelanggan::find($request->id_pelanggan);
        $namaPelanggan = $pelanggan ? $pelanggan->nama_pelanggan : 'Unknown';
        $kodePelanggan = $pelanggan ? $pelanggan->kode_pelanggan : '-';

        \Illuminate\Support\Facades\Log::info("Staff [" . auth()->user()->nama_user . "] (level: " . auth()->user()->level . ") MEMBUAT INVOICE MANUAL untuk pelanggan [" . $namaPelanggan . "] (kode: " . $kodePelanggan . ") sebesar Rp " . number_format($request->jml_bayar, 0, ',', '.') . " untuk periode [" . $bulantahun . "].");

        return redirect()->route('admin.transaksi.index')->with('success', 'Invoice manual berhasil dibuat!');
    }

    public function sendReminder(Request $request)
    {
        $request->validate([
            'id_tagihan' => 'required|integer',
        ]);

        $tagihan = Tagihan::findOrFail($request->id_tagihan);
        $pelanggan = Pelanggan::find($tagihan->id_pelanggan);
        if (!$pelanggan) {
            return back()->withErrors(['error' => 'Data pelanggan tidak ditemukan.']);
        }

        $reminderSetting = DB::table('tbl_notifreminder')->first();
        if (!$reminderSetting || $reminderSetting->status_reminder !== 'aktif') {
            return back()->withErrors(['error' => 'Fitur reminder tagihan belum diaktifkan di pengaturan custom pesan.']);
        }

        $tokenInfo = DB::table('tbl_token')->where('id_token', 1)->where('status', 'aktif')->first();
        if (!$tokenInfo || empty($tokenInfo->token)) {
            return back()->withErrors(['error' => 'Token WhatsApp Fonnte belum dikonfigurasi.']);
        }

        // Siapkan pesan reminder menggunakan format reminder (pesan_reminder)
        $pesan = $reminderSetting->pesan_reminder;
        $pesan = str_replace('$nama', $pelanggan->nama_pelanggan, $pesan);
        $pesan = str_replace('$no_telp', $pelanggan->no_telp, $pesan);
        $pesan = str_replace('$tagihan', number_format($tagihan->jml_bayar ??  0, 0, ',', '.'), $pesan);
        $pesan = str_replace('$jatuh_tempo', Carbon::parse($tagihan->jatuh_tempo)->translatedFormat('d F Y') ?? $pelanggan->jatuh_tempo, $pesan);
        $pesan = str_replace('$sekarang_format', Carbon::now()->translatedFormat('d F Y H:i') . ' WIB', $pesan);

        // Kirim via WhatsApp Service
        $templateParams = [];
                    if (!empty($reminderSetting->template_params)) {
                        $paramsList = explode(',', $reminderSetting->template_params);
                        foreach ($paramsList as $param) {
                            $param = trim($param);
                            if ($param === 'nama') $templateParams[] = $pelanggan->nama_pelanggan ?? $pelanggan->nama ?? '';
                            elseif ($param === 'no_telp') $templateParams[] = $pelanggan->no_telp ?? '';
                            elseif ($param === 'jatuh_tempo') $templateParams[] = \Carbon\Carbon::parse($tagihan->jatuh_tempo ?? $pelanggan->jatuh_tempo)->translatedFormat('d F Y');
                            elseif ($param === 'tagihan') $templateParams[] = number_format($tagihan->jml_bayar ?? 0, 0, ',', '.');
                            elseif ($param === 'hari_ini') $templateParams[] = \Carbon\Carbon::now()->translatedFormat('d F Y');
                            else $templateParams[] = $param;
                        }
                    }
        $isSent = app(\App\Services\WhatsAppService::class)->sendTemplateMessage($pelanggan->no_telp, $pesan, $reminderSetting->template_name ?? null, $templateParams, $reminderSetting->template_language ?? 'id');

        if ($isSent) {
            return redirect()->route('admin.transaksi.index')->with('success', 'Reminder penagihan WhatsApp berhasil dikirim ke ' . $pelanggan->nama_pelanggan . '!');
        }

        return back()->withErrors(['error' => 'Gagal mengirim reminder WhatsApp. Silakan periksa log sistem.']);
    }

    public function broadcast(Request $request)
    {
        set_time_limit(1800); // Jeda 8 detik per pengiriman membutuhkan waktu eksekusi yang lebih lama

        // Ambil semua tagihan yang belum lunas di bulan ini (scoped by branch access)
        $tagihanUnpaid = Tagihan::with('pelanggan')
            ->where(function ($q) {
                $q->whereNull('status_bayar')
                  ->orWhereIn('status_bayar', [0, '0', 'belum', '']);
            })
            ->where('bulan_tahun', date('mY'))
            ->whereIn('id_pelanggan', Pelanggan::allowedForUser()->pluck('id_pelanggan'))
            ->get();
        
        if ($tagihanUnpaid->isEmpty()) {
            return response()->json([
                'success' => true,
                'results' => [],
                'berhasil' => 0,
                'gagal' => 0,
                'message' => 'Tidak ada tagihan belum lunas untuk dibroadcast.'
            ]);
        }

        $notifSetting = DB::table('tbl_notif')->first();
        if (!$notifSetting || $notifSetting->status_notifikasi !== 'aktif') {
            return response()->json([
                'success' => false,
                'message' => 'Fitur notifikasi WhatsApp belum diaktifkan di pengaturan custom pesan.'
            ], 400);
        }

        $tokenInfo = DB::table('tbl_token')->where('id_token', 1)->where('status', 'aktif')->first();
        if (!$tokenInfo || empty($tokenInfo->token)) {
            return response()->json([
                'success' => false,
                'message' => 'Token WhatsApp Fonnte belum dikonfigurasi.'
            ], 400);
        }

        $successCount = 0;
        $failCount = 0;
        $results = [];

        foreach ($tagihanUnpaid as $index => $tx) {
            $pelanggan = $tx->pelanggan;
            if (!$pelanggan || empty($pelanggan->no_telp)) {
                $results[] = [
                    'status' => false,
                    'nama' => $pelanggan->nama_pelanggan ?? 'N/A',
                    'no_telp' => $pelanggan->no_telp ?? '-',
                    'message' => 'Nomor HP tidak valid/kosong.'
                ];
                $failCount++;
                continue;
            }

            // Jeda 10 detik untuk mencegah rate limit/spam block (kecuali indeks pertama)
            if ($index > 0) {
                // sleep(10);
            }

            $pesan = $notifSetting->pesan_notifikasi;
            $pesan = str_replace('$nama', $pelanggan->nama_pelanggan, $pesan);
            $pesan = str_replace('$no_telp', $pelanggan->no_telp, $pesan);
            $pesan = str_replace('$jatuh_tempo', Carbon::parse($tx->jatuh_tempo)->translatedFormat('d F Y') ?? $pelanggan->jatuh_tempo, $pesan);
            $pesan = str_replace('$tagihan', number_format($tx->jml_bayar, 0, ',', '.'), $pesan);
            $pesan = str_replace('$hari_ini', Carbon::now()->translatedFormat('d F Y'), $pesan);

            // Menyiapkan Parameter Template WABA
            $templateParams = [];
            if (!empty($notifSetting->template_name) && !empty($notifSetting->template_params)) {
                $paramsList = explode(',', $notifSetting->template_params);
                foreach ($paramsList as $param) {
                    $param = trim($param);
                    if ($param === 'nama') $templateParams[] = $pelanggan->nama_pelanggan;
                    elseif ($param === 'no_telp') $templateParams[] = $pelanggan->no_telp;
                    elseif ($param === 'jatuh_tempo') $templateParams[] = Carbon::parse($tx->jatuh_tempo)->translatedFormat('d F Y') ?? $pelanggan->jatuh_tempo;
                    elseif ($param === 'tagihan') $templateParams[] = number_format($tx->jml_bayar, 0, ',', '.');
                    elseif ($param === 'hari_ini') $templateParams[] = Carbon::now()->translatedFormat('d F Y');
                    else $templateParams[] = $param; 
                }
            }

            $isSent = app(\App\Services\WhatsAppService::class)->sendTemplateMessage($pelanggan->no_telp, $pesan, $notifSetting->template_name ?? null, $templateParams, $notifSetting->template_language ?? 'id');

            if ($isSent) {
                $tx->update(['terkirim' => 'terkirim']);
                $successCount++;
                $results[] = [
                    'status' => true,
                    'nama' => $pelanggan->nama_pelanggan,
                    'no_telp' => $pelanggan->no_telp,
                    'message' => 'Terkirim'
                ];
            } else {
                $failCount++;
                $results[] = [
                    'status' => false,
                    'nama' => $pelanggan->nama_pelanggan,
                    'no_telp' => $pelanggan->no_telp,
                    'message' => 'Gagal terkirim, periksa log sistem.'
                ];
            }
        }

        return response()->json([
            'success' => true,
            'results' => $results,
            'berhasil' => $successCount,
            'gagal' => $failCount
        ]);
    }

    public function reminder(Request $request)
    {
        set_time_limit(1800); // Jeda 8 detik per pengiriman membutuhkan waktu eksekusi yang lebih lama

        // Ambil semua tagihan yang belum lunas di bulan ini (scoped by branch access)
        $tagihanUnpaid = Tagihan::with('pelanggan')
            ->where(function ($q) {
                $q->whereNull('status_bayar')
                  ->orWhereIn('status_bayar', [0, '0', 'belum', '']);
            })
            ->where('bulan_tahun', date('mY'))
            ->whereIn('id_pelanggan', Pelanggan::allowedForUser()->pluck('id_pelanggan'))
            ->get();
        
        if ($tagihanUnpaid->isEmpty()) {
            return response()->json([
                'success' => true,
                'results' => [],
                'berhasil' => 0,
                'gagal' => 0,
                'message' => 'Tidak ada tagihan belum lunas untuk direminder.'
            ]);
        }

        $reminderSetting = DB::table('tbl_notifreminder')->first();
        if (!$reminderSetting || $reminderSetting->status_reminder !== 'aktif') {
            return response()->json([
                'success' => false,
                'message' => 'Fitur reminder tagihan belum diaktifkan di pengaturan custom pesan.'
            ], 400);
        }

        $tokenInfo = DB::table('tbl_token')->where('id_token', 1)->where('status', 'aktif')->first();
        if (!$tokenInfo || empty($tokenInfo->token)) {
            return response()->json([
                'success' => false,
                'message' => 'Token WhatsApp Fonnte belum dikonfigurasi.'
            ], 400);
        }

        $successCount = 0;
        $failCount = 0;
        $results = [];

        foreach ($tagihanUnpaid as $index => $tx) {
            $pelanggan = $tx->pelanggan;
            if (!$pelanggan || empty($pelanggan->no_telp)) {
                $results[] = [
                    'status' => false,
                    'nama' => $pelanggan->nama_pelanggan ?? 'N/A',
                    'no_telp' => $pelanggan->no_telp ?? '-',
                    'message' => 'Nomor HP tidak valid/kosong.'
                ];
                $failCount++;
                continue;
            }

            // Jeda 10 detik untuk mencegah rate limit/spam block (kecuali indeks pertama)
            if ($index > 0) {
                // sleep(10);
            }

            $pesan = $reminderSetting->pesan_reminder;
            $pesan = str_replace('$nama', $pelanggan->nama_pelanggan, $pesan);
            $pesan = str_replace('$no_telp', $pelanggan->no_telp, $pesan);
            $pesan = str_replace('$tagihan', number_format($tx->jml_bayar, 0, ',', '.'), $pesan);
            $pesan = str_replace('$jatuh_tempo', Carbon::parse($tx->jatuh_tempo)->translatedFormat('d F Y') ?? $pelanggan->jatuh_tempo, $pesan);
            $pesan = str_replace('$sekarang_format', Carbon::now()->translatedFormat('d F Y H:i') . ' WIB', $pesan);

            $templateParams = [];
                    if (!empty($reminderSetting->template_params)) {
                        $paramsList = explode(',', $reminderSetting->template_params);
                        foreach ($paramsList as $param) {
                            $param = trim($param);
                            if ($param === 'nama') $templateParams[] = $pelanggan->nama_pelanggan ?? $pelanggan->nama ?? '';
                            elseif ($param === 'no_telp') $templateParams[] = $pelanggan->no_telp ?? '';
                            elseif ($param === 'jatuh_tempo') $templateParams[] = \Carbon\Carbon::parse($tagihan->jatuh_tempo ?? $pelanggan->jatuh_tempo)->translatedFormat('d F Y');
                            elseif ($param === 'tagihan') $templateParams[] = number_format($tagihan->jml_bayar ?? 0, 0, ',', '.');
                            elseif ($param === 'hari_ini') $templateParams[] = \Carbon\Carbon::now()->translatedFormat('d F Y');
                            else $templateParams[] = $param;
                        }
                    }
            $isSent = app(\App\Services\WhatsAppService::class)->sendTemplateMessage($pelanggan->no_telp, $pesan, $reminderSetting->template_name ?? null, $templateParams, $reminderSetting->template_language ?? 'id');

            if ($isSent) {
                $successCount++;
                $results[] = [
                    'status' => true,
                    'nama' => $pelanggan->nama_pelanggan,
                    'no_telp' => $pelanggan->no_telp,
                    'message' => 'Terkirim'
                ];
            } else {
                $failCount++;
                $results[] = [
                    'status' => false,
                    'nama' => $pelanggan->nama_pelanggan,
                    'no_telp' => $pelanggan->no_telp,
                    'message' => 'Gagal terkirim, periksa log sistem.'
                ];
            }
        }

        return response()->json([
            'success' => true,
            'results' => $results,
            'berhasil' => $successCount,
            'gagal' => $failCount
        ]);
    }

    public function bulkBlokir(Request $request)
    {
        set_time_limit(1800); // 30 minutes execution limit

        // Ambil semua tagihan yang belum lunas bulan ini dan belum diblokir
        $tagihanUnpaid = Tagihan::with(['pelanggan'])
            ->where('bulan_tahun', date('mY'))
            ->where(function ($q) {
                $q->whereNull('status_bayar')
                  ->orWhereIn('status_bayar', [0, '0', 'belum', '']);
            })
            ->where(function ($q) {
                $q->whereNull('blokir_status')
                  ->orWhere('blokir_status', '!=', 1);
            })
            ->get();

        if ($tagihanUnpaid->isEmpty()) {
            return response()->json([
                'success' => true,
                'results' => [],
                'berhasil' => 0,
                'gagal' => 0,
                'message' => 'Tidak ada tagihan belum lunas & belum terblokir untuk diproses.'
            ]);
        }

        $blokirSetting = DB::table('tbl_blokir')->first();
        $tokenInfo = DB::table('tbl_token')->where('id_token', 1)->where('status', 'aktif')->first();
        $checkUser = DB::table('tbl_penggunamikrotik')->first();

        require_once base_path('include/routeros_api.php');

        $successCount = 0;
        $failCount = 0;
        $results = [];

        foreach ($tagihanUnpaid as $tx) {
            $pelanggan = $tx->pelanggan;
            if (!$pelanggan) {
                $results[] = [
                    'status' => false,
                    'nama' => 'N/A',
                    'no_telp' => '-',
                    'message' => 'Data pelanggan tidak ditemukan.'
                ];
                $failCount++;
                continue;
            }

            // Hubungkan ke Mikrotik sesuai dengan router pelanggan
            $id_mikrotik = $pelanggan->id_mikrotik ?: 1;
            $mikrotik = DB::table('tbl_mikrotik')->where('id_mikrotik', $id_mikrotik)->first();

            if (!$mikrotik) {
                $results[] = [
                    'status' => false,
                    'nama' => $pelanggan->nama_pelanggan,
                    'no_telp' => $pelanggan->no_telp ?? '-',
                    'message' => 'Koneksi router Mikrotik tidak ditemukan.'
                ];
                $failCount++;
                continue;
            }

            $user = User::where('id_pelanggan', $pelanggan->id_pelanggan)->first();
            $API = new \RouterosAPI();
            $API->timeout = 2;
            $API->attempts = 1;
            $API->delay = 1;

            $blockedOnMikrotik = false;
            if ($API->connect($mikrotik->ip, $mikrotik->username, $mikrotik->password)) {
                if ($checkUser && $checkUser->ippelanggan == 'statik') {
                    // Blokir Statik: Tambah IP ke Address-List
                    $API->comm("/ip/firewall/address-list/add", [
                        "list"     => "blocked_clients",
                        "address"  => $pelanggan->ip_address,
                        "comment"  => "Blokir Bulanan " . $pelanggan->ip_address
                    ]);
                    $blockedOnMikrotik = true;
                } else {
                    // Blokir PPPOE: Set profile to pppoe-isolir & enable secret
                    if ($user) {
                        $API->comm("/ppp/secret/set", [
                            "numbers" => $user->username,
                            "profile" => "pppoe-isolir",
                        ]);
                        $API->comm("/ppp/secret/enable", [
                            "numbers" => $user->username,
                        ]);

                        // Cari koneksi pppoe aktif
                        $activeConnections = $API->comm("/ppp/active/print", [
                            "?name" => $user->username,
                        ]);

                        foreach ($activeConnections as $conn) {
                            $API->comm("/ppp/active/remove", [
                                ".id" => $conn['.id'],
                            ]);
                        }
                        $blockedOnMikrotik = true;
                    } else {
                        $results[] = [
                            'status' => false,
                            'nama' => $pelanggan->nama_pelanggan,
                            'no_telp' => $pelanggan->no_telp ?? '-',
                            'message' => 'Akun PPPoE (user) tidak ditemukan di database.'
                        ];
                        $failCount++;
                        $API->disconnect();
                        continue;
                    }
                }
                $API->disconnect();
            } else {
                $results[] = [
                    'status' => false,
                    'nama' => $pelanggan->nama_pelanggan,
                    'no_telp' => $pelanggan->no_telp ?? '-',
                    'message' => 'Gagal terhubung ke Router Mikrotik.'
                ];
                $failCount++;
                continue;
            }

            if ($blockedOnMikrotik) {
                // Update status blokir di database
                $tx->update(['blokir_status' => 1]);

                // Kirim notifikasi WhatsApp jika fitur aktif dan token tersedia
                $waSent = false;
                $waMessage = 'Terblokir di Mikrotik (WA tidak aktif/token kosong)';

                if ($blokirSetting && $blokirSetting->status_blokir === 'aktif' && $tokenInfo && !empty($tokenInfo->token) && !empty($pelanggan->no_telp)) {
                    // Jeda 10 detik jika ini bukan pengiriman pertama
                    if ($successCount > 0) {
                        // sleep(10);
                    }

                    $pesan = $blokirSetting->pesan_blokir;
                    $pesan = str_replace('$nama', $pelanggan->nama_pelanggan, $pesan);
                    $pesan = str_replace('$tagihan', number_format($tx->jml_bayar, 0, ',', '.'), $pesan);

                    $templateParams = [];
                    if (!empty($blokirSetting->template_params)) {
                        $paramsList = explode(',', $blokirSetting->template_params);
                        foreach ($paramsList as $param) {
                            $param = trim($param);
                            if ($param === 'nama') $templateParams[] = $pelanggan->nama_pelanggan ?? $pelanggan->nama ?? '';
                            elseif ($param === 'no_telp') $templateParams[] = $pelanggan->no_telp ?? '';
                            elseif ($param === 'jatuh_tempo') $templateParams[] = \Carbon\Carbon::parse($tagihan->jatuh_tempo ?? $pelanggan->jatuh_tempo)->translatedFormat('d F Y');
                                elseif ($param === 'tagihan') $templateParams[] = number_format($tagihan->jml_bayar ?? 0, 0, ',', '.');
                            elseif ($param === 'hari_ini') $templateParams[] = \Carbon\Carbon::now()->translatedFormat('d F Y');
                            else $templateParams[] = $param;
                        }
                    }
                    $isSent = app(\App\Services\WhatsAppService::class)->sendTemplateMessage($pelanggan->no_telp, $pesan, $blokirSetting->template_name ?? null, $templateParams, $blokirSetting->template_language ?? 'id');
                    if ($isSent) {
                        $waSent = true;
                        $waMessage = 'Terblokir & Notifikasi WA Terkirim';
                    } else {
                        $waMessage = 'Terblokir & Gagal Kirim WA: Periksa log sistem.';
                    }
                }

                $results[] = [
                    'status' => true,
                    'nama' => $pelanggan->nama_pelanggan,
                    'no_telp' => $pelanggan->no_telp ?? '-',
                    'message' => $waMessage
                ];
                $successCount++;
            }
        }

        return response()->json([
            'success' => true,
            'results' => $results,
            'berhasil' => $successCount,
            'gagal' => $failCount
        ]);
    }

    public function printInvoice($id)
    {
        $tagihan = Tagihan::with(['pelanggan.paketDetail'])->findOrFail($id);
        
        $profile = DB::table('tb_profile')->first();
        if ($profile && !isset($profile->telepon)) {
            $profile->telepon = $profile->telpon ?? '';
        }

        if (empty($tagihan->no_invoice)) {
            $tagihan->no_invoice = 'INV/' . $tagihan->bulan_tahun . '/' . str_pad($tagihan->id_tagihan, 4, '0', STR_PAD_LEFT);
        }

        return view('admin.transaksi.print_invoice', compact('tagihan', 'profile'));
    }

    public function printReceipt($id)
    {
        $tagihan = Tagihan::with(['pelanggan.paketDetail', 'penerima'])->findOrFail($id);
        
        if ($tagihan->status_bayar != 1) {
            return back()->withErrors(['error' => 'Bukti bayar hanya dapat dicetak untuk tagihan yang sudah lunas.']);
        }

        $profile = DB::table('tb_profile')->first();
        if ($profile && !isset($profile->telepon)) {
            $profile->telepon = $profile->telpon ?? '';
        }

        if (empty($tagihan->no_invoice)) {
            $tagihan->no_invoice = 'INV/' . $tagihan->bulan_tahun . '/' . str_pad($tagihan->id_tagihan, 4, '0', STR_PAD_LEFT);
        }

        return view('admin.transaksi.print_receipt', compact('tagihan', 'profile'));
    }

    /**
     * Hapus tagihan per pelanggan (khusus akun administrator).
     */
    public function destroy(Request $request)
    {
        $user = auth()->user();
        if (!$user || strtolower((string) ($user->level ?? '')) !== 'admin') {
            \Illuminate\Support\Facades\Log::warning(
                "AKSES DITOLAK: Staff [" . ($user->nama_user ?? 'Unknown') . "] (level: " . ($user->level ?? '-') . ") mencoba MENGHAPUS tagihan ID [" . $request->input('id_tagihan') . "]."
            );
            return redirect()->back()->with('error', 'Akses ditolak. Hanya akun Administrator yang dapat menghapus tagihan.');
        }

        $request->validate([
            'id_tagihan' => 'required|integer',
        ]);

        $tagihan = Tagihan::with('pelanggan')->find($request->id_tagihan);
        if (!$tagihan) {
            return redirect()->back()->with('error', 'Data tagihan tidak ditemukan.');
        }

        $idTagihan = $tagihan->id_tagihan;
        $namaPelanggan = $tagihan->pelanggan?->nama_pelanggan ?? 'Pelanggan Tidak Diketahui';
        $kodePelanggan = $tagihan->pelanggan?->kode_pelanggan ?? '-';
        $bulanTahun = $tagihan->bulan_tahun ?? '-';
        $nominal = number_format((float) ($tagihan->jml_bayar ?? 0), 0, ',', '.');
        $statusBayar = $tagihan->status_bayar == 1
            ? 'LUNAS'
            : ($tagihan->status_bayar == 2 ? 'PIUTANG' : 'BELUM BAYAR');
        $noInvoice = $tagihan->no_invoice ?: '-';

        $tagihan->delete();

        \Illuminate\Support\Facades\Log::info(
            "Staff [" . ($user->nama_user ?? 'Unknown') . "] (level: " . ($user->level ?? '-') . ") MENGHAPUS tagihan ID [{$idTagihan}] (No. Inv: {$noInvoice}, Pelanggan: {$namaPelanggan} / {$kodePelanggan}, Periode: {$bulanTahun}, Nominal: Rp {$nominal}, Status: {$statusBayar})."
        );

        return redirect()->back()->with('success', "Tagihan {$namaPelanggan} (Periode {$bulanTahun}) berhasil dihapus.");
    }
}

