<?php
/**
 * Erapex Shipping - Uninstall Script (Free VERSION)
 *
 * This file is only executed when the plugin is uninstalled from WordPress.
 *
 * @package     Erapex_Shipping
 */

// If uninstall not called from WordPress, exit
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// =============================================================================
// Get uninstall behavior settings with backward compatibility
// =============================================================================

/**
 * Get uninstall behavior settings with backward compatibility
 *
 * Allows filtering to change behavior without modifying core code.
 * Default: remove all data (clean uninstall)
 *
 * @return array Configuration settings
 */
function erapex_shipping_get_uninstall_settings() {
    $saved_settings = get_option( 'erapex_shipping_uninstall_settings', array() );

    $default_settings = array(
        'remove_data'      => 'yes',
        'remove_logs'      => 'yes',
        'remove_options'   => 'yes',
        'remove_user_meta' => 'yes',
        'remove_cron'      => 'yes',
    );

    $settings = wp_parse_args( $saved_settings, $default_settings );

    return apply_filters( 'erapex_shipping_uninstall_settings', $settings );
}

/**
 * Check if a specific data type should be removed
 *
 * @param string $type Data type to check
 * @return bool True if should remove
 */
function erapex_shipping_should_remove( $type ) {
    $settings = erapex_shipping_get_uninstall_settings();
    return isset( $settings[ $type ] ) && $settings[ $type ] === 'yes';
}

/**
 * Safely log message during uninstall
 *
 * @param string $message Log message
 */
function erapex_shipping_uninstall_log( $message ) {
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        error_log( 'Erapex Shipping Uninstall: ' . $message );
    }
}

/**
 * Safely delete options with error handling
 *
 * @param string $option_name Option name to delete.
 * @return bool True if deleted or didn't exist
 */
function erapex_shipping_safe_delete_option( $option_name ) {
    if ( ! erapex_shipping_should_remove( 'remove_options' ) ) {
        erapex_shipping_uninstall_log( "Skipping option (filtered): {$option_name}" );
        return true;
    }

    $deleted = false;

    if ( get_option( $option_name ) !== false ) {
        $deleted = delete_option( $option_name );
        erapex_shipping_uninstall_log( "Deleted option: {$option_name}" );
    }

    if ( is_multisite() ) {
        if ( get_site_option( $option_name ) !== false ) {
            $deleted = delete_site_option( $option_name );
            erapex_shipping_uninstall_log( "Deleted site option: {$option_name}" );
        }
    }

    return $deleted;
}

/**
 * Safely delete all options matching a pattern
 *
 * @param string $pattern SQL LIKE pattern (without wildcards).
 * @global wpdb $wpdb WordPress database abstraction object.
 * @return int|false Number of rows affected or false on error
 */
function erapex_shipping_delete_options_by_pattern( $pattern ) {
    if ( ! erapex_shipping_should_remove( 'remove_options' ) ) {
        erapex_shipping_uninstall_log( "Skipping pattern delete (filtered): {$pattern}" );
        return 0;
    }

    global $wpdb;

    if ( ! is_string( $pattern ) || empty( $pattern ) ) {
        return false;
    }

    $allowed_prefixes = array( 'erapex_', '_transient_erapex_', '_transient_timeout_erapex_', 'woocommerce_erapex_shipping_' );
    $matched_prefix = '';
    $pattern_allowed = false;

    foreach ( $allowed_prefixes as $prefix ) {
        if ( $pattern === $prefix ) {
            $pattern_allowed = true;
            $matched_prefix = $prefix;
            break;
        }
    }

    if ( ! $pattern_allowed ) {
        erapex_shipping_uninstall_log( "Pattern not allowed: {$pattern}" );
        return false;
    }

    $like_pattern = '%' . $wpdb->esc_like( $matched_prefix ) . '%';
    
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $rows_affected = $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            $like_pattern
        )
    );

    if ( $rows_affected > 0 ) {
        erapex_shipping_uninstall_log( "Deleted {$rows_affected} options matching pattern: {$matched_prefix}" );
    }

    if ( is_multisite() ) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $site_rows = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s",
                $like_pattern
            )
        );

        if ( $site_rows > 0 ) {
            erapex_shipping_uninstall_log( "Deleted {$site_rows} site meta options" );
        }

        $rows_affected = ( $rows_affected !== false ? $rows_affected : 0 ) + 
                        ( $site_rows !== false ? $site_rows : 0 );
    }

    return $rows_affected;
}

/**
 * Remove user meta data
 *
 * @return void
 */
