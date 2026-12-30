// Shared runtime wiring for Alpine, HTMX and MuJS.
(function () {
    function markRuntime() {
        if (window.htmx) document.body.classList.add('has-htmx');
        if (window.mu) document.body.classList.add('has-mujs');
    }

    function runPageInitializers() {
        if (typeof window.initSharedUi === 'function') window.initSharedUi();
        if (typeof window.initMainPage === 'function') window.initMainPage();
        if (window.NCPCardHistory && typeof window.NCPCardHistory.init === 'function') {
            window.NCPCardHistory.init();
        }
        if (typeof window.initPhoneNumbersPage === 'function') window.initPhoneNumbersPage();
        if (typeof window.initSearchPage === 'function') window.initSearchPage();
        if (typeof window.renderDashboardCharts === 'function') window.renderDashboardCharts();
        if (typeof window.initHelpPage === 'function') window.initHelpPage();
    }

    window.ncpUserMenu = function () {
        return {
            open: false,
            toggle() {
                this.open = !this.open;
                if (!this.open && this.$dispatch) this.$dispatch('user-menu-closed');
            },
            close() {
                this.open = false;
                if (this.$dispatch) this.$dispatch('user-menu-closed');
            }
        };
    };

    // زیرمنوی تنظیمات؛ با بسته شدن منوی اصلی خودش هم بسته می‌شود
    window.ncpSettingsMenu = function () {
        return {
            open: false,
            toggle() {
                this.open = !this.open;
            },
            close() {
                this.open = false;
            }
        };
    };

    document.addEventListener('DOMContentLoaded', function () {
        if (window.htmx) {
            htmx.config.historyEnabled = false;
        }

        if (window.mu && typeof mu.init === 'function') {
            mu.init({
                processLinks: false,
                processForms: false,
                prefetch: false,
                target: 'body',
                source: 'body',
                scroll: 'top',
                progress: true
            });
        }

        markRuntime();
        runPageInitializers();

        document.addEventListener('mu:after-render', function () {
            markRuntime();
            if (window.htmx && typeof htmx.process === 'function') {
                htmx.process(document.body);
            }
            runPageInitializers();
        });

        document.addEventListener('click', function (event) {
            const link = event.target.closest('a[data-ncp-nav]');
            if (!link || !window.mu || typeof mu.load !== 'function') return;
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || link.target) return;

            event.preventDefault();
            mu.load(link.getAttribute('href'));
        });
    });
})();
