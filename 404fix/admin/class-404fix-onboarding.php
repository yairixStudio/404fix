<?php
/**
 * Onboarding Wizard
 *
 * Guides the site owner through the initial 404Fix setup:
 * Welcome → AI Provider + API key → Site Context → Content Selection → Display Mode → Done.
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class FourOhFourFix_Onboarding
 */
class FourOhFourFix_Onboarding {

    /**
     * Render onboarding wizard
     */
    public static function render() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation parameter.
        $current_step = isset( $_GET['step'] ) ? absint( $_GET['step'] ) : 0;

        $has_api_key = ! empty( get_option( '404fix_api_key', '' ) );

        // If no step specified, auto-determine starting step based on progress.
        if ( 0 === $current_step ) {
            $current_step = $has_api_key ? 3 : 1;
        }

        // Ensure step is valid.
        $current_step = max( 1, min( 5, $current_step ) );

        // Steps beyond the AI Provider step require a configured API key.
        $max_accessible_step = $has_api_key ? 5 : 2;
        if ( $current_step > $max_accessible_step ) {
            $current_step = $max_accessible_step;
        }
        ?>
        <div class="wrap fourohfourfix-onboarding">
            <div class="fourohfourfix-onboarding-container">
                <div class="fourohfourfix-onboarding-header">
                    <h1><?php esc_html_e( 'Welcome to 404Fix', '404fix' ); ?></h1>
                    <p><?php esc_html_e( 'Let\'s set up your intelligent 404 page system in just a few steps.', '404fix' ); ?></p>
                </div>

                <div class="fourohfourfix-onboarding-progress">
                    <?php
                    $steps = array(
                        1 => __( 'Welcome', '404fix' ),
                        2 => __( 'AI Provider', '404fix' ),
                        3 => __( 'Site Context', '404fix' ),
                        4 => __( 'Content', '404fix' ),
                        5 => __( 'Display Mode', '404fix' ),
                    );
                    foreach ( $steps as $step_num => $step_label ) :
                        $is_active    = $current_step >= $step_num;
                        $is_completed = $current_step > $step_num;
                        $is_clickable = $step_num <= $max_accessible_step && $step_num !== $current_step;
                        $step_url     = admin_url( 'admin.php?page=404fix&step=' . $step_num );
                    ?>
                    <div class="fourohfourfix-progress-step <?php echo $is_active ? 'active' : ''; ?> <?php echo $is_completed ? 'completed' : ''; ?> <?php echo $is_clickable ? 'clickable' : ''; ?>"
                         data-step="<?php echo absint( $step_num ); ?>"
                         <?php if ( $is_clickable ) : ?>
                         onclick="window.location.href='<?php echo esc_js( $step_url ); ?>'"
                         <?php endif; ?>>
                        <span class="step-number"><?php echo absint( $step_num ); ?></span>
                        <span class="step-label"><?php echo esc_html( $step_label ); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="fourohfourfix-onboarding-content">
                    <?php
                    switch ( $current_step ) {
                        case 1:
                            self::render_step_welcome();
                            break;
                        case 2:
                            self::render_step_provider();
                            break;
                        case 3:
                            self::render_step_context();
                            break;
                        case 4:
                            self::render_step_content();
                            break;
                        case 5:
                            self::render_step_display();
                            break;
                        default:
                            self::render_step_welcome();
                    }
                    ?>
                </div>
            </div>
        </div>

