<?php

namespace App\Services;

use App\Models\Cryptocurrency;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Rule-based half of the quality control on AI-written text: no model
 * involved, so it can't be talked into anything and costs nothing. Every
 * method returns plain sentences an editor can act on; an empty array means
 * nothing was found. The other half is NewsFactChecker, which judges
 * meaning. Both lean towards false alarms — those only cost a human look,
 * while a miss is published under the site's name.
 */
class AiContentChecker
{
    private const NEWS_MIN_WORDS = 25;

    private const NEWS_MAX_WORDS = 450;

    private const ARTICLE_MIN_WORDS = 300;

    private const EXPLANATION_MIN_WORDS = 10;

    private const EXPLANATION_MAX_WORDS = 120;

    private const BANNED = [
        'Gives investment advice' => '/\b(you|investors|traders|readers|holders) should (buy|sell|invest|hold|consider)\b|\b(buy|sell|invest)( it| in it)? now\b|\b(good|great|right|best) time to (buy|sell|invest)\b/i',
        'Promises a gain' => '/\b(guaranteed?|risk[- ]free|certain) (profits?|returns?|gains?|income)\b|\bget rich\b/i',
        'Predicts a price' => '/\b(will|is going to|are going to|is set to|is poised to|is bound to) (reach|hit|surge|soar|skyrocket|explode|double|triple|rally|crash|climb to|rise to|fall to|drop to)\b/i',
        'Uses hype' => '/\bto the moon\b|\bskyrocket|\bonce[- ]in[- ]a[- ]lifetime\b|\bdon[\'’]t miss\b|\bgame[- ]chang(er|ing)\b/i',
        'Talks about its own instructions' => '/\bas an ai\b|\blanguage model\b|\b(provided|given|source) (summary|title|information|material|text)\b|\bthe (summary|headline|title) (says|states|attributes|mentions|does|did|notes|describes|reads|is)\b|\bno further (details|information) (was|were|is|are) (provided|given|available)\b/i',
    ];

    /**
     * Small words that add a claim to a news item. Each is fine when the
     * source uses something of the same kind, see ALLOWED_BY. All three come
     * from posts that the fact checking model had approved.
     */
    private const ADDED_CLAIMS = [
        'Says that someone stated this, the source does not' => '/\b(report(?:s|ed)|announc(?:es|ed|ing)|confirm(?:s|ed)|reveal(?:s|ed)|disclos(?:es|ed)|stated|claim(?:s|ed)|told|warn(?:s|ed)|explain(?:s|ed)|acknowledg(?:es|ed)|admit(?:s|ted)|says|said)\b/i',
        'Gives a cause or a meaning the source does not' => '/\b(driven by|due to|because|caused by|as a result|result(?:s|ed|ing) (?:in|from)|led to|leading to|thanks to|prompt(?:s|ed|ing)|trigger(?:s|ed|ing)|spark(?:s|ed|ing)|fuel(?:s|l?ed|l?ing)|owing to|attributed to|stem(?:s|med|ming) from|reflect(?:s|ed|ing)|signal(?:s|l?ed|l?ing)|underscor(?:es|ed|ing)|highlight(?:s|ed|ing))\b/i',
        'Claims more than the source' => '/\b(anyone|anybody|everyone|everybody|all (?:users|investors|customers|holders|traders)|the public|the first|first-ever|largest|biggest|highest|lowest|fastest|the only|unprecedented|historic|worldwide|globally|around the world)\b/i',
    ];

    /** A source that matches this may be put into other words of the same kind. Missing: only the same word will do. */
    private const ALLOWED_BY = [
        'Says that someone stated this, the source does not' => '/\b(sa(?:y|ys|id)|tells?|told|report\w*|announc\w*|confirm\w*|reveal\w*|disclos\w*|state(?:d|ment|ments)|claim\w*|warn\w*|explain\w*|acknowledg\w*|admit\w*|according|interview\w*|wrote|writes|argu\w*|unveil\w*|predict\w*|expects?)\b/i',
        'Gives a cause or a meaning the source does not' => '/\b(driv\w*|drove|due|because|caus\w*|result\w*|led|lead\w*|thanks|prompt\w*|trigger\w*|spark\w*|fuel\w*|owing|attribut\w*|stem\w*|reflect\w*|signal\w*|underscor\w*|highlight\w*)\b/i',
    ];

