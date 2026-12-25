<?php
if (!defined('ACCESS_CHECK')) { die('Direct access not allowed'); }

require_once __DIR__ . '/plate-utils.php';

function convertToJalali($gregorianDateTime, $format = 'Y/m/d H:i:s') {
    if (!$gregorianDateTime || $gregorianDateTime == '0000-00-00 00:00:00') {
        return '';
    }
    try {
        $timestamp = strtotime($gregorianDateTime);
        if ($timestamp === false) {
            error_log("Error converting Gregorian date to timestamp: " . $gregorianDateTime);
            return '';
        }
        return jdate($format, $timestamp, '', 'Asia/Tehran', 'fa');
    } catch (Exception $e) {
        error_log("Error in convertToJalali: " . $e->getMessage() . " for date: " . $gregorianDateTime);
        return '';
    }
}

function getCarwashAlerts($conn) {
    // Ensure connection is alive
    if (!$conn || $conn->connect_errno) {
        require_once __DIR__ . '/../config.php';
        $conn = $GLOBALS['conn'] ?? app_db_connect();
    }
    $sql = "SELECT id, name, car_info, plate, entry_time, notes, carwash_status, carwash_started_at, carwash_postponed_until, carwash_dismissed 
            FROM visitors 
            WHERE carwash_status = 'pending'
            AND exit_time IS NULL
            AND deleted_at IS NULL
            AND (carwash_dismissed = 0 OR carwash_dismissed IS NULL)
            AND (carwash_postponed_until IS NULL OR carwash_postponed_until <= NOW())
            ORDER BY carwash_started_at ASC, entry_time ASC";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();
    $alerts = [];
    while ($row = $result->fetch_assoc()) {
        $entryTime = strtotime($row['carwash_started_at'] ?: $row['entry_time']);
        if ($entryTime === false) {
            $entryTime = time();
        }
        $minutesElapsed = max(0, (time() - $entryTime) / 60);
        $minutes = (int) round($minutesElapsed);

        // هشدار از همان لحظه فعال شدن کارواش نمایش داده می‌شود؛
        // سطح و رنگ بر اساس زمان سپری‌شده تعیین می‌گردد، نه با پنهان‌کردن هشدار.
        if ($minutes >= 105) {
            $level = 4;
            $color = 'red';
            $message = 'بیش از ۱ ساعت و ۴۵ دقیقه - اقدام فوری لازم است';
        } elseif ($minutes >= 90) {
            $level = 3;
            $color = 'orange';
            $message = 'بیش از ۱ ساعت و ۳۰ دقیقه - بررسی نهایی لازم است';
        } elseif ($minutes >= 75) {
            $level = 2;
            $color = 'yellow';
            $message = 'بیش از ۱ ساعت و ۱۵ دقیقه - کارواش آماده نشده';
        } elseif ($minutes >= 60) {
            $level = 1;
            $color = 'green';
            $message = 'بیش از ۱ ساعت گذشته - آماده شدن کارواش را چک کنید';
        } elseif ($minutes >= 30) {
            $level = 1;
            $color = 'blue';
            $message = 'کارواش در جریان است - ' . $minutes . ' دقیقه گذشته';
        } else {
            $level = 0;
            $color = 'gray';
            $message = 'به کارواش ارسال شد - ' . $minutes . ' دقیقه گذشته';
        }

        $alerts[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'car_info' => $row['car_info'],
            'plate' => $row['plate'],
            'entry_time' => $row['entry_time'],
            'message' => $message,
            'level' => $level,
            'color' => $color,
            'minutes' => $minutes
        ];
    }
    $stmt->close();
    return $alerts;
}

function renderCarwashAlertsSection($alerts) {
    $count = count($alerts);
    $isActive = $count > 0;
    ?>
    <div id="carwash-alerts-section"
         class="carwash-dropdown<?php echo $isActive ? ' has-alerts' : ''; ?>"
         hx-get="index.php?action=get_carwash_alerts_html"
         hx-trigger="load, every 30s, refreshCarwashAlerts"
         hx-swap="outerHTML">
        <button class="carwash-dropdown-toggle" onclick="this.parentElement.classList.toggle('open')">
            <i class="fas fa-spray-can spark-icon"></i>
            <span>هشدار کارواش</span>
            <?php if ($count > 0): ?>
                <span class="carwash-badge"><?php echo $count; ?></span>
            <?php endif; ?>
            <i class="fas fa-chevron-down carwash-chevron"></i>
        </button>
        <div class="carwash-dropdown-menu">
            <?php if ($count === 0): ?>
                <div class="carwash-empty">هشدار فعالی وجود ندارد</div>
            <?php else: ?>
                <?php foreach ($alerts as $alert):
                    $confirmId = $alert['id'];
                    $levelColors = [
                        1 => 'level-green',
                        2 => 'level-yellow',
                        3 => 'level-orange',
                        4 => 'level-red'
                    ];
                    $levelClass = $levelColors[$alert['level']] ?? 'level-green';
                ?>
                    <div class="carwash-alert-item<?php echo $levelClass; ?>">
                        <div class="carwash-alert-info">
                            <span class="carwash-alert-name"><i class="fas fa-user"></i> <?php echo htmlspecialchars($alert['name'] ?: '-'); ?></span>
                            <span class="carwash-alert-car"><i class="fas fa-car"></i> <?php echo htmlspecialchars($alert['car_info'] ?: '-'); ?></span>
                            <span class="carwash-alert-plate"><i class="fas fa-address-card"></i> <?php echo htmlspecialchars($alert['plate'] ?: 'بدون پلاک'); ?></span>
                            <span class="carwash-alert-time"><i class="fas fa-clock"></i> <?php echo htmlspecialchars($alert['message']); ?></span>
                        </div>
                        <div class="carwash-alert-buttons">
                            <button class="btn-postpone" data-id="<?php echo htmlspecialchars((string)$confirmId); ?>" onclick="postponeCarwash(<?php echo (int)$confirmId; ?>)">
                                <i class="fas fa-clock"></i> تعویق ۳۰ دقیقه
                            </button>
                            <button class="btn-cancel-carwash" data-id="<?php echo htmlspecialchars((string)$confirmId); ?>" onclick="markCarwashCancel(<?php echo (int)$confirmId; ?>)">
                                <i class="fas fa-times"></i> لغو کارواش
                            </button>
                            <button class="btn-dismiss-alert" data-id="<?php echo htmlspecialchars((string)$confirmId); ?>" onclick="dismissCarwashAlert(<?php echo (int)$confirmId; ?>)">
                                <i class="fas fa-bell-slash"></i> لغو اعلان
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php
}
