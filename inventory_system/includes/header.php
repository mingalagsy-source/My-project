<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';
requireLogin();

$current_page = basename($_SERVER['PHP_SELF'], '.php');
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? htmlspecialchars($page_title) . ' - ' : '' ?>Inventory Management System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <style>
        :root {
            --sidebar-width: 260px;
            --sidebar-bg: #1a1f2e;
            --sidebar-hover: #2d3548;
            --sidebar-active: #4e73df;
            --topbar-height: 60px;
            --primary: #4e73df;
            --success: #1cc88a;
            --warning: #f6c23e;
            --danger: #e74a3b;
            --info: #36b9cc;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f6f9;
            overflow-x: hidden;
        }

        /* Sidebar */
        #sidebar {
            width: var(--sidebar-width);
            min-height: 100vh;
            background: var(--sidebar-bg);
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
            transition: all 0.3s ease;
            overflow-y: auto;
        }

        #sidebar.collapsed {
            width: 70px;
        }

        #sidebar .sidebar-brand {
            padding: 20px 15px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        #sidebar .sidebar-brand .brand-text {
            color: #fff;
            font-size: 1.1rem;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
        }

        #sidebar .sidebar-brand .brand-icon {
            color: var(--primary);
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        #sidebar .nav-section-title {
            color: rgba(255,255,255,0.4);
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 15px 20px 5px;
            white-space: nowrap;
            overflow: hidden;
        }

        #sidebar .nav-link {
            color: rgba(255,255,255,0.7);
            padding: 10px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.2s;
            border-radius: 0;
            white-space: nowrap;
        }

        #sidebar .nav-link:hover {
            color: #fff;
            background: var(--sidebar-hover);
        }

        #sidebar .nav-link.active {
            color: #fff;
            background: var(--sidebar-active);
        }

        #sidebar .nav-link i {
            font-size: 1.1rem;
            flex-shrink: 0;
            width: 20px;
            text-align: center;
        }

        #sidebar .nav-link .link-text {
            overflow: hidden;
        }

        /* Main Content */
        #main-content {
            margin-left: var(--sidebar-width);
            transition: all 0.3s ease;
            min-height: 100vh;
        }

        #main-content.expanded {
            margin-left: 70px;
        }

        /* Topbar */
        #topbar {
            height: var(--topbar-height);
            background: #fff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            padding: 0 20px;
            position: sticky;
            top: 0;
            z-index: 999;
        }

        #topbar .topbar-right {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        /* Cards */
        .stat-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            transition: transform 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
        }

        .stat-card .card-body {
            padding: 20px;
        }

        .stat-card .stat-icon {
            width: 55px;
            height: 55px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        /* Content Cards */
        .content-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        }

        .content-card .card-header {
            background: #fff;
            border-bottom: 1px solid #eee;
            border-radius: 12px 12px 0 0 !important;
            padding: 15px 20px;
            font-weight: 600;
        }

        /* Page Header */
        .page-header {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        }

        /* Badges */
        .badge-active { background-color: #d4edda; color: #155724; }
        .badge-inactive { background-color: #f8d7da; color: #721c24; }

        /* Table */
        .table th {
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6c757d;
            border-top: none;
        }

        /* Responsive */
        @media (max-width: 768px) {
            #sidebar {
                left: -var(--sidebar-width);
                width: var(--sidebar-width);
            }
            #sidebar.mobile-open {
                left: 0;
            }
            #main-content {
                margin-left: 0;
            }
        }

        .page-content {
            padding: 25px;
        }

        /* Alert auto-dismiss */
        .alert-auto {
            animation: fadeOut 0.5s ease 4s forwards;
        }

        @keyframes fadeOut {
            to { opacity: 0; height: 0; padding: 0; margin: 0; overflow: hidden; }
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<nav id="sidebar">
    <div class="sidebar-brand">
        <i class="bi bi-boxes brand-icon"></i>
        <span class="brand-text">IMS Pro</span>
    </div>

    <div class="nav flex-column mt-2">
        <div class="nav-section-title">Main</div>
        <a href="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>dashboard.php"
           class="nav-link <?= ($current_page === 'dashboard') ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i>
            <span class="link-text">Dashboard</span>
        </a>

        <div class="nav-section-title">Inventory</div>
        <a href="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>modules/categories/index.php"
           class="nav-link <?= ($current_dir === 'categories') ? 'active' : '' ?>">
            <i class="bi bi-tags"></i>
            <span class="link-text">Categories</span>
        </a>
        <a href="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>modules/materials/index.php"
           class="nav-link <?= ($current_dir === 'materials') ? 'active' : '' ?>">
            <i class="bi bi-box-seam"></i>
            <span class="link-text">Materials / Products</span>
        </a>
        <a href="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>modules/adjustments/index.php"
           class="nav-link <?= ($current_dir === 'adjustments') ? 'active' : '' ?>">
            <i class="bi bi-sliders"></i>
            <span class="link-text">Stock Adjustments</span>
        </a>

        <div class="nav-section-title">Transactions</div>
        <a href="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>modules/purchases/index.php"
           class="nav-link <?= ($current_dir === 'purchases') ? 'active' : '' ?>">
            <i class="bi bi-cart-plus"></i>
            <span class="link-text">Purchases</span>
        </a>
        <a href="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>modules/sales/index.php"
           class="nav-link <?= ($current_dir === 'sales') ? 'active' : '' ?>">
            <i class="bi bi-bag-check"></i>
            <span class="link-text">Sales</span>
        </a>

        <div class="nav-section-title">Contacts</div>
        <a href="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>modules/suppliers/index.php"
           class="nav-link <?= ($current_dir === 'suppliers') ? 'active' : '' ?>">
            <i class="bi bi-truck"></i>
            <span class="link-text">Suppliers</span>
        </a>
        <a href="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>modules/customers/index.php"
           class="nav-link <?= ($current_dir === 'customers') ? 'active' : '' ?>">
            <i class="bi bi-people"></i>
            <span class="link-text">Customers</span>
        </a>

        <div class="nav-section-title">Reports</div>
        <a href="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>modules/reports/index.php"
           class="nav-link <?= ($current_dir === 'reports') ? 'active' : '' ?>">
            <i class="bi bi-bar-chart-line"></i>
            <span class="link-text">Reports</span>
        </a>

        <?php if (hasRole(['Admin', 'Manager'])): ?>
        <div class="nav-section-title">Administration</div>
        <a href="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>modules/users/index.php"
           class="nav-link <?= ($current_dir === 'users') ? 'active' : '' ?>">
            <i class="bi bi-person-gear"></i>
            <span class="link-text">Users</span>
        </a>
        <a href="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>modules/reports/logs.php"
           class="nav-link <?= ($current_page === 'logs') ? 'active' : '' ?>">
            <i class="bi bi-journal-text"></i>
            <span class="link-text">Activity Logs</span>
        </a>
        <?php endif; ?>
    </div>
</nav>

<!-- Main Content -->
<div id="main-content">
    <!-- Topbar -->
    <div id="topbar">
        <button class="btn btn-sm btn-light" id="sidebarToggle">
            <i class="bi bi-list fs-5"></i>
        </button>

        <div class="topbar-right">
            <div class="dropdown">
                <button class="btn btn-sm btn-light dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center"
                         style="width:32px;height:32px;font-size:0.85rem;font-weight:600;">
                        <?= strtoupper(substr($_SESSION['fullname'] ?? 'U', 0, 1)) ?>
                    </div>
                    <span class="d-none d-md-inline"><?= htmlspecialchars($_SESSION['fullname'] ?? 'User') ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><h6 class="dropdown-header"><?= htmlspecialchars($_SESSION['role'] ?? '') ?></h6></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 2) ?>logout.php">
                        <i class="bi bi-box-arrow-right me-2"></i>Logout
                    </a></li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Page Content -->
    <div class="page-content">
