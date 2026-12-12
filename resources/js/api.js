import axios from 'axios';
import Alpine from 'alpinejs';

const FALLBACKS = {
    network: 'ارتباط با سرور برقرار نشد. اینترنت خود را بررسی کنید.',
    server: 'خطایی در سرور رخ داد. لطفاً دوباره تلاش کنید.',
    expired: 'نشست شما منقضی شده است. صفحه را دوباره بارگذاری کنید.',
};

/**
 * همه‌ی تعامل‌های پویا از همین تابع رد می‌شوند.
 * همیشه شیء { ok, message, data } برمی‌گرداند و هیچ‌وقت throw نمی‌کند.
 *
 *   const res = await api('post', '/agent/customers/5/status', { status_id: 3 });
 *   if (res.ok) { ... }
 *
 * opts.toast:
 *   true  (پیش‌فرض) → برای غیر-GET پیام موفق/ناموفق به‌صورت toast نشان داده می‌شود
 *   false           → toast نشان داده نمی‌شود (مثلاً Polling)
 */
export async function api(method, url, payload = {}, opts = {}) {
    const m = method.toLowerCase();
    const showToast = opts.toast !== false;
    const toast = () => Alpine.store('toast');

    try {
        const res = await axios.request({
            method: m,
            url,
            [m === 'get' ? 'params' : 'data']: payload,
            ...(opts.config || {}),
        });

        const body = normalize(res.data);

        if (showToast && m !== 'get' && body.message) {
            toast()[body.ok ? 'success' : 'error'](body.message);
        }

        return body;
    } catch (error) {
        const body = errorBody(error);

        if (error.response?.status === 401) {
            window.location.href = '/login';
        }

        if (showToast) {
            toast().error(body.message);
        }

        return body;
    }
}

function normalize(data) {
    if (data && typeof data === 'object' && 'ok' in data) {
        return { ok: !!data.ok, message: data.message ?? '', data: data.data ?? null };
    }
    return { ok: true, message: '', data };
}

function errorBody(error) {
    if (!error.response) {
        return { ok: false, message: FALLBACKS.network, data: null };
    }

    const { status, data } = error.response;

    if (data && typeof data === 'object' && data.errors) {
        return {
            ok: false,
            message: data.message || FALLBACKS.server,
            data: { errors: data.errors },
        };
    }

    if (data && typeof data === 'object' && 'ok' in data) {
        return { ok: false, message: data.message || FALLBACKS.server, data: data.data ?? null };
    }

    return {
        ok: false,
        message: status === 419 ? FALLBACKS.expired : FALLBACKS.server,
        data: null,
    };
}
