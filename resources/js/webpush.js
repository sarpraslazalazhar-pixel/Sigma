const BANNER_DISMISSED_KEY = 'sigma_push_banner_dismissed_v1';

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);

    for (let i = 0; i < rawData.length; i += 1) {
        outputArray[i] = rawData.charCodeAt(i);
    }

    return outputArray;
}

function arrayBufferToBase64Url(buffer) {
    if (!buffer) {
        return '';
    }
    const bytes = new Uint8Array(buffer);
    let binary = '';
    for (let i = 0; i < bytes.byteLength; i += 1) {
        binary += String.fromCharCode(bytes[i]);
    }

    return window.btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
}

function isBannerDismissed() {
    try {
        return window.localStorage.getItem(BANNER_DISMISSED_KEY) === '1';
    } catch (_err) {
        return false;
    }
}

const state = {
    initialized: false,
    initializing: false,
    supported: false,
    secureContext: Boolean(window.isSecureContext),
    serverEnabled: false,
    permission: typeof Notification !== 'undefined' ? Notification.permission : 'unsupported',
    subscribed: false,
    subscriptionCount: 0,
    publicKey: null,
    unreadCount: 0,
    pendingActionCount: 0,
    bannerDismissed: isBannerDismissed(),
    busy: false,
    error: null,
};

let swRegistration = null;
let listenersBound = false;
let baseTitle = '';

function captureBaseTitle() {
    const clean = (document.title || 'SIGMA: LAZ Al-Azhar').replace(/^\(\d+\)\s*/, '').trim();
    baseTitle = clean || 'SIGMA: LAZ Al-Azhar';
}

function emitState() {
    window.dispatchEvent(new CustomEvent('sigma-push-state', {
        detail: { ...state },
    }));
}

function computeSupported() {
    return (
        typeof window !== 'undefined' &&
        'Notification' in window &&
        'serviceWorker' in navigator &&
        'PushManager' in window
    );
}

async function fetchConfig() {
    const response = await fetch('/push/config', {
        method: 'GET',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
    });

    if (!response.ok) {
        throw new Error(`Gagal memuat konfigurasi notifikasi (${response.status}).`);
    }

    return response.json();
}

async function postSubscription(subscription) {
    const p256dh = arrayBufferToBase64Url(subscription.getKey('p256dh'));
    const auth = arrayBufferToBase64Url(subscription.getKey('auth'));

    if (!p256dh || !auth) {
        throw new Error('Kunci enkripsi browser tidak lengkap.');
    }

    const encodings = Array.isArray(PushManager.supportedContentEncodings)
        ? PushManager.supportedContentEncodings
        : ['aes128gcm'];
    const contentEncoding = encodings.includes('aes128gcm') ? 'aes128gcm' : (encodings[0] || 'aes128gcm');

    const response = await fetch('/push/subscribe', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify({
            endpoint: subscription.endpoint,
            keys: { p256dh, auth },
            content_encoding: contentEncoding,
        }),
    });

    if (!response.ok) {
        const errData = await response.json().catch(() => ({}));
        throw new Error(errData.message || 'Gagal menyimpan langganan notifikasi.');
    }

    return response.json();
}

async function deleteServerSubscription(endpoint = null) {
    const response = await fetch('/push/subscribe', {
        method: 'DELETE',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify(endpoint ? { endpoint } : {}),
    });

    if (!response.ok) {
        throw new Error('Gagal menonaktifkan langganan notifikasi di server.');
    }

    return response.json();
}

async function ensureRegistration() {
    if (!state.supported || !state.secureContext) {
        return null;
    }

    if (!swRegistration) {
        swRegistration = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
    }

    await navigator.serviceWorker.ready;
    return swRegistration;
}

