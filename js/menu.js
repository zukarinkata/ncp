// menu.js - مدیریت منوی همبرگری در تمام صفحات
// (پشتیبان Alpine در صورت آماده نبودن؛ Alpine خودش این کار را انجام می‌دهد)
(function() {
    function initHamburgerMenu() {
        if (window.Alpine || document.querySelector('[x-data="ncpUserMenu"]')) {
            return;
        }

        const dropbtn = document.querySelector('.dropbtn');
        const dropdownContent = document.querySelector('.dropdown-content');
        const groupToggle = dropdownContent ? dropdownContent.querySelector('.dropdown-group-toggle') : null;
        const submenu = dropdownContent ? dropdownContent.querySelector('.dropdown-submenu') : null;

        if (!dropbtn || !dropdownContent) {
            // اگر المنت‌ها هنوز لود نشده‌اند، کمی صبر کن
            setTimeout(initHamburgerMenu, 100);
            return;
        }

        // حذف هر گونه رویداد قبلی (برای جلوگیری از تداخل)
        dropbtn.removeEventListener('click', toggleDropdown);
        window.removeEventListener('click', closeDropdown);

        // تعریف توابع
        function toggleDropdown(e) {
            e.stopPropagation();
            dropdownContent.classList.toggle('show');
            if (!dropdownContent.classList.contains('show') && submenu) {
                submenu.classList.remove('show');
            }
        }

        function closeDropdown(e) {
            if (!e.target.closest('.user-menu')) {
                dropdownContent.classList.remove('show');
                if (submenu) submenu.classList.remove('show');
            }
        }

        function toggleSettings(e) {
            e.stopPropagation();
            if (submenu) submenu.classList.toggle('show');
        }

        // اتصال رویدادها
        dropbtn.addEventListener('click', toggleDropdown);
        window.addEventListener('click', closeDropdown);
        if (groupToggle) groupToggle.addEventListener('click', toggleSettings);
    }

    // اجرا پس از بارگذاری کامل DOM
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initHamburgerMenu);
    } else {
        initHamburgerMenu();
    }
})();
