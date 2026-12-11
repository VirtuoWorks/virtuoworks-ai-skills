<?php

declare(strict_types=1);

namespace UxWritingSkill;

require_once __DIR__ . '/CatalogInterface.php';

/**
 * Reads translations from a gettext PO file, or source strings from a POT.
 */
final class PoCatalog implements CatalogInterface {

  /**
   * The file lines, with their line endings.
   *
   * @var list<string>
   */
  private array $lines;

  /**
   * The checked fields: key, text, and the indexes of their lines.
   *
   * @var list<array{key: string, text: string, lines: list<int>}>
   */
  private array $fields = [];

  /**
   * The language declared in the header, or an empty string.
   */
  private string $language = '';

  /**
   * Parses the catalogue.
   *
   * @param string $contents
   *   The file contents.
   * @param bool $template
   *   TRUE for a POT file, whose source strings are checked.
   */
  public function __construct(string $contents, bool $template) {
    $this->lines = preg_split('/(?<=\n)/', $contents, -1, PREG_SPLIT_NO_EMPTY);
    foreach ($this->parse() as $entry) {
      $this->add($entry, $template);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function entries(): array {
    return array_map(
      static fn (array $field): Entry => new Entry($field['key'], $field['text'], $field['lines'][0] + 1),
      $this->fields,
    );
  }

  /**
   * {@inheritdoc}
   */
  public function language(): string {
    return $this->language;
  }

  /**
   * {@inheritdoc}
   */
  public function fix(\Closure $fix): array {
    $lines = $this->lines;
    $changed = 0;
    foreach ($this->fields as $field) {
      $before = $lines;
      foreach ($field['lines'] as $index) {
        $lines[$index] = preg_replace_callback(
          '/"(.*)"/',
          static fn (array $match): string => '"' . addcslashes($fix(stripcslashes($match[1])), "\"\\\n\t\r") . '"',
          $lines[$index],
        );
      }
      $changed += $lines === $before ? 0 : 1;
    }
    return [implode('', $lines), $changed, []];
  }

  /**
   * Groups the keyword and continuation lines into entries.
   *
   * @return list<array<string, array{value: string, lines: list<int>}>>
   *   The entries, each keyed by field name.
   */
  private function parse(): array {
    $entries = [];
    $current = [];
    $field = NULL;
    foreach ($this->lines as $index => $line) {
      if (preg_match('/^(msgctxt|msgid|msgid_plural|msgstr(?:\[\d+\])?)\s+"(.*)"\s*$/', $line, $match) === 1) {
        if ($match[1] === 'msgctxt' || ($match[1] === 'msgid' && isset($current['msgid']))) {
          $entries[] = $current;
          $current = [];
        }
        $field = $match[1];
        $current[$field] = ['value' => stripcslashes($match[2]), 'lines' => [$index]];
        continue;
      }
      if ($field !== NULL && preg_match('/^"(.*)"\s*$/', $line, $match) === 1) {
        $current[$field]['value'] .= stripcslashes($match[1]);
        $current[$field]['lines'][] = $index;
        continue;
      }
      $field = NULL;
    }
    $entries[] = $current;
    return array_filter($entries, static fn (array $entry): bool => isset($entry['msgid']));
  }

  /**
   * Records the checked fields of one entry, or reads the header.
   */
  private function add(array $entry, bool $template): void {
    $messageId = $entry['msgid']['value'];
    if ($messageId === '' && !isset($entry['msgctxt'])) {
      preg_match('/^Language:\s*([a-zA-Z]{2})/m', $entry['msgstr']['value'] ?? '', $match);
      $this->language = strtolower($match[1] ?? '');
      return;
    }
    foreach ($entry as $name => $field) {
      $checked = $template ? str_starts_with($name, 'msgid') : str_starts_with($name, 'msgstr');
      if ($checked && $field['value'] !== '') {
        $suffix = preg_match('/\[\d+\]$/', $name, $index) === 1 ? $index[0] : '';
        $this->fields[] = ['key' => $messageId . $suffix, 'text' => $field['value'], 'lines' => $field['lines']];
      }
    }
  }

}
