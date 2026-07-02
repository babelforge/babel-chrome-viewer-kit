const fileViewerSupport = 'file-viewer';
const viewerChangedEvent = 'viewer-changed';
const messageRelayChannelName = 'babelchrome-message-relay';
const openWithCachePrefix = 'babelchrome.viewer-kit.open-with.';
const relayChannel = 'undefined' === typeof BroadcastChannel ? null : new BroadcastChannel(messageRelayChannelName);
const forms = document.querySelectorAll<HTMLFormElement>('[data-open-with]');
const openWithControls: OpenWithControl[] = [];
const pendingApplicationIdsByExtension = new Map<string, string>();

relayChannel?.addEventListener('message', (event) => {
    applyRelayEnvelope(event.data);
});

for (const form of forms) {
    const extension = form.dataset.extension ?? '';
    const sourceId = form.dataset.sourceId ?? '';
    const select = form.querySelector<HTMLSelectElement>('[data-open-with-select]');

    if ('' === extension || '' === sourceId || null === select) {
        continue;
    }

    openWithControls.push({extension, select});
    void hydrateOpenWithControl(form, select, extension, sourceId);
}

/**
 * Returns the current viewer token from the page URL.
 *
 * @return the token query value when present
 */
function currentViewerToken(): string {
    return new URL(window.location.href).searchParams.get('token') ?? '';
}

/**
 * Returns an internal viewer URL with the current token attached.
 *
 * @param path the internal path
 *
 * @return the tokenized internal URL
 */
function internalViewerUrl(path: string): string {
    const url = new URL(path, window.location.origin);
    const token = currentViewerToken();
    if ('' !== token) {
        url.searchParams.set('token', token);
    }

    return `${url.pathname}${url.search}`;
}

/**
 * Hydrates one Open With form.
 *
 * @param form the form element
 * @param select the application selector
 * @param extension the current file extension
 * @param sourceId the current source identifier
 */
async function hydrateOpenWithControl(
    form: HTMLFormElement,
    select: HTMLSelectElement,
    extension: string,
    sourceId: string,
): Promise<void> {
    const cachedPayload = readCachedOpenWithPayload(extension);
    let currentPayloadSignature = '';
    if (null !== cachedPayload) {
        fillOpenWithSelect(select, cachedPayload);
        currentPayloadSignature = openWithPayloadSignature(cachedPayload);
        applyPendingApplicationId(extension, select);
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        void openSourceWithApplication(sourceId, select.value);
    });

    select.addEventListener('change', () => {
        void saveOpenWithPreference(extension, select.value);
    });

    try {
        const response = await fetch(internalViewerUrl(`/internal/open-with/list/${encodeURIComponent(extension)}`));
        if (!response.ok) {
            return;
        }

        const payload = await response.json() as OpenWithListPayload;
        writeCachedOpenWithPayload(extension, payload);
        if (currentPayloadSignature === openWithPayloadSignature(payload)) {
            return;
        }

        updateOpenWithSelectWhenIdle(select, payload, extension);
    } catch {
        return;
    }
}

/**
 * Updates the Open With selector without interrupting an active interaction.
 *
 * @param select the application selector
 * @param payload the Open With applications payload
 * @param extension the current file extension
 */
function updateOpenWithSelectWhenIdle(
    select: HTMLSelectElement,
    payload: OpenWithListPayload,
    extension: string,
): void {
    const applyPayload = (): void => {
        fillOpenWithSelect(select, payload);
        applyPendingApplicationId(extension, select);
    };

    if (document.activeElement === select) {
        select.addEventListener('blur', applyPayload, {once: true});

        return;
    }

    applyPayload();
}

/**
 * Replaces selector options with the Open With payload.
 *
 * @param select the application selector
 * @param payload the Open With applications payload
 */
function fillOpenWithSelect(select: HTMLSelectElement, payload: OpenWithListPayload): void {
    select.replaceChildren();
    for (const app of payload.apps) {
        const option = document.createElement('option');
        option.value = app.applicationId;
        option.textContent = app.name;
        option.selected = payload.default === app.applicationId;
        select.appendChild(option);
    }
}

/**
 * Reads the cached Open With payload for one extension.
 *
 * @param extension the current file extension
 *
 * @return the cached payload when valid
 */
function readCachedOpenWithPayload(extension: string): OpenWithListPayload | null {
    try {
        const encoded = window.localStorage.getItem(openWithCacheKey(extension));
        if (null === encoded) {
            return null;
        }

        return normalizeOpenWithPayload(JSON.parse(encoded));
    } catch {
        return null;
    }
}

/**
 * Writes the Open With payload cache for one extension.
 *
 * @param extension the current file extension
 * @param payload the payload to cache
 */
function writeCachedOpenWithPayload(extension: string, payload: OpenWithListPayload): void {
    try {
        window.localStorage.setItem(openWithCacheKey(extension), JSON.stringify(payload));
    } catch {
        return;
    }
}

/**
 * Builds the Open With cache key for one extension.
 *
 * @param extension the current file extension
 *
 * @return the storage key
 */
function openWithCacheKey(extension: string): string {
    return `${openWithCachePrefix}${extension.toLowerCase()}`;
}

