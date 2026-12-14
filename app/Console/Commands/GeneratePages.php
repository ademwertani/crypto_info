<?php

namespace App\Console\Commands;

use App\Exceptions\GroqApiException;
use App\Exceptions\MoneyPageGenerationException;
use App\Models\MoneyPage;
use App\Services\GroqClient;
use App\Services\MoneyPageGeneratorService;
use App\Services\ScheduledTaskMonitor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

#[Signature('pages:generate {--cluster=} {--limit=10} {--dry-run}')]
#[Description('Generate draft MoneyPage content via the Groq API, in small waves — always drafts, never publishes')]
class GeneratePages extends Command
{
    // Hard ceiling regardless of what --limit is passed. This isn't just
    // cost control: this sprint's publishing rule is 10-15 reviewed pages
    // per week (see CLAUDE.md §11), and generating in waves this small is
    // what keeps a human actually reviewing each one instead of rubber-
    // stamping a pile of AI drafts — a --limit=100 run is exactly the
    // "scaled content abuse" pattern Google penalizes, so it's blocked
    // structurally rather than left to discipline alone.
    private const MAX_LIMIT = 15;

    // Sort order applied within a --cluster scope before --limit is
    // applied, so a small wave always pulls the highest-value pages first
    // regardless of where they sit in config/money_pages.php.
    private const PRIORITY_WEIGHT = ['high' => 0, 'medium' => 1, 'low' => 2];

    public function handle(MoneyPageGeneratorService $generator, GroqClient $groq): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (! $dryRun && ! $groq->isConfigured()) {
            $message = 'GROQ_API_KEY is not set — add it to .env before running this command.';
            $this->error($message);
            ScheduledTaskMonitor::describe('pages:generate', $message);

            return self::FAILURE;
        }

        $cluster = $this->option('cluster');
        $limit = min(max((int) $this->option('limit'), 1), self::MAX_LIMIT);

        $allPages = collect(config('money_pages.pages', []));
        $pages = $cluster ? $allPages->where('cluster', $cluster) : $allPages;

        if ($pages->isEmpty()) {
            $this->warn('No catalog entries match the given filters.');

            return self::SUCCESS;
        }

        $pages = $pages->sortBy(fn (array $spec) => self::PRIORITY_WEIGHT[$spec['priority'] ?? 'low'] ?? 2)->values();

        $this->printProgress($allPages, $cluster);

        ['generated' => $generated, 'skipped' => $skipped, 'failed' => $failed, 'stopped' => $stopped, 'rows' => $rows]
            = $this->generateBatch($pages, $limit, $dryRun, $generator);

        $message = "Generated: {$generated}  Skipped: {$skipped}  Failed: {$failed}".($stopped !== null ? "  Stopped: {$stopped}" : '');

        $this->newLine();
        $this->table(['Title', 'Cluster', 'Result'], $rows);
        $this->info($message);

        if (! $dryRun) {
            ScheduledTaskMonitor::describe('pages:generate', $message);
        }

        if ($generated > 0 && ! $dryRun) {
            $this->newLine();
            $this->warn(
                'These are AI-generated DRAFTS ONLY — nothing here is public yet. '.
                'Before publishing any of them: open each one in /admin, review it for accuracy, '.
                'and enrich it with your own angle, real data from this site, and real examples. '.
                'Publish at most 10-15 reviewed pages per week. Bulk-publishing unreviewed AI drafts '.
                'risks Google\'s "scaled content abuse" policy and a sandboxed domain — see CLAUDE.md §11.'
            );
        }

        return $generated === 0 && $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** @return array{generated: int, skipped: int, failed: int, stopped: ?string, rows: array<int, array{0: string, 1: string, 2: string}>} */
    private function generateBatch(Collection $pages, int $limit, bool $dryRun, MoneyPageGeneratorService $generator): array
    {
        $generated = 0;
        $skipped = 0;
        $failed = 0;
        $stopped = null;
        $rows = [];

        foreach ($pages as $spec) {
            if ($generated >= $limit) {
                break;
            }

            $slug = Str::slug($spec['title']);

            if (MoneyPage::where('slug', $slug)->exists()) {
                $skipped++;
                $rows[] = [$spec['title'], $spec['cluster'], 'skipped (exists)'];

                continue;
            }

            if ($dryRun) {
                $generated++;
                $rows[] = [$spec['title'], $spec['cluster'], 'would generate'];

                continue;
            }

            try {
                $data = $generator->generate($spec);
                MoneyPage::create([...$data, 'slug' => $slug, 'status' => 'draft']);
                $generated++;
                $rows[] = [$spec['title'], $spec['cluster'], 'generated (draft)'];
            } catch (MoneyPageGenerationException|GroqApiException|QueryException $e) {
                $failed++;
                $rows[] = [$spec['title'], $spec['cluster'], 'FAILED'];
                $this->warn("Failed: {$spec['title']} — {$e->getMessage()}");

                if ($e instanceof GroqApiException && $e->shouldStopRun()) {
                    $stopped = $e->getMessage();

                    break;
                }
            }
        }

        return compact('generated', 'skipped', 'failed', 'stopped', 'rows');
    }

    /** Batched — one query per catalog scope, not one per page. */
    private function printProgress(Collection $allPages, ?string $cluster): void
    {
        $existingSlugs = MoneyPage::query()
            ->whereIn('slug', $allPages->map(fn (array $spec) => Str::slug($spec['title'])))
            ->pluck('slug')
            ->all();

        $overallExisting = count($existingSlugs);
        $overallTotal = $allPages->count();

        $this->line("Catalog progress — overall: {$overallExisting}/{$overallTotal} pages exist.");

        if ($cluster) {
            $clusterPages = $allPages->where('cluster', $cluster);
            $clusterExisting = $clusterPages
                ->filter(fn (array $spec) => in_array(Str::slug($spec['title']), $existingSlugs, true))
                ->count();

            $this->line("Cluster '{$cluster}': {$clusterExisting}/{$clusterPages->count()} pages exist.");
        } else {
            foreach ($allPages->groupBy('cluster') as $clusterName => $clusterPages) {
                $clusterExisting = $clusterPages
                    ->filter(fn (array $spec) => in_array(Str::slug($spec['title']), $existingSlugs, true))
                    ->count();

                $this->line("  {$clusterName}: {$clusterExisting}/{$clusterPages->count()}");
            }
        }
    }
}
