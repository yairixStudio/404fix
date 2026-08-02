<?php
/**
 * Plugin Name: 404Fix
 * Plugin URI: https://github.com/yairixStudio/404fix
 * Description: Transform 404 error pages into dynamic AI-powered landing pages that keep visitors engaged. Free and open source — bring your own AI provider API key.
 * Version: 2.0.1
 * Author: 404Fix
 * Author URI: https://github.com/yairixStudio/404fix
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: 404fix
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 8.0
 *
 * @package 404Fix
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin constants
define( 'FOUROHFOURFIX_VERSION', '2.0.1' );
define( 'FOUROHFOURFIX_PLUGIN_FILE', __FILE__ );
define( 'FOUROHFOURFIX_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FOUROHFOURFIX_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'FOUROHFOURFIX_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Debug mode (disabled by default for production)
if ( ! defined( 'FOUROHFOURFIX_DEBUG' ) ) {
    define( 'FOUROHFOURFIX_DEBUG', false );
}

/**
 * Main plugin class
 */
final class FourOhFourFix {

    /**
     * Plugin instance
     *
     * @var FourOhFourFix
     */
    private static $instance = null;

    /**
     * Get plugin instance
     *
     * @return FourOhFourFix
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->set_locale();
        $this->define_admin_hooks();
        $this->define_public_hooks();
    }

    /**
     * Load dependencies
     */
    private function load_dependencies() {
        // Core classes
        require_once FOUROHFOURFIX_PLUGIN_DIR . 'includes/class-404fix-activator.php';
        require_once FOUROHFOURFIX_PLUGIN_DIR . 'includes/class-404fix-cpt-manager.php';
        require_once FOUROHFOURFIX_PLUGIN_DIR . 'includes/class-404fix-fuzzy-matcher.php';
        require_once FOUROHFOURFIX_PLUGIN_DIR . 'includes/class-404fix-redirect-manager.php';

        // Local AI engine (crypto, guards, rate limiting, provider abstraction)
        require_once FOUROHFOURFIX_PLUGIN_DIR . 'includes/class-404fix-crypto.php';
        require_once FOUROHFOURFIX_PLUGIN_DIR . 'includes/class-404fix-url-guard.php';
        require_once FOUROHFOURFIX_PLUGIN_DIR . 'includes/class-404fix-rate-limiter.php';
        require_once FOUROHFOURFIX_PLUGIN_DIR . 'includes/class-404fix-ai-provider.php';
        foreach ( glob( FOUROHFOURFIX_PLUGIN_DIR . 'includes/providers/*.php' ) as $provider_file ) {
            require_once $provider_file;
        }
        require_once FOUROHFOURFIX_PLUGIN_DIR . 'includes/class-404fix-ai-generator.php';

        require_once FOUROHFOURFIX_PLUGIN_DIR . 'includes/class-404fix-page-renderer.php';
        require_once FOUROHFOURFIX_PLUGIN_DIR . 'includes/class-404fix-suggestions-page.php';
        require_once FOUROHFOURFIX_PLUGIN_DIR . 'includes/class-404fix-router.php';
        require_once FOUROHFOURFIX_PLUGIN_DIR . 'includes/class-404fix-seo.php';
        require_once FOUROHFOURFIX_PLUGIN_DIR . 'includes/class-404fix-logger.php';

        // Admin classes (load for admin and AJAX requests)
        if ( is_admin() || wp_doing_ajax() ) {
            require_once FOUROHFOURFIX_PLUGIN_DIR . 'admin/class-404fix-admin-menu.php';
            require_once FOUROHFOURFIX_PLUGIN_DIR . 'admin/class-404fix-pages-list-table.php';
            require_once FOUROHFOURFIX_PLUGIN_DIR . 'admin/class-404fix-settings-page.php';
            require_once FOUROHFOURFIX_PLUGIN_DIR . 'admin/class-404fix-meta-box.php';
            require_once FOUROHFOURFIX_PLUGIN_DIR . 'admin/class-404fix-content-selector.php';
            require_once FOUROHFOURFIX_PLUGIN_DIR . 'admin/class-404fix-onboarding.php';
            require_once FOUROHFOURFIX_PLUGIN_DIR . 'admin/class-404fix-support-page.php';
            require_once FOUROHFOURFIX_PLUGIN_DIR . 'admin/class-404fix-activity-log.php';
        }
    }

