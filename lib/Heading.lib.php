<?php
/**
 * The Heading rule: which of a post's Heading and its title is the <h1>.
 *
 * A non-blank Heading is the <h1> and the title becomes its <p> label; a
 * blank one leaves the title as the <h1> with no label. The Heading may come
 * from a WYSIWYG field (accented headings, or a site's older field), so only
 * its text is kept: tags stripped, entities decoded, for autoescape to encode
 * once. Pure, so tests/run.php tests it without WordPress;
 * Tatami\HousePost::heading_roles() calls it with the post's Heading and title.
 *
 *   Heading::roles( 'Family lawyers in Springfield', 'Family Law' )
 *   // [ 'h1' => 'Family lawyers in Springfield', 'label' => 'Family Law' ]
 *
 * @package  WordPress
 * @subpackage  Tatami
 */

namespace Tatami;

class Heading {
    /**
     * @return array{h1: string, label: string} The label is '' when the title is the <h1>.
     */
    public static function roles( string $heading, string $title ): array {
        $heading = html_entity_decode( strip_tags( $heading ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        // A WYSIWYG left "empty" holds <p>&nbsp;</p>, which trim() alone keeps.
        $heading = preg_replace( '/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', $heading ) ?? '';

        return '' === $heading
            ? [ 'h1' => $title, 'label' => '' ]
            : [ 'h1' => $heading, 'label' => $title ];
    }
}
