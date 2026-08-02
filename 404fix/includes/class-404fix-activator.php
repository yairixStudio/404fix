<?php
/**
 * Plugin activation/deactivation handler
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class FourOhFourFix_Activator
 */
class FourOhFourFix_Activator {

    /**
     * Run on plugin activation
     */
    public static function activate() {
        // Create redirects table
        self::create_redirects_table();

        // Create logs table
        if ( class_exists( 'FourOhFourFix_Logger' ) ) {
            FourOhFourFix_Logger::create_table();
        }

        // Set default options
        self::set_default_options();

        // Register custom post type (so rewrite rules can be flushed)
        FourOhFourFix_CPT_Manager::register_post_type();

        // Flush rewrite rules
        flush_rewrite_rules();

        // Set activation timestamp
        if ( ! get_option( '404fix_installed_at' ) ) {
            update_option( '404fix_installed_at', current_time( 'mysql' ) );
        }

        // Update version
        update_option( '404fix_version', FOUROHFOURFIX_VERSION );
    }

    /**
     * Run on plugin deactivation
     */
    public static function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Create the redirects table
     */
    private static function create_redirects_table() {
        global $wpdb;

        $table_name      = $wpdb->prefix . '404fix_redirects';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $table_name (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            from_url VARCHAR(2048) NOT NULL,
            to_url VARCHAR(2048) NOT NULL,
            redirect_type SMALLINT DEFAULT 301,
            hits INT UNSIGNED DEFAULT 0,
            is_active TINYINT(1) DEFAULT 1,
            is_auto TINYINT(1) DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_from_url (from_url(191)),
            KEY idx_is_active (is_active)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    /**
     * Set default plugin options
     *
     * Note: This only sets defaults for options that don't exist yet.
     * Existing user settings are NEVER overwritten during upgrades.
     */
    private static function set_default_options() {
        $defaults = array(
            // General settings
            '404fix_site_language'         => get_locale() === 'he_IL' ? 'he' : 'en',
            '404fix_site_context'          => '',
            '404fix_api_key'               => '',
            '404fix_onboarding_complete'   => false,

            // AI provider (BYOK)
            '404fix_ai_provider'           => 'openai',
            '404fix_ai_model'              => '',
            '404fix_ai_base_url'           => '',
            '404fix_usage_stats'           => array(),

            // Response Flow - all enabled by default
            '404fix_redirect_enabled'      => 1,
            '404fix_redirect_threshold'    => 90,
            '404fix_ai_content_enabled'    => 1,
            '404fix_suggestions_enabled'   => 1,
            '404fix_suggestions_threshold' => 70,
            '404fix_fallback_action'       => 'error_page',

            // Content settings
            '404fix_content_length'        => 'short',
            '404fix_ai_tone'               => 'professional',
            '404fix_integrate_content'     => 0,
            '404fix_ai_custom_instructions'=> '',

            // Display settings
            '404fix_async_loading'         => 1,
            '404fix_hero_bg_type'          => 'gradient',
            '404fix_hero_bg_image_id'      => 0,
            '404fix_hero_bg_url'           => '',

            // Cover images (local: generated | library | none)
            '404fix_cover_image_mode'      => 'generated',
            '404fix_cover_image_id'        => 0,

            // CTA Button - disabled by default
            '404fix_cta_enabled'           => 0,
            '404fix_cta_text'              => '',
            '404fix_cta_url'               => '',

            // Loading & Disclaimer texts (empty = use translated defaults)
            '404fix_loading_text'          => '',
            '404fix_ai_disclaimer'         => '',

            // SEO - manual approval by default
            '404fix_auto_approve_seo'      => 'no',

            // Abuse protection
            '404fix_check_url_relevance'   => 1,
            '404fix_rate_limit_minute'     => 10,
            '404fix_rate_limit_hour'       => 100,
            '404fix_rate_limit_day'        => 500,
            '404fix_block_duration'        => 30,
            '404fix_global_daily_limit'    => 1000,

            // Selected content items
            '404fix_selected_products'     => array(),
            '404fix_selected_posts'        => array(),
            '404fix_selected_pages'        => array(),
        );

        foreach ( $defaults as $key => $value ) {
            // Only set if option doesn't exist - preserves user settings on upgrade
            if ( get_option( $key ) === false ) {
                update_option( $key, $value );
            }
        }
    }
}
