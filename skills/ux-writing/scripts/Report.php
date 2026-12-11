<?php

declare(strict_types=1);

namespace UxWritingSkill;

/**
 * Formats the findings as text or JSON.
 */
final class Report {

  /**
   * Formats the report as JSON.
   *
   * @param int $files
   *   The number of files checked.
   * @param int $fixed
   *   The number of strings fixed.
   * @param list<array<string, mixed>> $findings
   *   The findings.
   */
  public function json(int $files, int $fixed, array $findings): string {
    return json_encode(
      ['files' => $files, 'fixed' => $fixed, 'findings' => $findings],
      JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
    ) . "\n";
  }

  /**
   * Formats the report as text.
   *
   * @param int $files
   *   The number of files checked.
   * @param int $fixed
   *   The number of strings fixed.
   * @param list<array<string, mixed>> $findings
   *   The findings.
   * @param bool $fix
   *   TRUE when the command applied fixes.
   */
  public function text(int $files, int $fixed, array $findings, bool $fix): string {
    $output = $fix ? 'Fixed ' . $this->count($fixed, 'string') . ".\n" : '';
    foreach ($findings as $finding) {
      $output .= $this->line($finding);
    }
    if ($findings === []) {
      return $output . 'No findings in ' . $this->count($files, 'file') . ".\n";
    }
    $fixable = count(array_filter($findings, static fn (array $finding): bool => $finding['fixable']));
    return $output . $this->count(count($findings), 'finding') . ' in ' . $this->count($files, 'file')
      . ", $fixable fixable with --fix.\n";
  }

  /**
   * Formats one finding and the string it concerns.
   */
  private function line(array $finding): string {
    $location = $finding['file'] . ($finding['line'] > 0 ? ':' . $finding['line'] : '');
    $key = $finding['key'] === '' ? '' : ' ' . $finding['key'];
    $fixable = $finding['fixable'] ? ' (fixable)' : '';
    $text = $finding['text'] === '' ? '' : '    ' . $finding['text'] . "\n";
    return "$location [{$finding['rule']}]$key: {$finding['message']}$fixable\n$text";
  }

  /**
   * Writes a count with its noun in the singular or plural.
   */
  private function count(int $number, string $noun): string {
    return $number . ' ' . $noun . ($number === 1 ? '' : 's');
  }

}
