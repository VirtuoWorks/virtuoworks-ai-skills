<?php

declare(strict_types=1);

require_once __DIR__ . '/CommandTestCase.php';

/**
 * Checks the command options, file discovery, and reports.
 */
final class CheckCommandTest extends CommandTestCase {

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

}
