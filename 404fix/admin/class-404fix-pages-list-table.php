<?php
/**
 * Pages List Table
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Class FourOhFourFix_Pages_List_Table
 */
class FourOhFourFix_Pages_List_Table extends WP_List_Table {

    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct( array(
            'singular' => __( 'Page', '404fix' ),
            'plural'   => __( 'Pages', '404fix' ),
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
            'cb'           => '<input type="checkbox" />',
            'title'        => __( 'Title', '404fix' ),
            'original_url' => __( 'Original URL', '404fix' ),
            'status'       => __( 'Status', '404fix' ),
            'seo_status'   => __( 'SEO', '404fix' ),
            'visits'       => __( 'Visits', '404fix' ),
            'date'         => __( 'Created', '404fix' ),
        );
    }

    /**
     * Get sortable columns
     *
     * @return array
     */
    public function get_sortable_columns() {
        return array(
            'title'  => array( 'title', false ),
            'visits' => array( 'visits', true ),
            'date'   => array( 'date', true ),
        );
    }

    /**
     * Get bulk actions
     *
     * @return array
     */
    public function get_bulk_actions() {
        return array(
            'publish'      => __( 'Publish', '404fix' ),
            'draft'        => __( 'Move to Draft', '404fix' ),
            'archive'      => __( 'Archive', '404fix' ),
            'seo_approve'  => __( 'Approve for Indexing', '404fix' ),
            'seo_reject'   => __( 'Remove from Indexing', '404fix' ),
            'delete'       => __( 'Delete Permanently', '404fix' ),
        );
    }

    /**
     * Prepare items
     */
    public function prepare_items() {
        $per_page = 20;
        $current_page = $this->get_pagenum();

        // Handle bulk actions
        $this->process_bulk_action();

        // Get data
        $args = array(
            'post_type'      => FourOhFourFix_CPT_Manager::POST_TYPE,
            'posts_per_page' => $per_page,
            'paged'          => $current_page,
            'post_status'    => array( 'publish', 'draft', 'archived' ),
        );

        // Handle search
        if ( ! empty( $_GET['s'] ) ) {
            $args['s'] = sanitize_text_field( wp_unslash( $_GET['s'] ) );
        }

        // Handle status filter
        if ( ! empty( $_GET['post_status'] ) ) {
            $args['post_status'] = sanitize_text_field( wp_unslash( $_GET['post_status'] ) );
        }

        // Handle sorting
        if ( ! empty( $_GET['orderby'] ) ) {
            switch ( $_GET['orderby'] ) {
                case 'visits':
                    $args['meta_key'] = '_404fix_visits';
                    $args['orderby']  = 'meta_value_num';
                    break;
                default:
                    $args['orderby'] = sanitize_text_field( wp_unslash( $_GET['orderby'] ) );
            }
        }

        if ( ! empty( $_GET['order'] ) ) {
            $args['order'] = strtoupper( sanitize_text_field( wp_unslash( $_GET['order'] ) ) ) === 'ASC' ? 'ASC' : 'DESC';
        }

        $query = new WP_Query( $args );

        $this->items = $query->posts;

        // Set pagination
        $this->set_pagination_args( array(
            'total_items' => $query->found_posts,
            'per_page'    => $per_page,
            'total_pages' => $query->max_num_pages,
        ) );

        // Set column headers
        $this->_column_headers = array(
            $this->get_columns(),
            array(),
            $this->get_sortable_columns(),
        );
    }

