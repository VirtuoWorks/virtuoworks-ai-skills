<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UxWritingSkill\Phrases;

require_once __DIR__ . '/../../skills/ux-writing/scripts/Phrases.php';

/**
 * Checks the listed phrases in each language.
 */
final class PhrasesTest extends TestCase {

  /**
   * Checks that each listed phrase is found once.
   */
  #[DataProvider('phrases')]
  public function testFindsPhrase(string $language, string $text): void {
    self::assertCount(1, (new Phrases())->find($text, $language), $text);
  }

  /**
   * Lists one example per phrase pattern.
   */
  public static function phrases(): array {
    $examples = [
      'en' => [
        'A seamless start', 'We leverage it', 'Successfully saved', 'Something went wrong', 'Are you sure?',
        'Click here', 'Please note the date', 'No signup, no fuss', 'Not just a list', 'Oops', 'OK',
        'Your city. Your rules.', 'To call it yourself, type /help and your request.',
      ],
      'fr' => [
        'Un démarrage sans effort', 'Une erreur est survenue', 'Êtes-vous sûr ?', 'Clique ici', 'Veuillez noter la date',
        'Pas de compte, pas de souci', 'Bienvenue à bord', 'Un espace digital', 'Ce format est supporté',
        'Pour adresser le problème', 'Initier le transfert', 'Sauver le fichier', 'Cela fait du sens',
        'La personne en charge de', 'Je réalise que', 'Un rendu consistant', 'Les utilisateur·ices', 'Oups',
        'Fichier uploadé', 'OK', 'Ta ville. Tes règles.',
        'Pour l’ouvrir, clique sur le dossier.',
      ],
    ];
    $cases = [];
    foreach ($examples as $language => $texts) {
      foreach ($texts as $text) {
        $cases["$language: $text"] = [$language, $text];
      }
    }
    return $cases;
  }

  /**
   * Checks that clean text and unknown languages yield nothing.
   */
  public function testFindsNothing(): void {
    $phrases = new Phrases();
    self::assertSame([], $phrases->find('Your file is ready.', 'en'));
    self::assertSame([], $phrases->find('Votre fichier est prêt.', 'fr'));
    self::assertSame([], $phrases->find('Click here', ''));
    self::assertSame([], $phrases->find('Type /help to see the commands.', 'en'));
    self::assertSame([], $phrases->find('Clique sur le dossier pour l’ouvrir.', 'fr'));
  }

}