    /**
     * Set plugin text domain for translations
     */
    private function set_locale() {
        add_action( 'plugins_loaded', function() {
            load_plugin_textdomain(
                '404fix',
                false,
                dirname( FOUROHFOURFIX_PLUGIN_BASENAME ) . '/languages/'
            );
        });
    }

    /**
     * Register admin hooks
     */
    private function define_admin_hooks() {
        // AJAX handlers must be registered for both admin and AJAX requests
        if ( is_admin() || wp_doing_ajax() ) {
            add_action( 'init', array( 'FourOhFourFix_Settings_Page', 'init' ) );
            add_action( 'init', array( 'FourOhFourFix_Onboarding', 'init' ) );
        }

        // Initialize Logger for both admin and frontend (tracks page visits)
        add_action( 'init', array( 'FourOhFourFix_Logger', 'init' ) );

        if ( ! is_admin() ) {
            return;
        }

        // Initialize admin components (only in admin context)
        add_action( 'init', array( 'FourOhFourFix_Admin_Menu', 'init' ) );
        add_action( 'init', array( 'FourOhFourFix_Meta_Box', 'init' ) );

        // Enqueue admin scripts and styles
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
    }

    /**
     * Register public hooks
     */
    private function define_public_hooks() {
        // Initialize router on init (early priority for custom post type)
        add_action( 'init', array( 'FourOhFourFix_CPT_Manager', 'init' ), 5 );

        // Initialize redirect manager
        add_action( 'init', array( 'FourOhFourFix_Redirect_Manager', 'init' ), 6 );

        // Initialize SEO handler (noindex for non-approved pages, sitemap exclusion)
        add_action( 'init', array( 'FourOhFourFix_SEO', 'init' ), 7 );

        // Initialize the local AI engine
        add_action( 'init', array( 'FourOhFourFix_AI_Generator', 'init' ), 8 );

        // Hook into template_redirect for 404 handling
        add_action( 'template_redirect', array( 'FourOhFourFix_Router', 'handle_404' ), 1 );

        // Enqueue public scripts and styles
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_public_assets' ) );

        // AJAX handlers for async content generation (both logged in and non-logged in users)
        add_action( 'wp_ajax_404fix_generate_content', array( $this, 'ajax_generate_content' ) );
        add_action( 'wp_ajax_nopriv_404fix_generate_content', array( $this, 'ajax_generate_content' ) );
    }

