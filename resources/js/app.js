import Alpine from 'alpinejs';
import './pwa';
import './click-feedback';
import { LocationTracker, locationPermissionState } from './location-tracker';

window.LocationTracker = LocationTracker;

/**
 * Localização do estudante logado: o navegador pede a permissão assim que o
 * app abre, e a posição é reenviada no máximo a cada LOCATION_INTERVAL_MS
 * (base das "Pessoas próximas" na tela de amigos).
 */
const LOCATION_INTERVAL_MS = 10 * 60 * 1000;
const LOCATION_SENT_AT_KEY = 'unifocus_location_sent_at';
const locationEndpoint = document.querySelector('meta[name="location-endpoint"]')?.content;

/**
 * Texto do modal de localização para cada LocationError.reason.
 *
 * @type {Record<string, {icon: string, title: string, message: string, hint?: string, canRetry: boolean, reload?: boolean}>}
 */
const LOCATION_FEEDBACK = {
    denied: {
        icon: 'location_off',
        title: 'Localização bloqueada',
        message: 'O UniFocus não tem permissão para acessar sua localização, por isso não dá para mostrar quem estuda perto de você.',
        hint: 'Para liberar: toque no cadeado ao lado do endereço (ou em Configurações do app > Permissões > Localização), escolha "Permitir" e depois toque em Atualizar.',
        canRetry: false,
    },
    unavailable: {
        icon: 'gps_off',
        title: 'Não encontramos sua posição',
        message: 'O aparelho não conseguiu determinar onde você está.',
        hint: 'Confira se a localização (GPS) do celular está ligada e tente de novo.',
        canRetry: true,
    },
    timeout: {
        icon: 'timer_off',
        title: 'A localização demorou demais',
        message: 'O sinal de GPS não respondeu a tempo.',
        hint: 'Tente novamente, de preferência perto de uma janela ou com o Wi-Fi ligado.',
        canRetry: true,
    },
    unsupported: {
        icon: 'location_disabled',
        title: 'Localização indisponível',
        message: 'Este navegador ou dispositivo não oferece acesso à localização.',
        canRetry: false,
    },
    insecure: {
        icon: 'lock_open',
        title: 'Conexão não segura',
        message: 'O navegador só libera a localização em páginas acessadas por HTTPS.',
        canRetry: false,
    },
    network: {
        icon: 'wifi_off',
        title: 'Sem conexão',
        message: 'Encontramos sua posição, mas não conseguimos enviá-la ao UniFocus.',
        hint: 'Verifique sua internet e tente novamente.',
        canRetry: true,
    },
    session: {
        icon: 'login',
        title: 'Sessão expirada',
        message: 'Sua sessão terminou. Recarregue a página para entrar de novo.',
        canRetry: false,
        reload: true,
    },
    server: {
        icon: 'error',
        title: 'Não foi possível salvar',
        message: 'Algo deu errado ao registrar sua localização.',
        hint: 'Tente novamente em alguns instantes.',
        canRetry: true,
    },
};

const readLocationSentAt = () => {
    try {
        return Number(localStorage.getItem(LOCATION_SENT_AT_KEY)) || 0;
    } catch {
        return 0;
    }
};

const shareLocation = ({ onSuccess = () => {}, onError = () => {} } = {}) => {
    new LocationTracker({
        endpoint: locationEndpoint,
        source: 'browser_gps',
        onSuccess: (data) => {
            try {
                localStorage.setItem(LOCATION_SENT_AT_KEY, String(Date.now()));
            } catch {
                // Sem storage: só reenvia a posição na próxima abertura.
            }
            onSuccess(data);
        },
        onError,
    }).captureOnce();
};

/**
 * Envio automático ao abrir o app. Fica em silêncio quando falha: se o
 * usuário já bloqueou, não insistimos no pedido; o modal só aparece quando
 * ele toca em Atualizar (shareLocationButton).
 */
if (locationEndpoint && Date.now() - readLocationSentAt() > LOCATION_INTERVAL_MS) {
    locationPermissionState().then((state) => {
        if (state !== 'denied') {
            shareLocation({ onError: (err) => console.debug('[localização]', err.reason, err.message) });
        }
    });
}

