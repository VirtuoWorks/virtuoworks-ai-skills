<?php

declare(strict_types=1);

namespace UxWritingSkill;

/**
 * Lists phrases that signal AI cadence, filler, vague errors, or calques.
 */
final class Phrases {

  private const HYPE = 'Hype word. Say what the feature does for the person.';

  private const VAGUE_ERROR = 'Vague error. Say what happened and what the person can do next.';

  private const CONFIRM = 'Name the action and its consequence instead of asking whether the person is sure.';

  private const LINK = 'Link text must say where the link goes.';

  private const FILLER = 'Filler. Start with the information itself.';

  private const SLOGAN = 'Slogan fragment. Write a full sentence with a verb.';

  private const FRAGMENTS = '/^(?:[\p{L}’\']+(?: [\p{L}’\']+)?\. ){1,2}[\p{L}’\']+(?: [\p{L}’\']+)?\.$/u';

  private const OK = 'A bare OK says nothing. Name the action, such as Delete photos.';

  private const ACTION_FIRST = 'Purpose before the action. Start with the action and end with its purpose, as in "Type /help to see the commands".';

  private const EN = [
    '/\b(?:seamless(?:ly)?|effortless(?:ly)?|unleash\w*|supercharge\w*|revolutioni[sz]\w*|game[- ]changer|cutting[- ]edge|next[- ]level)\b/iu' => self::HYPE,
    '/\b(?:delve|leverag\w+|utili[sz]\w+)\b/iu' => 'Inflated word. Use a plain verb such as use, explore, or try.',
    '/\bsuccessfully\b/iu' => 'Drop "successfully". The confirmation itself says it worked.',
    '/\b(?:something went wrong|an error (?:has )?occurred|invalid input)\b/iu' => self::VAGUE_ERROR,
    '/\bare you sure\b/iu' => self::CONFIRM,
    '/\bclick here\b/iu' => self::LINK,
    '/\b(?:please note|kindly)\b/iu' => self::FILLER,
    '/\bno [\p{L}-]+, no [\p{L}-]+\b/iu' => self::SLOGAN,
    '/\bnot just\b/iu' => '"Not just X" contrast is an AI cadence. State the benefit directly.',
    '/\b(?:oops|whoops|uh-oh)\b/iu' => 'Interjection. In an error, say what happened instead.',
    '/^ok(?:ay)?$/iu' => self::OK,
    '/(?:^|[.!?] )To [^,.]{1,60}, (?:click|tap|type|select|choose|press|open|run|enter|go to)\b/u' => self::ACTION_FIRST,
    self::FRAGMENTS => self::SLOGAN,
  ];

  private const FR = [
    '/\b(?:sans effort|en toute simplicité|révolutionn\w*|boost\w*|ultime)\b/iu' => self::HYPE,
    '/\bune erreur (?:est survenue|s[’\']est produite)\b|\bentrée invalide\b/iu' => self::VAGUE_ERROR,
    '/\b(?:êtes-vous|es-tu) (?:sûr|certain)\w*/iu' => self::CONFIRM,
    '/\bclique[zr]? ici\b/iu' => self::LINK,
    '/\b(?:veuillez noter|n[’\']hésite[rz]? pas)\b/iu' => self::FILLER,
    '/\bpas de [\p{L}-]+, pas de [\p{L}-]+\b/iu' => self::SLOGAN,
    '/(?:^|[.!?] )Pour [^,.]{1,60}, (?:cliqu|tap|saisi|sélectionn|choisi|appui|ouvr|lance|va |allez )\w*/u' => self::ACTION_FIRST,
    '/\bbienvenue à bord\b/iu' => 'Cliché. Say what the person can do first.',
    '/\bdigital(?:e|es|aux)?\b/iu' => 'Calque of "digital". Use "numérique".',
    '/\bsupport(?:e|ent|er|é|ée|és|ées)\b/iu' => 'Calque of "support". Use "prendre en charge" or "être compatible avec".',
    '/\badresse[rz]? (?:un|le|ce|les|ces|vos|tes) (?:problèmes?|sujets?|besoins?)\b/iu' => 'Calque of "address". Use "traiter" or "résoudre".',
    '/\binitie[rz]?\b|\binitié\w*/iu' => 'Calque of "initiate". Use "lancer" or "démarrer".',
    '/\bsauve[rz]?\b|\bsauvé\w*/iu' => 'Calque of "save". Use "enregistrer".',
    '/\b(?:faire|fait|font) du sens\b/iu' => 'Calque of "make sense". Use "avoir du sens".',
    '/\ben charge de\b/iu' => 'Calque of "in charge of". Use "chargé de" or "s’occuper de".',
    '/\bréalise[rz]? que\b/iu' => 'Calque of "realize". Use "se rendre compte que".',
    '/\bconsistant(?:e|s|es)?\b/iu' => 'Calque of "consistent". Use "cohérent".',
    '/\p{L}·\p{L}/u' => 'Point médian. Rephrase with an epicene form instead.',
    '/\b(?:oups|zut|aïe)\b/iu' => 'Interjection. In an error, say what happened instead.',
    '/\bupload\w*/iu' => 'Anglicism. Use "envoyer" or "importer".',
    '/^ok$/iu' => self::OK,
    self::FRAGMENTS => self::SLOGAN,
  ];

  /**
   * Returns the messages of every listed phrase found in the text.
   *
   * @return list<string>
   *   One message per matching phrase pattern.
   */
  public function find(string $masked, string $language): array {
    $patterns = match ($language) {
      'en' => self::EN,
      'fr' => self::FR,
      default => [],
    };
    $messages = [];
    foreach ($patterns as $pattern => $message) {
      if (preg_match($pattern, $masked) === 1) {
        $messages[] = $message;
      }
    }
    return $messages;
  }

}
