<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\KeluhanController;
use App\Http\Controllers\NetworkStatusController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});
Route::post('/payment/notification', [PaymentController::class, 'notification'])->name('payment.notification');
Route::post('/payment/duitku-callback', [PaymentController::class, 'duitkuCallback'])->name('payment.duitku_callback');

Route::middleware(['auth', 'client'])->group(function () {
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard/router-stats', [AuthController::class, 'getRouterStats'])->name('dashboard.router_stats');
    Route::get('/payment/detail', [PaymentController::class, 'detail'])->name('payment.detail');
    Route::get('/payment/invoice/{id}', [PaymentController::class, 'printInvoice'])->name('payment.invoice');
    Route::post('/payment/charge', [PaymentController::class, 'charge'])->name('payment.charge');
    Route::post('/payment/duitku-check', [PaymentController::class, 'duitkuCheckOrder'])->name('payment.duitku_check');
    Route::get('/jaringan/status', [NetworkStatusController::class, 'index'])->name('network.status');
    Route::post('/jaringan/status/wifi', [NetworkStatusController::class, 'updateWifi'])->name('network.wifi.update');
    Route::get('/laporan', [KeluhanController::class, 'index'])->name('keluhan.index');
    Route::get('/laporan/buat', [KeluhanController::class, 'create'])->name('keluhan.create');
    Route::post('/laporan/buat', [KeluhanController::class, 'store'])->name('keluhan.store');
    Route::get('/profil', [AuthController::class, 'profil'])->name('profile');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/saldo/topup-charge', [PaymentController::class, 'topupCharge'])->name('client.saldo.topup_charge');
    Route::post('/saldo/topup-finish', [PaymentController::class, 'topupFinish'])->name('client.saldo.topup_finish');
    Route::post('/payment/pay-saldo', [PaymentController::class, 'payWithFullSaldo'])->name('payment.pay_saldo');
    Route::get('/saldo/riwayat', [AuthController::class, 'riwayatSaldo'])->name('client.saldo.riwayat');
});

// Administrator Routes Group
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminPelangganController;
use App\Http\Controllers\Admin\AdminPaketController;
use App\Http\Controllers\Admin\AdminPromoController;
use App\Http\Controllers\Admin\AdminTransaksiController;
use App\Http\Controllers\Admin\AdminKasController;
use App\Http\Controllers\Admin\AdminSaldoController;
use App\Http\Controllers\Admin\AdminPiutangController;
use App\Http\Controllers\Admin\AdminRiwayatTransaksiController;
use App\Http\Controllers\Admin\AdminKeluhanController;
use App\Http\Controllers\Admin\AdminPenggunaController;
use App\Http\Controllers\Admin\AdminPengaturanController;
use App\Http\Controllers\Admin\AdminMonitoringController;
use App\Http\Controllers\Admin\AdminAcsController;
use App\Http\Controllers\Admin\AdminCustomPesanController;
use App\Http\Controllers\Admin\AdminOdcController;
use App\Http\Controllers\Admin\AdminOrderPemasanganController;
use App\Http\Controllers\Admin\AdminOdpController;
use App\Http\Controllers\Admin\AdminMapController;
use App\Http\Controllers\Admin\AdminOntController;
use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\AdminPengaturanClientController;
use App\Http\Controllers\Admin\AdminLogController;

