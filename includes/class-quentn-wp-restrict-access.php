<?php

use QuentnWP\Admin\Utility\Helper;

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class Quentn_Wp_Restrict_Access
{
	private $replacement_values = array();

	/**
	 * Initialize the class and set its properties.
	 */
	public function __construct() {
		add_shortcode( 'quentn_flipclock', array( $this, 'get_flipclock_shortcode' ) );
		add_filter( 'the_content', array( $this, 'quentn_content_permission_check' ), PHP_INT_MAX );
		//restrict content in case page is build using thrive template builder
		add_filter( 'tve_landing_page_content', array( $this, 'quentn_content_permission_check' ), PHP_INT_MAX );

		add_action( 'wp_head', array( $this, 'set_countdown_clock' ) );
	}

	/**
	 * Get clock shortcode
	 *
	 * @since  1.0.0
	 * @access public
	 * @return string
	 */
	public function get_flipclock_shortcode() {
		if ( current_user_can( 'edit_pages' ) ) {
			return '';
		}

		return "<div class='quentn-flipclock quentn-shortcode'></div>";
	}

	/**
	 * Return an instance of this class.
	 *
	 * @since 1.0.0
	 * @return object A single instance of this class.
	 */
	public static function get_instance() {
		static $instance = null;
		if ( is_null( $instance ) ) {
			$instance = new self;
		}

		return $instance;
	}

	/**
	 * Check access right to page content
	 *
	 * @since  1.0.0
	 * @access public
	 * @return string
	 *
	 */
	public function quentn_content_permission_check( $content ) {

		$content = $this->render_placeholders( $content );

		//if user can edit posts permission or page restriction is not avtive, return content
		if ( current_user_can( 'edit_pages' ) || ! $page_meta = $this->get_quentn_post_restrict_meta() ) {
			return $content;
		}

		// Do not cache this page
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', 1 );
		}

		$is_display_content = false;

		$complete_access_emails_list_raw = $this->get_access_emails();
		$complete_access_emails_list = array_unique( $complete_access_emails_list_raw );
		$is_access_countdown = false;
		//If page restriction is countdown then check expiry time
		if ( isset( $page_meta['countdown'] ) && $page_meta['countdown'] ) {
			$is_access_countdown = true;
			$countdown_access = $this->get_countdown_access();
			$access_email = $countdown_access['email'];
			if ( $countdown_access['remaining_time'] > 0 ) {
				$is_display_content = true;
			}
		} else { //if it is not countdown then check its access from database
			$get_user_access = $this->get_user_access( $complete_access_emails_list );
			$access_email = $get_user_access['email'];
			if ( ! empty( $get_user_access ) ) {
				$is_display_content = true;
			}
		}

		//set cookie if it is new email address
		$get_access_email = $this->get_new_access();
		if ( $get_access_email ) {
			$this->set_cookie_data( $get_access_email );
		}
		//return content if user is authorized
		if ( $is_display_content ) {
			do_action( 'quentn_user_visit_restricted_page', get_the_ID(), $access_email );
			return $content;
		}

		//when countdown is 'first_visit_mode' then we don't save any log because it has nothing to do with email
		if ( ! empty( $complete_access_emails_list ) && ( ! $is_access_countdown || $countdown_access['access_mode'] != 'first_visit_mode' ) ) {
			do_action( 'quentn_user_access_denied', get_the_ID(), array_unique( $complete_access_emails_list ) );
		}
		//page user is not allowed, then redirect/display message
        if ( $page_meta['redirection_type'] == 'restricted_url' && $page_meta['redirect_url'] != '' ) {
            //todo avoid rest api call, need to find a better way
            if ( strpos( Helper::get_current_url(), 'wp-json' ) === false ) {
                // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Admin-defined redirection URL. Must allow external domains for custom sales funnels or partner links.
                wp_redirect( $page_meta['redirect_url'] );
                exit;
            }
        } else {
			$error_message = ! empty( $page_meta['error_message'] ) ? $page_meta['error_message'] : '<h3>' . __( 'Access denied', 'quentn-wp' ) . '</h3>';
			return apply_filters( 'quentn_access_denied_error_message', $error_message );
		}
	}

	/**
	 * Modify title of site
	 *
	 * @since  1.0.0
	 * @access public
	 * @param string $title
	 * @return string
	 */
	public function quentn_change_page_title( $title ) {
		return $this->render_placeholders( $title );
	}

	/**
	 * Replace Mustache placeholders, e.g. {{first_name}}, with the data of the visitor
	 *
	 * @since  1.2.19
	 * @access private
	 * @param string $content
	 * @return string
	 */
	private function render_placeholders( $content ) {
		$has_placeholders = is_string( $content ) && strpos( $content, '{{' ) !== false;

		//the data of a qntn link is saved for later visits, so it has to be processed even if this page has no placeholders
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Processing inbound tracking link from external CRM/Email system. A WordPress nonce cannot be provided.
		if ( $has_placeholders || isset( $_GET['qntn'] ) ) {
			$this->set_replacement_values();
		}

		if ( ! $has_placeholders ) {
			return $content;
		}

		//The values can come from the url. Escape them here instead of in Mustache, which would output {{{name}}} and
		//{{&name}} unescaped and leaves single quotes as they are.
		$values = array_map( 'esc_html', $this->get_replacement_values() );
		$m      = new Mustache_Engine( array(
			'escape' => function( $value ) {
				return $value;
			},
		) );

		try {
			return $m->render( $content, $values );
		} catch ( Mustache_Exception $e ) {
			//not a valid template, e.g. a code sample containing {{#if}}: show it unchanged instead of breaking the page
			return $content;
		}
	}

	/**
	 * Set hash value for mustache
	 *
	 * @since  1.0.0
	 * @access public
	 * @return string
	 */
	//todo call this function only once for both filters 'the_content' and 'the_title'
	public function set_replacement_values() {

		//get replacement values from url
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading URL parameters for template replacement only. No state-changing actions are performed.
        $get_url_values = $_GET;
        unset( $get_url_values['qntn'] );
        if ( ! empty( $get_url_values ) ) {
            $this->add_replacement_values( $get_url_values );
        }

		//-wp user if logged in then we will get replacement values from wp user object
		$current_user = wp_get_current_user();
		if ( $current_user->ID ) {
			$set_replace_values = array();
			if ( $current_user->first_name != '' ) {
				$set_replace_values['first_name'] = $current_user->first_name;
			}
			if ( $current_user->last_name != '' ) {
				$set_replace_values['last_name'] = $current_user->last_name;
			}
			if ( $current_user->user_email != '' ) {
				$set_replace_values['email'] = $current_user->user_email;
			}

			if ( ! empty( $set_replace_values ) ) {
				$this->add_replacement_values( $set_replace_values );
			}

		}

		//if replacement values send by quentn
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Processing inbound tracking link from external CRM/Email system. A WordPress nonce cannot be provided.
		if ( isset( $_GET['qntn'] ) ) {
			//decode quentn values
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Processing inbound tracking link from external CRM.
            $qntn = sanitize_text_field( wp_unslash( $_GET['qntn'] ) );
			$qntn_values = json_decode( base64_decode( $qntn ), true );

			//add quentn values in replacement values
			if ( ! empty( $qntn_values ) ) {
				$this->add_replacement_values( $qntn_values );
			}

			//if quentn values have additional data along with email address, then add it into cookies and save it in database
			if ( isset( $qntn_values['email'] ) && is_email( sanitize_email( $qntn_values['email'] ) ) && count( $qntn_values ) > 1 ) {
				$email = sanitize_email( $qntn_values['email'] );
				unset( $qntn_values['email'] );
				//set cookie
				$this->set_quentn_user_data_cookie( $email, $qntn_values );
				global $wpdb;
				//add it in database
				$wpdb->replace( $wpdb->prefix . TABLE_QUENTN_USER_DATA, [ 'email'  => $email,
				                                                          'fields' => serialize( $qntn_values )
				], [ '%s', '%s' ] );
			}
		} else { //if no qntn values in url
			$valid_email_in_url = '';
			$quentn_cookie      = $this->get_json_cookie( 'qntn_wp_access' );
			$user_data          = array();
			//try to find if there is any valid email address in the url
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Scanning inbound URL parameters for an email address. No state-changing actions are performed.
			foreach ( $_GET as $value ) {
				if ( ! is_string( $value ) ) {
					continue;
				}
				if ( is_email( str_replace( " ", "+", sanitize_email( $value ) ) ) ) {
					$valid_email_in_url = $value;
					break;
				}
			}
			//if there is valid email address in the url
			if ( $valid_email_in_url != '' ) {
				$url_email_hash = hash( 'sha256', $valid_email_in_url );
				//then try to find this email data in the cookie
				if ( isset( $quentn_cookie['qntn_user_data'] ) && array_key_exists( $url_email_hash, $quentn_cookie['qntn_user_data'] ) ) {
					$user_data = $quentn_cookie['qntn_user_data'][ $url_email_hash ];
					//decode cookie data
					$user_data = array_map( array( $this, 'decode_cookie_values' ), $user_data );
				} else { //if there is valid email in url and no data found in cookie for that email address, try to find it in database
					global $wpdb;
					$table_qntn_user_data = $wpdb->prefix . TABLE_QUENTN_USER_DATA;
                    $user_data = $wpdb->get_results(
                    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names cannot be prepared using placeholders.
                        $wpdb->prepare( "SELECT fields FROM {$table_qntn_user_data} WHERE email = %s", $valid_email_in_url ) );
					if ( ! empty( $user_data ) ) {
						//only arrays of scalar values are stored here, never instantiate objects
						$user_data = unserialize( $user_data[0]->fields, array( 'allowed_classes' => false ) );
						$user_data = is_array( $user_data ) ? $user_data : array();
					}
				}
			} elseif ( isset( $quentn_cookie['qntn_user_data'] ) ) { //if not valid email address in the url then get latest data from cookie saved
				$user_data = end( $quentn_cookie['qntn_user_data'] );
				$user_data = array_map( array( $this, 'decode_cookie_values' ), $user_data );
			}
			//if we have user data then add it in replacement values
			if ( ! empty( $user_data ) ) {
				$this->add_replacement_values( $user_data );
			}
		}
	}

	/**
	 * Set replacement value within the page content
	 *
	 * @param array $user_data
	 *
	 * @since  1.0.0
	 * @access public
	 * @return array
	 */
	public function add_replacement_values( array $user_data ) {
		foreach ( $user_data as $key => $value ) {
			$sanitize_key = sanitize_key( $key );
			if ( ! array_key_exists( $sanitize_key, $this->replacement_values ) ) {
				$this->replacement_values[ $sanitize_key ] = sanitize_text_field( $value );
			}
		}
	}

	/**
	 * Get replacement value
	 *
	 * @since  1.0.0
	 * @access public
	 * @return array
	 */
	public function get_replacement_values() {
		return $this->replacement_values;
	}

    /**
     * Encode value to save in cookie
     *
     * @since  1.0.0
     * @access public
     * @param string $val value to be encoded
     * @return string
     */
    public function encode_cookie_values( $val ) {
         return base64_encode( $val );
    }

    /**
     * Decode value get from cookie
     *
     * @since  1.0.0
     * @access public
     * @param string $val value to be decoded
     * @return string
     */
    public function decode_cookie_values( $val ) {
         return base64_decode( $val );
    }

    /**
     * Get email addresses to check access
     *
     * @since  1.0.0
     * @access public
     * @return array
     */
    public function get_access_emails() {
        $get_access_emails = array();

		//get email address if it is in url/ new access
		$get_access_email = $this->get_new_access();
		//if it is new access/in url then add it in access emails list
		if ( $get_access_email ) {
			$get_access_emails = array( $get_access_email );
		}

		//get already saved cookie value if dont find in url
		if ( empty( $get_access_emails ) ) {
			$cookie_saved_data = $this->get_json_cookie( 'qntn_wp_access' );
			//get access emails of all pages from cookie
			$get_all_access_emails = ( isset( $cookie_saved_data['access'] ) ) ? $cookie_saved_data['access'] : array();
			if ( ! empty( $get_all_access_emails ) ) {
				foreach ( $get_all_access_emails as $get_access_page_emails ) { //loop through all access for each page
					foreach ( $get_access_page_emails as $get_access_page_email ) { //each page can have multiple access emails, add all of them
						$get_access_emails[] = $get_access_page_email;
					}
				}
			}
		}

		return $get_access_emails;
	}


    /**
     * Check if user is first time visiting restricted page
     *
     * @since  1.0.0
     * @access public
     * @return bool
     */

	public function is_new_visitor() {
		return ( ! isset( $this->get_json_cookie( 'qntn_wp_access' )['is_visited'][ get_the_ID() ] ) ) ? true : false;
	}

    /**
     * Get new access if it is in url
     *
     * @since  1.0.0
     * @access public
     * @return string|boolean
     */
    public function get_new_access() {

		$get_new_access = false;

		if ( isset( $_GET["qntn_wp"] ) ) { //get email address if it is in qntn query string
            //qntn_wp is expected to be a sha256 email hash, ignore anything else
            $qntn_wp = sanitize_text_field( wp_unslash( $_GET["qntn_wp"] ) );
            if ( preg_match( '/^[a-f0-9]{64}$/', $qntn_wp ) ) {
                $get_new_access = $qntn_wp;
            }
		} elseif ( isset( $_GET["qntn"] ) ) { //qntn is used when request is created from quentn, it is expected in base64 and json encoded
			$qntn = json_decode( base64_decode( sanitize_text_field( wp_unslash( $_GET["qntn"] ) ) ), true );
			if ( isset( $qntn['email'] ) && is_email( sanitize_email( $qntn['email'] ) ) ) { //if there is valid email in data send by quentn
				$get_new_access = hash( 'sha256', sanitize_email( $qntn['email'] ) );
			}
		} elseif ( isset( $_GET["email"] ) ) { //if there is plain email address in url
			$email          = str_replace( " ", "+", sanitize_email( wp_unslash( $_GET["email"] ) ) );
			$get_new_access = hash( 'sha256', $email );
		}

		return $get_new_access;
	}

    /**
     * Set current time as starting time for first time visitor of page in quentn cookie
     *
     * @since  1.0.0
     * @access public
     * @return void
     */
    public function set_visitor_cookie() {
        //get the existing quentn cookie
        $cookie_saved_data = $this->get_json_cookie( 'qntn_wp_access' );

		//set current time as starting time of visitor
		$set_visited_time = array(
			get_the_ID() => time(),
		);

		//if is_visited key is already set then just add current on into existing one
		if ( isset( $cookie_saved_data['is_visited'] ) ) {
			$set_visited_time = $set_visited_time + $cookie_saved_data['is_visited'];
		}

		$set_visitors_data['is_visited'] = $set_visited_time;

		//merge all data into existing quentn cookie data
		$cookie_data = array_merge( $cookie_saved_data, $set_visitors_data );

		//set cookie
		$this->set_json_cookie( 'qntn_wp_access', $cookie_data );
	}

    /**
     * Save user data in the cookie, used for placeholders
     *
     * @since  1.0.0
     * @access public
     * @param  string $access_email email address of user
     * @param  array $data data of user e.g first_name, last_name
     * @return string
     */
    public function set_quentn_user_data_cookie( $access_email, $data ) {

		//get the existing quentn cookie
		$cookie_saved_data = $this->get_json_cookie( 'qntn_wp_access' );
		$data              = array_map( array( $this, 'encode_cookie_values' ), $data );
		$email_hash_key    = hash( 'sha256', $access_email );

		//if this page access is not created
		if ( ! isset( $cookie_saved_data['qntn_user_data'][ $email_hash_key ] ) ) {

			//if no access is created then add access key in array
			if ( ! isset( $cookie_saved_data['qntn_user_data'] ) ) {
				$cookie_saved_data['qntn_user_data'] = array();
			}

			//add page id to access
			$add_page_id                         = array(
				$email_hash_key => $data,
			);
			$cookie_saved_data['qntn_user_data'] = $cookie_saved_data['qntn_user_data'] + $add_page_id;

		} else {
			$cookie_saved_data['qntn_user_data'][ $email_hash_key ] = $data;
		}

		$this->set_json_cookie( 'qntn_wp_access', $cookie_saved_data );
	}

    /**
     * Set cookie data for different pages with access email addresses
     *
     * @since  1.0.0
     * @access public
     * @param string $access_email emails need to add in existing quentn cookie
     * @return array
     */
    public function set_cookie_data( $access_email ) {

		//get the existing quentn cookie
		$cookie_saved_data = $this->get_json_cookie( 'qntn_wp_access' );

		//if this page access is not created
		if ( ! isset( $cookie_saved_data['access'][ get_the_ID() ] ) ) {
			//if no access is created then add access key in array
			if ( ! isset( $cookie_saved_data['access'] ) ) {
				$cookie_saved_data['access'] = array();
			}

			//add page id to access
			$add_page_id = array(
				get_the_ID() => [ $access_email ],
			);
			$cookie_saved_data['access'] = $cookie_saved_data['access'] + $add_page_id;

		} elseif ( ! in_array( $access_email, $cookie_saved_data['access'][ get_the_ID() ] ) ) { //if page is set, then add new value only if not exist
			$cookie_saved_data['access'][ get_the_ID() ][] = $access_email;

		}
		$this->set_json_cookie( 'qntn_wp_access', $cookie_saved_data );
	}

    /**
     * Check if user has authorized to visit page
     *
     * @since  1.0.0
     * @access public
     * @param array $emails emails need to check whether it is authrized
     * @param int $page_id id of page we are checking access
     * @return bool|string
     */
    public function get_user_access( array $emails, $page_id = '' ) {

        if ( ! $page_id ) {
            $page_id = get_the_ID();
        }

        $page_id = absint( $page_id );

        // Sanitize + validate hashes
        $emails = array_filter( array_map( 'sanitize_text_field', $emails ), function( $hash ) {
            return preg_match( '/^[a-f0-9]{64}$/', $hash ); // assuming SHA256
        });

        if ( empty( $emails ) ) {
            return [];
        }

        // Optional: limit size to prevent abuse
        $emails = array_slice( $emails, 0, 50 );

        global $wpdb;

        // Create placeholders
        $placeholders = implode( ',', array_fill( 0, count( $emails ), '%s' ) );

        $table_name = $wpdb->prefix . TABLE_QUENTN_RESTRICTIONS;

        $query = "
        SELECT page_id, email, created_at 
        FROM {$table_name}
        WHERE page_id = %d 
        AND email_hash IN ($placeholders)
        ORDER BY created_at DESC 
        LIMIT 1
    ";

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Dynamically constructed query to support dynamic IN clause placeholders.
        $prepared = $wpdb->prepare($query, array_merge( [ $page_id ], $emails ));

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The query is securely prepared on the line directly above.
        $results = $wpdb->get_results( $prepared, ARRAY_A );

        return ! empty( $results ) ? $results[0] : [];
    }

    /**
     * Set flipclock settings
     *
     * @since  1.0.0
     * @access public
     * @return void
     */
    public function set_countdown_clock() {
        //if user can edit posts permission or page restriction is not avtive, no need to display countdown clock
        if( current_user_can( 'edit_pages' ) || ! $quentn_post_restrict_meta = $this->get_quentn_post_restrict_meta() ) {
            return;
        }

		$is_display_clock = false;
		//if restriction type is countdown
		if ( isset( $quentn_post_restrict_meta['countdown'] ) && $quentn_post_restrict_meta['countdown'] ) {
			$countdown_access = $this->get_countdown_access();
			$quentn_expiry_page_inseconds = $countdown_access['remaining_time'];
			if ( $quentn_expiry_page_inseconds > 0 ) {
				$is_display_clock = true;
			}
		}

		if ( ! $is_display_clock ) {
			return;
		}

		//if redirect url set then page will be redirected to that url, otherwise it will just reload
		$is_redirect_url_set = 0;
		$redirect_url        = '';
		//if redirection type is redirect to url
		if ( $quentn_post_restrict_meta && array_key_exists( 'redirection_type', $quentn_post_restrict_meta ) && $quentn_post_restrict_meta['redirection_type'] == 'restricted_url' ) {
			$redirect_url        = $quentn_post_restrict_meta['redirect_url'];
			$is_redirect_url_set = 1;
		}

		$clock_face = 'HourlyCounter';
		//if hours are more than 24 then show clock with days
		if ( $quentn_expiry_page_inseconds > 86400 ) {
			$clock_face = 'DailyCounter';
		}
		global $post;
		$is_display_quentn_flipclock = 0;
		$get_locale                  = substr( get_locale(), 0, 2 );   // take first two elements from get_locale() i.e de, en
		if ( $quentn_post_restrict_meta['display_countdown_default_status'] || ( is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'quentn_flipclock' ) ) ) {
			$is_display_quentn_flipclock = 1;
		}

        printf(
    '<script>
                var qncountdown = {
                    seconds: %1$d,
                    clockFace: "%2$s",
                    wpLang: "%3$s",
                    isRedirect: %4$d,
                    isDisplayQuentnFlipclock: %5$d,
                    redirect_url: "%6$s"
                };
            </script>',
            absint( $quentn_expiry_page_inseconds ),
            esc_js( $clock_face ),
            esc_js( $get_locale ),
            absint( $is_redirect_url_set ),
            absint( $is_display_quentn_flipclock ),
            esc_url( $redirect_url )
        );


		//if user set show clock on top of page
		if ( $quentn_post_restrict_meta['display_countdown_default_status'] ) {
			global $post;
			if ( is_a( $post, 'WP_Post' ) ) {
				//check if countdow stay on top is true
				if ( $quentn_post_restrict_meta['quentn_countdown_stick_on_top'] ) {
					echo "<script>jQuery(document).ready(function () { jQuery('body').prepend('<div class=\'quentn-countdown-wrapper countdown-fixed\'><div class=\"quentn-flipclock\"></div></div><div class=\"quentn-flipclock-spacer\"></div>')});</script>";
				} else {
					echo "<script>jQuery(document).ready(function () { jQuery('body').prepend('<div class=\'quentn-countdown-wrapper\'><div class=\"quentn-flipclock\"></div></div>')});</script>";
				}
			}
		}
	}


    /**
     * Get page restriction data
     *
     * @since  1.0.0
     * @access public
     * @return mixed
     */
    public function get_quentn_post_restrict_meta() {
        return get_post_meta( get_the_ID(), '_quentn_post_restrict_meta', true );
    }

    /**
     * Calculate page expiry time
     *
     * @since  1.0.0
     * @access public
     * @return array
     */
    public function get_countdown_access() {

		$remaining_time = - 1;
		$quentn_page_restrict_meta = $this->get_quentn_post_restrict_meta();

		//if page is countdown and countdown start from first visit
		if ( isset( $quentn_page_restrict_meta['access_mode'] ) && isset( $quentn_page_restrict_meta['countdown_type'] ) && $quentn_page_restrict_meta['access_mode'] == 'first_visit_mode' && $quentn_page_restrict_meta['countdown_type'] == 'relative' ) {
			//create cookie if new visitor
			if ( $this->is_new_visitor() ) {
				$this->set_visitor_cookie();
			}
			//get starting time
			$created_at = $this->get_json_cookie( 'qntn_wp_access' )['is_visited'][ get_the_ID() ];
			$access_email = '';
			$access_mode = 'first_visit_mode';
		} else { //countdown is not stat from fist time visit but permission granted, then get starting point from database
			$get_access_emails = $this->get_access_emails();
			$user_access       = $this->get_user_access( $get_access_emails ); //check if user is authorised to visit the page
			$access_email      = isset( $user_access['email'] ) ? $user_access['email'] : '';
			$created_at        = isset( $user_access['created_at'] ) ? $user_access['created_at'] : false;
			$access_mode = 'permission_granted_mode';
		}

		//if user is authorised to vist the page, and page restriction type is countdown, then calculate expiry time
		if ( $created_at && $quentn_page_restrict_meta['countdown'] ) {

			//if page restriction type is absolute
			if ( $quentn_page_restrict_meta['countdown_type'] == 'absolute' ) {
				//get absolute expiry date
				if ( isset( $quentn_page_restrict_meta['absolute_date'] ) && strtotime( $quentn_page_restrict_meta['absolute_date'] ) !== false ) {
					$remaining_time = $this->calculate_absolute_page_expire_time( $quentn_page_restrict_meta['absolute_date'] );
				}
			} elseif ( $quentn_page_restrict_meta['countdown_type'] == 'relative' ) { //if page restriction type is relative, then we will add relative time set depends on access creation date
				$remaining_time = $this->calculate_relative_page_expire_time( $created_at );
			}
		}

		return array(
			'remaining_time' => $remaining_time,
			'email'   => $access_email,
			'access_mode'   => $access_mode,
		);
	}

    /**
     * Calculate page expiry time if its countdown type is absolute
     *
     * @since  1.0.0
     * @access public
     * @param Datetime $expiry_date expiry date of page access
     * @return int
     */
    public function calculate_absolute_page_expire_time( $expiry_date ) {
        $timestamp = strtotime( $expiry_date );
        return $timestamp - strtotime( current_time( "mysql", false ) );
    }

    /**
     * Calculate page expiry time if its countdown type is relative
     *
     * @since  1.0.0
     * @access public
     * @param int $created_at starting time since to calculate expiry time
     * @return int
     */
    public function calculate_relative_page_expire_time ( $created_at ) {
        $quentn_page_restrict_meta = $this->get_quentn_post_restrict_meta();

		$hours   = ( array_key_exists( 'hours', $quentn_page_restrict_meta ) ) ? $quentn_page_restrict_meta['hours'] : 0;
		$minutes = ( array_key_exists( 'minutes', $quentn_page_restrict_meta ) ) ? $quentn_page_restrict_meta['minutes'] : 0;
		$seconds = ( array_key_exists( 'seconds', $quentn_page_restrict_meta ) ) ? $quentn_page_restrict_meta['seconds'] : 0;

		//convert hours, minutes into seconds
		$quentn_page_expirty_inseconds = $hours * 3600 + $minutes * 60 + $seconds;

		//add relative expirty time set e.g page is valid for 1 hour , take user creation time, then subtract current time to get time left for page expiry
		return $created_at + $quentn_page_expirty_inseconds - time();
	}

	/**
	 * Sets a cookie
	 *
	 * @param string $name
	 * @param string $data
	 * @param timestamp $until (default: 6 months from now)
	 * @param string $domain (default: current base domain)
	 */
    public function set_cookie( $name, $data, $until = null, $domain = null, $path = null ) {

        if ( ! $until ) {
            $until = time() + ( 6 * MONTH_IN_SECONDS );
        }

        if ( ! $domain ) {
            $site_url = wp_parse_url( get_home_url() );
            $domain   = isset( $site_url['host'] ) ? $site_url['host'] : '';
        }

        if ( ! $path ) {
            $path = defined( 'SITECOOKIEPATH' ) ? SITECOOKIEPATH : '/';
        }

        // Determine if HTTPS
        $secure = is_ssl();

        // If not localhost, adding the dot helps with subdomain compatibility.
        $cookie_domain = ( $domain === 'localhost' ) ? $domain : '.' . $domain;

        // Use modern options array (PHP 7.3+)
        setcookie( $name, $data, [
            'expires'  => $until,
            'path'     => $path,
            'domain'   => $cookie_domain,
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax', // or 'Strict' if possible
        ] );
    }

	/**
	 * Same as set_cookie() but works with arrays
	 *
	 * @param string $name
	 * @param array $data
	 * @param timestamp $until (default: 6 months from now)
	 * @param string $domain (default: current base domain)
	 */
    public function set_json_cookie( $name, $data, $until = null, $domain = null ) {

        if ( ! is_array( $data ) ) {
            return;
        }

        // Encode safely
        $json = wp_json_encode( $data );

        if ( false === $json ) {
            return;
        }

        // add integrity protection
        $secret = wp_salt( 'auth' );
        $hash   = hash_hmac( 'sha256', $json, $secret );

        $payload = base64_encode( wp_json_encode( [
            'data' => $data,
            'hash' => $hash,
        ] ) );

        $cookie_name = sanitize_key( $name );

        // Set for current request
        $_COOKIE[ $cookie_name ] = $payload;

        $this->set_cookie( $cookie_name, $payload, $until, $domain );
    }

	/**
	 * Returns a json decoded cookie
	 *
	 * @param string $name
	 *
	 * @return array
	 */
    public function get_json_cookie( $name ) {

        if ( ! isset( $_COOKIE[ $name ] ) ) {
            return array();
        }

        $cookie_value = sanitize_text_field( wp_unslash( $_COOKIE[ $name ] ) );

        $decoded = base64_decode( $cookie_value, true );

        if ( false === $decoded ) {
            return array();
        }

        $decoded_payload = json_decode( $decoded, true );

        if ( ! is_array( $decoded_payload ) || empty( $decoded_payload['data'] ) || empty( $decoded_payload['hash'] )) {
            return array();
        }

        if ( json_last_error() !== JSON_ERROR_NONE ) {
            return array();
        }

        $secret   = wp_salt( 'auth' );
        $expected = hash_hmac( 'sha256', wp_json_encode( $decoded_payload['data'] ), $secret );

        if ( ! hash_equals( $expected, $decoded_payload['hash'] ) ) {
            return array();
        }

        return (array) $decoded_payload['data'];
    }
}

Quentn_Wp_Restrict_Access::get_instance();
