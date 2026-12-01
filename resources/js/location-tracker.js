/**
 * Captura a posição do GPS do navegador uma vez e envia para o servidor
 * (UserLocationController). O dono do registro é sempre quem está logado,
 * por isso não há user_id aqui.
 *
 * Toda falha chega ao onError como LocationError, com um `reason` que a UI
 * usa para escolher a mensagem (ver LOCATION_FEEDBACK em app.js).
 *
 * Uso:
 *   new window.LocationTracker({ onSuccess: (data) => ..., onError: (err) => err.reason }).captureOnce();
 */
const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/**
 * @typedef {'unsupported'|'insecure'|'denied'|'unavailable'|'timeout'|'network'|'server'|'session'} LocationErrorReason
 */
export class LocationError extends Error {
    /**
     * @param {LocationErrorReason} reason
     * @param {string} message
     */
    constructor(reason, message) {
        super(message);
        this.name = 'LocationError';
        this.reason = reason;
    }
}

/** Códigos do GeolocationPositionError (PERMISSION_DENIED=1, POSITION_UNAVAILABLE=2, TIMEOUT=3). */
const GEO_ERROR_REASONS = { 1: 'denied', 2: 'unavailable', 3: 'timeout' };

/**
 * Estado da permissão sem disparar o pedido ao usuário.
 *
 * @returns {Promise<'granted'|'denied'|'prompt'|'unknown'>}
 */
export const locationPermissionState = async () => {
    try {
        const status = await navigator.permissions?.query({ name: 'geolocation' });

        return status?.state ?? 'unknown';
    } catch {
        return 'unknown';
    }
};

export class LocationTracker {
    constructor({ endpoint = '/locations', source = 'webview_gps', onSuccess, onError } = {}) {
        this.endpoint = endpoint;
        this.source = source;
        this.onSuccess = onSuccess || (() => {});
        this.onError = onError || ((err) => console.error(err));
    }

    captureOnce(options = {}) {
        if (!window.isSecureContext) {
            this.onError(new LocationError('insecure', 'A localização só funciona em conexão segura (HTTPS).'));

            return;
        }

        if (!('geolocation' in navigator)) {
            this.onError(new LocationError('unsupported', 'Geolocalização não suportada neste dispositivo.'));

            return;
        }

        this.request({ enableHighAccuracy: true, timeout: 15000, maximumAge: 0, ...options }, true);
    }

    /**
     * Pede a posição. Se o GPS de alta precisão falhar (comum em ambientes
     * fechados), tenta uma vez com a localização aproximada da rede.
     */
    request(options, allowFallback) {
        navigator.geolocation.getCurrentPosition(
            (position) => this.send(position),
            (geoError) => {
                const reason = GEO_ERROR_REASONS[geoError.code] ?? 'unavailable';

                if (allowFallback && reason !== 'denied') {
                    this.request({ enableHighAccuracy: false, timeout: 15000, maximumAge: 5 * 60 * 1000 }, false);

                    return;
                }

                this.onError(new LocationError(reason, geoError.message || 'Falha ao obter a localização.'));
            },
            options,
        );
    }

    async send(position) {
        let response;

        try {
            response = await fetch(this.endpoint, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude,
                    accuracy: position.coords.accuracy,
                    source: this.source,
                }),
            });
        } catch {
            this.onError(new LocationError('network', 'Sem conexão com o servidor.'));

            return;
        }

        const json = await response.json().catch(() => ({}));

        if ([401, 419].includes(response.status)) {
            this.onError(new LocationError('session', 'Sessão expirada.'));

            return;
        }

        if (!response.ok || !json.ok) {
            this.onError(new LocationError('server', json.message || 'Falha ao enviar localização.'));

            return;
        }

        this.onSuccess(json.data);
    }
}
