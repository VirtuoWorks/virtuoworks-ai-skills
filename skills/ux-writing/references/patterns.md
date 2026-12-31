# Interface patterns

Each component has its own job. Write each string for that job, in the product’s register. French examples use tu for the casual register and vous for the professional one. English examples with contractions are casual. In the professional register, write the full form: We could not save your changes.

## Buttons and links

- Start with a verb that names the result: Save changes, Send invite, Download invoice.
- Match the button to the question or title above it. A dialog titled “Delete this project?” has a button that says Delete project.
- Avoid OK, Yes, Submit, and Click here. Link text says where the link goes.
- Use sentence case and no final punctuation.

| English | French (tu) | French (vous) |
| --- | --- | --- |
| Save changes | Enregistrer | Enregistrer les modifications |
| Invite a friend | Inviter un ami | Inviter un collaborateur |

## Labels, placeholders, and help text

- A label is a noun phrase: Email address, Delivery date.
- A placeholder shows the expected format or what the search matches. It never replaces the label.
- Help text is a full sentence that explains why or how: We send the receipt to this address.

## Errors

An error says what happened and what the person can do next, in that order. It never blames the person.

| Instead of | Write |
| --- | --- |
| Invalid input. | Enter a date after today. |
| Something went wrong. | We couldn’t save your changes. Check your connection and try again. |
| Une erreur est survenue. | Nous n’avons pas pu enregistrer vos modifications. Vérifiez votre connexion, puis réessayez. |

- Place a field error next to the field and name the field.
- Keep the error’s facts. A size limit, a date, or an attempt count must appear in the message.
- In a casual product, stay kind but serious when the person loses something.

## Empty states

An empty state explains what will appear here and how to start.

| Instead of | Write |
| --- | --- |
| No items. | Your saved searches will appear here. Save a search to find it again in one tap. |
| Aucun élément. | Tes recherches enregistrées s’afficheront ici. Enregistre une recherche pour la retrouver en un geste. |

## Confirmations and destructive actions

- Ask about the action, not about the person’s certainty: Delete 3 photos?
- State the consequence, especially what cannot be undone: You can’t restore them afterwards.
- The confirm button repeats the action: Delete photos. The cancel button says Cancel or Keep photos.

## Success and progress

- Confirm the result in a full sentence: Your invoice is on its way to you.
- Skip “successfully”. The confirmation already says it worked.
- Celebrate only real milestones. A casual product can be playful here.
- In a progress message, say what is happening and, when you know it, how long it takes.

## Status and state screens

- Say where things stand before offering an action: Your account is waiting for approval. We’ll e-mail you within two working days.
- A not-found or access-denied page gives the reason, then a way back.
- A step counter lists the missing steps rather than only their number.

## Notifications and e-mails

- The subject or title says what changed: Paul commented on your report.
- The body says who did what, the before and after when it matters, the link, and how to stop these messages.
- Push notifications are short full sentences. They never pressure or guilt the person.

## Permissions and privacy prompts

- Explain why the app needs the permission and what happens if the person says no, before the system prompt appears.
- Name the benefit in the person’s terms: Allow camera access to scan the code on your ticket.
- Keep every privacy fact the legal text states. Do not soften or summarize it into something different.

## One-time values

- When a secret or code is shown only once, say so in a full sentence: Copy this key now. You won’t be able to see it again.
- A copy button changes to Copied for a moment. Its accessible name says what it copies.

## Legal, privacy, and pricing text

Correct only spelling, agreement, typography, and punctuation that keeps the meaning. Do not reword a clause, a price condition, a consent text, or an age requirement. Flag unclear passages for a human reviewer.

## Accessibility

- Give icon buttons an accessible name that says the action: Close dialog.
- Write link text that makes sense out of context.
- Do not rely on color, position, or shape alone. Write “the Save button”, not “the green button”.
- Keep screen-reader announcements short and polite.
