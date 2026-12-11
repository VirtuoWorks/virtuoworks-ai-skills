<?php

declare(strict_types=1);

namespace UxWritingSkill;

/**
 * Holds one user-facing string and where it was found.
 */
final class Entry {

  /**
   * Creates an entry.
   *
   * @param string $key
   *   The translation key, message ID, or empty string for plain text.
   * @param string $text
   *   The string shown to the user.
   * @param int $line
   *   The 1-based line in the file, or 0 when it cannot be located.
   */
  public function __construct(
    public readonly string $key,
    public readonly string $text,
    public readonly int $line,
  ) {}

}
