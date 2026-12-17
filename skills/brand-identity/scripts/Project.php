<?php

declare(strict_types=1);

namespace BrandIdentity;

require_once __DIR__ . '/Review.php';

/**
 * Applies one validated operation to a private, versioned project.
 */
final class Project {

  /**
   * Validates a required text value.
   */
  public static function text(mixed $value): string {
    Review::check(is_string($value) && trim($value) !== '', 'Expected nonempty text.');
    return $value;
  }

  /**
   * Only accept portable identifiers without path components.
   */
  private static function id(mixed $value): string {
    Review::check((bool) preg_match('/^[a-zA-Z][a-zA-Z0-9_-]{0,63}$/D', self::text($value)), 'Invalid identifier.');
    return $value;
  }

  /**
   * Loads a project-local input without traversing outside the working folder.
   */
  public static function file(string $path): string {
    $real = realpath($path);
    $reserved = ['.brand.json', '.brand.lock'];
    Review::check($real && str_starts_with($real, getcwd() . DIRECTORY_SEPARATOR) && !in_array(basename($real), $reserved, TRUE) && is_file($real) && is_readable($real) && filesize($real) > 0, 'Missing, empty or external project file.');
    return $real;
  }

  /**
   * Initializes an independent scoring history for a stage.
   */
  private static function start(array &$state, string $stage): void {
    $state['stage'] = $stage;
    $state[$stage] = [
      'weights' => Review::asset('rubrics')[$stage],
      'rounds' => [],
      'versions' => [],
      'anchors' => [],
      'decision' => 'start',
      'stale' => 0,
    ];
  }

  /**
   * Creates the project after the interview.
   */
  private static function create(array $data): array {
    $mode = $data['mode'] ?? '';
    Review::check(in_array($mode, ['naming', 'identity', 'combined'], TRUE), 'Choose naming, identity or combined.');
    $state = [
      'schema' => 1,
      'mode' => $mode,
      'brief' => self::text($data['brief'] ?? NULL),
      'limits' => Review::limits($data['limits'] ?? []),
      'checks' => $data['checks'] ?? [],
      'readers' => [],
      'exports' => [],
    ];
    Review::check(is_array($state['checks']), 'Invalid screening requirements.');
    foreach ($state['checks'] as $key => $mandatory) {
      self::id($key);
      Review::check(is_bool($mandatory), 'Check flags must be booleans.');
    }
    if ($mode === 'identity') {
      $state['name'] = self::text($data['name'] ?? NULL);
    }
    self::start($state, $mode === 'identity' ? 'identity' : 'naming');
    return $state;
  }

  /**
   * Registers immutable candidates and a fresh reader order per packet.
   */
  private static function openRound(array &$state, array $data): void {
    $stage = &$state[$state['stage']];
    Review::check(in_array($stage['decision'], ['start', 'reset', 'revise'], TRUE), 'Finish the existing round or select a winner.');
    $items = $data['items'] ?? [];
    $readers = $data['readers'] ?? [];
    Review::check(is_array($items) && count($items) >= 2 && !array_diff($stage['anchors'], array_keys($items)), 'Include at least two candidates and retain the anchors.');
    Review::check(!array_intersect_key($items, $stage['dropped'] ?? []), 'A withdrawn version cannot return.');
    Review::check(is_array($readers) && array_is_list($readers) && count($readers) === $state['limits']['readers'], 'Incorrect panel size.');
    $groups = $data['groups'] ?? [];
    Review::check(is_array($groups) && in_array(count($groups), [0, count($readers)], TRUE), 'Give every reader one group, or none.');
    $round = ['change' => self::text($data['change'] ?? NULL), 'panel' => []];
    foreach ($items as $id => $value) {
      self::id($id);
      $value = self::text($value);
      if ($state['stage'] === 'identity') {
        $path = self::file($value);
        Review::check((getimagesize($path)[2] ?? NULL) === IMAGETYPE_PNG, 'Supply a PNG proof.');
        $value = 'data:image/png;base64,' . base64_encode(file_get_contents($path));
      }
      $hash = hash('sha256', $value);
      $previous = $stage['versions'][$id] ?? $hash;
      Review::check($previous === $hash && !in_array($hash, $round['items'] ?? [], TRUE) && (!in_array($hash, $stage['versions'], TRUE) || isset($stage['versions'][$id])), 'Reuse identical IDs and give revisions new IDs.');
      $stage['versions'][$id] = $hash;
      $round['items'][$id] = $hash;
      $stage['stimuli'][$id] = $value;
    }
    $order = array_keys($items);
    shuffle($order);
    foreach ($readers as $reader) {
      self::id($reader);
      Review::check(!isset($state['readers'][$reader]), 'Use a fresh reviewer ID.');
      $state['readers'][$reader] = TRUE;
      $round['panel'][$reader] = ['order' => $order];
      if ($groups) {
        $round['panel'][$reader]['group'] = self::id($groups[$reader] ?? NULL);
      }
      $order[] = array_shift($order);
    }
    $stage['rounds'][] = $round;
    $stage['decision'] = 'review';
  }

  /**
   * Returns one private reader record in the current round.
   */
  public static function &reader(array &$stage, array $data): array {
    $index = count($stage['rounds']) - 1;
    $id = self::id($data['reader'] ?? NULL);
    Review::check(isset($stage['rounds'][$index]['panel'][$id]), 'Unknown reader in this round.');
    return $stage['rounds'][$index]['panel'][$id];
  }

