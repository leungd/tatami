# Schema (house tool)

Yoast SEO owns SEO output (house ADR): titles, meta descriptions, canonical, Open Graph, and the single JSON-LD graph. **The theme never prints JSON-LD, microdata, or head meta.** `Tatami\Schema` (`lib/Schema.lib.php`) adds the site's facts to Yoast's graph through the `wpseo_schema_graph` filter — never a second graph.

- **Facts come from house-named ACF fields.** The field names below are fixed because `Tatami\Schema` reads them; keys stay site-prefixed.
- **No-ops cleanly.** Without Yoast the filter is never registered; without ACF the only change is a post's Attribution, which falls back to the Firm. Empty fields leave Yoast's graph unchanged, and a graph with no `#organization` piece (a site represented as a Person in Yoast) is returned as-is.
- **Firm → Organization.** With the Firm fields filled, Yoast's Organization piece gains the Firm-type subtype on its `@type` (`legal` → `LegalService`, `accounting` → `AccountingService`, `financial` → `FinancialService`, anything else or unset → `ProfessionalService`), a structured `PostalAddress`, `telephone`, `faxNumber`, and `email`.
- **Firm type is set in code, not by editors.** It never changes over a site's life, and a dropdown would show a law firm's editors the other kinds of firm. The site sets it with one line in `Site.lib.php`; unset, the Firm is a `ProfessionalService`:

  ```php
  add_filter( 'tatami/schema/firm_type', fn() => 'legal' ); // legal | accounting | financial | professional
  ```
- **Offices.** The Address above is the main office. Each additional Office (`offices` repeater — empty on a single-office site) becomes its own piece with the Firm's `@type`, a stable `@id` (`<home>/#/schema/office/<slug of name>`, or the 1-based row number when unnamed — renaming an Office changes its `@id`), `name`, a structured `address`, `telephone`, `faxNumber`, `email`, and `parentOrganization` → the Firm. The Organization lists them in row order as `department`. Office pieces are appended after Yoast's, leaving Yoast's order intact.
- **Area served.** `area_served` rows become the Organization's `areaServed`, a plain list of place names in row order. One list for the whole Firm — every Service inherits it; empty adds nothing.
- **Post types.** The base assumes the post type names `professional` and `service` (the URL rewrite slug is independent — e.g. `'rewrite' => [ 'slug' => 'lawyers' ]`). New sites register the CPTs under these house names. A site with legacy names maps them with one line in `Site.lib.php`, and everything in the base that needs either name reads it from `Tatami\Schema::post_types()`:

  ```php
  add_filter( 'tatami/schema/post_types', fn( $types ) => [ 'professional' => 'lawyer' ] + $types );
  ```

  A legacy services post type (`services`, `practice-area`) is mapped the same way: `[ 'service' => 'practice-area' ]`, or both keys in one array.
