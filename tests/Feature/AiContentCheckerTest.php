<?php

namespace Tests\Feature;

use App\Models\Cryptocurrency;
use App\Services\AiContentChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The rules that keep invented facts, advice and hype off the site. */
class AiContentCheckerTest extends TestCase
{
    use RefreshDatabase;

    private const SOURCE = [
        'title' => 'Acme Bank moves $2.68 million into Bitcoin after holdings fell from 41,600 to 12,000 coins in 12 months',
        'summary' => 'Holdings dropped to 5,400 coins in 17 days, Jane Porter told reporters. "We are patient," she said.',
        'source' => 'CoinDesk',
    ];

    private const PADDING = ' The story is based on reporting from CoinDesk, and the bank is one of several that hold digital assets for their clients today.';

    /** @return array<int, string> */
    private function issuesOf(string $text, string $metaTitle = 'Acme Bank Buys Bitcoin'): array
    {
        return app(AiContentChecker::class)->newsIssues(self::SOURCE, [
            'content' => '<p>'.$text.self::PADDING.'</p>',
            'key_takeaways' => [],
            'meta_title' => $metaTitle,
        ]);
    }

    #[DataProvider('faithfulTexts')]
    public function test_accepts_what_the_source_says(string $text): void
    {
        $this->assertSame([], $this->issuesOf($text));
    }

    /** @return array<string, array{string}> */
    public static function faithfulTexts(): array
    {
        return [
            'same figures' => ['Acme Bank moved $2.68 million into Bitcoin.'],
            'rounded large figure' => ['Acme Bank moved about $2.7 million into Bitcoin.'],
            'figure tied to its own period' => ['Holdings fell to 5,400 coins in 17 days.'],
            'literal quote with other quotation marks' => ['“We are patient,” Jane Porter said.'],
            'possessive of a known name' => ['Porter’s comment came as holdings fell.'],
            'general terms' => ['The bank follows the DeFi and NFT markets 24/7.'],
        ];
    }

    #[DataProvider('unfaithfulTexts')]
    public function test_rejects_what_the_source_does_not_say(string $text, string $expected): void
    {
        $this->assertStringContainsString($expected, implode(' ', $this->issuesOf($text)));
    }

    /** @return array<string, array{string, string}> */
    public static function unfaithfulTexts(): array
    {
        return [
            'invented figure' => ['Acme Bank moved $3.9 million into Bitcoin.', 'Figure not in the source: “$3.9 million”.'],
            'invented percentage' => ['Holdings fell 87% in a year.', 'Figure not in the source: “87%”.'],
            'figures of two periods mixed' => ['Holdings fell from 41,600 to 5,400 coins in 17 days.', 'Ties figures to a time period'],
            'invented quote' => ['Porter said "this is the start of a new era".', 'Quotation not in the source'],
            'invented person' => ['The decision was made by Robert Miller.', 'Name not in the source: “Robert Miller”.'],
            'advice' => ['Investors should buy while prices are low.', 'Gives investment advice'],
            'prediction' => ['Bitcoin is set to surge after the purchase.', 'Predicts a price'],
            'hype' => ['This is a game-changer for banks.', 'Uses hype'],
            'promise' => ['It offers guaranteed returns.', 'Promises a gain'],
            'talks about its instructions' => ['The summary does not say why.', 'Talks about its own instructions'],
        ];
    }

    /**
     * Sentences from real posts that the fact checking model had approved.
     *
     * @param  array<int, string>  $expected
     */
    #[DataProvider('subtleAdditions')]
    public function test_rejects_small_words_that_add_a_claim(string $title, string $summary, string $content, array $expected): void
    {
        $issues = app(AiContentChecker::class)->newsIssues(
            ['title' => $title, 'summary' => $summary, 'source' => 'CoinDesk'],
            ['content' => $content.'<p>This information comes from reporting by CoinDesk, one of the publishers that we follow on this site.</p>', 'key_takeaways' => [], 'meta_title' => $title],
        );

        $this->assertCount(count($expected), $issues, implode("\n", $issues));

        foreach ($expected as $i => $start) {
            $this->assertStringStartsWith($start, $issues[$i]);
        }
    }

