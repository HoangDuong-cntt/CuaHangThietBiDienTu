@props(['inputId' => 'password'])

<div id="pw-checklist-{{ $inputId }}" class="mt-2 p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5 text-[11px] text-slate-500">
    <p class="font-semibold text-slate-700 text-[11px]">Yêu cầu mật khẩu an toàn:</p>
    <ul class="grid grid-cols-1 sm:grid-cols-2 gap-1">
        <li data-rule="length" class="flex items-center gap-1.5 transition-colors">
            <i class="fa-regular fa-circle text-[10px] text-slate-400"></i>
            <span>Ít nhất 10 ký tự</span>
        </li>
        <li data-rule="upper" class="flex items-center gap-1.5 transition-colors">
            <i class="fa-regular fa-circle text-[10px] text-slate-400"></i>
            <span>Ít nhất 1 chữ in hoa (A-Z)</span>
        </li>
        <li data-rule="lower" class="flex items-center gap-1.5 transition-colors">
            <i class="fa-regular fa-circle text-[10px] text-slate-400"></i>
            <span>Ít nhất 1 chữ in thường (a-z)</span>
        </li>
        <li data-rule="number" class="flex items-center gap-1.5 transition-colors">
            <i class="fa-regular fa-circle text-[10px] text-slate-400"></i>
            <span>Ít nhất 1 chữ số (0-9)</span>
        </li>
        <li data-rule="symbol" class="flex items-center gap-1.5 sm:col-span-2 transition-colors">
            <i class="fa-regular fa-circle text-[10px] text-slate-400"></i>
            <span>Ít nhất 1 ký tự đặc biệt (!@#$%^&amp;*...)</span>
        </li>
    </ul>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById(@json($inputId));
    const checklist = document.getElementById(@json('pw-checklist-' . $inputId));
    if (!input || !checklist) return;

    const rules = {
        length: (val) => val.length >= 10,
        upper: (val) => /\p{Lu}/u.test(val),
        lower: (val) => /\p{Ll}/u.test(val),
        number: (val) => /\p{N}/u.test(val),
        symbol: (val) => /[\p{Z}\p{S}\p{P}]/u.test(val),
    };

    const updateChecklist = () => {
        const val = input.value || '';
        Object.entries(rules).forEach(([key, test]) => {
            const item = checklist.querySelector(`[data-rule="${key}"]`);
            if (!item) return;
            const icon = item.querySelector('i');
            const passed = test(val);
            item.classList.toggle('text-emerald-600', passed);
            item.classList.toggle('font-medium', passed);
            item.classList.toggle('text-slate-500', !passed);
            if (icon) {
                icon.className = passed
                    ? 'fa-solid fa-circle-check text-[10px] text-emerald-600'
                    : 'fa-regular fa-circle text-[10px] text-slate-400';
            }
        });
    };

    input.addEventListener('input', updateChecklist);
    updateChecklist();
});
</script>