function erapex_shipping_remove_user_meta() {
    if ( ! erapex_shipping_should_remove( 'remove_user_meta' ) ) {
        erapex_shipping_uninstall_log( "Skipping user meta removal (filtered)" );
        return;
    }

    global $wpdb;

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->usermeta} WHERE meta_key = %s",
            'erapex_shipping_dismissed_notices'
        )
    );

    $allowed_meta_prefixes = array( 'erapex_' );
    
    foreach ( $allowed_meta_prefixes as $prefix ) {
        $like_pattern = '%' . $wpdb->esc_like( $prefix ) . '%';
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $rows = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s",
                $like_pattern
            )
        );

        if ( $rows > 0 ) {
            erapex_shipping_uninstall_log( "Deleted {$rows} user meta entries with prefix: {$prefix}" );
        }
    }
}

/**
 * Remove scheduled cron events
 *
 * @return void
 */
function erapex_shipping_remove_cron_events() {
    if ( ! erapex_shipping_should_remove( 'remove_cron' ) ) {
        erapex_shipping_uninstall_log( "Skipping cron removal (filtered)" );
        return;
    }

    $cron_hooks = array(
        'erapex_shipping_daily_cleanup',
    );

    foreach ( $cron_hooks as $hook ) {
        $timestamp = wp_next_scheduled( $hook );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, $hook );
            erapex_shipping_uninstall_log( "Unscheduled cron hook: {$hook}" );
        }
    }

    wp_clear_scheduled_hook( 'erapex_shipping_daily_cleanup' );
}

/**
 * Remove log files
 *
 * @return void
 */
function erapex_shipping_remove_logs() {
    if ( ! erapex_shipping_should_remove( 'remove_logs' ) ) {
        erapex_shipping_uninstall_log( "Skipping log removal (filtered)" );
        return;
    }

    $upload_dir = wp_upload_dir();
    $log_dir = $upload_dir['basedir'] . '/erapex-shipping-logs';

    if ( is_dir( $log_dir ) ) {
        $files = glob( $log_dir . '/*' );
        if ( is_array( $files ) ) {
            foreach ( $files as $file ) {
                if ( is_file( $file ) ) {
                    wp_delete_file( $file );
                }
            }
        }

        global $wp_filesystem;
        
        if ( ! function_exists( 'WP_Filesystem' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        
        if ( ! WP_Filesystem() ) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
            @rmdir( $log_dir );
        } else {
            $wp_filesystem->rmdir( $log_dir, true );
        }
        
        erapex_shipping_uninstall_log( "Removed log directory: {$log_dir}" );
    }
}

// =============================================================================
// MAIN UNINSTALL PROCESS
// =============================================================================

global $wpdb;

erapex_shipping_uninstall_log( "Starting uninstall process" );

do_action( 'erapex_shipping_before_uninstall' );

// STAGE 1: Remove all transients and caches
if ( erapex_shipping_should_remove( 'remove_options' ) ) {
    $erapex_transient_patterns = array( 'erapex_' );
    foreach ( $erapex_transient_patterns as $erapex_base_pattern ) {
        erapex_shipping_delete_options_by_pattern( '_transient_' . $erapex_base_pattern );
        erapex_shipping_delete_options_by_pattern( '_transient_timeout_' . $erapex_base_pattern );
    }
    unset( $erapex_transient_patterns, $erapex_base_pattern );

    if ( class_exists( 'WC_Cache_Helper' ) ) {
        WC_Cache_Helper::get_transient_version( 'shipping', true );
        erapex_shipping_uninstall_log( "Cleared WooCommerce shipping cache" );
    }
}

// STAGE 2: Remove plugin options
if ( erapex_shipping_should_remove( 'remove_options' ) ) {
    // Remove all shipping method settings (including rules)
    erapex_shipping_delete_options_by_pattern( 'woocommerce_erapex_shipping_' );

    // Remove all plugin options (Free version)
    $erapex_plugin_options = array(
        'erapex_shipping_version',
        'erapex_shipping_activated',
        'erapex_shipping_install_date',
        'erapex_shipping_uninstall_settings',
        'erapex_shipping_debug_log',
        'erapex_shipping_dismissed_notices',
    );

    foreach ( $erapex_plugin_options as $erapex_option ) {
        erapex_shipping_safe_delete_option( $erapex_option );
    }
    unset( $erapex_plugin_options, $erapex_option );

    // Also delete any options with these names that might have different prefixes
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            $wpdb->esc_like( 'erapex_shipping_' ) . '%'
        )
    );
}

// STAGE 3: Remove user meta
erapex_shipping_remove_user_meta();

// STAGE 4: Remove scheduled events
erapex_shipping_remove_cron_events();

// STAGE 5: Remove log files
erapex_shipping_remove_logs();

// STAGE 6: Final cache flush
if ( erapex_shipping_should_remove( 'remove_options' ) ) {
    wp_cache_flush();

    if ( function_exists( 'wp_cache_clear_cache' ) ) {
        wp_cache_clear_cache();
    }
}

do_action( 'erapex_shipping_after_uninstall' );

erapex_shipping_uninstall_log( "Uninstall completed" );