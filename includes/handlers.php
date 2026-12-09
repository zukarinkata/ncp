<?php
if (!defined('ACCESS_CHECK')) { die('Direct access not allowed'); }

require_once __DIR__ . '/../jdf.php';
require_once __DIR__ . '/../helpers.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_request();
}

// -------------------- POST handlers --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // save_visitor
    if (isset($_POST['action']) && $_POST['action'] === 'save_visitor') {
        header('Content-Type: application/json');
        $name = trim($_POST['name'] ?? '');
        $visitor_id = $_POST['visitor_id'] ?? null;

        // ثبت رکورد جدید نباید کاملاً خالی باشد
        if (!$visitor_id) {
            $notesCheck = trim($_POST['notes'] ?? '');
            $paidCheck = isset($_POST['paid_amount']) ? floatval($_POST['paid_amount']) : 0;
            $hasData = $name !== ''
                || trim($_POST['phone'] ?? '') !== ''
                || trim($_POST['car_info'] ?? '') !== ''
                || trim($_POST['plate'] ?? '') !== ''
                || trim($_POST['card_number'] ?? '') !== ''
                || $notesCheck !== ''
                || $paidCheck > 0;
            if (!$hasData) {
                echo json_encode(['status' => 'error', 'message' => 'اطلاعات مراجعه‌کننده خالی است. حداقل یکی از فیلدها را وارد کنید.']);
                exit();
            }
        }

        if ($name === '') {
            // نام اختیاری است؛ برای حفظ ساختار NOT NULL ستون، مقدار «بدون نام» ثبت می‌شود
            $name = 'بدون نام';
        }
        $phone = trim($_POST['phone'] ?? '');
        $car_info = trim($_POST['car_info'] ?? '');
        $plate = standardizePlate(trim($_POST['plate'] ?? ''));
        $service_type = trim($_POST['service_type'] ?? 'پارک توسط راننده');
        $payment_method = app_normalize_payment_method($_POST['payment_method'] ?? NCP_DEFAULT_PAYMENT_METHOD);
        $paid_amount = isset($_POST['paid_amount']) ? floatval($_POST['paid_amount']) : 0;
        $notes = trim($_POST['notes'] ?? '');
        $card_number = null;
        if ($service_type === 'پارک توسط راننده') {
            if (!empty($_POST['exit_time'])) {
                $card_number = null;
            } else {
                $card_number = trim($_POST['card_number'] ?? '');
                if (empty($card_number)) $card_number = null;
            }
        } else {
            $card_number = trim($_POST['card_number'] ?? '');
            if(empty($card_number)) $card_number = null;
        }
        $entry_time = trim($_POST['entry_time'] ?? '');
        if (empty($entry_time)) {
            echo json_encode(['status' => 'error', 'message' => 'ساعت ورود اجباری است.']);
            exit();
        }
        $entryTimestamp = strtotime($entry_time);
        if ($entryTimestamp === false) {
            echo json_encode(['status' => 'error', 'message' => 'زمان ورود معتبر نیست.']);
            exit();
        }
        $entry_date = date('Y-m-d', $entryTimestamp);
        $exit_time = null;
        if (isset($_POST['exit_time']) && !empty($_POST['exit_time'])) {
            $exit_time = trim($_POST['exit_time']);
            if (strtotime($exit_time) === false) {
                echo json_encode(['status' => 'error', 'message' => 'زمان خروج معتبر نیست.']);
                exit();
            }
        }

        $conn->begin_transaction();
        try {
            if ($service_type === 'پارک توسط راننده' && !empty($card_number) && empty($exit_time)) {
                $checkCardSql = "SELECT id FROM visitors WHERE card_number = ? AND exit_time IS NULL";
                if ($visitor_id) $checkCardSql .= " AND id != ?";
                $checkCardSql .= " LIMIT 1 FOR UPDATE";
                $checkStmt = $conn->prepare($checkCardSql);
                if ($visitor_id) {
                    $checkStmt->bind_param("si", $card_number, $visitor_id);
                } else {
                    $checkStmt->bind_param("s", $card_number);
                }
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                if ($checkResult->num_rows > 0) {
                    $conn->rollback();
                    echo json_encode(['status' => 'error', 'message' => 'این شماره کارت در حال حاضر به مراجعه‌کننده دیگری اختصاص داده شده است.']);
                    exit();
                }
                $checkStmt->close();
            }

            if ($visitor_id) {
                $sql = "UPDATE visitors SET name=?, phone=?, car_info=?, plate=?, service_type=?, payment_method=?, paid_amount=?, card_number=?, entry_time=?, exit_time=?, notes=?, entry_date=? WHERE id=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssdsssssi", $name, $phone, $car_info, $plate, $service_type, $payment_method, $paid_amount, $card_number, $entry_time, $exit_time, $notes, $entry_date, $visitor_id);
            } else {
                $sql = "INSERT INTO visitors (name, phone, car_info, plate, service_type, payment_method, paid_amount, card_number, entry_time, exit_time, notes, entry_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssdsssss", $name, $phone, $car_info, $plate, $service_type, $payment_method, $paid_amount, $card_number, $entry_time, $exit_time, $notes, $entry_date);
            }
            if ($stmt->execute()) {
                $conn->commit();
                echo json_encode(['status' => 'success', 'message' => 'اطلاعات با موفقیت ذخیره شد.']);
            } else {
                throw new Exception('خطا در ذخیره اطلاعات: ' . $stmt->error);
            }
            $stmt->close();
        } catch (Exception $e) {
            $conn->rollback();
            error_log('NCP save_visitor error: ' . $e->getMessage());
            echo json_encode(['status' => 'error', 'message' => 'ذخیره اطلاعات با خطا مواجه شد.']);
        }
        exit();
    }

    // check_plate_info
    if (isset($_POST['action']) && $_POST['action'] === 'check_plate_info') {
        header('Content-Type: application/json');
        $plate_part = trim((string) ($_POST['plate_part'] ?? ''));
        $clean_plate = normalizePlate($plate_part);
        if (mb_strlen($clean_plate) < 4) { echo json_encode(null); exit(); }

        // Build every accepted stored form of the typed plate, then match on the
        // normalized column so separators and an "ایران" segment never break it.
        $variants = [];
        $variants[] = plateSqlSearchValue($plate_part);
        $standard = standardizePlate($plate_part);
        if ($standard !== '') {
            $variants[] = normalizePlate($standard);
        }
        $parts = parsePlateParts($plate_part);
        if ($parts) {
            // Standard stored form: left + letter + middle - right
            $variants[] = $parts['left'] . $parts['letter'] . $parts['middle'] . $parts['right'];
            // Legacy stored form: middle - right + letter + left
            $variants[] = $parts['middle'] . $parts['right'] . $parts['letter'] . $parts['left'];
            // Digits-only stored form
            $variants[] = $parts['left'] . $parts['middle'] . $parts['right'];
        }
        $variants = array_values(array_unique(array_filter($variants, function ($v) {
            return $v !== '';
        })));
        if (empty($variants)) { echo json_encode(null); exit(); }

        $normalizedColumn = plateSqlNormalizedColumn('plate');
        $likeClauses = [];
        $bindValues = [];
        $likeClauses[] = "$normalizedColumn = ?";
        $bindValues[] = $variants[0];
        foreach ($variants as $variant) {
            $likeClauses[] = "$normalizedColumn LIKE ?";
            $bindValues[] = $variant . '%';
        }
        $sql = "SELECT name, phone, car_info, plate FROM visitors WHERE (" . implode(' OR ', $likeClauses) . ") ORDER BY id DESC LIMIT 1";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param(str_repeat('s', count($bindValues)), ...$bindValues);
            $stmt->execute();
            $result = $stmt->get_result();
            echo json_encode($result->fetch_assoc() ?: null);
            $stmt->close();
        } else {
            echo json_encode(null);
        }
        exit();
    }

    // export_excel
    if (isset($_POST['action']) && $_POST['action'] === 'export_excel') {
        require_once 'SimpleXLSXGen.php';
        $start_date = trim($_POST['start_date'] ?? '');
        $end_date   = trim($_POST['end_date'] ?? '');
        if (empty($start_date) || empty($end_date)) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'message' => 'تاریخ شروع و پایان الزامی است.']);
            exit();
        }
        $start_date_shamsi = convertToJalali($start_date, 'Y/m/d');
        $end_date_shamsi   = convertToJalali($end_date, 'Y/m/d');
        $start_safe = str_replace('/', '-', $start_date_shamsi);
        $end_safe   = str_replace('/', '-', $end_date_shamsi);
        $sql = "SELECT id, name, phone, car_info, plate, service_type, payment_method, paid_amount, card_number, entry_time, exit_time, notes
                FROM visitors WHERE entry_date BETWEEN ? AND ? ORDER BY entry_time ASC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $result = $stmt->get_result();
        $excelData = [];
        $excelData[] = ['<style bgcolor="#1e3a5f" color="#ffffff" height="40" font-size="20" border="thin"><b><center>گزارش مراجعین بخش VIP پارکینگ بیمارستان نیکان</center></b></style>','','','','','','','','','','',''];
        $excelData[] = ['<style bgcolor="#2c5282" color="#ffffff" height="30" font-size="14" border="thin"><center>از تاریخ ' . $start_date_shamsi . ' تا تاریخ ' . $end_date_shamsi . '</center></style>','','','','','','','','','','',''];
        $excelData[] = array_fill(0, 12, '');
        $headerStyle    = '<style bgcolor="#34495e" color="#ffffff" font-size="12" border="medium"><b><center>';
        $headerStyleEnd = '</center></b></style>';
        $excelData[] = [
            $headerStyle . 'شناسه' . $headerStyleEnd,
            $headerStyle . 'نام' . $headerStyleEnd,
            $headerStyle . 'شماره تماس' . $headerStyleEnd,
            $headerStyle . 'خودرو و رنگ' . $headerStyleEnd,
            $headerStyle . 'پلاک' . $headerStyleEnd,
            $headerStyle . 'نوع سرویس' . $headerStyleEnd,
            $headerStyle . 'شیوه پرداخت' . $headerStyleEnd,
            $headerStyle . 'مبلغ (تومان)' . $headerStyleEnd,
            $headerStyle . 'شماره کارت' . $headerStyleEnd,
            $headerStyle . 'زمان ورود' . $headerStyleEnd,
            $headerStyle . 'زمان خروج' . $headerStyleEnd,
            $headerStyle . 'توضیحات' . $headerStyleEnd
        ];
        $rowIndex = 0;
        $totalAmount = 0;
        $totalRecords = 0;
        while ($row = $result->fetch_assoc()) {
            $rowStyle       = ($rowIndex % 2 == 0) ? '<style bgcolor="#f5f5f5" border="thin">' : '<style bgcolor="#ffffff" border="thin">';
            $rowStyleCenter = ($rowIndex % 2 == 0) ? '<style bgcolor="#f5f5f5" border="thin"><center>' : '<style bgcolor="#ffffff" border="thin"><center>';
            $paid = (int)($row['paid_amount'] ?? 0);
            $totalAmount += $paid;
            $totalRecords++;
            $entryTime = !empty($row['entry_time']) ? convertToJalali($row['entry_time'], 'Y/m/d H:i') : '';
            $exitTime  = !empty($row['exit_time'])  ? convertToJalali($row['exit_time'], 'Y/m/d H:i')  : '';
            $excelData[] = [
                $rowStyleCenter . ($row['id'] ?? '') . '</center></style>',
                $rowStyle . ($row['name'] ?? '') . '</style>',
                $rowStyleCenter . ($row['phone'] ?? '') . '</center></style>',
                $rowStyle . ($row['car_info'] ?? '') . '</style>',
                $rowStyleCenter . formatPlateForExcel($row['plate'] ?? '') . '</center></style>',
                $rowStyle . ($row['service_type'] ?? '') . '</style>',
                $rowStyle . ($row['payment_method'] ?? '') . '</style>',
                $rowStyleCenter . number_format($paid) . '</center></style>',
                $rowStyleCenter . ($row['card_number'] ?? '') . '</center></style>',
                $rowStyleCenter . $entryTime . '</center></style>',
                $rowStyleCenter . $exitTime . '</center></style>',
                $rowStyle . ($row['notes'] ?? '') . '</style>',
            ];
            $rowIndex++;
        }
        $stmt->close();
        $excelData[] = array_fill(0, 12, '');
        $summaryStyle = '<style bgcolor="#27ae60" color="#ffffff" font-size="12" border="medium"><b>';
        $excelData[] = [
            $summaryStyle . 'جمع کل:</b></style>',
            $summaryStyle . 'تعداد: ' . number_format($totalRecords) . ' مورد</b></style>',
            '','','','',
            $summaryStyle . 'مجموع:</b></style>',
            $summaryStyle . number_format($totalAmount) . ' تومان</b></style>',
            '','','',''
        ];
        $excelData[] = array_fill(0, 12, '');
        $excelData[] = [
            '<style color="#7f8c8d" font-size="10"><i>تاریخ تهیه گزارش: ' . convertToJalali(date('Y-m-d H:i:s'), 'Y/m/d H:i:s') . '</i></style>',
            '','','','','','','','','','',''
        ];
        $filename = 'نیکان_گزارش_مراجعین_' . $start_safe . '_تا_' . $end_safe . '.xlsx';
        $xlsx = Shuchkin\SimpleXLSXGen::fromArray($excelData);
        $xlsx->setColWidth(1, 10); $xlsx->setColWidth(2, 25); $xlsx->setColWidth(3, 15);
        $xlsx->setColWidth(4, 20); $xlsx->setColWidth(5, 25); $xlsx->setColWidth(6, 20);
        $xlsx->setColWidth(7, 20); $xlsx->setColWidth(8, 15); $xlsx->setColWidth(9, 15);
        $xlsx->setColWidth(10,20); $xlsx->setColWidth(11,20); $xlsx->setColWidth(12,30);
        $xlsx->mergeCells('A1:L1');
        $xlsx->mergeCells('A2:L2');
        $summaryRow = 6 + $totalRecords;
        $xlsx->mergeCells("B{$summaryRow}:F{$summaryRow}");
        $xlsx->setTitle('گزارش مراجعین VIP');
        $xlsx->setSubject('گزارش پارکینگ بیمارستان نیکان');
        $xlsx->setAuthor('سیستم مدیریت پارکینگ');
        $xlsx->setCompany('بیمارستان نیکان');
        $xlsx->rightToLeft(true);
        $xlsx->downloadAs($filename);
        exit();
    }

    // delete_visitor
    if (isset($_POST['action']) && $_POST['action'] === 'delete_visitor') {
        header('Content-Type: application/json');
        if (isset($_POST['id']) && is_numeric($_POST['id'])) {
            $id = $_POST['id'];
            $stmt = $conn->prepare("DELETE FROM visitors WHERE id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                echo json_encode(['status' => 'success', 'message' => 'مراجعه کننده با موفقیت حذف شد.']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'خطا در حذف: ' . $stmt->error]);
            }
            $stmt->close();
        } else {
            echo json_encode(['status' => 'error', 'message' => 'شناسه نامعتبر.']);
        }
        exit();
    }

    // register_exit
    if (isset($_POST['action']) && $_POST['action'] === 'register_exit') {
        header('Content-Type: application/json');
        if (isset($_POST['id']) && is_numeric($_POST['id'])) {
            $id = $_POST['id'];
            // اگر کاربر ساعت دلخواهی ارسال کرده باشد همان ثبت می‌شود؛ در غیر این صورت زمان حال
            $exit_time = date('Y-m-d H:i:s');
            $custom_exit = trim($_POST['exit_time'] ?? '');
            if ($custom_exit !== '') {
                $exitTimestamp = strtotime($custom_exit);
                if ($exitTimestamp === false) {
                    echo json_encode(['status' => 'error', 'message' => 'زمان خروج معتبر نیست.']);
                    exit();
                }
                $exit_time = date('Y-m-d H:i:s', $exitTimestamp);
            }
            $stmt = $conn->prepare("UPDATE visitors SET exit_time = ?, card_number = NULL WHERE id = ?");
            $stmt->bind_param("si", $exit_time, $id);
            if ($stmt->execute()) {
                echo json_encode(['status' => 'success', 'message' => 'خروج با موفقیت ثبت و کارت آزاد شد.']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'خطا در ثبت خروج: ' . $stmt->error]);
            }
            $stmt->close();
        } else {
            echo json_encode(['status' => 'error', 'message' => 'شناسه نامعتبر است.']);
        }
        exit();
    }

    // cancel_exit
    if (isset($_POST['action']) && $_POST['action'] === 'cancel_exit') {
        header('Content-Type: application/json');
        if (isset($_POST['id']) && is_numeric($_POST['id'])) {
            $id = $_POST['id'];
            $stmt = $conn->prepare("UPDATE visitors SET exit_time = NULL WHERE id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                echo json_encode(['status' => 'success', 'message' => 'خروج با موفقیت لغو شد.']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'خطا در لغو خروج: ' . $stmt->error]);
            }
            $stmt->close();
        } else {
            echo json_encode(['status' => 'error', 'message' => 'شناسه نامعتبر است.']);
        }
        exit();
    }

    // save_phone_number
    if (isset($_POST['action']) && $_POST['action'] === 'save_phone_number') {
        header('Content-Type: application/json');
        $department_name = trim($_POST['department_name'] ?? '');
        $phone_number = trim($_POST['phone_number'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $phone_id = $_POST['phone_id'] ?? null;
        if (empty($department_name) || empty($phone_number)) {
            echo json_encode(['status' => 'error', 'message' => 'نام بخش و شماره تلفن اجباری هستند.']);
            exit();
        }
        if ($phone_id) {
            $sql = "UPDATE phone_numbers_directory SET department_name=?, phone_number=?, description=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssi", $department_name, $phone_number, $description, $phone_id);
        } else {
            $sql = "INSERT INTO phone_numbers_directory (department_name, phone_number, description) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sss", $department_name, $phone_number, $description);
        }
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'شماره تلفن با موفقیت ذخیره شد.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'خطا در ذخیره شماره تلفن: ' . $stmt->error]);
        }
        $stmt->close();
        exit();
    }

    // delete_phone_number
    if (isset($_POST['action']) && $_POST['action'] === 'delete_phone_number') {
        header('Content-Type: application/json');
        if (isset($_POST['id']) && is_numeric($_POST['id'])) {
            $id = $_POST['id'];
            $stmt = $conn->prepare("DELETE FROM phone_numbers_directory WHERE id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                echo json_encode(['status' => 'success', 'message' => 'شماره تلفن با موفقیت حذف شد.']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'خطا در حذف شماره تلفن: ' . $stmt->error]);
            }
            $stmt->close();
        } else {
            echo json_encode(['status' => 'error', 'message' => 'شناسه نامعتبر.']);
        }
        exit();
    }

    // Mark carwash as done
    if (isset($_POST['action']) && $_POST['action'] === 'mark_carwash_done') {
        header('Content-Type: application/json');
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) { echo json_encode(['status' => 'error', 'message' => 'شناسه نامعتبر است']); exit(); }
        $stmt = $conn->prepare("UPDATE visitors SET notes = CONCAT(COALESCE(notes, ''), ' | کارواش انجام شد') WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'کارواش تایید شد']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'خطا در بروزرسانی']);
        }
        $stmt->close();
        exit();
    }

    // Cancel carwash
    if (isset($_POST['action']) && $_POST['action'] === 'cancel_carwash') {
        header('Content-Type: application/json');
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) { echo json_encode(['status' => 'error', 'message' => 'شناسه نامعتبر است']); exit(); }
        $stmt = $conn->prepare("UPDATE visitors SET notes = TRIM(BOTH ' |' FROM REPLACE(REPLACE(REPLACE(notes, ' | کارواش', ''), 'کارواش | ', ''), 'کارواش', '')) WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'کارواش لغو شد']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'خطا در بروزرسانی']);
        }
        $stmt->close();
        exit();
    }

    // Postpone carwash
    if (isset($_POST['action']) && $_POST['action'] === 'postpone_carwash') {
        header('Content-Type: application/json');
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) { echo json_encode(['status' => 'error', 'message' => 'شناسه نامعتبر است']); exit(); }
        $postponedUntil = date('Y-m-d H:i:s', strtotime('+30 minutes'));
        $stmt = $conn->prepare("UPDATE visitors SET carwash_postponed_until = ? WHERE id = ?");
        $stmt->bind_param("si", $postponedUntil, $id);
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'اعلان تا ۳۰ دقیقه دیگر به تعویق افتاد']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'خطا در بروزرسانی']);
        }
        $stmt->close();
        exit();
    }

    // Dismiss carwash alerts
    if (isset($_POST['action']) && $_POST['action'] === 'dismiss_carwash_alert') {
        header('Content-Type: application/json');
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) { echo json_encode(['status' => 'error', 'message' => 'شناسه نامعتبر است']); exit(); }
        $stmt = $conn->prepare("UPDATE visitors SET carwash_dismissed = 1 WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'اعلان‌های کارواش برای این پلاک غیرفعال شد']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'خطا در بروزرسانی']);
        }
        $stmt->close();
        exit();
    }

    // fallback
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
    exit();
}

