/**
 * Chuẩn hóa hiển thị và nhập liệu tiền tệ VNĐ theo định dạng dấu chấm hàng nghìn (vd: 100.000).
 */

function cleanNumericString(value, allowNegative = false) {
    if (value === null || value === undefined || value === '') {
        return '';
    }

    if (typeof value === 'number') {
        if (!Number.isFinite(value)) {
            return '';
        }
        const rounded = Math.round(value);
        if (!allowNegative && rounded < 0) {
            return '0';
        }
        return String(rounded);
    }

    let raw = String(value).trim();
    if (raw === '') {
        return '';
    }

    const isNeg = allowNegative && raw.startsWith('-');

    // Khi dữ liệu khởi tạo từ CSDL DECIMAL(15,2) có 1-2 số thập phân (vd "100000.00"), làm tròn trước khi format
    if (/^-?\d+\.\d{1,2}$/.test(raw)) {
        const parsed = Math.round(Math.abs(Number(raw)));
        return (isNeg && parsed > 0 ? '-' : '') + String(parsed);
    }

    const digits = raw.replace(/\D/g, '');
    if (digits === '') {
        return isNeg ? '-' : '';
    }

    const normalizedDigits = digits.replace(/^0+(?=\d)/, '');
    return (isNeg ? '-' : '') + normalizedDigits;
}

export function stripVndDots(value, allowNegative = false) {
    if (value === null || value === undefined || value === '') {
        return '';
    }

    const raw = String(value).trim();
    if (raw === '') {
        return '';
    }

    if (allowNegative && raw === '-') {
        return '-';
    }

    return cleanNumericString(raw, allowNegative);
}

export function parseVnd(value, allowNegative = false) {
    const cleaned = stripVndDots(value, allowNegative);
    if (cleaned === '' || cleaned === '-') {
        return 0;
    }

    const parsed = Number(cleaned);
    return Number.isFinite(parsed) ? parsed : 0;
}

export function parseVndOrNull(value, allowNegative = false) {
    const cleaned = stripVndDots(value, allowNegative);
    if (cleaned === '' || cleaned === '-') {
        return null;
    }

    const parsed = Number(cleaned);
    return Number.isFinite(parsed) ? parsed : null;
}

export function formatVndDigits(value, allowNegative = false, isTyping = false) {
    if (value === null || value === undefined || value === '') {
        return '';
    }

    const raw = String(value).trim();
    if (raw === '') {
        return '';
    }

    const isNeg = allowNegative && raw.startsWith('-');
    let digits;

    if (!isTyping && /^-?\d+\.\d{1,2}$/.test(raw)) {
        digits = String(Math.round(Math.abs(Number(raw))));
    } else {
        digits = raw.replace(/\D/g, '');
    }

    if (digits === '') {
        return isNeg ? '-' : '';
    }

    const normalizedDigits = digits.replace(/^0+(?=\d)/, '');
    const grouped = normalizedDigits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    return (isNeg ? '-' : '') + grouped;
}

function isVndEnabled(el) {
    return el instanceof HTMLInputElement
        && el.hasAttribute('data-vnd-input')
        && el.dataset.vndEnabled !== '0';
}

function isSignedInput(el) {
    return el.dataset.vndSigned === '1' || el.dataset.vndSigned === 'true';
}

function formatInputElement(el, preserveCursor = false) {
    if (!isVndEnabled(el)) {
        return;
    }

    const allowNegative = isSignedInput(el);
    const oldVal = el.value;
    if (oldVal === '') {
        return;
    }

    let digitIndexBeforeCursor = null;
    if (preserveCursor && typeof el.selectionStart === 'number') {
        const prefix = oldVal.slice(0, el.selectionStart);
        digitIndexBeforeCursor = prefix.replace(/[^\d-]/g, '').length;
    }

    const formatted = formatVndDigits(oldVal, allowNegative, preserveCursor);
    if (formatted !== oldVal) {
        el.value = formatted;

        if (preserveCursor && digitIndexBeforeCursor !== null && document.activeElement === el) {
            let newCursor = 0;
            let count = 0;
            while (newCursor < formatted.length && count < digitIndexBeforeCursor) {
                if (/[\d-]/.test(formatted[newCursor])) {
                    count++;
                }
                newCursor++;
            }
            try {
                el.setSelectionRange(newCursor, newCursor);
            } catch {
                // ignore selection errors on unsupported input states
            }
        }
    }
}

export function syncVndInputs(root = document) {
    const scope = root && typeof root.querySelectorAll === 'function' ? root : document;
    scope.querySelectorAll('input[data-vnd-input]').forEach((el) => {
        if (el.dataset.vndEnabled === '0') {
            if (el.value !== '' && /^-?\d{1,3}(?:\.\d{3})+$/.test(el.value.trim())) {
                el.value = stripVndDots(el.value, isSignedInput(el));
            }
            return;
        }
        formatInputElement(el, false);
    });
}

export function initVndInputs() {
    window.parseVnd = parseVnd;
    window.parseVndOrNull = parseVndOrNull;
    window.formatVndInput = (val, allowNegative = false) => formatVndDigits(val, allowNegative, false);
    window.stripVndDots = stripVndDots;
    window.syncVndInputs = syncVndInputs;

    // Format ngay trong capture phase trước khi Alpine x-model hoặc listener khác đọc giá trị
    document.addEventListener('input', (event) => {
        const target = event.target;
        if (target instanceof HTMLInputElement && isVndEnabled(target)) {
            formatInputElement(target, true);
        }
    }, true);

    // Chuyển giá trị gửi đi trong FormData về dạng số nguyên sạch (100000) mà không làm nháy số 100.000 trên màn hình
    document.addEventListener('formdata', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        form.querySelectorAll('input[data-vnd-input][name]').forEach((el) => {
            if (el.disabled || !isVndEnabled(el)) {
                return;
            }
            const name = el.getAttribute('name');
            if (!name || !event.formData.has(name)) {
                return;
            }
            const cleaned = stripVndDots(el.value, isSignedInput(el));
            event.formData.set(name, cleaned === '-' ? '' : cleaned);
        });
    });

    const scheduleSync = () => {
        window.requestAnimationFrame(() => syncVndInputs(document));
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => syncVndInputs(document));
    } else {
        syncVndInputs(document);
    }

    document.addEventListener('alpine:initialized', () => syncVndInputs(document));

    if (document.body) {
        const observer = new MutationObserver((mutations) => {
            for (const mutation of mutations) {
                if (mutation.type === 'attributes' && mutation.attributeName === 'data-vnd-enabled') {
                    const target = mutation.target;
                    if (target instanceof HTMLInputElement && target.hasAttribute('data-vnd-input')) {
                        if (target.dataset.vndEnabled === '0') {
                            const stripped = stripVndDots(target.value, isSignedInput(target));
                            if (stripped !== target.value) {
                                target.value = stripped;
                                target.dispatchEvent(new Event('input', { bubbles: true }));
                            }
                        } else {
                            const formatted = formatVndDigits(target.value, isSignedInput(target), false);
                            if (formatted !== target.value) {
                                target.value = formatted;
                                target.dispatchEvent(new Event('input', { bubbles: true }));
                            }
                        }
                    }
                } else if (mutation.type === 'childList' && mutation.addedNodes.length > 0) {
                    scheduleSync();
                    break;
                }
            }
        });

        observer.observe(document.body, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['data-vnd-enabled'],
        });
    }
}
