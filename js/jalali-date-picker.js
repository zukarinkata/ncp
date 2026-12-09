/**
 * تقویم شمسی (جلالی) برای سامانه پارکینگ VIP
 * کاملاً مستقل - بدون وابستگی به کتابخانه خارجی
 *
 * استفاده:
 *   - به صورت خودکار به همه input[type="date"] و input[type="datetime-local"] و input.jalali-date متصل می‌شود.
 *   - مقدار میلادی واقعی در یک input مخفی با همان name نگهداری می‌شود تا سرور و فرم‌ها بدون تغییر کار کنند.
 *   - خواندن/نوشتن مقدار میلادی از جاوااسکریپت:
 *       JDP.getValue(inputEl)                 // 'YYYY-MM-DD' یا 'YYYY-MM-DDTHH:MM'
 *       JDP.setValue(inputEl, gregorianStr)   // '' برای خالی کردن
 */
(function () {
    'use strict';

    /* ---------- تبدیل تاریخ (الگوریتم jdf.scr.ir) ---------- */
    function div(a, b) { return ~~(a / b); }

    function gregorian_to_jalali(gy, gm, gd) {
        var g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        var jy = (gy <= 1600) ? 0 : 979;
        gy -= (gy <= 1600) ? 621 : 1600;
        var gy2 = (gm > 2) ? (gy + 1) : gy;
        var days = (365 * gy) + div(gy2 + 3, 4) - div(gy2 + 99, 100) + div(gy2 + 399, 400) - 80 + gd + g_d_m[gm - 1];
        jy += 33 * div(days, 12053); days %= 12053;
        jy += 4 * div(days, 1461); days %= 1461;
        if (days > 365) { jy += div(days - 1, 365); days = (days - 1) % 365; }
        var jm = (days < 186) ? 1 + div(days, 31) : 7 + div(days - 186, 30);
        var jd = 1 + ((days < 186) ? (days % 31) : (days - 186) % 30);
        return [jy, jm, jd];
    }

    function jalali_to_gregorian(jy, jm, jd) {
        var gy = (jy <= 979) ? 621 : 1600;
        jy -= (jy <= 979) ? 0 : 979;
        var days = (365 * jy) + (div(jy, 33) * 8) + div((jy % 33) + 3, 4) + 78 + jd + ((jm < 7) ? (jm - 1) * 31 : ((jm - 7) * 30) + 186);
        gy += 400 * div(days, 146097); days %= 146097;
        if (days > 36524) { gy += 100 * div(--days, 36524); days %= 36524; if (days >= 365) days++; }
        gy += 4 * div(days, 1461); days %= 1461;
        if (days > 365) { gy += div(days - 1, 365); days = (days - 1) % 365; }
        var gd = days + 1;
        var sal_a = [0, 31, ((gy % 4 === 0 && gy % 100 !== 0) || (gy % 400 === 0)) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        var gm;
        for (gm = 0; gm < 13 && gd > sal_a[gm]; gm++) gd -= sal_a[gm];
        return [gy, gm, gd];
    }

    function isJalaliLeap(jy) {
        var mod = jy % 33;
        return [1, 5, 9, 13, 17, 22, 26, 30].indexOf(mod) !== -1;
    }

    function jalaliMonthLength(jy, jm) {
        if (jm <= 6) return 31;
        if (jm <= 11) return 30;
        return isJalaliLeap(jy) ? 30 : 29;
    }

    var MONTH_NAMES = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
    var WEEK_DAYS = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];

    function pad2(n) { return (n < 10 ? '0' : '') + n; }

    /* تبدیل رشته میلادی 'YYYY-MM-DD' یا 'YYYY-MM-DDTHH:MM' به {jy,jm,jd,hh,mm} */
    function parseGregorian(str) {
        if (!str) return null;
        var m = str.match(/^(\d{4})-(\d{2})-(\d{2})(?:T(\d{2}):(\d{2}))?/);
        if (!m) return null;
        var j = gregorian_to_jalali(parseInt(m[1], 10), parseInt(m[2], 10), parseInt(m[3], 10));
        return { jy: j[0], jm: j[1], jd: j[2], hh: m[4] ? parseInt(m[4], 10) : null, mm: m[5] ? parseInt(m[5], 10) : null, hasTime: !!m[4] };
    }

    function jalaliToGregorianStr(jy, jm, jd, hh, mm) {
        var g = jalali_to_gregorian(jy, jm, jd);
        var s = g[0] + '-' + pad2(g[1]) + '-' + pad2(g[2]);
        if (hh !== null && hh !== undefined) s += 'T' + pad2(hh) + ':' + pad2(mm || 0);
        return s;
    }

    /* ---------- وضعیت سراسری ---------- */
    var openPicker = null;   // نمونه باز فعلی
    var pickerEl = null;     // المان DOM تقویم

    function ensurePickerEl() {
        if (pickerEl) return pickerEl;
        pickerEl = document.createElement('div');
        pickerEl.className = 'jdp-calendar';
        pickerEl.dir = 'rtl';
        document.body.appendChild(pickerEl);
        return pickerEl;
    }

    function closePicker(commit) {
        if (!openPicker) return;
        pickerEl.classList.remove('jdp-open');
        pickerEl.style.display = 'none';
        openPicker = null;
    }

    function applyTimeFromInput(p) {
        var timeInput = pickerEl.querySelector('.jdp-time-input');
        if (!timeInput || !timeInput.value) return [8, 0];
        var parts = timeInput.value.split(':');
        return [Math.min(23, parseInt(parts[0], 10) || 0), Math.min(59, parseInt(parts[1], 10) || 0)];
    }


    function renderPicker(p) {
        var el = ensurePickerEl();
        var view = p.view; // {jy, jm}
        var monthLen = jalaliMonthLength(view.jy, view.jm);
        // روز هفته اول ماه (شنبه = ستون 0)
        var gFirst = jalali_to_gregorian(view.jy, view.jm, 1);
        var firstDow = new Date(gFirst[0], gFirst[1] - 1, gFirst[2]).getDay(); // 0=یکشنبه
        var dow = (firstDow + 1) % 7; // تبدیل به شنبهمحور

        // امروز به شمسی
        var now = new Date();
        var jToday = gregorian_to_jalali(now.getFullYear(), now.getMonth() + 1, now.getDate());

        // مقدار انتخاب‌شده فعلی
        var sel = parseGregorian(p.hidden.value);

        var html = '';
        html += '<div class="jdp-header">';
        html += '<button type="button" class="jdp-nav" data-nav="prev-year" title="سال قبل">&laquo;</button>';
        html += '<button type="button" class="jdp-nav" data-nav="prev-month" title="ماه قبل">&lsaquo;</button>';
        html += '<span class="jdp-title">' + MONTH_NAMES[view.jm - 1] + ' ' + view.jy + '</span>';
        html += '<button type="button" class="jdp-nav" data-nav="next-month" title="ماه بعد">&rsaquo;</button>';
        html += '<button type="button" class="jdp-nav" data-nav="next-year" title="سال بعد">&raquo;</button>';
        html += '</div>';
        html += '<div class="jdp-weekdays">';
        for (var w = 0; w < 7; w++) html += '<span>' + WEEK_DAYS[w] + '</span>';
        html += '</div>';
        html += '<div class="jdp-days">';
        for (var i = 0; i < dow; i++) html += '<span class="jdp-empty"></span>';
        for (var d = 1; d <= monthLen; d++) {
            var cls = 'jdp-day';
            if (view.jy === jToday[0] && view.jm === jToday[1] && d === jToday[2]) cls += ' jdp-today';
            if (sel && view.jy === sel.jy && view.jm === sel.jm && d === sel.jd) cls += ' jdp-selected';
            html += '<button type="button" class="' + cls + '" data-day="' + d + '">' + d + '</button>';
        }
        html += '</div>';
        if (p.hasTime) {
            var gSel = parseGregorian(p.hidden.value);
            var timeVal = gSel && gSel.hasTime ? pad2(gSel.hh) + ':' + pad2(gSel.mm) : '08:00';
            html += '<div class="jdp-time-row"><label>⏰ ساعت:</label><input type="time" class="jdp-time-input" value="' + timeVal + '"></div>';
        }
        html += '<div class="jdp-footer">';
        html += '<button type="button" class="jdp-btn" data-act="today">امروز</button>';
        html += '<button type="button" class="jdp-btn" data-act="clear">پاک کردن</button>';
        html += '</div>';

        el.innerHTML = html;

        // اعمال فوری تغییر ساعتِ وارد شده در فیلد زمان (بدون نیاز به کلیک دوباره روی روز)
        var timeInputEl = el.querySelector('.jdp-time-input');
        if (timeInputEl) {
            timeInputEl.addEventListener('change', function () {
                var selNow = parseGregorian(p.hidden.value);
                if (!selNow) return;
                var tm = applyTimeFromInput(p);
                commitValue(p, selNow.jy, selNow.jm, selNow.jd, tm[0], tm[1]);
                p.visible.dataset.jdpManual = '1';
            });
        }


        // موقعیت‌دهی
        var rect = p.visible.getBoundingClientRect();
        var top = rect.bottom + window.scrollY + 4;
        var left = rect.left + window.scrollX;
        el.style.display = 'block';
        el.classList.add('jdp-open');
        // جلوگیری از خروج از صفحه
        var w = el.offsetWidth;
        if (left + w > window.scrollX + document.documentElement.clientWidth - 8) {
            left = rect.right + window.scrollX - w;
        }
        el.style.top = top + 'px';
        el.style.left = Math.max(8, left) + 'px';

        // رویدادها
        el.querySelectorAll('[data-nav]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation(); // جلوگیری از بسته‌شدن تقویم هنگام جابه‌جایی ماه/سال
                var n = btn.getAttribute('data-nav');
                if (n === 'prev-month') { view.jm--; if (view.jm < 1) { view.jm = 12; view.jy--; } }
                else if (n === 'next-month') { view.jm++; if (view.jm > 12) { view.jm = 1; view.jy++; } }
                else if (n === 'prev-year') view.jy--;
                else if (n === 'next-year') view.jy++;
                renderPicker(p);
            });
        });
        el.querySelectorAll('.jdp-day').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                var d = parseInt(btn.getAttribute('data-day'), 10);
                selectDay(p, view.jy, view.jm, d);
            });
        });
        el.querySelectorAll('[data-act]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                var act = btn.getAttribute('data-act');
                if (act === 'clear') {
                    setValue(p.input, '');
                    closePicker(false);
                } else if (act === 'today') {
                    p.view = { jy: jToday[0], jm: jToday[1] };
                    var tm = p.hasTime ? applyTimeFromInput(p) : null;
                    commitValue(p, jToday[0], jToday[1], jToday[2], tm ? tm[0] : null, tm ? tm[1] : null);
                    // انتخاب صریح کاربر در تقویم؛ پس از این با لمس فیلد بازنویسی نمی‌شود
                    p.visible.dataset.jdpManual = '1';
                    renderPicker(p);
                }
            });
        });
    }

    function selectDay(p, jy, jm, jd) {
        var hh = null, mm = null;
        if (p.hasTime) {
            var tm = applyTimeFromInput(p);
            hh = tm[0]; mm = tm[1];
        }
        commitValue(p, jy, jm, jd, hh, mm);
        // مقدار توسط کاربر از تقویم انتخاب شد؛ از این پس «دستی» محسوب می‌شود
        p.visible.dataset.jdpManual = '1';
        if (!p.hasTime) closePicker(false);
        else renderPicker(p);
    }

    function commitValue(p, jy, jm, jd, hh, mm) {
        p.hidden.value = jalaliToGregorianStr(jy, jm, jd, hh, mm);
        refreshDisplay(p.input);
        // رویداد change تا شنونده‌های موجود (فیلترها و ...) فعال شوند
        p.visible.dispatchEvent(new Event('change', { bubbles: true }));
        p.hidden.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function refreshDisplay(input) {
        var p = input._jdp;
        if (!p) return;
        var g = parseGregorian(p.hidden.value); // خروجی: اجزای شمسی
        if (!g) {
            p.visible.value = '';
        } else {
            var s = g.jy + '/' + pad2(g.jm) + '/' + pad2(g.jd);
            if (p.hasTime && g.hasTime) s += ' - ' + pad2(g.hh) + ':' + pad2(g.mm);
            p.visible.value = s;
        }
    }


    /* ---------- اتصال به اینپوت ---------- */
    function attach(input) {
        if (input._jdp || input.type === 'hidden') return;
        var hasTime = (input.getAttribute('type') === 'datetime-local');

        var hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.className = input.className;
        hidden.id = input.id ? input.id + '_gregorian' : '';
        // انتقال name به فیلد مخفی تا فرم مقدار میلادی را ارسال کند
        if (input.name) {
            hidden.name = input.name;
            input.removeAttribute('name');
        }
        hidden.value = input.value || input.dataset.jdpInit || '';
        if (input.value) input.value = '';
        input.parentNode.insertBefore(hidden, input.nextSibling);

        // تبدیل اینپوت به متنی
        input.type = 'text';
        input.setAttribute('readonly', 'readonly');
        input.setAttribute('autocomplete', 'off');
        input.classList.add('jdp-input');

        var p = { input: input, visible: input, hidden: hidden, hasTime: hasTime, view: null };
        input._jdp = p;

        // مقدار اولیه
        if (hidden.value) {
            var g = parseGregorian(hidden.value);
            if (g) p.view = { jy: g.jy, jm: g.jm };
        }
        refreshDisplay(input);

        input.addEventListener('click', function () { openFor(p); });
        input.addEventListener('focus', function () { openFor(p); });
        input.addEventListener('keydown', function (e) { if (e.key === 'Escape') closePicker(false); });
    }

    function openFor(p) {
        // جلوگیری از بسته‌شدن فوری به خاطر وقوع همزمان رویدادهای focus و click
        if (openPicker === p) {
            if (Date.now() - (p._openedAt || 0) < 400) return;
            closePicker(true);
            return;
        }
        closePicker(true);
        openPicker = p;
        p._openedAt = Date.now();
        if (!p.view) {
            var now = new Date();
            var j = gregorian_to_jalali(now.getFullYear(), now.getMonth() + 1, now.getDate());
            p.view = { jy: j[0], jm: j[1] };
        }
        renderPicker(p);
    }

    // بستن با کلیک بیرون
    // نکته: در فاز capture اجرا می‌شود؛ چون هندلرهای داخلی (ماه قبل/بعد و ...)
    // محتوای تقویم را با innerHTML بازنویسی می‌کنند و در فاز bubbling
    // e.target دیگر داخل pickerEl نخواهد بود و تقویم به‌اشتباه بسته می‌شد.
    document.addEventListener('click', function (e) {
        if (!openPicker) return;
        if (pickerEl.contains(e.target) || e.target === openPicker.visible || openPicker.visible.contains(e.target)) return;
        closePicker(true);
    }, true);

    /* ---------- API عمومی ---------- */
    function setValue(input, gregorianStr) {
        if (!input) return;
        if (!input._jdp) attach(input);
        var p = input._jdp;
        p.hidden.value = gregorianStr || '';
        refreshDisplay(input);
        var g = parseGregorian(p.hidden.value);
        p.view = g ? { jy: g.jy, jm: g.jm } : null;
        // مقدار از کد مقداردهی شده است، نه انتخاب دستی کاربر
        delete input.dataset.jdpManual;
    }

    window.JDP = {
        getValue: function (input) {
            if (!input) return '';
            if (input._jdp) return input._jdp.hidden.value || '';
            return input.value || '';
        },
        setValue: setValue,
        attachAll: function (root) {
            (root || document).querySelectorAll('input[type="date"], input[type="datetime-local"], input.jalali-date').forEach(attach);
        }
    };

    // اتصال خودکار
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { window.JDP.attachAll(); });
    } else {
        window.JDP.attachAll();
    }
})();