  /**
   * Saves first impressions or subsequent informed grades in display order.
   */
  private static function record(array &$state, string $op, array $data): void {
    $stage = &$state[$state['stage']];
    $reader = &self::reader($stage, $data);
    Review::check(!isset($reader[$op]) && ($op === 'blind' || isset($reader['blind'])), 'Record blind then fit once each.');
    $rows = $data['rows'] ?? [];
    Review::keys($rows, $reader['order']);
    Review::check(array_is_list($rows), 'Expected a list in card order.');
    foreach ($rows as $index => $row) {
      Review::check(($row['number'] ?? NULL) === $index + 1, 'Return each numbered card in display order.');
      if ($op === 'blind') {
        Review::check(array_is_list($row['answers'] ?? []), 'Answers must be a list.');
        Review::keys($row['answers'] ?? [], Review::asset('questions'));
        $reader['blind'][] = array_map(self::text(...), $row['answers']);
      }
      else {
        $reader['fit'][] = [
          'grades' => $row['grades'],
          'points' => Review::points($row['grades'] ?? [], $stage['weights']),
          'note' => self::text($row['note'] ?? NULL),
        ];
      }
    }
    if ($op === 'fit') {
      Review::finish($stage, $state['limits']);
    }
  }

  /**
   * Records dated evidence without destroying earlier checks.
   */
  private static function evidence(array &$state, array $data): void {
    $id = self::id($data['id'] ?? NULL);
    $key = self::id($data['check'] ?? NULL);
    Review::check($state['stage'] === 'naming' && isset($state['naming']['versions'][$id], $state['checks'][$key]), 'Unknown naming check or version.');
    $result = $data['result'] ?? '';
    Review::check(in_array($result, ['pass', 'fail', 'unknown'], TRUE), 'Invalid result.');
    $entry = ['result' => $result];
    foreach (['source', 'market', 'date', 'note'] as $field) {
      $entry[$field] = self::text($data[$field] ?? NULL);
    }
    $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $entry['date']);
    Review::check($date && $date->format('Y-m-d') === $entry['date'], 'Expected a calendar date in YYYY-MM-DD format.');
    $state['naming']['evidence'][$id][$key][] = $entry;
  }

  /**
   * Withdraws a version between panels after a veto or a confirmed conflict.
   */
  private static function drop(array &$state, array $data): void {
    $stage = &$state[$state['stage']];
    $id = self::id($data['id'] ?? NULL);
    Review::check($stage['decision'] !== 'review' && isset($stage['versions'][$id]) && !isset($stage['dropped'][$id]), 'Withdraw a reviewed version once, between panels.');
    $stage['dropped'][$id] = self::text($data['reason'] ?? NULL);
    Review::withdraw($stage, $id, $state['limits']);
  }

  /**
   * Keeps pending requirements distinct from explicit conflicts.
   */
  public static function blockers(array $state, string $id): array {
    $blocked = [];
    Review::check(is_array($state['checks']), 'Invalid screening requirements.');
    foreach ($state['checks'] as $key => $required) {
      $history = $state['naming']['evidence'][$id][$key] ?? [];
      $result = $history ? end($history)['result'] : 'missing';
      if ($required && $result !== 'pass') {
        $blocked[$key] = $result;
      }
    }
    return $blocked;
  }

  /**
   * Closes a stage only after review and mandatory verification.
   */
  private static function select(array &$state, array $data): void {
    $stage = &$state[$state['stage']];
    $id = self::id($data['id'] ?? NULL);
    Review::check(in_array($stage['decision'], ['confirmed', 'limit', 'stagnation'], TRUE) && isset($stage['versions'][$id]) && !isset($stage['dropped'][$id]), 'Choose a reviewed version that was not withdrawn, after the stopping rule.');
    $naming = $state['stage'] === 'naming';
    Review::check(!$naming || !self::blockers($state, $id), 'Mandatory checks unresolved or failed. Save shortlist and evidence before continuing.');
    $stage['winner'] = $id;
    $stage['reason'] = self::text($data['reason'] ?? NULL);
    if ($naming) {
      $state['name'] = $stage['stimuli'][$id];
    }
    if ($naming && $state['mode'] === 'combined') {
      self::start($state, 'identity');
    }
    else {
      $state['stage'] = 'delivery';
    }
  }

  /**
   * Records verified files and pending formats independently.
   */
  private static function delivery(array &$state, array $data): void {
    $key = self::id($data['id'] ?? NULL);
    $status = $data['status'] ?? '';
    Review::check(in_array($status, ['complete', 'partial', 'pending'], TRUE), 'Invalid export status.');
    $entry = ['status' => $status];
    if ($status !== 'pending') {
      $entry['path'] = self::text($data['path'] ?? NULL);
      $entry['sha256'] = hash_file('sha256', self::file($entry['path']));
    }
    if ($status !== 'complete') {
      $entry['resume'] = self::text($data['resume'] ?? NULL);
    }
    $state['exports'][$key] = $entry;
  }

  /**
   * Applies an action to a copy. Invalid operations never change saved state.
   */
  public static function apply(array $state, string $op, array $data): array {
    if ($op === 'init') {
      Review::check(!$state, 'Project already exists.');
      return self::create($data);
    }
    Review::check($state && ($state['stage'] !== 'delivery' || $op === 'export'), 'Initialize a project or resume exports.');
    match ($op) {
      'round' => self::openRound($state, $data),
      'blind', 'fit' => self::record($state, $op, $data),
      'check' => self::evidence($state, $data),
      'drop' => self::drop($state, $data),
      'select' => self::select($state, $data),
      'export' => self::delivery($state, $data),
      default => throw new \InvalidArgumentException('Unknown command.'),
    };
    return $state;
  }

}
