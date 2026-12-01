<?php
/**
 * Tatami\Heading — which of a post's Heading and title is the <h1>. Loaded by tests/run.php.
 */

if ( PHP_SAPI !== 'cli' ) {
    exit;
}

use Tatami\Heading;

assert_equal(
    [ 'h1' => 'Family lawyers in Springfield', 'label' => 'Family Law' ],
    Heading::roles( 'Family lawyers in Springfield', 'Family Law' ),
    'roles: a set Heading is the <h1> and the title its label'
);

assert_equal(
    [ 'h1' => 'Family lawyers in Springfield', 'label' => 'Family Law' ],
    Heading::roles( "  Family lawyers in Springfield\n", 'Family Law' ),
    'roles: the Heading is trimmed'
);

assert_equal(
    [ 'h1' => 'Family Law', 'label' => '' ],
    Heading::roles( '', 'Family Law' ),
    'roles: a blank Heading (or ACF inactive) leaves the title as the <h1> with no label'
);

assert_equal(
    [ 'h1' => 'Family Law', 'label' => '' ],
    Heading::roles( " \t\n", 'Family Law' ),
    'roles: a whitespace-only Heading leaves the title as the <h1>'
);

assert_equal(
    [ 'h1' => 'Family lawyers in Springfield & Shelbyville', 'label' => 'Family Law' ],
    Heading::roles( "<p>Family lawyers in <em>Springfield</em> &amp; Shelbyville</p>\n", 'Family Law' ),
    'roles: a WYSIWYG Heading keeps only its text, entities decoded'
);

assert_equal(
    [ 'h1' => 'Family Law', 'label' => '' ],
    Heading::roles( '<p></p>', 'Family Law' ),
    'roles: a WYSIWYG Heading with no text leaves the title as the <h1>'
);

assert_equal(
    [ 'h1' => 'Family Law', 'label' => '' ],
    Heading::roles( '<p>&nbsp;</p>', 'Family Law' ),
    'roles: a WYSIWYG Heading holding only a non-breaking space leaves the title as the <h1>'
);
