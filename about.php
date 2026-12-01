<?php
/**
 * Public About Us Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/functions.php';

startSecureSession();

$pageTitle = 'About Us';
$activePage = 'about';
require_once __DIR__ . '/includes/header.php';
?>

<section class="py-5 bg-light-corporate border-bottom">
    <div class="container py-2">
        <h1 class="fw-bold text-navy mb-2">About ApexClient Portal</h1>
        <p class="text-secondary lead mb-0">Reliable, transparent, and secure client profile management for growing organizations.</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6">
                <h2 class="fw-bold text-navy mb-3">Centralizing Client Relationships with Integrity</h2>
                <p class="text-secondary">
                    ApexClient Portal was engineered to replace scattered spreadsheets, email attachments, and inconsistent intake forms with a unified, database-driven client onboarding platform.
                </p>
                <p class="text-secondary">
                    Whether onboarding individual clients, startup founders, or enterprise partners, our system ensures every profile is captured with consistent data hygiene, verified contact channels, and full administrative auditability.
                </p>
                <div class="row g-3 mt-3">
                    <div class="col-sm-6">
                        <div class="p-3 bg-light-corporate rounded-3 border">
                            <div class="fw-bold text-navy"><i class="bi bi-check-circle-fill text-accent me-2"></i>Data Privacy First</div>
                            <small class="text-muted">Explicit consent tracking and protected document storage.</small>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 bg-light-corporate rounded-3 border">
                            <div class="fw-bold text-navy"><i class="bi bi-check-circle-fill text-accent me-2"></i>Audit-Ready Logs</div>
                            <small class="text-muted">Every creation, edit, and status change is recorded.</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-light-corporate">
                    <h5 class="fw-bold text-navy mb-3">Our Core Principles</h5>
                    <div class="d-grid gap-3">
                        <div class="d-flex gap-3">
                            <i class="bi bi-lock-fill text-accent fs-4"></i>
                            <div>
                                <h6 class="fw-semibold text-navy mb-1">Security by Design</h6>
                                <p class="small text-secondary mb-0">Prepared PDO queries, CSRF protection, strict upload validation, and role-based admin access.</p>
                            </div>
                        </div>
                        <div class="d-flex gap-3">
                            <i class="bi bi-speedometer2 text-accent fs-4"></i>
                            <div>
                                <h6 class="fw-semibold text-navy mb-1">Operational Efficiency</h6>
                                <p class="small text-secondary mb-0">Instant search, multi-column sorting, category filters, and one-click CSV reporting.</p>
                            </div>
                        </div>
                        <div class="d-flex gap-3">
                            <i class="bi bi-people-fill text-accent fs-4"></i>
                            <div>
                                <h6 class="fw-semibold text-navy mb-1">Client-Centric Experience</h6>
                                <p class="small text-secondary mb-0">Clean, accessible forms with clear guidance and instant Profile ID confirmation.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
