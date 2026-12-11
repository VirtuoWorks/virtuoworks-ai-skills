<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use UxWritingSkill\CheckCommand;

require_once __DIR__ . '/../../skills/ux-writing/scripts/CheckCommand.php';

/**
 * Checks the command options, file discovery, fixes, and reports.
 */
final class CheckCommandTest extends TestCase {

  /**
   * The temporary folder for the current test.
   */
  private string $dir;

  /**
   * Creates the temporary folder.
   */
  protected function setUp(): void {
    $this->dir = sys_get_temp_dir() . '/ux-writing-' . bin2hex(random_bytes(8));
    mkdir($this->dir);
  }

  /**
   * Removes the temporary folder.
   */
  protected function tearDown(): void {
    $entries = new RecursiveIteratorIterator(
      new RecursiveDirectoryIterator($this->dir, FilesystemIterator::SKIP_DOTS),
      RecursiveIteratorIterator::CHILD_FIRST,
    );
    foreach ($entries as $entry) {
      $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
    }
    rmdir($this->dir);
  }

  /**
   * Checks the help text.
   */
  public function testHelp(): void {
    [$status, $output, $error] = $this->runCommand(['--help']);

    self::assertSame(0, $status);
    self::assertStringStartsWith('Usage: php copy-check.php', $output);
    self::assertSame('', $error);
  }

  /**
   * Checks the usage errors.
   */
  public function testUsageErrors(): void {
    file_put_contents($this->dir . '/notes.md', 'Text');
    $cases = [
      [[], 'Usage: php copy-check.php'],
      [['--verbose', $this->dir], "Unknown option '--verbose'."],
      [['--lang=de', $this->dir], 'Option --lang accepts en or fr.'],
      [['--format=xml', $this->dir], 'Option --format accepts text or json.'],
      [[$this->dir . '/missing.json'], "Cannot find '{$this->dir}/missing.json'."],
      [[$this->dir . '/notes.md'], 'Use .json, .po, .pot, or .txt files.'],
    ];
    foreach ($cases as [$args, $message]) {
      [$status, $output, $error] = $this->runCommand($args);
      self::assertSame(2, $status);
      self::assertSame('', $output);
      self::assertStringContainsString($message, $error);
    }
  }

  /**
   * Checks folder discovery, language detection, and the text report.
   */
  public function testFolderReport(): void {
    $this->put('locales/fr-FR/app.json', '{"title": "Bienvenue!"}');
    $this->put('locales/en.json', '{"title": "Welcome!"}');
    $this->put('locales/misc.txt', "Hello...\n");
    $this->put('locales/.cache/fr.json', '{"x": "Non!"}');
    $this->put('locales/node_modules/fr.json', '{"x": "Non!"}');
    $this->put('locales/readme.md', 'Ignored...');

    [$status, $output] = $this->runCommand([$this->dir . '/locales']);

    self::assertSame(1, $status);
    self::assertSame(
      "{$this->dir}/locales/fr-FR/app.json:1 [space-before] title: French needs a no-break space before ; : ! and ?. (fixable)\n"
      . "    Bienvenue!\n"
      . "{$this->dir}/locales/misc.txt [language]: Cannot tell the language. Pass --lang=en or --lang=fr to run the language rules.\n"
      . "{$this->dir}/locales/misc.txt:1 [ellipsis]: Three dots. Use the ellipsis character \"…\". (fixable)\n"
      . "    Hello...\n"
      . "3 findings in 3 files, 2 fixable with --fix.\n",
      $output,
    );
  }

  /**
   * Checks the clean report and the singular wording.
   */
  public function testCleanReport(): void {
    $this->put('en.json', '{"title": "Welcome"}');

    [$status, $output] = $this->runCommand([$this->dir . '/en.json']);

    self::assertSame(0, $status);
    self::assertSame("No findings in 1 file.\n", $output);
  }

  /**
   * Checks that a POT file is read for its source strings.
   */
  public function testTemplateCatalogue(): void {
    $this->put('messages.pot', "msgid \"Wait...\"\nmsgstr \"\"\n");

    [$status, $output] = $this->runCommand(['--lang=en', $this->dir . '/messages.pot']);

    self::assertSame(1, $status);
    self::assertStringContainsString('messages.pot:1 [ellipsis] Wait...: Three dots.', $output);
  }

  /**
   * Checks the language option, the register, and the JSON report.
   */
  public function testJsonReportWithRegister(): void {
    $this->put('strings.txt', "Tu peux partir.\nVous restez.");

    [$status, $output] = $this->runCommand(['--lang=fr', '--register=tu', '--format=json', $this->dir . '/strings.txt']);

    self::assertSame(1, $status);
    self::assertSame([
      'files' => 1,
      'fixed' => 0,
      'findings' => [[
        'file' => $this->dir . '/strings.txt',
        'line' => 2,
        'key' => '',
        'rule' => 'register',
        'message' => 'Breaks the catalogue register, which is "tu".',
        'fixable' => FALSE,
        'text' => 'Vous restez.',
      ],
      ],
    ], json_decode($output, TRUE, 512, JSON_THROW_ON_ERROR));
  }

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

  /**
   * Writes a file below the temporary folder.
   */
  private function put(string $path, string $contents): void {
    $file = $this->dir . '/' . $path;
    if (!is_dir(dirname($file))) {
      mkdir(dirname($file), 0777, TRUE);
    }
    file_put_contents($file, $contents);
  }

  /**
   * Runs the command in process and captures its streams.
   *
   * @return array{0: int, 1: string, 2: string}
   *   The exit status, the standard output, and the standard error.
   */
  private function runCommand(array $args, ?CheckCommand $command = NULL): array {
    $stdout = fopen('php://memory', 'w+');
    $stderr = fopen('php://memory', 'w+');
    $status = ($command ?? new CheckCommand())->run(['copy-check.php', ...$args], $stdout, $stderr);
    rewind($stdout);
    rewind($stderr);
    return [$status, stream_get_contents($stdout), stream_get_contents($stderr)];
  }

}
