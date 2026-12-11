<?php

declare(strict_types=1);

namespace UxWritingSkill;

/**
 * Describes one mechanical copy rule and its optional safe fix.
 */
final class Rule {

  /**
   * Creates a rule.
   *
   * @param string $name
   *   The rule identifier shown in reports.
   * @param string $message
   *   The explanation shown with each finding.
   * @param string $pattern
   *   The regular expression that detects the fault in masked text.
   * @param \Closure|null $fix
   *   A function that returns the masked text with the fault corrected.
   */
  public function __construct(
    public readonly string $name,
    public readonly string $message,
    public readonly string $pattern,
    public readonly ?\Closure $fix = NULL,
  ) {}

  /**
   * Tells whether the masked text breaks the rule.
   */
  public function matches(string $masked): bool {
    return preg_match($this->pattern, $masked) === 1;
  }

  /**
   * Tells whether the safe fix clears every occurrence in the masked text.
   */
  public function fixes(string $masked): bool {
    return $this->fix !== NULL && !$this->matches(($this->fix)($masked));
  }

}
