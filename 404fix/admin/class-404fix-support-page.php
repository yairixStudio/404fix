<?php
/**
 * Help Page
 *
 * Free, open-source help resources: links to the GitHub README and issue
 * tracker, plus local developer tools (debug mode, debug log viewer and
 * system info). Also hosts the plugin-wide local debug logger via
 * FourOhFourFix_Support_Page::log().
 *
 * Nothing on this page communicates with any external service.
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class FourOhFourFix_Support_Page
 *
 * The class name is kept for backward compatibility: the local logger
 * FourOhFourFix_Support_Page::log() is called throughout the plugin.
 */
class FourOhFourFix_Support_Page {

    /**
     * GitHub repository URL.
     */
    const GITHUB_URL = 'https://github.com/yairixStudio/404fix';

    /**
     * Initialize
     */
    public static function init() {
        add_action( 'wp_ajax_404fix_toggle_debug_mode', array( __CLASS__, 'ajax_toggle_debug_mode' ) );
        add_action( 'wp_ajax_404fix_clear_debug_log', array( __CLASS__, 'ajax_clear_debug_log' ) );

        // Show debug panel on all admin pages if debug mode is enabled.
        if ( get_option( '404fix_debug_mode', false ) ) {
            add_action( 'admin_footer', array( __CLASS__, 'render_debug_panel' ) );
            add_action( 'wp_footer', array( __CLASS__, 'render_debug_panel' ) );
        }
    }

    /**
     * Log a debug message
     *
     * Local only: entries are stored in the `404fix_debug_logs` option
     * (no autoload), capped at the last 100 entries, and only when debug
     * mode is enabled. Nothing is ever transmitted remotely.
     *
     * @param string $message Message to log.
     * @param string $level   Log level (info, warning, error).
     * @param array  $context Additional context.
     */
    public static function log( $message, $level = 'info', $context = array() ) {
        if ( ! get_option( '404fix_debug_mode', false ) ) {
            return;
        }

        $logs = get_option( '404fix_debug_logs', array() );

        // Keep only last 100 logs
        if ( count( $logs ) >= 100 ) {
            $logs = array_slice( $logs, -99 );
        }

        $logs[] = array(
            'time'    => current_time( 'mysql' ),
            'level'   => $level,
            'message' => $message,
            'context' => $context,
            'page'    => isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '',
        );

        update_option( '404fix_debug_logs', $logs, false );
    }

