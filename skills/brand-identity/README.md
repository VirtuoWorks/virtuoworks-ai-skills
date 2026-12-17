# Brand identity

Use one interview to guide naming, visual design or both. The agent explores competing directions, records independent feedback and packages the strongest eligible result. A score measures reviewer judgment. It cannot establish demand, legal availability or trademark clearance.

## Install

```sh
npx skills add VirtuoWorks/virtuoworks-ai-skills --skill brand-identity
```

## Example requests

- “Name a neighborhood tool library. Check pronunciation in two languages and require an available local domain.”
- “Keep our bakery’s name. Develop a mark that works on a stamp, a shop sign and a paper bag.”
- “Name a calendar service and create a full identity. Give us accessible digital assets and a printable guide.”
- “Resume the review in my private project folder. Use the returned responses and retry pending exports.”

## Requirements

The PHP command needs PHP CLI 8.2 or later with standard JSON and image information functions. It uses no Composer packages. The agent needs a writable private project folder, access to the relevant registries and research sources, and isolated reviewers or returned packets. Use a browser for the offline participant exercise. Use available design and rendering tools for original artwork, PNG, PDF, motion and archives. Missing exports can resume independently.

Start in the project root for a local installation under `.agents/skills` and set an absolute path before moving into a private workspace.

```sh
BRAND="$PWD/.agents/skills/brand-identity/scripts/brand.php"
php "$BRAND" --help
```

See [the command guide](references/commands.md) for the full input contract. Treat the state file and command output as private. Share only the intended packet or approved delivery files.

## Files

| Path | Purpose |
| --- | --- |
| [SKILL.md](SKILL.md) and [agent metadata](agents/openai.yaml) | Route requests and describe the skill. |
| [Intake](references/intake.md) and [research](references/research.md) | Capture intent, evidence and constraints. |
| [Naming](references/naming.md) and [screening](references/screening.md) | Develop candidates and enforce requirements. |
| [Review](references/review.md) and [visual design](references/visual-identity.md) | Direct creative work and run fresh panels. |
| [Commands](references/commands.md) and [delivery](references/delivery.md) | Operate, resume and package projects. |
| [Entry point](scripts/brand.php) and [command handler](scripts/Command.php) | Read JSON and save checkpoints. |
| [Project](scripts/Project.php), [review](scripts/Review.php) and [report](scripts/Report.php) | Manage state, scores, packets and proofs. |
| [Questions](assets/questions.json) and [rubrics](assets/rubrics.json) | Define the blind interview and criterion weights. |
| [Participant page](assets/participant.html) and [guide layout](assets/guide.html) | Prepare offline comparisons and printable guidelines. |
