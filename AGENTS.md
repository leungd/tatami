# AGENTS.md — Tatami WordPress Theme

## Identity

Tatami is a WordPress starter theme. Each site built on it is a **derivative** — the base stays lean, and site-specific code is added per project. Never add site-specific content (brand colors, client copy, hardcoded slugs) to the base theme.

**Upstream is pull-down only.** A derivative pulls base updates from `leungd/tatami`; it never pushes, opens a pull request, or otherwise writes to that repo. The only upstream write allowed from a derivative is a GitHub issue (see "Issue tracker") for a bug or fix that belongs in the base. Base changes are made in the base checkout by its maintainer — a derivative's `upstream` remote has its push URL disabled for this reason.

**A derivative's `main` mirrors upstream; the site lives on `site-build`.** `main` never carries site work, so it fast-forwards to `upstream/main` and stays the clean base to diff against. A base update reaches the site by merging `main` into `site-build`, then working through that version's Upgrade steps in `CHANGELOG.md`. A page or feature is built on a `feat/…` branch from `site-build` and merged back. Local serves whatever branch is checked out, so the checkout never stays on `main` — the site would render as the bare base.

**A site's own notes live in `SITE.md`.** It sits at the theme root, with `docs/site/` beside it only when there is more to say; both are versioned with the theme and never reach WP Engine (`recipes/wpe/wpe-ignore` excludes them). Read `SITE.md` if it exists. The base never names a site's file, template or field.

**Base docs and checks are read-only in a derivative.** AGENTS.md, `docs/` (outside `docs/site/`), `CONTEXT.md`, `recipes/`, the base lint and the base tests stay as upstream ships them, so every base merge applies cleanly. A base rule that gets in the way is never rewritten or relaxed to fit the site: record the conflict and the site's workaround in `SITE.md`, and raise it as an issue on `leungd/tatami` (see "Issue tracker").

## Where the details live

This file is the always-loaded core: identity, rules, and the invariants of each house tool. The full write-up of each tool — behaviour, markup, field recipes — lives in `docs/`. Read the doc **before** working on that area; the core only tells you what must not break.

| When you touch… | Read |
|---|---|
| Page headers, `<h1>` placement, `partials/hero.twig`, a site's hero design, featured images | `docs/hero.md` |
| Yoast's schema graph, `Tatami\Schema`, Firm/Office/Professional/Service facts, the address macro, social profiles | `docs/schema.md` |
| A blog post's byline, `Tatami\Attribution`, author meta | `docs/attribution.md` |
| The FAQs blocks (`tatami/faqs`, `tatami/faq`), `Tatami\Faqs`, FAQ markup, FAQPage schema | `docs/faqs.md` |
| Posts shown on a host page, `related_categories`, `Tatami\Queries::related_posts()` | `docs/related-posts.md` |
| Any ACF field group, `acf-json/`, return formats, the options page | `docs/acf-fields.md` |
| Preparing a site for production | `docs/launch.md` |
| Pushing to WP Engine, `.wpe-push-ignore` / `.wpe-pull-ignore`, `recipes/wpe/` | `docs/deploy.md` |

Vocabulary (Firm, Professional, Service, Host, House tool, Base plumbing, Site surface, …) is defined in `CONTEXT.md`; use those terms, not their listed alternatives.

## Stack

| Layer | Tool | Notes |
|-------|------|-------|
| CMS | WordPress 6.x | Classic theme (not FSE/block theme) |
| Templating | Timber v2 / Twig | PHP files are thin routers; all markup lives in `views/` |
| CSS | Tailwind CSS v4 | CSS-first config in `src/css/tailwind.css` — no `tailwind.config.js` |
| Build | Vite 8 | Dev server with HMR, manifest-based production builds |
| Fields | ACF Pro | Optional dependency — theme must work without it |
| SEO | Yoast SEO | Required at launch by house policy (house ADR); owns head SEO output and the JSON-LD graph. Optional at runtime — the theme works without it |
| PHP deps | Composer | Timber loaded via `vendor/autoload.php` |
| JS deps | pnpm | Lockfile is `pnpm-lock.yaml` — never use npm or yarn |
| Quality | ESLint + Prettier | Prettier has Twig + Tailwind plugins configured |
| Hosting | WP Engine | House policy: deployed from Local with Connect push/pull; nothing builds on the server (`docs/deploy.md`) |

## Architecture

```
functions.php          → Bootstraps everything (autoload, init Timber, instantiate classes)
lib/Site.lib.php       → Tatami\Site class (extends Timber\Site) — CPTs, taxonomies, context, hooks, hardening
lib/Queries.lib.php    → Tatami\Queries class — reusable Timber queries (featured images, services, etc.)
lib/Heading.lib.php    → Tatami\Heading — the Heading rule: which of a Heading and a title is the <h1> (pure); base plumbing
lib/HousePost.lib.php  → Tatami\HousePost — the parent of every house post class and the class Services load as (heading(), heading_roles())
lib/Post.lib.php       → Tatami\Post — the Timber post class for a blog post (primary_category(), attribution())
lib/Page.lib.php       → Tatami\Page — the Timber post class for a page; the home for page-level methods
lib/Professional.lib.php → Tatami\Professional — the Timber post class for a Professional; shapes its fields for Twig
lib/Assets.lib.php     → Asset enqueueing via Vite integration
lib/Vite.lib.php       → Tatami\Vite — Vite ↔ WordPress bridge (dev server detection, manifest reading)
lib/Schema.lib.php     → Tatami\Schema — extends Yoast's schema graph (pure core + WordPress adapter); base plumbing
lib/Attribution.lib.php → Tatami\Attribution — a blog post's public credit (Firm / Written by / Reviewed by); base plumbing
lib/SocialProfiles.lib.php → Tatami\SocialProfiles — the Firm's social profiles from Yoast Site representation (pure); base plumbing
lib/Menus.lib.php      → Tatami\Menus — which nav menu items a visitor sees (draft and private pages dropped; pure); base plumbing
lib/Faqs.lib.php       → Tatami\Faqs — the FAQs blocks: registration, render, schema facts; base plumbing
lib/Twig.lib.php       → Tatami\Twig — the house Twig helpers (|tel, |decode_entities), pure and tested; base plumbing
blocks/                → block.json per theme block (faqs, faq) and the unbuilt editor script and editor styles
views/                 → All Twig templates
  base.twig            → Root HTML shell — all page templates extend this, directly or through page.twig
  partials/            → Reusable fragments (head, hero, pagination, post-list)
  macros/              → Twig macros for repeated patterns (images, addresses)
  modules/             → Sections rendered by more than one template (related posts, services grid, testimonials)
  blocks/              → Server-side render templates for the theme's blocks (faqs, faq)
src/css/tailwind.css   → Tailwind config + custom utilities + component styles
src/js/main.js         → JS entry point — imports CSS, initializes modules
docs/                  → One reference doc per house tool and convention (see "Where the details live")
recipes/acf/           → ACF field-group JSON for the house tools, with a SITE placeholder; copied into a site's acf-json/
recipes/wpe/           → The site's WP Engine push/pull ignore file; copied into app/public/ under both names
tests/run.php          → Standalone PHP test runner for pure helpers (loads tests/test-*.php)
scripts/site-check.mjs → `pnpm site-check`: the Definition of done's page checks against a running site, from the site's site-check.json
CONTEXT.md             → Glossary of house terms
CHANGELOG.md           → One entry per version, with the Upgrade steps a derivative takes when it pulls it
```

