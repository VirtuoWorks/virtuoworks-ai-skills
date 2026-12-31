# Audit

An audit reviews existing strings and reports findings. It never changes a file.

## Procedure

1. Find the strings: locale files, PO catalogues, and string literals in components and templates. Note which language is the source and which are translations.
2. Set the frame: language, register, audience, and surface, as [SKILL.md](../SKILL.md) describes. Read the project’s own style guide or glossary if one exists.
3. Run the checker on the locale files and keep its JSON report:

   ```sh
   php <skill-dir>/scripts/copy-check.php --format=json --register=vous <paths>
   ```

   Pass `--register=tu` or `--register=vous` for French whenever you know the register. Without it, the checker enforces the register most strings in each catalogue use, which can miss a break in a catalogue with few strings that address the reader.

4. Check every string in context against [voice](voice.md), [interface patterns](patterns.md), and the language reference, including its rules inspired by [ASD-STE100](english.md#simplified-technical-english) or [NF ISO 24495-1](french.md#langage-clair). Do not report a rule that the reference relaxes. Look for what the checker cannot see: AI cadence, calques, model leakage, unclear errors, wrong patterns for the component, register breaks in imperatives, and terms that vary for one concept.
5. Compare the languages. Each translation must say the same thing as its source, in natural wording for its language.
6. Reread the strings once as the primary reader, as [SKILL.md](../SKILL.md#verification) describes. Add a finding for each string that fails.
7. Write the report.

## Severity

| Severity | Meaning | Examples |
| --- | --- | --- |
| Blocker | The person may be misled or harmed, or a fact is wrong. | A translation that changes a price, a missing privacy fact, a button labelled OK that deletes data |
| Major | The person may get stuck, or the copy breaks the product’s voice. | A vague error, a register break, a calque, an internal term shown to users, a sentence so long that the reader loses the instruction |
| Minor | The copy works but needs polish. | Typography, a doubled space, a weak verb, a break of a norm’s rule that does not block understanding |

## Report

Write one section per file. In each section, put the checker findings in one table and the judgment calls in a second, so the reader can apply the checker findings without debate. Each row gives the key, the severity, the rule, the current text, and a proposed text.

```markdown
## src/locales/fr.json

| Key | Severity | Rule | Current | Proposed |
| --- | --- | --- | --- | --- |
| upload.error | Major | Vague error | Une erreur est survenue. | Nous n’avons pas pu envoyer le fichier, car il dépasse 20 Mo. |
```

End with a summary: the number of findings by severity, the terms that need a glossary decision, and the legal, pricing, or policy strings that need human review.
