<?php

namespace App\Console\Commands;

use App\Services\InternalLinkAuditor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('seo:internal-links')]
#[Description('Report published pages with zero contextual internal links pointing to them, so they can be linked from elsewhere')]
class SeoInternalLinks extends Command
{
    public function handle(InternalLinkAuditor $auditor): int
    {
        $this->info('Building the internal-link graph (crypto, guides, blog, news)…');

        $result = $auditor->run();
        $stats = $result['stats'];
        $orphans = $result['orphans'];

        $this->table(
            ['Type', 'Pages', 'Orphans'],
            collect($stats['by_type'])->map(fn (array $row) => [$row['type'], $row['count'], $row['orphans']])->all()
        );

        $this->newLine();

        if ($orphans->isEmpty()) {
            $this->info("No orphan pages. Every one of the {$stats['total']} indexed pages has at least one contextual internal link.");

            return self::SUCCESS;
        }

        $this->warn("{$stats['orphans']} of {$stats['total']} pages have no incoming contextual internal link:");
        $this->table(
            ['Type', 'Title', 'URL'],
            $orphans->map(fn (array $n) => [$n['type'], $n['label'], $n['url']])->all()
        );

        return self::SUCCESS;
    }
}
