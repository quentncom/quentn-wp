<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

//get active tab
if( isset( $_GET['tab'] ) ) {
    $quentn_active_tab = sanitize_key( $_GET['tab'] );
} else {
    $quentn_active_tab = 'quentn_host_connection';
}
?>
<div class="wrap">
    <h1><?php esc_html_e( 'Quentn Options', 'quentn-wp' ) ?></h1>
    <?php settings_errors(); ?>

        <!-- provides the styling for tabs. -->
        <h2 class="nav-tab-wrapper">
            <a href="?page=quentn-dashboard&tab=quentn_host_connection" class="nav-tab <?php if ( $quentn_active_tab == 'quentn_host_connection' ) { echo 'nav-tab-active'; } ?>"><?php esc_html_e( 'Connect', 'quentn-wp' ); ?></a>
            <a href="?page=quentn-dashboard&tab=quentn_tags_selection" class="nav-tab <?php if ( $quentn_active_tab == 'quentn_tags_selection' ) { echo 'nav-tab-active'; } ?>"><?php esc_html_e( 'Roles', 'quentn-wp' ); ?></a>
            <a href="?page=quentn-dashboard&tab=quentn_web_tracking_tab" class="nav-tab <?php if ( $quentn_active_tab == 'quentn_web_tracking_tab' ) { echo 'nav-tab-active'; } ?>"><?php esc_html_e( 'Web Tracking', 'quentn-wp' ); ?></a>
            <a href="?page=quentn-dashboard&tab=quentn_settings" class="nav-tab <?php if ( $quentn_active_tab == 'quentn_settings' ) { echo 'nav-tab-active'; } ?>"><?php esc_html_e( 'Misc', 'quentn-wp' ); ?></a>
            <?php if( $this->is_learndash_plugin_active() ) { ?>
            <a href="?page=quentn-dashboard&tab=quentn_learndash_course_settings" class="nav-tab <?php if ( $quentn_active_tab == 'quentn_learndash_course_settings' ) { echo 'nav-tab-active'; } ?>"><?php esc_html_e( 'LearnDash', 'quentn-wp' ); ?></a>
            <?php } ?>
        </h2>
        <?php
        $quentn_submit_button_attributes = array();
        if( $quentn_active_tab != "quentn_settings" && $quentn_active_tab != "quentn_learndash_course_settings" && ! $this->api_handler->is_connected_with_quentn() ) {
            $quentn_submit_button_attributes =  array(
                'disabled' => true
            );
        ?>
        <div class="bootstrap-qntn">
            <div class="alert alert-danger mt-3">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                <h4 class="alert-heading"><?php  esc_html_e( 'You are not connected to Quentn', 'quentn-wp' ) ?></h4>
                <hr class="message-inner-separator">
                <p class="mb-0">
                    <?php  echo esc_html_e( 'Please connect a Quentn account to use this feature', 'quentn-wp' )  ?>
                </p>
            </div>
        </div>
        <?php
        }
        //display quentn tags selection options for wp user roles
        if ( $quentn_active_tab == "quentn_tags_selection" ) {
            echo '<form method="post" action="options.php">';
            settings_fields( "quentn_tags_options_group" );
            do_settings_sections( "quentn-dashboard-tags" );
            submit_button( NULL, 'primary', 'submit', true, $quentn_submit_button_attributes );
            echo '</form>';
        } elseif ( $quentn_active_tab == "quentn_learndash_course_settings" && $this->is_learndash_plugin_active() ) {
            echo '<form method="post" action="options.php">';
            settings_fields( "quentn_learndash_options_group" );
            do_settings_sections( "quentn-learn-dash" );
            submit_button( NULL, 'primary', 'submit', true, $quentn_submit_button_attributes );
            echo '</form>';
        } elseif ( $quentn_active_tab == "quentn_web_tracking_tab" ) { //display web tracking options
            $quentn_web_tracking = new Quentn_Wp_Web_Tracking();
            $quentn_web_tracking->register_web_tracking_fields();
            if ( current_user_can( 'manage_options' ) ) {
                if ( get_option( 'quentn_web_tracking_enabled' ) ) {
                    $quentn_tracking_html = $quentn_web_tracking->get_quentn_web_tracking_code();
                    if ( ! empty( $quentn_tracking_html ) ) {
                        update_option( 'quentn_web_tracking_code', wp_unslash( $quentn_tracking_html ) );
                    }
                } else {
                    delete_option( 'quentn_web_tracking_code' );
                }
            }
            echo '<form method="post" action="options.php">';


            //check if plugin is connected with quentn web tracking is not enabled
            if( $this->api_handler->is_connected_with_quentn() && ! $this->api_handler->is_web_tracking_enabled() ) {
                if ( ! empty( $this->api_handler->error_messages ) ) {
                    $this->show_errors( $this->api_handler->error_messages );
                }
                $quentn_submit_button_attributes =  array(
                    'disabled' => true
                );
            }
            elseif( $this->api_handler->is_connected_with_quentn() && ! $quentn_web_tracking->is_domain_registered( isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '', $this->api_handler->get_registered_domains() ) ) {
                if ( ! empty( $this->api_handler->error_messages ) ) {
                    $this->show_errors( $this->api_handler->error_messages );
                }
                $quentn_submit_button_attributes =  array(
                    'disabled' => true
                );
                ?>
                <div class="bootstrap-qntn">
                    <div class="alert alert-danger mt-3">
                        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                        <strong class="mb-2">
                            <?php
                            // Safely extract and escape the host to prevent Host Header Injection XSS
                            $quentn_http_host = isset( $_SERVER['HTTP_HOST'] ) ? esc_html( sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : '';

                            // Wrap it in single quotes cleanly
                            $quentn_host_with_quotes = "'" . $quentn_http_host . "'";

                            printf(
                                /* translators: 1: The website domain, 2: The website domain again */
                                esc_html__( 'Could not find %1$s at the connected Quentn server.  Please add %2$s as tracked domain in order to use this feature.', 'quentn-wp' ),
                                esc_html( $quentn_host_with_quotes ),
                                esc_html( $quentn_host_with_quotes )
                            );
                            ?>
                        </strong>
                    </div>
                </div>
            <?php
            }
            settings_fields("web_tracking_options_group");
            do_settings_sections("quentn-dashboard-web-tracking");
            submit_button( NULL, 'primary', 'submit', true, $quentn_submit_button_attributes );
            echo '</form>';
        } elseif ( $quentn_active_tab == "quentn_host_connection" ) {
            require_once QUENTN_WP_PLUGIN_DIR . '/admin/partials/quentn-wp-connect.php';
        }
        elseif ( $quentn_active_tab == "quentn_settings" ) {
            echo '<form method="post" action="options.php" class="qntn-form">';
            settings_fields( "quentn_miscellaneous_options_group" );
            do_settings_sections( "quentn-dashboard-miscellaneous" );
            submit_button( NULL, 'primary', 'submit', true, $quentn_submit_button_attributes );
            echo '</form>';
            echo "<hr >";
            echo '<h2>' . esc_html__( 'Delete contact data', 'quentn-wp' ) . '</h2>';
            require_once QUENTN_WP_PLUGIN_DIR . '/admin/partials/quentn-delete-user-data.php';
        }
        ?>
</div>