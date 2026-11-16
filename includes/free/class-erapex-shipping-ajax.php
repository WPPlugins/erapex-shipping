<?php
/**
 * Erapex Shipping AJAX Handler - Free VERSION
 *
 * Handles all AJAX requests for the plugin including:
 * - Import/Export operations
 * - Bulk actions
 * - Save-time conflict detection
 *
 * @package Erapex_Shipping
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Erapex_Shipping_Ajax - Free VERSION
 */
class Erapex_Shipping_Ajax {
    
    /**
     * Validated request data
     *
     * @var array
     */
    private $validated_request_data = array();

    /**
     * Maximum import file size (2MB)
     */
    const MAX_FILE_SIZE = 2097152;

    /**
     * Maximum rules per import
     */
    const MAX_IMPORT_RULES = 100;

    /**
     * Constructor
     */
    public function __construct() {
        $this->init_hooks();
    }

    /**
     * Initialize AJAX hooks
     */
    private function init_hooks() {
        $ajax_actions = array(
            'erapex_shipping_import_rules',
            'erapex_shipping_export_rules',
            'erapex_shipping_bulk_actions',
            'erapex_shipping_ajax_save_rules',
            'erapex_save_usage',
            'erapex_shipping_load_rules_page',
        );

        foreach ($ajax_actions as $action) {
            add_action('wp_ajax_' . $action, array($this, 'ajax_handler'));
        }
    }

