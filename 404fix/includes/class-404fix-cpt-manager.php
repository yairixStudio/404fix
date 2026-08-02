<?php
/**
 * Custom Post Type Manager
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class FourOhFourFix_CPT_Manager
 */
class FourOhFourFix_CPT_Manager {

    /**
     * Post type name
     */
    const POST_TYPE = '404fix_page';

    /**
     * Initialize
     */
    public static function init() {
        self::register_post_type();
        self::register_post_statuses();
    }

    /**
     * Register the custom post type
     */
    public static function register_post_type() {
        $labels = array(
            'name'                  => _x( '404Fix Pages', 'Post type general name', '404fix' ),
            'singular_name'         => _x( '404Fix Page', 'Post type singular name', '404fix' ),
            'menu_name'             => _x( '404Fix', 'Admin Menu text', '404fix' ),
            'add_new'               => __( 'Add New', '404fix' ),
            'add_new_item'          => __( 'Add New Page', '404fix' ),
            'edit_item'             => __( 'Edit Page', '404fix' ),
            'new_item'              => __( 'New Page', '404fix' ),
            'view_item'             => __( 'View Page', '404fix' ),
            'view_items'            => __( 'View Pages', '404fix' ),
            'search_items'          => __( 'Search Pages', '404fix' ),
            'not_found'             => __( 'No pages found', '404fix' ),
            'not_found_in_trash'    => __( 'No pages found in Trash', '404fix' ),
            'all_items'             => __( 'All Pages', '404fix' ),
            'archives'              => __( 'Page Archives', '404fix' ),
            'attributes'            => __( 'Page Attributes', '404fix' ),
            'filter_items_list'     => __( 'Filter pages list', '404fix' ),
            'items_list_navigation' => __( 'Pages list navigation', '404fix' ),
            'items_list'            => __( 'Pages list', '404fix' ),
        );

        $args = array(
            'labels'              => $labels,
            'public'              => true,
            'publicly_queryable'  => true,
            'show_ui'             => true,
            'show_in_menu'        => false, // We'll add to our custom menu
            'show_in_rest'        => true,
            'query_var'           => true,
            'rewrite'             => array( 'slug' => '404fix-page', 'with_front' => false ),
            'capability_type'     => 'post',
            'has_archive'         => false,
            'hierarchical'        => false,
            'menu_position'       => null,
            'supports'            => array( 'title', 'editor', 'excerpt', 'revisions' ),
            'menu_icon'           => 'dashicons-warning',
        );

        register_post_type( self::POST_TYPE, $args );
    }

    /**
     * Register custom post statuses
     */
    public static function register_post_statuses() {
        // Archived status
        register_post_status( 'archived', array(
            'label'                     => _x( 'Archived', 'post status', '404fix' ),
            'public'                    => false,
            'exclude_from_search'       => true,
            'show_in_admin_all_list'    => true,
            'show_in_admin_status_list' => true,
            /* translators: %s: number of archived posts */
            'label_count'               => _n_noop(
                'Archived <span class="count">(%s)</span>',
                'Archived <span class="count">(%s)</span>',
                '404fix'
            ),
        ) );
    }