- **Professional → Person.** On a Professional single, a Person piece is appended after Yoast's (and any Office pieces) with a stable `@id` (`<profile URL>#person`), `name`, `url`, `worksFor` → the Firm, `jobTitle` (`job_title`), `sameAs` (`profile_links`), `alumniOf` (each distinct `school` in the `education` rows, as an EducationalOrganization with `name`), `knowsAbout` (the published `services`, each as a Service with `@id` `<service URL>#service`, `name`, `url`), and `image` → Yoast's `#primaryimage` (the featured image) when the graph has one. Empty fields omit their properties. The Person is the page's main entity: Yoast's WebPage piece gains `mainEntity` → the Person. Yoast's schema page type for Professionals is set to **Profile page** in Yoast's settings (Content types → the Professional post type → Schema) — a Launch checklist item, not code.
- **Service → Service.** On a Service single, a Service piece is appended after Yoast's (and any Office pieces) with a stable `@id` (`<service URL>#service`), `name`, `url`, `description` from the post's manual excerpt (omitted when it has none — WordPress's auto-excerpt of the body is not used), `provider` → the Firm, and `areaServed` = the Firm's Area served list (omitted when empty). The Service is the page's main entity: Yoast's WebPage piece gains `mainEntity` → the Service. Professionals link to Services through `knowsAbout` with the same `@id`, never the reverse — no new fields.
- **FAQs.** On any singular whose content has FAQ blocks, Yoast's WebPage piece gains `FAQPage` and one Question per block in `mainEntity` — see `docs/faqs.md`.
- **Attribution.** On a blog post the Article's `author` follows the post's Attribution (the Firm's Organization or the credited Person), `reviewedBy` marks a reviewing Professional, and Yoast's user-derived Person is removed — see `docs/attribution.md`.
- **The pure core is the test seam.** `Tatami\Schema::extend( array $graph, array $facts ): array` takes Yoast's graph plus plain facts and returns the graph, with no WordPress/ACF/Yoast calls; the adapter only gathers facts. Test it through `tests/` (see "Build & dev workflow" in AGENTS.md), asserting on the returned graph.

## Firm fields (per site)

Recipe: `recipes/acf/group_SITE_site_settings.json` — the site's Site Settings group (see "Options page" in `docs/acf-fields.md`). Copy it into `acf-json/` and replace `SITE` with the site prefix. It carries the `address` group (street, city, province, postal code, country), `phone_number`, `fax_number`, `email_address`, the `offices` repeater (additional offices only), and the `area_served` repeater. The instructions on each field tell editors to enter the address exactly as the Google Business Profile shows it.

## Professional fields (per site)

Who counts as a Professional is defined in `CONTEXT.md`. A non-licensed Professional (a profiled law clerk or assistant) uses the same post type, and their Person carries the same facts.

Recipe: `recipes/acf/group_SITE_professional.json` — `job_title`, the `profile_links` repeater (the regulator's listing first for a licensed Professional, then LinkedIn), the `education` repeater (`school`, `degree`, `year`; the profile template renders the rows, so the page shows what the schema says), and the `services` relationship. `Tatami\Professional` (`lib/Professional.lib.php`) shapes the same fields for templates — `post.education`, `post.services`, `post.profile_links` — by the rules the graph uses: rows without a school and blank links dropped, unpublished Services left out. Schema reads the fields itself, not through the class, so the base keeps the two in step; a site that changes a rule in its class leaves the graph on the base's rule. A site with legacy post type names changes the location value and the relationship's `post_type` to its own.

## One-Professional Firm

A Firm with one lawyer has no team page: its About page is the lawyer's bio. That bio is still a Professional, never a Page — the Person piece and a linked Attribution both need the Professional post type, and mapping `professional` to `page` would make every Page a Person. The site registers the post type with no archive and no rewrite slug, then serves its one post at the About URL from `Site.lib.php`, here `/about/`:

```php
public function register_post_types() {
    register_post_type( 'professional', [
        'labels'       => [ 'name' => __( 'About', 'tatami' ), 'singular_name' => __( 'Profile', 'tatami' ) ],
        'public'       => true,
        'show_in_rest' => true,
        'has_archive'  => false,
        'rewrite'      => false,
        'supports'     => [ 'title', 'editor', 'thumbnail', 'excerpt' ],
    ] );
    add_rewrite_rule( '^about/?$', 'index.php?professional=jane-doe', 'top' ); // the Professional's slug
}
```

```php
// in __construct()
add_filter( 'post_type_link', fn( $url, $post ) => 'professional' === $post->post_type ? home_url( '/about/' ) : $url, 10, 2 );
```

The path is the site's choice — `/about/` here, but `/our-lawyer/` or the lawyer's name works the same; the rewrite rule and the filter must name the same one. Keep the URL the old bio page had, so nothing needs a redirect. `get_permalink()` then returns that path, so the byline link, the Person's `@id` (`<path>#person`), Yoast's canonical and the sitemap all follow. Then:

- Delete the old About page (and empty the trash) so no Page claims the slug, then flush rewrite rules (Settings → Permalinks → Save).
- Point the nav's About item at the Professional, not a Page.
- The profile renders through `single-professional.twig`, with the hero like any single (`docs/hero.md`).
- Site representation stays an Organization. Representing the site as a Person drops the Firm's facts — the graph has no `#organization` piece to extend.

## Address (house tool)

`macros/address.twig` renders an `address` group in the Canadian format Google Business Profile uses, so the visible address matches the listing and the schema: single-line `100 King St W Suite 5600, Toronto, ON M5X 1C9`, or with `multiline` the street, `<br>`, then `Toronto, ON M5X 1C9`. Empty parts are skipped, country is not displayed (it exists for schema), and it emits no wrapper element — the caller places it.

```twig
{% from 'macros/address.twig' import address %}
<address class="not-italic">{{ address(options.address, true) }}</address>
```

## Social profiles (house tool)

The Firm's social profiles are entered in one place: **Yoast SEO → Settings → Site representation** (the Facebook and X fields plus "Other profiles"). Yoast already emits them as the Organization's `sameAs`; templates read the same list from `{{ social_profiles }}` (global context). Never add an ACF repeater for social links.

Each item is `{ network, url }`. `network` is inferred from the URL host by `Tatami\SocialProfiles::network()` — `facebook`, `x`, `instagram`, `linkedin`, `youtube`, `tiktok`, `threads`, `bluesky`, `pinterest`, `wikipedia`, `avvo`, or `link` for any other host — so the site's `macros/icon.twig` needs one glyph per network it uses plus a generic `link` glyph. The X field stores a handle; the list carries the built `https://x.com/<handle>` URL. Order follows Yoast (Facebook, X, then Other profiles); duplicate URLs are listed once. Without Yoast the list is empty.

```twig
{% from 'macros/icon.twig' import icon %}
{% if social_profiles is not empty %}
  <ul class="flex gap-4">
    {% for profile in social_profiles %}
      <li>
        <a href="{{ profile.url }}" target="_blank" rel="noopener noreferrer">
          {{ icon(profile.network) }}
          <span class="sr-only">{{ profile.network|capitalize }}</span>
        </a>
      </li>
    {% endfor %}
  </ul>
{% endif %}
```
