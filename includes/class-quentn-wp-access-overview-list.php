<?php
use QuentnWP\Admin\Utility\Helper;

if (!defined('ABSPATH')) {
    exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once( ABSPATH . 'wp-admin/includes/class-wp-list-table.php' );
}


class Quentn_Wp_Access_Overview extends \WP_List_Table {

    /**
     * Page id for access overview
     *
     * @since  1.0.0
     * @access private
     * @var    int
     */
    private $page_id;

    /**
     * page meta containing quentn page restriction data
     *
     * @since  1.0.0
     * @access private
     * @var    array
     */
    private $quentn_page_restriction_data;

    public function __construct( $page_id, $args = array( ))
    {
        parent::__construct( $args );

        $this->page_id = $page_id;

        $this->quentn_page_restriction_data = get_post_meta( $this->page_id, '_quentn_post_restrict_meta', true );

    }

    /**
     * Load filtered levels for current query
     *
     * @since  1.0.0
     * @access public
     * @return void
     */
    public function prepare_items()
    {
        //get columns to display
        $columns = $this->get_columns();

        //get sortable column
        $sortable = $this->get_sortable_columns();

        //set column headers
        $this->_column_headers = array(
            $columns,
            array(),
            $sortable,
        );

        /** Process bulk action */
        $this->process_bulk_action();

        //apply pagination
        $per_page     = $this->get_items_per_page( 'quentn_access_overview_records_per_page', 20 );
        $current_page = $this->get_pagenum();
        $total_items  = $this->record_count( $this->page_id );


        $this->set_pagination_args( array(
            "total_items" => $total_items,
            "per_page"    => $per_page,
        ));

        $this->items = $this->get_quentn_restrictions( $per_page, $current_page, $this->page_id );

    }

    /**
     * Table columns with titles
     *
     * @since  1.0
     * @return array
     */
    public function get_columns()
    {
        $columns = array(
            'cb'            => "<input type='checkbox' />",
            'email'         => __( 'Email', 'quentn-wp' ),
            'created_at'    => __( 'Created', 'quentn-wp' ),
        );

        //display valid_until field only when page restriction is countdown and countdown is not start from  'first time visit'
        if( isset( $this->quentn_page_restriction_data['countdown'] ) && $this->quentn_page_restriction_data['countdown'] && ( ! isset( $this->quentn_page_restriction_data['access_mode'] ) || $this->quentn_page_restriction_data['access_mode'] != 'first_visit_mode' )  ) {
            $columns['valid_until'] = __( 'Valid Until', 'quentn-wp' );
        }
        $columns['delete-access'] = __( 'Delete', 'quentn-wp' );
        $columns['view_access']       = __( 'View Access', 'quentn-wp' );

        return $columns;
    }

    /**
     * Render checkbox column
     *
     * @since  1.0
     * @param  object $item
     * @return string
     */
    function column_cb( $item ) {
        return sprintf(
            '<input type="checkbox" name="quentn-bulk-delete-access[]" value="%s" /><input type="hidden" name="page_id" value="%d" />', esc_attr( $item['page_id'] . '|' . $item['email'] ), $item['page_id']
        );
    }

