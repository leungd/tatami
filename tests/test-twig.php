<?php
/**
 * Tatami\Twig — the house Twig filters. Loaded by tests/run.php.
 */

if ( PHP_SAPI !== 'cli' ) {
    exit;
}

use Tatami\Twig;

// --- tel() -------------------------------------------------------------------

$tel_cases = [
    '(519) 821-5465'           => 'tel:+15198215465',
    '519-821-5465'             => 'tel:+15198215465',
    '519.821.5465'             => 'tel:+15198215465',
    '(519) 821-5465 ext. 204'  => 'tel:+15198215465,204',
    '519-821-5465 x204'        => 'tel:+15198215465,204',
    '519 821 5465 Ext 2'       => 'tel:+15198215465,2',
    '1-800-555-0123'           => 'tel:+18005550123',
    '+1 (519) 821-5465'        => 'tel:+15198215465',
    '+44 20 7946 0958'         => 'tel:+442079460958',
    '+44 20 7946 0958 ext. 12' => 'tel:+442079460958,12',
    '821-5465'                 => 'tel:8215465',
    '  519-821-5465  '         => 'tel:+15198215465',
    '519-821-5465 ext.'        => 'tel:+15198215465',
    ''                         => '',
    'TBD'                      => '',
];
foreach ( $tel_cases as $input => $expected ) {
    assert_equal( $expected, Twig::tel( $input ), "tel: '$input'" );
}
assert_equal( '', Twig::tel( null ), 'tel: null is empty' );
assert_equal( '', Twig::tel( false ), 'tel: false (a blank ACF field) is empty' );

// --- decode_entities() -------------------------------------------------------

assert_equal( 'Wills & Estates', Twig::decode_entities( 'Wills &amp; Estates' ), 'decode_entities: ampersand' );
assert_equal( "Lawyers' Fees — \"Plain\"", Twig::decode_entities( 'Lawyers&#039; Fees &#8212; &quot;Plain&quot;' ), 'decode_entities: quotes and dash' );
assert_equal( 'Plain text', Twig::decode_entities( 'Plain text' ), 'decode_entities: no entities' );
assert_equal( '', Twig::decode_entities( null ), 'decode_entities: null is empty' );
