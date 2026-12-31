<?php

declare(strict_types=1);

namespace UxWritingSkill;

require_once __DIR__ . '/Masker.php';
require_once __DIR__ . '/Phrases.php';
require_once __DIR__ . '/Rule.php';

/**
 * Checks and fixes the typography of one string.
 */
final class Checker {

  private const NBSP = "\u{00A0}";

  private const NNBSP = "\u{202F}";

  private const SENTENCE_END = '[.!?…](?:["”’)»\]]|\x{E000}\d+\x{E001})*(?!\S)';

  /**
   * The rules for each language, in the order their fixes apply.
   *
   * @var array<string, list<\UxWritingSkill\Rule>>
   */
  private array $rules;

  /**
   * Builds the rule sets.
   */
  public function __construct(
    private readonly Masker $masker = new Masker(),
    private readonly Phrases $phrases = new Phrases(),
  ) {
    $common = [
      new Rule('spacing', 'Doubled space.', '/(?<=\S) {2,}(?=\S)/u', static fn (string $text): string => preg_replace('/(?<=\S) {2,}(?=\S)/u', ' ', $text)),
      new Rule('edge-space', 'Leading or trailing space. Check whether the code joins this string to another.', '/^\s|\s$/u'),
      new Rule('ellipsis', 'Three dots. Use the ellipsis character "…".', '/(?<!\.)\.{3}(?!\.)/u', static fn (string $text): string => preg_replace('/(?<!\.)\.{3}(?!\.)/u', '…', $text)),
    ];
    $apostrophe = new Rule('apostrophe', 'Straight apostrophe. Use "’".', "/(?<=\\p{L})'(?=\\p{L})/u", static fn (string $text): string => preg_replace("/(?<=\\p{L})'(?=\\p{L})/u", '’', $text));
    $tail = [
      new Rule('em-dash', 'Dash used as a pause. Use a full stop, a comma, or parentheses.', '/—| – | - /u'),
      new Rule('shouting', 'All-caps word or repeated punctuation. Let the words carry the tone.', '/(?<![\p{L}\p{N}])\p{Lu}{5,}(?![\p{L}\p{N}])|!{2,}|\?{2,}/u'),
    ];
    $this->rules = [
      '' => [...$common, ...$tail],
      'en' => [
        ...$common,
        $apostrophe,
        new Rule('quotes', 'Straight quotes. Use “ and ”.', '/"[^"]*"/u', static fn (string $text): string => preg_replace('/"([^"]*)"/u', '“$1”', $text)),
        new Rule('space-before', 'Space before punctuation. English sets ; : ! ? against the word.', '/(?<=\S)[ \x{00A0}\x{202F}]+[;:!?]/u', static fn (string $text): string => preg_replace('/(?<=\S)[ \x{00A0}\x{202F}]+([;:!?])/u', '$1', $text)),
        new Rule('semicolon', 'Semicolon. Write two sentences instead.', '/;/u'),
        new Rule('sentence-length', 'Sentence over 25 words. Split it, and keep an instruction within 20 words.', $this->longerThan(25)),
        ...$tail,
      ],
      'fr' => [
        ...$common,
        $apostrophe,
        new Rule('guillemets', 'Use « » with a no-break space inside.', '/["“”]|«(?![\x{00A0}\x{202F}])|(?<![\x{00A0}\x{202F}])»/u', $this->fixGuillemets(...)),
        new Rule('space-before', 'French needs a no-break space before ; : ! and ?.', '/ [;:!?]|(?<=[\p{L}\p{N})\]»\x{E001}])[;!?]|(?<=[\p{L})\]»\x{E001}]):|(?<=\p{N}):(?!\p{N})/u', $this->fixFrenchSpaces(...)),
        new Rule('sentence-length', 'Sentence over 30 words, the house limit. Split it, and aim for 20 words.', $this->longerThan(30)),
        ...$tail,
      ],
    ];
  }

  /**
   * Lists the faults found in a string.
   *
   * @return list<array{rule: string, message: string, fixable: bool}>
   *   The faults, in rule order.
   */
  public function check(string $text, string $language): array {
    [$masked] = $this->masker->mask($text);
    $findings = [];
    foreach ($this->rules[$language] as $rule) {
      if ($rule->matches($masked)) {
        $findings[] = ['rule' => $rule->name, 'message' => $rule->message, 'fixable' => $rule->fixes($masked)];
      }
    }
    foreach ($this->phrases->find($masked, $language) as $message) {
      $findings[] = ['rule' => 'phrase', 'message' => $message, 'fixable' => FALSE];
    }
    return $findings;
  }

  /**
   * Applies every safe typography fix to a string.
   */
  public function fix(string $text, string $language): string {
    [$masked, $tokens] = $this->masker->mask($text);
    foreach ($this->rules[$language] as $rule) {
      if ($rule->fix !== NULL) {
        $masked = ($rule->fix)($masked);
      }
    }
    return $this->masker->unmask($masked, $tokens);
  }

  /**
   * Returns the masked form of a string, for checks across strings.
   */
  public function mask(string $text): string {
    return $this->masker->mask($text)[0];
  }

  /**
   * Builds the pattern that finds a sentence longer than a number of words.
   *
   * A masked placeholder counts as one word. Punctuation that stands alone,
   * such as a French colon, does not count.
   */
  private function longerThan(int $words): string {
    $open = '(?!\S*' . self::SENTENCE_END . ')';
    $word = $open . '(?=\S*[\p{L}\p{N}])\S++';
    $punctuation = '(?:\s++' . $open . '[^\s\p{L}\p{N}]++(?!\S))*+';
    return '/(?<!\S)(?:' . $word . $punctuation . '\s++){' . $words . '}\S*[\p{L}\p{N}]/u';
  }

  /**
   * Turns straight or English quotes into guillemets with no-break spaces.
   */
  private function fixGuillemets(string $text): string {
    $text = preg_replace('/"\s*([^"]*?)\s*"|“\s*([^”]*?)\s*”/u', '«' . self::NBSP . '$1$2' . self::NBSP . '»', $text);
    $text = preg_replace('/« *(?![\x{00A0}\x{202F}])/u', '«' . self::NBSP, $text);
    return preg_replace('/(?<![\x{00A0}\x{202F}]) *»/u', self::NBSP . '»', $text);
  }

  /**
   * Puts the French no-break space before high punctuation.
   */
  private function fixFrenchSpaces(string $text): string {
    $text = preg_replace('/ ([;!?])/u', self::NNBSP . '$1', $text);
    $text = preg_replace('/ :/u', self::NBSP . ':', $text);
    $text = preg_replace('/(?<=[\p{L}\p{N})\]»\x{E001}])([;!?])/u', self::NNBSP . '$1', $text);
    return preg_replace('/(?<=[\p{L})\]»\x{E001}]):|(?<=\p{N}):(?!\p{N})/u', self::NBSP . ':', $text);
  }

}
