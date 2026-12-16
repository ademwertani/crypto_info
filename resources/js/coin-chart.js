// Bundles lightweight-charts via Vite instead of loading it from
// unpkg.com — same origin as every other asset (no extra DNS/TLS round
// trip), long-term cached under the hashed /build/ filename, compressed
// like the rest of the bundle. Exposed as window.LightweightCharts so the
// inline chart scripts in crypto/show.blade.php (initCharts(),
// setTimeframe(), etc.) and market/compare.blade.php can use it.
import * as LightweightCharts from 'lightweight-charts';
import { loadPriceHistory } from './price-history';
import { chartTheme, fade } from './chart-theme';

globalThis.LightweightCharts = LightweightCharts;
globalThis.loadPriceHistory = loadPriceHistory;
globalThis.chartTheme = chartTheme;
globalThis.fade = fade;

// Module scripts are always deferred (run after the document is fully
// parsed), so the classic inline chart-bootstrap scripts in those two
// views can't just call LightweightCharts.* at the bottom
// of their own (synchronous) execution — they would run first. They listen for
// this event instead of relying on script-tag ordering.
globalThis.dispatchEvent(new Event('lightweight-charts-ready'));
