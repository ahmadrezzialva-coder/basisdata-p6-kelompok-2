<?php
$pageTitle = $pageTitle ?? 'Warung Nasi Nani';
$activePage = $activePage ?? 'dashboard';
$flash = function_exists('get_flash') ? get_flash() : null;

$bulanIndo = [
    1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
];
$tanggalHariIni = date('d') . ' ' . $bulanIndo[(int) date('n')] . ' ' . date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - Warung Nasi Nani</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --brand-terracotta: #7C2D12;
            --brand-terracotta-dark: #5C200C;
            --accent-orange: #EA580C;
            --accent-orange-hover: #C2410C;
            --surface-bg: #F8F9FA;
            --ink-primary: #1F2937;
            --ink-secondary: #4B5563;
            --sidebar-width: 250px;
        }
        body {
            background-color: var(--surface-bg);
            color: var(--ink-primary);
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            min-height: 100dvh;
            margin: 0;
        }
        a[href], button, summary, select, label[for], input[type="checkbox"], input[type="radio"] {
            cursor: pointer;
        }
        button:disabled, input:disabled, select:disabled {
            cursor: not-allowed;
        }
        :focus-visible {
            outline: 3px solid var(--accent-orange);
            outline-offset: 2px;
        }
        .skip-link {
            position: absolute;
            left: -9999px;
            top: 0;
            background: #111827;
            color: #FFFFFF;
            padding: 0.75rem 1rem;
            z-index: 1080;
            font-weight: 600;
            text-decoration: none;
        }
        .skip-link:focus {
            left: 0.75rem;
            top: 0.75rem;
            border-radius: 0.375rem;
        }
        .app-shell {
            display: flex;
            min-height: 100dvh;
        }
        .sidebar-warung {
            width: var(--sidebar-width);
            background-color: #FFFFFF;
            border-right: 1px solid #E5E7EB;
            flex-shrink: 0;
        }
        @media (min-width: 992px) {
            .sidebar-warung.offcanvas-lg {
                position: sticky;
                top: 0;
                height: 100dvh;
                overflow-y: auto;
            }
        }
        .sidebar-brand {
            background-color: var(--brand-terracotta);
            color: #FFFFFF;
        }
        .sidebar-nav .nav-link {
            color: var(--ink-primary);
            font-weight: 500;
            padding: 0.65rem 0.9rem;
            border-radius: 0.5rem;
            min-height: 44px;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .sidebar-nav .nav-link:hover {
            background-color: #FFF7ED;
            color: var(--brand-terracotta);
        }
        .sidebar-nav .nav-link.active {
            background-color: var(--brand-terracotta);
            color: #FFFFFF;
            font-weight: 600;
        }
        .main-wrapper {
            flex: 1 1 auto;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }
        .topbar-warung {
            background-color: #FFFFFF;
            border-bottom: 1px solid #E5E7EB;
        }
        .hero-banner {
            background-color: #7A2E0E;
            color: #FFFFFF;
            border-radius: 16px;
        }
        .kpi-card {
            background-color: #FDF3EA;
            border: 1px solid #F3D9C4;
            border-radius: 16px;
            position: relative;
            overflow: hidden;
        }
        .kpi-icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background-color: #B84A14;
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
        }
        .kpi-deco {
            position: absolute;
            right: -0.5rem;
            bottom: -0.75rem;
            font-size: 4.5rem;
            line-height: 1;
            color: #B84A14;
            opacity: 0.08;
            pointer-events: none;
        }
        .quick-tile {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 0.75rem;
            text-decoration: none;
            color: var(--ink-primary);
            border: 1px solid rgba(0, 0, 0, 0.06);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .quick-tile:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.08) !important;
            color: var(--ink-primary);
        }
        .quick-icon {
            width: 44px;
            height: 44px;
            border-radius: 0.625rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }
        .btn-accent {
            background-color: var(--accent-orange);
            border-color: var(--accent-orange);
            color: #111827;
            font-weight: 600;
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
        }
        .btn-accent:hover, .btn-accent:active {
            background-color: var(--accent-orange-hover);
            border-color: var(--accent-orange-hover);
            color: #FFFFFF;
        }
        .btn-touch {
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
        }
        .angka {
            font-variant-numeric: tabular-nums;
        }
        .status-lunas, .status-selesai, .status-tersedia {
            background-color: #DCFCE7;
            color: #14532D;
        }
        .status-belum, .status-habis {
            background-color: #FEE2E2;
            color: #991B1B;
        }
        .status-diproses {
            background-color: #DBEAFE;
            color: #1E40AF;
        }
        .status-batal {
            background-color: #E5E7EB;
            color: #374151;
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                transition: none !important;
                animation: none !important;
            }
        }
    </style>
</head>
<body>
<a href="#main-content" class="skip-link">Lewati ke konten utama</a>

