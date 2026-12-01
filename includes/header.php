<?php
/**
 * Public Website Header & Navigation Bar
 */

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Client Profile Management Portal';
$activePage = $activePage ?? 'home';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | ApexClient Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(baseUrl('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100 bg-white">
<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom sticky-top shadow-sm-subtle">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-navy" href="<?= e(baseUrl('index.php')) ?>">
            <span class="brand-logo-mark d-inline-flex align-items-center justify-content-center rounded-3">
                <i class="bi bi-building-check text-white"></i>
            </span>
            <span>ApexClient<span class="text-accent">.</span></span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavbar" aria-controls="publicNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="publicNavbar">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'home' ? 'active fw-semibold' : '' ?>" href="<?= e(baseUrl('index.php')) ?>">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'about' ? 'active fw-semibold' : '' ?>" href="<?= e(baseUrl('about.php')) ?>">About Us</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'services' ? 'active fw-semibold' : '' ?>" href="<?= e(baseUrl('services.php')) ?>">Services</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'register' ? 'active fw-semibold' : '' ?>" href="<?= e(baseUrl('register.php')) ?>">Register Profile</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'contact' ? 'active fw-semibold' : '' ?>" href="<?= e(baseUrl('contact.php')) ?>">Contact Us</a>
                </li>
                <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                    <a class="btn btn-primary-corporate btn-sm px-3 py-2" href="<?= e(baseUrl('register.php')) ?>">
                        <i class="bi bi-person-plus me-1"></i>Register Your Profile
                    </a>
                </li>
                <li class="nav-item ms-lg-1 mt-2 mt-lg-0">
                    <a class="btn btn-outline-secondary btn-sm px-3 py-2" href="<?= e(baseUrl('admin/login.php')) ?>">
                        <i class="bi bi-shield-lock me-1"></i>Admin
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<?php if ($flash): ?>
<div class="container mt-3">
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
</div>
<?php endif; ?>

<main class="flex-grow-1">
