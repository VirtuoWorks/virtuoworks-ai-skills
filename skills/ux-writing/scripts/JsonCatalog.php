<?php

declare(strict_types=1);

namespace UxWritingSkill;

require_once __DIR__ . '/CatalogInterface.php';

/**
 * Reads string values from a JSON locale file, with nested keys.
 */
final class JsonCatalog implements CatalogInterface {

  private const FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

  /**
   * The string leaves of the document, keyed by their dotted path.
   *
   * PHP stores a numeric path such as "0" or "404" as an integer key.
   *
   * @var array<int|string, string>
   */
  private array $strings = [];

  /**
   * Parses the JSON document.
   *
   * @throws \InvalidArgumentException
   *   When the document is not valid JSON or has a scalar root.
   */
  public function __construct(private readonly string $contents) {
    try {
      $data = json_decode($contents, TRUE, 512, JSON_THROW_ON_ERROR);
    }
    catch (\JsonException $exception) {
      throw new \InvalidArgumentException('Invalid JSON: ' . $exception->getMessage() . '.');
    }
    if (!is_array($data)) {
      throw new \InvalidArgumentException('The JSON root must be an object or an array.');
    }
    $this->collect($data, '');
  }

  /**
   * {@inheritdoc}
   */
  public function entries(): array {
    $entries = [];
    foreach ($this->strings as $key => $text) {
      preg_match($this->pattern($text), $this->contents, $match, PREG_OFFSET_CAPTURE);
      $line = isset($match[0]) ? substr_count($this->contents, "\n", 0, $match[0][1]) + 1 : 0;
      $entries[] = new Entry((string) $key, $text, $line);
    }
    return $entries;
  }

  /**
   * {@inheritdoc}
   */
  public function language(): string {
    return '';
  }

  /**
   * {@inheritdoc}
   */
  public function fix(\Closure $fix): array {
    $contents = $this->contents;
    $changed = 0;
    $skipped = [];
    foreach ($this->entries() as $entry) {
      $fixed = $fix($entry->text);
      if ($fixed === $entry->text) {
        continue;
      }
      if ($entry->line === 0) {
        $skipped[] = $entry;
        continue;
      }
      $literal = json_encode($fixed, self::FLAGS);
      $contents = preg_replace_callback($this->pattern($entry->text), static fn (array $match): string => $literal, $contents, -1, $count);
      $changed += $count === 0 ? 0 : 1;
    }
    return [$contents, $changed, $skipped];
  }

  /**
   * Records every string leaf under its dotted key.
   */
  private function collect(array $data, string $prefix): void {
    foreach ($data as $key => $value) {
      $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;
      if (is_array($value)) {
        $this->collect($value, $path);
      }
      elseif (is_string($value) && $value !== '') {
        $this->strings[$path] = $value;
      }
    }
  }

  /**
   * Matches a string written as a value, never as a key.
   */
  private function pattern(string $text): string {
    return '/(?<=[:\[,])\s*\K' . preg_quote(json_encode($text, self::FLAGS), '/') . '(?=\s*[,}\]])/u';
  }

}