    /**
     * AJAX handler for async content generation
     */
    public function ajax_generate_content() {
        // Verify nonce
        if ( ! check_ajax_referer( '404fix_generate_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => 'Security check failed' ), 403 );
        }

        // rawurldecode() BEFORE sanitizing: sanitize_text_field() strips raw
        // %XX octets, which would mangle percent-encoded non-ASCII paths
        // (see FourOhFourFix_Router::get_requested_url()).
        $url      = isset( $_POST['url'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_POST['url'] ) ) ) : '';
        $referrer = isset( $_POST['referrer'] ) ? esc_url_raw( wp_unslash( $_POST['referrer'] ) ) : '';

        if ( empty( $url ) ) {
            wp_send_json_error( array( 'message' => 'URL is required' ), 400 );
        }

        // Check for existing cached page first
        $cached_page = FourOhFourFix_CPT_Manager::find_by_original_url( $url );
        if ( $cached_page ) {
            // Return cached content
            $products       = get_post_meta( $cached_page->ID, '_404fix_products', true ) ?: array();
            $posts          = get_post_meta( $cached_page->ID, '_404fix_posts', true ) ?: array();
            $pages          = get_post_meta( $cached_page->ID, '_404fix_pages', true ) ?: array();
            $subtitle       = get_post_meta( $cached_page->ID, '_404fix_subtitle', true ) ?: '';
            $image_keywords = get_post_meta( $cached_page->ID, '_404fix_image_keywords', true ) ?: '';
            $cover_image_url = FourOhFourFix_Page_Renderer::get_cover_image_url( $image_keywords );

            wp_send_json_success( array(
                'cached'          => true,
                'page_id'         => $cached_page->ID,
                'title'           => $cached_page->post_title,
                'subtitle'        => $subtitle,
                'content'         => wp_kses_post( $cached_page->post_content ),
                'image_keywords'  => $image_keywords,
                'cover_image_url' => $cover_image_url,
                'products'        => self::get_products_html( $products ),
                'posts'           => self::get_posts_html( $posts ),
                'pages'           => self::get_pages_html( $pages ),
            ) );
        }

        // Rate limit BEFORE any AI generation (public, unauthenticated endpoint)
        $ip         = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
        $rate_check = FourOhFourFix_Rate_Limiter::check( $ip );
        if ( is_wp_error( $rate_check ) ) {
            wp_send_json_error( array(
                'message'  => $rate_check->get_error_message(),
                'code'     => $rate_check->get_error_code(),
                'no_retry' => true,
            ), 429 );
        }

        // Generate new content
        $result = FourOhFourFix_AI_Generator::generate( $url, $referrer );

        if ( is_wp_error( $result ) ) {
            // Guard-rejected URLs (abusive/uninterpretable/off-topic): surface the
            // configured fallback action so the async front-end can honor it
            // instead of retrying a request that will always be rejected.
            if ( FourOhFourFix_AI_Generator::is_fallback_error( $result ) ) {
                // The engine returns 'standard_404' (abusive URLs) or
                // 'use_configured_fallback' (uninterpretable/off-topic URLs).
                // Resolve the latter to the admin-configured fallback action,
                // mirroring FourOhFourFix_Router::apply_fallback_action().
                $fallback_action = FourOhFourFix_AI_Generator::get_fallback_action( $result );

                if ( 'use_configured_fallback' === $fallback_action ) {
                    $fallback_action = get_option( '404fix_fallback_action', 'error_page' );
                }

                $redirect_url = '';

                if ( 'redirect_home' === $fallback_action ) {
                    $redirect_url = home_url( '/' );
                } elseif ( 'redirect_custom' === $fallback_action ) {
                    $redirect_url = esc_url_raw( get_option( '404fix_fallback_redirect_url', '' ) );

                    if ( '' === $redirect_url ) {
                        // No custom URL configured — mirror the router's
                        // fall-through to a standard 404.
                        $fallback_action = 'standard_404';
                    }
                }

                wp_send_json_error( array(
                    'message'         => $result->get_error_message(),
                    'code'            => $result->get_error_code(),
                    'fallback'        => true,
                    'fallback_action' => $fallback_action,
                    'redirect_url'    => $redirect_url,
                    'no_retry'        => true,
                ), 422 );
            }

            wp_send_json_error( array( 'message' => $result->get_error_message() ), 500 );
        }

        // Parse fuzzy match if provided
        $fuzzy_match = null;
        if ( isset( $_POST['fuzzy_match'] ) && ! empty( $_POST['fuzzy_match'] ) ) {
            $fuzzy_data = json_decode( wp_unslash( $_POST['fuzzy_match'] ), true );
            if ( is_array( $fuzzy_data ) ) {
                $fuzzy_match = array(
                    'url'   => isset( $fuzzy_data['url'] ) ? sanitize_text_field( $fuzzy_data['url'] ) : '',
                    'score' => isset( $fuzzy_data['score'] ) ? intval( $fuzzy_data['score'] ) : 0,
                );
            }
        }

        // Get selected content and priorities
        $selected_products   = get_option( '404fix_selected_products', array() );
        $selected_posts      = get_option( '404fix_selected_posts', array() );
        $selected_pages      = get_option( '404fix_selected_pages', array() );
        $product_priorities  = get_option( '404fix_product_priorities', array() );
        $post_priorities     = get_option( '404fix_post_priorities', array() );
        $page_priorities     = get_option( '404fix_page_priorities', array() );

        // Get must_show items (always include these)
        $must_show_products = array_values( array_filter( $selected_products, function( $id ) use ( $product_priorities ) {
            return isset( $product_priorities[ $id ] ) && $product_priorities[ $id ] === 'must_show';
        } ) );
        $must_show_posts = array_values( array_filter( $selected_posts, function( $id ) use ( $post_priorities ) {
            return isset( $post_priorities[ $id ] ) && $post_priorities[ $id ] === 'must_show';
        } ) );
        $must_show_pages = array_values( array_filter( $selected_pages, function( $id ) use ( $page_priorities ) {
            return isset( $page_priorities[ $id ] ) && $page_priorities[ $id ] === 'must_show';
        } ) );

        // Start with must_show items, add AI suggestions
        $final_products = $must_show_products;
        $final_posts = $must_show_posts;
        $final_pages = $must_show_pages;

        // Add AI-suggested items (if not already included)
        if ( ! empty( $result['products'] ) ) {
            foreach ( $result['products'] as $index ) {
                if ( isset( $selected_products[ $index ] ) ) {
                    $product_id = $selected_products[ $index ];
                    if ( ! in_array( $product_id, $final_products, true ) ) {
                        $final_products[] = $product_id;
                    }
                }
            }
        }

        if ( ! empty( $result['posts'] ) ) {
            foreach ( $result['posts'] as $index ) {
                if ( isset( $selected_posts[ $index ] ) ) {
                    $post_id = $selected_posts[ $index ];
                    if ( ! in_array( $post_id, $final_posts, true ) ) {
                        $final_posts[] = $post_id;
                    }
                }
            }
        }

        // Save the generated page
        $page_data = array(
            'title'            => $result['title'],
            'subtitle'         => $result['subtitle'] ?? '',
            'content'          => $result['content'],
            'meta_description' => $result['meta_description'],
            'image_keywords'   => $result['image_keywords'] ?? '',
            'original_url'     => $url,
            'fuzzy_score'      => $fuzzy_match ? $fuzzy_match['score'] : 0,
            'fuzzy_match_url'  => $fuzzy_match ? $fuzzy_match['url'] : '',
            'ai_model'         => $result['ai_model'],
            'generation_time'  => $result['generation_time'],
            'language'         => get_option( '404fix_site_language', 'en' ),
            'referrer'         => $referrer,
            'products'         => $final_products,
            'posts'            => $final_posts,
            'pages'            => $final_pages,
        );

        $page_id = FourOhFourFix_CPT_Manager::create_page( $page_data );

        if ( is_wp_error( $page_id ) ) {
            wp_send_json_error( array( 'message' => $page_id->get_error_message() ), 500 );
        }

        // Log AI page generation
        if ( class_exists( 'FourOhFourFix_Logger' ) ) {
            FourOhFourFix_Logger::log( $url, 'ai_page', array(
                'page_id' => $page_id,
                'detail'  => 'AI content generated via AJAX',
            ) );
        }

        // Return generated content
        $image_keywords = $result['image_keywords'] ?? '';
        $cover_image_url = FourOhFourFix_Page_Renderer::get_cover_image_url( $image_keywords );

        wp_send_json_success( array(
            'cached'          => false,
            'page_id'         => $page_id,
            'title'           => $result['title'],
            'subtitle'        => $result['subtitle'] ?? '',
            'content'         => wp_kses_post( $result['content'] ),
            'image_keywords'  => $image_keywords,
            'cover_image_url' => $cover_image_url,
            'products'        => self::get_products_html( $page_data['products'] ),
            'posts'           => self::get_posts_html( $page_data['posts'] ),
            'pages'           => self::get_pages_html( $page_data['pages'] ),
            'generation_time' => $result['generation_time'],
        ) );
    }