<div class="app-shell">
    <aside class="offcanvas-lg offcanvas-start sidebar-warung" tabindex="-1" id="sidebarNav" aria-label="Navigasi samping">
        <div class="sidebar-brand p-3 d-flex align-items-center justify-content-between">
            <a href="<?= e(app_url('index.php')) ?>" class="text-white text-decoration-none fw-bold d-flex align-items-center gap-2">
                <i class="bi bi-shop fs-5" aria-hidden="true"></i>
                <span>Warung Nasi Nani</span>
            </a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebarNav" aria-label="Tutup menu navigasi"></button>
        </div>

        <div class="p-3 d-flex flex-column gap-3 h-100">
            <a href="<?= e(app_url('penjualan/create.php')) ?>" class="btn btn-accent w-100">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                <span>Nota Baru</span>
            </a>

            <nav aria-label="Menu utama">
                <ul class="nav flex-column gap-1 sidebar-nav">
                    <li class="nav-item">
                        <a class="nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>" href="<?= e(app_url('index.php')) ?>" <?= $activePage === 'dashboard' ? 'aria-current="page"' : '' ?>>
                            <i class="bi bi-grid-1x2" aria-hidden="true"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $activePage === 'menu' ? 'active' : '' ?>" href="<?= e(app_url('menu/index.php')) ?>" <?= $activePage === 'menu' ? 'aria-current="page"' : '' ?>>
                            <i class="bi bi-journal-text" aria-hidden="true"></i>
                            <span>Daftar Menu</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $activePage === 'bahan' ? 'active' : '' ?>" href="<?= e(app_url('bahan/index.php')) ?>" <?= $activePage === 'bahan' ? 'aria-current="page"' : '' ?>>
                            <i class="bi bi-box-seam" aria-hidden="true"></i>
                            <span>Bahan Baku</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $activePage === 'pembelian' ? 'active' : '' ?>" href="<?= e(app_url('pembelian/index.php')) ?>" <?= $activePage === 'pembelian' ? 'aria-current="page"' : '' ?>>
                            <i class="bi bi-bag-plus" aria-hidden="true"></i>
                            <span>Pembelian Bahan</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $activePage === 'pemasok' ? 'active' : '' ?>" href="<?= e(app_url('pemasok/index.php')) ?>" <?= $activePage === 'pemasok' ? 'aria-current="page"' : '' ?>>
                            <i class="bi bi-truck" aria-hidden="true"></i>
                            <span>Pemasok</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $activePage === 'penjualan' ? 'active' : '' ?>" href="<?= e(app_url('penjualan/index.php')) ?>" <?= $activePage === 'penjualan' ? 'aria-current="page"' : '' ?>>
                            <i class="bi bi-receipt" aria-hidden="true"></i>
                            <span>Transaksi Penjualan</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>

    <div class="main-wrapper">
        <header class="topbar-warung px-3 px-md-4 py-2 d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm btn-touch d-lg-none px-3" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarNav" aria-controls="sidebarNav" aria-label="Buka menu navigasi">
                    <i class="bi bi-list" aria-hidden="true"></i>
                    <span>Menu</span>
                </button>
                <span class="fw-semibold"><?= e($pageTitle) ?></span>
            </div>

            <div class="d-flex align-items-center gap-3 small" style="color: #4B5563;">
                <span class="d-none d-sm-inline">
                    <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                    <?= e($tanggalHariIni) ?>
                </span>
                <span class="d-inline-flex align-items-center gap-2 fw-semibold" style="color: #1F2937;">
                    <i class="bi bi-person-circle fs-5" style="color: #7C2D12;" aria-hidden="true"></i>
                    <span>Owner / Admin</span>
                </span>
            </div>
        </header>

        <main id="main-content" class="container-fluid px-3 px-md-4 py-4 flex-grow-1">
            <?php if (!empty($dbError)): ?>
                <div class="alert alert-danger d-flex align-items-start gap-2 rounded-3 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill mt-1" aria-hidden="true"></i>
                    <div><?= e($dbError) ?></div>
                </div>
            <?php endif; ?>

            <?php if ($flash): ?>
                <?php
                $alertMap = [
                    'success' => ['class' => 'alert-success', 'icon' => 'bi-check-circle-fill'],
                    'warning' => ['class' => 'alert-warning', 'icon' => 'bi-exclamation-circle-fill'],
                    'danger'  => ['class' => 'alert-danger', 'icon' => 'bi-x-circle-fill'],
                ];
                $cfg = $alertMap[$flash['type']] ?? $alertMap['warning'];
                ?>
                <div class="alert <?= $cfg['class'] ?> alert-dismissible fade show d-flex align-items-center gap-2 rounded-3 shadow-sm" role="alert">
                    <i class="bi <?= $cfg['icon'] ?>" aria-hidden="true"></i>
                    <div><?= e($flash['message']) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pemberitahuan"></button>
                </div>
            <?php endif; ?>
