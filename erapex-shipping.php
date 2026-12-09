<?php
/**
 * Plugin Name: Erapex Shipping
 * Description: Weight, value, and table rate shipping with smart rule conflict detection — calculate accurate rates and avoid costly shipping errors.
 * Version: 2.2.1
 * Author: Erapex.com
 * Author URI: https://erapex.com
 * Text Domain: erapex-shipping
 * Domain Path: /languages
 * Requires at least: 5.0
 * WC requires at least: 5.0
 * WC tested up to: 11.3
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Erapex_Shipping
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Prevent older versions from loading
if (defined('ERAPEX_SHIPPING_VERSION') && version_compare(ERAPEX_SHIPPING_VERSION, '2.2.1', '>=')) {
    return;
}

/**
 * Core Plugin Constants
 */
define('ERAPEX_SHIPPING_VERSION', '2.2.1');
define('ERAPEX_SHIPPING_PLUGIN_FILE', __FILE__);
define('ERAPEX_SHIPPING_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ERAPEX_SHIPPING_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ERAPEX_SHIPPING_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Version type - Free
define('ERAPEX_SHIPPING_TYPE', 'Free');

/**
 * Performance & Limits Constants
 */
if (!defined('ERAPEX_SHIPPING_REQUEST_TIMEOUT')) {
    define('ERAPEX_SHIPPING_REQUEST_TIMEOUT', 15);
}

if (!defined('ERAPEX_SHIPPING_MAX_RETRY_ATTEMPTS')) {
    define('ERAPEX_SHIPPING_MAX_RETRY_ATTEMPTS', 3);
}

if (!defined('ERAPEX_SHIPPING_RETRY_DELAY')) {
    define('ERAPEX_SHIPPING_RETRY_DELAY', 1);
}

if (!defined('ERAPEX_SHIPPING_MAX_IMPORT_RULES')) {
    define('ERAPEX_SHIPPING_MAX_IMPORT_RULES', 100);
}

if (!defined('ERAPEX_SHIPPING_MAX_FILE_SIZE')) {
    define('ERAPEX_SHIPPING_MAX_FILE_SIZE', 2097152);
}

if (!defined('ERAPEX_SHIPPING_CACHE_EXPIRATION')) {
    define('ERAPEX_SHIPPING_CACHE_EXPIRATION', 300);
}

if ( ! defined( 'ERAPEX_MARKETING_NOTICE_DURATION' ) ) {
    define( 'ERAPEX_MARKETING_NOTICE_DURATION', 7 * DAY_IN_SECONDS );
}

/**
 * Logging Configuration
 */
if (!defined('ERAPEX_SHIPPING_DEBUG')) {
    define('ERAPEX_SHIPPING_DEBUG', false);
}

if (!defined('ERAPEX_SHIPPING_LOG_MAX_SIZE')) {
    define('ERAPEX_SHIPPING_LOG_MAX_SIZE', 5 * 1024 * 1024);
}

if (!defined('ERAPEX_SHIPPING_LOG_MAX_FILES')) {
    define('ERAPEX_SHIPPING_LOG_MAX_FILES', 5);
}

if (!defined('ERAPEX_SHIPPING_LOG_RATE_LIMIT')) {
    define('ERAPEX_SHIPPING_LOG_RATE_LIMIT', 50);
}

if (!defined('ERAPEX_SHIPPING_LOG_ERRORS_ONLY')) {
    define('ERAPEX_SHIPPING_LOG_ERRORS_ONLY', false);
}

/**
 * Email Configuration
 */
if ( ! defined( 'ERAPEX_SHIPPING_HOME_URL' ) ) {
    define( 'ERAPEX_SHIPPING_HOME_URL', 'https://www.erapex.com' );
}

if (!defined('ERAPEX_SHIPPING_SUPPORT_URL')) {
    define('ERAPEX_SHIPPING_SUPPORT_URL', 'https://erapex.com/support/');
}

if (!defined('ERAPEX_SHIPPING_SUPPORT_EMAIL')) {
    define('ERAPEX_SHIPPING_SUPPORT_EMAIL', 'contact@erapex.com');
}

if (!defined('ERAPEX_SHIPPING_EMAIL_FROM_NAME')) {
    define('ERAPEX_SHIPPING_EMAIL_FROM_NAME', get_bloginfo('name'));
}

if (!defined('ERAPEX_SHIPPING_EMAIL_FROM')) {
    define('ERAPEX_SHIPPING_EMAIL_FROM', get_option('admin_email'));
}

if (!defined('ERAPEX_SHIPPING_EMAIL_REPLY_TO')) {
    define('ERAPEX_SHIPPING_EMAIL_REPLY_TO', get_option('admin_email'));
}

if (!defined('ERAPEX_SHIPPING_EMAIL_CONTENT_TYPE')) {
    define('ERAPEX_SHIPPING_EMAIL_CONTENT_TYPE', 'plain');
}

if (!defined('ERAPEX_SHIPPING_MIN_WC_VERSION')) {
    define('ERAPEX_SHIPPING_MIN_WC_VERSION', '5.0');
}

if (!defined('ERAPEX_SHIPPING_MIN_WP_VERSION')) {
    define('ERAPEX_SHIPPING_MIN_WP_VERSION', '5.0');
}

/**
 * Check PHP version requirement
 */
function erapex_shipping_check_php_version($show_notice = true) {
    $required_php_version = '7.4';
    $current_php_version = PHP_VERSION;

    if (version_compare($current_php_version, $required_php_version, '>=')) {
        return true;
    }

    if ($show_notice && is_admin() && current_user_can('activate_plugins')) {
        add_action('admin_notices', function() use ($required_php_version, $current_php_version) {
            ?>
            <div class="notice notice-error is-dismissible">
                <p>
                    <strong><?php esc_html_e('Erapex Shipping Error:', 'erapex-shipping'); ?></strong>
                    <?php
                    // translators: 1: Required PHP version, 2: Current PHP version
                    $message_template = esc_html__('Erapex Shipping requires PHP version %1$s or higher. Your current PHP version is %2$s.', 'erapex-shipping');
                    $message = sprintf( $message_template, esc_html( $required_php_version ), esc_html( $current_php_version ) );
                    echo esc_html( $message );
                    ?>
                </p>
            </div>
            <?php
        });
    }

    return false;
}

/**
 * Check PHP version during activation
 */
register_activation_hook(__FILE__, 'erapex_shipping_check_php_version_on_activation');

function erapex_shipping_check_php_version_on_activation() {
    if (!erapex_shipping_check_php_version(false)) {
        $required_version = '7.4';

        // translators: %s: Required PHP version
        $message_template = esc_html__('Erapex Shipping requires PHP version %s or higher.', 'erapex-shipping');
        $formatted_message = sprintf( $message_template, esc_html( $required_version ) );

        // Escape the formatted message for safe output
        $escaped_message = esc_html( $formatted_message );

        // Build the HTML message with all content properly escaped
        $error_title = esc_html__('Erapex Shipping Activation Error', 'erapex-shipping');
        $current_version_label = esc_html__('Current PHP version', 'erapex-shipping');
        $current_version_value = esc_html(PHP_VERSION);
        $required_version_label = esc_html__('Required PHP version', 'erapex-shipping');
        $required_version_value = esc_html($required_version);
        $return_url = esc_url(admin_url('plugins.php'));
        $return_text = esc_html__('Return to Plugins', 'erapex-shipping');

        $html = '<div style="font-family: -apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif; padding: 20px;">' .
                '<h2 style="color: #d63638;">' . $error_title . '</h2>' .
                '<p>' . $escaped_message . '</p>' .
                '<p style="background: #f0f0f1; padding: 10px; border-radius: 4px;">' .
                '<strong>' . $current_version_label . ':</strong> ' . $current_version_value . '<br>' .
                '<strong>' . $required_version_label . ':</strong> ' . $required_version_value .
                '</p>' .
                '<p><a href="' . $return_url . '" class="button">' . $return_text . '</a></p>' .
                '</div>';

        // The HTML content has been fully escaped using esc_html() and esc_url()
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        wp_die( $html );
    }
}

/**
 * Hide default WooCommerce save button on Erapex Shipping rules page
 */
add_action( 'admin_enqueue_scripts', function( $hook ) {
    if ( $hook !== 'woocommerce_page_wc-settings' ) {
        return;
    }

    // phpcs:disable WordPress.Security.NonceVerification.Recommended
    $section = isset( $_GET['section'] ) ? sanitize_text_field( wp_unslash( $_GET['section'] ) ) : '';
    $instance_id = isset( $_GET['instance_id'] ) ? intval( $_GET['instance_id'] ) : 0;
    // phpcs:enable

    $is_erapex_page = ( $section === 'erapex_shipping_settings' );

    if ( ! $is_erapex_page && $instance_id > 0 ) {
       global $wpdb;
       // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
       $result = $wpdb->get_var( $wpdb->prepare(
         "SELECT method_id FROM {$wpdb->prefix}woocommerce_shipping_zone_methods WHERE instance_id = %d",
         $instance_id
       ) );
       $is_erapex_page = ( $result === 'erapex_shipping' );
    }

    if ( $is_erapex_page ) {
        $css = '#mainform p.submit{display:none!important}';
        wp_add_inline_style( 'woocommerce_admin_styles', $css );
    }
}, 20 );

/**
 * Check plugin dependencies on activation
 *
 * @since 2.0.0
 * @return void
 */
function erapex_shipping_check_dependencies_on_activation() {
    $errors = array();

    if ( ! class_exists( 'WooCommerce' ) ) {
        $errors[] = __( 'WooCommerce is not active.', 'erapex-shipping' );
    } elseif ( defined( 'WC_VERSION' ) ) {
        $required_wc = ERAPEX_SHIPPING_MIN_WC_VERSION;
        if ( version_compare( WC_VERSION, $required_wc, '<' ) ) {
            $errors[] = sprintf(
                // translators: 1: Required WooCommerce version, 2: Current WooCommerce version
                __( 'WooCommerce version %1$s or higher is required. You have version %2$s.', 'erapex-shipping' ),
                $required_wc,
                WC_VERSION
            );
        }
    }

    if ( ! empty( $errors ) ) {
        deactivate_plugins( ERAPEX_SHIPPING_PLUGIN_BASENAME );

        // Store errors in transient for display on plugins page
        set_transient(
            'erapex_shipping_activation_error',
            $errors,
            30
        );

        // Display error and stop execution
        $message = '<div class="notice notice-error"><p><strong>' .
                   esc_html__( 'Erapex Shipping Activation Error:', 'erapex-shipping' ) .
                   '</strong></p><ul>';
        foreach ( $errors as $error ) {
            $message .= '<li>' . esc_html( $error ) . '</li>';
        }
        $message .= '</ul></div>';

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        wp_die( $message, __( 'Plugin Activation Error', 'erapex-shipping' ), array( 'back_link' => true ) );
    }
}

// Activation check
register_activation_hook( __FILE__, 'erapex_shipping_check_dependencies_on_activation' );

/**
 * Display admin notice when WooCommerce is missing
 *
 * @return void
 */
function erapex_shipping_woocommerce_missing_notice() {
    // Only show to users who can manage plugins
    if ( ! current_user_can( 'activate_plugins' ) ) {
        return;
    }
    ?>
    <div class="notice notice-error is-dismissible">
        <p>
            <strong><?php esc_html_e( 'Erapex Shipping Error:', 'erapex-shipping' ); ?></strong>
            <?php
            echo wp_kses(
                sprintf(
                    /* translators: %s: WooCommerce plugin link */
                    __( 'Erapex Shipping requires <a href="%s" target="_blank">WooCommerce</a> to be installed and activated. The plugin has been deactivated.', 'erapex-shipping' ),
                    esc_url( 'https://wordpress.org/plugins/woocommerce/' )
                ),
                array(
                    'a' => array(
                        'href'   => array(),
                        'target' => array(),
                    ),
                )
            );
            ?>
        </p>
    </div>
    <?php
}

// HPOS Compatibility Declaration
add_action('before_woocommerce_init', function() {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
    }
});

