@extends('layouts.app')
@section('content')

<div data-live-price>
    <div class="mb-6 flex items-end justify-between gap-4 flex-wrap">
        <div>
            <h1 class="text-2xl font-extrabold text-white">{{ __('watchlist.title') }}</h1>
            <p class="text-sm text-slate-400 mt-0.5">{{ __('watchlist.subtitle') }}</p>
        </div>
        <p class="text-sm text-slate-400" id="watchlist-count-line">
            {{ __('watchlist.count_label') }}:
            <span class="font-semibold text-white" id="watchlist-count-value">{{ $items->count() }}</span> / {{ $freeLimit }}
            @if ($items->count() >= $freeLimit)
                <span class="ml-1 text-amber-400">{{ __('watchlist.limit_reached_note') }}</span>
            @endif
        </p>
    </div>

    {{-- Empty state --}}
    <div id="watchlist-empty" class="{{ $items->isEmpty() ? '' : 'hidden' }} flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-slate-800 py-20 text-center">
        <div class="mb-2 flex h-14 w-14 items-center justify-center rounded-full bg-amber-500/10 border border-amber-500/20">
            <svg class="h-7 w-7 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.6" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.562.562 0 00-.586 0L6.982 21.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
            </svg>
        </div>
        <p class="font-semibold text-white">{{ __('watchlist.empty_title') }}</p>
        <p class="text-sm text-slate-500 max-w-sm">{{ __('watchlist.empty_subtitle') }}</p>
        <x-ui.button :href="route('market.gainers')" class="mt-2">
            {{ __('watchlist.empty_cta') }}
        </x-ui.button>
    </div>

    {{-- List --}}
    <div id="watchlist-content" class="{{ $items->isEmpty() ? 'hidden' : '' }}">
        <div class="overflow-x-auto rounded-xl border border-slate-800/80 bg-slate-900/40">
            <table class="w-full text-sm" aria-label="{{ __('watchlist.title') }}">
                <thead>
                    <tr class="border-b border-slate-800 bg-slate-900/80 text-2xs uppercase tracking-wider text-slate-500">
                        <th scope="col" class="px-2 py-3 w-8"><span class="sr-only">{{ __('watchlist.drag_hint') }}</span></th>
                        <th scope="col" class="px-2 py-3 w-8"><span class="sr-only">{{ __('watchlist.column_label') }}</span></th>
                        <th scope="col" class="px-4 py-3 text-left min-w-[160px]">{{ __('table.name') }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ __('table.price') }}</th>
                        <th scope="col" class="px-4 py-3 text-right w-20">{{ __('table.24h') }}</th>
                        <th scope="col" class="hidden sm:table-cell px-4 py-3 text-center w-24">{{ __('table.chart_7d') }}</th>
                    </tr>
                </thead>
                <tbody id="watchlist-tbody" class="divide-y divide-slate-800/50">
                    @foreach ($items as $item)
                        @php $coin = $item->cryptocurrency; @endphp
                        @continue(! $coin)
                        @php
                            $spark = $coin->sparkline_7d ? (is_string($coin->sparkline_7d) ? json_decode($coin->sparkline_7d, true) : $coin->sparkline_7d) : [];
                            $chg7d = (float) ($coin->price_change_percentage_7d_in_currency ?? 0);
                        @endphp
                        <tr draggable="true"
                            data-crypto-id="{{ $coin->id }}"
                            data-live-price
                            x-data="watchlistRow('{{ $coin->slug }}', {{ (float) $coin->current_price }}, {{ (float) ($coin->price_change_percentage_24h_in_currency ?? 0) }})"
                            x-init="init()"
                            :class="flashClass"
                            class="group hover:bg-slate-800/30 transition-colors">

                            <td class="px-2 py-3.5 text-slate-600 cursor-grab active:cursor-grabbing" title="{{ __('watchlist.drag_hint') }}">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 6h.01M8 12h.01M8 18h.01M16 6h.01M16 12h.01M16 18h.01" />
                                </svg>
                            </td>

                            <td class="px-2 py-3.5">
                                <x-watchlist-star :crypto-id="$coin->id" :favorited="true" />
                            </td>

                            <td class="px-4 py-3.5">
                                <a href="{{ route('crypto.show', $coin->slug) }}" class="flex items-center gap-3">
                                    @if ($coin->image_url)
                                        <img src="{{ $coin->displayImageUrl() }}" alt="{{ e($coin->name) }}" class="h-7 w-7 rounded-full shrink-0" loading="lazy" width="28" height="28">
                                    @else
                                        <div class="h-7 w-7 rounded-full bg-slate-700 flex items-center justify-center text-xs font-bold shrink-0" aria-hidden="true">{{ strtoupper(substr($coin->symbol, 0, 2)) }}</div>
                                    @endif
                                    <div>
                                        <p class="font-semibold text-white group-hover:text-blue-400 transition-colors leading-tight">{{ e($coin->name) }}</p>
                                        <p class="text-xs text-slate-500 uppercase font-medium">{{ e($coin->symbol) }}</p>
                                    </div>
                                </a>
                            </td>

                            <td class="px-4 py-3.5 text-right font-semibold tabular-nums text-white" x-text="formattedPrice"></td>

                            <td class="px-4 py-3.5 text-right tabular-nums">
                                <span :class="change24hColor" class="inline-flex items-center gap-1 font-medium">
                                    <span class="text-[0.6rem] leading-none" x-text="change24hArrow"></span>
                                    <span x-text="change24hLabel"></span>
                                </span>
                            </td>

                            <td class="hidden sm:table-cell px-4 py-3.5 text-center">
                                @if (! empty($spark))
                                    <svg class="sparkline mx-auto" width="80" height="32"
                                         data-prices="{{ json_encode(array_values($spark)) }}"
                                         data-change="{{ $chg7d }}"
                                         aria-label="{{ $chg7d >= 0 ? 'Up' : 'Down' }} {{ abs($chg7d) }}% in 7 days"
                                         role="img"></svg>
                                @else
                                    <span class="text-slate-700 text-xs">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-slate-600">{{ __('watchlist.drag_hint') }}</p>
    </div>
