# Setting up `twg` for Bitbucket Cloud

Use this reference only when `twg` is missing or `twg doctor` reports an authentication problem. Always give install and authentication commands to the user to run in their own terminal; never run interactive setup or login flows from an agent shell.

## 1. Install `twg`

### macOS / Linux

```bash
curl -fsSL --retry 2 https://teamwork-graph.atlassian.com/cli/install | bash
```

Default binary path: `$HOME/.local/bin/twg`.

### Windows (PowerShell)

```powershell
curl.exe -fsSL https://teamwork-graph.atlassian.com/cli/install.ps1 -o "$env:TEMP\twg-install.ps1"
powershell -ExecutionPolicy Bypass -File "$env:TEMP\twg-install.ps1"
```

Default binary path: `$env:LOCALAPPDATA\Programs\twg\bin\twg.exe`.

## 2. Authenticate to Atlassian and Bitbucket Cloud

Run initial setup (if never configured):

```bash
twg setup
```

Configure or refresh the Bitbucket Cloud token:

```bash
twg setup bitbucket
```

Re-mint an existing Bitbucket token when it is expired or missing repository write scope (needed for Bitbucket Downloads):

```bash
twg setup bitbucket --force
```

## 3. Verify

Run this check after the user completes setup in their terminal:

```bash
TWG_AGENT_DEFAULTS=1 twg doctor -o json --output-summary none
```

Confirm `.data.bitbucket.ok` is `true` and `.data.bitbucket.status` is `"valid"`.

## 4. Bitbucket Cloud prerequisites

- The workspace must be on a **Standard** or **Premium** Bitbucket Cloud plan (Free plans disable Repository Downloads uploads).
- The authenticated Bitbucket user or token must have permission to write to Repository Downloads (`repository:write` / `write:repository:bitbucket`) and create or update pull requests (`pullrequest:write` / `write:pullrequest:bitbucket`).
