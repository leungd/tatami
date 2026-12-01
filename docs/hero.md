# Hero (house tool)

Every page's hero renders from `partials/hero.twig`, pulled in by `{% block hero %}` in `base.twig`, unless the page skips it under the rules in "Skipping the hero" below. **Never hand-roll a `<header>` in a `single-*` / `page-*` template** — override the block and reuse the partial. The partial exposes named blocks so derivatives *extend* the shell instead of duplicating it:

- `heroMedia` — the optional full-bleed featured image
- `heroBody` — the title region. By default it prints the Heading rule (see "The `<h1>`: the Heading" below): with a Heading, the title as a `<p>` label and the Heading as the `<h1>`; without one, the title as the `<h1>`
- `heroClasses` / `heroBodyClasses` — extra classes on the `<header>` and the body wrapper, for heroes that overlay the body on the media (e.g. `row-start-1` on both regions for a full-bleed video hero). They are the partial's own hooks for its layouts (see "A site's hero design"), not a per-template restyle

```twig
{% block hero %}
  {% embed 'partials/hero.twig' with { title, featured_image, heading_roles: post.heading_roles } %}
    {% block heroBody %}
      {{ parent() }}
      <p class="mt-4 text-sm">
        <time datetime="{{ post.date('c') }}">
          {{ __('Published %s', 'tatami')|format(post.date('F j, Y')) }}
        </time>
      </p>
    {% endblock %}
  {% endembed %}
{% endblock %}
```

`views/single.twig` is the working reference: on the `post` type it adds the published date, plus an updated date when `post.modified_date` falls on a different calendar day, each as `<time datetime>` (ISO 8601) wrapping a `__()`/`|format` label.

## A site's hero design

A site's hero design lives in its own copy of the hero partial: the site edits `views/partials/hero.twig` in place, as Site surface, never a second partial beside it. Templates that override `{% block hero %}` change content only: what goes in `heroBody` and `heroMedia` (a date, a byline, another image). The hero's layout and classes stay in the partial.

When the design has several hero layouts, the partial takes a `layout` parameter and branches on it in markup, so every layout lives in one file:

```twig
{# views/partials/hero.twig #}
{% set layout = layout|default('stacked') %}
…
{% if layout == 'split' %}
  <header class="fluid-grid lg:grid-rows-1">…</header>
{% else %}
  <header class="fluid-grid">…</header>
{% endif %}
```

A template that embeds the partial passes it (`with { title, featured_image, layout: 'split' }`). A page template on the Page shell cannot reach the embed's `with`, so the shell exposes the layout as one of its settings (see "Add a page template" in AGENTS.md) and passes it on.

A layout whose page top isn't image + title (e.g. an intro beside a map) drops the media and lays its columns out inside the body, text first, so the reading order matches the visual order when the columns stack.

## Skipping the hero

A page whose top section genuinely doesn't fit the frame may skip it. Try the frame first; skipping is the exception. The template:

- empties `{% block hero %}` — a page template extends `base.twig` directly rather than `page.twig`, since the hero is what the Page shell is for — and builds the section in `{% block content %}` as a `<div class="fluid-grid">`, never a `<header>`;
- still renders exactly one `<h1>` of its own, by the Heading rule: `post.heading_roles.h1`;
- keeps a one-line `{# … #}` note saying the section sits outside the hero by design, so nobody moves it back into the partial.

## Featured images