const SigmaPush = {
    async init() {
        if (state.initializing) {
            return this.getState();
        }

        state.initializing = true;
        state.supported = computeSupported();
        state.secureContext = Boolean(window.isSecureContext);
        state.permission = typeof Notification !== 'undefined' ? Notification.permission : 'unsupported';
        state.bannerDismissed = isBannerDismissed();
        state.error = null;

        captureBaseTitle();

        if (!listenersBound) {
            listenersBound = true;
            document.addEventListener('livewire:navigated', () => {
                captureBaseTitle();
                const domBadge = Number.parseInt(document.body?.dataset?.sigmaBadge ?? '', 10);
                if (!Number.isNaN(domBadge)) {
                    this.updateBadges(domBadge);
                } else {
                    this.updateBadges(Math.max(state.pendingActionCount, state.unreadCount));
                }
                emitState();
            });
            window.addEventListener('sigma-badge-updated', (event) => {
                const detail = event.detail || {};
                const unread = Number(detail.unread ?? state.unreadCount) || 0;
                const pending = Number(detail.pending ?? state.pendingActionCount) || 0;
                state.unreadCount = unread;
                state.pendingActionCount = pending;
                this.updateBadges(Math.max(pending, unread));
            });
        }

        try {
            const cfg = await fetchConfig();
            state.serverEnabled = Boolean(cfg.enabled);
            state.publicKey = cfg.public_key || null;
            state.subscriptionCount = Number(cfg.subscription_count || 0);
            state.unreadCount = Number(cfg.unread_count || 0);
            state.pendingActionCount = Number(cfg.pending_action_count || 0);

            this.updateBadges(Math.max(state.pendingActionCount, state.unreadCount));

            if (state.supported && state.secureContext && state.serverEnabled && state.publicKey) {
                const reg = await ensureRegistration();
                if (reg && state.permission === 'granted') {
                    const sub = await reg.pushManager.getSubscription();
                    if (sub) {
                        const synced = await postSubscription(sub);
                        state.subscribed = true;
                        state.subscriptionCount = Number(synced.subscription_count ?? state.subscriptionCount ?? 1);
                    } else {
                        state.subscribed = false;
                    }
                } else {
                    state.subscribed = false;
                }
            } else {
                state.subscribed = false;
            }
        } catch (err) {
            state.error = err?.message || 'Gagal menginisialisasi notifikasi browser.';
        } finally {
            state.initialized = true;
            state.initializing = false;
            emitState();
        }

        return this.getState();
    },

    getState() {
        return { ...state };
    },

    async enable() {
        state.busy = true;
        state.error = null;
        emitState();

        try {
            state.supported = computeSupported();
            state.secureContext = Boolean(window.isSecureContext);

            if (!state.supported) {
                throw new Error('Browser ini tidak mendukung Web Push Notification.');
            }
            if (!state.secureContext) {
                throw new Error('Notifikasi background memerlukan koneksi aman (HTTPS atau localhost).');
            }

            if (!state.publicKey) {
                const cfg = await fetchConfig();
                state.serverEnabled = Boolean(cfg.enabled);
                state.publicKey = cfg.public_key || null;
            }

            if (!state.publicKey) {
                throw new Error('Kunci VAPID server belum tersedia.');
            }

            const permission = await Notification.requestPermission();
            state.permission = permission;

            if (permission !== 'granted') {
                throw new Error(
                    permission === 'denied'
                        ? 'Izin notifikasi diblokir oleh browser. Aktifkan melalui ikon gembok di bilah alamat.'
                        : 'Izin notifikasi belum diberikan.'
                );
            }

            const reg = await ensureRegistration();
            if (!reg) {
                throw new Error('Service Worker gagal didaftarkan.');
            }

            let sub = await reg.pushManager.getSubscription();
            if (sub && sub.options?.applicationServerKey) {
                const existingKey = arrayBufferToBase64Url(sub.options.applicationServerKey);
                if (existingKey && existingKey !== state.publicKey) {
                    await sub.unsubscribe();
                    sub = null;
                }
            }

            if (!sub) {
                const subscribeOptions = {
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(state.publicKey),
                };

                try {
                    sub = await reg.pushManager.subscribe(subscribeOptions);
                } catch (subErr) {
                    if (subErr?.name === 'InvalidStateError') {
                        const staleSub = await reg.pushManager.getSubscription();
                        if (staleSub) {
                            await staleSub.unsubscribe();
                        }
                        sub = await reg.pushManager.subscribe(subscribeOptions);
                    } else {
                        throw subErr;
                    }
                }
            }

            const res = await postSubscription(sub);
            state.subscribed = true;
            state.subscriptionCount = Number(res.subscription_count || 1);
            state.bannerDismissed = true;
            try {
                window.localStorage.setItem(BANNER_DISMISSED_KEY, '1');
            } catch (_err) {
                // ignore storage failure
            }

            window.dispatchEvent(new CustomEvent('notify', {
                detail: { type: 'success', message: 'Notifikasi browser berhasil diaktifkan.' },
            }));
        } catch (err) {
            state.error = err?.message || 'Gagal mengaktifkan notifikasi browser.';
            window.dispatchEvent(new CustomEvent('notify', {
                detail: { type: 'error', message: state.error },
            }));
        } finally {
            state.busy = false;
            emitState();
        }

        return this.getState();
    },

    async disable() {
        state.busy = true;
        state.error = null;
        emitState();

        try {
            let endpoint = null;
            if (state.supported && state.secureContext) {
                const reg = await ensureRegistration();
                const sub = reg ? await reg.pushManager.getSubscription() : null;
                if (sub) {
                    endpoint = sub.endpoint;
                    await sub.unsubscribe();
                }
            }

            const res = await deleteServerSubscription(endpoint);
            state.subscribed = false;
            state.subscriptionCount = Number(res.subscription_count || 0);

            window.dispatchEvent(new CustomEvent('notify', {
                detail: { type: 'info', message: 'Notifikasi browser pada perangkat ini dinonaktifkan.' },
            }));
        } catch (err) {
            state.error = err?.message || 'Gagal menonaktifkan notifikasi browser.';
            window.dispatchEvent(new CustomEvent('notify', {
                detail: { type: 'error', message: state.error },
            }));
        } finally {
            state.busy = false;
            emitState();
        }

        return this.getState();
    },

    async sendTest() {
        state.error = null;

        if (!state.subscribed && state.supported && state.secureContext && state.permission !== 'denied') {
            await this.enable();
            if (!state.subscribed) {
                return { ok: false, message: state.error || 'Notifikasi browser belum diaktifkan.' };
            }
        }

        state.busy = true;
        emitState();

        try {
            const response = await fetch('/push/test', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.ok) {
                throw new Error(data.message || 'Gagal mengirim tes notifikasi.');
            }

            window.dispatchEvent(new CustomEvent('notify', {
                detail: { type: 'success', message: data.message || 'Tes notifikasi dikirim.' },
            }));

            return data;
        } catch (err) {
            state.error = err?.message || 'Gagal mengirim tes notifikasi.';
            window.dispatchEvent(new CustomEvent('notify', {
                detail: { type: 'error', message: state.error },
            }));

            return { ok: false, message: state.error };
        } finally {
            state.busy = false;
            emitState();
        }
    },

    updateBadges(count) {
        const numericCount = Math.max(0, Number.parseInt(String(count ?? 0), 10) || 0);
        captureBaseTitle();

        document.title = numericCount > 0 ? `(${numericCount}) ${baseTitle}` : baseTitle;

        if (typeof navigator !== 'undefined') {
            if (numericCount > 0 && typeof navigator.setAppBadge === 'function') {
                Promise.resolve(navigator.setAppBadge(numericCount)).catch(() => {});
            } else if (numericCount === 0 && typeof navigator.clearAppBadge === 'function') {
                Promise.resolve(navigator.clearAppBadge()).catch(() => {});
            }
        }
    },

    dismissBanner() {
        state.bannerDismissed = true;
        try {
            window.localStorage.setItem(BANNER_DISMISSED_KEY, '1');
        } catch (_err) {
            // ignore storage failure
        }
        emitState();
    },
};

window.SigmaPush = SigmaPush;

export default SigmaPush;
