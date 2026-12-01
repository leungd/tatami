import { test } from 'node:test';
import assert from 'node:assert/strict';
import { checkTemplate, checkTelHref } from './lint-templates.mjs';

test('flags a hand-rolled <header> in a page template', () => {
  const content = [
    "{% extends 'base.twig' %}",
    '{% block hero %}',
    '  <header class="fluid-grid">',
    '    <p>{{ title }}</p>',
    '  </header>',
    '{% endblock %}',
  ].join('\n');
  assert.deepEqual(checkTemplate('views/single-service.twig', content), {
    file: 'views/single-service.twig',
    line: 3,
  });
});

test('passes a page template that overrides hero via embed', () => {
  const content = [
    "{% extends 'base.twig' %}",
    '{% block hero %}',
    "  {% embed 'partials/hero.twig' with { title, featured_image } %}",
    '    {% block heroBody %}{{ parent() }}<p>{{ post.date }}</p>{% endblock %}',
    '  {% endembed %}',
    '{% endblock %}',
  ].join('\n');
  assert.equal(checkTemplate('views/single-service.twig', content), null);
});

test('flags a hand-rolled <header> in a template that extends page.twig', () => {
  const content = [
    "{% extends 'page.twig' %}",
    '{% block hero %}',
    '  <header class="fluid-grid"><h1>{{ title }}</h1></header>',
    '{% endblock %}',
  ].join('\n');
  assert.deepEqual(checkTemplate('views/page-our-team.twig', content), {
    file: 'views/page-our-team.twig',
    line: 3,
  });
});

test('ignores <header> in files that do not extend a template (site chrome, hero partial)', () => {
  const content = '<header>\n  <nav>…</nav>\n</header>';
  assert.equal(checkTemplate('views/header.twig', content), null);
});

test('ignores <header> in a module (modules never extend a template)', () => {
  const content = '<article>\n  <header>Card title</header>\n</article>';
  assert.equal(checkTemplate('views/modules/service-card.twig', content), null);
});

test('flags <header> even when extends uses double quotes and whitespace control', () => {
  const content = [
    '{%- extends "base.twig" -%}',
    '{% block hero %}',
    '  <header class="fluid-grid"><h1>{{ title }}</h1></header>',
    '{% endblock %}',
  ].join('\n');
  assert.deepEqual(checkTemplate('views/single-x.twig', content), {
    file: 'views/single-x.twig',
    line: 3,
  });
});

test('flags a literal tel: before the |tel filter', () => {
  const content = [
    '<a',
    '  href="tel:{{ office.phone_number|tel }}"',
    '>Call</a>',
  ].join('\n');
  assert.deepEqual(checkTelHref('views/footer.twig', content), {
    file: 'views/footer.twig',
    line: 2,
  });
});

test('flags a tel: href built with a replace() map', () => {
  const content = [
    '<a',
    "  href=\"tel:{{ phone|replace({'(': '', ')': '', ' ': '', '-': ''}) }}\"",
    '>Call</a>',
  ].join('\n');
  assert.deepEqual(checkTelHref('views/footer.twig', content), {
    file: 'views/footer.twig',
    line: 2,
  });
});

test('flags a tel: href with a hand-typed prefix before the replace() map', () => {
  const content = "<a href=\"tel:+1{{ phone|replace({'-': ''}) }}\">Call</a>";
  assert.deepEqual(checkTelHref('views/footer.twig', content), {
    file: 'views/footer.twig',
    line: 1,
  });
});

test('passes |tel used as the whole href, and a tel: built another way', () => {
  assert.equal(
    checkTelHref(
      'views/footer.twig',
      '<a href="{{ phone|tel }}">{{ phone }}</a>',
    ),
    null,
  );
  assert.equal(
    checkTelHref('views/footer.twig', '<a href="tel:{{ phone_digits }}">'),
    null,
  );
});
