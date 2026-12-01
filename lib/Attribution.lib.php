<?php
/**
 * Attribution — the one public credit a blog post carries.
 *
 * Exactly one of three states: firm (default), written_by, reviewed_by a
 * named person. The Credited Name is stored as text on the post so it
 * survives the Professional's profile being unpublished; the Professional
 * only adds a profile link while published. Every public credit surface —
 * the template byline, Yoast's author meta, the share-card row, the feed,
 * oEmbed, and the schema graph (through Tatami\Schema) — derives from
 * resolve(), never from the WordPress user who entered the post. Fields
 * (per site): see "Attribution (house tool)" in AGENTS.md.
 *
 *   {{ post.attribution.name }}  {# Twig: Tatami\Post::attribution() returns resolve() #}
 *   Tatami\Attribution::resolve( $post->ID );
 *   // [ 'state' => 'written_by', 'label' => 'Written by', 'name' => 'Jane Doe', 'url' => 'https://…/jane-doe/' ]
 *
 *   add_filter( 'tatami/attribution/label', fn( $label, $state ) => 'written_by' === $state ? 'Authored by' : $label, 10, 2 );
 *
 *   Tatami\Attribution::author( $attribution, 'Acme LLP', 'https://acme.test/' );
 *   // [ 'name' => 'Jane Doe', 'url' => 'https://…/jane-doe/' ] — the Firm for firm and reviewed_by
 *
 * @package  WordPress
 * @subpackage  Tatami
 */

namespace Tatami;

class Attribution {

    public function __construct() {
        add_action( 'acf/save_post', [ $this, 'fill_name_from_professional' ], 20 );
        add_action( 'init', [ $this, 'hide_author_box' ], 20 );
        add_action( 'rest_api_init', [ $this, 'remove_author_support' ] );

        add_filter( 'wpseo_meta_author', [ $this, 'filter_meta_author' ], 10, 2 );
        add_filter( 'wpseo_enhanced_slack_data', [ $this, 'filter_slack_data' ], 10, 2 );

        add_filter( 'the_author', [ $this, 'filter_feed_author_name' ] );
        add_filter( 'get_the_author_user_url', [ $this, 'filter_feed_author_url' ] );
        add_filter( 'oembed_response_data', [ $this, 'filter_oembed_author' ], 10, 2 );
    }

