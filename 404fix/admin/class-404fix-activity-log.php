<?php
/**
 * Activity Log Page
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Load WP_List_Table if not loaded
if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Class FourOhFourFix_Activity_Log_Table
 */
class FourOhFourFix_Activity_Log_Table extends WP_List_Table {

    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct( array(
            'singular' => __( 'Log Entry', '404fix' ),
            'plural'   => __( 'Log Entries', '404fix' ),
            'ajax'     => false,
        ) );
    }

    /**
     * Get columns
     *
     * @return array
     */
    public function get_columns() {
        return array(
            'cb'          => '<input type="checkbox" />',
            'url'         => __( 'URL', '404fix' ),
            'action_type' => __( 'Action', '404fix' ),
            'redirect_to' => __( 'Result', '404fix' ),
            'device_type' => __( 'Device', '404fix' ),
            'created_at'  => __( 'Date', '404fix' ),
        );
    }

    /**
     * Get sortable columns
     *
     * @return array
     */
    public function get_sortable_columns() {
        return array(
            'url'         => array( 'url', false ),
            'action_type' => array( 'action_type', false ),
            'device_type' => array( 'device_type', false ),
            'created_at'  => array( 'created_at', true ),
        );
    }

    /**
     * Column default
     *
     * @param object $item        Item.
     * @param string $column_name Column name.
     * @return string
     */
    public function column_default( $item, $column_name ) {
        switch ( $column_name ) {
            case 'url':
            case 'action_type':
            case 'redirect_to':
            case 'device_type':
            case 'created_at':
                return isset( $item->$column_name ) ? esc_html( $item->$column_name ) : '';
            default:
                // Row data contains visitor-controlled strings (url, user_agent,
                // referrer) — always escape before output.
                return esc_html( print_r( $item, true ) );
        }
    }

    /**
     * Column checkbox
     *
     * @param object $item Item.
     * @return string
     */
    public function column_cb( $item ) {
        return sprintf(
            '<input type="checkbox" name="log_ids[]" value="%s" />',
            esc_attr( $item->id )
        );
    }

    /**
     * Column URL
     *
     * @param object $item Item.
     * @return string
     */
    public function column_url( $item ) {
        $url = esc_html( $item->url );
        if ( strlen( $url ) > 50 ) {
            $url = substr( $url, 0, 50 ) . '...';
        }

        $detail_url = add_query_arg( array(
            'page'   => '404fix-activity',
            'view'   => 'detail',
            'log_id' => $item->id,
        ), admin_url( 'admin.php' ) );

        $actions = array(
            'view' => sprintf(
                '<a href="%s">%s</a>',
                esc_url( $detail_url ),
                __( 'View Details', '404fix' )
            ),
        );

        return sprintf(
            '<strong><a href="%s" title="%s">%s</a></strong>%s',
            esc_url( $detail_url ),
            esc_attr( $item->url ),
            $url,
            $this->row_actions( $actions )
        );
    }

    /**
     * Column action type
     *
     * @param object $item Item.
     * @return string
     */
    public function column_action_type( $item ) {
        $labels = array(
            'redirect'    => __( 'Redirected', '404fix' ),
            'ai_page'     => __( 'AI Page', '404fix' ),
            'suggestions' => __( 'Suggestions', '404fix' ),
            'fallback'    => __( 'Fallback', '404fix' ),
            'page_visit'  => __( 'Page Visit', '404fix' ),
        );

        return esc_html( isset( $labels[ $item->action_type ] ) ? $labels[ $item->action_type ] : $item->action_type );
    }

    /**
     * Column redirect to / result
     *
     * @param object $item Item.
     * @return string
     */
    public function column_redirect_to( $item ) {
        if ( $item->action_type === 'redirect' && ! empty( $item->redirect_to ) ) {
            $url = esc_html( $item->redirect_to );
            if ( strlen( $url ) > 40 ) {
                $url = substr( $url, 0, 40 ) . '...';
            }
            return '<span title="' . esc_attr( $item->redirect_to ) . '">' . $url . '</span>';
        }

        if ( $item->action_type === 'ai_page' || $item->action_type === 'page_visit' ) {
            if ( ! empty( $item->page_id ) ) {
                $title = get_the_title( $item->page_id );
                return $title ? '<a href="' . esc_url( get_permalink( $item->page_id ) ) . '" target="_blank">' . esc_html( $title ) . '</a>' : '—';
            }
            return ! empty( $item->action_detail ) ? esc_html( $item->action_detail ) : '—';
        }

        return '—';
    }

    /**
     * Column device type
     *
     * @param object $item Item.
     * @return string
     */
    public function column_device_type( $item ) {
        return esc_html( $item->device_type );
    }

    /**
     * Column created at
     *
     * @param object $item Item.
     * @return string
     */
    public function column_created_at( $item ) {
        return esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $item->created_at ) );
    }

    /**
     * Get bulk actions
     *
     * @return array
     */
    public function get_bulk_actions() {
        return array(
            'delete' => __( 'Delete', '404fix' ),
        );
    }

    /**
     * Process bulk actions
     */
    public function process_bulk_action() {
        if ( 'delete' === $this->current_action() ) {
            if ( ! wp_verify_nonce( isset( $_REQUEST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ) : '', 'bulk-' . $this->_args['plural'] ) ) {
                return;
            }

            $ids = isset( $_REQUEST['log_ids'] ) ? array_map( 'absint', $_REQUEST['log_ids'] ) : array();

            if ( ! empty( $ids ) ) {
                global $wpdb;
                $table_name   = $wpdb->prefix . '404fix_logs';
                $placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from $wpdb->prefix; IDs bound via %d placeholders.
                $wpdb->query( $wpdb->prepare( "DELETE FROM {$table_name} WHERE id IN ({$placeholders})", $ids ) );
            }
        }
    }

    /**
     * Extra table nav (filters)
     *
     * @param string $which Which nav.
     */
    public function extra_tablenav( $which ) {
        if ( 'top' !== $which ) {
            return;
        }

        $action_type = isset( $_REQUEST['action_type_filter'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['action_type_filter'] ) ) : '';
        ?>
        <div class="alignleft actions">
            <select name="action_type_filter">
                <option value=""><?php esc_html_e( 'All Actions', '404fix' ); ?></option>
                <option value="redirect" <?php selected( $action_type, 'redirect' ); ?>><?php esc_html_e( 'Redirects', '404fix' ); ?></option>
                <option value="ai_page" <?php selected( $action_type, 'ai_page' ); ?>><?php esc_html_e( 'AI Pages', '404fix' ); ?></option>
                <option value="suggestions" <?php selected( $action_type, 'suggestions' ); ?>><?php esc_html_e( 'Suggestions', '404fix' ); ?></option>
                <option value="page_visit" <?php selected( $action_type, 'page_visit' ); ?>><?php esc_html_e( 'Page Visits', '404fix' ); ?></option>
                <option value="fallback" <?php selected( $action_type, 'fallback' ); ?>><?php esc_html_e( 'Fallbacks', '404fix' ); ?></option>
            </select>
            <?php submit_button( __( 'Filter', '404fix' ), '', 'filter_action', false ); ?>
        </div>
        <?php
    }

    /**
     * Prepare items
     */
    public function prepare_items() {
        global $wpdb;

        $table_name = $wpdb->prefix . '404fix_logs';

        // Check if table exists
        $table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) );
        if ( ! $table_exists ) {
            $this->items = array();
            return;
        }

        $per_page = 20;
        $columns  = $this->get_columns();
        $hidden   = array();
        $sortable = $this->get_sortable_columns();

        $this->_column_headers = array( $columns, $hidden, $sortable );

        $this->process_bulk_action();

        // Build query
        $where = array( '1=1' );

        // Search
        $search = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
        if ( ! empty( $search ) ) {
            $where[] = $wpdb->prepare( '(url LIKE %s OR action_detail LIKE %s)', '%' . $wpdb->esc_like( $search ) . '%', '%' . $wpdb->esc_like( $search ) . '%' );
        }

        // Filter by action type
        $action_type = isset( $_REQUEST['action_type_filter'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['action_type_filter'] ) ) : '';
        if ( ! empty( $action_type ) ) {
            $where[] = $wpdb->prepare( 'action_type = %s', $action_type );
        }

        $where_sql = implode( ' AND ', $where );

        // Ordering
        $orderby = isset( $_REQUEST['orderby'] ) ? sanitize_sql_orderby( wp_unslash( $_REQUEST['orderby'] ) ) : 'created_at';
        $order   = isset( $_REQUEST['order'] ) && in_array( strtoupper( $_REQUEST['order'] ), array( 'ASC', 'DESC' ), true ) ? strtoupper( $_REQUEST['order'] ) : 'DESC';

        // Validate orderby
        $allowed_orderby = array( 'url', 'action_type', 'device_type', 'created_at' );
        if ( ! in_array( $orderby, $allowed_orderby, true ) ) {
            $orderby = 'created_at';
        }

        // Count total items
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from $wpdb->prefix; $where_sql fragments are individually prepared above.
        $total_items = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name} WHERE {$where_sql}" );

        // Pagination
        $current_page = $this->get_pagenum();
        $offset       = ( $current_page - 1 ) * $per_page;

        // Get items ($orderby / $order are validated against allowlists above)
        $this->items = $wpdb->get_results(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from $wpdb->prefix; where/orderby validated or prepared above; limits bound via %d.
            $wpdb->prepare(
                "SELECT * FROM {$table_name} WHERE {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d",
                $per_page,
                $offset
            )
        );

        $this->set_pagination_args( array(
            'total_items' => $total_items,
            'per_page'    => $per_page,
            'total_pages' => ceil( $total_items / $per_page ),
        ) );
    }

    /**
     * Display when no items
     */
    public function no_items() {
        esc_html_e( 'No activity logged yet. Activity will appear here when visitors encounter 404 pages.', '404fix' );
    }
}

