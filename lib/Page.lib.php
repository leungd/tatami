<?php
/**
 * The Timber post class for a page.
 *
 * Facts about a page that templates present, computed here rather than in
 * Twig. Registered for the `page` post type in Tatami\Site::post_classes(),
 * so it applies wherever Timber loads a page: the page itself, the front page,
 * the posts page, listings and relationships alike.
 *
 * It extends Tatami\HousePost, so it carries heading() and heading_roles().
 * Methods follow the post-class rules: a method named like a meta key
 * shadows Timber's magic meta lookup in Twig, and PHP calls it with
 * parentheses. The site adds its own computed fields here as methods.
 *
 * @package  WordPress
 * @subpackage  Tatami
 */

namespace Tatami;

class Page extends HousePost {
}
