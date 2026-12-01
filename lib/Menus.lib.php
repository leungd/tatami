<?php
/**
 * Which nav menu items a visitor sees: a page item stays only while its page
 * is published, so a draft or private page drops out of every menu instead
 * of linking to a page the visitor can't open. Custom links and every other
 * object type always stay.
 *
 * Pure — no WordPress calls; tests/run.php loads this file under plain
 * `php`. The adapter is Site::hide_unpublished_menu_pages(), on
 * `wp_nav_menu_objects`.
 *
 *   Menus::visible( $items, 'get_post_status' )
 *
 * @package  WordPress
 * @subpackage  Tatami
 */

namespace Tatami;

class Menus {

    /**
     * A dropped item takes all its descendants (by `menu_item_parent`) with it,
     * and a kept item left with no children loses `menu-item-has-children`,
     * which WordPress adds before this filter runs.
     *
     * @param object[] $items     Menu items (`ID`, `type`, `object`, `object_id`, `menu_item_parent`, `classes`).
     * @param callable $status_of Post ID → post status.
     * @return object[] The kept items, keys preserved; an item whose classes change is a copy.
     */
    public static function visible( array $items, callable $status_of ): array {
        $parent_of = [];
        $shown     = [];
        foreach ( $items as $item ) {
            $parent_of[ (int) $item->ID ] = (int) $item->menu_item_parent;
            $shown[ (int) $item->ID ]     = ! ( 'post_type' === $item->type && 'page' === $item->object )
                || 'publish' === $status_of( (int) $item->object_id );
        }

        $visible = function ( int $id ) use ( $parent_of, $shown ): bool {
            for ( ; $id; $id = $parent_of[ $id ] ?? 0 ) {
                if ( ! ( $shown[ $id ] ?? true ) ) {
                    return false;
                }
            }
            return true;
        };

        $kept    = array_filter( $items, fn( $item ) => $visible( (int) $item->ID ) );
        $parents = array_flip( array_map( fn( $item ) => (int) $item->menu_item_parent, $kept ) );

        return array_map(
            function ( $item ) use ( $parents ) {
                if ( isset( $parents[ (int) $item->ID ] ) || ! in_array( 'menu-item-has-children', $item->classes, true ) ) {
                    return $item;
                }
                $item          = clone $item;
                $item->classes = array_values( array_diff( $item->classes, [ 'menu-item-has-children' ] ) );
                return $item;
            },
            $kept
        );
    }
}
