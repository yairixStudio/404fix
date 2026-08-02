<?php
/**
 * SEO Handler
 *
 * Manages SEO settings for generated pages including noindex and sitemap exclusion.
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class FourOhFourFix_SEO
 */
class FourOhFourFix_SEO {

    /**
     * Initialize SEO hooks
     */
    public static function init() {
        // Add noindex meta tag for non-approved pages
        add_action( 'wp_head', array( __CLASS__, 'add_noindex_meta' ), 1 );

        // Output the AI-generated meta description on 404fix pages
        add_action( 'wp_head', array( __CLASS__, 'add_meta_description' ), 2 );

        // Filter robots meta for non-approved pages
        add_filter( 'wp_robots', array( __CLASS__, 'filter_robots_meta' ), 10, 1 );

        // Exclude from WordPress core sitemap
        add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'exclude_from_core_sitemap' ), 10, 2 );

        // Exclude from Yoast SEO sitemap
        add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', array( __CLASS__, 'exclude_from_yoast_sitemap' ) );

        // Exclude from Rank Math sitemap
        add_filter( 'rank_math/sitemap/entry', array( __CLASS__, 'exclude_from_rankmath_sitemap' ), 10, 3 );

        // Exclude from All in One SEO sitemap
        add_filter( 'aioseo_sitemap_should_include_post', array( __CLASS__, 'exclude_from_aioseo_sitemap' ), 10, 2 );
    }

    /**
     * Add noindex meta tag for non-approved 404fix pages
     */
    public static function add_noindex_meta() {
        // wp_robots (WP 5.7+) already emits the robots meta via
        // filter_robots_meta(); only fall back to a manual tag when the
        // wp_robots API is unavailable, to avoid a duplicate meta tag.
        if ( function_exists( 'wp_robots' ) ) {
            return;
        }

        if ( ! is_singular( FourOhFourFix_CPT_Manager::POST_TYPE ) ) {
            return;
        }

        $post_id = get_the_ID();
        if ( ! $post_id ) {
            return;
        }

        // Check if page is approved for indexing
        if ( ! FourOhFourFix_CPT_Manager::is_seo_approved( $post_id ) ) {
            echo '<meta name="robots" content="noindex, nofollow" />' . "\n";
        }
    }

    /**
     * Output the AI-generated meta description on 404fix pages.
     *
     * The generator stores the meta description in post_excerpt (see
     * FourOhFourFix_CPT_Manager::create_page()); nothing rendered it before.
     */
    public static function add_meta_description() {
        if ( ! is_singular( FourOhFourFix_CPT_Manager::POST_TYPE ) ) {
            return;
        }

        $post_id = get_the_ID();
        if ( ! $post_id ) {
            return;
        }

        $description = trim( (string) get_post_field( 'post_excerpt', $post_id ) );
        if ( '' === $description ) {
            return;
        }

        echo '<meta name="description" content="' . esc_attr( $description ) . '" />' . "\n";
    }

    /**
     * Filter WordPress robots meta for non-approved pages
     *
     * @param array $robots Robots directives.
     * @return array Modified robots directives.
     */
    public static function filter_robots_meta( $robots ) {
        if ( ! is_singular( FourOhFourFix_CPT_Manager::POST_TYPE ) ) {
            return $robots;
        }

        $post_id = get_the_ID();
        if ( ! $post_id ) {
            return $robots;
        }

        // If not approved, set noindex and nofollow
        if ( ! FourOhFourFix_CPT_Manager::is_seo_approved( $post_id ) ) {
            $robots['noindex'] = true;
            $robots['nofollow'] = true;
            unset( $robots['index'] );
            unset( $robots['follow'] );
        }

        return $robots;
    }

    /**
     * Exclude non-approved pages from WordPress core sitemap
     *
     * @param array  $args      Query arguments.
     * @param string $post_type Post type.
     * @return array Modified query arguments.
     */
    public static function exclude_from_core_sitemap( $args, $post_type ) {
        if ( $post_type !== FourOhFourFix_CPT_Manager::POST_TYPE ) {
            return $args;
        }

        // Only include SEO-approved pages
        if ( ! isset( $args['meta_query'] ) ) {
            $args['meta_query'] = array();
        }

        $args['meta_query'][] = array(
            'key'     => '_404fix_seo_approved',
            'value'   => '1',
            'compare' => '=',
        );

        return $args;
    }

    /**
     * Exclude non-approved pages from Yoast SEO sitemap
     *
     * @param array $excluded_ids Array of excluded post IDs.
     * @return array Modified array of excluded post IDs.
     */
    public static function exclude_from_yoast_sitemap( $excluded_ids ) {
        $non_approved = self::get_non_approved_page_ids();
        return array_merge( $excluded_ids, $non_approved );
    }

    /**
     * Exclude non-approved pages from Rank Math sitemap
     *
     * @param array  $entry     Sitemap entry.
     * @param string $post_type Post type.
     * @param object $post      Post object.
     * @return array|bool False to exclude, entry array otherwise.
     */
    public static function exclude_from_rankmath_sitemap( $entry, $post_type, $post ) {
        if ( $post_type !== FourOhFourFix_CPT_Manager::POST_TYPE ) {
            return $entry;
        }

        if ( ! FourOhFourFix_CPT_Manager::is_seo_approved( $post->ID ) ) {
            return false;
        }

        return $entry;
    }

    /**
     * Exclude non-approved pages from All in One SEO sitemap
     *
     * @param bool   $include Whether to include in sitemap.
     * @param object $post    Post object.
     * @return bool Whether to include in sitemap.
     */
    public static function exclude_from_aioseo_sitemap( $include, $post ) {
        if ( $post->post_type !== FourOhFourFix_CPT_Manager::POST_TYPE ) {
            return $include;
        }

        if ( ! FourOhFourFix_CPT_Manager::is_seo_approved( $post->ID ) ) {
            return false;
        }

        return $include;
    }

    /**
     * Get IDs of non-approved pages
     *
     * @return array Array of post IDs.
     */
    private static function get_non_approved_page_ids() {
        global $wpdb;

        $post_type = FourOhFourFix_CPT_Manager::POST_TYPE;

        // Get all 404fix pages that are NOT approved for SEO
        $ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT p.ID FROM {$wpdb->posts} p
                LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_404fix_seo_approved'
                WHERE p.post_type = %s
                AND p.post_status = 'publish'
                AND (pm.meta_value IS NULL OR pm.meta_value != '1')",
                $post_type
            )
        );

        return array_map( 'intval', $ids );
    }

    /**
     * Check if a page should be indexed
     *
     * @param int $post_id Post ID.
     * @return bool
     */
    public static function should_be_indexed( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post || $post->post_type !== FourOhFourFix_CPT_Manager::POST_TYPE ) {
            return true; // Not our post type
        }

        return FourOhFourFix_CPT_Manager::is_seo_approved( $post_id );
    }
}
