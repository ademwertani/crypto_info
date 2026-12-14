<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Injects a slugified id="" onto every <h2> across one or more HTML
 * fragments and collects them into a flat table of contents — same
 * algorithm as MoneyPage::parseBody() (kept separate rather than shared,
 * to avoid touching that model's public method names), generalized to
 * work over multiple fragments so Article's `sections` array and
 * NewsPost's single `content` field can both use it.
 */
trait HasTableOfContents
{
    /** @var array{blocks: array<int, string>, toc: array<int, array{id: string, label: string}>}|null */
    private ?array $parsedToc = null;

    /** @return array<int, array{id: string, label: string}> */
    public function tableOfContents(): array
    {
        return $this->parseTocSource()['toc'];
    }

    /** @return array<int, string> Same shape/order as tocSourceBlocks(), with heading anchors injected. */
    public function blocksWithHeadingAnchors(): array
    {
        return $this->parseTocSource()['blocks'];
    }

    /** Convenience for single-block content (e.g. NewsPost::content). */
    public function contentWithHeadingAnchors(): string
    {
        return implode('', $this->blocksWithHeadingAnchors());
    }

    /**
     * Raw HTML fragments to scan for <h2> headings, in render order —
     * override per model (NewsPost: [$this->content]; Article: $this->sections).
     *
     * @return array<int, string>
     */
    abstract protected function tocSourceBlocks(): array;

    /** @return array{blocks: array<int, string>, toc: array<int, array{id: string, label: string}>} */
    private function parseTocSource(): array
    {
        if ($this->parsedToc !== null) {
            return $this->parsedToc;
        }

        $toc = [];
        $used = [];
        $blocks = [];

        foreach ($this->tocSourceBlocks() as $html) {
            $html = trim((string) $html);

            if ($html === '') {
                $blocks[] = '';

                continue;
            }

            libxml_use_internal_errors(true);
            $dom = new \DOMDocument;
            // XML prolog forces UTF-8 decoding without leaking a <meta> tag
            // into the saved fragment — same technique as MoneyPage::parseBody().
            $dom->loadHTML(
                '<?xml encoding="utf-8" ?><div id="__root">'.$html.'</div>',
                LIBXML_NOERROR | LIBXML_NOWARNING
            );
            libxml_clear_errors();

            foreach ($dom->getElementsByTagName('h2') as $heading) {
                $text = trim($heading->textContent);
                if ($text === '') {
                    continue;
                }

                $base = Str::slug($text) ?: 'section';
                $id = $base;
                $n = 2;
                while (in_array($id, $used, true)) {
                    $id = "{$base}-{$n}";
                    $n++;
                }
                $used[] = $id;

                $heading->setAttribute('id', $id);
                $toc[] = ['id' => $id, 'label' => $text];
            }

            $root = $dom->getElementById('__root');
            $inner = '';
            foreach ($root->childNodes as $child) {
                $inner .= $dom->saveHTML($child);
            }
            $blocks[] = $inner;
        }

        return $this->parsedToc = ['blocks' => $blocks, 'toc' => $toc];
    }
}