    /**
     * Verify AJAX request and get validated data
     *
     * This method handles both nonce verification and data retrieval
     * in one security pass to satisfy static analysis tools.
     *
     * @since 2.0.0
     * @return array|false Array with validated data, or false on failure.
     */
    private function verify_request_and_get_data() {
        // ================================================================
        // Security: Verify nonce
        // ================================================================
        $nonce = '';
        if ( isset( $_POST['nonce'] ) ) {
            $nonce = sanitize_text_field( wp_unslash( $_POST['nonce'] ) );
        } elseif ( isset( $_GET['nonce'] ) ) {
            $nonce = sanitize_text_field( wp_unslash( $_GET['nonce'] ) );
        }
    
        if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'erapex_shipping_admin_nonce' ) ) {
            return false;
        }
    
        // ================================================================
        // Now it's safe to process request data
        // ================================================================
        $data = array();
    
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( isset( $_REQUEST['action'] ) ) {
            $data['action'] = sanitize_text_field( wp_unslash( $_REQUEST['action'] ) );
        }
    
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( isset( $_REQUEST['instance_id'] ) ) {
            $data['instance_id'] = intval( $_REQUEST['instance_id'] );
        }
    
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( isset( $_REQUEST['rules_data'] ) ) {
            $data['rules_data'] = sanitize_text_field( wp_unslash( $_REQUEST['rules_data'] ) );
        }
    
        return $data;
    }

    /**
     * Main AJAX handler - routes to appropriate method
     */
    public function ajax_handler() {
        // Clean all output buffers to prevent header issues
        while ( ob_get_level() > 0 ) {
            ob_end_clean();
        }

        // Set JSON header
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'X-Content-Type-Options: nosniff' );

        try {
            // ================================================================
            // Security: Verify nonce and get all request data in one pass
            // ================================================================
            $request_data = $this->verify_request_and_get_data();
            if ( ! $request_data || empty( $request_data['action'] ) ) {
                $this->send_error( 'Security check failed', 'invalid_nonce' );
                return;
            }

            if ( ! $this->check_permissions() ) {
                $this->send_error( 'Permission denied', 'insufficient_permissions' );
                return;
            }

            // Store validated data for use in methods
            $this->validated_request_data = $request_data;
        
            $action = $request_data['action'];

            // Map actions to methods
            $method_map = array(
                'erapex_shipping_import_rules'      => 'import_rules',
                'erapex_shipping_export_rules'      => 'export_rules',
                'erapex_shipping_bulk_actions'      => 'bulk_actions',
                'erapex_shipping_ajax_save_rules'   => 'ajax_save_rules',
                'erapex_save_usage'                 => 'save_usage', 
                'erapex_shipping_load_rules_page'   => 'ajax_load_rules_page',
            );

            if ( ! isset( $method_map[ $action ] ) ) {
                $this->send_error( 'Invalid action', 'invalid_action' );
                return;
            }

            $method = $method_map[ $action ];

            if ( method_exists( $this, $method ) ) {
                call_user_func( array( $this, $method ) );
            } else {
                $this->send_error( 'Method not found', 'method_not_found' );
            }

        } catch ( Exception $e ) {
            $this->send_error( 'Exception: ' . $e->getMessage(), 'server_error' );
        }
    }
    
    /**
     * AJAX handler for loading a page of rules.
     *
     * Returns HTML for the requested page. Does NOT modify any data.
     *
     * @since 2.1.1
     * @return void
     */
    public function ajax_load_rules_page() {
        // Verify nonce
        $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'erapex_shipping_admin_nonce' ) ) {
            wp_send_json_error( array( 'message' => 'Security check failed' ) );
            return;
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => 'Permission denied' ) );
            return;
        }

        $instance_id = isset( $_POST['instance_id'] ) ? absint( $_POST['instance_id'] ) : 0;
        $page        = isset( $_POST['page'] ) ? max( 1, absint( $_POST['page'] ) ) : 1;
        $per_page    = isset( $_POST['per_page'] ) ? min( 100, max( 1, absint( $_POST['per_page'] ) ) ) : 10;

        if ( ! $instance_id ) {
            wp_send_json_error( array( 'message' => 'Invalid instance ID' ) );
            return;
        }

        if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
            wp_send_json_error( array( 'message' => 'WooCommerce not available' ) );
            return;
        }

        $shipping_method = WC_Shipping_Zones::get_shipping_method( $instance_id );
        if ( ! $shipping_method || $shipping_method->id !== 'erapex_shipping' ) {
            wp_send_json_error( array( 'message' => 'Invalid shipping method' ) );
            return;
        }

        $shipping_method->load_rules();
        $all_rules   = $shipping_method->rules;
        $total_rules = count( $all_rules );
        $total_pages = max( 1, ceil( $total_rules / $per_page ) );

        if ( $page > $total_pages ) {
            $page = $total_pages;
        }

        $offset     = ( $page - 1 ) * $per_page;
        $page_rules = array_slice( $all_rules, $offset, $per_page );

        $weight_unit     = get_option( 'woocommerce_weight_unit', 'kg' );
        $currency_symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$';

        $countries = array();
        if ( WC()->countries ) {
            $countries = WC()->countries->get_countries();
        }

        $shipping_classes = get_terms( array(
            'taxonomy'   => 'product_shipping_class',
            'hide_empty' => false,
            'orderby'    => 'name',
        ) );

        ob_start();
        if ( empty( $page_rules ) ) {
            Erapex_Shipping_Admin::render_empty_state();
        } else {
            foreach ( $page_rules as $index => $rule ) {
                Erapex_Shipping_Admin::render_rule_row( $offset + $index, $rule, $weight_unit, $currency_symbol, $countries, $shipping_classes );
            }
        }
        $html = ob_get_clean();

        wp_send_json_success( array(
            'html'         => $html,
            'total_rules'  => $total_rules,
            'total_pages'  => $total_pages,
            'current_page' => $page,
            'per_page'     => $per_page,
            'offset'       => $offset,
            // Return full rules so the client can reset its hidden field
            'full_rules_data' => wp_json_encode( array(
                'version' => ERAPEX_SHIPPING_VERSION,
                'rules'   => $all_rules,
            ) ),
        ) );
    }
    
    /**
     * Save data consent preference
     *
     * @since 2.0.0
     * @return void
     */
    private function save_usage() {
        // Verify nonce
        $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
        if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'erapex_shipping_admin_nonce' ) ) {
            $this->send_error(
                __( 'Security check failed.', 'erapex-shipping' ),
                'invalid_nonce'
            );
            return;
        }

        // Check user permissions
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            $this->send_error(
                __( 'Permission denied.', 'erapex-shipping' ),
                'insufficient_permissions'
            );
            return;
        }
    
        // Sanitize and save
        $enabled = isset( $_POST['enabled'] ) ? intval( $_POST['enabled'] ) : 0;

        update_option( 'erapex_shipping_usage_enabled', $enabled );

        if ( $enabled && function_exists( 'erapex_shipping_send_usage_data' ) ) {
            erapex_shipping_send_usage_data( 'opt_in' );
        }

        $this->send_success(
            array(
                'enabled' => $enabled,
            ),
            __( 'Saved.', 'erapex-shipping' )
        );
    }

    /**
     * Verify AJAX request nonce
     *
     * @return bool
     */
    private function verify_request() {
        // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended
        // phpcs:disable WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $nonce = '';
        if (isset($_POST['nonce'])) {
            $nonce = sanitize_text_field(wp_unslash($_POST['nonce']));
        } elseif (isset($_GET['nonce'])) {
            $nonce = sanitize_text_field(wp_unslash($_GET['nonce']));
        }
        // phpcs:enable
        return !empty($nonce) && wp_verify_nonce($nonce, 'erapex_shipping_admin_nonce');
    }

    /**
     * Check user permissions
     *
     * @return bool
     */
    private function check_permissions() {
        return current_user_can('manage_woocommerce');
    }

    /**
     * Send JSON success response
     *
     * @param array  $data    Response data
     * @param string $message Optional success message
     */
    private function send_success($data = array(), $message = '') {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        echo wp_json_encode(array(
            'success' => true,
            'data'    => array_merge(
                array(
                    'message'   => $message,
                    'timestamp' => time(),
                ),
                $data
            ),
        ));
        exit;
    }

    /**
     * Send JSON error response with enhanced information
     *
     * @param string $message    Error message
     * @param string $error_code Error code for client handling
     * @param array  $data       Additional data
     */
    private function send_error($message, $error_code = 'general_error', $data = array()) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        $response = array(
            'success' => false,
            'data'    => array_merge(
                array(
                    'message'    => $message,
                    'error_code' => $error_code,
                    'timestamp'  => time(),
                    'request_id' => wp_generate_uuid4()
                ),
                $data
            ),
        );

        $this->log_error(sprintf(
            'AJAX Error [%s]: %s',
            $error_code,
            $message
        ));

        echo wp_json_encode($response);
        exit;
    }

    /**
     * Get sanitized POST/GET value
     *
     * This is an internal helper method. Nonce verification is handled by the calling method.
     *
     * @param string $key     Value key
     * @param mixed  $default Default value
     * @param string $type    Sanitization type
     * @return mixed
     */
    private function get_sanitized_post($key, $default = '', $type = 'text') {
        // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended
        // phpcs:disable WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $value = $default;
        if (isset($_POST[$key])) {
            $value = $_POST[$key];
        } elseif (isset($_GET[$key])) {
            $value = $_GET[$key];
        }
        // phpcs:enable

        switch ($type) {
            case 'int':
                return absint($value);
            case 'float':
                return floatval($value);
            case 'array':
                return is_array($value) ? array_map('sanitize_text_field', $value) : array();
            case 'array_int':
                return is_array($value) ? array_map('absint', $value) : array();
            case 'json':
                if (is_string($value)) {
                    $decoded = json_decode(wp_unslash($value), true);
                    return is_array($decoded) ? $decoded : $default;
                }
                return $default;
            default:
                return sanitize_text_field(wp_unslash($value));
        }
    }

    /**
     * Save rules via AJAX with full validation and conflict detection
     *
     * @since 1.0.0
     * @return void
     */
    private function ajax_save_rules() {
        if ( ! class_exists( 'Erapex_Rule_Validator' ) ) {
            require_once ERAPEX_SHIPPING_PLUGIN_DIR . 'includes/class-erapex-rule-validator.php';
        }

        if ( ! class_exists( 'Erapex_Shipping_Conflict' ) ) {
            require_once ERAPEX_SHIPPING_PLUGIN_DIR . 'includes/class-erapex-shipping-conflict.php';
        }

        // Nonce verification
        $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
        if ( ! $nonce || ! wp_verify_nonce( $nonce, 'erapex_shipping_admin_nonce' ) ) {
            $this->send_error( 'Security check failed', 'invalid_nonce' );
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            $this->send_error( 'Permission denied', 'insufficient_permissions' );
        }

        // ================================================================
        // Get instance ID
        // ================================================================
        $instance_id = isset( $_POST['instance_id'] ) ? intval( $_POST['instance_id'] ) : 0;
        if ( ! $instance_id ) {
            $this->send_error( 'Invalid instance ID', 'missing_parameters' );
        }

        // ================================================================
        // Get JSON data - use wp_unslash() to remove slashes added by WordPress
        // Security: Validate via json_decode() and schema validation below
        // ================================================================
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $rules_json = isset( $_POST['rules_data'] ) ? wp_unslash( $_POST['rules_data'] ) : '';

        if ( empty( $rules_json ) ) {
            $this->send_error( 'Missing rules data', 'missing_parameters' );
        }

        // ================================================================
        // Validate JSON structure
        // ================================================================
        $data = json_decode( $rules_json, true );
        if ( json_last_error() !== JSON_ERROR_NONE ) {
            $this->send_error( 'Invalid JSON format: ' . json_last_error_msg(), 'invalid_json' );
        }

        if ( ! is_array( $data ) || ! isset( $data['rules'] ) ) {
            $this->send_error( 'Invalid data structure', 'invalid_structure' );
        }

        if ( ! is_array( $data['rules'] ) ) {
            $this->send_error( 'Rules must be an array', 'invalid_structure' );
        }

        // ================================================================
        // Validate each rule's structure
        // ================================================================
        foreach ( $data['rules'] as $index => $rule ) {
            if ( ! is_array( $rule ) ) {
                $this->send_error(
                    // translators: %d: Rule number
                    sprintf( __( 'Rule #%d is not a valid array.', 'erapex-shipping' ), $index + 1 ),
                    'invalid_rule_structure'
                );
            }
        }

        $frontend_rules = $data['rules'];

        // Sanitize scalar values
        $title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
        $tax_status = isset( $_POST['tax_status'] ) ? sanitize_text_field( wp_unslash( $_POST['tax_status'] ) ) : 'taxable';

        // ================================================================
        // Load existing rules from database
        // ================================================================
        $option_key = 'woocommerce_erapex_shipping_' . $instance_id . '_settings';
        $settings = get_option( $option_key, array() );
        $existing_rules_json = isset( $settings['shipping_rules'] ) ? $settings['shipping_rules'] : '';
        $existing_rules = array();
        if ( ! empty( $existing_rules_json ) ) {
            $existing_data = json_decode( $existing_rules_json, true );
            if ( is_array( $existing_data ) && isset( $existing_data['rules'] ) ) {
                $existing_rules = $existing_data['rules'];
            }
        }

        // ================================================================
        // Build _id index for existing rules
        // ================================================================
        $existing_by_id = array();
        foreach ( $existing_rules as $rule ) {
            if ( isset( $rule['_id'] ) && ! empty( $rule['_id'] ) ) {
                $existing_by_id[ $rule['_id'] ] = $rule;
            }
        }

        // ================================================================
        // MERGE: _id-based matching with "unmatched = deleted" logic
        // ================================================================
        $merged_rules = array();
        $matched_ids = array();

        foreach ( $frontend_rules as $frontend_rule ) {
            $id = isset( $frontend_rule['_id'] ) ? $frontend_rule['_id'] : '';
            $existing_rule = null;

            // Match by _id if present
            if ( ! empty( $id ) && isset( $existing_by_id[ $id ] ) ) {
                $existing_rule = $existing_by_id[ $id ];
            }
    
            if ( $existing_rule ) {
                // Update existing rule: only overwrite fields sent from frontend
                foreach ( $frontend_rule as $field => $value ) {
                    $existing_rule[ $field ] = $value;
                }

                // Handle _auto_disabled
                if ( isset( $frontend_rule['_auto_disabled'] ) ) {
                    $existing_rule['_auto_disabled'] = $frontend_rule['_auto_disabled'];
                } else {
                    if ( isset( $frontend_rule['enabled'] ) && $frontend_rule['enabled'] === '0' ) {
                        unset( $existing_rule['_auto_disabled'] );
                    } else {
                        if ( isset( $existing_rule['_auto_disabled'] ) ) {
                            $existing_rule['_auto_disabled'] = $existing_rule['_auto_disabled'];
                        }
                    }
                }

                if ( empty( $existing_rule['_id'] ) && ! empty( $id ) ) {
                    $existing_rule['_id'] = $id;
                }

                $merged_rules[] = $existing_rule;
                $matched_ids[] = $id;
            } else {
                // New rule: generate _id if missing
                if ( empty( $frontend_rule['_id'] ) ) {
                    $frontend_rule['_id'] = uniqid( 'erapex_', true );
                }
                $merged_rules[] = $frontend_rule;
                }
        }

        // ================================================================
        // Delete unmatched existing rules (user deleted them)
        // ================================================================
        // No action needed - they are simply not added to merged_rules

        // Re-index
        $merged_rules = array_values( $merged_rules );

        // ================================================================
        // Normalize enabled field
        // ================================================================
        foreach ( $merged_rules as &$rule ) {
            if ( isset( $rule['enabled'] ) ) {
                if ( $rule['enabled'] === true || $rule['enabled'] === 1 || $rule['enabled'] === '1' ) {
                    $rule['enabled'] = '1';
                } else {
                    $rule['enabled'] = '0';
                }
            } else {
                $rule['enabled'] = '1';
            }
        }
        unset( $rule );

        // ================================================================
        // Validate and sanitize each rule
        // ================================================================
        $clean_rules = array();
        $validation_errors = array();

        foreach ( $merged_rules as $index => $rule ) {
            $result = Erapex_Rule_Validator::validate_rule( $rule );
            if ( $result['valid'] ) {
                $clean_rules[] = $result['sanitized'];
            } else {
                
                $validation_errors[] = sprintf(
                    // translators: 1: Rule number, 2: Error message
                    __( 'Rule %1$d: %2$s', 'erapex-shipping' ),
                    $index + 1,
                    implode( ', ', $result['errors'] )
                );
            }
        }

        if ( ! empty( $validation_errors ) ) {
            $this->send_error(
                'Validation errors',
                'validation_failed',
                array( 'errors' => $validation_errors, 'conflicts' => array() )
            );
        }

        // ================================================================
        // Conflict detection
        // ================================================================
        $conflicts = array();
        $conflict_summary = array();
        $detailed_conflicts = array();

        if ( class_exists( 'Erapex_Shipping_Conflict' ) ) {
            $conflicts = Erapex_Shipping_Conflict::find_all_conflicts( $clean_rules );

            if ( ! empty( $conflicts ) ) {
                $conflict_summary = Erapex_Shipping_Conflict::get_conflict_summary( $conflicts );

                foreach ( $conflicts as $rule_index => $rule_conflicts ) {
                    foreach ( $rule_conflicts as $conflict ) {
                        $detailed_conflicts[] = array(
                            'rule_index'       => $rule_index,
                            'conflicting_with' => $conflict['index'],
                            'description'      => $conflict['description'],
                        );
                    }
                }
            }
        }

        if ( ! empty( $conflict_summary ) ) {
        
            $this->send_error(
                // translators: %d: Number of conflicts
                sprintf( __( '%d conflict(s) detected', 'erapex-shipping' ), count( $conflict_summary ) ),
                'conflicts_detected',
                array(
                    'errors'             => array(),
                    'conflicts'          => $conflict_summary,
                    'detailed_conflicts' => $detailed_conflicts,
                    'conflict_count'     => count( $conflict_summary ),
                )
            );
        }

        // ================================================================
        // Normalize enabled to string format before saving
        // ================================================================
        foreach ( $clean_rules as &$rule ) {
            if ( isset( $rule['enabled'] ) ) {
                if ( $rule['enabled'] === true || $rule['enabled'] === 1 || $rule['enabled'] === '1' ) {
                    $rule['enabled'] = '1';
                    unset( $rule['_auto_disabled'] );
                } else {
                    $rule['enabled'] = '0';
                }
            } else {
                $rule['enabled'] = '1';
            }
        }
        unset( $rule );

        // ================================================================
        // Save to database
        // ================================================================
        $data_to_save = array(
            'version' => ERAPEX_SHIPPING_VERSION,
            'rules'   => $clean_rules,
            'updated' => current_time( 'mysql' ),
        );

        $settings = array(
            'title'          => $title,
            'tax_status'     => $tax_status,
            'shipping_rules' => wp_json_encode( $data_to_save ),
        );

        update_option( $option_key, $settings );

        $this->send_success(
            array(
                'redirect' => admin_url(
                    'admin.php?page=wc-settings&tab=shipping&instance_id=' . $instance_id . '&saved=1'
                ),
            ),
            __( 'Shipping rules saved successfully.', 'erapex-shipping' )
        );
    }

    /* ------------------------------------------------------------------------
     * Import / Export
     * ------------------------------------------------------------------------ */

    /**
     * Import rules from uploaded file with enhanced security validation
     *
     * @since 1.0.0
     */
    private function import_rules() {
        if (!class_exists('Erapex_Rule_Validator')) {
            require_once ERAPEX_SHIPPING_PLUGIN_DIR . 'includes/class-erapex-rule-validator.php';
        }

        if (!class_exists('Erapex_Shipping_Conflict')) {
            require_once ERAPEX_SHIPPING_PLUGIN_DIR . 'includes/class-erapex-shipping-conflict.php';
        }

        $instance_id = $this->get_sanitized_post('instance_id', 0, 'int');

        // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $import_data = '';
        if (isset($_POST['import_data'])) {
            $import_data = wp_unslash($_POST['import_data']);
        }
        // phpcs:enable

        $file_type   = $this->get_sanitized_post('file_type', 'json');
        $import_mode = $this->get_sanitized_post('import_mode', 'append');
        
        // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
        $filename = '';
        if (isset($_POST['filename'])) {
            $filename = sanitize_file_name(wp_unslash($_POST['filename']));
        }
        // phpcs:enable
        
        $allowed_formats = array('json');
        if (!in_array($file_type, $allowed_formats)) {
            $this->send_error(
                __('Unsupported file format. Please use JSON.', 'erapex-shipping'),
                'unsupported_format'
            );
            return;
        }

        try {
            if ($this->is_binary_content($import_data)) {
                // translators: %s: File type (e.g., JSON)
                $error_template = __('File contains binary data. Please upload a valid %s file.', 'erapex-shipping');
                $error_message = sprintf($error_template, strtoupper($file_type));
                throw new Exception($error_message);
            }

            $data_size = strlen($import_data);
            if ($data_size === 0) {
                throw new Exception(__('Import file is empty.', 'erapex-shipping'));
            }

            if ($data_size > self::MAX_FILE_SIZE) {
                // translators: %d: Maximum file size in MB
                $error_template = __('File size exceeds maximum limit of %d MB.', 'erapex-shipping');
                $error_message = sprintf($error_template, self::MAX_FILE_SIZE / (1024 * 1024));
                throw new Exception($error_message);
            }

            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $dangerous_extensions = array('php', 'php5', 'phtml', 'exe', 'sh', 'js', 'html', 'htm', 'asp', 'aspx', 'cgi');
            if (in_array($extension, $dangerous_extensions, true)) {
                // translators: %s: File extension
                $error_template = __('File with .%s extension is not allowed.', 'erapex-shipping');
                $error_message = sprintf($error_template, $extension);
                throw new Exception($error_message);
            }

            if (!empty($filename) && !$this->validate_file_extension($filename, $file_type)) {
                $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                // translators: 1: Expected file type, 2: Actual file extension
                $error_template = __('File format mismatch. Expected %1$s file but received .%2$s file.', 'erapex-shipping');
                $error_message = sprintf($error_template, strtoupper($file_type), $extension);
                throw new Exception($error_message);
            }

            $suspicious_strings = array(
                '<?php',
                '<?=',
                '<?',
                '<%',
                'eval(',
                'base64_decode(',
                'system(',
                'exec(',
                'passthru(',
                'shell_exec(',
                '`',
            );

            foreach ($suspicious_strings as $str) {
                if (strpos($import_data, $str) !== false) {
                    $this->log_error('Potential code injection detected in import file');
                    throw new Exception(__('Invalid file content detected - contains executable code.', 'erapex-shipping'));
                }
            }

            $imported_rules = array();
            $data = json_decode($import_data, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $json_error = json_last_error_msg();
                $this->log_error("JSON decode error: {$json_error}");

                if ($this->looks_like_csv($import_data)) {
                    throw new Exception(
                        __('File format mismatch. Expected JSON file but received CSV file.', 'erapex-shipping')
                    );
                }

                // translators: %s: JSON error message
                $error_template = __('Invalid JSON format: %s. Please check your file structure.', 'erapex-shipping');
                $error_message = sprintf($error_template, $json_error);
                throw new Exception($error_message);
            }

            if (isset($data['rules']) && is_array($data['rules'])) {
                $imported_rules = $data['rules'];
            } elseif (is_array($data) && !isset($data['rules'])) {
                $is_valid_rules_array = true;
                foreach ($data as $item) {
                    if (!is_array($item) || !isset($item['title'])) {
                        $is_valid_rules_array = false;
                        break;
                    }
                }

                if ($is_valid_rules_array) {
                    $imported_rules = $data;
                } else {
                    throw new Exception(
                        __('Invalid JSON structure. File must contain a "rules" array or an array of rule objects with "title" field.', 'erapex-shipping')
                    );
                }
            } else {
                throw new Exception(
                    __('Invalid JSON structure. File must contain a "rules" array.', 'erapex-shipping')
                );
            }

            if ($this->contains_suspicious_json_patterns($import_data)) {
                $this->log_error('Suspicious JSON patterns detected');
                throw new Exception(__('Invalid JSON content detected - file may contain malicious code.', 'erapex-shipping'));
            }

            if (count($imported_rules) > self::MAX_IMPORT_RULES) {
                // translators: %d: Maximum number of rules allowed for import
                $error_template = __('Too many rules to import (max %d).', 'erapex-shipping');
                $error_message = sprintf($error_template, self::MAX_IMPORT_RULES);
                throw new Exception($error_message);
            }

            // no rule limit restrictions
            $valid_rules = array();
            $invalid_rules = array();

            foreach ($imported_rules as $index => $rule) {
                $normalized_rule = $this->normalize_imported_rule($rule);
                $result = Erapex_Rule_Validator::validate_rule($normalized_rule);
                if ($result['valid']) {
                    $valid_rules[] = $result['sanitized'];
                } else {
                    $invalid_rules[] = array(
                        'index' => $index,
                        'errors' => $result['errors'],
                    );
                }
            }

            $this->log_error("Validation complete - Valid: " . count($valid_rules) . ", Invalid: " . count($invalid_rules));
            
            // Deduplicate _id in imported rules
            $seen_ids = array();
            foreach ( $valid_rules as &$rule ) {
                if ( ! empty( $rule['_id'] ) ) {
                    if ( isset( $seen_ids[ $rule['_id'] ] ) ) {
                        // Duplicate _id in import file — regenerate
                        $rule['_id'] = uniqid( 'erapex_', true );
                    }
                    $seen_ids[ $rule['_id'] ] = true;
                } else {
                    $rule['_id'] = uniqid( 'erapex_', true );
                    $seen_ids[ $rule['_id'] ] = true;
                }
            }
            unset( $rule );

            $existing_rules = $this->get_rules_from_instance($instance_id);

            if ($import_mode === 'replace') {
                $final_rules = $valid_rules;
            } else {
                $final_rules = array_merge($existing_rules, $valid_rules);
            }

            if (class_exists('Erapex_Shipping_Conflict')) {
                $conflicts = Erapex_Shipping_Conflict::find_all_conflicts($final_rules);

                if (!empty($conflicts)) {
                    $summary = Erapex_Shipping_Conflict::get_conflict_summary($conflicts);
                    $this->send_error(
                        __('Import would create rule conflicts.', 'erapex-shipping'),
                        'conflicts_detected',
                        array('conflicts' => $summary)
                    );
                }
            }

            // translators: 1: Number of valid rules, 2: Number of invalid rules
            $message_template = __('Ready to import %1$d rules. %2$d rules are invalid.', 'erapex-shipping');
            $message = sprintf($message_template, count($valid_rules), count($invalid_rules));

            $this->send_success(array(
                'valid_count' => count($valid_rules),
                'invalid_count' => count($invalid_rules),
                'valid_rules' => $valid_rules,
                'invalid_rules' => $invalid_rules,
                'final_count' => count($final_rules),
                'message' => $message,
            ));

        } catch (Exception $e) {
            $this->log_error('Import failed: ' . $e->getMessage());
            $this->send_error($e->getMessage(), 'import_failed');
        }
    }

    /**
     * Detect if content is binary
     *
     * @param string $content     File content
     * @param int    $sample_size Sample size in bytes
     * @return bool True if binary content detected
     */
    private function is_binary_content($content, $sample_size = 1024) {
        $sample = substr($content, 0, $sample_size);
        $length = strlen($sample);

        if ($length === 0) {
            return false;
        }

        if (strpos($sample, "\0") !== false) {
            return true;
        }

        $control_chars = 0;
        for ($i = 0; $i < $length; $i++) {
            $ord = ord($sample[$i]);
            if ($ord < 32 && !in_array($ord, array(9, 10, 13))) {
                $control_chars++;
            }
            if ($ord === 127) {
                $control_chars++;
            }
        }

        return ($control_chars / $length) > 0.05;
    }

    /**
     * Export rules to file
     */
    private function export_rules() {
        $instance_id    = $this->get_sanitized_post('instance_id', 0, 'int');
        $export_type    = $this->get_sanitized_post('export_type', 'json');
        $rules_data     = $this->get_sanitized_post('rules_data', '', 'raw');
    
        $allowed_export = array('json');
        if (!in_array($export_type, $allowed_export)) {
            $this->send_error(
                __('Unsupported export format. Please use JSON.', 'erapex-shipping'),
                'unsupported_format'
            );
            return;
        }

        try {
            $rules_to_export = array();

            if (!empty($rules_data)) {
                $decoded_data = json_decode(wp_unslash($rules_data), true);
                if (is_array($decoded_data)) {
                    $rules_to_export = $decoded_data;
                }
            } else {
                $selected_rules = $this->get_sanitized_post('selected_rules', array(), 'array_int');

                $option_key = 'woocommerce_erapex_shipping_' . $instance_id . '_settings';
                $settings   = get_option($option_key, array());
                $default_rules = wp_json_encode( array( 
                    'version' => ERAPEX_SHIPPING_VERSION, 
                    'rules'   => array() 
                ) );
                $rules_json = isset($settings['shipping_rules']) ? $settings['shipping_rules'] : $default_rules;
                $data       = json_decode(wp_unslash($rules_json), true);

                if (!is_array($data) || !isset($data['rules'])) {
                    throw new Exception(__('Invalid rules data', 'erapex-shipping'));
                }

                if (!empty($selected_rules)) {
                    foreach ($selected_rules as $index) {
                        if (isset($data['rules'][$index])) {
                            $rules_to_export[] = $data['rules'][$index];
                        }
                    }
                } else {
                    $rules_to_export = isset($data['rules']) ? $data['rules'] : array();
                }
            }

            // ================================================================
            // Filter: Only export free version fields
            // ================================================================
            $free_fields = array(
                'title', 'destination', 'countries', 'shipping_class',
                'weight_from', 'weight_to', 'value_from', 'value_to',
                'cost_type', 'flat_cost', 'cost_per_weight',
                'base_cost', 'base_weight_units', 'additional_per_weight',
                'enabled', '_auto_disabled', '_id'
            );
    
            foreach ( $rules_to_export as &$rule ) {
                $rule = array_intersect_key( $rule, array_flip( $free_fields ) );
            }
            unset( $rule );

            $rules_count = count($rules_to_export);

            $export_data = array(
                'version'     => ERAPEX_SHIPPING_VERSION,
                'export_date' => current_time('mysql'),
                'instance_id' => $instance_id,
                'rules'       => $rules_to_export,
            );
            $filename = sprintf(
                'erapex-shipping-rules-%s.json',
                gmdate('Y-m-d-His')
            );

            $this->send_success(array(
                'export_data' => $export_data,
                'filename'    => $filename,
                'rules_count' => $rules_count,
            ));

        } catch (Exception $e) {
            $this->send_error($e->getMessage(), 'export_failed');
        }
    }

    /**
     * Get rules from instance
     *
     * @param int $instance_id Instance ID
     * @return array Rules array
     */
    private function get_rules_from_instance($instance_id) {
        $option_key = 'woocommerce_erapex_shipping_' . $instance_id . '_settings';
        $settings = get_option($option_key, array());
        $default_rules = wp_json_encode( array( 
                    'version' => ERAPEX_SHIPPING_VERSION, 
                    'rules'   => array() 
                ) );
                $rules_json = isset($settings['shipping_rules']) ? $settings['shipping_rules'] : $default_rules;
        $data = json_decode(wp_unslash($rules_json), true);
        return isset($data['rules']) ? $data['rules'] : array();
    }

    /**
     * Handle bulk actions (delete, enable, disable)
     */
    private function bulk_actions() {
        $action       = $this->get_sanitized_post('action_type', '');
        $rule_indexes = $this->get_sanitized_post('rule_indexes', array(), 'array_int');
        $instance_id  = $this->get_sanitized_post('instance_id', 0, 'int');

        if (empty($action) || empty($rule_indexes)) {
            $this->send_error('Invalid request', 'missing_parameters');
        }

        try {
            $option_key = 'woocommerce_erapex_shipping_' . $instance_id . '_settings';
            $settings   = get_option($option_key, array());
            $default_rules = wp_json_encode( array( 
                    'version' => ERAPEX_SHIPPING_VERSION, 
                    'rules'   => array() 
                ) );
            $rules_json = isset($settings['shipping_rules']) ? $settings['shipping_rules'] : $default_rules;
            $data       = json_decode($rules_json, true);

            if (!is_array($data) || !isset($data['rules'])) {
                $this->send_error('Invalid rules data', 'invalid_data');
            }

            $rules = $data['rules'];

            switch ($action) {
                case 'delete':
                    $this->bulk_delete($rule_indexes, $rules);
                    break;
                case 'enable':
                    $this->bulk_enable($rule_indexes, $rules, true);
                    break;
                case 'disable':
                    $this->bulk_enable($rule_indexes, $rules, false);
                    break;
                default:
                    $this->send_error('Invalid bulk action', 'invalid_action');
            }

            $data['rules']              = array_values($rules);
            $settings['shipping_rules'] = wp_json_encode($data);
            update_option($option_key, $settings);

            do_action('erapex_shipping_rules_updated', $instance_id);

            // translators: %d: Number of rules affected
            $message_template = __('Bulk action completed. %d rules affected.', 'erapex-shipping');
            $message = sprintf($message_template, count($rule_indexes));

            $this->send_success(
                array('rules_count' => count($rules)),
                $message
            );
        } catch (Exception $e) {
            $this->send_error($e->getMessage(), 'bulk_action_failed');
        }
    }

    /**
     * Bulk delete rules
     *
     * @param array $rule_indexes Array of rule indexes to delete
     * @param array &$rules       Reference to rules array
     */
    private function bulk_delete($rule_indexes, &$rules) {
        rsort($rule_indexes);
        foreach ($rule_indexes as $index) {
            if (isset($rules[$index])) {
                array_splice($rules, $index, 1);
            }
        }
    }

    /**
     * Bulk enable/disable rules
     *
     * @param array $rule_indexes Array of rule indexes to modify
     * @param array &$rules       Reference to rules array
     * @param bool  $enable       True to enable, false to disable
     */
    private function bulk_enable($rule_indexes, &$rules, $enable) {
        foreach ($rule_indexes as $index) {
            if (isset($rules[$index])) {
                $rules[$index]['enabled'] = $enable ? '1' : '0';
            }
        }
    }

    /* ------------------------------------------------------------------------
     * Security Helper Methods
     * ------------------------------------------------------------------------ */

    /**
     * Validate file extension with whitelist approach
     *
     * @param string $filename      Uploaded file name
     * @param string $declared_type Declared file type (json)
     * @return bool True if extension matches declared type
     */
    private function validate_file_extension($filename, $declared_type) {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        $allowed_extensions = array(
            'json' => array('json'),
        );

        if (!isset($allowed_extensions[$declared_type])) {
            $this->log_error("Invalid declared type: {$declared_type}");
            return false;
        }

        if (!in_array($extension, $allowed_extensions[$declared_type], true)) {
            $this->log_error("Extension mismatch: {$extension} vs {$declared_type}");
            return false;
        }

        if (substr_count($filename, '.') > 1) {
            $parts = explode('.', $filename);
            $last_part = end($parts);
            if (count($parts) > 2 && in_array($last_part, $allowed_extensions[$declared_type])) {
                $second_last = $parts[count($parts) - 2];
                if (!empty($second_last) && strlen($second_last) < 10) {
                    $this->log_error("Double extension detected: {$filename}");
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Check for suspicious JSON patterns
     *
     * @param string $json_str Raw JSON string
     * @return bool True if suspicious patterns found
     */
    private function contains_suspicious_json_patterns($json_str) {
        $suspicious_patterns = array(
            '__proto__',
            'constructor',
            'prototype',
            'eval(',
            'Function(',
            '<script',
            'javascript:',
            'data:',
        );

        $lower_json = strtolower($json_str);
        foreach ($suspicious_patterns as $pattern) {
            if (strpos($lower_json, $pattern) !== false) {
                $this->log_error("Suspicious pattern detected: {$pattern}");
                return true;
            }
        }

        $depth = 0;
        $max_depth = 20;
        $in_string = false;
        $escaped = false;
        $scan_length = min(strlen($json_str), 102400);

        for ($i = 0; $i < $scan_length && $depth <= $max_depth; $i++) {
            $char = $json_str[$i];

            if ($escaped) {
                $escaped = false;
                continue;
            }

            if ($char === '\\') {
                $escaped = true;
                continue;
            }

            if ($char === '"' && !$escaped) {
                $in_string = !$in_string;
                continue;
            }

            if (!$in_string) {
                if ($char === '{' || $char === '[') {
                    $depth++;
                } elseif ($char === '}' || $char === ']') {
                    $depth--;
                }
            }
        }

        return $depth > $max_depth;
    }

    /**
     * Check if content looks like CSV
     *
     * @param string $content File content
     * @return bool True if looks like CSV
     */
    private function looks_like_csv($content) {
        $lines = explode("\n", trim($content));
        if (count($lines) < 2) {
            return false;
        }

        $first_line = $lines[0];
        $comma_count = substr_count($first_line, ',');

        return $comma_count >= 4;
    }

    /**
     * Normalize imported rule to ensure all required fields exist
     *
     * @param array $rule Raw rule data
     * @return array Normalized rule
     */
    private function normalize_imported_rule($rule) {
        $defaults = array(
            'title'                  => '',
            'destination'            => 'any',
            'countries'              => array(),
            'shipping_class'         => '',
            'weight_from'            => 0,
            'weight_to'              => '',
            'value_from'             => 0,
            'value_to'               => '',
            'cost_type'              => 'flat',
            'flat_cost'              => 0,
            'cost_per_weight'        => 0,
            'base_cost'              => 0,
            'base_weight_units'      => 0,
            'additional_per_weight'  => 0,
            'enabled'                => '1',
            '_auto_disabled'         => '',
            '_id'                    => '',
        );

        $normalized = wp_parse_args($rule, $defaults);
    
        // Uniformly convert 'enabled' to the string '1' or '0'
        if ( isset( $normalized['enabled'] ) ) {
            $enabled = $normalized['enabled'];
            if ( $enabled === true || $enabled === 1 || $enabled === '1' ) {
                $normalized['enabled'] = '1';
            } else {
                $normalized['enabled'] = '0';
            }
        }
    
        if ( isset( $rule['_auto_disabled'] ) ) {
            $normalized['_auto_disabled'] = $rule['_auto_disabled'];
        }
    
        return $normalized;
    }

    /**
     * Enhanced error logging with request data
     *
     * @param string $message        Error message
     * @param array  $additional_data Additional debug data
     */
    private function log_error($message, $additional_data = array()) {
        if (function_exists('erapex_shipping_log')) {
            erapex_shipping_log($message, 'error', array_merge(array('source' => 'ajax'), $additional_data));
        }

        if (defined('ERAPEX_SHIPPING_DEBUG') && ERAPEX_SHIPPING_DEBUG) {
            // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended
            // phpcs:disable WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            $debug_data = array(
                'message' => $message,
                'time'    => gmdate('Y-m-d H:i:s'),
                'request_uri' => isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '',
                'action'  => '',
            );
            
            if (isset($_POST['action'])) {
                $debug_data['action'] = sanitize_text_field(wp_unslash($_POST['action']));
            } elseif (isset($_GET['action'])) {
                $debug_data['action'] = sanitize_text_field(wp_unslash($_GET['action']));
            }
            // phpcs:enable

            if (!empty($additional_data)) {
                $debug_data = array_merge($debug_data, $additional_data);
            }
            
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log( 'Erapex Shipping AJAX Debug: ' . wp_json_encode( $debug_data, JSON_PRETTY_PRINT ) );
            
        } elseif (defined('WP_DEBUG') && WP_DEBUG) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log( 'Erapex Shipping AJAX: ' . $message );
        }
    }
}