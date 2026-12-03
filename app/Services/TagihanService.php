<?php

namespace App\Services;

use App\Models\Pelanggan;
use App\Models\Tagihan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TagihanService
{
    private const UNPAID_STATUS = [0, '0', 'belum', '', 2, '2'];
    private const NON_PIUTANG_UNPAID_STATUS = [0, '0', 'belum', ''];

    /**
     * Tagihan bulan depan hanya ditampilkan jika jatuh_tempo <= tanggal ini di bulan depan.
     * Contoh: jatuh_tempo 1-5 Desember saat ini masih November → tagihan Des ditampilkan.
     */
    private const EARLY_DUE_DAY_LIMIT = 5;

    public function getPelangganIdsByPhone(?string $noTelp): array
    {
        return Pelanggan::getIdsBySamePhone($noTelp);
    }

    public function applyUnpaidFilter(Builder $query, bool $includePiutang = true): Builder
    {
        $statuses = $includePiutang ? self::UNPAID_STATUS : self::NON_PIUTANG_UNPAID_STATUS;
        return $query->where(function (Builder $builder) use ($statuses) {
            $builder->whereNull('status_bayar')
                ->orWhereIn('status_bayar', $statuses);
        });
    }

    /**
     * Cek apakah jatuh_tempo tagihan ini memenuhi syarat "early due"
     * (jatuh di tanggal 1-5 bulan depan sehingga boleh tampil di bulan ini).
     */
    private function isNextMonthEarlyDue(?string $jatuhTempo, string $nextMonthStr): bool
    {
        if (!$jatuhTempo) {
            return false;
        }
        try {
            $dt = Carbon::parse($jatuhTempo);
            // nextMonthStr format: 'mY' misal '122026' (m bisa 1 atau 2 digit)
            $nmMonth = (int) substr($nextMonthStr, 0, strlen($nextMonthStr) - 4);
            $nmYear  = (int) substr($nextMonthStr, -4);
            return $dt->year === $nmYear
                && $dt->month === $nmMonth
                && $dt->day <= self::EARLY_DUE_DAY_LIMIT;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Hitung target bulan ini dan bulan berikutnya dengan aman (menghindari bug akhir bulan tgl 29-31).
     *
     * @return array{0: string, 1: string} [targetMonth, nextMonthStr]
     */
    private function resolveMonthWindow(?string $currentMonth = null): array
    {
        if ($currentMonth && preg_match('/^\d{6}$/', $currentMonth)) {
            $baseDate = Carbon::createFromFormat('mY', $currentMonth)->startOfMonth();
        } else {
            $baseDate = Carbon::now()->startOfMonth();
        }

        return [
            $baseDate->format('mY'),
            $baseDate->copy()->addMonth()->format('mY'),
        ];
    }

    public function sumUnpaidBulanIni(array $pelangganIds, ?string $currentMonth = null): int
    {
        if ($pelangganIds === []) {
            return 0;
        }

        [$targetMonth, $nextMonthStr] = $this->resolveMonthWindow($currentMonth);

        // Ambil keduanya lalu filter early-due di PHP (exclude piutang status_bayar = 2 agar tidak terhitung ganda dengan sumPiutang)
        return (int) $this->applyUnpaidFilter(
            Tagihan::whereIn('id_pelanggan', $pelangganIds)
                ->whereIn('bulan_tahun', [$targetMonth, $nextMonthStr])
                ->where(function (Builder $query) {
                    $query->where('manual_invoice', 0)
                        ->orWhereNull('manual_invoice');
                }),
            false
        )
        ->get()
        ->filter(function (Tagihan $inv) use ($targetMonth, $nextMonthStr) {
            if ($inv->bulan_tahun === $targetMonth) return true;
            return $this->isNextMonthEarlyDue($inv->jatuh_tempo, $nextMonthStr);
        })
        ->sum(fn($inv) => max(0, ($inv->jml_bayar ?? 0) - ($inv->terbayar ?? 0)));
    }

    public function sumPiutang(array $pelangganIds): int
    {
        if ($pelangganIds === []) return 0;
        return (int) $this->applyUnpaidFilter(
            Tagihan::whereIn('id_pelanggan', $pelangganIds)->where('status_bayar', 2)
        )->sum(DB::raw('COALESCE(jml_bayar, 0) - COALESCE(terbayar, 0)'));
    }

    public function sumUnpaidManual(array $pelangganIds): int
    {
        if ($pelangganIds === []) {
            return 0;
        }

        // Exclude piutang (status_bayar = 2) agar tidak terhitung ganda dengan sumPiutang
        return (int) $this->applyUnpaidFilter(
            Tagihan::whereIn('id_pelanggan', $pelangganIds)
                ->where('manual_invoice', 1),
            false
        )->sum(DB::raw('COALESCE(jml_bayar, 0) - COALESCE(terbayar, 0)'));
    }

    public function sumTotalUnpaid(array $pelangganIds, ?string $currentMonth = null): int
    {
        return (int) $this->getUnpaidInvoices($pelangganIds, $currentMonth)->sum('amount');
    }

    public function getUnpaidInvoices(array $pelangganIds, ?string $currentMonth = null): Collection
    {
        if ($pelangganIds === []) {
            return collect();
        }

        [$targetMonth, $nextMonthStr] = $this->resolveMonthWindow($currentMonth);
        $allowedMonths = array_unique([$targetMonth, $nextMonthStr]);

        // Ambil tagihan reguler bulan ini & bulan depan, lalu filter early-due di PHP
        return $this->applyUnpaidFilter(
            Tagihan::with('pelanggan')
                ->whereIn('id_pelanggan', $pelangganIds)
                ->where(function (Builder $query) use ($allowedMonths) {
                    $query->where(function (Builder $q) use ($allowedMonths) {
                        // Tagihan reguler
                        $q->where(function (Builder $inner) {
                            $inner->where('manual_invoice', 0)
                                  ->orWhereNull('manual_invoice');
                        })
                        ->whereIn('bulan_tahun', $allowedMonths);
                    })
                    // Invoice manual: semua yang belum lunas
                    ->orWhere('manual_invoice', 1)
                    // Piutang (cicilan)
                    ->orWhere('status_bayar', 2);
                })
        )
            ->orderBy('id_pelanggan')
            ->orderBy('bulan_tahun')
            ->get()
            ->filter(function (Tagihan $invoice) use ($targetMonth, $nextMonthStr) {
                // Piutang & invoice manual: selalu tampilkan
                if ((int) $invoice->manual_invoice === 1 || (string) $invoice->status_bayar === '2') {
                    return true;
                }
                // Tagihan bulan ini: selalu tampilkan
                if ($invoice->bulan_tahun === $targetMonth) {
                    return true;
                }
                // Tagihan bulan depan: hanya jika jatuh_tempo di tanggal 1-5 bulan depan
                if ($invoice->bulan_tahun === $nextMonthStr) {
                    return $this->isNextMonthEarlyDue($invoice->jatuh_tempo, $nextMonthStr);
                }
                return false;
            })
            ->map(function (Tagihan $invoice) {
                $amount = (int) max(0, ($invoice->jml_bayar ?? 0) - ($invoice->terbayar ?? 0));
                $monthYear = $invoice->bulan_tahun;

                if (is_string($monthYear) && strlen($monthYear) === 6) {
                    $monthYear = substr($monthYear, 0, 2) . '/' . substr($monthYear, 2);
                }

                return [
                    'id'             => $invoice->id_tagihan,
                    'month_year'     => $monthYear,
                    'amount'         => $amount,
                    'item'           => $invoice->item_tagihan ?: 'Tagihan Internet',
                    'nama_pelanggan' => $invoice->pelanggan?->nama_pelanggan,
                    'manual_invoice' => (bool) $invoice->manual_invoice,
                ];
            })
            ->filter(fn($item) => $item['amount'] > 0)
            ->values();
    }

    /**
     * Hitung jatuh tempo bulan berikutnya dengan aman saat tagihan dibayar.
     * Menghindari bug PHP modify('+1 Month') pada tanggal 29/30/31 dan mencegah loncat 2 bulan.
     *
     * @param  object|null  $pelanggan
     * @param  iterable     $paidTagihans  Koleksi/array tagihan yang dibayar
     * @param  object|null  $settings
     */
    public function calculateNextJatuhTempo(?object $pelanggan, iterable $paidTagihans, ?object $settings = null, ?Carbon $now = null): string
    {
        $now = $now ?: Carbon::now();
        $settings = $settings ?: DB::table('tb_profile')->first();
        $tipe = $settings->tipe_jatuh_tempo ?? 'tanggal_tetap';
        $defaultHari = (int) ($settings->hari_jatuh_tempo ?? 10);
        $adjustLate = (int) ($settings->adjust_due_date_late ?? 0);

        $paidCollection = collect($paidTagihans)->filter();
        // Prioritaskan tagihan reguler terbaru (berdasarkan tahun+bulan) untuk menentukan bulan basis
        $latestRegular = $paidCollection
            ->filter(fn($t) => (int) ($t->manual_invoice ?? 0) === 0 && is_string($t->bulan_tahun ?? null) && preg_match('/^\d{6}$/', $t->bulan_tahun))
            ->sortByDesc(fn($t) => substr($t->bulan_tahun, 2, 4) . substr($t->bulan_tahun, 0, 2))
            ->first();

        $referenceTagihan = $latestRegular ?: $paidCollection->first();
        $refJatuhTempo = ($pelanggan->jatuh_tempo ?? null) ?: ($referenceTagihan->jatuh_tempo ?? null);

        $dueDay = $defaultHari;
        if ($tipe === 'tanggal_tetap') {
            $dueDay = $defaultHari;
        } elseif (!empty($refJatuhTempo)) {
            $dueDay = (int) date('d', strtotime($refJatuhTempo));
        } elseif ($tipe === 'tanggal_pasang' && !empty($pelanggan->tgl_pemasangan)) {
            $dueDay = (int) date('d', strtotime($pelanggan->tgl_pemasangan));
        }

        $todayStr = $now->format('Y-m-d');
        $billDueStr = !empty($referenceTagihan->jatuh_tempo)
            ? date('Y-m-d', strtotime($referenceTagihan->jatuh_tempo))
            : (!empty($refJatuhTempo) ? date('Y-m-d', strtotime($refJatuhTempo)) : null);

        $isLate = $billDueStr && $todayStr > $billDueStr;

        // Jika telat/terisolir pada mode tanggal_pasang & adjust_due_date_late aktif:
        // tanggal jatuh tempo bergeser ke tanggal bayar hari ini, dan siklus bulan dihitung dari bulan bayar (+1 bulan)
        if ($tipe !== 'tanggal_tetap' && $isLate && $adjustLate === 1) {
            $dueDay = (int) $now->day;
            $baseMonth = $now->copy()->startOfMonth();
        } elseif ($latestRegular) {
            $baseMonth = Carbon::createFromFormat('mY', $latestRegular->bulan_tahun)->startOfMonth();
        } elseif (!empty($refJatuhTempo) && $todayStr < date('Y-m-d', strtotime($refJatuhTempo))) {
            $baseMonth = Carbon::parse($refJatuhTempo)->startOfMonth();
        } else {
            $baseMonth = $now->copy()->startOfMonth();
        }

        $nextMonth = $baseMonth->copy()->addMonth();
        $daysInMonth = $nextMonth->daysInMonth;
        if ($dueDay > $daysInMonth) {
            $dueDay = $daysInMonth;
        }

        return sprintf('%04d-%02d-%02d 23:59:00', $nextMonth->year, $nextMonth->month, $dueDay);
    }

    /**
     * Jika tagihan reguler untuk bulan jatuh tempo berikutnya sudah ter-generate dan belum lunas,
     * sinkronkan tanggal jatuh_tempo tagihan tersebut agar sama dengan tb_pelanggan.
     */
    public function syncUpcomingUnpaidDueDate(int $idPelanggan, string $nextJatuhTempo): void
    {
        $nextMonthYear = date('mY', strtotime($nextJatuhTempo));
        DB::table('tb_tagihan')
            ->where('id_pelanggan', $idPelanggan)
            ->where('bulan_tahun', $nextMonthYear)
            ->where(function ($q) {
                $q->whereNull('manual_invoice')->orWhere('manual_invoice', 0);
            })
            ->where(function ($q) {
                $q->whereNull('status_bayar')->orWhereIn('status_bayar', [0, '0', 'belum', '']);
            })
            ->update(['jatuh_tempo' => $nextJatuhTempo]);
    }

    /**
     * Ambil daftar tagihan pelanggan yang berstatus "Buka Sementara"
     * (belum bayar bulan ini/lalu, belum melunasi bulan berjalan, sudah lewat jatuh tempo, dan tidak terblokir).
     */
    public function getBukaSementaraTagihans(array $allowedPelangganIds, ?array $liveBlockedClientIds = null): Collection
    {
        if ($allowedPelangganIds === []) {
            return collect();
        }

        $now = Carbon::now();
        $currentPeriod = $now->copy()->format('mY');
        $lastMonthPeriod = $now->copy()->startOfMonth()->subMonth()->format('mY');

        // Pelanggan yang sudah bayar tagihan reguler bulan ini tidak dihitung Buka Sementara
        $paidCurrentMonthIds = Tagihan::whereIn('id_pelanggan', $allowedPelangganIds)
            ->where('bulan_tahun', $currentPeriod)
            ->where(function (Builder $q) {
                $q->whereNull('manual_invoice')->orWhere('manual_invoice', 0);
            })
            ->whereIn('status_bayar', [1, 2, '1', '2'])
            ->pluck('id_pelanggan')
            ->unique()
            ->flip()
            ->all();

        // Jika live Mikrotik tidak tersedia, fallback ke blokir_status = 1 di DB
        $blockedIdsMap = $liveBlockedClientIds !== null
            ? array_flip($liveBlockedClientIds)
            : Tagihan::whereIn('id_pelanggan', $allowedPelangganIds)
                ->whereIn('bulan_tahun', [$currentPeriod, $lastMonthPeriod])
                ->where('blokir_status', 1)
                ->pluck('id_pelanggan')
                ->unique()
                ->flip()
                ->all();

        $candidates = Tagihan::with(['pelanggan.paketDetail', 'pelanggan.users'])
            ->whereIn('id_pelanggan', $allowedPelangganIds)
            ->whereIn('bulan_tahun', [$currentPeriod, $lastMonthPeriod])
            ->where(function (Builder $q) {
                $q->whereNull('manual_invoice')->orWhere('manual_invoice', 0);
            })
            ->where(function (Builder $q) {
                $q->whereNull('status_bayar')->orWhereIn('status_bayar', [0, '0', 'belum', '']);
            })
            ->where(function (Builder $q) {
                $q->whereNull('blokir_status')->orWhere('blokir_status', '!=', 1);
            })
            ->orderBy('jatuh_tempo', 'asc')
            ->get();

        return $candidates->filter(function (Tagihan $tx) use ($now, $paidCurrentMonthIds, $blockedIdsMap) {
            $pid = $tx->id_pelanggan;
            if (!$pid || isset($paidCurrentMonthIds[$pid]) || isset($blockedIdsMap[$pid])) {
                return false;
            }

            $dueDate = null;
            if (!empty($tx->jatuh_tempo)) {
                try {
                    $dueDate = Carbon::parse($tx->jatuh_tempo);
                } catch (\Throwable $e) {
                    $dueDate = null;
                }
            } elseif ($tx->pelanggan && !empty($tx->pelanggan->jatuh_tempo) && is_string($tx->bulan_tahun) && strlen($tx->bulan_tahun) === 6) {
                $day = date('d', strtotime($tx->pelanggan->jatuh_tempo));
                $month = substr($tx->bulan_tahun, 0, 2);
                $year = substr($tx->bulan_tahun, 2);
                try {
                    $dueDate = Carbon::createFromFormat('Y-m-d H:i:s', "$year-$month-$day 23:59:00");
                } catch (\Throwable $e) {
                    $dueDate = null;
                }
            }

            return $dueDate !== null && $dueDate->lt($now);
        })
        ->unique('id_pelanggan')
        ->values();
    }
}
