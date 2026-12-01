import { test } from 'node:test';
import assert from 'node:assert/strict';
import { checkGroups, readGroups, readConfig } from './acf-conventions.mjs';

const inferredNote =
  ' (prefix inferred; set "prefix" in acf-conventions.json if it is wrong)';

const group = (key, fields) => ({ key, title: 'Fixture', fields });
const field = (key, name, type, extra = {}) => ({ key, name, type, ...extra });

test('passes keys that carry the site prefix', () => {
  const groups = [
    group('group_acme_front_page', [
      field('field_acme_fp_hero_heading', 'hero_heading', 'text'),
    ]),
  ];
  assert.deepEqual(checkGroups(groups), []);
});

test('fails admin-generated group and field keys', () => {
  const groups = [
    group('group_acme_front_page', [
      field('field_acme_fp_intro', 'intro', 'text'),
    ]),
    group('group_64a1b2c3d4e5f', [
      field('field_64a1b2c3d4e60', 'intro', 'text'),
    ]),
  ];
  assert.deepEqual(checkGroups(groups), [
    'group_64a1b2c3d4e5f: the group key is not group_<prefix>_<slug>',
    `group_64a1b2c3d4e5f: field_64a1b2c3d4e60 does not start with field_acme_${inferredNote}`,
  ]);
});

test('fails a group whose prefix differs from the site prefix', () => {
  const groups = [
    group('group_acme_a', []),
    group('group_acme_b', []),
    group('group_other_c', [field('field_other_c_x', 'x', 'text')]),
  ];
  assert.deepEqual(checkGroups(groups), [
    `group_other_c: the group key does not start with group_acme_${inferredNote}`,
    `group_other_c: field_other_c_x does not start with field_acme_${inferredNote}`,
  ]);
});

test('passes media and relational fields that return IDs', () => {
  const groups = [
    group('group_acme_g', [
      field('field_acme_g_photo', 'photo', 'image', { return_format: 'id' }),
      field('field_acme_g_photos', 'photos', 'gallery', {
        return_format: 'id',
      }),
      field('field_acme_g_person', 'person', 'post_object', {
        return_format: 'id',
      }),
      field('field_acme_g_people', 'people', 'relationship', {
        return_format: 'id',
      }),
      field('field_acme_g_brochure', 'brochure', 'file', {
        return_format: 'id',
      }),
      field('field_acme_g_topics', 'topics', 'taxonomy', {
        return_format: 'id',
      }),
      field('field_acme_g_editor', 'editor', 'user', { return_format: 'id' }),
      field('field_acme_g_cta', 'cta', 'link', { return_format: 'array' }),
      field('field_acme_g_next', 'next', 'page_link'),
    ]),
  ];
  assert.deepEqual(checkGroups(groups), []);
});

test('fails media and relational fields that return objects or rely on the default', () => {
  const groups = [
    group('group_acme_g', [
      field('field_acme_g_photo', 'photo', 'image', { return_format: 'array' }),
      field('field_acme_g_people', 'people', 'relationship'),
      field('field_acme_g_brochure', 'brochure', 'file', {
        return_format: 'url',
      }),
      field('field_acme_g_topics', 'topics', 'taxonomy', {
        return_format: 'object',
      }),
      field('field_acme_g_editor', 'editor', 'user'),
    ]),
  ];
  assert.deepEqual(checkGroups(groups), [
    'group_acme_g: field_acme_g_photo (image) must set return_format "id"',
    'group_acme_g: field_acme_g_people (relationship) must set return_format "id"',
    'group_acme_g: field_acme_g_brochure (file) must set return_format "id"',
    'group_acme_g: field_acme_g_topics (taxonomy) must set return_format "id"',
    'group_acme_g: field_acme_g_editor (user) must set return_format "id"',
  ]);
});

test('passes required inside a repeater row, even within a group in the row', () => {
  const groups = [
    group('group_acme_g', [
      field('field_acme_g_title', 'title', 'text', { required: 0 }),
      field('field_acme_g_rows', 'rows', 'repeater', {
        sub_fields: [
          field('field_acme_g_row_name', 'name', 'text', { required: 1 }),
          field('field_acme_g_row_address', 'address', 'group', {
            sub_fields: [
              field('field_acme_g_row_city', 'city', 'text', { required: 1 }),
            ],
          }),
        ],
      }),
    ]),
  ];
  assert.deepEqual(checkGroups(groups), []);
});

