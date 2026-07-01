<?php
/**
 * Erapex Shipping Conflict Detection
 *
 * Two rules conflict ONLY when ALL of the following conditions overlap:
 * 1. Destinations overlap
 * 2. Shipping classes overlap
 * 3. Weight ranges overlap
 * 4. Value ranges overlap
 *
 * If ANY condition does NOT overlap, the rules do NOT conflict.
 *
 * @package Erapex_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class Erapex_Shipping_Conflict
 *
 * Pure conflict detection logic
 * Can be safely used by multiple components
 */
class Erapex_Shipping_Conflict {

    /**
     * Check if two rules conflict with each other
     *
     * All four conditions must overlap for a conflict to exist.
     *
     * @param array $rule_a First rule data
     * @param array $rule_b Second rule data
     * @return bool True if rules conflict (all conditions overlap)
     */
    public static function rules_conflict( $rule_a, $rule_b ) {

        // Skip disabled rules - unified string format
        $a_disabled = isset( $rule_a['enabled'] ) && $rule_a['enabled'] === '0';
        $b_disabled = isset( $rule_b['enabled'] ) && $rule_b['enabled'] === '0';
    
        if ( $a_disabled || $b_disabled ) {
            return false;
        }

        // Condition 1: Destinations must overlap
        if ( ! self::destinations_overlap( $rule_a, $rule_b ) ) {
            return false;
        }

        // Condition 2: Shipping classes must overlap
        if ( ! self::shipping_classes_overlap( $rule_a, $rule_b ) ) {
            return false;
        }

        // Condition 3: Weight ranges must overlap
        if ( ! self::weight_ranges_overlap( $rule_a, $rule_b ) ) {
            return false;
        }

        // Condition 4: Value ranges must overlap
        if ( ! self::value_ranges_overlap( $rule_a, $rule_b ) ) {
            return false;
        }

        // All four conditions overlap → this is a conflict
        $has_conflict = true;
        
        /**
         * Filter whether rules conflict.
         * Allows extensions to add conflict detection.
         *
         * @param bool  $has_conflict Current conflict result.
         * @param array $rule_a       First rule data.
         * @param array $rule_b       Second rule data.
         */
         return apply_filters( 'erapex_shipping_rules_conflict', $has_conflict, $rule_a, $rule_b ); 
    }

    /**
     * Find all conflicts in a set of rules
     *
     * @param array $rules Array of rule data
     * @return array Conflict data with rule indices and descriptions
     */
    public static function find_all_conflicts( $rules ) {

        $conflicts = array();
        $rule_count = count( $rules );

        for ( $i = 0; $i < $rule_count; $i++ ) {
            for ( $j = $i + 1; $j < $rule_count; $j++ ) {
                if ( self::rules_conflict( $rules[ $i ], $rules[ $j ] ) ) {
                    self::add_conflict( $conflicts, $i, $j, $rules[ $i ], $rules[ $j ] );
                }
            }
        }
    
        return $conflicts;
    }

    /**
     * Check if destinations overlap
     *
     * Business logic:
     * - 'any' vs 'any' → overlap
     * - 'any' vs 'specific' → overlap (any country rule applies to specific country rules)
     * - 'specific' vs 'specific' → overlap only if they share at least one country
     *
     * @param array $rule_a First rule
     * @param array $rule_b Second rule
     * @return bool
     */
    private static function destinations_overlap( $rule_a, $rule_b ) {
        $dest_a = isset( $rule_a['destination'] ) ? $rule_a['destination'] : 'any';
        $dest_b = isset( $rule_b['destination'] ) ? $rule_b['destination'] : 'any';

        // Case 1: Both are 'any' - overlap
        if ( $dest_a === 'any' && $dest_b === 'any' ) {
            return true;
        }

        // Case 2: Both are 'specific' - check for common countries
        if ( $dest_a === 'specific' && $dest_b === 'specific' ) {
            $countries_a = isset( $rule_a['countries'] ) && is_array( $rule_a['countries'] )
                ? array_map( 'strtoupper', $rule_a['countries'] )
                : array();
            $countries_b = isset( $rule_b['countries'] ) && is_array( $rule_b['countries'] )
                ? array_map( 'strtoupper', $rule_b['countries'] )
                : array();

            // If either has no countries, they cannot overlap
            if ( empty( $countries_a ) || empty( $countries_b ) ) {
                return false;
            }

            return ! empty( array_intersect( $countries_a, $countries_b ) );
        }

        // Case 3: One is 'any', one is 'specific' - OVERLAP
        // 'any' includes specific countries, so they overlap
        if ( ( $dest_a === 'any' && $dest_b === 'specific' ) ||
            ( $dest_a === 'specific' && $dest_b === 'any' ) ) {
            return true;
        }

        return false;
    }

