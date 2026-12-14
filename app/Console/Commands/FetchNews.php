<?php

namespace App\Console\Commands;

use App\Services\AiSummaryService;
use App\Services\NewsImportService;
use App\Services\ScheduledTaskMonitor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:fetch-news')]
#[Description('Import new items from the publishers\' RSS feeds (shown as headlines on /news, raw material for news:generate)')]
class FetchNews extends Command
{
    public function handle(NewsImportService $importer, AiSummaryService $ai): int
    {
        $this->info('Fetching news from RSS…');

        $result = $importer->import();

        foreach ($result['feed_errors'] as $source => $error) {
            $this->warn("{$source}: {$error}");
        }

        // After saving, never before: a slow or failing AI must not delay
        // or lose the import itself.
        foreach ($result['new'] as $item) {
            if (! $ai->isAvailable()) {
                break;
            }

            if ($summary = $ai->summarizeNews($item->title, $item->summary)) {
                $item->update(['ai_summary' => $summary]);
            }
        }

        $message = "Imported {$result['new']->count()} new items, {$result['known']} already known, {$result['failed']} refused by the database.";
        $this->info($message);

        $errors = $result['feed_errors'];
        ScheduledTaskMonitor::describe('app:fetch-news', $errors === [] ? $message : $message.' '.implode(' ', $errors));

        // One feed down is a warning, the others still delivered. All of
        // them down, or nothing savable, means /news has stopped moving.
        $allFeedsFailed = count($errors) >= count((array) config('news.feeds'));
        $nothingSaved = $result['failed'] > 0 && $result['new']->isEmpty();

        return $allFeedsFailed || $nothingSaved ? self::FAILURE : self::SUCCESS;
    }
}
