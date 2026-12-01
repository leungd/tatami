<?php
/**
 * House Twig helpers: the filters and functions every derivative needs,
 * registered once here so no site re-implements them. Each is a static
 * function; the pure ones are tested in tests/run.php. This class only
 * registers them on `timber/twig`. Site-only helpers go in
 * Tatami\Site::add_to_twig().
 *
 * Twig refuses a second filter or function of the same name ("Filter "tel" is
 * already registered"), so a site that also registers a house helper fails on
 * every page until it deletes its own. Filters and functions are separate
 * namespaces: a site *filter* named like a house *function* does not clash.
 *
 *   <a href="{{ options.phone_number|tel }}">{{ options.phone_number }}</a>
 *   {{ term.name|decode_entities }}
 *   {% set category = primary_category(post) %}{{ category ? category.name|decode_entities }}
 *
 * @package  WordPress
 * @subpackage  Tatami
 */

namespace Tatami;

use Timber\Term;
use Timber\Timber;
use Twig\Environment;
use Twig\TwigFilter;
use Twig\TwigFunction;

class Twig {
    public function __construct() {
        add_filter( 'timber/twig', [ $this, 'register' ] );
    }

    public function register( Environment $twig ): Environment {
        $twig->addFilter( new TwigFilter( 'tel', [ self::class, 'tel' ] ) );
        $twig->addFilter( new TwigFilter( 'decode_entities', [ self::class, 'decode_entities' ] ) );
        $twig->addFunction( new TwigFunction( 'primary_category', [ self::class, 'primary_category' ] ) );

        return $twig;
    }

    /**
     * A phone number as written, as a complete tel: href:
     * "(519) 821-5465 ext. 204" → "tel:+15198215465,204".
     *
     * Everything from the first letter on is the extension, dialled after a
     * comma pause. A number entered with a leading + keeps its own country
     * code; ten digits, or eleven starting with 1, are North American and get
     * +1; any other length is dialled as written. No digits → "".
     */
    public static function tel( $number ): string {
        $parts     = preg_split( '/\p{L}/u', trim( (string) $number ), 2 );
        $main      = $parts[0];
        $digits    = preg_replace( '/\D/', '', $main );
        $extension = preg_replace( '/\D/', '', $parts[1] ?? '' );

        if ( '' === $digits ) {
            return '';
        }

        if ( str_starts_with( $main, '+' ) ) {
            $digits = '+' . $digits;
        } elseif ( 10 === strlen( $digits ) ) {
            $digits = '+1' . $digits;
        } elseif ( 11 === strlen( $digits ) && str_starts_with( $digits, '1' ) ) {
            $digits = '+' . $digits;
        }

        return 'tel:' . $digits . ( '' === $extension ? '' : ',' . $extension );
    }

    /**
     * Text WordPress stored entity-encoded (term names, option values),
     * decoded so Twig's autoescape encodes it exactly once: "Wills &amp; Estates" → "Wills & Estates".
     */
    public static function decode_entities( $text ): string {
        return html_entity_decode( (string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    }

    /**
     * A post's one category to show: Yoast's primary category when Yoast is
     * active and that term still exists, else the post's first category.
     * Takes a Timber post, a WP_Post or an ID; null when it has none.
     */
    public static function primary_category( $post ): ?Term {
        $post_id = is_object( $post ) ? (int) $post->ID : (int) $post;

        $primary_id = function_exists( 'yoast_get_primary_term_id' ) ? (int) yoast_get_primary_term_id( 'category', $post_id ) : 0;
        $primary    = $primary_id ? Timber::get_term( $primary_id ) : null;
        if ( $primary instanceof Term && 'category' === $primary->taxonomy ) {
            return $primary;
        }

        $categories = get_the_category( $post_id );

        return $categories ? Timber::get_term( $categories[0] ) : null;
    }
}
