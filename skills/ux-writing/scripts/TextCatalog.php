<?php

declare(strict_types=1);

namespace UxWritingSkill;

require_once __DIR__ . '/CatalogInterface.php';

/**
 * Reads one string per line from a plain text file.
 */
final class TextCatalog implements CatalogInterface {

  /**
   * The file lines, without their line endings.
   *
   * @var list<string>
   */
  private array $lines;

  /**
   * Splits the file into lines.
   */
  public function __construct(string $contents) {
    $this->lines = explode("\n", $contents);
  }

  /**
   * {@inheritdoc}
   */
  public function entries(): array {
    $entries = [];
    foreach ($this->lines as $index => $line) {
      $text = rtrim($line, "\r");
      if (trim($text) !== '') {
        $entries[] = new Entry('', $text, $index + 1);
      }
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
    $lines = $this->lines;
    $changed = 0;
    foreach ($this->entries() as $entry) {
      $fixed = $fix($entry->text);
      if ($fixed !== $entry->text) {
        $lines[$entry->line - 1] = $fixed . (str_ends_with($lines[$entry->line - 1], "\r") ? "\r" : '');
        $changed++;
      }
    }
    return [implode("\n", $lines), $changed, []];
  }

}