    /**
     * Default fallback for column render
     *
     * @since  1.0
     * @param  object  $item
     * @param  string  $column_name
     * @return mixed
     */
    public function column_default( $item, $column_name )
    {
        $delete_nonce = wp_create_nonce( 'qntn_delete_access' );
        $page_id = absint( $item['page_id'] );
        switch ($column_name) {
            case 'email':
                return esc_html( $item['email'] );
                //case 'created_at_user_readable':
            case 'valid_until':
            case 'email_hash':
                return $item[$column_name];
            case 'created_at':
                $site_time_zone_obj = Helper::get_wp_site_timezone(); //get timezone set by site admin
                $date_created = getdate( $item['created_at'] ); //access created timestamp

                $date = new DateTime( $date_created['year']."-".$date_created['mon']."-".$date_created['mday']." ".$date_created['hours'].":".$date_created['minutes'].":".$date_created['seconds'] );
                $date->setTimezone( $site_time_zone_obj ); //Sets the time zone for the DateTime object
                $date_format = get_option('date_format');
                $time_format = get_option('time_format');
                if( ! empty( $date_format ) && ! empty( $time_format ) ) {
                    return $date->format( $date_format." ".$time_format );
                } else {
                    return $date->format('Y-m-d H:i');
                }

            case 'delete-access':
                return  sprintf( '<a href="?page=%s&action=%s&page_id=%s&email=%s&_wpnonce=%s" onclick="return confirm(\'%s\')" >%s</a>', 'quentn-page-access-overview', 'qntn-delete', $page_id, rawurlencode( trim( $item['email'] ) ), $delete_nonce, esc_js( __( "Are you sure you want to delete?", 'quentn-wp' ) ), esc_html__( "Delete", 'quentn-wp' ) );
            case 'view_access':
                // Sanitize AND unslash the ID (absint is better than sanitize_text_field for IDs)
                $page_id = isset( $_GET['page_id'] ) ? absint( wp_unslash( $_GET['page_id'] ) ) : 0;
                $page_link = get_page_link( $page_id );
                $separator = ( wp_parse_url( $page_link, PHP_URL_QUERY ) ) ? '&' : '?';
                $access_url = $page_link . $separator . 'qntn_wp=' . $item['email_hash'];

                // Return the safe HTML
                return sprintf(
                    "<input name='copy_access_url' type='text' class='get_access_url' readonly value='%s' /><button type='button' class='copy_access_url'>%s</button>",
                    esc_url( $access_url ),
                    __( 'Copy URL', 'quentn-wp' )
                );
            default:
                return __( "no value", 'quentn-wp' );
        }
    }

    /**
     * Render page id column
     *
     * @since  1.0
     * @param  object  $item
     * @return string
     */
    public function column_page_id( $item ) {
        $delete_nonce = wp_create_nonce( 'qntn_delete_access' );
        $action = array(
            'qntn-delete' => sprintf( '<a href="?page=%s&action=%s&page_id=%s&email=%s&_wpnonce=%s">%s</a>', 'quentn-page-access-overview', 'qntn-delete', absint( $item['page_id'] ), rawurlencode( trim( $item['email'] ) ), $delete_nonce, esc_html__( "Delete", 'quentn-wp' ) ),
        );
        return $item['page_id']. $this->row_actions( $action );
    }

    /**
     * Columns to make sortable.
     *
     * @since  1.0.0
     * @return array
     */
    public function get_sortable_columns() {
        $sortable_columns = array(
            'email' => array( 'email', true ),
            'created_at' => array( 'created_at', true )
        );

        return $sortable_columns;
    }


    /**
     * Returns an associative array containing the bulk action
     *
     * @return array
     */
    public function get_bulk_actions() {
        $actions = array(
            'quentn-bulk-delete-access' => __("Delete", 'quentn-wp'),
        );

        return $actions;
    }


    /**
     * Retrieve restrictions data from the database
     *
     * @param int $per_page
     * @param int $page_number
     *
     * @return mixed
     */
    public function get_quentn_restrictions( $per_page = 20, $page_number = 1, $page_id = 0 ) {
        global $wpdb;

        $table_name = $wpdb->prefix . TABLE_QUENTN_RESTRICTIONS;

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names cannot be prepared using placeholders.
        $sql = $wpdb->prepare( "SELECT * FROM {$table_name} WHERE page_id = %d", $page_id );

        if (!empty($_REQUEST['s'])) {
            $search = '%' . $wpdb->esc_like( sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) ) . '%';
            $sql .= $wpdb->prepare(" AND email LIKE %s", $search);
        }

