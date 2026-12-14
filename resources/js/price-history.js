// Price history for the charts of the coin and comparison pages.
//
// The visitor's browser asks CoinGecko itself: every visitor has their own
// quota there (a handful of requests a minute), the server would have to
// share one between all of them. Binance steps in when CoinGecko refuses,
// and for the years before the 365 days CoinGecko gives away for free.
import { SLUG_TO_BINANCE } from './binance-pairs';

const COINGECKO = 'https://api.coingecko.com/api/v3';
const BINANCE   = 'https://data-api.binance.vision/api/v3';

const KEEP_MS = 5 * 60 * 1000;
const DAY_MS  = 24 * 60 * 60 * 1000;

const loading = new Map();

/**
 * @param {string} slug                       CoinGecko id
 * @param {number|'max'} days
 * @param {{interval?: string, candles?: boolean}} options
 * @returns {Promise<{source: 'coingecko'|'binance', oneYearOnly: boolean, prices: {time: number, value: number}[],
 *     volumes: {time: number, value: number, up: boolean}[], candles: {time: number, open: number, high: number, low: number, close: number}[]}>}
 *     Rejects when neither source answers.
 */
export function loadPriceHistory(slug, days, { interval = '', candles = false } = {}) {
    const key = `price-history:${slug}:${days}:${interval}:${candles}`;
    const kept = recall(key);

    if (kept) return Promise.resolve(kept);
    if (loading.has(key)) return loading.get(key);

    const request = fetchHistory(slug, days, interval, candles)
        .then(history => { keep(key, history); return history; })
        .finally(() => loading.delete(key));

    loading.set(key, request);

    return request;
}

async function fetchHistory(slug, days, interval, candles) {
    const sources = [
        () => fromCoinGecko(slug, days === 'max' ? 365 : days, interval, candles, days === 'max'),
        () => fromBinance(slug, days, interval),
    ];

    if (days === 'max') sources.reverse();

    try {
        return await sources[0]();
    } catch (_) {
        return sources[1]();
    }
}

async function fromCoinGecko(slug, days, interval, candles, oneYearOnly) {
    const coin = `${COINGECKO}/coins/${encodeURIComponent(slug)}`;
    const [market, ohlc] = await Promise.all([
        json(`${coin}/market_chart?vs_currency=usd&days=${days}${interval ? `&interval=${interval}` : ''}`),
        // This one only knows a few periods; 2 days isn't among them.
        candles ? json(`${coin}/ohlc?vs_currency=usd&days=${days === 2 ? 7 : days}`) : [],
    ]);

    if (!market.prices?.length) throw new Error('No prices');

    const since = days === 2 ? Date.now() - 2 * DAY_MS : 0;

    return {
        source: 'coingecko',
        oneYearOnly,
        ...series(market.prices, market.total_volumes ?? []),
        candles: ascending(ohlc.filter(row => row[0] >= since).map(([ms, open, high, low, close]) => ({ time: seconds(ms), open, high, low, close }))),
    };
}

async function fromBinance(slug, days, interval) {
    const pair = SLUG_TO_BINANCE[slug];
    if (!pair) throw new Error('Not traded on Binance');

    const [size, count] = candleSize(days, interval);
    const rows = await json(`${BINANCE}/klines?symbol=${pair}&interval=${size}&limit=${count}`);

    // A pair that was renamed or removed still answers, with its last prices.
    if (!rows.length || rows.at(-1)[6] < Date.now()) throw new Error('No longer traded on Binance');

    const now = Date.now();

    return {
        source: 'binance',
        oneYearOnly: false,
        ...series(rows.map(row => [Math.min(row[6], now), Number(row[4])]), rows.map(row => [Math.min(row[6], now), Number(row[7])])),
        candles: rows.map(row => ({ time: seconds(row[0]), open: Number(row[1]), high: Number(row[2]), low: Number(row[3]), close: Number(row[4]) })),
    };
}

/** About the detail CoinGecko gives for the same period. */
function candleSize(days, interval) {
    if (days === 'max') return ['1w', 1000];
    if (days >= 30) return ['1d', days];

    return days === 1 && interval !== 'hourly' ? ['5m', 288] : ['1h', days * 24];
}

/** Both as [milliseconds, value]. A volume bar is green when the price rose since the bar before. */
function series(prices, volumes) {
    return {
        prices: ascending(prices.map(([ms, value]) => ({ time: seconds(ms), value }))),
        volumes: ascending(volumes.map(([ms, value], i) => ({
            time: seconds(ms),
            value,
            up: !prices[i] || !prices[i - 1] || prices[i][1] >= prices[i - 1][1],
        }))),
    };
}

/** lightweight-charts refuses two points in the same second. */
function ascending(points) {
    return points.filter((point, i) => i === 0 || point.time > points[i - 1].time);
}

const seconds = ms => Math.floor(ms / 1000);

async function json(url) {
    const response = await fetch(url);
    if (!response.ok) throw new Error(`HTTP ${response.status}`);

    return response.json();
}

// Kept for the whole visit, so that going back and forth between periods,
// coins and the comparison doesn't use up the quota.
function keep(key, history) {
    try { sessionStorage.setItem(key, JSON.stringify({ at: Date.now(), history })); } catch (_) { /* full or blocked: works without */ }
}

function recall(key) {
    try {
        const kept = JSON.parse(sessionStorage.getItem(key));

        return kept && Date.now() - kept.at < KEEP_MS ? kept.history : null;
    } catch (_) {
        return null;
    }
}
