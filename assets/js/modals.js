/**
 * AgriSphere Connect - Bootstrap 5 confirmation modals.
 *
 * Replaces native confirm() dialogs with Bootstrap 5 modals.
 * Handles order cancellation and inventory archival confirmations.
 * Preserves CSRF tokens and form data through modal submission.
 */

document.addEventListener('DOMContentLoaded', function () {
    // Handle modal-triggered form submissions
    // Modal buttons with [data-bs-submit-form="#formId"] trigger form submission
    const modalSubmitButtons = document.querySelectorAll('[data-bs-submit-form]');

    modalSubmitButtons.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const formId = btn.getAttribute('data-bs-submit-form');
            const form = document.querySelector(formId);
            if (form) {
                form.submit();
            }
        });
    });

    // Listen for modal show events and focus first button
    const modals = document.querySelectorAll('.modal');
    modals.forEach(function (modal) {
        modal.addEventListener('shown.bs.modal', function () {
            const submitBtn = modal.querySelector('[data-bs-submit-form], .modal-footer .btn-danger, .modal-footer .btn-primary');
            if (submitBtn) {
                submitBtn.focus();
            }
        });
    });
});
