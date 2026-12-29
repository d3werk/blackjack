(() => {
    'use strict';
    const root = document.querySelector('#spiel.bj');
    if (!root) return;

    const init = () => {
        const chips = root.querySelector('.bj-chips');
        if (chips) chips.hidden = false;
    };
    init();

    root.addEventListener('click', event => {
        const button = event.target.closest('[data-chip],[data-clear]');
        if (!button) return;
        const field = button.form.elements.bet;
        const value = Number(field.value) + Number(button.dataset.chip || 0);
        field.value = button.dataset.clear ? '' : Math.min(value, Math.floor(field.max / 5) * 5);
        field.focus({preventScroll: true});
    });

    root.addEventListener('keydown', event => {
        if (event.repeat || event.altKey || event.ctrlKey || event.metaKey ||
            !event.target.closest('.bj-table') || event.target.closest('input,textarea,select,[contenteditable]')) return;
        const move = {h: 'hit', s: 'stand', d: 'double', p: 'split'}[event.key.toLowerCase()];
        if (move) root.querySelector('button[value="' + move + '"]')?.click();
    });

    root.addEventListener('submit', async event => {
        const form = event.target;
        if (!form.matches('.bj-actions,.bj-reset') || !event.submitter || !window.fetch || !window.DOMParser) return;
        event.preventDefault();
        if (root.hasAttribute('aria-busy')) return;
        const data = new FormData(form);
        data.set('bjAction', event.submitter.value);
        root.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(form.action, {method: 'POST', body: data, cache: 'no-store', mode: 'same-origin'});
            if (!response.ok) throw Error();
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const updated = page.querySelector('#spiel.bj');
            if (!updated) throw Error();
            if (!updated.querySelector('.bj-actions')) {
                location.assign(form.action.split('#')[0]);
                return;
            }

            // Keep the selected leaderboards and rules open across turns.
            const panels = '.bj-board,.bj-rules';
            const previous = root.querySelectorAll(panels);
            updated.querySelectorAll(panels).forEach((panel, i) => {
                if (previous[i]) panel.open = previous[i].open;
            });
            // A page may also use separate ranking elements with different categories.
            const boards = page.querySelectorAll('.bj-ranking .bj-board');
            document.querySelectorAll('.bj-ranking .bj-board').forEach((board, i) => {
                if (boards[i]) board.replaceChildren(...boards[i].childNodes);
            });
            root.replaceChildren(...updated.childNodes);
            init();
            const error = root.querySelector('[role="alert"]');
            if (error) error.focus();
            else root.querySelector('.bj-message')?.focus({preventScroll: true});
        } catch {
            // A request may have been accepted. Never resubmit the same move automatically.
            const link = document.createElement('a');
            link.href = form.action.split('#')[0];
            link.textContent = 'Übertragung unklar. Gespeicherten Spielstand neu laden';
            form.replaceChildren(link);
            link.focus();
        } finally {
            root.removeAttribute('aria-busy');
        }
    });
})();
