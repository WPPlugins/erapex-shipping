<?php
/**
 * Erapex Shipping Rule Validator
 *
 * Centralized validation and sanitization for shipping rules.
 * Provides a single source of truth for rule data integrity.
 *
 * @package Erapex_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class Erapex_Rule_Validator
 *
 * Handles all rule validation and sanitization logic.
 * Used by both frontend and admin to ensure data consistency.
 */
class Erapex_Rule_Validator {

    /**
     * Rule field definitions with validation rules
     * This is the single source of truth for rule structure
     *
     * @var array
     */
    private static $field_definitions = [
        'title' => [
            'type'      => 'text',
            'sanitize'  => 'sanitize_text_field',
            'validate'  => 'is_string',
            'required'  => true,
            'default'   => '',
            'max_length' => 255,
        ],
        'destination' => [
            'type'      => 'select',
            'sanitize'  => 'sanitize_key',
            'validate'  => [ 'any', 'specific' ],
            'required'  => true,
            'default'   => 'any',
        ],
        'countries' => [
            'type'      => 'array',
            'sanitize'  => 'sanitize_countries',
            'validate'  => 'is_array',
            'required'  => false,
            'default'   => [],
        ],
        'shipping_class' => [
            'type'      => 'text',
            'sanitize'  => 'sanitize_key',
            'validate'  => 'is_string',
            'required'  => false,
            'default'   => '',
        ],
        'weight_from' => [
            'type'      => 'float',
            'sanitize'  => 'floatval',
            'validate'  => 'is_numeric_non_negative',
            'required'  => true,
            'default'   => 0,
            'min'       => 0,
        ],
        'weight_to' => [
            'type'      => 'float',
            'sanitize'  => 'sanitize_to_field',
            'validate'  => 'is_numeric_or_empty_non_negative',
            'required'  => false,
            'default'   => '',
            'min'       => 0,
        ],
        'value_from' => [
            'type'      => 'float',
            'sanitize'  => 'floatval',
            'validate'  => 'is_numeric_non_negative',
            'required'  => true,
            'default'   => 0,
            'min'       => 0,
        ],
        'value_to' => [
            'type'      => 'float',
            'sanitize'  => 'sanitize_to_field',
            'validate'  => 'is_numeric_or_empty_non_negative',
            'required'  => false,
            'default'   => '',
            'min'       => 0,
        ],
        'cost_type' => [
            'type'      => 'select',
            'sanitize'  => 'sanitize_key',
            'validate'  => [ 'flat', 'per_weight_unit', 'base_plus_per_weight' ],
            'required'  => true,
            'default'   => 'flat',
        ],
        'flat_cost' => [
            'type'      => 'float',
            'sanitize'  => 'floatval',
            'validate'  => 'is_numeric_non_negative',
            'required'  => false,
            'default'   => 0,
            'min'       => 0,
        ],
        'cost_per_weight' => [
            'type'      => 'float',
            'sanitize'  => 'floatval',
            'validate'  => 'is_numeric_non_negative',
            'required'  => false,
            'default'   => 0,
            'min'       => 0,
        ],
        'base_cost' => [
            'type'      => 'float',
            'sanitize'  => 'floatval',
            'validate'  => 'is_numeric_non_negative',
            'required'  => false,
            'default'   => 0,
            'min'       => 0,
        ],
        'base_weight_units' => [
            'type'      => 'float',
            'sanitize'  => 'floatval',
            'validate'  => 'is_numeric_non_negative',
            'required'  => false,
            'default'   => 0,
            'min'       => 0,
        ],
        'additional_per_weight' => [
            'type'      => 'float',
            'sanitize'  => 'floatval',
            'validate'  => 'is_numeric_non_negative',
            'required'  => false,
            'default'   => 0,
            'min'       => 0,
        ],
        'enabled' => [
            'type'      => 'text',
            'sanitize'  => 'sanitize_enabled',
            'validate'  => 'is_scalar',
            'required'  => false,
            'default'   => '1',
        ],
    ];
    
    /**
     * Sanitize enabled field to string '1' or '0'
     *
     * @param mixed $value
     * @return string
     */
    private static function sanitize_enabled( $value ) {
        if ( $value === true || $value === 1 || $value === '1' ) {
            return '1';
        }
        return '0';
    }