    /**
     * Check if shipping classes overlap
     *
     * Business logic (WooCommerce standard):
     * - '' (empty string) = "All Shipping Classes"
     * - 'no_class' = "No Shipping Class"
     * - 'heavy', 'fragile', etc. = specific shipping classes
     *
     * @param array $rule_a First rule
     * @param array $rule_b Second rule
     * @return bool
     */
    private static function shipping_classes_overlap( $rule_a, $rule_b ) {
        $class_a = isset( $rule_a['shipping_class'] ) ? $rule_a['shipping_class'] : '';
        $class_b = isset( $rule_b['shipping_class'] ) ? $rule_b['shipping_class'] : '';

        // Case 1: Both 'all classes' - overlap
        if ( $class_a === '' && $class_b === '' ) {
            return true;
        }

        // Case 2: Both 'no_class' - overlap
        if ( $class_a === 'no_class' && $class_b === 'no_class' ) {
            return true;
        }

        // Case 3: 'all classes' vs 'no_class' - NO overlap
        if ( ( $class_a === '' && $class_b === 'no_class' ) ||
             ( $class_a === 'no_class' && $class_b === '' ) ) {
            return false;
        }

        // Case 4: 'all classes' vs specific class - overlap
        if ( $class_a === '' && $class_b !== '' && $class_b !== 'no_class' ) {
            return true;
        }
        if ( $class_b === '' && $class_a !== '' && $class_a !== 'no_class' ) {
            return true;
        }

        // Case 5: All other cases - only overlap if identical
            return $class_a === $class_b;
    }

    /**
     * Check if weight ranges overlap
     *
     * Two ranges overlap if they share any common weight value.
     * Empty 'weight_to' means unlimited (INF).
     *
     * @param array $rule_a First rule
     * @param array $rule_b Second rule
     * @return bool
     */
    private static function weight_ranges_overlap( $rule_a, $rule_b ) {
        $from_a = isset( $rule_a['weight_from'] ) ? floatval( $rule_a['weight_from'] ) : 0;
        $to_a = isset( $rule_a['weight_to'] ) && $rule_a['weight_to'] !== ''
            ? floatval( $rule_a['weight_to'] )
            : INF;

        $from_b = isset( $rule_b['weight_from'] ) ? floatval( $rule_b['weight_from'] ) : 0;
        $to_b = isset( $rule_b['weight_to'] ) && $rule_b['weight_to'] !== ''
            ? floatval( $rule_b['weight_to'] )
            : INF;

        // No overlap if one range ends before the other starts
        return ! ( $to_a <= $from_b || $to_b <= $from_a );
    }

    /**
     * Check if value ranges overlap
     *
     * Two ranges overlap if they share any common value.
     * Empty 'value_to' means unlimited (INF).
     * If both rules have no value limits, they overlap.
     *
     * @param array $rule_a First rule
     * @param array $rule_b Second rule
     * @return bool
     */
    private static function value_ranges_overlap( $rule_a, $rule_b ) {
        $from_a = isset( $rule_a['value_from'] ) ? floatval( $rule_a['value_from'] ) : 0;
        $to_a = isset( $rule_a['value_to'] ) && $rule_a['value_to'] !== ''
            ? floatval( $rule_a['value_to'] )
            : INF;

        $from_b = isset( $rule_b['value_from'] ) ? floatval( $rule_b['value_from'] ) : 0;
        $to_b = isset( $rule_b['value_to'] ) && $rule_b['value_to'] !== ''
            ? floatval( $rule_b['value_to'] )
            : INF;

        // No overlap if one range ends before the other starts
        // INF handling is automatic because INF > any finite number
        return ! ( $to_a <= $from_b || $to_b <= $from_a );
    }

