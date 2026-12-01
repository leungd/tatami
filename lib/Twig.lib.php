<?php
/**
 * House Twig helpers: the filters every derivative needs, registered once
 * here so no site re-implements them. Each is a pure static function, tested
 * in tests/run.php; this class only registers them on `timber/twig`.
 * Site-only helpers go in Tatami\Site::add_to_twig(); a fact about a post is
 * a method on its post class, not a helper.
 *
 * Twig refuses a second filter of the same name ("Filter "tel" is already
 * registered"), so a site that also registers a house helper fails on every
 * page until it deletes its own.
 *
 *   <a href="{{ options.phone_number|tel }}">{{ options.phone_number }}</a>
 *   {{ term.name|decode_entities }}
 *
 * @package  WordPress
 * @subpackage  Tatami
 */

namespace Tatami;

use Twig\Environment;
use Twig\TwigFilter;

class Twig {
    public function __construct() {
        add_filter( 'timber/twig', [ $this, 'register' ] );
    }

    public function register( Environment $twig ): Environment {
        $twig->addFilter( new TwigFilter( 'tel', [ self::class, 'tel' ] ) );
        $twig->addFilter( new TwigFilter( 'decode_entities', [ self::class, 'decode_entities' ] ) );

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
}
