<?php
/**
 * Erapex Shipping Calculator
 *
 * Handles the core shipping cost calculation logic.
 * Processes cart contents against defined rules to determine shipping costs.
 *
 * @package Erapex_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class Erapex_Shipping_Calculator
 *
 * Responsible for calculating shipping costs based on rules.
 */
class Erapex_Shipping_Calculator {

    /**
     * Shipping rules
     *
     * @var array
     */
    private $rules;

    /**
     * Shipping method title
     *
     * @var string
     */
    private $method_title;

    /**
     * Constructor
     *
     * @param array  $rules        Shipping rules.
     * @param string $method_title Method title.
     */
    public function __construct( $rules, $method_title ) {
        $this->rules        = $rules;
        $this->method_title = $method_title;
    }

    /**
     * Get rules (for REST API)
     *
     * @return array
     */
    public function get_rules() {
        return $this->rules;
    }

    /**
     * Calculate shipping rate for a package
     *
     * @param array $package Shipping package.
     * @return array|false Rate data or false if no applicable rule.
     */
    public function calculate( $package ) {
        try {
            $destination_country = $package['destination']['country'] ?? '';
            $total_cost          = 0;
            $has_matching_rule   = false;

            // Validate package structure
            if ( empty( $package['contents'] ) || ! is_array( $package['contents'] ) ) {
                $this->log_error( 'Invalid package contents', $package );
                return false;
            }

            // Group items by shipping class
            $shipping_class_items = $this->group_items_by_shipping_class( $package['contents'] );

            if ( empty( $shipping_class_items ) ) {
                $this->log_error( 'No items to calculate shipping for' );
                return false;
            }

            // Process each shipping class
            foreach ( $shipping_class_items as $shipping_class_slug => $group_data ) {
                $class_weight = $group_data['total_weight'];
                $class_value  = $group_data['total_value'];

                if ( $class_weight < 0 ) {
                    continue;
                }

                // Handle NO SHIPPING CLASS
                $class_key = $shipping_class_slug === '' ? 'no_class' : $shipping_class_slug;

                $rule_cost = $this->find_applicable_rule_cost(
                    $class_key,
                    $class_weight,
                    $class_value,
                    $destination_country
                );

                if ( $rule_cost !== false && $rule_cost >= 0 ) {
                    $total_cost += $rule_cost;
                    $has_matching_rule = true;
                }
            }

            // Try general rules if no specific rule matches
            if ( ! $has_matching_rule && ! empty( $shipping_class_items ) ) {
                $total_weight = 0;
                $total_value  = 0;
                $has_no_class = false;
                $has_any_class = false;

                foreach ( $shipping_class_items as $slug => $group_data ) {
                    $total_weight += $group_data['total_weight'];
                    $total_value  += $group_data['total_value'];
                    if ( $slug === 'no_class' ) {
                        $has_no_class = true;
                    } else {
                        $has_any_class = true;
                    }
                }

                if ( $total_weight >= 0 ) {
                    if ( $has_any_class && ! $has_no_class ) {
                        $rule_cost = $this->find_applicable_rule_cost( '', $total_weight, $total_value, $destination_country );
                        if ( $rule_cost !== false && $rule_cost >= 0 ) {
                            $total_cost = $rule_cost;
                            $has_matching_rule = true;
                        }
                    }
                }
            }

            if ( $has_matching_rule && $total_cost >= 0 ) {
                $label = ! empty( $this->method_title ) ? $this->method_title : __( 'Shipping', 'erapex-shipping' );

                // Return complete rate data with tax information
                $tax_class = $this->get_tax_class_from_cart();
            
                return array(
                    'id'         => 'erapex_shipping_' . uniqid(),
                    'label'      => $label,
                    'cost'       => $total_cost,
                    'calc_tax'   => 'per_order',
                    'tax_status' => 'taxable', 
                    'tax_class'  => $tax_class,
                );
            }

            return false;

        } catch ( Exception $e ) {
            $this->log_error( 'Calculation error: ' . $e->getMessage(), array( 'trace' => $e->getTraceAsString() ) );
            return false;
        }
    }

