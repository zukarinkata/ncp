document.addEventListener('DOMContentLoaded', () => {
    const visitorForm = document.getElementById('visitor-form');
    if (!visitorForm) return;

    const notyf = typeof Notyf !== 'undefined' ? new Notyf({duration: 4000, position: {x: 'left', y: 'bottom'}}) : null;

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
        const now = formatDateTimeLocal(new Date());
        if (window.JDP) JDP.setValue(entryTimeInput, now);
        else entryTimeInput.value = now;
    }
    setEntryTimeDefault();

    phoneInput.addEventListener('change', () => {
        const phoneNumber = phoneInput.value.trim();
        if (phoneNumber && (!/^\d{11}$/.test(phoneNumber))) {
            alert('شماره تماس باید دقیقاً 11 رقم و فقط شامل اعداد باشد.');
            phoneInput.focus();
        }
    });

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
                const response = await fetch('api.php', { method: 'POST', body: formData });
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

    // استانداردسازی پلاک هنگام خروج از فیلد
    if (window.NCPPlateUtils && typeof window.NCPPlateUtils.standardizePlateInput === 'function') {
        plateInput.addEventListener('blur', () => {
            window.NCPPlateUtils.standardizePlateInput(plateInput);
        });
    }

    paidAmountInput.addEventListener('input', () => {
        const paidAmount = parseFloat(paidAmountInput.value);
        if (paidAmount > 0 && (paymentMethodSelect.value === ' پرداخت نشده' || paymentMethodSelect.value === '')) {
            paymentMethodSelect.value = 'دستگاه pos';
        } else if (!paidAmount || isNaN(paidAmount)) {
            if (paymentMethodSelect.value === 'دستگاه pos') {
                paymentMethodSelect.value = ' پرداخت نشده';
            }
        }
    });

    async function checkCardAvailability(cardNumber, currentVisitorId = '') {
        try {
            const response = await fetch(`api.php?action=check_card_availability&card_number=${cardNumber}&current_id=${currentVisitorId}`);
            const result = await response.json();
            return result.available;
        } catch (error) {
            return false;
        }
    }

    visitorForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const visitorIdField = document.getElementById('visitor-id');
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
        if (!exitTimeInput.value) {
            formData.set('exit_time', '');
        }

        if (carwashToggle && carwashToggle.checked) {
            const currentNotes = formData.get('notes') || '';
            const carwashNote = 'کارواش';
            if (!currentNotes.includes(carwashNote)) {
                formData.set('notes', currentNotes ? currentNotes + ' | ' + carwashNote : carwashNote);
            }
        }

        try {
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const contentType = response.headers.get("content-type");
            if (contentType && contentType.indexOf("application/json") !== -1) {
                const result = await response.json();
                if (result.status === 'success') {
                    if (notyf) notyf.success(result.message);
                    else alert(result.message);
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
        document.getElementById('payment_method').value = ' پرداخت نشده';
        exitTimeInput.value = '';
        paidAmountInput.value = 0;
        cardNumberInput.value = '';
        toggleCardNumberField();
        if (carwashToggle) carwashToggle.checked = false;
        userInteractedWithFields = false;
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

    const carwashAlertsSection = document.getElementById('carwash-alerts-section');
    const carwashAlertsList = document.getElementById('carwash-alerts-list');

    async function checkCarwashAlerts() {
        try {
            const response = await fetch('api.php?action=get_carwash_alerts');
            const contentType = response.headers.get("content-type");
            if (contentType && contentType.indexOf("application/json") !== -1) {
                const result = await response.json();
                if (result.status === 'success' && result.data && result.data.length > 0) {
                    carwashAlertsList.innerHTML = '';
                    result.data.forEach(alert => {
                        const alertItem = document.createElement('div');
                        alertItem.className = 'carwash-alert-item';
                        alertItem.style.borderLeftColor = alert.level === 2 ? '#c53030' : '#d69e2e';
                        const confirmId = alert.original_id || alert.id;
                        alertItem.innerHTML = `
                            <div class="carwash-alert-info">
                                <span class="plate"><i class="fas fa-car"></i> ${alert.plate || 'بدون پلاک'}</span>
                                <span class="time"><i class="fas fa-user"></i> ${alert.name || ''} | <i class="fas fa-clock"></i> ${alert.message}</span>
                            </div>
                            <div class="carwash-alert-buttons">
                                <button class="btn-postpone" data-id="${confirmId}" onclick="postponeCarwash(${confirmId})">
                                    <i class="fas fa-clock"></i> تعویق ۳۰ دقیقه
                                </button>
                                <button class="btn-cancel-carwash" data-id="${confirmId}" onclick="markCarwashCancel(${confirmId})">
                                    <i class="fas fa-times"></i> لغو کارواش
                                </button>
                                <button class="btn-dismiss-alert" data-id="${confirmId}" onclick="dismissCarwashAlert(${confirmId})">
                                    <i class="fas fa-bell-slash"></i> لغو اعلان
                                </button>
                            </div>
                        `;
                        carwashAlertsList.appendChild(alertItem);
                    });
                    carwashAlertsSection.classList.add('active');
                } else {
                    carwashAlertsSection.classList.remove('active');
                }
            }
        } catch (error) {
            console.error('Error checking carwash alerts:', error);
        }
    }

    window.postponeCarwash = async function(id) {
        try {
            const formData = new FormData();
            formData.append('action', 'postpone_carwash');
            formData.append('id', id);
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.status === 'success') {
                if (typeof Notyf !== 'undefined') notyf.success(result.message);
                checkCarwashAlerts();
            }
        } catch (error) {
            console.error('Error postponing carwash:', error);
        }
    };

    window.markCarwashCancel = async function(id) {
        if (!confirm('آیا از لغو کارواش مطمئن هستید؟')) return;
        try {
            const formData = new FormData();
            formData.append('action', 'cancel_carwash');
            formData.append('id', id);
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.status === 'success') {
                if (typeof Notyf !== 'undefined') notyf.success(result.message);
                checkCarwashAlerts();
            }
        } catch (error) {
            console.error('Error cancelling carwash:', error);
        }
    };

    window.dismissCarwashAlert = async function(id) {
        if (!confirm('آیا می‌خواهید اعلان‌های کارواش برای این پلاک غیرفعال شود؟')) return;
        try {
            const formData = new FormData();
            formData.append('action', 'dismiss_carwash_alert');
            formData.append('id', id);
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.status === 'success') {
                if (typeof Notyf !== 'undefined') notyf.success(result.message);
                checkCarwashAlerts();
            }
        } catch (error) {
            console.error('Error dismissing carwash alert:', error);
        }
    };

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
});
