<?php
use QuentnWP\Admin\Utility\Helper;

if (!defined('ABSPATH')) {
    exit;
}

class Quentn_Wp_Reset_Password {
    /**
     * Constructor method.
     */
    public function __construct() {
        add_action( 'login_init', array( $this, 'quentn_reset_password' ) );
        add_action( 'after_password_reset', array( $this, 'quentn_after_reset_password' ) );
    }

    /**
     * Reset Password
     *
     * @since  1.1.0
     * @access public
     * @return void
     */
    public function quentn_reset_password() {
        if ( isset( $_GET['qntn_pwd'] ) ) {
            $qntn_pwd = sanitize_text_field ( wp_unslash( $_GET['qntn_pwd'] ) );
            $raw_data = json_decode( base64_decode( $qntn_pwd ), true );
            $api_key = get_option( 'quentn_app_key' );

            $data = self::parse_autologin_token( $raw_data, $api_key );
            if ( false === $data ) {
                if ( is_array( $raw_data ) && isset( $raw_data['email'] ) && is_string( $raw_data['email'] ) && is_string( $api_key ) && '' !== $api_key ) {
                    do_action( 'quentn_user_autologin_failed', sanitize_email( $raw_data['email'] ), QUENTN_WP_LOGIN_SECURITY_FAILURE );
                }
                wp_safe_redirect( site_url( 'wp-login.php?action=lostpassword&error=invalidkey' ) );
                exit;
            }
            //check expiry time
            if ( (int) $data['vu'] <= time() ) {
	            do_action( 'quentn_user_autologin_failed', $data['email'], QUENTN_WP_LOGIN_URL_EXPIRED );
                wp_safe_redirect( site_url( 'wp-login.php?action=lostpassword&error=expiredkey' ) );
                exit;
            }
            $qntn_user_email = $data['email'];
            //get user object
            $user = get_user_by( 'email', $qntn_user_email ) ;
            if ( ! $user instanceof WP_User ) {
                add_filter( 'authenticate', function( $user ) use ( $qntn_user_email ) {
                    $message = sprintf(
                        /* translators: %s: user email address */
                        esc_html__( "ERROR: Link invalid. Email '%s' does not exist.", 'quentn-wp' ),
                        esc_html( $qntn_user_email )
                    );

                    // Use wp_kses to allow the <strong> tag specifically
                    $final_message = wp_kses(
                        '<strong>' . $message . '</strong>',
                        array( 'strong' => array() )
                    );

                    return new WP_Error( 'denied', $final_message );
                }, 10, 1 );
            } else  {
                //check if key already been used
                $used_vus = array_map( 'strval', (array) get_user_meta( $user->ID, 'quentn_reset_pwd_vu' ) );
                if ( in_array( $data['vu'], $used_vus, true ) ) {
	                do_action( 'quentn_user_autologin_failed', $user->user_email, QUENTN_WP_LOGIN_URL_ALREADY_USED );
                    wp_safe_redirect( site_url( 'wp-login.php?action=lostpassword&error=invalidkey' ) );
                    exit;
                }
                //if force_login is true or user is ever logged in before, login automatically
                if ( $data['force_login'] || get_user_option( 'quentn_last_login', $user->ID ) ) {
                    wp_clear_auth_cookie();
                    wp_set_current_user( $user->ID );
                    wp_set_auth_cookie( $user->ID );
                    add_user_meta( $user->ID, 'quentn_reset_pwd_vu', $data['vu'] );
                    update_user_meta( $user->ID, 'quentn_last_login', time() );
                    update_user_caches( $user );
                    $redirect_to = $this->get_redirect_url( $user );

	                do_action( 'quentn_user_autologin', $user->user_email );
                    wp_safe_redirect( $redirect_to );
                    exit();
                } else { //ask user to reset password
                    $key = get_password_reset_key( $user );
                    if ( is_wp_error( $key ) ) {
                        $error_message = $key->get_error_message();
                        add_filter( 'authenticate', function( $user ) use ( $error_message ) {
                            $translated_message = sprintf(
                            /* translators: %s: the specific error message detail */
                                esc_html__( 'ERROR: %s', 'quentn-wp' ),
                                esc_html( $error_message )
                            );

                            // wp_kses explicitly allows the <strong> tag, clearing "Output Not Escaped" errors.
                            $final_message = wp_kses(
                                '<strong>' . $translated_message . '</strong>',
                                array( 'strong' => array() )
                            );

                            return new WP_Error( 'denied', $final_message );
                        }, 10, 1 );
                        return;
                    }
                    $user_login = rawurlencode( $user->user_login );
                    $qntn_rp_cookie = 'qntn-wp-resetpass-'.$key;
                    $value = $data['vu'];
                    $site_url = wp_parse_url( get_home_url() );
                    $domain = ( isset( $site_url['host'] ) ) ? $site_url['host'] : '';
                    $path = ( defined( 'SITECOOKIEPATH' ) ) ? SITECOOKIEPATH : '/';

                    //set cookie to get vu value for key used to reset password
                    setcookie( $qntn_rp_cookie, $value, 0, $path,'.'. $domain, is_ssl(), true );
                    //if its multisite and plugin not active network wide, link will be invalid after first click, without actually reset password, bcz plugin may be
                    // active on sub site but not on main site, then we not able to execute code on 'after_password_reset' hook
                    if ( is_multisite() && ! Helper::is_plugin_active_for_network() ) {
                        add_user_meta( $user->ID, 'quentn_reset_pwd_vu', $data['vu'] );
                    }
	                do_action( 'quentn_user_reset_password', $user->user_email );
                    $rp_link = network_site_url( "wp-login.php?action=rp&key=$key&login=" . $user_login, 'login' );
                    wp_safe_redirect( $rp_link );
                    exit;
                }
            }
        }
    }