// =============================================================================
// CLASS AUTOLOADER - Free VERSION
// =============================================================================

/**
 * Class autoloader
 */
function erapex_shipping_autoloader($class_name) {
    // Free version specific classes (in free/ directory)
    $free_classes = array(
        'Erapex_Shipping' => 'free/class-erapex-shipping.php',
        'Erapex_Shipping_Admin' => 'free/class-erapex-shipping-admin.php',
        'Erapex_Shipping_Ajax' => 'free/class-erapex-shipping-ajax.php',
        'ERAPEX_Shipping_Method' => 'free/class-erapex-shipping-method.php',
        'Erapex_Shipping_Settings' => 'free/class-erapex-shipping-settings.php',
    );

    if (isset($free_classes[$class_name])) {
        $file_path = ERAPEX_SHIPPING_PLUGIN_DIR . 'includes/' . $free_classes[$class_name];
        if (file_exists($file_path)) {
            require_once $file_path;
            return true;
        }
    }

    // Shared classes (in includes/ root directory)
    $shared_classes = array(
        'Erapex_Shipping_Calculator' => 'class-erapex-shipping-calculator.php',
        'Erapex_Shipping_Conflict' => 'class-erapex-shipping-conflict.php',
        'Erapex_Shipping_Logger' => 'class-erapex-shipping-logger.php',
        'Erapex_Rule_Validator' => 'class-erapex-rule-validator.php',
    );

    if (isset($shared_classes[$class_name])) {
        $file_path = ERAPEX_SHIPPING_PLUGIN_DIR . 'includes/' . $shared_classes[$class_name];
        if (file_exists($file_path)) {
            require_once $file_path;
            return true;
        }
    }

    return false;
}