    /** @return array<string, array{string, string, string, array<int, string>}> */
    public static function subtleAdditions(): array
    {
        $babylon = ['Bitcoin staking pioneer Babylon sees deposits plunge 92% in 17 days as Kraken exits', 'Staked BTC dropped from roughly 41,600 to 5,400 in eight days, with Kraken withdrawing an estimated 33,000 bitcoin before discontinuing service.'];
        $hylo = ['Hylo offers 10% bounty to recover funds after $9.86M Solana exploit', 'The protocol asked for 90% of the stolen funds within 48 hours after an attacker manipulated hyloSOL pricing and hit its earn pool.'];

        return [
            'nobody reported this' => [...$babylon, '<p>Babylon reported a decline in staked BTC from roughly 41,600 to 5,400 in eight days.</p>', ['Says that someone stated this, the source does not: “reported”']],
            'a cause the source does not give' => [...$babylon, '<p>Staked BTC dropped from roughly 41,600 to 5,400 in eight days, driven by Kraken.</p>', ['Gives a cause or a meaning the source does not: “driven by”']],
            'two periods made into one event' => [...$babylon, '<p>Staked BTC dropped from roughly 41,600 to 5,400 in eight days. The drop represents a 92% plunge over 17 days.</p>', ['Makes one event of two time periods (“8 day” and “17 day”)']],
            'two periods kept apart' => [...$babylon, '<p>Staked BTC dropped from roughly 41,600 to 5,400 in eight days. Over 17 days, deposits fell 92%.</p>', []],
            'an offer to nobody in particular' => [...$hylo, '<p>Hylo is offering a 10% bounty to anyone who can recover the funds lost in the $9.86 million Solana exploit.</p>', ['Claims more than the source: “anyone”']],
            'the same offer as it was made' => [...$hylo, '<p>Hylo is offering a 10% bounty to recover the funds lost in the $9.86 million Solana exploit.</p>', []],
        ];
    }

    public function test_the_title_for_search_engines_is_checked_too(): void
    {
        $this->assertContains('Figure not in the source: “$9 billion”.', $this->issuesOf('Acme Bank moved $2.68 million into Bitcoin.', 'Acme Bank Buys $9 billion of Bitcoin'));
    }

    public function test_rejects_a_post_that_says_almost_nothing(): void
    {
        $issues = app(AiContentChecker::class)->newsIssues(self::SOURCE, ['content' => '<p>Acme Bank moved money.</p>', 'key_takeaways' => [], 'meta_title' => 'Acme']);

        $this->assertStringContainsString('Too short: 4 words', $issues[0]);
    }

    public function test_a_coin_may_be_named_by_its_name_or_its_symbol(): void
    {
        Cryptocurrency::create(['name' => 'Solana', 'symbol' => 'SOL', 'slug' => 'solana', 'market_cap_rank' => 5, 'current_price' => 1]);

        $issues = app(AiContentChecker::class)->explanationIssues(
            'SOL is up 4% over the last 24 hours.',
            'Solana is up 4% over the last 24 hours, and the headlines we follow show no clear trigger.'
        );

        $this->assertSame([], $issues);
    }

    public function test_an_explanation_cut_off_in_the_middle_is_rejected(): void
    {
        $issues = app(AiContentChecker::class)->explanationIssues(
            'Bitcoin is up 4% over the last 24 hours.',
            'Bitcoin is up 4% over the last 24 hours, in line with the rest of'
        );

        $this->assertSame(['Stops in the middle of a sentence.'], $issues);
    }

    public function test_a_blog_article_is_checked_for_length_and_invented_quotes(): void
    {
        $issues = app(AiContentChecker::class)->articleIssues([
            'sections' => ['<h2>Title</h2><p>"Everyone will own a wallet within a few years," said an analyst.</p>'],
            'excerpt' => '', 'meta_description' => '', 'key_takeaways' => [], 'faq' => [['q' => 'When?', 'a' => 'You should buy now.']],
        ]);

        $this->assertCount(3, $issues);
        $this->assertStringContainsString('Too short', $issues[0]);
        $this->assertStringContainsString('Gives investment advice', $issues[1]);
        $this->assertStringContainsString('Quotes a person', $issues[2]);
    }
}
