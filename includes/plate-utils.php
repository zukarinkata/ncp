<?php
if (!defined('ACCESS_CHECK')) { die('Direct access not allowed'); }

/**
 * Normalize a plate string by removing separators, dropping the
 * "ایران" / "IRAN" country segment and converting Persian/Arabic digits to English.
 * Example: "56ب452 ایران 66" -> "66ب45256"
 */
function normalizePlate($plate) {
    $plate = trim((string) $plate);
    if ($plate === '') return '';

    $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $plate = str_replace($persian, $english, $plate);
    $plate = str_replace($arabic, $english, $plate);

    // Drop the country segment (ایران / ايران / IRAN / IR)
    $plate = preg_replace('/(ایران|ايران|IRAN|Iran|iran)/u', '', $plate);

    return preg_replace('/[-\s_\x{200c}\x{200e}\x{200f}]/u', '', $plate);
}

/**
 * Split a normalized plate into its four meaningful parts.
 * Returns ['left' => '66', 'letter' => 'ب', 'middle' => '452', 'right' => '56']
 * or null when the plate is not recognized.
 */
function parsePlateParts($plateStr) {
    $clean = normalizePlate($plateStr);
    if ($clean === '') return null;

    // Pattern: 2 digits + letter + 3 digits + 2 digits (e.g., 35ه15733)
    if (preg_match('/^(\d{2})(\D)(\d{3})(\d{2})$/u', $clean, $m)) {
        return ['left' => $m[1], 'letter' => $m[2], 'middle' => $m[3], 'right' => $m[4]];
    }

    // Pattern: 3 digits + 2 digits + letter + 2 digits (e.g., 15733ه35)
    if (preg_match('/^(\d{3})(\d{2})(\D)(\d{2})$/u', $clean, $m)) {
        return ['left' => $m[4], 'letter' => $m[3], 'middle' => $m[1], 'right' => $m[2]];
    }

    return null;
}

/**
 * Build a normalized plate value for SQL comparison. The stored column may
 * contain separators, Persian digits and an "ایران" segment, so wrap the plate
 * column in SQL_REMOVED_PLATE_SQL before comparing with the result of this call.
 */
function plateSqlSearchValue($plateStr) {
    return normalizePlate($plateStr);
}

/**
 * SQL expression that normalizes a plate column the same way normalizePlate()
 * does: separators are stripped and the "ایران" segment is dropped.
 * Use it in a WHERE clause against the prepared value from plateSqlSearchValue().
 */
function plateSqlNormalizedColumn($column = 'plate') {
    $col = preg_replace('/[^A-Za-z0-9_.]/', '', $column);
    if ($col === '') $col = 'plate';
    return "REPLACE(REPLACE(REPLACE(REPLACE($col, '-', ''), ' ', ''), '_', ''), 'ایران', '')";
}

/**
 * Standardize plate format to XXYNNN-NN (Iran standard format)
 * Accepts any order, separators are optional and an optional "ایران" segment
 * is ignored, e.g.:
 *   "56ب452 ایران 66" -> "66ب452-56"
 *   "۳۵ه۱۵۷-۳۳"       -> "35ه157-33"
 */
function standardizePlate($plateStr) {
    $plateStr = trim((string) $plateStr);
    if ($plateStr === '') return '';

    $parts = parsePlateParts($plateStr);
    if ($parts) {
        return $parts['left'] . $parts['letter'] . $parts['middle'] . '-' . $parts['right'];
    }

    return normalizePlate($plateStr);
}

/**
 * Split plate into 8 cells for display: [d1, d2, letter, d3, d4, d5, d6, d7]
 * Used for the visual plate input display
 */
function splitPlateToCells($plateStr) {
    $cells = array('', '', '', '', '', '', '', '');
    if (empty($plateStr)) return $cells;

    $parts = parsePlateParts($plateStr);
    if (!$parts) return $cells;

    return array(
        $parts['left'][0], $parts['left'][1],
        $parts['letter'],
        $parts['middle'][0], $parts['middle'][1], $parts['middle'][2],
        $parts['right'][0], $parts['right'][1]
    );
}

/**
 * Format plate for Excel export with RTL markers
 */
function formatPlateForExcel($plateStr) {
    if (empty($plateStr)) return '';

    $parts = parsePlateParts($plateStr);
    if ($parts) {
        $lro = "\xE2\x80\xAD"; // Left-to-right override
        $pdf = "\xE2\x80\xAC"; // Pop directional formatting
        return $lro . $parts['left'] . " " . $parts['letter'] . " " . $parts['middle'] . " - " . $parts['right'] . $pdf;
    }

    return trim((string) $plateStr);
}

/**
 * Render Iranian plate as HTML with styled boxes
 * Used in frontend display
 */
function renderPlateHtml($plateStr) {
    if (empty($plateStr)) return '';

    $parts = parsePlateParts($plateStr);
    if ($parts) {
        return '<div class="plate-container">'
            . '<div class="plate-box">' . htmlspecialchars($parts['left']) . '</div>'
            . '<div class="plate-box plate-letter">' . htmlspecialchars($parts['letter']) . '</div>'
            . '<div class="plate-box">' . htmlspecialchars($parts['middle']) . '</div>'
            . '<div class="plate-box plate-iran">' . htmlspecialchars($parts['right']) . '</div>'
            . '</div>';
    }

    return htmlspecialchars(trim((string) $plateStr));
}
