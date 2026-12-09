// فایل: nikang_parking/js/utils.js

// تابع برای جلوگیری از حملات XSS
function escapeHTML(str) {
    if (str === null || str === undefined) return '';
    return String(str).replace(/[&<>'"]/g, function(tag) {
        const chars = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            "'": '&#39;',
            '"': '&quot;'
        };
        return chars[tag] || tag;
    });
}

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.content : (window.NCP_CSRF_TOKEN || '');
}

function addCsrfToken(formData) {
    if (formData instanceof FormData && !formData.has('csrf_token')) {
        formData.append('csrf_token', getCsrfToken());
    }
    return formData;
}

// تابع بروزرسانی ساعت و تاریخ در هدر (همیشه به وقت تهران)
function updateDateTimeDisplay() {
    const now = new Date();
    const optionsTime = { timeZone: 'Asia/Tehran', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
    const timeElement = document.getElementById('current-time');
    if (timeElement) {
        timeElement.textContent = ` ${now.toLocaleTimeString('fa-IR', optionsTime)}`;
    }

    const optionsDate = { timeZone: 'Asia/Tehran', month: 'long', day: 'numeric' };
    const dateElement = document.getElementById('current-date-jalali');
    if (dateElement) {
        dateElement.textContent = ` ${now.toLocaleDateString('fa-IR', optionsDate)}`;
    }
}

// تابع کمکی برای نمایش تاریخ جلالی (با کش برای کاهش مصرف CPU)
let _jalaliFormatter = null;
function convertToJalaliDisplay(gregorianDateTime) {
    if (!gregorianDateTime || gregorianDateTime === '0000-00-00 00:00:00') return '';
    try {
        if (!_jalaliFormatter) {
            _jalaliFormatter = new Intl.DateTimeFormat('fa-IR', {
                year: 'numeric', month: '2-digit', day: '2-digit',
                hour: '2-digit', minute: '2-digit'
            });
        }
        return _jalaliFormatter.format(new Date(gregorianDateTime));
    } catch (e) {
        return gregorianDateTime;
    }
}

// تاریخ و ساعت همین لحظه با فرمت input[type=datetime-local]
function nowDateTimeLocal() {
    const d = new Date();
    const pad = n => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

// --- مدیریت دکمه‌های اسکرول (هماهنگ با استایل CSS شما) ---
function setupScrollButtons() {
    // بررسی برای جلوگیری از ایجاد مجدد
    if (document.getElementById('scroll-buttons-container')) return;

    const container = document.createElement('div');
    container.id = 'scroll-buttons-container';
    
    const btnUp = document.createElement('button');
    btnUp.className = 'scroll-btn';
    btnUp.id = 'scroll-up-btn';
    btnUp.innerHTML = '<i class="fas fa-arrow-up"></i>';
    
    const btnDown = document.createElement('button');
    btnDown.className = 'scroll-btn';
    btnDown.id = 'scroll-down-btn';
    btnDown.innerHTML = '<i class="fas fa-arrow-down"></i>';

    container.appendChild(btnUp);
    container.appendChild(btnDown);
    document.body.appendChild(container);

    // عملکرد دکمه‌ها
    btnUp.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    btnDown.addEventListener('click', () => window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' }));

    // تابع کنترل نمایش/مخفی شدن
    function handleScroll() {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        const windowHeight = window.innerHeight;
        const bodyHeight = document.body.scrollHeight;

        // نمایش دکمه بالا فقط وقتی کمی اسکرول شده باشد
        btnUp.style.visibility = (scrollTop > 200) ? 'visible' : 'hidden';
        btnUp.style.opacity = (scrollTop > 200) ? '1' : '0';

        // نمایش دکمه پایین فقط وقتی به انتهای صفحه نرسیده باشیم
        const isAtBottom = (scrollTop + windowHeight >= bodyHeight - 100);
        btnDown.style.visibility = isAtBottom ? 'hidden' : 'visible';
        btnDown.style.opacity = isAtBottom ? '0' : '1';
    }

    window.addEventListener('scroll', handleScroll);
    handleScroll(); // اجرای اولیه
}

function initSharedUi() {
    updateDateTimeDisplay();
    if (!window.__ncpDateTimeInterval) {
        window.__ncpDateTimeInterval = setInterval(updateDateTimeDisplay, 1000);
    }
    setupScrollButtons();
}

window.initSharedUi = initSharedUi;
document.addEventListener('DOMContentLoaded', initSharedUi);
