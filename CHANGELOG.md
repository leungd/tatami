# Changelog

One entry per version, newest first. **Upgrade** lists what a derivative does by hand when it pulls that version; a version without it needs nothing. A derivative that skips versions works through every Upgrade list between its version and the new one, oldest first.

## 8.0.1 — 2026-12-01

- Development dependencies updated for open security advisories: `vite` to 8.4, and transitive `cross-spawn`, `brace-expansion`, `js-yaml`, `postcss` and `source-map-js` to patched versions. `@tailwindcss/typography` pins a vulnerable `postcss-selector-parser`, so `package.json` overrides it to `^6.1.5`. All of these run only at build time; nothing reaches WP Engine but `build/`, and the built CSS is unchanged.
- `docs/acf-fields.md`: a field's instructions may say what structured data it feeds, which the content team can't tell from the label.

## 8.0.0 — 2026-12-01

- The `<h1>` is the post's Heading, else its title; Derivatives keep their own notes in `SITE.md`; the conventions the Derivative audit found silent are written down, and the pieces sites kept rebuilding ship in the base. Major, because the Page shell's `hero_title_tag` setting is retired.
- The `<h1>` is the post's Heading, else its title (`docs/hero.md`). Each post class gains `heading()`, the trimmed house field `heading` or `''` when it is blank or ACF is inactive, and `heading_roles()`, which returns `{ h1, label }` from the pure `Tatami\Heading::roles()` (`lib/Heading.lib.php`, base plumbing, tested in `tests/run.php`). Both live on `Tatami\HousePost` (`lib/HousePost.lib.php`, site surface), the new parent of `Tatami\Post`, `Tatami\Page` and `Tatami\Professional`; Services load as it, through `post_classes()`. The hero partial prints only the title: the `<h1>` without a Heading, a `<p>` label with one. Where the Heading itself goes is each site's design, so the base templates never print it: a site that adopts the field places `post.heading_roles.h1` as the `<h1>` in its templates, wherever its design puts it. `page.twig`, `single.twig`, `index.twig` and `base.twig`'s default hero pass the hero `post.heading_roles`, and a Post with no body `<h1>` now has one, its title. The front page is not bound to the hero partial (`base.twig`'s default hero skips it), and its template prints one `<h1>`: its hero message, which on a site that uses Headings is its Heading; the base `front-page.twig` is a stand-in that prints just that. The rule keeps only the Heading's text, so a WYSIWYG heading field never puts markup in the `<h1>`. The recipe `recipes/acf/group_SITE_heading.json` ("Heading (the page's H1)") is located on pages, Services and Professionals; Posts are left out. `page.php` and `home.php` no longer search the body for an `<h1>`, and the Page shell's `hero_title_tag` setting is gone; nothing replaces them. Body `<h1>`s render as written. `CONTEXT.md` defines **Heading** and retires **Content page** and **Listing page**; the Definition of done checks the `<h1>` the template renders.
- AGENTS.md, Identity: a site's own notes live in `SITE.md` at the theme root, with `docs/site/` only when there is more to say. Base docs, `CONTEXT.md`, the recipes, the base lint and the base tests are read-only in a derivative; a base rule in the way is recorded in `SITE.md` and raised as an issue on the base repo. `recipes/wpe/wpe-ignore` excludes `SITE.md` and `docs/site/`, and `pnpm test` checks it does. The `.prettierignore` guidance names the patterns the Twig parser can't handle, not particular templates.
- Tag and date archives return 404 and render the 404 template (`Tatami\Site::disable_tag_and_date_archives()`, hooked on `template_redirect`), so thin archive pages are never indexed. Tags also leave core's sitemap (`remove_tag_sitemap()` on `wp_sitemaps_taxonomies`) and Yoast's (`exclude_tag_sitemap()` on `wpseo_sitemap_exclude_taxonomy`), so neither lists a URL that 404s; neither sitemap lists date archives. Category archives, author handling and search are unchanged. A site that needs those archives removes the 404 hook in `Tatami\Site::__construct()`, and for tag archives the two sitemap hooks beside it.
- A post's Attribution is a method on the post class: templates read `post.attribution` (`Tatami\Post::attribution()`), in lists as on the single page, and `single.php` no longer sets an `attribution` context variable. The `tatami/attribution/label` filter changes the label wording ("Written by", "Reviewed by", "Written on behalf of"); the resolver applies it, so the byline, share card and every other consumer agree. See `docs/attribution.md`.
- `Tatami\Site::options()` shapes the options page values, and `add_to_context()` fills `options` from it. It is always an array, empty without ACF (the key was missing before). A site shapes an options field there — repeater rows, IDs to objects — the way a post class shapes a post's fields; page context stays in the router.
- `Tatami\Page` (`lib/Page.lib.php`, site surface) is the Timber post class for pages, mapped for `page` in `Tatami\Site::post_classes()`. `post` on a page template, the front page and the posts page is now a `Tatami\Page`; it adds no methods yet, so pages render as before. Page-level methods go here.
- `pnpm lint` also fails a `tel:` href built with a `replace(…)` map (`tel-check`). Every phone link goes through `|tel`.
- Draft and private pages drop out of menus. `Tatami\Site::hide_unpublished_menu_pages()` filters `wp_nav_menu_objects` (so both `wp_nav_menu()` and Timber menus) through the pure `Tatami\Menus::visible()` (`lib/Menus.lib.php`, base plumbing, tested in `tests/run.php`): a page item stays only while its page is published; custom links and other object types always stay. A dropped page takes its sub-items with it, and a kept parent left with no sub-items loses `menu-item-has-children`. The admin menu editor still lists the item. AGENTS.md documents it under Security, with how a site removes it.
- The conventions the audit found silent are written down. AGENTS.md: post-class methods own a fact from the post's own fields even when it needs a query, calling `Tatami\Queries` for the fetch; modules may hydrate an ID they were handed and never query; a header menu that must follow content is a cached `Queries` method in `add_to_context()`, the one exception to keeping it lean; spacing follows the design's rhythm; social marks come from the design file, else Simple Icons, through the icon macro; a per-page JavaScript feature may load with dynamic `import()`; a Page shell setting that can be `false` defaults with `??`; duplicated slider copies get `inert`; form shortcodes print inside `shortcode_exists`; the theme prints no tracking code. `docs/hero.md`: a site's hero design lives in its own copy of the hero partial, templates change content only, and several layouts are a `layout` parameter. `docs/acf-fields.md`: field groups attach by page template or slug, never by page ID. `docs/launch.md`: content importers are deleted at launch.
- `pnpm test` runs the Node tests and the PHP tests both, and fails if either fails (a Node failure used to skip the PHP tests).
- `pnpm test` checks the house ACF conventions over every group in `acf-json/` and `recipes/acf/` (`scripts/acf-conventions.mjs`, tested with a passing and a failing case per rule): group and field keys carry the site prefix (stated in the site's `acf-conventions.json`, else inferred from the group keys), so admin-generated keys fail; image, gallery, file, post_object, relationship, taxonomy and user fields return IDs; `required` appears only inside a repeater row; no repeater nests in another; textareas store plain text and WYSIWYG fields use the basic toolbar without media upload; and a site's copy of a recipe keeps the type of every recipe field it kept (it may leave out one it doesn't use, and may store a text field as another one-string type, such as a select). In the bare base it runs over the recipes. `docs/acf-fields.md` describes the checks; like the other base tests they are read-only in a derivative, and the site's `acf-conventions.json` at the theme root, site-owned, states its prefix and lists the live keys that predate the prefix rule (`legacyKeys`), exact keys that skip the prefix rule only. `recipes/wpe/wpe-ignore` excludes the file.
- `pnpm site-check` runs the Definition of done's page checks against a running site (`scripts/site-check.mjs`, not part of `pnpm test`). The site lists its base URL, pages and URLs in `site-check.json` at the theme root; the base ships none, and a missing, empty or malformed file fails with the reason. Per page it fails on no `<h1>`, warns on more than one, fails unless there is exactly one Yoast JSON-LD graph and no other `application/ld+json` block, and fails on any `itemscope`; each entry in `urls` must return what it states (`{ url, status }`, `{ url, redirect }` for a redirect to a named page, or both for a redirect of a stated kind, such as a 301), or for a bare path 200 or a 3xx. The page checks are a pure function tested under `pnpm test`. `recipes/wpe/wpe-ignore` excludes `site-check.json`. See "Site check" in `docs/launch.md`, including how to trust Local's self-signed certificate.
- Upgrade steps 4 and 5 are catch-up steps, not changes in this version. Sites needed them from 6.2.4, when page templates moved onto the Page shell, and from 7.5.1, when `|decode_entities` replaced a site's own term-name decoding, but neither entry wrote them down.

**Upgrade**

1. Delete every `hero_title_tag` the site sets, passes or reads, and any copy of the body check (`str_contains( $post->post_content, '<h1' )`) in its routers. The hero now prints the title as an `<h1>` when there is no Heading (it printed a `<p>`), so search `views/` for `<h1`: a template that prints its own `<h1>` while its hero keeps the default now renders two. `base.twig`'s default hero skips the front page: check that the site's `front-page.twig` prints exactly one `<h1>`, its hero message, wherever that comes from. A site's own post class for Services or Professionals now extends `Tatami\HousePost` instead of `Timber\Post`.
2. If the site uses Headings, decide where each keyword line comes from and where each template prints it. A site that doesn't skips this step: its titles stay the `<h1>`. The source is set per type, or per page for a one-off like a front page's hero message, mixing the two as the site needs:
   - **The recipe field:** copy `recipes/acf/group_SITE_heading.json` into `acf-json/`, replacing `SITE`. Remove from its location any type that keeps an existing keyword field, so editors never see two, and change legacy post type names to the site's.
   - **An existing field** (`hero_heading`, say): override `heading()` to read it, in `Tatami\HousePost` or one post class, and never rename it. A field that belongs to one page is read when the post is that page.

   Then, in each template that shows a post with a Heading, print `<h1>{{ post.heading_roles.h1 }}</h1>` inside `{% if post.heading_roles.label %}` where the design puts it: the base templates never place it, and a page left without one fails `pnpm site-check`. A template that embeds the hero with its default `heroBody` passes it `heading_roles: post.heading_roles`, so the title becomes the label. Either source may be a WYSIWYG: the rule keeps only its text, and a template that wants the accent prints the field itself (`docs/hero.md`).
3. For each page whose body opens with the keyword line as an `<h1>`: on a site that uses Headings, move that line into the page's Heading field and delete it from the body, or the page renders two `<h1>`s, the title then the body's. A site without Headings leaves body `<h1>`s to the writers.
4. Find each page template that extends `base.twig` and keeps the hero (it fills or overrides `{% block hero %}` rather than emptying it). Change it to extend `page.twig`, delete the blocks it copied from the Page shell, and keep only the ones that differ, usually `content`. A page that skips the hero keeps extending `base.twig`.
5. Delete the site's own WordPress filter that entity-decodes term names (a `get_term`, `get_terms` or `term_name` hook calling `html_entity_decode`). Then print every term name with `|decode_entities`: `{{ category.name|decode_entities }}`. Without the filter, a name printed bare shows its entities.
6. Move the site's own notes out of the base's files (AGENTS.md, `docs/`, `CONTEXT.md`, `recipes/`, the base lint and tests) into `SITE.md` at the theme root, with `docs/site/` if there is more to say, and put those files back as the base ships them. A base rule the site had relaxed goes in `SITE.md` as a known conflict and becomes an issue on the base repo.
7. Replace the site's own Attribution Twig function (registered in `Tatami\Site::add_to_twig()`, such as `attribution(post)`) with `post.attribution`, then delete the function and any method it calls. In templates that read the `attribution` context variable from `single.php`, add `{% set attribution = post.attribution %}` before the byline. A site that rewrote the label text in its byline or its function moves the wording into a `tatami/attribution/label` filter in `Tatami\Site`.
8. Delete the site's own filter that hides draft or private pages from menus (typically on `wp_nav_menu_objects` or `wp_get_nav_menu_items` in `lib/Site.lib.php`) and the method it calls; the base now does this.
9. If the site already 404s tag or date archives itself, delete its own `template_redirect` callback that checks `is_tag()` or `is_date()`, and the `add_action` that registers it, from `lib/Site.lib.php`. The base hook does the same job.
10. Run `pnpm lint`. For each `tel-check` hit on a `replace(…)` map, change `href="tel:{{ x|replace({…}) }}"` to `href="{{ x|tel }}"`, inside a check that the field is set. Fix one hit and run it again: the check reports the first hit in each file.
11. Create `site-check.json` at the theme root (see "Site check" in `docs/launch.md`). If the site has its own running-site check, move what the base now covers into `site-check.json` (its pages, and its old URLs with the status or redirect each must return) and keep the rest in the site's own script.
12. Create `acf-conventions.json` at the theme root stating the site's key prefix: `{ "prefix": "acme" }`. Run `pnpm test`. List the live unprefixed keys it reports under `legacyKeys` in the same file, never renaming them, and fix the other failures in `acf-json/`. If the site has its own ACF convention tests, delete what the base now checks.
13. Re-copy `recipes/wpe/wpe-ignore` over `app/public/.wpe-push-ignore` and `app/public/.wpe-pull-ignore`. They sit outside the theme repo, so the merge can't update them, and the recipe now keeps `SITE.md`, `docs/site/`, `site-check.json` and `acf-conventions.json` off WP Engine.

## 7.5.1 — 2026-12-01

- House Twig helpers live in the base. `Tatami\Twig` (`lib/Twig.lib.php`, base plumbing) registers the filters `|tel` and `|decode_entities` on `timber/twig`; each is a pure function tested in `tests/run.php`.
  - `|tel` returns the whole href: `"(519) 821-5465 ext. 204"` → `tel:+15198215465,204`. Ten digits (or eleven starting with 1) get `+1`, a leading `+` keeps its country code, anything from the first letter on is an extension after a comma pause, and no digits returns `""`.
  - `|decode_entities` decodes text WordPress stored entity-encoded (term names), so autoescape encodes it once.
- `Tatami\Post` (`lib/Post.lib.php`, site surface) is the Timber post class for blog posts, mapped for `post` in `Tatami\Site::post_classes()`. `post.primary_category` is the post's one category to show, as a `Timber\Term` or `null`: Yoast's primary category when Yoast is active and the term still resolves to a category, else the post's first category. In PHP, call `$post->primary_category()`, with parentheses, as for `Tatami\Professional`.
- `pnpm lint` fails a template that writes a literal `tel:` before `|tel` (`tel-check`).
- AGENTS.md: "House Twig helpers". Check the list before adding a filter or function, and make a fact about one post a post-class method instead; a helper a second site needs goes to the base through an issue, never into a second site's `Site.lib.php`. `CONTEXT.md` defines **House helper**.

**Upgrade** — Twig refuses two filters with the same name, so a site that keeps its own `tel` or `decode_entities` filter fails on every page (`Filter "tel" is already registered`) until step 1 is done. The base's filter is the one that stays. The base registers no `primary_category` filter or function, so a site's own one raises no error and keeps running unnoticed; step 1 deletes it by name.

1. Delete from `Tatami\Site::add_to_twig()` the site's own `tel` and `decode_entities` filters and its `primary_category` filter or function, and any method they call, such as `tel_href()` or `primary_category()`.
2. Run `pnpm lint`. For each `tel-check` hit, change `href="tel:{{ x|tel }}"` to `href="{{ x|tel }}"`. Fix one hit and run it again: the check reports the first hit in each file.
3. Replace the other ways the site builds a phone link with `href="{{ x|tel }}"`: a `replace({…})` map after a literal `tel:`, a `preg_replace` in a router or `add_to_context()` that builds a `tel:` href (delete the context variable with it), or a hand-built `tel:` with an extension. The link must sit inside a check that the field is set, because an empty field gives `href=""`.
4. Check one phone link on the site. Each now dials `+1` plus the number (a number entered with `+` keeps its own code), and an extension follows a comma.
5. Search `views/` for `primary_category`. Every use becomes the method `x.primary_category`, which returns a `Timber\Term` or `null`.
   - `primary_category(x)` (a site function) and `x|primary_category` (a site filter) both become `x.primary_category`.
   - Where the old helper returned the name as a string, a printed `{{ category }}` becomes `{{ category.name|decode_entities }}`. A truthiness check such as `{% if category %}` keeps working.
   - Uses that already read `category.name` or `category.link` need no change.
6. A site with its own `timber/post/classmap` entry for `post`, or a class extending `Timber\Post` for blog posts: fold it into `post_classes()` and `Tatami\Post`. Expect a merge conflict in `post_classes()` and in `functions.php`'s require list; keep both sides.

## 7.5.0 — 2026-12-01

- Per-post data is shaped in PHP, not Twig. `Tatami\Professional` (`lib/Professional.lib.php`, site surface) is the Timber post class for the Professional post type, registered through `timber/post/classmap` in `Tatami\Site::post_classes()` and keyed by `Schema::post_types()`. It applies wherever Timber loads a Professional. Its methods shadow the magic meta lookup of the same name: `post.education` (rows with a school, trimmed), `post.services` (published Service posts, not IDs) and `post.profile_links` (URL strings, not rows). `post.meta('…')` still returns the raw value.
- AGENTS.md: "Shape per-post data (post classes)". Computed data is a post-class method; page context stays in the router through `Tatami\Queries`; Twig aliases only what it reads twice; a class string in a `{% set %}` is markup that wants extracting. `CONTEXT.md` defines **Post class**.

**Upgrade** — no output changes on a site that reads these fields through `post.meta('…')`.

1. Expect merge conflicts in `lib/Site.lib.php` (the constructor's filters, and `post_classes()` added after `register_taxonomies()`) and in `functions.php` (its require list). Keep both sides.
2. A site with its own `timber/post/classmap` filter or a class extending `Timber\Post` for Professionals: fold it into `post_classes()` and `Tatami\Professional`.
3. Search `views/` for Twig reads on a Professional of `.services`, `.education` or `.profile_links` that don't go through `meta('…')`; these now call the methods. In PHP, only `->services()` with parentheses calls the method; `$post->services` still returns the raw value, but it caches that value, so a later Twig `post.services` gets IDs too. Change such a property read to `->meta('services')`. `services` now yields Service posts, so drop any `Timber.get_post`/`get_posts`/`get_permalink` wrapped around it. `profile_links` yields strings, so `link.url` becomes `link`. `education` drops rows without a school.
4. A site whose `education`, `services` or `profile_links` field is not the recipe's type (an `education` WYSIWYG, say): delete that method from its `lib/Professional.lib.php`, so `post.education` reads the field again instead of returning `[]`.
5. Optional, the next time a Professional template is touched: replace its normalizing `{% set %}`s (`x is iterable ? x : []`, filters, joins) with `post.education` and the like, or with new methods on `Tatami\Professional`. Then delete a `single-professional.php` router or a professional branch in `single.php` that only shaped the post's own fields. Page context (related posts, other Professionals) stays in the router.

## 7.4.0 — 2026-11-30

- The Professional recipe adds an `education` repeater (`school`, `degree`, `year`). `Tatami\Schema` adds each distinct school to the Person as `alumniOf` (an EducationalOrganization). See `docs/schema.md`.
- AGENTS.md: a base version is a push, not a commit; commits between pushes share one version and one entry.

**Upgrade** — optional; a site without the field emits no `alumniOf`.

1. Copy the `education` field from `recipes/acf/group_SITE_professional.json` into the site's `acf-json/group_<site>_professional.json`, replacing `SITE`.
2. Re-enter each Professional's education into it, one row per degree.
3. Render the rows in the profile template (`post.meta('education')`), then delete the site's old education field and its markup.

## 7.3.1 — 2026-11-30

- AGENTS.md: a derivative's `main` mirrors `upstream/main` and never carries site work; the site lives on `site-build`, takes base updates by merging `main`, and builds each page on a `feat/…` branch from it. "Extending for a new site" creates `site-build` at setup.

**Upgrade**

1. A site whose work is on `main`: with `main` checked out and the working tree clean, run `git switch -c site-build`, then `git branch -f main upstream/main`. The site's commits stay on `site-build`; `main` becomes the base again. Then merge `main` into `site-build` for each later base version.

## 7.3.0 — 2026-11-30

- `.fluid-grid` is wider and its gaps smaller: `--content-max-width` is `--breakpoint-xl` (80rem, was `--breakpoint-lg`), and `--col-gap` tops out at 2.5rem (`clamp(1rem, 2.5vw, 2.5rem)`, was `clamp(1rem, 3vw, 4rem)`). Columns no longer narrow as the viewport widens. Layouts change only on viewports wider than about 1024px.

**Upgrade**

1. A site that keeps its current layout: set `--content-max-width: var(--breakpoint-lg)` and `--col-gap: clamp(1rem, 3vw, 4rem)` on `.fluid-grid` in its `src/css/tailwind.css`. Otherwise, check the site's pages at 1440px and 1920px.

## 7.2.3 — 2026-11-06

- The Professional recipe's instructions drop the schema jargon: `profile_links` is shorter and names no particular regulator, and `job_title` and `services` say what to enter, not where it goes in the graph.

**Upgrade**

1. Any site, optional: copy the new `job_title`, `profile_links` and `services` instructions into the site's `acf-json/group_<site>_professional.json`. Wording only — no field changes. A site that hasn't yet taken 7.2.2's optional step can take this one instead.

## 7.2.2 — 2026-11-06

- `partials/pagination.twig` renders the gap between page numbers as `…`, not the literal `&hellip;` Timber hands it.
- `home.php` sets `featured_image` from the posts page, so its hero shows the image like any other page.
- A Professional is anyone at the Firm with their own profile page, licensed or not; support staff with a profile are Professionals, staff without one are not (`CONTEXT.md`, `docs/schema.md`). The Professional recipe's `profile_links` instructions put the regulator's listing first only for a licensed Professional.

**Upgrade**

1. A site that carries its own fix for the pagination ellipsis or the posts page's `featured_image`: drop it in favour of the base's (expect a merge conflict in `views/partials/pagination.twig` or `home.php`).
2. Any site, optional: copy the new `profile_links` instructions into the site's `acf-json/group_<site>_professional.json`. Wording only — no field changes.

## 7.2.1 — 2026-10-19

- Removed the `wp tatami migrate-faqs` command; 7.2.0's FAQ upgrade is done by hand.
- AGENTS.md: "Base changes that sites must adopt" — upgrade steps live here, and migration scripts are the exception.
- Added this changelog, from 6.2.4 on.

## 7.2.0 — 2026-10-19

- FAQs are blocks. Writers insert an **FAQs** block (`tatami/faqs`) and add **Question** blocks (`tatami/faq`): an inline question, and an answer of Paragraph and List blocks. Each question renders as `<details>`/`<summary>` through `views/blocks/faq.twig`; the list through `views/blocks/faqs.twig`. Both ship without classes.
- `Tatami\Schema` builds FAQPage from the Question blocks instead of the `faqs` ACF repeater, so FAQs no longer need ACF. Yoast's FAQ block is hidden from the inserter.
- The `faqs` repeater recipe (`recipes/acf/group_SITE_faqs.json`) is removed. See `docs/faqs.md`.

**Upgrade** — a site that used the `faqs` repeater. The repeater's questions leave the schema as soon as this version is pulled.

1. Re-enter each post's real FAQs as an FAQs block in its content, with a Heading block above if the template supplied one. Placeholder rows can be dropped.
2. Move the site's FAQ design from the template that rendered the repeater into `views/blocks/faq.twig` and `views/blocks/faqs.twig`, then delete the repeater markup. A template that showed FAQs must output `post.content`.
3. Delete `acf-json/group_<site>_faqs.json` and anything that reads it (a site test, a page-setup script).
4. If merging conflicts on `package.json`'s `format` script, keep both sides: the site's own scripts and the base's added `'blocks/**/*.js'`.

## 7.1.1 — 2026-10-18

- `docs/schema.md`: the one-Professional Firm pattern, for a Firm whose About page is its one lawyer's bio.

## 7.1.0 — 2026-10-06

- `page.php` and `home.php` set `hero_title_tag` from the page body: `'p'` when the body carries its own `<h1>`, `'h1'` when it does not.

**Upgrade**

1. A page template whose `<h1>` lives outside the post body (an ACF field, a module) sets `{% set hero_title_tag = 'p' %}`.
2. A Listing page template that set `hero_title_tag` to `'h1'` can drop that line; the router now decides.

## 7.0.0 — 2026-10-05

- The Firm type is set in code with the `tatami/schema/firm_type` filter, not a Site Settings field (unset → ProfessionalService). The `firm_type` select is removed from the Site Settings recipe.
- `views/page.twig` embeds `partials/hero.twig` and exposes one setting, `hero_title_tag`, as a top-level `{% set %}` written `|default(...)`.

**Upgrade**

1. A site that saved a Firm type adds `add_filter( 'tatami/schema/firm_type', fn() => '<type>' );` to `Site.lib.php` (`legal`, `accounting`, `financial` or `professional`) and removes `firm_type` from its `acf-json/` Site Settings group.
2. A site with its own `views/page.twig` keeps its design and embeds the hero the same way: `{% set hero_title_tag = hero_title_tag|default('p') %}` at the top, passed into the hero embed.

## 6.2.4 — 2026-09-30

- Page templates extend `page.twig`, the Page shell, and override only what differs; a page that skips the hero extends `base.twig` directly.
- `pnpm lint`'s hero guard checks every template that extends another, not only those extending `base.twig`.

**Upgrade**

1. Run `pnpm lint`. A page template it now flags for a hand-rolled `<header>` moves that markup into the hero (`docs/hero.md`).
