# Hero (house tool)

Every page's hero renders from `partials/hero.twig`, pulled in by `{% block hero %}` in `base.twig`, unless the page skips it under the rules in "Skipping the hero" below. **Never hand-roll a `<header>` in a `single-*` / `page-*` template** — override the block and reuse the partial. The partial exposes named blocks so derivatives *extend* the shell instead of duplicating it:

- `heroMedia` — the optional full-bleed featured image
- `heroBody` — the title region. By default it prints the title: the `<h1>` without a Heading, a `<p>` label with one (see "The `<h1>`: the Heading" below). It never prints the Heading itself; a site that wants the Heading in the hero prints it here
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
- still renders exactly one `<h1>` of its own (see "The `<h1>`" below);
- keeps a one-line `{# … #}` note saying the section sits outside the hero by design, so nobody moves it back into the partial.

## Featured images

Routers for singular views and the posts page (from the assigned Blog page) assign `$context['featured_image'] = Tatami\Queries::featured_image_with_fallback($post);` — a Timber image object with parent fallback (a page without a thumbnail inherits its parent's). Templates read `featured_image.src`, `featured_image.alt`, `featured_image.width`, `featured_image.height`; `partials/hero.twig` consumes it as the optional `heroMedia`. Derivative heroes build on this key.

## Page structure

`base.twig` wraps the hero and content in `<{{tag}}>`, defaulting to `<div>`. `single.php` sets `tag` to `article`, so every singular it routes — posts and every custom post type — renders inside `<article>`; `page.php` never sets it, so pages stay `<div>`. `footer.twig`, included by `{% block footer %}`, is the site's `<footer>` landmark — sites fill in its placed wrapper.

## The `<h1>`: the Heading

**Each template renders exactly one `<h1>` of its own.** That is the fixed rule; which line it is depends on whether the site uses Headings. On a site that does, it is the post's Heading, else its title. On a site that doesn't, the template decides: usually the title, or a line of the design's own, such as a hero message in a field of the page's (any page, not just the front page). `pnpm site-check` holds every site to the count.

The Heading is the post's keyword line, written by the content team in the house field `heading` ("Heading (the page's H1)"), distinct from the short title used in menus and breadcrumbs.