/**
 * Class FourOhFourFix_Activity_Log
 */
class FourOhFourFix_Activity_Log {

    /**
     * Render the activity log page
     */
    public static function render() {
        // Check if viewing detail
        if ( isset( $_GET['view'] ) && $_GET['view'] === 'detail' && isset( $_GET['log_id'] ) ) {
            self::render_detail( absint( $_GET['log_id'] ) );
            return;
        }

        $stats = FourOhFourFix_Logger::get_stats();
        $saved = $stats['redirects'] + $stats['ai_pages'];
        $success_rate = $stats['total_404s'] > 0 ? round( ( $saved / $stats['total_404s'] ) * 100 ) : 0;
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php esc_html_e( 'Activity Log', '404fix' ); ?></h1>
            <hr class="wp-header-end">

            <p class="description" style="margin-bottom: 20px;">
                <?php
                printf(
                    /* translators: 1: saved count, 2: total count, 3: percentage */
                    esc_html__( 'Summary: %1$s visitors redirected or served AI content out of %2$s total 404 hits (%3$s%% success rate).', '404fix' ),
                    '<strong>' . esc_html( number_format_i18n( $saved ) ) . '</strong>',
                    '<strong>' . esc_html( number_format_i18n( $stats['total_404s'] ) ) . '</strong>',
                    esc_html( $success_rate )
                );
                ?>
            </p>

            <form method="get">
                <input type="hidden" name="page" value="404fix-activity" />
                <?php
                $table = new FourOhFourFix_Activity_Log_Table();
                $table->prepare_items();
                $table->search_box( __( 'Search', '404fix' ), 'search' );
                $table->display();
                ?>
            </form>
        </div>
        <?php
    }

