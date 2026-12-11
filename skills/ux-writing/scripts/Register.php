<?php

declare(strict_types=1);

namespace UxWritingSkill;

/**
 * Finds French strings that break the catalogue's tu or vous register.
 */
final class Register {

  private const TU = '/(?<!\p{L})(?:tu|toi|ton|ta|tes|te)(?!\p{L})|(?<!\p{L})t[’\'](?=\p{L})/iu';

  private const VOUS = '/(?<!\p{L})(?:vous|votre|vos|vôtre)(?!\p{L})/iu';

  /**
   * Returns a message for each string that breaks the register.
   *
   * @param list<string> $texts
   *   The masked strings of one catalogue.
   * @param string $register
   *   The required register, "tu" or "vous", or "" to follow the majority.
   *
   * @return array<int, string>
   *   Messages keyed by the index of the offending string.
   */
  public function check(array $texts, string $register): array {
    $forms = array_map(
      static fn (string $text): array => [preg_match(self::TU, $text) === 1, preg_match(self::VOUS, $text) === 1],
      $texts,
    );
    $register = $register ?: $this->majority($forms);
    $messages = [];
    foreach ($forms as $index => $form) {
      $message = $this->message($form, $register);
      if ($message !== NULL) {
        $messages[$index] = $message;
      }
    }
    return $messages;
  }

  /**
   * Returns the register most strings use, or "" on a tie.
   *
   * @param list<array{0: bool, 1: bool}> $forms
   *   Whether each string uses tu and vous.
   */
  private function majority(array $forms): string {
    $tuCount = count(array_filter($forms, static fn (array $form): bool => $form[0]));
    $vousCount = count(array_filter($forms, static fn (array $form): bool => $form[1]));
    return match (TRUE) {
      $tuCount > $vousCount => 'tu',
      $vousCount > $tuCount => 'vous',
      default => '',
    };
  }

  /**
   * Explains how one string breaks the register, or returns NULL.
   *
   * @param array{0: bool, 1: bool} $form
   *   Whether the string uses tu and vous.
   * @param string $register
   *   The register to enforce, or "" when the catalogue is split evenly.
   */
  private function message(array $form, string $register): ?string {
    [$hasTu, $hasVous] = $form;
    if ($hasTu && $hasVous) {
      return 'Mixes tu and vous in one string.';
    }
    if ($register === '' && ($hasTu || $hasVous)) {
      return 'The catalogue uses tu and vous equally. Pick one register.';
    }
    if (($register === 'tu' && $hasVous) || ($register === 'vous' && $hasTu)) {
      return 'Breaks the catalogue register, which is "' . $register . '".';
    }
    return NULL;
  }

}
