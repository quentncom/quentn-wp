<?php

namespace QuentnWP\Admin\Utility;

class Helper
{

    //Check if cookie notice plugin is active
    public static function is_cookie_notice_plugin_enabled() {
        $return = false;
        if ( function_exists('cn_cookies_accepted' ) ) {
            $return = true;
        }
        return $return;
    }

    //Check if learndash plugin is active
    public static function is_learndash_plugin_enabled() {
        $return = false;
        if( is_plugin_active( 'sfwd-lms/sfwd_lms.php' ) ) {
            $return = true;
        }
        return $return;
    }

    //Check if elementor plugin is active
    public static function is_elementor_plugin_enabled() {
        $return = false;
        if( is_plugin_active( 'elementor/elementor.php' ) ) {
            $return = true;
        }
        return $return;
    }

    //Check if elementor plugin is active
    public static function is_elementor_pro_plugin_enabled() {
        $return = false;
        if( is_plugin_active( 'elementor-pro/elementor-pro.php' ) ) {
            $return = true;
        }
        return $return;
    }


    //Check if cookie is accepted
    public static function is_cookie_concerned() {
        $return = false;
        if ( self::is_cookie_notice_plugin_enabled() && cn_cookies_accepted() ) {
            $return = true;
        }
        return $return;
    }


    /**
     * Gets the name of the plugin
     *
     * @return string
     */
    public static function get_plugin_name() {
        return plugin_basename( dirname( dirname( dirname( __FILE__ ) ) ) . '/quentn-wp.php' );
    }

    /**
     * Checks if cURL library is enabled
     *
     * @return bool
     */
    public static function is_curl_enabled() {
        return function_exists( 'curl_version' );
    }

    /**
     * Sanitize callback for options stored as (nested) arrays
     *
     * @param mixed $value
     * @return array
     */
    public static function sanitize_array_option( $value ) {
        return is_array( $value ) ? map_deep( $value, 'sanitize_text_field' ) : array();
    }

    /**
     * Sanitize callback for checkbox options
     *
     * @param mixed $value
     * @return string '1' if checked, otherwise an empty string
     */
    public static function sanitize_checkbox_option( $value ) {
        return empty( $value ) ? '' : '1';
    }

    /**
     * Sanitize callback for numeric options
     *
     * @param mixed $value
     * @return string
     */
    public static function sanitize_number_option( $value ) {
        return (string) absint( $value );
    }

    //get current  browser url
    public static function  get_current_url() {
        $http = self::get_protocol();
        $host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
        $uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
        return $http . $host . $uri;
    }

    //get current  host
    public static function  get_current_host_name() {
        $http = self::get_protocol();
        $host = isset( $_SERVER['SERVER_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_NAME'] ) ) : '';
        return $http . $host;
    }

    //get current protocol
    public static function  get_protocol() {
        if( is_ssl() ) {
            return 'https://';
        }
        return 'http://';
    }

    /**
     * Returns if plugin is enabled.
     *
     * @return bool
     */
    public static function is_plugin_enabled() {
        if ( self::is_plugin_active_for_network() ) {
            return true;
        }

        return self::is_plugin_active_for_current_site();
    }


    /**
     * Returns if plugin is active for current site
     *
     * @return bool
     */
    public static function is_plugin_active_for_current_site() {
        $active_plugins = get_option( 'active_plugins' );
        return in_array( self::get_plugin_name(), apply_filters( 'active_plugins', $active_plugins ), true );
    }

    /**
     * Returns if plugin is active through network
     *
     * @return bool
     */
    public static function is_plugin_active_for_network() {
        if ( ! is_multisite() ) {
            return false;
        }

        $plugins = get_site_option( 'active_sitewide_plugins' );

        return isset( $plugins[ self::get_plugin_name() ] );
    }

    /**
     *  Returns the blog timezone
     *
     * Gets timezone settings from the db. If a timezone identifier is used just turns
     * it into a DateTimeZone. If an offset is used, it tries to find a suitable timezone.
     * If all else fails it uses UTC.
     *
     * @return DateTimeZone The site timezone
     */
    public static function get_wp_site_timezone() {

        $tzstring = get_option( 'timezone_string' );
        $offset   = get_option( 'gmt_offset' );

        if( empty( $tzstring ) && 0 != $offset && floor( $offset ) == $offset ){
            $offset_st = $offset > 0 ? "-$offset" : '+'.absint( $offset );
            $tzstring  = 'Etc/GMT'.$offset_st;
        }

        //Issue with the timezone selected, set to 'UTC'
        if( empty( $tzstring ) ){
            $tzstring = 'UTC';
        }

        return new \DateTimeZone( $tzstring );
    }

    /**
     * Log error messages
     *
     * @return bool
     */
    public static function quentn_log_me($message) {
        if ( WP_DEBUG === true ) {
            if ( is_array($message) || is_object($message) ) {
                //error_log( print_r($message, true) );
            } else {
                //error_log( $message );
            }
        }
    }
}