    private const NUMBER_WORDS = [
        'one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6, 'seven' => 7, 'eight' => 8,
        'nine' => 9, 'ten' => 10, 'eleven' => 11, 'twelve' => 12, 'thirteen' => 13, 'fourteen' => 14, 'fifteen' => 15,
        'sixteen' => 16, 'seventeen' => 17, 'eighteen' => 18, 'nineteen' => 19, 'twenty' => 20, 'thirty' => 30,
        'forty' => 40, 'fifty' => 50, 'sixty' => 60, 'seventy' => 70, 'eighty' => 80, 'ninety' => 90,
    ];

    // Capitalised in normal English or crypto writing without naming anyone
    // or anything in particular.
    private const COMMON_CAPITALISED = [
        'i', 'ai', 'api', 'app', 'apps', 'blockchain', 'cefi', 'ceo', 'cfo', 'coo', 'crypto', 'cryptocurrency', 'cryptocurrencies',
        'cto', 'dao', 'daos', 'dapp', 'dapps', 'defi', 'dex', 'etf', 'etfs', 'etp', 'etps', 'faq', 'gas', 'ico', 'layer', 'mainnet', 'nft',
        'nfts', 'p2p', 'proof', 'rwa', 'rwas', 'stablecoin', 'stablecoins', 'stake', 'staking', 'testnet', 'token', 'tokens', 'tvl',
        'web2', 'web3', 'work', 'cryptoinfo',
    ];

    private const SENTENCE_STARTERS = [
        'a', 'about', 'according', 'after', 'all', 'although', 'amid', 'an', 'and', 'another', 'any', 'as', 'at', 'based', 'because', 'before',
        'both', 'but', 'by', 'despite', 'during', 'each', 'early', 'even', 'every', 'following', 'for', 'former', 'from', 'he', 'her', 'his', 'how',
        'however', 'if', 'in', 'instead', 'it', 'its', 'late', 'later', 'like', 'many', 'meanwhile', 'more', 'most', 'much', 'nearly', 'new', 'no', 'not',
        'of', 'on', 'once', 'one', 'only', 'or', 'other', 'our', 'over', 'read', 'reporting', 'several', 'she', 'since', 'so', 'some', 'such', 'that',
        'the', 'their', 'then', 'there', 'these', 'they', 'this', 'those', 'though', 'through', 'to', 'under', 'unlike', 'until', 'up', 'users',
        'via', 'we', 'what', 'when', 'where', 'which', 'while', 'who', 'why', 'with', 'without', 'yet', 'you', 'your',
    ];

    /**
     * @param  array{title: string, summary: ?string, source: ?string}  $source  The RSS item.
     * @param  array<string, mixed>  $draft  As returned by NewsPostGeneratorService.
     * @return array<int, string>
     */
    public function newsIssues(array $source, array $draft): array
    {
        // excerpt and meta_description are copies of the opening of content.
        $body = AiHtmlSanitizer::toText((string) $draft['content']);
        $prose = implode(' ', array_map($this->sentence(...), [$body, ...$draft['key_takeaways']]));
        $metaTitle = $this->sentence($draft['meta_title']);

        $known = [$source['title'], (string) $source['summary']];

        return array_values(array_unique([
            ...$this->lengthIssues($body, self::NEWS_MIN_WORDS, self::NEWS_MAX_WORDS),
            ...$this->bannedPhrases($prose.' '.$metaTitle, implode(' ', $known)),
            ...$this->addedClaims($prose.' '.$metaTitle, implode(' ', $known), $source['source']),
            ...$this->unknownNumbers($prose.' '.$metaTitle, $known),
            ...$this->mergedPeriods($body),
            ...$this->mergedPeriods(implode(' ', array_map($this->sentence(...), $draft['key_takeaways']))),
            ...$this->unknownQuotes($prose, implode(' ', $known)),
            // Not the meta title: in Title Case every word looks like a name.
            ...$this->unknownNames($prose, implode(' ', [...$known, $source['source']])),
        ]));
    }

