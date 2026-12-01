<?php

namespace Tatami;

use Timber\Site as TimberSite;
use Timber\Timber;

class Site extends TimberSite {
    public function __construct() {
        add_action( 'after_setup_theme', array( $this, 'theme_supports' ) );
        add_action( 'init', array( $this, 'register_post_types' ) );
        add_action( 'init', array( $this, 'register_taxonomies' ) );
        add_action( 'template_redirect', array( $this, 'disable_author_archives' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'hide_acf_grouped_labels' ) );
        add_action( 'admin_menu', array( $this, 'remove_comments_admin_menu' ) );

        add_filter( 'upload_mimes', array( $this, 'add_svg_mime_type' ) );
        add_filter( 'timber/context', array( $this, 'add_to_context' ) );
        add_filter( 'timber/twig', array( $this, 'add_to_twig' ) );
        add_filter( 'timber/twig/environment/options', array( $this, 'set_twig_environment_options' ) );
        add_filter( 'timber/post/classmap', array( $this, 'post_classes' ) );

        // Timber substitutes the password form for protected posts' content.
        add_filter( 'timber/post/content/show_password_form_for_protected', '__return_true' );

        // Comments are disabled site-wide per house policy. A site that
        // genuinely needs them deletes these three filters and the
        // remove_comments_admin_menu hook above.
        add_filter( 'comments_open', '__return_false', 20 );
        add_filter( 'pings_open', '__return_false', 20 );
        add_filter( 'comments_array', '__return_empty_array', 20 );

        // XML-RPC pingbacks are a spam/DDoS vector no client site uses.
        add_filter( 'xmlrpc_methods', array( $this, 'disable_xmlrpc_pingbacks' ) );

        // The WordPress user is never public: no user list for visitors.
        add_filter( 'rest_endpoints', array( $this, 'hide_users_endpoints' ) );
        add_filter( 'wp_sitemaps_add_provider', array( $this, 'remove_users_sitemap' ), 10, 2 );

        // Tag and date archives 404, and tags leave core's and Yoast's sitemaps
        // (neither lists date archives). A site that needs tag archives removes
        // all three hooks; one that needs only date archives, the first.
        add_action( 'template_redirect', array( $this, 'disable_tag_and_date_archives' ) );
        add_filter( 'wp_sitemaps_taxonomies', array( $this, 'remove_tag_sitemap' ) );
        add_filter( 'wpseo_sitemap_exclude_taxonomy', array( $this, 'exclude_tag_sitemap' ), 10, 2 );

        // Draft and private pages drop out of menus. wp_nav_menu_objects runs
        // for wp_nav_menu() and Timber menus but not the admin menu editor, so
        // the item stays in the menu and returns when the page is published.
        add_filter( 'wp_nav_menu_objects', array( $this, 'hide_unpublished_menu_pages' ) );

        // WP's the_title chain entity-encodes output (convert_chars encodes
        // ampersands; wptexturize emits numeric references for quotes/dashes);
        // Twig autoescape then escapes again. Decoding lets titles escape
        // exactly once at output. Registered at template_redirect so it only
        // affects front-end template rendering — REST title.rendered, feeds,
        // and admin output keep WP's own encoding.
        add_action( 'template_redirect', array( $this, 'register_title_decoding' ) );

        parent::__construct();
    }

    /**
     * This is where you can register custom post types.
     */
    public function register_post_types() {

    }

    /**
     * This is where you can register custom taxonomies.
     */
    public function register_taxonomies() {

    }

    /**
     * The Timber post class for each post type whose data is shaped in PHP.
     * Keyed by Schema::post_types() so a legacy post type name still maps.
     */
    public function post_classes( array $classmap ): array {
        return array(
            'post'                               => Post::class,
            'page'                               => Page::class,
            Schema::post_types()['professional'] => Professional::class,
            Schema::post_types()['service']      => HousePost::class,
        ) + $classmap;
    }

