<?php
/**
 * Erapex Shipping Admin - Free VERSION
 *
 * Handles all admin-facing functionality.
 * Responsive design for rule counter and marketing banner
 * Restored full rules table display
 *
 * @package Erapex_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class Erapex_Shipping_Admin - Free VERSION
 */
class Erapex_Shipping_Admin {

    /**
     * Constructor
     */
    public function __construct() {
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_filter( 'woocommerce_get_sections_shipping', array( $this, 'remove_global_section' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        add_action( 'admin_footer', array( $this, 'localize_scripts_late' ), 999 );
    }

    /**
     * Remove global settings section
     */
    public function remove_global_section( $sections ) {
        unset( $sections['erapex_shipping'] );
        return $sections;
    }

    /**
     * Enqueue scripts and styles
     */
    public function enqueue_scripts() {
        $screen = get_current_screen();

        if ( ! $screen || ! is_admin() ) {
            return;
        }
        
        // CSS Styles - Only base styles
        wp_enqueue_style(
            'erapex-shipping-admin',
            ERAPEX_SHIPPING_PLUGIN_URL . 'assets/css/admin.css',
            array( 'wp-admin' ),
            ERAPEX_SHIPPING_VERSION
        );
        
        // JS Modules - load only in rule admin page
        if ( $screen->id !== 'woocommerce_page_wc-settings' ) {
            return;
        }

        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $tab     = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';
        $section = isset( $_GET['section'] ) ? sanitize_text_field( wp_unslash( $_GET['section'] ) ) : '';
        // phpcs:enable

        wp_enqueue_script( 'jquery' );

        $weight_unit = get_option( 'woocommerce_weight_unit', 'kg' );
        $translations = $this->get_translation_strings( $weight_unit );

        wp_localize_script( 'jquery', 'erapex_shipping_params', array(
            'ajax_url'    => admin_url( 'admin-ajax.php' ),
            'nonce'       => wp_create_nonce( 'erapex_shipping_admin_nonce' ),
            'plugin_url'  => ERAPEX_SHIPPING_PLUGIN_URL,
            'version'     => ERAPEX_SHIPPING_VERSION,
            'weight_unit' => $weight_unit,
            'i18n'        => $translations,
        ) );

        // 1. Core Admin JS
        wp_enqueue_script(
            'erapex-shipping-core',
            ERAPEX_SHIPPING_PLUGIN_URL . 'assets/js/admin.js',
            array( 'jquery', 'selectWoo' ),
            ERAPEX_SHIPPING_VERSION,
            true
        );
    
        // 2. Save JS
        wp_enqueue_script(
            'erapex-shipping-save',
            ERAPEX_SHIPPING_PLUGIN_URL . 'assets/js/admin-save.js',
            array( 'erapex-shipping-core' ),
            ERAPEX_SHIPPING_VERSION,
            true
        );
    
        // 3. Import/Export Base
        wp_enqueue_script(
            'erapex-shipping-import-export',
            ERAPEX_SHIPPING_PLUGIN_URL . 'assets/js/admin-import-export.js',
            array( 'jquery' ),
            ERAPEX_SHIPPING_VERSION,
            true
        );
    
        wp_localize_script( 'erapex-shipping-core', 'erapex_shipping_basic', array(
            'ajax_url'          => admin_url( 'admin-ajax.php' ),
            'nonce'             => wp_create_nonce( 'erapex_shipping_admin_nonce' ),
            'version'           => ERAPEX_SHIPPING_VERSION,
            'max_import_rules'  => 100,
            'max_file_size'     => 2097152,
        ) );
    }

    /**
     * Localize scripts late
     *
     * Provides JavaScript with all necessary data from database and WordPress
     *
     * @since 1.0.0
     */
    public function localize_scripts_late() {
        // Check if WooCommerce is available
        if ( ! function_exists( 'WC' ) || ! did_action( 'woocommerce_init' ) ) {
            return;
        }

        // Get WooCommerce data
        $weight_unit     = get_option( 'woocommerce_weight_unit', 'kg' );
        $currency_symbol = function_exists( 'get_woocommerce_currency_symbol' )
            ? get_woocommerce_currency_symbol()
            : '$';

        $countries        = WC()->countries ? WC()->countries->get_countries() : array();
        $shipping_classes = $this->get_shipping_classes();

        // Get feature status
        $feature_status = $this->get_default_feature_status();

        // Create nonce for AJAX security
        $ajax_nonce = wp_create_nonce( 'erapex_shipping_admin_nonce' );

        // BASIC DATA
        $basic_data = array(
            'ajax_url'         => admin_url( 'admin-ajax.php' ),
            'nonce'            => $ajax_nonce,
            'plugin_url'       => ERAPEX_SHIPPING_PLUGIN_URL,
            'version'          => ERAPEX_SHIPPING_VERSION,
            'max_import_rules' => 100,
            'max_file_size'    => 2097152,
            '_wpnonce'         => $ajax_nonce,
            'security'         => $ajax_nonce,
        );

        // UI DATA
        $ui_data = array(
            'countries'        => $countries,
            'weight_unit'      => $weight_unit,
            'currency_symbol'  => $currency_symbol,
            'shipping_classes' => $shipping_classes,
            'i18n'             => $this->get_translation_strings( $weight_unit ),
            'features'         => $feature_status,
        );

        // MERGE ALL DATA
        $localization_data = array_merge( $basic_data, $ui_data );

        // Ensure ajax_url is always set
        if ( ! isset( $localization_data['ajax_url'] ) ) {
            $localization_data['ajax_url'] = admin_url( 'admin-ajax.php' );
        }

        // LOCALIZE SCRIPTS
        $scripts = array(
            'erapex-shipping-core',
            'erapex-shipping-import-export',
            'erapex-shipping-save',
        );

        foreach ( $scripts as $script ) {
            wp_localize_script( $script, 'erapex_shipping_params', $localization_data );
        }
    }

    /**
     * Get default feature status for Free version
     *
     * @return array
     */
    private function get_default_feature_status() {
        return array(
            'specific_shipping_class' => array(
                'accessible'     => true,
                'label'          => __( 'Specific Shipping Classes', 'erapex-shipping' ),
            ),
            'conflict_detection' => array(
                'accessible'     => true,
                'label'          => __( 'Conflict Detection', 'erapex-shipping' ),
            ),
        );
    }

    /**
     * Get shipping classes safely
     *
     * @return array
     */
    private function get_shipping_classes() {
        $classes = get_terms( array(
            'taxonomy'   => 'product_shipping_class',
            'hide_empty' => false,
            'orderby'    => 'name',
            'fields'     => 'all',
        ) );

        $classes_data = array();
        if ( ! is_wp_error( $classes ) ) {
            foreach ( $classes as $class ) {
                $classes_data[] = array(
                    'slug' => $class->slug,
                    'name' => $class->name,
                );
            }
        }

        return $classes_data;
    }

    /**
     * Get all translation strings
     *
     * @param string $weight_unit Weight unit
     * @return array
     */
    private function get_translation_strings( $weight_unit ) {
        return array(
            // Bulk actions
            'select_bulk_action'      => esc_html__( 'Please select a bulk action.', 'erapex-shipping' ),
            'no_rules_selected'       => esc_html__( 'No rules selected.', 'erapex-shipping' ),
            'confirm_delete_selected' => esc_html__( 'Are you sure you want to delete selected rules?', 'erapex-shipping' ),
            'one_rule_selected'       => esc_html__( '1 rule selected', 'erapex-shipping' ),
            // translators: %d: Number of rules selected
            'multiple_rules_selected' => esc_html__( '%d rules selected', 'erapex-shipping' ),
            'enabled'                 => esc_html__( 'Enabled', 'erapex-shipping' ),
            'disabled'                => esc_html__( 'Disabled', 'erapex-shipping' ),
            'select_all'              => esc_html__( 'Select all rules', 'erapex-shipping' ),
            'select_this_rule'        => esc_html__( 'Select this rule', 'erapex-shipping' ),
            'select_rules_hint'       => esc_html__( 'Select rules to enable bulk actions', 'erapex-shipping' ),
            'enable_disable'          => esc_html__( 'Enable/Disable', 'erapex-shipping' ),
            'deselect_all'            => esc_html__( 'Deselect All', 'erapex-shipping' ),
            'select_all_rules'        => esc_html__( 'Select all rules', 'erapex-shipping' ),
            'deselect_all_rules'      => esc_html__( 'Deselect all rules', 'erapex-shipping' ),

            // Import/Export
            'import_rules'            => esc_html__( 'Import Rules', 'erapex-shipping' ),
            'import_rules_desc'       => esc_html__( 'Upload a JSON file containing shipping rules.', 'erapex-shipping' ),
            'replace_existing'        => esc_html__( 'Replace existing rules', 'erapex-shipping' ),
            'append_to_existing'      => esc_html__( 'Append to existing rules', 'erapex-shipping' ),
            'file_preview'            => esc_html__( 'File Preview:', 'erapex-shipping' ),
            'import'                  => esc_html__( 'Import', 'erapex-shipping' ),
            'cancel'                  => esc_html__( 'Cancel', 'erapex-shipping' ),
            'select_file_to_import'   => esc_html__( 'Please select a file to import.', 'erapex-shipping' ),
            'invalid_json_file'       => esc_html__( 'Invalid JSON file.', 'erapex-shipping' ),
            'import_successful'       => esc_html__( 'Import Successful!', 'erapex-shipping' ),
            // translators: %d: Number of imported rules
            'imported_rules_count'    => esc_html__( 'Imported %d rules.', 'erapex-shipping' ),
            'import_failed'           => esc_html__( 'Import Failed', 'erapex-shipping' ),
            'invalid_import_format'   => esc_html__( 'Invalid import file format.', 'erapex-shipping' ),
            'error_reading_file'      => esc_html__( 'Error reading file.', 'erapex-shipping' ),
            'ajax_error'              => esc_html__( 'AJAX error occurred.', 'erapex-shipping' ),

            'invalid_json_structure'        => __( 'Invalid JSON structure. File must contain a "rules" array.', 'erapex-shipping' ),
            'invalid_json_rules_array'      => __( 'Invalid JSON structure. File must contain a "rules" array or an array of rule objects with "title" field.', 'erapex-shipping' ),
            // translators: %d: Rule number
            'invalid_rule_object'           => __( 'Rule %d is not a valid object.', 'erapex-shipping' ),
            // translators: 1: Rule number, 2: Missing fields list
            'missing_required_fields'       => __( 'Rule %1$d is missing required fields: %2$s', 'erapex-shipping' ),
            'json_malicious_content'        => __( 'Invalid JSON content detected - file may contain malicious code.', 'erapex-shipping' ),
            'file_format_mismatch_json_csv' => __( 'File format mismatch. Expected JSON file but received CSV file.', 'erapex-shipping' ),
            // translators: 1: Expected file type, 2: Actual file extension
            'file_extension_mismatch'       => __( 'File format mismatch. Expected %1$s file but received .%2$s file.', 'erapex-shipping' ),
            'auto_disabled_title'           => __( 'Auto-disabled (conflict)', 'erapex-shipping' ),

            // Export
            'export_rules'         => esc_html__( 'Export Rules', 'erapex-shipping' ),
            'export_rules_desc'    => esc_html__( 'Export shipping rules to JSON format.', 'erapex-shipping' ),
            'export_successful'    => esc_html__( 'Export Successful!', 'erapex-shipping' ),
            'export_failed'        => esc_html__( 'Export Failed', 'erapex-shipping' ),
            'export_scope'         => esc_html__( 'Export Scope:', 'erapex-shipping' ),
            'all_rules'            => esc_html__( 'All rules', 'erapex-shipping' ),
            'rule_selected'        => esc_html__( 'rule selected', 'erapex-shipping' ),
            'rules_selected'       => esc_html__( 'rules selected', 'erapex-shipping' ),
            'rule_exported'        => esc_html__( 'rule exported', 'erapex-shipping' ),
            'rules_exported'       => esc_html__( 'rules exported', 'erapex-shipping' ),
            'rule'                 => esc_html__( 'rule', 'erapex-shipping' ),
            'rules'                => esc_html__( 'rules', 'erapex-shipping' ),

            // Basic translations
            'select_countries'          => esc_html__( 'Select countries', 'erapex-shipping' ),
            'no_rules'                  => esc_html__( 'No shipping rules defined.', 'erapex-shipping' ),
            'add_first_rule'            => esc_html__( 'Add First Rule', 'erapex-shipping' ),
            'add_rule'                  => esc_html__( 'Add Rule', 'erapex-shipping' ),
            'rule_name'                 => esc_html__( 'Rule Name', 'erapex-shipping' ),
            'rule_name_desc'            => esc_html__( 'Internal rule name for reference', 'erapex-shipping' ),
            'any_country'               => esc_html__( 'Any Country', 'erapex-shipping' ),
            'specific_countries'        => esc_html__( 'Specific Countries', 'erapex-shipping' ),
            'all_shipping_classes'      => esc_html__( 'All Shipping Classes', 'erapex-shipping' ),
            'no_shipping_class'         => esc_html__( 'No Shipping Class', 'erapex-shipping' ),
            'flat_rate'                 => esc_html__( 'Flat Rate', 'erapex-shipping' ),
            // translators: %s: Weight unit
            'per_unit'                  => sprintf( esc_html__( 'Rate Per %s', 'erapex-shipping' ), $weight_unit ),
            // translators: %s: Weight unit
            'base_plus_per'             => sprintf( esc_html__( 'Base + For First Weight + Additional Per %s', 'erapex-shipping' ), $weight_unit ),
            'remove_rule'               => esc_html__( 'Remove', 'erapex-shipping' ),
            'toggle_status'             => esc_html__( 'Toggle status', 'erapex-shipping' ),
            'validation_error'          => esc_html__( 'Please fix the errors in shipping rules before saving.', 'erapex-shipping' ),
            'invalid_number'            => esc_html__( 'Please enter a valid number ≥ ', 'erapex-shipping' ),
            'max_greater_than_min'      => esc_html__( 'Maximum must be greater than minimum', 'erapex-shipping' ),
            'save'                      => esc_html__( 'Save', 'erapex-shipping' ),
            'saving'                    => esc_html__( 'Saving...', 'erapex-shipping' ),

            // Rule placeholder
            'from_incl'                 => __( 'From (incl)', 'erapex-shipping' ),
            'to_excl'                   => __( 'To (excl)', 'erapex-shipping' ),
            'weight_from_desc' => __( 'Minimum weight (inclusive)', 'erapex-shipping' ),
            'weight_to_desc'   => __( 'Maximum weight (exclusive)', 'erapex-shipping' ),
            'value_from_desc'           => __( 'Minimum order value (inclusive)', 'erapex-shipping' ),
            'value_to_desc'             => __( 'Maximum order value (exclusive)', 'erapex-shipping' ),
            'flat_cost_placeholder'     => '0.00',
            'cost_per_weight_placeholder' => '0.00',
            'base'                      => __( 'Base', 'erapex-shipping' ),
            'base_cost_desc'            => __( 'Base rate for first weight', 'erapex-shipping' ),
            'for_first_units'           => __( 'First weight', 'erapex-shipping' ),
            'base_units_desc'           => __( 'First weight covered by base cost', 'erapex-shipping' ),
            'add_per_unit'              => __( 'Additional cost per unit', 'erapex-shipping' ),
            'additional_cost_desc'      => __( 'Additional cost per unit beyond first weight', 'erapex-shipping' ),

            // AJAX functionality
            // translators: %d: Rule number
            'rule_name_required'        => esc_html__( 'Rule name is required for rule #%d', 'erapex-shipping' ),
            // translators: %d: Rule number
            'invalid_weight_from'       => esc_html__( 'Invalid weight from value for rule #%d', 'erapex-shipping' ),
            // translators: %d: Rule number
            'invalid_weight_range'      => esc_html__( 'Invalid weight range for rule #%d', 'erapex-shipping' ),
            // translators: %d: Rule number
            'invalid_value_from'        => esc_html__( 'Invalid value from for rule #%d', 'erapex-shipping' ),
            // translators: %d: Rule number
            'invalid_value_range'       => esc_html__( 'Invalid value range for rule #%d', 'erapex-shipping' ),
            // translators: %d: Rule number
            'invalid_flat_cost'         => esc_html__( 'Invalid flat cost for rule #%d', 'erapex-shipping' ),
            // translators: %d: Rule number
            'invalid_cost_per_weight'   => esc_html__( 'Invalid cost per weight for rule #%d', 'erapex-shipping' ),
            // translators: %d: Rule number
            'invalid_base_cost'         => esc_html__( 'Invalid base cost for rule #%d', 'erapex-shipping' ),
            // translators: %d: Rule number
            'invalid_base_units'        => esc_html__( 'Invalid base weight units for rule #%d', 'erapex-shipping' ),
            // translators: %d: Rule number
            'invalid_additional_cost'   => esc_html__( 'Invalid additional cost for rule #%d', 'erapex-shipping' ),
            'validation_errors'         => esc_html__( 'Validation Errors', 'erapex-shipping' ),
            'shipping_rule'             => esc_html__( 'Rule', 'erapex-shipping' ),

            // translators: %s: Rule name
            'confirm_delete_rule'       => esc_html__( 'Are you sure you want to delete %s?', 'erapex-shipping' ),
            'this_rule'                 => esc_html__( 'this rule', 'erapex-shipping' ),
            'validation_successful'     => esc_html__( 'Validation successful.', 'erapex-shipping' ),
            'validation_failed'         => esc_html__( 'Validation failed.', 'erapex-shipping' ),
            // translators: %d: Maximum rules allowed
            'too_many_rules'            => esc_html__( 'Too many rules to import. Maximum allowed is %d.', 'erapex-shipping' ),
            'import_data_invalid'       => esc_html__( 'Invalid import data format.', 'erapex-shipping' ),
            'rules_array_missing'       => esc_html__( 'Invalid import data: rules array missing.', 'erapex-shipping' ),
            'no_rule_data'              => esc_html__( 'No rule data provided.', 'erapex-shipping' ),

            // File format
            'json_format'               => esc_html__( 'JSON', 'erapex-shipping' ),
            'file_format'               => esc_html__( 'File Format', 'erapex-shipping' ),
            'import_mode'               => esc_html__( 'Import Mode:', 'erapex-shipping' ),
            'json_extension_required'   => esc_html__( 'JSON files must have .json extension.', 'erapex-shipping' ),

            // Debug and testing
            'to'                        => esc_html__( 'to', 'erapex-shipping' ),

            // Bulk actions
            'export'                    => esc_html__( 'Export', 'erapex-shipping' ),
            'import'                    => esc_html__( 'Import', 'erapex-shipping' ),
            'enable'                    => esc_html__( 'Enable', 'erapex-shipping' ),
            'disable'                   => esc_html__( 'Disable', 'erapex-shipping' ),
            'delete'                    => esc_html__( 'Delete', 'erapex-shipping' ),

            // File validation
            // translators: 1: Detected file type, 2: Expected file type
            'unexpected_file_type'     => esc_html__( 'The file type "%1$s" may not be a valid %2$s file. Continue anyway?', 'erapex-shipping' ),
            'version_mismatch'         => esc_html__( 'The import file was created with a different plugin version. Continue anyway?', 'erapex-shipping' ),
            'file_too_large'           => esc_html__( 'File is too large. Maximum size is 2MB.', 'erapex-shipping' ),
            'file_empty'               => esc_html__( 'File is empty.', 'erapex-shipping' ),

            // Shipping class strings
            'specific_shipping_class'    => esc_html__( 'Specific Shipping Classes', 'erapex-shipping' ),
            'shipping_class_free_note'   => esc_html__( 'Specific shipping classes are fully supported in the free version.', 'erapex-shipping' ),
            'select_shipping_class'      => esc_html__( 'Please select a shipping class.', 'erapex-shipping' ),

            // Marketing related
            'upgrade_to_pro'                => __( 'Upgrade to Pro', 'erapex-shipping' ),
            'pro_features_youre_missing'    => __( 'Pro Features You\'re Missing', 'erapex-shipping' ),
            'the_pain'                      => __( 'The Pain', 'erapex-shipping' ),
            'the_fix'                       => __( 'The Fix', 'erapex-shipping' ),
            'manually_editing_takes_hours'  => __( 'Manually editing 50+ shipping rules takes 4 hours', 'erapex-shipping' ),
            'bulk_edit_in_minutes'          => __( 'Bulk edit all rules in 2 minutes', 'erapex-shipping' ),
            'overlapping_rules_cause_errors' => __( 'Wrong shipping charges = lost customers', 'erapex-shipping' ),
            'automatic_conflict_detection'  => __( 'Auto-detect all conflicts & simulartor test first', 'erapex-shipping' ),
            'see_it_in_action'              => __( 'See it in action:', 'erapex-shipping' ),
            'bulk_increase_all_rates'       => __( 'Bulk edit: 4 hours → 2 minutes', 'erapex-shipping' ),
            'duplicate_rules_to_new_countries' => __( 'Test before launch → Zero risk', 'erapex-shipping' ),
            'export_import_between_stores'  => __( 'Advanced conflict safety', 'erapex-shipping' ),
            'save_hours'                    => __( 'Save 10+ Hours', 'erapex-shipping' ),
            'per_year'                      => __( '/year', 'erapex-shipping' ),
            'month'                         => __( 'month', 'erapex-shipping' ),
            'hours'                         => __( 'hours', 'erapex-shipping' ),
            'plus_accurate_shipping'        => __( "What's your time worth?", 'erapex-shipping' ),
            'time_saved_per_month'          => __( 'Time saved/month:', 'erapex-shipping' ),
            'your_hourly_rate'              => __( 'Your hourly rate:', 'erapex-shipping' ),
            'monthly_value'                 => __( 'Monthly value:', 'erapex-shipping' ),
            'no_risk_cancel_anytime'        => __( 'No risk. 14-day money-back. Cancel anytime.', 'erapex-shipping' ),
            'secure_payment'                => __( 'Secure payment', 'erapex-shipping' ),
            'auto_updates'                  => __( 'Auto-updates', 'erapex-shipping' ),
            'priority_support'              => __( 'Priority support', 'erapex-shipping' ),
        );
    }

    /**
     * Generate shipping rules table HTML
     *
     * @param ERAPEX_Shipping_Method $shipping_method Shipping method instance.
     * @return string HTML table
     */
    public static function generate_rules_table( $shipping_method ) {
        // Security check
        if ( empty( $shipping_method->instance_id ) && isset( $_GET['instance_id'] ) ) {
            // phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            $nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
            // phpcs:enable
            if ( ! wp_verify_nonce( $nonce, 'erapex_shipping_edit' ) ) {
                wp_die( esc_html__( 'Security check failed', 'erapex-shipping' ) );
            }

            // phpcs:disable WordPress.Security.NonceVerification.Recommended
            $shipping_method->instance_id = absint( $_GET['instance_id'] );
            // phpcs:enable
        }

        // Get display settings
        $weight_unit     = get_option( 'woocommerce_weight_unit', 'kg' );
        $currency_symbol = function_exists( 'get_woocommerce_currency_symbol' )
            ? get_woocommerce_currency_symbol()
            : '$';

        $countries = array();
        if ( WC()->countries ) {
            $countries = WC()->countries->get_countries();
        }

        // Get shipping classes
        $shipping_classes = get_terms( array(
            'taxonomy'   => 'product_shipping_class',
            'hide_empty' => false,
            'orderby'    => 'name',
        ) );

        ob_start();

        // Marketing banner
        $admin = new self();
        $marketing_html = $admin->maybe_add_rules_page_marketing( $shipping_method );

        if ( ! empty( $marketing_html ) ) {
            echo '<div class="erapex-marketing-banner" style="margin-bottom: 20px;">' . wp_kses_post( $marketing_html ) . '</div>';
        }

        ?>
        <tr valign="top">
            <th scope="row" class="titledesc">
                <div class="erapex-rule-header">
                    <span><?php esc_html_e( 'Shipping Rules', 'erapex-shipping' ); ?></span>
                </div>
            </th>
            <td class="forminp">

                <!-- Add security nonce field -->
                <?php wp_nonce_field( 'erapex_shipping_save_rules', 'erapex_shipping_nonce' ); ?>

                <!-- Bulk Actions Toolbar -->
                <div class="erapex-bulk-actions" style="background: #f6f7f7; border: 1px solid #dcdcde; border-radius: 4px; padding: 12px 15px; margin-bottom: 15px;">
                    <div class="erapex-bulk-toolbar" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                        <span class="erapex-selected-count">
                            <span style="color: #646970; font-style: italic;"><?php esc_html_e( 'Select rules to enable bulk actions', 'erapex-shipping' ); ?></span>
                        </span>
                        <div class="erapex-quick-actions">
                            <button type="button" class="button button-small erapex-quick-select-all" title="<?php esc_attr_e( 'Select all rules', 'erapex-shipping' ); ?>"><?php esc_html_e( 'Select All', 'erapex-shipping' ); ?></button>
                            <button type="button" class="button button-small erapex-deselect-all" title="<?php esc_attr_e( 'Deselect all rules', 'erapex-shipping' ); ?>"><?php esc_html_e( 'Deselect All', 'erapex-shipping' ); ?></button>
                        </div>
                        <select name="erapex_bulk_action" class="erapex-bulk-action-select" style="width: 200px; max-width: 100%;">
                            <option value=""><?php esc_html_e( 'Bulk Actions', 'erapex-shipping' ); ?></option>
                            <option value="enable"><?php esc_html_e( 'Enable', 'erapex-shipping' ); ?></option>
                            <option value="disable"><?php esc_html_e( 'Disable', 'erapex-shipping' ); ?></option>
                            <option value="delete"><?php esc_html_e( 'Delete', 'erapex-shipping' ); ?></option>
                        </select>
                        <button type="button" class="button erapex-apply-bulk-action"><?php esc_html_e( 'Apply', 'erapex-shipping' ); ?></button>
                    </div>
                </div>

                <!-- Rules Table Container -->
                <div id="erapex-shipping-rules">
                    <div class="erapex-rules-container">
                        <div class="erapex-rules-table-wrapper">
                            <table class="erapex-rules-table" id="erapex-rules-table">
                                <thead>
                                    <tr>
                                        <th class="erapex-col-checkbox"><input type="checkbox" name="erapex_select_all" id="erapex-select-all" title="<?php esc_attr_e( 'Select all rules', 'erapex-shipping' ); ?>"></th>
                                        <th class="erapex-col-name"><?php esc_html_e( 'Rule Name', 'erapex-shipping' ); ?>
                                            <span class="woocommerce-help-tip" data-tip="<?php esc_attr_e( 'Internal name for reference. Auto-generated if left empty.', 'erapex-shipping' ); ?>"></span>
                                        </th>
                                        <th class="erapex-col-destination"><?php esc_html_e( 'Destination', 'erapex-shipping' ); ?>
                                            <span class="woocommerce-help-tip" data-tip="<?php esc_attr_e( 'Country restriction for this rule. Choose "Any Country" or select specific countries.', 'erapex-shipping' ); ?>"></span>
                                        </th>
                                        <th class="erapex-col-class"><?php esc_html_e( 'Shipping Class', 'erapex-shipping' ); ?>
                                            <span class="woocommerce-help-tip" data-tip="<?php esc_attr_e( 'Filter by product shipping class. "All Shipping Classes" applies only to products that have a shipping class assigned. "No Shipping Class" applies only to products without a shipping class.', 'erapex-shipping' ); ?>"></span>
                                        </th>
                                        <th class="erapex-col-weight">
                                            <?php
                                            // translators: %s: Weight unit (e.g., kg, lb)
                                            $weight_label = sprintf( esc_html__( 'Weight (%s)', 'erapex-shipping' ), esc_html( $weight_unit ) );
                                            echo esc_html( $weight_label );
                                            ?>
                                            <span class="woocommerce-help-tip" data-tip="<?php
                                                // translators: %s: Weight unit
                                                $weight_tip_text = esc_attr__( 'Weight range. From (inclusive) to To (exclusive). Leave To empty = unlimited.', 'erapex-shipping' );
                                                echo esc_attr( $weight_tip_text );
                                            ?>"></span>
                                        </th>
                                        <th class="erapex-col-value">
                                            <?php
                                            // translators: %s: Currency symbol
                                            $value_label = sprintf( esc_html__( 'Order Value (%s)', 'erapex-shipping' ), esc_html( $currency_symbol ) );
                                            echo esc_html( $value_label );
                                            ?>
                                            <span class="woocommerce-help-tip" data-tip="<?php esc_attr_e( 'Order value range. From (inclusive) to To (exclusive). Leave To empty = unlimited.', 'erapex-shipping' ); ?>"></span>
                                        </th>
                                        <!-- Hook for extensions to add extra headers -->
                                        <?php do_action( 'erapex_shipping_table_extra_headers' ); ?>
                                        <th class="erapex-col-cost">
                                            <?php
                                            // translators: %s: Currency symbol
                                            $cost_label = sprintf( esc_html__( 'Cost (%s)', 'erapex-shipping' ), esc_html( $currency_symbol ) );
                                            echo esc_html( $cost_label );
                                            ?>
                                            <span class="woocommerce-help-tip" data-tip="<?php
                                                // translators: 1: Weight unit for rate per unit, 2: Weight unit for base, 3: Weight unit for Additional
                                                $tip_template = esc_attr__( 'Flat Rate: Fixed shipping cost<br>Rate Per %1$s: Cost per unit<br>Base + First %2$s + Additional/%3$s: Base cost for first weight + additional per unit beyond first weight', 'erapex-shipping' );
                                                $tip_text = sprintf( $tip_template, $weight_unit, $weight_unit, $weight_unit );
                                                echo esc_attr( $tip_text );
                                            ?>"></span>
                                        </th>
                                        <th class="erapex-col-actions"><?php esc_html_e( 'Actions', 'erapex-shipping' ); ?>
                                           <span class="woocommerce-help-tip" data-tip="<?php esc_attr_e( 'Enable/disable or delete individual rules.', 'erapex-shipping' ); ?>"></span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody id="erapex-rules-body">
                                    <?php if ( empty( $shipping_method->rules ) ) : ?>
                                        <tr class="erapex-no-rules">
                                            <td colspan="8">
                                                <div class="erapex-empty-state">
                                                    <p style="font-size: 14px;"><?php esc_html_e( 'No shipping rules defined.', 'erapex-shipping' ); ?></p>
                                                    <button type="button" id="erapex-add-first-rule" class="button button-primary">
                                                        <span class="dashicons dashicons-plus"></span> <?php esc_html_e( 'Add First Rule', 'erapex-shipping' ); ?>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php else :
                                        foreach ( $shipping_method->rules as $index => $rule ) :
                                            $enabled = isset( $rule['enabled'] ) ? $rule['enabled'] : true;
        
                                        // Check if this rule was auto-disabled
                                        $auto_disabled = isset( $rule['_auto_disabled'] ) && $rule['_auto_disabled'] === '1' ? '1' : '0';
                                        // Build status class - add auto-disabled if needed
                                        $status_class = $enabled ? 'enabled' : 'disabled';
                                        if ( $auto_disabled === '1' ) {
                                            $status_class .= ' auto-disabled';
                                        }
        
                                        $status_icon = $enabled ? 'dashicons-unlock' : 'dashicons-lock';
                                        $status_title = $enabled ? __( 'Enabled', 'erapex-shipping' ) : __( 'Disabled', 'erapex-shipping' );
                                        if ( $auto_disabled === '1' ) {
                                            $status_title = __( 'Auto-disabled (conflict)', 'erapex-shipping' );
                                        }
                                    ?>
                                    <tr class="erapex-rule-row" data-index="<?php echo esc_attr( $index ); ?>">
                                        <td class="erapex-col-checkbox">
                                            <input type="checkbox"
                                                   name="erapex_rule_checkbox[]"
                                                   class="erapex-rule-checkbox"
                                                   value="<?php echo esc_attr( $index ); ?>"
                                                   title="<?php esc_attr_e( 'Select this rule', 'erapex-shipping' ); ?>">
                                        </td>
                                        <td class="erapex-col-name">
                                            <input type="text"
                                                   name="erapex_rules[<?php echo esc_attr( $index ); ?>][title]"
                                                   class="erapex-rule-input erapex-rule-name"
                                                   value="<?php echo esc_attr( isset( $rule['title'] ) ? $rule['title'] : '' ); ?>"
                                                   placeholder="<?php esc_attr_e( 'Rule name', 'erapex-shipping' ); ?>"
                                                   title="<?php esc_attr_e( 'Internal rule name for reference', 'erapex-shipping' ); ?>"
                                                   style="font-size: 13px;">
                                        </td>
                                        <td class="erapex-col-destination">
                                            <select name="erapex_rules[<?php echo esc_attr( $index ); ?>][destination]" class="erapex-rule-select erapex-destination-select" style="font-size: 13px;">
                                                <option value="any" <?php selected( isset( $rule['destination'] ) ? $rule['destination'] : 'any', 'any' ); ?>><?php esc_html_e( 'Any Country', 'erapex-shipping' ); ?></option>
                                                <option value="specific" <?php selected( isset( $rule['destination'] ) ? $rule['destination'] : 'any', 'specific' ); ?>><?php esc_html_e( 'Specific Countries', 'erapex-shipping' ); ?></option>
                                            </select>
                                            <?php if ( ( isset( $rule['destination'] ) ? $rule['destination'] : 'any' ) == 'specific' ) : ?>
                                            <div class="erapex-countries-toggle">
                                                <a href="#" class="erapex-toggle-countries"><?php esc_html_e( 'Select countries', 'erapex-shipping' ); ?></a>
                                            </div>
                                            <div class="erapex-countries-container" style="display: none;">
                                                <select name="erapex_rules[<?php echo esc_attr( $index ); ?>][countries][]" class="erapex-countries-select" multiple="multiple" style="font-size: 13px; min-height: 80px;">
                                                    <?php foreach ( $countries as $code => $name ) : ?>
                                                    <option value="<?php echo esc_attr( $code ); ?>"
                                                        <?php echo ( in_array( $code, isset( $rule['countries'] ) ? $rule['countries'] : array() ) ) ? 'selected' : ''; ?>>
                                                        <?php echo esc_html( $name ); ?>
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="erapex-col-class">
                                            <select name="erapex_rules[<?php echo esc_attr( $index ); ?>][shipping_class]" class="erapex-rule-select erapex-shipping-class-select" style="font-size: 13px;">
                                                <!-- All Shipping Classes -->
                                                <option value="" <?php selected( isset( $rule['shipping_class'] ) ? $rule['shipping_class'] : '', '' ); ?>>
                                                    <?php esc_html_e( 'All Shipping Classes', 'erapex-shipping' ); ?>
                                                </option>

                                                <!-- No Shipping Class -->
                                                <option value="no_class" <?php selected( isset( $rule['shipping_class'] ) ? $rule['shipping_class'] : '', 'no_class' ); ?>>
                                                    <?php esc_html_e( 'No Shipping Class', 'erapex-shipping' ); ?>
                                                </option>
                                                
                                                <?php
                                                // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
                                                // The following outputs contain $selected from selected() function
                                                // which is properly escaped and safe to output.
                                                ?>

                                                <?php
                                                // Generate specific shipping classes
                                                foreach ($shipping_classes as $class) :
                                                    $selected = selected( isset( $rule['shipping_class'] ) ? $rule['shipping_class'] : '', $class->slug, false );
                                                    $option_value = $class->slug;
                                                    $option_text = esc_html( $class->name );
                                                ?>
                                                <option value="<?php echo esc_attr( $option_value ); ?>" <?php echo $selected; ?>>
                                                    <?php echo esc_html( $option_text ); ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td class="erapex-col-weight">
                                            <div class="erapex-range-container">
                                                <div class="erapex-range-field">
                                                    <input type="number"
                                                           name="erapex_rules[<?php echo esc_attr( $index ); ?>][weight_from]"
                                                           class="erapex-rule-input erapex-weight-from"
                                                           value="<?php echo esc_attr( isset( $rule['weight_from'] ) ? $rule['weight_from'] : 0 ); ?>"
                                                           step="0.0001" min="0" placeholder="<?php esc_attr_e( 'From (incl)', 'erapex-shipping' ); ?>"
                                                           title="<?php
                                                                $weight_from_title = esc_attr__( 'Minimum weight (inclusive)', 'erapex-shipping' );
                                                                echo esc_attr( $weight_from_title );
                                                           ?>"
                                                           style="font-size: 13px;">
                                                </div>
                                                <span class="erapex-range-sep"><?php esc_html_e( 'to', 'erapex-shipping' ); ?></span>
                                                <div class="erapex-range-field">
                                                    <input type="number"
                                                           name="erapex_rules[<?php echo esc_attr( $index ); ?>][weight_to]"
                                                           class="erapex-rule-input erapex-weight-to"
                                                           value="<?php echo esc_attr( isset( $rule['weight_to'] ) ? $rule['weight_to'] : '' ); ?>"
                                                           step="0.0001" min="0" placeholder="<?php esc_attr_e( 'To (excl)', 'erapex-shipping' ); ?>"
                                                           title="<?php
                                                                
                                                                $weight_to_title = esc_attr__( 'Maximum weight (exclusive)', 'erapex-shipping' );
                                                                echo esc_attr( $weight_to_title );
                                                           ?>"
                                                           style="font-size: 13px;">
                                                </div>
                                            </div>
                                        </td>
                                        <td class="erapex-col-value">
                                            <div class="erapex-range-container">
                                                <div class="erapex-range-field">
                                                    <input type="number"
                                                           name="erapex_rules[<?php echo esc_attr( $index ); ?>][value_from]"
                                                           class="erapex-rule-input erapex-value-from"
                                                           value="<?php echo esc_attr( isset( $rule['value_from'] ) ? $rule['value_from'] : 0 ); ?>"
                                                           step="0.0001" min="0" placeholder="<?php esc_attr_e( 'From (incl)', 'erapex-shipping' ); ?>"
                                                           title="<?php esc_attr_e( 'Minimum order value (inclusive)', 'erapex-shipping' ); ?>"
                                                           style="font-size: 13px;">
                                                </div>
                                                <span class="erapex-range-sep"><?php esc_html_e( 'to', 'erapex-shipping' ); ?></span>
                                                <div class="erapex-range-field">
                                                    <input type="number"
                                                           name="erapex_rules[<?php echo esc_attr( $index ); ?>][value_to]"
                                                           class="erapex-rule-input erapex-value-to"
                                                           value="<?php echo esc_attr( isset( $rule['value_to'] ) ? $rule['value_to'] : '' ); ?>"
                                                           step="0.0001" min="0" placeholder="<?php esc_attr_e( 'To (excl)', 'erapex-shipping' ); ?>"
                                                           title="<?php esc_attr_e( 'Maximum order value (exclusive)', 'erapex-shipping' ); ?>"
                                                           style="font-size: 13px;">
                                                </div>
                                            </div>
                                        </td>
                                        
                                        <!-- Hook for extensions to add extra cells -->
                                        <?php do_action( 'erapex_shipping_table_extra_cells', $index, $rule ); ?>
                                        
                                        <td class="erapex-col-cost">
                                            <select name="erapex_rules[<?php echo esc_attr( $index ); ?>][cost_type]" class="erapex-rule-select erapex-cost-type" style="font-size: 13px; margin-bottom: 6px;">
                                                <option value="flat" <?php selected( isset( $rule['cost_type'] ) ? $rule['cost_type'] : 'flat', 'flat' ); ?>><?php esc_html_e( 'Flat Rate', 'erapex-shipping' ); ?></option>
                                                <option value="per_weight_unit" <?php selected( isset( $rule['cost_type'] ) ? $rule['cost_type'] : 'flat', 'per_weight_unit' ); ?>>
                                                    <?php
                                                    // translators: %s: Weight unit
                                                    $per_unit_text = sprintf( __( 'Rate Per %s', 'erapex-shipping' ), esc_html( $weight_unit ) );
                                                    echo esc_html( $per_unit_text );
                                                    ?>
                                                </option>
                                                <option value="base_plus_per_weight" <?php selected( isset( $rule['cost_type'] ) ? $rule['cost_type'] : 'flat', 'base_plus_per_weight' ); ?>>
                                                    <?php
                                                    // translators: %s: Weight unit
                                                    $base_plus_text = sprintf( __( 'Base + For First Weight + Additional Per %s', 'erapex-shipping' ), esc_html( $weight_unit ) );
                                                    echo esc_html( $base_plus_text );
                                                    ?>
                                                </option>
                                            </select>
                                            <div class="erapex-cost-container">
                                                <?php if ( ( isset( $rule['cost_type'] ) ? $rule['cost_type'] : 'flat' ) == 'flat' ) : ?>
                                                <div class="erapex-cost-field">
                                                    <input type="number"
                                                           name="erapex_rules[<?php echo esc_attr( $index ); ?>][flat_cost]"
                                                           class="erapex-rule-input erapex-flat-cost"
                                                           value="<?php echo esc_attr( isset( $rule['flat_cost'] ) ? $rule['flat_cost'] : '' ); ?>"
                                                           step="0.0001" min="0" placeholder="0.00"
                                                           title="<?php esc_attr_e( 'Flat shipping cost', 'erapex-shipping' ); ?>"
                                                           style="font-size: 13px;">
                                                </div>
                                                <?php elseif ( ( isset( $rule['cost_type'] ) ? $rule['cost_type'] : 'flat' ) == 'per_weight_unit' ) : ?>
                                                <div class="erapex-cost-field">
                                                    <input type="number"
                                                           name="erapex_rules[<?php echo esc_attr( $index ); ?>][cost_per_weight]"
                                                           class="erapex-rule-input erapex-cost-per-weight"
                                                           value="<?php echo esc_attr( isset( $rule['cost_per_weight'] ) ? $rule['cost_per_weight'] : '' ); ?>"
                                                           step="0.0001" min="0" placeholder="0.00"
                                                           title="<?php
                                                                // translators: %s: Weight unit
                                                                $cost_per_weight_title = sprintf( esc_attr__( 'Cost per %s', 'erapex-shipping' ), esc_attr( $weight_unit ) );
                                                                echo esc_attr( $cost_per_weight_title );
                                                           ?>"
                                                           style="font-size: 13px;">
                                                </div>
                                                <?php else : ?>
                                                    <div class="erapex-cost-field">
                                                        <input type="number"
                                                               name="erapex_rules[<?php echo esc_attr( $index ); ?>][base_cost]"
                                                               class="erapex-rule-input erapex-base-cost"
                                                               value="<?php echo esc_attr( isset( $rule['base_cost'] ) ? $rule['base_cost'] : '' ); ?>"
                                                               step="0.0001" min="0" placeholder="<?php esc_attr_e( 'Base', 'erapex-shipping' ); ?>"
                                                               title="<?php esc_attr_e( 'Base rate for first weight', 'erapex-shipping' ); ?>"
                                                               style="font-size: 13px;">
                                                    </div>
                                                    <div class="erapex-cost-field">
                                                        <input type="number"
                                                               name="erapex_rules[<?php echo esc_attr( $index ); ?>][base_weight_units]"
                                                               class="erapex-rule-input erapex-base-weight-units"
                                                               value="<?php echo esc_attr( isset( $rule['base_weight_units'] ) ? $rule['base_weight_units'] : 0 ); ?>"
                                                               step="0.0001" min="0" placeholder="<?php esc_attr_e( 'For first weight', 'erapex-shipping' ); ?>"
                                                               title="<?php esc_attr_e( 'First weight covered by base cost', 'erapex-shipping' ); ?>"
                                                               style="font-size: 13px;">
                                                    </div>
                                                    <div class="erapex-cost-field">
                                                        <input type="number"
                                                               name="erapex_rules[<?php echo esc_attr( $index ); ?>][additional_per_weight]"
                                                               class="erapex-rule-input erapex-additional-per-weight"
                                                               value="<?php echo esc_attr( isset( $rule['additional_per_weight'] ) ? $rule['additional_per_weight'] : '' ); ?>"
                                                               step="0.0001" min="0" placeholder="<?php
                                                                     $add_per_unit_placeholder = esc_attr__( 'Additional cost per unit', 'erapex-shipping' );
                                                                    echo esc_attr( $add_per_unit_placeholder );
                                                               ?>"
                                                               title="<?php
                                                                    $additional_cost_title = esc_attr__( 'Additional cost per unit beyond first weight', 'erapex-shipping' );
                                                                    echo esc_attr( $additional_cost_title );
                                                               ?>"
                                                               style="font-size: 13px;">
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="erapex-col-actions">
                                            <div class="erapex-actions-container">
                                                <button type="button"
                                                        class="erapex-action-button erapex-rule-status <?php echo esc_attr( $status_class ); ?>"
                                                        title="<?php echo esc_attr( $status_title ); ?>"
                                                        data-enabled="<?php echo $enabled ? '1' : '0'; ?>">
                                                    <span class="dashicons <?php echo esc_attr( $status_icon ); ?>"></span>
                                                </button>
                                                <input type="hidden"
                                                       name="erapex_rules[<?php echo esc_attr( $index ); ?>][enabled]"
                                                       class="erapex-rule-enabled"
                                                       value="<?php echo $enabled ? '1' : '0'; ?>">

                                        <!-- Auto-disabled hidden field -->
                                        <input type="hidden"
                                           class="erapex-rule-auto-disabled"
                                           name="erapex_rules[<?php echo esc_attr( $index ); ?>][_auto_disabled]"
                                           value="<?php echo esc_attr( $auto_disabled ); ?>">

                                                <button type="button"
                                                        class="erapex-action-button erapex-remove-rule"
                                                        title="<?php esc_attr_e( 'Remove', 'erapex-shipping' ); ?>">
                                                    <span class="dashicons dashicons-trash"></span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php foreach ( $shipping_method->rules as $index => $rule ) : 
                                        $rule_id = isset( $rule['_id'] ) ? $rule['_id'] : '';
                                        if ( ! empty( $rule_id ) ) : ?>
                                        <input type="hidden" id="_id_<?php echo esc_attr( $index ); ?>" 
                                               name="erapex_rules[<?php echo esc_attr( $index ); ?>][_id]" 
                                               value="<?php echo esc_attr( $rule_id ); ?>">
                                    <?php endif; endforeach; ?>
                                    
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Action Buttons -->
                        <div class="erapex-rules-actions">
                            <button type="button" id="erapex-add-rule" class="button">
                                <span class="dashicons dashicons-plus"></span> <?php esc_html_e( 'Add Rule', 'erapex-shipping' ); ?>
                            </button>
                            <button type="button" id="erapex-import-rules" class="button erapex-import-rules">
                                <span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Import', 'erapex-shipping' ); ?>
                            </button>
                            <button type="button" id="erapex-export-rules" class="button erapex-export-rules">
                                <span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Export', 'erapex-shipping' ); ?>
                            </button>
                            
                            <!-- Hook for extensions to add extra buttons -->
                            <?php do_action( 'erapex_shipping_after_export_button', $shipping_method ); ?>

                            <!-- Validate & Save Button -->
                            <button type="button"
                                    id="erapex-validate-save"
                                    class="button erapex-validate-save">
                                <span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Check & Save Changes', 'erapex-shipping' ); ?>
                            </button>
                        </div>

                        <!-- Hidden data field -->
                        <input type="hidden"
                               id="shipping_rules_data"
                               name="shipping_rules_data"
                               value="<?php
                               $rules_data = is_object( $shipping_method ) && property_exists( $shipping_method, 'rules' )
                                   ? $shipping_method->rules
                                   : array();

                               echo esc_attr( wp_json_encode( array(
                                   'version' => ERAPEX_SHIPPING_VERSION,
                                   'rules'   => is_array( $rules_data ) ? $rules_data : array(),
                               ) ) );
                               ?>">
                    </div>
                </div>

              </td>
          </tr>
        <?php
        return ob_get_clean();
    }

    /**
     * Add marketing module to rules page for Free version
     *
     * @param ERAPEX_Shipping_Method $shipping_method Shipping method instance.
     * @return string HTML marketing content
     */
    private function maybe_add_rules_page_marketing( $shipping_method ) {
        // Allow add-ons to disable marketing notices
        if ( apply_filters( 'erapex_shipping_show_marketing', true ) === false ) {
             return '';
        }
        
        // Check if user has dismissed this notice
        $user_id = get_current_user_id();
        $dismissed_notices = get_user_meta( $user_id, 'erapex_shipping_dismissed_notices', true );
        if ( ! is_array( $dismissed_notices ) ) {
            $dismissed_notices = array();
        }

        if ( in_array( 'rules_page_marketing', $dismissed_notices, true ) ) {
            return '';
        }

        ob_start();
        ?>
        <div class="erapex-pro-marketing notice is-dismissible" data-notice="rules_page_marketing">
            <div class="marketing-container">
                
                <!-- Main content - responsive grid -->
                <div class="marketing-grid">
                    
                    <!-- Left column: Feature preview -->
                    <div class="feature-preview">
                        <h3 class="feature-title">
                            <span class="dashicons dashicons-star-filled"></span>
                            <?php esc_html_e( 'Pro Features You\'re Missing', 'erapex-shipping' ); ?>
                        </h3>
                        
                        <!-- Pain/Fix pairs -->
                        <div class="pain-fix-grid">
                            <div class="pain-fix-row">
                                <div class="pain-card">
                                    <div class="pain-title">😫 <?php esc_html_e( 'The Pain', 'erapex-shipping' ); ?></div>
                                    <div class="pain-text"><?php esc_html_e( 'Manually editing 50+ shipping rules takes 4 hours', 'erapex-shipping' ); ?></div>
                                </div>
                                <div class="fix-card">
                                    <div class="fix-title">✨ <?php esc_html_e( 'The Fix', 'erapex-shipping' ); ?></div>
                                    <div class="fix-text"><?php esc_html_e( 'Bulk edit all rules in 2 minutes', 'erapex-shipping' ); ?></div>
                                </div>
                            </div>
                            
                            <div class="pain-fix-row">
                                <div class="pain-card">
                                    <div class="pain-title">😫 <?php esc_html_e( 'The Pain', 'erapex-shipping' ); ?></div>
                                    <div class="pain-text"><?php esc_html_e( 'Wrong shipping charges = lost customers', 'erapex-shipping' ); ?></div>
                                </div>
                                <div class="fix-card">
                                    <div class="fix-title">✨ <?php esc_html_e( 'The Fix', 'erapex-shipping' ); ?></div>
                                    <div class="fix-text"><?php esc_html_e( 'Auto-detect all conflicts & simulartor test first', 'erapex-shipping' ); ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Live demo preview -->
                        <div class="demo-preview">
                            <div class="demo-header">
                                <span class="dashicons dashicons-controls-play"></span>
                                <span><?php esc_html_e( 'See it in action:', 'erapex-shipping' ); ?></span>
                            </div>
                            <div class="demo-list">
                                <span>🔹 <?php esc_html_e( 'Bulk edit: 4 hours → 2 minutes', 'erapex-shipping' ); ?></span>
                                <span>🔹 <?php esc_html_e( 'Test before launch → Zero risk', 'erapex-shipping' ); ?></span>
                                <span>🔹 <?php esc_html_e( 'Detect all rule conflicts', 'erapex-shipping' ); ?></span>
                                <span>🔹 <?php esc_html_e( 'Bulk copy rules in one click', 'erapex-shipping' ); ?></span>
                                <span>🔹 <?php esc_html_e( 'CSV import/export (Excel ready)', 'erapex-shipping' ); ?></span>
                                <span>🔹 <?php esc_html_e( 'Volumetric weight & extended conditions', 'erapex-shipping' ); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Right column: Offer + CTA -->
                    <div class="offer-section">
                        <div class="price">
                            ⭐ <?php esc_html_e( 'Save 10+ Hours', 'erapex-shipping' ); ?> 
                            <span class="price-period">/ <?php esc_html_e( 'month', 'erapex-shipping' ); ?></span>
                        </div>
                        <div class="guarantee-badge">
                            <?php esc_html_e( "What's your time worth?", 'erapex-shipping' ); ?>
                        </div>
                        
                        <!-- ROI Calculator -->
                        <div class="roi-calculator">
                            <div class="roi-row">
                                <span><?php esc_html_e( 'Time saved/month:', 'erapex-shipping' ); ?></span>
                                <strong>10+ <?php esc_html_e( 'hours', 'erapex-shipping' ); ?></strong>
                            </div>
                            <div class="roi-row">
                                <span><?php esc_html_e( 'Your hourly rate:', 'erapex-shipping' ); ?></span>
                                <strong>$30</strong>
                            </div>
                            <div class="roi-row roi-highlight-row">
                                <span><?php esc_html_e( 'Monthly value:', 'erapex-shipping' ); ?></span>
                                <strong class="roi-highlight">$300+</strong>
                            </div>
                        </div>
    
                        <!-- CTA Buttons -->
                        <a href="https://erapex.com/pricing/" target="_blank" rel="noopener noreferrer" class="button button-primary upgrade-btn">
                            🚀 <?php esc_html_e( 'Upgrade to Pro', 'erapex-shipping' ); ?> →
                        </a>
                        <p class="guarantee-text">
                            ⚡ <?php esc_html_e( 'No risk. 14-day money-back. Cancel anytime.', 'erapex-shipping' ); ?>
                        </p>
                    </div>
                    
                </div>
                
                <!-- Footer: Trust badges -->
                <div class="footer-badges">
                    <span class="footer-badge"><span class="dashicons dashicons-lock"></span> <?php esc_html_e( 'Secure payment', 'erapex-shipping' ); ?></span>
                    <span class="footer-badge"><span class="dashicons dashicons-update"></span> <?php esc_html_e( 'Auto-updates', 'erapex-shipping' ); ?></span>
                    <span class="footer-badge"><span class="dashicons dashicons-email"></span> <?php esc_html_e( 'Priority support', 'erapex-shipping' ); ?></span>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=shipping&section=erapex_shipping_settings' ) ); ?>" class="erapex-settings-link">
                        <?php esc_html_e( 'Compare Free vs Pro', 'erapex-shipping' ); ?> →
                    </a>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}