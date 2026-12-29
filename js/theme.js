// theme.js - انتخاب و ذخیره تم فصلی سامانه (بهاره، تابستانه، پاییزه، زمستانه)
(function () {
    'use strict';

    var STORAGE_KEY = 'ncp-theme';
    var THEMES = ['spring', 'summer', 'autumn', 'winter'];
    var DEFAULT_THEME = 'default';

    function normalize(theme) {
        return THEMES.indexOf(theme) !== -1 ? theme : DEFAULT_THEME;
    }

    function readStored() {
        try {
            return normalize(window.localStorage.getItem(STORAGE_KEY));
        } catch (error) {
            return DEFAULT_THEME;
        }
    }

    function saveStored(theme) {
        try {
            if (theme === DEFAULT_THEME) {
                window.localStorage.removeItem(STORAGE_KEY);
            } else {
                window.localStorage.setItem(STORAGE_KEY, theme);
            }
        } catch (error) {
            // دسترسی به localStorage ممکن است در برخی مرورگرها محدود باشد
        }
    }

    function current() {
        return normalize(document.documentElement.getAttribute('data-theme'));
    }

    function syncUI(theme) {
        theme = normalize(theme || current());
        var buttons = document.querySelectorAll('[data-theme-option]');
        for (var i = 0; i < buttons.length; i++) {
            var button = buttons[i];
            var option = normalize(button.getAttribute('data-theme-option'));
            var active = option === theme;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        }
    }

    function notify(theme) {
        try {
            document.dispatchEvent(new CustomEvent('ncp:themechange', {
                detail: { theme: theme }
            }));
        } catch (error) {
            // مرورگرهای بسیار قدیمی ممکن است CustomEvent نداشته باشند
        }
    }

    function apply(theme, options) {
        theme = normalize(theme);
        var root = document.documentElement;

        if (theme === DEFAULT_THEME) {
            root.removeAttribute('data-theme');
        } else {
            root.setAttribute('data-theme', theme);
        }

        if (!options || options.persist !== false) {
            saveStored(theme);
        }

        syncUI(theme);
        notify(theme);
        return theme;
    }

    // اگر اسکریپت پس از ناوبری MuJS دوباره اجرا شد، فقط رابط کاربری را تازه کن
    if (window.ncpTheme && typeof window.ncpTheme.apply === 'function') {
        window.ncpTheme.refreshUI();
        return;
    }

    window.ncpTheme = {
        STORAGE_KEY: STORAGE_KEY,
        themes: THEMES.slice(),
        apply: apply,
        current: current,
        refreshUI: function () {
            syncUI();
        }
    };

    // اعمال فوری تم ذخیره‌شده پیش از رندر بدنه
    apply(readStored(), { persist: false });

    document.addEventListener('click', function (event) {
        var target = event.target && event.target.closest
            ? event.target.closest('[data-theme-option]')
            : null;
        if (!target) {
            return;
        }
        event.preventDefault();
        apply(target.getAttribute('data-theme-option'));
    });

    function refreshAfterRender() {
        syncUI();
    }

    document.addEventListener('DOMContentLoaded', refreshAfterRender);
    document.addEventListener('mu:after-render', refreshAfterRender);

    // همگام‌سازی بین تب‌های باز
    window.addEventListener('storage', function (event) {
        if (event.key !== STORAGE_KEY) {
            return;
        }
        apply(readStored(), { persist: false });
    });
})();
