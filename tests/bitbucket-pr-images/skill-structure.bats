#!/usr/bin/env bats

setup() {
  REPO_ROOT="$(cd "$BATS_TEST_DIRNAME/../.." && pwd)"
  SKILL_DIR="$REPO_ROOT/skills/bitbucket-pr-images"
}

strip_code_fences() {
  awk '
    /^```/ { in_fence = !in_fence; next }
    !in_fence { print }
  ' "$1"
}

extract_first_bash_block() {
  awk '
    /^```bash[[:space:]]*$/ { in_block = 1; next }
    in_block && /^```[[:space:]]*$/ { exit }
    in_block { print }
  ' "$1"
}

heading_slugs() {
  strip_code_fences "$1" | awk '
    /^#{1,6}[[:space:]]+/ {
      sub(/^#{1,6}[[:space:]]+/, "")
      s = tolower($0)
      gsub(/[^a-z0-9_[:space:]-]/, "", s)
      gsub(/[[:space:]]+/, "-", s)
      print s
    }
  '
}

extract_relative_links() {
  strip_code_fences "$1" | awk '
    {
      line = $0
      while (match(line, /\]\([^)]+\)/)) {
        target = substr(line, RSTART + 2, RLENGTH - 3)
        if (target !~ /^https?:\/\// && target !~ /^#/) {
          print target
        }
        line = substr(line, RSTART + RLENGTH)
      }
    }
  '
}

write_stub_twg() {
  local target="$1"
  mkdir -p "$(dirname "$target")"
  cat > "$target" <<'EOF'
#!/usr/bin/env bash
printf '{"defaults":"%s","args":"%s","data":{"bitbucket":{"ok":true,"status":"valid"}}}\n' \
  "${TWG_AGENT_DEFAULTS:-}" "$*"
EOF
  chmod +x "$target"
}

@test "SKILL.md frontmatter matches directory and author rules" {
  local skill="$SKILL_DIR/SKILL.md"
  local frontmatter
  frontmatter="$(awk '
    NR == 1 && /^---$/ { in_fm = 1; next }
    in_fm && /^---$/ { exit }
    in_fm { print }
  ' "$skill")"

  [ -n "$frontmatter" ]
  printf '%s\n' "$frontmatter" | grep -Fxq 'name: bitbucket-pr-images'
  printf '%s\n' "$frontmatter" | grep -Eq '^description: [[:graph:]]'
  printf '%s\n' "$frontmatter" | grep -Eq '^compatibility: [[:graph:]]'
  printf '%s\n' "$frontmatter" | awk '
    /^metadata:[[:space:]]*$/ { seen = 1; next }
    seen && /^  author: VirtuoWorks[[:space:]]*$/ { ok = 1; exit }
    END { exit ok ? 0 : 1 }
  '
}

@test "agents/openai.yaml defines display_name and short_description" {
  local meta="$SKILL_DIR/agents/openai.yaml"
  [ -f "$meta" ]
  grep -Eq '^interface:[[:space:]]*$' "$meta"
  grep -Eq '^  display_name: "[^"]+"[[:space:]]*$' "$meta"
  grep -Eq '^  short_description: "[^"]+"[[:space:]]*$' "$meta"
}

@test "skill README.md documents install command and contents" {
  local readme="$SKILL_DIR/README.md"
  [ -f "$readme" ]
  grep -Fq 'npx skills add VirtuoWorks/virtuoworks-ai-skills --skill bitbucket-pr-images' "$readme"
  grep -Fq '(SKILL.md)' "$readme"

  local ref
  for ref in "$SKILL_DIR"/references/*.md; do
    grep -Fq "(references/$(basename "$ref"))" "$readme"
  done
}

@test "SKILL.md links to every reference document" {
  local ref
  local count=0
  for ref in "$SKILL_DIR"/references/*.md; do
    count=$((count + 1))
    grep -Fq "references/$(basename "$ref")" "$SKILL_DIR/SKILL.md"
  done
  [ "$count" -gt 0 ]
}

@test "every relative Markdown link resolves to an existing file and anchor" {
  local doc link path anchor resolved doc_dir
  local checked=0

  for doc in \
    "$SKILL_DIR/SKILL.md" \
    "$SKILL_DIR/README.md" \
    "$SKILL_DIR/references/uploading.md" \
    "$SKILL_DIR/references/twg-setup.md"
  do
    doc_dir="$(dirname "$doc")"
    while IFS= read -r link; do
      [ -z "$link" ] && continue
      checked=$((checked + 1))
      path="${link%%#*}"
      anchor=""
      if [[ "$link" == *"#"* ]]; then
        anchor="${link#*#}"
      fi
      resolved="$doc_dir/$path"
      [ -f "$resolved" ]
      if [ -n "$anchor" ]; then
        heading_slugs "$resolved" | grep -Fxq "$anchor"
      fi
    done < <(extract_relative_links "$doc")
  done

  [ "$checked" -gt 0 ]
}

@test "references cover core workflow, formatting, cleanup, and setup commands" {
  local uploading="$SKILL_DIR/references/uploading.md"
  local setup_doc="$SKILL_DIR/references/twg-setup.md"
  local expected

  for expected in \
    'doctor -o json --output-summary none' \
    '--mode agent' \
    '{{image}}' \
    '{{image:2}}' \
    'twg bb pull-requests create' \
    'twg bb pull-requests update' \
    'twg bb pull-requests comment create' \
    '{: data-width=' \
    '.summary.html' \
    'DELETE https://api.bitbucket.org/2.0/repositories/<workspace>/<repo>/downloads/<filename>'
  do
    grep -Fq -- "$expected" "$uploading"
  done

  for expected in \
    'twg setup' \
    'twg setup bitbucket' \
    'twg doctor' \
    'Standard' \
    'Premium'
  do
    grep -Fq -- "$expected" "$setup_doc"
  done
}

@test "Bitbucket URLs only use placeholder workspace and repository names" {
  local doc url
  local found=0

  for doc in \
    "$SKILL_DIR/SKILL.md" \
    "$SKILL_DIR/README.md" \
    "$SKILL_DIR/references/uploading.md" \
    "$SKILL_DIR/references/twg-setup.md"
  do
    while IFS= read -r url; do
      [ -z "$url" ] && continue
      found=$((found + 1))
      [[ "$url" == *"<workspace>/<repo>"* ]]
    done < <(grep -Eo 'https://(api\.)?bitbucket\.org/[^[:space:])'\''`"]+' "$doc" || true)
  done

  [ "$found" -gt 0 ]
}

