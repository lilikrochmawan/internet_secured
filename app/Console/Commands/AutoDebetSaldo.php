<?php

namespace App\Console\Commands;

use App\Models\Pelanggan;
use App\Models\SaldoMutasi;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\TagihanService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AutoDebetSaldo extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:auto-debet-saldo';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Autodebet otomatis tagihan pelanggan dari saldo setiap pukul 08.00 WIB setelah WA blast H-5 / sesuai pengaturan umum';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $profile = DB::table('tb_profile')->where('id_profile', 1)->first();
        if (!$profile) {
            $this->error('Pengaturan profil (tb_profile) tidak ditemukan.');
            return Command::FAILURE;
        }

        $tipe = $profile->tipe_jatuh_tempo ?? 'tanggal_tetap';
        $autoDate = (int) ($profile->auto_send_date ?? 5);
        $autoHMinus = (int) ($profile->auto_send_h_minus ?? 5);
        if ($autoHMinus < 0) {
            $autoHMinus = 5;
        }

        $today = Carbon::today('Asia/Jakarta');
        $todayDay = (int) $today->format('d');
        $currentPeriod = $today->format('mY');
        $targetDueDate = $today->copy()->addDays($autoHMinus)->toDateString();

        $this->info("Memulai proses Autodebet Saldo ({$today->toDateString()}). Tipe: {$tipe}, H-{$autoHMinus}, Tgl Kirim: {$autoDate}");
        Log::info("AutoDebetSaldo: Memulai proses autodebet. Tipe={$tipe}, H-{$autoHMinus}, TglKirim={$autoDate}");

        // Ambil tagihan belum lunas milik pelanggan yang memiliki saldo > 0
        $unpaidBills = Tagihan::with('pelanggan')
            ->where(function ($q) {
                $q->whereNull('status_bayar')
                  ->orWhereIn('status_bayar', [0, '0', 'belum', '']);
            })
            ->where('jml_bayar', '>', 0)
            ->whereHas('pelanggan', function ($q) {
                $q->where('saldo', '>', 0);
            })
            ->orderBy('jatuh_tempo', 'asc')
            ->orderBy('id_tagihan', 'asc')
            ->get();

        if ($unpaidBills->isEmpty()) {
            $this->info('Tidak ada tagihan belum lunas dengan saldo pelanggan > 0.');
            Log::info('AutoDebetSaldo: Tidak ada kandidat tagihan.');
            return Command::SUCCESS;
        }

        $successCount = 0;
        $skippedInsufficient = 0;
        $skippedNotEligible = 0;
        $failCount = 0;

        foreach ($unpaidBills as $bill) {
            $pelanggan = $bill->pelanggan;
            if (!$pelanggan) {
                continue;
            }

            // Cek kelayakan waktu:
            // 1) Sudah melewati / masuk jendela H-x sebelum jatuh tempo (sesuai pengaturan umum)
            // 2) Atau sudah terkirim WA blast dan jatuh temponya tidak lebih dari H-x / bulan berjalan
            $isEligible = false;
            $dueDateStr = !empty($bill->jatuh_tempo) ? Carbon::parse($bill->jatuh_tempo)->toDateString() : null;

            if ($tipe === 'tanggal_tetap') {
                if ($bill->bulan_tahun === $currentPeriod && ($todayDay >= $autoDate || $bill->terkirim === 'terkirim')) {
                    $isEligible = true;
                } elseif ($dueDateStr !== null && $dueDateStr <= $targetDueDate) {
                    $isEligible = true;
                }
            } else {
                // tanggal_pasang (atau per jatuh tempo)
                if ($dueDateStr !== null && $dueDateStr <= $targetDueDate) {
                    $isEligible = true;
                } elseif ($bill->terkirim === 'terkirim' && ($dueDateStr === null || $dueDateStr <= $today->copy()->addDays(max(5, $autoHMinus))->toDateString())) {
                    $isEligible = true;
                }
            }

            if (!$isEligible) {
                $skippedNotEligible++;
                continue;
            }

            // Cek saldo awal cepat sebelum lock
            if ((int) ($pelanggan->saldo ?? 0) < (int) $bill->jml_bayar) {
                $skippedInsufficient++;
                continue;
            }

            try {
                $paidTagihan = null;
                $lockedPelanggan = null;

                DB::transaction(function () use ($bill, &$paidTagihan, &$lockedPelanggan) {
                    $lockedPelanggan = Pelanggan::lockForUpdate()->find($bill->id_pelanggan);
                    $lockedBill = Tagihan::lockForUpdate()->find($bill->id_tagihan);

                    if (!$lockedPelanggan || !$lockedBill) {
                        return;
                    }

                    // Pastikan masih belum lunas
                    if ((string) $lockedBill->status_bayar === '1') {
                        return;
                    }

                    $nominal = (int) $lockedBill->jml_bayar;
                    $saldoAwal = (int) ($lockedPelanggan->saldo ?? 0);

                    if ($nominal <= 0 || $saldoAwal < $nominal) {
                        return;
                    }

                    $saldoAkhir = $saldoAwal - $nominal;
                    $lockedPelanggan->update(['saldo' => $saldoAkhir]);

                    // Generate no_invoice jika belum ada
                    $noInvoice = $lockedBill->no_invoice;
                    if (empty($noInvoice)) {
                        $lastInv = DB::table('tb_tagihan')
                            ->whereNotNull('no_invoice')
                            ->where('no_invoice', '<>', '')
                            ->orderBy('id_tagihan', 'desc')
                            ->value('no_invoice');
                        $urut = $lastInv ? (int) substr($lastInv, 0, 5) : 0;
                        $noInvoice = str_pad($urut + 1, 5, '0', STR_PAD_LEFT) . '.BLR.MST.';
                    }

                    $tglBayar = date('Y-m-d');

                    $lockedBill->update([
                        'status_bayar' => 1,
                        'terbayar' => $nominal,
                        'bayar_saldo' => $nominal,
                        'bayar_non_saldo' => 0,
                        'tgl_bayar' => $tglBayar,
                        'waktu_bayar' => now()->format('Y-m-d H:i:s'),
                        'user_id' => null,
                        'no_invoice' => $noInvoice,
                        'metode_pembayaran' => 'Autodebet Saldo',
                        'blokir_status' => null,
                    ]);

                    // Catat mutasi saldo
                    $periodeLabel = $lockedBill->bulan_tahun;
                    if (is_string($periodeLabel) && strlen($periodeLabel) === 6) {
                        $periodeLabel = substr($periodeLabel, 0, 2) . '-' . substr($periodeLabel, 2, 4);
                    }

                    SaldoMutasi::create([
                        'id_pelanggan' => $lockedPelanggan->id_pelanggan,
                        'tipe' => 'keluar',
                        'jumlah' => $nominal,
                        'saldo_awal' => $saldoAwal,
                        'saldo_akhir' => $saldoAkhir,
                        'kategori' => 'autodebet',
                        'keterangan' => "Autodebet Saldo Tagihan Periode {$periodeLabel} (Invoice: {$noInvoice})",
                        'reference_id' => 'AUTODEBET-' . $lockedBill->id_tagihan . '-' . date('YmdHis'),
                        'created_by' => null,
                    ]);

                    // Update jatuh tempo pelanggan & sinkron tagihan berikutnya
                    $tagihanService = app(TagihanService::class);
                    $nextJatuhTempo = $tagihanService->calculateNextJatuhTempo($lockedPelanggan, [$lockedBill]);
                    $lockedPelanggan->update(['jatuh_tempo' => $nextJatuhTempo]);
                    $tagihanService->syncUpcomingUnpaidDueDate((int) $lockedPelanggan->id_pelanggan, $nextJatuhTempo);

                    // Catat di tb_kas jika belum ada
                    $existsInKas = DB::table('tb_kas')->where('id_tagihan', $lockedBill->id_tagihan)->exists();
                    if (!$existsInKas) {
                        $paket = DB::table('tb_paket')->where('id_paket', $lockedPelanggan->paket)->first();
                        $namaPaket = $paket ? $paket->nama_paket : '-';
                        $ket = "[AUTODEBET SALDO] Pembayaran Internet AN. " . $lockedPelanggan->nama_pelanggan . ", Paket " . $namaPaket;

                        DB::table('tb_kas')->insert([
                            'tgl_kas' => $tglBayar,
                            'keterangan' => $ket,
                            'penerimaan' => $nominal,
                            'bayar_saldo' => $nominal,
                            'jenis_kas' => 'saldo',
                            'is_saldo' => 1,
                            'id_tagihan' => $lockedBill->id_tagihan,
                            'status' => 1,
                        ]);

                        Tagihan::allocateMitraCommission($lockedBill->id_tagihan);
                    }

                    $paidTagihan = $lockedBill;
                });

                if ($paidTagihan && $lockedPelanggan) {
                    $successCount++;
                    $this->info("Autodebet berhasil: {$lockedPelanggan->nama_pelanggan} (Tagihan #{$paidTagihan->id_tagihan}, Rp " . number_format($paidTagihan->jml_bayar, 0, ',', '.') . ")");
                    Log::info("AutoDebetSaldo: Berhasil autodebet pelanggan #{$lockedPelanggan->id_pelanggan} ({$lockedPelanggan->nama_pelanggan}), tagihan #{$paidTagihan->id_tagihan}, nominal {$paidTagihan->jml_bayar}");

                    // Unblock Mikrotik jika terisolir
                    $this->unblockCustomerIfNeeded($lockedPelanggan);
                } else {
                    $skippedInsufficient++;
                }
            } catch (\Throwable $e) {
                $failCount++;
                $this->error("Gagal autodebet tagihan #{$bill->id_tagihan}: " . $e->getMessage());
                Log::error("AutoDebetSaldo Error tagihan #{$bill->id_tagihan}: " . $e->getMessage());
            }
        }

        $this->info("Autodebet selesai. Berhasil: {$successCount}, Saldo Kurang: {$skippedInsufficient}, Belum Jatuh Tempo/Blast: {$skippedNotEligible}, Gagal: {$failCount}");
        Log::info("AutoDebetSaldo: Selesai. Berhasil={$successCount}, SaldoKurang={$skippedInsufficient}, BelumEligible={$skippedNotEligible}, Gagal={$failCount}");

        return Command::SUCCESS;
    }

    private function unblockCustomerIfNeeded(Pelanggan $pelanggan): void
    {
        try {
            $currentPeriod = now()->format('mY');
            $currentBill = DB::table('tb_tagihan')
                ->where('id_pelanggan', $pelanggan->id_pelanggan)
                ->where('bulan_tahun', $currentPeriod)
                ->first();

            if ($currentBill && $currentBill->status_bayar != 1 && !empty($currentBill->jatuh_tempo)) {
                if (Carbon::parse($currentBill->jatuh_tempo)->isPast()) {
                    return;
                }
            }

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
                    } elseif ($user) {
                        $paket = DB::table('tb_paket')->where('id_paket', $pelanggan->paket)->first();
                        $profile = $paket ? $paket->id_pmikrotik : 'default';

                        $secrets = $API->comm('/ppp/secret/print', ['?name' => $ip_address]);
                        if (!empty($secrets)) {
                            $secret = $secrets[0];
                            $currentProfile = $secret['profile'] ?? '';
                            $isDisabled = ($secret['disabled'] ?? 'false') === 'true';
                            if ($currentProfile === 'pppoe-isolir' || $isDisabled) {
                                $API->comm('/ppp/secret/set', [
                                    'numbers' => $ip_address,
                                    'profile' => $profile,
                                ]);
                                $API->comm('/ppp/secret/enable', ['numbers' => $ip_address]);

                                $activeConnections = $API->comm('/ppp/active/print', ['?name' => $ip_address]);
                                foreach ($activeConnections as $conn) {
                                    $API->comm('/ppp/active/remove', ['.id' => $conn['.id']]);
                                }
                            }
                        }
                    }
                    $API->disconnect();
                    DB::table('tb_tagihan')->where('id_pelanggan', $pelanggan->id_pelanggan)->update(['blokir_status' => null]);
                }
            }
        } catch (\Throwable $e) {
            Log::error('AutoDebetSaldo Mikrotik Unblock Error: ' . $e->getMessage());
        }
    }
}
