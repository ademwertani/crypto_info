@php
    $fngValue = $digest['fearGreed']['fng_value'] ?? null;
    $fngColor = match (true) {
        $fngValue <= 24 => '#ef4444',
        $fngValue <= 44 => '#fb923c',
        $fngValue <= 55 => '#fbbf24',
        $fngValue <= 74 => '#34d399',
        default => '#10b981',
    };
    $fngKey = match (true) {
        $fngValue <= 24 => 'fng.extreme_fear',
        $fngValue <= 44 => 'fng.fear',
        $fngValue <= 55 => 'fng.neutral',
        $fngValue <= 74 => 'fng.greed',
        default => 'fng.extreme_greed',
    };
    $percentColor = fn (?float $v) => $v !== null && $v >= 0 ? '#34d399' : '#f87171';
    $percentArrow = fn (?float $v) => $v !== null && $v >= 0 ? '▲' : '▼';
@endphp
<!DOCTYPE html>
<html>
<body style="font-family: Arial, Helvetica, sans-serif; background:#0f172a; color:#e2e8f0; padding:24px; margin:0;">
    <div style="max-width:560px; margin:0 auto; background:#1e293b; border-radius:12px; padding:24px;">

        <h1 style="color:#ffffff; font-size:20px; margin:0 0 4px;">☀️ {{ __('newsletter.morning_heading') }}</h1>
        <p style="font-size:12px; color:#64748b; margin:0 0 20px;">{{ $digest['date']->format('l, d M Y') }}</p>

        {{-- Fear & Greed --}}
        @if ($fngValue !== null)
        <div style="background:#0f172a; border-radius:10px; padding:16px; margin-bottom:16px; text-align:center;">
            <p style="font-size:11px; text-transform:uppercase; letter-spacing:0.05em; color:#94a3b8; margin:0 0 6px;">{{ __('newsletter.morning_fear_greed_label') }}</p>
            <p style="font-size:32px; font-weight:bold; color:{{ $fngColor }}; margin:0;">{{ $fngValue }}</p>
            <p style="font-size:13px; font-weight:600; color:{{ $fngColor }}; margin:2px 0 0;">{{ __($fngKey) }}</p>
        </div>
        @endif

        {{-- BTC / ETH --}}
        @if ($digest['btc'])
            <div style="display:flex; justify-content:space-between; align-items:center; background:#0f172a; border-radius:10px; padding:14px 16px; margin-bottom:10px;">
                <span style="font-size:14px; font-weight:600; color:#f1f5f9;">Bitcoin (BTC)</span>
                <span style="font-size:14px; color:#f1f5f9;">
                    {{ $digest['btc']->formattedPrice() }}
                    <span style="color:{{ $percentColor($digest['btc']->price_change_percentage_24h_in_currency) }}; font-weight:600;">
                        {{ $percentArrow($digest['btc']->price_change_percentage_24h_in_currency) }} {{ number_format(abs((float) $digest['btc']->price_change_percentage_24h_in_currency), 2) }}%
                    </span>
                </span>
            </div>
        @endif

        @if ($digest['eth'])
            <div style="display:flex; justify-content:space-between; align-items:center; background:#0f172a; border-radius:10px; padding:14px 16px; margin-bottom:16px;">
                <span style="font-size:14px; font-weight:600; color:#f1f5f9;">Ethereum (ETH)</span>
                <span style="font-size:14px; color:#f1f5f9;">
                    {{ $digest['eth']->formattedPrice() }}
                    <span style="color:{{ $percentColor($digest['eth']->price_change_percentage_24h_in_currency) }}; font-weight:600;">
                        {{ $percentArrow($digest['eth']->price_change_percentage_24h_in_currency) }} {{ number_format(abs((float) $digest['eth']->price_change_percentage_24h_in_currency), 2) }}%
                    </span>
                </span>
            </div>
        @endif

        {{-- Top gainers --}}
        @if ($digest['topGainers']->isNotEmpty())
            <p style="font-size:13px; font-weight:700; color:#ffffff; margin:20px 0 10px;">{{ __('newsletter.morning_gainers_title') }}</p>
            @foreach ($digest['topGainers'] as $coin)
                <div style="display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid #334155; font-size:13px;">
                    <span style="color:#cbd5e1;">{{ $coin->name }} <span style="color:#64748b;">({{ strtoupper($coin->symbol) }})</span></span>
                    <span style="color:{{ $percentColor($coin->price_change_percentage_24h_in_currency) }}; font-weight:600;">
                        ▲ {{ number_format((float) $coin->price_change_percentage_24h_in_currency, 2) }}%
                    </span>
                </div>
            @endforeach
        @endif

        {{-- Top news --}}
        <p style="font-size:13px; font-weight:700; color:#ffffff; margin:20px 0 10px;">{{ __('newsletter.morning_news_title') }}</p>
        @forelse ($digest['topNews'] as $post)
            <div style="padding:8px 0; border-bottom:1px solid #334155;">
                <a href="{{ route('news.show', $post) }}" style="font-size:13px; color:#60a5fa; text-decoration:none;">{{ $post->title }}</a>
            </div>
        @empty
            <p style="font-size:13px; color:#64748b;">{{ __('newsletter.morning_no_news') }}</p>
        @endforelse

        <p style="text-align:center; margin:24px 0 0;">
            <a href="{{ route('crypto.index') }}" style="display:inline-block; background:#2563eb; color:#ffffff; text-decoration:none; font-weight:bold; font-size:13px; padding:10px 24px; border-radius:8px;">
                {{ __('newsletter.morning_view_full_site') }}
            </a>
        </p>

        <p style="font-size:11px; color:#64748b; margin-top:24px; border-top:1px solid #334155; padding-top:16px;">
            {{ __('newsletter.morning_disclaimer') }}
        </p>

        <p style="font-size:11px; color:#64748b; margin-top:8px;">
            {{ __('newsletter.morning_why_receiving') }}
            <a href="{{ $preferencesUrl }}" style="color:#60a5fa;">{{ __('newsletter.morning_manage_preferences') }}</a>
            ·
            <a href="{{ $unsubscribeUrl }}" style="color:#60a5fa;">{{ __('newsletter.morning_unsubscribe') }}</a>
        </p>
    </div>
</body>
</html>
