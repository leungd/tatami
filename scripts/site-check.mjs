import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

// The Definition of done's page checks, run against a running site. The site
// supplies its inputs in site-check.json at the theme root (see docs/launch.md);
// this script holds no site URLs.
const CONFIG = new URL('../site-check.json', import.meta.url);

const attr = (tag, name) => {
  const m = tag.match(
    new RegExp(`\\s${name}\\s*=\\s*(?:"([^"]*)"|'([^']*)'|([^\\s>]+))`, 'i'),
  );
  return m ? (m[1] ?? m[2] ?? m[3]) : null;
};

const plural = (n, one, many) => `${n} ${n === 1 ? one : many}`;

// Counts every <h1> in the markup, a writer's body <h1> included, so two only
// warn; which <h1> the template rendered stays a review check.
export function checkPage(html) {
  const failures = [];
  const warnings = [];

  const ldJson = [...html.matchAll(/<script\b[^>]*>/gi)]
    .map((m) => m[0])
    .filter(
      (tag) => (attr(tag, 'type') ?? '').trim() === 'application/ld+json',
    );
  const yoast = ldJson.filter((tag) =>
    (attr(tag, 'class') ?? '').split(/\s+/).includes('yoast-schema-graph'),
  ).length;
  const other = ldJson.length - yoast;

  const markup = html
    .replace(/<!--[\s\S]*?-->/g, '')
    .replace(/<(script|style)\b[^>]*>[\s\S]*?<\/\1\s*>/gi, '');
  const h1s = (markup.match(/<h1[\s>]/gi) ?? []).length;

  if (h1s === 0) failures.push('no <h1>');
  if (h1s > 1) warnings.push(`${h1s} <h1>s (a writer's body <h1> may be one)`);
  if (yoast === 0) failures.push('no Yoast JSON-LD graph');
  if (yoast > 1) failures.push(`${yoast} Yoast JSON-LD graphs`);
  if (other > 0) {
    failures.push(
      `${plural(other, 'other JSON-LD block', 'other JSON-LD blocks')}`,
    );
  }
  if (/<[a-z][^>]*\sitemscope[\s=>]/i.test(markup)) {
    failures.push('itemscope microdata');
  }

  return { failures, warnings };
}

export function oldUrlPasses(status) {
  return status === 200 || (status >= 300 && status < 400);
}

const fetchError = (err) => {
  const code = err.cause?.code ?? err.message;
  return /CERT|SELF_SIGNED|UNABLE_TO_VERIFY/.test(code)
    ? `${code}: trust the site's certificate (see docs/launch.md)`
    : code;
};

async function main() {
  let config;
  try {
    config = JSON.parse(readFileSync(CONFIG, 'utf8'));
  } catch (err) {
    console.error(
      `site-check: cannot read ${fileURLToPath(CONFIG)}: ${err.message}`,
    );
    console.error(
      '  The site supplies it; see "Site check" in docs/launch.md.',
    );
    process.exit(1);
  }
  const { baseUrl, pages = [], oldUrls = [] } = config;
  let failed = 0;
  let warned = 0;

  for (const path of pages) {
    const url = new URL(path, baseUrl);
    let result;
    try {
      const res = await fetch(url);
      result = res.ok
        ? checkPage(await res.text())
        : { failures: [`HTTP ${res.status}`], warnings: [] };
    } catch (err) {
      result = { failures: [fetchError(err)], warnings: [] };
    }
    const label = result.failures.length
      ? 'FAIL'
      : result.warnings.length
        ? 'WARN'
        : 'PASS';
    console.log(`${label} ${url}`);
    for (const f of result.failures) console.log(`  fail: ${f}`);
    for (const w of result.warnings) console.log(`  warn: ${w}`);
    if (result.failures.length) failed++;
    if (result.warnings.length) warned++;
  }

  for (const path of oldUrls) {
    const url = new URL(path, baseUrl);
    try {
      const res = await fetch(url, { redirect: 'manual' });
      const location = res.headers.get('location');
      const pass = oldUrlPasses(res.status);
      console.log(
        `${pass ? 'PASS' : 'FAIL'} ${url} → ${res.status}${location ? ` ${location}` : ''}`,
      );
      if (!pass) failed++;
    } catch (err) {
      console.log(`FAIL ${url}\n  fail: ${fetchError(err)}`);
      failed++;
    }
  }

  console.log(
    `\n${pages.length + oldUrls.length} checked: ${failed} failed, ${warned} warned`,
  );
  if (failed) process.exit(1);
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
  main();
}