        <style>
            .fourohfourfix-onboarding {
                max-width: 800px;
                margin: 40px auto;
            }
            .fourohfourfix-onboarding-container {
                background: #fff;
                border-radius: 8px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                padding: 40px;
            }
            .fourohfourfix-onboarding-header {
                text-align: center;
                margin-bottom: 40px;
            }
            .fourohfourfix-onboarding-header h1 {
                font-size: 28px;
                margin-bottom: 10px;
            }
            .fourohfourfix-onboarding-header p {
                color: #666;
                font-size: 16px;
            }
            .fourohfourfix-onboarding-progress {
                display: flex;
                justify-content: space-between;
                margin-bottom: 40px;
                position: relative;
            }
            .fourohfourfix-onboarding-progress::before {
                content: '';
                position: absolute;
                top: 20px;
                left: 10%;
                right: 10%;
                height: 2px;
                background: #ddd;
                z-index: 0;
            }
            .fourohfourfix-progress-step {
                display: flex;
                flex-direction: column;
                align-items: center;
                position: relative;
                z-index: 1;
            }
            .fourohfourfix-progress-step .step-number {
                width: 40px;
                height: 40px;
                border-radius: 50%;
                background: #ddd;
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: bold;
                margin-bottom: 8px;
                color: #666;
            }
            .fourohfourfix-progress-step.active .step-number {
                background: #2271b1;
                color: #fff;
            }
            .fourohfourfix-progress-step.completed .step-number {
                background: #00a32a;
                color: #fff;
            }
            .fourohfourfix-progress-step .step-label {
                font-size: 12px;
                color: #666;
            }
            .fourohfourfix-progress-step.clickable {
                cursor: pointer;
            }
            .fourohfourfix-progress-step.clickable:hover .step-number {
                transform: scale(1.1);
                box-shadow: 0 2px 8px rgba(0,0,0,0.2);
            }
            .fourohfourfix-progress-step .step-number {
                transition: transform 0.2s, box-shadow 0.2s;
            }
            .fourohfourfix-onboarding-content {
                min-height: 300px;
            }
            .fourohfourfix-step-section {
                margin-bottom: 30px;
            }
            .fourohfourfix-step-section h2 {
                font-size: 20px;
                margin-bottom: 15px;
            }
            .fourohfourfix-step-section p {
                color: #666;
                margin-bottom: 20px;
            }
            .fourohfourfix-step-actions {
                display: flex;
                justify-content: space-between;
                margin-top: 30px;
                padding-top: 20px;
                border-top: 1px solid #eee;
            }
            .fourohfourfix-option-cards {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 20px;
                margin: 20px 0;
            }
            .fourohfourfix-option-card {
                border: 2px solid #ddd;
                border-radius: 8px;
                padding: 20px;
                cursor: pointer;
                transition: all 0.2s;
            }
            .fourohfourfix-option-card:hover {
                border-color: #2271b1;
            }
            .fourohfourfix-option-card.selected {
                border-color: #2271b1;
                background: #f0f6fc;
            }
            .fourohfourfix-option-card h3 {
                margin: 0 0 10px;
            }
            .fourohfourfix-option-card p {
                margin: 0;
                font-size: 13px;
            }
            .fourohfourfix-field-group {
                margin-bottom: 20px;
            }
            .fourohfourfix-field-group label {
                display: block;
                font-weight: 600;
                margin-bottom: 5px;
            }
            .fourohfourfix-field-group input[type="text"],
            .fourohfourfix-field-group input[type="password"],
            .fourohfourfix-field-group textarea {
                width: 100%;
            }
            .fourohfourfix-field-group .description {
                font-size: 13px;
                color: #666;
                margin-top: 5px;
            }
            .fourohfourfix-welcome-list {
                margin: 0 0 20px;
                padding: 0;
                list-style: none;
            }
            .fourohfourfix-welcome-list li {
                display: flex;
                align-items: flex-start;
                gap: 8px;
                margin-bottom: 10px;
                color: #3c434a;
            }
            .fourohfourfix-welcome-list li .dashicons {
                color: #00a32a;
                flex-shrink: 0;
            }
            .fourohfourfix-onboarding-done {
                text-align: center;
                padding: 30px 0;
            }
            .fourohfourfix-onboarding-done .dashicons {
                font-size: 64px;
                width: 64px;
                height: 64px;
                color: #00a32a;
                margin-bottom: 15px;
            }
            @keyframes fourohfourfix-spin {
                from { transform: rotate(0deg); }
                to { transform: rotate(360deg); }
            }
            .fourohfourfix-onboarding .dashicons.spin {
                display: inline-block;
                animation: fourohfourfix-spin 1s linear infinite;
            }
        </style>
        <?php
    }

    /**
     * Step 1: Welcome
     */
    private static function render_step_welcome() {
        ?>
        <div class="fourohfourfix-step-section">
            <h2><?php esc_html_e( 'Turn 404 errors into helpful pages', '404fix' ); ?></h2>
            <p><?php esc_html_e( '404Fix replaces dead-end "page not found" errors with helpful, AI-generated pages that guide visitors to your real content. Here\'s what we\'ll set up:', '404fix' ); ?></p>

            <ul class="fourohfourfix-welcome-list">
                <li>
                    <span class="dashicons dashicons-yes"></span>
                    <span><?php esc_html_e( 'Connect your own AI provider — OpenAI, Anthropic Claude, Google Gemini, or any OpenAI-compatible API.', '404fix' ); ?></span>
                </li>
                <li>
                    <span class="dashicons dashicons-yes"></span>
                    <span><?php esc_html_e( 'Describe your site so the AI understands your audience and offering.', '404fix' ); ?></span>
                </li>
                <li>
                    <span class="dashicons dashicons-yes"></span>
                    <span><?php esc_html_e( 'Pick the products, posts and pages worth recommending to lost visitors.', '404fix' ); ?></span>
                </li>
                <li>
                    <span class="dashicons dashicons-yes"></span>
                    <span><?php esc_html_e( 'Choose how generated pages should look on your site.', '404fix' ); ?></span>
                </li>
            </ul>

            <p>
                <?php esc_html_e( 'You\'ll need an API key from your chosen AI provider. Your key is stored encrypted on this site, and all AI requests go directly from your server to the provider — no middleman, no telemetry.', '404fix' ); ?>
            </p>
        </div>

        <div class="fourohfourfix-step-actions">
            <span></span>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=404fix&step=2' ) ); ?>" class="button button-primary button-hero">
                <?php esc_html_e( 'Get Started', '404fix' ); ?>
            </a>
        </div>
        <?php
    }

    /**
     * Step 2: AI Provider + API key
     */
    private static function render_step_provider() {
        $provider = get_option( '404fix_ai_provider', 'openai' );
        if ( ! in_array( $provider, array( 'openai', 'anthropic', 'gemini', 'custom' ), true ) ) {
            $provider = 'openai';
        }
        $model    = get_option( '404fix_ai_model', '' );
        $base_url = get_option( '404fix_ai_base_url', '' );
        $has_key  = ! empty( get_option( '404fix_api_key', '' ) );

        // Build a safe display mask (first 3 + last 4 characters) — never echo the stored key.
        $key_placeholder = '';
        if ( $has_key && class_exists( 'FourOhFourFix_Crypto' ) ) {
            $plain_key = FourOhFourFix_Crypto::decrypt( get_option( '404fix_api_key', '' ) );
            if ( is_string( $plain_key ) && strlen( $plain_key ) > 8 ) {
                $key_placeholder = substr( $plain_key, 0, 3 ) . '…' . substr( $plain_key, -4 );
            }
            unset( $plain_key );
        }
        if ( $has_key && '' === $key_placeholder ) {
            $key_placeholder = __( 'Key saved — leave blank to keep it', '404fix' );
        }
        ?>
        <form method="post" action="" id="fourohfourfix-step-2-form">
            <?php wp_nonce_field( '404fix_onboarding', '404fix_onboarding_nonce' ); ?>
            <input type="hidden" name="step" value="2">

            <div class="fourohfourfix-step-section">
                <h2><?php esc_html_e( 'AI Provider', '404fix' ); ?></h2>
                <p><?php esc_html_e( 'Choose the AI provider 404Fix should use and enter your API key. Requests are sent directly from your server to the provider.', '404fix' ); ?></p>

                <div class="fourohfourfix-field-group">
                    <label for="ai_provider"><?php esc_html_e( 'Provider', '404fix' ); ?></label>
                    <select id="ai_provider" name="ai_provider">
                        <option value="openai" <?php selected( $provider, 'openai' ); ?>><?php esc_html_e( 'OpenAI', '404fix' ); ?></option>
                        <option value="anthropic" <?php selected( $provider, 'anthropic' ); ?>><?php esc_html_e( 'Anthropic Claude', '404fix' ); ?></option>
                        <option value="gemini" <?php selected( $provider, 'gemini' ); ?>><?php esc_html_e( 'Google Gemini', '404fix' ); ?></option>
                        <option value="custom" <?php selected( $provider, 'custom' ); ?>><?php esc_html_e( 'Custom (OpenAI-compatible)', '404fix' ); ?></option>
                    </select>
                </div>

                <div class="fourohfourfix-field-group">
                    <label for="api_key" id="api-key-label"><?php esc_html_e( 'API Key', '404fix' ); ?></label>
                    <input type="password" id="api_key" name="api_key" value="" class="regular-text" autocomplete="off"
                        placeholder="<?php echo esc_attr( $key_placeholder ); ?>">
                    <p class="description" id="api-key-help">
                        <?php esc_html_e( 'Get your API key from', '404fix' ); ?>
                        <a href="#" id="api-key-link" target="_blank" rel="noopener noreferrer"></a>.
                        <?php if ( $has_key ) : ?>
                            <?php esc_html_e( 'A key is already saved — leave the field blank to keep it.', '404fix' ); ?>
                        <?php endif; ?>
                    </p>
                </div>

                <div class="fourohfourfix-field-group">
                    <label for="ai_model"><?php esc_html_e( 'Model (Optional)', '404fix' ); ?></label>
                    <input type="text" id="ai_model" name="ai_model" value="<?php echo esc_attr( $model ); ?>" class="regular-text"
                        placeholder="<?php esc_attr_e( 'Leave blank for the provider default', '404fix' ); ?>">
                </div>

                <div class="fourohfourfix-field-group" id="base-url-row" style="<?php echo 'custom' !== $provider ? 'display:none;' : ''; ?>">
                    <label for="ai_base_url"><?php esc_html_e( 'Base URL', '404fix' ); ?></label>
                    <input type="text" id="ai_base_url" name="ai_base_url" value="<?php echo esc_attr( $base_url ); ?>" class="regular-text"
                        placeholder="https://example.com/v1">
                    <p class="description"><?php esc_html_e( 'The OpenAI-compatible endpoint of your provider (Ollama, LM Studio, OpenRouter, etc.).', '404fix' ); ?></p>
                </div>

                <p>
                    <button type="button" class="button" id="test-api-key"><?php esc_html_e( 'Test API Key', '404fix' ); ?></button>
                </p>

                <div id="api-status" style="display: none; margin-top: 15px;"></div>
            </div>

            <div class="fourohfourfix-step-actions">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=404fix&step=1' ) ); ?>" class="button"><?php esc_html_e( 'Back', '404fix' ); ?></a>
                <button type="submit" class="button button-primary"><?php esc_html_e( 'Continue', '404fix' ); ?></button>
            </div>
        </form>

        <script>
        jQuery(document).ready(function($) {
            var nextStepUrl = '<?php echo esc_url( admin_url( 'admin.php?page=404fix&step=3' ) ); ?>';
            var nonce = '<?php echo esc_js( wp_create_nonce( '404fix_nonce' ) ); ?>';
            var hasStoredKey = <?php echo $has_key ? 'true' : 'false'; ?>;

            var providerInfo = {
                openai: {
                    label: '<?php echo esc_js( __( 'OpenAI API Key', '404fix' ) ); ?>',
                    url: 'https://platform.openai.com/api-keys',
                    urlLabel: 'platform.openai.com'
                },
                anthropic: {
                    label: '<?php echo esc_js( __( 'Anthropic API Key', '404fix' ) ); ?>',
                    url: 'https://console.anthropic.com/settings/keys',
                    urlLabel: 'console.anthropic.com'
                },
                gemini: {
                    label: '<?php echo esc_js( __( 'Google Gemini API Key', '404fix' ) ); ?>',
                    url: 'https://aistudio.google.com/app/apikey',
                    urlLabel: 'aistudio.google.com'
                },
                custom: {
                    label: '<?php echo esc_js( __( 'API Key', '404fix' ) ); ?>',
                    url: '',
                    urlLabel: ''
                }
            };

            function escapeHtml(text) {
                var div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            function showStatus(message, color) {
                $('#api-status').html('<p style="color: ' + color + ';">' + escapeHtml(message) + '</p>').show();
            }

            $('#ai_provider').on('change', function() {
                var info = providerInfo[$(this).val()] || providerInfo.custom;
                $('#api-key-label').text(info.label);
                if (info.url) {
                    $('#api-key-link').attr('href', info.url).text(info.urlLabel);
                    $('#api-key-help').show();
                } else {
                    $('#api-key-help').hide();
                }
                $('#base-url-row').toggle($(this).val() === 'custom');
            }).trigger('change');

            function saveProviderSettings() {
                return $.post(ajaxurl, {
                    action: '404fix_save_ai_settings',
                    nonce: nonce,
                    provider: $('#ai_provider').val(),
                    api_key: $('#api_key').val(),
                    model: $('#ai_model').val(),
                    base_url: $('#ai_base_url').val()
                });
            }

            function errorMessage(response, fallback) {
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

            $('#test-api-key').on('click', function() {
                var $btn = $(this);

                if (!$('#api_key').val().trim() && !hasStoredKey) {
                    showStatus('<?php echo esc_js( __( 'Please enter your API key first.', '404fix' ) ); ?>', '#d63638');
                    return;
                }

                $btn.prop('disabled', true);
                showStatus('<?php echo esc_js( __( 'Saving settings and testing key...', '404fix' ) ); ?>', '#666');

                saveProviderSettings().done(function(saveResponse) {
                    if (!saveResponse || !saveResponse.success) {
                        showStatus(errorMessage(saveResponse, '<?php echo esc_js( __( 'Could not save settings. Please try again.', '404fix' ) ); ?>'), '#d63638');
                        $btn.prop('disabled', false);
                        return;
                    }
                    hasStoredKey = true;
                    $('#api_key').val('');

                    $.post(ajaxurl, {
                        action: '404fix_test_api_key',
                        nonce: nonce
                    }).done(function(response) {
                        if (response && response.success) {
                            showStatus('<?php echo esc_js( __( 'API key is valid! You\'re good to go.', '404fix' ) ); ?>', '#00a32a');
                        } else {
                            showStatus(errorMessage(response, '<?php echo esc_js( __( 'API key test failed. Please check the key and provider.', '404fix' ) ); ?>'), '#d63638');
                        }
                    }).fail(function() {
                        showStatus('<?php echo esc_js( __( 'Connection error while testing the key. Please try again.', '404fix' ) ); ?>', '#d63638');
                    }).always(function() {
                        $btn.prop('disabled', false);
                    });
                }).fail(function() {
                    showStatus('<?php echo esc_js( __( 'Connection error. Please try again.', '404fix' ) ); ?>', '#d63638');
                    $btn.prop('disabled', false);
                });
            });

            $('#fourohfourfix-step-2-form').on('submit', function(e) {
                e.preventDefault();
                var $submitBtn = $(this).find('button[type="submit"]');

                if (!$('#api_key').val().trim() && !hasStoredKey) {
                    showStatus('<?php echo esc_js( __( 'Please enter your API key.', '404fix' ) ); ?>', '#d63638');
                    return false;
                }

                $submitBtn.prop('disabled', true).text('<?php echo esc_js( __( 'Saving...', '404fix' ) ); ?>');

                saveProviderSettings().done(function(response) {
                    if (response && response.success) {
                        window.location.href = nextStepUrl;
                    } else {
                        showStatus(errorMessage(response, '<?php echo esc_js( __( 'Error saving settings', '404fix' ) ); ?>'), '#d63638');
                        $submitBtn.prop('disabled', false).text('<?php echo esc_js( __( 'Continue', '404fix' ) ); ?>');
                    }
                }).fail(function() {
                    showStatus('<?php echo esc_js( __( 'Connection error. Please try again.', '404fix' ) ); ?>', '#d63638');
                    $submitBtn.prop('disabled', false).text('<?php echo esc_js( __( 'Continue', '404fix' ) ); ?>');
                });

                return false;
            });
        });
        </script>
        <?php
    }

    /**
     * Step 3: Site Context
     */
    private static function render_step_context() {
        $site_language = get_option( '404fix_site_language', 'en' );
        $site_context  = get_option( '404fix_site_context', '' );
        $tone          = get_option( '404fix_ai_tone', '' );

        // Legacy option fallbacks (pre-2.0 installs saved these under different names).
        if ( '' === $site_context ) {
            $site_context = get_option( '404fix_site_description', '' );
        }
        if ( '' === $tone ) {
            $tone = get_option( '404fix_tone', 'friendly' );
        }

        // If still empty, use the WordPress site tagline as a starting point.
        if ( '' === $site_context ) {
            $site_context = get_bloginfo( 'description' );
        }
        ?>
        <form method="post" action="" id="fourohfourfix-step-3-form">
            <?php wp_nonce_field( '404fix_onboarding', '404fix_onboarding_nonce' ); ?>
            <input type="hidden" name="step" value="3">

            <div class="fourohfourfix-step-section">
                <h2><?php esc_html_e( 'Site Context', '404fix' ); ?></h2>
                <p><?php esc_html_e( 'Help the AI understand your website to generate better content.', '404fix' ); ?></p>

                <div class="fourohfourfix-field-group">
                    <label for="site_language"><?php esc_html_e( 'Content Language', '404fix' ); ?></label>
                    <select id="site_language" name="site_language">
                        <option value="en" <?php selected( $site_language, 'en' ); ?>><?php esc_html_e( 'English', '404fix' ); ?></option>
                        <option value="he" <?php selected( $site_language, 'he' ); ?>><?php esc_html_e( 'Hebrew', '404fix' ); ?></option>
                        <option value="ar" <?php selected( $site_language, 'ar' ); ?>><?php esc_html_e( 'Arabic', '404fix' ); ?></option>
                        <option value="ru" <?php selected( $site_language, 'ru' ); ?>><?php esc_html_e( 'Russian', '404fix' ); ?></option>
                        <option value="es" <?php selected( $site_language, 'es' ); ?>><?php esc_html_e( 'Spanish', '404fix' ); ?></option>
                        <option value="fr" <?php selected( $site_language, 'fr' ); ?>><?php esc_html_e( 'French', '404fix' ); ?></option>
                        <option value="de" <?php selected( $site_language, 'de' ); ?>><?php esc_html_e( 'German', '404fix' ); ?></option>
                    </select>
                </div>

                <div class="fourohfourfix-field-group">
                    <label for="site_context"><?php esc_html_e( 'Site Description', '404fix' ); ?></label>
                    <textarea id="site_context" name="site_context" rows="4" placeholder="<?php esc_attr_e( 'Describe your website, what you sell/offer, and your target audience...', '404fix' ); ?>"><?php echo esc_textarea( $site_context ); ?></textarea>
                    <div style="margin-top: 10px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <button type="button" id="improve-text-btn" class="button button-small">
                            <span class="dashicons dashicons-admin-generic" style="vertical-align: middle; font-size: 14px; margin-right: 3px;"></span>
                            <?php esc_html_e( 'Improve with AI', '404fix' ); ?>
                        </button>
                        <button type="button" id="site-scan-btn" class="button button-small">
                            <span class="dashicons dashicons-search" style="vertical-align: middle; font-size: 14px; margin-right: 3px;"></span>
                            <?php esc_html_e( 'Scan Site with AI', '404fix' ); ?>
                        </button>
                        <span id="ai-context-status"></span>
                    </div>
                    <p class="description" style="margin-top: 8px;">
                        <?php esc_html_e( 'This helps generate more relevant 404 page content. "Improve with AI" rewrites your draft; "Scan Site with AI" analyzes your site\'s pages and writes a description for you.', '404fix' ); ?>
                    </p>
                </div>

                <div class="fourohfourfix-field-group">
                    <label for="ai_tone"><?php esc_html_e( 'Content Tone', '404fix' ); ?></label>
                    <select id="ai_tone" name="ai_tone">
                        <option value="friendly" <?php selected( $tone, 'friendly' ); ?>><?php esc_html_e( 'Friendly & Helpful', '404fix' ); ?></option>
                        <option value="professional" <?php selected( $tone, 'professional' ); ?>><?php esc_html_e( 'Professional', '404fix' ); ?></option>
                        <option value="casual" <?php selected( $tone, 'casual' ); ?>><?php esc_html_e( 'Casual & Fun', '404fix' ); ?></option>
                        <option value="formal" <?php selected( $tone, 'formal' ); ?>><?php esc_html_e( 'Formal', '404fix' ); ?></option>
                    </select>
                </div>
            </div>

            <div class="fourohfourfix-step-actions">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=404fix&step=2' ) ); ?>" class="button"><?php esc_html_e( 'Back', '404fix' ); ?></a>
                <button type="submit" class="button button-primary"><?php esc_html_e( 'Continue', '404fix' ); ?></button>
            </div>
        </form>

        <script>
        jQuery(document).ready(function($) {
            var nextStepUrl = '<?php echo esc_url( admin_url( 'admin.php?page=404fix&step=4' ) ); ?>';
            var nonce = '<?php echo esc_js( wp_create_nonce( '404fix_nonce' ) ); ?>';

            function escapeHtml(text) {
                var div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            function setStatus(message, color) {
                $('#ai-context-status').html('<span style="color: ' + color + ';">' + escapeHtml(message) + '</span>');
            }

            function errorMessage(response, fallback) {
                if (response && response.data && typeof response.data === 'string') {
                    return response.data;
                }
                return fallback;
            }

            function setButtonLoading($btn, loading, icon, label) {
                if (loading) {
                    $btn.prop('disabled', true).html('<span class="dashicons dashicons-update spin" style="vertical-align: middle; font-size: 14px; margin-right: 3px;"></span> ' + label);
                } else {
                    $btn.prop('disabled', false).html('<span class="dashicons ' + icon + '" style="vertical-align: middle; font-size: 14px; margin-right: 3px;"></span> ' + label);
                }
            }

            // Improve with AI — rewrites the current draft locally via the configured provider.
            $('#improve-text-btn').on('click', function() {
                var $btn = $(this);
                var $textarea = $('#site_context');
                var currentText = $textarea.val().trim();
                var idleLabel = '<?php echo esc_js( __( 'Improve with AI', '404fix' ) ); ?>';

                if (!currentText) {
                    setStatus('<?php echo esc_js( __( 'Please enter a basic description first.', '404fix' ) ); ?>', '#d63638');
                    return;
                }

                setButtonLoading($btn, true, '', '<?php echo esc_js( __( 'Improving...', '404fix' ) ); ?>');
                setStatus('<?php echo esc_js( __( 'AI is improving your description...', '404fix' ) ); ?>', '#666');

                $.post(ajaxurl, {
                    action: '404fix_improve_text',
                    nonce: nonce,
                    text: currentText
                }).done(function(response) {
                    var improved = response && response.success && response.data ? (response.data.improved_text || response.data.text || '') : '';
                    if (improved) {
                        $textarea.val(improved);
                        setStatus('<?php echo esc_js( __( 'Description improved!', '404fix' ) ); ?>', '#00a32a');
                    } else {
                        setStatus(errorMessage(response, '<?php echo esc_js( __( 'Could not improve the description. Configure your AI provider in step 2 first.', '404fix' ) ); ?>'), '#d63638');
                    }
                }).fail(function() {
                    setStatus('<?php echo esc_js( __( 'Connection error. Please try again.', '404fix' ) ); ?>', '#d63638');
                }).always(function() {
                    setButtonLoading($btn, false, 'dashicons-admin-generic', idleLabel);
                });
            });

            // Site Scan — analyzes the site locally and writes a description.
            $('#site-scan-btn').on('click', function() {
                var $btn = $(this);
                var $textarea = $('#site_context');
                var idleLabel = '<?php echo esc_js( __( 'Scan Site with AI', '404fix' ) ); ?>';

                setButtonLoading($btn, true, '', '<?php echo esc_js( __( 'Scanning...', '404fix' ) ); ?>');
                setStatus('<?php echo esc_js( __( 'AI is scanning your site... this can take up to a minute.', '404fix' ) ); ?>', '#666');

                $.post(ajaxurl, {
                    action: '404fix_site_scan',
                    nonce: nonce
                }).done(function(response) {
                    var data = response && response.success ? (response.data || {}) : {};
                    var context = data.site_context || data.context || data.suggested_context || '';
                    if (context) {
                        $textarea.val(context);
                        // The engine returns detected_language / suggested_tone
                        // (keep legacy fallbacks just in case).
                        var detectedLanguage = data.detected_language || data.language || '';
                        var suggestedTone = data.suggested_tone || data.tone || '';
                        if (detectedLanguage && $('#site_language option[value="' + detectedLanguage + '"]').length) {
                            $('#site_language').val(detectedLanguage);
                        }
                        if (suggestedTone && $('#ai_tone option[value="' + suggestedTone + '"]').length) {
                            $('#ai_tone').val(suggestedTone);
                        }
                        setStatus('<?php echo esc_js( __( 'Site scanned! Review the description below.', '404fix' ) ); ?>', '#00a32a');
                    } else {
                        setStatus(errorMessage(response, '<?php echo esc_js( __( 'Site scan failed. Configure your AI provider in step 2 first.', '404fix' ) ); ?>'), '#d63638');
                    }
                }).fail(function() {
                    setStatus('<?php echo esc_js( __( 'Connection error. Please try again.', '404fix' ) ); ?>', '#d63638');
                }).always(function() {
                    setButtonLoading($btn, false, 'dashicons-search', idleLabel);
                });
            });

            $('#fourohfourfix-step-3-form').on('submit', function(e) {
                e.preventDefault();
                var $submitBtn = $(this).find('button[type="submit"]');
                $submitBtn.prop('disabled', true).text('<?php echo esc_js( __( 'Saving...', '404fix' ) ); ?>');

                $.post(ajaxurl, {
                    action: '404fix_save_context_settings',
                    nonce: nonce,
                    site_language: $('#site_language').val(),
                    site_context: $('#site_context').val(),
                    ai_tone: $('#ai_tone').val()
                }).done(function(response) {
                    if (response && response.success) {
                        window.location.href = nextStepUrl;
                    } else {
                        alert(errorMessage(response, '<?php echo esc_js( __( 'Error saving settings', '404fix' ) ); ?>'));
                        $submitBtn.prop('disabled', false).text('<?php echo esc_js( __( 'Continue', '404fix' ) ); ?>');
                    }
                }).fail(function() {
                    alert('<?php echo esc_js( __( 'Connection error. Please try again.', '404fix' ) ); ?>');
                    $submitBtn.prop('disabled', false).text('<?php echo esc_js( __( 'Continue', '404fix' ) ); ?>');
                });

                return false;
            });
        });
        </script>
        <?php
    }

    /**
     * Step 4: Content Selection
     */
    private static function render_step_content() {
        $selected_products = array_map( 'intval', (array) get_option( '404fix_selected_products', array() ) );
        $selected_posts    = array_map( 'intval', (array) get_option( '404fix_selected_posts', array() ) );
        $selected_pages    = array_map( 'intval', (array) get_option( '404fix_selected_pages', array() ) );
        $integrate_content = (int) get_option( '404fix_integrate_content', 0 );
        ?>
        <form method="post" action="" id="fourohfourfix-step-4-form">
            <?php wp_nonce_field( '404fix_onboarding', '404fix_onboarding_nonce' ); ?>
            <input type="hidden" name="step" value="4">
            <input type="hidden" name="selected_products" id="selected_products" value="<?php echo esc_attr( wp_json_encode( $selected_products ) ); ?>">
            <input type="hidden" name="selected_posts" id="selected_posts" value="<?php echo esc_attr( wp_json_encode( $selected_posts ) ); ?>">
            <input type="hidden" name="selected_pages" id="selected_pages" value="<?php echo esc_attr( wp_json_encode( $selected_pages ) ); ?>">
            <input type="hidden" name="integrate_content" id="integrate_content" value="<?php echo esc_attr( $integrate_content ); ?>">

            <div class="fourohfourfix-step-section">
                <?php
                // Use shared content selector component.
                FourOhFourFix_Content_Selector::render( array(
                    'context'     => 'onboarding',
                    'show_toggle' => true,
                ) );
                FourOhFourFix_Content_Selector::render_styles();
                FourOhFourFix_Content_Selector::render_scripts( 'onboarding' );
                ?>
            </div>

            <div class="fourohfourfix-step-actions">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=404fix&step=3' ) ); ?>" class="button"><?php esc_html_e( 'Back', '404fix' ); ?></a>
                <button type="submit" class="button button-primary"><?php esc_html_e( 'Continue', '404fix' ); ?></button>
            </div>
        </form>

        <script>
        jQuery(document).ready(function($) {
            var nextStepUrl = '<?php echo esc_url( admin_url( 'admin.php?page=404fix&step=5' ) ); ?>';

            // Update hidden field when toggle changes
            $('#integrate-content-toggle').on('change', function() {
                $('#integrate_content').val($(this).is(':checked') ? 1 : 0);
            });

            $('#fourohfourfix-step-4-form').on('submit', function(e) {
                e.preventDefault();
                var $submitBtn = $(this).find('button[type="submit"]');
                $submitBtn.prop('disabled', true).text('<?php echo esc_js( __( 'Saving...', '404fix' ) ); ?>');

                // Get values from hidden fields (populated by content selector)
                var products = $('#selected_products').val() ? JSON.parse($('#selected_products').val()) : [];
                var posts = $('#selected_posts').val() ? JSON.parse($('#selected_posts').val()) : [];
                var pages = $('#selected_pages').val() ? JSON.parse($('#selected_pages').val()) : [];
                var integrateContent = $('#integrate_content').val();

                $.post(ajaxurl, {
                    action: '404fix_save_content_selection',
                    nonce: '<?php echo esc_js( wp_create_nonce( '404fix_nonce' ) ); ?>',
                    products: products,
                    posts: posts,
                    pages: pages,
                    integrate_content: integrateContent
                }).done(function(response) {
                    if (response && response.success) {
                        window.location.href = nextStepUrl;
                    } else {
                        alert((response && typeof response.data === 'string') ? response.data : '<?php echo esc_js( __( 'Error saving selection', '404fix' ) ); ?>');
                        $submitBtn.prop('disabled', false).text('<?php echo esc_js( __( 'Continue', '404fix' ) ); ?>');
                    }
                }).fail(function() {
                    alert('<?php echo esc_js( __( 'Connection error. Please try again.', '404fix' ) ); ?>');
                    $submitBtn.prop('disabled', false).text('<?php echo esc_js( __( 'Continue', '404fix' ) ); ?>');
                });

                return false;
            });
        });
        </script>
        <?php
    }

    /**
     * Step 5: Display Mode (+ Done screen)
     */
    private static function render_step_display() {
        $display_mode = get_option( '404fix_display_mode', 'error_page' );
        if ( ! in_array( $display_mode, array( 'error_page', 'stealth' ), true ) ) {
            $display_mode = 'error_page';
        }
        ?>
        <form method="post" action="" id="fourohfourfix-step-5-form">
            <?php wp_nonce_field( '404fix_onboarding', '404fix_onboarding_nonce' ); ?>
            <input type="hidden" name="step" value="5">
            <input type="hidden" name="display_mode" id="display_mode" value="<?php echo esc_attr( $display_mode ); ?>">

            <div class="fourohfourfix-step-section">
                <h2><?php esc_html_e( 'Display Mode', '404fix' ); ?></h2>
                <p><?php esc_html_e( 'Choose how generated pages should appear to visitors who hit a missing URL.', '404fix' ); ?></p>

                <div class="fourohfourfix-option-cards">
                    <div class="fourohfourfix-option-card <?php echo 'error_page' === $display_mode ? 'selected' : ''; ?>" data-mode="error_page">
                        <h3><?php esc_html_e( 'Helpful 404 Page', '404fix' ); ?></h3>
                        <p><?php esc_html_e( 'Shows a clearly-labeled 404 page with AI-generated helpful content, suggestions and links to your real pages.', '404fix' ); ?></p>
                    </div>
                    <div class="fourohfourfix-option-card <?php echo 'stealth' === $display_mode ? 'selected' : ''; ?>" data-mode="stealth">
                        <h3><?php esc_html_e( 'Stealth Mode', '404fix' ); ?></h3>
                        <p><?php esc_html_e( 'Replaces the 404 with a seamless page that looks like a natural part of your site — visitors may never notice the URL was missing.', '404fix' ); ?></p>
                    </div>
                </div>

                <p class="description"><?php esc_html_e( 'You can change this any time in Settings.', '404fix' ); ?></p>
            </div>

            <div class="fourohfourfix-step-actions">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=404fix&step=4' ) ); ?>" class="button"><?php esc_html_e( 'Back', '404fix' ); ?></a>
                <button type="submit" class="button button-primary"><?php esc_html_e( 'Finish Setup', '404fix' ); ?></button>
            </div>
        </form>

        <div class="fourohfourfix-onboarding-done" id="fourohfourfix-onboarding-done" style="display: none;">
            <span class="dashicons dashicons-yes-alt"></span>
            <h2><?php esc_html_e( 'Setup Complete!', '404fix' ); ?></h2>
            <p><?php esc_html_e( '404Fix is now active. The next time a visitor hits a missing URL, an intelligent page will be generated for them automatically.', '404fix' ); ?></p>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=404fix' ) ); ?>" class="button button-primary button-hero">
                <?php esc_html_e( 'Go to Dashboard', '404fix' ); ?>
            </a>
        </div>

        <script>
        jQuery(document).ready(function($) {
            $('.fourohfourfix-option-card').on('click', function() {
                $('.fourohfourfix-option-card').removeClass('selected');
                $(this).addClass('selected');
                $('#display_mode').val($(this).data('mode'));
            });

            $('#fourohfourfix-step-5-form').on('submit', function(e) {
                e.preventDefault();
                var $submitBtn = $(this).find('button[type="submit"]');
                $submitBtn.prop('disabled', true).text('<?php echo esc_js( __( 'Finishing...', '404fix' ) ); ?>');

                $.post(ajaxurl, {
                    action: '404fix_complete_onboarding',
                    nonce: '<?php echo esc_js( wp_create_nonce( '404fix_nonce' ) ); ?>',
                    display_mode: $('#display_mode').val()
                }).done(function(response) {
                    if (response && response.success) {
                        $('#fourohfourfix-step-5-form').hide();
                        $('#fourohfourfix-onboarding-done').show();
                        $('.fourohfourfix-progress-step').addClass('completed');
                    } else {
                        alert((response && typeof response.data === 'string') ? response.data : '<?php echo esc_js( __( 'Error completing setup', '404fix' ) ); ?>');
                        $submitBtn.prop('disabled', false).text('<?php echo esc_js( __( 'Finish Setup', '404fix' ) ); ?>');
                    }
                }).fail(function() {
                    alert('<?php echo esc_js( __( 'Connection error. Please try again.', '404fix' ) ); ?>');
                    $submitBtn.prop('disabled', false).text('<?php echo esc_js( __( 'Finish Setup', '404fix' ) ); ?>');
                });

                return false;
            });
        });
        </script>
        <?php
    }

    /**
     * AJAX: Save AI provider settings
     */
    public static function ajax_save_ai_settings() {
        check_ajax_referer( '404fix_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized', '404fix' ) );
        }

        $provider = isset( $_POST['provider'] ) ? sanitize_text_field( wp_unslash( $_POST['provider'] ) ) : 'openai';
        $model    = isset( $_POST['model'] ) ? sanitize_text_field( wp_unslash( $_POST['model'] ) ) : '';
        $base_url = isset( $_POST['base_url'] ) ? FourOhFourFix_AI_Provider::sanitize_base_url( wp_unslash( $_POST['base_url'] ) ) : '';
        $api_key  = isset( $_POST['api_key'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) ) : '';

        if ( ! in_array( $provider, array( 'openai', 'anthropic', 'gemini', 'custom' ), true ) ) {
            $provider = 'openai';
        }

        update_option( '404fix_ai_provider', $provider );
        update_option( '404fix_ai_model', $model );
        update_option( '404fix_ai_base_url', $base_url );

        // Only update the stored key when a new one was entered.
        // An empty field (or the redisplay mask) keeps the existing key.
        if ( '' !== $api_key && false === strpos( $api_key, '…' ) && false === strpos( $api_key, '...' ) ) {
            if ( ! class_exists( 'FourOhFourFix_AI_Generator' ) ) {
                wp_send_json_error( __( 'Could not save the API key. Please try again.', '404fix' ) );
            }
            update_option( '404fix_api_key', FourOhFourFix_AI_Generator::encrypt_api_key( $api_key ) );
        }

        wp_send_json_success( array(
            'key_saved' => ! empty( get_option( '404fix_api_key', '' ) ),
        ) );
    }

    /**
     * AJAX: Save context settings
     */
    public static function ajax_save_context_settings() {
        check_ajax_referer( '404fix_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized', '404fix' ) );
        }

        $site_language = isset( $_POST['site_language'] ) ? sanitize_text_field( wp_unslash( $_POST['site_language'] ) ) : 'en';
        $site_context  = isset( $_POST['site_context'] ) ? sanitize_textarea_field( wp_unslash( $_POST['site_context'] ) ) : '';
        $ai_tone       = isset( $_POST['ai_tone'] ) ? sanitize_text_field( wp_unslash( $_POST['ai_tone'] ) ) : 'friendly';

        // Keep in sync with the settings page's language list.
        if ( ! in_array( $site_language, array( 'en', 'he', 'ar', 'ru', 'es', 'fr', 'de' ), true ) ) {
            $site_language = 'en';
        }
        if ( ! in_array( $ai_tone, array( 'friendly', 'professional', 'casual', 'formal' ), true ) ) {
            $ai_tone = 'friendly';
        }

        update_option( '404fix_site_language', $site_language );
        update_option( '404fix_site_context', $site_context );
        update_option( '404fix_ai_tone', $ai_tone );

        // Clean up legacy option names (pre-2.0).
        delete_option( '404fix_site_description' );
        delete_option( '404fix_tone' );

        wp_send_json_success();
    }

    /**
     * AJAX: Save content selection (no limits — everything is unlocked)
     */
    public static function ajax_save_content_selection() {
        check_ajax_referer( '404fix_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized', '404fix' ) );
        }

        $products          = isset( $_POST['products'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['products'] ) ) : array();
        $posts             = isset( $_POST['posts'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['posts'] ) ) : array();
        $pages             = isset( $_POST['pages'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['pages'] ) ) : array();
        $integrate_content = isset( $_POST['integrate_content'] ) ? absint( $_POST['integrate_content'] ) : 0;

        update_option( '404fix_selected_products', $products );
        update_option( '404fix_selected_posts', $posts );
        update_option( '404fix_selected_pages', $pages );
        update_option( '404fix_integrate_content', $integrate_content ? 1 : 0 );

        wp_send_json_success();
    }

    /**
     * AJAX: Complete onboarding (saves display mode and marks setup done)
     */
    public static function ajax_complete_onboarding() {
        check_ajax_referer( '404fix_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized', '404fix' ) );
        }

        $display_mode = isset( $_POST['display_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['display_mode'] ) ) : 'error_page';
        if ( ! in_array( $display_mode, array( 'error_page', 'stealth' ), true ) ) {
            $display_mode = 'error_page';
        }

        update_option( '404fix_display_mode', $display_mode );
        update_option( '404fix_onboarding_complete', true );

        wp_send_json_success();
    }

    /**
     * Initialize AJAX handlers
     */
    public static function init() {
        add_action( 'wp_ajax_404fix_save_ai_settings', array( __CLASS__, 'ajax_save_ai_settings' ) );
        add_action( 'wp_ajax_404fix_save_context_settings', array( __CLASS__, 'ajax_save_context_settings' ) );
        add_action( 'wp_ajax_404fix_save_content_selection', array( __CLASS__, 'ajax_save_content_selection' ) );
        add_action( 'wp_ajax_404fix_complete_onboarding', array( __CLASS__, 'ajax_complete_onboarding' ) );
    }
}
