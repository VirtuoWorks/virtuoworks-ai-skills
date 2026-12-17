<?php

declare(strict_types=1);

use BrandIdentity\Review;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../skills/brand-identity/scripts/Review.php';

/**
 * Verifies scoring, panel comparisons and stopping boundaries.
 */
final class ReviewTest extends TestCase {

  /**
   * Tests exact sums and invalid grade rows.
   */
  public function testWeights(): void {
    foreach (Review::asset('rubrics') as $weights) {
      self::assertSame(100, array_sum($weights));
      self::assertSame(400, Review::points(array_fill_keys(array_keys($weights), 'A'), $weights));
    }
    self::assertSame(365, Review::points(['a' => 'A', 'b' => 'B'], ['a' => 65, 'b' => 35]));
    foreach ([[[], ['x' => 100]], [['x' => 'E'], ['x' => 100]], [['x' => 'A'], ['x' => 99]]] as [$grades, $weights]) {
      try {
        Review::points($grades, $weights);
        self::fail('Expected invalid grade record.');
      }
      catch (InvalidArgumentException $exception) {
        self::assertNotEmpty($exception->getMessage());
      }
    }
  }

  /**
   * Runs a complete three-reader panel with known totals.
   */
  private function panel(array &$stage, array $scores, array $limits = []): void {
    $rows = array_map(fn($points) => ['points' => $points], array_values($scores));
    $stage['rounds'][] = [
      'panel' => array_fill(0, 3, ['order' => array_keys($scores), 'fit' => $rows]),
    ];
    Review::finish($stage, Review::limits($limits));
  }

  /**
   * Checks that crossing the target with different marks does not confirm.
   */
  public function testVersion(): void {
    $stage = ['anchors' => []];
    $this->panel($stage, ['A' => 365, 'B' => 310]);
    $this->panel($stage, ['A' => 345, 'B' => 340, 'C' => 365]);
    $this->panel($stage, ['A' => 360, 'C' => 355]);
    self::assertSame('revise', $stage['decision']);
    $this->panel($stage, ['A' => 365, 'C' => 350]);
    self::assertSame('confirmed', $stage['decision']);
    self::assertSame(2, $stage['hits']['A']);
  }

  /**
   * Checks that the next ranked version replaces a withdrawn anchor.
   */
  public function testWithdraw(): void {
    $stage = ['anchors' => []];
    $this->panel($stage, ['A' => 330, 'B' => 320, 'C' => 310]);
    self::assertSame(['A', 'B'], $stage['anchors']);
    $stage['dropped'] = ['A' => 'Conflict'];
    Review::withdraw($stage, 'A', Review::limits([]));
    self::assertSame(['B', 'C'], $stage['anchors']);
    self::assertSame('revise', $stage['decision']);
    $empty = ['anchors' => [], 'rounds' => [], 'dropped' => ['A' => 'Conflict'], 'decision' => 'start'];
    Review::withdraw($empty, 'A', Review::limits([]));
    self::assertSame([], $empty['anchors']);
  }

  /**
   * Covers marginal confirmation, a reset, and stagnation.
   */
  public function testProgress(): void {
    $stage = ['anchors' => []];
    $this->panel($stage, ['A' => 320, 'B' => 310]);
    $this->panel($stage, ['A' => 320, 'B' => 310, 'C' => 325], ['anchors' => 1]);
    self::assertSame(['C', 'A'], $stage['anchors']);
    self::assertSame('confirm-margin', $stage['rounds'][1]['progress']);
    $this->panel($stage, ['C' => 335, 'A' => 330]);
    self::assertSame('confirmed-margin', $stage['rounds'][2]['progress']);
    $this->panel($stage, ['A' => 320, 'C' => 325, 'D' => 335]);
    self::assertSame('meaningful', $stage['rounds'][3]['progress']);
    $this->panel($stage, ['D' => 320, 'C' => 325]);
    $this->panel($stage, ['D' => 330, 'C' => 315]);
    self::assertSame('reset', $stage['decision']);
    $this->panel($stage, ['D' => 320, 'C' => 315, 'E' => 310]);
    self::assertSame('stagnation', $stage['decision']);
    $stage = ['anchors' => []];
    $this->panel($stage, ['A' => 320, 'B' => 315], ['max' => 1, 'min' => 1, 'confirm' => 1]);
    self::assertSame('limit', $stage['decision']);
  }

}
