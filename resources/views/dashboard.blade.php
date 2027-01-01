<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pelanggan - {{ $profile->nama_sekolah ?? 'Indotel Billing' }}</title>
    <!-- Favicon -->
    @if(!empty($profile->foto) && file_exists(public_path('images/' . $profile->foto)))
        <link rel="shortcut icon" href="{{ asset('images/' . $profile->foto) }}" type="image/x-icon">
        <link rel="icon" type="image/png" href="{{ asset('images/' . $profile->foto) }}">
    @else
        <link rel="shortcut icon" href="{{ asset('favicon.ico?v=3') }}" type="image/x-icon">
        <link rel="icon" type="image/png" href="{{ asset('favicon.png?v=3') }}">
    @endif
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            color-scheme: dark;
            --bg-color: #0b1124;
            --card-bg: rgba(15, 23, 42, 0.75);
            --border-color: rgba(148, 163, 184, 0.12);
            --primary-gradient: linear-gradient(90deg, #6366f1, #7c3aed);
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #eab308;
            --text-light: #f8fafc;
            --text-gray: #cbd5e1;
            --text-dim: #94a3b8;
            --font-stack: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: var(--font-stack);
            background: radial-gradient(circle at top, rgba(79, 70, 229, .22), transparent 25%),
                        radial-gradient(circle at right, rgba(59, 130, 246, .14), transparent 15%),
                        linear-gradient(180deg, #0b1124 0%, #090d1d 100%);
            color: var(--text-light);
            min-height: 100vh;
            padding-bottom: 80px; /* Space for bottom nav on mobile */
        }

        .page {
            width: min(1120px, 100%);
            margin: 0 auto;
            padding: 24px;
        }

        /* Topbar Header */
        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 14px 24px;
            backdrop-filter: blur(16px);
            margin-bottom: 24px;
        }

        /* Brand logo on Topbar */
        .brand-logo-container {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--text-light);
            font-weight: 800;
            font-size: 1.15rem;
            letter-spacing: 0.5px;
        }

        .brand-logo-wrapper {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.12);
            overflow: hidden;
        }

        .brand-logo-wrapper img {
            width: 28px;
            height: 28px;
            object-fit: contain;
        }

        .brand-logo-container .brand-name {
            font-family: 'Outfit', sans-serif;
            text-transform: uppercase;
            background: linear-gradient(90deg, #818cf8, #c084fc);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Desktop Nav inside Topbar */
        .topbar-nav {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-item {
            text-decoration: none;
            color: var(--text-dim);
            font-weight: 600;
            font-size: 0.9rem;
            padding: 8px 16px;
            border-radius: 10px;
            transition: all 0.2s ease;
        }

        .nav-item:hover {
            color: var(--text-light);
            background: rgba(255, 255, 255, 0.05);
        }

        .nav-item.active {
            color: #f8fafc;
            background: rgba(99, 102, 241, 0.15);
            border: 1px solid rgba(99, 102, 241, 0.25);
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .topbar-icon {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid var(--border-color);
            color: var(--text-light);
            font-size: 0.95rem;
            cursor: pointer;
            position: relative;
            transition: background 0.2s ease;
            text-decoration: none;
        }

        .topbar-icon:hover {
            background: rgba(255, 255, 255, 0.15);
        }

        .topcard-icon--notify {
            animation: bell-swing 1.8s ease-in-out infinite;
            transform-origin: 50% 0%;
        }

        @keyframes bell-swing {
            0%, 100% { transform: rotate(0deg); }
            12% { transform: rotate(14deg); }
            24% { transform: rotate(-12deg); }
            36% { transform: rotate(10deg); }
            48% { transform: rotate(-8deg); }
            60% { transform: rotate(5deg); }
            72% { transform: rotate(-3deg); }
        }

        .notif-badge {
            position: absolute;
            top: 4px;
            right: 4px;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--danger-color);
            border: 1px solid #0f172a;
        }

        /* Welcome Text */
        .welcome-section {
            margin-bottom: 24px;
        }

        .welcome-label {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--text-dim);
            font-weight: 700;
        }

        .welcome-title {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--text-light);
            margin-top: 4px;
        }

        /* Content Layout Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1.6fr 1fr;
            gap: 24px;
        }

        .left-column {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        .right-column {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        .card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 24px;
            padding: 24px;
            backdrop-filter: blur(16px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        /* Card 1: Client Card Details */
        .client-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 20px;
            margin-bottom: 20px;
        }

        .client-info-wrapper {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .client-avatar {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            background: var(--primary-gradient);
            display: grid;
            place-items: center;
            color: white;
            font-weight: 800;
            font-size: 1.4rem;
        }

        .client-meta h3 {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--text-light);
        }

        .client-meta p {
            font-size: 0.85rem;
            color: var(--text-dim);
            margin-top: 2px;
        }

        .card-action-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.06);
            display: grid;
            place-items: center;
            color: #818cf8;
            text-decoration: none;
            transition: all 0.2s;
        }

        .card-action-icon:hover {
            background: rgba(255, 255, 255, 0.12);
        }

        /* Inset Inner Panel matching Mockup */
        .client-inner-panel {
            background: rgba(0, 0, 0, 0.22);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 18px;
            padding: 18px;
            margin-bottom: 20px;
        }

        .connection-status-text {
            font-size: 0.88rem;
            color: var(--text-gray);
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 12px;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
        }

        .status-dot--success { background-color: var(--success-color); box-shadow: 0 0 8px var(--success-color); }
        .status-dot--danger { background-color: var(--danger-color); box-shadow: 0 0 8px var(--danger-color); }
        .status-dot--warning { background-color: var(--warning-color); box-shadow: 0 0 8px var(--warning-color); }
        .status-dot--loading { background-color: #cbd5e1; box-shadow: 0 0 8px #cbd5e1; }

        .package-info-line {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 12px;
        }

        .package-name-label {
            font-size: 1.1rem;
            font-weight: 800;
            color: var(--text-light);
        }

        .badge {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 6px;
            text-transform: uppercase;
        }

        .badge-success {
            background: rgba(16, 185, 129, 0.15);
            color: var(--success-color);
            border: 1px solid rgba(16, 185, 129, 0.25);
        }

        .badge-danger {
            background: rgba(239, 68, 68, 0.15);
            color: var(--danger-color);
            border: 1px solid rgba(239, 68, 68, 0.25);
        }

        .badge-warning {
            background: rgba(234, 179, 8, 0.15);
            color: var(--warning-color);
            border: 1px solid rgba(234, 179, 8, 0.25);
        }

        /* Chips row */
        .chips-row {
            display: flex;
            gap: 8px;
            margin-bottom: 16px;
        }

        .chip-badge {
            font-size: 0.78rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 8px;
            background: rgba(59, 130, 246, 0.12);
            border: 1px solid rgba(59, 130, 246, 0.2);
            color: #60a5fa;
        }

        /* Due Dates info */
        .due-dates-info {
            display: flex;
            flex-direction: column;
            gap: 6px;
            font-size: 0.88rem;
            color: var(--text-dim);
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            padding-top: 14px;
        }

        .date-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .date-line strong {
            color: var(--text-light);
            font-weight: 700;
        }

        /* Big Status Button */
        .status-button-link {
            text-decoration: none;
            width: 100%;
            display: block;
        }

        .status-button {
            width: 100%;
            border-radius: 16px;
            border: none;
            padding: 14px;
            font-weight: 700;
            font-size: 0.95rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.2s ease;
        }

        .status-button--paid {
            background-color: var(--success-color);
            color: white;
            box-shadow: 0 4px 14px rgba(16, 185, 129, 0.3);
            cursor: default;
        }

        .status-button--unpaid {
            background-color: #6366f1;
            color: white;
            box-shadow: 0 4px 14px rgba(99, 102, 241, 0.3);
        }

        .status-button--unpaid:hover {
            opacity: 0.95;
            transform: translateY(-1px);
        }

        /* Card 2: Usage Card details */
        .card-title-with-icon {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--text-light);
            margin-bottom: 20px;
        }

        .usage-item {
            margin-bottom: 16px;
        }

        .usage-item-header {
            display: flex;
            justify-content: space-between;
            font-size: 0.88rem;
            color: var(--text-gray);
            margin-bottom: 6px;
        }

        .usage-item-header span {
            font-weight: 700;
            color: var(--text-light);
        }

        .progress-bar-container {
            height: 8px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-bar-fill {
            height: 100%;
            width: 0%;
            transition: width 1s ease-in-out;
            border-radius: 4px;
        }

        .progress-bar-fill--download {
            background: linear-gradient(90deg, #3b82f6, #6366f1);
        }

        .progress-bar-fill--upload {
            background: linear-gradient(90deg, #10b981, #059669);
        }

        .duration-box {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border-color);
            border-radius: 9999px; /* Capsule pill shape matching mockup */
            padding: 12px 20px;
            margin-top: 20px;
            font-size: 0.9rem;
            color: var(--text-gray);
        }

        .duration-box span {
            font-weight: 700;
            color: var(--text-light);
        }

        /* Card 3: Invoice History Card */
        .invoice-history-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
            max-height: 380px;
            overflow-y: auto;
        }

        .invoice-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 14px 16px;
        }

        .invoice-item-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .invoice-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(99, 102, 241, 0.1);
            color: #818cf8;
            display: grid;
            place-items: center;
            font-size: 1rem;
        }

        .invoice-id {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--text-light);
        }

        .invoice-date {
            font-size: 0.78rem;
            color: var(--text-dim);
            margin-top: 2px;
        }

        .invoice-item-right {
            text-align: right;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 4px;
        }

        .invoice-amount {
            font-size: 0.95rem;
            font-weight: 800;
            color: var(--text-light);
        }

        .status-badge {
            font-size: 0.65rem;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 4px;
            text-transform: uppercase;
        }

        .status-badge-paid {
            background: rgba(16, 185, 129, 0.12);
            color: var(--success-color);
        }

        .status-badge-unpaid {
            background: rgba(239, 68, 68, 0.12);
            color: var(--danger-color);
        }

        .download-invoice-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            background: rgba(59, 130, 246, 0.1);
            color: var(--primary-color);
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .download-invoice-btn:hover {
            background: var(--primary-color);
            color: white;
        }

        .no-invoices {
            text-align: left;
            color: var(--text-dim);
            font-size: 0.9rem;
            padding: 14px 20px;
            border: 1px solid var(--border-color);
            border-radius: 9999px; /* Pill-shaped container matching mockup */
            background: rgba(0, 0, 0, 0.15);
        }

        /* Quick Action Cards Row */
        .actions-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
        }

        .action-item-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border-color);
            border-radius: 18px;
            padding: 16px;
            color: var(--text-light);
            text-decoration: none;
            transition: all 0.2s;
            text-align: center;
        }

        .action-item-card:hover {
            background: rgba(255, 255, 255, 0.08);
            transform: translateY(-2px);
        }

        .action-item-card span {
            font-size: 1.25rem;
        }

        .action-item-card p {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-gray);
        }

        /* Announcement Info Modal */
        .info-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 23, .72);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 9999;
            backdrop-filter: blur(4px);
        }

        .info-modal-overlay.is-open {
            display: flex;
        }

        .info-modal {
            width: min(500px, 100%);
            background: linear-gradient(180deg, #1e293b, #0f172a);
            border: 1px solid var(--border-color);
            border-radius: 24px;
            padding: 24px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            animation: modalSlide 0.2s ease-out;
        }

        @keyframes modalSlide {
            from { transform: translateY(-16px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .info-modal h3 {
            margin-bottom: 12px;
            font-size: 1.2rem;
            color: var(--text-light);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-modal p {
            color: var(--text-gray);
            line-height: 1.6;
            white-space: pre-wrap;
            font-size: 0.95rem;
        }

        .info-modal-actions {
            margin-top: 24px;
            display: flex;
            justify-content: flex-end;
        }

        .info-modal-close {
            padding: 10px 20px;
            border-radius: 12px;
            border: none;
            background: var(--primary-gradient);
            color: white;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(99, 102, 241, 0.25);
        }

        /* Bottom Tab Navigation Bar for Mobile */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(15, 23, 42, 0.9);
            border-top: 1px solid var(--border-color);
            backdrop-filter: blur(20px);
            display: flex;
            justify-content: space-around;
            padding: 10px 0;
            z-index: 999;
        }

        .bottom-nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            color: var(--text-dim);
            text-decoration: none;
            font-size: 0.72rem;
            font-weight: 600;
            flex: 1;
            transition: color 0.2s;
        }

        .bottom-nav-item i {
            font-size: 1.25rem;
        }

        .bottom-nav-item.active {
            color: #6366f1;
        }

        /* Footer styling */
        .footer {
            margin-top: 40px;
            text-align: center;
            color: var(--text-dim);
            font-size: 0.8rem;
            padding-bottom: 20px;
        }

        /* Desktop vs Mobile Media Queries */
        @media (min-width: 769px) {
            .bottom-nav {
                display: none; /* Hide bottom nav on desktop */
            }
        }

        @media (max-width: 768px) {
            .topbar-nav {
                display: none; /* Hide topbar nav links on mobile */
            }
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            .page {
                padding: 16px 12px;
            }
            .topbar {
                padding: 12px 16px;
            }
            .actions-row {
                grid-template-columns: repeat(2, 1fr);
                gap: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="page">
        <!-- Topbar Header -->
        <div class="topbar">
            <!-- Brand Logo matching Login Page wrapper style -->
            <a href="{{ route('dashboard') }}" class="brand-logo-container">
                <div class="brand-logo-wrapper">
                    @if(!empty($profile->foto) && file_exists(public_path('images/' . $profile->foto)))
                        <img src="{{ asset('images/' . $profile->foto) }}" alt="Logo">
                    @else
                        <img src="{{ asset('images/ion.png') }}" alt="Logo">
                    @endif
                </div>
                <div style="display: flex; flex-direction: column; min-width: 0;">
                    <span class="brand-name" style="font-size: 1.1rem; line-height: 1.2;">{{ $profile->nama_sekolah ?? 'LOTUS COMPUTAMA TEKNIK' }}</span>
                </div>
            </a>

            <!-- Desktop Navigation Links (Indonesian) -->
            <div class="topbar-nav">
                <a href="{{ route('dashboard') }}" class="nav-item active">Dashboard</a>
                <a href="{{ route('network.status') }}" class="nav-item">Status</a>
                <a href="{{ route('keluhan.index') }}" class="nav-item">Tiket</a>
            </div>

            <!-- Topbar Icons/Actions -->
            <div class="topbar-actions">
                <!-- Announcement Icon -->
                <button type="button" class="topbar-icon {{ ($hasInformasi ?? false) ? 'topcard-icon--notify' : '' }}" id="btnInformasi" title="Informasi" aria-label="Buka informasi">
                    <i class="fa-solid fa-bell"></i>
                    @if($hasInformasi ?? false)
                        <span class="notif-badge" aria-hidden="true"></span>
                    @endif
                </button>
                <!-- Logout Button -->

                <button type="button" class="topbar-icon" style="color: var(--danger-color); border-color: rgba(239, 68, 68, 0.25);" onclick="document.getElementById('logout-form').submit()" title="Keluar">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </button>
            </div>
        </div>

        <!-- Announcement Information Modal -->
        <div class="info-modal-overlay" id="infoModal" role="dialog" aria-modal="true" aria-labelledby="infoModalTitle">
            <div class="info-modal">
                <h3 id="infoModalTitle">
                    <i class="fa-solid fa-circle-info" style="color:#6366f1;"></i> 
                    {{ $informasi->judul_informasi ?? 'Informasi' }}
                </h3>
                <p>{{ $informasi->isi_informasi ?? 'Belum ada informasi terbaru.' }}</p>
                <div class="info-modal-actions">
                    <button type="button" class="info-modal-close" id="btnCloseInformasi">Tutup</button>
                </div>
            </div>
        </div>

        <!-- Dynamic Welcome Greetings in Indonesian -->
        <div class="welcome-section">
            <p class="welcome-label">SELAMAT DATANG,</p>
            <h1 class="welcome-title">
                @php
                    $hour = date('H');
                    if ($hour >= 5 && $hour < 12) {
                        $greeting = 'Selamat Pagi 🌅';
                    } elseif ($hour >= 12 && $hour < 17) {
                        $greeting = 'Selamat Siang ☀️';
                    } elseif ($hour >= 17 && $hour < 20) {
                        $greeting = 'Selamat Sore 🌇';
                    } else {
                        $greeting = 'Selamat Malam 🌃';
                    }
                @endphp
                {{ $greeting }}
            </h1>
        </div>

        <!-- Dashboard Content Grid -->
        <div class="dashboard-grid">
            <!-- Left Column: Profile Card and Live Bandwidth Usage -->
            <div class="left-column">
                <!-- Card 1: Client Card -->
                <div class="card">
                    <div class="client-header">
                        <div class="client-info-wrapper">
                            <div class="client-avatar">
                                {{ substr($pelanggan->nama_pelanggan ?? $user->nama_user ?? 'C', 0, 1) }}
                            </div>
                            <div class="client-meta">
                                <h3>{{ $pelanggan->nama_pelanggan ?? $user->nama_user }}</h3>
                                <p>{{ $pelanggan->alamat ?? '-' }}</p>
                            </div>
                        </div>
                        <!-- Secondary Action Icon: Document icon matching mockup top-right -->
                        <a href="{{ route('network.status') }}" class="card-action-icon" title="Status Jaringan & WiFi">
                            <i class="fa-regular fa-file-lines"></i>
                        </a>
                    </div>

                    <!-- Client Inset Inner Panel matching Mockup layout -->
                    <div class="client-inner-panel">
                        <!-- Dynamic Connection status based on Router states / logic -->
                        <p class="connection-status-text" id="connection-status">
                            <span class="status-dot status-dot--loading"></span> Memeriksa status...
                        </p>
                        
                        <!-- Package Details -->
                        <div class="package-info-line">
                            <span class="package-name-label">
                                Paket {{ optional($paket)->nama_paket ?? 'Internet' }}
                            </span>
                            @if($tagihanTotal > 0)
                                <span class="badge badge-danger" id="package-status-badge">Isolir</span>
                            @else
                                <span class="badge badge-success" id="package-status-badge">Aktif</span>
                            @endif
                        </div>

                        <!-- Prabayar & Perpanjangan Chips badges -->
                        <div class="chips-row">
                            <span class="chip-badge">Prabayar</span>
                            <span class="chip-badge">Perpanjangan</span>
                        </div>

                        <!-- Due Dates Details in Indonesian -->
                        @php
                            $currentPeriod = now()->format('mY');
                            $currentUnpaid = collect($invoices)->where('status_bayar', '!=', 1)->firstWhere('bulan_tahun', $currentPeriod);
                            $firstUnpaid = collect($invoices)->where('status_bayar', '!=', 1)->sortBy('jatuh_tempo')->first();
                            $displayDueDate = ($currentUnpaid && !empty($currentUnpaid->jatuh_tempo))
                                ? $currentUnpaid->jatuh_tempo
                                : (!empty($pelanggan->jatuh_tempo) ? $pelanggan->jatuh_tempo : ($firstUnpaid->jatuh_tempo ?? null));
                            $dueDateStr = $displayDueDate ? \Carbon\Carbon::parse($displayDueDate)->translatedFormat('d F Y') : '-';
                            $suspendDateStr = $dueDateStr;
                        @endphp
                        <div class="due-dates-info">
                            <div class="date-line">
                                <span>Tanggal Jatuh Tempo Tagihan</span>
                                <strong>{{ $dueDateStr }}</strong>
                            </div>
                            <div class="date-line">
                                <span>Tanggal Isolir Layanan</span>
                                <strong>{{ $suspendDateStr }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Paid/Unpaid Big Button at bottom of card -->
                    @if($tagihanTotal == 0)
                        <div class="status-button status-button--paid">
                            <i class="fa-solid fa-circle-check"></i> ✓ Lunas
                        </div>
                    @else
                        <a href="{{ route('payment.detail') }}" class="status-button-link">
                            <button class="status-button status-button--unpaid">
                                <i class="fa-solid fa-wallet"></i> Bayar Sekarang ({{ 'Rp ' . number_format($tagihanTotal, 0, ',', '.') }})
                            </button>
                        </a>
                    @endif
                </div>

                <!-- Card Saldo Akun Pelanggan -->
                <div class="card" style="background: linear-gradient(135deg, rgba(30, 41, 59, 0.85), rgba(15, 23, 42, 0.95)); border: 1px solid rgba(99, 102, 241, 0.25);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 42px; height: 42px; border-radius: 12px; background: rgba(99, 102, 241, 0.15); display: flex; align-items: center; justify-content: center; color: #818cf8; font-size: 1.25rem;">
                                <i class="fa-solid fa-wallet"></i>
                            </div>
                            <div>
                                <span style="font-size: 0.78rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Saldo Akun Anda</span>
                                <h2 style="font-size: 1.55rem; font-weight: 800; color: #ffffff; margin: 2px 0 0 0; font-family: 'Outfit', sans-serif;">
                                    Rp {{ number_format($saldo ?? ($pelanggan->saldo ?? 0), 0, ',', '.') }}
                                </h2>
                            </div>
                        </div>
                        <span class="badge badge-success" style="font-size: 0.72rem; padding: 4px 8px; border-radius: 20px;">
                            Tersedia
                        </span>
                    </div>

                    <p style="font-size: 0.8rem; color: var(--text-dim); margin-bottom: 14px; line-height: 1.4;">
                        Saldo dapat digunakan untuk membayar tagihan internet bulanan Anda secara otomatis atau sebagian.
                    </p>

                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                        <button type="button" class="btn" onclick="openClientTopupModal()" style="flex: 1; min-width: 130px; background: linear-gradient(135deg, #6366f1, #4f46e5); color: white; border: none; padding: 10px 14px; border-radius: 12px; font-weight: 700; font-size: 0.85rem; display: flex; align-items: center; justify-content: center; gap: 6px; cursor: pointer; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);">
                            <i class="fa-solid fa-qrcode"></i> Top Up Saldo (QRIS)
                        </button>
                        <button type="button" class="btn" onclick="openClientHistoryModal()" style="background: rgba(148, 163, 184, 0.1); color: var(--text-light); border: 1px solid var(--border-color); padding: 10px 14px; border-radius: 12px; font-weight: 600; font-size: 0.85rem; display: flex; align-items: center; justify-content: center; gap: 6px; cursor: pointer;">
                            <i class="fa-solid fa-clock-rotate-left"></i> Riwayat
                        </button>
                        <button type="button" class="btn" onclick="checkClientPendingTopup()" title="Cek Status Pembayaran QRIS Terakhir" style="background: rgba(148, 163, 184, 0.1); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.3); padding: 10px 12px; border-radius: 12px; font-weight: 600; font-size: 0.85rem; display: flex; align-items: center; justify-content: center; gap: 6px; cursor: pointer;">
                            <i class="fa-solid fa-arrows-rotate"></i> Cek Status
                        </button>
                    </div>

                    @if(isset($mutasiSaldo) && $mutasiSaldo->isNotEmpty())
                        <div style="margin-top: 14px; padding-top: 12px; border-top: 1px solid rgba(255,255,255,0.06);">
                            <span style="font-size: 0.72rem; color: var(--text-dim); display: block; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;">Mutasi Terakhir:</span>
                            @foreach($mutasiSaldo->take(2) as $ms)
                                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; margin-bottom: 4px;">
                                    <span style="color: var(--text-gray); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 170px;">
                                        {{ $ms->keterangan ?: ($ms->tipe === 'masuk' ? 'Top Up' : 'Pembayaran') }}
                                    </span>
                                    <strong style="color: {{ $ms->tipe === 'masuk' ? '#34d399' : '#f87171' }}; font-family: monospace;">
                                        {{ ($ms->tipe === 'masuk' ? '+' : '-') }} Rp {{ number_format($ms->jumlah, 0, ',', '.') }}
                                    </strong>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Card 2: Usage Card (Translated to Indonesian) -->
                <div class="card">
                    <div class="card-title-with-icon">
                        <span>🚀</span>
                        <span>Kuota Unlimited</span>
                    </div>

                    <!-- Download Usage -->
                    <div class="usage-item">
                        <div class="usage-item-header">
                            <p><i class="fa-solid fa-download" style="color:#3b82f6;"></i> Unduh</p>
                            <span id="download-usage">0 B</span>
                        </div>
                        <div class="progress-bar-container">
                            <div class="progress-bar-fill progress-bar-fill--download" id="dl-progress-bar"></div>
                        </div>
                    </div>

                    <!-- Upload Usage -->
                    <div class="usage-item" style="margin-bottom:0;">
                        <div class="usage-item-header">
                            <p><i class="fa-solid fa-upload" style="color:#10b981;"></i> Unggah</p>
                            <span id="upload-usage">0 B</span>
                        </div>
                        <div class="progress-bar-container">
                            <div class="progress-bar-fill progress-bar-fill--upload" id="ul-progress-bar"></div>
                        </div>
                    </div>

                    <!-- Active Session Duration (Capsule box matching mockup) -->
                    <div class="duration-box">
                        <p><i class="fa-regular fa-clock" style="margin-right:6px;"></i> Durasi</p>
                        <span id="session-duration">0 jam 0 menit</span>
                    </div>
                </div>
            </div>

            <!-- Right Column: Invoice History and Quick Actions -->
            <div class="right-column">
                <!-- Card 3: Invoice History (Translated to Indonesian) -->
                <div class="card">
                    <div class="card-title-with-icon">
                        <span>📦</span>
                        <span>Riwayat Tagihan</span>
                    </div>

                    <div class="invoice-history-list">
                        @forelse($invoices as $inv)
                            <div class="invoice-item">
                                <div class="invoice-item-left">
                                    <div class="invoice-icon">
                                        <i class="fa-solid fa-file-invoice-dollar"></i>
                                    </div>
                                    <div>
                                        <p class="invoice-id">INV-{{ $inv->id_tagihan }}</p>
                                        <p class="invoice-date">Periode: {{ $inv->bulan_tahun }}</p>
                                    </div>
                                </div>
                                <div class="invoice-item-right" style="display: flex; align-items: center; gap: 10px;">
                                    <div>
                                        <p class="invoice-amount" style="text-align: right;">{{ 'Rp ' . number_format($inv->jml_bayar, 0, ',', '.') }}</p>
                                        @if($inv->status_bayar == 1)
                                            <span class="status-badge status-badge-paid">Lunas</span>
                                        @elseif($inv->status_bayar == 2)
                                            <span class="status-badge" style="background-color: #fef08a; color: #b45309;">Piutang</span>
                                        @else
                                            <span class="status-badge status-badge-unpaid">Belum Lunas</span>
                                        @endif
                                    </div>
                                    <a href="{{ route('payment.invoice', $inv->id_tagihan) }}" target="_blank" class="download-invoice-btn" title="Download Invoice">
                                        <i class="fa-solid fa-download"></i>
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="no-invoices">
                                Tidak ada tagihan aktif.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Quick Action Buttons in Indonesian -->
                <div class="actions-row">
                    <a href="{{ route('keluhan.create') }}" class="action-item-card">
                        <span><i class="fa-solid fa-headset" style="color:#f43f5e;"></i></span>
                        <p>Lapor Gangguan</p>
                    </a>
                    <a href="{{ route('network.status') }}" class="action-item-card">
                        <span><i class="fa-solid fa-wifi" style="color:#3b82f6;"></i></span>
                        <p>Status Jaringan</p>
                    </a>
                    <div class="action-item-card" style="opacity: 0.6; cursor: not-allowed;" title="Layanan Penuh">
                        <span><i class="fa-solid fa-arrow-up-right-dots" style="color:#eab308;"></i></span>
                        <p>Upgrade</p>
                    </div>
                    <a href="{{ route('keluhan.index') }}" class="action-item-card">
                        <span><i class="fa-solid fa-ticket-simple" style="color:#10b981;"></i></span>
                        <p>Lihat Tiket</p>
                    </a>
                </div>
            </div>
        </div>

        @include('partials.bottom-nav')
    </div>

    <!-- Modal Top Up Saldo Client -->
    @php
        $topupFeeType = $profile->admin_fee_type ?? 'flat';
        $topupFlatFee = (int) ($profile->admin_fee_flat ?? 2000);
        $topupQrisOn = ($profile->admin_fee_qris_status ?? 1) == 1;
        $topupVaOn = ($profile->admin_fee_va_status ?? 1) == 1;
        $topupRetailOn = ($profile->admin_fee_retail_status ?? 1) == 1;
        $topupDefaultMethod = $topupQrisOn ? 'qris' : ($topupVaOn ? 'va' : ($topupRetailOn ? 'retail' : 'qris'));
        $topupGatewayName = (($activeProvider ?? 'midtrans') === 'duitku') ? 'Duitku' : 'Midtrans';
    @endphp
    <div id="modalClientTopup" style="display:none; position:fixed; z-index:9999; left:0; top:0; width:100%; height:100%; background:rgba(11,17,36,0.85); backdrop-filter:blur(6px); align-items:center; justify-content:center; padding:16px;">
        <div style="background:#0f172a; border:1px solid rgba(99,102,241,0.3); border-radius:24px; width:min(440px, 100%); padding:24px; box-shadow:0 25px 50px rgba(0,0,0,0.5); color:#f8fafc; animation:modalSlide 0.2s ease-out; max-height:92vh; overflow-y:auto;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
                <h3 style="margin:0; font-size:1.15rem; font-weight:700; display:flex; align-items:center; gap:8px;">
                    <i class="fa-solid fa-qrcode" style="color:#818cf8;"></i> Top Up Saldo ({{ $topupGatewayName }})
                </h3>
                <button type="button" onclick="closeClientTopupModal()" style="background:transparent; border:none; color:#94a3b8; font-size:1.4rem; cursor:pointer;">&times;</button>
            </div>

            <div style="background:rgba(99,102,241,0.1); border:1px solid rgba(99,102,241,0.25); border-radius:14px; padding:12px 16px; margin-bottom:18px; display:flex; justify-content:space-between; align-items:center;">
                <span style="font-size:0.82rem; color:var(--text-gray);">Saldo Saat Ini:</span>
                <strong style="color:#a5b4fc; font-size:1.1rem; font-family:'Outfit', sans-serif;">Rp {{ number_format($saldo ?? ($pelanggan->saldo ?? 0), 0, ',', '.') }}</strong>
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block; font-size:0.85rem; font-weight:600; color:var(--text-gray); margin-bottom:8px;">
                    Pilih / Masukkan Nominal Top Up *
                </label>
                <div style="position:relative;">
                    <span style="position:absolute; left:14px; top:50%; transform:translateY(-50%); font-weight:700; color:#818cf8;">Rp</span>
                    <input type="number" id="clientTopupAmount" placeholder="Minimal 10.000" min="10000" step="1000" oninput="updateTopupFeeSummary()" style="width:100%; height:46px; border-radius:12px; background:rgba(30,41,59,0.8); border:1px solid rgba(148,163,184,0.2); color:white; padding-left:44px; padding-right:14px; font-size:1.05rem; font-weight:700; outline:none; box-sizing:border-box;">
                </div>
                <div style="margin-top:10px; display:flex; flex-wrap:wrap; gap:6px;">
                    <button type="button" onclick="setClientTopup(20000)" style="background:rgba(30,41,59,0.9); border:1px solid rgba(148,163,184,0.2); color:#cbd5e1; border-radius:8px; padding:6px 12px; font-size:0.8rem; font-weight:600; cursor:pointer;">+20.000</button>
                    <button type="button" onclick="setClientTopup(50000)" style="background:rgba(30,41,59,0.9); border:1px solid rgba(148,163,184,0.2); color:#cbd5e1; border-radius:8px; padding:6px 12px; font-size:0.8rem; font-weight:600; cursor:pointer;">+50.000</button>
                    <button type="button" onclick="setClientTopup(100000)" style="background:rgba(30,41,59,0.9); border:1px solid rgba(148,163,184,0.2); color:#cbd5e1; border-radius:8px; padding:6px 12px; font-size:0.8rem; font-weight:600; cursor:pointer;">+100.000</button>
                    <button type="button" onclick="setClientTopup(200000)" style="background:rgba(30,41,59,0.9); border:1px solid rgba(148,163,184,0.2); color:#cbd5e1; border-radius:8px; padding:6px 12px; font-size:0.8rem; font-weight:600; cursor:pointer;">+200.000</button>
                </div>
            </div>

            @if($topupFeeType === 'payment_method')
            <div style="margin-bottom:16px;">
                <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--text-gray); margin-bottom:8px;">Metode Pembayaran *</label>
                <div style="display:flex; flex-direction:column; gap:8px;">
                    @if($topupQrisOn)
                    <label style="display:flex; align-items:center; justify-content:space-between; padding:10px 12px; border:1px solid rgba(148,163,184,0.25); border-radius:12px; cursor:pointer; background:rgba(30,41,59,0.6);">
                        <span style="display:flex; align-items:center; gap:8px; font-size:0.85rem; font-weight:600;">
                            <input type="radio" name="topup_payment_method" value="qris" {{ $topupDefaultMethod === 'qris' ? 'checked' : '' }} onchange="updateTopupFeeSummary()" style="accent-color:#6366f1;">
                            QRIS / E-Wallet
                        </span>
                        <span style="font-size:0.78rem; color:#a5b4fc; font-weight:600;">
                            {{ ($profile->admin_fee_qris_type ?? 'percentage') === 'percentage' ? '+' . ($profile->admin_fee_qris_value ?? 0.70) . '%' : '+Rp ' . number_format($profile->admin_fee_qris_value ?? 0, 0, ',', '.') }}
                        </span>
                    </label>
                    @endif
                    @if($topupVaOn)
                    <label style="display:flex; align-items:center; justify-content:space-between; padding:10px 12px; border:1px solid rgba(148,163,184,0.25); border-radius:12px; cursor:pointer; background:rgba(30,41,59,0.6);">
                        <span style="display:flex; align-items:center; gap:8px; font-size:0.85rem; font-weight:600;">
                            <input type="radio" name="topup_payment_method" value="va" {{ $topupDefaultMethod === 'va' ? 'checked' : '' }} onchange="updateTopupFeeSummary()" style="accent-color:#6366f1;">
                            Virtual Account (VA)
                        </span>
                        <span style="font-size:0.78rem; color:#a5b4fc; font-weight:600;">+Rp {{ number_format($profile->admin_fee_va ?? 4000, 0, ',', '.') }}</span>
                    </label>
                    @endif
                    @if($topupRetailOn)
                    <label style="display:flex; align-items:center; justify-content:space-between; padding:10px 12px; border:1px solid rgba(148,163,184,0.25); border-radius:12px; cursor:pointer; background:rgba(30,41,59,0.6);">
                        <span style="display:flex; align-items:center; gap:8px; font-size:0.85rem; font-weight:600;">
                            <input type="radio" name="topup_payment_method" value="retail" {{ $topupDefaultMethod === 'retail' ? 'checked' : '' }} onchange="updateTopupFeeSummary()" style="accent-color:#6366f1;">
                            Gerai Retail (Indomaret/Alfamart)
                        </span>
                        <span style="font-size:0.78rem; color:#a5b4fc; font-weight:600;">+Rp {{ number_format($profile->admin_fee_retail ?? 3000, 0, ',', '.') }}</span>
                    </label>
                    @endif
                </div>
            </div>
            @endif

            <div style="background:rgba(15,23,42,0.75); border:1px solid rgba(148,163,184,0.2); border-radius:12px; padding:12px 14px; margin-bottom:16px; font-size:0.82rem;">
                <div style="display:flex; justify-content:space-between; margin-bottom:6px; color:#cbd5e1;">
                    <span>Nominal Saldo Masuk:</span>
                    <strong id="topupSummaryNominal">Rp 0</strong>
                </div>
                <div style="display:flex; justify-content:space-between; margin-bottom:8px; color:#cbd5e1;">
                    <span id="topupSummaryFeeLabel">Biaya Admin:</span>
                    <strong id="topupSummaryFee">Rp 0</strong>
                </div>
                <div style="display:flex; justify-content:space-between; border-top:1px dashed rgba(148,163,184,0.25); padding-top:8px; color:#a5b4fc; font-size:0.92rem;">
                    <strong>Total Pembayaran:</strong>
                    <strong id="topupSummaryTotal">Rp 0</strong>
                </div>
            </div>

            <div style="background:rgba(15,23,42,0.6); border:1px solid rgba(148,163,184,0.15); border-radius:12px; padding:12px; margin-bottom:20px; font-size:0.78rem; color:var(--text-dim); line-height:1.5;">
                <i class="fa-solid fa-circle-info" style="color:#38bdf8; margin-right:4px;"></i>
                Pembayaran menggunakan <strong>{{ $topupGatewayName }}</strong>. Saldo yang masuk ke akun Anda adalah sebesar nominal top up (di luar biaya admin).
            </div>

            <div style="display:flex; gap:10px;">
                <button type="button" onclick="closeClientTopupModal()" style="flex:1; background:rgba(148,163,184,0.15); color:white; border:none; padding:12px; border-radius:12px; font-weight:600; cursor:pointer;">Batal</button>
                <button type="button" id="btnSubmitClientTopup" onclick="processClientTopup()" style="flex:2; background:linear-gradient(135deg, #6366f1, #4f46e5); color:white; border:none; padding:12px; border-radius:12px; font-weight:700; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:6px; box-shadow:0 4px 12px rgba(79,70,229,0.4);">
                    <i class="fa-solid fa-qrcode"></i> Lanjut Bayar
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Riwayat Saldo Client -->
    <div id="modalClientHistory" style="display:none; position:fixed; z-index:9999; left:0; top:0; width:100%; height:100%; background:rgba(11,17,36,0.85); backdrop-filter:blur(6px); align-items:center; justify-content:center; padding:16px;">
        <div style="background:#0f172a; border:1px solid rgba(99,102,241,0.3); border-radius:24px; width:min(520px, 100%); padding:24px; box-shadow:0 25px 50px rgba(0,0,0,0.5); color:#f8fafc; animation:modalSlide 0.2s ease-out; max-height:85vh; display:flex; flex-direction:column;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                <h3 style="margin:0; font-size:1.15rem; font-weight:700; display:flex; align-items:center; gap:8px;">
                    <i class="fa-solid fa-clock-rotate-left" style="color:#38bdf8;"></i> Riwayat Mutasi Saldo
                </h3>
                <button type="button" onclick="closeClientHistoryModal()" style="background:transparent; border:none; color:#94a3b8; font-size:1.4rem; cursor:pointer;">&times;</button>
            </div>

            <div id="clientHistoryLoading" style="text-align:center; padding:30px; color:var(--text-dim);">
                <i class="fa-solid fa-spinner fa-spin" style="font-size:1.5rem; color:#818cf8;"></i>
                <div style="margin-top:8px;">Memuat riwayat saldo...</div>
            </div>

            <div id="clientHistoryContent" style="display:none; overflow-y:auto; flex:1; padding-right:4px;">
                <div id="clientHistoryList" style="display:grid; gap:8px;">
                </div>
            </div>

            <div id="clientHistoryEmpty" style="display:none; text-align:center; padding:30px; color:var(--text-dim);">
                Belum ada transaksi saldo.
            </div>

            <div style="margin-top:16px; text-align:right;">
                <button type="button" onclick="closeClientHistoryModal()" style="background:rgba(148,163,184,0.15); color:white; border:none; padding:10px 18px; border-radius:10px; font-weight:600; cursor:pointer;">Tutup</button>
            </div>
        </div>
    </div>

    <!-- Snap JS SDK -->
    @if(($activeProvider ?? 'midtrans') === 'midtrans' && !empty($snapJsUrl) && !empty($clientKey))
        <script src="{{ $snapJsUrl }}" data-client-key="{{ $clientKey }}"></script>
    @endif

    <script>
        const topupFeeConfig = {
            type: '{{ $profile->admin_fee_type ?? 'flat' }}',
            flatFee: {{ (int) ($profile->admin_fee_flat ?? 2000) }},
            qrisType: '{{ $profile->admin_fee_qris_type ?? 'percentage' }}',
            qrisVal: {{ (float) ($profile->admin_fee_qris_value ?? 0.70) }},
            vaFee: {{ (int) ($profile->admin_fee_va ?? 4000) }},
            retailFee: {{ (int) ($profile->admin_fee_retail ?? 3000) }},
        };

        function formatRupiahClient(val) {
            return 'Rp ' + Math.max(0, Math.round(val)).toLocaleString('id-ID');
        }

        function updateTopupFeeSummary() {
            const nominal = Math.max(0, parseInt(document.getElementById('clientTopupAmount')?.value || 0) || 0);
            let fee = 0;
            let feeLabel = 'Biaya Admin:';

            if (nominal > 0) {
                if (topupFeeConfig.type === 'flat') {
                    fee = topupFeeConfig.flatFee;
                    feeLabel = 'Biaya Admin:';
                } else {
                    const selectedEl = document.querySelector('input[name="topup_payment_method"]:checked');
                    const method = selectedEl ? selectedEl.value : 'qris';
                    if (method === 'qris') {
                        if (topupFeeConfig.qrisType === 'percentage') {
                            fee = Math.round(nominal * (topupFeeConfig.qrisVal / 100));
                            feeLabel = 'Biaya Admin QRIS (' + topupFeeConfig.qrisVal + '%):';
                        } else {
                            fee = topupFeeConfig.qrisVal;
                            feeLabel = 'Biaya Admin QRIS:';
                        }
                    } else if (method === 'va') {
                        fee = topupFeeConfig.vaFee;
                        feeLabel = 'Biaya Admin VA:';
                    } else if (method === 'retail') {
                        fee = topupFeeConfig.retailFee;
                        feeLabel = 'Biaya Admin Retail:';
                    }
                }
            }

            document.getElementById('topupSummaryNominal').textContent = formatRupiahClient(nominal);
            document.getElementById('topupSummaryFeeLabel').textContent = feeLabel;
            document.getElementById('topupSummaryFee').textContent = formatRupiahClient(fee);
            document.getElementById('topupSummaryTotal').textContent = formatRupiahClient(nominal + fee);
        }

        function openClientTopupModal() {
            document.getElementById('modalClientTopup').style.display = 'flex';
            updateTopupFeeSummary();
            document.getElementById('clientTopupAmount').focus();
        }
        function closeClientTopupModal() {
            document.getElementById('modalClientTopup').style.display = 'none';
        }
        function setClientTopup(val) {
            document.getElementById('clientTopupAmount').value = val;
            updateTopupFeeSummary();
        }

        function openClientHistoryModal() {
            document.getElementById('modalClientHistory').style.display = 'flex';
            loadClientSaldoHistory();
        }
        function closeClientHistoryModal() {
            document.getElementById('modalClientHistory').style.display = 'none';
        }

        const PENDING_TOPUP_KEY = 'pending_topup_order_id_{{ $pelanggan->id_pelanggan ?? 0 }}';
        try {
            const legacyTopupOid = localStorage.getItem('pending_topup_order_id');
            if (legacyTopupOid) {
                if (legacyTopupOid.startsWith('TOPUP-{{ $pelanggan->id_pelanggan ?? 0 }}-')) {
                    localStorage.setItem(PENDING_TOPUP_KEY, legacyTopupOid);
                }
                localStorage.removeItem('pending_topup_order_id');
            }
        } catch (e) {}

        function processClientTopup() {
            const nominal = parseInt(document.getElementById('clientTopupAmount').value || 0);
            if (isNaN(nominal) || nominal < 10000) {
                alert('Minimal top up saldo adalah Rp 10.000');
                return;
            }

            const btn = document.getElementById('btnSubmitClientTopup');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyiapkan Pembayaran...';

            const selectedMethodEl = document.querySelector('input[name="topup_payment_method"]:checked');
            const selectedMethod = selectedMethodEl ? selectedMethodEl.value : 'qris';

            fetch('{{ route("client.saldo.topup_charge") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ nominal: nominal, payment_method: selectedMethod })
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-qrcode"></i> Lanjut Bayar';

                if (data.provider === 'duitku' && data.payment_url) {
                    closeClientTopupModal();
                    if (data.order_id) {
                        localStorage.setItem(PENDING_TOPUP_KEY, data.order_id);
                    }
                    window.location.href = data.payment_url;
                } else if (data.token) {
                    closeClientTopupModal();
                    if (data.order_id) {
                        localStorage.setItem(PENDING_TOPUP_KEY, data.order_id);
                    }
                    if (window.snap) {
                        window.snap.pay(data.token, {
                            onSuccess: function(result) {
                                const oid = (result && result.order_id) ? result.order_id : data.order_id;
                                verifyAndFinishTopup(oid, false);
                            },
                            onPending: function(result) {
                                const oid = (result && result.order_id) ? result.order_id : data.order_id;
                                if (oid) {
                                    localStorage.setItem(PENDING_TOPUP_KEY, oid);
                                }
                                verifyAndFinishTopup(oid, true);
                            },
                            onError: function(result) {
                                alert('Pembayaran QRIS gagal atau dibatalkan.');
                            },
                            onClose: function() {
                                const oid = data.order_id || localStorage.getItem(PENDING_TOPUP_KEY);
                                if (oid) {
                                    verifyAndFinishTopup(oid, true);
                                }
                            }
                        });
                    } else {
                        alert('Midtrans Snap tidak tersedia. Pastikan kredensial Midtrans telah dikonfigurasi.');
                    }
                } else {
                    alert(data.error || 'Gagal memulai transaksi Midtrans.');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-qrcode"></i> Lanjut Bayar QRIS';
                alert('Terjadi kesalahan koneksi.');
                console.error(err);
            });
        }

        function verifyAndFinishTopup(orderId, silentIfPending = false) {
            if (!orderId) {
                orderId = localStorage.getItem(PENDING_TOPUP_KEY);
            }
            if (!orderId) {
                if (!silentIfPending) {
                    alert('Tidak ada transaksi top up pending yang ditemukan.');
                }
                return;
            }

            let overlay = null;
            if (!silentIfPending) {
                overlay = document.createElement('div');
                overlay.id = 'topupVerifOverlay';
                overlay.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(15,23,42,0.7);backdrop-filter:blur(4px);z-index:99999;display:flex;flex-direction:column;align-items:center;justify-content:center;color:white;text-align:center;padding:20px;';
                overlay.innerHTML = `
                    <div style="background:#1e293b;border:1px solid #334155;border-radius:18px;padding:28px 36px;max-width:380px;box-shadow:0 20px 25px -5px rgba(0,0,0,0.5);">
                        <i class="fa-solid fa-spinner fa-spin" style="font-size:2.5rem;color:#6366f1;margin-bottom:14px;"></i>
                        <h3 style="margin:0 0 8px 0;font-size:1.15rem;font-weight:700;">Memverifikasi Pembayaran...</h3>
                        <p style="margin:0;font-size:0.85rem;color:#94a3b8;">Sedang memeriksa status pembayaran ke Payment Gateway. Mohon tunggu sebentar...</p>
                    </div>
                `;
                document.body.appendChild(overlay);
            }

            fetch('{{ route("client.saldo.topup_finish") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ order_id: orderId })
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                return { statusCode: res.status, data: data };
            })
            .then(({ statusCode, data: res }) => {
                if (overlay) overlay.remove();

                if (statusCode === 403 || statusCode === 404 || statusCode === 422) {
                    localStorage.removeItem(PENDING_TOPUP_KEY);
                    if (!silentIfPending && res.message) {
                        alert(res.message);
                    }
                    return;
                }

                if (res.status === 'success') {
                    localStorage.removeItem(PENDING_TOPUP_KEY);
                    alert(res.message || 'Top Up Saldo berhasil ditambahkan!');
                    window.location.reload();
                } else if (res.status === 'pending') {
                    if (!silentIfPending) {
                        alert(res.message || 'Pembayaran belum diselesaikan. Silakan selesaikan pembayaran Anda.');
                    }
                } else {
                    if (!silentIfPending) {
                        alert(res.message || 'Gagal memverifikasi status pembayaran.');
                    }
                }
            })
            .catch(err => {
                if (overlay) overlay.remove();
                console.error(err);
                if (!silentIfPending) {
                    alert('Gagal menghubungi server untuk verifikasi.');
                }
            });
        }

        function checkClientPendingTopup() {
            const oid = localStorage.getItem(PENDING_TOPUP_KEY);
            verifyAndFinishTopup(oid, false);
        }

        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const duitkuOrderId = urlParams.get('duitku_order_id');
            if (duitkuOrderId) {
                fetch('{{ route("payment.duitku_check") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ order_id: duitkuOrderId })
                })
                .then(res => res.json())
                .then(res => {
                    window.history.replaceState({}, document.title, '{{ route("dashboard") }}');
                    if (res.status === 'success') {
                        alert(res.message || 'Pembayaran tagihan berhasil dikonfirmasi!');
                        window.location.reload();
                    }
                })
                .catch(err => console.error(err));
            }

            const pendingOid = urlParams.get('duitku_topup_order_id') || localStorage.getItem(PENDING_TOPUP_KEY);
            if (pendingOid) {
                if (urlParams.get('duitku_topup_order_id')) {
                    window.history.replaceState({}, document.title, '{{ route("dashboard") }}');
                }
                verifyAndFinishTopup(pendingOid, !urlParams.get('duitku_topup_order_id'));
            }
        });

        function loadClientSaldoHistory() {
            const loading = document.getElementById('clientHistoryLoading');
            const content = document.getElementById('clientHistoryContent');
            const empty = document.getElementById('clientHistoryEmpty');
            const list = document.getElementById('clientHistoryList');

            loading.style.display = 'block';
            content.style.display = 'none';
            empty.style.display = 'none';
            list.innerHTML = '';

            fetch('{{ route("client.saldo.riwayat") }}')
                .then(res => res.json())
                .then(data => {
                    loading.style.display = 'none';
                    if (!data.mutasi || data.mutasi.length === 0) {
                        empty.style.display = 'block';
                    } else {
                        data.mutasi.forEach(m => {
                            const isMasuk = m.tipe === 'masuk';
                            const item = document.createElement('div');
                            item.style.cssText = 'background:rgba(30,41,59,0.7); border:1px solid rgba(148,163,184,0.12); border-radius:14px; padding:12px 16px; display:flex; justify-content:space-between; align-items:center;';
                            item.innerHTML = `
                                <div>
                                    <div style="font-weight:700; color:white; font-size:0.88rem;">${m.keterangan}</div>
                                    <div style="font-size:0.75rem; color:var(--text-dim); margin-top:2px;">${m.tanggal} &bull; Sisa: ${m.saldo_akhir_formatted}</div>
                                </div>
                                <strong style="color:${isMasuk ? '#34d399' : '#f87171'}; font-size:0.95rem; font-family:monospace;">
                                    ${m.jumlah_formatted}
                                </strong>
                            `;
                            list.appendChild(item);
                        });
                        content.style.display = 'block';
                    }
                })
                .catch(err => {
                    loading.style.display = 'none';
                    empty.style.display = 'block';
                    empty.innerText = 'Gagal memuat riwayat.';
                    console.error(err);
                });
        }
    </script>

    <!-- AJAX script to load live session stats and Uptime from router -->
    <script>
        (function () {
            // Modal script
            var btnOpen = document.getElementById('btnInformasi');
            var btnClose = document.getElementById('btnCloseInformasi');
            var modal = document.getElementById('infoModal');
            if (btnOpen && modal) {
                function openModal() { modal.classList.add('is-open'); }
                function closeModal() { modal.classList.remove('is-open'); }
                btnOpen.addEventListener('click', openModal);
                if (btnClose) btnClose.addEventListener('click', closeModal);
                modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
                document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });
            }

            // Live Router stats loading
            const connStatusEl = document.getElementById("connection-status");
            const dlUsageEl = document.getElementById("download-usage");
            const ulUsageEl = document.getElementById("upload-usage");
            const durationEl = document.getElementById("session-duration");
            
            const dlProgress = document.getElementById("dl-progress-bar");
            const ulProgress = document.getElementById("ul-progress-bar");
            const packageBadgeEl = document.getElementById("package-status-badge");

            // Format Bytes helper
            function formatBytes(bytes) {
                if (!bytes || bytes === 0) return '0 B';
                const k = 1024;
                const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
                const i = Math.floor(Math.log(bytes) / Math.log(k));
                return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
            }

            // Format Uptime helper for Mikrotik values to Indonesian
            function formatUptime(uptime) {
                if (!uptime || uptime === '0s') return '0 jam 0 menit';
                
                if (uptime.includes(':')) {
                    const parts = uptime.split(':');
                    if (parts.length === 3) {
                        const h = parseInt(parts[0], 10);
                        const m = parseInt(parts[1], 10);
                        return `${h} jam ${m} menit`;
                    }
                }
                
                let days = 0, hours = 0, minutes = 0;
                const dMatch = uptime.match(/(\d+)d/);
                const hMatch = uptime.match(/(\d+)h/);
                const mMatch = uptime.match(/(\d+)m/);
                
                if (dMatch) days = parseInt(dMatch[1], 10);
                if (hMatch) hours = parseInt(hMatch[1], 10);
                if (mMatch) minutes = parseInt(mMatch[1], 10);
                
                let res = [];
                if (days > 0) res.push(`${days} hari`);
                if (hours > 0 || days > 0) res.push(`${hours} jam`);
                res.push(`${minutes} menit`);
                
                return res.join(' ');
            }
            
            fetch("{{ route('dashboard.router_stats') }}")
                .then(r => r.json())
                .then(res => {
                    // Update connection status label and dot class based on server status response
                    if (res.status_label) {
                        if (connStatusEl) {
                            connStatusEl.innerHTML = `<span class="status-dot status-dot--${res.status_color}"></span> ${res.status_label}`;
                        }
                    } else {
                        // Fallback logic
                        if (connStatusEl) {
                            if (res.online) {
                                connStatusEl.innerHTML = '<span class="status-dot status-dot--success"></span> Internet Aktif';
                            } else {
                                const hasUnpaid = {{ $tagihanTotal > 0 ? 'true' : 'false' }};
                                if (hasUnpaid) {
                                    connStatusEl.innerHTML = '<span class="status-dot status-dot--danger"></span> Internet Terisolir';
                                } else {
                                    connStatusEl.innerHTML = '<span class="status-dot status-dot--success"></span> Internet Aktif';
                                }
                            }
                        }
                    }

                    // Update package status badge dynamically
                    if (packageBadgeEl && res.status) {
                        packageBadgeEl.className = "badge";
                        if (res.status === 'terisolir') {
                            packageBadgeEl.textContent = "Isolir";
                            packageBadgeEl.classList.add("badge-danger");
                        } else if (res.status === 'aktif') {
                            packageBadgeEl.textContent = "Aktif";
                            packageBadgeEl.classList.add("badge-success");
                        } else if (res.status === 'aktif_tidak_terhubung') {
                            packageBadgeEl.textContent = "Tidak Terhubung";
                            packageBadgeEl.classList.add("badge-warning");
                        }
                    }

                    // Populate dynamic bandwidth stats
                    if (dlUsageEl) dlUsageEl.textContent = formatBytes(res.bytes_out || 0);
                    if (ulUsageEl) ulUsageEl.textContent = formatBytes(res.bytes_in || 0);
                    if (durationEl) durationEl.textContent = formatUptime(res.uptime || '0s');
                    
                    // Set progress bar widths dynamically
                    const bytesOut = res.bytes_out || 0;
                    const bytesIn = res.bytes_in || 0;
                    const totalBytes = bytesOut + bytesIn;
                    if (totalBytes > 0) {
                        const dlPct = Math.round((bytesOut / totalBytes) * 100);
                        const ulPct = Math.round((bytesIn / totalBytes) * 100);
                        if (dlProgress) dlProgress.style.width = dlPct + "%";
                        if (ulProgress) ulProgress.style.width = ulPct + "%";
                    } else {
                        if (dlProgress) dlProgress.style.width = "0%";
                        if (ulProgress) ulProgress.style.width = "0%";
                    }
                })
                .catch(err => {
                    console.error("Gagal memuat stats router:", err);
                    if (connStatusEl) {
                        const hasUnpaid = {{ $tagihanTotal > 0 ? 'true' : 'false' }};
                        if (hasUnpaid) {
                            connStatusEl.innerHTML = '<span class="status-dot status-dot--danger"></span> Internet Terisolir';
                        } else {
                            connStatusEl.innerHTML = '<span class="status-dot status-dot--success"></span> Internet Aktif';
                        }
                    }
                    if (packageBadgeEl) {
                        packageBadgeEl.className = "badge";
                        const hasUnpaid = {{ $tagihanTotal > 0 ? 'true' : 'false' }};
                        if (hasUnpaid) {
                            packageBadgeEl.textContent = "Isolir";
                            packageBadgeEl.classList.add("badge-danger");
                        } else {
                            packageBadgeEl.textContent = "Tidak Terhubung";
                            packageBadgeEl.classList.add("badge-warning");
                        }
                    }
                    if (dlUsageEl) dlUsageEl.textContent = "0 B";
                    if (ulUsageEl) ulUsageEl.textContent = "0 B";
                    if (durationEl) durationEl.textContent = "0 jam 0 menit";
                    if (dlProgress) dlProgress.style.width = "0%";
                    if (ulProgress) ulProgress.style.width = "0%";
                });
        })();
    </script>
</body>
</html>
