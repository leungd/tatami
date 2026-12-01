<?php
/**
 * Tatami\Menus — which nav menu items a visitor sees. Loaded by tests/run.php.
 */

if ( PHP_SAPI !== 'cli' ) {
    exit;
}

use Tatami\Menus;

function menu_item( int $id, string $type, string $object, int $object_id = 0, int $parent = 0, array $classes = [] ): object {
    return (object) [
        'ID'               => $id,
        'type'             => $type,
        'object'           => $object,
        'object_id'        => (string) $object_id,
        'menu_item_parent' => (string) $parent,
        'classes'          => $classes,
    ];
}

$menu_ids = fn( array $items ): array => array_values( array_map( fn( $item ) => $item->ID, $items ) );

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
    $menu_ids( Menus::visible( $menu_items, $status_of ) ),
    'visible(): published page, custom link and other object types kept; draft and private pages dropped'
);

assert_equal( [], Menus::visible( [], $status_of ), 'visible(): an empty menu stays empty' );

$nested_items = [
    menu_item( 1, 'post_type', 'page', 11 ),
    menu_item( 2, 'post_type', 'page', 10, 1 ),
    menu_item( 3, 'custom', 'custom', 0, 2 ),
    menu_item( 4, 'post_type', 'page', 10 ),
    menu_item( 5, 'custom', 'custom', 0, 4 ),
];

assert_equal(
    [ 4, 5 ],
    $menu_ids( Menus::visible( $nested_items, $status_of ) ),
    'visible(): a dropped page takes its published child and grandchild with it; a sibling branch stays'
);

$parented_items = [
    menu_item( 1, 'post_type', 'page', 10, 0, [ 'menu-item', 'menu-item-has-children' ] ),
    menu_item( 2, 'post_type', 'page', 11, 1 ),
    menu_item( 3, 'post_type', 'page', 10, 0, [ 'menu-item', 'menu-item-has-children' ] ),
    menu_item( 4, 'post_type', 'page', 11, 3 ),
    menu_item( 5, 'custom', 'custom', 0, 3 ),
];
$kept_classes = array_map( fn( $item ) => $item->classes, array_values( Menus::visible( $parented_items, $status_of ) ) );

assert_equal(
    [ [ 'menu-item' ], [ 'menu-item', 'menu-item-has-children' ], [] ],
    $kept_classes,
    'visible(): a kept parent whose children all dropped loses menu-item-has-children; one with a kept child keeps it'
);
