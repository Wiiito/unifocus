/**
 * Feedback imediato de clique para as telas renderizadas no servidor.
 *
 * Quase toda ação do app é um <form> POST ou um link que carrega outra página;
 * até a resposta chegar, nada mudava na tela e parecia que o clique não pegou.
 * Aqui, sem precisar mexer em cada view:
 *
 * - formulário enviado: barra de progresso no topo, spinner no botão e bloqueio
 *   de envio duplicado;
 * - link interno clicado: barra de progresso e o link fica esmaecido.
 *
 * Formulários/links tratados por JS (preventDefault: Alpine, Livewire, chat)
 * ficam de fora, porque não trocam de página. Estilos em resources/css/app.css.
 */

/** Se a página não trocar (download, resposta 204...), libera a tela depois disso. */
const SAFETY_RESET_MS = 15000;

let progressBar = null;
let safetyTimer = null;

const getProgressBar = () => {
    if (!progressBar) {
        progressBar = document.createElement('div');
        progressBar.className = 'page-progress';
        progressBar.setAttribute('aria-hidden', 'true');
        document.body.append(progressBar);
    }

    return progressBar;
};

const startProgress = () => {
    const bar = getProgressBar();

    // Reinicia a animação caso a barra já estivesse visível.
    bar.removeAttribute('data-state');
    void bar.offsetWidth;
    bar.dataset.state = 'loading';
    document.documentElement.setAttribute('aria-busy', 'true');

    clearTimeout(safetyTimer);
    safetyTimer = setTimeout(resetFeedback, SAFETY_RESET_MS);
};

const resetFeedback = () => {
    clearTimeout(safetyTimer);
    document.documentElement.removeAttribute('aria-busy');

    if (progressBar?.dataset.state === 'loading') {
        progressBar.dataset.state = 'done';
    }

    document.querySelectorAll('form[data-submitting]').forEach((form) => delete form.dataset.submitting);
    document.querySelectorAll('[data-busy]').forEach((button) => {
        delete button.dataset.busy;
        button.removeAttribute('aria-disabled');
    });
    document.querySelectorAll('[data-navigating]').forEach((link) => delete link.dataset.navigating);
};

/** Bloqueia o segundo envio do mesmo formulário (duplo toque) antes de qualquer outro handler. */
document.addEventListener('submit', (event) => {
    if (event.target instanceof HTMLFormElement && event.target.dataset.submitting) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
}, true);

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (event.defaultPrevented || !(form instanceof HTMLFormElement) || form.target === '_blank') {
        return;
    }

    form.dataset.submitting = 'true';

    const button = event.submitter ?? form.querySelector('button[type="submit"], button:not([type])');
    if (button instanceof HTMLButtonElement) {
        button.dataset.busy = 'true';
        button.setAttribute('aria-disabled', 'true');
    }

    startProgress();
});

const isPageNavigation = (link, event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return false;
    }

    if (link.hasAttribute('download') || (link.target && link.target !== '_self')) {
        return false;
    }

    const url = new URL(link.href, window.location.href);
    const isSamePageAnchor = url.pathname === window.location.pathname && url.search === window.location.search && url.hash !== '';

    return url.origin === window.location.origin && !isSamePageAnchor;
};

document.addEventListener('click', (event) => {
    const link = event.target instanceof Element ? event.target.closest('a[href]') : null;

    if (!link || !isPageNavigation(link, event)) {
        return;
    }

    link.dataset.navigating = 'true';
    startProgress();
});

/**
 * Voltar pelo histórico restaura a página do cache (bfcache) congelada no estado
 * de "carregando". Se ela saiu por um formulário, os dados dela já mudaram no
 * servidor: recarrega em vez de mostrar a versão antiga (que antes pedia um F5).
 */
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }

    if (document.querySelector('form[data-submitting]')) {
        window.location.reload();

        return;
    }

    resetFeedback();
});
