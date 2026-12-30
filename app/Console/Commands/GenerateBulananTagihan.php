<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Pelanggan;
use App\Models\Tagihan;

class GenerateBulananTagihan extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:generate-bulanan-tagihan {--month= : Bulan format MM} {--year= : Tahun format YYYY} {--only-type= : Batasi generate hanya jika tipe jatuh tempo sistem sesuai (tanggal_pasang / tanggal_tetap)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate regular monthly bills for customers';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $bulan = str_pad((string) ((int) ($this->option('month') ?: date('m'))), 2, '0', STR_PAD_LEFT);
        $tahun = (string) ((int) ($this->option('year') ?: date('Y')));
        $bulantahun = $bulan . $tahun;

        // Global billing settings
        $settings = DB::table('tb_profile')->first();
        $tipe = $settings->tipe_jatuh_tempo ?? 'tanggal_tetap';
        $default_hari = $settings->hari_jatuh_tempo ?? 10;
        $sistem = $settings->sistem_billing ?? 'prabayar';

        // Validasi filter tipe jika dioperasikan khusus (misal: hanya untuk sistem tanggal_pasang di tgl 25)
        $onlyType = $this->option('only-type');
        if ($onlyType && $onlyType !== $tipe) {
            $this->info("Generate tagihan dilewati: Pengaturan tipe jatuh tempo sistem adalah '{$tipe}', sedangkan job ini khusus untuk '{$onlyType}'.");
            Log::info("GenerateBulananTagihan: Skipped. System billing type is '{$tipe}', expected '{$onlyType}'.");
            return Command::SUCCESS;
        }

        $this->info("Starting billing generation for period: {$bulan}-{$tahun} ({$bulantahun}) [Tipe: {$tipe}]...");
        Log::info("GenerateBulananTagihan: Starting monthly billing generation for period: {$bulantahun} [Tipe: {$tipe}]");

        // PPN settings from tb_profile
        $ppn_aktif = (($settings->tax_ppn_status ?? 'tidak') === 'aktif') && (($settings->tax_ppn_charged ?? 'ya') === 'ya');
        $global_ppn_rate = (double)($settings->tax_ppn_rate ?? 11.00) / 100;

        // Find customers who do not have a regular monthly bill for this month-year
        $pelanggans = Pelanggan::with('paketDetail')
            ->whereNotExists(function ($query) use ($bulantahun) {
                $query->select(DB::raw(1))
                    ->from('tb_tagihan')
                    ->whereColumn('tb_tagihan.id_pelanggan', 'tb_pelanggan.id_pelanggan')
                    ->where('tb_tagihan.bulan_tahun', $bulantahun)
                    ->where(function ($q) {
                        $q->whereNull('tb_tagihan.manual_invoice')
                          ->orWhere('tb_tagihan.manual_invoice', 0);
                    });
            })
            ->get();

        if ($pelanggans->isEmpty()) {
            $this->info('No eligible customers found for this period. All bills might already be generated.');
            Log::info("GenerateBulananTagihan: No eligible customers found for period: {$bulantahun}");
            return Command::SUCCESS;
        }

        $generated = 0;