    /**
     * Validate a complete rule
     *
     * @param array $rule Rule data to validate.
     * @return array Validation result with errors and sanitized data.
     */
    public static function validate_rule( $rule ) {
        $errors    = [];
        $sanitized = [];

        // Process known fields
        foreach ( self::$field_definitions as $field => $definition ) {
            $value = $rule[ $field ] ?? $definition['default'];

            // Check required fields
            if ( $definition['required'] && self::is_field_empty( $value ) ) {
                $errors[] = sprintf(
                    /* translators: %s: field label */
                    __( '%s is required', 'erapex-shipping' ),
                    self::get_field_label( $field )
                );
                continue;
            }

            // Apply sanitization
            $sanitized[ $field ] = self::sanitize_field( $field, $value, $definition );

            // Apply validation
            if ( ! self::validate_field( $field, $sanitized[ $field ], $definition ) ) {
                $errors[] = sprintf(
                    /* translators: %s: field label */
                    __( 'Invalid value for %s', 'erapex-shipping' ),
                    self::get_field_label( $field )
                );
            }

            // Check max length for text fields
            if ( isset( $definition['max_length'] ) && is_string( $sanitized[ $field ] ) ) {
                if ( strlen( $sanitized[ $field ] ) > $definition['max_length'] ) {
                $errors[] = sprintf(
                    /* translators: 1: field label, 2: max length */
                    __( '%1$s exceeds maximum length of %2$d characters', 'erapex-shipping' ),
                    self::get_field_label( $field ),
                    $definition['max_length']
                    );
                }
            }
        }

        // PRESERVE UNKNOWN FIELDS
        foreach ( $rule as $field => $value ) {
            if ( ! isset( self::$field_definitions[ $field ] ) ) {
                $sanitized[ $field ] = $value;
            }
        }

        // Additional validation: weight_to > weight_from
        if ( ! empty( $sanitized['weight_to'] ) && $sanitized['weight_to'] <= $sanitized['weight_from'] ) {
            $errors[] = __( 'Weight "to" must be greater than weight "from"', 'erapex-shipping' );
        }

        // Additional validation: value_to > value_from
        if ( ! empty( $sanitized['value_to'] ) && $sanitized['value_to'] <= $sanitized['value_from'] ) {
            $errors[] = __( 'Value "to" must be greater than value "from"', 'erapex-shipping' );
        }

        // Validate cost fields based on cost type
        $cost_errors = self::validate_cost_fields( $sanitized );
        if ( ! empty( $cost_errors ) ) {
            $errors = array_merge( $errors, $cost_errors );
        }

        $result = [
            'valid'     => empty( $errors ),
            'errors'    => $errors,
            'sanitized' => $sanitized,
        ];
        
        if ( isset( $sanitized['enabled'] ) ) {
            $sanitized['enabled'] = $sanitized['enabled'] ? '1' : '0';
        } else {
            $sanitized['enabled'] = '1';
        }

        $result = array(
            'valid'     => empty( $errors ),
            'errors'    => $errors,
            'sanitized' => $sanitized,
        );

        /**
         * Filter the validation result.
         * Allows add-ons to add custom validation or modify the result.
         *
         * @param array $result Validation result.
         * @param array $rule   Original rule data.
         */
        return apply_filters( 'erapex_shipping_validate_rule', $result, $rule );
    
    }

    /**
     * Check if a field value is considered empty
     *
     * @param mixed $value Field value.
     * @return bool True if empty.
     */
    private static function is_field_empty( $value ) {
        if ( $value === null ) {
            return true;
        }
        if ( is_string( $value ) ) {
            return trim( $value ) === '';
        }
        if ( is_array( $value ) ) {
            return empty( $value );
        }
        return false;
    }

    /**
     * Sanitize a field value based on its definition
     *
     * @param string $field      Field name.
     * @param mixed  $value      Field value.
     * @param array  $definition Field definition.
     * @return mixed Sanitized value.
     */
    private static function sanitize_field( $field, $value, $definition ) {
        // If sanitize is callable, use it
        if ( is_callable( $definition['sanitize'] ) ) {
            return call_user_func( $definition['sanitize'], $value );
        }

        // Otherwise use built-in sanitization methods
        switch ( $definition['sanitize'] ) {
            case 'sanitize_text_field':
                return sanitize_text_field( $value );

            case 'sanitize_key':
                return sanitize_key( $value );

            case 'floatval':
                return floatval( $value );

            case 'boolval':
                return boolval( $value );

            case 'sanitize_countries':
                return self::sanitize_countries( $value );

            case 'sanitize_to_field':
                return self::sanitize_to_field( $value );

            default:
                return $value;
        }
    }

    /**
     * Validate a field value based on its definition
     *
     * @param string $field      Field name.
     * @param mixed  $value      Field value.
     * @param array  $definition Field definition.
     * @return bool True if valid.
     */
    private static function validate_field( $field, $value, $definition ) {
        // If validate is callable, use it
        if ( is_callable( $definition['validate'] ) ) {
            return call_user_func( $definition['validate'], $value );
        }

        // If validate is an array, check if value is in that array
        if ( is_array( $definition['validate'] ) ) {
            return in_array( $value, $definition['validate'], true );
        }

        return true;
    }

