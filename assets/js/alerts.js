/**
 * AgriSphere Connect - dismissible Bootstrap 5 alerts.
 *
 * Auto-close success/info alerts after 5 seconds.
 * Keep danger/error alerts persistent until manually closed.
 * Preserves all CSRF tokens and form data in flash messages.
 */

document.addEventListener('DOMContentLoaded', function () {
    // Find all Bootstrap alerts
    const alerts = document.querySelectorAll('.alert[role="alert"], .alert[role="status"]');

    alerts.forEach(function (alert) {
        // Check alert type from class list
        const isSuccess = alert.classList.contains('alert-success');
        const isInfo = alert.classList.contains('alert-info');
        const isDanger = alert.classList.contains('alert-danger');
        const isWarning = alert.classList.contains('alert-warning');

        // Auto-close success/info after 5 seconds; keep danger/warning persistent
        if ((isSuccess || isInfo) && !isDanger && !isWarning) {
            setTimeout(function () {
                // Use Bootstrap's native dismiss if the alert has a close button
                const closeBtn = alert.querySelector('.btn-close');
                if (closeBtn) {
                    closeBtn.click();
                } else {
                    // Fallback: fade out manually
                    alert.classList.remove('show');
                    setTimeout(function () {
                        alert.remove();
                    }, 150);
                }
            }, 5000);
        }
    });
});
