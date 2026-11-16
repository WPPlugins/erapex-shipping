<?php
/**
 * Erapex Shipping Method
 *
 * WooCommerce shipping method implementation with rule-based calculation.
 *
 * @package Erapex_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'ERAPEX_Shipping_Method' ) ) {

    /**
     * Class ERAPEX_Shipping_Method
     */
    class ERAPEX_Shipping_Method extends WC_Shipping_Method {

        /**
         * Settings key for rules
         *
         * @var string
         */
        private $settings_key = 'shipping_rules';

        /**
         * Current rules
         *
         * @var array
         */
        public $rules = array();

        /**
         * Cache group for rules
         *
         * @var string
         */
        private $cache_group = 'erapex_shipping';

        /**
         * Cache expiration in seconds (5 minutes)
         *
         * @var int
         */
        private $cache_expiration = 300;

        /**
         * Get cache expiration time
         *
         * @return int Cache expiration in seconds
         */
        private function get_cache_expiration() {
            return $this->cache_expiration;
        }

        /**
         * Constructor
         *
         * @param int $instance_id Instance ID
         */
        public function __construct( $instance_id = 0 ) {
            parent::__construct( $instance_id );

            $this->id                 = 'erapex_shipping';
            $this->method_title       = __( 'Erapex Shipping', 'erapex-shipping' );
            $this->method_description = __( 'Smart shipping rules for WooCommerce. Configure flexible shipping rates based on various conditions.', 'erapex-shipping' );

            $this->supports = array(
                'shipping-zones',
                'instance-settings',
                'settings',
            );

            $this->init();
        }

        /**
         * Initialize method
         */
        public function init() {
            $this->init_form_fields();
            $this->init_settings();

            // Ensure settings is an array
            if ( ! is_array( $this->settings ) ) {
                $this->settings = array();
            }

            $this->settings = array_merge(
                wp_list_pluck( $this->form_fields, 'default' ),
                $this->settings
            );

            $this->title       = $this->get_option( 'title', __( 'Erapex Shipping', 'erapex-shipping' ) );
            $this->tax_status  = $this->get_option( 'tax_status', 'taxable' );

            // Initialize default rules data if not exists
            $this->maybe_initialize_rules_data();

            $this->load_rules();

            add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
            add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'save_shipping_rules' ), 99 );

            // Clear cache when rules are updated
            add_action( 'erapex_shipping_rules_updated', array( $this, 'clear_rules_cache' ) );
        }

        /**
         * Initialize default rules data if not present
         *
         * Ensures the database has a valid JSON structure from the beginning.
         *
         * @since 1.0.0
         * @return void
         */
        private function maybe_initialize_rules_data() {
            $raw_data = $this->get_option( $this->settings_key, '' );
            
            // If data exists and appears valid, skip initialization
            if ( ! empty( $raw_data ) && $this->is_valid_json_string( $raw_data ) ) {
                return;
            }
            
            // Create default empty rules data
            $default_data = array(
                'version' => ERAPEX_SHIPPING_VERSION,
                'rules'   => array(),
            );
            
            $this->settings[ $this->settings_key ] = wp_json_encode( $default_data );
        }

        /**
         * Initialize form fields
         */
        public function init_form_fields() {
            $this->form_fields = array(
                'title' => array(
                    'title'       => __( 'Method Title', 'erapex-shipping' ),
                    'type'        => 'text',
                    'description' => __( 'This controls the title which the user sees during checkout.', 'erapex-shipping' ),
                    'default'     => __( 'Erapex Shipping', 'erapex-shipping' ),
                    'desc_tip'    => true,
                ),
                'tax_status' => array(
                    'title'       => __( 'Tax Status', 'erapex-shipping' ),
                    'type'        => 'select',
                    'description' => __( 'Set whether shipping costs should be taxable.', 'erapex-shipping' ),
                    'class'       => 'wc-enhanced-select',
                    'default'     => 'taxable',
                    'desc_tip'    => true,
                    'options'     => array(
                        'taxable' => __( 'Taxable', 'erapex-shipping' ),
                        'none'    => __( 'None', 'erapex-shipping' ),
                    ),
                ),
            );
        }

        /**
         * Get option key for settings
         *
         * @return string
         */
        public function get_option_key() {
            return $this->plugin_id . $this->id . '_' . $this->instance_id . '_settings';
        }

        /**
         * Log message
         *
         * @param string $message Log message
         * @param string $level   Log level
         * @param array  $context Additional context
         */
        private function log( $message, $level = 'info', $context = array() ) {
            if ( function_exists( 'erapex_shipping_log' ) ) {
                erapex_shipping_log( $message, $level, array_merge( array( 'source' => 'shipping_method' ), $context ) );
            }
        }

        /**
         * Clear rules cache for this instance
         */
        public function clear_rules_cache() {
            $cache_key = 'erapex_rules_' . $this->instance_id;
            wp_cache_delete( $cache_key, $this->cache_group );

            $this->log( 'Rules cache cleared for instance ' . $this->instance_id, 'debug' );
        }

        /**
         * Check if a string is valid JSON
         *
         * Performs quick validation before attempting full decode.
         *
         * @param string $string String to check.
         * @return bool True if valid JSON.
         */
        private function is_valid_json_string( $string ) {
            if ( ! is_string( $string ) || empty( $string ) ) {
                return false;
            }
            
            $trimmed = trim( $string );
            $first_char = substr( $trimmed, 0, 1 );
            
            // JSON must start with { or [
            if ( $first_char !== '{' && $first_char !== '[' ) {
                return false;
            }
            
            // Attempt decode
            json_decode( $trimmed );
            return json_last_error() === JSON_ERROR_NONE;
        }

        /**
         * Safely decode JSON data with error handling
         *
         * @param string $json_string JSON string to decode.
         * @return array Decoded data or empty array on failure.
         */
        private function safe_json_decode( $json_string ) {
            if ( empty( $json_string ) ) {
                return array();
            }
            
            if ( ! $this->is_valid_json_string( $json_string ) ) {
                $this->log( 'Invalid JSON format detected', 'warning', array( 'data_length' => strlen( $json_string ) ) );
                return array();
            }
            
            $json_string = wp_unslash( trim( $json_string ) );
            
            // Suppress PHP warnings during decode
            $data = json_decode( $json_string, true );
            
            if ( json_last_error() !== JSON_ERROR_NONE ) {
                $this->log( 'JSON decode error: ' . json_last_error_msg(), 'error' );
                return array();
            }
            
            if ( ! is_array( $data ) ) {
                $this->log( 'Decoded data is not an array', 'error' );
                return array();
            }
            
            return $data;
        }

        /**
         * Get rules from cache or database
         *
         * @return array Rules array
         */
        public function get_rules_from_cache() {
            $cache_key = 'erapex_rules_' . $this->instance_id;
            $rules = wp_cache_get( $cache_key, $this->cache_group );

            if ( false !== $rules ) {
                return $rules;
            }

            // Load from database
            $raw_data = $this->get_option( $this->settings_key, '' );

            // Validate data type - prevent unexpected errors
            if ( ! is_string( $raw_data ) && ! is_array( $raw_data ) ) {
                $this->log( 'Unexpected settings data type: ' . gettype( $raw_data ), 'error' );
                return array();
            }

            // Extract JSON string from settings
            $json_string = '';
            if ( is_array( $raw_data ) ) {
                $json_string = isset( $raw_data['shipping_rules'] ) ? $raw_data['shipping_rules'] : '';
            } else {
                $json_string = $raw_data;
            }

            // Handle empty data - this is normal for new installations
            if ( empty( $json_string ) ) {
                $rules = array();
                $cache_expiration = $this->get_cache_expiration();
                wp_cache_set( $cache_key, $rules, $this->cache_group, $cache_expiration );
                return $rules;
            }

            // Safely decode JSON
            $data = $this->safe_json_decode( $json_string );
            
            if ( empty( $data ) ) {
                return array();
            }

            // Extract rules from decoded data
            $rules = array();
            if ( isset( $data['rules'] ) && is_array( $data['rules'] ) ) {
                $rule_counter = 1;

                foreach ( $data['rules'] as $rule ) {
                    if ( $this->validate_rule( $rule ) ) {
                        $sanitized_rule = $this->sanitize_rule( $rule );

                        if ( empty( $sanitized_rule['title'] ) ) {
                            /* translators: %d: Rule number */
                            $rule_title = __( 'Rule %d', 'erapex-shipping' );
                            $sanitized_rule['title'] = sprintf( $rule_title, $rule_counter );
                        }

                        $rules[] = $sanitized_rule;
                        $rule_counter++;
                    } else {
                        $this->log( 'Invalid rule found in database for instance ' . $this->instance_id, 'warning' );
                    }
                }
            }
            
            // ================================================================
            // Uniformly convert enabled to the string '1'/'0'
            // ================================================================
            foreach ( $rules as &$rule ) {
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
            
            // Auto-disable conflicting rules
            $rules = $this->maybe_disable_conflicting_rules( $rules );

            // Store in cache
            $cache_expiration = $this->get_cache_expiration();
            wp_cache_set( $cache_key, $rules, $this->cache_group, $cache_expiration );

            return $rules;
        }
        
        /**
         * Check if rules have any additional data beyond standard fields
         *
         * This is a generic check that doesn't reference any specific feature.
         *
         * @since 2.0.0
         * @param array $rules Array of shipping rules.
         * @return bool True if rules contain non-standard fields.
         */
        private function has_non_standard_fields( $rules ) {
            $standard_fields = array(
                'title', 'destination', 'countries', 'shipping_class',
                'weight_from', 'weight_to', 'value_from', 'value_to',
                'cost_type', 'flat_cost', 'cost_per_weight',
                'base_cost', 'base_weight_units', 'additional_per_weight',
                'enabled', '_id'
            );
    
            foreach ( $rules as $rule ) {
                foreach ( $rule as $field => $value ) {
                    if ( ! in_array( $field, $standard_fields, true ) ) {
                        if ( strpos( $field, '_' ) === 0 && $field !== '_id' ) {
                            continue;
                        }
                        if ( empty( $value ) ) {
                            continue;
                        }
                        return true;
                    }
                }
            }
            return false;
        }

        /**
         * Auto-disable conflicting rules in free version mode
         *
         * This method is called on page load. Its purpose is to:
         * 1. Detect if auto-disabled rules can be restored (conflict resolved)
         * 2. Detect conflicts among enabled rules and auto-disable one
         *
         * Detection rules:
         * - Auto-disabled rules are temporarily enabled ONLY to check if
         *   their own conflict has been resolved (does NOT affect other rules)
         * - Manually disabled rules are skipped entirely
         * - Enabled rules participate in detection
         *
         * @since 2.0.0
         * @param array $rules Array of shipping rules.
         * @return array Modified rules array.
         */
        private function maybe_disable_conflicting_rules( $rules ) {
            if ( empty( $rules ) || count( $rules ) < 2 ) {
                return $rules;
            }

            if ( ! class_exists( 'Erapex_Shipping_Conflict' ) ) {
                return $rules;
            }

            // Save original enabled state for each rule
            $original_enabled = array();
            foreach ( $rules as $index => $rule ) {
                $original_enabled[ $index ] = isset( $rule['enabled'] ) ? $rule['enabled'] : '1';
            }

            // ================================================================
            // STEP 1: Check if auto-disabled rules can be restored
            // Auto-disabled rules are temporarily enabled ONLY to check
            // if THEIR OWN conflict has been resolved.
            // ================================================================
            $auto_disabled_indices = array();
            foreach ( $rules as $index => $rule ) {
                if ( isset( $rule['_auto_disabled'] ) && $rule['_auto_disabled'] === '1' ) {
                    $auto_disabled_indices[] = $index;
               }
            }

            $modified = false;

            if ( ! empty( $auto_disabled_indices ) ) {
                // Temporarily enable auto-disabled rules to check their conflict status
                $detection_rules = $rules;
                foreach ( $detection_rules as &$rule ) {
                   $is_auto_disabled = isset( $rule['_auto_disabled'] ) && $rule['_auto_disabled'] === '1';
                    if ( $is_auto_disabled ) {
                        $rule['enabled'] = '1';
                    }
                }
                unset( $rule );

                $all_conflicts = Erapex_Shipping_Conflict::find_all_conflicts( $detection_rules );

                // Check each auto-disabled rule: is it still in conflict?
                foreach ( $auto_disabled_indices as $index ) {
                    $rule_in_conflict = false;
                    foreach ( $all_conflicts as $conflict_index => $conflict_rules ) {
                        if ( $conflict_index === $index || in_array( $index, $conflict_rules ) ) {
                            $rule_in_conflict = true;
                           break;
                        }
                    }

                    if ( ! $rule_in_conflict ) {
                        // Conflict resolved: clear auto-disabled marker
                        // Keep user's original enabled state (which may be '0' or '1')
                        // If user clicked enable icon, original_enabled[$index] = '1'
                        // Otherwise, it remains '0' (manual disable state)
                        unset( $rules[ $index ]['_auto_disabled'] );
                        // Restore the enabled state the user set
                        if ( isset( $original_enabled[ $index ] ) ) {
                            $rules[ $index ]['enabled'] = $original_enabled[ $index ];
                        }
                        $modified = true;
                    }
                    // If still in conflict, keep auto-disabled (_auto_disabled remains)
                }
            }

            // ================================================================
            // STEP 2: Check conflicts among ENABLED rules only
            // Disabled rules (including auto-disabled) do NOT participate
            // ================================================================
            $enabled_indices = array();
            foreach ( $rules as $index => $rule ) {
                $is_enabled = isset( $rule['enabled'] ) && $rule['enabled'] === '1';
                $is_auto_disabled = isset( $rule['_auto_disabled'] ) && $rule['_auto_disabled'] === '1';
                if ( $is_enabled && ! $is_auto_disabled ) {
                    $enabled_indices[] = $index;
                }
            }

            if ( count( $enabled_indices ) < 2 ) {
                if ( $modified ) {
                    $this->save_auto_disabled_state( $rules );
                }
                return $rules;
            }

            // Build contiguous array for conflict detection
            $enabled_rules = array();
            $enabled_index_map = array();
            foreach ( $enabled_indices as $index ) {
                $enabled_index_map[] = $index;
                $enabled_rules[] = $rules[ $index ];
            }

            $enabled_conflicts = Erapex_Shipping_Conflict::find_all_conflicts( $enabled_rules );

            if ( empty( $enabled_conflicts ) ) {
                if ( $modified ) {
                    $this->save_auto_disabled_state( $rules );
                }
                return $rules;
            }

            // Map conflict indices back to original indices
            $conflict_indices = array();
            foreach ( $enabled_conflicts as $rule_index => $rule_conflicts ) {
                if ( ! empty( $rule_conflicts ) ) {
                    $original_index = $enabled_index_map[ $rule_index ];
                    $conflict_indices[] = $original_index;
                }
            }

            if ( empty( $conflict_indices ) ) {
                if ( $modified ) {
                    $this->save_auto_disabled_state( $rules );
                }
                return $rules;
            }

            // Group conflicting rules
            $groups = $this->group_conflicting_rules( $rules, $conflict_indices );

            foreach ( $groups as $group ) {
                $first = true;
                foreach ( $group as $index ) {
                    if ( $first ) {
                        $first = false;
                        if ( isset( $rules[ $index ] ) ) {
                            if ( isset( $original_enabled[ $index ] ) ) {
                                $rules[ $index ]['enabled'] = $original_enabled[ $index ];
                            } else {
                                $rules[ $index ]['enabled'] = '1';
                            }
                            unset( $rules[ $index ]['_auto_disabled'] );
                        }
                        continue;
                    }

                    if ( isset( $rules[ $index ] ) ) {
                        // Only disable if the rule was originally enabled
                        $was_enabled = isset( $original_enabled[ $index ] ) && 
                               ( $original_enabled[ $index ] === '1' || $original_enabled[ $index ] === true );
                
                        if ( $was_enabled ) {
                            $rules[ $index ]['enabled'] = '0';
                            $rules[ $index ]['_auto_disabled'] = '1';
                            $modified = true;
                        } else {
                            // If it was already disabled, keep it disabled but clear auto mark
                            $rules[ $index ]['enabled'] = '0';
                            unset( $rules[ $index ]['_auto_disabled'] );
                        }
                    }
                }
            }

            if ( $modified ) {
                $this->save_auto_disabled_state( $rules );
            }
        
            return $rules;
        }

        /**
         * Save auto-disabled state to database
         *
         * @since 2.0.0
         * @param array $rules Modified rules array.
         */
        private function save_auto_disabled_state( $rules ) {
            $option_key = $this->get_option_key();
            $settings = get_option( $option_key, array() );
    
            $data_to_save = array(
                'version' => ERAPEX_SHIPPING_VERSION,
                'rules'   => $rules,
                'updated' => current_time( 'mysql' ),
            );

            $settings[ $this->settings_key ] = wp_json_encode( $data_to_save );
            update_option( $option_key, $settings );
        }

        /**
         * Group conflicting rules into connected components
         *
         * @since 2.0.0
         * @param array $rules Array of rules.
         * @param array $conflict_indices Array of rule indices that have conflicts.
         * @return array Array of conflict groups.
         */
        private function group_conflicting_rules( $rules, $conflict_indices ) {
            if ( ! class_exists( 'Erapex_Shipping_Conflict' ) ) {
                return array();
            }

            $adjacency = array();
            foreach ( $conflict_indices as $index ) {
                $adjacency[ $index ] = array();
            }

            $rule_count = count( $rules );
            for ( $i = 0; $i < $rule_count; $i++ ) {

                if ( ! in_array( $i, $conflict_indices, true ) ) {
                    continue;
                }
                for ( $j = $i + 1; $j < $rule_count; $j++ ) {
                    if ( ! in_array( $j, $conflict_indices, true ) ) {
                        continue;
                    }

                    $rule_i = $rules[ $i ];
                    $rule_j = $rules[ $j ];
                    $rule_i['enabled'] = '1';
                    $rule_j['enabled'] = '1';
            
                    if ( Erapex_Shipping_Conflict::rules_conflict( $rule_i, $rule_j ) ) {
                        $adjacency[ $i ][] = $j;
                        $adjacency[ $j ][] = $i;
                    }
                }
            }
    
            $groups = array();
            $visited = array();
    
            foreach ( $adjacency as $index => $neighbors ) {
                if ( isset( $visited[ $index ] ) ) {
                    continue;
                }
        
                $queue = array( $index );
                $visited[ $index ] = true;
                $group = array();
        
                while ( ! empty( $queue ) ) {
                    $current = array_shift( $queue );
                    $group[] = $current;
            
                    foreach ( $adjacency[ $current ] as $neighbor ) {
                        if ( ! isset( $visited[ $neighbor ] ) ) {
                            $visited[ $neighbor ] = true;
                            $queue[] = $neighbor;
                        }
                    }
                }
        
                if ( ! empty( $group ) ) {
                    $groups[] = $group;
                }
            }
    
            return $groups;
        }

        /**
         * Load rules from settings
         */
        public function load_rules() {
            $this->rules = $this->get_rules_from_cache();
        }

        /**
         * Validate rule data
         *
         * @param array $rule Rule data
         * @return bool
         */
        private function validate_rule( $rule ) {
            if ( class_exists( 'Erapex_Rule_Validator' ) ) {
                $result = Erapex_Rule_Validator::validate_rule( $rule );
                return $result['valid'];
            }

            return true;
        }

        /**
         * Sanitize rule data
         *
         * @param array $rule Rule data
         * @return array
         */
        private function sanitize_rule( $rule ) {
            if ( class_exists( 'Erapex_Rule_Validator' ) ) {
                $result = Erapex_Rule_Validator::validate_rule( $rule );
                return $result['sanitized'];
            }

            return $rule;
        }

        /**
         * Generate settings HTML
         *
         * @param array $form_fields Form fields
         * @param bool  $echo        Echo or return
         * @return string|void
         */
        public function generate_settings_html( $form_fields = array(), $echo = true ) {
            $html = parent::generate_settings_html( $form_fields, false );

            if ( $this->instance_id > 0 ) {
                if ( class_exists( 'Erapex_Shipping_Admin' ) ) {
                    // phpcs:disable WordPress.Security.NonceVerification.Recommended
                    $current_page = isset( $_GET['erapex_page'] ) ? absint( $_GET['erapex_page'] ) : 1;
                    $per_page     = isset( $_GET['erapex_per_page'] ) ? absint( $_GET['erapex_per_page'] ) : 10;
                    // phpcs:enable
        
                    $per_page = min( 100, max( 1, $per_page ) );

                    $html .= Erapex_Shipping_Admin::generate_rules_table( $this, $current_page, $per_page );
                }
            }

            if ( $echo ) {
                echo wp_kses_post( $html );
            }

            return $html;
        }

        /**
         * Process admin options
         */
        public function process_admin_options() {
            return parent::process_admin_options();
        }

        /**
         * Save shipping rules via standard form submission.
         *
         * This method is intentionally designed to be non-functional
         * as a security measure. All rule saves MUST go through the AJAX
         * validation flow to ensure:
         * 1. Rule conflicts are detected and reported
         * 2. Data validation is performed
         * 3. Users are warned about potential issues
         *
         * The native WooCommerce save button is hidden via CSS.
         * This method serves as a safety net - any direct form submission
         * will be blocked because the validation transient is never set.
         *
         * @return void
        */
        public function save_shipping_rules() {
            // phpcs:disable WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            $nonce = isset( $_POST['erapex_shipping_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['erapex_shipping_nonce'] ) ) : '';
            // phpcs:enable
            
            if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'erapex_shipping_save_rules' ) ) {
                wp_die( esc_html__( 'Security check failed', 'erapex-shipping' ) );
                return;
            }

            if ( ! current_user_can( 'manage_woocommerce' ) ) {
                return;
            }

            // Check if we have a flag that validation passed
            $validation_passed = get_transient( 'erapex_save_validated_' . $this->instance_id );

            if ( ! $validation_passed ) {
                $this->log( 'Save blocked - validation not passed for instance ' . $this->instance_id, 'warning' );
                $this->load_rules();
                return;
            }

            // Clear the validation flag
            delete_transient( 'erapex_save_validated_' . $this->instance_id );

            // Proceed with normal save
            if ( isset( $_POST['shipping_rules_data'] ) ) {
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
                $rules_json = wp_unslash( $_POST['shipping_rules_data'] );
                $data = json_decode( $rules_json, true );

                if ( json_last_error() === JSON_ERROR_NONE && is_array( $data ) && isset( $data['rules'] ) ) {
                    $clean_rules = array();
                    $rule_counter = 1;

                    foreach ( $data['rules'] as $rule ) {
                        if ( $this->validate_rule( $rule ) ) {
                            $sanitized_rule = $this->sanitize_rule( $rule );

                            if ( empty( $sanitized_rule['title'] ) ) {
                                /* translators: %d: Rule number */
                                $rule_title = __( 'Rule %d', 'erapex-shipping' );
                                $sanitized_rule['title'] = sprintf( $rule_title, $rule_counter );
                            }

                            $clean_rules[] = $sanitized_rule;
                            $rule_counter++;
                        }
                    }

                    $data_to_save = array(
                        'version' => ERAPEX_SHIPPING_VERSION,
                        'rules'   => $clean_rules,
                        'updated' => current_time( 'mysql' ),
                    );

                    $this->settings[ $this->settings_key ] = $data_to_save;
                    update_option( $this->get_option_key(), $this->settings );

                    $this->rules = $clean_rules;

                    // Trigger cache clear
                    do_action( 'erapex_shipping_rules_updated', $this->instance_id );
                }
            }
        }

        /**
         * Calculate shipping
         *
         * @param array $package Shipping package
         */
        public function calculate_shipping( $package = array() ) {
            if ( empty( $this->rules ) ) {
                return;
            }

            try {
                $calculator = new Erapex_Shipping_Calculator( $this->rules, $this->title );
                $rate = $calculator->calculate( $package );

                // Only proceed if we have a valid rate array
                if ( $rate && is_array( $rate ) ) {
                    // Ensure proper tax handling
                    $rate['tax_status'] = isset( $this->tax_status ) && $this->tax_status === 'taxable' ? 'taxable' : 'none';
                    $rate['calc_tax'] = 'per_order';

                    if ( ! isset( $rate['tax_class'] ) ) {
                        $rate['tax_class'] = '';
                    }
            
                    // Add meta data for tax calculation
                    if ( ! isset( $rate['meta_data'] ) ) {
                        $rate['meta_data'] = array();
                    }
                    $rate['meta_data']['tax_status'] = $rate['tax_status'];
                    $rate['meta_data']['calc_tax'] = $rate['calc_tax'];
                    
                    $this->add_rate( $rate );
                }
            } catch ( Exception $e ) {
                if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                    // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                    error_log( 'Erapex Shipping calculation error: ' . $e->getMessage() );
                }
            }
        }
    }
}