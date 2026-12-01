<?php
/**
 * Public Contact Us Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/functions.php';

startSecureSession();

$contactSuccess = false;
$contactErrors = [];
$old = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $contactErrors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $old['name'] = trim((string)($_POST['name'] ?? ''));
        $old['email'] = trim((string)($_POST['email'] ?? ''));
        $old['subject'] = trim((string)($_POST['subject'] ?? ''));
        $old['message'] = trim((string)($_POST['message'] ?? ''));

        if ($old['name'] === '') {
            $contactErrors[] = 'Please enter your full name.';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $contactErrors[] = 'Please enter a valid email address.';
        }
        if ($old['subject'] === '') {
            $contactErrors[] = 'Please enter a subject.';
        }
        if ($old['message'] === '') {
            $contactErrors[] = 'Please enter your message.';
        }

        if (empty($contactErrors)) {
            $contactSuccess = true;
            $old = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
        }
    }
}

$pageTitle = 'Contact Us';
$activePage = 'contact';
require_once __DIR__ . '/includes/header.php';
?>

<section class="py-5 bg-light-corporate border-bottom">
    <div class="container py-2">
        <h1 class="fw-bold text-navy mb-2">Contact Us</h1>
        <p class="text-secondary lead mb-0">Have questions about client registration or account verification? Reach our support desk.</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-navy text-white">
                    <h4 class="fw-bold mb-3">Corporate Office</h4>
                    <p class="text-white-50 small mb-4">Our onboarding specialists are available Monday through Friday to assist with corporate and individual registrations.</p>
                    <div class="d-grid gap-3">
                        <div class="d-flex gap-3">
                            <i class="bi bi-geo-alt-fill text-accent-light fs-5"></i>
                            <div>
                                <div class="fw-semibold">Address</div>
                                <div class="small text-white-50">400 Corporate Plaza, Suite 900, New York, NY 10001</div>
                            </div>
                        </div>
                        <div class="d-flex gap-3">
                            <i class="bi bi-telephone-fill text-accent-light fs-5"></i>
                            <div>
                                <div class="fw-semibold">Phone</div>
                                <div class="small text-white-50">+1 (555) 234-8910</div>
                            </div>
                        </div>
                        <div class="d-flex gap-3">
                            <i class="bi bi-envelope-fill text-accent-light fs-5"></i>
                            <div>
                                <div class="fw-semibold">Email</div>
                                <div class="small text-white-50">onboarding@apexclient.example</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <h4 class="fw-bold text-navy mb-3">Send Us a Message</h4>
                    <?php if ($contactSuccess): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle-fill me-2"></i>Thank you for contacting us. Our team has received your inquiry and will respond shortly.
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($contactErrors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($contactErrors as $err): ?>
                                    <li><?= e($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    <form method="POST" action="<?= e(baseUrl('contact.php')) ?>" novalidate>
                        <?= csrfField() ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" value="<?= e($old['name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Subject <span class="text-danger">*</span></label>
                                <input type="text" name="subject" class="form-control" value="<?= e($old['subject']) ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Message <span class="text-danger">*</span></label>
                                <textarea name="message" rows="4" class="form-control" required><?= e($old['message']) ?></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary-corporate px-4 py-2">
                                    <i class="bi bi-send me-2"></i>Send Inquiry
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
