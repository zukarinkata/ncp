<?php
if (!defined('ACCESS_CHECK')) { die('Direct access not allowed'); }

/**
 * تابع تولید ورژن خودکار بر اساس زمان آخرین تغییر فایل
 * خروجی: تاریخ و ساعت شمسی به فرمت انگلیسی (مثال: 140305211530)
 */
function get_auto_version($file_path) {
    // مسیر کامل فایل در سرور را می‌سازد
    $absolute_path = __DIR__ . '/' . $file_path;
    
    if (file_exists($absolute_path)) {
        // دریافت زمان آخرین ذخیره (ویرایش) فایل
        $timestamp = filemtime($absolute_path);
        
        // تبدیل تایم‌استمپ به تاریخ و ساعت شمسی متصل به هم
        // از پارامتر 'en' استفاده شده تا اعداد انگلیسی تولید شوند که برای URL استانداردتر است
        return jdate('YmdHi', $timestamp, '', 'Asia/Tehran', 'en');
    }
    
    // در صورتی که فایل پیدا نشد، یک عدد تصادفی یا پیش‌فرض برمی‌گرداند
    return '1.0.0';
}
?>
