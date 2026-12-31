(() => {
    'use strict';

    const boot = JSON.parse(document.getElementById('boot').textContent);
    const root = document.getElementById('app');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const APP_VERSION = '1.0.21';
    const PRIVACY_URL = 'https://www.freeprivacypolicy.com/live/e746b1e5-2f1f-40e0-a59b-6b28e20fca6f';
    const VIDEO_URL = 'https://firebasestorage.googleapis.com/v0/b/ar-rashi.appspot.com/o/onboarding.mp4?alt=media&token=e02d33bf-3141-4360-a9d9-26a8dcc16c64';
    const asset = (path) => `${boot.assets}/img/${path}`;

    const state = { token: null, userId: null, accounts: [], me: null, result: null };

    /* ---------- DOM ---------- */

    // Text is always added as text nodes, so names and questions cannot inject markup.
    function h(tag, props = {}, ...children) {
        const node = document.createElement(tag);
        for (const [key, value] of Object.entries(props || {})) {
            if (value === null || value === undefined || value === false) continue;
            if (key.startsWith('on')) node.addEventListener(key.slice(2), value);
            else if (key === 'class') node.className = value;
            else if (key === 'style') node.style.cssText = value;
            else node.setAttribute(key, value === true ? '' : value);
        }
        node.append(...children.flat().filter((child) => child !== null && child !== undefined && child !== false));
        return node;
    }

    const ICONS = {
        qr: 'M3 3h8v8H3V3zm2 2v4h4V5H5zm8-2h8v8h-8V3zm2 2v4h4V5h-4zM3 13h8v8H3v-8zm2 2v4h4v-4H5zm8-2h3v3h-3v-3zm5 0h3v3h-3v-3zm-5 5h3v3h-3v-3zm5 0h3v3h-3v-3zm-2.5-2.5h3v3h-3v-3z',
        account: 'M12 2a10 10 0 100 20 10 10 0 000-20zm0 4a3.5 3.5 0 110 7 3.5 3.5 0 010-7zm0 14c-2.5 0-4.7-1.3-6-3.2.1-2 4-3.1 6-3.1s5.9 1.1 6 3.100A7.2 7.2 0 0112 20z',
        book: 'M21 5c-1.100-.35-2.300-.5-3.500-.5-1.950 0-4.050.4-5.500 1.500-1.450-1.100-3.550-1.500-5.500-1.500S2.450 4.900 1 6v14.650c0 .25.25.5.500.5.100 0 .150-.05.25-.05C3.100 20.450 5.050 20 6.500 20c1.950 0 4.050.4 5.500 1.500 1.350-.850 3.800-1.500 5.500-1.500 1.650 0 3.350.3 4.750 1.050.100.050.150.050.25.050.25 0 .500-.25.500-.500V6c-.600-.450-1.250-.750-2-1zm0 13.500c-1.100-.350-2.300-.500-3.500-.500-1.700 0-4.150.650-5.500 1.500V8c1.350-.850 3.800-1.500 5.500-1.500 1.200 0 2.400.150 3.500.500z',
        trophy: 'M19 5h-2V3H7v2H5a2 2 0 00-2 2v1c0 2.550 1.920 4.630 4.390 4.940A5 5 0 0011 15.900V19H7v2h10v-2h-4v-3.100a5 5 0 003.610-2.960A5 5 0 0021 8V7a2 2 0 00-2-2zM5 8V7h2v3.820A3 3 0 015 8zm14 0a3 3 0 01-2 2.820V7h2z',
        gift: 'M20 6h-2.180c.110-.310.180-.650.180-1a3 3 0 00-5.500-1.650L12 4l-.500-.680A3 3 0 006 5c0 .350.070.690.180 1H4c-1.110 0-2 .890-2 2v11a2 2 0 002 2h16a2 2 0 002-2V8a2 2 0 00-2-2zm-5-2a1 1 0 110 2 1 1 0 010-2zM9 4a1 1 0 110 2 1 1 0 010-2zm11 15H4v-2h16zm0-5H4V8h5.080L7 10.830 8.620 12 12 7.400l3.380 4.600L17 10.830 14.920 8H20z',
        refresh: 'M17.650 6.350A8 8 0 1019.730 14h-2.080a6 6 0 11-1.410-6.240L13 11h7V4z',
        info: 'M11 7h2v2h-2zm0 4h2v6h-2zm1-9a10 10 0 100 20 10 10 0 000-20zm0 18a8 8 0 110-16 8 8 0 010 16z',
        menu: 'M3 18h18v-2H3zm0-5h18v-2H3zm0-7v2h18V6z',
        back: 'M12 4l-1.410 1.410L16.170 11H4v2h12.170l-5.580 5.590L12 20l8-8z',
        logout: 'M17 7l-1.410 1.410L18.170 11H8v2h10.170l-2.580 2.580L17 17l5-5zM4 5h8V3H4a2 2 0 00-2 2v14a2 2 0 002 2h8v-2H4z',
        add: 'M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6z',
        lock: 'M18 8h-1V6A5 5 0 007 6v2H6a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V10a2 2 0 00-2-2zm-6 9a2 2 0 110-4 2 2 0 010 4zm3-9H9V6a3 3 0 016 0z',
        check: 'M12 2a10 10 0 100 20 10 10 0 000-20zm-2 15l-5-5 1.410-1.410L10 14.170l7.590-7.590L19 8z',
        close: 'M19 6.410L17.590 5 12 10.590 6.410 5 5 6.410 10.590 12 5 17.590 6.410 19 12 13.410 17.590 19 19 17.590 13.410 12z',
        cart: 'M7 18a2 2 0 100 4 2 2 0 000-4zm10 0a2 2 0 100 4 2 2 0 000-4zM7.170 14.750L8.100 13h7.450a2 2 0 001.750-1.030l3.580-6.490L19.140 4.500 15.550 11H8.530L4.270 2H1v2h2l3.600 7.590-1.350 2.450A2 2 0 007 17h12v-2H7.420a.250.250 0 01-.250-.250z',
    };

    function icon(name, className = '') {
        const ns = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(ns, 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('class', `icon ${className}`);
        svg.setAttribute('aria-hidden', 'true');
        const path = document.createElementNS(ns, 'path');
        path.setAttribute('d', ICONS[name]);
        svg.append(path);
        return svg;
    }

    const iconButton = (name, label, onclick, props = {}) =>
        h('button', { type: 'button', class: 'icon-btn', 'aria-label': label, title: label, onclick, ...props }, icon(name));

    const spinner = () => h('div', { class: 'center' }, h('div', { class: 'spinner', role: 'status', 'aria-label': 'جاري التحميل' }));

    function toast(message, bad = false) {
        document.querySelector('.toast')?.remove();
        const node = h('div', { class: `toast${bad ? ' bad' : ''}`, role: 'status' }, message);
        document.body.append(node);
        setTimeout(() => node.remove(), 4000);
    }

    function modal(props, ...children) {
        const dialog = h('dialog', props, ...children);
        dialog.addEventListener('close', () => dialog.remove());
        document.body.append(dialog);
        dialog.showModal();
        return dialog;
    }

    function confirmDialog(title) {
        return new Promise((resolve) => {
            const dialog = modal({},
                h('h2', {}, title),
                h('div', { class: 'actions' },
                    h('button', { type: 'button', class: 'btn', onclick: () => dialog.close('no') }, 'لا'),
                    h('button', { type: 'button', class: 'text-btn', onclick: () => dialog.close('yes') }, 'نعم')));
            dialog.addEventListener('close', () => resolve(dialog.returnValue === 'yes'));
        });
    }

    /* ---------- network ---------- */

    class HttpError extends Error {
        constructor(status, body) {
            super(body?.message || `HTTP ${status}`);
            this.status = status;
        }
    }

    const NO_ANSWER = 'تعذر الاتصال. تأكد من الإنترنت وحاول مرة أخرى';

    async function send(url, options) {
        let response;
        try {
            response = await fetch(url, options);
        } catch (error) {
            // Nothing came back: the browser's own text is technical and in English.
            console.error(error);
            throw new Error(NO_ANSWER);
        }
        const body = await response.json().catch(() => null);
        if (!response.ok) throw new HttpError(response.status, body);
        return body;
    }

    /** The session endpoints: cookie plus CSRF token. */
    async function session(url, data) {
        try {
            return await send(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify(data || {}),
            });
        } catch (error) {
            // Signed out, revoked, or the session expired: start again from the login screen.
            if (error.status === 401 || error.status === 419) location.reload();
            throw error;
        }
    }

    let tokenRequest = null;

    function refreshToken() {
        tokenRequest ||= session(boot.urls.token).then((data) => {
            // Another tab switched accounts: start over rather than mix two members' data.
            if (state.userId && state.userId !== data.user_id) {
                location.reload();
                // reload() does not stop the script, so never settle: a waiting request must
                // not be sent, or retried, as the other member.
                return new Promise(() => {});
            }
            Object.assign(state, { token: data.token, userId: data.user_id, accounts: data.accounts });
            // Signed out or revoked accounts lose their saved card.
            keepCards(data.accounts.map((account) => account.id));
            localStorage.setItem(CARD_USER, data.user_id);
        }).finally(() => { tokenRequest = null; });
        return tokenRequest;
    }

    async function api(path, { method = 'GET', body } = {}, retried = false) {
        if (!state.token) await refreshToken();
        const headers = { Accept: 'application/json', Authorization: `Bearer ${state.token}` };
        const isForm = body instanceof FormData;
        if (body && !isForm) headers['Content-Type'] = 'application/json';
        try {
            // No cookies: with them, an admin signed in on this browser would win over the token.
            return await send(`${boot.urls.api}/${path}`, { method, headers, credentials: 'omit', body: body && !isForm ? JSON.stringify(body) : body });
        } catch (error) {
            if (error.status !== 401 || retried) throw error;
            state.token = null;
            return api(path, { method, body }, true);
        }
    }

    async function loadMe() {
        state.me = (await api('users/me')).data;
        return state.me;
    }

    /* ---------- shared pieces ---------- */

    // Media URLs may be absolute or start at the site root; both work as they are.
    function picture(url, alt, className) {
        const fallback = () => h('div', { class: `avatar ${className}`, style: `background:${colorFor(alt)};border-radius:12px` }, alt.trim().charAt(0));
        if (!url) return fallback();
        const image = h('img', { class: className, src: url, alt });
        image.addEventListener('error', () => image.replaceWith(fallback()));
        return image;
    }

    function colorFor(text) {
        let hash = 0;
        for (const char of text) hash = (hash * 31 + char.codePointAt(0)) % 360;
        return `hsl(${hash} 55% 48%)`;
    }

    function avatar(name, url, size, onclick) {
        const style = `width:${size}px;height:${size}px`;
        const tag = onclick ? 'button' : 'span';
        const props = onclick ? { type: 'button', onclick, 'aria-label': 'تغيير الصورة' } : {};
        const node = url
            ? h('img', { src: url, alt: name, class: 'avatar', style })
            : h('span', { class: 'avatar', style: `${style};background:${colorFor(name)};font-size:${size / 2.4}px` }, name.trim().charAt(0));
        return onclick ? h(tag, { ...props, class: 'avatar' }, node) : node;
    }

    const emptyList = () => h('div', { class: 'center' }, h('img', { src: asset('time.jpeg'), alt: '' }), h('strong', {}, 'لا يوجد شئ'));

    function errorView(error) {
        console.error(error);
        return h('div', { class: 'center' },
            h('img', { src: asset('undraw_startled.svg'), alt: '', style: 'width:64%' }),
            h('strong', { class: 'wrong' }, 'حدث خطأ ما!'),
            h('p', { class: 'muted' }, error.message),
            h('button', { type: 'button', class: 'btn', onclick: () => render() }, 'حاول مرة أخرى'));
    }

    /** A list that follows the API's pages with a "more" button. */
    async function pagedList(path, item) {
        const box = h('div', { style: 'display:flex;flex-direction:column;gap:12px' });
        let page = 1;

        async function load() {
            const join = path.includes('?') ? '&' : '?';
            const response = await api(`${path}${join}page=${page}`);
            box.append(...response.data.map(item));
            const last = response.meta?.last_page ?? 1;
            if (page < last) {
                page += 1;
                const more = h('button', { type: 'button', class: 'text-btn' }, 'المزيد');
                more.addEventListener('click', async () => {
                    more.disabled = true;
                    try {
                        await load();
                        more.remove();
                    } catch (error) {
                        more.disabled = false;
                        toast(error.message, true);
                    }
                });
                box.append(more);
            }
        }

        await load();
        return box.children.length ? box : emptyList();
    }

    const parseDate = (text) => {
        const [day, month, year] = text.trim().split('-').map(Number);
        return new Date(year, month - 1, day);
    };

    const formatDate = (date) => new Intl.DateTimeFormat('ar-EG', {
        day: 'numeric',
        month: 'short',
        year: date.getFullYear() === new Date().getFullYear() ? undefined : 'numeric',
    }).format(date);

    function dayStatus(date) {
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        if (date > today) return 'future';
        return date < today ? 'past' : 'present';
    }

    /* ---------- install ---------- */

    // Chrome and Edge hand over their install prompt here. Safari has none, so an
    // iPhone gets the steps instead.
    let installPrompt = null;
    const installed = () => matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    const canInstall = () => !installed() && (installPrompt !== null || platform === 'apple');
    const showInstallButtons = () => document.querySelectorAll('.install').forEach((button) => { button.hidden = !canInstall(); });

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        installPrompt = event;
        showInstallButtons();
    });
    window.addEventListener('appinstalled', () => {
        installPrompt = null;
        showInstallButtons();
    });

    async function install() {
        if (!installPrompt) {
            modal({},
                h('h2', {}, 'تثبيت التطبيق'),
                h('p', {}, 'اضغط على زر المشاركة في المتصفح ثم اختار «إضافة إلى الشاشة الرئيسية»'),
                h('div', { class: 'actions' },
                    h('button', { type: 'button', class: 'text-btn', onclick: (event) => event.target.closest('dialog').close() }, 'حسناً')));
            return;
        }
        // A prompt can only be used once.
        const prompt = installPrompt;
        installPrompt = null;
        showInstallButtons();
        await prompt.prompt();
    }

    const installButton = () =>
        h('button', { type: 'button', class: 'text-btn install', hidden: !canInstall(), onclick: install }, 'تثبيت التطبيق');

    /* ---------- account ---------- */

    async function openDrawer() {
        const account = (item) => h('div', { class: `account${item.id === state.userId ? ' on' : ''}` },
            h('button', {
                type: 'button',
                onclick: async () => {
                    if (item.id === state.userId) return drawer.close();
                    try {
                        await session(boot.urls.switch, { user_id: item.id });
                    } catch (error) {
                        // The drawer would cover the message.
                        drawer.close();
                        return toast(error.message, true);
                    }
                    location.reload();
                },
            },
            avatar(item.name, item.profile_image, 50),
            h('span', { class: 'grow' }, h('span', { class: 'ellipsis' }, item.name), h('small', {}, item.membership_code || ''))),
            iconButton('logout', 'تسجيل خروج', async () => {
                drawer.close();
                if (!await confirmDialog('هل تريد حذف الحساب؟')) return;
                try {
                    await session(boot.urls.logout, { user_id: item.id });
                } catch (error) {
                    return toast(error.message, true);
                }
                location.reload();
            }));

        const drawer = modal({ class: 'drawer', onclick: (event) => { if (event.target === drawer) drawer.close(); } },
            ...state.accounts.map(account),
            h('hr', { style: 'width:100%' }),
            h('a', { class: 'text-btn', href: `${boot.urls.login}?add=1` }, icon('add'), ' اضافة حساب'),
            installButton(),
            h('span', { class: 'grow' }),
            h('a', { class: 'text-btn', href: '#/terms', onclick: () => drawer.close() }, 'سياسة الخصوصية'),
            h('a', { class: 'text-btn blue', href: '#/about', onclick: () => drawer.close() }, 'من نحن'),
            h('span', { class: 'muted', style: 'text-align:center' }, APP_VERSION));
    }

    function pickImage() {
        const input = h('input', { type: 'file', accept: 'image/png,image/jpeg' });
        input.addEventListener('change', async () => {
            const file = input.files[0];
            if (!file) return;
            try {
                const form = new FormData();
                form.append('image', await shrink(file), 'profile.jpg');
                await api('users/profile-pic', { method: 'POST', body: form });
            } catch (error) {
                console.error(error);
                return toast(error.message === NO_ANSWER ? NO_ANSWER : 'تعذر تغيير الصورة. من فضلك حاول مرة أخرى.', true);
            }
            toast('تم تغير الصورة بنجاح');
            // The account switcher shows the picture too. The upload stands even if this fails.
            await refreshToken().catch(console.error);
            render();
        });
        input.click();
    }

    /** Phone photos are often above the server's 2 MB limit. */
    async function shrink(file) {
        const bitmap = await createImageBitmap(file);
        const scale = Math.min(1, 1024 / Math.max(bitmap.width, bitmap.height));
        const canvas = h('canvas', { width: Math.round(bitmap.width * scale), height: Math.round(bitmap.height * scale) });
        const context = canvas.getContext('2d');
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        return new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));
    }

    /* ---------- wallet ---------- */

    const platform = (() => {
        const ua = navigator.userAgent;
        if (/iPad|iPhone|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)) return 'apple';
        return /Android/.test(ua) ? 'google' : null;
    })();

    /** A phone gets its own wallet; a computer can only save to Google Wallet. */
    function walletChoice(card) {
        const kind = platform || (card.google_url ? 'google' : 'apple');
        const url = card[`${kind}_url`];
        return url ? { kind, url, added: card[`${kind}_added`] } : null;
    }

    // Whether this device's card is in its wallet, as the server last said; null until it has.
    let walletAdded = null;
    let walletRequest = null;

    /** Calls made together share one request: the server limits how often this is asked. */
    function readWallet() {
        walletRequest ||= api('wallet/card').then(({ data }) => {
            walletAdded = Boolean(data[`${platform || 'google'}_added`]);
            return data;
        }).finally(() => { walletRequest = null; });
        return walletRequest;
    }

    /** If it cannot be read, what was last known stands, and unknown counts as not added. */
    const showWalletButtons = (buttons) => readWallet().catch(console.error)
        .then(() => buttons.forEach((button) => { button.hidden = walletAdded === true; }));

    // The card is added outside this page, so ask again on the way back.
    document.addEventListener('visibilitychange', () => {
        const buttons = document.querySelectorAll('.add-wallet');
        if (document.hidden || !buttons.length) return;
        // A request made before leaving may hold the old answer.
        walletRequest = null;
        showWalletButtons(buttons);
    });

    /** Shows nothing once the card is in the wallet: the server keeps its points up to date. */
    function walletButton(onopen) {
        const kind = platform || 'google';
        const label = `أضف إلى ${kind === 'apple' ? 'Apple' : 'Google'} Wallet`;
        const button = h('button', { type: 'button', class: 'btn block add-wallet', hidden: walletAdded !== false }, label);
        showWalletButtons([button]);
        button.addEventListener('click', async () => {
            button.disabled = true;
            // Opened during the click, or the browser blocks it as a popup.
            const target = kind === 'google' ? window.open('', '_blank') : null;
            try {
                // Fetched now: the Apple link expires after a few minutes.
                const choice = walletChoice(await readWallet());
                if (!choice) throw new Error('المحفظة غير متاحة حالياً');
                if (target) {
                    target.opener = null;
                    target.location = choice.url;
                } else {
                    location.href = choice.url;
                }
                onopen?.();
            } catch (error) {
                target?.close();
                toast(error.message, true);
            } finally {
                button.disabled = false;
            }
        });
        return button;
    }

    async function walletPrompt() {
        const key = `walletLater-${state.userId}`;
        if (boot.justLoggedIn) sessionStorage.removeItem(key);
        if (!platform || sessionStorage.getItem(key)) return;
        sessionStorage.setItem(key, '1');

        const choice = walletChoice(await readWallet());
        if (!choice || choice.added) return;

        const dialog = modal({},
            h('img', { src: asset('hero.jpeg'), alt: '', style: 'height:120px' }),
            h('h2', {}, state.me.name),
            h('p', {}, `${state.me.points ?? 0} طايو`),
            walletButton(() => dialog.close()),
            h('button', { type: 'button', class: 'text-btn', onclick: () => dialog.close() }, 'لاحقاً'));
    }

    /* ---------- screens ---------- */

    async function accountScreen() {
        const me = await loadMe();
        const stat = (tone, label, value, action, href) => h('div', { class: `stat ${tone}` },
            label, h('strong', {}, String(value)),
            h('button', { type: 'button', onclick: () => { location.hash = href; } }, action));

        return {
            title: 'اهلا',
            start: iconButton('menu', 'القائمة', openDrawer),
            actions: [
                iconButton('refresh', 'تحديث', () => render()),
                iconButton('info', 'مين راشي؟', () => { location.hash = '#/video'; }),
            ],
            body: [
                h('div', { class: 'person' },
                    avatar(me.name, me.profile_image, 78, pickImage),
                    h('div', { class: 'grow' },
                        h('h2', { class: 'ellipsis' }, me.name),
                        h('div', { class: 'muted' }, me.membership_code || ''),
                        h('div', { class: 'chips' }, (me.groups || []).map((group) => h('span', { class: 'chip on' }, group.name))))),
                h('img', { class: 'hero', src: asset('hero.jpeg'), alt: '' }),
                h('div', { class: 'stats' },
                    stat('blue', 'نقاط', me.score ?? 0, 'حل أكثر', '#/competitions'),
                    stat('green', 'طايو', me.points ?? 0, 'اشتري هدية', '#/presents')),
                walletButton(),
            ],
        };
    }

    /* ---------- saved card ---------- */

    // The card is kept in this browser so that it opens without internet. It is
    // encrypted with a key made from the PIN, so a wrong PIN cannot read it. A
    // 4-digit PIN only slows down someone who copies the storage.
    const CARD_TRIES = 5;
    const CARD_USER = 'rashi-card-user';
    const cardKey = (id) => `rashi-card-${id}`;
    const savedCard = (id) => JSON.parse(localStorage.getItem(cardKey(id)) || 'null');
    const toText = (bytes) => btoa(Array.from(new Uint8Array(bytes), (byte) => String.fromCharCode(byte)).join(''));
    const toBytes = (text) => Uint8Array.from(atob(text), (char) => char.charCodeAt(0));
    // Arabic and Persian keyboards type their own digits; they mean the same PIN.
    const westernDigits = (pin) => pin.replace(/[\u0660-\u0669\u06f0-\u06f9]/g, (digit) => String(digit.charCodeAt(0) & 0xf));

    async function pinKey(pin, salt) {
        const base = await crypto.subtle.importKey('raw', new TextEncoder().encode(westernDigits(pin)), 'PBKDF2', false, ['deriveKey']);
        return crypto.subtle.deriveKey({ name: 'PBKDF2', hash: 'SHA-256', salt, iterations: 200000 },
            base, { name: 'AES-GCM', length: 256 }, false, ['encrypt', 'decrypt']);
    }

    async function saveCard(id, pin, card) {
        const salt = crypto.getRandomValues(new Uint8Array(16));
        const iv = crypto.getRandomValues(new Uint8Array(12));
        const data = await crypto.subtle.encrypt({ name: 'AES-GCM', iv }, await pinKey(pin, salt), new TextEncoder().encode(JSON.stringify(card)));
        localStorage.setItem(cardKey(id), JSON.stringify({ salt: toText(salt), iv: toText(iv), data: toText(data), tries: 0 }));
    }

    /** The saved card, or null for a wrong PIN. Too many of those erase it. */
    async function openCard(id, pin) {
        const saved = savedCard(id);
        if (!saved) return null;
        try {
            const plain = await crypto.subtle.decrypt({ name: 'AES-GCM', iv: toBytes(saved.iv) },
                await pinKey(pin, toBytes(saved.salt)), toBytes(saved.data));
            localStorage.setItem(cardKey(id), JSON.stringify({ ...saved, tries: 0 }));
            return JSON.parse(new TextDecoder().decode(plain));
        } catch (error) {
            if (saved.tries + 1 >= CARD_TRIES) localStorage.removeItem(cardKey(id));
            else localStorage.setItem(cardKey(id), JSON.stringify({ ...saved, tries: saved.tries + 1 }));
            return null;
        }
    }

    /** Forgets the cards of accounts that are no longer signed in here. */
    function keepCards(ids) {
        const keep = new Set(ids.map(cardKey));
        Object.keys(localStorage)
            .filter((key) => /^rashi-card-\d+$/.test(key) && !keep.has(key))
            .forEach((key) => localStorage.removeItem(key));
    }

    /** Stores what the offline page needs. The URLs are the ones this page loaded. */
    async function cacheShell() {
        if (!('caches' in window)) return;
        const cache = await caches.open('rashi-shell-v1');
        const loaded = performance.getEntriesByType('resource').map((entry) => entry.name)
            .filter((url) => url.startsWith(`${boot.assets}/`));
        for (const url of new Set([`${boot.assets}/offline.html`, asset('app_logo.png'), asset('hero.jpeg'), ...loaded])) {
            const response = await fetch(url);
            if (!response.ok) continue;
            // Older ?v= copies go, or the offline page could get one of them.
            await cache.delete(url, { ignoreSearch: true });
            await cache.put(url, response);
        }
    }

    /* ---------- points card ---------- */

    function pointsCard({ name, tayo, qr }) {
        return h('div', { class: 'points-card' },
            h('div', {}, 'راشي ورافي'),
            h('h2', {}, name),
            tayo === undefined ? '' : h('strong', {}, `⭐ ${tayo} طايو`),
            qr ? h('img', { class: 'qr', src: `data:image/svg+xml;charset=utf-8,${encodeURIComponent(qr)}`, alt: 'QR' }) : '',
            h('img', { class: 'banner', src: asset('hero.jpeg'), alt: '' }));
    }

    /** Asks for the PIN, then shows what `open(pin)` returns in its place. */
    function pinForm(first, open) {
        const field = (label) => h('input', {
            type: 'password', inputmode: 'numeric', maxlength: '4', required: true,
            autocomplete: 'off', placeholder: label, 'aria-label': label,
        });
        const pin = field('كلمة السر (4 أرقام)');
        const again = first ? field('أعد كتابة كلمة السر') : null;
        const submit = h('button', { type: 'submit', class: 'btn block' }, first ? 'حفظ وفتح الكارت' : 'فتح الكارت');
        // Not a toast: the offline dialog would cover it.
        const problem = h('div', { class: 'wrong', role: 'alert' });

        const form = h('form', { class: 'pin-form' },
            // Rashi and Rafi, with a lock on the corner.
            h('div', { class: 'pin-badge' }, h('img', { class: 'logo', src: asset('app_logo.png'), alt: '' }), icon('lock')),
            h('p', {}, first ? 'اختر كلمة سر من 4 أرقام لفتح الكارت' : 'أدخل كلمة السر لفتح الكارت'),
            pin, again || '', problem, submit);
        const box = h('div', {}, form);

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            problem.textContent = '';
            if (again && again.value !== pin.value) return void (problem.textContent = 'كلمتا السر غير متطابقتين');
            submit.disabled = true;
            try {
                box.replaceChildren(...await open(pin.value));
            } catch (error) {
                console.error(error);
                problem.textContent = error.message;
                pin.value = '';
                submit.disabled = false;
            }
        });

        return box;
    }

    /** The points card, for phones without a wallet. It opens with the card PIN. */
    async function cardScreen() {
        const [me, { data }] = await Promise.all([loadMe(), api('wallet/pin')]);
        // The PIN was reset, so the saved copy goes with it.
        if (!data.has_pin) localStorage.removeItem(cardKey(state.userId));

        return {
            title: 'كارتي',
            body: [pinForm(!data.has_pin, async (pin) => {
                const { data: card } = await api('wallet/qr', { method: 'POST', body: { pin } });
                const shown = { name: me.name, tayo: me.points ?? 0, qr: card.qr_svg };
                await saveCard(state.userId, pin, shown).catch(console.error);
                return [pointsCard(shown), walletButton()];
            })],
        };
    }

    /** Without internet, the saved card is all that opens. */
    function offlineView() {
        const id = localStorage.getItem(CARD_USER);
        const card = id && savedCard(id)
            ? pinForm(false, async (pin) => {
                const saved = await openCard(id, pin);
                if (!saved) throw new Error(savedCard(id) ? 'كلمة السر غير صحيحة' : 'محاولات كثيرة. اتصل بالإنترنت لفتح الكارت');
                return [pointsCard(saved)];
            })
            : h('p', {}, 'يرجى التحقق من اتصالك بالإنترنت');

        return h('div', { class: 'offline-view' },
            h('h2', {}, 'لا يوجد اتصال بالإنترنت'),
            h('p', {}, h('strong', {}, 'No internet connection')),
            card);
    }

    async function competitionsScreen() {

        const labels = { future: 'قريباً', present: 'الان', past: 'انتهت' };
        const list = await pagedList('competitions', (competition) => {
            const status = { 1: 'future', 2: 'present' }[competition.status.value] || 'past';
            const future = status === 'future';
            return h(future ? 'div' : 'a', {
                class: `tile ${status}`,
                href: future ? null : `#/competitions/${competition.id}?name=${encodeURIComponent(competition.name)}`,
                'aria-disabled': future ? 'true' : null,
            },
            picture(competition.image, competition.name, 'cover'),
            h('h2', {}, competition.name),
            h('p', {}, `${formatDate(parseDate(competition.start_at))} — ${formatDate(parseDate(competition.end_at))}`),
            h('span', { class: 'badge' }, labels[status]));
        });
        return { title: 'المسابقات', body: [list] };
    }

    async function quizzesScreen(id, query) {
        const list = await pagedList(`quizzes?competition_id=${id}`, (quiz) => {
            const date = parseDate(quiz.date);
            const status = dayStatus(date);
            const future = status === 'future';
            const solved = status === 'present' && quiz.have_solved;
            return h(future ? 'div' : 'a', {
                class: `tile quiz ${solved ? 'solved' : status}`,
                href: future ? null : `#/quizzes/${quiz.id}?name=${encodeURIComponent(quiz.name)}`,
                'aria-disabled': future ? 'true' : null,
            },
            h('div', { class: 'quiz-head' },
                h('span', {}, quiz.name),
                future && icon('lock'),
                solved && icon('check', 'right'),
                status === 'past' && h('span', { class: 'pill' }, 'الاجابات')),
            h('div', {}, formatDate(date)));
        });
        return { title: query.get('name') || 'المسابقه', back: '#/competitions', body: [list] };
    }

    async function quizScreen(id, query) {
        const response = await api(`questions?quiz_id=${id}`);
        const questions = response.data;
        const solved = response.additional_data.quiz_have_solved;
        const showResults = response.additional_data.show_results;
        const page = { title: query.get('name') || 'المسابقه', back: 'history' };
        if (!questions.length) return { ...page, body: [emptyList()] };

        const chosen = new Map();
        const cards = questions.map((question) => h('fieldset', { class: 'question' },
            h('legend', {}, question.question),
            question.question_image && h('img', { src: question.question_image, alt: '' }),
            question.answers.map((answer) => {
                const correct = Number(answer.is_correct) === 1;
                return h('label', { class: 'answer' },
                    h('input', {
                        type: 'radio',
                        name: `q${question.id}`,
                        checked: Boolean(answer.user_answer),
                        disabled: showResults || solved,
                        onchange: () => chosen.set(question.id, answer.id),
                    }),
                    h('span', {}, answer.answer),
                    showResults && correct && icon('check', 'right'),
                    showResults && answer.user_answer && !correct && icon('close', 'wrong'));
            })));

        const button = h('button', { type: 'button', class: 'btn block', disabled: !showResults && solved },
            showResults ? 'اظهار النتيجة' : 'ارسال اجابات');

        button.addEventListener('click', async () => {
            if (showResults) {
                const total = questions.reduce((sum, question) => sum + question.points, 0);
                const earned = questions
                    .filter((question) => question.answers.some((a) => a.user_answer && Number(a.is_correct) === 1))
                    .reduce((sum, question) => sum + question.points, 0);
                state.result = { earned, total };
                location.replace('#/result');
                return;
            }
            if (chosen.size !== questions.length) return toast('من فضلك جاوب على كل الأسئلة قبل الإرسال', true);

            button.disabled = true;
            try {
                await api('user-answers', {
                    method: 'POST',
                    body: { quiz_id: Number(id), questions: [...chosen].map(([question_id, answer_id]) => ({ question_id, answer_id })) },
                });
                await render();
            } catch (error) {
                button.disabled = false;
                toast(error.message, true);
            }
        });

        return { ...page, body: [...cards, button] };
    }

    function resultScreen() {
        if (!state.result) {
            location.replace('#/competitions');
            return null;
        }
        const { earned, total } = state.result;
        return {
            title: 'نتيجة المسابقة',
            body: [h('div', { class: 'center' },
                h('img', { src: asset('trophy.jpeg'), alt: '' }),
                h('h2', {}, `الاجابات الصحيحة: ${earned}/${total}`),
                h('h2', {}, `طايو: ${earned}`),
                h('a', { class: 'btn', href: '#/account' }, 'الي صفحة الرئسية'))],
        };
    }

    async function leaderboardScreen(_, query) {
        const me = await loadMe();
        const groups = me.groups || [];
        const selected = Number(query.get('group')) || groups[0]?.id || 1;
        const list = await pagedList(`users/leaderboard?group_id=${selected}`, (person) => h('div', { class: 'card' },
            avatar(person.name, person.profile_image, 60),
            h('div', { class: 'grow' },
                h('div', { class: 'ellipsis' }, person.name),
                h('div', { class: 'score' }, `${person.score ?? 0} نقطة`))));

        return {
            title: 'الاوائل',
            body: [
                h('div', { class: 'chips' }, groups.map((group) => h('button', {
                    type: 'button',
                    class: `chip${group.id === selected ? ' on' : ''}`,
                    onclick: () => location.replace(`#/leaderboard?group=${group.id}`),
                }, group.name))),
                list,
            ],
        };
    }

    // One order at a time, whichever present's button is pressed.
    let ordering = false;

    async function presentsScreen() {
        const me = await loadMe();
        const balance = me.points ?? 0;
        const list = await pagedList('rewards', (reward) => {
            const available = reward.price <= balance && reward.in_stock;
            const done = reward.price > 0 ? Math.min(1, balance / reward.price) : 1;
            const buy = iconButton('cart', 'احصل عليها', async () => {
                if (!await confirmDialog('متأكد انك عايز الهديه دي؟') || ordering) return;
                ordering = true;
                document.querySelectorAll('.reward button').forEach((button) => { button.disabled = true; });
                try {
                    await api('orders', { method: 'POST', body: { reward_id: reward.id, quantity: 1 } });
                    toast('مبروك لحصولك على الهديه');
                } catch (error) {
                    console.error(error);
                    // A 422 explains why the order was refused.
                    const explained = error.status === 422 || error.message === NO_ANSWER;
                    toast(explained ? error.message : 'تعذر إتمام عملية الشراء. من فضلك حاول مرة أخرى.', true);
                } finally {
                    ordering = false;
                }
                render();
            }, { disabled: !available || ordering });

            return h('div', { class: 'card reward' },
                picture(reward.image, reward.name, 'thumb'),
                h('div', { class: 'grow' },
                    h('h2', {}, reward.name),
                    h('span', { class: 'coin' }, '● '), String(reward.price),
                    !reward.in_stock && h('span', { class: 'muted' }, ' — نفدت الكمية')),
                h('div', { class: 'ring', style: `--done:${done};--tone:${available ? '#4caf50' : '#f44336'}` }, buy));
        });

        return { title: [String(balance), ' ', h('span', { class: 'coin' }, '●')], body: [list] };
    }

    async function documentScreen(path, title) {
        const html = (await api(path)).data;
        return {
            title,
            back: 'history',
            // Sandboxed without scripts: the text is written by admins as HTML.
            body: [h('iframe', {
                class: 'doc',
                sandbox: '',
                title,
                srcdoc: `<!doctype html><meta charset="utf-8"><body dir="auto" style="font-family:sans-serif">${html || 'No Data'}`,
            })],
        };
    }

    function videoScreen() {
        const video = h('video', { src: VIDEO_URL, controls: true, autoplay: true, playsinline: true });
        video.addEventListener('ended', () => history.back());
        video.addEventListener('error', () => video.replaceWith(h('p', { class: 'muted' }, 'تعذر تشغيل الفيديو')));
        return { title: 'مين راشي؟', back: 'history', body: [h('div', { class: 'center' }, video)] };
    }

    function loginScreen() {
        root.replaceChildren(h('div', { class: 'center' },
            h('img', { class: 'logo', src: asset('app_logo.png'), alt: '' }),
            h('h1', {}, 'راشي ورافي'),
            h('em', {}, 'ويكون لكم فرح و ابتهاج (لو 1:14)'),
            boot.error && h('p', { class: 'wrong', role: 'alert' }, boot.error),
            h('a', { class: 'btn', href: boot.urls.login }, 'تسجيل الدخول'),
            installButton()),
        h('div', { class: 'center', style: 'flex:none' },
            h('span', { class: 'muted' }, 'بالضغط علي تسجيل الدخول فأنت توافق علي '),
            h('a', { class: 'text-btn', href: PRIVACY_URL, target: '_blank', rel: 'noopener' }, 'سياسة الخصوصية'),
            h('span', { class: 'muted' }, APP_VERSION)));
    }

    /* ---------- router ---------- */

    const routes = [
        [/^account$/, accountScreen, 'account'],
        [/^competitions$/, competitionsScreen, 'competitions'],
        [/^competitions\/(\d+)$/, quizzesScreen, 'competitions'],
        [/^quizzes\/(\d+)$/, quizScreen],
        [/^result$/, resultScreen],
        [/^leaderboard$/, leaderboardScreen, 'leaderboard'],
        [/^presents$/, presentsScreen, 'presents'],
        [/^card$/, cardScreen, 'card'],
        [/^terms$/, () => documentScreen('terms', 'سياسة الخصوصية')],
        [/^about$/, () => documentScreen('about_us', 'من نحن')],
        [/^video$/, videoScreen],
    ];

    const tabs = [
        ['leaderboard', 'الاوائل', 'trophy'],
        ['competitions', 'المسابقات', 'book'],
        ['account', 'حسابي', 'account'],
        ['presents', 'الهدايا', 'gift'],
        ['card', 'كارتي', 'qr'],
    ];

    function frame({ title, back, start, actions = [], body }, tab) {
        const goBack = () => (back === 'history' ? history.back() : location.assign(back));
        root.replaceChildren(
            h('header', { class: 'bar' },
                back ? iconButton('back', 'رجوع', goBack) : start || h('span', { class: 'icon-btn' }),
                h('h1', { class: 'ellipsis' }, title),
                actions.length ? actions : h('span', { class: 'icon-btn' })),
            h('main', {}, body),
            tab ? h('nav', {}, tabs.map(([key, label, image]) =>
                h('a', { href: `#/${key}`, class: key === tab ? 'on' : null, 'aria-label': label }, icon(image), h('span', {}, label)))) : '');
    }

    let turn = 0;

    async function render() {
        const mine = ++turn;
        const [path, search] = location.hash.replace(/^#\/?/, '').split('?');
        const match = routes.find(([pattern]) => pattern.test(path));
        if (!match) return location.replace('#/account');

        const [pattern, screen, tab] = match;
        document.querySelectorAll('dialog').forEach((dialog) => dialog !== offline && dialog.close());
        frame({ title: '', body: [spinner()] }, tab);

        let view;
        try {
            view = await screen(path.match(pattern)[1], new URLSearchParams(search));
        } catch (error) {
            view = { title: '', body: [errorView(error)] };
        }
        // The user may have moved on while this screen was loading.
        if (mine === turn && view) frame(view, tab);
    }

    /* ---------- start ---------- */

    const offline = h('dialog', { class: 'offline', oncancel: (event) => event.preventDefault() });
    window.addEventListener('offline', () => {
        if (boot.offline || offline.open) return;
        offline.replaceChildren(offlineView());
        document.body.append(offline);
        offline.showModal();
    });
    window.addEventListener('online', () => {
        if (boot.offline) return location.reload();
        offline.close();
        offline.remove();
        if (boot.signedIn) render();
    });

    /** The page sw.js serves when /app cannot be reached. */
    function offlineScreen() {
        root.replaceChildren(h('main', {}, offlineView(),
            h('button', { type: 'button', class: 'text-btn', onclick: () => location.reload() }, 'حاول مرة أخرى')));
    }

    // Leaving the app locks the offline card again.
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) return;
        if (boot.offline) offlineScreen();
        else if (offline.open) offline.replaceChildren(offlineView());
    });

    async function start() {
        if (boot.offline) return offlineScreen();
        if (!boot.signedIn) {
            keepCards([]);
            return loginScreen();
        }

        try {
            await refreshToken();
            await loadMe();
        } catch (error) {
            root.replaceChildren(errorView(error));
            root.querySelector('button').onclick = () => location.reload();
            return;
        }

        window.addEventListener('hashchange', render);
        // Points can change while the tab is in the background (an admin bonus, a phone).
        document.addEventListener('visibilitychange', () => {
            const screen = location.hash.replace(/^#\/?/, '').split('?')[0];
            if (!document.hidden && screen === 'account' && !document.querySelector('dialog')) render();
            // Leaving the app locks the card again.
            if (document.hidden && screen === 'card') render();
        });
        await render();
        walletPrompt().catch(console.error);
        cacheShell().catch(console.error);
    }

    start();
})();