spl_autoload_register('erapex_shipping_autoloader');

// =============================================================================
// INITIALIZE PLUGIN AFTER WOOCOMMERCE IS READY
// =============================================================================

/**
 * Migrate all shipping rules to add _id field.
 *
 * Optimized version with better performance and cache management.
 *
 * @since 2.0.0
 * @return void
 */
function erapex_shipping_migrate_rules_to_add_id() {
    // Only run once
    if ( get_option( 'erapex_shipping_id_migration_complete' ) ) {
        return;
    }

    global $wpdb;

    // Get all shipping method settings from database
    $results = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT option_name, option_value FROM {$wpdb->options} 
             WHERE option_name LIKE %s",
            'woocommerce_erapex_shipping_%_settings'
        )
    );

    if ( empty( $results ) ) {
        update_option( 'erapex_shipping_id_migration_complete', true );
        return;
    }

    $migrated_any = false;
    $cache_keys = array();

    foreach ( $results as $row ) {
        $settings = maybe_unserialize( $row->option_value );
        if ( ! is_array( $settings ) ) {
            continue;
        }

        $rules_json = isset( $settings['shipping_rules'] ) ? $settings['shipping_rules'] : '';
        if ( empty( $rules_json ) ) {
            continue;
        }

        $data = json_decode( $rules_json, true );
        if ( ! is_array( $data ) || ! isset( $data['rules'] ) ) {
            continue;
        }

        $migrated = false;
        foreach ( $data['rules'] as &$rule ) {
            if ( ! isset( $rule['_id'] ) || empty( $rule['_id'] ) ) {
                $rule['_id'] = uniqid( 'erapex_', true );
                $migrated = true;
            }
        }
        unset( $rule );

        if ( $migrated ) {
            $settings['shipping_rules'] = wp_json_encode( $data );
            update_option( $row->option_name, $settings );
            $migrated_any = true;

            // Collect cache keys for batch deletion
            if ( preg_match( '/woocommerce_erapex_shipping_(\d+)_settings/', $row->option_name, $matches ) ) {
                $instance_id = intval( $matches[1] );
                $cache_keys[] = 'erapex_rules_' . $instance_id;
            }
        }
    }

    // Mark migration as complete
    update_option( 'erapex_shipping_id_migration_complete', true );

    // ================================================================
    // Optimized cache clearing - delete only specific keys
    // ================================================================
    if ( $migrated_any ) {
        // Clear plugin-specific transients
        $transients = array(
            'erapex_shipping_rules_cache',
            'erapex_license_check_signed',
            'erapex_license_server_reachable',
            'erapex_license_error_count',
            'erapex_shipping_update_info',
        );
        foreach ( $transients as $transient ) {
            delete_transient( $transient );
        }

        // ================================================================
        // Clear only Erapex Shipping cache keys from object cache
        // Do NOT use wp_cache_flush() as it affects all plugins and core
        // ================================================================
        if ( ! empty( $cache_keys ) ) {
            foreach ( $cache_keys as $key ) {
                wp_cache_delete( $key, 'erapex_shipping' );
            }
        }

        // Also delete the generic rules cache key
        wp_cache_delete( 'erapex_rules_cache', 'erapex_shipping' );
    }
}

