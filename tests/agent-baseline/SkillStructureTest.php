<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Checks that the skill's files agree with each other.
 */
final class SkillStructureTest extends TestCase {

  private const SKILL = __DIR__ . '/../../skills/agent-baseline';

  private const RULES = ['agent-behavior', 'plan-constraints', 'version-pinning'];

  private const TARGET_FIELDS = [
    'Detect',
    'AGENTS.md',
    'Rule files',
    'Always-on wrapper',
    'Pointer',
    'Limits',
    'Source',
    'Checked',
  ];

  /**
   * Checks that the skill name matches its directory.
   */
  public function testNameMatchesDirectory(): void {
    $skill = $this->read('SKILL.md');
    $this->assertMatchesRegularExpression('/\A---\nname: agent-baseline\n/', $skill);
    $this->assertStringContainsString("metadata:\n  author: VirtuoWorks\n", $skill);
  }

  /**
   * Checks that every relative link in the skill resolves to a file.
   */
  #[DataProvider('documents')]
  public function testLinksResolve(string $document): void {
    preg_match_all('/\]\((?!https?:)([^)#]+)\)/', $this->read($document), $matches);
    foreach ($matches[1] as $link) {
      $this->assertFileExists(self::SKILL . '/' . dirname($document) . '/' . $link, $document);
    }
    $this->addToAssertionCount(1);
  }

  /**
   * Checks that every asset path named in the references exists.
   */
  #[DataProvider('documents')]
  public function testAssetsExist(string $document): void {
    preg_match_all('/`(assets\/[^`]+)`/', $this->read($document), $matches);
    foreach ($matches[1] as $asset) {
      $this->assertFileExists(self::SKILL . '/' . $asset, $document);
    }
    $this->addToAssertionCount(1);
  }

  /**
   * Lists the skill's documents.
   */
  public static function documents(): array {
    return [
      ['SKILL.md'],
      ['references/installing.md'],
      ['references/targets.md'],
      ['references/customizing.md'],
    ];
  }

  /**
   * Checks that each rule asset carries a description and nothing else.
   */
  #[DataProvider('rules')]
  public function testRuleAssetFrontmatter(string $rule): void {
    $asset = $this->read('assets/rules/' . $rule . '.md');
    $this->assertMatchesRegularExpression('/\A---\ndescription: \S[^\n]+\n---\n\n# /', $asset);
    $this->assertStringContainsString('`' . $rule . '`', $this->read('references/installing.md'));
  }

  /**
   * Lists the rule sets.
   */
  public static function rules(): array {
    return array_map(static fn (string $rule): array => [$rule], self::RULES);
  }

  /**
   * Checks that the assets name no single agent.
   */
  public function testAssetsAreToolNeutral(): void {
    $assets = ['assets/AGENTS.template.md', 'assets/rules/agent-behavior.md', 'assets/rules/version-pinning.md'];
    foreach ($assets as $asset) {
      $this->assertDoesNotMatchRegularExpression('/cursor|claude|codex|copilot|gemini/i', $this->read($asset), $asset);
    }
  }

  /**
   * Checks that every target documents each field and cites its source.
   */
  public function testTargetsAreComplete(): void {
    $sections = preg_split('/^## /m', $this->read('references/targets.md'));
    array_shift($sections);
    $targets = [];
    foreach ($sections as $section) {
      $name = strtok($section, "\n");
      if (!str_contains($section, '- **Detect:**')) {
        continue;
      }
      $targets[] = $name;
      foreach (self::TARGET_FIELDS as $field) {
        $this->assertStringContainsString('- **' . $field . ':**', $section, $name);
      }
      $this->assertMatchesRegularExpression('/- \*\*Source:\*\* <https:\/\/\S+>\n/', $section, $name);
      $this->assertMatchesRegularExpression('/- \*\*Checked:\*\* \d{4}-\d{2}-\d{2}\n/', $section, $name);
    }
    foreach (['Cursor', 'Claude Code', 'Codex', 'Antigravity', 'Any other agent'] as $required) {
      $this->assertContains($required, $targets);
    }
  }

  /**
   * Reads a file of the skill.
   */
  private function read(string $path): string {
    return (string) file_get_contents(self::SKILL . '/' . $path);
  }

}
