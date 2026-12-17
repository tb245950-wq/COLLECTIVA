type UploadSession = {
    id: string;
    requirementId: number;
    memberId: number | null;
    fileName: string;
    fileSize: number;
    expectedChunks: number;
};

type UploadState = {
    chunkSize: number;
    receivedChunks: { index: number }[];
};

const xsrf = (): string => {
    const cookie = document.cookie
        .split('; ')
        .find((item) => item.startsWith('XSRF-TOKEN='));
    return cookie
        ? decodeURIComponent(cookie.split('=').slice(1).join('='))
        : '';
};

const request = async (
    url: string,
    init: RequestInit = {},
): Promise<Response> => {
    const headers = new Headers(init.headers);
    headers.set('Accept', 'application/json');
    if (init.method && init.method !== 'GET') {
        headers.set('X-XSRF-TOKEN', xsrf());
    }
    const response = await fetch(url, {
        ...init,
        headers,
        credentials: 'same-origin',
    });
    if (response.redirected && new URL(response.url).pathname === '/login') {
        throw new Error(
            'Sesi masuk berakhir. Masuk kembali, lalu pilih file yang sama untuk melanjutkan.',
        );
    }
    if (!response.ok) {
        let message = `Permintaan gagal (${response.status}).`;
        try {
            const data: {
                message?: string;
                errors?: Record<string, string[]>;
            } = await response.json();
            const first = data.errors && Object.values(data.errors).flat()[0];
            message = first || data.message || message;
        } catch {
            // Keep the HTTP status when the response cannot be parsed.
        }
        const error = new Error(message) as Error & {
            status: number;
            retryAfter: number;
        };
        error.status = response.status;
        error.retryAfter = Number(response.headers.get('Retry-After')) || 0;
        throw error;
    }
    return response;
};

const wait = (ms: number): Promise<void> =>
    new Promise((resolve) => window.setTimeout(resolve, ms));