    /**
     * Evergreen articles have no source to compare with: this only catches
     * text that must not go online whatever it is about.
     *
     * @param  array<string, mixed>  $draft  As returned by ArticleGeneratorService.
     * @return array<int, string>
     */
    public function articleIssues(array $draft): array
    {
        $body = AiHtmlSanitizer::toText(implode(' ', $draft['sections']));
        $extras = implode(' ', [
            $draft['excerpt'], $draft['meta_description'], ...$draft['key_takeaways'],
            ...array_map(fn (array $item): string => $item['q'].' '.$item['a'], $draft['faq']),
        ]);

        return array_values(array_unique([
            ...$this->lengthIssues($body, self::ARTICLE_MIN_WORDS, null),
            ...$this->bannedPhrases($body.' '.$extras, ''),
            ...(preg_match('/[“"][^”"]{25,}[”"],?\s+(said|says|told|wrote|explained|added)\b/iu', $body) ? ['Quotes a person, and nothing confirms the quote.'] : []),
        ]));
    }

    /**
     * A short text that may only use the facts it was given (the "AI
     * Analysis" of a coin).
     *
     * @return array<int, string>
     */
    public function explanationIssues(string $facts, string $text): array
    {
        return array_values(array_unique([
            ...$this->lengthIssues($text, self::EXPLANATION_MIN_WORDS, self::EXPLANATION_MAX_WORDS),
            // What an answer cut off by the token limit looks like.
            ...(preg_match('/[.!?]["”)]?$/u', $text) ? [] : ['Stops in the middle of a sentence.']),
            ...$this->bannedPhrases($text, ''),
            ...$this->unknownNumbers($text, explode("\n", $facts)),
            ...$this->unknownQuotes($text, $facts),
            ...$this->unknownNames($text, $facts),
        ]));
    }

    /** @return array<int, string> */
    private function lengthIssues(string $text, int $min, ?int $max): array
    {
        $words = count(preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: []);

        return match (true) {
            $words < $min => ["Too short: {$words} words (at least {$min} expected)."],
            $max !== null && $words > $max => ["Too long for what the source gives: {$words} words (at most {$max} expected)."],
            default => [],
        };
    }

    /** @return array<int, string> */
    private function bannedPhrases(string $text, string $source): array
    {
        $issues = [];

        foreach (self::BANNED as $label => $pattern) {
            // Wording that is already in the source is reported speech.
            if (preg_match($pattern, $text, $match) && ! Str::contains($source, $match[0], ignoreCase: true)) {
                $issues[] = "{$label}: “{$match[0]}”.";
            }
        }

        return $issues;
    }

    /** @return array<int, string> */
    private function addedClaims(string $text, string $source, ?string $publisher): array
    {
        $issues = [];

        foreach ($this->sentences($text) as $sentence) {
            foreach (self::ADDED_CLAIMS as $label => $pattern) {
                if (! preg_match($pattern, $sentence, $match)
                    || Str::contains($source, $match[0], ignoreCase: true)
                    || (isset(self::ALLOWED_BY[$label]) && preg_match(self::ALLOWED_BY[$label], $source))) {
                    continue;
                }

                // "…, CoinDesk reported" is the credit we ask for.
                if ($label === array_key_first(self::ADDED_CLAIMS) && filled($publisher) && Str::contains($sentence, $publisher, ignoreCase: true)) {
                    continue;
                }

                $issues[] = "{$label}: “{$match[0]}” in “".Str::limit(trim($sentence), 120).'”.';
            }
        }

        return $issues;
    }

    /**
     * "It fell from 41,600 to 5,400 in eight days. The drop represents 92%
     * over 17 days." Each half is in the source, but "the drop" makes one
     * event of two.
     *
     * @return array<int, string>
     */
    private function mergedPeriods(string $text): array
    {
        $issues = [];
        $before = [];

        foreach ($this->sentences($text) as $sentence) {
            $periods = $this->periods($sentence);

            if ($before !== [] && $periods !== []
                && array_intersect($before, $periods) === []
                && preg_match('/^(the|this|that|these|those|it|its)\b/i', $sentence)) {
                $issues[] = 'Makes one event of two time periods (“'.reset($before).'” and “'.reset($periods).'”): “'.Str::limit($sentence, 120).
                    '”. Name what each figure is about again, without “the drop” or “this”.';
            }

            $before = $periods;
        }

        return $issues;
    }

