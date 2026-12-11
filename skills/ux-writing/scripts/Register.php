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
    $forms = [];
    foreach ($texts as $index => $text) {
      $forms[$index] = [preg_match(self::TU, $text) === 1, preg_match(self::VOUS, $text) === 1];
    }
    $tu = count(array_filter($forms, static fn (array $form): bool => $form[0]));
    $vous = count(array_filter($forms, static fn (array $form): bool => $form[1]));
    if ($register === '') {
      $register = $tu > $vous ? 'tu' : ($vous > $tu ? 'vous' : '');
    }

    $messages = [];
    foreach ($forms as $index => [$hasTu, $hasVous]) {
      if ($hasTu && $hasVous) {
        $messages[$index] = 'Mixes tu and vous in one string.';
      }
      elseif ($register === '' && ($hasTu || $hasVous)) {
        $messages[$index] = 'The catalogue uses tu and vous equally. Pick one register.';
      }
      elseif (($register === 'tu' && $hasVous) || ($register === 'vous' && $hasTu)) {
        $messages[$index] = 'Breaks the catalogue register, which is "' . $register . '".';
      }
    }
    return $messages;
  }

}