        foreach ($pelanggans as $plg) {
            try {
            // Cek apakah pelanggan sedang dalam masa promo aktif pada bulan & tahun target
            $activePromo = \App\Models\Promo::getActivePromoForPeriod($plg->id_pelanggan, $bulan, $tahun);

            if ($activePromo) {
                $total_tagihan = $activePromo->nominal_tagihan;
            } else {
                $harga_paket = $plg->paketDetail->harga ?? 0;
                $ppn_rate = $plg->paketDetail->ppn ?? 0;

                if ($ppn_rate <= 0) {
                    $ppn_rate = $global_ppn_rate;
                } else if ($ppn_rate > 1) {
                    $ppn_rate = $ppn_rate / 100;
                }
                
                if ($ppn_aktif) {
                    $total_tagihan = $harga_paket + ($harga_paket * $ppn_rate);
                } else {
                    $total_tagihan = $harga_paket;
                }
            }

            $isFreePackage = ($plg->paketDetail && (
                (int)($plg->paketDetail->harga ?? 0) === 0 || 
                strtolower(trim($plg->paketDetail->nama_paket ?? '')) === 'free'
            ));

            // Lewati hanya jika tagihan <= 0 dan bukan promo aktif dan bukan paket Free
            if ($total_tagihan <= 0 && !$activePromo && !$isFreePackage) {
                continue;
            }

            // Calculate due date (jatuh tempo)
            $target_date = \Carbon\Carbon::create((int)$tahun, (int)$bulan, 1);
            
            // Jika pascabayar, jatuh tempo adalah di bulan selanjutnya (+1 bulan)
            if ($sistem === 'pascabayar') {
                $target_date->addMonth();
            }

            $due_year = $target_date->year;
            $due_month = $target_date->month;

            $due_day = $default_hari;
            if ($tipe === 'tanggal_tetap') {
                $due_day = $default_hari;
            } elseif (!empty($plg->jatuh_tempo)) {
                $due_day = (int) date('d', strtotime($plg->jatuh_tempo));
            } elseif ($tipe === 'tanggal_pasang' && !empty($plg->tgl_pemasangan)) {
                $due_day = (int) date('d', strtotime($plg->tgl_pemasangan));
            }

            // Cari jumlah hari maksimum di bulan target
            $days_in_month = (int) date('t', strtotime($due_year . '-' . sprintf('%02d', $due_month) . '-01'));
            if ($due_day > $days_in_month) {
                $due_day = $days_in_month;
            }

            $tgl_jatuh_tempo = sprintf('%04d-%02d-%02d 23:59:00', $due_year, $due_month, $due_day);

            DB::transaction(function () use ($plg, $bulantahun, $total_tagihan, $tgl_jatuh_tempo, $activePromo, $isFreePackage, $due_year, $due_month, $due_day) {
                $isFree = $isFreePackage || ((int)$total_tagihan === 0);
                $status_bayar = ($activePromo || $isFree) ? 1 : null;
                $terbayar = $activePromo ? $total_tagihan : ($isFree ? 0 : null);
                $waktu_bayar = ($activePromo || $isFree) ? now()->format('Y-m-d H:i:s') : null;
                $metode_pembayaran = $isFree ? 'Free' : ($activePromo ? 'Promo' : null);

                // Buat no invoice otomatis jika lunas
                $no_invoice = null;
                if ($status_bayar == 1) {
                    $latestInvoice = DB::table('tb_tagihan')->orderBy('no_invoice', 'desc')->first();
                    $no_spt = $latestInvoice ? $latestInvoice->no_invoice : '00000.BLR.MST.';
                    $urut = (int) substr($no_spt, 0, 5);
                    $no_invoice = str_pad($urut + 1, 5, '0', STR_PAD_LEFT) . '.BLR.MST.';
                }

                // Insert bill
                DB::table('tb_tagihan')->insert([
                    'id_pelanggan' => $plg->id_pelanggan,
                    'bulan_tahun' => $bulantahun,
                    'jml_bayar' => $isFree ? 0 : $total_tagihan,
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

                // Update customer due date (jangan menimpa jika masih ada tagihan reguler sebelumnya yang belum lunas)
                $nextCustomerDue = $tgl_jatuh_tempo;
                if ((int) $status_bayar === 1) {
                    $nextDueMonth = \Carbon\Carbon::create((int)$due_year, (int)$due_month, 1)->addMonth();
                    $clampedDay = min($due_day, $nextDueMonth->daysInMonth);
                    $nextCustomerDue = sprintf('%04d-%02d-%02d 23:59:00', $nextDueMonth->year, $nextDueMonth->month, $clampedDay);
                }

                $earliestUnpaid = DB::table('tb_tagihan')
                    ->where('id_pelanggan', $plg->id_pelanggan)
                    ->where(function ($q) {
                        $q->whereNull('status_bayar')
                          ->orWhereIn('status_bayar', [0, '0', 'belum', '']);
                    })
                    ->where(function ($q) {
                        $q->whereNull('manual_invoice')
                          ->orWhere('manual_invoice', 0);
                    })
                    ->whereNotNull('jatuh_tempo')
                    ->orderBy('jatuh_tempo', 'asc')
                    ->first();

                if ($earliestUnpaid) {
                    $nextCustomerDue = $earliestUnpaid->jatuh_tempo;
                }

                DB::table('tb_pelanggan')
                    ->where('id_pelanggan', $plg->id_pelanggan)
                    ->update(['jatuh_tempo' => $nextCustomerDue]);
            });

            $generated++;
            } catch (\Throwable $e) {
                $this->error("Gagal generate tagihan untuk pelanggan #{$plg->id_pelanggan} ({$plg->nama_pelanggan}): " . $e->getMessage());
                Log::error("GenerateBulananTagihan Error pelanggan #{$plg->id_pelanggan} ({$plg->nama_pelanggan}): " . $e->getMessage());
            }
        }

        $this->info("Successfully generated {$generated} bills for period {$bulan}-{$tahun}.");
        Log::info("GenerateBulananTagihan: Successfully generated {$generated} bills for period {$bulantahun}");

        return Command::SUCCESS;
    }
}