    /**
     * Render detail view
     *
     * @param int $log_id Log ID.
     */
    private static function render_detail( $log_id ) {
        $log = FourOhFourFix_Logger::get_log( $log_id );

        if ( ! $log ) {
            wp_die( esc_html__( 'Log entry not found.', '404fix' ) );
        }

        $back_url = admin_url( 'admin.php?page=404fix-activity' );
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php esc_html_e( 'Log Entry Details', '404fix' ); ?></h1>
            <a href="<?php echo esc_url( $back_url ); ?>" class="page-title-action"><?php esc_html_e( 'Back to Log', '404fix' ); ?></a>
            <hr class="wp-header-end">

            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e( 'URL Visited', '404fix' ); ?></th>
                    <td><code><?php echo esc_html( $log->url ); ?></code></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Action Taken', '404fix' ); ?></th>
                    <td>
                        <?php
                        $actions = array(
                            'redirect'    => __( 'Smart Redirect', '404fix' ),
                            'ai_page'     => __( 'AI Page Generated', '404fix' ),
                            'suggestions' => __( 'Suggestions Shown', '404fix' ),
                            'fallback'    => __( 'Fallback (404 Page)', '404fix' ),
                            'page_visit'  => __( 'Generated Page Visit', '404fix' ),
                        );
                        echo esc_html( isset( $actions[ $log->action_type ] ) ? $actions[ $log->action_type ] : $log->action_type );
                        ?>
                    </td>
                </tr>
                <?php if ( $log->redirect_to ) : ?>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Redirected To', '404fix' ); ?></th>
                    <td><a href="<?php echo esc_url( $log->redirect_to ); ?>" target="_blank"><?php echo esc_html( $log->redirect_to ); ?></a></td>
                </tr>
                <?php endif; ?>
                <?php if ( $log->page_id ) : ?>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Generated Page', '404fix' ); ?></th>
                    <td>
                        <a href="<?php echo esc_url( get_edit_post_link( $log->page_id ) ); ?>"><?php echo esc_html( get_the_title( $log->page_id ) ); ?></a>
                        (<a href="<?php echo esc_url( get_permalink( $log->page_id ) ); ?>" target="_blank"><?php esc_html_e( 'View', '404fix' ); ?></a>)
                    </td>
                </tr>
                <?php endif; ?>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Date & Time', '404fix' ); ?></th>
                    <td><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $log->created_at ) ); ?></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'IP Address', '404fix' ); ?></th>
                    <td><code><?php echo esc_html( $log->ip_address ?: '—' ); ?></code></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Device', '404fix' ); ?></th>
                    <td><?php echo esc_html( $log->device_type ); ?></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Browser', '404fix' ); ?></th>
                    <td><?php echo esc_html( $log->browser ?: '—' ); ?></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Operating System', '404fix' ); ?></th>
                    <td><?php echo esc_html( $log->os ?: '—' ); ?></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Referrer', '404fix' ); ?></th>
                    <td>
                        <?php if ( $log->referrer ) : ?>
                            <a href="<?php echo esc_url( $log->referrer ); ?>" target="_blank"><?php echo esc_html( $log->referrer ); ?></a>
                        <?php else : ?>
                            <?php esc_html_e( 'Direct visit', '404fix' ); ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'User Agent', '404fix' ); ?></th>
                    <td><small><?php echo esc_html( $log->user_agent ?: '—' ); ?></small></td>
                </tr>
            </table>
        </div>
        <?php
    }
}
