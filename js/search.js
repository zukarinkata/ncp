// فایل اصلاح شده: nikang_parking/js/search.js

function initSearchPage() {
    const searchInput = document.getElementById('global-search-input');
    if (!searchInput || searchInput.dataset.initialized === 'true') {
        return;
    }

    searchInput.dataset.initialized = 'true';
    const tableBody = document.querySelector('#search-results-table tbody');
    const loadingMessage = document.getElementById('loading-message');
    const noResultsMessage = document.getElementById('no-results-message');

    // --- تابع تبدیل تاریخ میلادی به شمسی ---
    function convertToJalaliDisplay(gregorianDateStr) {
        if (!gregorianDateStr) return '-';

        try {
            const dateObj = new Date(gregorianDateStr.replace(' ', 'T'));
            if (isNaN(dateObj)) return gregorianDateStr;

            const options = {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                hour12: false
            };

            const formatter = new Intl.DateTimeFormat('fa-IR-u-ca-persian', options);
            return formatter.format(dateObj).replace(',', ' - ');

        } catch (error) {
            console.error("خطا در تبدیل تاریخ:", error);
            return gregorianDateStr;
        }
    }

    // --- تابع اصلی جستجو ---
    async function performSearch(term) {
        // پاک کردن جدول و نمایش لودینگ
        tableBody.innerHTML = '';
        noResultsMessage.style.display = 'none';
        
        if (!term || term.trim().length < 2) {
            return;
        }

        loadingMessage.style.display = 'block';

        try {
            // ارسال درخواست به سرور
            const params = new URLSearchParams();
            params.append('action', 'fetch_visitors'); 
            params.append('search', term); 

            // *نکته مهم*: ارسال بازه زمانی وسیع برای جلوگیری از فیلتر شدن روی "امروز"
            // فرض بر این است که سیستم بک‌اند اگر تاریخ نگیرد، فقط امروز را نشان می‌دهد.
            params.append('start_date', '2020-01-01'); // تاریخ شروع قدیمی
            params.append('end_date', '2030-12-30');   // تاریخ پایان در آینده

            const response = await fetch(`index.php?${params.toString()}`);
            if (!response.ok) throw new Error('Network response was not ok');
            
            const data = await response.json();
            
            // یکپارچه‌سازی نتایج
            let allResults = [];
            if (data.today) allResults = allResults.concat(data.today);
            if (data.previous_days) allResults = allResults.concat(data.previous_days);
            if (Array.isArray(data)) allResults = data;

            loadingMessage.style.display = 'none';

            if (allResults.length === 0) {
                noResultsMessage.style.display = 'block';
                return;
            }

            // رسم جدول
            allResults.forEach((visitor, index) => {
                const row = document.createElement('tr');
                
                // قالب‌بندی مبلغ
                const paidAmount = parseFloat(visitor.paid_amount || 0).toLocaleString('fa-IR');

                row.innerHTML = `
                    <td>${index + 1}</td>
                    <td>${escapeHTML(visitor.name || '')}</td>
                    <td>${escapeHTML(visitor.phone || '')}</td>
                    <td>${escapeHTML(visitor.car_info || '')}</td>
                    <td>${window.NCPPlateUtils?.formatIranianPlate?.(visitor.plate || '') || escapeHTML(visitor.plate || '')}</td>
                    <td>${escapeHTML(visitor.service_type || '')}</td>
                    <td>${escapeHTML(visitor.payment_method || '')}</td>
                    <td>${paidAmount} تومان</td>
                    <td>${escapeHTML(visitor.card_number || '')}</td>
                    <td style="direction: ltr; text-align: center;">${escapeHTML(convertToJalaliDisplay(visitor.entry_time))}</td>
                    <td style="direction: ltr; text-align: center;">${escapeHTML(convertToJalaliDisplay(visitor.exit_time))}</td>
                    <td>${escapeHTML(visitor.notes || '')}</td>
                `;
                tableBody.appendChild(row);
            });

        } catch (error) {
            console.error('Error fetching search results:', error);
            loadingMessage.innerHTML = 'خطا در برقراری ارتباط با سرور';
            loadingMessage.style.color = 'red';
        }
    }

    // --- مدیریت رویداد تایپ (Debounce) ---
    let debounceTimer;
    searchInput.addEventListener('input', (e) => {
        clearTimeout(debounceTimer);
        const term = e.target.value;
        
        // 500 میلی‌ثانیه صبر پس از پایان تایپ
        debounceTimer = setTimeout(() => {
            performSearch(term);
        }, 500); 
    });
}

window.initSearchPage = initSearchPage;
document.addEventListener('DOMContentLoaded', initSearchPage);
