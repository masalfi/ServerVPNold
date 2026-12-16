const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

// Theme

$('[data-theme-toggle]')?.addEventListener('click', () => {
    const dark = document.documentElement.classList.toggle('dark');
    localStorage.setItem('theme', dark ? 'dark' : 'light');
});

// Messages

let toastTimer;

function toast(message, failed = false) {
    const box = $('#toast');
    box.textContent = message;
    box.dataset.failed = failed;
    box.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => (box.hidden = true), 5000);
}

// Forms that ask first: <form data-confirm="question" data-confirm-action="button label">

const confirmDialog = $('#confirm');
let pendingForm;

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form.dataset.confirm && form !== pendingForm) {
        event.preventDefault();
        $('[data-confirm-text]', confirmDialog).textContent = form.dataset.confirm;
        $('[data-confirm-yes]', confirmDialog).textContent = form.dataset.confirmAction;
        confirmDialog.returnValue = '';
        confirmDialog.onclose = () => {
            if (confirmDialog.returnValue === 'yes') {
                pendingForm = form;
                form.requestSubmit();
            }
        };
        confirmDialog.showModal();
        return;
    }

    const button = $('button[data-busy]', form);
    if (button && !event.defaultPrevented) {
        button.disabled = true;
        button.textContent = button.dataset.busy;
    }
});

// Coming back with the browser's back button restores the page as it was left.
window.addEventListener('pageshow', (event) => event.persisted && location.reload());

// Free / Pro switch in the server list

$$('form[data-tier]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = $('[role=switch]', form);
        const next = form.elements.status;
        button.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error(response.status);

            const { message, data } = await response.json();
            const pro = data.status === 1;
            button.setAttribute('aria-checked', pro);
            next.value = pro ? 0 : 1;
            toast(message);
        } catch {
            toast('Akses server gagal diubah. Muat ulang halaman lalu coba lagi.', true);
        } finally {
            button.disabled = false;
            button.focus();
        }
    });
});

// Changing the VPN account of many servers

const bulkForm = $('form[data-bulk]');

if (bulkForm) {
    const boxes = $$('input[data-tier-of]', bulkForm);

    const count = () => {
        const picked = boxes.filter((box) => box.checked).length;
        $('[data-picked]', bulkForm).textContent = `${picked} dari ${boxes.length} server dipilih`;
        bulkForm.dataset.confirm = `Username atau password lama di ${picked} server akan diganti. Lanjutkan?`;
        // Nothing to confirm yet: let the server answer with what is missing.
        if (!picked) delete bulkForm.dataset.confirm;
    };

    $$('[data-pick]', bulkForm).forEach((button) =>
        button.addEventListener('click', () => {
            const pick = button.dataset.pick;
            boxes.forEach((box) => (box.checked = pick === 'all' || box.dataset.tierOf === pick));
            count();
        }),
    );
    bulkForm.addEventListener('change', count);
    count();
}

// Server form: file import, live reading of the config, and the preview

function parseOvpn(text) {
    const remote = text.match(/^[ \t]*remote[ \t]+(\S+)(?:[ \t]+(\d{1,5}))?(?:[ \t]+(\S+))?/im);
    if (!remote) return null;

    const port = remote[2] ?? text.match(/^[ \t]*r?port[ \t]+(\d{1,5})/im)?.[1] ?? '1194';
    const proto = (remote[3] ?? text.match(/^[ \t]*proto[ \t]+(\S+)/im)?.[1] ?? '').toLowerCase();

    return {
        host: remote[1],
        port,
        protocol: proto.startsWith('tcp') ? 'tcp' : proto.startsWith('udp') ? 'udp' : null,
    };
}

const serverForm = $('[data-server-form]');

