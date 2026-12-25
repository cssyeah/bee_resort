# Bee Resort — SCSS

```
scss/
├── template.scss          entry → ../css/template.min.css
├── abstracts/             Sass-only: config (Bootstrap vars, default palette), mixins
├── vendor/_bootstrap.scss selective import of Joomla core Bootstrap (media/vendor/bootstrap/scss)
├── base/                  --bee-* defaults, --bee-* → --bs-* bridge, global elements
├── layout/                page sections, header, offcanvas, footer
├── components/            buttons, controls, nav, module chrome
├── joomla/                com_content, messages, pagination, error page
└── utilities/             small Bee helpers
```

Runtime values (colors, fonts, sizes, section backgrounds) are **CSS variables** written by the
Bee plugin into `css/generated/style-<id>.css` when a template style is saved. Editing a style
never needs a recompile; only changes to these SCSS files do.

## Prepros

1. Add the folder `templates/bee_resort` as a project (not the whole Joomla site). Everything of the
   template lives there: PHP, layouts, `scss/`, `css/`, `js/`, `images/` (no `media/templates/...` folder).
2. `scss/template.scss` → Auto compile ON, Output style **Compressed**, Autoprefixer ON,
   Source maps OFF for production, output path `../css/template.min.css`.
3. Set every other `_*.scss` partial to "Don't compile" (Prepros does this by default for `_` files).
4. Bootstrap comes from `../../../../media/vendor/bootstrap/scss/` (Joomla core). Nothing to install.
   After a Joomla update that changes Bootstrap, simply recompile.

Budget: `template.min.css` should stay under ~35 KB gzip. Remove unused components in
`vendor/_bootstrap.scss` first.

## One folder

Bee Resort is a classic (non-inheritable) Joomla template: no `<inheritable>` tag in templateDetails.xml,
no `media/templates/site/bee_resort` folder. Everything stays in `templates/bee_resort`, and Joomla's
"Create Child Template" is not offered. To build a new template, copy this folder and rename it.

## Corner radius and control size (Advanced Settings > Elements)

Users pick a step of a preset scale, never a size. The values are in `bee.json` (`"scales"`, px, even
numbers); the plugin writes them as CSS variables in `css/generated/style-<id>.css`, so changing a value
needs no recompile. `abstracts/_config.scss` only lists the step names (`$bee-radius-steps`,
`$bee-control-steps`) for the classes below: add a new step in both places.

| Step | none | 2xs | xs | sm | md | lg | xl | 2xl | 3xl | pill |
|---|---|---|---|---|---|---|---|---|---|---|
| Radius | 0 | 2px | 4px | 6px | 8px | 12px | 16px | 24px | 32px | 9999px |

Control sizes are one ladder of heights:

| Height | 20 | 24 | 30 | 32 | 36 | 40 | 48 | 56 | 64 | 72 | 80 |
|---|---|---|---|---|---|---|---|---|---|---|---|
| Text | 12 | 12 | 14 | 14 | 14 | 16 | 16 | 18 | 20 | 22 | 24 |
| Button padding-x | 8 | 8 | 12 | 12 | 14 | 16 | 20 | 24 | 28 | 32 | 36 |
| Field padding-x | 6 | 8 | 10 | 10 | 12 | 12 | 14 | 16 | 18 | 20 | 22 |

The style picks the height of `.btn` / `.btn-md` in "Field and button size" (20px … 64px, default 40px; the
style stores the height: `"40"`). The size classes are steps of the ladder around it, so they follow it:

| Field and button size | `-xs` (−2) | `-sm` (−1) | `.btn` / `-md` | `-lg` (+1) | `-xl` (+2) | `-xxl` (+3) |
|---|---|---|---|---|---|---|
| 24px | 20 | 20 | **24** | 30 | 32 | 36 |
| 32px | 24 | 30 | **32** | 36 | 40 | 48 |
| 40px | 32 | 36 | **40** | 48 | 56 | 64 |
| 48px | 36 | 40 | **48** | 56 | 64 | 72 |