### Data flow

1. WordPress routes request → PHP template file (e.g., `page.php`)
2. PHP file builds Timber context, calls `Timber::render('page.twig', $context)`
3. Twig template extends `base.twig` (directly or through `page.twig`), overrides blocks with page-specific content
4. Global context (menu, site, ACF options, social profiles) injected via `add_to_context()` in `Site.lib.php`

## File conventions

### Naming
- PHP lib files: `PascalCase.lib.php`
- Twig templates: `kebab-case.twig` matching WordPress template hierarchy
- Page templates: `page-{slug}.twig` (auto-resolved by `page.php`)
- Single templates: `single-{post_type}.twig` or `single-{slug}.twig`
- Category archive templates: `archive-category-{slug}.twig` (other archives: `archive-{post_type}.twig`)
- Twig partials: `partials/{name}.twig`
- Twig macros: `macros/{name}.twig`
- Twig modules: `modules/{name}.twig`
- JS modules: `src/js/{name}.js` (camelCase)

### Indentation
- PHP: 4 spaces
- Everything else (JS, CSS, Twig, JSON, YAML): 2 spaces
- Defined in `.editorconfig` — respect it

### Comments
Comment only to record something the code cannot state for itself — a non-obvious constraint, a gotcha, a deliberate-looking-wrong decision. A comment reads the same whether written today or a year ago: it states the constraint, not what an edit did or how you arrived at it.
- **Don't** reference the task, the fix, or the prior state: no `// changed to…`, `// now uses…`, `// added guard for…`, `// fix:…`, `// previously we…`. Git records what changed and when; the file shouldn't.
- **Do** write comments that stand on their own and stay true independent of history: `// ACF is optional — this path runs when the plugin is absent`.
- **Sparse, not decorative.** Never add a running play-by-play that narrates your reasoning or restates what a line plainly does (`// Import styles` above an import). Section dividers (`// ===== Modules =====`) are fine as top-level structure in the entry files `src/js/main.js` and `src/css/tailwind.css`, where they map the file; do not use them inside functions or in short modules, and never as a substitute for splitting a file that has outgrown one.
- **File/unit headers are the one exception.** A reusable unit — macro, partial, module, `lib/` class — may open with a header comment giving its purpose, parameters, and a short usage example (see the `{# … #}` block atop `views/macros/image.twig`). That documents an *interface*, worth stating once. Comments *inside* the body still follow the sparse rule.
- When in doubt, omit. Prefer no comment over filler.

## How to do common tasks

### Add a custom post type
1. Register in `lib/Site.lib.php` → `register_post_types()` method
2. Always set `'show_in_rest' => true` for block editor and REST API support
3. Create `single-{post_type}.twig` in `views/`
4. If you need archive pages, create `archive-{post_type}.twig`
5. Add the PHP router file (e.g., `single-{post_type}.php`) only if you need custom context beyond what `single.php` provides — usually you don't
6. If its templates need computed data from its fields, give it a post class (see "Shape per-post data"), not a router

