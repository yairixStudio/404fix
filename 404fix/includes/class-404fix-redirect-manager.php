<?php
/**
 * 301 Redirect Manager
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class FourOhFourFix_Redirect_Manager
 */
class FourOhFourFix_Redirect_Manager {

    /**
     * Table name
     *
     * @var string
     */
    private static $table_name;

    /**
     * Initialize
     */
    public static function init() {
        global $wpdb;
        self::$table_name = $wpdb->prefix . '404fix_redirects';

        // Check for redirects early in the request
        add_action( 'template_redirect', array( __CLASS__, 'check_redirect' ), 0 );
    }

    /**
     * Check if current URL has a redirect
     */
    public static function check_redirect() {
        // Only check on 404 pages
        if ( ! is_404() ) {
            return;
        }

        // Check if 301 system is enabled
        if ( ! get_option( '404fix_301_enabled', true ) ) {
            return;
        }

        $requested_url = self::get_current_url();
        $redirect      = self::find( $requested_url );

        if ( $redirect ) {
            // Record the hit
            self::record_hit( $redirect->id );

            // Perform the redirect
            wp_redirect( $redirect->to_url, $redirect->redirect_type );
            exit;
        }
    }

    /**
     * Get current requested URL path
     *
     * @return string
     */
    private static function get_current_url() {
        $url = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
        // Remove query string
        $url = strtok( $url, '?' );
        return $url;
    }

    /**
     * Add a new redirect
     *
     * @param string $from_url      Source URL.
     * @param string $to_url        Destination URL.
     * @param int    $redirect_type Redirect type (301 or 302).
     * @param bool   $is_auto       Whether this was auto-created.
     * @return int|false Insert ID or false on failure.
     */
    public static function add( $from_url, $to_url, $redirect_type = 301, $is_auto = false ) {
        global $wpdb;

        // Normalize URLs
        $from_url = self::normalize_url( $from_url );
        $to_url   = self::normalize_url( $to_url );

        // Check if redirect already exists
        $existing = self::find( $from_url );
        if ( $existing ) {
            // Update existing redirect
            return self::update( $existing->id, array(
                'to_url'        => $to_url,
                'redirect_type' => $redirect_type,
            ) );
        }

        $result = $wpdb->insert(
            self::$table_name,
            array(
                'from_url'      => $from_url,
                'to_url'        => $to_url,
                'redirect_type' => $redirect_type,
                'is_auto'       => $is_auto ? 1 : 0,
                'is_active'     => 1,
            ),
            array( '%s', '%s', '%d', '%d', '%d' )
        );

        return $result ? $wpdb->insert_id : false;
    }

    /**
     * Update a redirect
     *
     * @param int   $id   Redirect ID.
     * @param array $data Data to update.
     * @return int|false Number of rows updated or false on failure.
     */
    public static function update( $id, $data ) {
        global $wpdb;

        $allowed_fields = array( 'from_url', 'to_url', 'redirect_type', 'is_active' );
        $update_data    = array();
        $format         = array();

        foreach ( $data as $key => $value ) {
            if ( in_array( $key, $allowed_fields, true ) ) {
                $update_data[ $key ] = $value;
                $format[]            = in_array( $key, array( 'redirect_type', 'is_active' ), true ) ? '%d' : '%s';
            }
        }

        if ( empty( $update_data ) ) {
            return false;
        }

        return $wpdb->update(
            self::$table_name,
            $update_data,
            array( 'id' => $id ),
            $format,
            array( '%d' )
        );
    }

    /**
     * Delete a redirect
     *
     * @param int $id Redirect ID.
     * @return int|false Number of rows deleted or false on failure.
     */
    public static function delete( $id ) {
        global $wpdb;

        return $wpdb->delete(
            self::$table_name,
            array( 'id' => $id ),
            array( '%d' )
        );
    }