Route::prefix('administrator')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
        Route::post('/login', [AdminAuthController::class, 'login'])->name('admin.login.post');
    });

    Route::middleware(['admin'])->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/dashboard', [AdminDashboardController::class, 'index']);
        
        // Halaman Lisensi Kadaluarsa / Belum Aktif
        Route::get('/unlicensed', [AdminPengaturanController::class, 'showUnlicensed'])->name('admin.unlicensed');
        Route::post('/unlicensed', [AdminPengaturanController::class, 'activateLicense'])->name('admin.unlicensed.activate');

        // CRUD Pelanggan
        Route::get('/pelanggan', [AdminPelangganController::class, 'index'])->name('admin.pelanggan.index');
        Route::get('/pelanggan/export', [AdminPelangganController::class, 'exportContacts'])->name('admin.pelanggan.export');
        Route::get('/pelanggan/mikrotik-secrets', [AdminPelangganController::class, 'getMikrotikSecrets'])->name('admin.pelanggan.mikrotik_secrets');
        Route::post('/pelanggan', [AdminPelangganController::class, 'store'])->name('admin.pelanggan.store');
        Route::post('/pelanggan/update', [AdminPelangganController::class, 'update'])->name('admin.pelanggan.update');
        Route::post('/pelanggan/delete', [AdminPelangganController::class, 'destroy'])->name('admin.pelanggan.destroy');
        Route::post('/pelanggan/check-phone', [AdminPelangganController::class, 'checkPhone'])->name('admin.pelanggan.check_phone');
        Route::post('/pelanggan/check-paid-current-month', [AdminPelangganController::class, 'checkPaidCurrentMonth'])->name('admin.pelanggan.check_paid_current_month');

        // CRUD Paket
        Route::get('/paket', [AdminPaketController::class, 'index'])->name('admin.paket.index');
        Route::get('/paket/get-mikrotik-profiles', [AdminPaketController::class, 'getMikrotikProfiles'])->name('admin.paket.get_mikrotik_profiles');
        Route::post('/paket', [AdminPaketController::class, 'store'])->name('admin.paket.store');
        Route::post('/paket/update', [AdminPaketController::class, 'update'])->name('admin.paket.update');
        Route::post('/paket/delete', [AdminPaketController::class, 'destroy'])->name('admin.paket.destroy');

        // CRUD Promo
        Route::get('/promo', [AdminPromoController::class, 'index'])->name('admin.promo.index');
        Route::get('/promo/riwayat', [AdminPromoController::class, 'history'])->name('admin.promo.history');
        Route::get('/promo/create', [AdminPromoController::class, 'create'])->name('admin.promo.create');
        Route::post('/promo', [AdminPromoController::class, 'store'])->name('admin.promo.store');
        Route::post('/promo/delete/{id}', [AdminPromoController::class, 'destroy'])->name('admin.promo.destroy');

        // CRUD ONT / Perangkat
        Route::get('/ont', [AdminOntController::class, 'index'])->name('admin.ont.index');
        Route::post('/ont', [AdminOntController::class, 'store'])->name('admin.ont.store');
        Route::post('/ont/update', [AdminOntController::class, 'update'])->name('admin.ont.update');
        Route::post('/ont/delete', [AdminOntController::class, 'destroy'])->name('admin.ont.destroy');

        // Transaksi Pembayaran
        Route::get('/transaksi', [AdminTransaksiController::class, 'index'])->name('admin.transaksi.index');
        Route::get('/transaksi/pembayaran-json', [AdminTransaksiController::class, 'pembayaranJson'])->name('admin.transaksi.pembayaran_json');
        Route::get('/transaksi/generate', [AdminTransaksiController::class, 'showGenerate'])->name('admin.transaksi.show_generate');
        Route::post('/transaksi/generate', [AdminTransaksiController::class, 'generate'])->name('admin.transaksi.generate');
        Route::post('/transaksi/bayar', [AdminTransaksiController::class, 'bayar'])->name('admin.transaksi.bayar');
        Route::post('/transaksi/set-piutang', [AdminTransaksiController::class, 'setPiutang'])->name('admin.transaksi.set_piutang');
        Route::post('/transaksi/batal', [AdminTransaksiController::class, 'batal'])->name('admin.transaksi.batal');
        Route::post('/transaksi/delete', [AdminTransaksiController::class, 'destroy'])->name('admin.transaksi.destroy');
        Route::post('/transaksi/blokir', [AdminTransaksiController::class, 'blokir'])->name('admin.transaksi.blokir');
        Route::post('/transaksi/unblokir', [AdminTransaksiController::class, 'unblokir'])->name('admin.transaksi.unblokir');
        Route::post('/transaksi/wa-notif', [AdminTransaksiController::class, 'sendNotif'])->name('admin.transaksi.notif');
        Route::post('/transaksi/wa-reminder', [AdminTransaksiController::class, 'sendReminder'])->name('admin.transaksi.notif_reminder');
        Route::post('/transaksi/manual', [AdminTransaksiController::class, 'storeManual'])->name('admin.transaksi.store_manual');
        Route::post('/transaksi/broadcast', [AdminTransaksiController::class, 'broadcast'])->name('admin.transaksi.broadcast');
        Route::post('/transaksi/reminder', [AdminTransaksiController::class, 'reminder'])->name('admin.transaksi.reminder');
        Route::post('/transaksi/bulk-blokir', [AdminTransaksiController::class, 'bulkBlokir'])->name('admin.transaksi.bulk_blokir');
        Route::get('/transaksi/print-invoice/{id}', [AdminTransaksiController::class, 'printInvoice'])->name('admin.transaksi.print_invoice');
        Route::get('/transaksi/print-receipt/{id}', [AdminTransaksiController::class, 'printReceipt'])->name('admin.transaksi.print_receipt');

        // Kas Masuk & Keluar
        Route::get('/kas', [AdminKasController::class, 'index'])->name('admin.kas.index');
        Route::get('/kas/print', [AdminKasController::class, 'printReport'])->name('admin.kas.print');
        Route::post('/kas', [AdminKasController::class, 'store'])->name('admin.kas.store');
        Route::post('/kas/update', [AdminKasController::class, 'update'])->name('admin.kas.update');
        Route::post('/kas/delete', [AdminKasController::class, 'destroy'])->name('admin.kas.destroy');

        // Top Up Saldo Pelanggan
        Route::get('/saldo', [AdminSaldoController::class, 'index'])->name('admin.saldo.index');
        Route::post('/saldo/topup', [AdminSaldoController::class, 'topup'])->name('admin.saldo.topup');
        Route::post('/saldo/run-autodebet', [AdminSaldoController::class, 'runAutodebet'])->name('admin.saldo.run_autodebet');
        Route::get('/saldo/history/{id_pelanggan}', [AdminSaldoController::class, 'customerHistory'])->name('admin.saldo.history');

        // Piutang
        Route::get('/piutang', [AdminPiutangController::class, 'index'])->name('admin.piutang.index');

        // Riwayat Transaksi
        Route::get('/riwayat-transaksi', [AdminRiwayatTransaksiController::class, 'index'])->name('admin.riwayat_transaksi.index');
        Route::get('/riwayat-transaksi/laporan', [AdminRiwayatTransaksiController::class, 'laporan'])->name('admin.riwayat_transaksi.laporan');

        // Keluhan
        Route::get('/keluhan', [AdminKeluhanController::class, 'index'])->name('admin.keluhan.index');
        Route::get('/keluhan/print', [AdminKeluhanController::class, 'printReport'])->name('admin.keluhan.print');
        Route::post('/keluhan/proses', [AdminKeluhanController::class, 'proses'])->name('admin.keluhan.proses');
        Route::post('/keluhan/selesai', [AdminKeluhanController::class, 'selesai'])->name('admin.keluhan.selesai');
        Route::post('/keluhan/teknisi-selesai', [AdminKeluhanController::class, 'teknisiSelesai'])->name('admin.keluhan.teknisi_selesai');
        Route::post('/keluhan/verifikasi', [AdminKeluhanController::class, 'verifikasi'])->name('admin.keluhan.verifikasi');
        Route::post('/keluhan/buat-tiket', [AdminKeluhanController::class, 'storeTicket'])->name('admin.keluhan.store_ticket');
        Route::get('/keluhan/gambar/{filename}', [AdminKeluhanController::class, 'showGambar'])->name('admin.keluhan.gambar');

        // Pengguna (tb_user)
        Route::get('/pengguna', [AdminPenggunaController::class, 'index'])->name('admin.pengguna.index');
        Route::post('/pengguna', [AdminPenggunaController::class, 'store'])->name('admin.pengguna.store');
        Route::post('/pengguna/update', [AdminPenggunaController::class, 'update'])->name('admin.pengguna.update');
        Route::post('/pengguna/delete', [AdminPenggunaController::class, 'destroy'])->name('admin.pengguna.destroy');
        Route::post('/ganti-password', [AdminPenggunaController::class, 'gantiPasswordSelf'])->name('admin.pengguna.ganti_password_self');

        // Pengaturan & Profile
        Route::get('/pengaturan', [AdminPengaturanController::class, 'index'])->name('admin.pengaturan.index');
        Route::post('/pengaturan/profile', [AdminPengaturanController::class, 'updateProfile'])->name('admin.pengaturan.profile');
        Route::post('/pengaturan/mikrotik', [AdminPengaturanController::class, 'updateMikrotik'])->name('admin.pengaturan.mikrotik');
        Route::post('/pengaturan/mikrotik/delete', [AdminPengaturanController::class, 'deleteMikrotik'])->name('admin.pengaturan.mikrotik.delete');
        Route::post('/pengaturan/token', [AdminPengaturanController::class, 'updateToken'])->name('admin.pengaturan.token');
        Route::post('/pengaturan/midtrans', [AdminPengaturanController::class, 'updateMidtrans'])->name('admin.pengaturan.midtrans');
        Route::post('/pengaturan/jatuh-tempo', [AdminPengaturanController::class, 'updateJatuhTempo'])->name('admin.pengaturan.jatuh_tempo');
        Route::post('/pengaturan/biaya-admin', [AdminPengaturanController::class, 'updateBiayaAdmin'])->name('admin.pengaturan.biaya_admin');
        Route::post('/pengaturan/license', [AdminPengaturanController::class, 'updateLicense'])->name('admin.pengaturan.license');
        Route::post('/pengaturan/tax-settings', [AdminPengaturanController::class, 'updateTaxSettings'])->name('admin.pengaturan.tax_settings');
        Route::get('/pengaturan/backup', [AdminPengaturanController::class, 'backupDb'])->name('admin.pengaturan.backup');

        // Pengaturan Client (Branch & Staff Access)
        Route::get('/pengaturan-client', [AdminPengaturanClientController::class, 'index'])->name('admin.pengaturan_client.index');
        Route::post('/branch/store', [AdminPengaturanClientController::class, 'storeBranch'])->name('admin.branch.store');
        Route::post('/branch/update', [AdminPengaturanClientController::class, 'updateBranch'])->name('admin.branch.update');
        Route::post('/branch/delete', [AdminPengaturanClientController::class, 'destroyBranch'])->name('admin.branch.destroy');
        Route::post('/sub-branch/store', [AdminPengaturanClientController::class, 'storeSubBranch'])->name('admin.sub_branch.store');
        Route::post('/sub-branch/update', [AdminPengaturanClientController::class, 'updateSubBranch'])->name('admin.sub_branch.update');
        Route::post('/sub-branch/delete', [AdminPengaturanClientController::class, 'destroySubBranch'])->name('admin.sub_branch.destroy');
        Route::post('/access/update', [AdminPengaturanClientController::class, 'updateAccess'])->name('admin.access.update');

        // Monitoring Mikrotik (Realtime, Active Clients, PPPoE Secrets, Profiles, Remote ONT)
        Route::get('/monitoring', [AdminMonitoringController::class, 'index'])->name('admin.monitoring.index');
        Route::get('/monitoring/buka-sementara', [AdminMonitoringController::class, 'bukaSementara'])->name('admin.monitoring.buka_sementara');
        Route::post('/monitoring/buka-sementara/blokir-semua', [AdminMonitoringController::class, 'blokirSemuaBukaSementara'])->name('admin.monitoring.buka_sementara.blokir_semua');
        Route::get('/monitoring/resources', [AdminMonitoringController::class, 'getResources'])->name('admin.monitoring.resources');
        Route::get('/monitoring/interfaces', [AdminMonitoringController::class, 'getInterfaces'])->name('admin.monitoring.interfaces');
        Route::post('/monitoring/traffic', [AdminMonitoringController::class, 'getTraffic'])->name('admin.monitoring.traffic');
        Route::get('/monitoring/logs', [AdminMonitoringController::class, 'getLogs'])->name('admin.monitoring.logs');
        Route::get('/monitoring/active', [AdminMonitoringController::class, 'activeClients'])->name('admin.monitoring.active');
        Route::post('/monitoring/active/disconnect', [AdminMonitoringController::class, 'disconnectActive'])->name('admin.monitoring.active.disconnect');
        // AJAX endpoint for remote ONT NAT update
        Route::post('/monitoring/active/remote', [AdminMonitoringController::class, 'remoteOnt'])->name('admin.monitoring.active.remote');
        Route::get('/monitoring/active/nat-settings', [AdminMonitoringController::class, 'getNatSettings'])->name('admin.monitoring.active.nat_settings');
        Route::post('/monitoring/active/update-nat', [AdminMonitoringController::class, 'updateNatSettings'])->name('admin.monitoring.active.update_nat');
        Route::get('/teknisi/clients', [AdminMonitoringController::class, 'teknisiClients'])->name('admin.teknisi.clients');

        Route::get('/monitoring/pppoe', [AdminMonitoringController::class, 'pppoeSecrets'])->name('admin.monitoring.pppoe');
        Route::post('/monitoring/pppoe/store', [AdminMonitoringController::class, 'storeSecret'])->name('admin.monitoring.pppoe.store');
        Route::post('/monitoring/pppoe/delete', [AdminMonitoringController::class, 'deleteSecret'])->name('admin.monitoring.pppoe.delete');

        Route::get('/monitoring/profiles', [AdminMonitoringController::class, 'pppoeProfiles'])->name('admin.monitoring.profiles');
        Route::post('/monitoring/profiles/store', [AdminMonitoringController::class, 'storeProfile'])->name('admin.monitoring.profiles.store');
        Route::post('/monitoring/profiles/delete', [AdminMonitoringController::class, 'deleteProfile'])->name('admin.monitoring.profiles.delete');

        // TR-069 ACS CPE Management
        Route::get('/tr069', [AdminAcsController::class, 'index'])->name('admin.tr069.index');
        Route::post('/tr069/link', [AdminAcsController::class, 'linkCustomer'])->name('admin.tr069.link');
        Route::post('/tr069/unlink', [AdminAcsController::class, 'unlinkCustomer'])->name('admin.tr069.unlink');
        Route::get('/tr069/detail/{id}', [AdminAcsController::class, 'detail'])->name('admin.tr069.detail');
        Route::post('/tr069/reboot', [AdminAcsController::class, 'reboot'])->name('admin.tr069.reboot');
        Route::post('/tr069/parameters', [AdminAcsController::class, 'setParameters'])->name('admin.tr069.parameters');
        Route::post('/tr069/connection-request', [AdminAcsController::class, 'triggerConnectionRequest'])->name('admin.tr069.cr');
        Route::post('/tr069/delete', [AdminAcsController::class, 'destroy'])->name('admin.tr069.destroy');
        Route::post('/tr069/auto-provision', [AdminAcsController::class, 'autoProvision'])->name('admin.tr069.autoprovision');
        Route::post('/tr069/auto-link', [AdminAcsController::class, 'autoLink'])->name('admin.tr069.autolink');

        // Custom Pesan WhatsApp Templates
        Route::get('/waba-chat', [App\Http\Controllers\Admin\AdminWabaChatController::class, 'index'])->name('admin.waba_chat.index');
        Route::get('/waba-chat/media', [App\Http\Controllers\Admin\AdminWabaChatController::class, 'fetchMedia'])->name('admin.waba_chat.media');
        Route::get('/waba-chat/load/{no_telp}', [App\Http\Controllers\Admin\AdminWabaChatController::class, 'loadMessages'])->name('admin.waba_chat.load');
        Route::get('/waba-chat/poll', [App\Http\Controllers\Admin\AdminWabaChatController::class, 'pollUpdates'])->name('admin.waba_chat.poll');
        Route::post('/waba-chat/reply', [App\Http\Controllers\Admin\AdminWabaChatController::class, 'reply'])->name('admin.waba_chat.reply');
        Route::get('/custom-pesan', [AdminCustomPesanController::class, 'index'])->name('admin.custom_pesan.index');
        Route::post('/custom-pesan/notif', [AdminCustomPesanController::class, 'updateNotif'])->name('admin.custom_pesan.notif');
        Route::post('/custom-pesan/bayar', [AdminCustomPesanController::class, 'updateBayar'])->name('admin.custom_pesan.bayar');
        Route::post('/custom-pesan/pemasangan', [AdminCustomPesanController::class, 'updatePemasangan'])->name('admin.custom_pesan.pemasangan');
        Route::post('/custom-pesan/blokir', [AdminCustomPesanController::class, 'updateBlokir'])->name('admin.custom_pesan.blokir');
        Route::post('/custom-pesan/bukablokir', [AdminCustomPesanController::class, 'updateBukaBlokir'])->name('admin.custom_pesan.bukablokir');
        Route::post('/custom-pesan/reminder', [AdminCustomPesanController::class, 'updateReminder'])->name('admin.custom_pesan.reminder');
        Route::post('/custom-pesan/promo', [AdminCustomPesanController::class, 'updatePromo'])->name('admin.custom_pesan.promo');
        Route::get('/custom-pesan/fetch-waba-image', [AdminCustomPesanController::class, 'fetchWabaImage'])->name('admin.custom_pesan.fetch_waba_image');
        
        // Webhook Template
        Route::get('/webhook-template', [App\Http\Controllers\Admin\AdminWebhookTemplateController::class, 'index'])->name('admin.webhook_template.index');
        Route::post('/webhook-template/update', [App\Http\Controllers\Admin\AdminWebhookTemplateController::class, 'update'])->name('admin.webhook_template.update');
        Route::post('/webhook-template/store', [App\Http\Controllers\Admin\AdminWebhookTemplateController::class, 'store'])->name('admin.webhook_template.store');
        Route::delete('/webhook-template/{id}', [App\Http\Controllers\Admin\AdminWebhookTemplateController::class, 'destroy'])->name('admin.webhook_template.destroy');

        // Broadcast Notifikasi & ODP/ODC Maintenance
        Route::get('/broadcast', [AdminNotificationController::class, 'index'])->name('admin.broadcast.index');
        Route::get('/broadcast/odp-clients/{id}', [AdminNotificationController::class, 'getOdpClients'])->name('admin.broadcast.odp_clients');
        Route::get('/broadcast/odc-clients/{id}', [AdminNotificationController::class, 'getOdcClients'])->name('admin.broadcast.odc_clients');
        Route::post('/broadcast/general', [AdminNotificationController::class, 'sendGeneral'])->name('admin.broadcast.general');
        Route::post('/broadcast/odp', [AdminNotificationController::class, 'sendOdp'])->name('admin.broadcast.odp');
        Route::post('/broadcast/odc', [AdminNotificationController::class, 'sendOdc'])->name('admin.broadcast.odc');
        Route::post('/broadcast/delete-announcement/{id}', [AdminNotificationController::class, 'deleteAnnouncement'])->name('admin.broadcast.delete_announcement');
        Route::get('/notifications/fetch', [AdminNotificationController::class, 'fetchNotifications'])->name('admin.notifications.fetch');

        // Order Pemasangan Management
        Route::get('/order-pemasangan', [AdminOrderPemasanganController::class, 'index'])->name('admin.order_pemasangan.index');
        Route::get('/order-pemasangan/next-kode', [AdminOrderPemasanganController::class, 'getNextKode'])->name('admin.order_pemasangan.next_kode');
        Route::post('/order-pemasangan', [AdminOrderPemasanganController::class, 'store'])->name('admin.order_pemasangan.store');
        Route::post('/order-pemasangan/assign', [AdminOrderPemasanganController::class, 'assign'])->name('admin.order_pemasangan.assign');
        Route::post('/order-pemasangan/approve', [AdminOrderPemasanganController::class, 'approve'])->name('admin.order_pemasangan.approve');
        Route::post('/order-pemasangan/complete', [AdminOrderPemasanganController::class, 'complete'])->name('admin.order_pemasangan.complete');
        Route::post('/order-pemasangan/confirm', [AdminOrderPemasanganController::class, 'confirm'])->name('admin.order_pemasangan.confirm');
        Route::post('/order-pemasangan/claim', [AdminOrderPemasanganController::class, 'claim'])->name('admin.order_pemasangan.claim');
        Route::post('/order-pemasangan/reject', [AdminOrderPemasanganController::class, 'reject'])->name('admin.order_pemasangan.reject');
        Route::post('/order-pemasangan/cancel', [AdminOrderPemasanganController::class, 'cancel'])->name('admin.order_pemasangan.cancel');
        Route::post('/order-pemasangan/pending', [AdminOrderPemasanganController::class, 'pendingOrder'])->name('admin.order_pemasangan.pending');
        Route::get('/order-pemasangan/ktp/{filename}', [AdminOrderPemasanganController::class, 'showKtp'])->name('admin.order_pemasangan.ktp');
        Route::get('/order-pemasangan/dokumentasi/{filename}', [AdminOrderPemasanganController::class, 'showDokumentasi'])->name('admin.order_pemasangan.dokumentasi');
        Route::get('/order-pemasangan/print', [AdminOrderPemasanganController::class, 'printReport'])->name('admin.order_pemasangan.print');

        // ODC Management
        Route::get('/odc', [AdminOdcController::class, 'index'])->name('admin.odc.index');
        Route::post('/odc', [AdminOdcController::class, 'store'])->name('admin.odc.store');
        Route::post('/odc/update', [AdminOdcController::class, 'update'])->name('admin.odc.update');
        Route::post('/odc/delete', [AdminOdcController::class, 'destroy'])->name('admin.odc.destroy');
        Route::get('/odc/coordinates', [AdminOdcController::class, 'getCoordinates'])->name('admin.odc.coordinates');

        // ODP Management
        Route::get('/odp', [AdminOdpController::class, 'index'])->name('admin.odp.index');
        Route::post('/odp', [AdminOdpController::class, 'store'])->name('admin.odp.store');
        Route::post('/odp/update', [AdminOdpController::class, 'update'])->name('admin.odp.update');
        Route::post('/odp/delete', [AdminOdpController::class, 'destroy'])->name('admin.odp.destroy');
        Route::get('/odp/coordinates', [AdminOdpController::class, 'getCoordinates'])->name('admin.odp.coordinates');

        // Mitra Management
        Route::get('/mitra', [\App\Http\Controllers\Admin\AdminMitraController::class, 'index'])->name('admin.mitra.index');
        Route::post('/mitra/config', [\App\Http\Controllers\Admin\AdminMitraController::class, 'updateConfig'])->name('admin.mitra.update_config');
        Route::get('/mitra/laporan', [\App\Http\Controllers\Admin\AdminMitraController::class, 'laporan'])->name('admin.mitra.laporan');
        Route::post('/mitra/payout', [\App\Http\Controllers\Admin\AdminMitraController::class, 'storePayout'])->name('admin.mitra.store_payout');

        // Topology & Client Map
        Route::get('/mapping', [AdminMapController::class, 'index'])->name('admin.mapping.index');
        Route::get('/mapping/coordinates', [AdminMapController::class, 'getCoordinates'])->name('admin.mapping.coordinates');
        Route::post('/mapping/update-odp', [AdminMapController::class, 'updateClientOdp'])->name('admin.mapping.update_odp');
        Route::post('/mapping/update-odp-odc', [AdminMapController::class, 'updateOdpOdc'])->name('admin.mapping.update_odp_odc');
        Route::post('/mapping/update-odc-parent', [AdminMapController::class, 'updateOdcParent'])->name('admin.mapping.update_odc_parent');

        // Log Aktivitas
        Route::get('/logs', [AdminLogController::class, 'index'])->name('admin.logs.index');
        
        // Smart OLT Management
        Route::resource('olt', \App\Http\Controllers\Admin\AdminOltController::class);
        Route::get('olt/{id}/autofind', [\App\Http\Controllers\Admin\AdminOltController::class, 'autofind'])->name('admin.olt.autofind');
        Route::post('olt/{id}/register', [\App\Http\Controllers\Admin\AdminOltController::class, 'register'])->name('admin.olt.register');
        Route::get('olt/{id}/monitoring', [\App\Http\Controllers\Admin\AdminOltController::class, 'monitoring'])->name('admin.olt.monitoring');
        
        // Debug Log Route (Temporary)
        Route::get('/view-laravel-log', function() {
            $logPath = storage_path('logs/laravel.log');
            if (!file_exists($logPath)) {
                return 'Log file not found at: ' . $logPath;
            }
            $content = file_get_contents($logPath);
            return '<pre>' . htmlspecialchars(substr($content, -20000)) . '</pre>';
        });

        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
    });
});
