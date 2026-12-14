<?php

namespace Tests\Support;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/** Groq answers as two models: one writes, the other checks what it wrote. */
trait FakesGroq
{
    /**
     * @param  array<int, mixed>  $drafts  What the writer answers, in order (the last one repeats). A response or an array.
     * @param  array<int, mixed>  $reviews  Same for the fact checker.
     */
    protected function fakeGroq(array $drafts, array $reviews = []): void
    {
        config(['services.groq.api_key' => 'test-key']);

        $reviews = $reviews ?: [$this->approvingReview()];

        Http::fake(['api.groq.com/*' => function (Request $request) use (&$drafts, &$reviews) {
            $answer = $this->isReview($request)
                ? (count($reviews) > 1 ? array_shift($reviews) : $reviews[0])
                : (count($drafts) > 1 ? array_shift($drafts) : $drafts[0]);

            return is_array($answer) ? Http::response($this->groqAnswer($answer)) : $answer;
        }]);
    }

    /** @param array<string, mixed>|string $content */
    protected function groqAnswer(array|string $content): array
    {
        return [
            'id' => 'chatcmpl_test',
            'model' => 'test-model',
            'choices' => [[
                'index' => 0,
                'message' => ['role' => 'assistant', 'content' => is_array($content) ? json_encode($content) : $content],
                'finish_reason' => 'stop',
            ]],
            'usage' => ['total_tokens' => 100],
        ];
    }

    /** @return array<string, mixed> */
    protected function approvingReview(): array
    {
        return ['statements' => [['text' => 'Everything.', 'source' => 'Everything.', 'verdict' => 'ok']], 'same_event_as' => null];
    }

    /** @return array<string, mixed> */
    protected function rejectingReview(string $problem = 'The source does not say so.'): array
    {
        return ['statements' => [['text' => 'An invented claim.', 'source' => '', 'verdict' => 'wrong', 'problem' => $problem]], 'same_event_as' => null];
    }

    protected function isReview(Request $request): bool
    {
        return $request['model'] === config('services.groq.review_model');
    }

    /** How often the writing model was called. */
    protected function assertWrittenTimes(int $times): void
    {
        $calls = Http::recorded(fn (Request $request): bool => str_contains($request->url(), 'api.groq.com') && ! $this->isReview($request));

        $this->assertCount($times, $calls, 'Unexpected number of calls to the writing model.');
    }
}
