<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UxWritingSkill\Checker;

require_once __DIR__ . '/../../skills/ux-writing/scripts/Checker.php';

/**
 * Checks the typography rules and their safe fixes.
 */
final class CheckerTest extends TestCase {

  private const NBSP = "\u{00A0}";

  private const NNBSP = "\u{202F}";

  /**
   * Checks the rules found, the fixed text, and that a fix is stable.
   *
   * @param string $language
   *   The language code, or an empty string.
   * @param string $text
   *   The string to check.
   * @param list<string> $rules
   *   The expected rule identifiers, with "!" marking a non-fixable finding.
   * @param string $fixed
   *   The expected result of the safe fixes.
   */
  #[DataProvider('strings')]
  public function testCheckAndFix(string $language, string $text, array $rules, string $fixed): void {
    $checker = new Checker();
    $found = array_map(
      static fn (array $finding): string => ($finding['fixable'] ? '' : '!') . $finding['rule'],
      $checker->check($text, $language),
    );

    self::assertSame($rules, $found);
    self::assertSame($fixed, $checker->fix($text, $language));
    self::assertSame($fixed, $checker->fix($fixed, $language));
  }

  /**
   * Lists strings with their findings and fixed form.
   */
  public static function strings(): array {
    return [
      'clean English' => ['en', 'Your changes are saved.', [], 'Your changes are saved.'],
      'English typography' => [
        'en',
        'Don\'t  stop "now" : wait...',
        ['spacing', 'ellipsis', 'apostrophe', 'quotes', 'space-before'],
        'Don’t stop “now”: wait…',
      ],
      'English report-only rules' => [
        'en',
        ' Saved — WARNING!! Something went wrong',
        ['!edge-space', '!em-dash', '!shouting', '!phrase'],
        ' Saved — WARNING!! Something went wrong',
      ],
      'clean French' => [
        'fr',
        'Vos modifications sont enregistrées' . self::NNBSP . '!',
        [],
        'Vos modifications sont enregistrées' . self::NNBSP . '!',
      ],
      'French typography' => [
        'fr',
        'Voir "l\'aide"; puis 10:30 : prêt?',
        ['apostrophe', 'guillemets', 'space-before'],
        'Voir «' . self::NBSP . 'l’aide' . self::NBSP . '»' . self::NNBSP . '; puis 10:30' . self::NBSP . ': prêt' . self::NNBSP . '?',
      ],
      'French quotes' => [
        'fr',
        'Le bouton “Envoyer” et « Annuler » puis {name}: ok !',
        ['guillemets', 'space-before'],
        str_replace(['_', '='], [self::NBSP, self::NNBSP], 'Le bouton «_Envoyer_» et «_Annuler_» puis {name}_: ok=!'),
      ],
      'French unpaired quote' => ['fr', 'Un guillemet " seul', ['!guillemets'], 'Un guillemet " seul'],
      'French phrase' => ['fr', 'Cliquez ici pour sauver', ['!phrase', '!phrase'], 'Cliquez ici pour sauver'],
      'unknown language' => ['', 'Wait...  please', ['spacing', 'ellipsis'], 'Wait… please'],
    ];
  }

  /**
   * Checks that the masked form hides placeholders.
   */
  public function testMask(): void {
    self::assertStringNotContainsString('{name}', (new Checker())->mask('Hi {name}'));
  }

}
