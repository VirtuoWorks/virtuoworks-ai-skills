<?php

declare(strict_types=1);

namespace UxWritingSkill;

require_once __DIR__ . '/Entry.php';

/**
 * Reads the strings of one file and rewrites them in place.
 */
interface CatalogInterface {

  /**
   * Lists the user-facing strings of the file.
   *
   * @return list<\UxWritingSkill\Entry>
   *   The strings, in file order.
   */
  public function entries(): array;

  /**
   * Returns the language the file declares, or an empty string.
   */
  public function language(): string;

  /**
   * Applies a string transformation and returns the new file contents.
   *
   * @param \Closure $fix
   *   A function that receives a string and returns its corrected form.
   *
   * @return array{0: string, 1: int, 2: list<\UxWritingSkill\Entry>}
   *   The new contents, the number of strings changed, and the entries that
   *   needed a change but could not be located.
   */
  public function fix(\Closure $fix): array;

}
