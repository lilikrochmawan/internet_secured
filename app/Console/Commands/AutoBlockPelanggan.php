<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Tagihan;
use App\Models\Pelanggan;
use App\Models\User;

class AutoBlockPelanggan extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:auto-block-pelanggan';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Otomatis memblokir pelanggan yang belum membayar tagihan melewati jatuh tempo';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Ambil pengaturan blokir kustom
        $blokirSetting = DB::table('tbl_blokir')->first();
        if (!$blokirSetting || ($blokirSetting->status_blokir ?? '') !== 'aktif') {
            $this->info('Fitur pemblokiran otomatis dinonaktifkan di pengaturan custom pesan.');
            Log::info('AutoBlockPelanggan: Fitur pemblokiran otomatis dinonaktifkan di pengaturan custom pesan.');
            return Command::SUCCESS;
        }

        // Ambil info sistem billing global
        $settings = DB::table('tb_profile')->first();
        $sistem = $settings->sistem_billing ?? 'prabayar';

        $this->info('Memulai pengecekan tagihan jatuh tempo... Sistem: ' . strtoupper($sistem));
        Log::info('AutoBlockPelanggan: Memulai proses pemblokiran otomatis. Sistem: ' . $sistem);

        // Cari semua tagihan yang belum bayar (bulan berjalan dan bulan sebelumnya)
        // Termasuk yang berstatus Buka Sementara (blokir_status = null/0) maupun yang sudah blokir_status = 1
        // agar setiap malam bisa dipastikan status isolir di Mikrotik tetap aktif jika belum lunas.
        $now = now();
        $currentPeriod = $now->copy()->format('mY');
        $lastMonthPeriod = $now->copy()->startOfMonth()->subMonth()->format('mY');
        $unpaidBills = Tagihan::with('pelanggan')
            ->where(function ($query) {
                $query->whereNull('status_bayar')
                      ->orWhereIn('status_bayar', [0, '0', 'belum', '']);
            })
            ->whereIn('bulan_tahun', [$currentPeriod, $lastMonthPeriod])
            ->get();

        // Filter tagihan yang sudah jatuh tempo (menggunakan jatuh_tempo di transaksi, jika null ambil dari tbl_pelanggan)
        $overdueBills = $unpaidBills->filter(function ($tx) use ($now) {
            $pelanggan = $tx->pelanggan;
            if (!$pelanggan) {
                return false;
            }

            // Cek apakah pelanggan sedang dalam masa promo aktif pada periode tagihan ini
            $billMonth = (is_string($tx->bulan_tahun) && strlen($tx->bulan_tahun) === 6)
                ? substr($tx->bulan_tahun, 0, 2)
                : $now->format('m');
            $billYear = (is_string($tx->bulan_tahun) && strlen($tx->bulan_tahun) === 6)
                ? substr($tx->bulan_tahun, 2)
                : $now->format('Y');

            $activePromoNow = \App\Models\Promo::getActivePromoForPeriod($pelanggan->id_pelanggan, $now->format('m'), $now->format('Y'));
            $activePromoBill = \App\Models\Promo::getActivePromoForPeriod($pelanggan->id_pelanggan, $billMonth, $billYear);
            if ($activePromoNow || $activePromoBill) {
                return false;
            }

            // Cek jatuh tempo dari transaksi (tagihan), fallback ke pelanggan jika null/kosong
            $jatuhTempo = $tx->jatuh_tempo;
            if (is_null($jatuhTempo) || $jatuhTempo === '') {
                $jatuhTempo = $pelanggan->jatuh_tempo;
            }

            if (is_null($jatuhTempo) || $jatuhTempo === '') {
                return false;
            }

            return \Carbon\Carbon::parse($jatuhTempo)->lt($now);
        });

        if ($overdueBills->isEmpty()) {
            $this->info('Tidak ada tagihan jatuh tempo yang perlu diblokir.');
            Log::info('AutoBlockPelanggan: Tidak ada tagihan jatuh tempo yang perlu diblokir.');
            return Command::SUCCESS;
        }

        $this->info('Ditemukan ' . $overdueBills->count() . ' tagihan overdue yang akan diblokir.');
        Log::info('AutoBlockPelanggan: Ditemukan ' . $overdueBills->count() . ' tagihan overdue.');

        require_once base_path('include/routeros_api.php');
        $checkUser = DB::table('tbl_penggunamikrotik')->first();
        $tokenInfo = DB::table('tbl_token')->where('id_token', 1)->where('status', 'aktif')->first();
        $blokirSetting = DB::table('tbl_blokir')->first();

        // Hubungkan ke router berdasarkan device mikrotik masing-masing
        $connections = [];
        $processedCustomerIds = [];

        foreach ($overdueBills as $tx) {
            $pelanggan = $tx->pelanggan;
            if (!$pelanggan) {
                $this->error('Tagihan ID ' . $tx->id_tagihan . ' tidak memiliki data pelanggan.');
                continue;
            }

            // Cegah pengiriman dobel jika pelanggan memiliki lebih dari satu tagihan menunggak
            if (in_array($pelanggan->id_pelanggan, $processedCustomerIds)) {
                $tx->update(['blokir_status' => 1]);
                $this->info("Pelanggan {$pelanggan->nama_pelanggan} memiliki tunggakan lain yang sudah diproses. Tandai status blokir tagihan ini dan lewati.");
                continue;
            }
            $processedCustomerIds[] = $pelanggan->id_pelanggan;

            // Cek apakah tagihan bulan berjalan (bulan ini) sudah lunas/piutang. Jika sudah bayar bulan ini, lewati blokir walaupun bulan kemarin belum dibayar.
            $currentMonthPaid = Tagihan::where('id_pelanggan', $pelanggan->id_pelanggan)
                ->where('bulan_tahun', $currentPeriod)
                ->where(function ($q) {
                    $q->whereNull('manual_invoice')->orWhere('manual_invoice', 0);
                })
                ->whereIn('status_bayar', [1, 2, '1', '2'])
                ->exists();

            if ($currentMonthPaid) {
                $this->info("Pelanggan {$pelanggan->nama_pelanggan} memiliki tagihan menunggak, tetapi tagihan bulan berjalan ({$currentPeriod}) sudah lunas/piutang. Lewati blokir.");
                Log::info("AutoBlockPelanggan: Pelanggan {$pelanggan->nama_pelanggan} memiliki tagihan menunggak, tetapi tagihan bulan berjalan ({$currentPeriod}) sudah lunas/piutang. Lewati blokir.");
                continue;
            }

            $id_mikrotik = $pelanggan->id_mikrotik ?: 1;
            $user = User::where('id_pelanggan', $pelanggan->id_pelanggan)->first();

            // Ambil data mikrotik
            $mikrotik = DB::table('tbl_mikrotik')->where('id_mikrotik', $id_mikrotik)->first();
            if (!$mikrotik) {
                $this->error('Mikrotik ID ' . $id_mikrotik . ' tidak ditemukan untuk pelanggan: ' . $pelanggan->nama_pelanggan);
                Log::error('AutoBlockPelanggan: Mikrotik ID ' . $id_mikrotik . ' tidak ditemukan untuk ' . $pelanggan->nama_pelanggan);
                continue;
            }

            // Hubungkan jika belum terhubung
            if (!isset($connections[$id_mikrotik])) {
                $API = new \RouterosAPI();
                $API->timeout = 5;
                if ($API->connect($mikrotik->ip, $mikrotik->username, $mikrotik->password)) {
                    $connections[$id_mikrotik] = $API;
                } else {
                    $this->error('Gagal terhubung ke Mikrotik: ' . $mikrotik->nama_mikrotik);
                    Log::error('AutoBlockPelanggan: Gagal terhubung ke Mikrotik ID ' . $id_mikrotik);
                    continue;
                }
            }

            $API = $connections[$id_mikrotik];
            $success = false;
            $isAlreadyBlocked = false;

            try {
                // Cek apakah status pelanggan di Mikrotik sudah terblokir
                if ($checkUser && $checkUser->ippelanggan === 'statik') {
                    $existingList = $API->comm("/ip/firewall/address-list/print", [
                        "?address" => $pelanggan->ip_address,
                        "?list"    => "blocked_clients"
                    ]);
                    if (!empty($existingList)) {
                        $isAlreadyBlocked = true;
                    }
                } else {
                    if ($user) {
                        $secrets = $API->comm("/ppp/secret/print", [
                            "?name" => $user->username
                        ]);
                        if (!empty($secrets)) {
                            $secret = $secrets[0];
                            if (($secret['profile'] ?? '') === 'pppoe-isolir') {
                                $isAlreadyBlocked = true;
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::warning('AutoBlockPelanggan: Gagal cek status blokir Mikrotik untuk ' . $pelanggan->nama_pelanggan . ': ' . $e->getMessage());
            }

            if ($isAlreadyBlocked) {
                // Update status di DB agar sinkron, tapi lewati pemblokiran ulang di Mikrotik dan notifikasi WA
                $tx->update(['blokir_status' => 1]);
                $this->info("Pelanggan {$pelanggan->nama_pelanggan} sudah terblokir di Mikrotik. Lewati pemblokiran ulang dan notifikasi WA.");
                Log::info("AutoBlockPelanggan: Pelanggan {$pelanggan->nama_pelanggan} sudah terblokir di Mikrotik. Lewati pemblokiran ulang dan notifikasi WA.");
                continue;
            }

            try {
                if ($checkUser && $checkUser->ippelanggan === 'statik') {
                    // Blokir Statik: Tambah IP ke Address-List
                    $API->comm("/ip/firewall/address-list/add", [
                        "list"     => "blocked_clients",
                        "address"  => $pelanggan->ip_address,
                        "comment"  => "Blokir Bulanan " . $pelanggan->ip_address
                    ]);
                    $success = true;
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

                        // Cari dan putuskan koneksi aktif
                        $activeConnections = $API->comm("/ppp/active/print", [
                            "?name" => $user->username,
                        ]);

                        foreach ($activeConnections as $conn) {
                            $API->comm("/ppp/active/remove", [
                                ".id" => $conn['.id'],
                            ]);
                        }
                        $success = true;
                    } else {
                        $this->error('Pengguna (user) tidak ditemukan untuk pelanggan: ' . $pelanggan->nama_pelanggan);
                        Log::warning('AutoBlockPelanggan: User tidak ditemukan untuk ' . $pelanggan->nama_pelanggan);
                    }
                }

                if ($success) {
                    $wasPreviouslyBlockedInDb = ((int) ($tx->blokir_status ?? 0) === 1);

                    // Update status blokir di database
                    $tx->update(['blokir_status' => 1]);
                    $this->info('Berhasil memblokir pelanggan: ' . $pelanggan->nama_pelanggan);
                    Log::info('AutoBlockPelanggan: Berhasil memblokir ' . $pelanggan->nama_pelanggan);

                    // Kirim Notifikasi WhatsApp Pemblokiran (hanya jika sebelumnya belum berstatus blokir_status = 1)
                    if (!$wasPreviouslyBlockedInDb && $blokirSetting && ($blokirSetting->status_blokir ?? '') === 'aktif' && $tokenInfo && !empty($tokenInfo->token) && !empty($pelanggan->no_telp)) {
                        $pesan = $blokirSetting->pesan_blokir;
                        $pesan = str_replace('$nama', $pelanggan->nama_pelanggan, $pesan);
                        $pesan = str_replace('$no_telp', $pelanggan->no_telp, $pesan);
                        $pesan = str_replace('$kode_pelanggan', $pelanggan->kode_pelanggan, $pesan);
                        $pesan = str_replace('$tagihan', number_format($tx->jml_bayar, 0, ',', '.'), $pesan);
                        $pesan = str_replace('$jatuh_tempo', $tx->jatuh_tempo ? \Carbon\Carbon::parse($tx->jatuh_tempo)->translatedFormat('d F Y') : ($pelanggan->jatuh_tempo ?? '-'), $pesan);
                        $pesan = str_replace('$hari_ini', \Carbon\Carbon::now()->translatedFormat('d F Y'), $pesan);

                        $templateParams = [];
                        if (!empty($blokirSetting->template_params)) {
                            $paramsList = explode(',', $blokirSetting->template_params);
                            foreach ($paramsList as $param) {
                                $param = trim($param);
                                if ($param === 'nama') $templateParams[] = $pelanggan->nama_pelanggan ?? $pelanggan->nama ?? '';
                                elseif ($param === 'no_telp') $templateParams[] = $pelanggan->no_telp ?? '';
                                elseif ($param === 'jatuh_tempo') $templateParams[] = \Carbon\Carbon::parse($tx->jatuh_tempo ?? $pelanggan->jatuh_tempo)->translatedFormat('d F Y');
                                elseif ($param === 'tagihan') $templateParams[] = number_format($tx->jml_bayar, 0, ',', '.');
                                elseif ($param === 'hari_ini') $templateParams[] = \Carbon\Carbon::now()->translatedFormat('d F Y');
                                else $templateParams[] = $param;
                            }
                        }
                        $isSent = app(\App\Services\WhatsAppService::class)->sendTemplateMessage($pelanggan->no_telp, $pesan, $blokirSetting->template_name ?? null, $templateParams, $blokirSetting->template_language ?? 'id');
                        if ($isSent) {
                            $this->info('Notifikasi WA pemblokiran terkirim ke: ' . $pelanggan->nama_pelanggan);
                            Log::info('AutoBlockPelanggan: Notifikasi WA pemblokiran terkirim ke ' . $pelanggan->nama_pelanggan);
                        } else {
                            $this->warn('Gagal kirim WA pemblokiran ke ' . $pelanggan->nama_pelanggan . ': Periksa log sistem.');
                            Log::warning('AutoBlockPelanggan: Gagal kirim WA pemblokiran ke ' . $pelanggan->nama_pelanggan);
                        }

                        // Jeda antar pengiriman pesan WA sesuai pengaturan Fonnte untuk menghindari rate limit
                        app(\App\Services\WhatsAppService::class)->sleepIfFonnte(1);
                    }
                }

            } catch (\Exception $e) {
                $this->error('Error memblokir pelanggan ' . $pelanggan->nama_pelanggan . ': ' . $e->getMessage());
                Log::error('AutoBlockPelanggan: Exception saat memblokir ' . $pelanggan->nama_pelanggan . ': ' . $e->getMessage());
            }
        }

        // --- LOGIKA SELF-HEALING: Buka blokir otomatis bagi pelanggan yang sudah Lunas / belum Jatuh Tempo ---
        $this->info('Memulai pengecekan self-healing untuk membuka blokir pelanggan yang sudah lunas/aktif...');
        Log::info('AutoBlockPelanggan: Memulai pengecekan self-healing unblock.');

        $blockedBillsInDb = Tagihan::with('pelanggan')
            ->where('blokir_status', 1)
            ->get();

        $processedUnblockCustomerIds = [];

        foreach ($blockedBillsInDb as $tx) {
            $pelanggan = $tx->pelanggan;
            if (!$pelanggan) continue;

            // Prevent duplicate Mikrotik unblocking requests/disconnects for the same customer in the same run
            if (in_array($pelanggan->id_pelanggan, $processedUnblockCustomerIds)) {
                $tx->update(['blokir_status' => null]);
                continue;
            }
            $processedUnblockCustomerIds[] = $pelanggan->id_pelanggan;

            $lastMonthPeriod = now()->startOfMonth()->subMonth()->format('mY');
            $shouldUnblock = true;

            // Cek apakah pelanggan sedang dalam masa promo aktif bulan ini (jika ya, buka blokir)
            $activePromoNow = \App\Models\Promo::getActivePromoForPeriod($pelanggan->id_pelanggan, $now->format('m'), $now->format('Y'));

            // Cek apakah tagihan bulan berjalan (bulan ini) sudah lunas/piutang
            $currentMonthPaid = Tagihan::where('id_pelanggan', $pelanggan->id_pelanggan)
                ->where('bulan_tahun', $currentPeriod)
                ->where(function ($q) {
                    $q->whereNull('manual_invoice')->orWhere('manual_invoice', 0);
                })
                ->whereIn('status_bayar', [1, 2, '1', '2'])
                ->exists();

            if (!$activePromoNow && !$currentMonthPaid) {
                // 1. Cek tagihan 1 bulan sebelumnya
                $lastMonthBill = Tagihan::where('id_pelanggan', $pelanggan->id_pelanggan)
                    ->where('bulan_tahun', $lastMonthPeriod)
                    ->first();

                // Jika tagihan bulan lalu ada dan belum lunas, TETAP TERBLOKIR
                if ($lastMonthBill && !in_array($lastMonthBill->status_bayar, [1, 2, '1', '2'])) {
                    $shouldUnblock = false;
                }

                // 2. Jika bulan lalu lunas/aman, cek tagihan bulan berjalan
                if ($shouldUnblock) {
                    $currentBill = Tagihan::where('id_pelanggan', $pelanggan->id_pelanggan)
                        ->where('bulan_tahun', $currentPeriod)
                        ->first();

                    if ($currentBill && !in_array($currentBill->status_bayar, [1, 2, '1', '2'])) {
                        $jatuhTempo = $currentBill->jatuh_tempo ?: $pelanggan->jatuh_tempo;
                        if (!empty($jatuhTempo) && \Carbon\Carbon::parse($jatuhTempo)->lt($now)) {
                            $shouldUnblock = false; // Sudah lewat jatuh tempo, tetap terblokir
                        }
                    }
                }
            }

            if ($shouldUnblock) {
                $id_mikrotik = $pelanggan->id_mikrotik ?: 1;
                $user = User::where('id_pelanggan', $pelanggan->id_pelanggan)->first();

                // Ambil data mikrotik
                $mikrotik = DB::table('tbl_mikrotik')->where('id_mikrotik', $id_mikrotik)->first();
                if (!$mikrotik) continue;

                // Hubungkan jika belum terhubung
                if (!isset($connections[$id_mikrotik])) {
                    $API = new \RouterosAPI();
                    $API->timeout = 5;
                    if ($API->connect($mikrotik->ip, $mikrotik->username, $mikrotik->password)) {
                        $connections[$id_mikrotik] = $API;
                    } else {
                        Log::error('AutoBlockPelanggan Self-Healing: Gagal terhubung ke Mikrotik ID ' . $id_mikrotik);
                        continue;
                    }
                }

                $API = $connections[$id_mikrotik];
                $unblockedSuccessfully = false;

                try {
                    if ($checkUser && $checkUser->ippelanggan === 'statik') {
                        // Buka Blokir Statik: Hapus IP dari Address-List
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
                        $unblockedSuccessfully = true;
                    } else {
                        // Buka Blokir PPPOE: Kembalikan profile paket asal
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

                            // Only modify secret and disconnect if the client is currently blocked on the router
                            if ($isCurrentlyBlocked) {
                                $API->comm("/ppp/secret/set", [
                                    "numbers" => $user->username,
                                    "profile" => $profile,
                                ]);
                                $API->comm("/ppp/secret/enable", [
                                    "numbers" => $user->username,
                                ]);

                                // Putuskan koneksi aktif agar dial ulang
                                $activeConnections = $API->comm("/ppp/active/print", [
                                    "?name" => $user->username,
                                ]);

                                foreach ($activeConnections as $conn) {
                                    $API->comm("/ppp/active/remove", [
                                        ".id" => $conn['.id'],
                                    ]);
                                }
                            }
                            $unblockedSuccessfully = true;
                        }
                    }

                    if ($unblockedSuccessfully) {
                        $tx->update(['blokir_status' => null]);
                        $this->info("Self-healing: Berhasil membuka blokir pelanggan {$pelanggan->nama_pelanggan}");
                        Log::info("AutoBlockPelanggan Self-Healing: Berhasil membuka blokir {$pelanggan->nama_pelanggan}");
                    }
                } catch (\Exception $ex) {
                    Log::error("AutoBlockPelanggan Self-Healing: Error membuka blokir {$pelanggan->nama_pelanggan}: " . $ex->getMessage());
                }
            }
        }

        // Putus koneksi semua router
        foreach ($connections as $API) {
            $API->disconnect();
        }

        $this->info('Pengecekan dan pemblokiran selesai.');
        Log::info('AutoBlockPelanggan: Proses pemblokiran otomatis selesai.');

        return Command::SUCCESS;
    }
}
