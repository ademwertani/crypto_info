// Homepage: the search with suggestions, the strip of tracked coins, the long
// table and the globe. The page works without this file.

const rightToLeft = document.documentElement.dir === 'rtl';

/**
 * [slug, name, symbol, 24h change, logo] for each tracked coin, largest first.
 * Fetched when the visitor reaches for the search or the strip: most never
 * do, and the list weighs as much as a third of the page.
 */
let coins = [], loading = null;

function loadCoins() {
    loading ??= fetch('/api/tracked-coins').then(response => response.ok ? response.json() : []).catch(() => []).then(list => {
        coins = list;
        if (!list.length) loading = null;
    });
    return loading;
}

/** Same markup as resources/views/components/change.blade.php. */
function changeFigure(change) {
    const figure = document.createElement('span'), sign = document.createElement('span');
    figure.className = `change ${change > 0 ? 'tone-up' : change < 0 ? 'tone-down' : 'tone-neutral'}`;
    sign.className = 'sr-only';
    sign.textContent = change > 0 ? '+' : change < 0 ? '−' : '';
    figure.append(sign, change === null ? '—' : `${Math.abs(change).toFixed(2)}%`);
    return figure;
}

// ── Search ────────────────────────────────────────────────────────────────
// An ordinary form that gets a list of suggestions (ARIA combobox pattern).
// Enter without a choice submits the form, as before.
function suggest(form) {
    const input = form.querySelector('input'), list = form.querySelector('[role="listbox"]'), empty = form.querySelector('[data-empty]');
    let active = -1;

    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', list.id);

    const find = words => [
        coin => coin[2].toLowerCase() === words,
        coin => coin[1].toLowerCase().startsWith(words),
        coin => coin[2].toLowerCase().startsWith(words),
        coin => coin[1].toLowerCase().includes(words),
    ].reduce((found, test) => [...found, ...coins.filter(coin => test(coin) && !found.includes(coin))], []).slice(0, 6);

    function option([slug, name, symbol, synced, logo], index) {
        const change = globalThis.Alpine?.store('liveprices').change24h(slug) ?? synced;
        const item = document.createElement('li'), link = document.createElement('a');
        item.id = `${list.id}-${index}`;
        item.role = 'option';
        link.href = `/currencies/${slug}`;
        link.tabIndex = -1;
        const picture = document.createElement('img');
        Object.assign(picture, { src: logo ?? '', alt: '', width: 24, height: 24 });
        const label = document.createElement('span'), short = document.createElement('small');
        short.textContent = symbol;
        label.append(name, ' ', short);
        link.append(...(logo ? [picture] : []), label, changeFigure(change));
        item.append(link);
        return item;
    }

    function choose(index) {
        active = index;
        [...list.children].forEach((item, i) => item.setAttribute('aria-selected', String(i === active)));
        if (active < 0) input.removeAttribute('aria-activedescendant');
        else input.setAttribute('aria-activedescendant', list.children[active].id);
    }

    function show(open) {
        const words = input.value.trim().toLowerCase(), found = open && words ? find(words) : [];
        if (open && !coins.length) loadCoins().then(() => { if (coins.length && document.activeElement === input) show(true); });
        list.replaceChildren(...found.map(option));
        list.hidden = found.length === 0;
        empty.hidden = !(open && words && coins.length && found.length === 0);
        empty.textContent = empty.hidden ? '' : empty.dataset.empty;
        input.setAttribute('aria-expanded', String(!list.hidden));
        choose(-1);
    }

    show(false);
    form.addEventListener('pointerenter', loadCoins, { once: true });
    input.addEventListener('input', () => show(true));
    input.addEventListener('focus', () => show(true));
    form.addEventListener('focusout', event => { if (!form.contains(event.relatedTarget)) show(false); });
    // Keeps the focus in the field, so the list is still there when the click lands.
    list.addEventListener('pointerdown', event => event.preventDefault());
    input.addEventListener('keydown', event => {
        const step = { ArrowDown: 1, ArrowUp: -1 }[event.key];
        if (step && !list.hidden) {
            event.preventDefault();
            const count = list.children.length;
            choose(active < 0 ? (step > 0 ? 0 : count - 1) : (active + step + count) % count);
        } else if (event.key === 'Enter' && active >= 0) {
            event.preventDefault();
            list.children[active].firstElementChild.click();
        } else if (event.key === 'Escape' && !(list.hidden && empty.hidden)) {
            event.preventDefault();
            show(false);
        }
    });
}

// ── Strip of all tracked coins: names the bar under the pointer ───────────
function explain(strip) {
    const cursor = strip.querySelector('[data-pulse-cursor]'), note = strip.parentElement.querySelector('[data-pulse-note]'), text = note.textContent;

    function point(event) {
        if (!coins.length) loadCoins();
        const box = strip.getBoundingClientRect(), along = (event.clientX - box.left) / box.width;
        const index = Math.floor((rightToLeft ? 1 - along : along) * coins.length), coin = coins[index];
        if (!coin) return;
        note.replaceChildren(`${index + 1}. ${coin[1]} (${coin[2]}) `, changeFigure(coin[3]));
        cursor.hidden = false;
        cursor.style.insetInlineStart = `${(index + 0.35) / coins.length * 100}%`;
    }

    strip.addEventListener('pointermove', point);
    strip.addEventListener('pointerdown', point);
    strip.addEventListener('pointerleave', () => { cursor.hidden = true; note.textContent = text; });
}

// ── Table ─────────────────────────────────────────────────────────────────
function openRows(table) {
    table.tBodies[0].addEventListener('click', event => {
        const link = event.target.closest('tr')?.querySelector('.coin-link');
        if (!link || event.target.closest('a, button') || String(getSelection())) return;
        if (event.ctrlKey || event.metaKey) open(link.href);
        else link.click();
    });

    const button = document.querySelector('[data-show-rows]');
    button?.addEventListener('click', () => {
        table.removeAttribute('data-collapsed');
        button.remove();
        table.tBodies[0].rows[20].querySelector('.coin-link').focus({ preventScroll: true });
    });
}

// ── Globe ─────────────────────────────────────────────────────────────────
// The 3D code is only downloaded where it will run: not on phones, not for
// visitors who asked for less motion or less data.
const canRun = matchMedia('(min-width: 48rem) and (prefers-reduced-motion: no-preference)').matches && !navigator.connection?.saveData;

async function animate(stage) {
    const { startGlobe } = await import('./globe/scene');
    const globe = startGlobe(stage), button = document.querySelector('[data-globe-toggle]');
    if (!globe) return;

    button.hidden = false;
    button.addEventListener('click', () => {
        const paused = button.toggleAttribute('data-paused');
        button.setAttribute('aria-label', paused ? button.dataset.play : button.dataset.pause);
        if (paused) globe.pause();
        else globe.play();
    });
    stage.addEventListener('globe-stopped', () => { button.hidden = true; });
}

const run = (selector, start) => { const found = document.querySelector(selector); if (found) start(found); };

run('[data-coin-search]', suggest);
run('[data-pulse]', explain);
run('.coins', openRows);
if (canRun) {
    const whenIdle = globalThis.requestIdleCallback ?? (start => setTimeout(start, 300));
    run('[data-globe]', stage => whenIdle(() => animate(stage), { timeout: 2500 }));
}