    /**
     * Get the appropriate tax class from cart items
     *
     * @since 1.0.0
     * @return string Tax class slug or empty string for standard rate
     */
    private function get_tax_class_from_cart() {
        if ( is_null( WC()->cart ) || WC()->cart->is_empty() ) {
            return '';
        }
    
        $shipping_tax_class = get_option( 'woocommerce_shipping_tax_class', 'inherit' );
    
        if ( $shipping_tax_class !== 'inherit' ) {
            return $shipping_tax_class === '' ? '' : $shipping_tax_class;
        }
    
        foreach ( WC()->cart->get_cart() as $item ) {
            $product = $item['data'];
            if ( $product && is_a( $product, 'WC_Product' ) ) {
                if ( $product->get_tax_status() === 'taxable' ) {
                    return $product->get_tax_class();
                }
            }
        }
    
        return '';
    }

    /**
     * Group cart items by shipping class
     *
     * @param array $cart_contents Cart contents.
     * @return array Grouped items with totals.
     */
    private function group_items_by_shipping_class( $cart_contents ) {
        $groups = array();

        foreach ( $cart_contents as $item_id => $values ) {
            $product  = $values['data'];
            $quantity = $values['quantity'];

            if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
                continue;
            }

            $shipping_class_id   = $product->get_shipping_class_id();
            $shipping_class_slug = 'no_class';

            if ( $shipping_class_id > 0 ) {
                $class = get_term( $shipping_class_id, 'product_shipping_class' );
                if ( $class && ! is_wp_error( $class ) ) {
                    $shipping_class_slug = $class->slug;
                }
            }

            if ( ! isset( $groups[ $shipping_class_slug ] ) ) {
                $groups[ $shipping_class_slug ] = array(
                    'items'        => array(),
                    'total_weight' => 0,
                    'total_value'  => 0,
                );
            }

            $groups[ $shipping_class_slug ]['items'][] = $values;
    
            $weight = 0;
            if ( $product->has_weight() ) {
                $weight = (float) $product->get_weight();
                if ( $weight < 0 ) {
                    $weight = 0;
                }
            }
            $groups[ $shipping_class_slug ]['total_weight'] += $weight * $quantity;

            $price = (float) $product->get_price();
            $groups[ $shipping_class_slug ]['total_value'] += $price * $quantity;
        }

