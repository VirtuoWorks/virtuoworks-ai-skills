<?php

declare(strict_types=1);

namespace BrandIdentity;

/**
 * Validates review records and compares versions within one panel.
 */
final class Review {

  public const DEFAULTS = [
    'readers' => 3,
    'min' => 3,
    'max' => 8,
    'target' => 3.65,
    'gain' => 0.10,
    'margin' => 0.05,
    'reset' => 2,
    'stall' => 3,
    'confirm' => 2,
    'anchors' => 2,
  ];

  /**
   * Rejects invalid input before the project is saved.
   */
  public static function check(bool $valid, string $message): void {
    if (!$valid) {
      throw new \InvalidArgumentException($message);
    }
  }

  /**
   * Reads bundled JSON data.
   */
  public static function asset(string $name): array {
    return json_decode(file_get_contents(__DIR__ . "/../assets/$name.json"), TRUE, 512, JSON_THROW_ON_ERROR);
  }

  /**
   * Checks that limits and grade thresholds can work together.
   */
  public static function limits(array $settings): array {
    self::check(!array_diff_key($settings, self::DEFAULTS), 'Unknown setting.');
    $limits = $settings + self::DEFAULTS;
    foreach ($limits as $key => $value) {
      $decimal = in_array($key, ['target', 'gain', 'margin'], TRUE);
      self::check((is_int($value) || ($decimal && is_float($value))) && $value > 0 && (!$decimal || $value <= 4), "Invalid limit $key.");
    }
    self::check($limits['min'] <= $limits['max'] && $limits['confirm'] <= $limits['max'] && $limits['reset'] < $limits['stall'] && $limits['margin'] < $limits['gain'], 'Inconsistent limits.');
    return $limits;
  }

  /**
   * Checks that a record covers the expected keys exactly.
   */
  public static function keys(array $record, array $expected): void {
    self::check(!array_diff_key($record, $expected) && !array_diff_key($expected, $record), 'Missing or unexpected fields.');
  }

  /**
   * Computes weighted points in hundredths, before panel averaging.
   */
  public static function points(array $grades, array $weights): int {
    self::keys($grades, $weights);
    self::check(array_sum($weights) === 100, 'Weights must total 100.');
    $total = 0;
    foreach ($weights as $key => $weight) {
      $grade = $grades[$key];
      self::check(is_int($weight) && $weight > 0 && is_string($grade) && in_array($grade, ['A', 'B', 'C', 'D', 'F'], TRUE), "Invalid weight or grade for $key.");
      $total += $weight * (4 - strpos('ABCDF', $grade));
    }
    return $total;
  }

  /**
   * Computes a full panel. Never average a partially returned packet.
   */
  public static function finish(array &$stage, array $limits): void {
    $count = count($stage['rounds']);
    $round = &$stage['rounds'][$count - 1];
    $scores = [];
    $groups = [];
    foreach ($round['panel'] as $reader) {
      if (!isset($reader['fit'])) {
        return;
      }
      foreach ($reader['order'] as $index => $id) {
        $scores[$id][] = $reader['fit'][$index]['points'];
        if (isset($reader['group'])) {
          $groups[$reader['group']][$id][] = $reader['fit'][$index]['points'];
        }
      }
    }
    $totals = array_map('array_sum', $scores);
    ksort($totals);
    arsort($totals);
    $factor = 100 * $limits['readers'];
    $round['means'] = [];
    foreach ($totals as $id => $total) {
      $round['means'][$id] = $total / $factor;
      $round['spread'][$id] = (max($scores[$id]) - min($scores[$id])) / 100;
      if ($round['means'][$id] >= $limits['target']) {
        $stage['hits'][$id] = ($stage['hits'][$id] ?? 0) + 1;
      }
    }
    foreach ($groups as $label => $versions) {
      foreach ($versions as $id => $points) {
        $round['groups'][$label][$id] = array_sum($points) / (100 * count($points));
      }
    }
    foreach ($groups ? array_keys($totals) : [] as $id) {
      $means = array_column($round['groups'], $id);
      $round['split'][$id] = max($means) - min($means);
    }
    $anchors = $stage['anchors'];
    $best = array_key_first($totals);
    $gain = $anchors ? ($totals[$best] - max(array_intersect_key($totals, array_flip($anchors)))) / $factor : 0;
    $previous = $stage['rounds'][$count - 2]['comparison'] ?? NULL;
    $repeat = $previous && $best === $previous['id'] && isset($totals[$previous['against']]) && ($totals[$best] - $totals[$previous['against']]) / $factor >= $limits['margin'];
    $round['gain'] = $gain;
    $round['progress'] = match (TRUE) {
      !$anchors => 'initial',
      $gain >= $limits['gain'] => 'meaningful',
      $repeat => 'confirmed-margin',
      $gain >= $limits['margin'] => 'confirm-margin',
      default => 'flat',
    };
    if ($round['progress'] === 'confirm-margin') {
      $against = array_key_first(array_intersect_key($totals, array_flip($anchors)));
      $round['comparison'] = ['id' => $best, 'against' => $against];
    }
    $stage['stale'] = !$anchors || $gain >= $limits['gain'] || $repeat ? 0 : $stage['stale'] + 1;
    $stage['anchors'] = array_slice(array_keys($totals), 0, $limits['anchors']);
    if (isset($round['comparison']) && !in_array($against, $stage['anchors'], TRUE)) {
      $stage['anchors'][] = $against;
    }
    $stage['decision'] = match (TRUE) {
      $count >= $limits['min'] && $round['means'][$best] >= $limits['target'] && ($stage['hits'][$best] ?? 0) >= $limits['confirm'] => 'confirmed',
      $count >= $limits['max'] => 'limit',
      $count >= $limits['min'] && $stage['stale'] >= $limits['stall'] => 'stagnation',
      $stage['stale'] === $limits['reset'] => 'reset',
      default => 'revise',
    };
    $round['decision'] = $stage['decision'];
  }

  /**
   * Removes a withdrawn version from the anchors and reopens its decision.
   */
  public static function withdraw(array &$stage, string $id, array $limits): void {
    $count = count($stage['rounds']);
    $ranked = array_keys($count ? $stage['rounds'][$count - 1]['means'] : []);
    $kept = array_values(array_diff($stage['anchors'], [$id]));
    $next = array_diff($ranked, array_keys($stage['dropped']), $kept);
    $stage['anchors'] = array_merge($kept, array_slice($next, 0, max(0, $limits['anchors'] - count($kept))));
    unset($stage['hits'][$id]);
    if ($stage['decision'] === 'confirmed' && $id === $ranked[0]) {
      $stage['decision'] = $count >= $limits['max'] ? 'limit' : 'revise';
    }
  }

}
