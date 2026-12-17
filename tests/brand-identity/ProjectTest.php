<?php

declare(strict_types=1);

use BrandIdentity\Command;
use BrandIdentity\Project;
use BrandIdentity\Review;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../skills/brand-identity/scripts/Command.php';

/**
 * Exercises the installed command with isolated project data.
 */
final class ProjectTest extends TestCase {

  /**
   * Working directory to restore after the test.
   */
  private string $previous;

  /**
   * Makes a fresh, private working directory.
   */
  protected function setUp(): void {
    $this->previous = getcwd();
    $directory = sys_get_temp_dir() . '/review-' . bin2hex(random_bytes(8));
    mkdir($directory, 0700);
    chdir($directory);
  }

  /**
   * Removes only files created by the test.
   */
  protected function tearDown(): void {
    $directory = getcwd();
    foreach (array_diff(scandir('.'), ['.', '..']) as $file) {
      unlink($file);
    }
    chdir($this->previous);
    rmdir($directory);
  }

  /**
   * Runs the CLI with temporary streams and checks its exit status.
   */
  private function call(string $op, array $data = [], bool $error = FALSE): string {
    $in = tmpfile();
    $out = tmpfile();
    $err = tmpfile();
    fwrite($in, json_encode($data, JSON_THROW_ON_ERROR));
    rewind($in);
    $code = Command::run(['brand.php', $op], $in, $out, $err);
    rewind($err);
    rewind($out);
    $message = stream_get_contents($err);
    self::assertSame($error ? 1 : 0, $code, $message);
    return $error ? $message : stream_get_contents($out);
  }

  /**
   * Reads the current private checkpoint.
   */
  private function state(): array {
    return json_decode(file_get_contents('.brand.json'), TRUE, 512, JSON_THROW_ON_ERROR);
  }

  /**
   * Returns synthetic responses for two cards.
   */
  private function responses(string $reader, string $stage, bool $fit): array {
    $rows = [];
    foreach ([1, 2] as $number) {
      $row = ['number' => $number];
      if ($fit) {
        $row['grades'] = array_fill_keys(array_keys(Review::asset('rubrics')[$stage]), 'A');
        $row['note'] = 'Recognizable silhouette.';
      }
      else {
        $row['answers'] = array_fill(0, 10, 'An outdoor market.');
      }
      $rows[] = $row;
    }
    return ['reader' => $reader, 'rows' => $rows];
  }

  /**
   * Generates a small RGB PNG with no metadata.
   */
  private function image(string $file, string $pixel): void {
    $chunk = static fn($type, $bytes) => pack('N', strlen($bytes)) . $type . $bytes . pack('N', crc32($type . $bytes));
    $header = pack('NNCCCCC', 128, 128, 8, 2, 0, 0, 0);
    $pixels = str_repeat("\0" . str_repeat($pixel, 128), 128);
    file_put_contents($file, "\x89PNG\r\n\x1a\n" . $chunk('IHDR', $header) . $chunk('IDAT', gzcompress($pixels)) . $chunk('IEND', ''));
  }

