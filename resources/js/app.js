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
    const countries = JSON.parse($('#countries').textContent);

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
        const code = flag ? null : countries.codes[fields.country.value.trim().toLowerCase()];
        return code ? `${countries.base}/${code}.png` : null;
    };

    const render = () => {
        $('[data-preview-name]', preview).textContent = fields.name.value.trim() || 'Nama server';
        $('[data-preview-country]', preview).textContent = fields.country.value.trim() || 'Negara';
        $('[data-preview-lock]', preview).hidden = fields.status.value !== '1';

        const image = $('[data-preview-flag]', preview);
        const url = flagUrl();
        image.hidden = !url;
        if (url && image.src !== url) image.src = url;

        readConfig('udp');
        readConfig('tcp');
    };

    $('[data-preview-flag]', preview).addEventListener('error', (event) => (event.target.hidden = true));
    serverForm.addEventListener('input', render);
    render();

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
