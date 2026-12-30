import Alpine from 'alpinejs';
import { initI18nBridge } from './i18n-bridge';
import { initVndInputs } from './vnd-input';

initVndInputs();
window.Alpine = Alpine;
Alpine.start();
initI18nBridge();

const currency = new Intl.NumberFormat('vi-VN', {
    maximumFractionDigits: 0,
});

const cartUpdateTimers = new WeakMap();

function normalizeCartQuantity(input) {
    const form = input.closest('[data-auto-cart-update]');
    const stock = Number(form?.dataset.stock ?? 99);
    const maximum = Math.max(1, Math.min(99, Number.isFinite(stock) ? stock : 99));
    const quantity = Math.trunc(Number(input.value));

    if (!Number.isFinite(quantity) || quantity < 1) {
        input.value = '1';
        return;
    }

    input.value = String(Math.min(quantity, maximum));
}

function scheduleCartUpdate(input) {
    const form = input.closest('[data-auto-cart-update]');
    if (!form) {
        return;
    }

    normalizeCartQuantity(input);

    const existingTimer = cartUpdateTimers.get(form);
    if (existingTimer) {
        window.clearTimeout(existingTimer);
    }

    const timer = window.setTimeout(() => {
        cartUpdateTimers.delete(form);
        form.requestSubmit();
    }, 500);

    cartUpdateTimers.set(form, timer);
}

document.addEventListener('change', (event) => {
    const input = event.target.closest('[data-auto-cart-update] input[name="quantity"]');

    if (input) {
        scheduleCartUpdate(input);
    }
});

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-ajax-cart], [data-cart-add]');

    if (!form) {
        return;
    }

    event.preventDefault();

    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    const formData = new FormData(form);

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: formData,
        });
        const result = await response.json();

        if (!response.ok) {
            const message = Object.values(result.errors ?? {}).flat()[0] ?? result.message ?? 'Không thể cập nhật giỏ hàng.';
            const qtyInput = form.querySelector('input[name="quantity"]');
            const row = form.closest('[data-cart-row]');
            if (qtyInput && row?.dataset.quantity) {
                qtyInput.value = row.dataset.quantity;
            }
            showCartMessage(message, true);
            return;
        }

        document.querySelectorAll('[data-cart-count]').forEach((element) => {
            element.textContent = result.cart_count;
        });

        if (form.matches('[data-cart-add]')) {
            showCartMessage(result.message, false);
            return;
        }

        const row = form.closest('[data-cart-row]');

        if (form.dataset.cartAction === 'remove') {
            row?.remove();
        } else if (row) {
            const quantity = Number(form.querySelector('[name="quantity"]').value);
            row.dataset.quantity = quantity;
            row.querySelector('.cart-line-total').textContent = `${currency.format(Number(result.line_totals[row.dataset.variantId]))} ₫`;
        }

        updateCartSummary(result);
        showCartMessage(result.message, false);

        if (document.querySelectorAll('[data-cart-row]').length === 0) {
            window.location.reload();
        }
    } catch {
        showCartMessage('Không thể kết nối để cập nhật giỏ hàng. Vui lòng thử lại.', true);
    }
});

function updateCartSummary(result) {
    const subtotal = Math.max(0, Number(result.subtotal || 0));
    const bundleDiscount = Math.max(0, Number(result.bundle_discount || 0));
    const total = Math.max(0, subtotal - bundleDiscount);

    document.querySelectorAll('[data-cart-count-total]').forEach((element) => {
        element.textContent = result.cart_count;
    });
    document.querySelectorAll('[data-cart-subtotal]').forEach((element) => {
        element.textContent = `${currency.format(subtotal)} ₫`;
    });
    document.querySelectorAll('[data-cart-bundle-row]').forEach((element) => {
        element.classList.toggle('hidden', bundleDiscount <= 0);
    });
    document.querySelectorAll('[data-cart-bundle-discount]').forEach((element) => {
        element.textContent = `-${currency.format(bundleDiscount)} ₫`;
    });
    document.querySelectorAll('[data-cart-total]').forEach((element) => {
        element.textContent = `${currency.format(total)} ₫`;
    });
}

function showCartMessage(message, isError) {
    if (typeof window.showToast === 'function') {
        window.showToast(message, isError ? 'error' : 'success');
    }

    const element = document.querySelector('[data-cart-message]');

    if (element) {
        element.hidden = false;
        element.textContent = message;
        element.classList.toggle('form-errors', isError);
        return;
    }

    const notification = document.createElement('div');
    notification.className = isError ? 'form-errors flash-message' : 'flash-message';
    notification.setAttribute('role', isError ? 'alert' : 'status');
    notification.textContent = message;
    document.body.append(notification);
    window.setTimeout(() => notification.remove(), 3500);
}
