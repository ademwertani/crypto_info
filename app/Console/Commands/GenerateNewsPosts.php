<?php

namespace App\Console\Commands;

use App\Exceptions\GroqApiException;
use App\Exceptions\NewsPostGenerationException;
use App\Models\News;
use App\Services\GroqClient;
use App\Services\NewsApiService;
use App\Services\NewsImportService;
use App\Services\NewsPipelineService;
use App\Services\ScheduledTaskMonitor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

#[Signature('news:generate {--limit=10} {--dry-run}')]
#[Description('Write /news articles from imported RSS items via the Groq API — published when every quality check passes, kept as a draft to review otherwise')]
class GenerateNewsPosts extends Command
{
    // Hard ceiling regardless of what --limit is passed — cost control
    // guardrail against an accidental --limit=500.
    private const MAX_LIMIT = 30;

    // After this many items failing one after the other, the cause isn't
    // the items. Stopping saves the quota and the remaining attempts.
    private const MAX_FAILURES_IN_A_ROW = 3;

    /** @var array<int, array{0: string, 1: string, 2: string}> */
    private array $rows = [];

    public function handle(NewsImportService $importer, NewsPipelineService $pipeline, GroqClient $groq, NewsApiService $feeds): int
    {
        $limit = min(max((int) $this->option('limit'), 1), self::MAX_LIMIT);

        if ($this->option('dry-run')) {
            return $this->preview($feeds, $importer, $pipeline, $limit);
        }

        if (! $groq->isConfigured()) {
            return $this->finish('GROQ_API_KEY is not set — add it to .env before running this command.', self::FAILURE);
        }

        // Pick up what appeared since the last app:fetch-news. If the feeds
        // are down, the items already imported can still be written.
        foreach ($importer->import()['feed_errors'] as $source => $error) {
            $this->warn("{$source}: {$error}");
        }

        $pipeline->expireOldItems();

        return $this->write($pipeline, $pipeline->waitingItems(), $limit);
    }

    /** @param Collection<int, News> $items */
    private function write(NewsPipelineService $pipeline, Collection $items, int $limit): int
    {
        $count = ['published' => 0, 'to review' => 0, 'skipped' => 0, 'failed' => 0];
        $failuresInARow = 0;
        $stopped = null;

        foreach ($items as $item) {
            if ($limit <= $count['published'] + $count['to review']) {
                break;
            }

            if ($reason = $pipeline->skipReason($item)) {
                $pipeline->skip($item, $reason);
                $count['skipped']++;
                $this->row($item, "skipped — {$reason}");

                continue;
            }

            try {
                $item = $pipeline->process($item);
                $failuresInARow = 0;

                if ($item->status === News::STATUS_SKIPPED) {
                    $count['skipped']++;
                    $this->row($item, "skipped — {$item->status_reason}");
                } elseif ($item->post->status === 'published') {
                    $count['published']++;
                    $this->row($item, 'published');
                } else {
                    $count['to review']++;
                    $this->row($item, 'draft to review — '.($item->post->quality_issues[0] ?? 'automatic publishing is off'));
                }
            } catch (NewsPostGenerationException|GroqApiException|QueryException $e) {
                // Groq being down says nothing about this item: it keeps
                // its attempts and is first in line next time.
                if ($e instanceof GroqApiException && $e->shouldStopRun()) {
                    $stopped = $e->getMessage();

                    break;
                }

                $pipeline->recordFailure($item, $e);
                $count['failed']++;
                $this->row($item, 'FAILED');
                $this->warn("Failed: {$item->title} — {$e->getMessage()}");

                if (++$failuresInARow >= self::MAX_FAILURES_IN_A_ROW) {
                    $stopped = self::MAX_FAILURES_IN_A_ROW.' items failed in a row: '.$e->getMessage();

                    break;
                }
            }
        }

        $this->table(['Title', 'Source', 'Result'], $this->rows);

        $written = $count['published'] + $count['to review'];
        $summary = collect($count)->map(fn (int $n, string $label): string => "{$n} {$label}")->implode(', ').'.';

        if ($stopped !== null) {
            return $this->finish("{$summary} Stopped: {$stopped}", $written > 0 ? self::SUCCESS : self::FAILURE);
        }

        return $this->finish($summary, $written === 0 && $count['failed'] > 0 ? self::FAILURE : self::SUCCESS);
    }

    /** Shows what a real run would start with. Saves nothing, calls no AI. */
    private function preview(NewsApiService $feeds, NewsImportService $importer, NewsPipelineService $pipeline, int $limit): int
    {
        $items = collect($importer->unknown($feeds->fetch()['items']))
            ->map(fn (array $item): News => new News($item))
            ->concat($pipeline->waitingItems())
            ->sortByDesc('published_at');

        $written = 0;

        foreach ($items as $item) {
            if ($written >= $limit) {
                break;
            }

            $reason = $pipeline->skipReason($item);
            $written += $reason === null ? 1 : 0;
            $this->row($item, $reason === null ? 'would be written' : "would be skipped — {$reason}");
        }

        $this->table(['Title', 'Source', 'Result'], $this->rows);
        $this->info("Dry run: {$written} of {$items->count()} waiting items would be written.");

        return self::SUCCESS;
    }

    private function row(News $item, string $result): void
    {
        $this->rows[] = [mb_strimwidth($item->title, 0, 80, '…'), $item->source ?? '—', mb_strimwidth($result, 0, 120, '…')];
    }

    private function finish(string $message, int $exitCode): int
    {
        $exitCode === self::SUCCESS ? $this->info($message) : $this->error($message);
        ScheduledTaskMonitor::describe('news:generate', $message);

        return $exitCode;
    }
}