@test "extracted preflight bash snippet passes ShellCheck" {
  if ! command -v shellcheck >/dev/null 2>&1; then
    [ -z "${CI:-}" ]
    skip "shellcheck is not installed on PATH"
  fi

  local script="$BATS_TEST_TMPDIR/preflight.sh"
  {
    printf '%s\n' '#!/usr/bin/env bash'
    extract_first_bash_block "$SKILL_DIR/references/uploading.md"
  } > "$script"

  run shellcheck "$script"
  [ "$status" -eq 0 ]
}

@test "preflight snippet runs twg from PATH with agent defaults" {
  local script="$BATS_TEST_TMPDIR/preflight.sh"
  local fake_bin="$BATS_TEST_TMPDIR/bin"
  local fake_home="$BATS_TEST_TMPDIR/home"

  mkdir -p "$fake_home"
  write_stub_twg "$fake_bin/twg"
  extract_first_bash_block "$SKILL_DIR/references/uploading.md" > "$script"

  run env -i HOME="$fake_home" PATH="$fake_bin:/usr/bin:/bin" bash "$script"
  [ "$status" -eq 0 ]
  [[ "$output" == *'"defaults":"1"'* ]]
  [[ "$output" == *'"args":"doctor -o json --output-summary none"'* ]]
  [[ "$output" == *'"ok":true'* ]]
}

@test "preflight snippet falls back to ~/.local/bin/twg when not on PATH" {
  local script="$BATS_TEST_TMPDIR/preflight.sh"
  local fake_home="$BATS_TEST_TMPDIR/home"

  write_stub_twg "$fake_home/.local/bin/twg"
  extract_first_bash_block "$SKILL_DIR/references/uploading.md" > "$script"

  run env -i HOME="$fake_home" PATH="/usr/bin:/bin" bash "$script"
  [ "$status" -eq 0 ]
  [[ "$output" == *'"defaults":"1"'* ]]
  [[ "$output" == *'"args":"doctor -o json --output-summary none"'* ]]
}

@test "preflight snippet exits non-zero cleanly when twg is missing" {
  local script="$BATS_TEST_TMPDIR/preflight.sh"
  local fake_home="$BATS_TEST_TMPDIR/empty-home"

  mkdir -p "$fake_home"
  extract_first_bash_block "$SKILL_DIR/references/uploading.md" > "$script"

  run env -i HOME="$fake_home" PATH="/usr/bin:/bin" bash "$script"
  [ "$status" -ne 0 ]
  [ -z "$output" ]
}