    /**
     * Process bulk actions
     */
    private function process_bulk_action() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'bulk-' . $this->_args['plural'] ) ) {
            return;
        }

        $action = $this->current_action();
        $ids    = isset( $_POST['page_ids'] ) ? array_map( 'absint', $_POST['page_ids'] ) : array();

        if ( empty( $ids ) ) {
            return;
        }

        switch ( $action ) {
            case 'publish':
                foreach ( $ids as $id ) {
                    wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
                }
                break;

            case 'draft':
                foreach ( $ids as $id ) {
                    wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
                }
                break;

            case 'archive':
                foreach ( $ids as $id ) {
                    wp_update_post( array( 'ID' => $id, 'post_status' => 'archived' ) );
                }
                break;

            case 'delete':
                foreach ( $ids as $id ) {
                    wp_delete_post( $id, true );
                }
                break;

            case 'seo_approve':
                foreach ( $ids as $id ) {
                    FourOhFourFix_CPT_Manager::set_seo_approved( $id, true );
                }
                break;

            case 'seo_reject':
                foreach ( $ids as $id ) {
                    FourOhFourFix_CPT_Manager::set_seo_approved( $id, false );
                }
                break;
        }
    }

    /**
     * Column: Checkbox
     *
     * @param WP_Post $item Post object.
     * @return string
     */
    public function column_cb( $item ) {
        return sprintf(
            '<input type="checkbox" name="page_ids[]" value="%d" />',
            $item->ID
        );
    }

    /**
     * Column: Title
     *
     * @param WP_Post $item Post object.
     * @return string
     */
    public function column_title( $item ) {
        $edit_link = get_edit_post_link( $item->ID );
        $view_link = get_permalink( $item->ID );

        $actions = array(
            'edit'    => sprintf( '<a href="%s">%s</a>', esc_url( $edit_link ), esc_html__( 'Edit', '404fix' ) ),
            'view'    => sprintf( '<a href="%s" target="_blank">%s</a>', esc_url( $view_link ), esc_html__( 'View', '404fix' ) ),
        );

        if ( $item->post_status === 'draft' ) {
            $publish_url = wp_nonce_url(
                admin_url( 'admin.php?page=404fix-pages&action=publish&id=' . $item->ID ),
                '404fix_publish_page'
            );
            $actions['publish'] = sprintf( '<a href="%s">%s</a>', esc_url( $publish_url ), esc_html__( 'Publish', '404fix' ) );
        }

        $delete_url = wp_nonce_url(
            admin_url( 'admin.php?page=404fix-pages&action=delete&id=' . $item->ID ),
            '404fix_delete_page'
        );
        $actions['delete'] = sprintf(
            '<a href="%s" class="delete" onclick="return confirm(\'%s\');">%s</a>',
            esc_url( $delete_url ),
            esc_js( __( 'Are you sure you want to delete this page?', '404fix' ) ),
            esc_html__( 'Delete', '404fix' )
        );

        return sprintf(
            '<strong><a href="%s">%s</a></strong>%s',
            esc_url( $edit_link ),
            esc_html( $item->post_title ),
            $this->row_actions( $actions )
        );
    }

    /**
     * Column: Original URL
     *
     * @param WP_Post $item Post object.
     * @return string
     */
    public function column_original_url( $item ) {
        return esc_html( get_post_meta( $item->ID, '_404fix_original_url', true ) );
    }

    /**
     * Column: Status
     *
     * @param WP_Post $item Post object.
     * @return string
     */
    public function column_status( $item ) {
        $status_labels = array(
            'publish'  => __( 'Published', '404fix' ),
            'draft'    => __( 'Draft', '404fix' ),
            'archived' => __( 'Archived', '404fix' ),
        );

        $label = isset( $status_labels[ $item->post_status ] ) ? $status_labels[ $item->post_status ] : $item->post_status;

        return sprintf(
            '<span class="fourohfourfix-status fourohfourfix-status-%s">%s</span>',
            esc_attr( $item->post_status ),
            esc_html( $label )
        );
    }

    /**
     * Column: SEO Status
     *
     * @param WP_Post $item Post object.
     * @return string
     */
    public function column_seo_status( $item ) {
        $is_approved = FourOhFourFix_CPT_Manager::is_seo_approved( $item->ID );

        if ( $is_approved ) {
            $toggle_url = wp_nonce_url(
                admin_url( 'admin.php?page=404fix-pages&action=seo_reject&id=' . $item->ID ),
                '404fix_seo_toggle'
            );
            return sprintf(
                '<span class="fourohfourfix-seo-status fourohfourfix-seo-approved" title="%s">
                    <span class="dashicons dashicons-yes-alt"></span>
                    <a href="%s" class="seo-toggle-link">%s</a>
                </span>',
                esc_attr__( 'Approved for indexing', '404fix' ),
                esc_url( $toggle_url ),
                esc_html__( 'Indexed', '404fix' )
            );
        } else {
            $toggle_url = wp_nonce_url(
                admin_url( 'admin.php?page=404fix-pages&action=seo_approve&id=' . $item->ID ),
                '404fix_seo_toggle'
            );
            return sprintf(
                '<span class="fourohfourfix-seo-status fourohfourfix-seo-noindex" title="%s">
                    <span class="dashicons dashicons-hidden"></span>
                    <a href="%s" class="seo-toggle-link">%s</a>
                </span>',
                esc_attr__( 'Not indexed (noindex)', '404fix' ),
                esc_url( $toggle_url ),
                esc_html__( 'No Index', '404fix' )
            );
        }
    }

    /**
     * Column: Visits
     *
     * @param WP_Post $item Post object.
     * @return string
     */
    public function column_visits( $item ) {
        return esc_html( get_post_meta( $item->ID, '_404fix_visits', true ) ?: 0 );
    }

    /**
     * Column: Date
     *
     * @param WP_Post $item Post object.
     * @return string
     */
    public function column_date( $item ) {
        return esc_html( get_the_date( '', $item ) );
    }

    /**
     * Default column
     *
     * @param WP_Post $item        Post object.
     * @param string  $column_name Column name.
     * @return string
     */
    public function column_default( $item, $column_name ) {
        return '';
    }

    /**
     * Get views
     *
     * @return array
     */
    protected function get_views() {
        $counts = FourOhFourFix_CPT_Manager::get_counts();
        $current = isset( $_GET['post_status'] ) ? sanitize_text_field( wp_unslash( $_GET['post_status'] ) ) : '';

        $views = array();

        // All
        $views['all'] = sprintf(
            '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
            esc_url( admin_url( 'admin.php?page=404fix-pages' ) ),
            empty( $current ) ? 'current' : '',
            esc_html__( 'All', '404fix' ),
            absint( $counts['total'] )
        );

        // Published
        $views['publish'] = sprintf(
            '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
            esc_url( admin_url( 'admin.php?page=404fix-pages&post_status=publish' ) ),
            $current === 'publish' ? 'current' : '',
            esc_html__( 'Published', '404fix' ),
            absint( $counts['published'] )
        );

        // Draft
        $views['draft'] = sprintf(
            '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
            esc_url( admin_url( 'admin.php?page=404fix-pages&post_status=draft' ) ),
            $current === 'draft' ? 'current' : '',
            esc_html__( 'Draft', '404fix' ),
            absint( $counts['draft'] )
        );

        // Archived
        if ( $counts['archived'] > 0 ) {
            $views['archived'] = sprintf(
                '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
                esc_url( admin_url( 'admin.php?page=404fix-pages&post_status=archived' ) ),
                $current === 'archived' ? 'current' : '',
                esc_html__( 'Archived', '404fix' ),
                absint( $counts['archived'] )
            );
        }

        return $views;
    }

    /**
     * Display the table
     */
    public function display() {
        $this->views();
        parent::display();
    }
}
