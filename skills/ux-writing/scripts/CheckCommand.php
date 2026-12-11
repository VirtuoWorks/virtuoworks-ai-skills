<?php

declare(strict_types=1);

namespace UxWritingSkill;

require_once __DIR__ . '/FileChecker.php';
require_once __DIR__ . '/Report.php';

/**
 * Parses CLI arguments, checks string files, and reports findings.
 */
final class CheckCommand {

  private const USAGE = 'Usage: php copy-check.php [--lang=en|fr] [--register=tu|vous] [--format=text|json] [--fix] <path>...';

  private const HELP = <<<'HELP'
Check the typography and wording of user-facing strings. Requires PHP 8.2+.
Paths are JSON locale files, PO or POT catalogues, text files with one string
per line, or folders searched for those files.

--lang       Language of every file. By default it comes from the PO header
             or from a file or folder name such as fr.json or en-GB/.
--register   French register to enforce. By default the catalogue majority.
--format     text (default) or json.
--fix        Apply the safe typography fixes in place, then report what is
             left. Wording findings are never changed.

Placeholders, ICU blocks, markup, entities, and URLs are not checked.
Exit status: 0 without findings, 1 with findings, 2 on a usage error.
HELP;

  private const EXTENSIONS = ['json', 'po', 'pot', 'txt'];

  private const SKIPPED = ['node_modules', 'vendor'];

  /**
   * Checks and fixes single files.
   */
  private readonly FileChecker $fileChecker;

  /**
   * Creates the command.
   *
   * @param \Closure|null $read
   *   Reads a file and returns its contents, or FALSE on failure.
   * @param \Closure|null $write
   *   Writes contents to a file and returns FALSE on failure.
   */
  public function __construct(?\Closure $read = NULL, ?\Closure $write = NULL) {
    $this->fileChecker = new FileChecker($read, $write);
  }

  /**
   * Runs the command and returns its process exit code.
   *
   * @param list<string> $argv
   *   The command-line arguments, including the script name.
   * @param resource $stdout
   *   The output stream for the report.
   * @param resource $stderr
   *   The output stream for usage errors.
   */
  public function run(array $argv, $stdout, $stderr): int {
    $args = array_slice($argv, 1);
    if ($args === ['--help']) {
      fwrite($stdout, self::USAGE . "\n\n" . self::HELP . "\n");
      return 0;
    }

    try {
      [$options, $paths] = $this->parse($args);
      $files = $this->files($paths);
    }
    catch (\InvalidArgumentException $exception) {
      fwrite($stderr, $exception->getMessage() . "\n");
      return 2;
    }

    $findings = [];
    $fixed = 0;
    foreach ($files as $file) {
      [$fileFindings, $fileFixed] = $this->fileChecker->check($file, $options);
      array_push($findings, ...$fileFindings);
      $fixed += $fileFixed;
    }
    $report = new Report();
    fwrite($stdout, $options['format'] === 'json'
      ? $report->json(count($files), $fixed, $findings)
      : $report->text(count($files), $fixed, $findings, $options['fix']));
    return $findings === [] ? 0 : 1;
  }

  /**
   * Splits the arguments into validated options and paths.
   *
   * @return array{0: array{lang: string, register: string, format: string, fix: bool}, 1: list<string>}
   *   The options and the paths.
   */
  private function parse(array $args): array {
    $options = ['lang' => '', 'register' => '', 'format' => 'text', 'fix' => FALSE];
    $allowed = ['lang' => ['en', 'fr'], 'register' => ['tu', 'vous'], 'format' => ['text', 'json']];
    $paths = [];
    foreach ($args as $arg) {
      if ($arg === '--fix') {
        $options['fix'] = TRUE;
        continue;
      }
      if (preg_match('/^--(lang|register|format)=(.*)$/', $arg, $match) === 1) {
        if (!in_array($match[2], $allowed[$match[1]], TRUE)) {
          throw new \InvalidArgumentException("Option --{$match[1]} accepts " . implode(' or ', $allowed[$match[1]]) . '.');
        }
        $options[$match[1]] = $match[2];
        continue;
      }
      if (str_starts_with($arg, '--')) {
        throw new \InvalidArgumentException("Unknown option '$arg'.\n" . self::USAGE);
      }
      $paths[] = $arg;
    }
    if ($paths === []) {
      throw new \InvalidArgumentException(self::USAGE);
    }
    return [$options, $paths];
  }

  /**
   * Expands the paths into the list of supported files.
   *
   * @return list<string>
   *   The files, sorted within each folder.
   */
  private function files(array $paths): array {
    $files = [];
    foreach ($paths as $path) {
      if (is_dir($path)) {
        array_push($files, ...$this->folderFiles($path));
        continue;
      }
      if (!is_file($path)) {
        throw new \InvalidArgumentException("Cannot find '$path'.");
      }
      if (!in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::EXTENSIONS, TRUE)) {
        throw new \InvalidArgumentException("Cannot check '$path'. Use .json, .po, .pot, or .txt files.");
      }
      $files[] = $path;
    }
    return $files;
  }

  /**
   * Lists the supported files below a folder, except hidden and vendor ones.
   *
   * @return list<string>
   *   The files, sorted.
   */
  private function folderFiles(string $folder): array {
    $iterator = new \RecursiveIteratorIterator(new \RecursiveCallbackFilterIterator(
      new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS),
      static fn (\SplFileInfo $file): bool => $file->isDir()
        ? !str_starts_with($file->getFilename(), '.') && !in_array($file->getFilename(), self::SKIPPED, TRUE)
        : in_array(strtolower($file->getExtension()), self::EXTENSIONS, TRUE),
    ));
    $files = array_map(static fn (\SplFileInfo $file): string => $file->getPathname(), iterator_to_array($iterator, FALSE));
    sort($files);
    return $files;
  }

}
