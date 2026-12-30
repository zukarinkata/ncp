// قفسه کارتها و تاریخچه شماره کارت — ماژول مستقل
// بیرون از initMainPage کشیده شده تا به فرم ثبت مراجعه‌کننده وابسته نباشد
// و بتوان آن را جداگانه تست کرد. API عمومی روی window.NCPCardHistory است.
(function () {
    'use strict';

    // قفسه کارتها همیشه شامل شماره‌های ۱۰۱ تا ۱۲۵ است
    const CARD_RACK_START = 101;
    const CARD_RACK_END = 125;

    function esc(value) {
        if (typeof escapeHTML === 'function') return escapeHTML(value);
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    /**
     * کلید یکسان برای شماره کارت؛ ارقام فارسی/عربی و فاصله‌ها را یکدست می‌کند
     * تا کارت‌های قدیمی هم با شماره‌های لاتین قفسه (۱۰۱ تا ۱۲۵) تطبیق کنند.
     */
    function cardKey(value) {
        if (window.NCPPlateUtils && typeof window.NCPPlateUtils.normalizeCardNumber === 'function') {
            return window.NCPPlateUtils.normalizeCardNumber(value);
        }
        const raw = value === null || value === undefined ? '' : String(value);
        return raw
            .replace(/[\u06F0-\u06F9]/g, (d) => String(d.charCodeAt(0) - 0x06F0))
            .replace(/[\u0660-\u0669]/g, (d) => String(d.charCodeAt(0) - 0x0660))
            .trim()
            .replace(/[\s\u200c\u200e\u200f]+/g, '')
            .replace(/^0+(?=\d)/, '');
    }

    function jalali(value) {
        if (!value) return '';
        return typeof convertToJalaliDisplay !== 'undefined'
            ? convertToJalaliDisplay(value)
            : String(value);
    }

    /**
     * مدت اقامت را به فارسی خوانا برمی‌گرداند.
     * «1 ساعت و 20 دقیقه»، «35 دقیقه»، «2 روز و 3 ساعت»
     * @param {string} entryTime زمان ورود
     * @param {string} exitTime زمان خروج؛ خالی یعنی هنوز باز است
     * @returns {string} متن مدت، یا رشته خالی اگر زمان ورود نباشد
     */
    function durationText(entryTime, exitTime) {
        if (!entryTime) return '';
        const start = new Date(String(entryTime).replace(' ', 'T'));
        const end = exitTime ? new Date(String(exitTime).replace(' ', 'T')) : new Date();
        if (isNaN(start.getTime()) || isNaN(end.getTime())) return '';

        let mins = Math.round((end - start) / 60000);
        if (mins < 0) mins = 0;
        if (mins < 1) return 'کمتر از یک دقیقه';

        const days = Math.floor(mins / 1440);
        const hours = Math.floor((mins % 1440) / 60);
        const minutes = mins % 60;

        const parts = [];
        if (days) parts.push(days.toLocaleString('fa-IR') + ' روز');
        if (hours) parts.push(hours.toLocaleString('fa-IR') + ' ساعت');
        if (minutes) parts.push(minutes.toLocaleString('fa-IR') + ' دقیقه');
        return parts.join(' و ');
    }

    /**
     * جمع‌بندی یک شماره کارت از ردیف‌های تاریخچه.
     * @param {Array} rows ردیف‌های برگشتی از get_card_history
     * @returns {object} تحویل، بازگشتی، هنوز باز، میانگین اقامت
     */
    function summarize(rows) {
        const list = Array.isArray(rows) ? rows : [];
        const total = list.length;
        const openCount = list.filter((r) => !r.exit_time).length;
        const closed = list.filter((r) => !!r.exit_time);

        let sumMin = 0;
        let counted = 0;
        closed.forEach((r) => {
            const start = new Date(String(r.entry_time || '').replace(' ', 'T'));
            const end = new Date(String(r.exit_time || '').replace(' ', 'T'));
            if (isNaN(start.getTime()) || isNaN(end.getTime())) return;
            const mins = Math.round((end - start) / 60000);
            if (mins >= 0) { sumMin += mins; counted += 1; }
        });

        const avgMin = counted ? Math.round(sumMin / counted) : 0;
        const avgParts = [];
        const avgH = Math.floor(avgMin / 60);
        const avgM = avgMin % 60;
        if (avgH) avgParts.push(avgH.toLocaleString('fa-IR') + ' ساعت');
        if (avgM) avgParts.push(avgM.toLocaleString('fa-IR') + ' دقیقه');

        return {
            total,
            closedCount: closed.length,
            openCount,
            avgMinutes: avgMin,
            avgText: counted === 0
                ? '—'
                : (avgParts.length ? avgParts.join(' و ') : 'کمتر از یک دقیقه')
        };
    }

    function formatPlate(plate) {
        const raw = String(plate || '').trim();
        if (!raw) return '';
        return window.NCPPlateUtils?.formatIranianPlate?.(raw) || esc(raw);
    }

    /**
     * کارت پنل «قفسه کارتها».
     * شماره کارت، نام، تلفن، خودرو و رنگ، پلاک، شیوه پرداخت و مبلغ،
     * ساعت ورود و وضعیت کارواش روی خود کارت درج می‌شود.
     * @param {object} card ردیف برگشتی از fetch_occupied_cards
     * @returns {string} HTML کارت
     */
    function buildHeroCard(card) {
        const raw = cardKey(card?.card_number);
        const isReleased = raw !== '' && !!card?.exit_time;
        const isEmpty = !raw;
        const cls = 'vip-hero'
            + (isEmpty ? ' is-empty' : '')
            + (isReleased ? ' is-released' : '');

        const number = isEmpty ? 'آزاد' : esc(raw);

        const nameText = String(card?.name || '').trim();
        const phoneText = String(card?.phone || '').trim();
        const carText = String(card?.car_info || '').trim();
        const plateHtml = formatPlate(card?.plate);

        const payText = String(card?.payment_method || '').trim();
        const payAmount = Number.parseFloat(card?.paid_amount || 0) || 0;
        const payIcon = payText.includes('کارت')
            ? 'fa-credit-card'
            : (payText.includes('نقد') ? 'fa-money-bill-wave'
                : (payText.includes('آنلاین') ? 'fa-globe' : 'fa-receipt'));
        const payAmountText = payAmount > 0
            ? payAmount.toLocaleString('fa-IR') + ' تومان'
            : '';

        const carwashStatus = String(card?.carwash_status || 'none').toLowerCase();
        const carwashBadge = carwashStatus === 'pending'
            ? '<span class="vip-hero-badge is-wash" title="سرویس کارواش فعال است"><i class="fas fa-soap"></i> کارواش</span>'
            : (carwashStatus === 'done'
                ? '<span class="vip-hero-badge is-wash-done" title="کارواش انجام شده"><i class="fas fa-check"></i> انجام شد</span>'
                : '');

        // کارت آزادشده امروز: هنوز در قفسه هست تا تاریخچه‌اش دیده شود
        const releasedBadge = isReleased
            ? '<span class="vip-hero-badge is-released" title="کارت تحویل داده شده و آزاد شد"><i class="fas fa-rotate-left"></i> آزاد شد</span>'
            : '';

        const since = jalali(card?.entry_time);

        const rows = [];
        rows.push(`<span class="vip-hero-row" title="${esc(nameText || 'بدون نام')}">
            <i class="fas fa-user"></i><b>${esc(nameText || 'بدون نام')}</b></span>`);
        if (phoneText) {
            rows.push(`<span class="vip-hero-row" title="${esc(phoneText)}">
                <i class="fas fa-phone"></i><span dir="ltr">${esc(phoneText)}</span></span>`);
        }
        if (carText) {
            rows.push(`<span class="vip-hero-row" title="${esc(carText)}">
                <i class="fas fa-car"></i><span>${esc(carText)}</span></span>`);
        }
        if (plateHtml) {
            rows.push(`<span class="vip-hero-row" title="پلاک خودرو"><i class="fas fa-hashtag"></i>
                <span class="vip-hero-plate">${plateHtml}</span></span>`);
        }
        if (payText) {
            const payTitle = payText + (payAmountText ? ' — ' + payAmountText : '');
            rows.push(`<span class="vip-hero-row" title="${esc(payTitle)}">
                <i class="fas ${payIcon}"></i><span>${esc(payText)}${payAmountText ? ' · ' + esc(payAmountText) : ''}</span></span>`);
        }
        if (since) {
            rows.push(`<span class="vip-hero-row" title="ساعت ورود">
                <i class="fas fa-clock"></i><span class="vip-hero-time">${esc(since)}</span></span>`);
        }

        const dataAttr = isEmpty ? '' : ` data-card="${esc(raw)}"`;
        const a11y = isEmpty
            ? 'role="presentation"'
            : 'role="button" tabindex="0" aria-label="' + esc('تاریخچه کارت ' + raw) + '"';

        return `<div class="${cls}"${dataAttr} ${a11y}>
            <span class="vip-hero-top">
                <span class="vip-hero-brand">NCP</span>
                ${releasedBadge}
                ${carwashBadge}
                <span class="vip-hero-number">${number}</span>
            </span>
            <span class="vip-hero-body">${rows.join('')}</span>
        </div>`;
    }

    /**
     * کارت غیرفعال قفسه برای کارتی که به مراجعه‌کننده‌ای اختصاص داده نشده است.
     * @param {string} cardNumber شماره کارت
     * @returns {string} HTML کارت غیرفعال
     */
    function buildDisabledCard(cardNumber) {
        const number = esc(String(cardNumber));
        return `<div class="vip-hero is-empty is-disabled" aria-disabled="true" data-card-free="${number}" title="این کارت به مراجعه‌کننده‌ای اختصاص داده نشده است">
            <span class="vip-hero-top">
                <span class="vip-hero-brand">NCP</span>
                <span class="vip-hero-number">${number}</span>
            </span>
            <span class="vip-hero-body vip-hero-body-free">
                <span class="vip-hero-free-status"><i class="fas fa-lock"></i> آزاد (غیرفعال)</span>
            </span>
        </div>`;
    }

    /**
     * نقشه کارت‌های فعال (در اختیار مراجعین) بر اساس شماره کارت.
     * کارت آزادشده امروز (دارای exit_time) در قفسه غیرفعال نمایش داده می‌شود.
     * @param {Array} cards ردیف‌های برگشتی از fetch_occupied_cards
     * @returns {Map<string, object>}
     */
    function activeCardsByNumber(cards) {
        const map = new Map();
        (Array.isArray(cards) ? cards : []).forEach((card) => {
            if (!card || card.exit_time) return;
            const key = cardKey(card.card_number);
            if (!key) return;
            map.set(key, card);
        });
        return map;
    }

    /**
     * ساخت HTML کل قفسه کارتها از شماره ۱۰۱ تا ۱۲۵.
     * کارت‌های تخصیص‌نیافته به‌صورت غیرفعال (غیرقابل کلیک) هستند.
     * @param {Array} cards ردیف‌های برگشتی از fetch_occupied_cards
     * @returns {{html: string, activeCount: number}}
     */
    function buildRackState(cards) {
        const active = activeCardsByNumber(cards);
        const items = [];
        let activeCount = 0;

        for (let n = CARD_RACK_START; n <= CARD_RACK_END; n++) {
            const key = String(n);
            const card = active.get(key);
            if (card) {
                activeCount += 1;
                items.push(buildHeroCard(card));
            } else {
                items.push(buildDisabledCard(key));
            }
        }

        return { html: items.join(''), activeCount };
    }

    // ---- عناصر DOM (هر بار تازه خوانده می‌شوند تا ماژول به بارگذاری صفحه وابسته نباشد) ----
    const $ = (id) => document.getElementById(id);

    function elements() {
        return {
            list: $('occupied-cards-list'),
            count: $('occupied-cards-count'),
            btn: $('occupied-cards-btn'),
            modal: $('occupied-cards-modal'),
            closeBtn: $('occupied-cards-close'),
            histModal: $('card-history-modal'),
            histList: $('card-history-list'),
            histNumber: $('card-history-number'),
            histClose: $('card-history-close')
        };
    }

    async function loadOccupiedCards() {
        const { list, count } = elements();
        if (!list) return;

        try {
            const response = await fetch('index.php?action=fetch_occupied_cards');
            const data = await response.json();
            const cards = data.cards || [];
            const rack = buildRackState(cards);

            if (count) {
                count.textContent = String(rack.activeCount);
            }

            list.innerHTML = rack.html;

            // فقط کارت‌های فعال (دارای شماره اختصاص‌یافته) تاریخچه را باز می‌کنند
            list.querySelectorAll('.vip-hero[data-card]').forEach((el) => {
                const num = el.getAttribute('data-card');
                if (!num) return;
                el.addEventListener('click', () => openCardHistory(num));
                el.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        openCardHistory(num);
                    }
                });
            });
        } catch (error) {
            console.error('Error loading occupied cards:', error);
            if (!list.innerHTML.trim()) {
                const rack = buildRackState([]);
                list.innerHTML = rack.html;
                if (count) count.textContent = '0';
            }
        }
    }

    function historyRow(item, index) {
        const exitText = item.exit_time ? jalali(item.exit_time) : 'هنوز خارج نشده';
        const isOpen = !item.exit_time;
        const plate = formatPlate(item.plate) || '—';

        const payAmount = Number.parseFloat(item.paid_amount || 0) || 0;
        const pay = payAmount > 0
            ? esc(String(item.payment_method || '')) + ' · ' + payAmount.toLocaleString('fa-IR') + ' تومان'
            : esc(String(item.payment_method || 'پرداخت نشده'));

        const stay = durationText(item.entry_time, item.exit_time);

        return `<div class="card-history-row${isOpen ? ' is-open' : ''}">
            <span class="ch-turn">${index + 1}</span>
            <span class="ch-main">
                <span class="ch-name">${esc(item.name || 'بدون نام')}</span>
                <span class="ch-sub">${plate}${item.car_info ? ' · ' + esc(item.car_info) : ''}</span>
            </span>
            <span class="ch-times">
                <span class="ch-in"><i class="fas fa-arrow-left"></i> ورود: ${esc(jalali(item.entry_time) || '—')}</span>
                <span class="ch-out"><i class="fas fa-arrow-right"></i> خروج: ${esc(exitText)}</span>
            </span>
            <span class="ch-stay${isOpen ? ' is-open' : ''}">
                <i class="fas fa-hourglass-half"></i>
                ${stay ? esc(stay) : '—'}${isOpen ? ' <em>(تا الان)</em>' : ''}
            </span>
            <span class="ch-pay">${pay}</span>
        </div>`;
    }

    /**
     * نوار جمع‌بندی بالای فهرست تاریخچه.
     * میانگین اقامت فقط از بازه‌های بسته‌شده حساب می‌شود تا عدد پایدار بماند
     * و کارت هنوز باز، آن را تغییر ندهد.
     * @param {Array} rows ردیف‌های تاریخچه
     * @returns {string} HTML نوار
     */
    function buildSummary(rows) {
        const s = summarize(rows);
        return `<div class="card-history-summary">
            <span class="chs-item"><i class="fas fa-right-left"></i>
                <b>${s.total.toLocaleString('fa-IR')}</b> نوبت تحویل کارت</span>
            <span class="chs-item"><i class="fas fa-check-circle"></i>
                <b>${s.closedCount.toLocaleString('fa-IR')}</b> بسته‌شده</span>
            <span class="chs-item is-open"><i class="fas fa-hourglass-half"></i>
                <b>${s.openCount.toLocaleString('fa-IR')}</b> هنوز باز</span>
            <span class="chs-item"><i class="fas fa-clock"></i>
                میانگین اقامت: <b>${esc(s.avgText)}</b></span>
        </div>`;
    }

    async function openCardHistory(cardNumber) {
        const { histModal, histList, histNumber } = elements();
        if (!histModal || !histList) return;

        const normalized = cardKey(cardNumber);
        if (!normalized) return;
        if (histNumber) histNumber.textContent = normalized;
        histList.innerHTML = '<div class="occupied-modal-empty">در حال بارگذاری…</div>';
        histModal.style.display = 'block';
        histModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

        try {
            const response = await fetch('index.php?action=get_card_history&card_number=' + encodeURIComponent(normalized));
            const data = await response.json();
            const rows = data.data || [];

            if (!rows.length) {
                histList.innerHTML = '<div class="occupied-modal-empty">برای این کارت امروز سابقه‌ای ثبت نشده است.</div>';
                return;
            }
            histList.innerHTML = buildSummary(rows) + rows.map(historyRow).join('');
        } catch (error) {
            console.error('Error loading card history:', error);
            histList.innerHTML = '<div class="occupied-modal-empty">خطا در دریافت تاریخچه.</div>';
        }
    }

    function closeCardHistory() {
        const { histModal, modal } = elements();
        if (!histModal) return;
        histModal.style.display = 'none';
        histModal.setAttribute('aria-hidden', 'true');
        if (!modal || modal.style.display !== 'block') {
            document.body.style.overflow = '';
        }
    }

    function openOccupiedModal() {
        const { modal } = elements();
        if (!modal) return;
        modal.style.display = 'block';
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        loadOccupiedCards();
    }

    function closeOccupiedModal() {
        const { modal } = elements();
        if (!modal) return;
        modal.style.display = 'none';
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    let documentBound = false;

    function bind() {
        const el = elements();
        if (!el.list) return; // صفحه‌ای که قفسه کارت ندارد

        // ناوبری درون‌برنامه‌ای (MuJS) بدنه صفحه را دوباره می‌سازد؛
        // عناصر تازه باید دوباره شنونده بگیرند و شمارنده پر شود.
        if (el.list.dataset.chBound === '1') {
            loadOccupiedCards();
            return;
        }
        el.list.dataset.chBound = '1';

        if (el.btn) el.btn.addEventListener('click', openOccupiedModal);
        if (el.closeBtn) el.closeBtn.addEventListener('click', closeOccupiedModal);
        if (el.histClose) el.histClose.addEventListener('click', closeCardHistory);

        if (el.modal) {
            el.modal.addEventListener('click', (event) => {
                if (event.target === el.modal) closeOccupiedModal();
            });
        }
        if (el.histModal) {
            el.histModal.addEventListener('click', (event) => {
                if (event.target === el.histModal) closeCardHistory();
            });
        }

        if (!documentBound) {
            documentBound = true;
            document.addEventListener('keydown', (event) => {
                if (event.key !== 'Escape') return;
                const now = elements();
                if (now.histModal && now.histModal.style.display === 'block') {
                    closeCardHistory();
                    return;
                }
                if (now.modal && now.modal.style.display === 'block') {
                    closeOccupiedModal();
                }
            });
        }

        // شمارنده هر ۳۰ ثانیه تازه می‌شود تا با ثبت ورود، خروج یا تغییر
        // شماره کارت همگام بماند. بدون باز بودن مودال هم شمارنده درست است.
        if (!window.__occupiedCardsTimer) {
            window.__occupiedCardsTimer = setInterval(loadOccupiedCards, 30000);
        }

        loadOccupiedCards();
    }

    const api = {
        buildHeroCard,
        buildDisabledCard,
        buildRackState,
        cardKey,
        CARD_RACK_START,
        CARD_RACK_END,
        historyRow,
        buildSummary,
        durationText,
        summarize,
        loadOccupiedCards,
        openOccupiedModal,
        closeOccupiedModal,
        openCardHistory,
        closeCardHistory,
        init: bind
    };

    window.NCPCardHistory = api;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bind);
    } else {
        bind();
    }

    // هر بار رندر دوباره صفحه توسط MuJS، عناصر قفسه و شنونده‌ها از نو وصل می‌شوند
    document.addEventListener('mu:after-render', bind);
})();
