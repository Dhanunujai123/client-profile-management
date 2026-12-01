<?php
/**
 * Public Services Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/functions.php';

startSecureSession();

$pageTitle = 'Services';
$activePage = 'services';
require_once __DIR__ . '/includes/header.php';

$serviceCatalog = [
    ['icon' => 'bi-briefcase', 'title' => 'Business Consulting', 'desc' => 'Strategic growth planning, operational assessments, and executive advisory tailored to your market.'],
    ['icon' => 'bi-cpu', 'title' => 'Digital Transformation', 'desc' => 'Modernizing legacy workflows with automated systems, analytics, and integrated digital platforms.'],
    ['icon' => 'bi-code-slash', 'title' => 'Software & Web Development', 'desc' => 'Custom web applications, enterprise portals, and API integrations built for reliability.'],
    ['icon' => 'bi-cloud-check', 'title' => 'Cloud & Infrastructure', 'desc' => 'Scalable cloud architecture, database administration, and security hardening.'],
    ['icon' => 'bi-graph-up-arrow', 'title' => 'Financial & Tax Advisory', 'desc' => 'Corporate financial structuring, compliance reporting, and strategic budgeting.'],
    ['icon' => 'bi-shield-check', 'title' => 'Legal & Compliance', 'desc' => 'Regulatory readiness, contract governance, and privacy compliance frameworks.'],
    ['icon' => 'bi-megaphone', 'title' => 'Brand & Marketing Strategy', 'desc' => 'Positioning, corporate identity, and measurable demand-generation programs.'],
    ['icon' => 'bi-people', 'title' => 'HR & Talent Solutions', 'desc' => 'Workforce planning, executive onboarding, and organizational development.'],
    ['icon' => 'bi-headset', 'title' => 'Managed Support', 'desc' => 'Dedicated ongoing account management and technical support SLAs.'],
];
?>

<section class="py-5 bg-light-corporate border-bottom">
    <div class="container py-2">
        <h1 class="fw-bold text-navy mb-2">Our Services</h1>
        <p class="text-secondary lead mb-0">Select one or more services during client profile registration so our team can assign the right specialist.</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <?php foreach ($serviceCatalog as $item): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm rounded-4 p-4 feature-card">
                        <div class="feature-icon mb-3"><i class="bi <?= e($item['icon']) ?>"></i></div>
                        <h5 class="fw-bold text-navy"><?= e($item['title']) ?></h5>
                        <p class="text-secondary small mb-3"><?= e($item['desc']) ?></p>
                        <a href="<?= e(baseUrl('register.php')) ?>" class="mt-auto text-decoration-none fw-semibold small text-accent">
                            Request in Profile Form <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