    /**
     * Sanitize countries array
     *
     * @param mixed $countries Countries data (array, string, or comma-separated).
     * @return array Sanitized countries array.
     */
    private static function sanitize_countries( $countries ) {
        if ( ! is_array( $countries ) ) {
            if ( is_string( $countries ) ) {
                // Handle comma-separated or pipe-separated strings
                if ( strpos( $countries, '|' ) !== false ) {
                    $countries = explode( '|', $countries );
                } elseif ( strpos( $countries, ',' ) !== false ) {
                    $countries = explode( ',', $countries );
                } else {
                    $countries = [ $countries ];
                }
            } else {
                return [];
            }
        }

        // Sanitize each country code
        $countries = array_map( 'strtoupper', $countries );

        // Remove duplicates and empty values
        return array_values( array_unique( array_filter( $countries ) ) );
    }

    /**
     * Sanitize "to" fields (weight_to, value_to)
     * Empty string means unlimited, otherwise must be numeric
     *
     * @param mixed $value Field value.
     * @return mixed Sanitized value (float or empty string).
     */
    private static function sanitize_to_field( $value ) {
        if ( $value === '' || $value === null ) {
            return '';
        }

        if ( is_numeric( $value ) ) {
            return floatval( $value );
        }

        return '';
    }

    /**
     * Validate cost fields based on cost type
     *
     * @param array $rule Sanitized rule data.
     * @return array Validation errors.
     */
    private static function validate_cost_fields( $rule ) {
        $errors = [];

        switch ( $rule['cost_type'] ) {
            case 'flat':
                if ( $rule['flat_cost'] < 0 ) {
                    $errors[] = __( 'Flat cost must be non-negative', 'erapex-shipping' );
                }
                break;

            case 'per_weight_unit':
                if ( $rule['cost_per_weight'] < 0 ) {
                    $errors[] = __( 'Cost per weight must be non-negative', 'erapex-shipping' );
                }
                break;

            case 'base_plus_per_weight':
                if ( $rule['base_cost'] < 0 ) {
                    $errors[] = __( 'Base cost must be non-negative', 'erapex-shipping' );
                }
                if ( $rule['base_weight_units'] < 0 ) {
                    $errors[] = __( 'Base weight units must be non-negative', 'erapex-shipping' );
                }
                if ( $rule['additional_per_weight'] < 0 ) {
                    $errors[] = __( 'Additional per weight must be non-negative', 'erapex-shipping' );
                }
                break;
        }

        return $errors;
    }

    /**
     * Check if value is numeric and non-negative
     *
     * @param mixed $value Value to check.
     * @return bool True if valid.
     */
    private static function is_numeric_non_negative( $value ) {
        return is_numeric( $value ) && floatval( $value ) >= 0;
    }

    /**
     * Check if value is numeric or empty string, and non-negative if numeric
     *
     * @param mixed $value Value to check.
     * @return bool True if valid.
     */
    private static function is_numeric_or_empty_non_negative( $value ) {
        if ( $value === '' ) {
            return true;
        }
        return is_numeric( $value ) && floatval( $value ) >= 0;
    }

    /**
     * Get field display label
     *
     * @param string $field Field name.
     * @return string Field label.
     */
    private static function get_field_label( $field ) {
        $labels = [
            'title'                 => __( 'Rule Name', 'erapex-shipping' ),
            'destination'           => __( 'Destination', 'erapex-shipping' ),
            'countries'             => __( 'Countries', 'erapex-shipping' ),
            'shipping_class'        => __( 'Shipping Class', 'erapex-shipping' ),
            'weight_from'           => __( 'Weight From', 'erapex-shipping' ),
            'weight_to'             => __( 'Weight To', 'erapex-shipping' ),
            'value_from'            => __( 'Value From', 'erapex-shipping' ),
            'value_to'              => __( 'Value To', 'erapex-shipping' ),
            'cost_type'             => __( 'Cost Type', 'erapex-shipping' ),
            'flat_cost'             => __( 'Flat Cost', 'erapex-shipping' ),
            'cost_per_weight'       => __( 'Cost Per Weight', 'erapex-shipping' ),
            'base_cost'             => __( 'Base Cost', 'erapex-shipping' ),
            'base_weight_units'     => __( 'Base Weight Units', 'erapex-shipping' ),
            'additional_per_weight' => __( 'Additional Per Weight', 'erapex-shipping' ),
            'enabled'               => __( 'Enabled', 'erapex-shipping' ),
        ];

        return $labels[ $field ] ?? $field;
    }

    /**
     * Validate a batch of rules
     *
     * @param array $rules Array of rules to validate.
     * @return array Validation results for all rules.
     */
    public static function validate_rules_batch( $rules ) {
        $results = [
            'valid'   => [],
            'invalid' => [],
            'errors'  => [],
        ];

        foreach ( $rules as $index => $rule ) {
            $validation = self::validate_rule( $rule );

            if ( $validation['valid'] ) {
                $results['valid'][ $index ] = $validation['sanitized'];
            } else {
                $results['invalid'][ $index ] = $rule;
                $results['errors'][ $index ]  = $validation['errors'];
            }
        }

        return $results;
    }
}