        //set order by, restricted to sortable columns and a known direction
        if ( ! empty( $_REQUEST['orderby'] ) ) {
            $sortable = array_keys( $this->get_sortable_columns() );
            $orderby  = sanitize_key( wp_unslash( $_REQUEST['orderby'] ) );

            if ( in_array( $orderby, $sortable, true ) ) {
                $order = ( ! empty( $_REQUEST['order'] ) && 'DESC' === strtoupper( sanitize_key( wp_unslash( $_REQUEST['order'] ) ) ) ) ? 'DESC' : 'ASC';
                $sql  .= " ORDER BY {$orderby} {$order}";
            }
        }

        $offset = ($page_number - 1) * $per_page;
        $sql .= $wpdb->prepare(" LIMIT %d OFFSET %d", $per_page, $offset);

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql is built only from prepared fragments and an allow-listed ORDER BY.
        $results = $wpdb->get_results( $sql, ARRAY_A );

        $is_countdown = ( isset( $this->quentn_page_restriction_data['countdown'] ) && $this->quentn_page_restriction_data['countdown'] ) ?  true : false ;

        $countdown_type = ( isset( $this->quentn_page_restriction_data['countdown_type'] ) ) ?  $this->quentn_page_restriction_data['countdown_type'] : '' ;

        //in case absolute date, expiry date will be same for all users, but for relative expirty date need to calculate for every user
        $valid_until = '';
        if( $countdown_type == 'absolute' ) {
            $absolute_date = $this->quentn_page_restriction_data['absolute_date'];
            $valid_until_date = new DateTime($absolute_date);

            $date_format = get_option('date_format');
            $time_format = get_option('time_format');
            if( ! empty( $date_format ) && ! empty( $time_format ) ) {
                $valid_until = $valid_until_date->format($date_format." ".$time_format);
            } else {
                $valid_until = $valid_until_date->format('Y-m-d H:i');
            }
        } elseif( $countdown_type == 'relative' ) {
            $hours = ( isset( $this->quentn_page_restriction_data['hours'] ) && $this->quentn_page_restriction_data['hours'] != '' ) ?  $this->quentn_page_restriction_data['hours'] : 0 ;
            $minutes = ( isset( $this->quentn_page_restriction_data['minutes'] ) && $this->quentn_page_restriction_data['minutes'] != '' ) ?  $this->quentn_page_restriction_data['minutes'] : 0 ;
            $seconds = ( isset( $this->quentn_page_restriction_data['seconds'] ) && $this->quentn_page_restriction_data['seconds'] != '' ) ?  $this->quentn_page_restriction_data['seconds'] : 0 ;
            //convert hours, minutes into seconds
            $quentn_page_expirty_inseconds = $hours * 3600 + $minutes * 60 + $seconds;
        }

