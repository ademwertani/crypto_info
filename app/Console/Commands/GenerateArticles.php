<?php

namespace App\Console\Commands;

use App\Exceptions\ArticleGenerationException;
use App\Exceptions\GroqApiException;
use App\Models\Article;
use App\Services\AiContentChecker;
use App\Services\ArticleGeneratorService;
use App\Services\GroqClient;
use App\Services\ScheduledTaskMonitor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

#[Signature('blog:generate {--category=} {--limit=5} {--dry-run}')]
#[Description('Write blog articles on the topics of config/blog_pipeline.php via the Groq API — drafts to review in /admin, unless BLOG_AUTO_PUBLISH is on')]
class GenerateArticles extends Command
{
    // Hard ceiling regardless of what --limit is passed — cost control
    // guardrail against an accidental --limit=500.
    private const MAX_LIMIT = 50;

    public function handle(ArticleGeneratorService $generator, AiContentChecker $checker, GroqClient $groq): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (! $dryRun && ! $groq->isConfigured()) {
            return $this->finish('GROQ_API_KEY is not set — add it to .env before running this command.', self::FAILURE);
        }

        $category = $this->option('category');
        $limit = min(max((int) $this->option('limit'), 1), self::MAX_LIMIT);

        $articles = collect(config('blog_pipeline.articles', []));

        if ($category) {
            $articles = $articles->where('category', $category);
        }

        if ($articles->isEmpty()) {
            $this->warn('No pipeline entries match the given filters.');

            return self::SUCCESS;
        }

        $generated = 0;
        $skipped = 0;
        $failed = 0;
        $stopped = null;
        $rows = [];

        foreach ($articles as $spec) {
            if ($generated >= $limit) {
                break;
            }

            $slug = Str::slug($spec['title']);

            if (Article::where('slug', $slug)->exists()) {
                $skipped++;
                $rows[] = [$spec['title'], $spec['category'] ?? '—', 'skipped (exists)'];

                continue;
            }

            if ($dryRun) {
                $generated++;
                $rows[] = [$spec['title'], $spec['category'] ?? '—', 'would generate'];

                continue;
            }

            try {
                $data = $generator->generate($spec);
                $issues = $checker->articleIssues($data);

                // Unlike a news post there is no source to compare the text
                // with, so the checker can only catch the obvious. By
                // default a person reads it before it goes online.
                $publish = $issues === [] && config('blog_pipeline.auto_publish');

                Article::create([
                    ...$data,
                    'slug' => $slug,
                    'status' => $publish ? 'published' : 'draft',
                    'quality_status' => $publish ? Article::QUALITY_PASSED : Article::QUALITY_NEEDS_REVIEW,
                    'quality_issues' => $issues ?: null,
                    'published_at' => now(),
                ]);

                $generated++;
                $rows[] = [$spec['title'], $spec['category'] ?? '—', $publish ? 'generated (published)' : 'generated (draft to review)'];
            } catch (ArticleGenerationException|GroqApiException|QueryException $e) {
                $failed++;
                $rows[] = [$spec['title'], $spec['category'] ?? '—', 'FAILED'];
                $this->warn("Failed: {$spec['title']} — {$e->getMessage()}");

                if ($e instanceof GroqApiException && $e->shouldStopRun()) {
                    $stopped = $e->getMessage();

                    break;
                }
            }
        }

        $this->table(['Title', 'Category', 'Result'], $rows);

        $message = "Generated: {$generated}  Skipped: {$skipped}  Failed: {$failed}"
            .($stopped !== null ? "  Stopped: {$stopped}" : '')
            .($generated + $failed === 0 ? '  Every topic already has an article: add new ones to config/blog_pipeline.php.' : '');

        if ($dryRun) {
            $this->info($message);

            return self::SUCCESS;
        }

        return $this->finish($message, $generated === 0 && $failed > 0 ? self::FAILURE : self::SUCCESS);
    }

    private function finish(string $message, int $exitCode): int
    {
        $exitCode === self::SUCCESS ? $this->info($message) : $this->error($message);
        ScheduledTaskMonitor::describe('blog:generate', $message);

        return $exitCode;
    }
}
