# Launch checklist

Set these on production before launch; each says where it lives.

- [ ] **Yoast SEO is active** (Plugins). House policy — without it the base outputs no schema.
- [ ] **Site representation** (Yoast SEO → Settings → Site representation): Organization, not Person; organisation name; logo; social profiles (Facebook, X handle, Other profiles). The same list feeds `{{ social_profiles }}` and the Organization's `sameAs` (see "Social profiles" in `docs/schema.md`).
- [ ] **Author archives off** (Yoast SEO → Settings → Advanced → Author archives). The theme already 404s them; this also drops them from the sitemaps and Yoast's graph. Tag and date archives need no setting: the theme 404s them and keeps tags out of core's and Yoast's sitemaps, which never list date archives.
- [ ] **Professional page type = Profile page** (Yoast SEO → Settings → Content types → the Professional post type → Schema → Page type).
- [ ] **One-Professional Firm only:** the About URL renders the Professional, a credited post's byline links to it, no Page has its slug (trash included), and the nav's About item points at the Professional (see "One-Professional Firm" in `docs/schema.md`).
- [ ] **llms.txt enabled** (Yoast SEO → Settings → Site features → llms.txt) and regenerated on production once content is final. Never ship a locally generated file.
- [ ] **Search/retrieval AI bots allowed**: `robots.txt` has no `Disallow` for them, and the host/CDN does not block them (Cloudflare → Security → Bots → "Block AI bots" off, or an allow rule for the retrieval agents). Training bots (GPTBot, ClaudeBot, Google-Extended, CCBot, …) are allowed by default unless the client decides otherwise — record the client's decision.
- [ ] **Firm type set** in `Site.lib.php` with the `tatami/schema/firm_type` filter (see `docs/schema.md`).
- [ ] **Firm fields filled** (Site Settings): the main Office address exactly as the Google Business Profile shows it; phone, fax, email; Offices only if there is more than one; Area served (see `docs/schema.md`).
- [ ] **Schema checks run** — the Definition-of-done schema checks in AGENTS.md, on the pages listed there.
- [ ] **Site check passes**: `pnpm site-check` exits 0 against the site, with the launch's old URLs in `urls` in `site-check.json` (see "Site check" below).
- [ ] **Theme dev files kept off WP Engine**: `recipes/wpe/wpe-ignore` is in `app/public/` as both `.wpe-push-ignore` and `.wpe-pull-ignore`, identical, and `/wp-content/themes/tatami/AGENTS.md` returns 404 on production with a cache-busting query (see `docs/deploy.md`).
- [ ] **Content importers deleted**: any script, class or WP-CLI command the site used to import its content is removed from the theme before the launch push. Import code is one-off and never ships to production.
- [ ] **Assets built before the push**: `pnpm build` ran; WP Engine never builds.

## Site check

`pnpm site-check` runs the Definition of done's page checks against the running site, so they are checked by command rather than by eye. It is not part of `pnpm test`: it needs a running site. Run it on Local before launch; to check production after the launch push, point `baseUrl` at the live site for that run.

The site supplies its inputs in `site-check.json` at the theme root, committed with the theme and kept off WP Engine by `recipes/wpe/wpe-ignore`. The base ships no copy and names no site URL:

```json
{
  "baseUrl": "https://example.local",
  "pages": [
    "/",
    "/blog/",
    "/about/",
    "/services/family-law/",
    "/team/jane-doe/",
    "/a-post/"
  ],
  "urls": [
    "/practice-areas/family/",
    { "url": "/old-about-page/", "redirect": "/about/", "status": 301 },
    { "url": "/?s=fees", "status": 404 }
  ]
}
```

- `baseUrl`: the site to check. `pages` and `urls` are paths resolved against it (a full URL is used as is).
- `pages`: the pages the Definition of done names — the front page, a Professional, a Service, a post in each Attribution state, a page with FAQs — plus any template worth a check. Each must return 2xx (redirects are followed), then:
  - no `<h1>` **fails**; more than one **warns**, since a writer may add a body `<h1>`. Which `<h1>` the template rendered stays a review check.
  - anything but exactly one Yoast graph (`<script type="application/ld+json" class="yoast-schema-graph">`) **fails**, as does any other `application/ld+json` block.
  - any `itemscope` microdata **fails**.
- `urls`: URLs checked for status only, fetched without following redirects — the previous site's URLs, and any page whose status matters. A bare path must return 200 or a 3xx. `{ "url", "redirect" }` must redirect to that page (compared as full URLs); `{ "url", "status" }` must return exactly that status, such as 404 for a page the site turns off. Give both, `{ "url", "redirect", "status": 301 }`, when the redirect must be permanent: a moved page's old URL should 301, so search engines carry its ranking to the new one, and a bare `redirect` passes a temporary 302 too.

A URL may sit in both lists: `urls` checks the status it returns, `pages` checks the page it serves. List an old URL that still resolves in both to check each.

A missing, empty or malformed `site-check.json` fails with the reason. The base check covers what every site shares; a site keeps its own checks for anything else it needs (forms, nav, its own schema nodes) in its own script.

It prints PASS, WARN or FAIL per URL and exits non-zero on any failure.

Local serves each site over HTTPS with its own self-signed certificate, which Node rejects (`DEPTH_ZERO_SELF_SIGNED_CERT`). Trust that one certificate for the run, rather than turning off TLS checks:

```bash
NODE_EXTRA_CA_CERTS="$HOME/Library/Application Support/Local/run/router/nginx/certs/<site>.local.crt" pnpm site-check
```
