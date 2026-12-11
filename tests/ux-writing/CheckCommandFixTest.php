<?php

declare(strict_types=1);

use UxWritingSkill\CheckCommand;

require_once __DIR__ . '/CommandTestCase.php';

/**
 * Checks the fix option and the file failures.
 */
final class CheckCommandFixTest extends CommandTestCase {

  /**
   * Checks that a fix rewrites the file and reports what is left.
   */
  public function testFix(): void {
    $this->put('fr.po', "msgid \"\"\nmsgstr \"\"\n\"Language: fr\\n\"\n\nmsgid \"Save\"\nmsgstr \"Sauver!\"\n");
    $this->put('fr.json', "{\"a\": \"Fini...\", \"b\": \"caf\\u00e9...\"}");

    [$status, $output] = $this->runCommand(['--fix', $this->dir]);

    self::assertSame(1, $status);
    self::assertStringStartsWith("Fixed 2 strings.\n", $output);
    self::assertStringContainsString('[fix-skipped] b: Cannot locate this value', $output);
    self::assertStringContainsString('[phrase] Save: Calque of "save".', $output);
    self::assertSame("{\"a\": \"Fini…\", \"b\": \"caf\\u00e9...\"}", file_get_contents($this->dir . '/fr.json'));
    self::assertStringContainsString("msgstr \"Sauver\u{202F}!\"", file_get_contents($this->dir . '/fr.po'));

    [, $again] = $this->runCommand(['--fix', $this->dir . '/fr.po']);
    self::assertStringStartsWith("Fixed 0 strings.\n", $again);
  }

  /**
   * Checks the singular fix summary.
   */
  public function testFixOneString(): void {
    $this->put('en.txt', 'Wait...');

    [$status, $output] = $this->runCommand(['--fix', $this->dir . '/en.txt']);

    self::assertSame(0, $status);
    self::assertSame("Fixed 1 string.\nNo findings in 1 file.\n", $output);
  }

  /**
   * Checks the read, parse, and write failures.
   */
  public function testFileFailures(): void {
    $this->put('en.json', '{"a": "Wait..."}');
    $this->put('fr.json', '{"a":');

    $command = new CheckCommand(
      static fn (string $path): string|false => str_ends_with($path, 'en.json') ? FALSE : file_get_contents($path),
    );
    [$status, $output] = $this->runCommand([$this->dir], $command);
    self::assertSame(1, $status);
    self::assertStringContainsString("en.json [unreadable]: Cannot read the file.\n", $output);
    self::assertStringContainsString("fr.json [unreadable]: Invalid JSON: Syntax error", $output);

    $command = new CheckCommand(NULL, static fn (): false => FALSE);
    [$status, $output] = $this->runCommand(['--fix', $this->dir . '/en.json'], $command);
    self::assertSame(1, $status);
    self::assertStringStartsWith("Fixed 0 strings.\n{$this->dir}/en.json [unwritable]: Cannot write the fixes to the file.\n", $output);
    self::assertSame('{"a": "Wait..."}', file_get_contents($this->dir . '/en.json'));
  }

}
