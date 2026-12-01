import { readdirSync, readFileSync } from 'node:fs';
import { join, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const VIEWS_DIR = 'views';

// A page template extends base.twig, directly or through a shell such as
// page.twig. The hero shell (`<header class="fluid-grid">`) belongs only in
// partials/hero.twig, consumed via {% block hero %} in base.twig. A page template
// that writes its own <header> is reproducing the hero — the anti-pattern this
// guard exists to stop. The extends filter is self-limiting: the site chrome
// (header.twig), the hero partial and modules are included or embedded and
// extend nothing, so they are never targeted — no allowlist needed.
export function checkTemplate(relPath, content) {
  // Tolerant of quote style and Twig whitespace-control, because the guard's
  // real audience is derivative sites where that authoring drift appears.
  if (!/\{%-?\s*extends\s/.test(content)) return null;
  const lines = content.split('\n');
  for (let i = 0; i < lines.length; i++) {
    if (lines[i].includes('<header')) {
      return { file: relPath, line: i + 1 };
    }
  }
  return null;
}

// |tel returns the whole href ("tel:+15198215465"), so a literal "tel:" before
// it doubles the scheme. A tel: href built with a replace() map strips punctuation
// but drops the country code and mangles extensions — every phone link goes
// through |tel. Any template may contain one, so every file is checked.
export function checkTelHref(relPath, content) {
  const lines = content.split('\n');
  for (let i = 0; i < lines.length; i++) {
    if (/tel:[^"'{}]*\{\{[^}]*\|\s*(tel\b|replace\s*\()/.test(lines[i])) {
      return { file: relPath, line: i + 1 };
    }
  }
  return null;
}

export function collectTwigFiles(dir) {
  const out = [];
  for (const entry of readdirSync(dir, { withFileTypes: true })) {
    const full = join(dir, entry.name);
    if (entry.isDirectory()) {
      out.push(...collectTwigFiles(full));
    } else if (entry.name.endsWith('.twig')) {
      out.push(full);
    }
  }
  return out;
}

function main() {
  const violations = [];
  const telViolations = [];
  for (const file of collectTwigFiles(VIEWS_DIR)) {
    const rel = file.split(sep).join('/');
    const content = readFileSync(file, 'utf8');
    const violation = checkTemplate(rel, content);
    if (violation) violations.push(violation);
    const telViolation = checkTelHref(rel, content);
    if (telViolation) telViolations.push(telViolation);
  }
  for (const v of violations) {
    console.error(`hero-check: ${v.file}:${v.line}`);
    console.error(
      '  hand-rolled <header> — override {% block hero %} and embed partials/hero.twig instead.',
    );
  }
  for (const v of telViolations) {
    console.error(`tel-check: ${v.file}:${v.line}`);
    console.error(
      '  |tel returns the full href — write href="{{ phone|tel }}", without "tel:" or a replace() map.',
    );
  }
  if (violations.length || telViolations.length) process.exit(1);
}

// Run the CLI only when invoked directly, not when imported by tests.
if (process.argv[1] === fileURLToPath(import.meta.url)) {
  main();
}
