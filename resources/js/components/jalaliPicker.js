/**
 * انتخابگر تاریخ و زمان شمسی فارسی (بدون خروجی [object Object])
 * مقدار خروجی روی input مخفی: YYYY-MM-DDTHH:mm یا YYYY-MM-DD
 */
const J_MONTHS = [
    'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
    'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'
];

function div(a, b) { return Math.floor(a / b); }
function mod(a, b) { return a - Math.floor(a / b) * b; }

function jalaliToGregorian(jy, jm, jd) {
    jy = parseInt(jy, 10);
    jm = parseInt(jm, 10);
    jd = parseInt(jd, 10);
    const jy1597 = jy - 979;
    const jm1 = jm - 1;
    const jd1 = jd - 1;
    let jDayNo = 365 * jy1597 + div(jy1597, 33) * 8 + div(mod(jy1597, 33) + 3, 4);
    for (let i = 0; i < jm1; ++i) {
        jDayNo += (i < 6) ? 31 : 30;
    }
    jDayNo += jd1;

    let gDayNo = jDayNo + 79;
    let gy = 1600 + 400 * div(gDayNo, 146097);
    gDayNo = mod(gDayNo, 146097);

    let leap = true;
    if (gDayNo >= 36525) {
        gDayNo--;
        gy += 100 * div(gDayNo, 36524);
        gDayNo = mod(gDayNo, 36524);
        if (gDayNo >= 365) gDayNo++;
        else leap = false;
    }

    gy += 4 * div(gDayNo, 1461);
    gDayNo = mod(gDayNo, 1461);

    if (gDayNo >= 366) {
        leap = false;
        gDayNo--;
        gy += div(gDayNo, 365);
        gDayNo = mod(gDayNo, 365);
    }

    const salA = [0, 31, (leap ? 29 : 28), 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    let gm = 0;
    for (; gm < 13 && gDayNo >= salA[gm]; gm++) {
        gDayNo -= salA[gm];
    }
    const gd = gDayNo + 1;
    return { gy, gm, gd };
}

function gregorianToJalali(gy, gm, gd) {
    gy = parseInt(gy, 10);
    gm = parseInt(gm, 10);
    gd = parseInt(gd, 10);
    const gDaysInMonth = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    const jDaysInMonth = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29];

    let gy2 = gy - 1600;
    let gm2 = gm - 1;
    let gd2 = gd - 1;

    let gDayNo = 365 * gy2 + div(gy2 + 3, 4) - div(gy2 + 99, 100) + div(gy2 + 399, 400);
    for (let i = 0; i < gm2; ++i) gDayNo += gDaysInMonth[i];
    if (gm2 > 1 && ((gy % 4 === 0 && gy % 100 !== 0) || (gy % 400 === 0))) gDayNo++;
    gDayNo += gd2;

    let jDayNo = gDayNo - 79;
    const jNp = div(jDayNo, 12053);
    jDayNo = mod(jDayNo, 12053);

    let jy = 979 + 33 * jNp + 4 * div(jDayNo, 1461);
    jDayNo = mod(jDayNo, 1461);

    if (jDayNo >= 366) {
        jy += div(jDayNo - 1, 365);
        jDayNo = mod(jDayNo - 1, 365);
    }

    let jm = 0;
    for (; jm < 11 && jDayNo >= jDaysInMonth[jm]; ++jm) {
        jDayNo -= jDaysInMonth[jm];
    }
    const jd = jDayNo + 1;
    return { jy, jm: jm + 1, jd };
}

function jalaliMonthDays(jy, jm) {
    jm = parseInt(jm, 10);
    if (jm <= 6) return 31;
    if (jm <= 11) return 30;
    const g = jalaliToGregorian(jy, 12, 29);
    const nextG = jalaliToGregorian(jy, 12, 30);
    return nextG.gd === 30 ? 30 : 29;
}

export default (config = {}) => ({
    withTime: !!config.withTime,
    open: false,
    jy: 1405,
    jm: 9,
    jd: 8,
    hour: '10',
    minute: '00',
    months: J_MONTHS,
    years: Array.from({ length: 15 }, (_, i) => 1398 + i),
    hours: Array.from({ length: 24 }, (_, i) => String(i).padStart(2, '0')),
    minutes: ['00', '15', '30', '45'],
    displayValue: '',

    init() {
        const now = new Date();
        const jNow = gregorianToJalali(now.getFullYear(), now.getMonth() + 1, now.getDate());
        this.jy = jNow.jy;
        this.jm = jNow.jm;
        this.jd = jNow.jd;
        this.syncFromInitial(config.value || '');
    },

    syncFromInitial(val) {
        if (!val || typeof val !== 'string') {
            this.displayValue = '';
            return;
        }
        const parts = val.split('T');
        const datePart = parts[0];
        const timePart = parts[1] || '10:00';
        const dSegs = datePart.split('-');
        if (dSegs.length === 3) {
            const j = gregorianToJalali(Number(dSegs[0]), Number(dSegs[1]), Number(dSegs[2]));
            this.jy = j.jy;
            this.jm = j.jm;
            this.jd = j.jd;
        }
        const tSegs = timePart.split(':');
        this.hour = String(tSegs[0] || '10').padStart(2, '0');
        this.minute = String(tSegs[1] || '00').padStart(2, '0');
        this.updateDisplay();
    },

    get daysCount() {
        return jalaliMonthDays(this.jy, this.jm);
    },

    pickDay(day) {
        this.jd = day;
        const g = jalaliToGregorian(this.jy, this.jm, this.jd);
        const pad = (n) => String(n).padStart(2, '0');
        const isoDate = `${g.gy}-${pad(g.gm)}-${pad(g.gd)}`;
        const finalVal = this.withTime ? `${isoDate}T${pad(this.hour)}:${pad(this.minute)}` : isoDate;
        this.updateDisplay();
        if (this.$refs.hiddenInput) {
            this.$refs.hiddenInput.value = finalVal;
            this.$refs.hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
            this.$refs.hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
        }
        this.open = false;
    },

    updateDisplay() {
        const pad = (n) => String(n).padStart(2, '0');
        const mName = this.months[(this.jm || 1) - 1] || '';
        const base = `${this.jd} ${mName} ${this.jy}`;
        const full = this.withTime ? `${base} ساعت ${pad(this.hour)}:${pad(this.minute)}` : base;
        this.displayValue = window.faDigits ? window.faDigits(full) : full;
    },

    clearValue() {
        this.displayValue = '';
        if (this.$refs.hiddenInput) {
            this.$refs.hiddenInput.value = '';
            this.$refs.hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
            this.$refs.hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
        }
        this.open = false;
    },
});