- **With a Heading**, the Heading is the `<h1>`, printed by the template wherever its design puts it, and the hero prints the title as a `<p>` label.
- **Without one**, the title is the `<h1>`. That holds for pages, Posts, Services and Professionals (a Professional's name is the `<h1>` unless a Heading is set). A site that uses Headings routes any other keyword line through `heading()`, so the rule stays one place.
- **Listing templates** (`archive`, `search`, `404`) have no Heading: their router-set `title` is the `<h1>`, through their own `heroBody` override. The blog index is the assigned Blog page, so it follows the rule like any page: a Heading on the Blog page is its `<h1>`, placed by the site's `page-{slug}.twig` (or its `index.twig`).

`heading()` returns the trimmed field, or `''` when it is blank or ACF is inactive. It lives on `Tatami\HousePost` (`lib/HousePost.lib.php`), the parent of `Tatami\Post`, `Tatami\Page` and `Tatami\Professional`, and the class Services load as. `post.heading_roles` applies the rule, the pure `Tatami\Heading::roles()` (`lib/Heading.lib.php`, tested in `tests/run.php`), and returns `{ h1, label }`, the label `''` when the title is the `<h1>`. Templates print that result; they never compare the Heading themselves.

**Where the Heading goes is each site's design.** The base fixes what the `<h1>` contains, never where it sits: the top of the content area, inside the hero, a sidebar. The hero partial prints only the title — the `<h1>` when the post has no Heading, a `<p>` label when it has one (`heading_roles.label` set) — so `page.twig`, `single.twig`, `index.twig` and `base.twig`'s default hero pass `heading_roles: post.heading_roles`, and listing templates pass none. The base templates never print the Heading. A site that adopts the Heading field places it in each template that shows a post with one, as `<h1>{{ post.heading_roles.h1 }}</h1>` (inside `{% if post.heading_roles.label %}`), wherever its design puts it — inside the hero by filling `heroBody`, or in the content. A template that never places it renders no `<h1>` for that post, and `pnpm site-check` fails the page. A site that doesn't adopt the field never sees a Heading: the hero prints the title as the `<h1>`, unless a template prints a design line of its own instead.

**The front page** is each site's own design, not bound to the hero partial: `base.twig`'s default hero skips it, and a site may embed the partial or build its own. Its template prints exactly one `<h1>`, its hero message, wherever the design puts it. On a site that uses Headings that is the front page's Heading, `post.heading_roles.h1`, whose source may be the site's own field read through `heading()`; on a site that doesn't, it is whatever the front page prints, often a field of its own, as on any page. The base `front-page.twig` is a stand-in that prints just that `<h1>` at the top of its content; a site replaces it.

**A site with its own keyword field** (`hero_heading`, say) overrides `heading()` to read it, in `Tatami\HousePost` for every type or in one post class for that type, and never renames the live field. A template that already prints that field as a body `<h1>` then drops that markup, or the page renders two.

**The `<h1>` the rule prints is plain text.** `Heading::roles()` keeps only the Heading's text — tags stripped, entities decoded — so `heading()` may return a WYSIWYG field's HTML (an accented heading, or a site's older field) and `heading_roles.h1` is clean text for an escaped `<h1>`. To keep the accent (`docs/acf-fields.md`, "Accented headings"), the template prints the field itself inside that same `<h1>` as inline markup only, `{{ post.meta('hero_heading')|striptags('<em>')|raw }}` (WYSIWYG output wraps it in a `<p>`, which can't sit in an `<h1>`), and only when `heading_roles.label` is set — that is, when the Heading is the `<h1>`; otherwise it prints `heading_roles.h1`.

**Posts** get no Heading field by default: a Post's title is its headline. A site that wants one adds `post` to the recipe's location rule; `Tatami\Post` already inherits `heading()`. A Service whose site needs a computed field gets its own class extending `Tatami\HousePost`, mapped in `post_classes()`.

Recipe: `recipes/acf/group_SITE_heading.json`, located on pages, Services and Professionals. Copy it into `acf-json/` and replace `SITE` with the site prefix (see `docs/acf-fields.md`), then place the Heading in the templates that show those types. Adopting the field is the site's choice; one that doesn't keeps the title as every `<h1>`. The field *name* `heading` is fixed: the base reads it. A site with a legacy Service or Professional post type name changes the location values to its own.

**Body `<h1>`s are the content team's.** An `<h1>` a writer puts in the body renders as written: the theme neither demotes it nor removes H1 from the editor. The theme guarantees only the `<h1>` it renders itself, so a page may carry a writer's second `<h1>`; Yoast's single-H1 check gives the writer that feedback.

**Heading level is semantic, not visual.** A `<p class="text-6xl">` title above an `<h1 class="text-5xl">` keyword line is correct markup. Do not equate "biggest text" with "the `<h1>`."

Why it matters: SEO is core business for this shop. The content team writes one keyword-rich line per page ("Family lawyers in Springfield" on a page titled "Family Law"), distinct from the short page title; promoting the short title over it starves the keyword heading. Review still checks that a page meant to rank has its Heading filled in.

`pnpm lint` enforces a **floor only**: it fails any page template that hand-rolls a `<header>`, including a per-section `<article><header>` — a section's heading group in a page template is a `<div>`, and page-level meta belongs in `heroBody`. Modules never extend a template, so they are outside the guard, but that is not a reason to extract a single-use section (see "Add a reusable module" in AGENTS.md). The guardrail is blind to `<h1>` placement — a template that inverts the heading rule still passes lint; that check happens in review (see "Definition of done" in AGENTS.md).
