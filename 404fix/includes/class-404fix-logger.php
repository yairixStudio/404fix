<?php
/**
 * Activity Logger
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class FourOhFourFix_Logger
 */
class FourOhFourFix_Logger {

    /**
     * Log table name
     *
     * @var string
     */
    private static $table_name;

    /**
     * Initialize logger
     */
    public static function init() {
        global $wpdb;
        self::$table_name = $wpdb->prefix . '404fix_logs';

        // Create table if it doesn't exist (handles upgrades)
        self::maybe_create_table();

        // Log visits to generated pages
        add_action( 'wp', array( __CLASS__, 'log_generated_page_visit' ) );
    }

    /**
     * Create table if it doesn't exist
     */
    private static function maybe_create_table() {
        global $wpdb;

        $table_name = $wpdb->prefix . '404fix_logs';

        // Check if table exists (suppress errors)
        $table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) );

        if ( ! $table_exists ) {
            self::create_table();
        }
    }

    /**
     * Create logs table
     */
    public static function create_table() {
        global $wpdb;

        $table_name      = $wpdb->prefix . '404fix_logs';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $table_name (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            url VARCHAR(2048) NOT NULL,
            action_type VARCHAR(50) NOT NULL,
            action_detail VARCHAR(255) DEFAULT NULL,
            redirect_to VARCHAR(2048) DEFAULT NULL,
            page_id BIGINT UNSIGNED DEFAULT NULL,
            ip_address VARCHAR(45) DEFAULT NULL,
            user_agent TEXT DEFAULT NULL,
            device_type VARCHAR(20) DEFAULT NULL,
            browser VARCHAR(50) DEFAULT NULL,
            os VARCHAR(50) DEFAULT NULL,
            referrer VARCHAR(2048) DEFAULT NULL,
            country VARCHAR(100) DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_url (url(191)),
            KEY idx_action_type (action_type),
            KEY idx_page_id (page_id),
            KEY idx_created_at (created_at)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    /**
     * Log a 404 event
     *
     * @param string $url         The requested URL.
     * @param string $action_type The action taken (redirect, ai_page, suggestions, fallback).
     * @param array  $details     Additional details.
     */
    public static function log( $url, $action_type, $details = array() ) {
        global $wpdb;

        $table_name = $wpdb->prefix . '404fix_logs';

        // Get device info
        $device_info = self::get_device_info();

        $data = array(
            'url'           => $url,
            'action_type'   => $action_type,
            'action_detail' => isset( $details['detail'] ) ? $details['detail'] : null,
            'redirect_to'   => isset( $details['redirect_to'] ) ? $details['redirect_to'] : null,
            'page_id'       => isset( $details['page_id'] ) ? absint( $details['page_id'] ) : null,
            'ip_address'    => self::get_client_ip(),
            'user_agent'    => isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : null,
            'device_type'   => $device_info['device_type'],
            'browser'       => $device_info['browser'],
            'os'            => $device_info['os'],
            'referrer'      => isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : null,
            'created_at'    => current_time( 'mysql' ),
        );

        $wpdb->insert( $table_name, $data );
    }

    /**
     * Log visit to a generated page
     */
    public static function log_generated_page_visit() {
        if ( is_admin() ) {
            return;
        }

        global $post;

        if ( ! $post || $post->post_type !== '404fix_page' ) {
            return;
        }

        // Don't log if this is a new generation (already logged by router)
        if ( defined( 'FOUROHFOURFIX_GENERATING' ) && FOUROHFOURFIX_GENERATING ) {
            return;
        }

        // Log the visit
        self::log(
            isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '',
            'page_visit',
            array(
                'page_id' => $post->ID,
                'detail'  => $post->post_title,
            )
        );
    }

    /**
     * Get client IP address
     *
     * @return string
     */
    private static function get_client_ip() {
        $ip = '';

        if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
        } elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
            // X-Forwarded-For can contain multiple IPs, get the first one
            if ( strpos( $ip, ',' ) !== false ) {
                $ips = explode( ',', $ip );
                $ip  = trim( $ips[0] );
            }
        } elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
        }

        // Anonymize last octet for privacy
        if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
            $parts    = explode( '.', $ip );
            $parts[3] = 'xxx';
            $ip       = implode( '.', $parts );
        }

        return $ip;
    }

    /**
     * Get device information from user agent
     *
     * @return array
     */
    private static function get_device_info() {
        $user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

        $device_type = 'Desktop';
        $browser     = 'Unknown';
        $os          = 'Unknown';

        if ( empty( $user_agent ) ) {
            return compact( 'device_type', 'browser', 'os' );
        }

        // Detect device type
        if ( preg_match( '/Mobile|Android|iPhone|iPad|iPod|webOS|BlackBerry|IEMobile|Opera Mini/i', $user_agent ) ) {
            $device_type = preg_match( '/iPad|Tablet/i', $user_agent ) ? 'Tablet' : 'Mobile';
        }

        // Detect browser
        if ( preg_match( '/MSIE|Trident/i', $user_agent ) ) {
            $browser = 'Internet Explorer';
        } elseif ( preg_match( '/Edg/i', $user_agent ) ) {
            $browser = 'Edge';
        } elseif ( preg_match( '/Firefox/i', $user_agent ) ) {
            $browser = 'Firefox';
        } elseif ( preg_match( '/Safari/i', $user_agent ) && ! preg_match( '/Chrome/i', $user_agent ) ) {
            $browser = 'Safari';
        } elseif ( preg_match( '/Chrome/i', $user_agent ) ) {
            $browser = 'Chrome';
        } elseif ( preg_match( '/Opera|OPR/i', $user_agent ) ) {
            $browser = 'Opera';
        }

        // Detect OS
        if ( preg_match( '/Windows NT 10/i', $user_agent ) ) {
            $os = 'Windows 10/11';
        } elseif ( preg_match( '/Windows/i', $user_agent ) ) {
            $os = 'Windows';
        } elseif ( preg_match( '/Mac OS X/i', $user_agent ) ) {
            $os = 'macOS';
        } elseif ( preg_match( '/Linux/i', $user_agent ) ) {
            $os = 'Linux';
        } elseif ( preg_match( '/Android/i', $user_agent ) ) {
            $os = 'Android';
        } elseif ( preg_match( '/iOS|iPhone|iPad/i', $user_agent ) ) {
            $os = 'iOS';
        }

        return compact( 'device_type', 'browser', 'os' );
    }

    /**
     * Get stats for dashboard
     *
     * @return array
     */
    public static function get_stats() {
        global $wpdb;

        $table_name = $wpdb->prefix . '404fix_logs';

        // Check if table exists
        $table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) );
        if ( ! $table_exists ) {
            return array(
                'total_404s'      => 0,
                'redirects'       => 0,
                'ai_pages'        => 0,
                'page_visits'     => 0,
                'today_404s'      => 0,
                'this_week_404s'  => 0,
                'this_month_404s' => 0,
            );
        }

        $today      = current_time( 'Y-m-d' );
        $week_start = gmdate( 'Y-m-d', strtotime( 'monday this week' ) );
        $month_start = current_time( 'Y-m-01' );

        return array(
            'total_404s'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_name WHERE action_type != 'page_visit'" ),
            'redirects'       => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_name WHERE action_type = 'redirect'" ),
            'ai_pages'        => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_name WHERE action_type = 'ai_page'" ),
            'page_visits'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_name WHERE action_type = 'page_visit'" ),
            'today_404s'      => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table_name WHERE action_type != 'page_visit' AND DATE(created_at) = %s", $today ) ),
            'this_week_404s'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table_name WHERE action_type != 'page_visit' AND created_at >= %s", $week_start ) ),
            'this_month_404s' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table_name WHERE action_type != 'page_visit' AND created_at >= %s", $month_start ) ),
        );
    }

    /**
     * Get log entry by ID
     *
     * @param int $id Log ID.
     * @return object|null
     */
    public static function get_log( $id ) {
        global $wpdb;
        $table_name = $wpdb->prefix . '404fix_logs';

        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_name WHERE id = %d", $id ) );
    }

    /**
     * Delete old logs
     *
     * @param int $days Days to keep.
     */
    public static function cleanup( $days = 90 ) {
        global $wpdb;
        $table_name = $wpdb->prefix . '404fix_logs';

        $wpdb->query( $wpdb->prepare(
            "DELETE FROM $table_name WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ) );
    }
}
