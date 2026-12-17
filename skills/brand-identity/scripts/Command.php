<?php

declare(strict_types=1);

namespace BrandIdentity;

require_once __DIR__ . '/Report.php';

/**
 * Serializes project changes in the current private working directory.
 */
final class Command {

  /**
   * Runs the CLI and reports malformed input on the error stream.
   *
   * @param array $args
   *   Command-line arguments.
   * @param resource $input
   *   Standard input.
   * @param resource $output
   *   Standard output.
   * @param resource $error
   *   Standard error.
   */
  public static function run(array $args, $input, $output, $error): int {
    try {
      $op = $args[1] ?? '--help';
      if ($op === '--help') {
        fwrite($output, "Usage: php brand.php init|round|questions|board|participant|blind|reveal|fit|check|drop|select|export|status|scores|sizes\nRun in a private project folder. Supply one JSON object on stdin except for status, scores and help.\n");
        return 0;
      }
      $data = in_array($op, ['status', 'scores'], TRUE) ? [] : json_decode(stream_get_contents($input), TRUE, 512, JSON_THROW_ON_ERROR);
      Review::check(is_array($data), 'Expected a JSON object.');
      $lock = fopen('.brand.lock', 'c');
      Review::check(flock($lock, LOCK_EX), 'Cannot lock project.');
      try {
        $result = self::execute($op, $data);
      }
      finally {
        fclose($lock);
      }
      fwrite($output, $result);
      return 0;
    }
    catch (\Throwable $exception) {
      fwrite($error, $exception->getMessage() . "\n");
      return 1;
    }
  }

  /**
   * Stores each validated transition by replacing the project file atomically.
   */
  private static function execute(string $op, array $data): string {
    $path = '.brand.json';
    $state = is_file($path) ? json_decode(file_get_contents($path), TRUE, 512, JSON_THROW_ON_ERROR) : [];
    Review::check($op === 'init' || ($state['schema'] ?? NULL) === 1, 'Expected a version 1 project.');
    if ($op === 'scores') {
      return Report::scores($state);
    }
    if ($op === 'sizes') {
      return Report::sizes($data['icons'] ?? []);
    }
    if (in_array($op, ['questions', 'board', 'participant', 'reveal'], TRUE)) {
      Review::check($state['stage'] !== 'delivery', 'Review is closed.');
      return Report::packet($state, $op, $data);
    }
    if ($op !== 'status') {
      $state = Project::apply($state, $op, $data);
      $json = Report::json($state);
      $temporary = tempnam('.', '.brand-');
      Review::check(file_put_contents($temporary, $json) === strlen($json) && rename($temporary, $path), 'Cannot save project.');
    }
    return Report::json(Report::status($state));
  }

}