/**
 * Register upgrade handler to run after plugin update.
 * Priority 10 ensures it runs after other updates but before output.
 */
add_action( 'upgrader_process_complete', 'erapex_shipping_handle_upgrade', 10, 2 );

/**
 * Handle plugin upgrade process.
 *
 * Ensures all existing rules have a unique _id field after plugin update.
 * Only runs when the plugin itself is being updated.
 *
 * @since 2.0.0
 * @param WP_Upgrader $upgrader WP_Upgrader instance.
 * @param array       $options  Upgrade options array.
 * @return void
 */
function erapex_shipping_handle_upgrade( $upgrader, $options ) {
    // Validate options structure
    if ( ! is_array( $options ) ) {
        return;
    }

    // Only handle plugin updates
    if ( ! isset( $options['action'] ) || $options['action'] !== 'update' ) {
        return;
    }

    if ( ! isset( $options['type'] ) || $options['type'] !== 'plugin' ) {
        return;
    }

    // Safely get plugins list
    $plugins = isset( $options['plugins'] ) ? $options['plugins'] : array();
    if ( ! is_array( $plugins ) || empty( $plugins ) ) {
        return;
    }

    // Check if this plugin is being updated
    $basename = plugin_basename( ERAPEX_SHIPPING_PLUGIN_FILE );
    if ( ! in_array( $basename, $plugins, true ) ) {
        return;
    }

    // Check if upgrade is needed
    $old_version = get_option( 'erapex_shipping_version', '0.0.0' );
    if ( version_compare( $old_version, ERAPEX_SHIPPING_VERSION, '>=' ) ) {
        return;
    }

    // Run migration
    erapex_shipping_migrate_rules_to_add_id();
    update_option( 'erapex_shipping_version', ERAPEX_SHIPPING_VERSION );
}

