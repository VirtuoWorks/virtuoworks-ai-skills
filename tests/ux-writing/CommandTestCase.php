<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use UxWritingSkill\CheckCommand;

require_once __DIR__ . '/../../skills/ux-writing/scripts/CheckCommand.php';

/**
 * Provides a temporary folder and an in-process command runner.
 */
abstract class CommandTestCase extends TestCase {

  /**
   * The temporary folder for the current test.
   */
  protected string $dir;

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
   * Writes a file below the temporary folder.
   */
  protected function put(string $path, string $contents): void {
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
  protected function runCommand(array $args, ?CheckCommand $command = NULL): array {
    $stdout = fopen('php://memory', 'w+');
    $stderr = fopen('php://memory', 'w+');
    $status = ($command ?? new CheckCommand())->run(['copy-check.php', ...$args], $stdout, $stderr);
    rewind($stdout);
    rewind($stderr);
    return [$status, stream_get_contents($stdout), stream_get_contents($stderr)];
  }

}
