/**
 * AgriSphere Connect - inventory guard feedback.
 *
 * Live validation feedback on inventory/edit.php.
 * Displays .invalid-feedback warning when on_hand value < reserved quantity.
 * Does NOT block form submission — server-side validation enforces the constraint.
 * Preserves all CSRF tokens and form data.
 */

document.addEventListener('DOMContentLoaded', function () {
    // Find on_hand input and reserved quantity display on inventory edit page
    const onHandInput = document.querySelector('[name="on_hand"]');
    const reservedDisplay = document.querySelector('[data-reserved-qty]');

    if (!onHandInput || !reservedDisplay) return;

    // Parse reserved quantity from display (e.g., "50" or rendered HTML)
    function getReservedQty() {
        const reserved = parseInt(reservedDisplay.textContent || reservedDisplay.innerText || '0', 10);
        return isNaN(reserved) ? 0 : reserved;
    }

    /**
     * Update validation feedback based on on_hand vs reserved.
     */
    function updateGuardFeedback() {
        const onHand = parseInt(onHandInput.value || '0', 10);
        const reserved = getReservedQty();

        // Find or create feedback container
        let feedbackContainer = onHandInput.parentElement.querySelector('.invalid-feedback');
        if (!feedbackContainer) {
            feedbackContainer = document.createElement('div');
            feedbackContainer.className = 'invalid-feedback d-block';
            onHandInput.parentElement.appendChild(feedbackContainer);
        }

        // Show warning if on_hand < reserved
        if (onHand < reserved) {
            onHandInput.classList.add('is-invalid');
            feedbackContainer.textContent = 'On-hand quantity (' + onHand + ') cannot be less than reserved quantity (' + reserved + ').';
            feedbackContainer.style.display = 'block';
        } else {
            onHandInput.classList.remove('is-invalid');
            feedbackContainer.style.display = 'none';
        }
    }

    // Attach listener to on_hand input
    onHandInput.addEventListener('input', updateGuardFeedback);
    onHandInput.addEventListener('change', updateGuardFeedback);

    // Initial check on page load
    updateGuardFeedback();
});
