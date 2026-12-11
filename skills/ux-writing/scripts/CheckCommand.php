<?php

declare(strict_types=1);

namespace UxWritingSkill;

require_once __DIR__ . '/Checker.php';
require_once __DIR__ . '/JsonCatalog.php';
require_once __DIR__ . '/PoCatalog.php';
require_once __DIR__ . '/Register.php';
require_once __DIR__ . '/TextCatalog.php';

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
   * Reads a file and returns its contents, or FALSE on failure.
   */
  private readonly \Closure $read;

  /**
   * Writes contents to a file and returns FALSE on failure.
   */
  private readonly \Closure $write;

  /**
   * Creates the command.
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
      $fixed += $this->checkFile($file, $options, $findings);
    }
    fwrite($stdout, $options['format'] === 'json' ? $this->json($files, $fixed, $findings) : $this->text($files, $fixed, $findings, $options['fix']));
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
      }
      elseif (preg_match('/^--(lang|register|format)=(.*)$/', $arg, $match) === 1) {
        if (!in_array($match[2], $allowed[$match[1]], TRUE)) {
          throw new \InvalidArgumentException("Option --{$match[1]} accepts " . implode(' or ', $allowed[$match[1]]) . '.');
        }
        $options[$match[1]] = $match[2];
      }
      elseif (str_starts_with($arg, '--')) {
        throw new \InvalidArgumentException("Unknown option '$arg'.\n" . self::USAGE);
      }
      else {
        $paths[] = $arg;
      }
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
      }
      elseif (!is_file($path)) {
        throw new \InvalidArgumentException("Cannot find '$path'.");
      }
      elseif (!in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::EXTENSIONS, TRUE)) {
        throw new \InvalidArgumentException("Cannot check '$path'. Use .json, .po, .pot, or .txt files.");
      }
      else {
        $files[] = $path;
      }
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

  /**
   * Checks one file, fixing it first when asked, and collects its findings.
   *
   * @param string $file
   *   The file path.
   * @param array{lang: string, register: string, format: string, fix: bool} $options
   *   The command options.
   * @param list<array<string, mixed>> $findings
   *   The findings, extended in place.
   *
   * @return int
   *   The number of strings fixed in the file.
   */
  private function checkFile(string $file, array $options, array &$findings): int {
    $contents = ($this->read)($file);
    if ($contents === FALSE) {
      $findings[] = $this->finding($file, NULL, 'unreadable', 'Cannot read the file.', FALSE);
      return 0;
    }
    try {
      $catalog = $this->open($file, $contents);
    }
    catch (\InvalidArgumentException $exception) {
      $findings[] = $this->finding($file, NULL, 'unreadable', $exception->getMessage(), FALSE);
      return 0;
    }

    $language = $options['lang'] ?: ($catalog->language() ?: $this->pathLanguage($file));
    if (!in_array($language, ['en', 'fr'], TRUE)) {
      $language = '';
      $findings[] = $this->finding($file, NULL, 'language', 'Cannot tell the language. Pass --lang=en or --lang=fr to run the language rules.', FALSE);
    }

    $fixed = 0;
    if ($options['fix']) {
      [$fixedContents, $fixed, $skipped] = $catalog->fix(fn (string $text): string => $this->checker->fix($text, $language));
      foreach ($skipped as $entry) {
        $findings[] = $this->finding($file, $entry, 'fix-skipped', 'Cannot locate this value as written in the file. Fix it by hand.', FALSE);
      }
      if ($fixed > 0 && ($this->write)($file, $fixedContents) === FALSE) {
        $findings[] = $this->finding($file, NULL, 'unwritable', 'Cannot write the fixes to the file.', FALSE);
        $fixed = 0;
      }
      elseif ($fixed > 0) {
        $catalog = $this->open($file, $fixedContents);
      }
    }

    $entries = $catalog->entries();
    foreach ($entries as $entry) {
      foreach ($this->checker->check($entry->text, $language) as $result) {
        $findings[] = $this->finding($file, $entry, $result['rule'], $result['message'], $result['fixable']);
      }
    }
    if ($language === 'fr') {
      $texts = array_map(fn (Entry $entry): string => $this->checker->mask($entry->text), $entries);
      foreach ($this->register->check($texts, $options['register']) as $index => $message) {
        $findings[] = $this->finding($file, $entries[$index], 'register', $message, FALSE);
      }
    }
    return $fixed;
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
  private function finding(string $file, ?Entry $entry, string $rule, string $message, bool $fixable): array {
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

  /**
   * Formats the report as JSON.
   */
  private function json(array $files, int $fixed, array $findings): string {
    return json_encode(
      ['files' => count($files), 'fixed' => $fixed, 'findings' => $findings],
      JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
    ) . "\n";
  }

  /**
   * Formats the report as text.
   */
  private function text(array $files, int $fixed, array $findings, bool $fix): string {
    $output = $fix ? "Fixed $fixed " . ($fixed === 1 ? 'string' : 'strings') . ".\n" : '';
    foreach ($findings as $finding) {
      $location = $finding['file'] . ($finding['line'] > 0 ? ':' . $finding['line'] : '');
      $key = $finding['key'] === '' ? '' : ' ' . $finding['key'];
      $output .= "$location [{$finding['rule']}]$key: {$finding['message']}" . ($finding['fixable'] ? ' (fixable)' : '') . "\n";
      $output .= $finding['text'] === '' ? '' : '    ' . $finding['text'] . "\n";
    }
    $count = count($findings);
    $fixable = count(array_filter($findings, static fn (array $finding): bool => $finding['fixable']));
    $fileCount = count($files) . ' ' . (count($files) === 1 ? 'file' : 'files');
    if ($count === 0) {
      return $output . "No findings in $fileCount.\n";
    }
    return $output . "$count " . ($count === 1 ? 'finding' : 'findings') . " in $fileCount, $fixable fixable with --fix.\n";
  }

}
