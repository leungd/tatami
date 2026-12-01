<?php
/**
 * The Heading rule: which of a post's Heading and its title is the <h1>.
 *
 * A non-blank Heading is the <h1> and the title becomes its <p> label; a
 * blank one leaves the title as the <h1> with no label. Pure, so
 * tests/run.php tests it without WordPress; Tatami\HousePost::heading_roles()
 * calls it with the post's Heading and title.
 *
 *   Heading::roles( 'Employment lawyers in Guelph', 'Employment Law' )
 *   // [ 'h1' => 'Employment lawyers in Guelph', 'label' => 'Employment Law' ]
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
        $heading = trim( $heading );

        return '' === $heading
            ? [ 'h1' => $title, 'label' => '' ]
            : [ 'h1' => $heading, 'label' => $title ];
    }
}