  /**
   * Tests review isolation, recovery, screening and delivery in both stages.
   */
  public function testCombined(): void {
    $this->call('status', [], TRUE);
    $this->call('init', [
      'mode' => 'combined',
      'brief' => 'Private strategy',
      'checks' => ['domain' => TRUE, 'handle' => FALSE],
      'limits' => ['min' => 1, 'max' => 1, 'confirm' => 1, 'readers' => 2],
    ]);
    $this->call('init', [], TRUE);
    $items = ['North' => 'Hill & <b>Co</b>', 'South' => 'South Parklet'];
    $this->call('round', ['items' => $items, 'readers' => ['Oak', 'Beech'], 'change' => 'Initial']);
    $panel = $this->state()['naming']['rounds'][0]['panel'];
    self::assertNotSame($panel['Oak']['order'][0], $panel['Beech']['order'][0]);
    $reader = ['reader' => 'Oak'];
    $this->call('reveal', $reader, TRUE);
    $this->call('fit', $this->responses('Oak', 'naming', TRUE), TRUE);
    $board = $this->call('board', $reader);
    self::assertStringContainsString('&lt;b&gt;', $board);
    self::assertStringNotContainsString('Private strategy', $board);
    self::assertStringNotContainsString('North', $board);
    self::assertStringContainsString('three seconds', $this->call('participant', $reader));
    self::assertStringContainsString('questions', $this->call('questions', $reader));
    $invalid = $this->responses('Oak', 'naming', FALSE);
    $invalid['rows'][1]['number'] = 1;
    $this->call('blind', $invalid, TRUE);
    self::assertArrayNotHasKey('blind', $this->state()['naming']['rounds'][0]['panel']['Oak']);
    foreach (['Oak', 'Beech'] as $name) {
      $this->call('blind', $this->responses($name, 'naming', FALSE));
      $this->call('blind', $this->responses($name, 'naming', FALSE), TRUE);
      self::assertStringContainsString('Private strategy', $this->call('reveal', ['reader' => $name]));
      $this->call('fit', $this->responses($name, 'naming', TRUE));
      if ($name === 'Oak') {
        self::assertSame('review', $this->state()['naming']['decision']);
        self::assertSame($board, $this->call('board', $reader));
        self::assertStringContainsString('blind', $this->call('status'));
      }
    }
    $selection = ['id' => 'North', 'reason' => 'Easy to say'];
    $this->call('select', $selection, TRUE);
    $check = [
      'id' => 'North',
      'check' => 'domain',
      'date' => '2025-01-03',
      'market' => 'US',
      'source' => 'example.com',
      'note' => 'Synthetic',
    ];
    $this->call('check', ['date' => '2025-02-29', 'result' => 'pass'] + $check, TRUE);
    foreach (['unknown', 'fail'] as $status) {
      $this->call('check', $check + ['result' => $status]);
      $this->call('select', $selection, TRUE);
      self::assertArrayNotHasKey('identity', $this->state());
    }
    $this->call('check', $check + ['result' => 'pass']);
    $this->call('check', ['check' => 'handle', 'result' => 'fail'] + $check);
    $this->call('select', $selection);
    self::assertSame($items['North'], $this->state()['name']);
    $this->image('a.png', 'abc');
    $this->image('b.png', 'xyz');
    $images = ['a.png', 'b.png'];
    $this->call('round', [
      'items' => ['X' => 'a.png', 'Y' => 'b.png'],
      'readers' => ['Fir', 'Pine'],
      'change' => 'New marks',
    ]);
    self::assertStringContainsString('data:image/png', $this->call('board', ['reader' => 'Fir']));
    self::assertSame(10, substr_count($this->call('sizes', ['icons' => $images]), '<img'));
    foreach (['Fir', 'Pine'] as $name) {
      $this->call('blind', $this->responses($name, 'identity', FALSE));
      $this->call('fit', $this->responses($name, 'identity', TRUE));
    }
    $this->call('select', ['id' => 'Y'] + $selection);
    self::assertSame('delivery', $this->state()['stage']);
    self::assertCount(85, explode("\n", trim($this->call('scores'))));
    $this->call('export', ['id' => 'private', 'status' => 'complete', 'path' => '.brand.json'], TRUE);
    $this->call('export', ['id' => 'proof', 'status' => 'partial', 'path' => 'a.png', 'resume' => 'Print']);
    $this->call('export', ['id' => 'large', 'status' => 'pending', 'resume' => 'Install renderer']);
    $this->call('export', ['id' => 'large', 'status' => 'complete', 'path' => 'b.png']);
    self::assertSame(hash_file('sha256', 'b.png'), $this->state()['exports']['large']['sha256']);
    self::assertSame('partial', $this->state()['exports']['proof']['status']);
  }

  /**
   * Exercises transitions on the standalone naming path.
   */
  public function testNaming(): void {
    $this->call('init', ['mode' => 'naming', 'brief' => 'Example', 'limits' => ['readers' => 1]]);
    $this->call('bad', [], TRUE);
    $items = ['A' => 'First', 'B' => 'Second'];
    $open = ['items' => $items, 'change' => 'Initial'];
    foreach (['One', 'Two', 'Three'] as $index => $reader) {
      $this->call('round', $open + ['readers' => [$reader]]);
      $this->call('blind', $this->responses($reader, 'naming', FALSE));
      $this->call('fit', $this->responses($reader, 'naming', TRUE));
      if (!$index) {
        $this->call('round', $open + ['readers' => [$reader]], TRUE);
        $this->call('round', ['items' => ['A' => 'Changed', 'B' => 'Second'], 'readers' => ['New']] + $open, TRUE);
      }
    }
    self::assertSame('confirmed', $this->state()['naming']['decision']);
    $this->call('select', ['id' => 'A', 'reason' => 'Consistent']);
    self::assertSame('delivery', $this->state()['stage']);
  }

