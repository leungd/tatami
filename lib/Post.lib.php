<?php
/**
 * The Timber post class for a blog post.
 *
 * Facts about a post that templates present, computed here rather than in
 * Twig. Registered for the `post` post type in Tatami\Site::post_classes(),
 * so it applies wherever Timber loads a post: the single page, listings and
 * relationships alike.
 *
 * A method named like a meta key shadows Timber's magic meta lookup in Twig:
 * `post.primary_category` is the method. PHP calls it with parentheses:
 * `$post->primary_category` reads meta first and reaches the method only
 * while no meta of that name has a value, then caches whichever it got over
 * the method for later Twig reads.
 * The site adds its own computed fields here as methods.
 *
 *   {% set category = post.primary_category %}
 *   {% if category %}<a href="{{ category.link }}">{{ category.name|decode_entities }}</a>{% endif %}
 *   {% set attribution = post.attribution %}
 *
 * @package  WordPress
 * @subpackage  Tatami
 */

namespace Tatami;

use Timber\Post as TimberPost;
use Timber\Term;
use Timber\Timber;

class Post extends TimberPost {
    /**
     * The one category to show: Yoast's primary category when Yoast is active
     * and that term still resolves to a category, else the post's first
     * category. Null when the post has none.
     */
    public function primary_category(): ?Term {
        $primary_id = function_exists( 'yoast_get_primary_term_id' ) ? (int) yoast_get_primary_term_id( 'category', $this->ID ) : 0;
        $primary    = $primary_id ? Timber::get_term( $primary_id ) : null;
        if ( $primary instanceof Term && 'category' === $primary->taxonomy ) {
            return $primary;
        }

        $categories = get_the_category( $this->ID );

        return $categories ? Timber::get_term( $categories[0] ) : null;
    }

    /**
     * The post's public credit, from Tatami\Attribution::resolve():
     * `{ state, label, name, url }`.
     */
    public function attribution(): array {
        return Attribution::resolve( $this->ID );
    }
}
