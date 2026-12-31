# Voice

Interface copy helps a person do something. Write the sentence a helpful person would say at that moment, then cut what the person does not need.

## Registers

Pick one register per product and keep it everywhere, including errors and e-mails.

| | Casual | Professional |
| --- | --- | --- |
| Suits | Games, consumer apps, hobbies, communities | Business tools, finance, health, administration, B2B |
| Address in French | tu | vous |
| Contractions in English | Yes, such as you’re, can’t, and we’ll | No. Write cannot, do not, and we will |
| Warmth | Playful, encouraging, light jokes where nothing is at stake | Calm, courteous, precise |
| Humor | In success messages, empty states, and onboarding. Never in errors that cost the person something | None |
| Exclamation marks | One, for a real celebration | Rarely |

Both registers use complete sentences with a verb. Labels are the exception: buttons, field labels, column headers, tabs, menu items, and status names stay short noun or verb phrases. A title or heading can be a short phrase or a sentence. It never ends with a full stop and is never a slogan.

Casual does not mean sloppy. A casual string still has correct grammar, spelling, and typography.

## Remove AI cadence

Machine-written copy has a recognizable rhythm. Rewrite each of these patterns as an ordinary sentence.

| Pattern | Instead of | Write |
| --- | --- | --- |
| Slogan or aphorism | Your files. Your rules. | You decide who can open your files. |
| “No X, no Y” fragments | No setup, no waiting. | You can start right away. There’s nothing to install. |
| Triad for effect | Fast. Simple. Secure. | Uploads finish in seconds. Only the people you invite can see them. |
| Colon as a drumroll | One thing left: your password. | Choose a password to finish. |
| Trailing complement after a comma | Back up your photos, automatically. | We back up your photos automatically every night. |
| Deadpan one-word outcome | Done. | Your profile is up to date. |
| Software that thinks or decides | The app decided to pause syncing. | Syncing is paused because your storage is full. |
| Passive that hides the actor | The file could not be uploaded. | We couldn’t upload the file because it’s over 20 MB. |
| “Not just X, it’s Y” | It’s not just a calendar, it’s your week. | See your meetings and tasks for the week in one place. |
| Hype and filler | Seamlessly unleash your productivity. | See all your tasks for the week on one screen. |
| Purpose before the action | To call it yourself, type /help and your request. | Type `/help` and your request to use the command. |
| One fact split into a description and an add-on clause | Each plan is a folder in your account, and you share each one on its own. | You share each plan on its own from its folder in your account. |
| Dash used as a pause | Your trial ends soon — upgrade now. | Your trial ends on 12 March. Upgrade to keep your projects. |

A short sentence is fine. A string of clipped fragments is not. Read the copy aloud. If it sounds like a trailer voice-over, rewrite it.

## Say it to the person

These rules apply to both languages. The rules inspired by the norms are in [English](english.md#simplified-technical-english) and [French](french.md#langage-clair).

- Address the reader as “you” (tu or vous in French). Use “we” for the company only when it helps, such as in an apology or a promise you can keep.
- Lead with what matters to the person, then the detail.
- Start an instruction with the action and end it with its purpose: “Type `/help` to see the commands”, not “To see the commands, type `/help`”.
- State one fact once, in one clause. Do not describe an item in one clause and add what the person does with it in a second clause joined by “and you”.
- Use active verbs and name the actor.
- Prefer positive instructions: say what to do rather than what not to do.
- Put one idea in each sentence. Two short sentences beat one long one. Vary their openings and link related ideas, so that short sentences do not become clipped fragments.

## Remove model leakage

The interface must use the words the person uses, never the words of the code or the database.

- Replace internal entity names with what the person sees. A “player record” is the person’s profile. A “session token” is their sign-in.
- Never show IDs, UUIDs, error codes, stack traces, or framework names, except an error code the person may need to quote to support. Show a readable label instead.
- Avoid developer terms such as fetch, sync, instantiate, or payload, unless the audience is developers.
- Name one concept with one term everywhere. Keep a glossary when several strings share a term.

## Facts and claims

- Never invent a feature, a number, a testimonial, a guarantee, or a deadline.
- Keep every fact in a rewrite: amounts, limits, dates, conditions, legal and privacy statements, and safety warnings.
- State the tax basis next to a price, such as “excl. VAT” or “HT”.
- Keep units consistent and unambiguous.
- Spell out an abbreviation unless the audience uses it every day.
- Label sample data as an example when a person could mistake it for real data.