  /**
   * Tests reader groups and withdrawing a leader between panels.
   */
  public function testGroupsAndDrop(): void {
    $limits = ['readers' => 2, 'min' => 1, 'max' => 2, 'confirm' => 1];
    $this->call('init', ['mode' => 'naming', 'brief' => 'Example', 'limits' => $limits]);
    $open = ['items' => ['A' => 'First', 'B' => 'Second'], 'readers' => ['Ash', 'Elm'], 'change' => 'Initial'];
    $this->call('round', $open + ['groups' => ['Ash' => 'en']], TRUE);
    $this->call('round', $open + ['groups' => ['Ash' => 'en', 'Oak' => 'fr']], TRUE);
    $this->call('round', $open + ['groups' => ['Ash' => 'en', 'Elm' => 'fr']]);
    $this->call('drop', ['id' => 'A', 'reason' => 'Too early'], TRUE);
    foreach (['Ash', 'Elm'] as $reader) {
      $this->call('blind', $this->responses($reader, 'naming', FALSE));
      $fit = $this->responses($reader, 'naming', TRUE);
      if ($reader === 'Elm') {
        $fit['rows'][1]['grades'] = array_fill_keys(array_keys($fit['rows'][1]['grades']), 'B');
      }
      $this->call('fit', $fit);
    }
    $round = $this->state()['naming']['rounds'][0];
    self::assertSame(['en', 'fr'], array_keys($round['groups']));
    self::assertEqualsWithDelta(1.0, max($round['split']), 0.001);
    self::assertEqualsWithDelta(0.0, min($round['split']), 0.001);
    self::assertStringContainsString('naming,1,Elm,fr,', $this->call('scores'));
    self::assertSame('confirmed', $this->state()['naming']['decision']);
    $leader = array_key_first($round['means']);
    $other = $leader === 'A' ? 'B' : 'A';
    $this->call('drop', ['id' => 'Unknown', 'reason' => 'No such version'], TRUE);
    $this->call('drop', ['id' => $leader, 'reason' => 'Ruled out by the user']);
    $this->call('drop', ['id' => $leader, 'reason' => 'Again'], TRUE);
    $stage = $this->state()['naming'];
    self::assertSame('revise', $stage['decision']);
    self::assertSame([$other], $stage['anchors']);
    self::assertSame('Ruled out by the user', $stage['dropped'][$leader]);
    $next = ['readers' => ['Yew', 'Fir'], 'change' => 'Replace the withdrawn leader'];
    $this->call('round', $next + $open, TRUE);
    $this->call('round', $next + ['items' => [$other => $open['items'][$other], 'C' => 'Third']]);
    foreach (['Yew', 'Fir'] as $reader) {
      $this->call('blind', $this->responses($reader, 'naming', FALSE));
      $this->call('fit', $this->responses($reader, 'naming', TRUE));
    }
    $stage = $this->state()['naming'];
    self::assertSame('confirmed', $stage['decision']);
    self::assertArrayNotHasKey('groups', $stage['rounds'][1]);
    $leader = array_key_first($stage['rounds'][1]['means']);
    $this->call('drop', ['id' => $leader, 'reason' => 'Confirmed conflict']);
    self::assertSame('limit', $this->state()['naming']['decision']);
    $this->call('select', ['id' => $leader, 'reason' => 'Withdrawn'], TRUE);
    $this->call('select', ['id' => $leader === 'C' ? $other : 'C', 'reason' => 'Still eligible']);
    self::assertSame('delivery', $this->state()['stage']);
  }

  /**
   * Tests the installed entry point as a process in a clean directory.
   */
  public function testIdentityCommand(): void {
    $command = [PHP_BINARY, __DIR__ . '/../../skills/brand-identity/scripts/brand.php', 'init'];
    $process = proc_open($command, [['pipe', 'r'], ['pipe', 'w'], STDERR], $pipes);
    fwrite($pipes[0], '{"mode":"identity","name":"Clear","brief":"Private"}');
    fclose($pipes[0]);
    $result = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    self::assertSame(0, proc_close($process));
    self::assertSame('identity', json_decode($result, TRUE)['stage']);
    self::assertSame('Clear', $this->state()['name']);
    self::assertStringContainsString('Usage', $this->call('--help'));
  }

  /**
   * Tests a fixed name and missing images in the PHP process.
   */
  public function testIdentity(): void {
    $state = Project::apply([], 'init', ['mode' => 'identity', 'name' => 'Clear', 'brief' => 'Private']);
    self::assertSame('identity', $state['stage']);
    $this->expectException(InvalidArgumentException::class);
    Project::file('nonexistent.png');
  }

}
