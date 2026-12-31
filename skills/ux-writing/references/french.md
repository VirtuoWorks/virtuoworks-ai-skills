# French

Write the French that people in France say and read. Never translate an English sentence word for word. Start from what the person must understand, then write it in French.

## Langage clair

Write directly in a style inspired by [NF ISO 24495-1](https://www.boutique.afnor.org/en-gb/standard/nf-iso-244951/plain-language-part-1-governing-principles-and-guidelines/fa205143/414454), the French edition of the ISO plain language standard. These rules paraphrase its four principles and adapt them to interface copy.

### Always apply

**Pertinent: the reader gets what they need.**

1. Identify the primary reader and what they already know.
2. Identify their purpose: finish a task, decide, or understand.
3. Identify their context: device, time available, and state of mind.
4. Keep only the content that serves this purpose.

**Repérable: the reader finds it easily.**

5. Order the information for the reader, with what matters most first: Votre paiement a été refusé. Vérifiez la date d’expiration de votre carte.
6. Write headings that announce what follows: Modifier votre adresse, not Informations.

**Compréhensible: the reader understands it easily.**

7. Choose familiar words, and explain a technical term that you must keep.
8. Write clear sentences with one idea each and the verb close to its subject.
9. Write concise sentences: Choisissez une date, not Veuillez procéder à la sélection d’une date.
10. Write short paragraphs with one topic each.
11. Keep a respectful tone that neither blames nor patronizes.
12. Keep the text cohesive: one term per concept, and explicit links such as car, donc, or puis.

**Utilisable: the reader can act on it.**

13. Evaluate the text while you draft it, then reread it once as the primary reader, as [SKILL.md](../SKILL.md#verification) describes.

Aim for 20 words per sentence and never exceed 30. These are house limits, not limits of the norm, which puts the reader’s success before readability measures.

### Relaxed for interface copy

| Guideline of the norm | What to do here |
| --- | --- |
| Choose the type of document | The component is already chosen. Follow its [pattern](patterns.md). |
| Use information design | The design system decides. Report a layout that hides the message. |
| Separate supplementary information | Use help text or a link when the component offers one. |
| Consider images and multimedia | Leave them to the design. |
| Evaluate with readers | The agent’s single reread replaces it. |
| Keep evaluating after release | Leave it to the product team. |

## Tu or vous

- Casual products use “tu”. Professional products use “vous”. Choose once and apply the register to every string, including errors, e-mails, and legal summaries.
- Check for the forms that reveal a register: ton, ta, tes, toi, te for tu; votre, vos for vous.
- Imperatives follow the register too: Enregistre for tu, Enregistrez for vous.

## Calques to avoid

| Calque | Write instead |
| --- | --- |
| Sauver un fichier | Enregistrer un fichier |
| Ce format est supporté | Ce format est pris en charge |
| Adresser un problème | Traiter ou résoudre un problème |
| Initier un transfert | Lancer ou démarrer un transfert |
| Un service digital | Un service numérique |
| Ça fait du sens | Ça a du sens |
| Être en charge de | Être chargé de, s’occuper de |
| Réaliser que | Se rendre compte que |
| Un rendu consistant | Un rendu cohérent |
| Éditer un profil | Modifier un profil |

Interface terms also have settled French names, such as Paramètres, Se déconnecter, or Mot de passe oublié. Use the vocabulary of the platform the app runs on. Check how similar French apps name the same thing.

## Sentence shape

- Write complete sentences with a conjugated verb, except for labels.
- Name the actor when it helps: Nous n’avons pas pu envoyer le message.
- Never leave a bare participle as a whole message. Write Le document a été publié rather than Document publié.
- Avoid infinitive instructions in sentences addressed to the reader. Use the imperative of the chosen register: Vérifie ton adresse or Vérifiez votre adresse.
- Avoid the AI cadence described in [voice](voice.md). Slogans, triads, and colon drumrolls sound even stranger in French.

## Typography

| Element | Rule | Example |
| --- | --- | --- |
| ; ! ? | Narrow no-break space (U+202F) before | Prêt ? |
| : | No-break space (U+00A0) before | Total : 12 € |
| « » | No-break space inside | « Brouillon » |
| Apostrophe | ’ | l’aide |
| Ellipsis | … | Chargement… |
| Capitals | Accented: É, À, Ç | État du compte |
| Titles and buttons | Capital on the first word only | Créer un dossier |

Never put a space before a comma or a full stop. Never use English quotes “ ” in French text.

## Numbers, amounts, and dates

- Write amounts with a narrow no-break space between thousands and a decimal comma: 1 234,50 €.
- Put a no-break space between the number and the currency or unit: 12 €, 20 Mo.
- State the tax basis: 12 € HT or 14,40 € TTC.
- Write dates as 4 mars 2027. Use one time format throughout: 14 h 30 or 14:30.
- Use French units: Mo, Go, ko.

## Inclusive phrasing

Prefer epicene words and turns of phrase over the point médian, which screen readers read badly: les personnes inscrites, l’équipe, votre interlocuteur ou interlocutrice when needed. Keep one approach across the product.