    /**
     * Every figure must come from the source, and a figure that shares a
     * clause with a time period must share a statement with it there too:
     * "from 41,600 to 5,400 in 17 days" was once built from two true
     * statements about two different periods.
     *
     * @param  array<int, string>  $sources  One statement of the source per element.
     * @return array<int, string>
     */
    private function unknownNumbers(string $text, array $sources): array
    {
        $known = array_map(fn (string $statement): array => $this->numbers($statement), $sources);
        $allKnown = array_merge(...array_map(array_values(...), $known));
        $issues = [];

        foreach ($this->sentences($text) as $sentence) {
            $numbers = $this->numbers($sentence);
            $unknown = array_filter($numbers, fn (float $n): bool => ! $this->containsNumber($allKnown, $n));

            foreach (array_keys($unknown) as $written) {
                $issues[] = "Figure not in the source: “{$written}”.";
            }

            foreach ($unknown === [] ? $this->clauses($sentence) : [] as $clause) {
                $together = $this->numbers($clause);

                if (count($together) > 1 && $this->mentionsPeriod($clause) && ! collect($known)->contains(
                    fn (array $statement): bool => collect($together)->every(fn (float $n): bool => $this->containsNumber($statement, $n))
                )) {
                    $issues[] = 'Ties figures to a time period the source gives for something else: “'.Str::limit($clause, 160).'”.';
                }
            }
        }

        return $issues;
    }