At the ends they stop at the first / last step of the ladder. The same suffixes work on `.btn-*`,
`.btn-group-*`, `.form-control-*`, `.form-select-*`, `.input-group-*` and `.bee-ctl-*`, so a field and a
button of the same size line up. Padding top / bottom is worked out from the height (line height 1.5, 1px
borders). On touch screens the base size and the larger ones are at least 44px tall; `-sm` / `-xs` stay small.

Variables: `--bee-radius-<step>`, `--bee-radius` (the style's), `--bee-radius-btn`, `--bee-radius-input`,
`--bee-radius-card`, `--bee-ctl-h`, `--bee-ctl-fs`, `--bee-ctl-py`, `--bee-ctl-px`, `--bee-ctl-px-input`.

Classes (`utilities/_utilities.scss`):

```html
<div class="bee-radius-lg">…</div>               <!-- a step: none, 2xs, xs, sm, md, lg, xl, 2xl, 3xl, pill -->
<img class="bee-radius-top-xl" src="…">          <!-- one side: -top- -bottom- -start- -end- -->
<div class="bee-radius-card">…</div>             <!-- the radius chosen for cards (also -btn, -input, bee-radius) -->
<div class="card p-3"><img class="bee-radius-inner" style="--bee-inset: 1rem"></div>  <!-- card radius minus padding -->

<form class="bee-ctl-lg">…</form>                <!-- inputs / buttons inside: one step larger -->
<a class="btn btn-primary btn-xl">…</a>          <!-- two steps above the chosen size -->
<div class="input-group input-group-sm">…</div>  <!-- one step smaller, field and button alike -->
<button class="btn btn-primary bee-btn-icon"><i class="fa-solid fa-search"></i></button>  <!-- square, control tall -->
<div class="bee-h-ctl">…</div>                   <!-- as tall as a control -->
```

In SCSS: `@include bee-ctl(sm);` (a size on an element), `border-radius: bee-ctl-radius(var(--bee-radius-btn));`
(capped at half the control height). Variables of a size class: `--bee-ctl-<xs|sm|md|lg|xl|xxl>-h / -fs / -px / -px-input`.

## Utility classes (colors, section spacing)

Written by the plugin in the style CSS (`css/generated/style-<id>.css`) from the palette (Colors tab) and
`bee.json`, so they always match the colors of the site, custom colors included; no recompile. Use them in
layouts, module classes or custom HTML:

| Class | Does |
|---|---|
| `bg-<color>` | background (`bg-primary`, `bg-base-200`, `bg-custom-1`) |
| `text-<color>` | text and headings of the element and what is inside (`text-on-primary`, `text-muted`) |
| `link-color-<color>` | links inside (footer menus too) |
| `link-hover-<color>` | links inside, on hover |
| `pt-<step>` `pb-<step>` `py-<step>` | padding top / bottom / both: `none`, `xs`, `sm`, `md`, `lg`, `xl` |
| `btn-<custom>` | a button in a custom color (`btn-custom-1`) |

`<color>`: any palette name, its "on-" pair for text on it: `<div class="bg-primary text-on-primary pt-lg pb-md">`.
Bootstrap's `.link-primary` (colors the element itself) is left as it is, hence `link-color-*`.

Spacing scale (`bee.json` `"scales.space"`, px; three quarters on phones through `--bee-space-scale`):

| Step | none | xs | sm | md | lg | xl |
|---|---|---|---|---|---|---|
| Padding | 0 | 16px | 32px | 48px | 64px | 96px |

## Section settings (Layout tab)

The gear of a section opens its settings: background, text, link and link hover colors, padding top / bottom
and an extra class. They become the classes above, added to the section when the page is rendered
(`bg-primary text-on-primary link-color-on-primary link-hover-on-primary pt-sm pb-xs my-class`); the dialog
shows them. A background without a text color takes its "on-" pair, links the text color. Settings are kept
by section name, so they follow the section in every layout that has it; the section is the element with the
id `bee-<name>` / `<name>` or the class `bee-section-<name>`.
