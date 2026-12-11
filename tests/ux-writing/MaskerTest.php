<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UxWritingSkill\Masker;

require_once __DIR__ . '/../../skills/ux-writing/scripts/Masker.php';

/**
 * Checks which spans the masker protects and that it restores them.
 */
final class MaskerTest extends TestCase {

  /**
   * Checks the protected spans and the round trip.
   *
   * @param string $text
   *   The text to mask.
   * @param list<string> $tokens
   *   The spans expected to be protected.
   */
  #[DataProvider('texts')]
  public function testMaskAndUnmask(string $text, array $tokens): void {
    $masker = new Masker();
    [$masked, $found] = $masker->mask($text);

    self::assertSame($tokens, $found);
    foreach ($tokens as $token) {
      self::assertStringNotContainsString($token, $masked);
    }
    self::assertSame($text, $masker->unmask($masked, $found));
  }

  /**
   * Lists texts with their protected spans.
   */
  public static function texts(): array {
    return [
      'plain text' => ['Nothing to hide here.', []],
      'ICU plural' => [
        'You have {count, plural, one {# file} other {# files}}!',
        ['{count, plural, one {# file} other {# files}}'],
      ],
      'double braces' => ['Hi {{name}} and {other}', ['{{name}}', '{other}']],
      'unmatched brace' => ['Open { brace and {name}', []],
      'printf' => ['%s left, %1$d done, %.2f %%', ['%s', '%1$d', '%.2f']],
      'markup and entity' => [
        '<strong>Bold</strong> &amp; &#160; &#x202F;',
        ['<strong>', '</strong>', '&amp;', '&#160;', '&#x202F;'],
      ],
      'URL' => ['See https://example.com/a:b?c=1 now', ['https://example.com/a:b?c=1']],
      'named placeholders' => ['Hello @name, you owe :amount.', ['@name', ':amount']],
      'nested translation' => ['Read $t(terms.title) first', ['$t(terms.title)']],
    ];
  }

}