test('fails required outside a repeater row', () => {
  const groups = [
    group('group_acme_g', [
      field('field_acme_g_title', 'title', 'text', { required: 1 }),
      field('field_acme_g_address', 'address', 'group', {
        sub_fields: [
          field('field_acme_g_city', 'city', 'text', { required: true }),
        ],
      }),
    ]),
  ];
  assert.deepEqual(checkGroups(groups), [
    'group_acme_g: field_acme_g_title is required outside a repeater row',
    'group_acme_g: field_acme_g_city is required outside a repeater row',
  ]);
});

test('passes repeaters side by side', () => {
  const groups = [
    group('group_acme_g', [
      field('field_acme_g_a', 'a', 'repeater', { sub_fields: [] }),
      field('field_acme_g_b', 'b', 'repeater', { sub_fields: [] }),
    ]),
  ];
  assert.deepEqual(checkGroups(groups), []);
});

test('fails a repeater nested in a repeater, directly or through a group or layout', () => {
  const inner = (key) => field(key, 'inner', 'repeater', { sub_fields: [] });
  const groups = [
    group('group_acme_g', [
      field('field_acme_g_a', 'a', 'repeater', {
        sub_fields: [inner('field_acme_g_a_inner')],
      }),
      field('field_acme_g_b', 'b', 'repeater', {
        sub_fields: [
          field('field_acme_g_b_group', 'g', 'group', {
            sub_fields: [inner('field_acme_g_b_inner')],
          }),
        ],
      }),
      field('field_acme_g_c', 'c', 'flexible_content', {
        layouts: [
          {
            key: 'layout_acme_g_c_quotes',
            name: 'quotes',
            sub_fields: [
              field('field_acme_g_c_rows', 'rows', 'repeater', {
                sub_fields: [inner('field_acme_g_c_inner')],
              }),
            ],
          },
        ],
      }),
    ]),
  ];
  assert.deepEqual(checkGroups(groups), [
    'group_acme_g: field_acme_g_a_inner is a repeater nested in a repeater',
    'group_acme_g: field_acme_g_b_inner is a repeater nested in a repeater',
    'group_acme_g: field_acme_g_c_inner is a repeater nested in a repeater',
  ]);
});

const recipe = group('group_SITE_people', [
  field('field_SITE_pp_title', 'job_title', 'text'),
  field('field_SITE_pp_links', 'links', 'repeater', {
    sub_fields: [
      field('field_SITE_pp_link_url', 'url', 'url', { required: 1 }),
    ],
  }),
]);

test('passes a site copy of a recipe that keeps its names and types and adds fields', () => {
  const copy = group('group_acme_people', [
    field('field_acme_pp_title', 'job_title', 'text'),
    field('field_acme_pp_links', 'links', 'repeater', {
      sub_fields: [
        field('field_acme_pp_link_url', 'url', 'url', { required: 1 }),
      ],
    }),
    field('field_acme_pp_bio', 'bio', 'textarea'),
  ]);
  assert.deepEqual(checkGroups([copy], [recipe]), []);
});

test('fails a site copy of a recipe that retypes a field it kept, and allows one it left out', () => {
  const copy = group('group_acme_people', [
    field('field_acme_pp_title', 'title', 'text'),
    field('field_acme_pp_links', 'links', 'repeater', {
      sub_fields: [
        field('field_acme_pp_link_url', 'url', 'page_link', { required: 1 }),
      ],
    }),
  ]);
  assert.deepEqual(checkGroups([copy], [recipe]), [
    'group_acme_people: recipe field links.url is page_link, the recipe has url',
  ]);
});

test('reads the SITE placeholder as the prefix of the recipes themselves', () => {
  assert.deepEqual(checkGroups([recipe], [recipe]), []);
});

const legacy = group('group_front_page', [
  field('field_fp_hero_heading', 'hero_heading', 'text'),
  field('field_fp_hero_image', 'hero_image', 'image', { return_format: 'id' }),
]);
const config = {
  legacyKeys: [
    'group_front_page',
    'field_fp_hero_heading',
    'field_fp_hero_image',
  ],
};

test('passes legacy unprefixed keys listed in the allowlist', () => {
  const groups = [legacy, group('group_acme_new', [])];
  assert.deepEqual(checkGroups(groups, [], config), []);
});

