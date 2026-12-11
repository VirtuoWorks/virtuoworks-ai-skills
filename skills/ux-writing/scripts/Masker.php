<?php

declare(strict_types=1);

namespace UxWritingSkill;

/**
 * Hides placeholders, markup, and URLs from the typography rules.
 */
final class Masker {

  private const OPEN = "\u{E000}";

  private const CLOSE = "\u{E001}";

  private const PATTERN = '/https?:\/\/[^\s<>"]+|<[^<>]+>|&(?:[a-zA-Z]+|#\d+|#x[0-9a-fA-F]+);'
    . '|%(?:\d+\$)?[-+ 0#]*\d*(?:\.\d+)?[bcdeEfFgGosuxX]|\$t\([^)]*\)|(?<![\p{L}\p{N}])[@:][a-zA-Z_]\w*/u';

  /**
   * Replaces protected spans with numbered tokens.
   *
   * @return array{0: string, 1: list<string>}
   *   The masked text and the protected spans in token order.
   */
  public function mask(string $text): array {
    $tokens = [];
    $masked = $this->maskBraces($text, $tokens);
    $masked = preg_replace_callback(self::PATTERN, static function (array $match) use (&$tokens): string {
      $tokens[] = $match[0];
      return self::OPEN . (count($tokens) - 1) . self::CLOSE;
    }, $masked);
    return [$masked, $tokens];
  }

  /**
   * Restores the protected spans hidden by mask().
   *
   * @param string $masked
   *   The masked text.
   * @param list<string> $tokens
   *   The protected spans returned by mask().
   */
  public function unmask(string $masked, array $tokens): string {
    return preg_replace_callback(
      '/' . self::OPEN . '(\d+)' . self::CLOSE . '/u',
      static fn (array $match): string => $tokens[(int) $match[1]],
      $masked,
    );
  }

  /**
   * Masks balanced brace groups, which covers ICU and template placeholders.
   *
   * @param string $text
   *   The text to mask.
   * @param list<string> $tokens
   *   The protected spans, extended in place.
   */
  private function maskBraces(string $text, array &$tokens): string {
    $result = '';
    $length = strlen($text);
    $position = 0;
    while ($position < $length) {
      $start = strpos($text, '{', $position);
      $end = $start === FALSE ? FALSE : $this->closingBrace($text, $start);
      if ($end === FALSE) {
        return $result . substr($text, $position);
      }
      $tokens[] = substr($text, $start, $end - $start + 1);
      $result .= substr($text, $position, $start - $position) . self::OPEN . (count($tokens) - 1) . self::CLOSE;
      $position = $end + 1;
    }
    return $result;
  }

  /**
   * Finds the brace that closes the group opened at a position.
   */
  private function closingBrace(string $text, int $start): int|false {
    $depth = 0;
    $length = strlen($text);
    for ($index = $start; $index < $length; $index++) {
      $depth += match ($text[$index]) {
        '{' => 1,
        '}' => -1,
        default => 0,
      };
      if ($depth === 0) {
        return $index;
      }
    }
    return FALSE;
  }

}
