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
                echo json_encode(['status' => 'error', 'message' => 'اطلاعات مراجعه‌کننده خالی است. حداقل یکی از فیلدها را وارد کنید.'], JSON_UNESCAPED_UNICODE);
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
        if ($paid_amount < 0) {
            echo json_encode(['status' => 'error', 'message' => 'مبلغ پرداخت‌شده نمی‌تواند منفی باشد.'], JSON_UNESCAPED_UNICODE);
            exit();
        }
        $notes = trim($_POST['notes'] ?? '');
        $card_number = null;
        if ($service_type === 'پارک توسط راننده') {
            if (!empty($_POST['exit_time'])) {
                $card_number = null;
            } else {
                $card_number = app_normalize_card_number($_POST['card_number'] ?? '');
            }
        } else {
            $card_number = app_normalize_card_number($_POST['card_number'] ?? '');
        }
        if ($card_number !== null && !preg_match('/^(10[1-9]|11[0-9]|12[0-5])$/', $card_number)) {
            echo json_encode(['status' => 'error', 'message' => 'شماره کارت VIP باید عددی بین ۱۰۱ تا ۱۲۵ باشد.'], JSON_UNESCAPED_UNICODE);
            exit();
        }
        $entry_time = trim($_POST['entry_time'] ?? '');
        if (empty($entry_time)) {
            echo json_encode(['status' => 'error', 'message' => 'ساعت ورود اجباری است.'], JSON_UNESCAPED_UNICODE);
            exit();
        }
        $entryTimestamp = strtotime($entry_time);
        if ($entryTimestamp === false) {
            echo json_encode(['status' => 'error', 'message' => 'زمان ورود معتبر نیست.'], JSON_UNESCAPED_UNICODE);
            exit();
        }
        $entry_date = date('Y-m-d', $entryTimestamp);
        $exit_time = null;
        if (isset($_POST['exit_time']) && !empty($_POST['exit_time'])) {
            $exit_time = trim($_POST['exit_time']);
            if (strtotime($exit_time) === false) {
                echo json_encode(['status' => 'error', 'message' => 'زمان خروج معتبر نیست.'], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $exitTimestamp = strtotime($exit_time);
            if ($exitTimestamp < $entryTimestamp) {
                echo json_encode(['status' => 'error', 'message' => 'زمان خروج نمی‌تواند قبل از زمان ورود باشد.'], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $exit_time = date('Y-m-d H:i:s', $exitTimestamp);
        }

        // کارواش: از چک‌باکس صریح فرم خوانده می‌شود، نه از متن یادداشت
        $carwash_flagged = isset($_POST['carwash_toggle']) && (string) $_POST['carwash_toggle'] !== '0'
            ? true
            : (stripos($notes, 'کارواش') !== false);

        $conn->begin_transaction();
        try {
            if (!empty($card_number) && empty($exit_time)) {
                $checkCardSql = "SELECT id FROM visitors WHERE TRIM(card_number) = ? AND exit_time IS NULL AND deleted_at IS NULL";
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
                    echo json_encode(['status' => 'error', 'message' => 'این شماره کارت در حال حاضر به مراجعه‌کننده دیگری اختصاص داده شده است.'], JSON_UNESCAPED_UNICODE);
                    exit();
                }
                $checkStmt->close();
            }

            $audit_fields = ['entry_time', 'exit_time', 'paid_amount', 'payment_method', 'card_number', 'carwash_status'];

            if ($visitor_id) {
                $visitor_id = (int) $visitor_id;

                // وضعیت کارواش موجود را نگه می‌داریم تا لغو/انجام‌شدن با ویرایش عادی از بین نرود
                $currentCarwash = $conn->prepare("SELECT carwash_status, carwash_started_at, carwash_postponed_until FROM visitors WHERE id = ? LIMIT 1 FOR UPDATE");
                $currentCarwash->bind_param("i", $visitor_id);
                $currentCarwash->execute();
                $carwashRow = $currentCarwash->get_result()->fetch_assoc();
                $currentCarwash->close();

                if (!$carwashRow || ($carwashRow['carwash_status'] ?? 'none') === 'none') {
                    $carwash_status = $carwash_flagged ? 'pending' : 'none';
                } else {
                    $carwash_status = $carwashRow['carwash_status'];
                }

                // مبنای شمارش کارواش همیشه ساعت ورود رکورد است.
                // اگر کاربر ساعت ورود را دستی عقب یا جلو ببرد، زمان شروع کارواش
                // باید با همان مقدار همگام شود تا هشدار با زمان درست شمرده شود.
                $carwash_started_at = $carwashRow['carwash_started_at'] ?? null;
                if ($carwash_status === 'pending') {
                    $carwash_started_at = $entry_time;
                } elseif (empty($carwash_started_at)) {
                    $carwash_started_at = null;
                }

                // اگر ساعت ورود تغییر کرده باشد، تعویق و نادیده‌گرفتن قبلی هشدار پاک می‌شود
                // تا هشدار بر اساس زمان تازه دوباره محاسبه و نمایش داده شود.
                $entryChanged = trim((string) ($carwashRow['carwash_started_at'] ?? '')) !== trim((string) $entry_time);
                $resetAlertSql = $entryChanged
                    ? ", carwash_postponed_until = NULL, carwash_dismissed = 0"
                    : "";

                $sql = "UPDATE visitors SET name=?, phone=?, car_info=?, plate=?, service_type=?, payment_method=?, paid_amount=?, card_number=?, entry_time=?, exit_time=?, notes=?, entry_date=?, carwash_status=?, carwash_started_at=?{$resetAlertSql} WHERE id=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssdsssssssi", $name, $phone, $car_info, $plate, $service_type, $payment_method, $paid_amount, $card_number, $entry_time, $exit_time, $notes, $entry_date, $carwash_status, $carwash_started_at, $visitor_id);
            } else {
                $carwash_status = $carwash_flagged ? 'pending' : 'none';
                $carwash_started_at = $carwash_status === 'pending' ? $entry_time : null;

                $sql = "INSERT INTO visitors (name, phone, car_info, plate, service_type, payment_method, paid_amount, card_number, entry_time, exit_time, notes, entry_date, carwash_status, carwash_started_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssdsssssss", $name, $phone, $car_info, $plate, $service_type, $payment_method, $paid_amount, $card_number, $entry_time, $exit_time, $notes, $entry_date, $carwash_status, $carwash_started_at);
            }
            if ($stmt->execute()) {
                $savedVisitorId = $visitor_id ? (int) $visitor_id : (int) $conn->insert_id;
                if ($visitor_id) {
                    audit_visitor_changes($conn, (int) $visitor_id, [
                        'entry_time' => $entry_time,
                        'exit_time' => $exit_time,
                        'paid_amount' => $paid_amount,
                        'payment_method' => $payment_method,
                        'card_number' => $card_number,
                        'carwash_status' => $carwash_status,
                    ], $audit_fields);
                }

                // تاریخچه تخصیص کارت باید حتی پس از پاک‌شدن شماره کارت از visitors بماند
                if ($savedVisitorId > 0) {
                    if (!empty($card_number)) {
                        card_history_assign($conn, $savedVisitorId, (string) $card_number);
                    }
                    if (!empty($exit_time)) {
                        card_history_release($conn, $savedVisitorId, $exit_time);
                    } elseif (!empty($card_number)) {
                        // کارت قبلی همین مراجع اگر عوض شده باشد باید آزاد شود
                        card_history_release_other($conn, $savedVisitorId, (string) $card_number);
                    } else {
                        // شماره کارت از رکورد فعال پاک شده است
                        card_history_release($conn, $savedVisitorId);
                    }
                }

                $conn->commit();
                echo json_encode(['status' => 'success', 'message' => 'اطلاعات با موفقیت ذخیره شد.'], JSON_UNESCAPED_UNICODE);
            } else {
                throw new Exception('خطا در ذخیره اطلاعات: ' . $stmt->error);
            }
            $stmt->close();
        } catch (Exception $e) {
            $conn->rollback();
            error_log('NCP save_visitor error: ' . $e->getMessage());
            echo json_encode(['status' => 'error', 'message' => 'ذخیره اطلاعات با خطا مواجه شد.'], JSON_UNESCAPED_UNICODE);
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
        $sql = "SELECT name, phone, car_info, plate FROM visitors WHERE " . implode(' OR ', $likeClauses) . " AND deleted_at IS NULL ORDER BY id DESC LIMIT 1";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param(str_repeat('s', count($bindValues)), ...$bindValues);
            $stmt->execute();
            $result = $stmt->get_result();
            echo json_encode($result->fetch_assoc() ?: null, JSON_UNESCAPED_UNICODE);
            $stmt->close();
        } else {
            echo json_encode(null, JSON_UNESCAPED_UNICODE);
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
            echo json_encode(['status' => 'error', 'message' => 'تاریخ شروع و پایان الزامی است.'], JSON_UNESCAPED_UNICODE);
            exit();
        }
        $start_date_shamsi = convertToJalali($start_date, 'Y/m/d');
        $end_date_shamsi   = convertToJalali($end_date, 'Y/m/d');
        $start_safe = str_replace('/', '-', $start_date_shamsi);
        $end_safe   = str_replace('/', '-', $end_date_shamsi);

        // فیلترهای اختیاری: خروجی اکسل همان چیزی است که کاربر در صفحه می‌بیند
        $sql = "SELECT id, name, phone, car_info, plate, service_type, payment_method, paid_amount, card_number, entry_time, exit_time, notes
                FROM visitors WHERE deleted_at IS NULL AND entry_date BETWEEN ? AND ?";
        $params = [$start_date, $end_date];
        $types  = 'ss';

        $filter_search = trim((string) ($_POST['search'] ?? ''));
        if ($filter_search !== '') {
            $sql .= " AND (name LIKE ? OR phone LIKE ? OR car_info LIKE ? OR plate LIKE ? OR notes LIKE ? OR card_number LIKE ?)";
            $like = '%' . $filter_search . '%';
            array_push($params, $like, $like, $like, $like, $like, $like);
            $types .= 'ssssss';
        }
        $filter_status = trim((string) ($_POST['status'] ?? ''));
        if ($filter_status === 'present') {
            $sql .= " AND exit_time IS NULL";
        } elseif ($filter_status === 'exited') {
            $sql .= " AND exit_time IS NOT NULL";
        }
        $filter_service = trim((string) ($_POST['service_type'] ?? ''));
        if ($filter_service !== '') {
            $sql .= " AND service_type = ?";
            $params[] = $filter_service;
            $types .= 's';
        }
        $filter_payment = trim((string) ($_POST['payment_method'] ?? ''));
        if ($filter_payment !== '') {
            $sql .= " AND payment_method = ?";
            $params[] = app_normalize_payment_method($filter_payment);
            $types .= 's';
        }
        $filter_card = trim((string) ($_POST['card_number'] ?? ''));
        if ($filter_card !== '') {
            $sql .= " AND card_number LIKE ?";
            $params[] = '%' . $filter_card . '%';
            $types .= 's';
        }
        $sql .= " ORDER BY entry_time ASC";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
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
            $id = (int) $_POST['id'];
            $conn->begin_transaction();
            try {
                $findStmt = $conn->prepare("SELECT id, card_number, deleted_at FROM visitors WHERE id = ? LIMIT 1 FOR UPDATE");
                $findStmt->bind_param("i", $id);
                $findStmt->execute();
                $visitorRow = $findStmt->get_result()->fetch_assoc();
                $findStmt->close();

                if (!$visitorRow) {
                    $conn->rollback();
                    echo json_encode(['status' => 'error', 'message' => 'مراجعه‌کننده یافت نشد.'], JSON_UNESCAPED_UNICODE);
                    exit();
                }

                $now = date('Y-m-d H:i:s');
                $oldCard = $visitorRow['card_number'] ?? null;

                // حذف نرم: رکورد از لیست‌ها بیرون می‌رود ولی داده و ردپای ممیزی می‌ماند
                $stmt = $conn->prepare("UPDATE visitors SET deleted_at = NOW(), card_number = NULL WHERE id = ? AND deleted_at IS NULL");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $deletedNow = $stmt->affected_rows > 0;
                $stmt->close();

                if ($deletedNow) {
                    audit_log_change($conn, $id, 'deleted_at', null, $now);
                    if ($oldCard !== null && trim((string) $oldCard) !== '') {
                        audit_log_change($conn, $id, 'card_number', $oldCard, null);
                    }
                }

                // کارت این مراجع نباید در قفسه فعال بماند
                card_history_release($conn, $id, $now);
                $conn->commit();
                echo json_encode(['status' => 'success', 'message' => 'مراجعه کننده با موفقیت حذف شد.'], JSON_UNESCAPED_UNICODE);
            } catch (Throwable $e) {
                $conn->rollback();
                error_log('NCP delete_visitor error: ' . $e->getMessage());
                echo json_encode(['status' => 'error', 'message' => 'حذف رکورد با خطا مواجه شد.'], JSON_UNESCAPED_UNICODE);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'شناسه نامعتبر.'], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    // register_exit
    if (isset($_POST['action']) && $_POST['action'] === 'register_exit') {
        header('Content-Type: application/json');
        if (isset($_POST['id']) && is_numeric($_POST['id'])) {
            $id = (int) $_POST['id'];
            // اگر کاربر ساعت دلخواهی ارسال کرده باشد همان ثبت می‌شود؛ در غیر این صورت زمان حال
            $exit_time = date('Y-m-d H:i:s');
            $custom_exit = trim($_POST['exit_time'] ?? '');
            if ($custom_exit !== '') {
                $exitTimestamp = strtotime($custom_exit);
                if ($exitTimestamp === false) {
                    echo json_encode(['status' => 'error', 'message' => 'زمان خروج معتبر نیست.'], JSON_UNESCAPED_UNICODE);
                    exit();
                }
                $exit_time = date('Y-m-d H:i:s', $exitTimestamp);
            }

            // زمان خروج نباید قبل از ورود همان رکورد باشد
            $entryStmt = $conn->prepare("SELECT entry_time, exit_time, card_number FROM visitors WHERE id = ? LIMIT 1");
            $entryStmt->bind_param("i", $id);
            $entryStmt->execute();
            $entryRow = $entryStmt->get_result()->fetch_assoc();
            $entryStmt->close();
            if (!$entryRow) {
                echo json_encode(['status' => 'error', 'message' => 'مراجعه‌کننده یافت نشد.'], JSON_UNESCAPED_UNICODE);
                exit();
            }
            if (strtotime($entryRow['entry_time']) > strtotime($exit_time)) {
                echo json_encode(['status' => 'error', 'message' => 'زمان خروج نمی‌تواند قبل از زمان ورود باشد.'], JSON_UNESCAPED_UNICODE);
                exit();
            }

            // آزادسازی کارت: شماره کارت از رکورد فعلی پاک می‌شود تا در جدول
            // نمایش داده نشود، ولی سابقه در card_assignments بسته و نگه داشته
            // می‌شود تا تاریخچه همان کارت همچنان صاحبان قبلی را نشان دهد.
            $stmt = $conn->prepare("UPDATE visitors SET exit_time = ?, card_number = NULL WHERE id = ?");
            $stmt->bind_param("si", $exit_time, $id);
            if ($stmt->execute()) {
                audit_log_change($conn, $id, 'exit_time', $entryRow['exit_time'], $exit_time);
                if (!empty($entryRow['card_number'])) {
                    audit_log_change($conn, $id, 'card_number', $entryRow['card_number'], null);
                }
                card_history_release($conn, $id, $exit_time);
                echo json_encode(['status' => 'success', 'message' => 'خروج با موفقیت ثبت و کارت آزاد شد.'], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('NCP register_exit error: ' . $stmt->error);
                echo json_encode(['status' => 'error', 'message' => 'ثبت خروج با خطا مواجه شد.'], JSON_UNESCAPED_UNICODE);
            }
            $stmt->close();
        } else {
            echo json_encode(['status' => 'error', 'message' => 'شناسه نامعتبر است.'], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    // cancel_exit
    if (isset($_POST['action']) && $_POST['action'] === 'cancel_exit') {
        header('Content-Type: application/json');
        if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
            echo json_encode(['status' => 'error', 'message' => 'شناسه نامعتبر است.'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $id = (int) $_POST['id'];

        $conn->begin_transaction();
        try {
            $oldStmt = $conn->prepare("SELECT exit_time FROM visitors WHERE id = ? AND deleted_at IS NULL LIMIT 1 FOR UPDATE");
            $oldStmt->bind_param("i", $id);
            $oldStmt->execute();
            $oldRow = $oldStmt->get_result()->fetch_assoc();
            $oldStmt->close();

            if (!$oldRow) {
                $conn->rollback();
                echo json_encode(['status' => 'error', 'message' => 'مراجعه‌کننده یافت نشد.'], JSON_UNESCAPED_UNICODE);
                exit();
            }
            if (empty($oldRow['exit_time'])) {
                $conn->rollback();
                echo json_encode(['status' => 'error', 'message' => 'این مراجعه‌کننده خروج نخورده است.'], JSON_UNESCAPED_UNICODE);
                exit();
            }

            // آخرین تخصیص کارت همین مراجع (هر شماره کارتی که باشد)
            $assignStmt = $conn->prepare("SELECT id, TRIM(card_number) AS card_number, exit_time
                                          FROM card_assignments
                                          WHERE visitor_id = ?
                                          ORDER BY id DESC LIMIT 1");
            $assignStmt->bind_param("i", $id);
            $assignStmt->execute();
            $assignment = $assignStmt->get_result()->fetch_assoc();
            $assignStmt->close();

            $cardToRestore = null;

            if ($assignment && !empty($assignment['card_number'])) {
                $assignmentId = (int) $assignment['id'];
                $cardNumber = app_normalize_card_number($assignment['card_number']) ?? trim((string) $assignment['card_number']);

                // آیا بعد از این تخصیص، کارت به کس دیگری داده شده است؟
                $newerStmt = $conn->prepare("SELECT COUNT(*) AS newer
                                             FROM card_assignments
                                             WHERE TRIM(card_number) = ? AND id > ?");
                $newerStmt->bind_param("si", $cardNumber, $assignmentId);
                $newerStmt->execute();
                $newerCount = (int) ($newerStmt->get_result()->fetch_assoc()['newer'] ?? 0);
                $newerStmt->close();

                // آیا همین حالا کارت دست مراجع دیگری است؟
                $busyStmt = $conn->prepare("SELECT COUNT(*) AS busy
                                            FROM visitors
                                            WHERE TRIM(card_number) = ? AND exit_time IS NULL
                                              AND id != ? AND deleted_at IS NULL");
                $busyStmt->bind_param("si", $cardNumber, $id);
                $busyStmt->execute();
                $busyCount = (int) ($busyStmt->get_result()->fetch_assoc()['busy'] ?? 0);
                $busyStmt->close();

                // کارت فقط وقتی برمی‌گردد که این مراجع آخرین صاحب آن باشد
                if ($newerCount === 0 && $busyCount === 0) {
                    $cardToRestore = $cardNumber;

                    $reopen = $conn->prepare("UPDATE card_assignments SET exit_time = NULL WHERE id = ?");
                    $reopen->bind_param("i", $assignmentId);
                    $reopen->execute();
                    $reopen->close();
                }
            }

            $stmt = $conn->prepare("UPDATE visitors SET exit_time = NULL WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            audit_log_change($conn, $id, 'exit_time', $oldRow['exit_time'], null);

            if ($cardToRestore !== null) {
                $setCard = $conn->prepare("UPDATE visitors SET card_number = ? WHERE id = ?");
                $setCard->bind_param("si", $cardToRestore, $id);
                $setCard->execute();
                $setCard->close();
                audit_log_change($conn, $id, 'card_number', null, $cardToRestore);
            }

            $conn->commit();

            $message = $cardToRestore !== null
                ? 'خروج لغو شد و کارت شماره ' . $cardToRestore . ' به همین مراجع برگشت.'
                : 'خروج لغو شد؛ چون این کارت به مراجع بعدی داده شده بود، شماره کارت برنگشت.';

            echo json_encode([
                'status' => 'success',
                'message' => $message,
                'card_restored' => $cardToRestore !== null,
                'card_number' => $cardToRestore
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            $conn->rollback();
            error_log('NCP cancel_exit error: ' . $e->getMessage());
            echo json_encode(['status' => 'error', 'message' => 'لغو خروج با خطا مواجه شد.'], JSON_UNESCAPED_UNICODE);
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
            echo json_encode(['status' => 'error', 'message' => 'نام بخش و شماره تلفن اجباری هستند.'], JSON_UNESCAPED_UNICODE);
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
            echo json_encode(['status' => 'success', 'message' => 'شماره تلفن با موفقیت ذخیره شد.'], JSON_UNESCAPED_UNICODE);
        } else {
            error_log('NCP save_phone_number error: ' . $stmt->error);
            echo json_encode(['status' => 'error', 'message' => 'ذخیره شماره تلفن با خطا مواجه شد.'], JSON_UNESCAPED_UNICODE);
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
                echo json_encode(['status' => 'success', 'message' => 'شماره تلفن با موفقیت حذف شد.'], JSON_UNESCAPED_UNICODE);
            } else {
                error_log('NCP delete_phone_number error: ' . $stmt->error);
                echo json_encode(['status' => 'error', 'message' => 'حذف شماره تلفن با خطا مواجه شد.'], JSON_UNESCAPED_UNICODE);
            }
            $stmt->close();
        } else {
            echo json_encode(['status' => 'error', 'message' => 'شناسه نامعتبر.'], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    // Mark carwash as done
    if (isset($_POST['action']) && $_POST['action'] === 'mark_carwash_done') {
        header('Content-Type: application/json');
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) { echo json_encode(['status' => 'error', 'message' => 'شناسه نامعتبر است']); exit(); }

        // ستون واقعی وضعیت کارواش، نه متن یادداشت
        $existing = $conn->prepare("SELECT notes, carwash_status FROM visitors WHERE id = ? LIMIT 1");
        $existing->bind_param("i", $id);
        $existing->execute();
        $row = $existing->get_result()->fetch_assoc();
        $existing->close();
        if (!$row) { echo json_encode(['status' => 'error', 'message' => 'رکورد یافت نشد']); exit(); }
        if (($row['carwash_status'] ?? 'none') === 'done') { echo json_encode(['status' => 'success', 'message' => 'کارواش قبلاً تایید شده است']); exit(); }

        $notes = trim((string) ($row['notes'] ?? ''));
        if ($notes === '') {
            $newNotes = 'کارواش انجام شد';
        } elseif (!str_contains($notes, 'کارواش')) {
            $newNotes = $notes . ' | کارواش انجام شد';
        } elseif (str_contains($notes, 'کارواش انجام شد')) {
            $newNotes = $notes;
        } else {
            $newNotes = str_replace('کارواش', 'کارواش انجام شد', $notes);
        }

        $stmt = $conn->prepare("UPDATE visitors SET carwash_status = 'done', carwash_dismissed = 0, notes = ? WHERE id = ?");
        $stmt->bind_param("si", $newNotes, $id);
        if ($stmt->execute()) {
            audit_log_change($conn, $id, 'carwash_status', $row['carwash_status'], 'done');
            echo json_encode(['status' => 'success', 'message' => 'کارواش تایید شد'], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'خطا در بروزرسانی'], JSON_UNESCAPED_UNICODE);
        }
        $stmt->close();
        exit();
    }

    // Cancel carwash
    if (isset($_POST['action']) && $_POST['action'] === 'cancel_carwash') {
        header('Content-Type: application/json');
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) { echo json_encode(['status' => 'error', 'message' => 'شناسه نامعتبر است']); exit(); }

        $existing = $conn->prepare("SELECT notes, carwash_status FROM visitors WHERE id = ? LIMIT 1");
        $existing->bind_param("i", $id);
        $existing->execute();
        $row = $existing->get_result()->fetch_assoc();
        $existing->close();
        if (!$row) { echo json_encode(['status' => 'error', 'message' => 'رکورد یافت نشد']); exit(); }

        $notes = trim((string) ($row['notes'] ?? ''));
        $newNotes = trim(preg_replace('/\s*\|\s*کارواش\s*/u', ' ', $notes) ?? '');
        $newNotes = $newNotes === '' ? null : $newNotes;

        $stmt = $conn->prepare("UPDATE visitors SET carwash_status = 'cancelled', carwash_postponed_until = NULL, notes = ? WHERE id = ?");
        $stmt->bind_param("si", $newNotes, $id);
        if ($stmt->execute()) {
            audit_log_change($conn, $id, 'carwash_status', $row['carwash_status'], 'cancelled');
            echo json_encode(['status' => 'success', 'message' => 'کارواش لغو شد'], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'خطا در بروزرسانی'], JSON_UNESCAPED_UNICODE);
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
            echo json_encode(['status' => 'success', 'message' => 'اعلان تا ۳۰ دقیقه دیگر به تعویق افتاد'], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'خطا در بروزرسانی'], JSON_UNESCAPED_UNICODE);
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
            echo json_encode(['status' => 'success', 'message' => 'اعلان‌های کارواش برای این پلاک غیرفعال شد'], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'خطا در بروزرسانی'], JSON_UNESCAPED_UNICODE);
        }
        $stmt->close();
        exit();
    }

    // fallback
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Invalid action'], JSON_UNESCAPED_UNICODE);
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
        // رکوردهای حذف‌نرم‌شده هرگز در لیست‌ها نمایش داده نمی‌شوند.
        $sql_filter = " AND deleted_at IS NULL";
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
                AND v.deleted_at IS NULL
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
                    AND v.deleted_at IS NULL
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
                AND v.deleted_at IS NULL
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
        ], JSON_UNESCAPED_UNICODE);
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
        echo json_encode($results, JSON_UNESCAPED_UNICODE);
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
            echo json_encode($result->fetch_assoc(), JSON_UNESCAPED_UNICODE);
            $stmt->close();
        } else {
            echo json_encode(null, JSON_UNESCAPED_UNICODE);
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
                WHERE deleted_at IS NULL AND (name LIKE ? OR phone LIKE ? OR car_info LIKE ? OR plate LIKE ? OR notes LIKE ? OR card_number LIKE ?)
                ORDER BY entry_time DESC LIMIT 100";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssss", $searchWildcard, $searchWildcard, $searchWildcard, $searchWildcard, $searchWildcard, $searchWildcard);
        $stmt->execute();
        $result = $stmt->get_result();
        $results = [];
        while ($row = $result->fetch_assoc()) $results[] = $row;
        $stmt->close();
        echo json_encode($results, JSON_UNESCAPED_UNICODE);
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
            echo json_encode($result->fetch_assoc(), JSON_UNESCAPED_UNICODE);
            $stmt->close();
        } else {
            echo json_encode(null, JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    // occupied cards
    if (isset($_GET['action']) && $_GET['action'] === 'fetch_occupied_cards') {
        header('Content-Type: application/json');
        // کارت‌های فعال از رکوردهای فعال و حذف‌نشده مراجعین خوانده می‌شوند تا
        // قفسه همیشه با جدول مراجعین هم‌خوان باشد. سابقه امروز از card_assignments
        // می‌آید و هرگز جای کارت فعال را نمی‌گیرد.
        $byCard = [];

        $activeStmt = $conn->prepare("SELECT id, name, phone, plate, car_info, card_number, entry_time,
                                             exit_time, payment_method, paid_amount, carwash_status
                                      FROM visitors
                                      WHERE deleted_at IS NULL
                                        AND exit_time IS NULL
                                        AND card_number IS NOT NULL
                                        AND TRIM(card_number) <> ''
                                      ORDER BY id DESC");
        $activeStmt->execute();
        $activeResult = $activeStmt->get_result();
        while ($row = $activeResult->fetch_assoc()) {
            $key = app_normalize_card_number($row['card_number'] ?? '');
            if ($key === null || $key === '') {
                continue;
            }
            $row['card_number'] = $key;
            if (!isset($byCard[$key])) {
                $byCard[$key] = $row;
            }
        }
        $activeStmt->close();

        $historyStmt = $conn->prepare("SELECT id, name, phone, plate, car_info, card_number, entry_time,
                                              exit_time, payment_method, paid_amount, carwash_status
                                       FROM card_assignments
                                       WHERE card_number IS NOT NULL AND card_number <> ''
                                         AND exit_time IS NOT NULL
                                         AND assigned_date = CURDATE()
                                       ORDER BY entry_time DESC, id DESC");
        $historyStmt->execute();
        $historyResult = $historyStmt->get_result();
        while ($row = $historyResult->fetch_assoc()) {
            $key = app_normalize_card_number($row['card_number'] ?? '');
            if ($key === null || $key === '') {
                continue;
            }
            if (isset($byCard[$key])) {
                continue;
            }
            $row['card_number'] = $key;
            $byCard[$key] = $row;
        }
        $historyStmt->close();

        $cards = array_values($byCard);
        usort($cards, static function (array $a, array $b): int {
            $aKey = (string) ($a['card_number'] ?? '');
            $bKey = (string) ($b['card_number'] ?? '');
            $aNum = ctype_digit($aKey) ? (int) $aKey : PHP_INT_MAX;
            $bNum = ctype_digit($bKey) ? (int) $bKey : PHP_INT_MAX;
            if ($aNum !== $bNum) {
                return $aNum <=> $bNum;
            }
            return strcmp($aKey, $bKey);
        });

        echo json_encode(['status' => 'success', 'cards' => $cards], JSON_UNESCAPED_UNICODE);
        exit();
    }

    // تاریخچه یک شماره کارت — فقط امروز، به‌همراه کارت‌هایی که از روزهای قبل باز مانده‌اند
    if (isset($_GET['action']) && $_GET['action'] === 'get_card_history') {
        header('Content-Type: application/json');
        $card = app_normalize_card_number($_GET['card_number'] ?? '');
        if ($card === null || $card === '') {
            echo json_encode(['status' => 'error', 'message' => 'شماره کارت معتبر نیست'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        // از جدول تاریخچه خوانده می‌شود تا صاحبان قبلی که کارت را تحویل داده‌اند هم بیایند.
        // ردیف باز فقط وقتی نمایش داده می‌شود که همان مراجع هنوز فعال و صاحب همین کارت باشد.
        $sql = "SELECT ca.id, ca.name, ca.phone, ca.car_info, ca.plate, ca.payment_method,
                       ca.paid_amount, ca.card_number, ca.entry_time, ca.exit_time, ca.assigned_date,
                       ca.carwash_status
                FROM card_assignments ca
                LEFT JOIN visitors v ON v.id = ca.visitor_id
                WHERE TRIM(ca.card_number) = ?
                  AND (ca.assigned_date = CURDATE() OR ca.exit_time IS NULL)
                  AND (
                      ca.exit_time IS NOT NULL
                      OR (
                          v.id IS NOT NULL
                          AND v.deleted_at IS NULL
                          AND v.exit_time IS NULL
                          AND v.card_number IS NOT NULL
                          AND TRIM(v.card_number) = TRIM(ca.card_number)
                      )
                  )
                ORDER BY ca.entry_time DESC, ca.id DESC
                LIMIT 100";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('s', $card);
        $stmt->execute();
        $result = $stmt->get_result();
        $history = [];
        while ($row = $result->fetch_assoc()) {
            $history[] = $row;
        }
        $stmt->close();
        echo json_encode([
            'status' => 'success',
            'card_number' => $card,
            'data' => $history
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    // check_card_availability
    if (isset($_GET['action']) && $_GET['action'] === 'check_card_availability') {
        header('Content-Type: application/json');
        $card_number = app_normalize_card_number($_GET['card_number'] ?? '');
        $current_id = isset($_GET['current_id']) ? (int) $_GET['current_id'] : 0;
        if ($card_number === null || $card_number === '') {
            echo json_encode(['available' => true], JSON_UNESCAPED_UNICODE);
            exit();
        }
        $stmt = $conn->prepare("SELECT id FROM visitors WHERE TRIM(card_number) = ? AND exit_time IS NULL AND id != ? AND deleted_at IS NULL LIMIT 1");
        $stmt->bind_param("si", $card_number, $current_id);
        $stmt->execute();
        $result = $stmt->get_result();
        echo json_encode(['available' => $result->num_rows === 0], JSON_UNESCAPED_UNICODE);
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
        echo json_encode(['status' => 'success', 'data' => $history], JSON_UNESCAPED_UNICODE);
        exit();
    }

    // carwash alerts
    if (isset($_GET['action']) && $_GET['action'] === 'get_carwash_alerts') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'data' => getCarwashAlerts($conn)], JSON_UNESCAPED_UNICODE);
        exit();
    }
    if (isset($_GET['action']) && $_GET['action'] === 'get_carwash_alerts_html') {
        header('Content-Type: text/html; charset=utf-8');
        renderCarwashAlertsSection(getCarwashAlerts($conn));
        exit();
    }
}

?>