test('fails an unprefixed key the allowlist does not list', () => {
  const groups = [
    legacy,
    group('group_acme_new', []),
    group('group_about_page', [field('field_ab_intro', 'intro', 'text')]),
  ];
  assert.deepEqual(checkGroups(groups, [], config), [
    `group_about_page: the group key does not start with group_acme_${inferredNote}`,
    `group_about_page: field_ab_intro does not start with field_acme_${inferredNote}`,
  ]);
});

test('fails an allowlisted key that breaks another rule', () => {
  const broken = group('group_front_page', [
    field('field_fp_hero_heading', 'hero_heading', 'text', { required: 1 }),
    field('field_fp_hero_image', 'hero_image', 'image'),
  ]);
  assert.deepEqual(checkGroups([broken], [], config), [
    'group_front_page: field_fp_hero_heading is required outside a repeater row',
    'group_front_page: field_fp_hero_image (image) must set return_format "id"',
  ]);
});

test('reads a missing config as empty', () => {
  assert.deepEqual(
    readConfig(new URL('./no-such-file.json', import.meta.url).pathname),
    {},
  );
});

test('a stated prefix wins over the inferred one', () => {
  const groups = [
    group('group_front_page', [field('field_front_a', 'a', 'text')]),
    group('group_front_about', [field('field_front_b', 'b', 'text')]),
    group('group_acme_new', [field('field_acme_nw_c', 'c', 'text')]),
  ];
  assert.deepEqual(checkGroups(groups, [], { prefix: 'acme' }), [
    'group_front_page: the group key does not start with group_acme_',
    'group_front_page: field_front_a does not start with field_acme_',
    'group_front_about: the group key does not start with group_acme_',
    'group_front_about: field_front_b does not start with field_acme_',
  ]);
});

test('the site field groups and the recipes keep the house ACF conventions', () => {
  const recipes = readGroups(
    new URL('../recipes/acf/', import.meta.url).pathname,
  );
  const site = readGroups(new URL('../acf-json/', import.meta.url).pathname);
  assert.ok(recipes.length > 0);
  assert.deepEqual(checkGroups(recipes, recipes), []);
  const config = readConfig(
    new URL('../acf-conventions.json', import.meta.url).pathname,
  );
  assert.deepEqual(checkGroups(site, recipes, config), []);
});

test('fails a textarea that adds paragraphs or line breaks, passes plain text', () => {
  const groups = [
    group('group_acme_about', [
      field('field_acme_ab_plain', 'plain', 'textarea', { new_lines: '' }),
      field('field_acme_ab_unset', 'unset', 'textarea'),
      field('field_acme_ab_autop', 'autop', 'textarea', {
        new_lines: 'wpautop',
      }),
    ]),
  ];
  assert.deepEqual(checkGroups(groups), [
    'group_acme_about: field_acme_ab_autop (textarea) must set new_lines ""',
  ]);
});

test('fails a WYSIWYG without the basic toolbar or with media upload', () => {
  const groups = [
    group('group_acme_about', [
      field('field_acme_ab_ok', 'ok', 'wysiwyg', {
        toolbar: 'basic',
        media_upload: 0,
      }),
      field('field_acme_ab_full', 'full', 'wysiwyg', {
        toolbar: 'full',
        media_upload: 0,
      }),
      field('field_acme_ab_media', 'media', 'wysiwyg', { toolbar: 'basic' }),
    ]),
  ];
  assert.deepEqual(checkGroups(groups), [
    'group_acme_about: field_acme_ab_full (wysiwyg) must set toolbar "basic" and media_upload 0',
    'group_acme_about: field_acme_ab_media (wysiwyg) must set toolbar "basic" and media_upload 0',
  ]);
});

test('a site may store a recipe text field as another one-string type, not as a list', () => {
  const recipe = group('group_SITE_people', [
    field('field_SITE_pp_job_title', 'job_title', 'text'),
  ]);
  const select = group('group_acme_people', [
    field('field_acme_pp_job_title', 'job_title', 'select', { choices: {} }),
  ]);
  assert.deepEqual(checkGroups([select], [recipe]), []);
  const multiple = group('group_acme_people', [
    field('field_acme_pp_job_title', 'job_title', 'select', { multiple: 1 }),
  ]);
  assert.deepEqual(checkGroups([multiple], [recipe]), [
    'group_acme_people: recipe field job_title is select, the recipe has text',
  ]);
});
