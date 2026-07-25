<?php

/**
 * Content calendar for `php artisan pages:generate`. Each entry becomes at
 * most one DRAFT MoneyPage (skipped if its slug already exists) — this file
 * is a backlog to draw from, not a queue that gets consumed. Editable here
 * without touching command/service code: add a title, pick a type/cluster,
 * and it's picked up on the next run.
 *
 * `related_coin_slugs` must match real `cryptocurrencies.slug` values — any
 * that don't resolve are silently dropped (see
 * MoneyPageGeneratorService::resolveCoinIds()), never a fatal error.
 *
 * `priority` is an editorial estimate ('high'|'medium'|'low') of SEO value
 * — search intent + likely competition. `pages:generate` sorts each
 * requested scope by priority before applying --limit, so a small batch
 * always pulls the most valuable pages first regardless of list order here.
 *
 * ⚠ This file is a BACKLOG, not a publishing queue. Generating a page here
 * only ever creates a draft (see GeneratePages::handle() — never publishes).
 * Publishing is a separate, deliberately slower, human step — see
 * CLAUDE.md §11 "Money pages — génération par vagues" for the required
 * generate → review/enrich → publish → measure workflow and the 10-15
 * pages/week publishing ceiling. Bulk-publishing AI drafts unreviewed is
 * exactly what Google's "scaled content abuse" policy targets.
 *
 * Clusters (silo groupings — see App\Services\ClusterSiloService). Every
 * cluster now has at least one `best_list`-type entry meant to become its
 * pillar (see the "Pillar:" comments below) — `is_pillar` itself is a DB
 * flag set in Filament after generation/publication, not something this
 * config file can express:
 *   - exchanges   30 — reviews, best-of lists, "buy X on Y" exchange guides, comparisons
 *   - wallets     15 — reviews, best-of lists, setup how-tos, comparisons
 *   - buy-assets  26 — "How to buy {coin}" for the top 25 coins by market cap + 1 pillar
 *   - beginners   10 — onboarding / "getting started" content
 *   - how-to      21 — payment-method and region-specific buying guides, practical how-tos + 1 pillar
 * Total: 102.
 */