/**
 * Initialize the plugin after WooCommerce is loaded
 */
add_action('woocommerce_init', 'erapex_shipping_init');

function erapex_shipping_init() {
    if (!class_exists('WooCommerce')) {
        return;
    }

    // Initialize main plugin instance
    if (class_exists('Erapex_Shipping')) {
        $plugin = Erapex_Shipping::get_instance();
    }
}

/**
 * Register shipping method
 */
add_filter('woocommerce_shipping_methods', 'erapex_shipping_add_method');

function erapex_shipping_add_method($methods) {
    if (class_exists('ERAPEX_Shipping_Method')) {
        $methods['erapex_shipping'] = 'ERAPEX_Shipping_Method';
    }
    return $methods;
}

/**
 * Add settings page to WooCommerce
 */
add_filter('woocommerce_get_settings_pages', 'erapex_shipping_add_settings_page');

function erapex_shipping_add_settings_page($settings) {
    // Load from free directory
    $free_settings_file = ERAPEX_SHIPPING_PLUGIN_DIR . 'includes/free/class-erapex-shipping-settings.php';

    if (file_exists($free_settings_file)) {
        require_once $free_settings_file;

        if (class_exists('Erapex_Shipping_Settings')) {
            $settings[] = Erapex_Shipping_Settings::get_instance();
        }
    }

    return $settings;
}

/**
 * Hide the top-level Erapex Shipping tab
 */
add_action('admin_head', 'erapex_shipping_hide_top_tab');