### Shape per-post data (post classes)
PHP prepares data; Twig presents it. Anything computed about a post — normalizing a repeater, filtering, joining, fallbacks — is a method on that post type's class (`Tatami\Post` for blog posts, `Tatami\Page` for pages, `Tatami\Professional` for Professionals, each extending `Tatami\HousePost`, which carries the Heading (see "Hero") and is the class Services load as), registered in `Tatami\Site::post_classes()` through `timber/post/classmap`. Timber builds the class wherever it loads the post, so the method works on the single page, in lists and through relationships alike, and no `single-{post_type}.php` router or post-type branch in `single.php` is needed to shape it.
- A method is named after the field it shapes and always returns its documented type — an array, empty when the field is blank or ACF is inactive; never a row count or `false`. A method shadows Timber's magic meta lookup of the same name: `post.services` is the method, `post.meta('services')` the raw value. PHP calls it as `$post->services()`: the property `$post->services` is Timber's raw meta read, and caching it hides the method from Twig for the rest of the request.
- The class holds facts about the post itself: anything worked out from its own fields and the posts they link to, even when that takes a query. The method owns the fact and calls a `Tatami\Queries` method for the fetch (a Professional's top-level practice areas, derived from its own `services`). Data that depends on the page showing it (Related Posts, other Professionals) stays in the router, through `Tatami\Queries`.
- `lib/Post.lib.php` ships `primary_category()`: a post's one category to show, as a `Timber\Term` or `null` — Yoast's primary category when Yoast is active and the term still resolves to a category, else the post's first category. Templates read `post.primary_category` and print `category.name|decode_entities`. It also ships `attribution()`: the post's resolved Attribution (see "Attribution (house tool)"), read as `post.attribution`.
- `lib/Page.lib.php` ships `Tatami\Page` with no methods of its own: it is where page-level methods go, for the page, the front page and the posts page alike.
- `lib/Professional.lib.php` ships methods for the Professional recipe's fields. The site adds its own methods to any of the three classes. A site gives another post type a class only when its templates need computed data, and maps it in `post_classes()`.

In Twig, read a field or method directly; `{% set %}` an alias only when the template reads it more than once (methods aren't cached, so this also saves the repeat query). Presentation config — a list of sections for an on-page nav — stays in Twig, and its conditions read data rather than recompute it. Repeated markup becomes a macro, partial or `embed` (see "Add a Twig macro"), never a class string held in a `{% set %}`.

### Add a page template
1. Create `page-{slug}.twig` in `views/` — `page.php` auto-resolves it by slug
2. If the page needs custom context (queries, ACF fields), add logic in `page.php` with a slug check
3. Extend `page.twig` — the Page shell — and override only what differs, usually the `content` block. The one exception: a page that skips the hero extends `base.twig` directly (see `docs/hero.md`)
4. `page.twig` includes the hero, so a page-specific template cannot reach `heroBody` or the partial's other blocks without overriding `hero` wholesale and duplicating the shell. The shell exposes what a page-specific template may change as top-level `{% set %}`s written `|default(...)` — in Twig the parent's `set` runs after the child's and overwrites it, so a plain `set` in `page.twig` cannot be overridden. The base ships none: the hero prints the title as the `<h1>`, or as a label when the page has a Heading, with no setting (see "Hero"). A site adds its own the same way (e.g. a header overlay)
5. A shell setting that can legitimately be `false` defaults with `??`, not `|default`: `|default` replaces any empty value, so with a truthy default it swallows a child's `false`. Write `{% set header_overlay = header_overlay ?? true %}`; `{% set header_overlay = header_overlay|default(true) %}` can never be turned off

### Front page & posts page (house routing pattern)

The standard setup is a static "Home" page + a "Blog" posts page assigned under Settings → Reading.

- The front page renders through `front-page.php` → `front-page.twig` (WP hierarchy name). It is each site's own design, not bound to the hero partial (`base.twig`'s default hero skips it), and it prints exactly one `<h1>`: its hero message, wherever the design puts it — its Heading, `post.heading_roles.h1`, on a site that uses Headings (`docs/hero.md`).
- **The posts page never routes through `page.php`** — WordPress serves it via `home.php`. `home.php` participates in the page-template convention: it resolves `page-{slug}.twig` from the assigned Blog page's slug (so a site calling it "News" gets `page-news.twig`), sets `post` to the Blog page (its title/ACF fields drive the header), and falls back to `home.twig` → `index.twig`. Its `page-{slug}.twig` extends `page.twig` like any other page template.
- Naming rule: the front page uses `front-page.twig`; **every other admin-created page — including the posts page — uses `page-{slug}.twig`**.

### Hero (house tool)

Every page's hero renders from `partials/hero.twig` through `{% block hero %}` in `base.twig` — except the front page, each site's own design: `base.twig`'s default hero skips it, and its template prints its own hero and one `<h1>`, its hero message (see "Front page & posts page"). **Never hand-roll a `<header>` in a `single-*` / `page-*` template** — override the block, `embed` the partial, and extend its `heroBody` / `heroMedia` blocks (`pnpm lint` enforces this floor). The partial is a frame, not a look: a site's hero design lives in its own copy of the partial, and templates change only its content (`docs/hero.md`); a page that genuinely can't use it may skip it only on the conditions in `docs/hero.md`. **Each template renders exactly one `<h1>` of its own.** On a site that uses Headings it is the post's Heading, else its title; on a site that doesn't, the template decides (the title, or a design line such as a hero message). The Heading is the keyword line in the house field `heading`, read by `heading()` on `Tatami\HousePost`; without one (and on listing templates) the title is the `<h1>`, which the hero prints. With one, the hero prints the title as a `<p>` label and the template prints the Heading as the `<h1>` wherever its design puts it: where it goes is each site's design, never the base's, and a site that adopts the field places it in its templates. Templates read `post.heading_roles` (`{ h1, label }`, from the pure `Tatami\Heading::roles()`). A body `<h1>` a writer adds is theirs: never demoted, never removed from the editor. Heading level is semantic, not visual. Routers assign `featured_image` via `Tatami\Queries::featured_image_with_fallback($post)`; templates read `.src`, `.alt`, `.width`, `.height`. Full write-up, the `single.twig` reference, and the page-structure rules: `docs/hero.md`.

### Related Posts (house tool)

The posts a host page may show, chosen by the categories the host subscribes to through an ACF `taxonomy` field named `related_categories` (`save_terms: 0`). Never attach `category` to a CPT for this. No fallback to recent posts — an unconfigured host shows nothing. The base ships `Tatami\Queries::related_posts( $post )`; the site adds the field (recipe in `recipes/acf/`) and `modules/related-posts.twig`, guarded with `is not empty`. Details: `docs/related-posts.md`.

### Schema (house tool)

Yoast owns all SEO output and the page's single JSON-LD graph. **The theme never prints JSON-LD, microdata, or head meta**; `Tatami\Schema` adds the Firm, Offices, Professionals, Services, FAQs and Attribution to Yoast's graph through `wpseo_schema_graph`, from house-named ACF fields whose names are fixed and, for FAQs, the Question blocks. The house post type names are `professional` and `service`; a legacy name is mapped with the `tatami/schema/post_types` filter. The Firm's social profiles come from Yoast → Site representation via `{{ social_profiles }}` — never an ACF repeater. `macros/address.twig` renders the `address` group in Google Business Profile format. The pure core `Tatami\Schema::extend()` is the test seam. Facts, field recipes, address and social-profile markup: `docs/schema.md`.

### FAQs (house tool)

FAQs are the **FAQs block** (`tatami/faqs`), placed by the writer in the post content on any post type with the block editor, holding one **Question** block (`tatami/faq`) per question: an inline question plus an answer limited to Paragraph and List blocks. Never an ACF repeater, never Yoast's FAQ block (hidden from the inserter). `Tatami\Faqs` registers both and renders each question through `views/blocks/faq.twig` as a native `<details>`/`<summary>` — the answer in the HTML, no script, no base classes; a site styles it in that file and `views/blocks/faqs.twig`. `Tatami\Schema` turns the same Question blocks into FAQPage `mainEntity` in Yoast's graph, automatically, without ACF. The blocks show only where a template outputs `post.content`. Details: `docs/faqs.md`.

### Attribution (house tool)

A post's public credit is the Firm, "Written by" a named person, or "Reviewed by" a named person — never the WordPress user. The typed name (`attribution_name`) is the credit and survives the Professional's profile being unpublished; the Professional only adds a link while published. `Tatami\Attribution::resolve()` is the one resolver behind the byline, Yoast's author meta, the share card, the feed, oEmbed and the graph; wherever one author is named, a "Reviewed by" post names the Firm; templates read it as `post.attribution` (`Tatami\Post::attribution()`), on the single page and in lists alike. A site changes the label wording ("Written by", "Reviewed by", "Written on behalf of") with the `tatami/attribution/label` filter, which the resolver applies, so every surface agrees — never by forking the byline. Field names `attribution_state`, `attribution_person`, `attribution_name` are fixed. Details: `docs/attribution.md`.

### Add a reusable module
A module is a section that **more than one template renders**, or one driven by data any router could supply (a services grid, testimonials, Related Posts). A section that exists on one page is not a module: it lives inline in that page template, however long the template gets. A module carries a contract (data in via context, no-op when absent) and a name in a shared namespace — giving that to single-use markup is an abstraction with one caller. Extract when the second consumer appears, not before. The tell: a module included by one template and fed only by that template's router is page markup in a costume; inline it. A site's `related-posts` module is reusable by design.

1. Create `views/modules/{name}.twig`
2. Include it from page templates: `{% include 'modules/{name}.twig' with { data: someData } %}`
3. Keep modules self-contained — they receive data via context and never query. A module may hydrate an ID it was handed (`get_post(id)`, `get_image(id)`, the `image()` macro); any other fetch is a query, and reaches the module through the router or a post-class method
4. Guard on the data so the module no-ops when it's absent (`{% if services %}…{% endif %}`). This lets the same module be dropped into any template; it only renders where the router supplied data.

`{% block modules %}` in `base.twig` is the slot for **site bands**: sections the site repeats below the content on many pages (testimonials, recent posts, a call to action). A section that belongs to the page's own content — its body, with any FAQs block in it — goes in `{% block content %}`, so a template that fills the bands slot never has to remember `{{ parent() }}` to keep them. A module always sits at the top level of a block, never inside a placed column: it carries its own `fluid-grid`, and a nested grid recomputes the named lines inside the narrower box.

A section's heading group inside a page template is a `<div>`, never a `<header>` — `<header>` is reserved for the hero, and `pnpm lint` fails a page template that contains one. Do not extract a section into a module just to get a `<header>` past lint.

### Add a reusable query
Any post query with custom args lives as a **static method on `Tatami\Queries`** (`lib/Queries.lib.php`), named for intent — **even if only one router calls it**. Routers and post-class methods only ever call named `Queries` methods; a router may also run the bare default `Timber::get_posts()` (the main loop), and trivial default-loop queries stay inline. A `Queries` method is a boundary, not a speculative reuse hook — the class's purpose is router thinness, not just reuse, so a single-caller method does not violate "no abstractions for single-use code." Centralizing keeps query logic in one place, lets routers share it when they do overlap (e.g. `front-page.php` and `single.php` both fetch services), and keeps the `Tatami\Site` class focused on setup rather than data fetching.
```php
// lib/Queries.lib.php
namespace Tatami;

public static function recent_posts(int $exclude_id = 0, int $count = 3) {
    $args = ['post_type' => 'post', 'posts_per_page' => $count, 'orderby' => 'date', 'order' => 'DESC'];
    if ($exclude_id) {
        $args['post__not_in'] = [$exclude_id];
    }
    return Timber::get_posts($args);
}
```
```php
// router file — front-page.php, single.php, etc.
$context['blog_posts'] = Tatami\Queries::recent_posts($post->ID); // exclude current post
```
Rules:
- One method per logical query; name it for intent (`services()`, `recent_posts()`), not the post type.
- Accept parameters for the variations callers actually need (count, exclusions) with sensible defaults — don't fork into near-duplicate methods.
- Routers stay thin: they call a helper and assign to context, nothing more.

### Add a Twig macro
1. Create or edit files in `views/macros/`
2. Import in templates: `{% from 'macros/image.twig' import image %}`
3. Use macros for repeated HTML patterns that need parameters (images, buttons, cards)

**Card-like patterns have three shapes — pick by how content is supplied:**
- Content fully described by parameters (title, excerpt, image, url) → **macro**
- Wraps arbitrary inner markup (a slot/`children` equivalent) → **`embed`** a partial with `{% block %}`s
- The surrounding grid/list that loops and renders the cards → **module**, if more than one template renders it; otherwise it stays in the page template

Extract the *markup*, never the styling. A long utility string is a signal to reach
for one of the above, not to write a CSS class — the utilities stay just as visible,
only in one place. Nor is it a `{% set %}` holding a class string: that is the same
extraction done in the wrong place.

### Icons & SVG assets
Pick the shape by asset class:
- **Uniform, single-color, name-selected glyphs** (UI icons, simple social marks) → a macro (`macros/icon.twig`): one shared `currentColor` shell, selected by name.
- **Bespoke or multi-color artwork with its own dimensions** (logos, illustrations) → a per-file partial under `views/svg/`, included raw.
- Decision tell: can it be one `currentColor`, and is it one of many uniform glyphs? → macro. Multi-color bespoke? → file. Route social icons through the macro — keep them themeable.

Sanctioned sources: **Lucide** for UI glyphs (ISC, `lucide-static`). For brand/social marks, the design file's marks win when the design supplies them; **Simple Icons** (CC0) is the fallback. Either way the mark goes through the `currentColor` icon macro. Lucide ships no brand logos, so the scopes never overlap. Two expectations to hold: brand marks are trademarks (nominative use is fine) and can be pulled from Simple Icons upstream (LinkedIn was), so the occasional hand-drawn fallback is normal; and Lucide (outline) won't stroke-match Simple Icons (solid) — that mismatch is expected, not a bug.

### House Twig helpers
`Tatami\Twig` (`lib/Twig.lib.php`, base plumbing) registers the filters every site needs on `timber/twig`. Each is a pure static function tested in `tests/run.php`:
- `|tel` — a phone number as written → the **whole** href: `"(519) 821-5465 ext. 204"` → `tel:+15198215465,204`. Ten digits (or eleven starting with 1) get `+1`; a number entered with `+` keeps its country code; anything from the first letter on is the extension, dialled after a comma. No digits → `""`. Write `href="{{ phone|tel }}"` inside the field's `{% if %}` — never `href="tel:{{ phone|tel }}"`, and never a `tel:` href built with a `replace(…)` map (`pnpm lint` fails both).
- `|decode_entities` — text WordPress stores entity-encoded (term names, option values) decoded, so autoescape encodes it exactly once: `{{ term.name|decode_entities }}`.

Before adding a Twig filter or function, check this list, and whether it is really a fact about one post — then it is a method on the post class ("Shape per-post data"), such as `post.primary_category`, not a helper. `Tatami\Site::add_to_twig()` is for helpers only this site needs; a helper a second site needs belongs in the base — open an issue on `leungd/tatami` (see "Issue tracker"), never copy it into a second site's `Site.lib.php`. A site never registers a house helper's name: Twig refuses a second filter of the same name, and every page fails until one is deleted.

### Add global context
Edit `add_to_context()` in `lib/Site.lib.php`. Available everywhere in Twig:
- `{{ site }}` — Timber site object
- `{{ menu }}` — primary nav menu
- `{{ options }}` — the ACF options page values, shaped by `Tatami\Site::options()`: always an array, empty without ACF. A field that needs normalizing (repeater rows, IDs to objects, blanks) is shaped there, as a post class shapes a post's fields — never in Twig
- `{{ social_profiles }}` — list of `{ network, url }` from Yoast → Site representation (primary profiles, then Other profiles); `network` inferred from the host, `link` for unknown hosts; empty without Yoast (see `docs/schema.md`)

**Keep `add_to_context()` lean.** Only put data here that is truly needed on every page (menu, site, options, social profiles). Page context stays in the router: page-specific queries belong in the PHP router file for that page, and the query itself lives in `Tatami\Queries` (see "Add a reusable query" above):
```php
// GOOD — router calls a named query helper
// front-page.php
$context['services']   = Tatami\Queries::services();
$context['blog_posts'] = Tatami\Queries::recent_posts();

// BAD — querying in add_to_context() runs on every request including 404s
public function add_to_context($context) {
    $context['services'] = Timber::get_posts([...]); // don't do this
}
```

**Header menus built from content** are the one exception. The header menu is a WordPress menu (`{{ menu }}`) by default. When it must follow content (every Service, as it is published), `add_to_context()` calls a named `Tatami\Queries` method whose result is cached (a transient) and cleared when one of those posts is saved (`save_post_{post_type}`), so the query does not run on every request.

### ACF fields (house conventions)

ACF Pro only (never Secure Custom Fields), and always optional — guard in PHP, guard on truthiness in Twig. **`acf-json/` is the sole author**: hand-written minimal JSON, never the admin field-group editor, no PHP registration. Group keys `group_<site>_<slug>`, field keys `field_<site>_<abbrev>_<name>`; field *names* stay unprefixed and are never renamed on a live site. Media and relational fields return IDs; textareas render with `|nl2br`; WYSIWYG (basic toolbar) is the only per-post field rendered `|raw`. No `required` fields except inside a repeater row; never nest repeaters. Twig reads a repeater once — through the post class's method where one exists, otherwise `post.meta('name')`; routers never call `get_field()`. House-tool groups start from `recipes/acf/` — copy into `acf-json/`, replace `SITE`. Full conventions, modeling rules, location rules, and the options page: `docs/acf-fields.md`.

### Add JavaScript functionality
1. Create a module in `src/js/main.js` using the IIFE pattern:
```js
const MyFeature = (() => {
  const init = () => { /* ... */ };
  return { init };
})();
```
2. Call `MyFeature.init()` inside the `Utils.domReady()` callback
3. Small site-wide behaviour stays an IIFE in `src/js/main.js`. A feature only some pages use may be its own ES module in `src/js/`, loaded with dynamic `import()` when its element is present, so other pages never download it:
```js
const slider = document.querySelector('[data-slider]');
if (slider) import('./slider.js').then(({ init }) => init(slider));
```

### Add custom fonts
Self-hosted fonts (the default):
1. Install via pnpm: `pnpm add @fontsource-variable/{font-name}`
2. Import in `src/js/main.js`: `import '@fontsource-variable/{font-name}'`
3. Set in `src/css/tailwind.css` under `@theme`: `--font-display: "{Font Name} Variable", sans-serif`

Hosted fonts that can't be self-hosted (Adobe Fonts / Typekit): register their own `wp_enqueue_style` in `Site.lib.php` — never by editing `Assets.lib.php`.

The underlying distinction: `Vite.lib.php` + `Assets.lib.php` + `Schema.lib.php` + `Attribution.lib.php` + `SocialProfiles.lib.php` + `Menus.lib.php` + `Faqs.lib.php` + `Twig.lib.php` + `Heading.lib.php` are **base plumbing** — keep them pristine so they diff clean against the base. `Site.lib.php` + `Queries.lib.php` + `HousePost.lib.php` + `Post.lib.php` + `Page.lib.php` + `Professional.lib.php` are the **site surface** — extend them freely (CPTs, taxonomies, hooks, queries, post-class methods, and hosted-font enqueues all live here).

### Add brand colors
Define in `src/css/tailwind.css` under `@theme`:
```css
@theme {
  --color-brand-primary: #hexval;
  --color-brand-primary-*: /* palette via oklch or hex */;
}
```
Use as `text-brand-primary`, `bg-brand-primary-100`, etc.

## CSS rules

### Tailwind v4 CSS-first config
All Tailwind configuration lives in `src/css/tailwind.css`. Key directives:
- `@import "tailwindcss"` — loads the framework
- `@source "../../views/**/*.twig"` — tells Tailwind where to scan for classes
- `@plugin "@tailwindcss/typography"` — loads plugins
- `@theme { }` — defines design tokens (colors, fonts, spacing, breakpoints)

### Fluid grid system
The theme includes a custom `.fluid-grid` — a 12-column CSS Grid with named lines:
- Grid lines: `full-start`, `content-start`, `col-1`–`col-12`, `content-end`, `full-end`
- Place items using arbitrary grid-column values: `col-[content-start/content-end]`, `col-[col-3/col-10]`, `col-[full-start/full-end]`
- Use the grid for page-level layout. Use Tailwind's `grid` and `flex` for component-level layout.
- A site sets the grid's width and gap by overriding `--content-max-width` and `--col-gap` on `.fluid-grid` in its `src/css/tailwind.css`.

**`.fluid-grid` places its _direct children_ only** (that's how CSS Grid works — `col-[…]` on a grandchild does nothing). So put `.fluid-grid` on the section, give each region **one** placed wrapper, and let that region's content flow *inside* it with normal flow (`space-y-*`, flex) — don't stamp `col-[…]` on every element.

```twig
{# GOOD — one placed wrapper; children flow inside it #}
<section class="fluid-grid py-24">
  <div class="col-[content-start/content-end] space-y-8 lg:col-[col-3/col-11]">
    <p class="text-sm font-bold">{{ __('/ Section', 'tatami') }}</p>
    <h2 class="font-display text-5xl">{{ post.title }}</h2>
    <div class="prose max-w-none">{{ post.content|raw }}</div>
  </div>
</section>

{# BAD — same placement stamped on every sibling; space-y-8 on a leaf is a no-op #}
<section class="py-24">
  <div class="fluid-grid">
    <p  class="col-[content-start/content-end] space-y-8 lg:col-[col-3/col-11] …">…</p>
    <h2 class="col-[content-start/content-end] space-y-8 lg:col-[col-3/col-11] …">…</h2>
    <div class="col-[content-start/content-end] space-y-8 lg:col-[col-3/col-11] …">…</div>
  </div>
</section>
```

Two tells you got it wrong: the same `col-[…]` string on more than one sibling (wrap them in a single placed `<div>` instead), or `space-y-*` on an element with no children to space (it belongs on the flowing parent). A region that genuinely spans *different* columns than its neighbor is its own placed child — `partials/hero.twig` is the reference: a full-bleed `heroMedia` (`col-[full-start/full-end]`) beside a content-column body.

### Measurements from a design file
Follow the design's rhythm, not its raw measurements. Figma hands over pixel values; transcribing them as arbitrary values (`lg:py-[0.1875rem]`) reproduces measurement noise, not intent. No lint checks this; review does.
- On an 8px design, spacing takes even steps of the scale (`2`, `4`, `6`, … — multiples of 8px); a value a couple of pixels off one snaps to it.
- A value off that rhythm that the design repeats (a 20/28/36px sequence) is a real system — add it to `@theme` once, as a named token, and use the named class.
- A one-off value off the rhythm carries a reason, stated in a comment: a logo's max-width, a hero's aspect ratio. A value with no reason it could state is noise; snap it. Grid placements like `col-[col-3/col-10]` are placement, not measurement, and need none.

### Fluid typography
Custom `clamp()`-based type scale defined as CSS variables (`--text-xs` through `--text-6xl`). Applied to headings in base styles. Use these for consistent responsive sizing.

### Component styles
Prefer Tailwind utilities in Twig templates. When a pattern repeats, extract the
**markup** (macro, `embed`, or module — see "Add a Twig macro") rather than the styling.
A long utility string means extract a Twig fragment, never mint a CSS class.

Write component styles in `src/css/tailwind.css` (native CSS nesting) only for things
templating can't solve:
- Styling markup you don't author — WYSIWYG/`the_content()` output, Gutenberg blocks,
  third-party plugin overrides (e.g., Contact Form 7)
- CSS features utilities can't express cleanly — complex keyframe animations, intricate
  `:nth-child`/sibling logic, pseudo-element content
- Design-system primitives the theme already owns this way (`.fluid-grid`, fluid type scale)
- Avoid `@apply` as a reuse strategy — extract Twig fragments instead. The remaining
  legitimate use is third-party/plugin overrides; if you must `@apply` there, keep it in
  the main `@import "tailwindcss"` graph (`src/css/tailwind.css` or files it imports), or
  it fails in v4 with "unknown utility" unless the file pulls in the theme via `@reference`.

## PHP rules

- PHP 8.0+ syntax — use typed properties, union types, match expressions, named arguments where appropriate
- All theme logic in `lib/` classes, never in `functions.php` (it's just a bootstrapper)
- All `lib/` classes live in the `Tatami\` namespace
- Post queries with custom args go in `Tatami\Queries` (`lib/Queries.lib.php`) as intent-named static methods — a router never inlines a custom `Timber::get_posts([...])`, even for a single caller (see "Add a reusable query"). Add new lib files to the `require_once` list in `functions.php`.
- ACF is an optional dependency — always guard with `function_exists('get_fields')` or similar
- Never use `wp_head`/`wp_footer` action hooks for inline styles or scripts — use the Vite pipeline
- Register all hooks in class constructors
- WordPress coding standards for PHP (but 4-space indent, not tabs)

## Twig rules

- All templates extend `base.twig`, directly or through `page.twig` (except partials, macros, modules, and block render templates)
- Use blocks for overridable sections: `{% block content %}{% endblock %}`
- Use `{% include %}` for partials and modules, `{% from %}` for macros, and
  `{% embed %}` for fragments that wrap caller-supplied markup (cards with slots, callouts)
- Access post data via Timber objects: `{{ post.title }}`, `{{ post.content }}`, `{{ post.thumbnail }}`
- Access ACF fields via: `{{ post.meta('field_name') }}` or `{{ options.field_name }}` (see `docs/acf-fields.md`)
- Use Twig filters for display logic: `{{ post.date | date('F j, Y') }}`; the house helpers (`|tel`, `|decode_entities`) are under "House Twig helpers"
- A form plugin's shortcode prints only inside a `shortcode_exists` check, so a deactivated plugin never leaves raw shortcode text on the page
- Never put PHP logic in Twig — data transformation is a method on the post class (see "Shape per-post data") or, for page context, the router
- `pnpm format` formats every Twig template not listed in `.prettierignore`. The Twig plugin's
  parser cannot handle a template with a dynamic element name (`<{{tag}}>`) or with tags inside
  an element's attribute list (`{% if %}` among attributes); the base lists its own two,
  `views/base.twig` and `views/header.twig`. Format listed files by hand: 2-space indent, same
  as every other template. Any template hitting either pattern must also be added to
  `.prettierignore`.

## Navigation

Build a single `<nav>` structure that works mobile-first and adapts to the desktop design via CSS/JS. Never create separate mobile and desktop nav elements with duplicate markup — one nav, progressively enhanced with responsive styles and toggling behavior. The mobile menu (hamburger, slide-out, overlay, etc.) operates on the same underlying `<nav>` and menu items. A menu that must follow content comes from a cached query (see "Add global context").

The base ships a semantic skeleton in `header.twig` (`<nav aria-label="Primary">`, `menu.items` loop, `aria-current="page"` on the current item, `rel="noopener noreferrer"` on `_blank` targets). Sites needing dropdown submenus use the disclosure pattern: a real `<button>` with `aria-expanded` (toggled in JS) + `aria-controls`, an `sr-only`/visible label (not `title=`), Escape to close, `aria-hidden="true" focusable="false"` on decorative SVGs. Do not use `aria-haspopup` for plain disclosure submenus.

## JavaScript rules

- ES modules (`type: "module"` in package.json)
- No jQuery — use vanilla JS with modern APIs
- Use the `Utils.domReady()` helper for initialization
- IIFE module pattern for site-wide features in the entry file; dynamic `import()` for a per-page feature (see "Add JavaScript functionality")
- Passive event listeners for scroll/touch events
- `requestAnimationFrame()` for DOM sync operations
- ARIA attributes on all interactive elements

## Accessibility requirements

- Skip-to-content link in `base.twig` (already present)
- Semantic HTML: `<nav>`, `<main>`, `<article>`, `<aside>`, `<header>`, `<footer>`
- ARIA attributes on interactive elements (menus, accordions, modals)
- Focus management for dynamic content (mobile menus, modals)
- Keyboard navigation support (Escape to close, Tab trapping)
- `<details>`/`<summary>` for native accordion behavior where possible
- **Contrast is a token-time decision:** when defining `@theme` brand colors, every foreground/background pairing the design will use must meet WCAG AA (4.5:1 text, 3:1 large text/UI components). Record the intended pairings as comments next to the tokens. Never introduce a text-on-brand combination without checking it.
- **Focus visibility:** never remove focus outlines without a replacement; every interactive element needs a visible `:focus-visible` state with ≥3:1 contrast against its surroundings.
- **Motion:** wrap all non-essential animation in `motion-safe:` (Tailwind) or `@media (prefers-reduced-motion: no-preference)`. No autoplaying movement > 5s without a pause control. (The base ships a global reduced-motion reset in `tailwind.css`.)
- **State is programmatic, not just visual:** any UI state shown by color/style (current nav item, selected tab, open accordion, current page) must also be expressed in ARIA (`aria-current`, `aria-expanded`, `aria-selected`).
- **Images:** every `<img>` gets `alt` — from the media-library alt field for content images, `alt=""` for decorative; inline decorative SVGs get `aria-hidden="true" focusable="false"`.
- **Forms:** every control gets a programmatic `<label>` (not placeholder-as-label); errors are announced (`aria-describedby` + `role="alert"` or a live region).
- **Duplicated copies:** the copies a slider or marquee clones to loop get `inert`, so keyboard and screen-reader users meet each item once.
- **Touch targets:** interactive targets ≥ 24×24 CSS px (44×44 preferred for primary mobile controls).
- **Language:** all user-facing strings go through `__('…', 'tatami')` in PHP and `{{ __('…', 'tatami') }}` in Twig (return-based — never `_e()` in Twig); no concatenated sentence-building in templates (use `|format`).

## Security

- Twig autoescaping is ON (`autoescape: 'html'`, set in `Tatami\Site::set_twig_environment_options()`): `{{ variable }}` escapes for HTML. Use `| raw` only for trusted HTML — `post.content`, `post.excerpt` (WYSIWYG output), and `site.language_attributes`. WordPress functions that echo (`function('wp_footer')`, `{% do action(...) %}`) bypass escaping; their output is WP's responsibility.
- ACF fields that accept HTML (WYSIWYG) should use `| raw` — plain text fields must not; multi-line plain text renders via `|nl2br`, never `wpautop` + `|raw` (see `docs/acf-fields.md`).
- SVG uploads are allowed for administrators only (`manage_options` gate in `Tatami\Site::add_svg_mime_type()`). Pair with a sanitizer plugin (e.g. Safe SVG) on client sites.
- XML-RPC pingbacks are disabled in the base (`Tatami\Site::disable_xmlrpc_pingbacks()`).
- Comments are disabled site-wide in the base; a site that genuinely needs them removes the three comment filters and the admin-menu removal in `Tatami\Site::__construct()`.
- Author archives return 404 (`Tatami\Site::disable_author_archives()`) — unused on client sites and an enumeration vector. A site that needs them removes that hook and uses `Timber::get_user()`.
- Tag and date archives return 404 (`Tatami\Site::disable_tag_and_date_archives()`) — thin pages that only repeat posts listed elsewhere, kept out of the index. Tags also leave core's sitemap (`Tatami\Site::remove_tag_sitemap()` on `wp_sitemaps_taxonomies`) and Yoast's (`Tatami\Site::exclude_tag_sitemap()` on `wpseo_sitemap_exclude_taxonomy`); neither sitemap lists date archives. Category archives, author handling and search are unaffected. A site that needs them removes the 404 hook in `Tatami\Site::__construct()`, and for tag archives the two sitemap hooks beside it; `archive.php` already titles both.
- Draft and private pages drop out of menus (`Tatami\Site::hide_unpublished_menu_pages()` on `wp_nav_menu_objects`), so a visitor never follows a menu link to a page that isn't public. A page item stays only while its page is published; custom links and every other object type always stay. The decision is the pure `Tatami\Menus::visible()`, tested in `tests/run.php`. The admin menu editor still lists the item, and it reappears when the page is published; a dropped page takes its sub-items with it, published or not, and a kept parent left with no sub-items loses `menu-item-has-children`. A site that wants them shown removes that hook in `Tatami\Site::__construct()`.
- The WordPress user is never public. The REST users endpoints (`/wp/v2/users`, `/wp/v2/users/<id>`) exist only for users who can `edit_posts` (`Tatami\Site::hide_users_endpoints()`), and core's users sitemap is removed (`Tatami\Site::remove_users_sitemap()`); the feed and oEmbed credit the Attribution (`docs/attribution.md`). Login-form probing is out of scope.
- Password-protected content renders Timber's password form (filter enabled in `Tatami\Site::__construct()`).
- Front-end titles are entity-decoded (`Tatami\Site::decode_title_entities()`, hooked on `the_title` at `template_redirect` time) so Twig's autoescape encodes them exactly once — WP's default filter chain pre-encodes ampersands and emits numeric references for quotes/dashes, which would otherwise double-encode. The hook is deliberately scoped to front-end template rendering; REST and feed output keep WP's encoding. The site name gets the same treatment in `add_to_context()` (`get_bloginfo('name')` pre-encodes too).

## Build & dev workflow

```bash
pnpm install          # Install JS dependencies
composer install      # Install PHP dependencies (Timber)
pnpm dev              # Start Vite dev server (HMR, full-page reload on PHP/Twig changes)
pnpm build            # Production build → build/ directory with manifest
pnpm preview          # Preview production build locally
pnpm lint             # ESLint + Twig guardrails (no page template may hand-roll a <header>; no literal tel: before |tel or a replace() map)
pnpm test             # Node tests (linter, recipes, ACF conventions, site-check page checks), then PHP tests of the pure helpers (php tests/run.php)
pnpm format           # Prettier (JS, CSS, Twig)
pnpm site-check       # Definition-of-done page checks against the running site (site-check.json; not in pnpm test)
```

`tests/run.php` runs with plain `php` — no WordPress, no PHPUnit — and exits without output unless run from the CLI. It loads the pure libs under test, then every `tests/test-*.php`, and exits 1 on any failure. It defines `__()` as a pass-through, so a pure helper may translate its strings. Shared helpers: `assert_equal()`, `assert_true()`, and `yoast_graph_fixture( 'post' | 'front' | 'professional' | 'service' )`, a realistic Yoast 22+ graph. `scripts/recipes.test.mjs` checks that every file in `recipes/acf/` parses and keeps the `SITE` placeholder in every key, and that every top-level theme entry either ships or is excluded by `recipes/wpe/wpe-ignore`, never both — including the site notes (`SITE.md`, `docs/site/`, `site-check.json`, `acf-conventions.json`), which the recipe names though no base checkout has them. `scripts/acf-conventions.test.mjs` checks every group in `acf-json/` and `recipes/acf/` against the house ACF conventions: prefixed keys (the prefix stated in the site's `acf-conventions.json`, else inferred; live legacy keys listed there are exempt), ID return formats, `required` only in repeater rows, no nested repeaters, and recipe parity (`docs/acf-fields.md`, "Checks"). `scripts/site-check.test.mjs` covers the site check's page checks with fixture HTML.

### How Vite integration works
- **Dev:** Vite writes `build/hot` file → `Vite.lib.php` detects it → assets served from dev server with HMR
- **Prod:** Vite generates `build/.vite/manifest.json` → `Vite.lib.php` reads it → WordPress enqueues hashed assets
- Entry point: `src/js/main.js` (CSS imported here, Vite extracts it automatically)
- `lib/Assets.lib.php` enqueues both the extracted CSS and the JS module via `wp_enqueue_*`

### Before committing
1. In the base, a version is a push, not a commit. The first commit after a push bumps the version in `style.css` and `package.json` and opens its `CHANGELOG.md` entry; later commits before the next push add to that entry and raise the bump only if they need a larger one (see "Base changes that sites must adopt")
2. Run `pnpm build` to ensure production build succeeds
3. Run `pnpm lint` and `pnpm format`
4. Never commit `node_modules/`, `vendor/`, or anything under `build/`
5. `build/` is never committed — Tatami is a base theme; a site runs `pnpm build` before every push, and the push carries `build/` (WP Engine never builds; see `docs/deploy.md`). A missing build fails soft: the site renders unstyled and logs the error. `acf-json/` should be committed.

## Things to avoid

- **No block theme / FSE** — this is a classic theme using Timber/Twig
- **No `tailwind.config.js`** — Tailwind v4 uses CSS-first config exclusively
- **No Sass/SCSS/Less** — native CSS nesting + Tailwind handles everything
- **No jQuery** — vanilla JS only
- **No inline styles or scripts** via `wp_head` — use the Vite asset pipeline
- **No hardcoded URLs or paths** — use WordPress functions (`home_url()`, `get_template_directory_uri()`)
- **No direct database queries** — use WordPress/Timber APIs
- **No `echo` in PHP template files** — all output goes through Twig
- **No npm or yarn** — this project uses pnpm exclusively
- **No tracking code** — a plugin owns tag managers and analytics; the theme never prints tracking scripts or pixels
- **No hand-written JSON-LD, microdata, or head meta** — Yoast owns SEO output; extend its graph via `Tatami\Schema`
- **No hand-rolled page headers** — a `single-*`/`page-*` template must not contain its own `<header>`; override `{% block hero %}` and reuse `partials/hero.twig`, or skip it per `docs/hero.md` (enforced by `pnpm lint`)
- **No ACF field groups authored in the admin editor** — `acf-json/` is the sole author; house-tool groups start from `recipes/acf/`
- **No ACF repeater for social links** — they come from Yoast → Site representation
- **No media files bundled in the theme** — photos, video and posters come from ACF media fields (IDs); bespoke SVG artwork is a `views/svg/` partial

## Definition of done (template work)

Before calling any template work complete, load and eyeball — with `WP_DEBUG` on: the front page, the blog home *with more than one page of posts* (pagination must render), a category archive, a search with results and with none, and a 404. Run one keyboard-only pass: skip link, full nav including any submenus, focus visible throughout.

Run `pnpm site-check` against the running site (inputs in the site's `site-check.json`; see "Site check" in `docs/launch.md`). On each listed page it fails when there is no `<h1>`, warns when there is more than one, fails unless there is exactly one Yoast JSON-LD graph and no other `application/ld+json` block, and fails on any `itemscope`; each URL in `urls` must return what it states (a status, a redirect to a named page, or both), else 200 or a redirect. It exits non-zero on any failure.

Confirm the template renders exactly one `<h1>` of its own: on a site that uses Headings, the Heading, wherever the design places it, with the title as a `<p>` label, when the Heading is set, and the title otherwise; on a site that doesn't, the line the design makes the `<h1>` (see `docs/hero.md`). A writer's `<h1>` in the body does not count against it. Which `<h1>` the template rendered lives in review, not CI — `site-check` counts every `<h1>`, a writer's included, and the lint guardrail only catches hand-rolled `<header>`s; both will pass a template that inverts the heading rule.

Check the schema on the front page, a Professional, a Service, a post (one in each Attribution state the site uses), and a page with FAQs:

- The page carries exactly one JSON-LD graph — Yoast's `<script type="application/ld+json" class="yoast-schema-graph">` — and no other `application/ld+json` block or `itemscope` microdata (see `docs/schema.md`); `pnpm site-check` checks this on every page in `site-check.json`.
- Paste the graph into the [Rich Results Test](https://search.google.com/test/rich-results) or the [Schema Markup Validator](https://validator.schema.org/); it passes.

With JavaScript off (view-source or `curl`), the key content is in the page source: headings, body copy, FAQ answers, the Professional's name and job title, the address. Nothing that matters is injected by script.

Confirm AI search/retrieval bots are not blocked, in `robots.txt` (Yoast generates it) or at the host/CDN (e.g. Cloudflare's "Block AI bots" toggle).

## Launch

Production settings that must be in place before a site goes live — Yoast site representation, author archives, page types, llms.txt, AI bots, the Firm fields, the deploy ignore files, deleting content importers, the site check — are the checklist in `docs/launch.md`.

## Doc integrity

AGENTS.md, `docs/`, `recipes/`, and `CONTEXT.md` must describe the repo as it is. If a change makes a statement in any of them false (files, behavior, versions, security posture, a field a recipe ships), updating that file is part of the change. A house tool's invariants live here; its full behaviour lives in its doc — keep the two consistent, and keep this file to invariants and pointers.

## Base changes that sites must adopt

Every version bump adds an entry to `CHANGELOG.md`: what changed and, under **Upgrade**, the exact steps a derivative takes by hand when it pulls that version (edit a template, add a filter, delete a field group). An Upgrade step covers only what the merge can't show: changes outside the theme repo (the ignore files, database content), something that breaks without a conflict (a site filter that now clashes), and a decision only the site can make. How to resolve a conflict the merge does show is left to whoever merges, reading both sides. The Upgrade list is the one place those steps live — a derivative merging several versions works through them in order. A version that needs nothing from sites has no Upgrade list.

When a base change retires a field, a template pattern, or a setting that derivatives already use, sites adopt it by hand by default. A migration script is the exception: write one only when real content (not placeholders) must move on more than one site. It is then a one-off file in `scripts/`, run with `wp eval-file` — never a `lib/` class or a registered WP-CLI command, so it never ships to production or loads on a request — and it is deleted once every derivative has run it. `docs/` describe the theme as it is, never how to get there from an older version.

## Extending for a new site

When building a new site on Tatami:
1. Clone the base theme into the new project, then rename the remote and disable its push URL so the derivative can only pull:
   ```bash
   git remote rename origin upstream
   git remote set-url --push upstream DISABLED
   git switch -c site-build
   ```
   All site work goes on `site-build`; `main` only mirrors upstream (see "Identity").
2. Define brand colors and fonts in `src/css/tailwind.css` `@theme` block
3. Register custom post types and taxonomies in `lib/Site.lib.php` — `professional` and `service` under the house names. The Professional already gets `Tatami\Professional` through `post_classes()`; computed fields the site's templates need become methods on it
4. Set up ACF field groups per `docs/acf-fields.md`: hand-authored minimal JSON in `acf-json/` (committed), site-prefixed keys, ID return formats, no admin-UI authoring.
5. Copy the house-tool recipes from `recipes/acf/` into `acf-json/`, replacing `SITE` with the site's key prefix (see `docs/schema.md`, `docs/attribution.md`, `docs/related-posts.md`, `docs/hero.md` for what each one drives)
6. Build page templates in `views/` following the naming conventions above
7. Extract reusable sections into `views/modules/` and `views/partials/`
8. Add JS interactivity in `src/js/main.js` using the module pattern
9. Add reusable queries to `Tatami\Queries` (`lib/Queries.lib.php`), then call them from the appropriate router file and assign to context
10. Copy `recipes/wpe/wpe-ignore` into `app/public/` as both `.wpe-push-ignore` and `.wpe-pull-ignore`, so the theme's dev files never reach WP Engine (see `docs/deploy.md`). The theme folder stays `tatami`; the recipe's paths name it.
11. Before launch, work through `docs/launch.md`

## Agent skills

The base repo carries no ADRs and no agent skill config. Decision records for base development live outside the checkout in the maintainer's working folder, so a derivative never pulls them down. `CONTEXT.md` (the glossary) and `docs/` do ship — they describe the base, not any one site.

### Issue tracker

Issues are tracked as GitHub issues in `leungd/tatami` via the `gh` CLI; external PRs are not a triage surface.

### Triage labels

Canonical triage roles map 1:1 to their default label strings (`needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`).
