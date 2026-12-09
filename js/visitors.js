document.addEventListener('DOMContentLoaded', () => {
    const visitorsTableBody = document.querySelector('#visitors-table tbody');
    if (!visitorsTableBody) return;

    const notyf = typeof Notyf !== 'undefined' ? new Notyf({duration: 4000, position: {x: 'left', y: 'bottom'}}) : null;

    const searchInput = document.getElementById('search-input');
    const exportExcelBtn = document.getElementById('export-excel-btn');
    const startDateInput = document.getElementById('start-date');
    const endDateInput = document.getElementById('end-date');
    const resetFiltersBtn = document.getElementById('reset-filters-btn');

    const exportModal = document.getElementById('date-range-modal');
    const closeExcelModalBtn = exportModal ? exportModal.querySelector('.close') : null;
    const cancelExportBtn = document.getElementById('cancel-export-btn');
    const confirmExportBtn = document.getElementById('confirm-export-btn');
    const modalStartDate = document.getElementById('modal-start-date');
    const modalEndDate = document.getElementById('modal-end-date');

    // Pagination
    const paginationContainer = document.getElementById('pagination-container');
    const paginationInfo = document.getElementById('pagination-info');
    const prevPageBtn = document.getElementById('prev-page-btn');
    const nextPageBtn = document.getElementById('next-page-btn');
    const pageSizeSelect = document.getElementById('page-size-select');
    let currentPage = 1;
    let currentPageSize = 50;

    const editModal = document.getElementById('edit-modal');
    const editForm = document.getElementById('edit-visitor-form');
    const editCloseBtns = editModal ? editModal.querySelectorAll('.edit-modal-close') : [];
    const editExitTimeInput = document.getElementById('edit-exit_time');

    const historyModal = document.getElementById('history-modal');
    const closeHistoryModalBtn = historyModal ? historyModal.querySelector('.close-history') : null;
    const closeHistoryBtnSecondary = document.getElementById('close-history-modal-btn');

    // استانداردسازی پلاک در فرم ویرایش هنگام خروج از فیلد
    const editPlateInput = document.getElementById('edit-plate');
    if (editPlateInput && window.NCPPlateUtils && typeof window.NCPPlateUtils.standardizePlateInput === 'function') {
        editPlateInput.addEventListener('blur', () => {
            window.NCPPlateUtils.standardizePlateInput(editPlateInput);
        });
    }

    function formatNotes(notes) {
        if (!notes) return '';
        let formatted = notes;
        if (notes.includes('کارواش')) {
            formatted = formatted.replace(/کارواش/g, '<span style="background: linear-gradient(135deg, #38a169, #48bb78); color: #fff; padding: 2px 8px; border-radius: 4px; font-size: 0.85rem; white-space: nowrap;">کارواش</span>');
        }
        if (notes.includes('کارواش انجام شد')) {
            formatted = formatted.replace(/کارواش انجام شد/g, '<span style="background: linear-gradient(135deg, #718096, #a0aec0); color: #fff; padding: 2px 8px; border-radius: 4px; font-size: 0.85rem; white-space: nowrap;">کارواش انجام شد</span>');
        }
        return formatted;
    }

    async function loadVisitors() {
        try {
            const params = new URLSearchParams();

            const sTypeEl = document.querySelector('input[name="filter_service_type"]:checked');
            const statEl = document.querySelector('input[name="filter_status"]:checked');
            const payEl = document.querySelector('input[name="filter_payment_method"]:checked');

            if (sTypeEl) params.append('service_type', sTypeEl.value);
            if (statEl) params.append('status', statEl.value);
            if (payEl) params.append('payment_method', payEl.value);

            const cardNumFilter = document.getElementById('filter-card-number').value;
            const searchVal = searchInput.value;
            const startDate = startDateInput.value;
            const endDate = endDateInput.value;

            if (cardNumFilter) params.append('card_number', cardNumFilter);
            if (searchVal) params.append('search', searchVal);
            if (startDate) params.append('start_date', startDate);
            if (endDate) params.append('end_date', endDate);

            // Pagination
            params.append('page', currentPage);
            params.append('per_page', currentPageSize);

            params.append('action', 'fetch_visitors');

            const response = await fetch(`api.php?${params.toString()}`);
            const data = await response.json();

            visitorsTableBody.innerHTML = '';

            const todayVisitors = data.today || [];
            const previousDayVisitors = data.previous_days || [];
            const pagination = data.pagination || {};

            if (todayVisitors.length > 0) {
                const todayHeader = document.createElement('tr');
                todayHeader.innerHTML = `<td colspan="13" style="text-align: center; background-color: var(--light-table-header-bg); font-weight: bold; padding: 10px; border-bottom: 2px solid var(--light-border);">مراجعین امروز</td>`;
                visitorsTableBody.appendChild(todayHeader);

                todayVisitors.forEach((visitor) => {
                    appendVisitorRow(visitor, visitor.daily_index);
                });
            }

            if (previousDayVisitors.length > 0 && (!startDate && !endDate) && (statEl && statEl.value !== 'exited')) {
                const separatorRow = document.createElement('tr');
                separatorRow.innerHTML = `<td colspan="13" style="text-align: center; background-color: var(--light-table-header-bg); font-weight: bold; padding: 10px; border-bottom: 2px solid var(--light-border);">مراجعین از روزهای گذشته (خروج نکرده)</td>`;
                visitorsTableBody.appendChild(separatorRow);

                previousDayVisitors.forEach(visitor => {
                    appendVisitorRow(visitor, visitor.daily_index);
                });
            }

            if (visitorsTableBody.children.length === 0) {
                const noDataRow = document.createElement('tr');
                noDataRow.innerHTML = `<td colspan="13" style="text-align: center; padding: 15px;">موردی یافت نشد.</td>`;
                visitorsTableBody.appendChild(noDataRow);
            }

            // Update pagination UI
            updatePagination(pagination);

        } catch (error) {
            visitorsTableBody.innerHTML = '<tr><td colspan="13" style="text-align: center; color: red; padding: 15px;">خطا در بارگذاری اطلاعات.</td></tr>';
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

        if (prevPageBtn) {
            prevPageBtn.disabled = page <= 1;
        }
        if (nextPageBtn) {
            nextPageBtn.disabled = page >= total_pages;
        }
        if (pageSizeSelect) {
            pageSizeSelect.value = per_page;
        }
    }

    function appendVisitorRow(visitor, notebookNumber) {
        const row = visitorsTableBody.insertRow();
        const todayString = new Date().toISOString().split('T')[0];
        if (visitor.entry_date < todayString && visitor.exit_time === null) {
            row.classList.add('old-visitor-row');
        }

        row.dataset.id = visitor.id;
        const displayIndex = notebookNumber ? notebookNumber : '-';

        const cells = `
            <td>${displayIndex}</td>
            <td>${visitor.name}</td>
            <td><span class="ltr-text">${visitor.phone || ''}</span></td>
            <td>${visitor.car_info || ''}</td>
            <td>${window.NCPPlateUtils?.formatIranianPlate?.(visitor.plate || '') || visitor.plate || ''}</td>
            <td>${visitor.service_type}</td>
            <td>${visitor.payment_method}</td>
            <td>${visitor.paid_amount ? parseFloat(visitor.paid_amount).toLocaleString('fa-IR') + ' تومان' : '0 تومان'}</td>
            <td>${visitor.card_number || ''}</td>
            <td><span class="ltr-text text-muted">${typeof convertToJalaliDisplay !== 'undefined' ? convertToJalaliDisplay(visitor.entry_time) : visitor.entry_time}</span></td>
            <td><span class="ltr-text text-muted">${visitor.exit_time ? (typeof convertToJalaliDisplay !== 'undefined' ? convertToJalaliDisplay(visitor.exit_time) : visitor.exit_time) : ''}</span></td>
            <td>${formatNotes(visitor.notes)}</td>
            <td class="action-buttons">
                <button class="btn btn-edit" data-id="${visitor.id}" title="ویرایش"><i class="fas fa-edit"></i></button>
                ${visitor.exit_time 
                    ? `<button class="btn btn-cancel-exit" data-id="${visitor.id}" title="لغو خروج"><i class="fas fa-undo-alt"></i></button>`
                    : `<button class="btn btn-exit" data-id="${visitor.id}" title="ثبت خروج"><i class="fas fa-sign-out-alt"></i></button>`
                }
                <button class="btn btn-history" data-plate="${visitor.plate || ''}" title="تاریخچه مراجعات این پلاک"><i class="fas fa-history"></i></button>
                <button class="btn btn-delete" data-id="${visitor.id}" title="حذف"><i class="fas fa-trash"></i></button>
            </td>
        `;
        row.innerHTML = cells;
    }

    visitorsTableBody.addEventListener('click', async (e) => {
        const target = e.target.closest('button');
        if (!target) return;

        const visitorId = target.dataset.id;

        if (target.classList.contains('btn-edit')) {
            if (!editModal) return;
            try {
                const response = await fetch(`api.php?action=fetch_visitor_by_id&id=${visitorId}`);
                const visitor = await response.json();
                if (!visitor) { alert('مراجعه‌کننده یافت نشد.'); return; }

                document.getElementById('edit-visitor-id').value = visitor.id;
                document.getElementById('edit-name').value = visitor.name || '';
                document.getElementById('edit-phone').value = visitor.phone || '';
                document.getElementById('edit-car_info').value = visitor.car_info || '';
                document.getElementById('edit-plate').value = visitor.plate || '';
                document.getElementById('edit-service_type').value = visitor.service_type || 'پارک توسط راننده';
                document.getElementById('edit-card_number').value = visitor.card_number || '';
                document.getElementById('edit-payment_method').value = visitor.payment_method || ' پرداخت نشده';
                document.getElementById('edit-paid_amount').value = visitor.paid_amount || 0;
                document.getElementById('edit-notes').value = visitor.notes || '';

                const editCarwashToggle = document.getElementById('edit-carwash_toggle');
                if (editCarwashToggle) {
                    editCarwashToggle.checked = visitor.notes && visitor.notes.includes('کارواش');
                }

                function toDatetimeLocal(dt) {
                    if (!dt) return '';
                    const d = new Date(dt);
                    if (isNaN(d.getTime())) return '';
                    const pad = n => String(n).padStart(2, '0');
                    return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
                }
                if (window.JDP) {
                    JDP.setValue(document.getElementById('edit-entry_time'), toDatetimeLocal(visitor.entry_time));
                    JDP.setValue(editExitTimeInput, visitor.exit_time ? toDatetimeLocal(visitor.exit_time) : '');
                } else {
                    document.getElementById('edit-entry_time').value = toDatetimeLocal(visitor.entry_time);
                    editExitTimeInput.value = visitor.exit_time ? toDatetimeLocal(visitor.exit_time) : '';
                }
                // خروج ثبت‌شده یا مقدار واردشده دستی نباید با لمس فیلد بازنویسی شود
                if (visitor.exit_time) editExitTimeInput.dataset.jdpManual = '1';
                else delete editExitTimeInput.dataset.jdpManual;

                editModal.style.display = 'block';
            } catch (error) {
                alert('خطا در دریافت اطلاعات مراجعه‌کننده.');
            }
            return;
        }

        if (target.classList.contains('btn-exit')) {
            if (target.disabled) return;
            if (confirm('آیا از ثبت خروج برای این مراجعه کننده مطمئن هستید؟')) {
                try {
                    const formData = new FormData();
                    formData.append('action', 'register_exit');
                    formData.append('id', visitorId);

                    const response = await fetch('api.php', { method: 'POST', body: formData });
                    const result = await response.json();

                    if (result.status === 'success') {
                        if (typeof Notyf !== 'undefined') notyf.success('خروج با موفقیت ثبت شد.');
                        else alert('خروج ثبت شد.');
                        loadVisitors();
                        checkCarwashAlerts();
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

                    const response = await fetch('api.php', { method: 'POST', body: formData });
                    const result = await response.json();

                    if (result.status === 'success') {
                        if (typeof Notyf !== 'undefined') notyf.success('خروج لغو شد.');
                        else alert('خروج لغو شد.');
                        loadVisitors();
                        checkCarwashAlerts();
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

                    const response = await fetch('api.php', { method: 'POST', body: formData });
                    const result = await response.json();

                    if (result.status === 'success') {
                        if (typeof Notyf !== 'undefined') notyf.success('حذف با موفقیت انجام شد.');
                        loadVisitors();
                    } else {
                        alert(result.message);
                    }
                } catch (error) {
                    alert('خطا در حذف مراجعه‌کننده.');
                }
            }
        } else if (target.classList.contains('btn-history')) {
            const plate = target.dataset.plate;
            if (!plate || plate.trim() === '') {
                alert('پلاکی برای این رکورد ثبت نشده است.');
                return;
            }
            const historySummary = document.getElementById('history-summary');
            const historyTbody = document.querySelector('#history-table tbody');
            if (historyModal && historyTbody) {
                historySummary.innerHTML = `در حال دریافت سوابق پلاک <span dir="ltr">${plate}</span>...`;
                historyTbody.innerHTML = '';
                historyModal.style.display = 'block';

                try {
                    const response = await fetch(`api.php?action=get_plate_history&plate=${encodeURIComponent(plate)}`);
                    const result = await response.json();

                    if (result.status === 'success') {
                        historySummary.innerHTML = `سوابق یافت شده برای پلاک: <span dir="ltr" style="color: blue;">${plate}</span> (${result.data.length} رکورد)`;
                        if (result.data.length > 0) {
                            result.data.forEach((h, index) => {
                                const row = document.createElement('tr');
                                const entryJalali = typeof convertToJalaliDisplay !== 'undefined' ? convertToJalaliDisplay(h.entry_time) : h.entry_time;
                                const exitJalali = h.exit_time ? (typeof convertToJalaliDisplay !== 'undefined' ? convertToJalaliDisplay(h.exit_time) : h.exit_time) : 'خروج نکرده';
                                const amount = parseFloat(h.paid_amount || 0).toLocaleString('fa-IR');

                                row.innerHTML = `
                                    <td>${index + 1}</td>
                                    <td>${h.name || '-'}</td>
                                    <td dir="ltr">${entryJalali}</td>
                                    <td dir="ltr">${exitJalali}</td>
                                    <td>${h.service_type || '-'}</td>
                                    <td>${amount}</td>
                                    <td>${h.notes || '-'}</td>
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

    document.getElementById('filter-card-number').addEventListener('input', applyFiltersAndSearch);
    searchInput.addEventListener('input', applyFiltersAndSearch);
    startDateInput.addEventListener('change', applyFiltersAndSearch);
    endDateInput.addEventListener('change', applyFiltersAndSearch);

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

    exportExcelBtn.addEventListener('click', () => {
        const today = new Date();
        const sevenDaysAgo = new Date();
        sevenDaysAgo.setDate(today.getDate() - 7);
        modalStartDate.value = sevenDaysAgo.toISOString().split('T')[0];
        modalEndDate.value = today.toISOString().split('T')[0];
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

    editCloseBtns.forEach(btn => {
        btn.addEventListener('click', () => { editModal.style.display = 'none'; });
    });

    // === پر شدن خودکار ساعت و تاریخ خروج با زمان لحظه‌ای لمس/کلیک ===
    // مقدار دستی کاربر و ساعت خروجِ ثبت‌شده در دیتابیس دست نمی‌خورد.
    function fillExitTimeWithNow() {
        if (!editExitTimeInput || editExitTimeInput.dataset.jdpManual === '1') return;
        const now = nowDateTimeLocal();
        if (window.JDP) JDP.setValue(editExitTimeInput, now);
        else editExitTimeInput.value = now;
    }
    if (editExitTimeInput) {
        editExitTimeInput.addEventListener('click', fillExitTimeWithNow, true);
        editExitTimeInput.addEventListener('focus', fillExitTimeWithNow, true);
    }

    const editPhoneInput = document.getElementById('edit-phone');
    const editPaidAmountInput = document.getElementById('edit-paid_amount');
    const editPaymentMethodSelect = document.getElementById('edit-payment_method');

    if (editPhoneInput) {
        editPhoneInput.addEventListener('change', () => {
            const val = editPhoneInput.value.trim();
            if (val && !/^\d{11}$/.test(val)) {
                alert('شماره تماس باید دقیقاً 11 رقم و فقط شامل اعداد باشد.');
                editPhoneInput.focus();
            }
        });
    }

    if (editPaidAmountInput && editPaymentMethodSelect) {
        editPaidAmountInput.addEventListener('input', () => {
            const amount = parseFloat(editPaidAmountInput.value);
            if (amount > 0 && (editPaymentMethodSelect.value === ' پرداخت نشده' || editPaymentMethodSelect.value === '')) {
                editPaymentMethodSelect.value = 'دستگاه pos';
            } else if (!amount || isNaN(amount)) {
                if (editPaymentMethodSelect.value === 'دستگاه pos') {
                    editPaymentMethodSelect.value = ' پرداخت نشده';
                }
            }
        });
    }

    if (editForm) {
        editForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const editPhoneVal = editPhoneInput ? editPhoneInput.value.trim() : '';
            if (editPhoneVal && !/^\d{11}$/.test(editPhoneVal)) {
                alert('خطا: شماره تماس باید دقیقاً 11 رقم و فقط شامل اعداد باشد.');
                editPhoneInput.focus();
                return;
            }

            const formData = new FormData(editForm);
            formData.append('action', 'save_visitor');
            if (!formData.get('exit_time')) formData.set('exit_time', '');

            const editCarwashToggle = document.getElementById('edit-carwash_toggle');
            if (editCarwashToggle && editCarwashToggle.checked) {
                const currentNotes = formData.get('notes') || '';
                const carwashNote = 'کارواش';
                if (!currentNotes.includes(carwashNote)) {
                    formData.set('notes', currentNotes ? currentNotes + ' | ' + carwashNote : carwashNote);
                }
            }

            try {
                const response = await fetch('api.php', { method: 'POST', body: formData });
                const result = await response.json();
                if (result.status === 'success') {
                    if (typeof Notyf !== 'undefined') notyf.success(result.message);
                    else alert(result.message);
                    editModal.style.display = 'none';
                    loadVisitors();
                } else {
                    alert(result.message);
                }
            } catch (error) {
                alert('خطا در ذخیره تغییرات.');
            }
        });
    }

    window.addEventListener('click', (event) => {
        if (event.target === exportModal) exportModal.style.display = 'none';
        if (event.target === historyModal) historyModal.style.display = 'none';
        if (event.target === editModal) editModal.style.display = 'none';
        if (event.target === carwashAlertModal) carwashAlertModal.style.display = 'none';
    });

    confirmExportBtn.addEventListener('click', async () => {
        const startDate = modalStartDate.value;
        const endDate = modalEndDate.value;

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

            const response = await fetch('api.php', { method: 'POST', body: formData });
            const contentType = response.headers.get("content-type");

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
                if (typeof Notyf !== 'undefined') notyf.success("فایل اکسل با موفقیت دانلود شد.");
                else alert("فایل دانلود شد.");
                exportModal.style.display = 'none';
            } else if (contentType && contentType.includes("application/json")) {
                const result = await response.json();
                alert("خطا در تولید فایل اکسل: " + result.message);
            } else {
                alert("خطا در تولید فایل اکسل. پاسخ سرور نامشخص است.");
            }
        } catch (error) {
            alert("خطا در دانلود فایل اکسل.");
        }
    });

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
        if (startDateInput) startDateInput.value = '';
        if (endDateInput) endDateInput.value = '';
    }

    resetFiltersState();
    loadVisitors();

    resetFiltersBtn.addEventListener('click', () => {
        resetFiltersState();
        applyFiltersAndSearch();
    });

    // Pagination event listeners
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

    // Carwash Alerts
    async function checkCarwashAlerts() {
        try {
            const response = await fetch('api.php?action=get_carwash_alerts');
            const contentType = response.headers.get("content-type");
            if (contentType && contentType.indexOf("application/json") !== -1) {
                const result = await response.json();
                
                // Update badge in header
                const badge = document.getElementById('carwash-alert-badge');
                const badgeCount = document.getElementById('carwash-badge-count');
                
                if (result.status === 'success' && result.data && result.data.length > 0) {
                    if (badge) badge.style.display = 'inline-flex';
                    if (badgeCount) badgeCount.textContent = result.data.length;
                    
                    // Store alerts for modal
                    window.__carwashAlerts = result.data;
                } else {
                    if (badge) badge.style.display = 'none';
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
                    1: { class: 'level-green', text: 'هشدار', color: '#38a169' },
                    2: { class: 'level-yellow', text: 'تأخیر', color: '#d69e2e' },
                    3: { class: 'level-orange', text: 'بررسی نهایی', color: '#dd6b20' },
                    4: { class: 'level-red', text: 'اقدام فوری', color: '#e53e3e' }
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
                    <td>${alert.name || '-'}</td>
                    <td dir="ltr">${alert.plate || 'بدون پلاک'}</td>
                    <td>${alert.car_info || '-'}</td>
                    <td dir="ltr">${alert.entry_time || '-'}</td>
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

    window.markCarwashCancelFromModal = async function(id) {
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

    window.dismissCarwashAlertFromModal = async function(id) {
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

});
