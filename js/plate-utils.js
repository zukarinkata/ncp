// Plate utilities for JavaScript - shared across the application

/**
 * Convert Persian/Arabic digits to English digits
 */
function toEnglishDigits(str) {
    if (!str) return '';
    return String(str)
        .replace(/[\u06F0-\u06F9]/g, d => String(d.charCodeAt(0) - 0x06F0))
        .replace(/[\u0660-\u0669]/g, d => String(d.charCodeAt(0) - 0x0660));
}

/**
 * Convert English digits to Persian digits
 */
function toPersianDigits(str) {
    if (!str) return '';
    return String(str).replace(/\d/g, d => String.fromCharCode(0x06F0 + Number(d)));
}

/**
 * Normalize a VIP card number: Persian/Arabic digits to English, remove
 * spaces/formatting characters and leading zeros.
 */
function normalizeCardNumber(value) {
    if (value === null || value === undefined) return '';
    let text = toEnglishDigits(String(value)).trim();
    text = text.replace(/[\s\u200c\u200e\u200f]+/g, '');
    if (/^\d+$/.test(text)) {
        text = text.replace(/^0+(?=\d)/, '');
    }
    return text;
}

/**
 * Normalize a plate string by removing separators ("-", spaces, "_") and the
 * "ایران" / "IRAN" segment, and by converting Persian/Arabic digits to English.
 * Example: "56ب452 ایران 66" -> "66ب45256"
 */
function normalizePlate(plate) {
    if (!plate) return '';
    let text = toEnglishDigits(plate).trim();
    // Drop the country segment (ایران / ایران / IRAN / IR)
    text = text.replace(/(ایران|ايران|IRAN|Iran|iran|I\.R\.IRAN)/g, '');
    return text.replace(/[-_\s\u200c\u200f\u200e]/g, '');
}

/**
 * Split a normalized plate into its four meaningful parts.
 * Returns { left: '66', letter: 'ب', middle: '452', right: '56' } of a car
 * whose standard (Iran) format is left+letter+middle-right, or null.
 */
function parsePlateParts(plateStr) {
    const clean = normalizePlate(plateStr);
    if (!clean) return null;

    // Pattern: 2 digits + letter + 3 digits + 2 digits (e.g., 35ه15733)
    let m = clean.match(/^(\d{2})(\D)(\d{3})(\d{2})$/u);
    if (m) {
        return { left: m[1], letter: m[2], middle: m[3], right: m[4] };
    }

    // Pattern: 3 digits + 2 digits + letter + 2 digits (e.g., 15733ه35)
    m = clean.match(/^(\d{3})(\d{2})(\D)(\d{2})$/u);
    if (m) {
        return { left: m[4], letter: m[3], middle: m[1], right: m[2] };
    }

    return null;
}

/**
 * Standardize plate format to XXYNNN-NN (Iran standard format)
 * Accepts any order, with or without separators and with an optional
 * "ایران" suffix, e.g.:
 *   "56ب452 ایران 66" -> "66ب452-56"
 *   "۳۵ه۱۵۷-۳۳"       -> "35ه157-33"
 */
function standardizePlate(plateStr) {
    if (!plateStr) return '';

    const parts = parsePlateParts(plateStr);
    if (parts) {
        return parts.left + parts.letter + parts.middle + '-' + parts.right;
    }

    return normalizePlate(plateStr);
}

/**
 * Split plate into parts for display: [d1, d2, letter, d3, d4, d5, d6, d7]
 * Used for the visual plate input display
 */
function splitPlateToCells(plateStr) {
    const cells = ['', '', '', '', '', '', '', ''];
    if (!plateStr) return cells;

    const parts = parsePlateParts(plateStr);
    if (!parts) return cells;

    return [
        parts.left[0], parts.left[1],
        parts.letter,
        parts.middle[0], parts.middle[1], parts.middle[2],
        parts.right[0], parts.right[1]
    ];
}

/**
 * Render Iranian plate as HTML with styled boxes
 * Used in frontend display
 */
function renderPlateHtml(plateStr) {
    if (!plateStr) return '';

    const parts = parsePlateParts(plateStr);
    if (parts) {
        return `<div class="plate-container">
            <div class="plate-box">${escapeHTML(parts.left)}</div>
            <div class="plate-box plate-letter">${escapeHTML(parts.letter)}</div>
            <div class="plate-box">${escapeHTML(parts.middle)}</div>
            <div class="plate-box plate-iran">${escapeHTML(parts.right)}</div>
        </div>`;
    }

    return escapeHTML(String(plateStr).trim());
}

/**
 * Format plate for display (alias for renderPlateHtml)
 */
function formatIranianPlate(plateStr) {
    return renderPlateHtml(plateStr);
}

/**
 * Standardize the value of a plate <input> in place (used on blur).
 */
function standardizePlateInput(input) {
    if (!input || typeof input.value !== 'string') return;
    const standardized = standardizePlate(input.value);
    if (standardized && standardized !== input.value) {
        input.value = standardized;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }
}

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        toEnglishDigits,
        toPersianDigits,
        normalizeCardNumber,
        normalizePlate,
        parsePlateParts,
        standardizePlate,
        splitPlateToCells,
        renderPlateHtml,
        formatIranianPlate,
        standardizePlateInput
    };
}

// Make available globally
window.NCPPlateUtils = {
    toEnglishDigits,
    toPersianDigits,
    normalizeCardNumber,
    normalizePlate,
    parsePlateParts,
    standardizePlate,
    splitPlateToCells,
    renderPlateHtml,
    formatIranianPlate,
    standardizePlateInput
};