    /**
     * Add conflict to result array with descriptions
     *
     * @param array &$conflicts Reference to conflicts array
     * @param int   $i          Index of first rule
     * @param int   $j          Index of second rule
     * @param array $rule_i     First rule data
     * @param array $rule_j     Second rule data
     */
    private static function add_conflict( &$conflicts, $i, $j, $rule_i, $rule_j ) {
        // Get title for rule i
        $title_i = isset( $rule_i['title'] ) && ! empty( $rule_i['title'] )
            ? $rule_i['title']
            : sprintf(
                /* translators: %d: Rule number */
                __( 'Rule %d', 'erapex-shipping' ),
                $i + 1
            );

        // Get title for rule j
        $title_j = isset( $rule_j['title'] ) && ! empty( $rule_j['title'] )
            ? $rule_j['title']
            : sprintf(
                /* translators: %d: Rule number */
                __( 'Rule %d', 'erapex-shipping' ),
                $j + 1
            );

        if ( ! isset( $conflicts[ $i ] ) ) {
            $conflicts[ $i ] = array();
        }
        if ( ! isset( $conflicts[ $j ] ) ) {
            $conflicts[ $j ] = array();
        }
        
    // Prepare conflict details for extensions
    $details = array();

    /**
     * Filter conflict details.
     * Allows extensions to add conflict details.
     *
     * @param array $details Conflict details.
     * @param array $rule_i  First rule data.
     * @param array $rule_j  Second rule data.
     */
    $details = apply_filters( 'erapex_shipping_conflict_details', $details, $rule_i, $rule_j );

         // Add conflict for rule i
         /* translators: %s: Name of the conflicting rule */
         $conflict_description_i = sprintf( __( 'Conflicts with "%s"', 'erapex-shipping' ), $title_j );
             $conflicts[ $i ][] = array(
             'index'       => $j,
             'type'        => 'full',
             'severity'    => 'medium',
             'description' => $conflict_description_i,
             'details'     => $details,
         );

         // Add conflict for rule j
         /* translators: %s: Name of the conflicting rule */
         $conflict_description_j = sprintf( __( 'Conflicts with "%s"', 'erapex-shipping' ), $title_i );
         $conflicts[ $j ][] = array(
             'index'       => $i,
             'type'        => 'full',
             'severity'    => 'medium',
             'description' => $conflict_description_j,
             'details'     => $details,
             );
    }

    /**
     * Get human-readable conflict summary
     *
     * @param array $conflicts Conflict data from find_all_conflicts()
     * @return array Simple conflict descriptions
     */
    public static function get_conflict_summary( $conflicts ) {
        $summary = array();

        if ( empty( $conflicts ) || ! is_array( $conflicts ) ) {
            return $summary;
        }

        foreach ( $conflicts as $rule_index => $rule_conflicts ) {
            if ( ! is_array( $rule_conflicts ) ) {
                continue;
            }
            foreach ( $rule_conflicts as $conflict ) {
                if ( isset( $conflict['description'] ) ) {
                    $summary[] = $conflict['description'];
                }
            }
        }

        return array_values( array_unique( $summary ) );
    }
    
    /**
     * Get indices of rules that have conflicts
     *
     * @since 2.0.0
     * @param array $rules Array of rule data.
     * @return array Array of rule indices that are in conflict.
     */
    public static function get_conflicting_indices( $rules ) {
        $conflicts = self::find_all_conflicts( $rules );
        $indices = array();
    
        foreach ( $conflicts as $rule_index => $rule_conflicts ) {
            if ( ! empty( $rule_conflicts ) ) {
                $indices[] = $rule_index;
            }
        }
    
        return array_unique( $indices );
    }
}