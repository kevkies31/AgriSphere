/* =====================================================================
   AgriSphere Connect - shared client behaviour
   Event-driven helpers only. Server-side validation remains authoritative.
   ===================================================================== */

(function () {
    'use strict';

    /**
     * Confirmation dialogs.
     * Usage: <form data-confirm="Archive this record?"> or <a data-confirm="...">
     */
    function initConfirmations() {
        document.addEventListener('click', function (event) {
            var trigger = event.target.closest('[data-confirm]');

            if (!trigger || trigger.dataset.confirmed === 'yes') {
                return;
            }

            var message = trigger.getAttribute('data-confirm') || 'Continue with this action?';

            if (!window.confirm(message)) {
                event.preventDefault();
                event.stopPropagation();
                return;
            }

            trigger.dataset.confirmed = 'yes';

            if (trigger.tagName === 'A') {
                return;
            }

            event.preventDefault();
            if (typeof trigger.requestSubmit === 'function' && trigger.tagName === 'FORM') {
                trigger.requestSubmit();
            } else if (trigger.form) {
                trigger.form.submit();
            }
        }, true);
    }

    /**
     * Instant table filtering.
     * Usage: <input data-table-search="#inventory-table"> plus <table id="inventory-table">
     */
    function initTableSearch() {
        var inputs = document.querySelectorAll('[data-table-search]');

        inputs.forEach(function (input) {
            var table = document.querySelector(input.getAttribute('data-table-search'));

            if (!table) {
                return;
            }

            var rows = Array.prototype.slice.call(table.querySelectorAll('tbody tr'));
            var counter = document.querySelector(input.getAttribute('data-row-count') || '');

            function applyFilter() {
                var term = input.value.trim().toLowerCase();
                var visible = 0;

                rows.forEach(function (row) {
                    if (row.dataset.emptyRow === 'true') {
                        return;
                    }

                    var matches = term === '' || row.textContent.toLowerCase().indexOf(term) !== -1;
                    row.classList.toggle('is-hidden', !matches);

                    if (matches) {
                        visible += 1;
                    }
                });

                if (counter) {
                    counter.textContent = String(visible);
                }
            }

            input.addEventListener('input', applyFilter);
            input.addEventListener('search', applyFilter);
            applyFilter();
        });
    }

    /**
     * Live availability feedback for quantity inputs.
     * Usage: <input type="number" data-qty-input data-available="85">
     *        <p data-qty-feedback></p>
     */
    function initQuantityFeedback() {
        var inputs = document.querySelectorAll('[data-qty-input]');

        inputs.forEach(function (input) {
            var scope = input.closest('[data-qty-scope]') || document;
            var feedback = scope.querySelector('[data-qty-feedback]');
            var submit = scope.querySelector('[data-qty-submit]');
            var available = parseInt(input.getAttribute('data-available') || '0', 10);

            if (!feedback) {
                return;
            }

            function check() {
                var quantity = parseInt(input.value || '0', 10);
                var message = '';
                var status = 'info';

                if (!input.value) {
                    message = 'Enter the requested quantity.';
                } else if (isNaN(quantity) || quantity <= 0) {
                    message = 'Quantity must be a positive whole number.';
                    status = 'error';
                } else if (quantity > available) {
                    message = 'Only ' + available + ' available. The order will be saved as Pending with no stock reserved.';
                    status = 'warning';
                } else {
                    message = quantity + ' of ' + available + ' available will be reserved on confirmation.';
                    status = 'success';
                }

                feedback.textContent = message;
                feedback.className = 'notice notice-' + status;
                feedback.classList.remove('is-hidden');

                if (submit) {
                    submit.dataset.ready = status === 'error' ? 'no' : 'yes';
                }
            }

            input.addEventListener('input', check);
            input.addEventListener('change', check);
            check();
        });
    }

    /**
     * Basic form validation feedback.
     * Usage: <form data-validate> with required fields.
     */
    function initFormValidation() {
        var forms = document.querySelectorAll('form[data-validate]');

        forms.forEach(function (form) {
            form.setAttribute('novalidate', 'novalidate');

            form.addEventListener('submit', function (event) {
                var invalid = Array.prototype.slice.call(form.querySelectorAll('[required], [pattern], [min], [max]'))
                    .filter(function (field) {
                        return typeof field.checkValidity === 'function' && !field.checkValidity();
                    });

                form.querySelectorAll('.field-error').forEach(function (node) {
                    node.remove();
                });

                form.querySelectorAll('.is-invalid').forEach(function (field) {
                    field.classList.remove('is-invalid');
                });

                if (invalid.length === 0) {
                    return;
                }

                event.preventDefault();

                invalid[0].classList.add('is-invalid');
                invalid[0].focus();

                invalid.forEach(function (field) {
                    if (!field.validationMessage) {
                        return;
                    }

                    var note = document.createElement('span');
                    note.className = 'field-error text-small text-danger';
                    note.textContent = field.validationMessage;

                    var anchor = field.closest('.password-field') || field;
                    anchor.insertAdjacentElement('afterend', note);
                });
            });
        });
    }

    /**
     * Dismiss notices after a short delay without hiding prototype banners.
     */
    function initNoticeDismiss() {
        var notices = document.querySelectorAll('.notice-success, .notice-info');

        notices.forEach(function (notice) {
            window.setTimeout(function () {
                notice.classList.add('is-hidden');
            }, 7000);
        });
    }

    /**
     * Prototype screens: confirm that sample actions are not persisted.
     */
    function initPrototypeActions() {
        document.addEventListener('click', function (event) {
            var action = event.target.closest('[data-prototype-action]');

            if (!action) {
                return;
            }

            event.preventDefault();
            window.alert('Interactive prototype: this action is simulated and does not change saved records.');
        });
    }

    /**
     * Inventory create form: flag an existing product/location pair.
     * Usage: <form data-inventory-create data-existing-pairs="[...]">
     */
    function initInventoryCreate() {
        var form = document.querySelector('[data-inventory-create]');

        if (!form) {
            return;
        }

        var product = form.querySelector('[name="product_id"]');
        var location = form.querySelector('[name="location_id"]');
        var feedback = form.querySelector('[data-pair-feedback]');
        var submit = form.querySelector('[data-create-submit]');
        var pairs = [];

        try {
            pairs = JSON.parse(form.getAttribute('data-existing-pairs') || '[]');
        } catch (error) {
            pairs = [];
        }

        if (!product || !location || !feedback || !submit) {
            return;
        }

        function checkPair() {
            if (!product.value || !location.value) {
                feedback.classList.add('is-hidden');
                submit.disabled = false;
                return;
            }

            var match = null;
            var productId = parseInt(product.value, 10);
            var locationId = parseInt(location.value, 10);

            pairs.forEach(function (pair) {
                if (pair.p === productId && pair.l === locationId) {
                    match = pair;
                }
            });

            if (!match) {
                feedback.textContent = 'This product and location pair is available.';
                feedback.className = 'notice notice-success';
                submit.disabled = false;
                return;
            }

            feedback.textContent = match.archived
                ? 'An archived record already exists for this product and location. Choose a different pair.'
                : 'An inventory record already exists for this product and location. Open that record instead.';
            feedback.className = 'notice notice-error';
            submit.disabled = true;
        }

        product.addEventListener('change', checkPair);
        location.addEventListener('change', checkPair);
    }

    /**
     * Inventory edit form: preview available stock under a row lock guard.
     * Usage: <form data-stock-form> with [data-onhand-input] and [data-reserved].
     */
    function initInventoryEdit() {
        var form = document.querySelector('[data-stock-form]');

        if (!form) {
            return;
        }

        var input = form.querySelector('[data-onhand-input]');
        var preview = form.querySelector('[data-available-preview]');
        var feedback = form.querySelector('[data-stock-feedback]');
        var submit = form.querySelector('[data-stock-submit]');

        if (!input || !preview || !feedback || !submit) {
            return;
        }

        var reserved = parseInt(input.getAttribute('data-reserved') || '0', 10);

        function update() {
            var raw = input.value.trim();
            var status = 'info';
            var message = '';
            var valid = true;

            if (raw === '' || !/^\d+$/.test(raw)) {
                message = 'On-hand quantity must be a whole number, zero or more.';
                status = 'error';
                valid = false;
                preview.textContent = '-';
            } else {
                var quantity = parseInt(raw, 10);

                if (quantity < reserved) {
                    message = 'On-hand cannot be lower than the reserved quantity (' + reserved + ').';
                    status = 'error';
                    valid = false;
                    preview.textContent = '-';
                } else {
                    var available = quantity - reserved;
                    preview.textContent = String(available);

                    if (available === 0) {
                        message = 'Available stock will be 0. The record will show as out of stock.';
                        status = 'warning';
                    } else {
                        message = available + ' unit(s) will be available after saving.';
                        status = 'success';
                    }
                }
            }

            feedback.textContent = message;
            feedback.className = 'notice notice-' + status;
            feedback.classList.remove('is-hidden');
            submit.disabled = !valid;
        }

        input.addEventListener('input', update);
        input.addEventListener('change', update);
        update();
    }

    /**
     * Inventory filters: submit on select change and debounced search typing.
     * Usage: <form method="get" data-auto-submit>
     */
    function initFilterAutoSubmit() {
        var forms = document.querySelectorAll('form[data-auto-submit]');

        forms.forEach(function (form) {
            var timer = null;

            form.querySelectorAll('select').forEach(function (select) {
                select.addEventListener('change', function () {
                    form.submit();
                });
            });

            var search = form.querySelector('input[type="search"]');

            if (!search) {
                return;
            }

            search.addEventListener('input', function () {
                window.clearTimeout(timer);

                timer = window.setTimeout(function () {
                    var term = search.value.trim();

                    if (term.length === 0 || term.length >= 2) {
                        form.submit();
                    }
                }, 450);
            });
        });
    }

    /**
     * Sales order form: location filtering, item rows, duplicate detection and stock feedback.
     * Usage: <form data-order-form data-inventory="[...]">
     */
    function initOrderForm() {
        var form = document.querySelector('[data-order-form]');

        if (!form) {
            return;
        }

        var locationSelect = form.querySelector('[data-order-location]');
        var container = form.querySelector('[data-order-items]');
        var addButton = form.querySelector('[data-add-item]');
        var orderFeedback = form.querySelector('[data-order-feedback]');
        var submit = form.querySelector('[data-order-submit]');
        var inventory = [];
        var maxLines = 10;

        try {
            inventory = JSON.parse(form.getAttribute('data-inventory') || '[]');
        } catch (error) {
            inventory = [];
        }

        if (!locationSelect || !container || !addButton || !orderFeedback || !submit) {
            return;
        }

        function rows() {
            return Array.prototype.slice.call(container.querySelectorAll('[data-item-row]'));
        }

        function fillOptions(select, locationId) {
            var current = select.value;
            var blank = document.createElement('option');

            select.innerHTML = '';
            blank.value = '';
            blank.textContent = 'Select inventory';
            select.appendChild(blank);

            inventory.forEach(function (item) {
                if (locationId !== '' && String(item.location) !== String(locationId)) {
                    return;
                }

                var option = document.createElement('option');
                option.value = String(item.id);
                option.dataset.location = String(item.location);
                option.dataset.available = String(item.available);
                option.textContent = item.sku + ' - ' + item.name + ' @ ' + item.locationCode
                    + ' (available ' + item.available + ')';

                if (String(item.id) === current) {
                    option.selected = true;
                }

                select.appendChild(option);
            });
        }

        function updateRow(row) {
            var select = row.querySelector('[data-item-inventory]');
            var quantity = row.querySelector('[data-item-quantity]');
            var feedback = row.querySelector('[data-item-feedback]');
            var availableDisplay = row.querySelector('[data-item-available]');

            if (!select || !quantity || !feedback) {
                return;
            }

            var option = select.options[select.selectedIndex];
            var available = option && option.dataset.available
                ? parseInt(option.dataset.available, 10)
                : 0;
            var raw = quantity.value.trim();

            // Update available stock display if present
            if (availableDisplay) {
                if (select.value) {
                    availableDisplay.textContent = String(available);
                } else {
                    availableDisplay.textContent = '—';
                }
            }

            if (!select.value) {
                feedback.textContent = 'Select a product to see available stock.';
                feedback.className = 'text-small text-muted order-item-feedback';
                return;
            }

            if (raw === '' || !/^\d+$/.test(raw) || parseInt(raw, 10) < 1) {
                feedback.textContent = 'Quantity must be a whole number greater than zero.';
                feedback.className = 'text-small text-danger order-item-feedback';
                return;
            }

            var requested = parseInt(raw, 10);

            if (requested > available) {
                feedback.textContent = 'Only ' + available + ' available. The order will be saved as Pending without a reservation.';
                feedback.className = 'text-small text-warning order-item-feedback';
                return;
            }

            feedback.textContent = requested + ' of ' + available + ' available will be reserved.';
            feedback.className = 'text-small order-item-feedback';
        }

        function updateAll() {
            var currentRows = rows();
            var seen = {};
            var duplicate = false;
            var incomplete = false;
            var invalidQuantity = false;

            currentRows.forEach(function (row) {
                var select = row.querySelector('[data-item-inventory]');
                var quantity = row.querySelector('[data-item-quantity]');
                updateRow(row);

                if (!select || !quantity) {
                    return;
                }

                var raw = quantity.value.trim();
                var hasProduct = select.value !== '';
                var hasQuantity = raw !== '';

                if (hasProduct && hasQuantity) {
                    if (seen[select.value]) {
                        duplicate = true;
                    }

                    seen[select.value] = true;
                }

                if (hasProduct !== hasQuantity) {
                    incomplete = true;
                }

                if (hasQuantity && (!/^\d+$/.test(raw) || parseInt(raw, 10) < 1)) {
                    invalidQuantity = true;
                }
            });

            addButton.disabled = currentRows.length >= maxLines;

            if (duplicate) {
                orderFeedback.textContent = 'The same inventory record appears on more than one line. Combine the quantities before submitting.';
                orderFeedback.className = 'notice notice-error';
                orderFeedback.classList.remove('is-hidden');
            } else if (incomplete) {
                orderFeedback.textContent = 'Every item row with a product also needs a quantity, and the reverse.';
                orderFeedback.className = 'notice notice-error';
                orderFeedback.classList.remove('is-hidden');
            } else if (invalidQuantity) {
                orderFeedback.textContent = 'Item quantities must be whole numbers greater than zero.';
                orderFeedback.className = 'notice notice-error';
                orderFeedback.classList.remove('is-hidden');
            } else {
                orderFeedback.classList.add('is-hidden');
            }

            submit.disabled = duplicate || incomplete || invalidQuantity;
        }

        locationSelect.addEventListener('change', function () {
            rows().forEach(function (row) {
                var select = row.querySelector('[data-item-inventory]');

                if (select) {
                    fillOptions(select, locationSelect.value);
                }
            });

            updateAll();
        });

        container.addEventListener('change', function (event) {
            if (event.target.matches('[data-item-inventory]')) {
                updateAll();
            }
        });

        container.addEventListener('input', function (event) {
            if (event.target.matches('[data-item-quantity]')) {
                updateAll();
            }
        });

        container.addEventListener('click', function (event) {
            var removeButton = event.target.closest('[data-remove-item]');

            if (!removeButton) {
                return;
            }

            var row = removeButton.closest('[data-item-row]');
            var currentRows = rows();

            if (!row) {
                return;
            }

            if (currentRows.length <= 1) {
                var select = row.querySelector('[data-item-inventory]');
                var quantity = row.querySelector('[data-item-quantity]');

                if (select) {
                    select.value = '';
                }

                if (quantity) {
                    quantity.value = '';
                }
            } else {
                row.remove();
            }

            updateAll();
        });

        addButton.addEventListener('click', function () {
            var currentRows = rows();

            if (currentRows.length === 0 || currentRows.length >= maxLines) {
                return;
            }

            var clone = currentRows[0].cloneNode(true);
            var select = clone.querySelector('[data-item-inventory]');
            var quantity = clone.querySelector('[data-item-quantity]');

            if (select) {
                select.value = '';
                fillOptions(select, locationSelect.value);
            }

            if (quantity) {
                quantity.value = '';
            }

            container.appendChild(clone);
            updateAll();
        });

        rows().forEach(function (row) {
            var select = row.querySelector('[data-item-inventory]');

            if (select) {
                fillOptions(select, locationSelect.value);
            }
        });

        updateAll();
    }

    /**
     * Show or hide a password field without changing its value or name.
     * Usage: <button type="button" data-password-toggle="password" ...>
     * The button toggles the input type and its accessible label.
     */
    function initPasswordToggles() {
        var toggles = document.querySelectorAll('[data-password-toggle]');

        toggles.forEach(function (toggle) {
            var input = document.getElementById(toggle.getAttribute('data-password-toggle'));

            if (!input || (input.type !== 'password' && input.type !== 'text')) {
                return;
            }

            var showIcon = toggle.querySelector('.password-icon-show');
            var hideIcon = toggle.querySelector('.password-icon-hide');

            function render(revealed) {
                input.type = revealed ? 'text' : 'password';
                toggle.setAttribute('aria-pressed', revealed ? 'true' : 'false');
                toggle.setAttribute('aria-label', revealed ? 'Hide password' : 'Show password');
                toggle.setAttribute('title', revealed ? 'Hide password' : 'Show password');

                if (showIcon) {
                    showIcon.toggleAttribute('hidden', revealed);
                }

                if (hideIcon) {
                    hideIcon.toggleAttribute('hidden', !revealed);
                }
            }

            toggle.addEventListener('click', function () {
                render(input.type === 'password');
                input.focus();
            });
        });
    }

    /**
     * Responsive sidebar: open, close, backdrop, Escape key, link click.
     */
    function initSidebar() {
        var sidebar = document.getElementById('app-sidebar');
        var toggle = document.querySelector('[data-sidebar-toggle]');
        var backdrop = document.querySelector('[data-sidebar-close]');

        if (!sidebar || !toggle) {
            return;
        }

        var mobileQuery = window.matchMedia('(max-width: 900px)');

        function setOpen(open) {
            sidebar.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');

            if (backdrop) {
                backdrop.hidden = !open;
            }

            document.body.classList.toggle('sidebar-open', open);
        }

        toggle.addEventListener('click', function () {
            setOpen(!sidebar.classList.contains('is-open'));
        });

        if (backdrop) {
            backdrop.addEventListener('click', function () {
                setOpen(false);
            });
        }

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') {
                return;
            }

            if (sidebar.classList.contains('is-open')) {
                setOpen(false);
                toggle.focus();
            }
        });

        sidebar.addEventListener('click', function (event) {
            if (mobileQuery.matches && event.target.closest('a')) {
                setOpen(false);
            }
        });

        if (typeof mobileQuery.addEventListener === 'function') {
            mobileQuery.addEventListener('change', function () {
                if (!mobileQuery.matches) {
                    setOpen(false);
                }
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        initSidebar();
        initConfirmations();
        initPasswordToggles();
        initTableSearch();
        initQuantityFeedback();
        initFormValidation();
        initNoticeDismiss();
        initPrototypeActions();
        initInventoryCreate();
        initInventoryEdit();
        initFilterAutoSubmit();
        initOrderForm();
    });
})();
