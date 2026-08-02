<?php
/**
 * Page Editor Meta Box
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class FourOhFourFix_Meta_Box
 */
class FourOhFourFix_Meta_Box {

    /**
     * Initialize
     */
    public static function init() {
        add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ) );
        add_action( 'save_post_' . FourOhFourFix_CPT_Manager::POST_TYPE, array( __CLASS__, 'save_meta_box' ) );
    }

    /**
     * Add meta box
     */
    public static function add_meta_box() {
        add_meta_box(
            '404fix_page_settings',
            __( '404Fix Settings', '404fix' ),
            array( __CLASS__, 'render' ),
            FourOhFourFix_CPT_Manager::POST_TYPE,
            'side',
            'high'
        );
    }

    /**
     * Render meta box
     *
     * @param WP_Post $post Post object.
     */
    public static function render( $post ) {
        wp_nonce_field( '404fix_meta_box', '404fix_meta_box_nonce' );

        $original_url    = get_post_meta( $post->ID, '_404fix_original_url', true );
        $fuzzy_score     = get_post_meta( $post->ID, '_404fix_fuzzy_score', true );
        $fuzzy_match_url = get_post_meta( $post->ID, '_404fix_fuzzy_match_url', true );
        $visits          = get_post_meta( $post->ID, '_404fix_visits', true );
        $last_visit      = get_post_meta( $post->ID, '_404fix_last_visit', true );
        $ai_model        = get_post_meta( $post->ID, '_404fix_ai_model', true );
        $generation_time = get_post_meta( $post->ID, '_404fix_generation_time', true );
        $products        = get_post_meta( $post->ID, '_404fix_products', true );
        $posts_selected  = get_post_meta( $post->ID, '_404fix_posts', true );
        $pages_selected  = get_post_meta( $post->ID, '_404fix_pages', true );
        $approved        = get_post_meta( $post->ID, '_404fix_admin_approved', true );
        $approved_by     = get_post_meta( $post->ID, '_404fix_admin_approved_by', true );
        $approved_at     = get_post_meta( $post->ID, '_404fix_admin_approved_at', true );

        $seo_approved = FourOhFourFix_CPT_Manager::is_seo_approved( $post->ID );
        ?>
        <div class="fourohfourfix-meta-box">
            <div class="fourohfourfix-meta-section fourohfourfix-seo-section">
                <h4><?php esc_html_e( 'SEO & Indexing', '404fix' ); ?></h4>
                <label class="fourohfourfix-seo-toggle">
                    <input type="checkbox" name="404fix_seo_approved" value="1" <?php checked( $seo_approved ); ?>>
                    <span class="fourohfourfix-seo-label">
                        <?php esc_html_e( 'Approve for Search Engine Indexing', '404fix' ); ?>
                    </span>
                </label>
                <p class="description">
                    <?php if ( $seo_approved ) : ?>
                        <span class="fourohfourfix-seo-status-text approved">
                            <?php esc_html_e( 'This page CAN be indexed by search engines and IS included in sitemap.', '404fix' ); ?>
                        </span>
                    <?php else : ?>
                        <span class="fourohfourfix-seo-status-text noindex">
                            <?php esc_html_e( 'This page has a "noindex" tag and is NOT in sitemap.', '404fix' ); ?>
                        </span>
                    <?php endif; ?>
                </p>
            </div>

            <hr>

            <div class="fourohfourfix-meta-section">
                <h4><?php esc_html_e( 'Page Info', '404fix' ); ?></h4>
                <p>
                    <strong><?php esc_html_e( 'Original URL:', '404fix' ); ?></strong><br>
                    <code><?php echo esc_html( $original_url ); ?></code>
                </p>
                <?php if ( $fuzzy_score ) : ?>
                    <p>
                        <strong><?php esc_html_e( 'Fuzzy Score:', '404fix' ); ?></strong>
                        <?php echo esc_html( $fuzzy_score ); ?>%
                        <?php if ( $fuzzy_match_url ) : ?>
                            <br>
                            <small><?php echo esc_html__( 'Matched:', '404fix' ); ?> <?php echo esc_html( $fuzzy_match_url ); ?></small>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
                <p>
                    <strong><?php esc_html_e( 'Visits:', '404fix' ); ?></strong>
                    <?php echo esc_html( $visits ?: 0 ); ?>
                    <?php if ( $last_visit ) : ?>
                        <br><small><?php esc_html_e( 'Last visit:', '404fix' ); ?> <?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $last_visit ) ) ); ?></small>
                    <?php endif; ?>
                </p>
                <?php if ( $ai_model ) : ?>
                    <p>
                        <strong><?php esc_html_e( 'AI Model:', '404fix' ); ?></strong>
                        <?php echo esc_html( $ai_model ); ?>
                        <?php if ( $generation_time ) : ?>
                            (<?php echo esc_html( round( $generation_time, 2 ) ); ?>s)
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
                <?php if ( $approved ) : ?>
                    <p class="fourohfourfix-approved">
                        <?php esc_html_e( 'Approved by admin', '404fix' ); ?>
                        <?php if ( $approved_by ) : ?>
                            <?php
                            $user = get_user_by( 'id', $approved_by );
                            if ( $user ) {
                                echo esc_html( $user->display_name );
                            }
                            ?>
                        <?php endif; ?>
                        <?php if ( $approved_at ) : ?>
                            <br><small><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $approved_at ) ) ); ?></small>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </div>

            <hr>

            <div class="fourohfourfix-meta-section">
                <h4><?php esc_html_e( 'Content Display', '404fix' ); ?></h4>

                <?php if ( class_exists( 'WooCommerce' ) ) : ?>
                    <div class="fourohfourfix-content-selection">
                        <label>
                            <strong><?php esc_html_e( 'Products:', '404fix' ); ?></strong>
                            <?php
                            $count = is_array( $products ) ? count( $products ) : 0;
                            printf( '(%d)', absint( $count ) );
                            ?>
                        </label>
                        <select name="404fix_products[]" multiple style="width: 100%; height: 100px;">
                            <?php
                            $all_products = wc_get_products( array( 'limit' => 50, 'status' => 'publish' ) );
                            foreach ( $all_products as $product ) :
                                $selected = is_array( $products ) && in_array( $product->get_id(), $products, true );
                            ?>
                                <option value="<?php echo esc_attr( $product->get_id() ); ?>" <?php selected( $selected ); ?>>
                                    <?php echo esc_html( $product->get_name() ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="fourohfourfix-content-selection">
                    <label>
                        <strong><?php esc_html_e( 'Blog Posts:', '404fix' ); ?></strong>
                        <?php
                        $count = is_array( $posts_selected ) ? count( $posts_selected ) : 0;
                        printf( '(%d)', absint( $count ) );
                        ?>
                    </label>
                    <select name="404fix_posts[]" multiple style="width: 100%; height: 100px;">
                        <?php
                        $all_posts = get_posts( array( 'posts_per_page' => 50, 'post_status' => 'publish' ) );
                        foreach ( $all_posts as $post_item ) :
                            $selected = is_array( $posts_selected ) && in_array( $post_item->ID, $posts_selected, true );
                        ?>
                            <option value="<?php echo esc_attr( $post_item->ID ); ?>" <?php selected( $selected ); ?>>
                                <?php echo esc_html( $post_item->post_title ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="fourohfourfix-content-selection">
                    <label>
                        <strong><?php esc_html_e( 'Important Pages:', '404fix' ); ?></strong>
                        <?php
                        $count = is_array( $pages_selected ) ? count( $pages_selected ) : 0;
                        printf( '(%d)', absint( $count ) );
                        ?>
                    </label>
                    <select name="404fix_pages[]" multiple style="width: 100%; height: 100px;">
                        <?php
                        $all_pages = get_posts( array( 'post_type' => 'page', 'posts_per_page' => 50, 'post_status' => 'publish' ) );
                        foreach ( $all_pages as $page_item ) :
                            $selected = is_array( $pages_selected ) && in_array( $page_item->ID, $pages_selected, true );
                        ?>
                            <option value="<?php echo esc_attr( $page_item->ID ); ?>" <?php selected( $selected ); ?>>
                                <?php echo esc_html( $page_item->post_title ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <hr>

            <div class="fourohfourfix-meta-section">
                <h4><?php esc_html_e( 'Actions', '404fix' ); ?></h4>
                <p>
                    <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=404fix-pages&action=regenerate&id=' . $post->ID ), '404fix_regenerate' ) ); ?>" class="button">
                        <?php esc_html_e( 'Regenerate Content', '404fix' ); ?>
                    </a>
                </p>
                <p>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=404fix-redirects&from_url=' . urlencode( $original_url ) ) ); ?>" class="button">
                        <?php esc_html_e( 'Create 301 Redirect', '404fix' ); ?>
                    </a>
                </p>
            </div>
        </div>

        <style>
            .fourohfourfix-meta-box { font-size: 13px; }
            .fourohfourfix-meta-box h4 { margin: 0 0 8px; }
            .fourohfourfix-meta-box p { margin: 0 0 8px; }
            .fourohfourfix-meta-box code { font-size: 11px; word-break: break-all; }
            .fourohfourfix-meta-section { margin-bottom: 12px; }
            .fourohfourfix-content-selection { margin-bottom: 10px; }
            .fourohfourfix-approved { color: #00a32a; }
            .fourohfourfix-seo-section { background: #f9f9f9; padding: 10px; border-radius: 4px; margin-bottom: 12px; }
            .fourohfourfix-seo-toggle { display: flex; align-items: flex-start; gap: 8px; cursor: pointer; }
            .fourohfourfix-seo-toggle input { margin-top: 3px; }
            .fourohfourfix-seo-label { font-weight: 500; }
            .fourohfourfix-seo-status-text { display: block; margin-top: 5px; font-size: 11px; }
            .fourohfourfix-seo-status-text.approved { color: #00a32a; }
            .fourohfourfix-seo-status-text.noindex { color: #b26500; }
        </style>
        <?php
    }

    /**
     * Save meta box data
     *
     * @param int $post_id Post ID.
     */
    public static function save_meta_box( $post_id ) {
        // Verify nonce
        if ( ! isset( $_POST['404fix_meta_box_nonce'] ) ||
             ! wp_verify_nonce( $_POST['404fix_meta_box_nonce'], '404fix_meta_box' ) ) {
            return;
        }

        // Check autosave
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        // Check permissions
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // Save products
        if ( isset( $_POST['404fix_products'] ) ) {
            $products = array_map( 'absint', $_POST['404fix_products'] );
            update_post_meta( $post_id, '_404fix_products', $products );
        } else {
            update_post_meta( $post_id, '_404fix_products', array() );
        }

        // Save posts
        if ( isset( $_POST['404fix_posts'] ) ) {
            $posts = array_map( 'absint', $_POST['404fix_posts'] );
            update_post_meta( $post_id, '_404fix_posts', $posts );
        } else {
            update_post_meta( $post_id, '_404fix_posts', array() );
        }

        // Save pages
        if ( isset( $_POST['404fix_pages'] ) ) {
            $pages = array_map( 'absint', $_POST['404fix_pages'] );
            update_post_meta( $post_id, '_404fix_pages', $pages );
        } else {
            update_post_meta( $post_id, '_404fix_pages', array() );
        }

        // Save SEO approval status
        $seo_approved = isset( $_POST['404fix_seo_approved'] ) ? 1 : 0;
        FourOhFourFix_CPT_Manager::set_seo_approved( $post_id, $seo_approved );

        // Track approval if publishing
        if ( isset( $_POST['post_status'] ) && $_POST['post_status'] === 'publish' ) {
            $already_approved = get_post_meta( $post_id, '_404fix_admin_approved', true );
            if ( ! $already_approved ) {
                update_post_meta( $post_id, '_404fix_admin_approved', true );
                update_post_meta( $post_id, '_404fix_admin_approved_by', get_current_user_id() );
                update_post_meta( $post_id, '_404fix_admin_approved_at', current_time( 'mysql' ) );
            }
        }
    }
}