if (serverForm) {
    const fields = serverForm.elements;
    const preview = $('[data-preview]');
    const { base, names } = JSON.parse($('#countries').textContent);
    const codes = Object.fromEntries(Object.entries(names).map(([code, name]) => [name.toLowerCase(), code]));
    const countryCode = () => codes[fields.country.value.trim().toLowerCase()];
    const templateUrl = (code) => `${base}/${code}.png`;

    const readConfig = (protocol) => {
        const text = fields[`config_${protocol}`].value.trim();
        const output = $(`[data-endpoint=${protocol}]`);
        const config = parseOvpn(text);

        output.textContent = !text
            ? 'Belum diisi'
            : !config
              ? 'Baris "remote" tidak ditemukan'
              : config.protocol && config.protocol !== protocol
                ? `Config ini memakai ${config.protocol.toUpperCase()}, pindahkan ke kolom sebelah`
                : `${config.host} port ${config.port}`;
        output.dataset.state = !text ? 'empty' : config && (config.protocol ?? protocol) === protocol ? 'ok' : 'bad';
    };

    const flagUrl = () => {
        const flag = fields.flag.value.trim();
        if (/^https?:\/\//i.test(flag)) return flag;
        const code = flag ? null : countryCode();
        return code ? templateUrl(code) : null;
    };

    const warnFlag = (message) => {
        const note = $('[data-flag-broken]');
        note.textContent = message;
        note.hidden = !message;
    };

    const render = () => {
        $('[data-preview-name]', preview).textContent = fields.name.value.trim() || 'Nama server';
        $('[data-preview-country]', preview).textContent = fields.country.value.trim() || 'Negara';
        $('[data-preview-lock]', preview).hidden = fields.status.value !== '1';

        const image = $('[data-preview-flag]', preview);
        const url = flagUrl();
        if (!url) image.hidden = true;
        if (image.dataset.url !== String(url)) {
            image.dataset.url = url;
            if (url) image.src = url;
            warnFlag('');
        }
        if (!url && fields.flag.value.trim()) warnFlag('Ini bukan alamat gambar. Hanya tampil kalau aplikasi punya bendera dengan nama itu.');
        else if (!url) warnFlag('');

        readConfig('udp');
        readConfig('tcp');
    };

    $('[data-preview-flag]', preview).addEventListener('load', (event) => (event.target.hidden = !flagUrl()));
    $('[data-preview-flag]', preview).addEventListener('error', (event) => {
        event.target.hidden = true;
        if (fields.flag.value.trim()) warnFlag('Gambar ini tidak bisa dimuat. Pilih bendera dari template.');
    });
    serverForm.addEventListener('input', render);
    render();

    // Flag template. Built on first use, because it holds every country.

    const flags = $('#flags');
    const grid = $('[data-flag-grid]', flags);
    const flagSearch = $('#flag-search');

    const pickFlag = (code) => {
        const country = fields.country;
        // A country name typed by hand is kept, and the flag is stored next to it.
        const follow = !country.value.trim() || countryCode();
        if (follow) country.value = names[code];
        fields.flag.value = follow ? '' : templateUrl(code);
        flags.close();
        render();
    };

    const filterFlags = () => {
        const words = flagSearch.value.trim().toLowerCase();
        const items = [...grid.children];
        items.forEach((item) => (item.hidden = !item.textContent.toLowerCase().includes(words) && item.dataset.code !== words));
        $('[data-flag-empty]', flags).hidden = items.some((item) => !item.hidden);
    };

    $('[data-flag-open]').addEventListener('click', () => {
        if (!grid.children.length) {
            for (const [code, name] of Object.entries(names).sort((a, b) => a[1].localeCompare(b[1]))) {
                const item = document.createElement('button');
                const image = new Image(32);
                image.loading = 'lazy';
                image.alt = '';
                image.src = templateUrl(code);
                image.className = 'max-h-8 shrink-0';
                item.type = 'button';
                item.dataset.code = code;
                item.className = 'flex min-h-12 min-w-0 items-center gap-2.5 rounded-control border border-line px-2.5 py-2 text-left text-sm hover:border-link hover:bg-brand-soft';
                item.append(image, name);
                item.addEventListener('click', () => pickFlag(code));
                grid.append(item);
            }
        }
        flagSearch.value = '';
        filterFlags();
        flags.showModal();
        flagSearch.focus();
        grid.scrollTop = 0;
    });
    flagSearch.addEventListener('input', filterFlags);
    $('[data-flag-close]', flags).addEventListener('click', () => flags.close());

    const importFiles = async (files) => {
        const filled = [];
        for (const file of files) {
            const text = await file.text();
            const config = parseOvpn(text);
            if (!config) {
                toast(`${file.name} bukan config OpenVPN: baris "remote" tidak ada.`, true);
                continue;
            }
            const protocol = config.protocol ?? 'udp';
            fields[`config_${protocol}`].value = text.trim();
            if (!fields.name.value.trim()) fields.name.value = file.name.replace(/\.[^.]+$/, '');
            filled.push(protocol.toUpperCase());
        }
        if (filled.length) toast(`Config ${filled.join(' dan ')} terisi dari file.`);
        render();
    };

    const picker = $('[data-ovpn-files]');
    const dropzone = $('[data-dropzone]');

    picker.addEventListener('change', () => {
        importFiles([...picker.files]);
        picker.value = '';
    });
    ['dragover', 'dragleave', 'drop'].forEach((type) =>
        dropzone.addEventListener(type, (event) => {
            event.preventDefault();
            dropzone.toggleAttribute('data-over', type === 'dragover');
            if (type === 'drop') importFiles([...event.dataTransfer.files]);
        }),
    );
}