Routers for singular views and the posts page (from the assigned Blog page) assign `$context['featured_image'] = Tatami\Queries::featured_image_with_fallback($post);` — a Timber image object with parent fallback (a page without a thumbnail inherits its parent's). Templates read `featured_image.src`, `featured_image.alt`, `featured_image.width`, `featured_image.height`; `partials/hero.twig` consumes it as the optional `heroMedia`. Derivative heroes build on this key.

## Page structure

`base.twig` wraps the hero and content in `<{{tag}}>`, defaulting to `<div>`. `single.php` sets `tag` to `article`, so every singular it routes — posts and every custom post type — renders inside `<article>`; `page.php` never sets it, so pages stay `<div>`. `footer.twig`, included by `{% block footer %}`, is the site's `<footer>` landmark — sites fill in its placed wrapper.

## The `<h1>`: the Heading

**Each template renders exactly one `<h1>` of its own: the post's Heading, else its title.** The Heading is the post's keyword line, written by the content team in the house field `heading` ("Heading (the page's H1)"), distinct from the short title used in menus and breadcrumbs.

- **With a Heading**, the Heading is the `<h1>` and the title stays in the hero as a `<p>` label.
- **Without one**, the title is the `<h1>`. That holds for pages, Posts, Services and Professionals (a Professional's name is the `<h1>` unless a Heading is set).
- **Listing templates** (`archive`, `search`, `404`) have no Heading: their router-set `title` is the `<h1>`, through their own `heroBody` override. The blog index is the assigned Blog page, so it follows the rule like any page: a Heading on the Blog page is its `<h1>`, whether it renders through the site's `page-{slug}.twig` or the base `index.twig`.

`heading()` returns the trimmed field, or `''` when it is blank or ACF is inactive. It lives on `Tatami\HousePost` (`lib/HousePost.lib.php`), the parent of `Tatami\Post`, `Tatami\Page` and `Tatami\Professional`, and the class Services load as. `post.heading_roles` applies the rule, the pure `Tatami\Heading::roles()` (`lib/Heading.lib.php`, tested in `tests/run.php`), and returns `{ h1, label }`, the label `''` when the title is the `<h1>`. Templates print that result; they never compare the Heading themselves.

The hero partial's default `heroBody` prints the rule, so `page.twig`, `single.twig` and `base.twig`'s default hero pass `heading_roles: post.heading_roles` and get the right `<h1>` with no setting. The partial reads its `<h1>` from `heading_roles.h1`, or from `title` when `heading_roles` is absent or its `h1` empty (the listing templates), and renders whenever that `<h1>` is non-empty, so a post with a Heading and a blank title still gets one. **The front page** is each site's own design and never uses the hero partial; its title is never shown as a label. Its hero message is its Heading, and the template prints `post.heading_roles.h1` as its one `<h1>` wherever the design puts it — the title only when no Heading is set. A site whose hero message lives in another field reads it through `heading()` like any keyword field. `base.twig`'s default hero skips the front page, so a site's front page shows only its own hero, in `{% block hero %}` or wherever its design puts it. The base `front-page.twig` is a stand-in that prints just that `<h1>` at the top of its content; a site replaces it.

**Placing the Heading elsewhere.** The rule fixes what the `<h1>` contains, not where it sits. A template whose design puts the Heading at the top of the body overrides `{% block hero %}`, embedding the partial with a `heroBody` that prints only the label (`<p>{{ heading_roles.label }}</p>`) when one is set and the title as the `<h1>` otherwise, and prints `<h1>{{ heading_roles.h1 }}</h1>` in the body when the label is set. It never prints both, or neither.

**A site with its own keyword field** (`hero_heading`, say) overrides `heading()` to read it, in `Tatami\HousePost` for every type or in one post class for that type, and never renames the live field. A template that already prints that field as a body `<h1>` then drops that markup, or the page renders two.

**The `<h1>` the rule prints is plain text.** `Heading::roles()` keeps only the Heading's text — tags stripped, entities decoded — so `heading()` may return a WYSIWYG field's HTML (an accented heading, or a site's older field) and the hero still prints a clean, escaped `<h1>`. To keep the accent (`docs/acf-fields.md`, "Accented headings"), the template prints the field itself inside that same `<h1>` as inline markup only, `{{ post.meta('hero_heading')|striptags('<em>')|raw }}` (WYSIWYG output wraps it in a `<p>`, which can't sit in an `<h1>`), and only when `heading_roles.label` is set — that is, when the Heading is the `<h1>`; otherwise it prints `heading_roles.h1`.

**Posts** get no Heading field by default: a Post's title is its headline. A site that wants one adds `post` to the recipe's location rule; `Tatami\Post` already inherits `heading()`. A Service whose site needs a computed field gets its own class extending `Tatami\HousePost`, mapped in `post_classes()`.

Recipe: `recipes/acf/group_SITE_heading.json`, located on pages, Services and Professionals. Copy it into `acf-json/` and replace `SITE` with the site prefix (see `docs/acf-fields.md`). The field *name* `heading` is fixed: the base reads it. A site with a legacy Service or Professional post type name changes the location values to its own.

**Body `<h1>`s are the content team's.** An `<h1>` a writer puts in the body renders as written: the theme neither demotes it nor removes H1 from the editor. The theme guarantees only the `<h1>` it renders itself, so a page may carry a writer's second `<h1>`; Yoast's single-H1 check gives the writer that feedback.

**Heading level is semantic, not visual.** A `<p class="text-6xl">` title above an `<h1 class="text-5xl">` keyword line is correct markup. Do not equate "biggest text" with "the `<h1>`."

Why it matters: SEO is core business for this shop. The content team writes one keyword-rich line per page ("Family lawyers in Springfield" on a page titled "Family Law"), distinct from the short page title; promoting the short title over it starves the keyword heading. Review still checks that a page meant to rank has its Heading filled in.

`pnpm lint` enforces a **floor only**: it fails any page template that hand-rolls a `<header>`, including a per-section `<article><header>` — a section's heading group in a page template is a `<div>`, and page-level meta belongs in `heroBody`. Modules never extend a template, so they are outside the guard, but that is not a reason to extract a single-use section (see "Add a reusable module" in AGENTS.md). The guardrail is blind to `<h1>` placement — a template that inverts the heading rule still passes lint; that check happens in review (see "Definition of done" in AGENTS.md).
