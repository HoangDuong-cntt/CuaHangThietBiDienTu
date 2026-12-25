<!-- FLOATING SPEED DIAL & AI CHATBOT WIDGET -->
<div id="dnd-ai-widget" class="fixed bottom-6 right-6 z-50 flex flex-col items-end">

    <!-- ==================== 1. SPEED DIAL 2 VÒNG TRÒN (TƯ VẤN AI & CSKH) ==================== -->
    <div id="ai-speed-dial-menu" class="hidden flex flex-col items-end gap-3 mb-3 transition-all duration-300">
        
        <!-- VÒNG TRÒN 1: CSKH (CHĂM SÓC KHÁCH HÀNG) -->
        <div class="flex items-center gap-2 group cursor-pointer" onclick="window.DndAI.openCSKH()">
            <span class="px-3 py-1.5 rounded-xl bg-white/95 backdrop-blur-xs text-slate-800 text-xs font-bold shadow-lg border border-slate-200/80 whitespace-nowrap transition-transform group-hover:scale-105">
                CSKH (1900 8888)
            </span>
            <button 
                type="button"
                class="w-12 h-12 rounded-full bg-slate-900 hover:bg-emerald-600 text-white shadow-lg shadow-slate-900/20 flex items-center justify-center hover:scale-105 active:scale-95 transition-all text-base focus:outline-hidden border border-slate-700"
                title="Chăm Sóc Khách Hàng"
            >
                <i class="fa-solid fa-headset"></i>
            </button>
        </div>

        <!-- VÒNG TRÒN 2: TƯ VẤN AI (GEMINI) -->
        <div class="flex items-center gap-2 group cursor-pointer" onclick="window.DndAI.openAIChatFromMenu()">
            <span class="px-3 py-1.5 rounded-xl bg-white/95 backdrop-blur-xs text-slate-800 text-xs font-bold shadow-lg border border-slate-200/80 whitespace-nowrap transition-transform group-hover:scale-105">
                Tư vấn AI D&amp;D
            </span>
            <button 
                type="button"
                class="w-12 h-12 rounded-full bg-blue-600 hover:bg-blue-700 text-white shadow-lg shadow-blue-600/25 flex items-center justify-center hover:scale-105 active:scale-95 transition-all text-base focus:outline-hidden"
                title="Tư vấn AI"
            >
                <i class="fa-solid fa-microchip"></i>
            </button>
        </div>

    </div>

    <!-- ==================== 2. NÚT CHÍNH FLOATING ACTION BUTTON (FAB) ==================== -->
    <button 
        id="ai-chat-toggle-btn" 
        type="button"
        onclick="window.DndAI.toggleSpeedDial()"
        class="relative flex items-center justify-center w-14 h-14 rounded-full bg-slate-950 hover:bg-blue-600 text-white shadow-xl shadow-slate-950/25 border border-slate-800 hover:border-blue-500 hover:scale-105 active:scale-95 transition-all duration-300 focus:outline-hidden cursor-pointer"
        title="Trung tâm hỗ trợ khách hàng"
    >
        <!-- Online Indicator Badge -->
        <span class="absolute -top-1 -right-1 flex h-4 w-4">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-4 w-4 bg-emerald-500 border-2 border-white"></span>
        </span>
        <span id="ai-toggle-icon-open" class="inline-flex items-center justify-center transition-transform duration-300">
            <i class="fa-solid fa-comments text-xl"></i>
        </span>
        <span id="ai-toggle-icon-close" class="hidden items-center justify-center transition-transform duration-300">
            <i class="fa-solid fa-xmark text-xl"></i>
        </span>
    </button>

    <!-- ==================== 3. CỬA SỔ CSKH (CUSTOMER SUPPORT POPUP) ==================== -->
    <div 
        id="cskh-window" 
        class="hidden fixed sm:absolute bottom-0 sm:bottom-20 right-0 w-full sm:w-80 bg-white sm:rounded-3xl shadow-2xl border border-slate-200/80 overflow-hidden z-50 transition-all duration-300"
    >
        <!-- CSKH Header -->
        <div class="bg-gradient-to-r from-emerald-600 to-teal-700 text-white p-4 flex items-center justify-between shrink-0 shadow-sm">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-white/20 backdrop-blur-md flex items-center justify-center text-white border border-white/20">
                    <i class="fa-solid fa-headset text-sm"></i>
                </div>
                <div>
                    <h3 class="font-bold text-sm leading-none">Chăm Sóc Khách Hàng</h3>
                    <p class="text-[11px] text-emerald-100 font-normal mt-1 leading-none">D&D Support 24/7</p>
                </div>
            </div>
            <button type="button" onclick="window.DndAI.closeCSKH()" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white text-xs transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- CSKH Body -->
        <div class="p-5 space-y-3 text-xs text-slate-700">
            <!-- Hotline -->
            <a href="tel:19008888" class="flex items-center justify-between p-3 rounded-2xl bg-slate-50 hover:bg-emerald-50 border border-slate-200/70 hover:border-emerald-300 transition-all group">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center text-sm group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-phone-volume"></i>
                    </div>
                    <div>
                        <div class="font-extrabold text-slate-900 text-xs">Hotline miễn phí</div>
                        <div class="text-[11px] text-emerald-600 font-bold">1900 8888</div>
                    </div>
                </div>
                <span class="text-[10px] font-bold text-slate-400 group-hover:text-emerald-600">Gọi ngay &rarr;</span>
            </a>

            <!-- Zalo -->
            <a href="https://zalo.me" target="_blank" rel="noopener noreferrer" class="flex items-center justify-between p-3 rounded-2xl bg-slate-50 hover:bg-blue-50 border border-slate-200/70 hover:border-blue-300 transition-all group">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center text-sm group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-comment-dots"></i>
                    </div>
                    <div>
                        <div class="font-extrabold text-slate-900 text-xs">Zalo Hỗ Trợ Kỹ Thuật</div>
                        <div class="text-[11px] text-slate-500">Phản hồi trong 5 phút</div>
                    </div>
                </div>
                <span class="text-[10px] font-bold text-slate-400 group-hover:text-blue-600">Nhắn tin &rarr;</span>
            </a>

            <!-- Support Details -->
            <div class="p-3 rounded-2xl bg-slate-50 text-[11px] text-slate-500 space-y-1.5 border border-slate-200/50">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-clock text-slate-400"></i>
                    <span>Giờ làm việc: <strong>8:00 - 21:30</strong> hàng ngày</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-shield-halved text-slate-400"></i>
                    <span>Bảo hành chính hãng 12-36 tháng</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-envelope text-slate-400"></i>
                    <span>Email: <strong>cskh@dnd.vn</strong></span>
                </div>
            </div>

            <!-- Switch to AI button -->
            <button 
                type="button" 
                onclick="window.DndAI.closeCSKH(); window.DndAI.openChat();"
                class="w-full py-2.5 rounded-full bg-slate-900 hover:bg-blue-600 text-white font-bold text-xs shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer"
            >
                <i class="fa-solid fa-microchip text-[11px]"></i>
                <span>Cần tư vấn thông số? Hỏi AI ngay</span>
            </button>
        </div>
    </div>

    <!-- ==================== 4. CỬA SỔ CHAT TRỢ LÝ AI (AI CHAT WINDOW) ==================== -->
    <div 
        id="ai-chat-window" 
        class="hidden fixed sm:absolute bottom-0 sm:bottom-20 right-0 w-full sm:w-96 sm:max-w-md h-[85vh] sm:h-[550px] bg-white sm:rounded-3xl shadow-2xl border border-slate-200/80 flex flex-col overflow-hidden z-50 transition-all duration-300"
    >
        <!-- Chat Header -->
        <div class="bg-slate-950 text-white p-4 flex items-center justify-between shrink-0 border-b border-slate-800">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-600/20 flex items-center justify-center text-blue-400 border border-blue-500/30">
                    <i class="fa-solid fa-microchip text-base"></i>
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <h3 class="font-bold text-sm tracking-tight leading-none">D&amp;D AI</h3>
                        <span class="text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded-full bg-emerald-400/20 text-emerald-300 border border-emerald-400/30">Online</span>
                    </div>
                    <p class="text-[11px] text-slate-300 font-normal mt-1 leading-none">Tư vấn thông số kỹ thuật 24/7</p>
                </div>
            </div>
            <button 
                type="button" 
                onclick="window.DndAI.closeChat()" 
                class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors text-sm cursor-pointer"
            >
                <i class="fa-solid fa-chevron-down"></i>
            </button>
        </div>

        <!-- Pinned Active Product Context Banner -->
        <div id="ai-product-context-bar" class="hidden shrink-0 border-b border-blue-100 bg-blue-50/70 px-3.5 py-2.5"></div>

        <!-- Chat Messages Container -->
        <div id="ai-chat-messages" class="flex-1 p-4 overflow-y-auto space-y-3.5 text-xs bg-slate-50/60">
            <!-- Bot Greeting Message -->
            <div class="flex gap-2.5 items-start">
                <div class="w-7 h-7 rounded-full bg-slate-900 text-white flex items-center justify-center shrink-0 shadow-xs text-xs">
                    <i class="fa-solid fa-microchip text-[10px] text-blue-400"></i>
                </div>
                <div class="bg-white border border-slate-200/80 rounded-2xl rounded-tl-xs p-3 text-slate-800 shadow-xs max-w-[85%] leading-relaxed">
                    Chào bạn! Tôi là <strong>D&amp;D AI</strong>. Bạn đang tìm Laptop văn phòng mỏng nhẹ, máy Gaming hay muốn so sánh chi tiết pin/cân nặng của sản phẩm nào không?
                </div>
            </div>

            <!-- Quick Suggestion Chips -->
            <div id="ai-quick-prompts" class="space-y-1.5 pt-1">
                <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Gợi ý câu hỏi nhanh:</p>
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" onclick="window.DndAI.sendPrompt('Máy nào pin trâu dùng cả ngày tốt nhất?')" class="px-2.5 py-1 bg-white hover:bg-blue-50 text-slate-700 hover:text-blue-600 rounded-full border border-slate-200 text-[11px] transition-colors cursor-pointer">
                        Máy nào pin trâu nhất?
                    </button>
                    <button type="button" onclick="window.DndAI.sendPrompt('Laptop siêu nhẹ dưới 1.3kg mang đi làm?')" class="px-2.5 py-1 bg-white hover:bg-blue-50 text-slate-700 hover:text-blue-600 rounded-full border border-slate-200 text-[11px] transition-colors cursor-pointer">
                        Laptop siêu nhẹ &lt; 1.3kg
                    </button>
                    <button type="button" onclick="window.DndAI.sendPrompt('Tư vấn laptop gaming mượt mà dưới 25 triệu?')" class="px-2.5 py-1 bg-white hover:bg-blue-50 text-slate-700 hover:text-blue-600 rounded-full border border-slate-200 text-[11px] transition-colors cursor-pointer">
                        Gaming dưới 25 triệu
                    </button>
                    <button type="button" onclick="window.DndAI.sendPrompt('So sánh MacBook Air M4 và Dell XPS 13?')" class="px-2.5 py-1 bg-white hover:bg-blue-50 text-slate-700 hover:text-blue-600 rounded-full border border-slate-200 text-[11px] transition-colors cursor-pointer">
                        So sánh MacBook vs XPS
                    </button>
                </div>
            </div>
        </div>

        <!-- Chat Input Footer -->
        <div class="p-3 bg-white border-t border-slate-100 shrink-0 space-y-2">
            <!-- Anti-spam Cooldown Banner (shown only when 429 rate-limited) -->
            <div id="ai-rate-limit-bar" class="hidden rounded-2xl bg-amber-50 border border-amber-200/90 px-3 py-2 text-[11px] text-amber-800 space-y-1.5" role="status" aria-live="polite">
                <div class="flex items-center justify-between gap-2">
                    <span class="flex items-center gap-1.5 font-bold">
                        <i class="fa-solid fa-shield-halved text-amber-500"></i>
                        <span>Bảo vệ chống spam</span>
                    </span>
                    <span class="font-extrabold tabular-nums text-amber-700">
                        Thử lại sau <span id="ai-cooldown-seconds">3</span>s
                    </span>
                </div>
                <div class="w-full h-1.5 rounded-full bg-amber-200/70 overflow-hidden">
                    <div id="ai-cooldown-progress" class="h-full rounded-full bg-gradient-to-r from-amber-500 to-rose-500 transition-[width] duration-1000 ease-linear" style="width: 100%;"></div>
                </div>
            </div>

            <form id="ai-chat-form" onsubmit="window.DndAI.handleSubmit(event)" class="flex items-center gap-2">
                <input 
                    type="text" 
                    id="ai-chat-input"
                    placeholder="Hỏi về cấu hình, pin, cân nặng..." 
                    class="flex-1 min-h-0 h-10 py-2 px-4 text-xs bg-slate-100 focus:bg-white text-slate-900 rounded-full border border-transparent focus:border-blue-600 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 transition-all placeholder:text-slate-500"
                    autocomplete="off"
                >
                <button 
                    type="submit" 
                    id="ai-chat-send-btn"
                    class="w-10 h-10 rounded-full bg-blue-600 hover:bg-blue-700 text-white flex items-center justify-center shrink-0 hover:shadow-md hover:scale-105 active:scale-95 transition-all text-xs cursor-pointer"
                >
                    <i class="fa-solid fa-paper-plane"></i>
                </button>
            </form>
            <div class="flex items-center justify-between text-[10px] text-slate-500 mt-2 px-1">
                <span>Trợ lý thông số D&amp;D &bull; Phản hồi tự động</span>
                <button type="button" class="hover:underline hover:text-slate-800 cursor-pointer" onclick="window.DndAI.clearChat()">Xóa chat</button>
            </div>
        </div>
    </div>