    /**
     * Create a new generated page
     *
     * @param array $data Page data.
     * @return int|WP_Error Post ID on success, WP_Error on failure.
     */
    public static function create_page( $data ) {
        $post_data = array(
            'post_type'    => self::POST_TYPE,
            'post_title'   => sanitize_text_field( $data['title'] ),
            'post_content' => wp_kses_post( $data['content'] ),
            'post_excerpt' => sanitize_text_field( $data['meta_description'] ?? '' ),
            'post_status'  => 'draft',
            'post_author'  => 0,
        );

        $post_id = wp_insert_post( $post_data, true );

        if ( is_wp_error( $post_id ) ) {
            return $post_id;
        }

        // Save meta data
        if ( ! empty( $data['original_url'] ) ) {
            update_post_meta( $post_id, '_404fix_original_url', sanitize_text_field( $data['original_url'] ) );
        }
        if ( isset( $data['fuzzy_score'] ) ) {
            update_post_meta( $post_id, '_404fix_fuzzy_score', absint( $data['fuzzy_score'] ) );
        }
        if ( ! empty( $data['fuzzy_match_url'] ) ) {
            update_post_meta( $post_id, '_404fix_fuzzy_match_url', sanitize_text_field( $data['fuzzy_match_url'] ) );
        }
        if ( ! empty( $data['ai_model'] ) ) {
            update_post_meta( $post_id, '_404fix_ai_model', sanitize_text_field( $data['ai_model'] ) );
        }
        if ( isset( $data['generation_time'] ) ) {
            update_post_meta( $post_id, '_404fix_generation_time', floatval( $data['generation_time'] ) );
        }
        if ( ! empty( $data['language'] ) ) {
            update_post_meta( $post_id, '_404fix_language', sanitize_text_field( $data['language'] ) );
        }
        if ( ! empty( $data['products'] ) ) {
            update_post_meta( $post_id, '_404fix_products', array_map( 'absint', $data['products'] ) );
        }
        if ( ! empty( $data['posts'] ) ) {
            update_post_meta( $post_id, '_404fix_posts', array_map( 'absint', $data['posts'] ) );
        }
        if ( ! empty( $data['pages'] ) ) {
            update_post_meta( $post_id, '_404fix_pages', array_map( 'absint', $data['pages'] ) );
        }
        if ( ! empty( $data['referrer'] ) ) {
            update_post_meta( $post_id, '_404fix_referrer', esc_url_raw( $data['referrer'] ) );
        }
        if ( ! empty( $data['subtitle'] ) ) {
            update_post_meta( $post_id, '_404fix_subtitle', sanitize_text_field( $data['subtitle'] ) );
        }
        if ( ! empty( $data['image_keywords'] ) ) {
            update_post_meta( $post_id, '_404fix_image_keywords', sanitize_text_field( $data['image_keywords'] ) );
        }

        // Initialize visits counter
        update_post_meta( $post_id, '_404fix_visits', 0 );

        // SEO settings - default to not approved (noindex, not in sitemap)
        $auto_approve_seo = get_option( '404fix_auto_approve_seo', 'no' );
        $seo_approved = ( $auto_approve_seo === 'yes' ) ? 1 : 0;
        update_post_meta( $post_id, '_404fix_seo_approved', $seo_approved );

        return $post_id;
    }

    /**
     * Find page by original URL
     *
     * @param string $url Original URL.
     * @return WP_Post|null
     */
    public static function find_by_original_url( $url ) {
        global $wpdb;

        $post_id = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT post_id FROM {$wpdb->postmeta}
                WHERE meta_key = '_404fix_original_url'
                AND meta_value = %s
                LIMIT 1",
                $url
            )
        );

        if ( ! $post_id ) {
            return null;
        }

        $post = get_post( $post_id );

        // Only return if it's a published or draft 404fix_page
        if ( $post && $post->post_type === self::POST_TYPE &&
             in_array( $post->post_status, array( 'publish', 'draft' ), true ) ) {
            return $post;
        }

        return null;
    }

    /**
     * Increment visit counter
     *
     * @param int $post_id Post ID.
     */
    public static function increment_visits( $post_id ) {
        $visits = (int) get_post_meta( $post_id, '_404fix_visits', true );
        update_post_meta( $post_id, '_404fix_visits', $visits + 1 );
        update_post_meta( $post_id, '_404fix_last_visit', current_time( 'mysql' ) );
    }

    /**
     * Get page count by status
     *
     * @return array
     */
    public static function get_counts() {
        $counts = wp_count_posts( self::POST_TYPE );
        return array(
            'total'     => $counts->publish + $counts->draft + $counts->archived,
            'published' => $counts->publish,
            'draft'     => $counts->draft,
            'archived'  => isset( $counts->archived ) ? $counts->archived : 0,
        );
    }

    /**
     * Check if page is approved for SEO indexing
     *
     * @param int $post_id Post ID.
     * @return bool
     */
    public static function is_seo_approved( $post_id ) {
        return (bool) get_post_meta( $post_id, '_404fix_seo_approved', true );
    }

    /**
     * Set SEO approval status
     *
     * @param int  $post_id  Post ID.
     * @param bool $approved Whether to approve for indexing.
     * @return bool Success.
     */
    public static function set_seo_approved( $post_id, $approved ) {
        return update_post_meta( $post_id, '_404fix_seo_approved', $approved ? 1 : 0 );
    }

    /**
     * Get all SEO-approved pages for sitemap
     *
     * @return array Array of post objects.
     */
    public static function get_seo_approved_pages() {
        return get_posts( array(
            'post_type'      => self::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'meta_query'     => array(
                array(
                    'key'     => '_404fix_seo_approved',
                    'value'   => '1',
                    'compare' => '=',
                ),
            ),
        ) );
    }
}