        return $groups;
    }

    /**
     * Find applicable rule cost
     *
     * @param string $shipping_class_slug Shipping class slug.
     * @param float  $weight              Total weight.
     * @param float  $value               Total value.
     * @param string $destination_country Destination country.
     * @param array  &$applied_rules      Reference to store applied rules.
     * @return float|false Rule cost or false if no rule applies.
     */
    private function find_applicable_rule_cost( $shipping_class_slug, $weight, $value, $destination_country, &$applied_rules = array() ) {
        try {
            $matching_rules = array();

            $weight_float = floatval( $weight );
            $value_float = floatval( $value );

            foreach ( $this->rules as $index => $rule ) {

                // Skip disabled rules
                if ( isset( $rule['enabled'] ) && $rule['enabled'] === '0' ) {
                    continue;
                }

                $rule_class = isset( $rule['shipping_class'] ) ? $rule['shipping_class'] : '';

                // Check destination
                if ( $rule['destination'] == 'specific' ) {
                    if ( ! isset( $rule['countries'] ) || ! is_array( $rule['countries'] ) ) {
                        continue;
                    }
                    if ( ! in_array( $destination_country, $rule['countries'] ) ) {
                        continue;
                    }
                }

                // Check shipping class
                if ( $rule_class === '' ) {
                    // ALL SHIPPING CLASSES
                    if ( $shipping_class_slug === 'no_class' ) {
                        continue;
                    }
                } elseif ( $rule_class === 'no_class' ) {
                    // NO SHIPPING CLASS
                    if ( $shipping_class_slug !== 'no_class' ) {
                        continue;
                    }
                } else {
                    // SPECIFIC SHIPPING CLASS
                    if ( $shipping_class_slug !== $rule_class ) {
                        continue;
                    }
                }

                // Check weight range
                $rule_weight_from = isset( $rule['weight_from'] ) ? floatval( $rule['weight_from'] ) : 0;

                if ( $weight_float < $rule_weight_from ) {
                    continue;
                }

                if ( isset( $rule['weight_to'] ) && $rule['weight_to'] !== '' ) {
                    $rule_weight_to = floatval( $rule['weight_to'] );
                    if ( $weight_float >= $rule_weight_to ) {
                        continue;
                    }
                }

                // Check value range
                $rule_value_from = isset( $rule['value_from'] ) ? floatval( $rule['value_from'] ) : 0;

                if ( $value_float < $rule_value_from ) {
                    continue;
                }

                if ( isset( $rule['value_to'] ) && $rule['value_to'] !== '' ) {
                    $rule_value_to = floatval( $rule['value_to'] );
                    if ( $value_float >= $rule_value_to ) {
                        continue;
                    }
                }

                // All checks passed - rule matches
                $rule_cost = $this->calculate_rule_cost( $rule, $weight_float );

                /* translators: %d: Rule number */
                $rule_title = __( 'Rule %d', 'erapex-shipping' );
                
                $matching_rules[] = array(
                    'index'    => $index,
                    'rule'     => $rule,
                    'title'    => $rule['title'] ?? sprintf( $rule_title, $index + 1 ),
                    'cost'     => $rule_cost,
                );
            }

            if ( empty( $matching_rules ) ) {
                return false;
            }

            if ( count( $matching_rules ) === 1 ) {
                $matched_rule = $matching_rules[0];
                $applied_rules[] = array(
                    'index' => $matched_rule['index'],
                    'title' => $matched_rule['title'],
                    'cost'  => $matched_rule['cost'],
                );
                return $matched_rule['cost'];
            }

            $matched_rule = $matching_rules[0];
            $applied_rules[] = array(
                'index'    => $matched_rule['index'],
                'title'    => $matched_rule['title'],
                'cost'     => $matched_rule['cost'],
                'conflict' => true,
            );

            return $matched_rule['cost'];

        } catch ( Exception $e ) {
            $this->log_error( 'Error finding applicable rule cost: ' . $e->getMessage() );
            return false;
        }
    }

    /**
     * Calculate cost for a single rule
     *
     * @param array $rule         Rule data.
     * @param float $total_weight Total weight.
     * @return float Calculated cost.
     */
    private function calculate_rule_cost( $rule, $total_weight ) {
        try {
            switch ( $rule['cost_type'] ) {
                case 'per_weight_unit':
                    return $total_weight * $rule['cost_per_weight'];

                case 'base_plus_per_weight':
                    $base_units = $rule['base_weight_units'] ?? 0;
                    if ( $total_weight <= $base_units ) {
                        return $rule['base_cost'];
                    } else {
                        $additional_weight = $total_weight - $base_units;
                        return $rule['base_cost'] + ( $additional_weight * $rule['additional_per_weight'] );
                    }

                case 'flat':
                default:
                    return $rule['flat_cost'];
            }
        } catch ( Exception $e ) {
            $this->log_error( 'Error calculating rule cost: ' . $e->getMessage() );
            return 0;
        }
    }

    /**
     * Log error message if debugging is enabled
     *
     * @param string $message Error message.
     * @param array  $context Additional context.
     */
    private function log_error( $message, $context = array() ) {
        if ( function_exists( 'erapex_shipping_log' ) ) {
            erapex_shipping_log( $message, 'error', array_merge( array( 'source' => 'calculator' ), $context ) );
        }
    }
}