        //add expiry date for all users
        foreach ( $results as $key => $result ) {
            //if its page restriction type is relative, then count for every user
            if( $is_countdown && $countdown_type == 'relative' ) {
                //page access time start when access assigned to specific user + time valid for page - current time
                $quentn_expiry_page_inseconds = $result['created_at'] + $quentn_page_expirty_inseconds - time();
                //set postfix text
                if( $quentn_expiry_page_inseconds > 0 ) {
                    $text_with_expiry_time = '<span class="qntn-expiration-time-left-text">'.__( 'Remaining time until expiration', 'quentn-wp' ).'</span>';
                } else {
                    $text_with_expiry_time = '<span class="qntn-page-expire-time-text">'.__( 'Ago page has expired', 'quentn-wp' ).'</span>';
                }
                //add number of seconds left to current record array
                $results[$key]['seconds'] = $quentn_expiry_page_inseconds;
                $valid_until = $this->convert_seconds_to_time( abs( $quentn_expiry_page_inseconds ) ) . " " . $text_with_expiry_time;
            }
            //add expiry date/valid until into records we got from database
            $results[$key]['valid_until'] = $valid_until;
        }
        return $results;
    }

    /**
     * Delete a restriction record
     *
     * @param int $page_id
     * @param string $email
     * @return int|bool
     */
    public function delete_restriction( $page_id, $email ) {
        global $wpdb;
        return $wpdb->delete( $wpdb->prefix . TABLE_QUENTN_RESTRICTIONS, [ 'page_id' => $page_id, 'email' => $email ], [ '%d', '%s' ] );
    }

    /**
     * Returns the count of records in the database.
     *
     * @return int
     */
    public function record_count($page_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . TABLE_QUENTN_RESTRICTIONS;

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names cannot be prepared using placeholders.
        $sql = $wpdb->prepare( "SELECT COUNT(*) FROM {$table_name} WHERE page_id = %d", $page_id );

        if (!empty($_REQUEST['s'])) {
            $search = '%' . $wpdb->esc_like( sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) ) . '%';
            $sql .= $wpdb->prepare(" AND email LIKE %s", $search);
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The query is securely prepared on the line directly above.
        return $wpdb->get_var( $sql );
    }

    /**
     * Text when no record found
     *
     * @since  1.0.0
     * @return void
     */
    public function no_items() {
        esc_html_e( 'No record avaliable', 'quentn-wp' );
    }

    /**
     * Displays the list table.
     *
     * @since  1.0.0
     * @access public
     * @return void
     */
    public function display() {

        $this->views();

        parent::display();
    }

    /**
     * Get views (level statuses), Add access button
     *
     * @since  1.0
     * @return array
     */

    public function get_views(){
        $views = array();

        $views['add_access'] = '<a href="#TB_inline?&width=400&height=250&inlineId=qntn-add-access" title="' . __( "Access Overview For Page", "quentn-wp" ). ' ' . esc_html( get_the_title( $this->page_id ) ).'" class="button action thickbox">'.__( 'Add Access', 'quentn-wp' ).'</a>';

        return $views;
    }

    /**
     * process actions
     *
     * @since  1.0.0
     * @access public
     * @return void
     */
    public function process_bulk_action() {

        //process single delete access record
        if ( 'qntn-delete' === $this->current_action() ) {
            // In our file that handles the request, verify the nonce.
            check_admin_referer( 'qntn_delete_access' );
            $this->check_capability();

            $page_id = isset( $_GET['page_id'] ) ? absint( wp_unslash( $_GET['page_id'] ) ) : 0;
            $email = isset( $_GET['email'] ) ? str_replace( " ", "+", sanitize_text_field( wp_unslash( $_GET['email'] ) ) ) : '';
            global $wpdb;
            $num_records_deleted = $wpdb->delete( $wpdb->prefix . TABLE_QUENTN_RESTRICTIONS, array( 'page_id' => $page_id, 'email' => $email ), array( '%d', '%s' ) );
            if ( $num_records_deleted ) {
                do_action( 'quentn_access_revoked', array( $email ), array( $page_id ), QUENTN_WP_ACCESS_REVOKED_MANUALLY );
            }

            wp_safe_redirect( esc_url_raw( remove_query_arg( array( 'action', 'email', '_wpnonce' ), esc_url_raw( add_query_arg( array( 'page_id' => $this->page_id, 'update' => 'quentn-access-deleted', 'delete_count' => $num_records_deleted ) ) ) ) ) );
            exit;

        }

        // If the delete bulk action is triggered
        if ( ( isset( $_REQUEST['action'] ) && $_REQUEST['action'] == 'quentn-bulk-delete-access' )
            || ( isset( $_REQUEST['action2'] ) && $_REQUEST['action2'] == 'quentn-bulk-delete-access' )
        ) {
            // Nonce field is printed by WP_List_Table::display_tablenav().
            check_admin_referer( 'bulk-' . $this->_args['plural'] );
            $this->check_capability();

            global $wpdb;

            $delete_restrict_pages_ids = isset( $_REQUEST['quentn-bulk-delete-access'] ) ? array_values( array_map( 'sanitize_text_field', (array) wp_unslash( $_REQUEST['quentn-bulk-delete-access'] ) ) ) : array();

            if( ! empty( $delete_restrict_pages_ids ) ) {
                //delete multiple accesses
                $placeholders = implode(',', array_fill(0, count($delete_restrict_pages_ids), '%s'));
                $table_name = $wpdb->prefix . TABLE_QUENTN_RESTRICTIONS;

                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names and dynamic IN clauses cannot be prepared using placeholders.
                $query = $wpdb->prepare(
                    "DELETE FROM {$table_name} 
                    WHERE CONCAT_WS('|', page_id, email) IN ($placeholders)",
                    $delete_restrict_pages_ids
                );

                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The query is securely prepared on the line directly above.
                $num_records_deleted = $wpdb->query( $query );

                //add and remove items from a query string
                wp_safe_redirect( esc_url_raw( remove_query_arg( array( 'action', 'action2', '_wpnonce', '_wp_http_referer', 'quentn-bulk-delete-access' ), esc_url_raw(add_query_arg( array( 'page_id' => $this->page_id, 'update' => 'quentn-access-deleted', 'delete_count' => $num_records_deleted ) ) ) ) ) );
                exit;
            }
        }

        //process when access is added in wp
        if( isset( $_GET['update'] ) and $_GET['update'] == 'quentn-direct-access-add' ) {

            global $wpdb;
            check_admin_referer( 'qntn_direct_access_nonce', 'qntn_direct_access_submit_nonce' );
            $this->check_capability();
            $email = isset( $_REQUEST['email_direct_access'] ) ? sanitize_email( wp_unslash( $_REQUEST['email_direct_access'] ) ) : '';
            //if email is not valid, then display error message and redirect
            if ( ! is_email( $email ) ) {
                wp_safe_redirect( esc_url_raw( add_query_arg( array( 'page_id' => $this->page_id, 'update' => 'quentn-direct-access-email-invalid' ) ) ) );
                exit;
            }

            //add/update access, if email address already exist, then only its creation date will be updated
            if( $wpdb->replace( $wpdb->prefix . TABLE_QUENTN_RESTRICTIONS, array( 'page_id' => $this->page_id, 'email' => $email, 'email_hash' => hash( 'sha256', $email ), 'created_at' => time() ), array( '%d', '%s', '%s', '%d' ) ) ) {
                do_action( 'quentn_access_granted', array( $email ), array( $this->page_id ), QUENTN_WP_ACCESS_ADDED_MANUALLY );
                wp_safe_redirect( esc_url_raw( remove_query_arg( array( 'qntn_direct_access_submit_nonce', 'email_direct_access' ), esc_url_raw( add_query_arg( array( 'update' => 'quentn-direct-access-add-success' ) ) ) ) ) );
                exit;
            } else {
                wp_safe_redirect( esc_url_raw( remove_query_arg( array( 'qntn_direct_access_submit_nonce', 'email_direct_access' ), esc_url_raw( add_query_arg( array( 'update' => 'quentn-direct-access-add-failed' ) ) ) ) ) );
                exit;
            }
        }
    }

    /**
     * Stop if the current user is not allowed to manage access restrictions
     *
     * @since  1.2.18
     * @access private
     * @return void
     */
    private function check_capability() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'quentn-wp' ), 403 );
        }
    }

    /**
     * Convert seconds to time
     *
     * @param int $seconds
     * @return string
     */
    public function convert_seconds_to_time( $seconds ) {

        $date1    = new DateTime( "@0" );
        $date2    = new DateTime( "@$seconds" );
        $interval = date_diff( $date1, $date2 );

        // Calculate and translate each piece individually
        /* translators: %s: number of years */
        $years   = sprintf( _n( '%s Year', '%s Years', $interval->y, 'quentn-wp' ), $interval->y );

        /* translators: %s: number of months */
        $months  = sprintf( _n( '%s Month', '%s Months', $interval->m, 'quentn-wp' ), $interval->m );

        /* translators: %s: number of days */
        $days    = sprintf( _n( '%s Day', '%s Days', $interval->d, 'quentn-wp' ), $interval->d );

        /* translators: %s: number of hours */
        $hours   = sprintf( _n( '%s Hour', '%s Hours', $interval->h, 'quentn-wp' ), $interval->h );

        /* translators: %s: number of minutes */
        $minutes = sprintf( _n( '%s Minute', '%s Minutes', $interval->i, 'quentn-wp' ), $interval->i );

        // Combine them using a single translated format string based on interval size
        if ( $interval->y ) {
            /* translators: 1: Years, 2: Months, 3: Days, 4: Hours, 5: Minutes */
            $format = esc_attr__( '%1$s, %2$s, %3$s, %4$s and %5$s', 'quentn-wp' );
            return sprintf( $format, $years, $months, $days, $hours, $minutes );

        } elseif ( $interval->m ) {
            /* translators: 1: Months, 2: Days, 3: Hours, 4: Minutes */
            $format = esc_attr__( '%1$s, %2$s, %3$s and %4$s', 'quentn-wp' );
            return sprintf( $format, $months, $days, $hours, $minutes );

        } elseif ( $interval->d ) {
            /* translators: 1: Days, 2: Hours, 3: Minutes */
            $format = esc_attr__( '%1$s, %2$s and %3$s', 'quentn-wp' );
            return sprintf( $format, $days, $hours, $minutes );

        } elseif ( $interval->h ) {
            /* translators: 1: Hours, 2: Minutes */
            $format = esc_attr__( '%1$s and %2$s', 'quentn-wp' );
            return sprintf( $format, $hours, $minutes );

        } else {
            // Minutes is already translated above, just return it escaped
            return esc_attr( $minutes );
        }
    }
}

