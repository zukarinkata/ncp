<?php
define('ACCESS_CHECK', true);

require_once 'config.php';
require_login();
require_once 'jdf.php';
require_once 'version.php';
require_once 'helpers.php';
require_once 'includes/handlers.php';

$today = date('Y-m-d');
$initial_visitors_today = [];
$initial_visitors_previous_days = [];

$stmt_initial_today = $conn->prepare("SELECT id, name, phone, car_info, plate, service_type, payment_method, paid_amount, card_number, entry_time, exit_time, notes, entry_date, (
    SELECT COUNT(*) FROM visitors v
    WHERE v.entry_date = visitors.entry_date
    AND v.deleted_at IS NULL
    AND (v.entry_time < visitors.entry_time
         OR (v.entry_time = visitors.entry_time AND v.id <= visitors.id))
) as daily_index FROM visitors WHERE deleted_at IS NULL AND entry_date = ? ORDER BY entry_time DESC, id DESC");
if ($stmt_initial_today) {
    $stmt_initial_today->bind_param("s", $today);
    $stmt_initial_today->execute();
    $result = $stmt_initial_today->get_result();
    while ($row = $result->fetch_assoc()) $initial_visitors_today[] = $row;
    $stmt_initial_today->close();
}

$stmt_initial_prev = $conn->prepare("SELECT id, name, phone, car_info, plate, service_type, payment_method, paid_amount, card_number, entry_time, exit_time, notes, entry_date, (
    SELECT COUNT(*) FROM visitors v
    WHERE v.entry_date = visitors.entry_date
    AND v.deleted_at IS NULL
    AND (v.entry_time < visitors.entry_time
         OR (v.entry_time = visitors.entry_time AND v.id <= visitors.id))
) as daily_index FROM visitors WHERE deleted_at IS NULL AND entry_date < ? AND exit_time IS NULL ORDER BY entry_time DESC, id DESC");
if ($stmt_initial_prev) {
    $stmt_initial_prev->bind_param("s", $today);
    $stmt_initial_prev->execute();
    $result = $stmt_initial_prev->get_result();
    while ($row = $result->fetch_assoc()) $initial_visitors_previous_days[] = $row;
    $stmt_initial_prev->close();
}

$initial_carwash_alerts = getCarwashAlerts($conn);

$conn->close();
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=1200">
    <title>vip ncp</title>
    <link rel="icon" type="image/webp" href="img/favicon.webp" sizes="any">
    <link rel="apple-touch-icon" sizes="512×512" href="apple-touch-icon.png?v=1">
    <link rel="manifest" href="site.webmanifest?v=2">
    <link rel="stylesheet" href="css/style.css?v=<?php echo get_auto_version('css/style.css'); ?>">
    <link rel="stylesheet" href="font/css/all.css">
    <link rel="stylesheet" href="css/notyf.min.css">
    <link rel="stylesheet" href="css/jalali-date-picker.css?v=<?php echo get_auto_version('css/jalali-date-picker.css'); ?>">
</head>
<body>

<?php include 'header.php'; ?>

