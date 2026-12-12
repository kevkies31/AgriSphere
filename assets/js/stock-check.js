/**
 * AgriSphere Connect - live stock availability checker.
 *
 * Displays available stock (on_hand - reserved) in real-time as users select products and quantities.
 * Shows warning badge if requested quantity exceeds available stock.
 * Does NOT block form submission — order saves as Pending if stock insufficient.
 * Preserves all CSRF tokens and form data.
 */

document.addEventListener('DOMContentLoaded', function () {
    // Only run on sales order creation page
    const orderForm = document.querySelector('[data-order-form]');
    if (!orderForm) return;

    // Parse inventory data from form attribute
    const inventoryDataAttr = orderForm.getAttribute('data-inventory');
    if (!inventoryDataAttr) return;

    let inventoryData = [];
    try {
        inventoryData = JSON.parse(inventoryDataAttr);
    } catch (e) {
        console.error('Failed to parse inventory data:', e);
        return;
    }

    // Create lookup map: inventory ID -> available quantity
    const inventoryMap = {};
    inventoryData.forEach(function (item) {
        inventoryMap[item.id] = item.available;
    });

    // Location selector
    const locationSelect = orderForm.querySelector('[data-order-location]');

    // Order items container
    const itemsContainer = orderForm.querySelector('[data-order-items]');
    if (!itemsContainer) return;

    /**
     * Update availability display for a single item row.
     */
    function updateItemAvailability(itemRow) {
        const inventorySelect = itemRow.querySelector('[data-item-inventory]');
        const quantityInput = itemRow.querySelector('[data-item-quantity]');
        const availabilitySpan = itemRow.querySelector('[data-item-available]');
        const feedbackSpan = itemRow.querySelector('[data-item-feedback]');

        if (!inventorySelect || !availabilitySpan || !feedbackSpan) return;

        const selectedId = parseInt(inventorySelect.value, 10);
        const quantity = parseInt(quantityInput?.value || 0, 10);

        // Clear feedback on empty selection
        if (!selectedId) {
            availabilitySpan.textContent = '—';
            feedbackSpan.innerHTML = 'Select a product to see available stock.';
            feedbackSpan.classList.remove('text-danger', 'text-warning');
            return;
        }

        // Get available stock for selected inventory
        const available = inventoryMap[selectedId] ?? 0;
        availabilitySpan.textContent = available;

        // Show feedback: warning if requested > available
        if (quantity > 0 && quantity > available) {
            feedbackSpan.innerHTML = '<strong>⚠ Insufficient stock:</strong> ' + quantity + ' requested, ' + available + ' available. Order will save as <strong>Pending</strong>.';
            feedbackSpan.classList.add('text-warning');
            feedbackSpan.classList.remove('text-danger');
        } else if (quantity > 0 && quantity <= available) {
            feedbackSpan.innerHTML = '✓ Stock available: ' + quantity + ' of ' + available;
            feedbackSpan.classList.remove('text-danger', 'text-warning');
        } else {
            feedbackSpan.innerHTML = 'Enter a quantity to check availability.';
            feedbackSpan.classList.remove('text-danger', 'text-warning');
        }
    }

    // Attach listeners to all item rows on page load
    function attachItemListeners(itemRow) {
        const inventorySelect = itemRow.querySelector('[data-item-inventory]');
        const quantityInput = itemRow.querySelector('[data-item-quantity]');

        if (inventorySelect) {
            inventorySelect.addEventListener('change', function () {
                updateItemAvailability(itemRow);
            });
        }

        if (quantityInput) {
            quantityInput.addEventListener('input', function () {
                updateItemAvailability(itemRow);
            });
            quantityInput.addEventListener('change', function () {
                updateItemAvailability(itemRow);
            });
        }
    }

    // Initialize all existing rows
    itemsContainer.querySelectorAll('[data-item-row]').forEach(attachItemListeners);

    // Handle "Add item line" button: attach listeners to new rows
    const addItemBtn = orderForm.querySelector('[data-add-item]');
    if (addItemBtn) {
        addItemBtn.addEventListener('click', function (e) {
            e.preventDefault();
            // After button click, the DOM is updated. Wait for next render cycle.
            setTimeout(function () {
                const newRow = itemsContainer.querySelector('[data-item-row]:last-child');
                if (newRow) {
                    attachItemListeners(newRow);
                }
            }, 0);
        });
    }
});
