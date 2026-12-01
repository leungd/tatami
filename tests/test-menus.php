<?php
/**
 * Tatami\Menus — which nav menu items a visitor sees. Loaded by tests/run.php.
 */

if ( PHP_SAPI !== 'cli' ) {
    exit;
}

use Tatami\Menus;

function menu_item( int $id, string $type, string $object, int $object_id = 0 ): object {
    return (object) [
        'ID'        => $id,
        'type'      => $type,
        'object'    => $object,
        'object_id' => (string) $object_id,
    ];
}

$menu_statuses = [ 10 => 'publish', 11 => 'draft', 12 => 'private', 20 => 'draft', 30 => 'publish' ];
$status_of     = fn( int $id ): string => $menu_statuses[ $id ] ?? '';

$menu_items = [
    menu_item( 1, 'post_type', 'page', 10 ),
    menu_item( 2, 'post_type', 'page', 11 ),
    menu_item( 3, 'post_type', 'page', 12 ),
    menu_item( 4, 'custom', 'custom' ),
    menu_item( 5, 'post_type', 'service', 20 ),
    menu_item( 6, 'taxonomy', 'category', 30 ),
];

assert_equal(
    [ 1, 4, 5, 6 ],
    array_values( array_map( fn( $item ) => $item->ID, Menus::visible( $menu_items, $status_of ) ) ),
    'visible(): published page, custom link and other object types kept; draft and private pages dropped'
);

assert_equal( [], Menus::visible( [], $status_of ), 'visible(): an empty menu stays empty' );