function initialize(form: HTMLElement): void {
    if (form.dataset.initialized === 'true') return;
    form.dataset.initialized = 'true';

    const registrationId = Number(form.dataset.registrationId);
    const requirementId = Number(form.dataset.requirementId);
    const maxBytes = Number(form.dataset.maxBytes);
    const fileInput =
        form.querySelector<HTMLInputElement>('input[name="file"]');
    const memberInput = form.querySelector<HTMLSelectElement>(
        'select[name="memberId"]',
    );
    const progress = form.querySelector<HTMLProgressElement>('progress');
    const message = form.querySelector<HTMLElement>('[data-upload-message]');
    const submit = form.querySelector<HTMLButtonElement>(
        '[data-upload-submit]',
    );
    const cancel = form.querySelector<HTMLButtonElement>(
        '[data-upload-cancel]',
    );
    if (!fileInput || !progress || !message || !submit || !cancel) return;

    const base = `/registrations/${registrationId}/uploads`;
    let controller: AbortController | null = null;
    let activeSession: string | null = null;
    let cancelled = false;

    const setMessage = (value: string, error = false): void => {
        message.textContent = value;
        message.setAttribute('role', error ? 'alert' : 'status');
    };
    const setBusy = (busy: boolean): void => {
        fileInput.disabled = busy;
        if (memberInput) memberInput.disabled = busy;
        submit.disabled = busy;
        cancel.classList.toggle('hidden', !busy);
        progress.classList.toggle('hidden', !busy);
    };

    cancel.addEventListener('click', async () => {
        cancelled = true;
        controller?.abort();
        if (activeSession) {
            try {
                await request(`${base}/${activeSession}`, { method: 'DELETE' });
            } catch {
                setMessage(
                    'Sesi unggah belum dapat dibatalkan. Coba lagi nanti.',
                    true,
                );
            }
        }
        activeSession = null;
        setBusy(false);
    });

    submit.addEventListener('click', async () => {
        if (
            !fileInput.reportValidity() ||
            (memberInput && !memberInput.reportValidity())
        )
            return;
        const file = fileInput.files?.[0];
        if (!file) return;
        if (file.size < 1 || (maxBytes > 0 && file.size > maxBytes)) {
            setMessage('Ukuran berkas melebihi batas persyaratan.', true);
            return;
        }
        const memberId = memberInput?.value ? Number(memberInput.value) : null;
        if (memberInput && !memberId) {
            setMessage('Pilih peserta yang terkait dengan dokumen.', true);
            return;
        }

        cancelled = false;
        controller = new AbortController();
        setBusy(true);
        setMessage('Menyiapkan unggahan…');
        progress.value = 0;
        try {
            const listResponse = await request(base, {
                signal: controller.signal,
            });
            const list: { sessions: UploadSession[] } =
                await listResponse.json();
            const resumable = list.sessions.find(
                (item) =>
                    item.requirementId === requirementId &&
                    item.memberId === memberId &&
                    item.fileName === file.name &&
                    item.fileSize === file.size,
            );
            let sessionId = resumable?.id;
            let expectedChunks = resumable?.expectedChunks;
            if (!sessionId || !expectedChunks) {
                const createResponse = await request(base, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        requirementId,
                        memberId,
                        fileName: file.name,
                        fileSize: file.size,
                    }),
                    signal: controller.signal,
                });
                const created: { id: string; expectedChunks: number } =
                    await createResponse.json();
                sessionId = created.id;
                expectedChunks = created.expectedChunks;
            }
            activeSession = sessionId;
            const resumeResponse = await request(`${base}/${sessionId}`, {
                signal: controller.signal,
            });
            const state: UploadState = await resumeResponse.json();
            const received = new Set(
                state.receivedChunks.map((chunk) => chunk.index),
            );
            for (let index = 0; index < expectedChunks; index++) {
                if (received.has(index)) {
                    progress.value = Math.round(
                        ((index + 1) / expectedChunks) * 100,
                    );
                    continue;
                }
                const start = index * state.chunkSize;
                const chunk = new FormData();
                chunk.append(
                    'file',
                    file.slice(
                        start,
                        Math.min(file.size, start + state.chunkSize),
                    ),
                    `chunk-${index}.bin`,
                );
                let attempts = 0;
                while (true) {
                    try {
                        await request(`${base}/${sessionId}/chunks/${index}`, {
                            method: 'PUT',
                            body: chunk,
                            signal: controller.signal,
                        });
                        break;
                    } catch (error) {
                        attempts++;
                        const status =
                            error instanceof Error && 'status' in error
                                ? Number(error.status)
                                : 0;
                        if (
                            cancelled ||
                            attempts >= 3 ||
                            (status >= 400 && status < 500 && status !== 429)
                        )
                            throw error;
                        const retryAfter =
                            error instanceof Error && 'retryAfter' in error
                                ? Number(error.retryAfter) * 1000
                                : 0;
                        setMessage('Koneksi terputus. Mencoba kembali…');
                        await wait(Math.max(400 * attempts, retryAfter));
                    }
                }
                progress.value = Math.round(
                    ((index + 1) / expectedChunks) * 100,
                );
                setMessage(`Mengunggah ${progress.value}%`);
            }
            const finalizeResponse = await request(
                `${base}/${sessionId}/finalize`,
                {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: '{}',
                    signal: controller.signal,
                },
            );
            const result: { securityStatus: string } =
                await finalizeResponse.json();
            activeSession = null;
            setMessage(
                result.securityStatus === 'clean'
                    ? 'Berkas lolos pemeriksaan keamanan.'
                    : 'Berkas tersimpan privat dan menunggu pemeriksaan keamanan.',
            );
            window.location.reload();
        } catch (error) {
            if (!cancelled) {
                setMessage(
                    error instanceof Error ? error.message : 'Unggahan gagal.',
                    true,
                );
            }
        } finally {
            controller = null;
            setBusy(false);
        }
    });
}

function initializeAll(): void {
    document
        .querySelectorAll<HTMLElement>('[data-collectiva-upload]')
        .forEach(initialize);
}

document.addEventListener('click', async (event) => {
    const button = (event.target as Element | null)?.closest<HTMLButtonElement>(
        '[data-document-delete]',
    );
    if (
        !button?.dataset.documentDelete ||
        !window.confirm('Hapus dokumen ini?')
    )
        return;
    button.disabled = true;
    try {
        await request(button.dataset.documentDelete, { method: 'DELETE' });
        window.location.reload();
    } catch (error) {
        button.disabled = false;
        window.alert(
            error instanceof Error
                ? error.message
                : 'Dokumen belum dapat dihapus.',
        );
    }
});

document.addEventListener('DOMContentLoaded', initializeAll);
document.addEventListener('livewire:navigated', initializeAll);
new MutationObserver((mutations) => {
    if (
        mutations.some((mutation) =>
            Array.from(mutation.addedNodes).some(
                (node) =>
                    node instanceof Element &&
                    (node.matches('[data-collectiva-upload]') ||
                        node.querySelector('[data-collectiva-upload]')),
            ),
        )
    )
        initializeAll();
}).observe(document.documentElement, { childList: true, subtree: true });
initializeAll();
