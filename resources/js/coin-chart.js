// Bundles lightweight-charts via Vite instead of loading it from
// unpkg.com — same origin as every other asset (no extra DNS/TLS round
// trip), long-term cached under the hashed /build/ filename, compressed
// like the rest of the bundle. Exposed as window.LightweightCharts so the
// existing inline chart script in resources/views/crypto/show.blade.php
// (initCharts(), setTimeframe(), etc.) keeps working completely unchanged —
// only how the library gets loaded changed, not how it's used.
import * as LightweightCharts from 'lightweight-charts';

globalThis.LightweightCharts = LightweightCharts;

// Module scripts are always deferred (run after the document is fully
// parsed), so the classic inline chart-bootstrap script in
// crypto/show.blade.php can't just call LightweightCharts.* at the bottom
// of its own (synchronous) execution — it would run first. It listens for
// this event instead of relying on script-tag ordering.
globalThis.dispatchEvent(new Event('lightweight-charts-ready'));
