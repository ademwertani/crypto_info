// Colours of the charts, taken from the design tokens (resources/css/tokens.css).
// Read again on every call: they change with the theme, and the charts draw on
// a canvas that doesn't follow the CSS. Pages redraw on "theme-changed".
export function chartTheme() {
    const css = getComputedStyle(document.documentElement);
    const token = name => css.getPropertyValue(name).trim();
    const line = token('--line');
    const background = token('--surface');

    return {
        up:     token('--up'),
        down:   token('--down'),
        accent: token('--accent'),
        violet: token('--violet'),
        line,
        background,

        /** Options shared by every chart. */
        options: {
            layout:          { background: { color: background }, textColor: token('--ink-muted'), fontFamily: css.fontFamily },
            grid:            { vertLines: { color: line }, horzLines: { color: line } },
            rightPriceScale: { borderColor: line },
            leftPriceScale:  { borderColor: line },
            timeScale:       { borderColor: line },
        },
    };
}

/** '#35d39a' at 40% → 'rgba(53, 211, 154, 0.4)' (the chart library knows no CSS variables). */
export function fade(hex, alpha) {
    const [r, g, b] = [1, 3, 5].map(i => Number.parseInt(hex.slice(i, i + 2), 16));

    return `rgba(${r}, ${g}, ${b}, ${alpha})`;
}