    /**
     * Validate an autologin token (the decoded qntn_pwd payload) and normalise its fields.
     *
     * The signature is sha256( vu . email . api_key . force_login ) without delimiters, as
     * generated by the Quentn core. To make the field boundaries unambiguous, every field must
     * have exactly the shape the core produces: vu is a 10-digit Unix timestamp, email is a
     * valid address that sanitize_email() leaves unchanged, force_login is 0, 1 or absent.
     * Anything else is rejected before the hash is compared.
     *
     * @since  1.2.17
     * @access public
     * @param mixed  $data    decoded token payload
     * @param string $api_key quentn_app_key option
     * @return array|false array( 'vu' => string, 'email' => string, 'force_login' => bool ) or false
     */
    public static function parse_autologin_token( $data, $api_key ) {
        if ( ! is_array( $data ) || ! is_string( $api_key ) || '' === $api_key ) {
            return false;
        }
        if ( ! isset( $data['hash'], $data['email'], $data['vu'] ) || ! is_string( $data['hash'] ) || ! is_string( $data['email'] ) ) {
            return false;
        }

        // vu: exactly 10 digits, as int (core sends an int) or digit string.
        if ( is_int( $data['vu'] ) ) {
            $vu = (string) $data['vu'];
        } elseif ( is_string( $data['vu'] ) ) {
            $vu = $data['vu'];
        } else {
            return false;
        }
        if ( 10 !== strlen( $vu ) || ! ctype_digit( $vu ) ) {
            return false;
        }

        // email: must be a valid address and already in sanitized form.
        $email = $data['email'];
        if ( ! is_email( $email ) || sanitize_email( $email ) !== $email ) {
            return false;
        }

        // force_login: absent (older links), or 0/1 as int or string.
        if ( ! array_key_exists( 'force_login', $data ) || null === $data['force_login'] ) {
            $force_login = '';
        } elseif ( in_array( $data['force_login'], array( 0, 1 ), true ) ) {
            $force_login = (string) $data['force_login'];
        } elseif ( in_array( $data['force_login'], array( '0', '1' ), true ) ) {
            $force_login = $data['force_login'];
        } else {
            return false;
        }

        $expected = hash( 'sha256', $vu . $email . $api_key . $force_login );
        if ( ! hash_equals( $expected, strtolower( $data['hash'] ) ) ) {
            return false;
        }

        return array(
            'vu'          => $vu,
            'email'       => $email,
            'force_login' => '1' === $force_login,
        );
    }

    /**
     * Get default wp redirect url
     *
     * @since  1.1.0
     * @access private
     * @param WP_User $user
     * @return string
     */
    private function get_redirect_url( $user ) {
        //if redirect url set by admin
        $quentn_auto_login_url = get_option( 'quentn_auto_login_url' );
        if ( $quentn_auto_login_url ) {
            //Delete backslash if it is in the beginning of string
            if ( substr( $quentn_auto_login_url, 0, 1 ) === "/" )
                return substr($quentn_auto_login_url, 1 );
            else
                return $quentn_auto_login_url;
        }

        //if redirect url not set by admin, then take default redirect url for the user
        if ( is_multisite() && !get_active_blog_for_user( $user->ID ) && !is_super_admin( $user->ID ) )
            $redirect_to = user_admin_url();
        elseif ( is_multisite() && !$user->has_cap('read') )
            $redirect_to = get_dashboard_url( $user->ID );
        elseif ( !$user->has_cap('edit_posts') )
            $redirect_to = $user->has_cap( 'read' ) ? admin_url( 'profile.php' ) : home_url();
        else
            $redirect_to = admin_url();

        return $redirect_to;
    }

    /**
     * Get default wp redirect url
     *
     * @since  1.1.0
     * @access public
     * @param WP_User $user
     * @return string
     */
    public function quentn_after_reset_password( $user ) {
        //Consider reset password as logged in
        update_user_meta( $user->ID, 'quentn_last_login', time() );
        $rp_cookie = 'wp-resetpass-' . COOKIEHASH;

        //get cookie value
        if ( isset( $_COOKIE[ $rp_cookie ] ) && 0 < strpos( $_COOKIE[ $rp_cookie ], ':' ) ) {

            // Sanitize the main cookie before splitting it
            $clean_rp_cookie = sanitize_text_field( wp_unslash( $_COOKIE[ $rp_cookie ] ) );
            list( $rp_login, $rp_key ) = explode( ':', $clean_rp_cookie, 2 );

            $vu_cookie_name = 'qntn-wp-resetpass-' . $rp_key;

            if ( isset( $_COOKIE[ $vu_cookie_name ] ) ) {
                // Sanitize the secondary cookie before saving it to the database
                $clean_vu_cookie = sanitize_text_field( wp_unslash( $_COOKIE[ $vu_cookie_name ] ) );

                add_user_meta( $user->ID, 'quentn_reset_pwd_vu', $clean_vu_cookie );
            }
        }
    }

    /**
     * Return an instance of this class.
     *
     * @return object A single instance of this class.
     */
    public static function get_instance() {

        static $instance = null;

        if ( is_null( $instance ) ) {
            $instance = new self;
        }

        return $instance;
    }
}

Quentn_Wp_Reset_Password::get_instance();