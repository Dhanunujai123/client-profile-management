<?php
/**
 * Public Homepage
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/functions.php';

startSecureSession();

$pageTitle = 'Home';
$activePage = 'home';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section py-5 py-lg-6 border-bottom">
    <div class="container py-lg-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="badge bg-primary-subtle text-primary fw-semibold px-3 py-2 rounded-pill mb-3">
                    <i class="bi bi-shield-check me-1"></i>Enterprise Client Onboarding
                </span>
                <h1 class="display-5 fw-bold text-navy mb-3 lh-sm">
                    Streamlined Client Profile Management &amp; Verification
                </h1>
                <p class="lead text-secondary mb-4">
                    Submit your personal, contact, and professional profile in minutes through our structured onboarding portal. Every submission is securely validated, assigned a unique Profile ID, and reviewed by our dedicated administration team.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= e(baseUrl('register.php')) ?>" class="btn btn-primary-corporate btn-lg px-4 py-3 shadow-sm">
                        <i class="bi bi-person-plus-fill me-2"></i>Register Your Profile
                    </a>
                    <a href="<?= e(baseUrl('services.php')) ?>" class="btn btn-outline-navy btn-lg px-4 py-3">
                        Explore Services
                    </a>
                </div>
                <div class="row g-3 mt-4 pt-3 border-top">
                    <div class="col-4">
                        <div class="fw-bold fs-4 text-navy">100%</div>
                        <div class="small text-muted">Validated Records</div>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold fs-4 text-navy">Unique ID</div>
                        <div class="small text-muted">Instant Tracking</div>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold fs-4 text-navy">Encrypted</div>
                        <div class="small text-muted">Document Storage</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="card-header bg-navy text-white py-3 px-4 d-flex align-items-center justify-content-between">
                        <span class="fw-semibold"><i class="bi bi-card-checklist me-2"></i>Onboarding Checklist</span>
                        <span class="badge bg-accent">5 Simple Sections</span>
                    </div>
                    <div class="card-body p-4 bg-white">
                        <ul class="list-unstyled mb-0 d-grid gap-3">
                            <li class="d-flex align-items-start gap-3">
                                <span class="step-icon"><i class="bi bi-person-badge"></i></span>
                                <div>
                                    <div class="fw-semibold text-navy">1. Personal Information</div>
                                    <small class="text-muted">Full name, nationality, date of birth, and profile photo.</small>
                                </div>
                            </li>
                            <li class="d-flex align-items-start gap-3">
                                <span class="step-icon"><i class="bi bi-geo-alt"></i></span>
                                <div>
                                    <div class="fw-semibold text-navy">2. Contact &amp; Address</div>
                                    <small class="text-muted">Verified email, mobile, WhatsApp, and mailing address.</small>
                                </div>
                            </li>
                            <li class="d-flex align-items-start gap-3">
                                <span class="step-icon"><i class="bi bi-briefcase"></i></span>
                                <div>
                                    <div class="fw-semibold text-navy">3. Professional Background</div>
                                    <small class="text-muted">Company, designation, industry, and experience.</small>
                                </div>
                            </li>
                            <li class="d-flex align-items-start gap-3">
                                <span class="step-icon"><i class="bi bi-file-earmark-arrow-up"></i></span>
                                <div>
                                    <div class="fw-semibold text-navy">4. Services &amp; Documents</div>
                                    <small class="text-muted">Select required services and upload supporting files.</small>
                                </div>
                            </li>
                            <li class="d-flex align-items-start gap-3">
                                <span class="step-icon"><i class="bi bi-check2-circle"></i></span>
                                <div>
                                    <div class="fw-semibold text-navy">5. Consent &amp; Profile ID</div>
                                    <small class="text-muted">Instant confirmation with a unique tracking code.</small>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-5 bg-light-corporate">
    <div class="container py-3">
        <div class="text-center mx-auto mb-5" style="max-width: 680px;">
            <span class="text-accent fw-semibold text-uppercase small">Platform Capabilities</span>
            <h2 class="fw-bold text-navy mt-1">Built for Accuracy, Security, and Speed</h2>
            <p class="text-secondary">Our client profile management system combines an intuitive onboarding experience with rigorous backend validation and centralized administration.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm rounded-4 p-4 feature-card">
                    <div class="feature-icon mb-3"><i class="bi bi-ui-checks-grid"></i></div>
                    <h5 class="fw-bold text-navy">Structured Multi-Section Intake</h5>
                    <p class="text-secondary small mb-0">Clear, logical sections ensure every client provides complete personal, contact, and corporate details without confusion.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm rounded-4 p-4 feature-card">
                    <div class="feature-icon mb-3"><i class="bi bi-shield-lock"></i></div>
                    <h5 class="fw-bold text-navy">Strict Server-Side Validation</h5>
                    <p class="text-secondary small mb-0">Every field, email, phone number, and uploaded document is verified on the server using prepared PDO statements and MIME inspection.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm rounded-4 p-4 feature-card">
                    <div class="feature-icon mb-3"><i class="bi bi-upc-scan"></i></div>
                    <h5 class="fw-bold text-navy">Automatic Profile IDs</h5>
                    <p class="text-secondary small mb-0">Each registered profile receives a unique, collision-free Profile ID and timestamped audit trail upon submission.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm rounded-4 p-4 feature-card">
                    <div class="feature-icon mb-3"><i class="bi bi-folder2-open"></i></div>
                    <h5 class="fw-bold text-navy">Protected Document Uploads</h5>
                    <p class="text-secondary small mb-0">Supporting PDFs, Word documents, and images are stored outside direct web access and served only to authenticated admins.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm rounded-4 p-4 feature-card">
                    <div class="feature-icon mb-3"><i class="bi bi-kanban"></i></div>
                    <h5 class="fw-bold text-navy">Status &amp; Review Workflow</h5>
                    <p class="text-secondary small mb-0">Administrators review, approve, or reject profiles with complete activity logging and real-time reporting.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm rounded-4 p-4 feature-card">
                    <div class="feature-icon mb-3"><i class="bi bi-phone"></i></div>
                    <h5 class="fw-bold text-navy">Fully Responsive Experience</h5>
                    <p class="text-secondary small mb-0">Designed with Bootstrap 5 so clients and administrators can work seamlessly across desktop, tablet, and mobile devices.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How It Works Section -->
<section class="py-5 bg-white">
    <div class="container py-3">
        <div class="text-center mx-auto mb-5" style="max-width: 640px;">
            <span class="text-accent fw-semibold text-uppercase small">Simple Process</span>
            <h2 class="fw-bold text-navy mt-1">How It Works</h2>
            <p class="text-secondary">Three straightforward steps from initial registration to approved client status.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="p-4 border rounded-4 h-100 position-relative">
                    <span class="badge bg-navy text-white rounded-pill px-3 py-2 mb-3">Step 01</span>
                    <h5 class="fw-bold text-navy">Complete Your Profile</h5>
                    <p class="text-secondary small mb-0">Fill out the 5-section registration form with your personal, contact, professional, and service requirements, and attach any supporting documents.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-4 border rounded-4 h-100 position-relative">
                    <span class="badge bg-accent text-white rounded-pill px-3 py-2 mb-3">Step 02</span>
                    <h5 class="fw-bold text-navy">Receive Your Profile ID</h5>
                    <p class="text-secondary small mb-0">Upon validation, your data is saved securely in MySQL and you immediately receive a unique Profile ID on the confirmation page.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-4 border rounded-4 h-100 position-relative">
                    <span class="badge bg-success text-white rounded-pill px-3 py-2 mb-3">Step 03</span>
                    <h5 class="fw-bold text-navy">Admin Review &amp; Approval</h5>
                    <p class="text-secondary small mb-0">Our administrative team verifies your profile, updates your approval status, and coordinates the requested services.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Contact CTA Banner -->
<section class="py-5 bg-navy text-white">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <h2 class="fw-bold mb-2">Ready to Register Your Client Profile?</h2>
                <p class="text-white-50 mb-0">Start your onboarding now or reach out to our team if you have questions about required documentation.</p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="<?= e(baseUrl('register.php')) ?>" class="btn btn-light text-navy fw-semibold btn-lg me-2 mb-2 mb-sm-0">
                    Register Now
                </a>
                <a href="<?= e(baseUrl('contact.php')) ?>" class="btn btn-outline-light btn-lg">
                    Contact Us
                </a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
