import { existsSync, readdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';

// The house ACF conventions (docs/acf-fields.md), checked over parsed field
// groups. checkGroups() returns one message per violation, empty when they hold.
// The site prefix comes from the site's acf-conventions.json ({ prefix,
// legacyKeys }). Without one it is inferred: the first segment of the group keys
// (group_<prefix>_<slug>) that most groups share, and a failure says so, since
// unlisted legacy groups can outvote the real prefix. Recipes carry SITE there,
// so the same checks run over them unchanged. Legacy keys skip the prefix rule
// only, and play no part in inferring the prefix.

const ID_TYPES = [
  'image',
  'gallery',
  'file',
  'post_object',
  'relationship',
  'taxonomy',
  'user',
];

const childrenOf = (field) => [
  ...(field.sub_fields ?? []),
  ...(field.layouts ?? []).flatMap((layout) => layout.sub_fields ?? []),
];

const walk = (fields, visit, inRepeater = false) => {
  for (const field of fields ?? []) {
    visit(field, inRepeater);
    walk(childrenOf(field), visit, inRepeater || field.type === 'repeater');
  }
};

const prefixOf = (key) =>
  /^group_([A-Za-z0-9]+)_./.exec(key ?? '')?.[1] ?? null;

const sitePrefix = (groups, legacy) => {
  const counts = new Map();
  for (const group of groups) {
    if (legacy.has(group.key)) continue;
    const prefix = prefixOf(group.key);
    if (prefix) counts.set(prefix, (counts.get(prefix) ?? 0) + 1);
  }
  return [...counts].sort((a, b) => b[1] - a[1])[0]?.[0] ?? null;
};

// Field types that store one plain string, so the base reads them alike: a
// site may swap one for another (a select where the design needs fixed
// values). A multiple select stores an array, so it is its own kind.
const STRING_TYPES = [
  'text',
  'textarea',
  'select',
  'radio',
  'button_group',
  'email',
  'url',
];
const kindOf = (field) =>
  STRING_TYPES.includes(field.type) &&
  !(field.type === 'select' && field.multiple)
    ? 'string'
    : field.type;

// Name path → field for every named field, so a.b is sub-field b of field a.
const fieldTypes = (fields, path = '', out = new Map()) => {
  for (const field of fields ?? []) {
    const name = path ? `${path}.${field.name}` : field.name;
    if (field.name) out.set(name, field);
    fieldTypes(childrenOf(field), name, out);
  }
  return out;
};

const checkParity = (group, recipe) => {
  const problems = [];
  const types = fieldTypes(group.fields);
  for (const [name, field] of fieldTypes(recipe.fields)) {
    const own = types.get(name);
    if (own && kindOf(own) !== kindOf(field)) {
      problems.push(
        `recipe field ${name} is ${own.type}, the recipe has ${field.type}`,
      );
    }
  }
  return problems;
};

export function checkGroups(
  groups,
  recipes = [],
  { prefix: stated, legacyKeys = [] } = {},
) {
  const legacy = new Set(legacyKeys);
  const inferred = sitePrefix(groups, legacy);
  const prefix = stated ?? inferred ?? '<prefix>';
  const source = stated
    ? ''
    : ` (prefix inferred; set "prefix" in acf-conventions.json if it is wrong)`;
  const problems = [];
  for (const group of groups) {
    const report = (message) => problems.push(`${group.key}: ${message}`);
    const own = prefixOf(group.key);
    if (!legacy.has(group.key)) {
      if (!own) report('the group key is not group_<prefix>_<slug>');
      else if (own !== prefix)
        report(`the group key does not start with group_${prefix}_${source}`);
    }

    walk(group.fields, (field, inRepeater) => {
      if (
        !legacy.has(field.key) &&
        !field.key?.startsWith(`field_${prefix}_`)
      ) {
        report(`${field.key} does not start with field_${prefix}_${source}`);
      }
      if (ID_TYPES.includes(field.type) && field.return_format !== 'id') {
        report(`${field.key} (${field.type}) must set return_format "id"`);
      }
      if (field.required && !inRepeater) {
        report(`${field.key} is required outside a repeater row`);
      }
      if (field.type === 'repeater' && inRepeater) {
        report(`${field.key} is a repeater nested in a repeater`);
      }
      if (field.type === 'textarea' && (field.new_lines ?? '') !== '') {
        report(`${field.key} (textarea) must set new_lines ""`);
      }
      if (
        field.type === 'wysiwyg' &&
        (field.toolbar !== 'basic' || Number(field.media_upload) !== 0)
      ) {
        report(
          `${field.key} (wysiwyg) must set toolbar "basic" and media_upload 0`,
        );
      }
    });

    const recipe = recipes.find(
      (r) => r.key.replace('SITE', prefix) === group.key,
    );
    if (recipe) checkParity(group, recipe).forEach(report);
  }
  return problems;
}

export function readGroups(dir) {
  if (!existsSync(dir)) return [];
  return readdirSync(dir)
    .filter((file) => file.endsWith('.json'))
    .sort()
    .map((file) => JSON.parse(readFileSync(join(dir, file), 'utf8')));
}

export function readConfig(file) {
  if (!existsSync(file)) return {};
  return JSON.parse(readFileSync(file, 'utf8'));
}