    /**
     * Render help page
     */
    public static function render() {
        ?>
        <div class="wrap fourohfourfix-help">
            <h1><?php esc_html_e( 'Help', '404fix' ); ?></h1>

            <!-- Help & Resources -->
            <div class="fourohfourfix-help-resources card">
                <h2><?php esc_html_e( 'Help & Resources', '404fix' ); ?></h2>
                <p>
                    <?php esc_html_e( '404Fix is free and open-source software. Documentation, questions, bug reports, and feature requests all live on GitHub.', '404fix' ); ?>
                </p>
                <ul class="fourohfourfix-help-links">
                    <li>
                        <span class="dashicons dashicons-book"></span>
                        <a href="<?php echo esc_url( self::GITHUB_URL . '#readme' ); ?>" target="_blank" rel="noopener noreferrer">
                            <?php esc_html_e( 'Documentation (README)', '404fix' ); ?>
                        </a>
                        <span class="description"><?php esc_html_e( 'Setup, configuration, and usage guide.', '404fix' ); ?></span>
                    </li>
                    <li>
                        <span class="dashicons dashicons-sos"></span>
                        <a href="<?php echo esc_url( self::GITHUB_URL . '/issues' ); ?>" target="_blank" rel="noopener noreferrer">
                            <?php esc_html_e( 'Report a bug or request a feature', '404fix' ); ?>
                        </a>
                        <span class="description"><?php esc_html_e( 'Open an issue on the GitHub tracker.', '404fix' ); ?></span>
                    </li>
                    <li>
                        <span class="dashicons dashicons-editor-code"></span>
                        <a href="<?php echo esc_url( self::GITHUB_URL ); ?>" target="_blank" rel="noopener noreferrer">
                            <?php esc_html_e( 'Browse the source & contribute', '404fix' ); ?>
                        </a>
                        <span class="description"><?php esc_html_e( 'Pull requests are welcome.', '404fix' ); ?></span>
                    </li>
                </ul>
                <p>
                    <a href="<?php echo esc_url( self::GITHUB_URL ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary">
                        <?php esc_html_e( 'Open GitHub Repository', '404fix' ); ?>
                    </a>
                </p>
                <p class="description">
                    <?php esc_html_e( 'Tip: when reporting a bug, include the System Info below — it contains no secrets.', '404fix' ); ?>
                </p>
            </div>

            <!-- Developer Tools Section -->
            <div class="fourohfourfix-developer-tools card" style="margin-top: 30px; border-top: 3px solid #2271b1;">
                <h2><?php esc_html_e( 'Developer Tools', '404fix' ); ?></h2>
                <p class="description"><?php esc_html_e( 'Advanced debugging tools for troubleshooting issues.', '404fix' ); ?></p>

                <table class="form-table">
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Debug Mode', '404fix' ); ?></th>
                        <td>
                            <label class="fourohfourfix-toggle">
                                <input type="checkbox" id="404fix-debug-mode" <?php checked( get_option( '404fix_debug_mode', false ) ); ?>>
                                <span class="fourohfourfix-toggle-slider"></span>
                            </label>
                            <p class="description">
                                <?php esc_html_e( 'When enabled, a debug panel will appear at the bottom of every page showing all plugin activity logs. Logs are stored locally in your WordPress database only.', '404fix' ); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Debug Log', '404fix' ); ?></th>
                        <td>
                            <?php
                            $logs      = get_option( '404fix_debug_logs', array() );
                            $log_count = count( $logs );
                            ?>
                            <p>
                                <?php
                                printf(
                                    /* translators: %s: number of log entries */
                                    esc_html( _n( '%s log entry stored', '%s log entries stored', $log_count, '404fix' ) ),
                                    esc_html( number_format_i18n( $log_count ) )
                                );
                                ?>
                                <button type="button" class="button button-secondary" id="404fix-clear-logs" <?php disabled( 0 === $log_count ); ?>>
                                    <?php esc_html_e( 'Clear Logs', '404fix' ); ?>
                                </button>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'System Info', '404fix' ); ?></th>
                        <td>
                            <?php
                            global $wp_version;
                            $system_info  = 'WordPress: ' . $wp_version . "\n";
                            $system_info .= 'PHP: ' . phpversion() . "\n";
                            $system_info .= 'Plugin: ' . ( defined( 'FOUROHFOURFIX_VERSION' ) ? FOUROHFOURFIX_VERSION : '' ) . "\n";
                            $system_info .= 'AI Provider: ' . get_option( '404fix_ai_provider', 'openai' ) . "\n";
                            $system_info .= 'Debug Mode: ' . ( get_option( '404fix_debug_mode', false ) ? 'Enabled' : 'Disabled' ) . "\n";
                            $system_info .= 'Onboarding Complete: ' . ( get_option( '404fix_onboarding_complete', false ) ? 'Yes' : 'No' ) . "\n";
                            ?>
                            <textarea readonly class="large-text code" rows="8"><?php echo esc_textarea( $system_info ); ?></textarea>
                            <p class="description"><?php esc_html_e( 'Copy this into GitHub issues to help with troubleshooting. It never includes your API key.', '404fix' ); ?></p>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <style>
            .fourohfourfix-help .card {
                background: #fff;
                border: 1px solid #ccd0d4;
                border-radius: 4px;
                padding: 20px;
            }
            .fourohfourfix-help .card h2 {
                margin-top: 0;
                padding-bottom: 10px;
                border-bottom: 1px solid #eee;
            }

            /* Help links */
            .fourohfourfix-help-links {
                margin: 15px 0;
            }
            .fourohfourfix-help-links li {
                display: flex;
                align-items: center;
                gap: 8px;
                margin-bottom: 10px;
            }
            .fourohfourfix-help-links .dashicons {
                color: #2271b1;
            }
            .fourohfourfix-help-links .description {
                color: #646970;
            }