<main id="main-page-root" data-initial-today='<?php echo json_encode($initial_visitors_today, JSON_UNESCAPED_UNICODE); ?>' data-initial-previous='<?php echo json_encode($initial_visitors_previous_days, JSON_UNESCAPED_UNICODE); ?>'>
    <section class="registration-form-section">
        <h2 class="title"><i class="fas fa-user-edit"></i> ثبت مراجعه کننده / ویرایش</h2>
        <form id="visitor-form">
            <input type="hidden" id="visitor-id" name="visitor_id">
            <div class="form-row">
                <div class="form-group">
                    <label for="name"><i class="fas fa-user"></i> نام:</label>
                    <input type="text" id="name" name="name" placeholder="مثال:آقای نادمی">
                </div>
                <div class="form-group">
                    <label for="phone"><i class="fas fa-phone"></i> شماره تماس:</label>
                    <input type="text" id="phone" name="phone" placeholder="مثال: 0939..." inputmode="numeric" pattern="[0-9]{11}" title="11 رقم عددی">
                </div>
                <div class="form-group">
                    <label for="car_info"><i class="fas fa-car"></i> خودرو و رنگ:</label>
                    <input type="text" id="car_info" name="car_info" placeholder="مثال: برلیانس مشکی">
                </div>
                <div class="form-group">
                    <label for="plate"><i class="fas fa-address-card"></i> پلاک:</label>
                    <div class="plate-input-wrapper">
                        <input type="text" id="plate" name="plate" placeholder="مثال: 35ه157-33">
                    </div>
                </div>
                <div class="form-group">
                    <label for="service_type"><i class="fas fa-concierge-bell"></i> نوع سرویس:</label>
                    <select id="service_type" name="service_type">
                        <option value="پارک توسط راننده" selected>پارک توسط راننده</option>
                        <option value="سالن 2E">سالن 2E</option>
                        <option value="سالن 2W">سالن 2W</option>
                        <option value="سالن 1M">سالن 1M</option>
                    </select>
                </div>
                <div class="form-group" id="card-number-group">
                    <label for="card_number"><i class="fas fa-credit-card"></i> شماره کارت:</label>
                    <input type="text" id="card_number" name="card_number" placeholder="شماره کارت VIP (۱۰۱ تا ۱۲۵)" inputmode="numeric">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="payment_method"><i class="fas fa-hand-holding-usd"></i> شیوه پرداخت:</label>
                    <select id="payment_method" name="payment_method">
                        <option value="پرداخت نشده" selected>پرداخت نشده</option>
                        <option value="دستگاه pos">دستگاه POS</option>
                        <option value="نقد">نقد</option>
                        <option value="کارت به کارت">کارت به کارت</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="paid_amount"><i class="fas fa-coins"></i> مبلغ (تومان):</label>
                    <input type="number" id="paid_amount" name="paid_amount" min="0" step="1000" value="0">
                </div>
                <div class="form-group">
                    <label for="entry_time"><i class="fas fa-sign-in-alt"></i> ساعت ورود: <span class="required">*</span></label>
                    <input type="datetime-local" id="entry_time" name="entry_time" required>
                </div>
                <div class="form-group">
                    <label for="exit_time"><i class="fas fa-sign-out-alt"></i> ساعت خروج:</label>
                    <input type="datetime-local" id="exit_time" name="exit_time">
                </div>
                <div class="form-group notes-group" style="grid-column: span 2; display: flex; flex-direction: row; align-items: flex-end; gap: 15px;">
                    <div style="flex: 1;">
                        <label for="notes"><i class="fas fa-comment-alt"></i> توضیحات اضافه:</label>
                        <textarea id="notes" name="notes" placeholder="توضیحات تکمیلی شامل:کارواش،اگر پرداخت مهردرمان شده شماره کارت و ساعت پرداخت و اگر هزینه توسط صندوق دریافت شده اینجا یادداشت شود"></textarea>
                    </div>
                    <div style="display: flex; flex-direction: column; align-items: center; padding-bottom: 5px;">
                        <label style="margin-bottom: 8px; white-space: nowrap;"><i class="fas fa-car"></i> کارواش</label>
                        <label class="carwash-toggle">
                            <input type="checkbox" id="carwash_toggle" name="carwash_toggle">
                            <span class="carwash-slider"></span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="form-buttons" style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
             <button type="submit" class="Btn btn-jello-submit"><i class="fas fa-save fa-lg"></i> ثبت / بروزرسانی</button>
             <button type="button" class="Btn btn-jello-clear" id="clear-form-btn"><i class="fas fa-redo fa-lg"></i> پاک کردن فرم</button>
           </div>
        </form>
    </section>

    <hr>

    <section class="filters-search-section">
        <h2 class="icon-title">
            <span class="magnify"><i class="fa-solid fa-magnifying-glass"></i></span>
            <span>جستجو و فیلترها</span>
        </h2>
        <style>
            .icon-title { display: flex; justify-content: center; align-items: center; color:#dee3eb; width:100%; direction:rtl; margin:0; }
        </style>
        <div class="filters-container">
            <div class="filter-group filter-search-group">
                <label for="search-input"><i class="fas fa-search"></i> جستجو در همه فیلدها:</label>
                <input type="text" id="search-input" autocomplete="off" placeholder="نام، پلاک، شماره تماس...">
            </div>
            <div class="filter-group filter-card-number-group">
                <label for="filter-card-number"><i class="fas fa-id-card-alt"></i> شماره کارت:</label>
                <input type="text" id="filter-card-number" autocomplete="off" placeholder="جستجو بر اساس شماره کارت">
            </div>
            <div class="filter-group">
                <label for="start-date"><i class="fas fa-calendar-alt"></i> تاریخ شروع:</label>
                <input type="text" id="start-date" autocomplete="off" class="date-filter jalali-date" placeholder="____/__/__" readonly>
            </div>
            <div class="filter-group">
                <label for="end-date"><i class="fas fa-calendar-alt"></i> تاریخ پایان:</label>
                <input type="text" id="end-date" autocomplete="off" class="date-filter jalali-date" placeholder="____/__/__" readonly>
            </div>
        </div>
        <div class="filters-second-row">
            <div class="filter-group dropdown-filter">
                <button class="dropdown-toggle"><i class="fas fa-filter"></i> نوع سرویس <i class="fas fa-caret-down"></i></button>
                <div class="dropdown-menu">
                    <input type="radio" id="filter-service-all" name="filter_service_type" value="" checked><label for="filter-service-all">همه</label><br>
                    <input type="radio" id="filter-service-park" name="filter_service_type" value="پارک توسط راننده"><label for="filter-service-park">پارک توسط راننده</label><br>
                    <input type="radio" id="filter-service-2E" name="filter_service_type" value="سالن 2E"><label for="filter-service-2E">سالن 2E</label><br>
                    <input type="radio" id="filter-service-2W" name="filter_service_type" value="سالن 2W"><label for="filter-service-2W">سالن 2W</label><br>
                    <input type="radio" id="filter-service-1M" name="filter_service_type" value="سالن 1M"><label for="filter-service-1M">سالن 1M</label>
                </div>
            </div>
            <div class="filter-group dropdown-filter">
                <button class="dropdown-toggle"><i class="fas fa-clock"></i> وضعیت حضور <i class="fas fa-caret-down"></i></button>
                <div class="dropdown-menu">
                    <input type="radio" id="filter-status-all" name="filter_status" value="" checked><label for="filter-status-all">همه</label><br>
                    <input type="radio" id="filter-status-present" name="filter_status" value="present"><label for="filter-status-present">مراجعین حاضر</label><br>
                    <input type="radio" id="filter-status-exited" name="filter_status" value="exited"><label for="filter-status-exited">مراجعین خروج کرده</label>
                </div>
            </div>
            <div class="filter-group dropdown-filter">
                <button class="dropdown-toggle"><i class="fas fa-money-check-alt"></i> شیوه پرداخت <i class="fas fa-caret-down"></i></button>
                <div class="dropdown-menu">
                    <input type="radio" id="filter-payment-all" name="filter_payment_method" value="" checked><label for="filter-payment-all">همه</label><br>
                    <input type="radio" id="filter-payment-not-paid" name="filter_payment_method" value="پرداخت نشده"><label for="filter-payment-not-paid">پرداخت نشده</label><br>
                    <input type="radio" id="filter-payment-pos" name="filter_payment_method" value="دستگاه pos"><label for="filter-payment-pos">دستگاه POS</label><br>
                    <input type="radio" id="filter-payment-cash" name="filter_payment_method" value="نقد"><label for="filter-payment-cash">نقد</label><br>
                    <input type="radio" id="filter-payment-card" name="filter_payment_method" value="کارت به کارت"><label for="filter-payment-card">کارت به کارت</label>
                </div>
            </div>
            <div class="filter-buttons" style="display: flex; gap: 15px; align-items: center;">
             <button type="button" class="Btn btn-jello-reset" id="reset-filters-btn"><i class="fas fa-filter fa-lg"></i> ریست فیلترها</button>
               <button class="btn btn-export-excel" id="export-excel-btn" style="height: 55px;"><i class="fas fa-file-excel fa-2x"></i> خروجی اکسل</button>
            </div>
        </div>
    </section>

    <hr>

    <section class="visitors-list-section">
        <div style="display: flex; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
            <h2 style="margin: 0; flex-shrink: 0;"><i class="fas fa-users"></i> لیست مراجعین</h2>
            <div style="flex: 1; text-align: center;">
                <img src="img/logo.webp" alt="لوگوی سامانه" style="height: 90px; object-fit: contain;">
            </div>
            <button id="carwash-alert-badge" class="carwash-alert-badge" style="display: none;" onclick="openCarwashAlertModal()">
                <i class="fas fa-spray-can"></i>
                <span>هشدار کارواش</span>
                <span id="carwash-badge-count" class="carwash-badge-count">0</span>
            </button>
            <button id="occupied-cards-btn" type="button" class="carwash-alert-badge" style="background:#2c5282;">
                <i class="fas fa-id-card"></i>
                <span>قفسه کارتها</span>
                <span id="occupied-cards-count" class="carwash-badge-count">0</span>
            </button>
        </div>
        <div id="occupied-cards-modal" class="modal" aria-hidden="true">
            <div class="modal-content is-wide" role="dialog" aria-modal="true" aria-labelledby="occupied-cards-title">
                <div class="occupied-modal-head">
                    <h2 id="occupied-cards-title"><i class="fas fa-id-card"></i> قفسه کارتها — شماره‌های ۱۰۱ تا ۱۲۵</h2>
                    <button type="button" id="occupied-cards-close" class="Btn" style="padding:6px 14px;">
                        <i class="fas fa-times"></i> بستن
                    </button>
                </div>
                <div class="occupied-modal-body">
                    <div id="occupied-cards-list" class="occupied-cards-grid"></div>
                </div>
            </div>
        </div>

        <div id="card-history-modal" class="modal" aria-hidden="true">
            <div class="modal-content is-wide" role="dialog" aria-modal="true" aria-labelledby="card-history-title">
                <div class="occupied-modal-head">
                    <h2 id="card-history-title">
                        <i class="fas fa-clock-rotate-left"></i>
                        تاریخچه کارت شماره <span id="card-history-number" class="ltr-text"></span>
                    </h2>
                    <button type="button" id="card-history-close" class="Btn" style="padding:6px 14px;">
                        <i class="fas fa-times"></i> بستن
                    </button>
                </div>
                <div class="occupied-modal-body">
                    <div id="card-history-list" class="card-history-list"></div>
                </div>
            </div>
        </div>

        <div class="table-container">
            <table id="visitors-table">
                <thead>
                    <tr>
                        <th>#</th><th>نام</th><th>شماره تماس</th><th>خودرو و رنگ</th><th>پلاک</th>
                        <th>نوع سرویس</th><th>شیوه پرداخت</th><th>مبلغ پرداختی</th><th>شماره کارت</th>
                        <th>ساعت ورود</th><th>ساعت خروج</th><th>توضیحات</th><th>عملیات</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        <!-- Pagination -->
        <div id="pagination-container" class="pagination-container" style="display: none; justify-content: space-between; align-items: center; margin-top: 15px; padding: 10px; flex-wrap: wrap; gap: 10px;">
            <div id="pagination-info" style="font-size: 0.9rem; color: var(--text-muted);"></div>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <label for="page-size-select" style="font-size: 0.85rem; white-space: nowrap;">تعداد در صفحه:</label>
                <select id="page-size-select" style="padding: 6px 10px; border: 1px solid var(--border); border-radius: 4px; background: var(--input-bg); color: var(--text); font-size: 0.85rem;">
                    <option value="25">25</option>
                    <option value="50" selected>50</option>
                    <option value="100">100</option>
                </select>
                <button id="prev-page-btn" class="Btn btn-jello-submit" style="padding: 8px 16px;" disabled><i class="fas fa-chevron-right"></i> قبلی</button>
                <button id="next-page-btn" class="Btn btn-jello-submit" style="padding: 8px 16px;" disabled>بعدی <i class="fas fa-chevron-left"></i></button>
            </div>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>

<div id="date-range-modal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h2>انتخاب بازه زمانی</h2>
        <div class="modal-form">
            <div class="form-group">
                <label for="modal-start-date"><i class="fas fa-calendar-day"></i> تاریخ شروع:</label>
                <input type="text" id="modal-start-date" class="date-filter jalali-date" placeholder="____/__/__" readonly>
            </div>
            <div class="form-group">
                <label for="modal-end-date"><i class="fas fa-calendar-day"></i> تاریخ پایان:</label>
                <input type="text" id="modal-end-date" class="date-filter jalali-date" placeholder="____/__/__" readonly>
            </div>
            <div class="modal-buttons">
                <button type="button" class="btn btn-primary" id="confirm-export-btn"><i class="fas fa-file-excel"></i> دریافت خروجی</button>
                <button type="button" class="btn btn-secondary" id="cancel-export-btn">لغو</button>
            </div>
        </div>
    </div>
</div>

<div id="history-modal" class="modal">
    <div class="modal-content history-modal-content">
        <div class="history-modal-header">
            <div class="history-modal-title">
                <i class="fas fa-history"></i>
                <h2>تاریخچه مراجعات پلاک</h2>
            </div>
            <button class="close-history" title="بستن">&times;</button>
        </div>
        <div id="history-summary" class="history-summary"></div>
        <div id="history-table-wrapper">
            <table id="history-table">
                <thead>
                    <tr>
                        <th>#</th><th>نام</th><th>تاریخ ورود</th><th>تاریخ خروج</th><th>نوع سرویس</th><th>مبلغ (تومان)</th><th>توضیحات</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        <div class="history-modal-footer">
            <button type="button" class="btn btn-secondary" id="close-history-modal-btn"><i class="fas fa-times"></i> بستن</button>
        </div>
    </div>
</div>

<!-- Carwash Alert Modal -->
<div id="carwash-alert-modal" class="modal">
    <div class="modal-content carwash-alert-modal-content">
        <div class="carwash-alert-modal-header">
            <div class="carwash-alert-modal-title">
                <i class="fas fa-spray-can"></i>
                <h2>هشدارهای کارواش</h2>
            </div>
            <button class="close-carwash-alert" title="بستن">&times;</button>
        </div>
        <div id="carwash-alert-summary" class="carwash-alert-summary"></div>
        <div id="carwash-alert-table-wrapper">
            <table id="carwash-alert-table">
                <thead>
                    <tr>
                        <th>#</th><th>نام</th><th>پلاک</th><th>خودرو و رنگ</th><th>ساعت ورود</th><th>مدت توقف</th><th>سطح هشدار</th><th>عملیات</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        <div class="carwash-alert-modal-footer">
            <button type="button" class="btn btn-secondary" id="close-carwash-alert-modal-btn"><i class="fas fa-times"></i> بستن</button>
        </div>
    </div>
</div>

<style>
    .history-modal-content { max-width: 95% !important; width: 980px !important; max-height: 85vh !important; overflow: hidden !important; display: flex !important; flex-direction: column !important; padding: 0 !important; background: var(--card-bg) !important; border: 1px solid var(--border) !important; }
    .history-modal-header { display: flex; justify-content: space-between; align-items: center; padding: 16px 20px; background-color: var(--header-bg); border-radius: 12px 12px 0 0; }
    .history-modal-title { display: flex; align-items: center; gap: 10px; }
    .history-modal-title i { font-size: 1.3rem; color: var(--header-text); background: rgba(255,255,255,0.15); padding: 8px; border-radius: 8px; }
    .history-modal-title h2 { margin: 0; color: var(--header-text); font-size: 1.2rem; font-weight: bold; }
    .close-history { background: rgba(255,255,255,0.15); border: none; color: var(--header-text); font-size: 1.4rem; width: 34px; height: 34px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s; }
    .close-history:hover { background: var(--delete-btn-bg); transform: rotate(90deg); }
    .history-summary { margin: 0; padding: 12px 20px; background-color: var(--card-bg); border-bottom: 1px solid var(--border); font-weight: 600; color: var(--text); display: flex; align-items: center; gap: 8px; }
    .history-summary i { color: var(--table-header-bg); }
    #history-table-wrapper { flex: 1; overflow-y: auto !important; overflow-x: auto !important; margin: 0; border: none; border-radius: 0; }
    #history-table { width: 100%; border-collapse: collapse; }
    #history-table th, #history-table td { padding: 12px 14px; text-align: center; border: 1px solid var(--table-border); white-space: nowrap; }
    #history-table th { position: sticky; top: 0; background-color: var(--table-header-bg); color: var(--header-text); font-weight: 600; font-size: 0.9rem; z-index: 10; }
    #history-table tbody tr { transition: background 0.15s; }
    #history-table tbody tr:nth-child(even) { background-color: var(--odd-row-bg); }
    #history-table tbody tr:nth-child(odd) { background-color: var(--card-bg); }
    #history-table tbody tr:hover { background-color: var(--primary-btn-bg); }
    .history-modal-footer { padding: 14px 20px; background-color: var(--card-bg); border-top: 1px solid var(--border); display: flex; justify-content: center; border-radius: 0 0 12px 12px; }
    .history-modal-footer .btn { padding: 10px 28px; font-size: 1rem; border-radius: 8px; display: flex; align-items: center; gap: 8px; }
    #history-modal { overflow-y: auto !important; }

    /* Carwash Alert Modal Styles */
    .carwash-alert-modal-content { max-width: 95% !important; width: 900px !important; max-height: 85vh !important; overflow: hidden !important; display: flex !important; flex-direction: column !important; padding: 0 !important; background: var(--card-bg) !important; border: 1px solid var(--border) !important; border-radius: 12px; }
    .carwash-alert-modal-header { display: flex; justify-content: space-between; align-items: center; padding: 16px 20px; background: linear-gradient(135deg, #c53030, #e53e3e); border-radius: 12px 12px 0 0; }
    .carwash-alert-modal-title { display: flex; align-items: center; gap: 10px; }
    .carwash-alert-modal-title i { font-size: 1.3rem; color: #fff; background: rgba(255,255,255,0.2); padding: 8px; border-radius: 8px; }
    .carwash-alert-modal-title h2 { margin: 0; color: #fff; font-size: 1.2rem; font-weight: bold; }
    .close-carwash-alert { background: rgba(255,255,255,0.2); border: none; color: #fff; font-size: 1.4rem; width: 34px; height: 34px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s; }
    .close-carwash-alert:hover { background: rgba(255,255,255,0.4); transform: rotate(90deg); }
    .carwash-alert-summary { margin: 0; padding: 12px 20px; background-color: var(--card-bg); border-bottom: 1px solid var(--border); font-weight: 600; color: var(--text); display: flex; align-items: center; gap: 8px; }
    .carwash-alert-summary i { color: #c53030; }
    #carwash-alert-table-wrapper { flex: 1; overflow-y: auto !important; overflow-x: auto !important; margin: 0; border: none; border-radius: 0; }
    #carwash-alert-table { width: 100%; border-collapse: collapse; }
    #carwash-alert-table th, #carwash-alert-table td { padding: 12px 14px; text-align: center; border: 1px solid var(--table-border); white-space: nowrap; }
    #carwash-alert-table th { position: sticky; top: 0; background-color: var(--table-header-bg); color: var(--header-text); font-weight: 600; font-size: 0.9rem; z-index: 10; }
    #carwash-alert-table tbody tr { transition: background 0.15s; }
    #carwash-alert-table tbody tr:nth-child(even) { background-color: var(--odd-row-bg); }
    #carwash-alert-table tbody tr:nth-child(odd) { background-color: var(--card-bg); }
    #carwash-alert-table tbody tr:hover { background-color: var(--primary-btn-bg); }
    #carwash-alert-table td .alert-level { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; }
    #carwash-alert-table td .alert-level.level-green { background: #c6f6d5; color: #276749; }
    #carwash-alert-table td .alert-level.level-yellow { background: #fefcbf; color: #975a16; animation: carwashPulse 2s ease-in-out infinite; }
    #carwash-alert-table td .alert-level.level-orange { background: #feebc8; color: #9c4221; animation: carwashPulse 1.5s ease-in-out infinite; }
    #carwash-alert-table td .alert-level.level-red { background: #fed7d7; color: #9b2c2c; animation: carwashPulse 1s ease-in-out infinite; }
    .carwash-alert-modal-footer { padding: 14px 20px; background-color: var(--card-bg); border-top: 1px solid var(--border); display: flex; justify-content: center; border-radius: 0 0 12px 12px; }
    .carwash-alert-modal-footer .btn { padding: 10px 28px; font-size: 1rem; border-radius: 8px; display: flex; align-items: center; gap: 8px; }
    #carwash-alert-modal { overflow-y: auto !important; }
</style>

<script>
(window => {
    const initialVisitorsToday = <?php echo json_encode($initial_visitors_today ?? []); ?>;
    const initialVisitorsPreviousDays = <?php echo json_encode($initial_visitors_previous_days ?? []); ?>;
    window.__carwashAlerts = <?php echo json_encode($initial_carwash_alerts, JSON_UNESCAPED_UNICODE); ?>;

    document.addEventListener('DOMContentLoaded', function() {
        const mainPageRoot = document.getElementById('main-page-root');
        if (mainPageRoot) {
            mainPageRoot.dataset.initialToday = JSON.stringify(initialVisitorsToday);
            mainPageRoot.dataset.initialPrevious = JSON.stringify(initialVisitorsPreviousDays);
        }
        const carwashAlertBadge = document.getElementById('carwash-alert-badge');
        if (carwashAlertBadge && window.__carwashAlerts && window.__carwashAlerts.length > 0) {
            carwashAlertBadge.style.display = 'inline-flex';
            carwashAlertBadge.classList.add('has-alerts');
        }
        const badgeCount = document.getElementById('carwash-badge-count');
        if (badgeCount && window.__carwashAlerts && window.__carwashAlerts.length > 0) {
            badgeCount.textContent = window.__carwashAlerts.length;
        }
        
        // Reset all filter inputs on page load to ensure clean state
        const filterInputs = document.querySelectorAll('#index-page .filters-container input, #index-page .filters-container select');
        filterInputs.forEach(input => {
            if (input.type === 'text') input.value = '';
            else if (input.type === 'date') input.value = '';
            else if (input.tagName === 'SELECT') input.selectedIndex = 0;
            else if (input.type === 'radio') input.checked = false;
        });
        
        const filterRadios = document.querySelectorAll('#index-page input[name="filter_service_type"]:checked');
        if (filterRadios.length > 0) {
            filterRadios.forEach(radio => radio.checked = false);
        }
        const filterRadiosStatus = document.querySelectorAll('#index-page input[name="filter_status"]:checked');
        if (filterRadiosStatus.length > 0) {
            filterRadiosStatus.forEach(radio => radio.checked = false);
        }
        const filterRadiosPayment = document.querySelectorAll('#index-page input[name="filter_payment_method"]:checked');
        if (filterRadiosPayment.length > 0) {
            filterRadiosPayment.forEach(radio => radio.checked = false);
        }
        
        // Set default all filters
        const filterAllService = document.getElementById('filter-service-all');
        if (filterAllService) filterAllService.checked = true;
        const filterAllStatus = document.getElementById('filter-status-all');
        if (filterAllStatus) filterAllStatus.checked = true;
        const filterAllPayment = document.getElementById('filter-payment-all');
        if (filterAllPayment) filterAllPayment.checked = true;
        
        // Trigger filter application to load initial data
        setTimeout(() => {
            if (typeof applyFiltersAndSearch === 'function') {
                applyFiltersAndSearch();
            }
        }, 100);
    });
})(window);
</script>

</body>
</html>
