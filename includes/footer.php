<?php
/**
 * Public Website Footer
 */

declare(strict_types=1);
?>
</main>

<footer class="footer-corporate text-light pt-5 pb-4 mt-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="brand-logo-mark d-inline-flex align-items-center justify-content-center rounded-3 bg-accent">
                        <i class="bi bi-building-check text-white"></i>
                    </span>
                    <span class="fs-5 fw-bold text-white">ApexClient Portal</span>
                </div>
                <p class="text-white-50 small mb-3">
                    A centralized, secure client onboarding and profile management platform designed for modern enterprises, advisory firms, and service organizations.
                </p>
                <div class="d-flex gap-3">
                    <a href="#" class="text-white-50 hover-white" aria-label="LinkedIn"><i class="bi bi-linkedin fs-5"></i></a>
                    <a href="#" class="text-white-50 hover-white" aria-label="Twitter"><i class="bi bi-twitter-x fs-5"></i></a>
                    <a href="#" class="text-white-50 hover-white" aria-label="Email"><i class="bi bi-envelope fs-5"></i></a>
                </div>
            </div>
            <div class="col-lg-2 col-md-6">
                <h6 class="text-uppercase fw-semibold small mb-3 text-white">Navigation</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a href="<?= e(baseUrl('index.php')) ?>" class="footer-link">Home</a></li>
                    <li><a href="<?= e(baseUrl('about.php')) ?>" class="footer-link">About Us</a></li>
                    <li><a href="<?= e(baseUrl('services.php')) ?>" class="footer-link">Services</a></li>
                    <li><a href="<?= e(baseUrl('register.php')) ?>" class="footer-link">Register Profile</a></li>
                    <li><a href="<?= e(baseUrl('contact.php')) ?>" class="footer-link">Contact Us</a></li>
                </ul>
            </div>
            <div class="col-lg-3 col-md-6">
                <h6 class="text-uppercase fw-semibold small mb-3 text-white">Portal Access</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a href="<?= e(baseUrl('register.php')) ?>" class="footer-link">New Client Onboarding</a></li>
                    <li><a href="<?= e(baseUrl('admin/login.php')) ?>" class="footer-link">Administrator Login</a></li>
                    <li><a href="<?= e(baseUrl('services.php')) ?>" class="footer-link">Advisory &amp; Consulting</a></li>
                    <li><a href="<?= e(baseUrl('contact.php')) ?>" class="footer-link">Support Desk</a></li>
                </ul>
            </div>
            <div class="col-lg-3 col-md-6">
                <h6 class="text-uppercase fw-semibold small mb-3 text-white">Contact Information</h6>
                <ul class="list-unstyled small text-white-50 d-grid gap-2">
                    <li><i class="bi bi-geo-alt me-2 text-accent-light"></i>400 Corporate Plaza, Suite 900</li>
                    <li><i class="bi bi-telephone me-2 text-accent-light"></i>+1 (555) 234-8910</li>
                    <li><i class="bi bi-envelope me-2 text-accent-light"></i>onboarding@apexclient.example</li>
                    <li><i class="bi bi-clock me-2 text-accent-light"></i>Mon – Fri: 9:00 AM – 6:00 PM</li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary opacity-25 my-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center small text-white-50">
            <span>&copy; <?= date('Y') ?> ApexClient Profile Management. All rights reserved.</span>
            <span>Secured with PDO &amp; Role-Based Administration</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(baseUrl('assets/js/main.js')) ?>"></script>
</body>
</html>