            /* Toggle Switch */
            .fourohfourfix-toggle {
                position: relative;
                display: inline-block;
                width: 50px;
                height: 26px;
            }
            .fourohfourfix-toggle input {
                opacity: 0;
                width: 0;
                height: 0;
            }
            .fourohfourfix-toggle-slider {
                position: absolute;
                cursor: pointer;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background-color: #ccc;
                transition: .3s;
                border-radius: 26px;
            }
            .fourohfourfix-toggle-slider:before {
                position: absolute;
                content: "";
                height: 20px;
                width: 20px;
                left: 3px;
                bottom: 3px;
                background-color: white;
                transition: .3s;
                border-radius: 50%;
            }
            .fourohfourfix-toggle input:checked + .fourohfourfix-toggle-slider {
                background-color: #2271b1;
            }
            .fourohfourfix-toggle input:checked + .fourohfourfix-toggle-slider:before {
                transform: translateX(24px);
            }

            /* Developer Tools */
            .fourohfourfix-developer-tools {
                background: #fff;
            }
            .fourohfourfix-developer-tools h2 {
                color: #1d2327;
            }
        </style>

        <script>
        jQuery(document).ready(function($) {
            const ajaxUrl = '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';

            // Debug Mode Toggle
            $('#404fix-debug-mode').on('change', function() {
                const enabled = $(this).is(':checked');
                const $toggle = $(this);

                $toggle.prop('disabled', true);

                $.post(ajaxUrl, {
                    action: '404fix_toggle_debug_mode',
                    nonce: '<?php echo esc_js( wp_create_nonce( '404fix_debug_nonce' ) ); ?>',
                    enabled: enabled ? 1 : 0
                }, function(response) {
                    $toggle.prop('disabled', false);

                    if (response.success) {
                        if (enabled) {
                            alert('<?php echo esc_js( __( 'Debug mode enabled. Refresh the page to see the debug panel.', '404fix' ) ); ?>');
                        } else {
                            alert('<?php echo esc_js( __( 'Debug mode disabled.', '404fix' ) ); ?>');
                        }
                        location.reload();
                    } else {
                        $toggle.prop('checked', !enabled);
                        alert(response.data || '<?php echo esc_js( __( 'Failed to update setting', '404fix' ) ); ?>');
                    }
                }).fail(function() {
                    $toggle.prop('disabled', false);
                    $toggle.prop('checked', !enabled);
                    alert('<?php echo esc_js( __( 'Network error', '404fix' ) ); ?>');
                });
            });

            // Clear Logs
            $('#404fix-clear-logs').on('click', function() {
                if (!confirm('<?php echo esc_js( __( 'Are you sure you want to clear all debug logs?', '404fix' ) ); ?>')) {
                    return;
                }

                const $btn = $(this);
                $btn.prop('disabled', true);

                $.post(ajaxUrl, {
                    action: '404fix_clear_debug_log',
                    nonce: '<?php echo esc_js( wp_create_nonce( '404fix_debug_nonce' ) ); ?>'
                }, function(response) {
                    if (response.success) {
                        alert('<?php echo esc_js( __( 'Logs cleared successfully.', '404fix' ) ); ?>');
                        location.reload();
                    } else {
                        $btn.prop('disabled', false);
                        alert(response.data || '<?php echo esc_js( __( 'Failed to clear logs', '404fix' ) ); ?>');
                    }
                }).fail(function() {
                    $btn.prop('disabled', false);
                    alert('<?php echo esc_js( __( 'Network error', '404fix' ) ); ?>');
                });
            });
        });
        </script>
        <?php
    }

    /**
     * AJAX: Toggle debug mode
     */
    public static function ajax_toggle_debug_mode() {
        check_ajax_referer( '404fix_debug_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Permission denied', '404fix' ) );
        }

        $enabled = isset( $_POST['enabled'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['enabled'] ) );
        update_option( '404fix_debug_mode', $enabled );

        // Log the change
        if ( $enabled ) {
            self::log( 'Debug mode enabled', 'info' );
        }

        wp_send_json_success();
    }

    /**
     * AJAX: Clear debug log
     */
    public static function ajax_clear_debug_log() {
        check_ajax_referer( '404fix_debug_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Permission denied', '404fix' ) );
        }

        delete_option( '404fix_debug_logs' );
        wp_send_json_success();
    }

    /**
     * Render debug panel on all pages
     */
    public static function render_debug_panel() {
        // Only show to admins
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $logs = get_option( '404fix_debug_logs', array() );
        $logs = array_reverse( $logs ); // Show newest first
        ?>
        <div id="fourohfourfix-debug-panel">
            <div class="debug-panel-header">
                <span class="debug-panel-title">
                    <span class="dashicons dashicons-code-standards"></span>
                    404Fix Debug
                    <span class="debug-panel-count"><?php echo esc_html( number_format_i18n( count( $logs ) ) ); ?></span>
                </span>
                <div class="debug-panel-actions">
                    <button type="button" class="debug-panel-btn" id="debug-panel-clear" title="<?php esc_attr_e( 'Clear Logs', '404fix' ); ?>">
                        <span class="dashicons dashicons-trash"></span>
                    </button>
                    <button type="button" class="debug-panel-btn" id="debug-panel-toggle" title="<?php esc_attr_e( 'Toggle Panel', '404fix' ); ?>">
                        <span class="dashicons dashicons-arrow-up-alt2"></span>
                    </button>
                </div>
            </div>
            <div class="debug-panel-body">
                <?php if ( empty( $logs ) ) : ?>
                    <div class="debug-panel-empty">
                        <?php esc_html_e( 'No logs yet. Plugin activity will appear here.', '404fix' ); ?>
                    </div>
                <?php else : ?>
                    <table class="debug-panel-logs">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Time', '404fix' ); ?></th>
                                <th><?php esc_html_e( 'Level', '404fix' ); ?></th>
                                <th><?php esc_html_e( 'Message', '404fix' ); ?></th>
                                <th><?php esc_html_e( 'Page', '404fix' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $logs as $log ) : ?>
                                <tr class="log-level-<?php echo esc_attr( $log['level'] ); ?>">
                                    <td class="log-time"><?php echo esc_html( $log['time'] ); ?></td>
                                    <td class="log-level">
                                        <span class="log-level-badge <?php echo esc_attr( $log['level'] ); ?>">
                                            <?php echo esc_html( strtoupper( $log['level'] ) ); ?>
                                        </span>
                                    </td>
                                    <td class="log-message">
                                        <?php echo esc_html( $log['message'] ); ?>
                                        <?php if ( ! empty( $log['context'] ) ) : ?>
                                            <code class="log-context"><?php echo esc_html( wp_json_encode( $log['context'] ) ); ?></code>
                                        <?php endif; ?>
                                    </td>
                                    <td class="log-page"><?php echo esc_html( $log['page'] ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <style>
            #fourohfourfix-debug-panel {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                background: #1d2327;
                color: #f0f0f1;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
                font-size: 13px;
                z-index: 99999;
                box-shadow: 0 -2px 10px rgba(0,0,0,0.3);
            }
            .debug-panel-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 8px 15px;
                background: #2c3338;
                cursor: pointer;
                border-bottom: 1px solid #3c4349;
            }
            .debug-panel-title {
                display: flex;
                align-items: center;
                gap: 8px;
                font-weight: 600;
            }
            .debug-panel-title .dashicons {
                font-size: 18px;
                width: 18px;
                height: 18px;
                color: #72aee6;
            }
            .debug-panel-count {
                background: #72aee6;
                color: #1d2327;
                padding: 2px 8px;
                border-radius: 10px;
                font-size: 11px;
                font-weight: 700;
            }
            .debug-panel-actions {
                display: flex;
                gap: 5px;
            }
            .debug-panel-btn {
                background: transparent;
                border: none;
                color: #a7aaad;
                cursor: pointer;
                padding: 5px;
                border-radius: 3px;
            }
            .debug-panel-btn:hover {
                background: #3c4349;
                color: #f0f0f1;
            }
            .debug-panel-btn .dashicons {
                font-size: 16px;
                width: 16px;
                height: 16px;
            }
            .debug-panel-body {
                max-height: 250px;
                overflow-y: auto;
                transition: max-height 0.3s ease;
            }
            .debug-panel-body.collapsed {
                max-height: 0;
                overflow: hidden;
            }
            .debug-panel-empty {
                padding: 30px;
                text-align: center;
                color: #a7aaad;
            }
            .debug-panel-logs {
                width: 100%;
                border-collapse: collapse;
            }
            .debug-panel-logs th {
                background: #2c3338;
                padding: 8px 12px;
                text-align: left;
                font-weight: 600;
                color: #a7aaad;
                font-size: 11px;
                text-transform: uppercase;
                position: sticky;
                top: 0;
            }
            .debug-panel-logs td {
                padding: 8px 12px;
                border-bottom: 1px solid #2c3338;
                vertical-align: top;
            }
            .debug-panel-logs tr:hover td {
                background: #2c3338;
            }
            .log-time {
                white-space: nowrap;
                color: #a7aaad;
                font-size: 12px;
            }
            .log-level-badge {
                display: inline-block;
                padding: 2px 6px;
                border-radius: 3px;
                font-size: 10px;
                font-weight: 700;
            }
            .log-level-badge.info { background: #72aee6; color: #1d2327; }
            .log-level-badge.warning { background: #dba617; color: #1d2327; }
            .log-level-badge.error { background: #d63638; color: #fff; }
            .log-level-badge.success { background: #00a32a; color: #fff; }
            .log-message {
                word-break: break-word;
            }
            .log-context {
                display: block;
                margin-top: 5px;
                padding: 5px 8px;
                background: #2c3338;
                border-radius: 3px;
                font-size: 11px;
                color: #a7aaad;
                max-width: 400px;
                overflow-x: auto;
            }
            .log-page {
                color: #a7aaad;
                font-size: 11px;
                max-width: 200px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .log-level-error td {
                background: rgba(214, 54, 56, 0.1);
            }
            .log-level-warning td {
                background: rgba(219, 166, 23, 0.1);
            }
        </style>

        <script>
        jQuery(document).ready(function($) {
            var $panel = $('#fourohfourfix-debug-panel');
            var $body = $panel.find('.debug-panel-body');
            var $toggleBtn = $('#debug-panel-toggle');
            var isCollapsed = localStorage.getItem('404fix_debug_collapsed') === 'true';

            // Apply saved state
            if (isCollapsed) {
                $body.addClass('collapsed');
                $toggleBtn.find('.dashicons').removeClass('dashicons-arrow-up-alt2').addClass('dashicons-arrow-down-alt2');
            }

            // Toggle panel
            $panel.find('.debug-panel-header').on('click', function(e) {
                if ($(e.target).closest('.debug-panel-btn').length) return;
                togglePanel();
            });

            $toggleBtn.on('click', function() {
                togglePanel();
            });

            function togglePanel() {
                $body.toggleClass('collapsed');
                isCollapsed = $body.hasClass('collapsed');
                localStorage.setItem('404fix_debug_collapsed', isCollapsed);

                if (isCollapsed) {
                    $toggleBtn.find('.dashicons').removeClass('dashicons-arrow-up-alt2').addClass('dashicons-arrow-down-alt2');
                } else {
                    $toggleBtn.find('.dashicons').removeClass('dashicons-arrow-down-alt2').addClass('dashicons-arrow-up-alt2');
                }
            }

            // Clear logs
            $('#debug-panel-clear').on('click', function() {
                if (!confirm('<?php echo esc_js( __( 'Clear all debug logs?', '404fix' ) ); ?>')) return;

                $.post('<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>', {
                    action: '404fix_clear_debug_log',
                    nonce: '<?php echo esc_js( wp_create_nonce( '404fix_debug_nonce' ) ); ?>'
                }, function(response) {
                    if (response.success) {
                        $panel.find('.debug-panel-logs, .debug-panel-empty').parent().html(
                            '<div class="debug-panel-empty"><?php echo esc_js( __( 'No logs yet. Plugin activity will appear here.', '404fix' ) ); ?></div>'
                        );
                        $panel.find('.debug-panel-count').text('0');
                    }
                });
            });
        });
        </script>
        <?php
    }
}
