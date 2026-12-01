<?php
/**
 * Admin Dashboard Layout Header & Collapsible Sidebar
 */

declare(strict_types=1);

$adminPageTitle = $adminPageTitle ?? 'Admin Dashboard';
$adminActive = $adminActive ?? 'dashboard';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($adminPageTitle) ?> | ApexClient Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(baseUrl('assets/css/admin.css')) ?>" rel="stylesheet">
</head>
<body class="admin-body">
<div class="admin-wrapper d-flex">
    <!-- Sidebar -->
    <aside id="adminSidebar" class="admin-sidebar d-flex flex-column text-white">
        <div class="sidebar-header d-flex align-items-center justify-content-between px-3 py-3 border-bottom border-white border-opacity-10">
            <a href="<?= e(baseUrl('admin/dashboard.php')) ?>" class="d-flex align-items-center gap-2 text-white text-decoration-none fw-bold">
                <span class="brand-badge"><i class="bi bi-building-check"></i></span>
                <span>ApexClient</span>
            </a>
            <button type="button" id="sidebarCloseBtn" class="btn btn-sm btn-link text-white d-lg-none p-0" aria-label="Close sidebar">
                <i class="bi bi-x-lg fs-5"></i>
            </button>
        </div>

        <div class="px-3 py-2 small text-uppercase text-white-50 fw-semibold mt-2">Management</div>
        <nav class="nav flex-column px-2 gap-1 flex-grow-1">
            <a class="sidebar-link <?= $adminActive === 'dashboard' ? 'active' : '' ?>" href="<?= e(baseUrl('admin/dashboard.php')) ?>">
                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
            </a>
            <a class="sidebar-link <?= $adminActive === 'profiles' ? 'active' : '' ?>" href="<?= e(baseUrl('admin/profiles.php')) ?>">
                <i class="bi bi-people"></i><span>All Profiles</span>
            </a>
            <a class="sidebar-link <?= $adminActive === 'add-profile' ? 'active' : '' ?>" href="<?= e(baseUrl('admin/add-profile.php')) ?>">
                <i class="bi bi-person-plus"></i><span>Add New Profile</span>
            </a>
            <a class="sidebar-link <?= $adminActive === 'pending' ? 'active' : '' ?>" href="<?= e(baseUrl('admin/profiles.php?status=Pending')) ?>">
                <i class="bi bi-hourglass-split"></i><span>Pending Profiles</span>
            </a>
            <a class="sidebar-link <?= $adminActive === 'approved' ? 'active' : '' ?>" href="<?= e(baseUrl('admin/profiles.php?status=Approved')) ?>">
                <i class="bi bi-check-circle"></i><span>Approved Profiles</span>
            </a>
            <a class="sidebar-link <?= $adminActive === 'rejected' ? 'active' : '' ?>" href="<?= e(baseUrl('admin/profiles.php?status=Rejected')) ?>">
                <i class="bi bi-x-circle"></i><span>Rejected Profiles</span>
            </a>
            <a class="sidebar-link <?= $adminActive === 'reports' ? 'active' : '' ?>" href="<?= e(baseUrl('admin/reports.php')) ?>">
                <i class="bi bi-bar-chart-line"></i><span>Reports</span>
            </a>
            <a class="sidebar-link <?= $adminActive === 'settings' ? 'active' : '' ?>" href="<?= e(baseUrl('admin/settings.php')) ?>">
                <i class="bi bi-gear"></i><span>Admin Settings</span>
            </a>
        </nav>

        <div class="p-3 border-top border-white border-opacity-10">
            <a class="sidebar-link text-danger-subtle" href="<?= e(baseUrl('admin/logout.php')) ?>">
                <i class="bi bi-box-arrow-right"></i><span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="admin-main flex-grow-1 d-flex flex-column min-w-0">
        <!-- Top Navigation -->
        <header class="admin-topbar bg-white border-bottom px-3 px-lg-4 py-2 d-flex align-items-center justify-content-between sticky-top">
            <div class="d-flex align-items-center gap-3">
                <button type="button" id="sidebarToggleBtn" class="btn btn-light border btn-sm d-lg-none" aria-label="Toggle sidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h1 class="h5 fw-bold text-navy mb-0"><?= e($adminPageTitle) ?></h1>
            </div>
            <div class="d-flex align-items-center gap-3">
                <a href="<?= e(baseUrl('index.php')) ?>" target="_blank" class="btn btn-outline-secondary btn-sm d-none sm-inline-flex d-sm-inline-flex align-items-center gap-1">
                    <i class="bi bi-box-arrow-up-right"></i><span>Public Site</span>
                </a>
                <div class="dropdown">
                    <button class="btn btn-light border btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle text-accent"></i>
                        <span class="fw-medium"><?= e($_SESSION['admin_username'] ?? 'Admin') ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><span class="dropdown-item-text small text-muted">Role: <?= e(ucfirst((string)($_SESSION['admin_role'] ?? 'admin'))) ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= e(baseUrl('admin/settings.php')) ?>"><i class="bi bi-gear me-2"></i>Settings</a></li>
                        <li><a class="dropdown-item text-danger" href="<?= e(baseUrl('admin/logout.php')) ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="p-3 p-lg-4 flex-grow-1">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm border-0" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