    /** @return array<int, string> */
    private function clauses(string $sentence): array
    {
        return preg_split('/[,;:]\s+|\s+(?:and|but|while|whereas|as|with|after|before|when)\s+/i', $sentence, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    private function mentionsPeriod(string $sentence): bool
    {
        return $this->periods($sentence) !== [];
    }

    /** @return array<int, string> Such as "17 day" and "8 month", digits whatever the text uses. */
    private function periods(string $sentence): array
    {
        $number = '\d+|'.implode('|', array_keys(self::NUMBER_WORDS));
        preg_match_all('/\b('.$number.')[\s-](minute|hour|day|week|month|quarter|year)s?\b/i', $sentence, $matches, PREG_SET_ORDER);

        return array_map(fn (array $match): string => (self::NUMBER_WORDS[strtolower($match[1])] ?? $match[1]).' '.strtolower($match[2]), $matches);
    }

    /** @return array<string, float> As written => value. */
    private function numbers(string $text): array
    {
        $text = str_replace('24/7', ' ', $this->straighten($text));

        // A digit glued to letters belongs to a name (Web3, ERC-20, Layer-2).
        preg_match_all(
            '/(?<![\w.,-])(?:[$€£¥])?(\d[\d,]*+(?:\.\d+)?+)(?!(?:st|nd|rd|th)\b)(?:[\s-]?(%|(?:percent|bn|mn|[kmbt]|thousand|million|billion|trillion)\b))?/iu',
            $text, $matches, PREG_SET_ORDER
        );

        $numbers = [];

        foreach ($matches as $match) {
            $factor = match (strtolower($match[2] ?? '')) {
                'k', 'thousand' => 1e3,
                'm', 'mn', 'million' => 1e6,
                'b', 'bn', 'billion' => 1e9,
                't', 'trillion' => 1e12,
                default => 1,
            };

            $numbers[trim($match[0], ' ,')] = (float) str_replace(',', '', $match[1]) * $factor;
        }

        preg_match_all('/\b('.implode('|', array_keys(self::NUMBER_WORDS)).')\b/i', $text, $words);

        foreach ($words[1] as $word) {
            // "one" and "two" are rarely figures ("one of the…").
            if (self::NUMBER_WORDS[strtolower($word)] > 2) {
                $numbers[$word] = (float) self::NUMBER_WORDS[strtolower($word)];
            }
        }

        return $numbers;
    }

    /** @param array<int|string, float> $known */
    private function containsNumber(array $known, float $number): bool
    {
        foreach ($known as $candidate) {
            // Large figures may be rounded ($2.68 million → $2.7 million).
            $tolerance = $candidate >= 1000 ? abs($candidate) * 0.02 : 1e-6;

            if (abs($candidate - $number) <= $tolerance) {
                return true;
            }
        }

        return false;
    }

    /** @return array<int, string> */
    private function unknownQuotes(string $text, string $source): array
    {
        $source = $this->normalise($source);
        preg_match_all('/"([^"]{3,}?)"/u', $this->straighten($text), $matches);

        return collect($matches[1])
            ->reject(fn (string $quote): bool => str_contains($source, $this->normalise($quote)))
            ->map(fn (string $quote): string => 'Quotation not in the source: “'.Str::limit($quote, 120).'”.')
            ->all();
    }

    /** @return array<int, string> */
    private function unknownNames(string $text, string $source): array
    {
        $known = array_flip([...$this->words($source), ...$this->coinNames($source), ...self::COMMON_CAPITALISED]);
        $issues = [];

        foreach ($this->sentences($text) as $sentence) {
            preg_match_all('/(?<![\p{L}\p{N}])\p{Lu}[\p{L}\p{N}.&\'-]*(?:\s+\p{Lu}[\p{L}\p{N}.&\'-]*)*/u', $sentence, $runs, PREG_OFFSET_CAPTURE);

            foreach ($runs[0] as [$run, $offset]) {
                $names = preg_split('/\s+/u', $run) ?: [];

                // A sentence starts with a capital whatever the word is.
                if ($offset === 0 && (count($names) === 1 || in_array(strtolower($names[0]), self::SENTENCE_STARTERS, true))) {
                    array_shift($names);
                }

                foreach ($names as $name) {
                    $unknown = array_filter($this->words($name), fn (string $word): bool => ! isset($known[$word]) && ! isset($known[Str::singular($word)]));

                    if ($unknown !== []) {
                        $issues[] = 'Name not in the source: “'.rtrim($run, '.').'”.';

                        break;
                    }
                }
            }
        }

        return $issues;
    }

    /**
     * "BTC" in the source allows "Bitcoin" in the text, and the reverse.
     *
     * @return array<int, string>
     */
    private function coinNames(string $source): array
    {
        $coins = Cache::remember('ai_checker_coin_names', 3600, fn (): array => Cryptocurrency::query()
            ->active()
            ->orderBy('market_cap_rank')
            ->limit(150)
            ->get(['name', 'symbol'])
            ->map(fn (Cryptocurrency $coin): array => [$coin->name, $coin->symbol])
            ->all());

        $words = array_flip($this->words($source));
        $names = isset($words['ether']) ? ['ethereum', 'eth'] : [];

        foreach ($coins as $coin) {
            foreach ($coin as $name) {
                if (array_diff_key(array_flip($this->words($name)), $words) === []) {
                    $names = [...$names, ...$this->words($coin[0]), ...$this->words($coin[1])];

                    break;
                }
            }
        }

        return $names;
    }

    /** @return array<int, string> */
    private function sentences(string $text): array
    {
        return preg_split('/(?<=[.!?])\s+(?=["\p{Lu}\d$])/u', $this->straighten($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    private function sentence(string $text): string
    {
        $text = trim($text);

        return preg_match('/[.!?]["”]?$/u', $text) ? $text : $text.'.';
    }

    /** @return array<int, string> Lower case, without possessives or punctuation. */
    private function words(string $text): array
    {
        $text = (string) preg_replace("/'s\b/", '', mb_strtolower($this->straighten($text)));

        // "U.S." and "US" are the same word.
        $text = (string) preg_replace_callback('/\b(?:\p{L}\.){2,}/u', fn (array $m): string => str_replace('.', '', $m[0]), $text);

        return preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    private function normalise(string $text): string
    {
        return implode(' ', $this->words($text));
    }

    /** Models like typographic quotes, dashes and spaces; feeds mix both. */
    private function straighten(string $text): string
    {
        return str_replace(
            ['’', '‘', '“', '”', "\u{2010}", "\u{2011}", "\u{2012}", '–', '—', "\u{00A0}", "\u{202F}", "\u{2009}"],
            ["'", "'", '"', '"', '-', '-', '-', ' - ', ' - ', ' ', ' ', ' '],
            $text
        );
    }
}
