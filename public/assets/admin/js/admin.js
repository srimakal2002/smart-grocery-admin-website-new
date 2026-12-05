document.addEventListener('DOMContentLoaded', () => {
    // Mobile sidebar toggle
    const sidebar = document.getElementById('adminSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('sidebarToggleBtn');

    if (sidebar && backdrop && toggleBtn) {
        const closeSidebar = () => {
            sidebar.classList.remove('show');
            backdrop.classList.remove('show');
        };

        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('show');
            backdrop.classList.toggle('show');
        });

        backdrop.addEventListener('click', closeSidebar);
    }

    // Password visibility toggles
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-toggle-password');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;

            const icon = btn.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon?.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                input.type = 'password';
                icon?.classList.replace('bi-eye-slash', 'bi-eye');
            }
        });
    });

    // Show Bootstrap 5 toasts automatically
    document.querySelectorAll('.toast').forEach((toastEl) => {
        if (window.bootstrap?.Toast) {
            new window.bootstrap.Toast(toastEl, { delay: 4500 }).show();
        }
    });

    // Quick table filter on Dashboard Recent Orders
    const quickSearchInput = document.getElementById('dashboardOrderSearch');
    if (quickSearchInput) {
        quickSearchInput.addEventListener('input', () => {
            const term = quickSearchInput.value.trim().toLowerCase();
            document.querySelectorAll('#recentOrdersTable tbody tr[data-search]').forEach((row) => {
                const haystack = (row.getAttribute('data-search') || '').toLowerCase();
                row.style.display = haystack.includes(term) ? '' : 'none';
            });
        });
    }

    // Order Quick-View Modal population
    const orderModalEl = document.getElementById('orderQuickViewModal');
    if (orderModalEl) {
        orderModalEl.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            document.getElementById('qvOrderNumber').textContent = trigger.getAttribute('data-order-number') || '-';
            document.getElementById('qvCustomerName').textContent = trigger.getAttribute('data-customer-name') || '-';
            document.getElementById('qvCustomerEmail').textContent = trigger.getAttribute('data-customer-email') || '-';
            document.getElementById('qvOrderDate').textContent = trigger.getAttribute('data-order-date') || '-';
            document.getElementById('qvPaymentMethod').textContent = trigger.getAttribute('data-payment-method') || '-';
            document.getElementById('qvOrderStatus').textContent = trigger.getAttribute('data-order-status') || '-';
            document.getElementById('qvTotalAmount').textContent = trigger.getAttribute('data-total-amount') || '-';
            document.getElementById('qvItemsSummary').textContent = trigger.getAttribute('data-items-summary') || '-';
        });
    }

    // Reusable Confirmation Modal for Delete / Destructive Actions
    const confirmModalEl = document.getElementById('confirmActionModal');
    const confirmMessageEl = document.getElementById('confirmActionMessage');
    const confirmBtnEl = document.getElementById('confirmActionBtn');
    let pendingConfirmForm = null;

    if (confirmModalEl && confirmMessageEl && confirmBtnEl) {
        const confirmModal = window.bootstrap?.Modal ? new window.bootstrap.Modal(confirmModalEl) : null;

        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-confirm-form]');
            if (!trigger) return;

            event.preventDefault();
            const formSelector = trigger.getAttribute('data-confirm-form');
            pendingConfirmForm = formSelector ? document.querySelector(formSelector) : null;
            confirmMessageEl.textContent = trigger.getAttribute('data-confirm-message') || 'Are you sure you want to delete this item?';
            confirmBtnEl.className = trigger.getAttribute('data-confirm-btn-class') || 'btn btn-danger';
            confirmBtnEl.textContent = trigger.getAttribute('data-confirm-btn-text') || 'Confirm';
            confirmModal?.show();
        });

        confirmBtnEl.addEventListener('click', () => {
            if (pendingConfirmForm) {
                pendingConfirmForm.dataset.confirmed = 'true';
                pendingConfirmForm.submit();
            }
        });

        document.addEventListener('submit', (event) => {
            const form = event.target.closest('[data-order-status-form]');
            if (!form || form.dataset.confirmed === 'true') return;

            const select = form.querySelector('select[name="order_status"]');
            const nextStatus = select ? select.value : '';
            if (!['cancelled', 'delivered', 'shipped', 'out_for_delivery'].includes(nextStatus)) {
                return;
            }

            event.preventDefault();
            pendingConfirmForm = form;

            if (nextStatus === 'cancelled') {
                confirmMessageEl.textContent = 'Are you sure you want to cancel this order? Product stock will be restored automatically and cannot be undone.';
                confirmBtnEl.className = 'btn btn-danger';
                confirmBtnEl.textContent = 'Cancel Order';
            } else if (nextStatus === 'delivered') {
                confirmMessageEl.textContent = 'Mark this order as Delivered? Delivered orders cannot be cancelled afterward.';
                confirmBtnEl.className = 'btn btn-emerald';
                confirmBtnEl.textContent = 'Confirm Delivery';
            } else {
                const label = nextStatus.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
                confirmMessageEl.textContent = `Confirm updating this order status to "${label}"?`;
                confirmBtnEl.className = 'btn btn-emerald';
                confirmBtnEl.textContent = 'Update Status';
            }

            confirmModal?.show();
        });
    }

    // Auto-slug generator for Name -> Slug fields
    document.querySelectorAll('[data-slug-source]').forEach((sourceInput) => {
        const targetSelector = sourceInput.getAttribute('data-slug-source');
        const slugInput = targetSelector ? document.querySelector(targetSelector) : null;
        if (!slugInput) return;

        let slugManuallyEdited = slugInput.value.trim() !== '';

        slugInput.addEventListener('input', () => {
            slugManuallyEdited = slugInput.value.trim() !== '';
        });

        sourceInput.addEventListener('input', () => {
            if (slugManuallyEdited) return;
            slugInput.value = sourceInput.value
                .toLowerCase()
                .trim()
                .replace(/[^a-z0-9\s-]/g, '')
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-');
        });
    });

    // Live Image Preview on File Input
    document.querySelectorAll('[data-image-preview]').forEach((fileInput) => {
        const previewSelector = fileInput.getAttribute('data-image-preview');
        const previewImg = previewSelector ? document.querySelector(previewSelector) : null;
        const placeholderSelector = fileInput.getAttribute('data-preview-placeholder');
        const placeholderEl = placeholderSelector ? document.querySelector(placeholderSelector) : null;
        if (!previewImg) return;

        fileInput.addEventListener('change', () => {
            const file = fileInput.files && fileInput.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = (e) => {
                previewImg.src = e.target?.result || '';
                previewImg.classList.remove('d-none');
                placeholderEl?.classList.add('d-none');
            };
            reader.readAsDataURL(file);
        });
    });

    // Multi-Image Upload Preview with Primary Radio Selector
    document.querySelectorAll('[data-multi-image-preview]').forEach((fileInput) => {
        const containerSelector = fileInput.getAttribute('data-multi-image-preview');
        const container = containerSelector ? document.querySelector(containerSelector) : null;
        if (!container) return;

        const hasExistingImages = fileInput.getAttribute('data-has-existing') === 'true';

        fileInput.addEventListener('change', () => {
            container.replaceChildren();
            const files = Array.from(fileInput.files || []).slice(0, 6);

            if (files.length === 0) {
                container.classList.add('d-none');
                return;
            }

            container.classList.remove('d-none');

            files.forEach((file, index) => {
                const col = document.createElement('div');
                col.className = 'col-6 col-sm-4';

                const card = document.createElement('div');
                card.className = 'border rounded-3 p-2 bg-light text-center h-100 d-flex flex-column justify-content-between';

                const img = document.createElement('img');
                img.className = 'img-fluid rounded mb-2';
                img.style.height = '88px';
                img.style.objectFit = 'cover';
                img.alt = file.name;

                const reader = new FileReader();
                reader.onload = (e) => {
                    img.src = e.target?.result || '';
                };
                reader.readAsDataURL(file);

                const radioWrap = document.createElement('div');
                radioWrap.className = 'form-check d-flex align-items-center justify-content-center gap-1 small mb-0';

                const radio = document.createElement('input');
                radio.type = 'radio';
                radio.className = 'form-check-input mt-0';
                radio.name = 'primary_image_index';
                radio.id = `new_primary_${index}`;
                radio.value = String(index);
                if (!hasExistingImages && index === 0) {
                    radio.checked = true;
                }

                const label = document.createElement('label');
                label.className = 'form-check-label small text-muted';
                label.htmlFor = `new_primary_${index}`;
                label.textContent = 'Set Primary';

                radioWrap.appendChild(radio);
                radioWrap.appendChild(label);

                card.appendChild(img);
                card.appendChild(radioWrap);
                col.appendChild(card);
                container.appendChild(col);
            });
        });
    });

    // Quick Stock Update Modal Population
    const stockModalEl = document.getElementById('quickStockModal');
    if (stockModalEl) {
        stockModalEl.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const form = document.getElementById('quickStockForm');
            const nameEl = document.getElementById('qsProductName');
            const qtyInput = document.getElementById('qsStockQuantity');
            const thresholdInput = document.getElementById('qsLowStockThreshold');
            const unitEl = document.getElementById('qsUnitLabel');

            if (form) form.action = trigger.getAttribute('data-action') || '#';
            if (nameEl) nameEl.textContent = trigger.getAttribute('data-product-name') || '';
            if (qtyInput) qtyInput.value = trigger.getAttribute('data-stock-quantity') || '0';
            if (thresholdInput) thresholdInput.value = trigger.getAttribute('data-low-threshold') || '10';
            if (unitEl) unitEl.textContent = trigger.getAttribute('data-unit') || 'unit';
        });
    }
});
