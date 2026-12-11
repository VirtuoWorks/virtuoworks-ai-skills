<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UxWritingSkill\Register;

require_once __DIR__ . '/../../skills/ux-writing/scripts/Register.php';

/**
 * Checks how the tu and vous register is enforced across a catalogue.
 */
final class RegisterTest extends TestCase {

  /**
   * Checks which strings are reported.
   *
   * @param list<string> $texts
   *   The catalogue strings.
   * @param string $register
   *   The required register, or an empty string.
   * @param list<int> $flagged
   *   The indexes expected to be reported.
   */
  #[DataProvider('catalogues')]
  public function testCheck(array $texts, string $register, array $flagged): void {
    self::assertSame($flagged, array_keys((new Register())->check($texts, $register)));
  }

  /**
   * Lists catalogues with the strings that break their register.
   */
  public static function catalogues(): array {
    return [
      'tu majority' => [['Tu peux partir.', 't’as gagné', 'Votre score', 'Neutre'], '', [2]],
      'vous majority' => [['Vous pouvez partir.', 'Vos fichiers', 'Ton score'], '', [2]],
      'tie' => [['Tu peux partir.', 'Vous pouvez partir.', 'Neutre'], '', [0, 1]],
      'both in one string' => [['Tu as vu votre score ?'], '', [0]],
      'forced vous' => [['Tu peux partir.', 'Toi aussi', 'Vous aussi'], 'vous', [0, 1]],
      'forced tu' => [['Tu peux partir.', 'Vous aussi'], 'tu', [1]],
      'neutral' => [['Bonjour', 'Merci'], '', []],
    ];
  }

}
