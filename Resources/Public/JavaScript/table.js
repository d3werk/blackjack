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
        field.focus();
    });
    document.addEventListener('keydown', event => {
        if (event.repeat || event.altKey || event.ctrlKey || event.metaKey ||
            event.target.closest('input,textarea,select,[contenteditable]') ||
            (!root.contains(event.target) && event.target !== document.body)) return;
        const move = {h:'hit',s:'stand',d:'double',p:'split'}[event.key.toLowerCase()];
        if (move) root.querySelector('button[value="'+move+'"]')?.click();
    });
    root.addEventListener('submit', async event => {
        const form = event.target;
        if (!form.matches('.bj-actions') || !event.submitter) return;
        if (event.submitter.value === 'reset' && !confirm('Serie mit 1.000 Chips neu starten? Dein Rekord bleibt erhalten.')) {
            event.preventDefault();
            return;
        }
        if (!window.fetch || !window.DOMParser) return;
        event.preventDefault();
        if (root.hasAttribute('aria-busy')) return;
        const data = new FormData(form);
        data.set('bjAction', event.submitter.value);
        root.setAttribute('aria-busy','true');
        try {
            const response = await fetch(form.action, {method:'POST', body:data, cache:'no-store', mode:'same-origin'});
            if (!response.ok) throw Error();
            const updated = new DOMParser().parseFromString(await response.text(),'text/html').querySelector('#spiel.bj');
            if (!updated) throw Error();
            if (!updated.querySelector('.bj-actions')) {
                location.assign(form.action.split('#')[0]);
                return;
            }
            const rules = root.querySelector('.bj-rules').open;
            root.replaceChildren(...updated.childNodes);
            root.querySelector('.bj-rules').open = rules;
            init();
            root.querySelector('.bj-message')?.focus({preventScroll:true});
        } catch {
            const link = document.createElement('a');
            link.href = form.action.split('#')[0];
            link.textContent = 'Übertragung unklar. Gespeicherten Spielstand neu laden';
            form.replaceChildren(link);
        } finally {
            root.removeAttribute('aria-busy');
        }
    });
})();
