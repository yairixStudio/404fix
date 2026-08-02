<?php
/**
 * Settings Page with Tabs
 *
 * Fully self-contained BYOK settings: AI Provider (OpenAI / Anthropic Claude /
 * Google Gemini / Custom OpenAI-compatible), content, behavior & SEO.
 * No licensing, no tiers, no backend calls.
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class FourOhFourFix_Settings_Page
 */
class FourOhFourFix_Settings_Page {

    /**
     * Initialize
     */
    public static function init() {
        add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );

        // AI AJAX actions (404fix_test_api_key, 404fix_improve_text,
        // 404fix_site_scan, 404fix_generate_brand_instructions) are registered
        // and served by the local engine (FourOhFourFix_AI_Generator) per
        // CONTRACT.md. The buttons on this page post to them; this class does
        // not register those handlers to avoid double registration.

        // Content search AJAX
        add_action( 'wp_ajax_404fix_search_content', array( __CLASS__, 'ajax_search_content' ) );
        add_action( 'wp_ajax_404fix_get_selected_items', array( __CLASS__, 'ajax_get_selected_items' ) );
        add_action( 'wp_ajax_404fix_save_selected_items', array( __CLASS__, 'ajax_save_selected_items' ) );
        add_action( 'wp_ajax_404fix_get_suggestions', array( __CLASS__, 'ajax_get_suggestions' ) );
        add_action( 'wp_ajax_404fix_auto_save_setting', array( __CLASS__, 'ajax_auto_save_setting' ) );
    }

    /**
     * Supported AI providers with UI metadata.
     *
     * @return array
     */
    private static function get_providers() {
        return array(
            'openai'    => array(
                'label'             => __( 'OpenAI', '404fix' ),
                'default_model'     => 'gpt-4o-mini',
                'models'            => array( 'gpt-4o-mini', 'gpt-4o', 'gpt-4.1-mini', 'gpt-4.1' ),
                'key_placeholder'   => 'sk-...',
                'key_hint'          => __( 'Create an API key in your OpenAI dashboard (platform.openai.com).', '404fix' ),
                /* translators: %s: model name */
                'model_placeholder' => sprintf( __( 'Default: %s', '404fix' ), 'gpt-4o-mini' ),
            ),
            'anthropic' => array(
                'label'             => __( 'Anthropic Claude', '404fix' ),
                'default_model'     => 'claude-haiku-4-5-20251001',
                'models'            => array( 'claude-haiku-4-5-20251001', 'claude-haiku-4-5', 'claude-sonnet-4-6', 'claude-sonnet-5', 'claude-opus-5' ),
                'key_placeholder'   => 'sk-ant-...',
                'key_hint'          => __( 'Create an API key in the Anthropic Console (console.anthropic.com).', '404fix' ),
                /* translators: %s: model name */
                'model_placeholder' => sprintf( __( 'Default: %s', '404fix' ), 'claude-haiku-4-5-20251001' ),
            ),
            'gemini'    => array(
                'label'             => __( 'Google Gemini', '404fix' ),
                'default_model'     => 'gemini-2.5-flash',
                'models'            => array( 'gemini-2.5-flash', 'gemini-2.5-pro', 'gemini-2.5-flash-lite' ),
                'key_placeholder'   => 'AIza...',
                'key_hint'          => __( 'Create an API key in Google AI Studio (aistudio.google.com).', '404fix' ),
                /* translators: %s: model name */
                'model_placeholder' => sprintf( __( 'Default: %s', '404fix' ), 'gemini-2.5-flash' ),
            ),
            'custom'    => array(
                'label'             => __( 'Custom (OpenAI-compatible)', '404fix' ),
                'default_model'     => '',
                'models'            => array(),
                'key_placeholder'   => '',
                'key_hint'          => __( 'Any OpenAI-compatible endpoint: Ollama, LM Studio, OpenRouter, vLLM, etc.', '404fix' ),
                'model_placeholder' => __( 'e.g. llama3.1 (required for custom endpoints)', '404fix' ),
            ),
        );
    }

    /**
     * Register settings
     */
    public static function register_settings() {
        $settings = array(
            '404fix_ai_provider'          => array( __CLASS__, 'sanitize_ai_provider' ),
            '404fix_api_key'              => array( __CLASS__, 'sanitize_api_key' ),
            '404fix_ai_model'             => 'sanitize_text_field',
            '404fix_ai_base_url'          => array( 'FourOhFourFix_AI_Provider', 'sanitize_base_url' ),
            '404fix_site_language'        => 'sanitize_text_field',
            '404fix_site_context'         => 'sanitize_textarea_field',
            '404fix_content_length'       => 'sanitize_text_field',
            '404fix_ai_tone'              => 'sanitize_text_field',
            '404fix_integrate_content'    => 'absint',
            '404fix_ai_custom_instructions' => 'sanitize_textarea_field',
            '404fix_async_loading'        => 'absint',
            '404fix_hero_bg_type'         => 'sanitize_text_field',
            '404fix_hero_bg_image_id'     => 'absint',
            '404fix_hero_bg_url'          => 'esc_url_raw',
            '404fix_cover_image_mode'     => array( __CLASS__, 'sanitize_cover_image_mode' ),
            '404fix_cover_image_id'       => 'absint',
            '404fix_cta_enabled'          => 'absint',
            '404fix_cta_text'             => 'sanitize_text_field',
            '404fix_cta_url'              => 'esc_url_raw',
            '404fix_loading_text'         => 'sanitize_textarea_field',
            '404fix_loading_indicator_text' => 'sanitize_text_field',
            '404fix_ai_disclaimer'        => 'sanitize_text_field',
            '404fix_auto_approve_seo'     => 'sanitize_text_field',
            '404fix_fallback_action'      => 'sanitize_text_field',
            '404fix_fallback_redirect_url' => 'esc_url_raw',
            // Abuse protection settings
            '404fix_check_url_relevance'  => 'absint',
            '404fix_rate_limit_minute'    => 'absint',
            '404fix_rate_limit_hour'      => 'absint',
            '404fix_rate_limit_day'       => 'absint',
            '404fix_block_duration'       => 'absint',
            '404fix_global_daily_limit'   => 'absint',
            // Response flow settings
            '404fix_redirect_enabled'     => 'absint',
            '404fix_redirect_threshold'   => 'absint',
            '404fix_ai_content_enabled'   => 'absint',
            '404fix_suggestions_enabled'  => 'absint',
            '404fix_suggestions_threshold' => 'absint',
        );

        foreach ( $settings as $option => $sanitize_callback ) {
            register_setting( '404fix-settings', $option, array(
                'sanitize_callback' => $sanitize_callback,
            ) );
        }
    }

    /**
     * Sanitize response types order
     */
    public static function sanitize_response_types_order( $value ) {
        if ( ! is_array( $value ) ) {
            $value = explode( ',', $value );
        }
        $allowed = array( 'redirect', 'ai_content', 'suggestions' );
        $value = array_filter( $value, function( $item ) use ( $allowed ) {
            return in_array( $item, $allowed, true );
        } );
        // Ensure all types are present
        foreach ( $allowed as $type ) {
            if ( ! in_array( $type, $value, true ) ) {
                $value[] = $type;
            }
        }
        return array_values( array_unique( $value ) );
    }

    /**
     * Sanitize AI provider slug.
     */
    public static function sanitize_ai_provider( $value ) {
        $value = sanitize_text_field( (string) $value );
        return array_key_exists( $value, self::get_providers() ) ? $value : 'openai';
    }

    /**
     * Sanitize cover image mode.
     */
    public static function sanitize_cover_image_mode( $value ) {
        $value = sanitize_text_field( (string) $value );
        return in_array( $value, array( 'generated', 'library', 'none' ), true ) ? $value : 'generated';
    }

    /**
     * Sanitize API key.
     *
     * Empty input or the unchanged display mask keeps the stored (encrypted)
     * key; anything else is encrypted and stored. The mask always contains a
     * "…" character, which never appears in real API keys.
     */
    public static function sanitize_api_key( $value ) {
        $value  = trim( sanitize_text_field( (string) $value ) );
        $stored = get_option( '404fix_api_key', '' );

        if ( '' === $value ) {
            return $stored; // Keep existing key.
        }

        if ( false !== strpos( $value, "\xE2\x80\xA6" ) || $value === self::get_api_key_mask() ) {
            return $stored; // Unchanged mask — do not overwrite.
        }

        // Already-encrypted values must pass through unchanged: update_option()
        // re-applies this callback via the sanitize_option filter registered in
        // register_settings(), and the onboarding wizard passes a pre-encrypted
        // value — encrypting again would double-encrypt the key.
        if ( (string) $stored === $value ) {
            return $stored;
        }

        if ( class_exists( 'FourOhFourFix_Crypto' )
            && ( 0 === strpos( $value, FourOhFourFix_Crypto::PREFIX_V2 ) || 0 === strpos( $value, FourOhFourFix_Crypto::PREFIX_V2G ) )
            && '' !== FourOhFourFix_Crypto::decrypt( $value ) ) {
            return $value;
        }

        return FourOhFourFix_AI_Generator::encrypt_api_key( $value );
    }

    /**
     * Whether an API key is configured.
     */
    private static function has_api_key() {
        return '' !== (string) get_option( '404fix_api_key', '' );
    }

    /**
     * Build the masked redisplay of the stored API key: "sk-…last4".
     *
     * Never exposes more than the last 4 characters. Returns '' when no key
     * is stored or it cannot be decrypted.
     */
    private static function get_api_key_mask() {
        $stored = get_option( '404fix_api_key', '' );
        if ( '' === (string) $stored ) {
            return '';
        }

        $plain = '';
        if ( class_exists( 'FourOhFourFix_Crypto' ) ) {
            // FourOhFourFix_Crypto::decrypt handles v2/v2g and legacy v1 formats.
            $plain = (string) FourOhFourFix_Crypto::decrypt( $stored );
        }

        if ( '' === $plain || strlen( $plain ) < 8 ) {
            return '';
        }

        return 'sk-' . "\xE2\x80\xA6" . substr( $plain, -4 );
    }

    /**
     * Normalize local usage stats from the engine into per-day rows + totals.
     *
     * @return array { days: array<date, row>, today: row, last7: row, last30: row }
     */
    private static function get_usage_summary() {
        $days = array();

        if ( class_exists( 'FourOhFourFix_AI_Generator' ) && is_callable( array( 'FourOhFourFix_AI_Generator', 'get_usage_stats' ) ) ) {
            $stats = FourOhFourFix_AI_Generator::get_usage_stats();
            if ( is_array( $stats ) ) {
                $candidates = array( $stats );
                foreach ( array( 'days', 'daily' ) as $key ) {
                    if ( isset( $stats[ $key ] ) && is_array( $stats[ $key ] ) ) {
                        $candidates[] = $stats[ $key ];
                    }
                }
                foreach ( $candidates as $candidate ) {
                    foreach ( $candidate as $date => $row ) {
                        if ( is_string( $date ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) && is_array( $row ) ) {
                            $days[ $date ] = array(
                                'requests'      => isset( $row['requests'] ) ? (int) $row['requests'] : 0,
                                'input_tokens'  => isset( $row['input_tokens'] ) ? (int) $row['input_tokens'] : 0,
                                'output_tokens' => isset( $row['output_tokens'] ) ? (int) $row['output_tokens'] : 0,
                            );
                        }
                    }
                }
            }
        }

        krsort( $days ); // Newest first.

        $empty  = array( 'requests' => 0, 'input_tokens' => 0, 'output_tokens' => 0 );
        $today  = $empty;
        $last7  = $empty;
        $last30 = $empty;

        $now      = current_time( 'timestamp' );
        $date_now = date( 'Y-m-d', $now );
        $cut7     = date( 'Y-m-d', $now - 6 * DAY_IN_SECONDS );
        $cut30    = date( 'Y-m-d', $now - 29 * DAY_IN_SECONDS );

        foreach ( $days as $date => $row ) {
            if ( $date === $date_now ) {
                foreach ( $row as $k => $v ) { $today[ $k ] += $v; }
            }
            if ( $date >= $cut7 ) {
                foreach ( $row as $k => $v ) { $last7[ $k ] += $v; }
            }
            if ( $date >= $cut30 ) {
                foreach ( $row as $k => $v ) { $last30[ $k ] += $v; }
            }
        }

        return array(
            'days'   => $days,
            'today'  => $today,
            'last7'  => $last7,
            'last30' => $last30,
        );
    }

    /**
     * Render settings page
     */
    public static function render() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Handle settings save
        if ( isset( $_POST['submit'] ) && isset( $_POST['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), '404fix-settings-options' ) ) {
            $save_warnings = self::save_settings();
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', '404fix' ) . '</p></div>';
            foreach ( $save_warnings as $save_warning ) {
                echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( $save_warning ) . '</p></div>';
            }
        }

        $current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general';
        ?>
        <div class="wrap fourohfourfix-settings">
            <h1><?php esc_html_e( '404Fix Settings', '404fix' ); ?></h1>

            <nav class="nav-tab-wrapper fourohfourfix-tabs">
                <a href="?page=404fix-settings&tab=general"
                   class="nav-tab <?php echo $current_tab === 'general' ? 'nav-tab-active' : ''; ?>">
                    <span class="dashicons dashicons-superhero"></span>
                    <?php esc_html_e( 'AI Provider', '404fix' ); ?>
                </a>
                <a href="?page=404fix-settings&tab=content"
                   class="nav-tab <?php echo $current_tab === 'content' ? 'nav-tab-active' : ''; ?>">
                    <span class="dashicons dashicons-edit-page"></span>
                    <?php esc_html_e( 'AI & Content', '404fix' ); ?>
                </a>
                <a href="?page=404fix-settings&tab=behavior"
                   class="nav-tab <?php echo $current_tab === 'behavior' ? 'nav-tab-active' : ''; ?>">
                    <span class="dashicons dashicons-admin-generic"></span>
                    <?php esc_html_e( 'Behavior & SEO', '404fix' ); ?>
                </a>
            </nav>

            <form method="post" action="">
                <?php wp_nonce_field( '404fix-settings-options' ); ?>
                <?php // The submitted tab scopes unchecked-checkbox handling in save_settings(). ?>
                <input type="hidden" name="404fix_settings_tab" value="<?php echo esc_attr( $current_tab ); ?>">

                <div class="fourohfourfix-tab-content">
                    <?php
                    switch ( $current_tab ) {
                        case 'content':
                            self::render_content_tab();
                            break;
                        case 'behavior':
                            self::render_behavior_tab();
                            break;
                        default:
                            self::render_ai_provider_tab();
                            break;
                    }
                    ?>
                </div>

                <?php submit_button(); ?>
            </form>
        </div>

        <?php self::render_styles(); ?>
        <?php self::render_scripts(); ?>
        <?php
    }

    /**
     * Render AI Provider Tab (default tab)
     */
    private static function render_ai_provider_tab() {
        $providers        = self::get_providers();
        $current_provider = self::sanitize_ai_provider( get_option( '404fix_ai_provider', 'openai' ) );
        $current_meta     = $providers[ $current_provider ];
        $api_key_mask     = self::get_api_key_mask();
        ?>
        <!-- AI Provider Section -->
        <div class="fourohfourfix-card">
            <h2><span class="dashicons dashicons-superhero"></span> <?php esc_html_e( 'AI Provider', '404fix' ); ?></h2>
            <p class="fourohfourfix-section-intro">
                <?php esc_html_e( 'Bring your own key: choose an AI provider and enter your API key. All AI requests go directly from your server to the provider — no third-party middleman, no telemetry.', '404fix' ); ?>
            </p>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="ai_provider"><?php esc_html_e( 'Provider', '404fix' ); ?></label>
                    </th>
                    <td>
                        <select id="ai_provider" name="404fix_ai_provider" class="regular-text">
                            <?php foreach ( $providers as $slug => $meta ) : ?>
                                <option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $current_provider, $slug ); ?>>
                                    <?php echo esc_html( $meta['label'] ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description" id="api-key-provider-hint"><?php echo esc_html( $current_meta['key_hint'] ); ?></p>
                    </td>
                </tr>
                <tr id="api-key-row">
                    <th scope="row">
                        <label for="api_key"><?php esc_html_e( 'API Key', '404fix' ); ?></label>
                    </th>
                    <td>
                        <div class="fourohfourfix-input-group">
                            <input type="text" id="api_key" name="404fix_api_key"
                                   value="<?php echo esc_attr( $api_key_mask ); ?>"
                                   class="regular-text" autocomplete="off" spellcheck="false"
                                   placeholder="<?php echo esc_attr( $current_meta['key_placeholder'] ); ?>">
                            <button type="button" id="test-api-key" class="button">
                                <?php esc_html_e( 'Test connection', '404fix' ); ?>
                            </button>
                        </div>
                        <div id="api-key-test-status" class="fourohfourfix-key-status" style="display:none;">
                            <span class="dashicons"></span>
                            <span class="status-text"></span>
                        </div>
                        <p class="description">
                            <?php
                            if ( $api_key_mask ) {
                                esc_html_e( 'Your key is stored encrypted. Leave the field unchanged (or empty) to keep the saved key; paste a new key to replace it.', '404fix' );
                            } else {
                                esc_html_e( 'Your key is stored encrypted on this site and is only used to call the provider you selected.', '404fix' );
                            }
                            ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="ai_model"><?php esc_html_e( 'Model', '404fix' ); ?></label>
                    </th>
                    <td>
                        <input type="text" id="ai_model" name="404fix_ai_model"
                               value="<?php echo esc_attr( get_option( '404fix_ai_model', '' ) ); ?>"
                               class="regular-text" autocomplete="off" spellcheck="false"
                               list="404fix-models-<?php echo esc_attr( $current_provider ); ?>"
                               placeholder="<?php echo esc_attr( $current_meta['model_placeholder'] ); ?>">
                        <?php foreach ( $providers as $slug => $meta ) : ?>
                            <datalist id="404fix-models-<?php echo esc_attr( $slug ); ?>">
                                <?php foreach ( $meta['models'] as $model_id ) : ?>
                                    <option value="<?php echo esc_attr( $model_id ); ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        <?php endforeach; ?>
                        <p class="description">
                            <?php esc_html_e( 'Leave empty to use the provider default. Type any model ID your provider supports.', '404fix' ); ?>
                        </p>
                    </td>
                </tr>
                <tr id="base-url-row" style="<?php echo 'custom' === $current_provider ? '' : 'display: none;'; ?>">
                    <th scope="row">
                        <label for="ai_base_url"><?php esc_html_e( 'Base URL', '404fix' ); ?></label>
                    </th>
                    <td>
                        <input type="url" id="ai_base_url" name="404fix_ai_base_url"
                               value="<?php echo esc_url( get_option( '404fix_ai_base_url', '' ) ); ?>"
                               class="regular-text" placeholder="http://localhost:11434/v1">
                        <p class="description">
                            <?php esc_html_e( 'The OpenAI-compatible endpoint base URL, e.g. http://localhost:11434/v1 for Ollama or https://openrouter.ai/api/v1 for OpenRouter.', '404fix' ); ?>
                        </p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Local Usage Stats -->
        <?php self::render_usage_stats_panel(); ?>
        <?php
    }

    /**
     * Render the local AI usage stats panel.
     */
    private static function render_usage_stats_panel() {
        $usage = self::get_usage_summary();
        ?>
        <div class="fourohfourfix-card">
            <h2><span class="dashicons dashicons-chart-bar"></span> <?php esc_html_e( 'AI Usage', '404fix' ); ?></h2>
            <?php if ( empty( $usage['days'] ) ) : ?>
                <p class="description"><?php esc_html_e( 'No AI usage recorded yet. Stats will appear here after the first generation.', '404fix' ); ?></p>
            <?php else : ?>
                <div class="fourohfourfix-usage-grid">
                    <div class="usage-tile">
                        <span class="usage-number"><?php echo esc_html( number_format_i18n( $usage['today']['requests'] ) ); ?></span>
                        <span class="usage-label"><?php esc_html_e( 'Requests today', '404fix' ); ?></span>
                    </div>
                    <div class="usage-tile">
                        <span class="usage-number"><?php echo esc_html( number_format_i18n( $usage['last30']['requests'] ) ); ?></span>
                        <span class="usage-label"><?php esc_html_e( 'Requests (30 days)', '404fix' ); ?></span>
                    </div>
                    <div class="usage-tile">
                        <span class="usage-number"><?php echo esc_html( number_format_i18n( $usage['last30']['input_tokens'] ) ); ?></span>
                        <span class="usage-label"><?php esc_html_e( 'Input tokens (30 days)', '404fix' ); ?></span>
                    </div>
                    <div class="usage-tile">
                        <span class="usage-number"><?php echo esc_html( number_format_i18n( $usage['last30']['output_tokens'] ) ); ?></span>
                        <span class="usage-label"><?php esc_html_e( 'Output tokens (30 days)', '404fix' ); ?></span>
                    </div>
                </div>
                <table class="widefat striped fourohfourfix-usage-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Date', '404fix' ); ?></th>
                            <th><?php esc_html_e( 'Requests', '404fix' ); ?></th>
                            <th><?php esc_html_e( 'Input tokens', '404fix' ); ?></th>
                            <th><?php esc_html_e( 'Output tokens', '404fix' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( array_slice( $usage['days'], 0, 14, true ) as $date => $row ) : ?>
                            <tr>
                                <td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $date ) ) ); ?></td>
                                <td><?php echo esc_html( number_format_i18n( $row['requests'] ) ); ?></td>
                                <td><?php echo esc_html( number_format_i18n( $row['input_tokens'] ) ); ?></td>
                                <td><?php echo esc_html( number_format_i18n( $row['output_tokens'] ) ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            <p class="description" style="margin-top: 12px;">
                <?php esc_html_e( 'Usage is tracked locally on this site only and is never sent anywhere.', '404fix' ); ?>
            </p>
        </div>
        <?php
    }

    /**
     * Render Content Tab
     */
    private static function render_content_tab() {
        ?>
        <!-- Site & Brand Context -->
        <div class="fourohfourfix-card fourohfourfix-brand-context-card">
            <h2><span class="dashicons dashicons-store"></span> <?php esc_html_e( 'Site & Brand Context', '404fix' ); ?></h2>
            <p class="fourohfourfix-section-intro">
                <?php esc_html_e( 'Help us get to know your site and brand better. The more details you provide, the more personalized and relevant the AI-generated content will be for your visitors.', '404fix' ); ?>
            </p>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="site_language"><?php esc_html_e( 'Language', '404fix' ); ?></label>
                    </th>
                    <td>
                        <select id="site_language" name="404fix_site_language">
                            <?php
                            $languages = array(
                                'en' => 'English',
                                'he' => 'עברית (Hebrew)',
                                'ar' => 'العربية (Arabic)',
                                'ru' => 'Русский (Russian)',
                                'es' => 'Español (Spanish)',
                                'fr' => 'Français (French)',
                                'de' => 'Deutsch (German)',
                            );
                            $current_lang = get_option( '404fix_site_language', 'en' );
                            foreach ( $languages as $code => $name ) :
                            ?>
                                <option value="<?php echo esc_attr( $code ); ?>" <?php selected( $current_lang, $code ); ?>>
                                    <?php echo esc_html( $name ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e( 'The language for generated content.', '404fix' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="site_context"><?php esc_html_e( 'About Your Site', '404fix' ); ?></label>
                    </th>
                    <td>
                        <textarea id="site_context" name="404fix_site_context" rows="5" class="large-text"
                                  placeholder="<?php esc_attr_e( 'Tell us about your business: What do you sell or offer? Who is your target audience? What makes you unique? What tone fits your brand?', '404fix' ); ?>"
                                  maxlength="2000"><?php echo esc_textarea( get_option( '404fix_site_context', '' ) ); ?></textarea>
                        <p class="description">
                            <?php esc_html_e( 'Describe your website, products/services, target audience, and brand personality. This helps the AI create content that truly represents your brand.', '404fix' ); ?>
                        </p>
                        <div class="fourohfourfix-button-group" style="margin-top: 10px;">
                            <button type="button" id="run-site-scan" class="button">
                                <span class="dashicons dashicons-search"></span>
                                <?php esc_html_e( 'AI Site Scan', '404fix' ); ?>
                            </button>
                            <button type="button" id="improve-text" class="button button-primary">
                                <span class="dashicons dashicons-superhero"></span>
                                <?php esc_html_e( 'Improve with AI', '404fix' ); ?>
                            </button>
                        </div>
                        <p class="description" style="margin-top: 8px;">
                            <em><?php esc_html_e( 'Tip: Write a few notes about your site and click "Improve with AI" to generate a comprehensive brand description, or use "AI Site Scan" to generate one from your site content.', '404fix' ); ?></em>
                        </p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- AI Content Settings -->
        <div class="fourohfourfix-card">
            <h2><span class="dashicons dashicons-admin-customizer"></span> <?php esc_html_e( 'AI Content Settings', '404fix' ); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Content Length', '404fix' ); ?></th>
                    <td>
                        <?php $content_length = get_option( '404fix_content_length', 'short' ); ?>
                        <fieldset class="fourohfourfix-radio-cards horizontal">
                            <label class="<?php echo $content_length === 'short' ? 'selected' : ''; ?>">
                                <input type="radio" name="404fix_content_length" value="short"
                                    <?php checked( $content_length, 'short' ); ?>>
                                <span class="card-content">
                                    <span class="card-title"><?php esc_html_e( 'Short', '404fix' ); ?></span>
                                    <span class="card-meta">~100-150 <?php esc_html_e( 'words', '404fix' ); ?></span>
                                </span>
                            </label>
                            <label class="<?php echo $content_length === 'medium' ? 'selected' : ''; ?>">
                                <input type="radio" name="404fix_content_length" value="medium"
                                    <?php checked( $content_length, 'medium' ); ?>>
                                <span class="card-content">
                                    <span class="card-title"><?php esc_html_e( 'Medium', '404fix' ); ?></span>
                                    <span class="card-meta">~250-350 <?php esc_html_e( 'words', '404fix' ); ?></span>
                                </span>
                            </label>
                            <label class="<?php echo $content_length === 'long' ? 'selected' : ''; ?>">
                                <input type="radio" name="404fix_content_length" value="long"
                                    <?php checked( $content_length, 'long' ); ?>>
                                <span class="card-content">
                                    <span class="card-title"><?php esc_html_e( 'Long', '404fix' ); ?></span>
                                    <span class="card-meta">~500-700 <?php esc_html_e( 'words', '404fix' ); ?></span>
                                </span>
                            </label>
                        </fieldset>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="ai_tone"><?php esc_html_e( 'Writing Tone', '404fix' ); ?></label>
                    </th>
                    <td>
                        <select id="ai_tone" name="404fix_ai_tone" class="regular-text">
                            <?php
                            $tones = array(
                                'professional' => __( 'Professional - Business-like and trustworthy', '404fix' ),
                                'friendly'     => __( 'Friendly - Warm, helpful and approachable', '404fix' ),
                                'casual'       => __( 'Casual - Relaxed, fun and conversational', '404fix' ),
                            );
                            $current_tone = get_option( '404fix_ai_tone', 'professional' );
                            foreach ( $tones as $value => $label ) :
                            ?>
                                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_tone, $value ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="ai_custom_instructions"><?php esc_html_e( 'Custom Instructions', '404fix' ); ?></label>
                    </th>
                    <td>
                        <textarea id="ai_custom_instructions" name="404fix_ai_custom_instructions" rows="3" class="large-text"
                                  placeholder="<?php esc_attr_e( 'Example: Always mention free shipping. Use Hebrew slang. Never mention competitors.', '404fix' ); ?>"
                                  maxlength="500"><?php echo esc_textarea( get_option( '404fix_ai_custom_instructions', '' ) ); ?></textarea>
                        <div class="fourohfourfix-button-group" style="margin-top: 8px;">
                            <button type="button" id="generate-brand-instructions" class="button button-small">
                                <span class="dashicons dashicons-admin-generic"></span>
                                <?php esc_html_e( 'Generate with AI', '404fix' ); ?>
                            </button>
                            <span id="generate-brand-instructions-status"></span>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Content Integration Toggle -->
        <?php $integrate_content = get_option( '404fix_integrate_content', 0 ); ?>
        <div class="fourohfourfix-card fourohfourfix-integrate-toggle-card">
            <label class="fourohfourfix-toggle fourohfourfix-toggle-large">
                <input type="checkbox" id="integrate-content-toggle" name="404fix_integrate_content" value="1"
                    <?php checked( $integrate_content, 1 ); ?> data-auto-save="1">
                <span class="toggle-slider"></span>
                <span class="toggle-label-large">
                    <span class="dashicons dashicons-portfolio"></span>
                    <?php esc_html_e( 'Integrate products & posts into content', '404fix' ); ?>
                </span>
            </label>
            <p class="description" style="margin: 10px 0 0 54px;">
                <?php esc_html_e( 'When enabled, the AI will naturally mention and link to your selected products and posts within the generated content.', '404fix' ); ?>
            </p>
        </div>

        <!-- Content Selection -->
        <div class="fourohfourfix-card" id="content-selection-section" style="<?php echo $integrate_content ? '' : 'display:none;'; ?>">
            <h2><span class="dashicons dashicons-portfolio"></span> <?php esc_html_e( 'Content Selection', '404fix' ); ?></h2>
            <p class="description" style="margin-bottom: 20px;">
                <?php esc_html_e( 'Select products, posts, and pages to recommend on 404 pages. The AI will choose the most relevant items based on the visited URL. There is no limit on how many items you can select.', '404fix' ); ?>
            </p>

            <?php if ( class_exists( 'WooCommerce' ) ) : ?>
            <!-- Products -->
            <div class="fourohfourfix-content-selector" data-type="products">
                <h3>
                    <span class="dashicons dashicons-products"></span>
                    <?php esc_html_e( 'Products', '404fix' ); ?>
                    <span class="count">(<span class="selected-count">0</span>)</span>
                </h3>
                <div class="selector-search">
                    <input type="text" class="search-input" placeholder="<?php esc_attr_e( 'Search products...', '404fix' ); ?>">
                    <span class="dashicons dashicons-search"></span>
                </div>
                <div class="selector-suggestions"></div>
                <div class="selector-results"></div>
                <div class="selector-selected">
                    <h4><?php esc_html_e( 'Selected Products', '404fix' ); ?></h4>
                    <div class="selected-items"></div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Posts -->
            <div class="fourohfourfix-content-selector" data-type="posts">
                <h3>
                    <span class="dashicons dashicons-admin-post"></span>
                    <?php esc_html_e( 'Blog Posts', '404fix' ); ?>
                    <span class="count">(<span class="selected-count">0</span>)</span>
                </h3>
                <div class="selector-search">
                    <input type="text" class="search-input" placeholder="<?php esc_attr_e( 'Search posts...', '404fix' ); ?>">
                    <span class="dashicons dashicons-search"></span>
                </div>
                <div class="selector-suggestions"></div>
                <div class="selector-results"></div>
                <div class="selector-selected">
                    <h4><?php esc_html_e( 'Selected Posts', '404fix' ); ?></h4>
                    <div class="selected-items"></div>
                </div>
            </div>

            <!-- Pages -->
            <div class="fourohfourfix-content-selector" data-type="pages">
                <h3>
                    <span class="dashicons dashicons-admin-page"></span>
                    <?php esc_html_e( 'Important Pages', '404fix' ); ?>
                    <span class="count">(<span class="selected-count">0</span>)</span>
                </h3>
                <div class="selector-search">
                    <input type="text" class="search-input" placeholder="<?php esc_attr_e( 'Search pages...', '404fix' ); ?>">
                    <span class="dashicons dashicons-search"></span>
                </div>
                <div class="selector-suggestions"></div>
                <div class="selector-results"></div>
                <div class="selector-selected">
                    <h4><?php esc_html_e( 'Selected Pages', '404fix' ); ?></h4>
                    <div class="selected-items"></div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render Behavior Tab
     */
    private static function render_behavior_tab() {
        // Get response types settings with defaults (all enabled by default)
        $redirect_enabled     = get_option( '404fix_redirect_enabled', 1 );
        $redirect_threshold   = get_option( '404fix_redirect_threshold', 90 );
        $ai_content_enabled   = get_option( '404fix_ai_content_enabled', 1 );
        $suggestions_enabled  = get_option( '404fix_suggestions_enabled', 1 );
        ?>
        <!-- Response Flow -->
        <div class="fourohfourfix-card">
            <h2><span class="dashicons dashicons-randomize"></span> <?php esc_html_e( 'Response Flow', '404fix' ); ?></h2>
            <p class="description" style="margin-bottom: 20px;">
                <?php esc_html_e( 'When a visitor lands on a 404 page, the system tries each step in order. Enable or disable steps as needed.', '404fix' ); ?>
            </p>

            <div class="fourohfourfix-response-flow">
                <!-- Step 1: Smart Redirect -->
                <div class="response-flow-step">
                    <div class="step-number">1</div>
                    <div class="step-content">
                        <div class="step-header">
                            <label class="step-toggle">
                                <input type="checkbox" name="404fix_redirect_enabled" value="1" <?php checked( $redirect_enabled ); ?> data-auto-save="1">
                                <span class="toggle-slider"></span>
                            </label>
                            <div class="step-info">
                                <span class="step-title"><?php esc_html_e( 'Smart Redirect', '404fix' ); ?></span>
                                <span class="step-desc"><?php esc_html_e( 'Auto-redirect if URL closely matches an existing page', '404fix' ); ?></span>
                            </div>
                        </div>
                        <div class="step-options" style="<?php echo $redirect_enabled ? '' : 'display:none;'; ?>">
                            <label class="threshold-label">
                                <?php esc_html_e( 'Match threshold:', '404fix' ); ?>
                                <input type="number" name="404fix_redirect_threshold" value="<?php echo esc_attr( $redirect_threshold ); ?>" min="70" max="100" step="5" class="small-text">%
                            </label>
                        </div>
                    </div>
                </div>

                <div class="flow-arrow"><span class="dashicons dashicons-arrow-down-alt"></span></div>

                <!-- Step 2: AI Content -->
                <div class="response-flow-step">
                    <div class="step-number">2</div>
                    <div class="step-content">
                        <div class="step-header">
                            <label class="step-toggle">
                                <input type="checkbox" name="404fix_ai_content_enabled" value="1" <?php checked( $ai_content_enabled ); ?> data-auto-save="1">
                                <span class="toggle-slider"></span>
                            </label>
                            <div class="step-info">
                                <span class="step-title"><?php esc_html_e( 'AI Generated Page', '404fix' ); ?></span>
                                <span class="step-desc"><?php esc_html_e( 'Generate relevant content based on the URL', '404fix' ); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flow-arrow"><span class="dashicons dashicons-arrow-down-alt"></span></div>

                <!-- Step 3: Suggestions -->
                <?php $suggestions_threshold = get_option( '404fix_suggestions_threshold', 70 ); ?>
                <div class="response-flow-step">
                    <div class="step-number">3</div>
                    <div class="step-content">
                        <div class="step-header">
                            <label class="step-toggle">
                                <input type="checkbox" name="404fix_suggestions_enabled" value="1" <?php checked( $suggestions_enabled ); ?> data-auto-save="1">
                                <span class="toggle-slider"></span>
                            </label>
                            <div class="step-info">
                                <span class="step-title"><?php esc_html_e( 'Smart Suggestions', '404fix' ); ?></span>
                                <span class="step-desc"><?php esc_html_e( 'Show "Did you mean?" bar for similar pages', '404fix' ); ?></span>
                            </div>
                        </div>
                        <div class="step-options" style="<?php echo $suggestions_enabled ? '' : 'display:none;'; ?>">
                            <label class="threshold-label">
                                <?php esc_html_e( 'Similarity threshold:', '404fix' ); ?>
                                <input type="number" name="404fix_suggestions_threshold" value="<?php echo esc_attr( $suggestions_threshold ); ?>" min="50" max="95" step="5" class="small-text" data-auto-save="1">%
                            </label>
                        </div>
                    </div>
                </div>

                <div class="flow-arrow"><span class="dashicons dashicons-arrow-down-alt"></span></div>

                <!-- Step 4: Fallback -->
                <div class="response-flow-step step-fallback">
                    <div class="step-number">4</div>
                    <div class="step-content">
                        <div class="step-header">
                            <div class="step-info" style="flex: 1;">
                                <span class="step-title"><?php esc_html_e( 'Final Fallback', '404fix' ); ?></span>
                                <span class="step-desc"><?php esc_html_e( 'If previous steps fail or URL cannot be interpreted', '404fix' ); ?></span>
                            </div>
                        </div>
                        <div class="step-options fallback-options">
                            <?php $fallback_action = get_option( '404fix_fallback_action', 'error_page' ); ?>
                            <select name="404fix_fallback_action" id="fallback_action_select" data-auto-save="1" class="regular-text">
                                <option value="error_page" <?php selected( $fallback_action, 'error_page' ); ?>>
                                    <?php esc_html_e( 'Show branded error page', '404fix' ); ?>
                                </option>
                                <option value="redirect_home" <?php selected( $fallback_action, 'redirect_home' ); ?>>
                                    <?php esc_html_e( 'Redirect to homepage', '404fix' ); ?>
                                </option>
                                <option value="redirect_custom" <?php selected( $fallback_action, 'redirect_custom' ); ?>>
                                    <?php esc_html_e( 'Redirect to specific URL', '404fix' ); ?>
                                </option>
                                <option value="standard_404" <?php selected( $fallback_action, 'standard_404' ); ?>>
                                    <?php esc_html_e( 'WordPress default 404', '404fix' ); ?>
                                </option>
                            </select>
                            <div id="fallback-custom-url" class="fourohfourfix-nested-options" style="margin-top: 10px; <?php echo $fallback_action === 'redirect_custom' ? '' : 'display: none;'; ?>">
                                <input type="url" name="404fix_fallback_redirect_url"
                                       value="<?php echo esc_url( get_option( '404fix_fallback_redirect_url', '' ) ); ?>"
                                       class="regular-text" placeholder="https://..." data-auto-save="1">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Page Display -->
        <div class="fourohfourfix-card">
            <h2><span class="dashicons dashicons-visibility"></span> <?php esc_html_e( 'Page Display', '404fix' ); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Loading', '404fix' ); ?></th>
                    <td>
                        <label class="fourohfourfix-toggle">
                            <input type="checkbox" name="404fix_async_loading" value="1"
                                <?php checked( get_option( '404fix_async_loading', 1 ), 1 ); ?> data-auto-save="1">
                            <span class="toggle-slider"></span>
                            <span class="toggle-label">
                                <?php esc_html_e( 'Instant page loading with skeleton', '404fix' ); ?>
                            </span>
                        </label>
                        <p class="description">
                            <?php esc_html_e( 'Show page immediately while AI content loads in background.', '404fix' ); ?>
                        </p>
                    </td>
                </tr>
                <tr id="hero-bg-row">
                    <th scope="row"><?php esc_html_e( 'Hero Background', '404fix' ); ?></th>
                    <td>
                        <?php
                        $hero_bg_type     = get_option( '404fix_hero_bg_type', 'gradient' );
                        $hero_bg_image_id = get_option( '404fix_hero_bg_image_id', 0 );
                        $hero_bg_url      = get_option( '404fix_hero_bg_url', '' );
                        $hero_bg_image    = $hero_bg_image_id ? wp_get_attachment_image_url( $hero_bg_image_id, 'medium' ) : '';
                        ?>
                        <fieldset class="fourohfourfix-radio-cards horizontal small">
                            <label class="<?php echo $hero_bg_type === 'gradient' ? 'selected' : ''; ?>">
                                <input type="radio" name="404fix_hero_bg_type" value="gradient"
                                    <?php checked( $hero_bg_type, 'gradient' ); ?> data-auto-save="1">
                                <span class="card-content">
                                    <span class="card-title"><?php esc_html_e( 'Gradient', '404fix' ); ?></span>
                                </span>
                            </label>
                            <label class="<?php echo $hero_bg_type === 'fixed' ? 'selected' : ''; ?>">
                                <input type="radio" name="404fix_hero_bg_type" value="fixed"
                                    <?php checked( $hero_bg_type, 'fixed' ); ?> data-auto-save="1">
                                <span class="card-content">
                                    <span class="card-title"><?php esc_html_e( 'Fixed Image', '404fix' ); ?></span>
                                </span>
                            </label>
                            <label class="<?php echo $hero_bg_type === 'ai' ? 'selected' : ''; ?>">
                                <input type="radio" name="404fix_hero_bg_type" value="ai"
                                    <?php checked( $hero_bg_type, 'ai' ); ?> data-auto-save="1">
                                <span class="card-content">
                                    <span class="card-title"><?php esc_html_e( 'AI Images', '404fix' ); ?></span>
                                </span>
                            </label>
                        </fieldset>

                        <div id="hero-bg-fixed-options" class="fourohfourfix-nested-options" style="<?php echo $hero_bg_type === 'fixed' ? '' : 'display: none;'; ?>">
                            <div class="image-selector">
                                <div id="hero-bg-preview" class="image-preview">
                                    <?php if ( $hero_bg_image ) : ?>
                                        <img src="<?php echo esc_url( $hero_bg_image ); ?>" alt="">
                                    <?php else : ?>
                                        <span class="no-image"><?php esc_html_e( 'No image', '404fix' ); ?></span>
                                    <?php endif; ?>
                                </div>
                                <input type="hidden" id="hero_bg_image_id" name="404fix_hero_bg_image_id" value="<?php echo esc_attr( $hero_bg_image_id ); ?>">
                                <button type="button" id="select-hero-image" class="button"><?php esc_html_e( 'Select Image', '404fix' ); ?></button>
                                <button type="button" id="remove-hero-image" class="button" style="<?php echo $hero_bg_image_id ? '' : 'display: none;'; ?>"><?php esc_html_e( 'Remove', '404fix' ); ?></button>
                            </div>
                            <div style="margin-top: 12px;">
                                <label><?php esc_html_e( 'Or enter URL:', '404fix' ); ?></label>
                                <input type="url" id="hero_bg_url" name="404fix_hero_bg_url"
                                       value="<?php echo esc_url( $hero_bg_url ); ?>"
                                       class="regular-text" placeholder="https://" data-auto-save="1">
                            </div>
                        </div>
                    </td>
                </tr>
                <tr id="cover-image-row">
                    <th scope="row"><?php esc_html_e( 'Cover Images', '404fix' ); ?></th>
                    <td>
                        <?php
                        $cover_mode  = self::sanitize_cover_image_mode( get_option( '404fix_cover_image_mode', 'generated' ) );
                        $cover_id    = absint( get_option( '404fix_cover_image_id', 0 ) );
                        $cover_image = $cover_id ? wp_get_attachment_image_url( $cover_id, 'medium' ) : '';
                        ?>
                        <fieldset class="fourohfourfix-radio-cards horizontal small">
                            <label class="<?php echo $cover_mode === 'generated' ? 'selected' : ''; ?>">
                                <input type="radio" name="404fix_cover_image_mode" value="generated"
                                    <?php checked( $cover_mode, 'generated' ); ?> data-auto-save="1">
                                <span class="card-content">
                                    <span class="card-title"><?php esc_html_e( 'Generated', '404fix' ); ?></span>
                                </span>
                            </label>
                            <label class="<?php echo $cover_mode === 'library' ? 'selected' : ''; ?>">
                                <input type="radio" name="404fix_cover_image_mode" value="library"
                                    <?php checked( $cover_mode, 'library' ); ?> data-auto-save="1">
                                <span class="card-content">
                                    <span class="card-title"><?php esc_html_e( 'Media Library', '404fix' ); ?></span>
                                </span>
                            </label>
                            <label class="<?php echo $cover_mode === 'none' ? 'selected' : ''; ?>">
                                <input type="radio" name="404fix_cover_image_mode" value="none"
                                    <?php checked( $cover_mode, 'none' ); ?> data-auto-save="1">
                                <span class="card-content">
                                    <span class="card-title"><?php esc_html_e( 'None', '404fix' ); ?></span>
                                </span>
                            </label>
                        </fieldset>

                        <div id="cover-image-library-options" class="fourohfourfix-nested-options" style="<?php echo 'library' === $cover_mode ? '' : 'display: none;'; ?>">
                            <div class="image-selector">
                                <div id="cover-image-preview" class="image-preview">
                                    <?php if ( $cover_image ) : ?>
                                        <img src="<?php echo esc_url( $cover_image ); ?>" alt="">
                                    <?php else : ?>
                                        <span class="no-image"><?php esc_html_e( 'No image', '404fix' ); ?></span>
                                    <?php endif; ?>
                                </div>
                                <input type="hidden" id="cover_image_id" name="404fix_cover_image_id" value="<?php echo esc_attr( $cover_id ); ?>">
                                <button type="button" id="select-cover-image" class="button"><?php esc_html_e( 'Select Image', '404fix' ); ?></button>
                                <button type="button" id="remove-cover-image" class="button" style="<?php echo $cover_id ? '' : 'display: none;'; ?>"><?php esc_html_e( 'Remove', '404fix' ); ?></button>
                            </div>
                        </div>

                        <p class="description">
                            <?php esc_html_e( 'Cover image shown on generated pages. "Generated" builds a local gradient artwork from the AI image keywords — no external requests. "Media Library" uses one image of your choice for all pages.', '404fix' ); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'CTA Button', '404fix' ); ?></th>
                    <td>
                        <?php
                        $cta_enabled = get_option( '404fix_cta_enabled', 0 );
                        $cta_text    = get_option( '404fix_cta_text', '' );
                        $cta_url     = get_option( '404fix_cta_url', '' );
                        ?>
                        <label class="fourohfourfix-toggle">
                            <input type="checkbox" name="404fix_cta_enabled" value="1"
                                <?php checked( $cta_enabled, 1 ); ?> data-auto-save="1">
                            <span class="toggle-slider"></span>
                            <span class="toggle-label">
                                <?php esc_html_e( 'Show CTA button below content', '404fix' ); ?>
                            </span>
                        </label>
                        <div id="cta-options" class="fourohfourfix-nested-options" style="<?php echo $cta_enabled ? '' : 'display: none;'; ?>">
                            <div style="margin-bottom: 12px;">
                                <label for="cta_text"><?php esc_html_e( 'Button Text', '404fix' ); ?></label>
                                <input type="text" id="cta_text" name="404fix_cta_text"
                                       value="<?php echo esc_attr( $cta_text ); ?>"
                                       class="regular-text" placeholder="<?php esc_attr_e( 'Contact Us', '404fix' ); ?>" data-auto-save="1">
                            </div>
                            <div>
                                <label for="cta_url"><?php esc_html_e( 'Button URL', '404fix' ); ?></label>
                                <input type="url" id="cta_url" name="404fix_cta_url"
                                       value="<?php echo esc_url( $cta_url ); ?>"
                                       class="regular-text" placeholder="<?php echo esc_url( home_url( '/contact/' ) ); ?>" data-auto-save="1">
                                <p class="description">
                                    <?php
                                    printf(
                                        /* translators: %s: contact page URL suggestion */
                                        esc_html__( 'Recommendation: Link to your contact page (e.g., %s) to convert visitors into leads.', '404fix' ),
                                        '<code>' . esc_html( home_url( '/contact/' ) ) . '</code>'
                                    );
                                    ?>
                                </p>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="loading_text"><?php esc_html_e( 'Loading Text', '404fix' ); ?></label>
                    </th>
                    <td>
                        <?php
                        $default_loading_text = __( "The page you were looking for wasn't found, but we're creating a new page just for you using our AI...", '404fix' );
                        $loading_text = get_option( '404fix_loading_text', '' );
                        ?>
                        <textarea id="loading_text" name="404fix_loading_text" rows="3" class="large-text"
                                  placeholder="<?php echo esc_attr( $default_loading_text ); ?>" data-auto-save="1"><?php echo esc_textarea( $loading_text ); ?></textarea>
                        <p class="description">
                            <?php esc_html_e( 'Text displayed with typewriter effect while AI generates the page content. Leave empty for default (based on site language).', '404fix' ); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="loading_indicator_text"><?php esc_html_e( 'Loading Indicator Text', '404fix' ); ?></label>
                    </th>
                    <td>
                        <?php
                        $default_loading_indicator = __( 'Creating personalized content...', '404fix' );
                        $loading_indicator_text = get_option( '404fix_loading_indicator_text', '' );
                        ?>
                        <input type="text" id="loading_indicator_text" name="404fix_loading_indicator_text"
                               value="<?php echo esc_attr( $loading_indicator_text ); ?>"
                               class="regular-text" placeholder="<?php echo esc_attr( $default_loading_indicator ); ?>" data-auto-save="1">
                        <p class="description">
                            <?php esc_html_e( 'Short text shown with the loading spinner while content is being generated. Leave empty for default (based on site language).', '404fix' ); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="ai_disclaimer"><?php esc_html_e( 'AI Disclaimer', '404fix' ); ?></label>
                    </th>
                    <td>
                        <?php
                        $default_disclaimer = __( 'This content was generated by AI', '404fix' );
                        $ai_disclaimer = get_option( '404fix_ai_disclaimer', '' );
                        ?>
                        <input type="text" id="ai_disclaimer" name="404fix_ai_disclaimer"
                               value="<?php echo esc_attr( $ai_disclaimer ); ?>"
                               class="regular-text" placeholder="<?php echo esc_attr( $default_disclaimer ); ?>" data-auto-save="1">
                        <p class="description">
                            <?php esc_html_e( 'Small disclaimer shown at the bottom of AI-generated pages. Leave empty for default (based on site language).', '404fix' ); ?>
                        </p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Abuse Protection -->
        <div class="fourohfourfix-card">
            <h2><span class="dashicons dashicons-shield"></span> <?php esc_html_e( 'Abuse Protection', '404fix' ); ?></h2>
            <p class="description" style="margin-bottom: 15px;">
                <?php esc_html_e( 'Protect your site (and your API budget) from abuse by limiting requests and filtering off-topic URLs. All checks run locally on your server.', '404fix' ); ?>
            </p>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e( 'URL Relevance Check', '404fix' ); ?></th>
                    <td>
                        <label class="fourohfourfix-toggle">
                            <input type="checkbox" name="404fix_check_url_relevance" value="1"
                                <?php checked( get_option( '404fix_check_url_relevance', 1 ), 1 ); ?>>
                            <span class="toggle-slider"></span>
                            <span class="toggle-label">
                                <?php esc_html_e( 'Check if URL is relevant to site content', '404fix' ); ?>
                            </span>
                        </label>
                        <p class="description">
                            <?php esc_html_e( 'Uses AI to detect if a URL topic matches your site. Off-topic URLs trigger the fallback action above.', '404fix' ); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="rate_limit_minute"><?php esc_html_e( 'Rate Limits', '404fix' ); ?></label>
                    </th>
                    <td>
                        <div class="fourohfourfix-rate-limits">
                            <div class="rate-limit-row">
                                <input type="number" id="rate_limit_minute" name="404fix_rate_limit_minute"
                                       value="<?php echo esc_attr( get_option( '404fix_rate_limit_minute', 10 ) ); ?>"
                                       min="1" max="100" step="1" class="small-text">
                                <span><?php esc_html_e( 'requests per minute', '404fix' ); ?></span>
                            </div>
                            <div class="rate-limit-row">
                                <input type="number" id="rate_limit_hour" name="404fix_rate_limit_hour"
                                       value="<?php echo esc_attr( get_option( '404fix_rate_limit_hour', 100 ) ); ?>"
                                       min="1" max="1000" step="1" class="small-text">
                                <span><?php esc_html_e( 'requests per hour', '404fix' ); ?></span>
                            </div>
                            <div class="rate-limit-row">
                                <input type="number" id="rate_limit_day" name="404fix_rate_limit_day"
                                       value="<?php echo esc_attr( get_option( '404fix_rate_limit_day', 500 ) ); ?>"
                                       min="1" max="10000" step="1" class="small-text">
                                <span><?php esc_html_e( 'requests per day', '404fix' ); ?></span>
                            </div>
                        </div>
                        <p class="description">
                            <?php esc_html_e( 'Limits are per IP address. Exceeding these will temporarily block the IP from generating content.', '404fix' ); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="block_duration"><?php esc_html_e( 'Block Duration', '404fix' ); ?></label>
                    </th>
                    <td>
                        <input type="number" id="block_duration" name="404fix_block_duration"
                               value="<?php echo esc_attr( get_option( '404fix_block_duration', 30 ) ); ?>"
                               min="5" max="1440" step="1" class="small-text">
                        <span><?php esc_html_e( 'minutes', '404fix' ); ?></span>
                        <p class="description">
                            <?php esc_html_e( 'How long to block an IP after exceeding rate limits.', '404fix' ); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="global_daily_limit"><?php esc_html_e( 'Site-wide Daily Cap', '404fix' ); ?></label>
                    </th>
                    <td>
                        <input type="number" id="global_daily_limit" name="404fix_global_daily_limit"
                               value="<?php echo esc_attr( get_option( '404fix_global_daily_limit', 1000 ) ); ?>"
                               min="0" max="1000000" step="1" class="small-text">
                        <span><?php esc_html_e( 'generations per day (0 = unlimited)', '404fix' ); ?></span>
                        <p class="description">
                            <?php esc_html_e( 'Maximum AI generations across all visitors per day. A hard cap that protects your API budget regardless of per-IP limits.', '404fix' ); ?>
                        </p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- SEO Settings -->
        <div class="fourohfourfix-card">
            <h2><span class="dashicons dashicons-chart-line"></span> <?php esc_html_e( 'SEO & Indexing', '404fix' ); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Auto-Approve', '404fix' ); ?></th>
                    <td>
                        <?php $auto_approve = get_option( '404fix_auto_approve_seo', 'no' ); ?>
                        <fieldset class="fourohfourfix-radio-cards">
                            <label class="<?php echo $auto_approve === 'no' ? 'selected' : ''; ?>">
                                <input type="radio" name="404fix_auto_approve_seo" value="no"
                                    <?php checked( $auto_approve, 'no' ); ?>>
                                <span class="card-content">
                                    <span class="card-title"><?php esc_html_e( 'Manual Approval', '404fix' ); ?></span>
                                    <span class="card-badge recommended"><?php esc_html_e( 'Recommended', '404fix' ); ?></span>
                                    <span class="card-desc"><?php esc_html_e( 'New pages are noindex until you approve them.', '404fix' ); ?></span>
                                </span>
                            </label>
                            <label class="<?php echo $auto_approve === 'yes' ? 'selected' : ''; ?>">
                                <input type="radio" name="404fix_auto_approve_seo" value="yes"
                                    <?php checked( $auto_approve, 'yes' ); ?>>
                                <span class="card-content">
                                    <span class="card-title"><?php esc_html_e( 'Auto-Approve All', '404fix' ); ?></span>
                                    <span class="card-desc"><?php esc_html_e( 'All pages automatically approved for indexing.', '404fix' ); ?></span>
                                </span>
                            </label>
                        </fieldset>
                    </td>
                </tr>
            </table>
        </div>
        <?php
    }

    /**
     * Render styles
     */
    private static function render_styles() {
        ?>
        <style>
        .fourohfourfix-settings {
            max-width: 900px;
        }
        .fourohfourfix-tabs {
            margin-bottom: 20px;
            border-bottom: 1px solid #c3c4c7;
        }
        .fourohfourfix-tabs .nav-tab {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 16px;
        }
        .fourohfourfix-tabs .nav-tab .dashicons {
            font-size: 18px;
            width: 18px;
            height: 18px;
        }
        .fourohfourfix-tabs .nav-tab-active {
            background: #fff;
            border-bottom-color: #fff;
        }
        .fourohfourfix-card {
            background: #fff;
            border: 1px solid #c3c4c7;
            border-radius: 8px;
            padding: 20px 24px;
            margin-bottom: 20px;
        }
        .fourohfourfix-section-intro {
            font-size: 14px;
            color: #50575e;
            line-height: 1.6;
            margin: 0 0 20px 0;
            padding: 12px 16px;
            background: linear-gradient(135deg, #f0f6fc 0%, #e8f4fc 100%);
            border-radius: 6px;
            border-left: 4px solid #2271b1;
        }
        .fourohfourfix-brand-context-card {
            border-top: 3px solid #2271b1;
        }
        .fourohfourfix-brand-context-card h2 .dashicons {
            color: #2271b1;
        }
        .fourohfourfix-card h2 {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0 0 20px 0;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
            font-size: 16px;
        }
        .fourohfourfix-card h2 .dashicons {
            color: #667eea;
        }
        .fourohfourfix-input-group {
            display: flex;
            gap: 8px;
        }
        /* API key test status */
        .fourohfourfix-key-status {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 8px;
            padding: 8px 12px;
            border-radius: 4px;
            max-width: fit-content;
        }
        .fourohfourfix-key-status.success {
            background: #d4edda;
            color: #155724;
        }
        .fourohfourfix-key-status.success .dashicons {
            color: #28a745;
        }
        .fourohfourfix-key-status.error {
            background: #f8d7da;
            color: #721c24;
        }
        .fourohfourfix-key-status.error .dashicons {
            color: #dc3545;
        }
        .fourohfourfix-key-status.validating {
            background: #fff3cd;
            color: #856404;
        }
        /* Local usage stats */
        .fourohfourfix-usage-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 16px;
        }
        .fourohfourfix-usage-grid .usage-tile {
            background: #f6f7f7;
            border: 1px solid #e2e4e7;
            border-radius: 6px;
            padding: 14px;
            text-align: center;
        }
        .fourohfourfix-usage-grid .usage-number {
            display: block;
            font-size: 22px;
            font-weight: 600;
            color: #2271b1;
            margin-bottom: 4px;
        }
        .fourohfourfix-usage-grid .usage-label {
            display: block;
            font-size: 12px;
            color: #646970;
        }
        .fourohfourfix-usage-table {
            margin-top: 4px;
        }
        @media screen and (max-width: 782px) {
            .fourohfourfix-usage-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        .fourohfourfix-radio-cards {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .fourohfourfix-radio-cards.horizontal {
            flex-direction: row;
            flex-wrap: wrap;
        }
        .fourohfourfix-radio-cards.horizontal.small label {
            flex: 0 0 auto;
            min-width: 100px;
        }
        .fourohfourfix-radio-cards label {
            display: block;
            padding: 14px 16px;
            border: 2px solid #ddd;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .fourohfourfix-radio-cards label:hover {
            border-color: #667eea;
        }
        .fourohfourfix-radio-cards label.selected {
            border-color: #667eea;
            background: #f0f4ff;
        }
        .fourohfourfix-radio-cards label input {
            display: none;
        }
        .fourohfourfix-radio-cards .card-content {
            display: block;
        }
        .fourohfourfix-radio-cards .card-title {
            font-weight: 600;
            display: inline-block;
        }
        .fourohfourfix-radio-cards .card-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 8px;
        }
        .fourohfourfix-radio-cards .card-badge.recommended {
            background: #4caf50;
            color: #fff;
        }
        .fourohfourfix-radio-cards .card-desc {
            display: block;
            color: #666;
            font-size: 13px;
            margin-top: 4px;
        }
        .fourohfourfix-radio-cards .card-meta {
            display: block;
            color: #667eea;
            font-size: 12px;
            font-weight: 600;
        }
        .fourohfourfix-toggle {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }
        .fourohfourfix-toggle input {
            display: none;
        }
        .fourohfourfix-toggle .toggle-slider {
            width: 44px;
            height: 24px;
            background: #ccc;
            border-radius: 12px;
            position: relative;
            transition: background 0.2s;
        }
        .fourohfourfix-toggle .toggle-slider::after {
            content: '';
            width: 20px;
            height: 20px;
            background: #fff;
            border-radius: 50%;
            position: absolute;
            top: 2px;
            left: 2px;
            transition: transform 0.2s;
        }
        .fourohfourfix-toggle input:checked + .toggle-slider {
            background: #667eea;
        }
        .fourohfourfix-toggle input:checked + .toggle-slider::after {
            transform: translateX(20px);
        }

        /* Large toggle for Content Integration */
        .fourohfourfix-integrate-toggle-card {
            padding: 20px !important;
        }
        .fourohfourfix-toggle-large {
            display: flex;
            align-items: center;
            gap: 14px;
            cursor: pointer;
        }
        .fourohfourfix-toggle-large .toggle-label-large {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 15px;
            font-weight: 600;
            color: #1d2327;
        }
        .fourohfourfix-toggle-large .toggle-label-large .dashicons {
            color: #667eea;
        }

        /* Button with loader */
        .button.is-loading {
            position: relative;
            color: transparent !important;
            pointer-events: none;
        }
        .button.is-loading::after {
            content: '';
            position: absolute;
            width: 14px;
            height: 14px;
            top: 50%;
            left: 50%;
            margin-left: -7px;
            margin-top: -7px;
            border: 2px solid #ccc;
            border-top-color: #333;
            border-radius: 50%;
            animation: btn-spin 0.6s linear infinite;
        }
        .button-primary.is-loading::after {
            border-color: rgba(255,255,255,0.3);
            border-top-color: #fff;
        }
        @keyframes btn-spin {
            to { transform: rotate(360deg); }
        }

        /* Auto-save indicator */
        .fourohfourfix-autosave-indicator {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #1d2327;
            color: #fff;
            padding: 10px 16px;
            border-radius: 6px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
            opacity: 0;
            transform: translateY(10px);
            transition: all 0.3s ease;
            z-index: 9999;
        }
        .fourohfourfix-autosave-indicator.show {
            opacity: 1;
            transform: translateY(0);
        }
        .fourohfourfix-autosave-indicator .dashicons {
            font-size: 16px;
            width: 16px;
            height: 16px;
        }
        .fourohfourfix-autosave-indicator.saving .dashicons {
            animation: btn-spin 0.6s linear infinite;
        }

        .fourohfourfix-nested-options {
            margin-top: 15px;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 6px;
        }
        .fourohfourfix-nested-options label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
        }
        .fourohfourfix-rate-limits {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .fourohfourfix-rate-limits .rate-limit-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .fourohfourfix-rate-limits .rate-limit-row input {
            width: 80px;
        }
        .fourohfourfix-rate-limits .rate-limit-row span {
            color: #666;
        }
        .fourohfourfix-button-group {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        .fourohfourfix-button-group .dashicons {
            vertical-align: middle;
            margin-right: 2px;
        }
        .image-selector {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .image-preview {
            width: 120px;
            height: 80px;
            background: #ddd;
            border-radius: 6px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .image-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .image-preview .no-image {
            color: #999;
            font-size: 12px;
        }

        /* Content Selector */
        .fourohfourfix-content-selector {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 16px;
        }
        .fourohfourfix-content-selector h3 {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0 0 12px 0;
            font-size: 14px;
        }
        .fourohfourfix-content-selector h3 .dashicons {
            color: #667eea;
        }
        .fourohfourfix-content-selector h3 .count {
            font-weight: normal;
            color: #666;
        }
        .selector-search {
            position: relative;
            margin-bottom: 12px;
        }
        .selector-search input {
            width: 100%;
            padding: 10px 12px 10px 36px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        .selector-search input:focus {
            border-color: #667eea;
            outline: none;
            box-shadow: 0 0 0 2px rgba(102, 126, 234, 0.2);
        }
        .selector-search .dashicons {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
        }
        .selector-suggestions {
            margin: 8px 0;
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .selector-suggestions:empty {
            display: none;
        }
        .selector-suggestions .suggestion-label {
            font-size: 11px;
            color: #666;
            width: 100%;
            margin-bottom: 2px;
        }
        .selector-suggestions .suggestion-item {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            background: #f0f6fc;
            border: 1px solid #c3d4e4;
            border-radius: 20px;
            font-size: 12px;
            color: #1e3a5f;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .selector-suggestions .suggestion-item:hover {
            background: #2271b1;
            border-color: #2271b1;
            color: #fff;
        }
        .selector-suggestions .suggestion-item.adding {
            background: #00a32a;
            border-color: #00a32a;
            color: #fff;
            pointer-events: none;
            animation: pulse-success 0.3s ease;
        }
        @keyframes pulse-success {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        .selector-suggestions .suggestion-item .dashicons {
            font-size: 14px;
            width: 14px;
            height: 14px;
        }
        .selector-results {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #eee;
            border-radius: 6px;
            margin-bottom: 12px;
            display: none;
        }
        .selector-results.has-results {
            display: block;
        }
        .selector-results .result-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 12px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background 0.15s;
        }
        .selector-results .result-item:last-child {
            border-bottom: none;
        }
        .selector-results .result-item:hover {
            background: #f5f5f5;
        }
        .selector-results .result-item.selected {
            background: #e8f5e9;
        }
        .selector-results .result-item .item-title {
            font-weight: 500;
        }
        .selector-results .result-item .item-meta {
            color: #666;
            font-size: 12px;
        }
        .selector-results .no-results {
            padding: 20px;
            text-align: center;
            color: #666;
        }
        .selector-results .loading {
            padding: 20px;
            text-align: center;
            color: #666;
        }
        .selector-selected h4 {
            margin: 0 0 10px 0;
            font-size: 13px;
            color: #666;
        }
        .selected-items {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .selected-items:empty::before {
            content: attr(data-empty-text);
            color: #999;
            font-style: italic;
            font-size: 13px;
        }
        .selected-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            background: #667eea;
            color: #fff;
            border-radius: 4px;
            font-size: 13px;
        }
        .selected-item.must-show {
            background: #4caf50;
        }
        .selected-item .remove-item {
            cursor: pointer;
            opacity: 0.8;
        }
        .selected-item .remove-item:hover {
            opacity: 1;
        }
        .selected-item select {
            padding: 2px 4px;
            border: none;
            border-radius: 3px;
            font-size: 11px;
            background: rgba(255,255,255,0.2);
            color: #fff;
            cursor: pointer;
        }

        /* Response Flow */
        .fourohfourfix-response-flow {
            max-width: 500px;
        }
        .response-flow-step {
            display: flex;
            gap: 16px;
            align-items: flex-start;
        }
        .step-number {
            width: 32px;
            height: 32px;
            background: #2271b1;
            color: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
            flex-shrink: 0;
        }
        .step-content {
            flex: 1;
            padding-bottom: 8px;
        }
        .step-header {
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        .step-toggle {
            position: relative;
            display: inline-block;
            flex-shrink: 0;
            margin-top: 2px;
        }
        .step-toggle input {
            display: none;
        }
        .step-toggle .toggle-slider {
            width: 36px;
            height: 20px;
            background: #ccc;
            border-radius: 10px;
            position: relative;
            cursor: pointer;
            transition: background 0.2s;
            display: block;
        }
        .step-toggle .toggle-slider::after {
            content: '';
            width: 16px;
            height: 16px;
            background: #fff;
            border-radius: 50%;
            position: absolute;
            top: 2px;
            left: 2px;
            transition: transform 0.2s;
        }
        .step-toggle input:checked + .toggle-slider {
            background: #2271b1;
        }
        .step-toggle input:checked + .toggle-slider::after {
            transform: translateX(16px);
        }
        .step-info {
            flex: 1;
        }
        .step-title {
            display: block;
            font-weight: 600;
            font-size: 14px;
            color: #1d2327;
            margin-bottom: 2px;
        }
        .step-desc {
            display: block;
            font-size: 13px;
            color: #646970;
        }
        .step-options {
            margin: 10px 0 0 48px;
            padding: 10px 12px;
            background: #f6f7f7;
            border-radius: 4px;
        }
        .threshold-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: #50575e;
        }
        .threshold-label input {
            width: 60px;
        }
        .flow-arrow {
            padding: 4px 0 4px 12px;
            color: #c3c4c7;
        }
        .flow-arrow .dashicons {
            font-size: 18px;
            width: 18px;
            height: 18px;
        }
        .step-fallback .step-number {
            background: #2271b1;
            color: #fff;
        }
        .step-fallback .step-header {
            flex-wrap: wrap;
        }
        .fallback-options {
            width: 100%;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #f0f0f1;
        }
        .fallback-options select {
            max-width: 300px;
        }
        </style>
        <?php
    }

    /**
     * Render scripts
     */
    private static function render_scripts() {
        $providers    = self::get_providers();
        $provider_js  = array();
        foreach ( $providers as $slug => $meta ) {
            $provider_js[ $slug ] = array(
                'default_model'     => $meta['default_model'],
                'key_placeholder'   => $meta['key_placeholder'],
                'key_hint'          => $meta['key_hint'],
                'model_placeholder' => $meta['model_placeholder'],
            );
        }
        ?>
        <script>
        jQuery(document).ready(function($) {
            var ajaxurl = '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';
            var nonce = '<?php echo esc_js( wp_create_nonce( '404fix_nonce' ) ); ?>';
            var hasStoredKey = <?php echo self::has_api_key() ? 'true' : 'false'; ?>;
            var providerMeta = <?php echo wp_json_encode( $provider_js ); ?>;

            // Helper function to escape HTML
            function escapeHtml(text) {
                if (text === null || text === undefined) {
                    return '';
                }
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            // Add autosave indicator to body
            if (!$('.fourohfourfix-autosave-indicator').length) {
                $('body').append('<div class="fourohfourfix-autosave-indicator"><span class="dashicons dashicons-update"></span><span class="text"><?php echo esc_js( __( 'Saving...', '404fix' ) ); ?></span></div>');
            }

            // Auto-save indicator
            function showSaveIndicator(saving) {
                var $indicator = $('.fourohfourfix-autosave-indicator');
                if (saving) {
                    $indicator.addClass('saving').find('.text').text('<?php echo esc_js( __( 'Saving...', '404fix' ) ); ?>');
                    $indicator.find('.dashicons').removeClass('dashicons-yes').addClass('dashicons-update');
                } else {
                    $indicator.removeClass('saving').find('.text').text('<?php echo esc_js( __( 'Saved', '404fix' ) ); ?>');
                    $indicator.find('.dashicons').removeClass('dashicons-update').addClass('dashicons-yes');
                    setTimeout(function() { $indicator.removeClass('show'); }, 1500);
                }
                $indicator.addClass('show');
            }

            // Auto-save function
            function autoSave(field, value) {
                showSaveIndicator(true);
                $.post(ajaxurl, {
                    action: '404fix_auto_save_setting',
                    nonce: nonce,
                    field: field,
                    value: value
                }, function(response) {
                    showSaveIndicator(false);
                }).fail(function() {
                    showSaveIndicator(false);
                });
            }

            // Integrate content toggle - show/hide Content Selection
            $('#integrate-content-toggle').on('change', function() {
                var isChecked = $(this).is(':checked');
                if (isChecked) {
                    $('#content-selection-section').slideDown(200);
                } else {
                    $('#content-selection-section').slideUp(200);
                }
                autoSave('404fix_integrate_content', isChecked ? 1 : 0);
            });

            // Auto-save for all checkboxes with data-auto-save
            $(document).on('change', 'input[data-auto-save], select[data-auto-save]', function() {
                var $el = $(this);
                var field = $el.attr('name');
                var value = $el.is(':checkbox') ? ($el.is(':checked') ? 1 : 0) : $el.val();
                autoSave(field, value);
            });

            // Button loading helper
            function setButtonLoading($btn, loading) {
                if (loading) {
                    $btn.addClass('is-loading').prop('disabled', true);
                } else {
                    $btn.removeClass('is-loading').prop('disabled', false);
                }
            }

            // Extract a readable error message from a wp_send_json_error response
            function ajaxErrorMessage(response, fallback) {
                if (response && response.data) {
                    if (typeof response.data === 'string') {
                        return response.data;
                    }
                    if (response.data.message) {
                        return response.data.message;
                    }
                    if (response.data.error) {
                        return response.data.error;
                    }
                }
                return fallback;
            }

            // Radio card selection
            $('.fourohfourfix-radio-cards input[type="radio"]').on('change', function() {
                $(this).closest('.fourohfourfix-radio-cards').find('label').removeClass('selected');
                $(this).closest('label').addClass('selected');
            });

            // =====================
            // AI Provider UI
            // =====================
            function updateProviderUI() {
                var provider = $('#ai_provider').val();
                var meta = providerMeta[provider] || {};

                $('#base-url-row').toggle(provider === 'custom');

                var $model = $('#ai_model');
                $model.attr('list', '404fix-models-' + provider);
                if (meta.model_placeholder) {
                    $model.attr('placeholder', meta.model_placeholder);
                }

                $('#api_key').attr('placeholder', meta.key_placeholder || '');
                $('#api-key-provider-hint').text(meta.key_hint || '');
            }
            $('#ai_provider').on('change', updateProviderUI);
            updateProviderUI();

            // API key test status helper (uses .text() — never injects HTML)
            function showKeyStatus(type, message) {
                var $status = $('#api-key-test-status');
                $status.removeClass('success error validating').addClass(type).show();
                var icon = 'dashicons-yes-alt';
                if (type === 'error') {
                    icon = 'dashicons-warning';
                } else if (type === 'validating') {
                    icon = 'dashicons-update';
                }
                $status.find('.dashicons').attr('class', 'dashicons ' + icon);
                $status.find('.status-text').text(message);
            }

            // Test connection (served by the local AI engine — no external backend)
            $('#test-api-key').on('click', function() {
                var $btn = $(this);
                var keyVal = $.trim($('#api_key').val() || '');
                var payload = {
                    action: '404fix_test_api_key',
                    nonce: nonce,
                    provider: $('#ai_provider').val(),
                    model: $.trim($('#ai_model').val() || ''),
                    base_url: $.trim($('#ai_base_url').val() || '')
                };

                // Only send the key if it was actually (re)entered — never send the mask back.
                if (keyVal && keyVal.indexOf('…') === -1) {
                    payload.api_key = keyVal;
                }

                if (!payload.api_key && !hasStoredKey) {
                    showKeyStatus('error', '<?php echo esc_js( __( 'Please enter an API key first.', '404fix' ) ); ?>');
                    return;
                }

                showKeyStatus('validating', '<?php echo esc_js( __( 'Testing connection...', '404fix' ) ); ?>');
                setButtonLoading($btn, true);

                $.post(ajaxurl, payload, function(response) {
                    if (response && response.success) {
                        var msg = '<?php echo esc_js( __( 'Connection successful. Your API key works.', '404fix' ) ); ?>';
                        if (response.data && typeof response.data === 'object' && response.data.message) {
                            msg = response.data.message;
                        }
                        showKeyStatus('success', msg);
                    } else {
                        showKeyStatus('error', ajaxErrorMessage(response, '<?php echo esc_js( __( 'Connection failed. Check your key, provider and model.', '404fix' ) ); ?>'));
                    }
                }).fail(function() {
                    showKeyStatus('error', '<?php echo esc_js( __( 'Network error while testing the connection.', '404fix' ) ); ?>');
                }).always(function() {
                    setButtonLoading($btn, false);
                });
            });

            // Hero background toggle
            $('input[name="404fix_hero_bg_type"]').on('change', function() {
                $('#hero-bg-fixed-options').toggle($(this).val() === 'fixed');
            });

            // Cover image mode toggle
            $('input[name="404fix_cover_image_mode"]').on('change', function() {
                $('#cover-image-library-options').toggle($(this).val() === 'library');
            });

            // CTA button toggle
            $('input[name="404fix_cta_enabled"]').on('change', function() {
                $('#cta-options').toggle($(this).is(':checked'));
            });

            // Fallback action dropdown toggle
            $('#fallback_action_select').on('change', function() {
                var val = $(this).val();
                $('#fallback-custom-url').toggle(val === 'redirect_custom');
            });

            // =====================
            // Response Flow - Toggle step options
            // =====================
            $('input[name="404fix_redirect_enabled"], input[name="404fix_suggestions_enabled"]').on('change', function() {
                $(this).closest('.response-flow-step').find('.step-options').toggle($(this).is(':checked'));
            });

            // Media library — hero background image
            var heroImageFrame;
            $('#select-hero-image').on('click', function(e) {
                e.preventDefault();
                if (heroImageFrame) {
                    heroImageFrame.open();
                    return;
                }
                heroImageFrame = wp.media({
                    title: '<?php echo esc_js( __( 'Select Image', '404fix' ) ); ?>',
                    button: { text: '<?php echo esc_js( __( 'Use This Image', '404fix' ) ); ?>' },
                    multiple: false
                });
                heroImageFrame.on('select', function() {
                    var attachment = heroImageFrame.state().get('selection').first().toJSON();
                    $('#hero_bg_image_id').val(attachment.id);
                    var imgUrl = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;
                    $('#hero-bg-preview').html('<img src="' + escapeHtml(imgUrl) + '" alt="">');
                    $('#remove-hero-image').show();
                });
                heroImageFrame.open();
            });

            $('#remove-hero-image').on('click', function() {
                $('#hero_bg_image_id').val('');
                $('#hero-bg-preview').html('<span class="no-image"><?php echo esc_js( __( 'No image', '404fix' ) ); ?></span>');
                $(this).hide();
            });

            // Media library — cover image (library mode)
            var coverImageFrame;
            $('#select-cover-image').on('click', function(e) {
                e.preventDefault();
                if (coverImageFrame) {
                    coverImageFrame.open();
                    return;
                }
                coverImageFrame = wp.media({
                    title: '<?php echo esc_js( __( 'Select Cover Image', '404fix' ) ); ?>',
                    button: { text: '<?php echo esc_js( __( 'Use This Image', '404fix' ) ); ?>' },
                    library: { type: 'image' },
                    multiple: false
                });
                coverImageFrame.on('select', function() {
                    var attachment = coverImageFrame.state().get('selection').first().toJSON();
                    $('#cover_image_id').val(attachment.id);
                    var imgUrl = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;
                    $('#cover-image-preview').html('<img src="' + escapeHtml(imgUrl) + '" alt="">');
                    $('#remove-cover-image').show();
                    autoSave('404fix_cover_image_id', attachment.id);
                });
                coverImageFrame.open();
            });

            $('#remove-cover-image').on('click', function() {
                $('#cover_image_id').val('');
                $('#cover-image-preview').html('<span class="no-image"><?php echo esc_js( __( 'No image', '404fix' ) ); ?></span>');
                $(this).hide();
                autoSave('404fix_cover_image_id', 0);
            });

            // Site Scan (fully local — engine collects site signals + asks your provider)
            $('#run-site-scan').on('click', function() {
                var $btn = $(this);
                setButtonLoading($btn, true);
                $.post(ajaxurl, { action: '404fix_site_scan', nonce: nonce }, function(response) {
                    if (response.success && response.data && response.data.site_context) {
                        $('#site_context').val(response.data.site_context);
                        var lang = response.data.detected_language || '';
                        if (lang && $('#site_language option[value="' + lang + '"]').length) {
                            $('#site_language').val(lang);
                        }
                        var tone = response.data.suggested_tone || '';
                        if (tone && $('#ai_tone option[value="' + tone + '"]').length) {
                            $('#ai_tone').val(tone);
                        }
                    } else {
                        alert(ajaxErrorMessage(response, '<?php echo esc_js( __( 'Scan failed', '404fix' ) ); ?>'));
                    }
                }).fail(function() {
                    alert('<?php echo esc_js( __( 'Network error. Please try again.', '404fix' ) ); ?>');
                }).always(function() {
                    setButtonLoading($btn, false);
                });
            });

            // Improve Text
            $('#improve-text').on('click', function() {
                var text = $('#site_context').val();
                if (!text || text.length < 10) {
                    alert('<?php echo esc_js( __( 'Please enter some text first', '404fix' ) ); ?>');
                    return;
                }
                var $btn = $(this);
                setButtonLoading($btn, true);
                $.post(ajaxurl, { action: '404fix_improve_text', nonce: nonce, text: text }, function(response) {
                    if (response.success && response.data && response.data.improved_text) {
                        $('#site_context').val(response.data.improved_text);
                    } else {
                        alert(ajaxErrorMessage(response, '<?php echo esc_js( __( 'Failed', '404fix' ) ); ?>'));
                    }
                }).fail(function() {
                    alert('<?php echo esc_js( __( 'Network error. Please try again.', '404fix' ) ); ?>');
                }).always(function() {
                    setButtonLoading($btn, false);
                });
            });

            // Generate Brand Instructions — the local engine takes a ready
            // prompt (POST "prompt"), so we assemble it from the current form.
            $('#generate-brand-instructions').on('click', function() {
                var $btn = $(this);
                var $status = $('#generate-brand-instructions-status');
                setButtonLoading($btn, true);

                var langNames = { en: 'English', he: 'Hebrew', ar: 'Arabic', ru: 'Russian', es: 'Spanish', fr: 'French', de: 'German' };
                var langCode = $('#site_language').val() || 'en';
                var langName = langNames[langCode] || 'English';
                var siteName = '<?php echo esc_js( get_bloginfo( 'name' ) ); ?>';
                var siteContext = $.trim($('#site_context').val() || '');
                var tone = $('#ai_tone').val() || 'friendly';

                var prompt = 'Generate 3-5 specific brand instructions for an AI writing 404 page content.\n\n'
                    + 'Site: ' + siteName + '\n'
                    + 'Language: ' + langName + '\n'
                    + (siteContext ? 'Description: ' + siteContext + '\n' : '')
                    + '\nTone: ' + tone + '\n\n'
                    + 'Write instructions in ' + langName + '. One per line, no numbering.';

                $.post(ajaxurl, {
                    action: '404fix_generate_brand_instructions',
                    nonce: nonce,
                    prompt: prompt
                }, function(response) {
                    if (response.success && response.data && response.data.instructions) {
                        $('#ai_custom_instructions').val(response.data.instructions);
                        $status.css('color', '#4caf50').text('<?php echo esc_js( __( 'Done!', '404fix' ) ); ?>');
                    } else {
                        $status.css('color', '#f44336').text(ajaxErrorMessage(response, '<?php echo esc_js( __( 'Failed', '404fix' ) ); ?>'));
                    }
                    setTimeout(function() { $status.text(''); }, 3000);
                }).fail(function() {
                    $status.css('color', '#f44336').text('<?php echo esc_js( __( 'Network error', '404fix' ) ); ?>');
                    setTimeout(function() { $status.text(''); }, 3000);
                }).always(function() {
                    setButtonLoading($btn, false);
                });
            });

            // =====================
            // Smart Content Selector (no selection limits)
            // =====================
            var searchTimeout;
            var selectedItems = {
                products: [],
                posts: [],
                pages: []
            };
            var itemPriorities = {
                products: {},
                posts: {},
                pages: {}
            };

            // Load selected items and suggestions on page load
            $('.fourohfourfix-content-selector').each(function() {
                var type = $(this).data('type');
                loadSelectedItems(type);
                loadSuggestions(type);
            });

            // Load suggestions for a type
            function loadSuggestions(type) {
                var $selector = $('.fourohfourfix-content-selector[data-type="' + type + '"]');
                var $suggestions = $selector.find('.selector-suggestions');

                $.post(ajaxurl, {
                    action: '404fix_get_suggestions',
                    nonce: nonce,
                    type: type
                }, function(response) {
                    if (response.success && response.data.items.length) {
                        var html = '<span class="suggestion-label"><?php echo esc_js( __( 'Quick add:', '404fix' ) ); ?></span>';
                        response.data.items.forEach(function(item) {
                            var safeTitle = escapeHtml(item.title);
                            html += '<span class="suggestion-item" data-id="' + parseInt(item.id, 10) + '" title="' + safeTitle + '">';
                            html += '<span class="dashicons dashicons-plus-alt2"></span>';
                            html += item.title.length > 25 ? escapeHtml(item.title.substring(0, 25)) + '...' : safeTitle;
                            html += '</span>';
                        });
                        $suggestions.html(html);
                    } else {
                        $suggestions.html('');
                    }
                });
            }

            // Click on suggestion
            $(document).on('click', '.selector-suggestions .suggestion-item', function() {
                var $item = $(this);
                var $selector = $item.closest('.fourohfourfix-content-selector');
                var type = $selector.data('type');
                var id = parseInt($item.data('id'));

                // Prevent double-click
                if ($item.hasClass('adding')) return;

                // Add to selected
                if (selectedItems[type].indexOf(id) === -1) {
                    // Visual feedback - show "Added!" state
                    $item.addClass('adding');
                    $item.html('<span class="dashicons dashicons-yes-alt"></span> <?php echo esc_js( __( 'Added!', '404fix' ) ); ?>');

                    selectedItems[type].push(id);
                    itemPriorities[type][id] = 'ai_decides';
                    updateSelectedDisplay(type, $selector);
                    saveSelectedItems(type);

                    // Brief delay before removing to show feedback
                    setTimeout(function() {
                        loadSuggestions(type);
                    }, 500);
                }
            });

            // Search input handler - real-time search
            $('.selector-search input').on('input', function() {
                var $selector = $(this).closest('.fourohfourfix-content-selector');
                var type = $selector.data('type');
                var query = $(this).val().trim();

                clearTimeout(searchTimeout);

                if (query.length === 0) {
                    $selector.find('.selector-results').removeClass('has-results').html('');
                    $selector.find('.selector-suggestions').show();
                    return;
                }

                // Hide suggestions when searching
                $selector.find('.selector-suggestions').hide();
                $selector.find('.selector-results').addClass('has-results').html('<div class="loading"><?php echo esc_js( __( 'Searching...', '404fix' ) ); ?></div>');

                // Fast debounce for real-time feel
                searchTimeout = setTimeout(function() {
                    searchContent(type, query, $selector);
                }, 150);
            });

            function searchContent(type, query, $selector) {
                $.post(ajaxurl, {
                    action: '404fix_search_content',
                    nonce: nonce,
                    type: type,
                    query: query
                }, function(response) {
                    var $results = $selector.find('.selector-results');
                    if (response.success && response.data.items.length) {
                        var html = '';
                        response.data.items.forEach(function(item) {
                            var isSelected = selectedItems[type].indexOf(item.id) !== -1;
                            html += '<div class="result-item' + (isSelected ? ' selected' : '') + '" data-id="' + parseInt(item.id, 10) + '">';
                            html += '<div><span class="item-title">' + escapeHtml(item.title) + '</span>';
                            if (item.price) {
                                html += '<span class="item-meta"> - ' + item.price + '</span>';
                            }
                            html += '</div>';
                            html += '<span class="dashicons dashicons-' + (isSelected ? 'yes' : 'plus-alt2') + '"></span>';
                            html += '</div>';
                        });
                        $results.html(html);
                    } else {
                        $results.html('<div class="no-results"><?php echo esc_js( __( 'No results found', '404fix' ) ); ?></div>');
                    }
                });
            }

            // Click on search result
            $(document).on('click', '.selector-results .result-item', function() {
                var $item = $(this);
                var $selector = $item.closest('.fourohfourfix-content-selector');
                var type = $selector.data('type');
                var id = parseInt($item.data('id'));

                if ($item.hasClass('selected')) {
                    // Remove
                    selectedItems[type] = selectedItems[type].filter(function(i) { return i !== id; });
                    delete itemPriorities[type][id];
                    $item.removeClass('selected').find('.dashicons').removeClass('dashicons-yes').addClass('dashicons-plus-alt2');
                } else {
                    // Add
                    selectedItems[type].push(id);
                    itemPriorities[type][id] = 'ai_decides';
                    $item.addClass('selected').find('.dashicons').removeClass('dashicons-plus-alt2').addClass('dashicons-yes');
                }

                updateSelectedDisplay(type, $selector);
                saveSelectedItems(type);
            });

            // Remove from selected items
            $(document).on('click', '.selected-item .remove-item', function(e) {
                e.stopPropagation();
                var $item = $(this).closest('.selected-item');
                var $selector = $item.closest('.fourohfourfix-content-selector');
                var type = $selector.data('type');
                var id = parseInt($item.data('id'));

                selectedItems[type] = selectedItems[type].filter(function(i) { return i !== id; });
                delete itemPriorities[type][id];
                updateSelectedDisplay(type, $selector);
                saveSelectedItems(type);

                // Update search results if visible
                $selector.find('.selector-results .result-item[data-id="' + id + '"]')
                    .removeClass('selected')
                    .find('.dashicons').removeClass('dashicons-yes').addClass('dashicons-plus-alt2');

                // Reload suggestions to include the removed item
                loadSuggestions(type);
            });

            // Change priority
            $(document).on('change', '.selected-item select', function() {
                var $item = $(this).closest('.selected-item');
                var $selector = $item.closest('.fourohfourfix-content-selector');
                var type = $selector.data('type');
                var id = parseInt($item.data('id'));
                var priority = $(this).val();

                itemPriorities[type][id] = priority;
                $item.toggleClass('must-show', priority === 'must_show');
                saveSelectedItems(type);
            });

            function loadSelectedItems(type) {
                var $selector = $('.fourohfourfix-content-selector[data-type="' + type + '"]');

                $.post(ajaxurl, {
                    action: '404fix_get_selected_items',
                    nonce: nonce,
                    type: type
                }, function(response) {
                    if (response.success) {
                        selectedItems[type] = response.data.ids || [];
                        itemPriorities[type] = response.data.priorities || {};
                        updateSelectedDisplay(type, $selector, response.data.items);
                    }
                });
            }

            function updateSelectedDisplay(type, $selector, items) {
                var $container = $selector.find('.selected-items');
                $container.attr('data-empty-text', '<?php echo esc_js( __( 'No items selected', '404fix' ) ); ?>');

                if (!items) {
                    // We need to fetch item details
                    if (selectedItems[type].length === 0) {
                        $container.html('');
                        $selector.find('.selected-count').text('0');
                        return;
                    }

                    $.post(ajaxurl, {
                        action: '404fix_get_selected_items',
                        nonce: nonce,
                        type: type,
                        ids: selectedItems[type]
                    }, function(response) {
                        if (response.success) {
                            renderSelectedItems(type, $selector, response.data.items);
                        }
                    });
                } else {
                    renderSelectedItems(type, $selector, items);
                }
            }

            function renderSelectedItems(type, $selector, items) {
                var $container = $selector.find('.selected-items');
                var html = '';

                items.forEach(function(item) {
                    var priority = itemPriorities[type][item.id] || 'ai_decides';
                    html += '<div class="selected-item' + (priority === 'must_show' ? ' must-show' : '') + '" data-id="' + parseInt(item.id, 10) + '">';
                    html += '<span class="item-title">' + escapeHtml(item.title) + '</span>';
                    html += '<select>';
                    html += '<option value="ai_decides"' + (priority === 'ai_decides' ? ' selected' : '') + '><?php echo esc_js( __( 'AI Decides', '404fix' ) ); ?></option>';
                    html += '<option value="must_show"' + (priority === 'must_show' ? ' selected' : '') + '><?php echo esc_js( __( 'Must Show', '404fix' ) ); ?></option>';
                    html += '</select>';
                    html += '<span class="remove-item dashicons dashicons-no-alt"></span>';
                    html += '</div>';
                });

                $container.html(html);
                $selector.find('.selected-count').text(items.length);
            }

            function saveSelectedItems(type) {
                $.post(ajaxurl, {
                    action: '404fix_save_selected_items',
                    nonce: nonce,
                    type: type,
                    ids: selectedItems[type],
                    priorities: itemPriorities[type]
                });
            }
        });
        </script>
        <?php
    }

    /**
     * Save settings
     *
     * Checkbox fields are only zeroed when absent from POST if the tab that
     * renders them was actually submitted — otherwise saving from another tab
     * (e.g. the AI Provider tab right after pasting an API key) would silently
     * disable the entire response flow.
     *
     * @return array Human-readable warnings about values that were adjusted
     *               during sanitization (e.g. clamped rate limits).
     */
    private static function save_settings() {
        $warnings = array();

        // Which tab was submitted (hidden field in the settings form).
        $submitted_tab = isset( $_POST['404fix_settings_tab'] ) ? sanitize_key( wp_unslash( $_POST['404fix_settings_tab'] ) ) : '';

        // Checkbox field => tab that renders it. An unchecked checkbox is only
        // written as 0 when its own tab was the one submitted.
        $checkbox_tabs = array(
            '404fix_integrate_content'   => 'content',
            '404fix_async_loading'       => 'behavior',
            '404fix_redirect_enabled'    => 'behavior',
            '404fix_ai_content_enabled'  => 'behavior',
            '404fix_suggestions_enabled' => 'behavior',
            '404fix_check_url_relevance' => 'behavior',
            '404fix_cta_enabled'         => 'behavior',
        );

        $text_fields = array(
            '404fix_site_language',
            '404fix_content_length',
            '404fix_ai_tone',
            '404fix_hero_bg_type',
            '404fix_auto_approve_seo',
            '404fix_fallback_action',
            '404fix_ai_model',
            '404fix_cta_text',
            '404fix_loading_indicator_text',
            '404fix_ai_disclaimer',
        );

        $textarea_fields = array(
            '404fix_site_context',
            '404fix_ai_custom_instructions',
            '404fix_loading_text',
        );

        $int_fields = array(
            '404fix_integrate_content',
            '404fix_async_loading',
            '404fix_hero_bg_image_id',
            '404fix_cover_image_id',
            '404fix_redirect_threshold',
            '404fix_suggestions_threshold',
            '404fix_cta_enabled',
        );

        $url_fields = array(
            '404fix_hero_bg_url',
            '404fix_fallback_redirect_url',
            '404fix_cta_url',
        );

        foreach ( $text_fields as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                update_option( $field, sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) );
            }
        }

        foreach ( $textarea_fields as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                update_option( $field, sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) ) );
            }
        }

        foreach ( $int_fields as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                update_option( $field, absint( $_POST[ $field ] ) );
            } elseif ( isset( $checkbox_tabs[ $field ] ) && $checkbox_tabs[ $field ] === $submitted_tab ) {
                // Unchecked checkbox on the tab that renders it.
                update_option( $field, 0 );
            }
        }

        foreach ( $url_fields as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                update_option( $field, esc_url_raw( wp_unslash( $_POST[ $field ] ) ) );
            }
        }

        // Custom provider base URL: restricted to http/https with a host
        // (internal/LAN hosts are allowed by design for local LLM servers).
        if ( isset( $_POST['404fix_ai_base_url'] ) ) {
            update_option( '404fix_ai_base_url', FourOhFourFix_AI_Provider::sanitize_base_url( wp_unslash( $_POST['404fix_ai_base_url'] ) ) );
        }

        // AI provider (whitelisted)
        if ( isset( $_POST['404fix_ai_provider'] ) ) {
            update_option( '404fix_ai_provider', self::sanitize_ai_provider( wp_unslash( $_POST['404fix_ai_provider'] ) ) );
        }

        // Cover image mode (whitelisted)
        if ( isset( $_POST['404fix_cover_image_mode'] ) ) {
            update_option( '404fix_cover_image_mode', self::sanitize_cover_image_mode( wp_unslash( $_POST['404fix_cover_image_mode'] ) ) );
        }

        // API key — empty or unchanged mask keeps the stored key; a new value
        // is encrypted before storage (see sanitize_api_key()).
        if ( isset( $_POST['404fix_api_key'] ) ) {
            $sanitized_key = self::sanitize_api_key( wp_unslash( $_POST['404fix_api_key'] ) );
            update_option( '404fix_api_key', $sanitized_key );
        }

        // Response types settings (checkboxes on the Behavior tab). Only treat
        // absence from POST as "unchecked" when that tab was submitted.
        $checkbox_fields = array(
            '404fix_redirect_enabled',
            '404fix_ai_content_enabled',
            '404fix_suggestions_enabled',
            '404fix_check_url_relevance',
        );
        foreach ( $checkbox_fields as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                update_option( $field, 1 );
            } elseif ( isset( $checkbox_tabs[ $field ] ) && $checkbox_tabs[ $field ] === $submitted_tab ) {
                update_option( $field, 0 );
            }
        }

        // Response types order
        if ( isset( $_POST['404fix_response_types_order'] ) ) {
            $order = self::sanitize_response_types_order( wp_unslash( $_POST['404fix_response_types_order'] ) );
            update_option( '404fix_response_types_order', $order );
        }

        // Redirect threshold
        if ( isset( $_POST['404fix_redirect_threshold'] ) ) {
            $threshold = absint( $_POST['404fix_redirect_threshold'] );
            $threshold = max( 80, min( 100, $threshold ) ); // Clamp between 80-100
            update_option( '404fix_redirect_threshold', $threshold );
        }

        // Rate limits (per IP). Out-of-range values are clamped and the
        // adjustment is reported back to the user instead of happening silently.
        $rate_limit_fields = array(
            '404fix_rate_limit_minute' => array( 1, 100, __( 'Requests per minute', '404fix' ) ),
            '404fix_rate_limit_hour'   => array( 1, 1000, __( 'Requests per hour', '404fix' ) ),
            '404fix_rate_limit_day'    => array( 1, 10000, __( 'Requests per day', '404fix' ) ),
            '404fix_block_duration'    => array( 5, 1440, __( 'Block duration (minutes)', '404fix' ) ),
        );
        foreach ( $rate_limit_fields as $field => $range ) {
            if ( isset( $_POST[ $field ] ) ) {
                $submitted = absint( $_POST[ $field ] );
                $value     = max( $range[0], min( $range[1], $submitted ) );
                if ( $value !== $submitted ) {
                    $warnings[] = sprintf(
                        /* translators: 1: setting label, 2: submitted value, 3: adjusted value, 4: minimum allowed, 5: maximum allowed */
                        __( '%1$s was adjusted from %2$d to %3$d (allowed range: %4$d–%5$d).', '404fix' ),
                        $range[2],
                        $submitted,
                        $value,
                        $range[0],
                        $range[1]
                    );
                }
                update_option( $field, $value );
            }
        }

        // Site-wide daily cap (0 = unlimited)
        if ( isset( $_POST['404fix_global_daily_limit'] ) ) {
            $value = absint( $_POST['404fix_global_daily_limit'] );
            update_option( '404fix_global_daily_limit', min( 1000000, $value ) );
        }

        FourOhFourFix_Fuzzy_Matcher::clear_cache();

        return $warnings;
    }

    /**
     * AJAX: Search content
     */
    public static function ajax_search_content() {
        check_ajax_referer( '404fix_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $type  = sanitize_text_field( $_POST['type'] ?? '' );
        $query = sanitize_text_field( $_POST['query'] ?? '' );

        if ( ! $type ) {
            wp_send_json_error( 'Missing type' );
        }

        // Allow empty query to return recent items
        if ( empty( $query ) ) {
            $query = '';
        }

        $items = array();

        switch ( $type ) {
            case 'products':
                if ( class_exists( 'WooCommerce' ) ) {
                    $products = wc_get_products( array(
                        'limit'  => 20,
                        'status' => 'publish',
                        's'      => $query,
                    ) );
                    foreach ( $products as $product ) {
                        $items[] = array(
                            'id'    => $product->get_id(),
                            'title' => $product->get_name(),
                            'price' => $product->get_price_html(),
                        );
                    }
                }
                break;

            case 'posts':
                $posts = get_posts( array(
                    'posts_per_page' => 20,
                    'post_status'    => 'publish',
                    's'              => $query,
                ) );
                foreach ( $posts as $post ) {
                    $items[] = array(
                        'id'    => $post->ID,
                        'title' => $post->post_title,
                    );
                }
                break;

            case 'pages':
                $pages = get_posts( array(
                    'post_type'      => 'page',
                    'posts_per_page' => 20,
                    'post_status'    => 'publish',
                    's'              => $query,
                ) );
                foreach ( $pages as $page ) {
                    $items[] = array(
                        'id'    => $page->ID,
                        'title' => $page->post_title,
                    );
                }
                break;
        }

        wp_send_json_success( array( 'items' => $items ) );
    }

    /**
     * Fixed map of content type => priorities option name. Also serves as the
     * whitelist of valid content types (never build option names from raw
     * user input).
     *
     * @return array
     */
    private static function get_priorities_option_map() {
        return array(
            'products' => '404fix_product_priorities',
            'posts'    => '404fix_post_priorities',
            'pages'    => '404fix_page_priorities',
        );
    }

    /**
     * AJAX: Get selected items
     */
    public static function ajax_get_selected_items() {
        check_ajax_referer( '404fix_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $type          = sanitize_text_field( $_POST['type'] ?? '' );
        $option_map    = self::get_priorities_option_map();

        if ( ! isset( $option_map[ $type ] ) ) {
            wp_send_json_error( 'Invalid type' );
        }

        $ids        = get_option( '404fix_selected_' . $type, array() );
        $priorities = get_option( $option_map[ $type ], array() );

        $items = array();

        switch ( $type ) {
            case 'products':
                if ( class_exists( 'WooCommerce' ) && ! empty( $ids ) ) {
                    foreach ( $ids as $id ) {
                        $product = wc_get_product( $id );
                        if ( $product ) {
                            $items[] = array(
                                'id'    => $id,
                                'title' => $product->get_name(),
                            );
                        }
                    }
                }
                break;

            case 'posts':
            case 'pages':
                if ( ! empty( $ids ) ) {
                    foreach ( $ids as $id ) {
                        $post = get_post( $id );
                        if ( $post && $post->post_status === 'publish' ) {
                            $items[] = array(
                                'id'    => $id,
                                'title' => $post->post_title,
                            );
                        }
                    }
                }
                break;
        }

        wp_send_json_success( array(
            'ids'        => $ids,
            'priorities' => $priorities,
            'items'      => $items,
        ) );
    }

    /**
     * AJAX: Save selected items (no selection limits — everything is unlocked)
     */
    public static function ajax_save_selected_items() {
        check_ajax_referer( '404fix_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $type       = sanitize_text_field( $_POST['type'] ?? '' );
        $ids        = isset( $_POST['ids'] ) ? array_map( 'absint', (array) $_POST['ids'] ) : array();
        $priorities = isset( $_POST['priorities'] ) ? (array) $_POST['priorities'] : array();
        $option_map = self::get_priorities_option_map();

        if ( ! isset( $option_map[ $type ] ) ) {
            wp_send_json_error( 'Invalid type' );
        }

        // Sanitize priorities
        $clean_priorities = array();
        foreach ( $priorities as $id => $priority ) {
            $clean_priorities[ absint( $id ) ] = in_array( $priority, array( 'must_show', 'ai_decides' ), true ) ? $priority : 'ai_decides';
        }

        update_option( '404fix_selected_' . $type, $ids );
        update_option( $option_map[ $type ], $clean_priorities );

        wp_send_json_success();
    }

    /**
     * AJAX: Get content suggestions (recent items not yet selected)
     */
    public static function ajax_get_suggestions() {
        check_ajax_referer( '404fix_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $type = sanitize_text_field( $_POST['type'] ?? '' );

        if ( ! isset( self::get_priorities_option_map()[ $type ] ) ) {
            wp_send_json_error( 'Invalid type' );
        }

        // Get already selected items to exclude them
        $selected_ids = get_option( '404fix_selected_' . $type, array() );

        $items = array();

        switch ( $type ) {
            case 'products':
                if ( class_exists( 'WooCommerce' ) ) {
                    $products = wc_get_products( array(
                        'limit'   => 10,
                        'status'  => 'publish',
                        'orderby' => 'date',
                        'order'   => 'DESC',
                        'exclude' => $selected_ids,
                    ) );
                    foreach ( $products as $product ) {
                        $items[] = array(
                            'id'    => $product->get_id(),
                            'title' => $product->get_name(),
                            'price' => $product->get_price_html(),
                        );
                        if ( count( $items ) >= 3 ) break;
                    }
                }
                break;

            case 'posts':
                $posts = get_posts( array(
                    'posts_per_page' => 10,
                    'post_status'    => 'publish',
                    'orderby'        => 'date',
                    'order'          => 'DESC',
                    'exclude'        => $selected_ids,
                ) );
                foreach ( $posts as $post ) {
                    $items[] = array(
                        'id'    => $post->ID,
                        'title' => $post->post_title,
                    );
                    if ( count( $items ) >= 3 ) break;
                }
                break;

            case 'pages':
                $pages = get_posts( array(
                    'post_type'      => 'page',
                    'posts_per_page' => 10,
                    'post_status'    => 'publish',
                    'orderby'        => 'menu_order date',
                    'order'          => 'ASC',
                    'exclude'        => array_merge( $selected_ids, array( get_option( 'page_on_front' ) ) ),
                ) );
                foreach ( $pages as $page ) {
                    $items[] = array(
                        'id'    => $page->ID,
                        'title' => $page->post_title,
                    );
                    if ( count( $items ) >= 3 ) break;
                }
                break;
        }

        wp_send_json_success( array( 'items' => $items ) );
    }

    /**
     * AJAX: Auto-save individual setting
     */
    public static function ajax_auto_save_setting() {
        check_ajax_referer( '404fix_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $field = sanitize_text_field( $_POST['field'] ?? '' );
        $value = $_POST['value'] ?? '';

        if ( empty( $field ) ) {
            wp_send_json_error( 'Missing field' );
        }

        // Whitelist of allowed fields
        $allowed_fields = array(
            '404fix_integrate_content',
            '404fix_async_loading',
            '404fix_site_language',
            '404fix_content_length',
            '404fix_ai_tone',
            '404fix_ai_writing_style',
            '404fix_ai_emoji_usage',
            '404fix_ai_cta_style',
            '404fix_redirect_enabled',
            '404fix_redirect_threshold',
            '404fix_ai_content_enabled',
            '404fix_suggestions_enabled',
            '404fix_suggestions_threshold',
            '404fix_fallback_action',
            '404fix_fallback_redirect_url',
            '404fix_hero_bg_type',
            '404fix_hero_bg_url',
            '404fix_cover_image_mode',
            '404fix_cover_image_id',
            '404fix_cta_enabled',
            '404fix_cta_text',
            '404fix_cta_url',
            '404fix_loading_text',
            '404fix_loading_indicator_text',
            '404fix_ai_disclaimer',
        );

        if ( ! in_array( $field, $allowed_fields, true ) ) {
            wp_send_json_error( 'Field not allowed' );
        }

        // Sanitize based on field type
        $int_fields = array( '404fix_integrate_content', '404fix_async_loading', '404fix_redirect_threshold', '404fix_suggestions_threshold', '404fix_cover_image_id', '404fix_redirect_enabled', '404fix_ai_content_enabled', '404fix_suggestions_enabled', '404fix_cta_enabled' );
        $url_fields = array( '404fix_fallback_redirect_url', '404fix_hero_bg_url', '404fix_cta_url' );

        if ( '404fix_cover_image_mode' === $field ) {
            $value = self::sanitize_cover_image_mode( wp_unslash( $value ) );
        } elseif ( in_array( $field, $int_fields, true ) ) {
            $value = absint( $value );
        } elseif ( in_array( $field, $url_fields, true ) ) {
            $value = esc_url_raw( wp_unslash( $value ) );
        } elseif ( '404fix_loading_text' === $field ) {
            $value = sanitize_textarea_field( wp_unslash( $value ) );
        } else {
            $value = sanitize_text_field( wp_unslash( $value ) );
        }

        update_option( $field, $value );
        wp_send_json_success();
    }

}