    /**
     * Find redirect by source URL
     *
     * @param string $from_url Source URL.
     * @return object|null Redirect object or null.
     */
    public static function find( $from_url ) {
        global $wpdb;

        $from_url = self::normalize_url( $from_url );

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM " . self::$table_name . "
                WHERE from_url = %s AND is_active = 1
                LIMIT 1",
                $from_url
            )
        );
    }

    /**
     * Get a redirect by ID
     *
     * @param int $id Redirect ID.
     * @return object|null Redirect object or null.
     */
    public static function get( $id ) {
        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM " . self::$table_name . " WHERE id = %d",
                $id
            )
        );
    }

    /**
     * Get all redirects
     *
     * @param array $args Query arguments.
     * @return array List of redirects.
     */
    public static function get_all( $args = array() ) {
        global $wpdb;

        $defaults = array(
            'per_page' => 20,
            'page'     => 1,
            'orderby'  => 'created_at',
            'order'    => 'DESC',
            'search'   => '',
            'active'   => null,
        );

        $args   = wp_parse_args( $args, $defaults );
        $offset = ( $args['page'] - 1 ) * $args['per_page'];

        // Build WHERE clause
        $where = array( '1=1' );
        $values = array();

        if ( $args['active'] !== null ) {
            $where[]  = 'is_active = %d';
            $values[] = $args['active'] ? 1 : 0;
        }

        if ( ! empty( $args['search'] ) ) {
            $where[]  = '(from_url LIKE %s OR to_url LIKE %s)';
            $search   = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $values[] = $search;
            $values[] = $search;
        }

        $where_clause = implode( ' AND ', $where );

        // Sanitize orderby and order
        $allowed_orderby = array( 'created_at', 'from_url', 'to_url', 'hits', 'updated_at' );
        $orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'created_at';
        $order           = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';

        // Build query
        $query = "SELECT * FROM " . self::$table_name . " WHERE {$where_clause} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
        $values[] = $args['per_page'];
        $values[] = $offset;

        return $wpdb->get_results(
            $wpdb->prepare( $query, $values )
        );
    }

    /**
     * Count total redirects
     *
     * @param array $args Query arguments.
     * @return int Total count.
     */
    public static function count( $args = array() ) {
        global $wpdb;

        $where  = array( '1=1' );
        $values = array();

        if ( isset( $args['active'] ) && $args['active'] !== null ) {
            $where[]  = 'is_active = %d';
            $values[] = $args['active'] ? 1 : 0;
        }

        if ( ! empty( $args['search'] ) ) {
            $where[]  = '(from_url LIKE %s OR to_url LIKE %s)';
            $search   = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $values[] = $search;
            $values[] = $search;
        }

        $where_clause = implode( ' AND ', $where );

        if ( empty( $values ) ) {
            return (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . self::$table_name . " WHERE {$where_clause}" );
        }

        return (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM " . self::$table_name . " WHERE {$where_clause}",
                $values
            )
        );
    }

    /**
     * Record a hit for a redirect
     *
     * @param int $id Redirect ID.
     */
    public static function record_hit( $id ) {
        global $wpdb;

        $wpdb->query(
            $wpdb->prepare(
                "UPDATE " . self::$table_name . " SET hits = hits + 1 WHERE id = %d",
                $id
            )
        );
    }

    /**
     * Enable or disable a redirect
     *
     * @param int  $id      Redirect ID.
     * @param bool $enabled Whether to enable or disable.
     */
    public static function set_active( $id, $enabled ) {
        self::update( $id, array( 'is_active' => $enabled ? 1 : 0 ) );
    }

    /**
     * Normalize URL path
     *
     * @param string $url URL to normalize.
     * @return string Normalized URL.
     */
    private static function normalize_url( $url ) {
        // Remove domain if present
        $url = preg_replace( '#^https?://[^/]+#', '', $url );

        // Ensure leading slash
        if ( strpos( $url, '/' ) !== 0 ) {
            $url = '/' . $url;
        }

        // Remove trailing slash (except for root)
        if ( $url !== '/' ) {
            $url = rtrim( $url, '/' );
        }

        return $url;
    }

    /**
     * Import redirects from CSV
     *
     * @param string $csv_content CSV content.
     * @return array Array with 'imported' and 'errors' counts.
     */
    public static function import_csv( $csv_content ) {
        $lines    = explode( "\n", $csv_content );
        $imported = 0;
        $errors   = 0;

        foreach ( $lines as $line ) {
            $line = trim( $line );
            if ( empty( $line ) || strpos( $line, 'from_url' ) === 0 ) {
                continue; // Skip empty lines and header
            }

            $parts = str_getcsv( $line );
            if ( count( $parts ) >= 2 ) {
                $result = self::add( $parts[0], $parts[1] );
                if ( $result ) {
                    $imported++;
                } else {
                    $errors++;
                }
            } else {
                $errors++;
            }
        }

        return array(
            'imported' => $imported,
            'errors'   => $errors,
        );
    }

    /**
     * Export redirects to CSV
     *
     * @return string CSV content.
     */
    public static function export_csv() {
        $redirects = self::get_all( array( 'per_page' => -1 ) );
        $csv       = "from_url,to_url,redirect_type,hits,is_active\n";

        foreach ( $redirects as $redirect ) {
            $csv .= sprintf(
                '"%s","%s",%d,%d,%d' . "\n",
                str_replace( '"', '""', $redirect->from_url ),
                str_replace( '"', '""', $redirect->to_url ),
                $redirect->redirect_type,
                $redirect->hits,
                $redirect->is_active
            );
        }

        return $csv;
    }
}
