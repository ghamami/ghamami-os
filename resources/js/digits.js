const PERSIAN = '۰۱۲۳۴۵۶۷۸۹';
const ARABIC = '٠١٢٣٤٥٦٧٨٩';

/** لاتین → فارسی (نمایش) */
export function faDigits(value) {
    return String(value ?? '').replace(/\d/g, (d) => PERSIAN[d]);
}

/** فارسی/عربی → لاتین (ورودی و جستجو) */
export function enDigits(value) {
    return String(value ?? '')
        .replace(/[۰-۹]/g, (d) => PERSIAN.indexOf(d))
        .replace(/[٠-٩]/g, (d) => ARABIC.indexOf(d));
}

/** نرمال‌سازی برای جستجو: ارقام، «ی/ک» عربی، حروف کوچک */
export function normalizeText(value) {
    return enDigits(value)
        .replace(/ي/g, 'ی')
        .replace(/ك/g, 'ک')
        .toLowerCase()
        .trim();
}
