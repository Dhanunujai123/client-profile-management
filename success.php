<?php
/**
 * Public Registration Success Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/functions.php';

startSecureSession();

$successData = $_SESSION['registration_success'] ?? null;
if (!$successData || empty($successData['profile_code'])) {
    header('Location: ' . baseUrl('index.php'));
    exit;
}

// Clear success payload after reading so sensitive state isn't lingered
unset($_SESSION['registration_success']);

$pageTitle = 'Registration Successful';
$activePage = 'register';
require_once __DIR__ . '/includes/header.php';
?>

<section class="py-5 my-4">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="card border-0 shadow-lg rounded-4 text-center p-4 p-md-5">
                    <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success" style="width: 76px; height: 76px;">
                        <i class="bi bi-check-circle-fill fs-1"></i>
                    </div>
                    <h1 class="h2 fw-bold text-navy mb-2">Registration Successful!</h1>
                    <p class="text-secondary mb-4">
                        Thank you for registering your client profile with ApexClient Portal. Your submission has been securely recorded and is now pending administrative review.
                    </p>

                    <div class="bg-light-corporate border rounded-4 p-4 mb-4">
                        <div class="text-uppercase small fw-semibold text-muted mb-1">Your Generated Profile ID</div>
                        <div class="display-6 fw-bold text-accent mb-1"><?= e($successData['profile_code']) ?></div>
                        <div class="small text-muted">Submitted on <?= e($successData['submitted_at']) ?></div>
                    </div>

                    <p class="small text-muted mb-4">
                        Please save your Profile ID for future reference or inquiries with our support team.
                    </p>

                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a href="<?= e(baseUrl('index.php')) ?>" class="btn btn-primary-corporate px-4 py-2">
                            <i class="bi bi-house-door me-2"></i>Return to Homepage
                        </a>
                        <a href="<?= e(baseUrl('register.php')) ?>" class="btn btn-outline-navy px-4 py-2">
                            Register Another Profile
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
