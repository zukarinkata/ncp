// ساخت ردیف جدول بازدیدکنندگان — تنها منبع حقیقت برای index.php و visitors.php
// بارگذاری با defer پیش از script.js و visitors.js انجام می‌شود.
(function () {
    'use strict';

    function escapeHTML(value) {
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function escapeAttr(value) {
        return escapeHTML(value);
    }

    function jalali(value) {
        if (!value) return '';
        return typeof convertToJalaliDisplay !== 'undefined'
            ? convertToJalaliDisplay(value)
            : escapeHTML(value);
    }

    function formatPlate(plate) {
        const raw = plate || '';
        const formatted = window.NCPPlateUtils?.formatIranianPlate?.(raw);
        return formatted || escapeHTML(raw);
    }

    /**
     * کارت VIP را به‌صورت گرافیکی می‌سازد.
     * @param {string} cardNumber شماره کارت؛ خالی یعنی کارت آزاد
     * @param {boolean} compact نمایش فشرده برای داخل سلول جدول
     */
    function buildVipCard(cardNumber, compact) {
        const raw = String(cardNumber == null ? '' : cardNumber).trim();
        const classes = 'vip-card' + (compact ? ' is-compact' : '') + (raw ? '' : ' is-empty');
        const number = raw ? escapeHTML(raw) : 'آزاد';

        return `<span class="${classes}" title="${raw ? 'کارت VIP شماره ' + escapeHTML(raw) : 'کارت آزاد'}">
            <span class="vip-card-top">
                <span class="vip-card-chip"></span>
                <span class="vip-card-brand">VIP</span>
            </span>
            <span class="vip-card-number">${number}</span>
            <span class="vip-card-label">PARKING CARD</span>
        </span>`;
    }

    function formatMoney(amount) {
        const value = Number.parseFloat(amount || 0);
        if (!value) return '0 تومان';
        return value.toLocaleString('fa-IR') + ' تومان';
    }

    // تنها جایی که نشان «کارواش» روی یادداشت گذاشته می‌شود
    function formatNotes(notes) {
        if (!notes) return '';
        const carwashPending = '<span style="background: linear-gradient(135deg, #38a169, #48bb78); color: #fff; padding: 2px 8px; border-radius: 4px; font-size: 0.85rem; white-space: nowrap;">کارواش</span>';
        const carwashDone = '<span style="background: linear-gradient(135deg, #718096, #a0aec0); color: #fff; padding: 2px 8px; border-radius: 4px; font-size: 0.85rem; white-space: nowrap;">کارواش انجام شد</span>';

        // نشان‌گذاری «انجام شد» اول انجام می‌شود تا عبارت کلی آن را نبلعد
        return notes
            .replace(/کارواش انجام شد/g, '\u0000DONE\u0000')
            .replace(/کارواش/g, carwashPending)
            .replace(/\u0000DONE\u0000/g, carwashDone);
    }

    function isOldVisitor(visitor) {
        const todayString = new Date().toISOString().split('T')[0];
        return visitor.entry_date < todayString && !visitor.exit_time;
    }

    // مدت توقف برای رکوردهای پارک‌شده: «۲ ساعت و ۱۵ دقیقه»
    function formatDuration(minutes) {
        if (!Number.isFinite(minutes) || minutes < 0) return '';
        const total = Math.floor(minutes);
        const hours = Math.floor(total / 60);
        const mins = total % 60;
        if (hours <= 0) return mins + ' دقیقه';
        return hours + ' ساعت' + (mins > 0 ? ' و ' + mins + ' دقیقه' : '');
    }

    function minutesSinceMySQL(datetimeStr) {
        if (!datetimeStr) return null;
        // "YYYY-MM-DD HH:MM:SS" به وقت محلی مرورگر
        const parsed = new Date(String(datetimeStr).replace(' ', 'T'));
        if (isNaN(parsed.getTime())) return null;
        return (Date.now() - parsed.getTime()) / 60000;
    }

    // ساعت ورود در ردیف‌های فعال یک تایمر زنده دارد تا مدت توقف همیشه به‌روز باشد
    function buildEntryCell(visitor) {
        const stamp = jalali(visitor.entry_time);
        if (visitor.exit_time) {
            return `<span class="ltr-text text-muted">${stamp}</span>`;
        }
        const live = formatDuration(minutesSinceMySQL(visitor.entry_time) || 0);
        return `<span class="ltr-text text-muted">${stamp}</span><div class="live-timer" data-entry-time="${escapeAttr(visitor.entry_time || '')}" style="font-size:0.78rem; color: var(--accent, #2c5282); white-space:nowrap;">${live}</div>`;
    }

    // به‌روزرسانی همه تایمرهای روی صفحه (هر ۳۰ ثانیه)
    function startLiveTimers() {
        if (window.__ncpLiveTimer) return;
        const tick = () => {
            document.querySelectorAll('.live-timer[data-entry-time]').forEach(el => {
                const minutes = minutesSinceMySQL(el.dataset.entryTime);
                if (minutes !== null) {
                    el.textContent = formatDuration(minutes);
                }
            });
        };
        tick();
        window.__ncpLiveTimer = window.setInterval(tick, 30000);
    }

    // سلول‌های داخل <tr> — بدون تگ ردیف
    function buildVisitorCells(visitor, notebookNumber) {
        const visitorId = Number.parseInt(visitor.id, 10) || 0;
        const displayIndex = notebookNumber || '-';
        const actionButton = visitor.exit_time
            ? `<button class="btn btn-cancel-exit" data-id="${visitorId}" title="لغو خروج"><i class="fas fa-undo-alt"></i></button>`
            : `<button class="btn btn-exit" data-id="${visitorId}" title="ثبت خروج"><i class="fas fa-sign-out-alt"></i></button>`;

        return `
            <td>${escapeHTML(displayIndex)}</td>
            <td>${escapeHTML(visitor.name)}</td>
            <td><span class="ltr-text">${escapeHTML(visitor.phone || '')}</span></td>
            <td>${escapeHTML(visitor.car_info || '')}</td>
            <td>${formatPlate(visitor.plate)}</td>
            <td>${escapeHTML(visitor.service_type)}</td>
            <td>${escapeHTML(visitor.payment_method)}</td>
            <td>${formatMoney(visitor.paid_amount)}</td>
            <td class="card-cell${String(visitor.card_number ?? '').trim() ? '' : ' is-empty'}">${buildVipCard(visitor.card_number, true)}</td>
            <td>${buildEntryCell(visitor)}</td>
            <td><span class="ltr-text text-muted">${visitor.exit_time ? jalali(visitor.exit_time) : ''}</span></td>
            <td>${formatNotes(escapeHTML(visitor.notes || ''))}</td>
            <td class="action-buttons">
                <button class="btn btn-edit" data-id="${visitorId}" title="ویرایش"><i class="fas fa-edit"></i></button>
                ${actionButton}
                <button class="btn btn-history" data-plate="${escapeAttr(visitor.plate || '')}" title="تاریخچه مراجعات این پلاک"><i class="fas fa-history"></i></button>
                <button class="btn btn-delete" data-id="${visitorId}" title="حذف"><i class="fas fa-trash"></i></button>
            </td>
        `;
    }

    // ردیف کامل <tr>...</tr>
    function buildVisitorRow(visitor, notebookNumber) {
        const rowClass = isOldVisitor(visitor) ? ' class="old-visitor-row"' : '';
        const visitorId = Number.parseInt(visitor.id, 10) || 0;
        return `<tr${rowClass} data-id="${visitorId}">${buildVisitorCells(visitor, notebookNumber)}</tr>`;
    }

    // ردیف واقعی DOM (برای append بدون innerHTML روی <tr>)
    function createVisitorRow(visitor, notebookNumber) {
        const tr = document.createElement('tr');
        if (isOldVisitor(visitor)) {
            tr.classList.add('old-visitor-row');
        }
        tr.dataset.id = String(Number.parseInt(visitor.id, 10) || 0);
        tr.innerHTML = buildVisitorCells(visitor, notebookNumber);
        return tr;
    }

    window.NCPVisitorRow = {
        escapeHTML: escapeHTML,
        formatNotes: formatNotes,
        formatMoney: formatMoney,
        formatPlate: formatPlate,
        buildVipCard: buildVipCard,
        formatDuration: formatDuration,
        startLiveTimers: startLiveTimers,
        buildVisitorCells: buildVisitorCells,
        buildVisitorRow: buildVisitorRow,
        createVisitorRow: createVisitorRow
    };
})();
