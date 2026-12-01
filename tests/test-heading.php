<?php
/**
 * Tatami\Heading — which of a post's Heading and title is the <h1>. Loaded by tests/run.php.
 */

if ( PHP_SAPI !== 'cli' ) {
    exit;
}

use Tatami\Heading;

assert_equal(
    [ 'h1' => 'Employment lawyers in Guelph', 'label' => 'Employment Law' ],
    Heading::roles( 'Employment lawyers in Guelph', 'Employment Law' ),
    'roles: a set Heading is the <h1> and the title its label'
);

assert_equal(
    [ 'h1' => 'Employment lawyers in Guelph', 'label' => 'Employment Law' ],
    Heading::roles( "  Employment lawyers in Guelph\n", 'Employment Law' ),
    'roles: the Heading is trimmed'
);

assert_equal(
    [ 'h1' => 'Employment Law', 'label' => '' ],
    Heading::roles( '', 'Employment Law' ),
    'roles: a blank Heading (or ACF inactive) leaves the title as the <h1> with no label'
);

assert_equal(
    [ 'h1' => 'Employment Law', 'label' => '' ],
    Heading::roles( " \t\n", 'Employment Law' ),
    'roles: a whitespace-only Heading leaves the title as the <h1>'
);
