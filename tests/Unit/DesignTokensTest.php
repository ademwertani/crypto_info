<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Both themes of resources/css/tokens.css stay complete and readable. */
class DesignTokensTest extends TestCase
{
    private const ROOT = __DIR__.'/../..';

    /** @return array<string, string> name => value */
    private static function tokens(string $theme): array
    {
        $css = (string) file_get_contents(self::ROOT.'/resources/css/tokens.css');
        $selector = $theme === 'dark' ? ':root' : 'html\.light';

        preg_match("/^{$selector} \{(.*?)^\}/ms", $css, $block);
        preg_match_all('/--([a-z-]+):\s*([^;]+);/', $block[1], $found);

        return array_combine($found[1], $found[2]);
    }

    private static function contrast(string $a, string $b): float
    {
        $luminance = function (string $hex): float {
            [$r, $g, $b] = array_map(function (string $pair): float {
                $value = hexdec($pair) / 255;

                return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            }, str_split(ltrim($hex, '#'), 2));

            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        };

        $values = [$luminance($a), $luminance($b)];

        return (max($values) + 0.05) / (min($values) + 0.05);
    }

    public function test_both_themes_define_the_same_names(): void
    {
        $fonts = ['sans', 'display'];

        $this->assertSame(
            array_values(array_diff(array_keys(self::tokens('dark')), $fonts)),
            array_keys(self::tokens('light')),
        );
    }

    #[DataProvider('themes')]
    public function test_texts_are_readable_on_every_background(string $theme): void
    {
        $tokens = self::tokens($theme);

        foreach (['ink', 'ink-soft', 'ink-muted', 'ink-faint', 'accent', 'violet', 'up', 'down', 'warn', 'btc'] as $text) {
            foreach (['canvas', 'surface', 'raised'] as $background) {
                $this->assertGreaterThanOrEqual(4.5, self::contrast($tokens[$text], $tokens[$background]), "{$text} on {$background}");
            }
        }

        foreach (['accent-strong', 'accent-hover', 'violet-strong', 'down-strong'] as $button) {
            $this->assertGreaterThanOrEqual(4.5, self::contrast($tokens['on-accent'], $tokens[$button]), "on-accent on {$button}");
        }
    }

    #[DataProvider('themes')]
    public function test_field_borders_and_bars_stand_out(string $theme): void
    {
        $tokens = self::tokens($theme);

        foreach (['field-line', 'warn-fill', 'btc-fill'] as $shape) {
            $this->assertGreaterThanOrEqual(3, self::contrast($tokens[$shape], $tokens['surface']), $shape);
        }
    }

    public function test_every_font_and_picture_named_in_the_css_exists(): void
    {
        $css = implode('', array_map('file_get_contents', glob(self::ROOT.'/resources/css/*.css')));
        preg_match_all("~url\('(/[^']+)'\)~", $css, $found);

        $this->assertNotEmpty($found[1]);

        foreach (array_unique($found[1]) as $path) {
            $this->assertFileExists(self::ROOT.'/public'.$path);
        }
    }

    /** @return array<string, array{string}> */
    public static function themes(): array
    {
        return ['dark' => ['dark'], 'light' => ['light']];
    }
}
