<?php
/**
 * The parent of every house post class (Tatami\Post, Tatami\Page,
 * Tatami\Professional), and the post class Services load as directly.
 *
 * Carries the Heading: the post's keyword line, which the site's templates
 * print as the <h1> wherever the design puts it, the hero then printing the
 * title as a label (docs/hero.md). The base reads the house
 * field `heading` (recipes/acf/group_SITE_heading.json). A site whose keyword
 * field has another name overrides heading() to read it, here for every type
 * or in one post class for that type, and never renames the live field. It
 * may return a WYSIWYG field's HTML: heading_roles() keeps only its text.
 *
 *   {% set roles = post.heading_roles %}
 *   {% if roles.label %}<p>{{ roles.label }}</p>{% endif %}
 *   <h1>{{ roles.h1 }}</h1>
 *
 * @package  WordPress
 * @subpackage  Tatami
 */

namespace Tatami;

use Timber\Post as TimberPost;

class HousePost extends TimberPost {
    /**
     * The trimmed `heading` field, or '' when it is blank or ACF is inactive.
     * A site's override may return HTML; heading_roles() keeps only its text.
     */
    public function heading(): string {
        if ( ! function_exists( 'get_field' ) ) {
            return '';
        }

        return trim( (string) $this->meta( 'heading' ) );
    }

    /**
     * Which of the Heading and the title is the <h1>: `{ h1, label }`, the
     * label '' when the title is the <h1>.
     */
    public function heading_roles(): array {
        return Heading::roles( $this->heading(), $this->title() );
    }
}
