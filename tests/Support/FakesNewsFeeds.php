<?php

namespace Tests\Support;

use Illuminate\Support\Facades\Http;

trait FakesNewsFeeds
{
    /**
     * @param  array<int, array{title: string, link: string, description?: string, pubDate?: string}>  $coinDesk
     * @param  array<int, array{title: string, link: string, description?: string, pubDate?: string}>  $coinTelegraph
     */
    protected function fakeFeeds(array $coinDesk, array $coinTelegraph = []): void
    {
        Http::fake([
            'coindesk.com/*' => Http::response($this->rss($coinDesk)),
            'cointelegraph.com/*' => Http::response($this->rss($coinTelegraph)),
        ]);
    }

    /** @param array<int, array<string, string>> $items */
    protected function rss(array $items): string
    {
        $xml = collect($items)->map(fn (array $item): string => '<item>'
            .'<title>'.e($item['title']).'</title>'
            .'<link>'.e($item['link']).'</link>'
            .'<pubDate>'.($item['pubDate'] ?? now()->subHour()->toRfc2822String()).'</pubDate>'
            .'<description>'.e($item['description'] ?? 'A description that is long enough to write a short news post from it.').'</description>'
            .'</item>')->implode('');

        return '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel>'.$xml.'</channel></rss>';
    }
}