/** Conteúdo do modal de localização (components/location-feedback-modal). */
Alpine.store('locationFeedback', {
    icon: 'location_off',
    title: '',
    message: '',
    hint: '',
    canRetry: false,
    reload: false,
    onRetry: null,

    open(reason, onRetry = null) {
        const feedback = LOCATION_FEEDBACK[reason] ?? LOCATION_FEEDBACK.server;

        Object.assign(this, { hint: '', reload: false, ...feedback, onRetry });
        window.dispatchEvent(new CustomEvent('open-modal', { detail: 'location-feedback' }));
    },

    close() {
        window.dispatchEvent(new CustomEvent('close-modal', { detail: 'location-feedback' }));
    },

    retry() {
        this.close();
        this.onRetry?.();
    },
});

/** Botão "Atualizar" das pessoas próximas: envia a posição agora e recarrega a lista. */
Alpine.data('shareLocationButton', () => ({
    busy: false,

    share() {
        if (!locationEndpoint || this.busy) {
            return;
        }

        this.busy = true;
        shareLocation({
            onSuccess: () => window.location.reload(),
            onError: (err) => {
                this.busy = false;
                Alpine.store('locationFeedback').open(err.reason, () => this.share());
            },
        });
    },
}));

/**
 * Botão "Adicionar" das pessoas próximas: envia o pedido por fetch e troca o
 * botão na hora (Pedido enviado / Mensagem), sem esperar a página recarregar.
 * Sem JS, o <form> continua funcionando com o POST normal.
 */
Alpine.data('friendRequestButton', () => ({
    state: 'idle',
    error: '',
    chatUrl: '',

    async send(form) {
        if (this.state === 'busy') {
            return;
        }

        this.state = 'busy';
        this.error = '';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
                credentials: 'same-origin',
            });
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                this.state = 'idle';
                this.error = response.status === 419
                    ? 'Sua sessão expirou. Recarregue a página.'
                    : Object.values(data.errors ?? {}).flat()[0] ?? 'Não foi possível enviar o pedido. Tente novamente.';

                return;
            }

            this.chatUrl = data.chatUrl;
            this.state = data.accepted ? 'friends' : 'sent';
        } catch {
            this.state = 'idle';
            this.error = 'Sem conexão. Tente novamente.';
        }
    },
}));

/**
 * Tema claro/escuro.
 *
 * O atributo data-theme no <html> é a única chave do tema: o Tailwind está
 * configurado com darkMode: ['selector', '[data-theme="dark"]'], então trocar
 * este atributo já reposiciona todas as cores do design system.
 *
 * O valor inicial é aplicado por um script inline no <head> (evita flash de
 * tema errado); aqui apenas mantemos o estado reativo para a UI.
 */
Alpine.store('theme', {
    current: document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light',

    get isDark() {
        return this.current === 'dark';
    },

    toggle() {
        this.current = this.isDark ? 'light' : 'dark';
        document.documentElement.dataset.theme = this.current;

        try {
            localStorage.setItem('unifocus_theme', this.current);
        } catch {
            // Modo privado / cookies bloqueados: o tema vale só para esta aba.
        }
    },
});

/**
 * Flashcard 3D da revisão diária. O baralho vem do servidor (questões
 * aprovadas das matérias que o estudante está cursando).
 *
 * @param {Array<{topic: string, tag: string, question: string, answer: string}>} deck
 */
Alpine.data('flashcard', (deck = []) => ({
    index: 0,
    flipped: false,
    deck,

    get card() {
        return this.deck[this.index];
    },

    flip() {
        this.flipped = !this.flipped;
    },

    reveal() {
        this.flipped = true;
    },

    /** Desvira o card antes de trocar o conteúdo, para não entregar a resposta. */
    next() {
        this.flipped = false;

        setTimeout(() => (this.index = (this.index + 1) % this.deck.length), 300);
    },
}));

const CALENDAR_MONTHS = [
    'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho',
    'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro',
];

const CALENDAR_WEEKDAYS = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];

/**
 * Estado e utilitários compartilhados pelos calendários mensais (por matéria e agenda geral).
 * Os campos extras são mesclados antes dos getters no mesmo objeto literal para que os
 * getters permaneçam reativos (spread de um objeto com getters os avaliaria cedo demais).
 */
