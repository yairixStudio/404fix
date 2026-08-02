<?php
/**
 * Admin Menu
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class FourOhFourFix_Admin_Menu
 */
class FourOhFourFix_Admin_Menu {

    /**
     * Initialize
     */
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
        add_action( 'wp_ajax_404fix_get_dashboard_data', array( __CLASS__, 'ajax_get_dashboard_data' ) );
        add_action( 'wp_ajax_404fix_toggle_redirects', array( __CLASS__, 'ajax_toggle_redirects' ) );

        // CSV export must run before any admin output (sends download headers).
        add_action( 'admin_init', array( __CLASS__, 'maybe_export_redirects' ) );

        // Initialize help page AJAX handlers
        FourOhFourFix_Support_Page::init();
    }

    /**
     * Handle the redirects CSV export (admin.php?page=404fix-redirects&action=export).
     *
     * Hooked on admin_init so the download headers are sent before the admin
     * page starts rendering.
     */
    public static function maybe_export_redirects() {
        if ( ! isset( $_GET['page'], $_GET['action'] )
            || '404fix-redirects' !== $_GET['page']
            || 'export' !== $_GET['action']
        ) {
            return;
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, '404fix_export' ) ) {
            return;
        }

        nocache_headers();
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="404fix-redirects-' . gmdate( 'Y-m-d' ) . '.csv"' );

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Raw CSV file download.
        echo FourOhFourFix_Redirect_Manager::export_csv();
        exit;
    }

    /**
     * Add admin menu
     */
    public static function add_menu() {
        // Main menu
        add_menu_page(
            __( '404Fix', '404fix' ),
            __( '404Fix', '404fix' ),
            'manage_options',
            '404fix',
            array( __CLASS__, 'render_dashboard' ),
            'dashicons-warning',
            80
        );

        // Dashboard submenu (same as main)
        add_submenu_page(
            '404fix',
            __( 'Dashboard', '404fix' ),
            __( 'Dashboard', '404fix' ),
            'manage_options',
            '404fix',
            array( __CLASS__, 'render_dashboard' )
        );

        // Generated Pages
        add_submenu_page(
            '404fix',
            __( 'Generated Pages', '404fix' ),
            __( 'Generated Pages', '404fix' ),
            'manage_options',
            '404fix-pages',
            array( __CLASS__, 'render_pages' )
        );

        // 301 Redirects
        add_submenu_page(
            '404fix',
            __( '301 Redirects', '404fix' ),
            __( '301 Redirects', '404fix' ),
            'manage_options',
            '404fix-redirects',
            array( __CLASS__, 'render_redirects' )
        );

        // Settings
        add_submenu_page(
            '404fix',
            __( 'Settings', '404fix' ),
            __( 'Settings', '404fix' ),
            'manage_options',
            '404fix-settings',
            array( 'FourOhFourFix_Settings_Page', 'render' )
        );

        // Activity Log
        add_submenu_page(
            '404fix',
            __( 'Activity Log', '404fix' ),
            __( 'Activity Log', '404fix' ),
            'manage_options',
            '404fix-activity',
            array( 'FourOhFourFix_Activity_Log', 'render' )
        );

        // Help
        add_submenu_page(
            '404fix',
            __( 'Help', '404fix' ),
            __( 'Help', '404fix' ),
            'manage_options',
            '404fix-help',
            array( 'FourOhFourFix_Support_Page', 'render' )
        );
    }

    /**
     * Render dashboard page
     */
    public static function render_dashboard() {
        // Check if onboarding is complete
        $onboarding_complete = get_option( '404fix_onboarding_complete', false );

        if ( ! $onboarding_complete ) {
            FourOhFourFix_Onboarding::render();
            return;
        }

        $counts = FourOhFourFix_CPT_Manager::get_counts();
        $redirect_count = FourOhFourFix_Redirect_Manager::count();
        ?>
        <div class="wrap fourohfourfix-dashboard">
            <h1><?php esc_html_e( '404Fix Dashboard', '404fix' ); ?></h1>

            <div class="fourohfourfix-stats">
                <div class="fourohfourfix-stat-card">
                    <span class="fourohfourfix-stat-number"><?php echo esc_html( $counts['total'] ); ?></span>
                    <span class="fourohfourfix-stat-label"><?php esc_html_e( 'Generated Pages', '404fix' ); ?></span>
                </div>
                <div class="fourohfourfix-stat-card">
                    <span class="fourohfourfix-stat-number"><?php echo esc_html( $counts['published'] ); ?></span>
                    <span class="fourohfourfix-stat-label"><?php esc_html_e( 'Published', '404fix' ); ?></span>
                </div>
                <div class="fourohfourfix-stat-card">
                    <span class="fourohfourfix-stat-number"><?php echo esc_html( $counts['draft'] ); ?></span>
                    <span class="fourohfourfix-stat-label"><?php esc_html_e( 'Drafts', '404fix' ); ?></span>
                </div>
                <div class="fourohfourfix-stat-card">
                    <span class="fourohfourfix-stat-number"><?php echo esc_html( $redirect_count ); ?></span>
                    <span class="fourohfourfix-stat-label"><?php esc_html_e( '301 Redirects', '404fix' ); ?></span>
                </div>
            </div>

            <div class="fourohfourfix-recent-pages">
                <h2>
                    <?php esc_html_e( 'Recent Generated Pages', '404fix' ); ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=404fix-pages' ) ); ?>" class="page-title-action">
                        <?php esc_html_e( 'View All', '404fix' ); ?>
                    </a>
                </h2>
                <?php self::render_recent_pages(); ?>
            </div>

            <div class="fourohfourfix-quick-actions">
                <h2><?php esc_html_e( 'Quick Actions', '404fix' ); ?></h2>
                <p>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=404fix-redirects' ) ); ?>" class="button">
                        <?php esc_html_e( 'Add 301 Redirect', '404fix' ); ?>
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=404fix-settings' ) ); ?>" class="button">
                        <?php esc_html_e( 'Configure Settings', '404fix' ); ?>
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=404fix-help' ) ); ?>" class="button">
                        <?php esc_html_e( 'Get Help', '404fix' ); ?>
                    </a>
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Render recent pages
     */
    private static function render_recent_pages() {
        $pages = get_posts( array(
            'post_type'      => FourOhFourFix_CPT_Manager::POST_TYPE,
            'posts_per_page' => 5,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        if ( empty( $pages ) ) {
            echo '<p>' . esc_html__( 'No generated pages yet. They will appear here when visitors land on 404 pages.', '404fix' ) . '</p>';
            return;
        }
        ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Title', '404fix' ); ?></th>
                    <th><?php esc_html_e( 'Original URL', '404fix' ); ?></th>
                    <th><?php esc_html_e( 'Status', '404fix' ); ?></th>
                    <th><?php esc_html_e( 'Visits', '404fix' ); ?></th>
                    <th><?php esc_html_e( 'Created', '404fix' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $pages as $page ) : ?>
                    <tr>
                        <td>
                            <a href="<?php echo esc_url( get_edit_post_link( $page->ID ) ); ?>">
                                <?php echo esc_html( $page->post_title ); ?>
                            </a>
                        </td>
                        <td>
                            <?php echo esc_html( get_post_meta( $page->ID, '_404fix_original_url', true ) ); ?>
                        </td>
                        <td>
                            <span class="fourohfourfix-status fourohfourfix-status-<?php echo esc_attr( $page->post_status ); ?>">
                                <?php echo esc_html( get_post_status_object( $page->post_status )->label ); ?>
                            </span>
                        </td>
                        <td><?php echo esc_html( get_post_meta( $page->ID, '_404fix_visits', true ) ); ?></td>
                        <td><?php echo esc_html( get_the_date( '', $page ) ); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php
    }

    /**
     * Render pages list
     */
    public static function render_pages() {
        // Handle single-item actions
        if ( isset( $_GET['action'] ) && isset( $_GET['id'] ) ) {
            $action  = sanitize_text_field( wp_unslash( $_GET['action'] ) );
            $post_id = absint( $_GET['id'] );
            $nonce   = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

            // Handle SEO toggle actions
            if ( in_array( $action, array( 'seo_approve', 'seo_reject' ), true ) ) {
                if ( wp_verify_nonce( $nonce, '404fix_seo_toggle' ) ) {
                    FourOhFourFix_CPT_Manager::set_seo_approved( $post_id, $action === 'seo_approve' );
                    $message = $action === 'seo_approve'
                        ? __( 'Page approved for indexing.', '404fix' )
                        : __( 'Page removed from indexing.', '404fix' );
                    echo '<div class="notice notice-success"><p>' . esc_html( $message ) . '</p></div>';
                }
            }

            // Handle publish action
            if ( $action === 'publish' ) {
                if ( wp_verify_nonce( $nonce, '404fix_publish_page' ) ) {
                    wp_update_post( array( 'ID' => $post_id, 'post_status' => 'publish' ) );
                    echo '<div class="notice notice-success"><p>' . esc_html__( 'Page published.', '404fix' ) . '</p></div>';
                }
            }

            // Handle delete action
            if ( $action === 'delete' ) {
                if ( wp_verify_nonce( $nonce, '404fix_delete_page' ) ) {
                    wp_delete_post( $post_id, true );
                    echo '<div class="notice notice-success"><p>' . esc_html__( 'Page deleted.', '404fix' ) . '</p></div>';
                }
            }

            // Handle regenerate action (from the page meta box)
            if ( $action === 'regenerate' ) {
                if ( wp_verify_nonce( $nonce, '404fix_regenerate' ) ) {
                    $original_url = (string) get_post_meta( $post_id, '_404fix_original_url', true );

                    if ( '' === $original_url ) {
                        echo '<div class="notice notice-error"><p>' . esc_html__( 'Cannot regenerate: the original URL for this page is unknown.', '404fix' ) . '</p></div>';
                    } else {
                        $result = FourOhFourFix_AI_Generator::generate( $original_url );

                        if ( is_wp_error( $result ) ) {
                            echo '<div class="notice notice-error"><p>' . esc_html( sprintf(
                                /* translators: %s: error message. */
                                __( 'Regeneration failed: %s', '404fix' ),
                                $result->get_error_message()
                            ) ) . '</p></div>';
                        } else {
                            wp_update_post( array(
                                'ID'           => $post_id,
                                'post_title'   => sanitize_text_field( $result['title'] ),
                                'post_content' => wp_kses_post( $result['content'] ),
                                'post_excerpt' => sanitize_text_field( $result['meta_description'] ),
                            ) );
                            update_post_meta( $post_id, '_404fix_subtitle', sanitize_text_field( $result['subtitle'] ) );
                            update_post_meta( $post_id, '_404fix_image_keywords', sanitize_text_field( $result['image_keywords'] ) );
                            update_post_meta( $post_id, '_404fix_ai_model', sanitize_text_field( $result['ai_model'] ) );
                            update_post_meta( $post_id, '_404fix_generation_time', floatval( $result['generation_time'] ) );

                            echo '<div class="notice notice-success"><p>' . esc_html__( 'Content regenerated.', '404fix' ) . '</p></div>';
                        }
                    }
                }
            }
        }

        $list_table = new FourOhFourFix_Pages_List_Table();
        $list_table->prepare_items();
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php esc_html_e( 'Generated Pages', '404fix' ); ?></h1>

            <form method="get">
                <input type="hidden" name="page" value="404fix-pages">
                <?php
                $list_table->search_box( __( 'Search Pages', '404fix' ), 'search' );
                $list_table->display();
                ?>
            </form>
        </div>

        <style>
            .fourohfourfix-seo-status {
                display: inline-flex;
                align-items: center;
                gap: 4px;
                padding: 4px 8px;
                border-radius: 4px;
                font-size: 12px;
                font-weight: 500;
            }
            .fourohfourfix-seo-approved {
                background: #d4edda;
                color: #155724;
            }
            .fourohfourfix-seo-approved .dashicons {
                color: #28a745;
            }
            .fourohfourfix-seo-noindex {
                background: #fff3cd;
                color: #856404;
            }
            .fourohfourfix-seo-noindex .dashicons {
                color: #ffc107;
            }
            .fourohfourfix-seo-status .dashicons {
                font-size: 16px;
                width: 16px;
                height: 16px;
            }
            .seo-toggle-link {
                text-decoration: none;
                color: inherit;
            }
            .seo-toggle-link:hover {
                text-decoration: underline;
            }
        </style>
        <?php
    }

    /**
     * Render redirects page
     */
    public static function render_redirects() {
        // Handle form submissions
        if ( isset( $_POST['404fix_add_redirect'] ) && isset( $_POST['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), '404fix_redirects' ) ) {
            $from_url = isset( $_POST['from_url'] ) ? sanitize_text_field( wp_unslash( $_POST['from_url'] ) ) : '';
            $to_url   = isset( $_POST['to_url'] ) ? sanitize_text_field( wp_unslash( $_POST['to_url'] ) ) : '';

            if ( $from_url && $to_url ) {
                FourOhFourFix_Redirect_Manager::add( $from_url, $to_url );
                echo '<div class="notice notice-success"><p>' . esc_html__( 'Redirect added successfully.', '404fix' ) . '</p></div>';
            }
        }

        // Handle delete
        if ( isset( $_GET['action'] ) && $_GET['action'] === 'delete' && isset( $_GET['id'] ) ) {
            $nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
            if ( wp_verify_nonce( $nonce, '404fix_delete_redirect' ) ) {
                FourOhFourFix_Redirect_Manager::delete( absint( $_GET['id'] ) );
                echo '<div class="notice notice-success"><p>' . esc_html__( 'Redirect deleted.', '404fix' ) . '</p></div>';
            }
        }

        $redirects = FourOhFourFix_Redirect_Manager::get_all();
        $enabled   = get_option( '404fix_301_enabled', true );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( '301 Redirects', '404fix' ); ?></h1>

            <div class="fourohfourfix-redirects-toggle" style="margin: 20px 0; padding: 15px; background: #fff; border: 1px solid #c3c4c7; border-radius: 4px;">
                <label style="display: flex; align-items: center; gap: 12px; cursor: pointer;">
                    <span class="fourohfourfix-toggle" style="position: relative; display: inline-block; width: 44px; height: 24px;">
                        <input type="checkbox" id="fourohfourfix-301-enabled" <?php checked( $enabled ); ?> style="opacity: 0; width: 0; height: 0;">
                        <span class="fourohfourfix-toggle-slider" style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; transition: .3s; border-radius: 24px;"></span>
                    </span>
                    <span style="font-weight: 600;"><?php esc_html_e( '301 Redirect System Enabled', '404fix' ); ?></span>
                </label>
                <p class="description" style="margin: 8px 0 0 56px;">
                    <?php esc_html_e( 'Disable if you have another redirect plugin active.', '404fix' ); ?>
                </p>
            </div>

            <div id="fourohfourfix-redirects-content" style="<?php echo $enabled ? '' : 'display: none;'; ?>">
                <h2><?php esc_html_e( 'Add New Redirect', '404fix' ); ?></h2>
                <form method="post" class="fourohfourfix-add-redirect-form">
                    <?php wp_nonce_field( '404fix_redirects' ); ?>
                    <table class="form-table">
                        <tr>
                            <th><label for="from_url"><?php esc_html_e( 'From URL', '404fix' ); ?></label></th>
                            <td>
                                <input type="text" id="from_url" name="from_url" class="regular-text" placeholder="/old-page">
                            </td>
                        </tr>
                        <tr>
                            <th><label for="to_url"><?php esc_html_e( 'To URL', '404fix' ); ?></label></th>
                            <td>
                                <input type="text" id="to_url" name="to_url" class="regular-text" placeholder="/new-page">
                            </td>
                        </tr>
                    </table>
                    <p>
                        <button type="submit" name="404fix_add_redirect" class="button button-primary">
                            <?php esc_html_e( 'Add Redirect', '404fix' ); ?>
                        </button>
                    </p>
                </form>

                <h2><?php esc_html_e( 'Existing Redirects', '404fix' ); ?></h2>
                <?php if ( empty( $redirects ) ) : ?>
                    <p><?php esc_html_e( 'No redirects configured yet.', '404fix' ); ?></p>
                <?php else : ?>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'From', '404fix' ); ?></th>
                                <th><?php esc_html_e( 'To', '404fix' ); ?></th>
                                <th><?php esc_html_e( 'Type', '404fix' ); ?></th>
                                <th><?php esc_html_e( 'Hits', '404fix' ); ?></th>
                                <th><?php esc_html_e( 'Actions', '404fix' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $redirects as $redirect ) : ?>
                                <tr>
                                    <td><?php echo esc_html( $redirect->from_url ); ?></td>
                                    <td><?php echo esc_html( $redirect->to_url ); ?></td>
                                    <td><?php echo esc_html( $redirect->redirect_type ); ?></td>
                                    <td><?php echo esc_html( $redirect->hits ); ?></td>
                                    <td>
                                        <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=404fix-redirects&action=delete&id=' . $redirect->id ), '404fix_delete_redirect' ) ); ?>" class="delete" onclick="return confirm('<?php esc_attr_e( 'Are you sure?', '404fix' ); ?>');">
                                            <?php esc_html_e( 'Delete', '404fix' ); ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

                <h2><?php esc_html_e( 'Import/Export', '404fix' ); ?></h2>
                <p>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=404fix-redirects&action=export&_wpnonce=' . wp_create_nonce( '404fix_export' ) ) ); ?>" class="button">
                        <?php esc_html_e( 'Export CSV', '404fix' ); ?>
                    </a>
                </p>
            </div>
        </div>

        <style>
            .fourohfourfix-toggle-slider {
                background-color: #ccc !important;
            }
            .fourohfourfix-toggle input:checked + .fourohfourfix-toggle-slider {
                background-color: #2271b1 !important;
            }
            .fourohfourfix-toggle-slider:before {
                position: absolute;
                content: "";
                height: 18px;
                width: 18px;
                left: 3px;
                bottom: 3px;
                background-color: white;
                transition: .3s;
                border-radius: 50%;
            }
            .fourohfourfix-toggle input:checked + .fourohfourfix-toggle-slider:before {
                transform: translateX(20px);
            }
        </style>

        <script>
        jQuery(document).ready(function($) {
            $('#fourohfourfix-301-enabled').on('change', function() {
                var enabled = $(this).is(':checked');
                $('#fourohfourfix-redirects-content').toggle(enabled);

                // Save setting via AJAX
                $.post(ajaxurl, {
                    action: '404fix_toggle_redirects',
                    nonce: '<?php echo esc_js( wp_create_nonce( '404fix_toggle_redirects' ) ); ?>',
                    enabled: enabled ? 1 : 0
                });
            });
        });
        </script>
        <?php
    }

    /**
     * AJAX handler for dashboard data
     */
    public static function ajax_get_dashboard_data() {
        check_ajax_referer( '404fix_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Permission denied', '404fix' ) );
        }

        $data = array(
            'counts'         => FourOhFourFix_CPT_Manager::get_counts(),
            'redirect_count' => FourOhFourFix_Redirect_Manager::count(),
        );

        wp_send_json_success( $data );
    }

    /**
     * AJAX handler for the 301-redirect system on/off toggle
     */
    public static function ajax_toggle_redirects() {
        check_ajax_referer( '404fix_toggle_redirects', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Permission denied', '404fix' ) );
        }

        $enabled = isset( $_POST['enabled'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['enabled'] ) );
        update_option( '404fix_301_enabled', $enabled );

        wp_send_json_success( array( 'enabled' => $enabled ) );
    }
}
