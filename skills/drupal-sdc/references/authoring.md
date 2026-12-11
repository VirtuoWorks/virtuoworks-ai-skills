# Authoring and scaffolding

## Discovery and compatibility

Place a component beneath the owning theme or module’s `components/` directory. You can group related components in subdirectories. Drupal resolves a component by `provider:component-name`, where the provider is the theme or module machine name. Use the same component name for the metadata and Twig files. Check the provider’s existing component IDs before you choose a new name.

| Target core | What to check |
| --- | --- |
| 10.1–10.2 | SDC is experimental. Confirm that the core SDC module is enabled. Use the library names of that version. |
| 10.3 and later | SDC is in the core render system. The generated library uses `core/components.PROVIDER--NAME`. |
| 11.2 and later | Declare native `variants` in component metadata. Pass `variant` in Twig or `#variant` in PHP. |
| 11.3 and later | The PHP component render element accepts `#attributes`. |

Use a typed appearance prop such as `appearance` to support core versions without native variants. Check newer metadata, such as slot constraints, against the installed core schema. Check the target core source before using newer features such as SDC form elements in 11.4. Verify integrations such as Canvas, UI Patterns, and Storybook against their installed versions when they are part of the request. [SDC core integration](https://www.drupal.org/node/3410260) · [Native variants](https://www.drupal.org/node/3517062) · [Component usage](https://www.drupal.org/docs/develop/theming-drupal/using-single-directory-components/using-your-new-single-directory-component) · [Core render element](https://api.drupal.org/api/drupal/core%21lib%21Drupal%21Core%21Render%21Element%21ComponentElement.php/class/ComponentElement/11.x) · [SDC form elements](https://www.drupal.org/node/3585881)

## Define the contract

- Declare prop types in `props` as JSON Schema. List required props. Constrain values with ranges or enums where callers need a finite choice. Describe expected inputs in the metadata. If a default affects rendering, implement and test the fallback.
- Use slots for markup, Drupal render arrays, and caller-selected child components. Pass a caller-supplied value as a Twig variable with `include()`. Use a Twig block with `embed` when the caller supplies block content. If PHP renders the component, expose the corresponding Twig block for each slot that the caller fills through `#slots`.
- Declare a prop schema in every module component. Declare them in theme components too, even though themes can omit them. A theme can require them with `enforce_prop_schemas: true` in its `.info.yml`. Give a component without props an object schema with `properties: {}`.
- Keep the template usable in multiple contexts. Use semantic HTML, keep heading levels appropriate to the caller, and use native controls when possible. Retain Drupal’s `attributes` object on the component root. Use unique IDs when a control must refer to another element. Leave Twig autoescaping enabled.

Drupal’s documentation distinguishes authoring rules from runtime validation. Use the target environment’s component validation configuration. Test invalid inputs in development. Use the schema that ships with the target core version for editor support. [Component creation](https://www.drupal.org/docs/develop/theming-drupal/using-single-directory-components/creating-a-single-directory-component) · [Props and slots](https://www.drupal.org/docs/develop/theming-drupal/using-single-directory-components/what-are-props-and-slots-in-drupal-sdc-theming) · [Annotated metadata](https://www.drupal.org/docs/develop/theming-drupal/using-single-directory-components/annotated-example-componentyml)

## Scaffold a card

Run the bundled PHP CLI from the project root against the owning theme or module. Set `skill_dir` to the installed skill path. Request the base asset format that the project already uses.

```sh
skill_dir=.agents/skills/drupal-sdc
php "$skill_dir/scripts/scaffold.php" --with-unit-test web/themes/custom/my_theme my_theme:card - <<'JSON'
{"description":"A titled content card.","props":{"title":"string","heading_level":"integer"},"required":["title"],"slots":["body"],"assets":["scss"]}
JSON
```

Run `--help` to read the input contract. Put `--dry-run` before the provider path to preview the file list. Omit the declaration to generate an empty prop schema and Twig wrapper. The command rejects existing destinations and IDs. A retry never replaces your edits. It requires PHP 8.2+ and a filesystem that supports provider directory locking. [Agent Skills script guidance](https://agentskills.io/skill-creation/using-scripts)

Pass `--with-unit-test` for a new component. Run the generated unit test with the project’s Drupal PHPUnit configuration. Run this command from the project root when the project uses Drupal core’s configuration and the web root shown above.

```sh
vendor/bin/phpunit -c web/core/phpunit.xml.dist web/themes/custom/my_theme/tests/src/Unit/CardSdcTest.php
```

The generated test checks the YAML contract and renders the Twig in isolation without a database. Adapt it as you implement the component. Add the page-level assertions from [Test the component](#test-the-component) to the end-to-end suite. [Running PHPUnit tests](https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/running-phpunit-tests)

Refine the generated `components/card/card.component.yml` with the allowed heading levels and meaningful input descriptions. This contract works with the APIs available in Drupal 10.3.

```yaml
name: Card
description: A titled content card.
props:
  type: object
  required:
    - title
  properties:
    title:
      type: string
      title: Title
      description: Plain text for the card heading.
    heading_level:
      type: integer
      title: Heading level
      enum: [2, 3, 4, 5, 6]
slots:
  body:
    title: Body
    description: Renderable content beneath the heading.
```

Replace the generated `components/card/card.twig` with this template. The heading fallback renders an `h2` when the caller omits the level. It also keeps the tag in range when development validation is disabled.

```twig
{% set heading_level = heading_level|default(2) %}
{% set heading_level = heading_level in [2, 3, 4, 5, 6] ? heading_level : 2 %}
<article{{ attributes.addClass('card') }}>
  <h{{ heading_level }} class="card__title">{{ title }}</h{{ heading_level }}>
  {% block body %}{{ body|default('') }}{% endblock %}
</article>
```

Call it from a conventional Drupal Twig template. Pass values needed inside an isolated `embed` through `with`.

```twig
{% embed 'my_theme:card' with {
  title: card_title,
  heading_level: 3,
  field_content: content.field_summary
} only %}
  {% block body %}{{ field_content }}{% endblock %}
{% endembed %}
```

Prepare `card_title` as a plain string. For a heading that contains renderable markup, give the heading its own slot. You can also call the example with `include('my_theme:card', {title: card_title, body: card_body}, with_context = false)` because the slot block renders the `body` variable by default.

From PHP, use the component render element. Here `$card_title` is a string and `$card_body` is a Drupal render array.

```php
return [
  '#type' => 'component',
  '#component' => 'my_theme:card',
  '#props' => ['title' => $card_title, 'heading_level' => 3],
  '#slots' => ['body' => $card_body],
];
```

## Test the component

Use the project’s existing unit and end-to-end suites. A page test can cover several SDCs when it asserts the rendered behavior of each affected component. Render deterministic fixtures through the real Drupal caller or a representative Drupal test page.

- **Unit tests** verify public features. Pass representative props and slots. Assert the relevant defaults, variants, empty inputs, or edge cases. For the card, check that an omitted heading level renders an `h2` and that an empty summary renders cleanly. For a style-only change, run the existing feature tests. Put the new layout or visibility assertion in the browser test.
- **End-to-end tests** verify the affected output on a Drupal page. Assert visible content, semantic roles and accessible names, and the state the change is meant to produce. A Drupal functional test can verify server-rendered HTML. Test responsive layout, CSS visibility, keyboard interaction, JavaScript, and AJAX in the project’s real-browser suite. For a responsive change, assert the expected layout on both sides of the affected breakpoint. For an AJAX change, interact with the newly inserted markup after behaviors reattach. Assert that each interaction triggers one action. [Drupal functional tests](https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/creating-functional-tests-simulated-browser) · [Drupal real-browser tests](https://www.drupal.org/docs/develop/automated-testing/phpunit-in-drupal/creating-functionaljavascript-tests-real-browser)
- **Integration and efficiency checks** cover the changed behavior. Add a Drupal kernel assertion when component discovery, render arrays, library attachment, or cacheability needs focused coverage. For an interactive change, verify keyboard and focus behavior. Run the project’s accessibility tools. When assets change, build them. Verify that the page receives the expected CSS and JS once. When cache behavior changes, check cache contexts, tags, and max-age. When a change affects performance, check it against the project’s performance budget or comparable before-and-after measurements. [Drupal core component rendering tests](https://api.drupal.org/api/drupal/core%21tests%21Drupal%21KernelTests%21Components%21ComponentRenderTest.php/11.x) · [W3C accessibility evaluation](https://www.w3.org/WAI/test-evaluate/tools/) · [Drupal render cacheability](https://www.drupal.org/docs/drupal-apis/render-api/cacheability-of-render-arrays)

## Styles and behavior

Write `components/card/card.css` directly, or use `components/card/card.scss` as its source. This example works as either CSS or SCSS.

```css
.card {
  padding: var(--card-padding, 1rem);
}

.card__title {
  margin-block-start: 0;
}
```

Prefer the project’s existing Sass build. For a standalone Dart Sass build, run this command from the provider directory. Include the generated CSS in the deployment.

```sh
sass --no-source-map components/card/card.scss components/card/card.css
```

Scope selectors to the component. Keep shared tokens in the existing design system. If a component also imports Sass partials, check the generated CSS for repeated resets or rules. Check relative asset URLs against the generated file’s location. [Component asset discovery](https://www.drupal.org/docs/develop/theming-drupal/using-single-directory-components/creating-a-single-directory-component) · [Dart Sass CLI](https://sass-lang.com/documentation/cli/dart-sass/)

Drupal attaches same-named CSS and JS when the component renders. If the component needs extra files or dependencies, add them under `libraryOverrides` in its metadata. For JS that initializes after AJAX or BigPipe inserts markup, attach a Drupal behavior scoped to its context. Use `once()` to avoid binding twice.

```yaml
libraryOverrides:
  dependencies:
    - core/drupal
    - core/once
```

Declare `replaces` in a theme’s component metadata to replace a component with a compatible one. Confirm that both components have schemas and that the replacement passes core’s contract checks. When only the upstream assets change, apply `libraries-override` or `libraries-extend` to the generated library. [SDC FAQ](https://www.drupal.org/docs/develop/theming-drupal/using-single-directory-components/frequently-asked-questions) · [JavaScript API](https://www.drupal.org/docs/drupal-apis/javascript-api/javascript-api-overview)
