<?php

declare(strict_types=1);

namespace BrandIdentity;

require_once __DIR__ . '/Project.php';

/**
 * Separates participant material from the operator's private status report.
 */
final class Report {

  /**
   * Builds a neutral comparison or timed participant page.
   */
  private static function page(array $cards, bool $timed): string {
    $figures = [];
    foreach ($cards as $index => $card) {
      $number = $index + 1;
      $value = htmlspecialchars($card, ENT_QUOTES, 'UTF-8');
      if (str_starts_with($card, 'data:image/png;base64,')) {
        $value = '<img alt="Idea ' . $number . '" src="' . $value . '">';
      }
      $figures[] = "<figure><figcaption>$number</figcaption>$value</figure>";
    }
    $template = file_get_contents(__DIR__ . '/../assets/participant.html');
    if (!$timed) {
      $template = explode('<main>', $template)[0] . '<main>{{cards}}</main></html>';
    }
    return strtr($template, ['{{first}}' => $figures[0], '{{cards}}' => implode("\n", $figures)]);
  }

  /**
   * Returns only the information appropriate to the review phase.
   */
  public static function packet(array $state, string $op, array $data): string {
    $stage = $state[$state['stage']];
    $reader = Project::reader($stage, $data);
    $cards = array_map(fn($id) => $stage['stimuli'][$id], $reader['order']);
    if (in_array($op, ['board', 'participant'], TRUE)) {
      return self::page($cards, $op === 'participant');
    }
    if ($op === 'reveal') {
      Review::check(isset($reader['blind']), 'Record first impressions before revealing the brief.');
      return self::json([
        'brief' => $state['brief'],
        'name' => $state['name'] ?? NULL,
        'weights' => $stage['weights'],
        'instructions' => 'Grade every criterion A, B, C, D or F in board order. Explain the tradeoff for each number.',
      ]);
    }
    return self::json([
      'instructions' => 'Consider each numbered item independently. Record ten answers per item before asking for context.',
      'questions' => Review::asset('questions'),
    ]);
  }

  /**
   * Summarizes state without printing embedded images or the private key.
   */
  public static function status(array $state): array {
    $summary = array_intersect_key($state, array_flip(['stage', 'name', 'exports', 'limits']));
    foreach (['naming', 'identity'] as $key) {
      if (!isset($state[$key])) {
        continue;
      }
      $stage = $state[$key];
      if ($key === 'naming') {
        foreach ($stage['versions'] as $id => $hash) {
          $summary['blockers'][$id] = Project::blockers($state, $id);
        }
      }
      unset($stage['stimuli'], $stage['versions']);
      foreach ($stage['rounds'] as &$round) {
        foreach ($round['panel'] as &$reader) {
          $reader = isset($reader['fit']) ? 'complete' : (isset($reader['blind']) ? 'fit' : 'blind');
        }
        unset($reader);
      }
      unset($round);
      $summary[$key] = $stage;
    }
    return $summary;
  }

  /**
   * Builds a private long-format scorecard with one row per grade.
   */
  public static function scores(array $state): string {
    $rows = ['stage,round,reader,group,card,version,criterion,weight,grade,score'];
    foreach (['naming', 'identity'] as $name) {
      foreach ($state[$name]['rounds'] ?? [] as $number => $round) {
        foreach ($round['panel'] as $reader => $panel) {
          foreach ($panel['fit'] ?? [] as $index => $fit) {
            foreach ($state[$name]['weights'] as $key => $weight) {
              $rows[] = implode(',', [
                $name,
                $number + 1,
                $reader,
                $panel['group'] ?? '',
                $index + 1,
                $panel['order'][$index],
                $key,
                $weight,
                $fit['grades'][$key],
                $fit['points'] / 100,
              ]);
            }
          }
        }
      }
    }
    return implode("\n", $rows) . "\n";
  }

  /**
   * Shows each symbol at actual CSS widths for visual inspection.
   */
  public static function sizes(array $paths): string {
    $html = '<!doctype html><meta charset="utf-8"><title>Size check</title>';
    Review::check(array_is_list($paths) && count($paths) > 0, 'Supply icon paths in card order.');
    foreach ($paths as $index => $path) {
      $file = Project::file($path);
      [$width, $height, $type] = getimagesize($file);
      Review::check($width === $height && $width >= 128 && $type === IMAGETYPE_PNG, 'Expected a square PNG of at least 128 pixels.');
      $source = 'data:image/png;base64,' . base64_encode(file_get_contents($file));
      $html .= '<p>Card ' . ($index + 1) . '</p>';
      foreach ([16, 32, 48, 64, 128] as $size) {
        $html .= "<img alt=\"$size px\" width=\"$size\" src=\"$source\"> ";
      }
    }
    return $html;
  }

  /**
   * Formats UTF-8 records for the operator or a reviewer.
   */
  public static function json(array $data): string {
    return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
  }

}