</div>

<script>
window.DndAI = (function() {
    let isSpeedDialOpen = false;
    let isChatOpen = false;
    let isCSKHOpen = false;

    let sessionId = localStorage.getItem('dnd_ai_session') || localStorage.getItem('smarttech_ai_session') || ('sess_' + Math.random().toString(36).substring(2, 12));
    localStorage.setItem('dnd_ai_session', sessionId);

    let currentProductId = null;
    let currentProductData = null;
    let lastAnnouncedProductId = null;
    let activeContextBubble = null;
    let contextFetchSequence = 0;

    function sanitizeUrl(url) {
        if (!url || typeof url !== 'string') return '/images/placeholder.svg';
        const trimmed = url.trim();
        if (trimmed.startsWith('/') && !trimmed.startsWith('//')) return trimmed;
        try {
            const parsed = new URL(trimmed, window.location.origin);
            if (parsed.protocol === 'http:' || parsed.protocol === 'https:') {
                return parsed.href;
            }
        } catch (e) {}
        return '/images/placeholder.svg';
    }

    function buildProductSpecSummary(product) {
        const items = [];
        if (product.screen_size) {
            items.push(`Màn hình ${product.screen_size}"`);
        }
        if (product.weight_grams) {
            const grams = Number(product.weight_grams);
            items.push(grams < 1000 ? `${grams} g` : `${(grams / 1000).toFixed(2)} kg`);
        }
        if (product.battery_mah || product.battery_wh) {
            const parts = [];
            if (product.battery_mah) parts.push(`${Number(product.battery_mah).toLocaleString('vi-VN')} mAh`);
            if (product.battery_wh) parts.push(`${product.battery_wh} Wh`);
            items.push(`Pin ${parts.join(' / ')}`);
        }
        if (product.warranty_months) {
            items.push(`Bảo hành ${product.warranty_months} tháng`);
        }
        if (Array.isArray(product.specs) && product.specs.length > 0) {
            product.specs.slice(0, 3).forEach((spec) => {
                if (spec && spec.name && spec.value) {
                    items.push(`${spec.name}: ${spec.value}`);
                }
            });
        }
        return items;
    }

    function renderProductContextBar(product) {
        const bar = document.getElementById('ai-product-context-bar');
        const input = document.getElementById('ai-chat-input');
        if (!bar) return;

        if (!product) {
            bar.classList.add('hidden');
            bar.innerHTML = '';
            if (input) {
                input.placeholder = 'Hỏi về cấu hình, pin, cân nặng...';
            }
            return;
        }

        const specParts = buildProductSpecSummary(product);
        const safeName = escapeHtml(product.name || 'Sản phẩm');
        const safeBrand = escapeHtml(product.brand || '');
        const safePrice = escapeHtml(product.price_formatted || '');
        const safeImg = escapeHtml(sanitizeUrl(product.image_url));
        const safeUrl = product.url ? escapeHtml(sanitizeUrl(product.url)) : '';
        const titleHtml = safeUrl
            ? `<a href="${safeUrl}" class="font-bold text-slate-900 hover:text-blue-700 text-xs leading-snug line-clamp-1 transition-colors">${safeName}</a>`
            : `<div class="font-bold text-slate-900 text-xs leading-snug line-clamp-1">${safeName}</div>`;

        bar.innerHTML = `
            <div class="flex items-center gap-2.5">
                <img src="${safeImg}" alt="${safeName}" class="w-10 h-10 rounded-xl object-cover bg-white border border-blue-100 shrink-0" onerror="this.src='/images/placeholder.svg'">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-1.5 text-[10px]">
                        <span class="font-bold uppercase tracking-wider text-blue-700">Đang hỏi về</span>
                        ${safeBrand ? `<span class="text-slate-400">•</span><span class="font-semibold text-slate-700 truncate">${safeBrand}</span>` : ''}
                    </div>
                    ${titleHtml}
                    <div class="flex items-center gap-2 mt-0.5 text-[11px]">
                        ${safePrice ? `<span class="font-extrabold text-blue-700 tabular-nums">${safePrice}</span>` : ''}
                        ${specParts.length > 0 ? `<span class="text-slate-600 truncate">${escapeHtml(specParts.slice(0, 2).join(' · '))}</span>` : ''}
                    </div>
                </div>
                <button type="button" data-clear-product-context class="px-2 py-1 rounded-lg bg-white hover:bg-blue-100 text-slate-600 hover:text-blue-700 border border-blue-200/80 text-[10px] font-semibold shrink-0 cursor-pointer" title="Chuyển sang hỏi chung">
                    Bỏ chọn
                </button>
            </div>
        `;

        const clearBtn = bar.querySelector('[data-clear-product-context]');
        if (clearBtn) {
            clearBtn.addEventListener('click', () => clearProductContext());
        }

        if (input) {
            input.placeholder = `Hỏi AI về ${product.name || 'máy này'}...`;
        }

        bar.classList.remove('hidden');
    }

    function ensureQuickPromptsContainer() {
        const messages = document.getElementById('ai-chat-messages');
        if (!messages) return null;

        let quickPrompts = document.getElementById('ai-quick-prompts');
        if (!quickPrompts) {
            quickPrompts = document.createElement('div');
            quickPrompts.id = 'ai-quick-prompts';
            quickPrompts.className = 'space-y-1.5 pt-1';
            messages.appendChild(quickPrompts);
        }
        return quickPrompts;
    }

    function renderQuickPrompts(product) {
        const container = ensureQuickPromptsContainer();
        if (!container) return;

        container.innerHTML = '';

        const heading = document.createElement('p');
        heading.className = 'text-[10px] uppercase font-bold text-slate-400 tracking-wider';
        heading.textContent = product ? `Gợi ý hỏi về ${product.name}:` : 'Gợi ý câu hỏi nhanh:';
        container.appendChild(heading);

        const list = document.createElement('div');
        list.className = 'flex flex-wrap gap-1.5';

        const suggestions = product
            ? [
                {
                    label: 'Đánh giá ưu & nhược điểm',
                    prompt: `Hãy đánh giá ngắn gọn ưu điểm, nhược điểm và đối tượng phù hợp nhất của ${product.name}.`,
                },
                {
                    label: 'Hiệu năng & thời lượng pin',
                    prompt: `Phân tích hiệu năng thực tế và thời lượng pin của ${product.name}.`,
                },
                {
                    label: 'Có đáng mua trong tầm giá?',
                    prompt: `Với giá ${product.price_formatted || 'hiện tại'}, ${product.name} có đáng mua không và hợp với nhu cầu nào?`,
                },
            ]
            : [
                { label: 'Máy nào pin trâu nhất?', prompt: 'Máy nào pin trâu dùng cả ngày tốt nhất?' },
                { label: 'Laptop siêu nhẹ < 1.3kg', prompt: 'Laptop siêu nhẹ dưới 1.3kg mang đi làm?' },
                { label: 'Gaming dưới 25 triệu', prompt: 'Tư vấn laptop gaming mượt mà dưới 25 triệu?' },
                { label: 'So sánh MacBook vs XPS', prompt: 'So sánh MacBook Air M4 và Dell XPS 13?' },
            ];

        suggestions.forEach((item) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'px-2.5 py-1 bg-white hover:bg-blue-50 text-slate-700 hover:text-blue-700 rounded-full border border-slate-200 text-[11px] transition-colors cursor-pointer';
            btn.textContent = item.label;
            btn.addEventListener('click', () => sendPrompt(item.prompt));
            list.appendChild(btn);
        });

        container.appendChild(list);
        container.classList.remove('hidden');
    }

    function buildContextIntroText(product) {
        const headerParts = [];
        if (product.brand) headerParts.push(product.brand);
        if (product.price_formatted) headerParts.push(product.price_formatted);
        const metaText = headerParts.length > 0 ? ` (${headerParts.join(' · ')})` : '';

        const specs = buildProductSpecSummary(product);
        const lines = [
            `Em đã mở thông tin **${product.name}**${metaText}.`,
        ];

        if (specs.length > 0) {
            lines.push(`* Thông số chính: ${specs.join(' • ')}`);
        }

        lines.push('Bạn muốn hỏi chi tiết về cấu hình, pin hay mức độ phù hợp của mẫu máy này không ạ?');

        return lines.join('\n');
    }

    function announceProductContext(product) {
        if (!product || !product.id) return;

        const container = document.getElementById('ai-chat-messages');
        if (!container) return;

        const productId = Number(product.id);
        const introText = buildContextIntroText(product);

        if (lastAnnouncedProductId === productId && activeContextBubble && activeContextBubble.isConnected) {
            const bodyEl = activeContextBubble.querySelector('[data-context-bubble-body]');
            if (bodyEl) {
                bodyEl.innerHTML = formatBotMessage(introText);
                return;
            }
        }

        lastAnnouncedProductId = productId;

        const div = document.createElement('div');
        div.className = 'flex gap-2.5 items-start';
        div.innerHTML = `
            <div class="w-7 h-7 rounded-full bg-slate-900 text-blue-400 flex items-center justify-center shrink-0 shadow-xs text-xs">
                <i class="fa-solid fa-microchip text-[10px]"></i>
            </div>
            <div data-context-bubble-body class="bg-white border border-blue-200/80 rounded-2xl rounded-tl-xs p-3 text-slate-800 shadow-xs max-w-[85%] leading-relaxed text-xs whitespace-pre-line">
                ${formatBotMessage(introText)}
            </div>
        `;

        const quickPrompts = document.getElementById('ai-quick-prompts');
        if (quickPrompts && quickPrompts.parentElement === container) {
            container.insertBefore(div, quickPrompts);
        } else {
            container.appendChild(div);
        }

        activeContextBubble = div;
        scrollToBottom();
    }

    async function fetchAndHydrateProductContext(productId, sequenceId) {
        try {
            const res = await fetch(`/api/ai/product-context/${productId}`, {
                headers: { 'Accept': 'application/json' },
            });
            if (!res.ok) return;

            const data = await res.json();
            if (!data.success || !data.product) return;
            if (sequenceId !== contextFetchSequence || currentProductId !== Number(productId)) return;

            currentProductData = Object.assign({}, currentProductData || {}, data.product);
            renderProductContextBar(currentProductData);
            renderQuickPrompts(currentProductData);
            announceProductContext(currentProductData);
        } catch (e) {}
    }

    function setProductContext(productOrId) {
        if (!productOrId) {
            clearProductContext();
            return;
        }

        const seq = ++contextFetchSequence;

        if (typeof productOrId === 'object') {
            const nextId = Number(productOrId.id) || null;
            if (!nextId) {
                clearProductContext();
                return;
            }

            currentProductId = nextId;
            currentProductData = productOrId;
            renderProductContextBar(currentProductData);
            renderQuickPrompts(currentProductData);
            announceProductContext(currentProductData);

            if (!Array.isArray(productOrId.specs)) {
                fetchAndHydrateProductContext(nextId, seq);
            }
            return;
        }

        const numericId = Number(productOrId) || null;
        if (!numericId) {
            clearProductContext();
            return;
        }

        currentProductId = numericId;
        currentProductData = { id: numericId, name: 'sản phẩm đang chọn' };
        fetchAndHydrateProductContext(numericId, seq);
    }

    function openWithProduct(productOrId) {
        setProductContext(productOrId);
        openChat();
    }

    function clearProductContext() {
        contextFetchSequence++;
        currentProductId = null;
        currentProductData = null;
        lastAnnouncedProductId = null;
        activeContextBubble = null;
        renderProductContextBar(null);
        renderQuickPrompts(null);
    }

    // Toggle Speed Dial Menu
    function toggleSpeedDial() {
        if (isChatOpen) {
            closeChat();
            return;
        }
        if (isCSKHOpen) {
            closeCSKH();
            return;
        }

        isSpeedDialOpen ? closeSpeedDial() : openSpeedDial();
    }

    function openToggleShowIcon(showClose) {
        const openEl = document.getElementById('ai-toggle-icon-open');
        const closeEl = document.getElementById('ai-toggle-icon-close');
        if (!openEl || !closeEl) return;

        if (showClose) {
            openEl.classList.add('hidden');
            openEl.classList.remove('inline-flex');
            closeEl.classList.remove('hidden');
            closeEl.classList.add('inline-flex');
        } else {
            openEl.classList.remove('hidden');
            openEl.classList.add('inline-flex');
            closeEl.classList.add('hidden');
            closeEl.classList.remove('inline-flex');
        }
    }

    function openSpeedDial() {
        isSpeedDialOpen = true;
        document.getElementById('ai-speed-dial-menu').classList.remove('hidden');
        openToggleShowIcon(true);
    }

    function closeSpeedDial() {
        isSpeedDialOpen = false;
        document.getElementById('ai-speed-dial-menu').classList.add('hidden');
        if (!isChatOpen && !isCSKHOpen) {
            openToggleShowIcon(false);
        }
    }

    // Mở Chat AI từ menu Speed Dial
    function openAIChatFromMenu() {
        closeSpeedDial();
        openChat();
    }

    // Mở Chat AI trực tiếp (ví dụ từ nút Hỏi AI trên sản phẩm)
    function openChat() {
        isChatOpen = true;
        isCSKHOpen = false;
        closeSpeedDial();

        document.getElementById('cskh-window').classList.add('hidden');
        document.getElementById('ai-chat-window').classList.remove('hidden');

        openToggleShowIcon(true);

        const input = document.getElementById('ai-chat-input');
        if (input) input.focus();
        scrollToBottom();
    }

    function closeChat() {
        isChatOpen = false;
        document.getElementById('ai-chat-window').classList.add('hidden');
        openToggleShowIcon(false);
    }

    // Mở popup CSKH
    function openCSKH() {
        isCSKHOpen = true;
        isChatOpen = false;
        closeSpeedDial();

        document.getElementById('ai-chat-window').classList.add('hidden');
        document.getElementById('cskh-window').classList.remove('hidden');

        openToggleShowIcon(true);
    }

    function closeCSKH() {
        isCSKHOpen = false;
        document.getElementById('cskh-window').classList.add('hidden');
        openToggleShowIcon(false);
    }

    function toggleChat() {
        isChatOpen ? closeChat() : openChat();
    }

    function sendPrompt(text) {
        const input = document.getElementById('ai-chat-input');
        input.value = text;
        handleSubmit(new Event('submit'));
    }

    let isSending = false;
    let cooldownTimer = null;
    let cooldownRemaining = 0;

    function startAiCooldown(seconds) {
        const total = Math.max(1, parseInt(seconds, 10) || 3);
        cooldownRemaining = total;

        const bar = document.getElementById('ai-rate-limit-bar');
        const secEl = document.getElementById('ai-cooldown-seconds');
        const progEl = document.getElementById('ai-cooldown-progress');
        const input = document.getElementById('ai-chat-input');
        const sendBtn = document.getElementById('ai-chat-send-btn');

        if (cooldownTimer) {
            clearInterval(cooldownTimer);
            cooldownTimer = null;
        }

        const updateBar = () => {
            if (secEl) secEl.textContent = String(cooldownRemaining);
            if (progEl) {
                const pct = Math.max(0, (cooldownRemaining / total) * 100);
                progEl.style.width = `${pct.toFixed(1)}%`;
            }
        };

        if (bar) bar.classList.remove('hidden');
        if (input) input.disabled = true;
        if (sendBtn) {
            sendBtn.disabled = true;
            sendBtn.classList.add('opacity-50', 'cursor-not-allowed');
        }
        updateBar();

        cooldownTimer = setInterval(() => {
            cooldownRemaining = Math.max(0, cooldownRemaining - 1);
            updateBar();

            if (cooldownRemaining <= 0) {
                clearInterval(cooldownTimer);
                cooldownTimer = null;
                if (bar) bar.classList.add('hidden');
                if (input) {
                    input.disabled = false;
                    input.focus();
                }
                if (sendBtn) {
                    sendBtn.disabled = false;
                    sendBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            }
        }, 1000);
    }

    function appendRateLimitNotice(text, retryAfter) {
        const container = document.getElementById('ai-chat-messages');
        const safeSeconds = Math.max(1, parseInt(retryAfter, 10) || 3);
        const div = document.createElement('div');
        div.className = 'flex gap-2.5 items-start';
        div.innerHTML = `
            <div class="w-7 h-7 rounded-full bg-amber-100 text-amber-600 border border-amber-200 flex items-center justify-center shrink-0 shadow-2xs text-xs">
                <i class="fa-solid fa-shield-halved text-[11px]"></i>
            </div>
            <div class="bg-gradient-to-br from-amber-50 to-orange-50/70 border border-amber-200/90 rounded-2xl rounded-tl-xs p-3 text-amber-900 shadow-2xs max-w-[85%] leading-relaxed text-xs space-y-1">
                <div class="flex items-center gap-1.5 font-extrabold text-[11px] text-amber-800">
                    <span>Tạm dừng chống spam</span>
                    <span class="px-1.5 py-0.5 rounded-full bg-amber-200/70 text-[9px] font-bold">${safeSeconds}s</span>
                </div>
                <p class="text-amber-800/90">${escapeHtml(text)}</p>
            </div>
        `;
        container.appendChild(div);
    }

    async function handleSubmit(e) {
        if (e) e.preventDefault();
        if (isSending || cooldownRemaining > 0) return;

        const input = document.getElementById('ai-chat-input');
        const sendBtn = document.getElementById('ai-chat-send-btn');
        const message = input.value.trim();
        if (!message) return;

        isSending = true;
        input.value = '';
        input.disabled = true;
        if (sendBtn) {
            sendBtn.disabled = true;
            sendBtn.classList.add('opacity-50', 'cursor-not-allowed');
        }

        // Hiển thị tin nhắn người dùng
        appendUserMessage(message);

        // Ẩn các nút gợi ý sau lần chat đầu
        const quickPrompts = document.getElementById('ai-quick-prompts');
        if (quickPrompts) quickPrompts.classList.add('hidden');

        // Hiển thị typing indicator
        const typingId = appendTypingIndicator();
        scrollToBottom();

        try {
            const res = await fetch('/api/ai/chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({
                    message: message,
                    session_id: sessionId,
                    product_id: currentProductId
                })
            });

            const data = await res.json().catch(() => ({}));
            removeTypingIndicator(typingId);

            if (res.ok && data.success && data.reply) {
                appendBotMessage(data.reply);
            } else if (res.status === 429) {
                const retryAfter = parseInt(data.retry_after || res.headers.get('Retry-After') || '3', 10) || 3;
                appendRateLimitNotice(data.message || 'Bạn đang gửi tin nhắn quá nhanh. Vui lòng đợi vài giây trước khi thử lại.', retryAfter);
                startAiCooldown(retryAfter);
            } else {
                appendBotMessage(data.message || 'Dạ hiện tại em đang gặp chút gián đoạn kết nối, bạn thử hỏi lại câu hỏi khác nhé!');
            }
        } catch (err) {
            removeTypingIndicator(typingId);
            appendBotMessage('Không thể kết nối đến máy chủ AI. Vui lòng kiểm tra lại đường truyền!');
        } finally {
            isSending = false;
            if (cooldownRemaining <= 0) {
                input.disabled = false;
                if (sendBtn) {
                    sendBtn.disabled = false;
                    sendBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            }
        }

        scrollToBottom();
    }

    function appendUserMessage(text) {
        const container = document.getElementById('ai-chat-messages');
        const div = document.createElement('div');
        div.className = 'flex justify-end';
        div.innerHTML = `
            <div class="bg-blue-600 text-white rounded-2xl rounded-tr-xs p-3 shadow-xs max-w-[85%] leading-relaxed text-xs">
                ${escapeHtml(text)}
            </div>
        `;
        container.appendChild(div);
    }

    function appendBotMessage(text) {
        const container = document.getElementById('ai-chat-messages');
        const div = document.createElement('div');
        div.className = 'flex gap-2.5 items-start';
        div.innerHTML = `
            <div class="w-7 h-7 rounded-full bg-slate-900 text-blue-400 flex items-center justify-center shrink-0 shadow-xs text-xs">
                <i class="fa-solid fa-microchip text-[10px]"></i>
            </div>
            <div class="bg-white border border-slate-200/80 rounded-2xl rounded-tl-xs p-3 text-slate-800 shadow-xs max-w-[85%] leading-relaxed text-xs whitespace-pre-line">
                ${formatBotMessage(text)}
            </div>
        `;
        container.appendChild(div);
    }

    function appendTypingIndicator() {
        const container = document.getElementById('ai-chat-messages');
        const id = 'typing-' + Date.now();
        const div = document.createElement('div');
        div.id = id;
        div.className = 'flex gap-2.5 items-start';
        div.innerHTML = `
            <div class="w-7 h-7 rounded-full bg-slate-900 text-blue-400 flex items-center justify-center shrink-0 text-xs">
                <i class="fa-solid fa-microchip text-[10px]"></i>
            </div>
            <div class="bg-white border border-slate-200/80 rounded-2xl rounded-tl-xs p-3 shadow-xs">
                <div class="flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 bg-slate-400 rounded-full animate-pulse"></span>
                    <span class="w-1.5 h-1.5 bg-blue-600 rounded-full animate-pulse [animation-delay:0.2s]"></span>
                    <span class="w-1.5 h-1.5 bg-slate-400 rounded-full animate-pulse [animation-delay:0.4s]"></span>
                </div>
            </div>
        `;
        container.appendChild(div);
        return id;
    }

    function removeTypingIndicator(id) {
        const el = document.getElementById(id);
        if (el) el.remove();
    }

    function clearChat() {
        const container = document.getElementById('ai-chat-messages');
        lastAnnouncedProductId = null;
        activeContextBubble = null;
        container.innerHTML = `
            <div class="flex gap-2.5 items-start">
                <div class="w-7 h-7 rounded-full bg-slate-900 text-blue-400 flex items-center justify-center shrink-0 shadow-xs text-xs">
                    <i class="fa-solid fa-microchip text-[10px]"></i>
                </div>
                <div class="bg-white border border-slate-200/80 rounded-2xl rounded-tl-xs p-3 text-slate-800 shadow-xs max-w-[85%] leading-relaxed">
                    Cuộc trò chuyện đã được làm mới. Em có thể hỗ trợ gì thêm cho bạn về các dòng máy công nghệ ạ?
                </div>
            </div>
        `;
        renderQuickPrompts(currentProductData);
        if (currentProductData) {
            announceProductContext(currentProductData);
        }
    }

    function scrollToBottom() {
        const container = document.getElementById('ai-chat-messages');
        if (container) container.scrollTop = container.scrollHeight;
    }

    function formatBotMessage(str) {
        return escapeHtml(str)
            .replace(/\*\*(.+?)\*\*/g, '<strong class="font-semibold text-slate-900">$1</strong>')
            .replace(/(^|\n)\*\s+/g, '$1• ')
            .replace(/\*([^*\n]+)\*/g, '<span class="font-medium text-slate-800">$1</span>');
    }

    function escapeHtml(str) {
        return (str || '').replace(/[&<>"']/g, function(m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
        });
    }

    return {
        toggleSpeedDial,
        openSpeedDial,
        closeSpeedDial,
        openAIChatFromMenu,
        openCSKH,
        closeCSKH,
        toggleChat,
        openChat,
        closeChat,
        sendPrompt,
        handleSubmit,
        clearChat,
        setProductContext,
        openWithProduct,
        clearProductContext
    };
})();
window.SmartTechAI = window.DndAI;

// Cho phép bất kỳ liên kết nào có href="#ai-chat" hoặc href="/#ai-chat" mở trực tiếp hộp thoại Chat AI
document.addEventListener('click', function(event) {
    const trigger = event.target.closest('a[href="#ai-chat"], a[href="/#ai-chat"], [data-open-ai-chat]');
    if (!trigger) return;
    event.preventDefault();
    if (window.DndAI && typeof window.DndAI.openChat === 'function') {
        window.DndAI.openChat();
    }
});

// Tự động mở hộp thoại Chat AI nếu trang được tải với hash #ai-chat
document.addEventListener('DOMContentLoaded', function() {
    if (window.location.hash === '#ai-chat' && window.DndAI && typeof window.DndAI.openChat === 'function') {
        window.DndAI.openChat();
    }
});
</script>