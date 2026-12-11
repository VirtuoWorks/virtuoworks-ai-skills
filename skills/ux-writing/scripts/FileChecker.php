<?php

declare(strict_types=1);

namespace UxWritingSkill;

require_once __DIR__ . '/Checker.php';
require_once __DIR__ . '/JsonCatalog.php';
require_once __DIR__ . '/PoCatalog.php';
require_once __DIR__ . '/Register.php';
require_once __DIR__ . '/TextCatalog.php';

/**
 * Checks one string file, fixing it first when asked.
 */
final class FileChecker {

  /**
   * Reads a file and returns its contents, or FALSE on failure.
   */
  private readonly \Closure $read;

  /**
   * Writes contents to a file and returns FALSE on failure.
   */
  private readonly \Closure $write;

  /**
   * Creates the file checker.
   *
   * @param \Closure|null $read
   *   Reads a file and returns its contents, or FALSE on failure.
   * @param \Closure|null $write
   *   Writes contents to a file and returns FALSE on failure.
   * @param \UxWritingSkill\Checker $checker
   *   The string checker.
   * @param \UxWritingSkill\Register $register
   *   The French register check.
   */
  public function __construct(
    ?\Closure $read = NULL,
    ?\Closure $write = NULL,
    private readonly Checker $checker = new Checker(),
    private readonly Register $register = new Register(),
  ) {
    $this->read = $read ?? static fn (string $path): string|false => @file_get_contents($path);
    $this->write = $write ?? static fn (string $path, string $contents): int|false => @file_put_contents($path, $contents);
  }

  /**
   * Checks a file and returns its findings and the number of strings fixed.
   *
   * @param string $file
   *   The file path.
   * @param array{lang: string, register: string, format: string, fix: bool} $options
   *   The command options.
   *
   * @return array{0: list<array<string, mixed>>, 1: int}
   *   The findings and the number of strings fixed.
   */
  public function check(string $file, array $options): array {
    $contents = ($this->read)($file);
    if ($contents === FALSE) {
      return [[$this->finding($file, NULL, 'unreadable', 'Cannot read the file.')], 0];
    }
    try {
      $catalog = $this->open($file, $contents);
    }
    catch (\InvalidArgumentException $exception) {
      return [[$this->finding($file, NULL, 'unreadable', $exception->getMessage())], 0];
    }

    $findings = [];
    $language = $this->language($file, $catalog, $options['lang'], $findings);
    $fixed = 0;
    if ($options['fix']) {
      [$catalog, $fixed] = $this->applyFixes($file, $catalog, $language, $findings);
    }
    array_push($findings, ...$this->entryFindings($file, $catalog, $language, $options['register']));
    return [$findings, $fixed];
  }

  /**
   * Picks the language from the option, the file header, or the path.
   *
   * @param string $file
   *   The file path.
   * @param \UxWritingSkill\CatalogInterface $catalog
   *   The opened file.
   * @param string $option
   *   The --lang option, or an empty string.
   * @param list<array<string, mixed>> $findings
   *   The findings, extended in place when the language is unknown.
   */
  private function language(string $file, CatalogInterface $catalog, string $option, array &$findings): string {
    $language = $option ?: ($catalog->language() ?: $this->pathLanguage($file));
    if (in_array($language, ['en', 'fr'], TRUE)) {
      return $language;
    }
    $findings[] = $this->finding($file, NULL, 'language', 'Cannot tell the language. Pass --lang=en or --lang=fr to run the language rules.');
    return '';
  }

  /**
   * Applies the safe fixes, writes the file, and reopens it.
   *
   * @param string $file
   *   The file path.
   * @param \UxWritingSkill\CatalogInterface $catalog
   *   The opened file.
   * @param string $language
   *   The language code, or an empty string.
   * @param list<array<string, mixed>> $findings
   *   The findings, extended in place.
   *
   * @return array{0: \UxWritingSkill\CatalogInterface, 1: int}
   *   The file as it now stands and the number of strings fixed.
   */
  private function applyFixes(string $file, CatalogInterface $catalog, string $language, array &$findings): array {
    [$contents, $fixed, $skipped] = $catalog->fix(fn (string $text): string => $this->checker->fix($text, $language));
    foreach ($skipped as $entry) {
      $findings[] = $this->finding($file, $entry, 'fix-skipped', 'Cannot locate this value as written in the file. Fix it by hand.');
    }
    if ($fixed === 0) {
      return [$catalog, 0];
    }
    if (($this->write)($file, $contents) === FALSE) {
      $findings[] = $this->finding($file, NULL, 'unwritable', 'Cannot write the fixes to the file.');
      return [$catalog, 0];
    }
    return [$this->open($file, $contents), $fixed];
  }

  /**
   * Checks every string of the file and the French register.
   *
   * @return list<array<string, mixed>>
   *   The findings.
   */
  private function entryFindings(string $file, CatalogInterface $catalog, string $language, string $register): array {
    $findings = [];
    $entries = $catalog->entries();
    foreach ($entries as $entry) {
      foreach ($this->checker->check($entry->text, $language) as $result) {
        $findings[] = $this->finding($file, $entry, $result['rule'], $result['message'], $result['fixable']);
      }
    }
    if ($language !== 'fr') {
      return $findings;
    }
    $texts = array_map(fn (Entry $entry): string => $this->checker->mask($entry->text), $entries);
    foreach ($this->register->check($texts, $register) as $index => $message) {
      $findings[] = $this->finding($file, $entries[$index], 'register', $message);
    }
    return $findings;
  }

  /**
   * Opens a catalogue by file extension.
   *
   * @throws \InvalidArgumentException
   *   When the file cannot be parsed.
   */
  private function open(string $file, string $contents): CatalogInterface {
    return match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
      'json' => new JsonCatalog($contents),
      'po' => new PoCatalog($contents, FALSE),
      'pot' => new PoCatalog($contents, TRUE),
      default => new TextCatalog($contents),
    };
  }

  /**
   * Reads the language from the file name or the nearest folder name.
   */
  private function pathLanguage(string $file): string {
    $parts = explode('/', str_replace('\\', '/', $file));
    $parts[] = pathinfo($file, PATHINFO_FILENAME);
    foreach (array_reverse($parts) as $part) {
      if (preg_match('/^(en|fr)(?:[-_][a-z]{2,4})?$/i', $part, $match) === 1) {
        return strtolower($match[1]);
      }
    }
    return '';
  }

  /**
   * Builds one finding.
   *
   * @return array<string, mixed>
   *   The finding.
   */
  private function finding(string $file, ?Entry $entry, string $rule, string $message, bool $fixable = FALSE): array {
    return [
      'file' => $file,
      'line' => $entry?->line ?? 0,
      'key' => $entry?->key ?? '',
      'rule' => $rule,
      'message' => $message,
      'fixable' => $fixable,
      'text' => $entry?->text ?? '',
    ];
  }

}
