/**
 * Public Website Client-Side Validation & Duplicate Submission Guard
 */
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('clientRegistrationForm');
    if (!form) return;

    const submitBtn = document.getElementById('submitProfileBtn');
    const phoneRegex = /^\+?[0-9\s\-()]{7,20}$/;

    form.addEventListener('submit', function (event) {
        let isValid = form.checkValidity();

        // Additional client-side phone validation
        ['mobile', 'alternate_mobile', 'whatsapp_number'].forEach(function (fieldId) {
            const el = document.getElementById(fieldId);
            if (!el) return;
            const val = el.value.trim();
            if (val !== '' && !phoneRegex.test(val)) {
                el.setCustomValidity('Please enter a valid phone number (7–20 digits).');
                isValid = false;
            } else {
                el.setCustomValidity('');
            }
        });

        // Validate profile photo size (max 2 MB)
        const photoEl = document.getElementById('profile_photo');
        if (photoEl && photoEl.files.length > 0) {
            if (photoEl.files[0].size > 2 * 1024 * 1024) {
                photoEl.setCustomValidity('Profile photo must not exceed 2 MB.');
                isValid = false;
            } else {
                photoEl.setCustomValidity('');
            }
        }

        // Validate supporting documents count (max 5) & size (max 5 MB each)
        const docsEl = document.getElementById('documents');
        if (docsEl && docsEl.files.length > 0) {
            if (docsEl.files.length > 5) {
                docsEl.setCustomValidity('You can upload a maximum of 5 documents.');
                isValid = false;
            } else {
                let tooLarge = false;
                for (let i = 0; i < docsEl.files.length; i++) {
                    if (docsEl.files[i].size > 5 * 1024 * 1024) {
                        tooLarge = true;
                        break;
                    }
                }
                docsEl.setCustomValidity(tooLarge ? 'Each document must not exceed 5 MB.' : '');
                if (tooLarge) isValid = false;
            }
        }

        if (!isValid) {
            event.preventDefault();
            event.stopPropagation();
            form.classList.add('was-validated');
            const firstInvalid = form.querySelector(':invalid');
            if (firstInvalid) {
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstInvalid.focus();
            }
            return;
        }

        // Prevent accidental double submission
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Submitting...';
        }
    });
});