// -------------------- GET handlers --------------------
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // fetch_visitors
    if (isset($_GET['action']) && $_GET['action'] === 'fetch_visitors') {
        header('Content-Type: application/json');
        $today = date('Y-m-d');
        $visitors_today = [];
        $visitors_previous_days = [];
        $start_date = trim($_GET['start_date'] ?? '');
        $end_date = trim($_GET['end_date'] ?? '');

        // Build filter conditions (without daily_index)
        $sql_filter = "";
        $params = [];
        $types = '';
        if (!empty($start_date) && !empty($end_date)) {
            $sql_filter .= " AND entry_date BETWEEN ? AND ?";
            $params = array_merge($params, [$start_date, $end_date]);
            $types .= 'ss';
        }
        if (isset($_GET['search']) && !empty($_GET['search'])) {
            $rawSearch = trim((string) $_GET['search']);
            $searchTerm = '%' . $rawSearch . '%';
            $plateCond = "plate LIKE ?";
            $plateTerm = $searchTerm;
            $normalizedSearch = normalizePlate($rawSearch);
            if ($normalizedSearch !== '' && mb_strlen($normalizedSearch) >= 4) {
                // Digits/letter-only search matches stored plates in any order,
                // with or without separators or an "ایران" segment.
                $parts = parsePlateParts($rawSearch);
                $variants = [$normalizedSearch];
                if ($parts) {
                    $variants[] = $parts['left'] . $parts['letter'] . $parts['middle'] . $parts['right'];
                    $variants[] = $parts['middle'] . $parts['right'] . $parts['letter'] . $parts['left'];
                    $variants[] = $parts['left'] . $parts['middle'] . $parts['right'];
                }
                $variants = array_values(array_unique(array_filter($variants)));
                if (!empty($variants)) {
                    $normalizedColumn = plateSqlNormalizedColumn('plate');
                    $cond = [];
                    foreach ($variants as $variant) {
                        $cond[] = "$normalizedColumn LIKE ?";
                    }
                    $plateCond = "(plate LIKE ? OR " . implode(' OR ', $cond) . ")";
                    $plateTerm = $searchTerm . '|' . implode('|', $variants);
                }
            }
            $sql_filter .= " AND (name LIKE ? OR phone LIKE ? OR car_info LIKE ? OR $plateCond OR notes LIKE ? OR card_number LIKE ?)";
            if ($searchTerm === $plateTerm) {
                $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
                $types .= 'ssssss';
            } else {
                list($originalTerm, $variantList) = explode('|', $plateTerm, 2);
                $variantTerms = array_map(function ($v) {
                    return $v . '%';
                }, explode('|', $variantList));
                $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $originalTerm]);
                $types .= 'ssss';
                foreach ($variantTerms as $variantTerm) {
                    $params[] = $variantTerm;
                    $types .= 's';
                }
                $params = array_merge($params, [$searchTerm, $searchTerm]);
                $types .= 'ss';
            }
        }
        if (isset($_GET['service_type']) && !empty($_GET['service_type'])) {
            $sql_filter .= " AND service_type = ?";
            $params[] = trim($_GET['service_type']);
            $types .= 's';
        }
        if (isset($_GET['status'])) {
            if ($_GET['status'] === 'present') {
                $sql_filter .= " AND exit_time IS NULL";
            } elseif ($_GET['status'] === 'exited') {
                $sql_filter .= " AND exit_time IS NOT NULL";
            }
        }
        if (isset($_GET['payment_method']) && trim((string) $_GET['payment_method']) !== '') {
            $sql_filter .= " AND payment_method = ?";
            $params[] = app_normalize_payment_method($_GET['payment_method']);
            $types .= 's';
        }
        if (isset($_GET['card_number']) && !empty($_GET['card_number'])) {
            $sql_filter .= " AND card_number LIKE ?";
            $params[] = '%' . trim($_GET['card_number']) . '%';
            $types .= 's';
        }

        if (empty($start_date) && empty($end_date)) {
            // Pagination
            $page = max(1, intval($_GET['page'] ?? 1));
            $per_page = min(100, max(1, intval($_GET['per_page'] ?? 50)));
            $offset = ($page - 1) * $per_page;

            // Helper: run paginated query with daily_index
            $run_paginated = function($sql_base, $bind_params, $bind_types) use ($conn, $per_page, $offset) {
                $sql = $sql_base . " LIMIT ? OFFSET ?";
                $stmt = $conn->prepare($sql);
                $all_params = array_merge($bind_params, [$per_page, $offset]);
                $all_types = $bind_types . 'ii';
                if (!empty($all_params)) $stmt->bind_param($all_types, ...$all_params);
                $stmt->execute();
                $result = $stmt->get_result();
                $rows = [];
                while ($row = $result->fetch_assoc()) $rows[] = $row;
                $stmt->close();
                return $rows;
            };

            // Helper: count total rows for pagination metadata
            $count_total = function($sql_base, $bind_params, $bind_types) use ($conn) {
                $sql = "SELECT COUNT(*) as total FROM (" . $sql_base . ") as t";
                $stmt = $conn->prepare($sql);
                if (!empty($bind_params)) $stmt->bind_param($bind_types, ...$bind_params);
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result->fetch_assoc();
                $stmt->close();
                return (int)($row['total'] ?? 0);
            };

            // Today's visitors (daily_index computed via correlated subquery on full day data)
            $sql_today = "SELECT *, (
                SELECT COUNT(*) FROM visitors v
                WHERE v.entry_date = visitors.entry_date
                AND (v.entry_time < visitors.entry_time
                     OR (v.entry_time = visitors.entry_time AND v.id <= visitors.id))
            ) as daily_index FROM visitors WHERE entry_date = ? {$sql_filter}
                ORDER BY entry_time DESC, id DESC";
            $combined_params_today = array_merge([$today], $params);
            $combined_types_today = 's' . $types;

            $visitors_today = $run_paginated($sql_today, $combined_params_today, $combined_types_today);
            $total_today = $count_total($sql_today, $combined_params_today, $combined_types_today);

            $visitors_previous_days = [];
            $total_previous = 0;

            if (!isset($_GET['status']) || $_GET['status'] !== 'exited') {
                // Previous days visitors (daily_index computed via correlated subquery on full day data)
                $sql_prev = "SELECT *, (
                    SELECT COUNT(*) FROM visitors v
                    WHERE v.entry_date = visitors.entry_date
                    AND (v.entry_time < visitors.entry_time
                         OR (v.entry_time = visitors.entry_time AND v.id <= visitors.id))
                ) as daily_index FROM visitors WHERE entry_date < ? AND exit_time IS NULL {$sql_filter}
                    ORDER BY entry_time DESC, id DESC";
                $combined_params_prev = array_merge([$today], $params);
                $combined_types_prev = 's' . $types;

                $visitors_previous_days = $run_paginated($sql_prev, $combined_params_prev, $combined_types_prev);
                $total_previous = $count_total($sql_prev, $combined_params_prev, $combined_types_prev);
            }
            $total = $total_today + ($total_previous ?? 0);
        } else {
            // Pagination for date range
            $page = max(1, intval($_GET['page'] ?? 1));
            $per_page = min(100, max(1, intval($_GET['per_page'] ?? 50)));
            $offset = ($page - 1) * $per_page;

            $run_paginated = function($sql_base, $bind_params, $bind_types) use ($conn, $per_page, $offset) {
                $sql = $sql_base . " LIMIT ? OFFSET ?";
                $stmt = $conn->prepare($sql);
                $all_params = array_merge($bind_params, [$per_page, $offset]);
                $all_types = $bind_types . 'ii';
                if (!empty($all_params)) $stmt->bind_param($all_types, ...$all_params);
                $stmt->execute();
                $result = $stmt->get_result();
                $rows = [];
                while ($row = $result->fetch_assoc()) $rows[] = $row;
                $stmt->close();
                return $rows;
            };

            $count_total = function($sql_base, $bind_params, $bind_types) use ($conn) {
                $sql = "SELECT COUNT(*) as total FROM (" . $sql_base . ") as t";
                $stmt = $conn->prepare($sql);
                if (!empty($bind_params)) $stmt->bind_param($bind_types, ...$bind_params);
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result->fetch_assoc();
                $stmt->close();
                return (int)($row['total'] ?? 0);
            };

            // Date range: compute daily_index via correlated subquery on full day data
            $sql_all = "SELECT *, (
                SELECT COUNT(*) FROM visitors v
                WHERE v.entry_date = visitors.entry_date
                AND (v.entry_time < visitors.entry_time
                     OR (v.entry_time = visitors.entry_time AND v.id <= visitors.id))
            ) as daily_index FROM visitors WHERE 1=1 {$sql_filter}
                ORDER BY entry_time DESC, id DESC";
            $visitors_today = $run_paginated($sql_all, $params, $types);
            $total = $count_total($sql_all, $params, $types);
        }
        echo json_encode([
            'today' => $visitors_today,
            'previous_days' => $visitors_previous_days,
            'pagination' => [
                'page' => $page,
                'per_page' => $per_page,
                'total' => $total,
                'total_pages' => (int)ceil($total / $per_page)
            ]
        ]);
        exit();
    }

    // fetch_phone_numbers
    if (isset($_GET['action']) && $_GET['action'] === 'fetch_phone_numbers') {
        header('Content-Type: application/json');
        $searchTerm = '%' . trim($_GET['search'] ?? '') . '%';
        $sql = "SELECT id, department_name, phone_number, description FROM phone_numbers_directory WHERE department_name LIKE ? OR phone_number LIKE ? OR description LIKE ? ORDER BY department_name ASC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm);
        $stmt->execute();
        $result = $stmt->get_result();
        $results = [];
        while ($row = $result->fetch_assoc()) $results[] = $row;
        $stmt->close();
        echo json_encode($results);
        exit();
    }

    // fetch_phone_number_by_id
    if (isset($_GET['action']) && $_GET['action'] === 'fetch_phone_number_by_id') {
        header('Content-Type: application/json');
        if (isset($_GET['id']) && is_numeric($_GET['id'])) {
            $phone_id = $_GET['id'];
            $stmt = $conn->prepare("SELECT id, department_name, phone_number, description FROM phone_numbers_directory WHERE id = ?");
            $stmt->bind_param("i", $phone_id);
            $stmt->execute();
            $result = $stmt->get_result();
            echo json_encode($result->fetch_assoc());
            $stmt->close();
        } else {
            echo json_encode(null);
        }
        exit();
    }

    // global_search
    if (isset($_GET['action']) && $_GET['action'] === 'global_search') {
        header('Content-Type: application/json');
        $searchTerm = trim($_GET['search'] ?? '');
        if (empty($searchTerm)) { echo json_encode([]); exit(); }
        $searchWildcard = '%' . $searchTerm . '%';
        $sql = "SELECT id, name, phone, car_info, plate, service_type, payment_method, paid_amount, card_number, entry_time, exit_time, notes 
                FROM visitors 
                WHERE name LIKE ? OR phone LIKE ? OR car_info LIKE ? OR plate LIKE ? OR notes LIKE ? OR card_number LIKE ?
                ORDER BY entry_time DESC LIMIT 100";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssss", $searchWildcard, $searchWildcard, $searchWildcard, $searchWildcard, $searchWildcard, $searchWildcard);
        $stmt->execute();
        $result = $stmt->get_result();
        $results = [];
        while ($row = $result->fetch_assoc()) $results[] = $row;
        $stmt->close();
        echo json_encode($results);
        exit();
    }

    // fetch_visitor_by_id
    if (isset($_GET['action']) && $_GET['action'] === 'fetch_visitor_by_id') {
        header('Content-Type: application/json');
        if (isset($_GET['id']) && is_numeric($_GET['id'])) {
            $visitor_id = $_GET['id'];
            $stmt = $conn->prepare("SELECT * FROM visitors WHERE id = ?");
            $stmt->bind_param("i", $visitor_id);
            $stmt->execute();
            $result = $stmt->get_result();
            echo json_encode($result->fetch_assoc());
            $stmt->close();
        } else {
            echo json_encode(null);
        }
        exit();
    }

    // check_card_availability
    if (isset($_GET['action']) && $_GET['action'] === 'check_card_availability') {
        header('Content-Type: application/json');
        $card_number = $_GET['card_number'] ?? '';
        $current_id = $_GET['current_id'] ?? 0;
        $stmt = $conn->prepare("SELECT id FROM visitors WHERE card_number = ? AND exit_time IS NULL AND id != ? LIMIT 1");
        $stmt->bind_param("si", $card_number, $current_id);
        $stmt->execute();
        $result = $stmt->get_result();
        echo json_encode(['available' => $result->num_rows === 0]);
        exit();
    }

    // plate history
    if (isset($_GET['action']) && $_GET['action'] === 'get_plate_history') {
        header('Content-Type: application/json');
        $plate = trim((string) ($_GET['plate'] ?? ''));
        if (empty($plate)) { echo json_encode(['status' => 'error', 'message' => 'پلاک معتبر نیست']); exit(); }

        $variants = [normalizePlate($plate)];
        $parts = parsePlateParts($plate);
        if ($parts) {
            $variants[] = $parts['left'] . $parts['letter'] . $parts['middle'] . $parts['right'];
            $variants[] = $parts['middle'] . $parts['right'] . $parts['letter'] . $parts['left'];
            $variants[] = $parts['left'] . $parts['middle'] . $parts['right'];
        }
        $variants = array_values(array_unique(array_filter($variants, function ($v) {
            return $v !== '';
        })));
        if (empty($variants)) { echo json_encode(['status' => 'error', 'message' => 'پلاک معتبر نیست']); exit(); }

        $normalizedColumn = plateSqlNormalizedColumn('plate');
        $sql = "SELECT id, name, phone, car_info, plate, service_type, payment_method, paid_amount, entry_time, exit_time, notes
                FROM visitors
                WHERE plate IS NOT NULL AND plate != ''
                AND $normalizedColumn IN (" . implode(',', array_fill(0, count($variants), '?')) . ")
                ORDER BY entry_time DESC
                LIMIT 200";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(str_repeat('s', count($variants)), ...$variants);
        $stmt->execute();
        $result = $stmt->get_result();
        $history = [];
        while ($row = $result->fetch_assoc()) {
            $history[] = $row;
        }
        $stmt->close();
        echo json_encode(['status' => 'success', 'data' => $history]);
        exit();
    }

    // carwash alerts
    if (isset($_GET['action']) && $_GET['action'] === 'get_carwash_alerts') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'data' => getCarwashAlerts($conn)]);
        exit();
    }
    if (isset($_GET['action']) && $_GET['action'] === 'get_carwash_alerts_html') {
        header('Content-Type: text/html; charset=utf-8');
        renderCarwashAlertsSection(getCarwashAlerts($conn));
        exit();
    }
}

?>
