<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Laravel shows the bare key ("news.title") when a language lacks one. */
class TranslationsTest extends TestCase
{
    /** @return array<string, string> */
    private static function strings(string $language): array
    {
        return json_decode((string) file_get_contents(__DIR__."/../../lang/{$language}.json"), true, flags: JSON_THROW_ON_ERROR);
    }

    #[DataProvider('languages')]
    public function test_every_language_has_every_text_with_its_placeholders(string $language): void
    {
        $english = self::strings('en');
        $translated = self::strings($language);

        $this->assertSame([], array_keys(array_diff_key($english, $translated)), 'Missing keys');
        $this->assertSame([], array_keys(array_diff_key($translated, $english)), 'Keys English does not have');

        foreach ($english as $key => $text) {
            preg_match_all('/:[a-z_]+/', $text, $expected);

            foreach ($expected[0] as $placeholder) {
                $this->assertStringContainsString($placeholder, $translated[$key], $key);
            }
        }
    }

    /** @return array<string, array{string}> */
    public static function languages(): array
    {
        return ['fr' => ['fr'], 'ar' => ['ar'], 'es' => ['es'], 'de' => ['de'], 'pt' => ['pt']];
    }
}
