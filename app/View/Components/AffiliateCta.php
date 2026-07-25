<?php

namespace App\View\Components;

use App\Models\Cryptocurrency;
use App\Models\Platform;
use App\Services\AffiliateExchangeService;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * "Want to buy {Coin}?" CTA for the coin detail page — up to
 * config('affiliate_cta.limit') partner exchanges that actually list the
 * coin (Platform::isAvailableForCoin()), each an <x-affiliate-link
 * placement="coin_page">.
 *
 * Rendered twice on crypto/show.blade.php with a different $variant — see
 * that file — "sidebar" (desktop, sticky) and "mobile" (compact, right
 * after the price chart). Each instance renders only its own variant's
 * markup and hides itself outside its breakpoint (see the component view),
 * so exactly one is ever visible; the shared exchange list only costs one
 * cached lookup either way (AffiliateExchangeService), never a query per
 * instance.
 */
class AffiliateCta extends Component
{
    /** @var Collection<int, Platform> */
    public Collection $exchanges;

    public bool $isRtl;

    public function __construct(
        AffiliateExchangeService $service,
        public Cryptocurrency $coin,
        public string $variant = 'sidebar',
    ) {
        $this->exchanges = $service->topExchangesFor($coin);
        $this->isRtl = app()->getLocale() === 'ar';
    }

    /**
     * No partner exchange lists this coin → render nothing at all, not
     * even an empty wrapper (keeps the "only appears for coins you can
     * actually buy" rule honest and avoids a pointless empty card).
     */
    public function render(): View|string
    {
        return $this->exchanges->isEmpty() ? '' : view('components.affiliate-cta');
    }
}