/**
 * Display access listing
 *
 * @since  1.0.0
 * @return void
 */

function quentn_show_data_access_overview_list() {

    //if someone try to access page without page id, then redirect to list of all restricted pages
    if( ! isset($_REQUEST['page_id'] ) ) {
        wp_safe_redirect( admin_url( 'admin.php?page=quentn-access-pages-restrictions' ) );
        exit;
    }

    $page_id = absint( wp_unslash( $_REQUEST['page_id'] ) );
    $qntn_list_table = new Quentn_Wp_Access_Overview( $page_id );

    // Get current screen
    $screen = get_current_screen();

    // Add screen option if not already added
    if (!empty($screen) && !$screen->get_option('per_page')) {
        add_screen_option('per_page', [
            'default' => 20,
            'option' => 'quentn_access_overview_records_per_page',
            'label' => __('Records per page', 'quentn-wp')
        ]);
    }

    $qntn_list_table->prepare_items();

    ?>

    <h3>
        <?php
        printf(
        /* translators: %s: the title of the WordPress page */
            esc_attr__( 'Access Overview For Page %s', 'quentn-wp' ),
            esc_attr( get_the_title( $page_id ) )
        );
        ?>
    </h3>

    <form method="get">
        <?php  $qntn_list_table->search_box(__('Search Email', 'quentn-wp' ), "search_email_id");  ?>
        <input name='page' value="quentn-page-access-overview" type="hidden">
        <input name='page_id' value="<?php echo esc_attr( $page_id ) ?>" type="hidden">
        <?php  $qntn_list_table->display(); ?>
    </form>
    <div id='qntn-add-access' style='display:none;'>
        <p>
        <form method="get" name="frm-email-direct-access" id="frm-email-direct-access" >
            <table>
                <tr>
                    <td><?php esc_html_e('Email', 'quentn-wp' ) ?></td>
                    <td><input required type="email"  name='email_direct_access' id='email_direct_access' size='25'>
                        <input name='page' type="hidden" value="quentn-page-access-overview">
                        <input name='page_id' type="hidden" value="<?php echo esc_attr( $page_id ) ?>">
                        <input name='update' type="hidden" value="quentn-direct-access-add">
                        <?php wp_nonce_field( 'qntn_direct_access_nonce', 'qntn_direct_access_submit_nonce' ); ?>
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <input type="submit" value="<?php esc_html_e('Add Access', 'quentn-wp' ) ?>" class="button action" id="submit_email">
                    </td>
                </tr>
            </table>
        </form>
        </p>
    </div>

    <?php
}

quentn_show_data_access_overview_list();