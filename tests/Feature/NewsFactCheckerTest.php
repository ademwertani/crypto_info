<?php

namespace Tests\Feature;

use App\Exceptions\GroqApiException;
use App\Services\NewsFactChecker;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakesGroq;
use Tests\TestCase;

class NewsFactCheckerTest extends TestCase
{
    use FakesGroq;

    /**
     * @param  array<int, mixed>  $answers
     * @param  array<int, string>  $headlines
     * @return array{issues: array<int, string>, same_event_as: ?string}
     */
    private function review(array $answers, array $headlines = []): array
    {
        $this->fakeGroq([['unused' => true]], $answers);

        return app(NewsFactChecker::class)->review(
            ['title' => 'A headline', 'summary' => 'A summary.', 'source' => 'CoinDesk'],
            ['meta_title' => 'Meta', 'content' => '<p>Body text.</p>', 'key_takeaways' => ['One.']],
            $headlines,
        );
    }

    public function test_general_background_is_fine_and_unsupported_statements_become_issues(): void
    {
        $result = $this->review([['statements' => [
            ['text' => 'A fact.', 'source' => 'A fact.', 'verdict' => 'ok'],
            ['text' => 'Bitcoin is a cryptocurrency.', 'source' => '', 'verdict' => 'background'],
            ['text' => 'The CEO resigned.', 'source' => '', 'verdict' => 'wrong', 'problem' => 'No resignation in the source.'],
        ]]]);

        $this->assertSame(['Not supported by the source: “The CEO resigned.” — No resignation in the source.'], $result['issues']);
    }

    public function test_an_unknown_verdict_counts_against_the_post(): void
    {
        $this->assertCount(1, $this->review([['statements' => [['text' => 'Hm.', 'verdict' => 'maybe']]]])['issues']);
    }

    public function test_asks_again_after_an_unusable_answer_and_then_refuses_to_approve(): void
    {
        $result = $this->review([Http::response($this->groqAnswer('I cannot do that.'))]);

        $this->assertSame(['The independent fact check gave no usable answer.'], $result['issues']);
        Http::assertSentCount(2);
    }

    public function test_reads_an_answer_wrapped_in_other_text(): void
    {
        $json = json_encode($this->approvingReview());
        $result = $this->review([Http::response($this->groqAnswer("<think>Let me see {…}</think>\n```json\n{$json}\n```"))]);

        $this->assertSame([], $result['issues']);
    }

    public function test_names_the_published_headline_about_the_same_event(): void
    {
        $headlines = ['First headline', 'Second headline'];

        $this->assertSame('Second headline', $this->review([['same_event_as' => 2] + $this->approvingReview()], $headlines)['same_event_as']);
        Http::assertSent(fn ($request) => str_contains($request['messages'][1]['content'], '2. Second headline'));
    }

    public function test_a_number_outside_the_list_is_no_duplicate(): void
    {
        $this->assertNull($this->review([['same_event_as' => 9] + $this->approvingReview()], ['Only headline'])['same_event_as']);
    }

    /** A wrong setting must keep posts off the site, not let them through unchecked. */
    public function test_a_review_model_that_no_longer_exists_keeps_the_post_a_draft(): void
    {
        $result = $this->review([Http::response(['error' => ['message' => 'Unknown model', 'code' => 'model_not_found']], 404)]);

        $this->assertStringContainsString('The independent fact check could not run.', $result['issues'][0]);
        $this->assertStringContainsString('GROQ_REVIEW_MODEL', $result['issues'][0]);
    }

    public function test_a_used_up_quota_is_passed_on_so_the_item_is_tried_again_later(): void
    {
        $this->expectException(GroqApiException::class);

        $this->review([Http::response(['error' => ['message' => 'Daily limit']], 429, ['Retry-After' => '5000'])]);
    }
}