</div>

@endsection

@push('scripts')
<script>
// ── Sparkline renderer (same technique as crypto/index.blade.php) ────────
(function renderSparklines() {
    document.querySelectorAll('svg.sparkline').forEach(svg => {
        const prices = JSON.parse(svg.dataset.prices || '[]');
        const change = Number.parseFloat(svg.dataset.change || '0');
        if (prices.length < 2) return;

        const W = 80, H = 32, PAD = 2;
        const min = Math.min(...prices);
        const max = Math.max(...prices);
        const rng = max - min || 1;

        const pts = prices.map((p, i) => {
            const x = PAD + (i / (prices.length - 1)) * (W - PAD * 2);
            const y = PAD + (1 - (p - min) / rng) * (H - PAD * 2);
            return `${x.toFixed(1)},${y.toFixed(1)}`;
        });

        const color = change >= 0 ? 'var(--up)' : 'var(--down)';

        const polygon = document.createElementNS('http://www.w3.org/2000/svg', 'polygon');
        polygon.setAttribute('points', [`${PAD},${H - PAD}`, ...pts, `${W - PAD},${H - PAD}`].join(' '));
        polygon.setAttribute('fill', color);
        polygon.setAttribute('fill-opacity', '0.1');
        svg.appendChild(polygon);

        const polyline = document.createElementNS('http://www.w3.org/2000/svg', 'polyline');
        polyline.setAttribute('points', pts.join(' '));
        polyline.setAttribute('fill', 'none');
        polyline.setAttribute('stroke', color);
        polyline.setAttribute('stroke-width', '1.5');
        polyline.setAttribute('stroke-linejoin', 'round');
        polyline.setAttribute('stroke-linecap', 'round');
        svg.appendChild(polyline);
    });
})();