return [
    'pages' => [

        // ── Cluster: exchanges (30) ─────────────────────────────────────
        ['title' => 'Binance Review: Features, Fees and Security', 'type' => 'exchange_review', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'high'],
        ['title' => 'Coinbase Review: Features, Fees and Security', 'type' => 'exchange_review', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'high'],
        ['title' => 'Kraken Review: Features, Fees and Security', 'type' => 'exchange_review', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'high'],
        ['title' => 'Bybit Review: Features, Fees and Security', 'type' => 'exchange_review', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'OKX Review: Features, Fees and Security', 'type' => 'exchange_review', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'KuCoin Review: Features, Fees and Security', 'type' => 'exchange_review', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'Crypto.com Review: Features, Fees and Security', 'type' => 'exchange_review', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'Bitget Review: Features, Fees and Security', 'type' => 'exchange_review', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'low'],
        ['title' => 'Gemini Review: Features, Fees and Security', 'type' => 'exchange_review', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'low'],
        ['title' => 'Bitstamp Review: Features, Fees and Security', 'type' => 'exchange_review', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'low'],

        ['title' => 'Best Crypto Exchanges 2026', 'type' => 'best_list', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'high'],
        ['title' => 'Best Low-Fee Crypto Exchanges', 'type' => 'best_list', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'Best Crypto Exchanges for Day Trading', 'type' => 'best_list', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'Best Exchanges for Altcoins', 'type' => 'best_list', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'Best Crypto Exchanges for Security', 'type' => 'best_list', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'medium'],

        ['title' => 'How to Buy Bitcoin on Binance', 'type' => 'buy_asset', 'cluster' => 'exchanges', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'high'],
        ['title' => 'How to Buy Ethereum on Coinbase', 'type' => 'buy_asset', 'cluster' => 'exchanges', 'related_coin_slugs' => ['ethereum'], 'priority' => 'high'],
        ['title' => 'How to Buy Bitcoin on Kraken', 'type' => 'buy_asset', 'cluster' => 'exchanges', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'medium'],
        ['title' => 'How to Buy Solana on Binance', 'type' => 'buy_asset', 'cluster' => 'exchanges', 'related_coin_slugs' => ['solana'], 'priority' => 'medium'],
        ['title' => 'How to Buy XRP on Kraken', 'type' => 'buy_asset', 'cluster' => 'exchanges', 'related_coin_slugs' => ['ripple'], 'priority' => 'medium'],
        ['title' => 'How to Buy Bitcoin on Bybit', 'type' => 'buy_asset', 'cluster' => 'exchanges', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'medium'],
        ['title' => 'How to Buy USDT on Binance', 'type' => 'buy_asset', 'cluster' => 'exchanges', 'related_coin_slugs' => ['tether'], 'priority' => 'medium'],
        ['title' => 'How to Buy Dogecoin on Binance', 'type' => 'buy_asset', 'cluster' => 'exchanges', 'related_coin_slugs' => ['dogecoin'], 'priority' => 'medium'],
        ['title' => 'How to Buy Cardano on Coinbase', 'type' => 'buy_asset', 'cluster' => 'exchanges', 'related_coin_slugs' => ['cardano'], 'priority' => 'low'],
        ['title' => 'How to Buy Litecoin on Kraken', 'type' => 'buy_asset', 'cluster' => 'exchanges', 'related_coin_slugs' => ['litecoin'], 'priority' => 'low'],

        ['title' => 'Coinbase vs Binance: Which Exchange Should You Use?', 'type' => 'comparison', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'high'],
        ['title' => 'Kraken vs Binance: Fees and Features Compared', 'type' => 'comparison', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'Coinbase vs Kraken: Which Is Better for Beginners?', 'type' => 'comparison', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'Binance vs Bybit: Derivatives and Spot Trading Compared', 'type' => 'comparison', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'low'],
        ['title' => 'OKX vs Bybit: Which Exchange Wins?', 'type' => 'comparison', 'cluster' => 'exchanges', 'related_coin_slugs' => [], 'priority' => 'low'],

        // ── Cluster: wallets (15) ────────────────────────────────────────
        ['title' => 'Ledger Nano Review: Is It Worth It?', 'type' => 'wallet_review', 'cluster' => 'wallets', 'related_coin_slugs' => [], 'priority' => 'high'],
        ['title' => 'Trezor Model One Review', 'type' => 'wallet_review', 'cluster' => 'wallets', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'MetaMask Wallet Review', 'type' => 'wallet_review', 'cluster' => 'wallets', 'related_coin_slugs' => ['ethereum'], 'priority' => 'high'],
        ['title' => 'Trust Wallet Review', 'type' => 'wallet_review', 'cluster' => 'wallets', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'Exodus Wallet Review', 'type' => 'wallet_review', 'cluster' => 'wallets', 'related_coin_slugs' => [], 'priority' => 'low'],
        ['title' => 'Coinbase Wallet Review', 'type' => 'wallet_review', 'cluster' => 'wallets', 'related_coin_slugs' => [], 'priority' => 'medium'],

        ['title' => 'Best Crypto Wallets for Security', 'type' => 'best_list', 'cluster' => 'wallets', 'related_coin_slugs' => [], 'priority' => 'high'],
        ['title' => 'Best Hardware Wallets 2026', 'type' => 'best_list', 'cluster' => 'wallets', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'How to Set Up a MetaMask Wallet', 'type' => 'how_to', 'cluster' => 'wallets', 'related_coin_slugs' => ['ethereum'], 'priority' => 'high'],
        ['title' => 'How to Set Up a Ledger Hardware Wallet', 'type' => 'how_to', 'cluster' => 'wallets', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'How to Back Up Your Crypto Wallet Seed Phrase', 'type' => 'how_to', 'cluster' => 'wallets', 'related_coin_slugs' => [], 'priority' => 'medium'],

        ['title' => "Hot Wallet vs Cold Wallet: What's the Difference?", 'type' => 'comparison', 'cluster' => 'wallets', 'related_coin_slugs' => [], 'priority' => 'high'],
        ['title' => 'Ledger vs Trezor: Which Hardware Wallet Is Better?', 'type' => 'comparison', 'cluster' => 'wallets', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'MetaMask vs Trust Wallet: Which Should You Use?', 'type' => 'comparison', 'cluster' => 'wallets', 'related_coin_slugs' => ['ethereum'], 'priority' => 'medium'],
        ['title' => 'Custodial vs Non-Custodial Wallets Explained', 'type' => 'comparison', 'cluster' => 'wallets', 'related_coin_slugs' => [], 'priority' => 'low'],

        // ── Cluster: buy-assets (26) — top 25 coins by market cap + pillar ─
        // Deliberately titled "... in 2026" rather than reusing the older
        // "A Complete Beginner's Guide" phrasing already published under
        // the exchanges cluster for bitcoin/ethereum/tether/solana/xrp —
        // different angle, different slug, no cannibalization. Those five
        // legacy pages are still live under `exchanges`; consider merging
        // or retiring them once their buy-assets replacements are published.
        //
        // Pillar: this cluster previously had no best_list entry at all —
        // 25 individual per-coin buy guides with nothing tying them
        // together. Mark this one `is_pillar` in Filament once generated
        // and published; ClusterSiloService/<x-related-content> then link
        // every one of the 25 coin guides back to it automatically, and it
        // gets a hub block linking every one of them.
        ['title' => 'How to Buy Cryptocurrency: The Complete 2026 Guide', 'type' => 'best_list', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['bitcoin', 'ethereum'], 'priority' => 'high'],
        ['title' => 'How to Buy Bitcoin in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'high'],
        ['title' => 'How to Buy Ethereum in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['ethereum'], 'priority' => 'high'],
        ['title' => 'How to Buy Tether (USDT) in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['tether'], 'priority' => 'high'],
        ['title' => 'How to Buy BNB in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['binancecoin'], 'priority' => 'high'],
        ['title' => 'How to Buy Solana in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['solana'], 'priority' => 'high'],
        ['title' => 'How to Buy XRP in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['ripple'], 'priority' => 'high'],
        ['title' => 'How to Buy USD Coin (USDC) in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['usd-coin'], 'priority' => 'medium'],
        ['title' => 'How to Buy Dogecoin in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['dogecoin'], 'priority' => 'high'],
        ['title' => 'How to Buy Cardano in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['cardano'], 'priority' => 'medium'],
        ['title' => 'How to Buy TRON in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['tron'], 'priority' => 'medium'],
        ['title' => 'How to Buy Avalanche in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['avalanche-2'], 'priority' => 'medium'],
        ['title' => 'How to Buy Shiba Inu in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['shiba-inu'], 'priority' => 'medium'],
        ['title' => 'How to Buy Polkadot in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['polkadot'], 'priority' => 'medium'],
        ['title' => 'How to Buy Chainlink in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['chainlink'], 'priority' => 'medium'],
        ['title' => 'How to Buy Polygon in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['matic-network'], 'priority' => 'medium'],
        ['title' => 'How to Buy Litecoin in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['litecoin'], 'priority' => 'medium'],
        ['title' => 'How to Buy Bitcoin Cash in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['bitcoin-cash'], 'priority' => 'low'],
        ['title' => 'How to Buy Uniswap in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['uniswap'], 'priority' => 'low'],
        ['title' => 'How to Buy Internet Computer in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['internet-computer'], 'priority' => 'low'],
        ['title' => 'How to Buy NEAR Protocol in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['near'], 'priority' => 'low'],
        ['title' => 'How to Buy Stellar in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['stellar'], 'priority' => 'low'],
        ['title' => 'How to Buy Monero in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['monero'], 'priority' => 'low'],
        ['title' => 'How to Buy Aptos in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['aptos'], 'priority' => 'low'],
        ['title' => 'How to Buy Filecoin in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['filecoin'], 'priority' => 'low'],
        ['title' => 'How to Buy Cosmos in 2026', 'type' => 'buy_asset', 'cluster' => 'buy-assets', 'related_coin_slugs' => ['cosmos'], 'priority' => 'low'],

        // ── Cluster: beginners (10) ───────────────────────────────────────
        ['title' => 'Which Crypto Exchange Should Beginners Use?', 'type' => 'best_list', 'cluster' => 'beginners', 'related_coin_slugs' => [], 'priority' => 'high'],
        ['title' => 'How to Start Investing in Crypto: A Step-by-Step Guide', 'type' => 'how_to', 'cluster' => 'beginners', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'high'],
        ['title' => 'Crypto for Beginners: Everything You Need to Know', 'type' => 'how_to', 'cluster' => 'beginners', 'related_coin_slugs' => [], 'priority' => 'high'],
        ['title' => 'How Much Money Do You Need to Start Buying Crypto?', 'type' => 'how_to', 'cluster' => 'beginners', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'Crypto Trading vs Investing: What Beginners Should Know', 'type' => 'comparison', 'cluster' => 'beginners', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'Common Crypto Beginner Mistakes to Avoid', 'type' => 'how_to', 'cluster' => 'beginners', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => "How to Read a Crypto Exchange Order Book (Beginner's Guide)", 'type' => 'how_to', 'cluster' => 'beginners', 'related_coin_slugs' => [], 'priority' => 'low'],
        ['title' => 'Is Crypto Safe for Beginners? What You Need to Know', 'type' => 'how_to', 'cluster' => 'beginners', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'First Time Buying Crypto: A Complete Checklist', 'type' => 'how_to', 'cluster' => 'beginners', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'medium'],
        ['title' => 'Crypto Glossary: Terms Every Beginner Should Know', 'type' => 'how_to', 'cluster' => 'beginners', 'related_coin_slugs' => [], 'priority' => 'low'],

        // ── Cluster: how-to (21) — payment methods, regions, practical + pillar
        // Pillar: same gap as buy-assets — 20 specific payment-method/
        // region/practical guides, no overview tying them together. Mark
        // `is_pillar` in Filament once generated and published.
        ['title' => 'How to Buy Crypto: Payment Methods, Regions and Practical Guides', 'type' => 'best_list', 'cluster' => 'how-to', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'high'],
        ['title' => 'How to Buy Crypto with a Credit Card', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'high'],
        ['title' => 'How to Buy Crypto with a Bank Transfer', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'high'],
        ['title' => 'How to Buy Crypto with PayPal', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'high'],
        ['title' => 'How to Buy Crypto Without KYC Verification', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'medium'],
        ['title' => 'How to Buy Crypto with a Debit Card', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'medium'],

        ['title' => 'How to Buy Crypto in the United States', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'high'],
        ['title' => 'How to Buy Crypto in the United Kingdom', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'high'],
        ['title' => 'How to Buy Crypto in Canada', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'medium'],
        ['title' => 'How to Buy Crypto in Australia', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'medium'],
        ['title' => 'How to Buy Crypto in the European Union', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'medium'],
        ['title' => 'How to Buy Crypto in India', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'medium'],
        ['title' => 'How to Buy Crypto in Nigeria', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'low'],
        ['title' => 'How to Buy Crypto in the UAE', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'low'],
        ['title' => 'How to Buy Crypto in Singapore', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'low'],
        ['title' => 'How to Buy Crypto in Brazil', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => ['bitcoin'], 'priority' => 'low'],

        ['title' => 'How to Convert Crypto to Cash', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'How to Set Up Two-Factor Authentication for Your Exchange Account', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => 'How to Transfer Crypto Between Wallets Safely', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => [], 'priority' => 'medium'],
        ['title' => "How to Report Crypto Taxes: A Beginner's Guide", 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => [], 'priority' => 'low'],
        ['title' => 'How to Recover a Lost Crypto Wallet Password', 'type' => 'how_to', 'cluster' => 'how-to', 'related_coin_slugs' => [], 'priority' => 'low'],

    ],
];