    /**
     * A personal credit needs a name: the typed Credited Name, or the
     * published Professional's title when none is typed. No name, or an
     * unknown state, degrades to the Firm. The url is the profile, only
     * while that Professional is published. Without ACF every post credits
     * the Firm.
     *
     * @return array{state:string,label:string,name:string,url:?string}
     */
    public static function resolve( int $post_id ): array {
        $filter = static fn( string $label, string $state ): string => (string) apply_filters( 'tatami/attribution/label', $label, $state );

        $firm = [
            'state' => 'firm',
            'label' => self::label( 'firm', $filter ),
            'name'  => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
            'url'   => null,
        ];

        if ( ! function_exists( 'get_field' ) ) {
            return $firm;
        }

        $state = get_field( 'attribution_state', $post_id );
        if ( 'written_by' !== $state && 'reviewed_by' !== $state ) {
            return $firm;
        }

        $professional_id = (int) get_field( 'attribution_person', $post_id );
        $published       = self::is_published_professional( $professional_id );

        $name = trim( (string) get_field( 'attribution_name', $post_id ) );
        if ( '' === $name && $published ) {
            $name = html_entity_decode( get_the_title( $professional_id ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        }
        if ( '' === $name ) {
            return $firm;
        }

        return [
            'state' => $state,
            'label' => self::label( $state, $filter ),
            'name'  => $name,
            'url'   => $published ? trailingslashit( get_permalink( $professional_id ) ) : null,
        ];
    }

    /**
     * The words printed before the credited name. $filter gets the default
     * label and the state and returns the label to print; resolve() passes
     * the `tatami/attribution/label` filter, so every surface agrees.
     */
    public static function label( string $state, ?callable $filter = null ): string {
        $label = match ( $state ) {
            'written_by'  => __( 'Written by', 'tatami' ),
            'reviewed_by' => __( 'Reviewed by', 'tatami' ),
            default       => __( 'Written on behalf of', 'tatami' ),
        };
        return $filter ? $filter( $label, $state ) : $label;
    }

    /**
     * Who fills a single "author" slot. A reviewer is credited as reviewer,
     * never as author, so reviewed_by names the Firm, as the schema does.
     *
     * @return array{name:string,url:?string}
     */
    public static function author( array $attribution, string $firm_name, string $firm_url ): array {
        if ( 'written_by' === $attribution['state'] ) {
            return [ 'name' => $attribution['name'], 'url' => $attribution['url'] ];
        }
        return [ 'name' => $firm_name, 'url' => $firm_url ];
    }

    private static function author_of( int $post_id ): array {
        return self::author(
            self::resolve( $post_id ),
            html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
            home_url( '/' )
        );
    }

    private static function is_published_professional( int $professional_id ): bool {
        return $professional_id
            && Schema::post_types()['professional'] === get_post_type( $professional_id )
            && 'publish' === get_post_status( $professional_id );
    }

    public function fill_name_from_professional( $post_id ): void {
        if ( 'post' !== get_post_type( $post_id ) ) {
            return;
        }
        $state = get_field( 'attribution_state', $post_id );
        if ( 'written_by' !== $state && 'reviewed_by' !== $state ) {
            return;
        }
        $professional_id = (int) get_field( 'attribution_person', $post_id );
        if ( self::is_published_professional( $professional_id ) ) {
            update_field( 'attribution_name', html_entity_decode( get_the_title( $professional_id ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), $post_id );
        }
    }

    /**
     * The WordPress Author box expresses nothing public, so it is hidden as a
     * second, wrong place to assign credit. Support is removed only in admin
     * and REST (where the editor reads it): Yoast skips Article schema for a
     * post type without author support, so the front end keeps it.
     */
    public function hide_author_box(): void {
        if ( is_admin() ) {
            $this->remove_author_support();
        }
    }

    public function remove_author_support(): void {
        remove_post_type_support( 'post', 'author' );
    }

    private function presented_post_id( $presentation ): int {
        if ( ! is_object( $presentation ) || empty( $presentation->model ) ) {
            return 0;
        }
        if ( 'post' !== $presentation->model->object_type || 'post' !== $presentation->model->object_sub_type ) {
            return 0;
        }
        return (int) $presentation->model->object_id;
    }

    // <meta name="author">
    public function filter_meta_author( $author_name, $presentation ) {
        $post_id = $this->presented_post_id( $presentation );
        return $post_id ? self::author_of( $post_id )['name'] : $author_name;
    }

    // twitter:label1 / twitter:data1 — Yoast's "Written by" share-card row.
    public function filter_slack_data( $data, $presentation ) {
        $post_id = $this->presented_post_id( $presentation );
        if ( ! $post_id ) {
            return $data;
        }
        $attribution = self::resolve( $post_id );
        unset( $data[ __( 'Written by', 'wordpress-seo' ) ], $data['Written by'] );
        return array_merge( [ $attribution['label'] => $attribution['name'] ], $data );
    }

    // RSS2/RDF <dc:creator> and Atom <author><name>.
    public function filter_feed_author_name( $name ) {
        $post = get_post();
        return is_feed() && $post ? self::author_of( $post->ID )['name'] : $name;
    }

    // Atom <author><uri>, printed only when non-empty.
    public function filter_feed_author_url( $url ) {
        $post = get_post();
        return is_feed() && $post ? (string) self::author_of( $post->ID )['url'] : $url;
    }

    // Default oEmbed data points author_url at the author archive.
    public function filter_oembed_author( $data, $post ) {
        $author              = self::author_of( $post->ID );
        $data['author_name'] = $author['name'];
        if ( $author['url'] ) {
            $data['author_url'] = $author['url'];
        } else {
            unset( $data['author_url'] );
        }
        return $data;
    }
}