const createCalendarBase = ({ initialYear, initialMonth, today, resolveItems, collectDates, extra = {} }) => ({
    ...extra,
    view: 'calendar',
    year: initialYear,
    month: initialMonth,
    today,
    selectedDate: null,
    months: CALENDAR_MONTHS,
    weekdays: CALENDAR_WEEKDAYS,

    init() {
        if (resolveItems(this, this.today).length > 0) {
            this.selectedDate = this.today;
        }

        if (typeof this.$nextTick === 'function') {
            this.$nextTick(() => {
                const m = this.month;
                const y = this.year;
                this.month = m;
                this.year = y;
            });
        }
    },

    get yearOptions() {
        const years = new Set([this.year, Number(this.today.slice(0, 4))]);
        collectDates(this).forEach((iso) => {
            if (iso) {
                years.add(Number(iso.slice(0, 4)));
            }
        });

        const min = Math.min(...years) - 1;
        const max = Math.max(...years) + 1;

        return Array.from({ length: max - min + 1 }, (_, i) => min + i);
    },

    prevMonth() {
        if (this.month === 0) {
            this.month = 11;
            this.year -= 1;
        } else {
            this.month -= 1;
        }
    },

    nextMonth() {
        if (this.month === 11) {
            this.month = 0;
            this.year += 1;
        } else {
            this.month += 1;
        }
    },

    toIso(year, monthIndex, day) {
        const m = String(monthIndex + 1).padStart(2, '0');
        const d = String(day).padStart(2, '0');

        return `${year}-${m}-${d}`;
    },

    get cells() {
        const firstDay = new Date(this.year, this.month, 1);
        const startOffset = firstDay.getDay(); // Domingo = 0
        const daysInMonth = new Date(this.year, this.month + 1, 0).getDate();
        const prevMonthDays = new Date(this.year, this.month, 0).getDate();
        const grid = [];

        for (let i = startOffset - 1; i >= 0; i--) {
            const day = prevMonthDays - i;
            const prevDate = new Date(this.year, this.month - 1, day);
            grid.push(this.buildCell(prevDate.getFullYear(), prevDate.getMonth(), day, false));
        }

        for (let day = 1; day <= daysInMonth; day++) {
            grid.push(this.buildCell(this.year, this.month, day, true));
        }

        const remaining = (7 - (grid.length % 7)) % 7;
        for (let day = 1; day <= remaining; day++) {
            const nextDate = new Date(this.year, this.month + 1, day);
            grid.push(this.buildCell(nextDate.getFullYear(), nextDate.getMonth(), day, false));
        }

        return grid;
    },

    buildCell(year, monthIndex, day, inMonth) {
        const iso = this.toIso(year, monthIndex, day);
        const items = resolveItems(this, iso);

        return {
            iso,
            day,
            inMonth,
            isToday: iso === this.today,
            count: items.length,
            hasOverdue: items.some((item) => item.isOverdue),
            hasExam: items.some((item) => item.category === 'exam'),
            hasDelivery: items.some((item) => item.category === 'delivery'),
            hasEvent: items.some((item) => item.category === 'event'),
            hasLesson: items.some((item) => item.category === 'lesson'),
        };
    },

    selectDay(cell) {
        if (!cell.inMonth) {
            this.year = Number(cell.iso.slice(0, 4));
            this.month = Number(cell.iso.slice(5, 7)) - 1;
        }
        this.selectedDate = this.selectedDate === cell.iso ? null : cell.iso;
    },

    get selectedItems() {
        return this.selectedDate ? resolveItems(this, this.selectedDate) : [];
    },

    get selectedDateFormatted() {
        if (!this.selectedDate) return '';
        const [y, m, d] = this.selectedDate.split('-');

        return `${d}/${m}/${y}`;
    },
});

/**
 * Calendário interativo da matéria (grade mensal + aba de lembretes).
 */
Alpine.data('subjectCalendar', ({ initialYear, initialMonth, today, activities = [], events = [] }) =>
    createCalendarBase({
        initialYear,
        initialMonth,
        today,
        resolveItems: (state, iso) => [
            ...state.activities.filter((a) => a.date === iso),
            ...state.events.filter((e) => iso >= e.startsOn && iso <= e.endsOn),
        ],
        collectDates: (state) => [
            ...state.activities.map((a) => a.date),
            ...state.events.flatMap((e) => [e.startsOn, e.endsOn]),
        ],
        extra: { activities, events },
    })
);