// ── Live price row (same technique/rationale as priceRow() in crypto/index.blade.php) ──
function watchlistRow(slug, initialPrice, initialChange24h) {
    return {
        slug,
        price: initialPrice,
        change24h: initialChange24h,
        flashClass: '',
        _timer: null,

        init() {
            this.$watch(`$store.liveprices.prices['${this.slug}']`, (live) => {
                if (!live) return;
                const prev = this.price;
                if (live.price !== prev) {
                    this._flash(live.price > prev ? 'flash-up' : 'flash-down');
                    this.price = live.price;
                    this.change24h = live.change_24h;
                }
            });
        },

        _flash(cls) {
            clearTimeout(this._timer);
            this.flashClass = cls;
            this._timer = setTimeout(() => { this.flashClass = ''; }, 1100);
        },

        get formattedPrice() {
            const p = this.price;
            if (!p) return '$0.00';
            if (p < 0.000001) return '$' + p.toFixed(10);
            if (p < 0.0001) return '$' + p.toFixed(8);
            if (p < 0.01) return '$' + p.toFixed(6);
            if (p < 1) return '$' + p.toFixed(4);
            return '$' + p.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        get change24hColor() {
            return this.change24h >= 0 ? 'text-emerald-400' : 'text-red-400';
        },
        get change24hArrow() {
            return this.change24h >= 0 ? '▲' : '▼';
        },
        get change24hLabel() {
            return `${Math.abs(this.change24h).toFixed(2)}%`;
        },
    };
}

// ── Remove-from-list on star toggle (dispatched by the watchlist-star component) ───
// No reload: splices the DOM row out directly and flips to the empty
// state if that was the last one, so removal stays instant either way.
window.addEventListener('watchlist-changed', (e) => {
    if (e.detail.favorited) return;

    document.querySelector(`tr[data-crypto-id="${e.detail.cryptoId}"]`)?.remove();

    const tbody = document.getElementById('watchlist-tbody');
    const remaining = tbody ? tbody.children.length : 0;

    const countEl = document.getElementById('watchlist-count-value');
    if (countEl) countEl.textContent = String(remaining);

    if (remaining === 0) {
        document.getElementById('watchlist-content')?.classList.add('hidden');
        document.getElementById('watchlist-empty')?.classList.remove('hidden');
    }
});

// ── Drag & drop reorder (native HTML5 DnD — desktop pointer devices) ─────
// Reorders real DOM rows directly rather than a JS-tracked array so the
// star/remove button in each row can stay the same server-rendered
// watchlist-star Blade component used everywhere else on the site.
(function setupDragReorder() {
    const tbody = document.getElementById('watchlist-tbody');
    if (!tbody) return;

    let draggedRow = null;

    tbody.addEventListener('dragstart', (e) => {
        const row = e.target.closest('tr[draggable="true"]');
        if (!row) return;
        draggedRow = row;
        e.dataTransfer.effectAllowed = 'move';
        row.classList.add('opacity-40');
    });

    tbody.addEventListener('dragover', (e) => {
        e.preventDefault();
        const row = e.target.closest('tr[draggable="true"]');
        if (!row || row === draggedRow) return;
        const rect = row.getBoundingClientRect();
        const after = (e.clientY - rect.top) > rect.height / 2;
        tbody.insertBefore(draggedRow, after ? row.nextSibling : row);
    });

    tbody.addEventListener('dragend', () => {
        draggedRow?.classList.remove('opacity-40');
        draggedRow = null;
        persistOrder();
    });

    function persistOrder() {
        const order = Array.from(tbody.querySelectorAll('tr[data-crypto-id]'))
            .map(row => Number.parseInt(row.dataset.cryptoId, 10));

        fetch(@js(route('watchlist.reorder')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
            },
            body: JSON.stringify({ order }),
        });
    }
})();
</script>
@endpush