    /**
     * Get products HTML for AJAX response
     *
     * @param array $product_ids Product IDs.
     * @return string HTML content.
     */
    private static function get_products_html( $product_ids ) {
        if ( empty( $product_ids ) || ! function_exists( 'wc_get_product' ) ) {
            return '';
        }

        ob_start();
        ?>
        <section class="fourohfourfix-products fourohfourfix-sidebar-section" aria-labelledby="fourohfourfix-products-heading">
            <h2 id="fourohfourfix-products-heading" class="fourohfourfix-section-title">
                <?php echo esc_html__( 'Recommended Products', '404fix' ); ?>
            </h2>
            <div class="fourohfourfix-products-grid">
                <?php
                foreach ( $product_ids as $id ) :
                    $product = wc_get_product( $id );
                    if ( ! $product ) continue;
                ?>
                <div class="fourohfourfix-product-card">
                    <a href="<?php echo esc_url( $product->get_permalink() ); ?>" class="fourohfourfix-product-image-wrap">
                        <?php
                        $image_id = $product->get_image_id();
                        if ( $image_id ) {
                            echo wp_get_attachment_image( $image_id, 'thumbnail', false, array(
                                'class' => 'fourohfourfix-product-image',
                                'alt'   => $product->get_name(),
                            ) );
                        } else {
                            echo '<div class="fourohfourfix-product-placeholder"></div>';
                        }
                        ?>
                    </a>
                    <div class="fourohfourfix-product-info">
                        <a href="<?php echo esc_url( $product->get_permalink() ); ?>" class="fourohfourfix-product-title-link">
                            <h3 class="fourohfourfix-product-title"><?php echo esc_html( $product->get_name() ); ?></h3>
                        </a>
                        <span class="fourohfourfix-product-price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
                        <?php if ( $product->is_purchasable() && $product->is_in_stock() ) : ?>
                            <a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>"
                               class="fourohfourfix-add-to-cart"
                               data-product_id="<?php echo esc_attr( $product->get_id() ); ?>"
                               aria-label="<?php echo esc_attr( sprintf( __( 'Add "%s" to cart', '404fix' ), $product->get_name() ) ); ?>">
                                <?php echo esc_html__( 'Add to Cart', '404fix' ); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    /**
     * Get posts HTML for AJAX response
     *
     * @param array $post_ids Post IDs.
     * @return string HTML content.
     */
    private static function get_posts_html( $post_ids ) {
        if ( empty( $post_ids ) ) {
            return '';
        }

        $posts = get_posts( array(
            'post__in'       => $post_ids,
            'post_type'      => 'post',
            'posts_per_page' => count( $post_ids ),
            'orderby'        => 'post__in',
        ) );

        if ( empty( $posts ) ) {
            return '';
        }

        ob_start();
        ?>
        <section class="fourohfourfix-posts" aria-labelledby="fourohfourfix-posts-heading">
            <h2 id="fourohfourfix-posts-heading" class="fourohfourfix-section-title">
                <?php echo esc_html__( 'Related Articles', '404fix' ); ?>
            </h2>
            <ul class="fourohfourfix-posts-list">
                <?php foreach ( $posts as $post_item ) : ?>
                <li class="fourohfourfix-post-item">
                    <a href="<?php echo esc_url( get_permalink( $post_item ) ); ?>">
                        <span class="fourohfourfix-post-title"><?php echo esc_html( $post_item->post_title ); ?></span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php
        return ob_get_clean();
    }

    /**
     * Get pages HTML for AJAX response
     *
     * @param array $page_ids Page IDs.
     * @return string HTML content.
     */
    private static function get_pages_html( $page_ids ) {
        if ( empty( $page_ids ) ) {
            return '';
        }

        $pages = get_posts( array(
            'post__in'       => $page_ids,
            'post_type'      => 'page',
            'posts_per_page' => count( $page_ids ),
            'orderby'        => 'post__in',
        ) );

        if ( empty( $pages ) ) {
            return '';
        }

        ob_start();
        ?>
        <section class="fourohfourfix-pages" aria-labelledby="fourohfourfix-pages-heading">
            <h2 id="fourohfourfix-pages-heading" class="fourohfourfix-section-title">
                <?php echo esc_html__( 'Useful Links', '404fix' ); ?>
            </h2>
            <ul class="fourohfourfix-pages-list">
                <?php foreach ( $pages as $page_item ) : ?>
                <li class="fourohfourfix-page-item">
                    <a href="<?php echo esc_url( get_permalink( $page_item ) ); ?>">
                        <?php echo esc_html( $page_item->post_title ); ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php
        return ob_get_clean();
    }

    /**
     * Enqueue admin assets
     *
     * @param string $hook Current admin page hook.
     */
    public function enqueue_admin_assets( $hook ) {
        // Only load on 404Fix admin pages
        if ( strpos( $hook, '404fix' ) === false &&
             get_post_type() !== '404fix_page' ) {
            return;
        }

        // Enqueue WordPress media library for image selection
        wp_enqueue_media();

        // Admin styles
        wp_enqueue_style(
            '404fix-admin',
            FOUROHFOURFIX_PLUGIN_URL . 'admin/css/404fix-admin.css',
            array(),
            FOUROHFOURFIX_VERSION
        );

    }

    /**
     * Enqueue public assets
     */
    public function enqueue_public_assets() {
        // Only load on 404 pages or 404fix_page posts
        if ( ! is_404() && get_post_type() !== '404fix_page' ) {
            return;
        }

        // Public styles
        wp_enqueue_style(
            '404fix-public',
            FOUROHFOURFIX_PLUGIN_URL . 'public/css/404fix-public.css',
            array(),
            FOUROHFOURFIX_VERSION
        );

        // Public scripts - depends on jQuery
        wp_enqueue_script(
            '404fix-public',
            FOUROHFOURFIX_PLUGIN_URL . 'public/js/404fix-public.js',
            array( 'jquery' ),
            FOUROHFOURFIX_VERSION,
            true
        );

        // Localize script with public data
        wp_localize_script( '404fix-public', 'fourohfourfix_public', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( '404fix_public_nonce' ),
        ) );
    }

    /**
     * Run plugin activation tasks
     */
    public static function activate() {
        FourOhFourFix_Activator::activate();
    }

    /**
     * Run plugin deactivation tasks
     */
    public static function deactivate() {
        FourOhFourFix_Activator::deactivate();
    }
}

// Activation and deactivation hooks
register_activation_hook( __FILE__, array( 'FourOhFourFix', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'FourOhFourFix', 'deactivate' ) );

// Add settings link on plugins page (must be registered early, outside class)
add_filter( 'plugin_action_links_' . FOUROHFOURFIX_PLUGIN_BASENAME, 'fourohfourfix_add_settings_link' );

/**
 * Add settings link to plugin action links
 *
 * @param array $links Existing links.
 * @return array Modified links.
 */
function fourohfourfix_add_settings_link( $links ) {
    $settings_link = sprintf(
        '<a href="%s">%s</a>',
        admin_url( 'admin.php?page=404fix-settings' ),
        __( 'Settings', '404fix' )
    );
    array_unshift( $links, $settings_link );
    return $links;
}

// Initialize plugin
function fourohfourfix() {
    return FourOhFourFix::get_instance();
}

// Start the plugin
fourohfourfix();