/**
 * Creates a stable signature for one Open With payload.
 *
 * @param payload the payload to sign
 *
 * @return the stable payload signature
 */
function openWithPayloadSignature(payload: OpenWithListPayload): string {
    const defaultApplicationId = payload.default ?? '';
    const appsSignature = payload.apps
        .map((app) => `${app.applicationId}\u0000${app.name}\u0000${app.path}`)
        .join('\u0001');

    return `${defaultApplicationId}\u0002${appsSignature}`;
}

/**
 * Normalizes an unknown value into an Open With payload.
 *
 * @param value the candidate payload
 *
 * @return the normalized payload when valid
 */
function normalizeOpenWithPayload(value: unknown): OpenWithListPayload | null {
    if (null === value || 'object' !== typeof value) {
        return null;
    }

    const candidate = value as Record<string, unknown>;
    if (!Array.isArray(candidate.apps)) {
        return null;
    }

    const apps: OpenWithApplication[] = [];
    for (const app of candidate.apps) {
        if (null === app || 'object' !== typeof app) {
            continue;
        }

        const item = app as Record<string, unknown>;
        if ('string' !== typeof item.applicationId || 'string' !== typeof item.name || 'string' !== typeof item.path) {
            continue;
        }

        apps.push({
            applicationId: item.applicationId,
            name: item.name,
            path: item.path,
        });
    }

    if (0 === apps.length) {
        return null;
    }

    return {
        default: 'string' === typeof candidate.default ? candidate.default : null,
        apps,
    };
}

/**
 * Stores the shared Open With preference and relays the change to compatible viewer tabs.
 *
 * @param extension the current file extension
 * @param applicationId the selected application bundle identifier
 */
async function saveOpenWithPreference(extension: string, applicationId: string): Promise<void> {
    const response = await fetch(internalViewerUrl(`/internal/open-with/set/${encodeURIComponent(extension)}`), {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({applicationId}),
    });

    if (!response.ok) {
        return;
    }

    await relayMessage({
        supports: fileViewerSupport,
        message: {
            event: viewerChangedEvent,
            extension,
            applicationId,
        },
    });
}

/**
 * Sends an opaque message envelope through the BabelChrome relay and the page channel.
 *
 * @param envelope the message envelope
 */
async function relayMessage(envelope: RelayEnvelope): Promise<void> {
    const response = await fetch(internalViewerUrl('/internal/message-relay'), {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(envelope),
    });

    if (!response.ok) {
        return;
    }

    relayChannel?.postMessage(envelope);
}

/**
 * Applies one relayed message when it targets file viewers.
 *
 * @param envelope the relayed message envelope
 */
function applyRelayEnvelope(envelope: unknown): void {
    if (!isRelayEnvelope(envelope)) {
        return;
    }

    if (fileViewerSupport !== envelope.supports || viewerChangedEvent !== envelope.message.event) {
        return;
    }

    const extension = typeof envelope.message.extension === 'string' ? envelope.message.extension : '';
    const applicationId = typeof envelope.message.applicationId === 'string' ? envelope.message.applicationId : '';

    if ('' === extension || '' === applicationId) {
        return;
    }

    pendingApplicationIdsByExtension.set(extension, applicationId);
    for (const control of openWithControls) {
        if (extension !== control.extension) {
            continue;
        }

        applyPendingApplicationId(extension, control.select);
    }
}

/**
 * Checks whether an unknown value is a relay envelope.
 *
 * @param value the candidate value
 *
 * @return true when the value has the expected envelope shape
 */
function isRelayEnvelope(value: unknown): value is RelayEnvelope {
    if (null === value || 'object' !== typeof value) {
        return false;
    }

    const candidate = value as Record<string, unknown>;
    const message = candidate.message;

    return 'string' === typeof candidate.supports && null !== message && 'object' === typeof message;
}

/**
 * Applies a pending application id to one selector when the option exists.
 *
 * @param extension the current file extension
 * @param select the application selector
 */
function applyPendingApplicationId(extension: string, select: HTMLSelectElement): void {
    const applicationId = pendingApplicationIdsByExtension.get(extension) ?? '';
    if ('' === applicationId) {
        return;
    }

    const hasOption = Array.from(select.options).some((option) => applicationId === option.value);
    if (hasOption) {
        select.value = applicationId;
    }
}

/**
 * Requests BabelChrome to open a source file with an application.
 *
 * @param sourceId the current source identifier
 * @param applicationId the selected application bundle identifier
 */
async function openSourceWithApplication(sourceId: string, applicationId: string): Promise<void> {
    await fetch(internalViewerUrl('/internal/open-with/open'), {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({applicationId, sourceId}),
    });
}

interface OpenWithListPayload {
    default: string | null;
    apps: OpenWithApplication[];
}

interface OpenWithApplication {
    applicationId: string;
    name: string;
    path: string;
}

interface OpenWithControl {
    extension: string;
    select: HTMLSelectElement;
}

interface RelayEnvelope {
    supports: string;
    message: RelayMessage;
}

interface RelayMessage {
    event: string;
    extension?: string;
    applicationId?: string;
    [key: string]: unknown;
}