    /**
     * Hide ACF group labels when the group is contained within a tab —
     * the tab already provides the heading.
     */
    public function hide_acf_grouped_labels(): void {
        if ( ! function_exists( 'acf_get_field_groups' ) ) {
            return;
        }

        wp_add_inline_style( 'acf-input', '
            .acf-fields > .acf-field-tab ~ .acf-field-group > .acf-label {
                display: none !important;
            }
        ' );
    }

    /**
     * Twig autoescaping is the theme's escaping contract: {{ var }} escapes
     * for HTML; trusted HTML (post.content, post.excerpt) opts in with | raw.
     */
    public function set_twig_environment_options( $options ) {
        $options['autoescape'] = 'html';
        return $options;
    }

    /**
     * Author archives are unused on client sites but publicly reachable
     * (/?author=N resolves on any WP site) and enable username enumeration —
     * 404 them. A site that needs them removes this and uses Timber::get_user().
     */
    public function disable_author_archives(): void {
        if ( ! is_author() ) {
            return;
        }
        global $wp_query;
        $wp_query->set_404();
        status_header( 404 );
        nocache_headers();
    }

    /**
     * Tag and date archives are thin pages that only repeat posts listed
     * elsewhere — 404 them so they are never indexed. A site that needs them
     * removes this hook, and for tags the two sitemap hooks beside it;
     * archive.php already titles both.
     */
    public function disable_tag_and_date_archives(): void {
        if ( ! is_tag() && ! is_date() ) {
            return;
        }
        global $wp_query;
        $wp_query->set_404();
        status_header( 404 );
        nocache_headers();
    }

    /**
     * Gated on edit_posts, not list_users: editors lack list_users, and the
     * block editor looks users up as them.
     */
    public function hide_users_endpoints( $endpoints ) {
        if ( current_user_can( 'edit_posts' ) ) {
            return $endpoints;
        }
        unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\\d]+)'] );
        return $endpoints;
    }

    // Core's sitemap (live only without Yoast) lists author archives by login slug.
    public function remove_users_sitemap( $provider, $name ) {
        return 'users' === $name ? false : $provider;
    }

    public function remove_tag_sitemap( array $taxonomies ): array {
        unset( $taxonomies['post_tag'] );
        return $taxonomies;
    }

    public function exclude_tag_sitemap( $exclude, string $taxonomy ): bool {
        return 'post_tag' === $taxonomy || (bool) $exclude;
    }

    public function hide_unpublished_menu_pages( array $items ): array {
        return Menus::visible( $items, 'get_post_status' );
    }

    public function disable_xmlrpc_pingbacks( $methods ) {
        unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );
        return $methods;
    }

    public function register_title_decoding(): void {
        add_filter( 'the_title', array( $this, 'decode_title_entities' ), 20 );
    }

    public function decode_title_entities( $title ) {
        return html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    }

    public function remove_comments_admin_menu(): void {
        remove_menu_page( 'edit-comments.php' );
    }

    /**
     * Add SVG to allowed mime types — administrators only. SVG can carry
     * scripts (XSS vector); client sites should pair this with a sanitizer
     * plugin such as Safe SVG.
     *
     * @param array $mimes Mime types keyed by the file extension regex corresponding to those types.
     * @return array Modified mime types
     */
    public function add_svg_mime_type($mimes) {
        if ( ! current_user_can( 'manage_options' ) ) {
            return $mimes;
        }
        $mimes['svg'] = 'image/svg+xml';
        return $mimes;
    }

    /**
     * This is where you add some context
     *
     * @param string $context context['this'] Being the Twig's {{ this }}.
     */
    public function add_to_context( $context ) {
        // get_bloginfo('name') pre-encodes entities; decode so Twig's
        // autoescape encodes the site name exactly once, mirroring
        // decode_title_entities() for post titles.
        $this->name = html_entity_decode( $this->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

        $context['menu']  = Timber::get_menu('primary');
        $context['site']  = $this;

        $context['options'] = $this->options();

        // wpseo_social is autoloaded, so this adds no query.
        $context['social_profiles'] = defined( 'WPSEO_VERSION' )
            ? SocialProfiles::from_yoast( (array) get_option( 'wpseo_social', array() ) )
            : array();

        return $context;
    }

    /**
     * The options page values as templates read them: `{{ options.x }}`.
     * Always an array, empty when ACF is inactive or the page has no values.
     * A site shapes a field here (repeater rows cleaned, IDs to objects)
     * the way a post class shapes a post's fields.
     *
     * Loads every options-page field on every request (including 404s), so
     * keep the options page lean: bloat here has global cost.
     */
    public function options(): array {
        if ( ! function_exists( 'get_fields' ) ) {
            return array();
        }
        return get_fields( 'option' ) ?: array();
    }

    public function theme_supports() {
        load_theme_textdomain( 'tatami', get_template_directory() . '/languages' );

        add_theme_support( 'title-tag' );
        add_theme_support( 'post-thumbnails' );

        add_theme_support(
            'html5',
            array(
                'gallery',
                'caption',
                'script',
                'style',
            )
        );

        register_nav_menus([
            'primary' => __('Primary Menu', 'tatami'),
        ]);
    }

    /**
     * This is where you can add your own functions to twig.
     *
     * @param Twig\Environment $twig get extension.
     */
    public function add_to_twig( $twig ) {
        // Site-only filters and functions. House helpers (|tel, |decode_entities)
        // are registered by Tatami\Twig; registering one again here is a fatal error.

        return $twig;
    }
}