/**
 * Agenda geral do estudante (todas as matérias, filtros, calendário mensal e lembretes).
 */
Alpine.data('generalAgenda', ({ initialYear, initialMonth, today, activities = [], lessons = [], events = [] }) =>
    createCalendarBase({
        initialYear,
        initialMonth,
        today,
        resolveItems: (state, iso) => {
            const dayActivities = state.activities.filter((a) => a.date === iso && state.matchesItem(a));
            const dayLessons = state.lessons.filter((l) => l.date === iso && state.matchesItem(l));
            const dayEvents = state.events.filter((e) => iso >= e.startsOn && iso <= e.endsOn && state.matchesItem(e));

            return [...dayActivities, ...dayLessons, ...dayEvents];
        },
        collectDates: (state) => [
            ...state.activities.map((a) => a.date),
            ...state.lessons.map((l) => l.date),
            ...state.events.flatMap((e) => [e.startsOn, e.endsOn]),
        ],
        extra: {
            selectedSubject: 'all',
            selectedCategory: 'all',
            activities,
            lessons,
            events,

            matchesItem(item) {
                if (this.selectedCategory === 'deadlines' && !['exam', 'delivery'].includes(item.category)) {
                    return false;
                }
                if (this.selectedCategory === 'lessons' && item.category !== 'lesson') {
                    return false;
                }
                if (this.selectedCategory === 'events' && item.category !== 'event') {
                    return false;
                }

                if (this.selectedSubject !== 'all') {
                    if (item.kind === 'event') {
                        return true;
                    }

                    return Number(item.subjectId) === Number(this.selectedSubject);
                }

                return true;
            },

            matchesSection(section) {
                return this.selectedCategory === 'all' || this.selectedCategory === section;
            },

            matchesSubject(subjectId) {
                return this.selectedSubject === 'all' || Number(subjectId) === Number(this.selectedSubject);
            },
        },
    })
);

/**
 * Mini-calendário interativo da coluna direita na Home Desktop (estilo Learnthru).
 */
Alpine.data('miniAgendaCalendar', ({ initialYear, initialMonth, today, activities = [], lessons = [], events = [] }) =>
    createCalendarBase({
        initialYear,
        initialMonth,
        today,
        resolveItems: (state, iso) => [
            ...state.activities.filter((a) => a.date === iso),
            ...state.lessons.filter((l) => l.date === iso),
            ...state.events.filter((e) => iso >= e.startsOn && iso <= e.endsOn),
        ],
        collectDates: (state) => [
            ...state.activities.map((a) => a.date),
            ...state.lessons.map((l) => l.date),
            ...state.events.flatMap((e) => [e.startsOn, e.endsOn]),
        ],
        extra: { activities, lessons, events },
    })
);

/**
 * Controlador de expansão animada da Agenda na Home Desktop:
 * expande o painel direito completando a área principal do site, sincroniza a URL
 * com /agenda e contabiliza a visita diária no StreakService.
 */
Alpine.data('desktopHomeAgenda', ({ dashboardUrl, agendaUrl, recordViewUrl, csrfToken }) => ({
    expanded: false,
    recordedOnce: false,

    init() {
        window.addEventListener('popstate', () => {
            const isAgendaPath = window.location.pathname.replace(/\/+$/, '') === new URL(agendaUrl, window.location.origin).pathname.replace(/\/+$/, '');
            this.expanded = isAgendaPath;
        });
    },

    expand() {
        if (this.expanded) {
            return;
        }

        this.expanded = true;
        window.scrollTo({ top: 0, behavior: 'smooth' });

        try {
            window.history.pushState({ agendaExpanded: true }, '', agendaUrl);
        } catch {
            // Ignora falha de pushState em contextos restritos.
        }

        if (!this.recordedOnce && recordViewUrl) {
            this.recordedOnce = true;
            fetch(recordViewUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            }).catch(() => {});
        }
    },

    collapse() {
        if (!this.expanded) {
            return;
        }

        this.expanded = false;
        window.scrollTo({ top: 0, behavior: 'smooth' });

        try {
            window.history.pushState({ agendaExpanded: false }, '', dashboardUrl);
        } catch {
            // Ignora falha de pushState.
        }
    },
}));

window.Alpine = Alpine;

Alpine.start();
