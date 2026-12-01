import { test } from 'node:test';
import assert from 'node:assert/strict';
import { checkPage, checkUrl, configProblems } from './site-check.mjs';

const graph =
  '<script type="application/ld+json" class="yoast-schema-graph">{"@context":"https://schema.org","@graph":[]}</script>';
const page = (body, head = graph) =>
  `<!doctype html><html><head>${head}</head><body>${body}</body></html>`;

test('a page with one <h1> and one Yoast graph passes', () => {
  assert.deepEqual(checkPage(page('<h1 class="text-5xl">Title</h1>')), {
    failures: [],
    warnings: [],
  });
});

test('a page with no <h1> fails', () => {
  const { failures } = checkPage(page('<p>Title</p><h2>Section</h2>'));
  assert.equal(failures.length, 1);
  assert.match(failures[0], /no <h1>/);
});

test('a page with two <h1>s warns but does not fail', () => {
  const result = checkPage(page('<h1>Title</h1><div><h1>Body</h1></div>'));
  assert.deepEqual(result.failures, []);
  assert.equal(result.warnings.length, 1);
  assert.match(result.warnings[0], /2 <h1>s/);
});

test('an <h1> inside a script, style or comment does not count', () => {
  const html = page(
    '<!-- <h1>old</h1> --><script>const t = "<h1>x</h1>";</script><style>h1{}</style><p>Title</p>',
  );
  assert.match(checkPage(html).failures[0], /no <h1>/);
});

test('a page with no Yoast graph fails', () => {
  const { failures } = checkPage(page('<h1>Title</h1>', ''));
  assert.equal(failures.length, 1);
  assert.match(failures[0], /no Yoast JSON-LD graph/);
});

test('a second Yoast graph fails', () => {
  const { failures } = checkPage(page('<h1>Title</h1>', graph + graph));
  assert.equal(failures.length, 1);
  assert.match(failures[0], /2 Yoast JSON-LD graphs/);
});

test('any other JSON-LD block fails, in either attribute order and quote style', () => {
  const other =
    "<script class='plugin-schema' type='application/ld+json'>{}</script>";
  const { failures } = checkPage(page('<h1>Title</h1>', graph + other));
  assert.equal(failures.length, 1);
  assert.match(failures[0], /1 other JSON-LD block/);
});

test('the Yoast graph is found with class before type and single quotes', () => {
  const head =
    "<script class='yoast-schema-graph' type='application/ld+json'>{}</script>";
  assert.deepEqual(checkPage(page('<h1>Title</h1>', head)).failures, []);
});

test('itemscope microdata fails', () => {
  const { failures } = checkPage(
    page(
      '<h1>Title</h1><div itemscope itemtype="https://schema.org/Person"></div>',
    ),
  );
  assert.equal(failures.length, 1);
  assert.match(failures[0], /itemscope/);
});

test('the word itemscope in text is not microdata', () => {
  assert.deepEqual(
    checkPage(page('<h1>Title</h1><p>We never use itemscope here.</p>'))
      .failures,
    [],
  );
});

const base = 'https://example.local';

test('a plain URL passes on 200 or a redirect, fails otherwise', () => {
  for (const status of [200, 301, 308]) {
    assert.equal(checkUrl('/old/', status, null, base), null);
  }
  for (const status of [404, 410, 500, 204]) {
    assert.match(
      checkUrl('/old/', status, null, base),
      new RegExp(`HTTP ${status}`),
    );
  }
});

test('a URL with a stated status must return exactly that status', () => {
  assert.equal(checkUrl({ url: '/?s=x', status: 404 }, 404, null, base), null);
  assert.match(
    checkUrl({ url: '/?s=x', status: 404 }, 200, null, base),
    /HTTP 200, expected 404/,
  );
});

test('a URL with a stated redirect must redirect to that page', () => {
  const entry = { url: '/old-about/', redirect: '/about/' };
  assert.equal(checkUrl(entry, 301, '/about/', base), null);
  assert.equal(
    checkUrl(entry, 301, 'https://example.local/about/', base),
    null,
  );
  assert.match(
    checkUrl(entry, 301, '/', base),
    /redirects to https:\/\/example.local\/, expected/,
  );
  assert.match(
    checkUrl(entry, 200, null, base),
    /HTTP 200, expected a redirect/,
  );
});

test('a redirect with a stated status must be that kind of redirect', () => {
  const entry = { url: '/old-about/', redirect: '/about/', status: 301 };
  assert.equal(checkUrl(entry, 301, '/about/', base), null);
  assert.match(
    checkUrl(entry, 302, '/about/', base),
    /HTTP 302, expected a 301 redirect to \/about\//,
  );
  assert.match(checkUrl(entry, 301, '/', base), /redirects to/);
});

test('a usable config passes, an unusable one says why', () => {
  assert.deepEqual(
    configProblems({
      baseUrl: base,
      pages: ['/'],
      urls: ['/old/', { url: '/x/', status: 404 }],
    }),
    [],
  );
  assert.deepEqual(configProblems({}), [
    'baseUrl must be a full URL, e.g. "https://example.local"',
    'pages and urls are both empty: nothing to check',
  ]);
  assert.deepEqual(configProblems({ baseUrl: base, urls: [{ url: '/x/' }] }), [
    'urls: {"url":"/x/"} must be a path, { url, status } or { url, redirect }',
  ]);
  assert.deepEqual(
    configProblems({
      baseUrl: base,
      urls: [{ url: '/x/', redirect: '/y/', status: 200 }],
    }),
    [
      'urls: {"url":"/x/","redirect":"/y/","status":200} pairs a redirect with a status that is not a redirect',
    ],
  );
  assert.deepEqual(configProblems({ baseUrl: base, oldUrls: ['/a/'] }), [
    'pages and urls are both empty: nothing to check',
    'oldUrls is now urls',
  ]);
});

test('an <h1> inside a template element does not count', () => {
  const html = page('<template><h1>Card</h1></template><h1>Title</h1>');
  assert.deepEqual(checkPage(html).warnings, []);
});
