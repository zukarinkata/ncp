// فایل: nikang_parking/js/phone_numbers.js

// توجه: همانند سایر قسمت‌های پروژه، تابع escapeHTML در این فایل هم حذف شده است.
// این بدان معناست که اگر داده‌های وارد شده توسط کاربر/مدیر (در صورت وجود پنل مدیریت)
// حاوی HTML مخرب باشند، ممکن است XSS رخ دهد.

function initPhoneNumbersPage() {
    const phoneNumberForm = document.getElementById('phone-number-form');
    if (!phoneNumberForm || phoneNumberForm.dataset.initialized === 'true') {
        return;
    }

    phoneNumberForm.dataset.initialized = 'true';
    const phoneIdInput = document.getElementById('phone-id');
    const departmentNameInput = document.getElementById('department_name');
    const phoneNumberInput = document.getElementById('phone_number');
    const descriptionInput = document.getElementById('description');
    const clearFormBtn = document.getElementById('clear-phone-form-btn');

    const phoneSearchInput = document.getElementById('phone-search-input');
    const phoneResultsTableBody = document.getElementById('phone-results-table-body');
    const loadingMessage = document.getElementById('phone-loading-message');
    const noResultsMessage = document.getElementById('phone-no-results-message');

    let searchTimeout;

    // Function to load phone numbers (for initial load and search)
    async function loadPhoneNumbers() {
        const searchTerm = phoneSearchInput.value.trim();
        phoneResultsTableBody.innerHTML = '';
        noResultsMessage.style.display = 'none';

        if (searchTerm.length < 2 && searchTerm.length > 0) { // Require 2 chars for search, but allow empty to load all
            loadingMessage.style.display = 'none';
            return;
        }

        loadingMessage.style.display = 'block';

        try {
            const params = new URLSearchParams();
            params.append('action', 'fetch_phone_numbers');
            if (searchTerm.length >= 2) {
                params.append('search', searchTerm);
            } else { // Load all if search box is empty
                params.append('search', '');
            }
            

            const response = await fetch(`index.php?${params.toString()}`);
            const results = await response.json();

            loadingMessage.style.display = 'none';

            if (results && results.length > 0) {
                results.forEach((item, index) => {
                    appendPhoneRow(item, index + 1);
                });
            } else {
                noResultsMessage.style.display = 'block';
            }

        } catch (error) {
            console.error('خطا در بارگذاری شماره تلفن‌ها:', error);
            loadingMessage.style.display = 'none';
            phoneResultsTableBody.innerHTML = '<tr><td colspan="5" style="text-align: center; color: red; padding: 15px;">خطا در بارگذاری اطلاعات.</td></tr>';
        }
    }

    // Function to append a single phone number row
    function appendPhoneRow(item, rowNumber) {
        const row = phoneResultsTableBody.insertRow();
        row.dataset.id = item.id;

        const cells = `
            <td>${rowNumber}</td>
            <td>${escapeHTML(item.department_name || '')}</td>
            <td class="ltr-content">${escapeHTML(item.phone_number || '')}</td>
            <td>${escapeHTML(item.description || '')}</td>
            <td class="action-buttons">
                <button class="btn btn-edit" data-id="${item.id}" title="ویرایش"><i class="fas fa-edit"></i></button>
                <button class="btn btn-delete" data-id="${item.id}" title="حذف"><i class="fas fa-trash"></i></button>
            </td>
        `;
        row.innerHTML = cells;
    }

    // Form submission handler (Add/Edit)
    phoneNumberForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        const formData = new FormData(phoneNumberForm);
        formData.append('action', 'save_phone_number');

        try {
            const response = await fetch('index.php', {
                method: 'POST',
                body: addCsrfToken(formData)
            });

            const result = await response.json();
            if (result.status === 'success') {
                if (typeof Notyf !== 'undefined') {
                    new Notyf({ duration: 4000, position: { x: 'left', y: 'bottom' } }).success(result.message);
                } else {
                    alert(result.message);
                }
                clearForm();
                loadPhoneNumbers(); // Reload the list
            } else {
                alert(result.message);
            }
        } catch (error) {
            console.error('خطا در ارسال اطلاعات شماره تلفن:', error);
            alert('خطا در ارتباط با سرور. لطفاً دوباره تلاش کنید. (خطای شبکه)');
        }
    });

    // Clear form handler
    clearFormBtn.addEventListener('click', () => {
        clearForm();
    });

    function clearForm() {
        phoneNumberForm.reset();
        phoneIdInput.value = ''; // Clear hidden ID field
    }

    // Table click handler (Edit/Delete)
    phoneResultsTableBody.addEventListener('click', async (e) => {
        const target = e.target.closest('button');
        if (!target) return;

        const phoneId = target.dataset.id;
        if (!phoneId) return;

        if (target.classList.contains('btn-edit')) {
            try {
                const response = await fetch(`index.php?action=fetch_phone_number_by_id&id=${phoneId}`);
                const phoneData = await response.json();

                if (phoneData) {
                    phoneIdInput.value = phoneData.id;
                    departmentNameInput.value = phoneData.department_name;
                    phoneNumberInput.value = phoneData.phone_number;
                    descriptionInput.value = phoneData.description || '';
                    window.scrollTo({ top: 0, behavior: 'smooth' }); // Scroll to the form
                } else {
                    alert('اطلاعات شماره تلفن یافت نشد.');
                }
            } catch (error) {
                console.error('خطا در واکشی اطلاعات شماره تلفن برای ویرایش:', error);
                alert('خطا در بارگذاری اطلاعات برای ویرایش.');
            }
        } else if (target.classList.contains('btn-delete')) {
            if (confirm('آیا از حذف این شماره تلفن مطمئن هستید؟ این عمل غیرقابل بازگشت است.')) {
                try {
                    const formData = new FormData();
                    formData.append('action', 'delete_phone_number');
                    formData.append('id', phoneId);

                    const response = await fetch('index.php', {
                        method: 'POST',
                        body: addCsrfToken(formData)
                    });
                    const result = await response.json();

                    if (result.status === 'success') {
                        if (typeof Notyf !== 'undefined') new Notyf({duration: 4000, position: {x: 'left', y: 'bottom'}}).success(result.message);
                        loadPhoneNumbers();
                    } else {
                        alert(result.message);
                    }
                } catch (error) {
                    console.error('خطا در حذف شماره تلفن:', error);
                    alert('خطا در حذف شماره تلفن.');
                }
            }
        }
    });

    // Search input handler with debounce
    phoneSearchInput.addEventListener('input', () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(loadPhoneNumbers, 300);
    });

    // Initial load of phone numbers when the page loads
    loadPhoneNumbers(); 
}

window.initPhoneNumbersPage = initPhoneNumbersPage;
document.addEventListener('DOMContentLoaded', initPhoneNumbersPage);