function erapex_shipping_hide_top_tab() {
    $screen = get_current_screen();
    if ($screen && $screen->id === 'woocommerce_page_wc-settings') {
        $css = '
            .nav-tab-wrapper a[href*="page=wc-settings&tab=erapex_shipping"] {
                display: none !important;
            }
        ';
        wp_add_inline_style('woocommerce_admin_styles', $css);
    }
}

/**
 * Load shipping method class (already handled by autoloader, but keep for safety)
 */
add_action('woocommerce_shipping_init', 'erapex_shipping_load_shipping_method');

function erapex_shipping_load_shipping_method() {
    // Already loaded by autoloader, but ensure it exists
    if (!class_exists('ERAPEX_Shipping_Method')) {
        $method_file = ERAPEX_SHIPPING_PLUGIN_DIR . 'includes/class-erapex-shipping-method.php';
        if (file_exists($method_file)) {
            require_once $method_file;
        }
    }
}

/**
 * Help improvement
 *
 * Sends anonymous usage data to the Erapex server.
 *
 *
 * @since 2.0.0
 * @param string $event Event type: 'activate', 'update', 'ping', or 'opt_in'.
 * @return void
 */
function erapex_shipping_send_usage_data( $event = 'ping' ) {
    // Check if user has opted in (default: enabled)
    $enabled = get_option( 'erapex_shipping_usage_enabled', 1 );
    if ( ! $enabled ) {
        return;
    }

    $data = array(
        'event'   => $event,
        'version' => ERAPEX_SHIPPING_VERSION,
        'site'    => erapex_shipping_get_anonymous_site_id(),
        'php'     => PHP_VERSION,
        'wp'      => get_bloginfo( 'version' ),
        'wc'      => defined( 'WC_VERSION' ) ? WC_VERSION : '',
    );

    $url = trailingslashit( ERAPEX_SHIPPING_HOME_URL ) . 'updates/api/usage.php';

    wp_remote_post( $url, array(
        'timeout'   => 3,
        'blocking'  => false,
        'sslverify' => true,
        'headers'   => array(
            'Content-Type' => 'application/json',
        ),
        'body'      => json_encode($data),
    ) );
}

/**
 * Generate anonymous site identifier.
 *
 * Uses a one-way hash that cannot be reversed to identify the site.
 *
 * @since 2.0.0
 * @return string SHA-256 hash
 */
function erapex_shipping_get_anonymous_site_id() {
    $salt = defined( 'AUTH_SALT' ) ? AUTH_SALT : '';
    return hash( 'sha256', home_url() . $salt );
}

/**
 * Usage data on plugin activation.
 */
register_activation_hook( __FILE__, 'erapex_shipping_send_usage_on_activation' );

function erapex_shipping_send_usage_on_activation() {
    erapex_shipping_send_usage_data( 'activate' );
}

/**
 * Register usage data sender to run after plugin update.
 * Priority 10 ensures it runs alongside the upgrade handler.
 */
add_action( 'upgrader_process_complete', 'erapex_shipping_send_usage_on_update', 10, 2 );

/**
 * Send usage data after plugin update.
 *
 *
 * @since 2.0.0
 * @param WP_Upgrader $upgrader WP_Upgrader instance.
 * @param array       $options  Upgrade options array.
 * @return void
 */
function erapex_shipping_send_usage_on_update( $upgrader, $options ) {
    // Validate options structure
    if ( ! is_array( $options ) ) {
        return;
    }

    // Only handle plugin updates
    if ( ! isset( $options['action'] ) || $options['action'] !== 'update' ) {
        return;
    }

    if ( ! isset( $options['type'] ) || $options['type'] !== 'plugin' ) {
        return;
    }

    // Safely get plugins list
    $plugins = isset( $options['plugins'] ) ? $options['plugins'] : array();
    if ( ! is_array( $plugins ) || empty( $plugins ) ) {
        return;
    }

    // Check if this plugin is being updated
    $basename = plugin_basename( ERAPEX_SHIPPING_PLUGIN_FILE );
    if ( ! in_array( $basename, $plugins, true ) ) {
        return;
    }

    // Only send if user has opted in (default: enabled)
    $enabled = get_option( 'erapex_shipping_usage_enabled', 1 );
    if ( $enabled ) {
        erapex_shipping_send_usage_data( 'update' );
    }
}

