#!/usr/bin/env bats

setup() {
  root="$(cd "$BATS_TEST_DIRNAME/../.." && pwd)"
  skill="$root/skills/brand-identity"
  cd "$skill" || return 1
}

@test "agent metadata, catalog and instructions agree" {
  grep -Fxq "name: ${skill##*/}" SKILL.md
  grep -Eq '^description: .+' SKILL.md
  grep -Eq '^compatibility: .+' SKILL.md
  grep -Fxq '  author: VirtuoWorks' SKILL.md
  grep -Eq 'display_name: .+' agents/openai.yaml
  grep -Eq 'short_description: .+' agents/openai.yaml
  grep -Fq 'skills/brand-identity/README.md' "$root/README.md"
  grep -Fq -- '--skill brand-identity' README.md
  grep -Fq '## Requirements' README.md
}

@test "every reference is reachable and local links resolve" {
  for ref in references/*.md; do
    grep -Fq "($ref)" SKILL.md
  done
  for doc in ./*.md references/*.md; do
    while read -r target; do
      case "$target" in
        http*|mailto:*) continue ;;
      esac
      file="${target%%#*}"
      path="$(dirname "$doc")/${file:-${doc##*/}}"
      [ -f "$path" ]
      if [[ "$target" == *'#'* ]]; then
        grep '^#' "$path" | sed -E 's/^#+ +//;s/ +/-/g' | tr '[:upper:]' '[:lower:]' | grep -Fxq "${target#*#}"
      fi
    done < <(grep -oE '\]\([^)]+\)' "$doc" | cut -c3- | tr -d ')')
  done
}

@test "published layouts contain the expected slots" {
  grep -Fq '{{primary}}' assets/guide.html
  grep -Fq '{{first}}' assets/participant.html
  grep -Fq '{{cards}}' assets/participant.html
  grep -Fq 'animation:hide 0s 3s forwards' assets/participant.html
  grep -Fq '@page{size:A4' assets/guide.html
}

@test "preflight distinguishes missing optional tools from missing PHP" {
  sandbox="$BATS_TEST_TMPDIR/bin"
  mkdir "$sandbox"
  awk '/^```sh$/ {take=1; next} /^```$/ {take=0} take' references/commands.md > "$sandbox/check.sh"
  run env PATH="$sandbox" /bin/sh "$sandbox/check.sh"
  [ "$status" -eq 1 ]
  [[ "$output" == *"PHP CLI unavailable"* ]]
  ln -s /bin/true "$sandbox/php"
  ln -s /bin/true "$sandbox/inkscape"
  run env PATH="$sandbox" /bin/sh "$sandbox/check.sh"
  [ "$status" -eq 0 ]
  [[ "$output" == *"inkscape available"* ]]
  [[ "$output" == *"chromium unavailable"* ]]
}
