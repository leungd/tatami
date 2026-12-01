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
     * @param object[] $items     Menu items (`type`, `object`, `object_id`).
     * @param callable $status_of Post ID → post status.
     * @return object[] The kept items, keys preserved.
     */
    public static function visible( array $items, callable $status_of ): array {
        return array_filter(
            $items,
            fn( $item ) => ! ( 'post_type' === $item->type && 'page' === $item->object )
                || 'publish' === $status_of( (int) $item->object_id )
        );
    }
}
