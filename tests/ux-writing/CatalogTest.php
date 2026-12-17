<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use UxWritingSkill\Entry;
use UxWritingSkill\JsonCatalog;
use UxWritingSkill\PoCatalog;
use UxWritingSkill\TextCatalog;

require_once __DIR__ . '/../../skills/ux-writing/scripts/JsonCatalog.php';
require_once __DIR__ . '/../../skills/ux-writing/scripts/PoCatalog.php';
require_once __DIR__ . '/../../skills/ux-writing/scripts/TextCatalog.php';

/**
 * Checks how each file format exposes and rewrites its strings.
 */
final class CatalogTest extends TestCase {

  /**
   * Checks JSON keys, lines, and the strings that are left out.
   */
  public function testJsonEntries(): void {
    $catalog = new JsonCatalog("{\n  \"a\": {\"b\": \"One\", \"n\": 2, \"e\": \"\"},\n  \"list\": [\"Two\", \"caf\\u00e9\"]\n}\n");

    self::assertSame('', $catalog->language());
    self::assertSame(
      [['a.b', 'One', 2], ['list.0', 'Two', 3], ['list.1', 'café', 0]],
      $this->describe($catalog->entries()),
    );
  }

  /**
   * Checks that a root list and numeric keys give string keys.
   */
  public function testJsonNumericKeys(): void {
    $list = new JsonCatalog("[\n  \"One\",\n  \"Two\"\n]\n");
    self::assertSame([['0', 'One', 2], ['1', 'Two', 3]], $this->describe($list->entries()));

    $codes = new JsonCatalog("{\n  \"404\": \"Not found\"\n}\n");
    self::assertSame([['404', 'Not found', 2]], $this->describe($codes->entries()));
  }

  /**
   * Checks that a JSON fix keeps the layout and never touches keys.
   */
  public function testJsonFix(): void {
    $catalog = new JsonCatalog("{\n  \"x...\": \"x...\",\n  \"y\": \"x...\",\n  \"z\": \"caf\\u00e9...\",\n  \"ok\": \"Fine\"\n}\n");
    [$contents, $changed, $skipped] = $catalog->fix(static fn (string $text): string => str_replace('...', '…', $text));

    self::assertSame("{\n  \"x...\": \"x…\",\n  \"y\": \"x…\",\n  \"z\": \"caf\\u00e9...\",\n  \"ok\": \"Fine\"\n}\n", $contents);
    self::assertSame(1, $changed);
    self::assertSame([['z', 'café...', 0]], $this->describe($skipped));
  }

  /**
   * Checks the JSON parse errors.
   */
  public function testJsonErrors(): void {
    foreach (['{"a":' => 'Invalid JSON: Syntax error', '"text"' => 'The JSON root must be an object or an array.'] as $json => $message) {
      try {
        new JsonCatalog($json);
        self::fail('Expected an exception.');
      }
      catch (InvalidArgumentException $exception) {
        self::assertStringStartsWith($message, $exception->getMessage());
      }
    }
  }

  /**
   * Checks PO translations, plurals, contexts, and continuation lines.
   */
  public function testPoEntriesAndFix(): void {
    $catalogue = <<<'PO'
# Translator comment
msgid ""
msgstr ""
"Language: fr_FR\n"

msgctxt "menu"
msgid "Open"
msgstr "Ouvrir..."

msgid "Untranslated"
msgstr ""

msgid "One file"
msgid_plural "%d files"
msgstr[0] "Un fichier..."
msgstr[1] "%d fichiers"
"..."

#~ msgid "Old"
#~ msgstr "Ancien..."
PO;
    $catalog = new PoCatalog($catalogue, FALSE);

    self::assertSame('fr', $catalog->language());
    self::assertSame(
      [['Open', 'Ouvrir...', 8], ['One file[0]', 'Un fichier...', 15], ['One file[1]', '%d fichiers...', 16]],
      $this->describe($catalog->entries()),
    );
    [$contents, $changed, $skipped] = $catalog->fix(static fn (string $text): string => str_replace('...', '"…"', $text));
    $expected = str_replace(
      ['Ouvrir...', 'fichier...', "\n\"...\""],
      ['Ouvrir\"…\"', 'fichier\"…\"', "\n\"\\\"…\\\"\""],
      $catalogue,
    );
    self::assertSame($expected, $contents);
    self::assertSame(3, $changed);
    self::assertSame([], $skipped);
  }

  /**
   * Checks that a POT file exposes its source strings.
   */
  public function testPotEntries(): void {
    $catalog = new PoCatalog("msgid \"Save\"\nmsgstr \"\"\n\nmsgid \"File\"\nmsgid_plural \"Files\"\nmsgstr[0] \"\"\n", TRUE);

    self::assertSame('', $catalog->language());
    self::assertSame(
      [['Save', 'Save', 1], ['File', 'File', 4], ['File', 'Files', 5]],
      $this->describe($catalog->entries()),
    );
  }

  /**
   * Checks text lines, blank lines, and Windows line endings.
   */
  public function testTextEntriesAndFix(): void {
    $catalog = new TextCatalog("Wait...\r\n\r\nDone\nMore...");

    self::assertSame('', $catalog->language());
    self::assertSame([['', 'Wait...', 1], ['', 'Done', 3], ['', 'More...', 4]], $this->describe($catalog->entries()));
    [$contents, $changed] = $catalog->fix(static fn (string $text): string => str_replace('...', '…', $text));
    self::assertSame("Wait…\r\n\r\nDone\nMore…", $contents);
    self::assertSame(2, $changed);
  }

  /**
   * Turns entries into comparable arrays.
   *
   * @param list<\UxWritingSkill\Entry> $entries
   *   The entries.
   */
  private function describe(array $entries): array {
    return array_map(static fn (Entry $entry): array => [$entry->key, $entry->text, $entry->line], $entries);
  }

}
