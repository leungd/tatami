import { test } from 'node:test';
import assert from 'node:assert/strict';
import { checkPage, oldUrlPasses } from './site-check.mjs';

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

test('an old URL passes on 200 or a redirect, fails otherwise', () => {
  assert.equal(oldUrlPasses(200), true);
  assert.equal(oldUrlPasses(301), true);
  assert.equal(oldUrlPasses(308), true);
  assert.equal(oldUrlPasses(404), false);
  assert.equal(oldUrlPasses(410), false);
  assert.equal(oldUrlPasses(500), false);
  assert.equal(oldUrlPasses(204), false);
});
