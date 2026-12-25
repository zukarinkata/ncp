// فایل کاملاً بررسی و اصلاح شده: nikang_parking/js/script.js

function initMainPage() {
    // === 1. محافظت از اسکریپت در برابر اجرا در صفحات بدون فرم (جلوگیری از قفل شدن کل سایت) ===
    const visitorForm = document.getElementById('visitor-form');
    const visitorsTableBody = document.querySelector('#visitors-table tbody');
    const mainPageRoot = document.getElementById('main-page-root');
    
    if (!visitorForm || !visitorsTableBody || !mainPageRoot) {
        return; // خروج امن از اسکریپت در صفحاتی مثل داشبورد
    }

    if (visitorForm.dataset.initialized === 'true') {
        return;
    }
    visitorForm.dataset.initialized = 'true';

    function parseMainPageData(name, fallback) {
        try {
            return JSON.parse(mainPageRoot.dataset[name] || JSON.stringify(fallback));
        } catch (error) {
            console.error('Invalid main page data:', name, error);
            return fallback;
        }
    }

    const initialVisitorsToday = parseMainPageData('initialToday', []);
    const initialVisitorsPreviousDays = parseMainPageData('initialPrevious', []);

    // --- المان‌های DOM ---
    const serviceTypeSelect = document.getElementById('service_type');
    const cardNumberGroup = document.getElementById('card-number-group');
    const cardNumberInput = document.getElementById('card_number');
    const entryTimeInput = document.getElementById('entry_time');
    const exitTimeInput = document.getElementById('exit_time');
    const clearFormBtn = document.getElementById('clear-form-btn');
    const nameInput = document.getElementById('name');
    const phoneInput = document.getElementById('phone');
    const carInfoInput = document.getElementById('car_info'); 
    const plateInput = document.getElementById('plate'); 
    const paidAmountInput = document.getElementById('paid_amount');
    const paymentMethodSelect = document.getElementById('payment_method');
    const carwashToggle = document.getElementById('carwash_toggle');
    const searchInput = document.getElementById('search-input');
    const exportExcelBtn = document.getElementById('export-excel-btn');
    const startDateInput = document.getElementById('start-date');
    const endDateInput = document.getElementById('end-date');
    const resetFiltersBtn = document.getElementById('reset-filters-btn');

    // --- المان‌های مودال‌ها ---
    const exportModal = document.getElementById('date-range-modal');
    const closeExcelModalBtn = exportModal ? exportModal.querySelector('.close') : null;
    const cancelExportBtn = document.getElementById('cancel-export-btn');
    const confirmExportBtn = document.getElementById('confirm-export-btn');
    const modalStartDate = document.getElementById('modal-start-date');
    const modalEndDate = document.getElementById('modal-end-date');

    const historyModal = document.getElementById('history-modal');
    const closeHistoryModalBtn = historyModal ? historyModal.querySelector('.close-history') : null;
    const closeHistoryBtnSecondary = document.getElementById('close-history-modal-btn');

    // --- صفحه‌بندی ---
    const paginationInfo = document.getElementById('pagination-info');
    const paginationContainer = document.getElementById('pagination-container');
    const prevPageBtn = document.getElementById('prev-page-btn');
    const nextPageBtn = document.getElementById('next-page-btn');
    const pageSizeSelect = document.getElementById('page-size-select');
    let currentPage = 1;
    let currentPageSize = 50;

    // --- متغیر ورود دستی ---
    let userInteractedWithFields = false;

    function setUserInteraction() {
        if (nameInput.value.trim() !== '' || phoneInput.value.trim() !== '' || carInfoInput.value.trim() !== '') {
            userInteractedWithFields = true;
        }
    }

    nameInput.addEventListener('input', setUserInteraction);
    phoneInput.addEventListener('input', setUserInteraction);
    carInfoInput.addEventListener('input', setUserInteraction);

    function formatDateTimeLocal(date) {
        if (!date) return '';
        const dt = new Date(date);
        if (isNaN(dt.getTime())) return '';
        const year = dt.getFullYear();
        const month = (dt.getMonth() + 1).toString().padStart(2, '0');
        const day = dt.getDate().toString().padStart(2, '0');
        const hours = dt.getHours().toString().padStart(2, '0');
        const minutes = dt.getMinutes().toString().padStart(2, '0');
        return `${year}-${month}-${day}T${hours}:${minutes}`;
    }

    function toggleCardNumberField() {
        if (serviceTypeSelect.value === 'پارک توسط راننده') {
            cardNumberGroup.style.display = 'flex';
        } else {
            cardNumberGroup.style.display = 'none';
            cardNumberInput.value = '';
        }
    }
    serviceTypeSelect.addEventListener('change', toggleCardNumberField);
    toggleCardNumberField();

    function setEntryTimeDefault() {
        if (window.JDP) JDP.setValue(entryTimeInput, formatDateTimeLocal(new Date()));
        else entryTimeInput.value = formatDateTimeLocal(new Date());
    }
    setEntryTimeDefault();

    // دکمه «الان»: ساعت ورود را صریحاً روی زمان فعلی می‌گذارد
    const entryTimeNowBtn = document.getElementById('entry-time-now-btn');
    if (entryTimeNowBtn) {
        entryTimeNowBtn.addEventListener('click', () => {
            setEntryTimeDefault();
            if (window.JDP) JDP.setValue(exitTimeInput, JDP.getValue(exitTimeInput));
            if (typeof Notyf !== 'undefined') {
                new Notyf({duration: 2500, position: {x: 'left', y: 'bottom'}}).success('ساعت ورود روی زمان فعلی تنظیم شد');
            }
        });
    }

    // === پر شدن خودکار ساعت خروج با زمان لحظه‌ای لمس/کلیک ===
    // مقدار realtime فقط وقتی نوشته می‌شود که کاربر در همین فرم دستی تغییرش نداده باشد
    // و آن را از لیست (حالت ویرایش) نگرفته باشد؛ یعنی مقدار دستی همیشه حفظ می‌شود.
    function setExitTimeNow() {
        if (exitTimeInput.dataset.jdpManual === '1') return;
        const now = nowDateTimeLocal();
        if (window.JDP) JDP.setValue(exitTimeInput, now);
        else exitTimeInput.value = now;
    }
    exitTimeInput.addEventListener('click', setExitTimeNow, true);
    exitTimeInput.addEventListener('focus', setExitTimeNow, true);

    phoneInput.addEventListener('change', () => {
        const phoneNumber = phoneInput.value.trim();
        if (phoneNumber && (!/^\d{11}$/.test(phoneNumber))) {
            alert('شماره تماس باید دقیقاً 11 رقم و فقط شامل اعداد باشد.');
            phoneInput.focus();
        }
    });

    // بررسی پلاک
    let plateDebounce;
    plateInput.addEventListener('input', () => {
        const plateVal = plateInput.value.trim();
        if (plateVal.length < 7) {
            if (!userInteractedWithFields) {
                nameInput.value = '';
                phoneInput.value = '';
                carInfoInput.value = '';
            }
            return;
        }
        clearTimeout(plateDebounce);
        plateDebounce = setTimeout(async () => {
            const formData = new FormData();
            formData.append('action', 'check_plate_info');
            formData.append('plate_part', plateVal);
            try {
                const response = await fetch('index.php', { method: 'POST', body: addCsrfToken(formData) });
                if(response.ok) {
                    const result = await response.json();
                    if (result) {
                        const proposedName = result.name || '';
                        const proposedPhone = result.phone || '';
                        const proposedCar = result.car_info || '';
                        const confirmMsg = `سابقه‌ای برای این پلاک یافت شد.\n\nنام: ${proposedName || '-'}\nتلفن: ${proposedPhone || '-'}\nخودرو: ${proposedCar || '-'}\n\nآیا مایلید اطلاعات خودکار پر شود؟`;
                        if (confirm(confirmMsg)) {
                            nameInput.value = proposedName;
                            phoneInput.value = proposedPhone;
                            carInfoInput.value = proposedCar;
                            plateInput.value = result.plate || plateVal;
                        }
                    } else {
                        if (!userInteractedWithFields) {
                            nameInput.value = '';
                            phoneInput.value = '';
                            carInfoInput.value = '';
                        }
                    }
                }
            } catch (error) {
                console.error('خطا در بررسی پلاک:', error);
            }
        }, 300); 
    });

    // استانداردسازی پلاک هنگام خروج از فیلد (پشتیبانی از فرمت «56ب452 ایران 66»)
    if (window.NCPPlateUtils && typeof window.NCPPlateUtils.standardizePlateInput === 'function') {
        plateInput.addEventListener('blur', () => {
            window.NCPPlateUtils.standardizePlateInput(plateInput);
        });
    }

    // === 2. حل مشکل اتوماسیون POS (تطابق رشته با HTML) ===
    paidAmountInput.addEventListener('input', () => {
        const paidAmount = parseFloat(paidAmountInput.value);
        if (paidAmount > 0 && (paymentMethodSelect.value === 'پرداخت نشده' || paymentMethodSelect.value === '')) {
            paymentMethodSelect.value = 'دستگاه pos';
        } else if (!paidAmount || isNaN(paidAmount)) {
            if (paymentMethodSelect.value === 'دستگاه pos') {
                paymentMethodSelect.value = 'پرداخت نشده';
            }
        }
    });

    // آیا کاربر هیچ داده‌ای دستی وارد کرده؟ (برای جلوگیری از ثبت رکورد خالی)
    function hasAnyVisitorInput() {
        const notesInput = document.getElementById('notes');
        const fields = [
            nameInput.value,
            phoneInput.value,
            carInfoInput.value,
            plateInput.value,
            cardNumberInput ? cardNumberInput.value : '',
            notesInput ? notesInput.value : ''
        ];
        const hasText = fields.some(function (value) { return String(value || '').trim() !== ''; });
        const paid = parseFloat(paidAmountInput.value);
        return hasText || (!isNaN(paid) && paid > 0);
    }

    // مدیریت فرم
    visitorForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const visitorIdField = document.getElementById('visitor-id');

        // ثبت رکورد جدید فقط وقتی حداقل یک فیلد دستی پر شده باشد
        if (!visitorIdField.value && !hasAnyVisitorInput()) {
            const emptyMsg = 'برای ثبت مراجعه‌کننده، حداقل یکی از فیلدها (نام، شماره تماس، خودرو، پلاک، شماره کارت، مبلغ یا توضیحات) را وارد کنید.';
            if (typeof Notyf !== 'undefined') {
                new Notyf({duration: 5000, position: {x: 'left', y: 'bottom'}}).error(emptyMsg);
            } else {
                alert(emptyMsg);
            }
            nameInput.focus();
            return;
        }

        if (!visitorIdField.value) {
            // ثبت رکورد جدید: اگر کاربر ساعت ورود را دستی تغییر نداده باشد،
            // همان لحظه فشردن دکمه ثبت به‌عنوان زمان ورود ثبت می‌شود.
            const entryIsManual = entryTimeInput.dataset.jdpManual === '1';
            if (!entryIsManual) {
                setEntryTimeDefault();
            }
        }

        const phoneNumber = phoneInput.value.trim();
        if (phoneNumber && (!/^\d{11}$/.test(phoneNumber))) {
            alert('خطا: شماره تماس باید دقیقاً 11 رقم و فقط شامل اعداد باشد.');
            phoneInput.focus();
            return; 
        }

        if (serviceTypeSelect.value === 'پارک توسط راننده' && cardNumberInput.value) {
            const isCardAvailable = await checkCardAvailability(cardNumberInput.value, visitorIdField.value);
            if (!isCardAvailable) {
                alert('این شماره کارت در حال حاضر به مراجعه‌کننده دیگری اختصاص داده شده است!');
                cardNumberInput.focus();
                cardNumberInput.select();
                return;
            }
        }

        const formData = new FormData(visitorForm);
        formData.append('action', 'save_visitor');
        if (window.JDP ? !JDP.getValue(exitTimeInput) : !exitTimeInput.value) {
            formData.set('exit_time', '');
        }

        // وضعیت کارواش به صورت فیلد صریح ارسال می‌شود؛ نسخه‌های قدیمی هنوز به یادداشت نگاه می‌کنند
        const carwashOn = !!(carwashToggle && carwashToggle.checked);
        formData.set('carwash_toggle', carwashOn ? '1' : '0');

        // وقتی کلید کارواش روشن است، عبارت «کارواش» در توضیحات هم درج می‌شود
        // تا کاربر آن را در لیست ببیند و نسخه‌های قدیمی هم تشخیص دهند.
        if (carwashOn) {
            const currentNotes = String(formData.get('notes') || '');
            if (currentNotes.indexOf('کارواش انجام شد') === -1 && currentNotes.indexOf('کارواش') === -1) {
                formData.set('notes', currentNotes ? currentNotes + ' | کارواش' : 'کارواش');
            }
        }

        try {
            const response = await fetch('index.php', { method: 'POST', body: addCsrfToken(formData) });
            const contentType = response.headers.get("content-type");
            if (contentType && contentType.indexOf("application/json") !== -1) {
                const result = await response.json();
                if (result.status === 'success') {
                    if (typeof Notyf !== 'undefined') {
                        new Notyf({duration: 4000, position: {x: 'left', y: 'bottom'}}).success(result.message);
                    } else {
                        alert(result.message);
                    }
                    loadVisitors();
                    clearForm();
                } else {
                    alert(result.message);
                }
            } else {
                alert('خطا در ارتباط با سرور. پاسخ غیرمنتظره از سرور دریافت شد.');
            }
        } catch (error) {
            alert('خطا در ارتباط با سرور. لطفاً دوباره تلاش کنید.');
        }
    });

    clearFormBtn.addEventListener('click', clearForm);

    function clearForm() {
        visitorForm.reset();
        document.getElementById('visitor-id').value = '';
        setEntryTimeDefault(); 
        serviceTypeSelect.value = 'پارک توسط راننده';
        document.getElementById('payment_method').value = 'پرداخت نشده';
        if (window.JDP) JDP.setValue(exitTimeInput, '');
        else exitTimeInput.value = '';
        delete exitTimeInput.dataset.jdpManual;
        paidAmountInput.value = 0;
        cardNumberInput.value = '';
        toggleCardNumberField();
        if (carwashToggle) carwashToggle.checked = false;
        userInteractedWithFields = false;
    }

    // === کارت‌های اشغال ===
    async function loadOccupiedCards() {
        const list = document.getElementById('occupied-cards-list');
        const countEl = document.getElementById('occupied-cards-count');
        if (!list) return;
        try {
            const response = await fetch('index.php?action=fetch_occupied_cards');
            const data = await response.json();
            const cards = data.cards || [];
            if (countEl) {
                countEl.textContent = String(cards.length);
                countEl.parentElement.style.display = cards.length ? '' : 'none';
            }
            if (!cards.length) {
                list.innerHTML = '<div style="color:var(--text-muted);">همه کارت‌ها آزاد هستند.</div>';
                return;
            }
            list.innerHTML = cards.map(card => {
                const since = window.NCPVisitorRow
                    ? (typeof convertToJalaliDisplay !== 'undefined' ? convertToJalaliDisplay(card.entry_time) : card.entry_time)
                    : card.entry_time;
                return `<div style="display:flex; justify-content:space-between; gap:10px; padding:8px 10px; border:1px solid var(--border); border-radius:8px;">
                    <span><strong dir="ltr">${escapeHTML(card.card_number)}</strong></span>
                    <span>${escapeHTML(card.name || '')}</span>
                    <span>${window.NCPPlateUtils?.formatIranianPlate?.(card.plate || '') || escapeHTML(card.plate || '')}</span>
                    <span class="ltr-text text-muted">${since}</span>
                </div>`;
            }).join('');
        } catch (error) {
            console.error('Error loading occupied cards:', error);
        }
    }

    const occupiedBtn = document.getElementById('occupied-cards-btn');
    const occupiedPanel = document.getElementById('occupied-cards-panel');
    if (occupiedBtn && occupiedPanel) {
        occupiedBtn.addEventListener('click', () => {
            const isOpen = occupiedPanel.style.display !== 'none';
            occupiedPanel.style.display = isOpen ? 'none' : 'block';
            if (!isOpen) loadOccupiedCards();
        });
    }
    const occupiedClose = document.getElementById('occupied-cards-close');
    if (occupiedClose && occupiedPanel) {
        occupiedClose.addEventListener('click', () => { occupiedPanel.style.display = 'none'; });
    }
    loadOccupiedCards();

    // === Carwash Alerts System ===
    function refreshCarwashAlerts() {
        checkCarwashAlerts();
    }

    async function checkCarwashAlerts() {

        try {
            const response = await fetch('index.php?action=get_carwash_alerts');
            const contentType = response.headers.get("content-type");
            if (contentType && contentType.indexOf("application/json") !== -1) {
                const result = await response.json();
                
                // Update badge in header
                const badge = document.getElementById('carwash-alert-badge');
                const badgeCount = document.getElementById('carwash-badge-count');
                
                if (result.status === 'success' && result.data && result.data.length > 0) {
                    if (badge) {
                        badge.style.display = 'inline-flex';
                        badge.classList.add('has-alerts');
                    }
                    if (badgeCount) badgeCount.textContent = result.data.length;
                    
                    // Store alerts for modal
                    window.__carwashAlerts = result.data;
                } else {
                    if (badge) {
                        badge.style.display = 'none';
                        badge.classList.remove('has-alerts');
                    }
                    if (badgeCount) badgeCount.textContent = '0';
                    window.__carwashAlerts = [];
                }
            }
        } catch (error) {
            console.error('Error checking carwash alerts:', error);
        }
    }

    // Carwash Alert Modal Functions
    window.openCarwashAlertModal = function() {
        const modal = document.getElementById('carwash-alert-modal');
        const tbody = document.querySelector('#carwash-alert-table tbody');
        const summary = document.getElementById('carwash-alert-summary');
        
        if (!modal || !tbody) return;
        
        const alerts = window.__carwashAlerts || [];
        
        if (alerts.length > 0) {
            summary.innerHTML = `<i class="fas fa-exclamation-triangle"></i> ${alerts.length} هشدار کارواش فعال`;
            tbody.innerHTML = '';
            
            alerts.forEach((alert, index) => {
                const row = document.createElement('tr');
                const confirmId = alert.id;
                
                const levelConfig = {
                    1: { class: 'level-green', text: 'هشدار' },
                    2: { class: 'level-yellow', text: 'تأخیر' },
                    3: { class: 'level-orange', text: 'بررسی نهایی' },
                    4: { class: 'level-red', text: 'اقدام فوری' }
                };
                const cfg = levelConfig[alert.level] || levelConfig[1];
                
                // Calculate minutes elapsed
                let minutesElapsed = alert.minutes || 0;
                let durationText = '';
                if (minutesElapsed >= 60) {
                    const hours = Math.floor(minutesElapsed / 60);
                    const mins = minutesElapsed % 60;
                    durationText = `${hours} ساعت ${mins} دقیقه`;
                } else {
                    durationText = `${minutesElapsed} دقیقه`;
                }
                
                row.innerHTML = `
                    <td>${index + 1}</td>
                    <td>${escapeHTML(alert.name || '-')}</td>
                    <td>${alert.plate
                        ? (window.NCPVisitorRow?.formatPlate
                            ? window.NCPVisitorRow.formatPlate(alert.plate)
                            : escapeHTML(alert.plate))
                        : 'بدون پلاک'}</td>
                    <td>${escapeHTML(alert.car_info || '-')}</td>
                    <td dir="ltr">${escapeHTML(alert.entry_time || '-')}</td>
                    <td>${durationText}</td>
                    <td><span class="alert-level ${cfg.class}">${cfg.text}</span></td>
                    <td class="action-buttons">
                        <button class="btn btn-postpone" onclick="postponeCarwashFromModal(${confirmId}); closeCarwashAlertModal();" title="تعویق ۳۰ دقیقه"><i class="fas fa-clock"></i></button>
                        <button class="btn btn-cancel-carwash" onclick="markCarwashCancelFromModal(${confirmId}); closeCarwashAlertModal();" title="لغو کارواش"><i class="fas fa-times"></i></button>
                        <button class="btn btn-dismiss-alert" onclick="dismissCarwashAlertFromModal(${confirmId}); closeCarwashAlertModal();" title="لغو اعلان"><i class="fas fa-bell-slash"></i></button>
                    </td>
                `;
                tbody.appendChild(row);
            });
        } else {
            summary.innerHTML = `<i class="fas fa-check-circle"></i> هیچ هشدار کارواش فعالی وجود ندارد`;
            tbody.innerHTML = '<tr><td colspan="8" style="text-align: center; padding: 20px;">هشدار فعالی وجود ندارد</td></tr>';
        }
        
        modal.style.display = 'block';
    };

    window.closeCarwashAlertModal = function() {
        const modal = document.getElementById('carwash-alert-modal');
        if (modal) modal.style.display = 'none';
    };

    // Wrapper functions for modal buttons
    window.postponeCarwashFromModal = async function(id) {
        try {
            const formData = new FormData();
            formData.append('action', 'postpone_carwash');
            formData.append('id', id);
            const response = await fetch('index.php', { method: 'POST', body: addCsrfToken(formData) });
            const result = await response.json();
            if (result.status === 'success') {
                if (typeof Notyf !== 'undefined') {
                    new Notyf({duration: 4000, position: {x: 'left', y: 'bottom'}}).success(result.message);
                }
                refreshCarwashAlerts();
            }
        } catch (error) {
            console.error('Error postponing carwash:', error);
        }
    };

    window.markCarwashCancelFromModal = async function(id) {
        if (!confirm('آیا از لغو کارواش مطمئن هستید؟')) return;
        try {
            const formData = new FormData();
            formData.append('action', 'cancel_carwash');
            formData.append('id', id);
            const response = await fetch('index.php', { method: 'POST', body: addCsrfToken(formData) });
            const result = await response.json();
            if (result.status === 'success') {
                if (typeof Notyf !== 'undefined') {
                    new Notyf({duration: 4000, position: {x: 'left', y: 'bottom'}}).success(result.message);
                }
                refreshCarwashAlerts();
            }
        } catch (error) {
            console.error('Error cancelling carwash:', error);
        }
    };

    window.dismissCarwashAlertFromModal = async function(id) {
        if (!confirm('آیا می‌خواهید اعلان‌های کارواش برای این پلاک غیرفعال شود؟')) return;
        try {
            const formData = new FormData();
            formData.append('action', 'dismiss_carwash_alert');
            formData.append('id', id);
            const response = await fetch('index.php', { method: 'POST', body: addCsrfToken(formData) });
            const result = await response.json();
            if (result.status === 'success') {
                if (typeof Notyf !== 'undefined') {
                    new Notyf({duration: 4000, position: {x: 'left', y: 'bottom'}}).success(result.message);
                }
                refreshCarwashAlerts();
            }
        } catch (error) {
            console.error('Error dismissing carwash alert:', error);
        }
    };

    // Postpone carwash alert for 30 minutes
    window.postponeCarwash = async function(id) {
        try {
            const formData = new FormData();
            formData.append('action', 'postpone_carwash');
            formData.append('id', id);
            const response = await fetch('index.php', { method: 'POST', body: addCsrfToken(formData) });
            const result = await response.json();
            if (result.status === 'success') {
                if (typeof Notyf !== 'undefined') {
                    new Notyf({duration: 4000, position: {x: 'left', y: 'bottom'}}).success(result.message);
                }
                refreshCarwashAlerts();
            }
        } catch (error) {
            console.error('Error postponing carwash:', error);
        }
    };

    // Cancel carwash
    window.markCarwashCancel = async function(id) {
        if (!confirm('آیا از لغو کارواش مطمئن هستید؟')) return;
        try {
            const formData = new FormData();
            formData.append('action', 'cancel_carwash');
            formData.append('id', id);
            const response = await fetch('index.php', { method: 'POST', body: addCsrfToken(formData) });
            const result = await response.json();
            if (result.status === 'success') {
                if (typeof Notyf !== 'undefined') {
                    new Notyf({duration: 4000, position: {x: 'left', y: 'bottom'}}).success(result.message);
                }
                refreshCarwashAlerts();
            }
        } catch (error) {
            console.error('Error cancelling carwash:', error);
        }
    };

    // Dismiss carwash alerts for this visitor
    window.dismissCarwashAlert = async function(id) {
        if (!confirm('آیا می‌خواهید اعلان‌های کارواش برای این پلاک غیرفعال شود؟')) return;
        try {
            const formData = new FormData();
            formData.append('action', 'dismiss_carwash_alert');
            formData.append('id', id);
            const response = await fetch('index.php', { method: 'POST', body: addCsrfToken(formData) });
            const result = await response.json();
            if (result.status === 'success') {
                if (typeof Notyf !== 'undefined') {
                    new Notyf({duration: 4000, position: {x: 'left', y: 'bottom'}}).success(result.message);
                }
                refreshCarwashAlerts();
            }
        } catch (error) {
            console.error('Error dismissing carwash alert:', error);
        }
    };

    if (!window.__ncpCarwashPolling) {
        window.__ncpCarwashPolling = true;
        let pollInterval = 30000;
        let consecutiveEmpty = 0;
        const maxPollInterval = 300000;

        function scheduleNextPoll() {
            setTimeout(() => {
                if (!document.hidden) {
                    checkCarwashAlerts().then(() => {
                        const badge = document.getElementById('carwash-alert-badge');
                        const hasAlerts = badge && badge.style.display !== 'none';
                        
                        if (hasAlerts) {
                            pollInterval = 30000;
                            consecutiveEmpty = 0;
                        } else {
                            consecutiveEmpty++;
                            pollInterval = Math.min(pollInterval * 1.5, maxPollInterval);
                        }
                        scheduleNextPoll();
                    });
                } else {
                    setTimeout(scheduleNextPoll, 60000);
                }
            }, pollInterval);
        }

        checkCarwashAlerts();
        scheduleNextPoll();

        // نشانگر هشدار کارواش هر ۳۰ ثانیه تازه می‌شود تا اعلان بدون رفرش صفحه ظاهر شود
        if (!window.__carwashAlertTimer) {
            window.__carwashAlertTimer = setInterval(checkCarwashAlerts, 30000);
        }
    }

    document.addEventListener('click', (e) => {
        const modal = document.getElementById('carwash-alert-modal');
        if (modal && e.target === modal) {
            modal.style.display = 'none';
        }
    });

    // سازندهٔ ردیف مشترک در js/visitor-row.js نگهداری می‌شود
    const buildVisitorRow = (visitor, notebookNumber) => window.NCPVisitorRow.buildVisitorRow(visitor, notebookNumber);
    const formatNotes = (notes) => window.NCPVisitorRow.formatNotes(notes);

    async function loadVisitors() {
        try {
            const params = new URLSearchParams();

            const sTypeEl = document.querySelector('input[name="filter_service_type"]:checked');
            const statEl = document.querySelector('input[name="filter_status"]:checked');
            const payEl = document.querySelector('input[name="filter_payment_method"]:checked');

            if (sTypeEl) params.append('service_type', sTypeEl.value);
            if (statEl) params.append('status', statEl.value);
            if (payEl) params.append('payment_method', payEl.value);

            const cardNumEl = document.getElementById('filter-card-number');
            const cardNumFilter = cardNumEl ? cardNumEl.value : '';
            const searchVal = searchInput ? searchInput.value : '';
            const startDate = startDateInput ? (window.JDP ? JDP.getValue(startDateInput) : startDateInput.value) : '';
            const endDate = endDateInput ? (window.JDP ? JDP.getValue(endDateInput) : endDateInput.value) : '';

            if (cardNumFilter) params.append('card_number', cardNumFilter);
            if (searchVal) params.append('search', searchVal);
            if (startDate) params.append('start_date', startDate);
            if (endDate) params.append('end_date', endDate);

            params.append('page', currentPage);
            params.append('per_page', currentPageSize);
            params.append('action', 'fetch_visitors');

            const response = await fetch(`index.php?${params.toString()}`);
            const data = await response.json();

            const todayVisitors = data.today || [];
            const previousDayVisitors = data.previous_days || [];
            let html = '';
            const headerStyle = 'text-align:center;background-color:var(--light-table-header-bg);font-weight:bold;padding:10px;border-bottom:2px solid var(--light-border);';

            if (todayVisitors.length > 0) {
                html += `<tr><td colspan="13" style="${headerStyle}">مراجعین امروز</td></tr>`;
                todayVisitors.forEach(v => { html += buildVisitorRow(v, v.daily_index); });
            }

            if (previousDayVisitors.length > 0 && (!startDate && !endDate) && (statEl && statEl.value !== 'exited')) {
                html += `<tr><td colspan="13" style="${headerStyle}">مراجعین از روزهای گذشته (خروج نکرده)</td></tr>`;
                previousDayVisitors.forEach(v => { html += buildVisitorRow(v, v.daily_index); });
            }

            if (!html) {
                html = '<tr><td colspan="13" style="text-align:center;padding:15px;">موردی یافت نشد.</td></tr>';
            }

            visitorsTableBody.innerHTML = html;
            window.NCPVisitorRow?.startLiveTimers?.();
            updatePagination(data.pagination || {});
        } catch (error) {
            visitorsTableBody.innerHTML = '<tr><td colspan="13" style="text-align:center;color:red;padding:15px;">خطا در بارگذاری اطلاعات.</td></tr>';
        }
    }

    function updatePagination(pagination) {
        if (!paginationContainer) return;
        const { page = 1, per_page = 50, total = 0, total_pages = 1 } = pagination;
        currentPage = page;
        currentPageSize = per_page;

        if (total_pages <= 1) {
            paginationContainer.style.display = 'none';
            return;
        }

        paginationContainer.style.display = 'flex';
        if (paginationInfo) {
            const start = (page - 1) * per_page + 1;
            const end = Math.min(page * per_page, total);
            paginationInfo.textContent = `نمایش ${start} تا ${end} از ${total} رکورد`;
        }
        if (prevPageBtn) prevPageBtn.disabled = page <= 1;
        if (nextPageBtn) nextPageBtn.disabled = page >= total_pages;
        if (pageSizeSelect) pageSizeSelect.value = per_page;
    }

    function appendVisitorRow(visitor, notebookNumber) {
        visitorsTableBody.appendChild(window.NCPVisitorRow.createVisitorRow(visitor, notebookNumber));
    }

    // بارگذاری اطلاعات یک مراجعه‌کننده در فرم (برای ویرایش یا انتخاب تاریخ/ساعت خروج)
    async function loadVisitorIntoForm(visitorId) {
        const response = await fetch(`index.php?action=fetch_visitor_by_id&id=${visitorId}`);
        const visitor = await response.json();
        if (visitor) {
            document.getElementById('visitor-id').value = visitor.id;
            document.getElementById('name').value = visitor.name;
            document.getElementById('phone').value = visitor.phone || '';
            document.getElementById('car_info').value = visitor.car_info || '';
            document.getElementById('plate').value = visitor.plate || '';
            serviceTypeSelect.value = visitor.service_type;
            document.getElementById('payment_method').value = visitor.payment_method;
            paidAmountInput.value = visitor.paid_amount || 0;
            cardNumberInput.value = visitor.card_number || '';
            if (window.JDP) {
                JDP.setValue(entryTimeInput, formatDateTimeLocal(visitor.entry_time));
                JDP.setValue(exitTimeInput, visitor.exit_time ? formatDateTimeLocal(visitor.exit_time) : '');
            } else {
                entryTimeInput.value = formatDateTimeLocal(visitor.entry_time);
                exitTimeInput.value = visitor.exit_time ? formatDateTimeLocal(visitor.exit_time) : '';
            }
            // خروج ثبت‌شده نباید با لمس فیلد بازنویسی شود
            if (visitor.exit_time) exitTimeInput.dataset.jdpManual = '1';
            else delete exitTimeInput.dataset.jdpManual;
            document.getElementById('notes').value = visitor.notes || '';

            toggleCardNumberField();
            userInteractedWithFields = true;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        return visitor;
    }

    visitorsTableBody.addEventListener('click', async (e) => {
        const target = e.target.closest('button');
        if (!target) return;

        const visitorId = target.dataset.id;

        if (target.classList.contains('btn-edit')) {
            try {
                await loadVisitorIntoForm(visitorId);
            } catch (error) {
                alert('خطا در بارگذاری اطلاعات برای ویرایش.');
            }

        } else if (target.classList.contains('btn-exit')) {
            if (target.disabled) return;
            try {
                const visitor = await fetch(`index.php?action=fetch_visitor_by_id&id=${visitorId}`).then(r => r.json());
                const todayString = new Date().toISOString().split('T')[0];
                const isOldVisitor = visitor && visitor.entry_date && visitor.entry_date < todayString && !visitor.exit_time;
                if (isOldVisitor) {
                    // مراجعه‌کننده روزهای گذشته: ثبت خروج با تاریخ و ساعت دلخواه از طریق فرم
                    await loadVisitorIntoForm(visitorId);
                    if (window.JDP) JDP.setValue(exitTimeInput, formatDateTimeLocal(visitor.entry_time));
                    else exitTimeInput.value = formatDateTimeLocal(visitor.entry_time);
                    const notifyMsg = 'این مراجعه‌کننده مربوط به روزهای گذشته است. تاریخ و ساعت خروج را در فرم انتخاب کرده و سپس دکمه «بروزرسانی» را بزنید.';
                    if (typeof Notyf !== 'undefined') new Notyf({duration: 8000, position: {x: 'left', y: 'bottom'}}).open({message: notifyMsg});
                    else alert(notifyMsg);
                    exitTimeInput.focus(); // باز شدن خودکار تقویم شمسی روی فیلد ساعت خروج
                    return;
                }
            } catch (error) {
                // در صورت خطا، جریان عادی (ثبت خروج با زمان حال) ادامه می‌یابد
            }
            if (confirm('آیا از ثبت خروج برای این مراجعه کننده مطمئن هستید؟')) {
                try {
                    const formData = new FormData();
                    formData.append('action', 'register_exit');
                    formData.append('id', visitorId);

                    const response = await fetch('index.php', { method: 'POST', body: addCsrfToken(formData) });
                    const result = await response.json();

                    if (result.status === 'success') {
                        if (typeof Notyf !== 'undefined') new Notyf({duration: 4000, position: {x: 'left', y: 'bottom'}}).success('خروج با موفقیت ثبت شد.');
                        else alert('خروج ثبت شد.');
                        loadVisitors();
                        refreshCarwashAlerts();
                    } else {
                        alert(result.message);
                    }
                } catch (error) {
                    alert('خطا در ثبت خروج.');
                }
            }
        } else if (target.classList.contains('btn-cancel-exit')) {
            if (confirm('آیا از لغو خروج برای این مراجعه کننده مطمئن هستید؟')) {
                try {
                    const formData = new FormData();
                    formData.append('action', 'cancel_exit');
                    formData.append('id', visitorId);

                    const response = await fetch('index.php', { method: 'POST', body: addCsrfToken(formData) });
                    const result = await response.json();

                    if (result.status === 'success') {
                        if (typeof Notyf !== 'undefined') new Notyf({duration: 4000, position: {x: 'left', y: 'bottom'}}).success('خروج لغو شد.');
                        else alert('خروج لغو شد.');
                        loadVisitors();
                        refreshCarwashAlerts();
                    } else {
                        alert(result.message);
                    }
                } catch (error) {
                    alert('خطا در لغو خروج.');
                }
            }
        } else if (target.classList.contains('btn-delete')) {
            if (confirm('آیا از حذف این مراجعه‌کننده مطمئن هستید؟ این عمل غیرقابل بازگشت است.')) {
                try {
                    const formData = new FormData();
                    formData.append('action', 'delete_visitor');
                    formData.append('id', visitorId);

                    const response = await fetch('index.php', { method: 'POST', body: addCsrfToken(formData) });
                    const result = await response.json();

                    if (result.status === 'success') {
                        if (typeof Notyf !== 'undefined') new Notyf({duration: 4000, position: {x: 'left', y: 'bottom'}}).success('حذف با موفقیت انجام شد.');
                        loadVisitors();
                    } else {
                        alert(result.message);
                    }
                } catch (error) {
                    alert('خطا در حذف مراجعه‌کننده.');
                }
            }
        } else if (target.classList.contains('btn-history')) {
            // === 3. پیاده‌سازی کامل مودال تاریخچه پلاک ===
            const plate = target.dataset.plate;
            if (!plate || plate.trim() === '') {
                alert('پلاکی برای این رکورد ثبت نشده است.');
                return;
            }
            const historySummary = document.getElementById('history-summary');
            const historyTbody = document.querySelector('#history-table tbody');
            if (historyModal && historyTbody) {
                historySummary.innerHTML = `در حال دریافت سوابق پلاک <span dir="ltr">${escapeHTML(plate)}</span>...`;
                historyTbody.innerHTML = '';
                historyModal.style.display = 'block';

                try {
                    const response = await fetch(`index.php?action=get_plate_history&plate=${encodeURIComponent(plate)}`);
                    const result = await response.json();
                    
                    if (result.status === 'success') {
                        historySummary.innerHTML = `سوابق یافت شده برای پلاک: <span dir="ltr" style="color: blue;">${escapeHTML(plate)}</span> (${result.data.length} رکورد)`;
                        if (result.data.length > 0) {
                            result.data.forEach((h, index) => {
                                const row = document.createElement('tr');
                                const entryJalali = typeof convertToJalaliDisplay !== 'undefined' ? convertToJalaliDisplay(h.entry_time) : h.entry_time;
                                const exitJalali = h.exit_time ? (typeof convertToJalaliDisplay !== 'undefined' ? convertToJalaliDisplay(h.exit_time) : h.exit_time) : 'خروج نکرده';
                                const amount = parseFloat(h.paid_amount || 0).toLocaleString('fa-IR');
                                
                                row.innerHTML = `
                                    <td>${index + 1}</td>
                                    <td>${escapeHTML(h.name || '-')}</td>
                                    <td dir="ltr">${escapeHTML(entryJalali)}</td>
                                    <td dir="ltr">${escapeHTML(exitJalali)}</td>
                                    <td>${escapeHTML(h.service_type || '-')}</td>
                                    <td>${amount}</td>
                                    <td>${escapeHTML(h.notes || '-')}</td>
                                `;
                                historyTbody.appendChild(row);
                            });
                        } else {
                            historyTbody.innerHTML = `<tr><td colspan="7">سابقه‌ای یافت نشد.</td></tr>`;
                        }
                    } else {
                        historySummary.innerHTML = `<span style="color:red;">خطا: ${result.message}</span>`;
                    }
                } catch (e) {
                    historySummary.innerHTML = `<span style="color:red;">خطا در ارتباط با سرور!</span>`;
                }
            }
        }
    });

    async function checkCardAvailability(cardNumber, currentVisitorId = '') {
        try {
            const response = await fetch(`index.php?action=check_card_availability&card_number=${cardNumber}&current_id=${currentVisitorId}`);
            const result = await response.json();
            return result.available;
        } catch (error) {
            return false;
        }
    }

    cardNumberInput.addEventListener('change', async () => {
        if (serviceTypeSelect.value === 'پارک توسط راننده' && cardNumberInput.value.trim()) {
            const isAvailable = await checkCardAvailability(cardNumberInput.value, document.getElementById('visitor-id').value);
            if (!isAvailable) {
                alert('این شماره کارت در حال حاضر به مراجعه‌کننده دیگری اختصاص داده شده است!');
                cardNumberInput.focus();
                cardNumberInput.select();
            }
        }
    });

    let filterSearchTimeout;
    function applyFiltersAndSearch() {
        clearTimeout(filterSearchTimeout);
        filterSearchTimeout = setTimeout(() => {
            currentPage = 1;
            loadVisitors();
        }, 300);
    }

    document.querySelectorAll('input[name="filter_service_type"], input[name="filter_status"], input[name="filter_payment_method"]').forEach(radio => {
        radio.addEventListener('change', applyFiltersAndSearch);
    });

    const cardNumberFilterEl = document.getElementById('filter-card-number');
    if (cardNumberFilterEl) cardNumberFilterEl.addEventListener('input', applyFiltersAndSearch);
    searchInput.addEventListener('input', applyFiltersAndSearch);
    startDateInput.addEventListener('change', applyFiltersAndSearch);
    endDateInput.addEventListener('change', applyFiltersAndSearch);

    // === صفحه‌بندی (Pagination) ===
    if (prevPageBtn) {
        prevPageBtn.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage--;
                loadVisitors();
            }
        });
    }
    if (nextPageBtn) {
        nextPageBtn.addEventListener('click', () => {
            currentPage++;
            loadVisitors();
        });
    }
    if (pageSizeSelect) {
        pageSizeSelect.addEventListener('change', () => {
            currentPageSize = parseInt(pageSizeSelect.value, 10);
            currentPage = 1;
            loadVisitors();
        });
    }

    // === 4. حل مشکل منوهای دراپ‌دان (Dropdown Filters) ===
    document.querySelectorAll('.dropdown-filter .dropdown-toggle').forEach(toggle => {
        toggle.addEventListener('click', function(event) {
            event.stopPropagation();
            document.querySelectorAll('.dropdown-filter.active').forEach(openFilter => {
                if (openFilter !== this.closest('.dropdown-filter')) {
                    openFilter.classList.remove('active');
                }
            });
            this.closest('.dropdown-filter').classList.toggle('active');
        });
    });

    document.addEventListener('click', (e) => {
        document.querySelectorAll('.dropdown-filter.active').forEach(filter => {
            if (!filter.contains(e.target)) {
                filter.classList.remove('active');
            }
        });
    });

    // === 5. حل قطعی دانلود اکسل (سازگاری کامل با XLSX) ===
    exportExcelBtn.addEventListener('click', () => {
        const today = new Date();
        const sevenDaysAgo = new Date();
        sevenDaysAgo.setDate(today.getDate() - 7);
        if (window.JDP) {
            JDP.setValue(modalStartDate, sevenDaysAgo.toISOString().split('T')[0]);
            JDP.setValue(modalEndDate, today.toISOString().split('T')[0]);
        } else {
            modalStartDate.value = sevenDaysAgo.toISOString().split('T')[0];
            modalEndDate.value = today.toISOString().split('T')[0];
        }
        exportModal.style.display = 'block';
    });

    if (closeExcelModalBtn) {
        closeExcelModalBtn.addEventListener('click', () => { exportModal.style.display = 'none'; });
    }
    cancelExportBtn.addEventListener('click', () => { exportModal.style.display = 'none'; });
    
    if (closeHistoryModalBtn) {
        closeHistoryModalBtn.addEventListener('click', () => { historyModal.style.display = 'none'; });
    }
    if (closeHistoryBtnSecondary) {
        closeHistoryBtnSecondary.addEventListener('click', () => { historyModal.style.display = 'none'; });
    }

    // Carwash Alert Modal event listeners
    const carwashAlertModal = document.getElementById('carwash-alert-modal');
    const closeCarwashAlertBtn = carwashAlertModal ? carwashAlertModal.querySelector('.close-carwash-alert') : null;
    const closeCarwashAlertBtnSecondary = document.getElementById('close-carwash-alert-modal-btn');

    if (closeCarwashAlertBtn) {
        closeCarwashAlertBtn.addEventListener('click', () => { carwashAlertModal.style.display = 'none'; });
    }
    if (closeCarwashAlertBtnSecondary) {
        closeCarwashAlertBtnSecondary.addEventListener('click', () => { carwashAlertModal.style.display = 'none'; });
    }

    window.addEventListener('click', (event) => {
        if (event.target === exportModal) exportModal.style.display = 'none';
        if (event.target === historyModal) historyModal.style.display = 'none';
        if (event.target === carwashAlertModal) carwashAlertModal.style.display = 'none';
    });

    confirmExportBtn.addEventListener('click', async () => {
        const startDate = window.JDP ? JDP.getValue(modalStartDate) : modalStartDate.value;
        const endDate = window.JDP ? JDP.getValue(modalEndDate) : modalEndDate.value;
        
        if (!startDate || !endDate) {
            alert('لطفاً هر دو تاریخ را انتخاب کنید.');
            return;
        }
        if (new Date(startDate) > new Date(endDate)) {
            alert('تاریخ شروع باید قبل از تاریخ پایان باشد.');
            return;
        }
        
        try {
            const formData = new FormData();
            formData.append('action', 'export_excel');
            formData.append('start_date', startDate);
            formData.append('end_date', endDate);

            // همان فیلترهای فعال صفحه، تا خروجی با جدول یکی باشد
            const activeService = document.querySelector('input[name="filter_service_type"]:checked');
            const activeStatus = document.querySelector('input[name="filter_status"]:checked');
            const activePayment = document.querySelector('input[name="filter_payment_method"]:checked');
            if (activeService && activeService.value) formData.append('service_type', activeService.value);
            if (activeStatus && activeStatus.value) formData.append('status', activeStatus.value);
            if (activePayment && activePayment.value) formData.append('payment_method', activePayment.value);
            if (searchInput && searchInput.value.trim()) formData.append('search', searchInput.value.trim());
            const exportCardFilter = document.getElementById('filter-card-number');
            if (exportCardFilter && exportCardFilter.value.trim()) formData.append('card_number', exportCardFilter.value.trim());

            const response = await fetch('index.php', { method: 'POST', body: addCsrfToken(formData) });
            const contentType = response.headers.get("content-type");
            
            // در بک‌اند از SimpleXLSXGen استفاده شده که فایل .xlsx خروجی می‌دهد.
            if (contentType && (contentType.includes("application/vnd.openxmlformats-officedocument.spreadsheetml.sheet") || contentType.includes("application/octet-stream"))) {
                const blob = await response.blob();
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.style.display = 'none';
                a.href = url;
                a.download = `report_visitors_${startDate}_to_${endDate}.xlsx`;
                document.body.appendChild(a);
                a.click();
                window.URL.revokeObjectURL(url);
                if (typeof Notyf !== 'undefined') new Notyf({duration: 4000, position: {x: 'left', y: 'bottom'}}).success("فایل اکسل با موفقیت دانلود شد.");
                else alert("فایل دانلود شد.");
                exportModal.style.display = 'none';
            } else if (contentType && contentType.includes("application/json")) {
                const result = await response.json();
                alert("خطا در تولید فایل اکسل: " + result.message);
            } else {
                alert("خطا در تولید فایل اکسل. پاسخ سرور نامشخص است (احتمالاً فرمت خروجی صحیح نیست).");
            }
        } catch (error) {
            alert("خطا در دانلود فایل اکسل.");
        }
    });

    // === 6. اضافه کردن افکت ژله‌ای درخواستی (Jello) برای دکمه‌های فرم ===
    document.querySelectorAll('.Btn').forEach(button => {
        button.addEventListener('click', function() {
            this.classList.remove('animate-jello');
            void this.offsetWidth; 
            this.classList.add('animate-jello');
        });
        button.addEventListener('animationend', function() {
            this.classList.remove('animate-jello');
        });
    });

    function renderInitialVisitors() {
        let html = '';
        const headerStyle = 'text-align:center;background-color:var(--light-table-header-bg);font-weight:bold;padding:10px;border-bottom:2px solid var(--light-border);';
        if (typeof initialVisitorsToday !== 'undefined' && initialVisitorsToday.length > 0) {
            html += `<tr><td colspan="13" style="${headerStyle}">مراجعین امروز</td></tr>`;
            initialVisitorsToday.forEach(v => { html += buildVisitorRow(v, v.daily_index); });
        }
        if (typeof initialVisitorsPreviousDays !== 'undefined' && initialVisitorsPreviousDays.length > 0) {
            html += `<tr><td colspan="13" style="${headerStyle}">مراجعین از روزهای گذشته (خروج نکرده)</td></tr>`;
            initialVisitorsPreviousDays.forEach(v => { html += buildVisitorRow(v, v.daily_index); });
        }
        if (!html) {
            html = '<tr><td colspan="13" style="text-align:center;padding:15px;">موردی یافت نشد.</td></tr>';
        }
        visitorsTableBody.innerHTML = html;
        window.NCPVisitorRow?.startLiveTimers?.();
    }
    function resetFiltersState() {
        document.querySelectorAll('input[name="filter_service_type"]').forEach(radio => {
            if (radio.id === 'filter-service-all') radio.checked = true;
        });
        document.querySelectorAll('input[name="filter_status"]').forEach(radio => {
            if (radio.id === 'filter-status-all') radio.checked = true;
        });
        document.querySelectorAll('input[name="filter_payment_method"]').forEach(radio => {
            if (radio.id === 'filter-payment-all') radio.checked = true;
        });

        const cardNumEl = document.getElementById('filter-card-number');
        if (cardNumEl) cardNumEl.value = '';
        if (searchInput) searchInput.value = '';
        if (window.JDP) { JDP.setValue(startDateInput, ''); JDP.setValue(endDateInput, ''); }
        else { startDateInput.value = ''; endDateInput.value = ''; }
    }

    resetFiltersState();
    loadVisitors();

    resetFiltersBtn.addEventListener('click', () => {
        resetFiltersState();
        applyFiltersAndSearch();
    });
}

window.initMainPage = initMainPage;
document.addEventListener('DOMContentLoaded', initMainPage);