/**
 * Daily heartbeat.
 *
 * Only registers the listener. Scheduling is handled by
 * erapex_shipping_ensure_cron_scheduled() and erapex_shipping_activation().
 */
add_action( 'erapex_shipping_daily_cleanup', 'erapex_shipping_send_usage_data' );

/**
 * Ensure the daily cleanup cron event is scheduled.
 *
 * Runs on `init` so existing installs (activated before the fix) also
 * get the cron event scheduled.
 *
 * @since 2.0.0
 * @return void
 */
add_action( 'init', 'erapex_shipping_ensure_cron_scheduled' );
function erapex_shipping_ensure_cron_scheduled() {
    if ( ! wp_next_scheduled( 'erapex_shipping_daily_cleanup' ) ) {
        wp_schedule_event( time(), 'daily', 'erapex_shipping_daily_cleanup' );
    }
}

/**
 * Activation hook
 */
register_activation_hook(__FILE__, 'erapex_shipping_activation');

/**
 * Plugin activation handler
 *
 *
 * @since 2.0.0
 * @return void
 */
function erapex_shipping_activation() {
    if ( ! erapex_shipping_check_php_version() ) {
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die( esc_html( sprintf(
            // translators: %s: Current PHP version
            __( 'Erapex Shipping requires PHP version 7.4 or higher. Your current PHP version is %s.', 'erapex-shipping' ),
            PHP_VERSION
        ) ) );
    }

    $installed_version = get_option( 'erapex_shipping_version', '0.0.0' );
    $current_version = ERAPEX_SHIPPING_VERSION;

    // Check if this is a new installation
    if ( '0.0.0' === $installed_version ) {
        // First time installation
        update_option( 'erapex_shipping_install_date', time() );
        add_option( 'erapex_shipping_uninstall_settings', array( 'remove_data' => 'no' ) );
    }

    // Update version regardless
    update_option( 'erapex_shipping_activated', time() );
    update_option( 'erapex_shipping_version', $current_version );
    update_option( 'erapex_shipping_db_version', $current_version );

    // Run upgrade routine if needed
    if ( version_compare( $installed_version, $current_version, '<' ) ) {
        erapex_shipping_upgrade( $installed_version, $current_version );
    }

    if ( ! get_transient( 'erapex_activation_nonce' ) ) {
        set_transient( 'erapex_activation_nonce', wp_create_nonce( 'erapex_check_dependencies' ), HOUR_IN_SECONDS );
    }

    // Schedule the daily cleanup cron event
    if ( ! wp_next_scheduled( 'erapex_shipping_daily_cleanup' ) ) {
        wp_schedule_event( time(), 'daily', 'erapex_shipping_daily_cleanup' );
    }

    flush_rewrite_rules();
}

/**
 * Plugin upgrade routine
 *
 * @since 2.0.0
 * @param string $from_version Version upgrading from.
 * @param string $to_version   Version upgrading to.
 * @return void
 */
function erapex_shipping_upgrade( $from_version, $to_version ) {
    // Version 2.0.0 specific upgrades
    if ( version_compare( $from_version, '2.0.0', '<' ) ) {
        erapex_shipping_migrate_rules_to_add_id();
    }

    // Future upgrade routines can be added here
    do_action( 'erapex_shipping_upgraded', $from_version, $to_version );
}

/**
 * Deactivation hook
 */
register_deactivation_hook(__FILE__, 'erapex_shipping_deactivation');

/**
 * Plugin deactivation handler.
 *
 * Cleans up the scheduled cron event. Does NOT send any usage data.
 *
 * @return void
 */
function erapex_shipping_deactivation() {
    $timestamp = wp_next_scheduled( 'erapex_shipping_daily_cleanup' );
    if ( $timestamp ) {
        wp_unschedule_event( $timestamp, 'erapex_shipping_daily_cleanup' );
    }

    flush_rewrite_rules();
}