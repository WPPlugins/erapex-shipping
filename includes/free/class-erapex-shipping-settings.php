<?php
/**
 * Erapex Shipping Settings - Free VERSION
 * Complete UI with upgrade prompts and feature comparison
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'WC_Settings_Page' ) ) {
    return;
}

class Erapex_Shipping_Settings extends WC_Settings_Page {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->id    = 'erapex_shipping';
        $this->label = __( 'Erapex Shipping', 'erapex-shipping' );

        add_filter( 'woocommerce_get_sections_shipping', array( $this, 'add_section' ), 20 );
        add_action( 'woocommerce_settings_shipping', array( $this, 'output' ), 10 );
    }

    /**
     * Add section to shipping tab
     */
    public function add_section( $sections ) {
        $sections['erapex_shipping_settings'] = __( 'Erapex Shipping', 'erapex-shipping' );
        return $sections;
    }

    /**
     * Output settings
     */
    public function output() {
        global $current_section;

        if ( $current_section !== 'erapex_shipping_settings' ) {
            return;
        }
        
        $extension_content = apply_filters( 'erapex_shipping_extension_settings_page', null );
        if ( $extension_content !== null ) {

            $allowed_html = wp_kses_allowed_html( 'post' );
    
            $allowed_html['input'] = array(
                'type'          => true,
                'id'            => true,
                'name'          => true,
                'value'         => true,
                'placeholder'   => true,
                'class'         => true,
                'style'         => true,
                'checked'       => true,
                'disabled'      => true,
                'readonly'      => true,
                'autocomplete'  => true,
                'spellcheck'    => true,
                'data-*'        => true,
            );
            $allowed_html['button'] = array(
                'type'          => true,
                'id'            => true,
                'name'          => true,
                'class'         => true,
                'style'         => true,
                'disabled'      => true,
                'data-*'        => true,
            );
            $allowed_html['select'] = array(
                'name'          => true,
                'id'            => true,
                'class'         => true,
                'style'         => true,
                'multiple'      => true,
                'data-*'        => true,
            );
            $allowed_html['option'] = array(
                'value'         => true,
                'selected'      => true,
                'class'         => true,
            );
            $allowed_html['textarea'] = array(
                'name'          => true,
                'id'            => true,
                'class'         => true,
                'style'         => true,
                'rows'          => true,
                'cols'          => true,
                'placeholder'   => true,
                'data-*'        => true,
            );
    
            echo wp_kses( $extension_content, $allowed_html );
            return;
        }
        
        wp_enqueue_style(
            'erapex-shipping-admin',
            ERAPEX_SHIPPING_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            ERAPEX_SHIPPING_VERSION
        );

        $this->output_free_version_header();
        $this->output_feature_comparison();
        $this->output_faq_section();
        $this->output_usage_settings();
        $this->output_upgrade_cta();
    }

    /**
     * Output Free version header
     */
    private function output_free_version_header() {
    ?>
    <div class="erapex-status-card">
        <div class="status-icon">🚚</div>
        <div class="status-content">
            <h2><?php esc_html_e( 'Erapex Shipping Free', 'erapex-shipping' ); ?></h2>
            <p><?php esc_html_e( '🚀 Pro: Catch advanced rule conflicts before they cost you • Simulate shipping rates before launch • Save 10+ hours/month', 'erapex-shipping' ); ?></p>

            <div class="feature-badges">
                <span class="feature-badge">
                    <span class="dashicons dashicons-yes"></span> 
                    <?php esc_html_e( 'Advanced Conflict Safety', 'erapex-shipping' ); ?>
                </span>     
                <span class="feature-badge">
                    <span class="dashicons dashicons-yes"></span> 
                    <?php esc_html_e( 'Shipping Simulator', 'erapex-shipping' ); ?>
                </span>                
                <span class="feature-badge">
                    <span class="dashicons dashicons-yes"></span> 
                    <?php esc_html_e( 'Bulk Edit', 'erapex-shipping' ); ?>
                </span>
                <span class="feature-badge">
                    <span class="dashicons dashicons-yes"></span> 
                    <?php esc_html_e( 'CSV Import/Export', 'erapex-shipping' ); ?>
                </span>                
                <span class="feature-badge">
                    <span class="dashicons dashicons-yes"></span> 
                    <?php esc_html_e( 'Volumetric Weight & Extended Conditions', 'erapex-shipping' ); ?>
                </span>
            </div>
        </div>
        <div>
            <a href="https://erapex.com/pricing/" target="_blank" class="button button-primary notice-button">
                <?php esc_html_e( 'Upgrade to Pro', 'erapex-shipping' ); ?>
                &nbsp;&rarr;
            </a>
        </div>
    </div>
    <?php
    }

    /**
     * Output feature comparison
     */
    public function output_feature_comparison() {
        ?>
        <div class="erapex-feature-section">
            <div class="erapex-feature-header">
                <h4><?php esc_html_e( 'Compare Plans', 'erapex-shipping' ); ?></h4>
                <p><?php esc_html_e( 'Choose What\'s Right for Your Business', 'erapex-shipping' ); ?></p>
            </div>

            <div class="erapex-plan-grid">

                <!-- Free Plan -->
                <div class="erapex-plan-card erapex-plan-lite erapex-plan-current-plan">
                    <div class="erapex-plan-header">
                        <h3><?php esc_html_e( 'Free', 'erapex-shipping' ); ?></h3>
                        <div class="erapex-plan-subtitle"><?php esc_html_e( 'Perfect for Getting Started', 'erapex-shipping' ); ?></div>
                        <div class="erapex-plan-price"><?php esc_html_e( 'US$0', 'erapex-shipping' ); ?></div>
                        <div class="erapex-plan-period"><?php esc_html_e( 'forever free', 'erapex-shipping' ); ?></div>
                        <div class="erapex-plan-badge current"><?php esc_html_e( 'Current Plan', 'erapex-shipping' ); ?></div>
                    </div>
                    <div class="erapex-plan-body">
                        <p class="erapex-plan-description">
                            <?php esc_html_e( 'Powerful and easy to use shipping rules', 'erapex-shipping' ); ?>
                        </p>
                        <ul class="erapex-plan-features">
                            <li class="feature-yes">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Weight-based Rules', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Charge by weight, not guesswork', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Value-based Rules', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Free shipping at the right threshold', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Country-based Rules', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Target specific countries', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Three Pricing Models', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Flat, per weight, or base + extra', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Full Shipping Class Support', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Heavy, fragile, oversized — all supported', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Basic Conflict Safety', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Detects weight, value, class & country overlaps', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'JSON Import/Export', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Backup & restore in seconds', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Bulk Actions', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Enable/disable/delete multiple rules', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'No Coding Required', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Intuitive point-and-click interface', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Visual Rule Table', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Edit like a spreadsheet - see all rules at a glance', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Fully Responsive Design', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Works perfectly on desktop, tablet, and mobile', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Unlimited Sites', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Free to use on as many websites as you want', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Community Support', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Documentation & forums', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                        </ul>
                        
                        <!-- Why Free section -->
                        <div class="erapex-value-highlights" style="margin-top: 16px;">
                          <div class="erapex-value-item">
                            <span class="dashicons dashicons-chart-line"></span>
                            <span><strong><?php esc_html_e( 'Cover 90% of scenarios', 'erapex-shipping' ); ?></strong> — <?php esc_html_e( 'Perfect for small stores', 'erapex-shipping' ); ?></span>
                         </div>
                        <div class="erapex-value-item">
                            <span class="dashicons dashicons-yes-alt"></span>
                            <span><strong><?php esc_html_e( 'Core features fully included', 'erapex-shipping' ); ?></strong> — <?php esc_html_e( 'No crippling or hidden fees', 'erapex-shipping' ); ?></span>
                        </div>
                        <div class="erapex-value-item">
                            <span class="dashicons dashicons-update"></span>
                            <span><strong><?php esc_html_e( 'One-click backup & restore', 'erapex-shipping' ); ?></strong> — <?php esc_html_e( 'JSON import/export', 'erapex-shipping' ); ?></span>
                        </div>
                    </div>
                    
                    </div>
                    <div class="erapex-plan-footer">
                        <span class="erapex-plan-current-text"><?php esc_html_e( 'Your Current Plan', 'erapex-shipping' ); ?></span>
                    </div>
                </div>

                <!-- Pro Plan -->
                <div class="erapex-plan-card erapex-plan-pro">
                    <div class="erapex-plan-header">
                        <h3><?php esc_html_e( 'Pro', 'erapex-shipping' ); ?></h3>
                        <div class="erapex-plan-subtitle"><?php esc_html_e( 'For Growing Stores That Need Efficiency', 'erapex-shipping' ); ?></div>
                        <div class="erapex-plan-price"><?php esc_html_e( 'US$79', 'erapex-shipping' ); ?></div>
                        <div class="erapex-plan-period"><?php esc_html_e( 'per year', 'erapex-shipping' ); ?></div>
                    </div>
                    <div class="erapex-plan-body">
                        <p class="erapex-plan-description">
                        <?php esc_html_e( 'Precise and efficient shipping cost engineering', 'erapex-shipping' ); ?>
                        </p>

                        <div class="erapex-value-highlights">
                            <div class="erapex-value-item">
                                <span class="dashicons dashicons-warning"></span>
                                <span><strong><?php esc_html_e( 'Prevent costly mistakes', 'erapex-shipping' ); ?></strong>  — <?php esc_html_e( 'One incorrect shipping charge = $20+', 'erapex-shipping' ); ?></span>
                            </div>
                            <div class="erapex-value-item">
                                <span class="dashicons dashicons-chart-area"></span>
                                <span><strong><?php esc_html_e( 'Test before launch', 'erapex-shipping' ); ?></strong> —  <?php esc_html_e( 'Protect your profit margins', 'erapex-shipping' ); ?></span>
                            </div>
                            <div class="erapex-value-item">
                                <span class="dashicons dashicons-clock"></span>
                                <span><strong><?php esc_html_e( 'Save 10+ hours/month', 'erapex-shipping' ); ?></strong> —  <?php esc_html_e( 'Bulk edit 50 rules in 2 minutes', 'erapex-shipping' ); ?></span>
                            </div>                            
                        </div>

                        <ul class="erapex-plan-features erapex-pro-features">
                            <li class="feature-yes feature-highlight">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Everything in Free', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'All Free features included', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes feature-highlight">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Advanced Conflict Safety', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Detects conflicts in dimensions & extended conditions', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes feature-highlight">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Shipping Simulator', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Test before launch • Avoid $20+ mistakes', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes feature-highlight">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Bulk Edit Rules', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Save 10+ hours/month • 4 hours → 2 minutes', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes feature-highlight">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Duplicate Rules', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Copy existing rules in one click', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>                            
                            <li class="feature-yes feature-highlight">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'CSV Import / Export', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Edit rules in Excel, deploy in seconds', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>                            
                            <li class="feature-yes feature-highlight">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Dimensional Weight Calculation', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Charge by volumetric weight', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes feature-highlight">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Extended Conditions', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Dimensional weight, DIM factor settings, and more', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes feature-highlight">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Bulk Edit Extended Conditions', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Edit conditions to multiple rules at once', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes feature-highlight">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Single Site License', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'Use on one website, transfer anytime', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes feature-highlight">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Priority Email Support', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( '24-48 hour response time', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                        </ul>

                        <div class="erapex-roi-calculator">
                            <h4><?php esc_html_e( '💰 How Pro Pays For Itself', 'erapex-shipping' ); ?></h4>
                            <table class="erapex-roi-table">
                                <tr>
                                    <td><?php esc_html_e( 'Time saved per month:', 'erapex-shipping' ); ?></td>
                                    <td><strong><?php esc_html_e( '10+ hours', 'erapex-shipping' ); ?></strong></td>
                                    <td><?php esc_html_e( '(≈ $300 value)', 'erapex-shipping' ); ?></td>
                                </tr>
                                <tr>
                                    <td><?php esc_html_e( 'Prevented shipping errors:', 'erapex-shipping' ); ?></td>
                                    <td><strong><?php esc_html_e( '~$20 per incident', 'erapex-shipping' ); ?></strong></td>
                                    <td><?php esc_html_e( '(pays for itself in 1 incident)', 'erapex-shipping' ); ?></td>
                                </tr>
                                <tr>
                                    <td><?php esc_html_e( 'Increased conversion:', 'erapex-shipping' ); ?></td>
                                    <td><strong><?php esc_html_e( '5-15%', 'erapex-shipping' ); ?></strong></td>
                                    <td><?php esc_html_e( '(accurate shipping = happier customers)', 'erapex-shipping' ); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    <div class="erapex-plan-footer">
                        <a href="https://erapex.com/pricing/" target="_blank" rel="noopener noreferrer" class="button button-primary button-hero">
                            <?php esc_html_e( 'Upgrade to Pro Now', 'erapex-shipping' ); ?> →
                        </a>
                    </div>
                </div>

                <!-- Enterprise Plan -->
                <div class="erapex-plan-card erapex-plan-enterprise">
                    <div class="erapex-plan-header">
                        <h3><?php esc_html_e( 'Enterprise', 'erapex-shipping' ); ?></h3>
                        <div class="erapex-plan-subtitle"><?php esc_html_e( 'For Multi-warehouse, Agencies & Developers', 'erapex-shipping' ); ?></div>
                        <div class="erapex-plan-price"><?php esc_html_e( 'US$199', 'erapex-shipping' ); ?></div>
                        <div class="erapex-plan-period"><?php esc_html_e( 'per year', 'erapex-shipping' ); ?></div>
                    </div>
                    <div class="erapex-plan-body">
                        <p class="erapex-plan-description">
                           <?php esc_html_e( 'Multi-store shipping management platform', 'erapex-shipping' ); ?>
                        </p>

                        <div class="erapex-value-highlights">
                            <div class="erapex-value-item">
                                <span class="dashicons dashicons-networking"></span>
                                <span>
                                    <strong><?php esc_html_e( 'Multi-warehouse ready', 'erapex-shipping' ); ?></strong> —
                                    <?php esc_html_e( 'Different rules per warehouse location', 'erapex-shipping' ); ?>
                                </span>
                            </div>
                            <div class="erapex-value-item">
                                <span class="dashicons dashicons-groups"></span>
                                <span>
                                    <strong><?php esc_html_e( 'Agency license', 'erapex-shipping' ); ?></strong> —
                                    <?php esc_html_e( 'Manage 5 client sites with one license', 'erapex-shipping' ); ?>
                                </span>
                            </div>
                            <div class="erapex-value-item">
                                <span class="dashicons dashicons-businessman"></span>
                                <span>
                                    <strong><?php esc_html_e( 'Save up to 60%', 'erapex-shipping' ); ?></strong> —
                                    <?php esc_html_e( 'Vs per-site licensing from competitors', 'erapex-shipping' ); ?>
                                </span>
                            </div>
                        </div>

                        <ul class="erapex-plan-features">
                            <li class="feature-yes feature-highlight">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Everything in Pro', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'All Pro features included', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes feature-highlight">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( '5 Site License', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e( 'One license covers 5 websites', 'erapex-shipping' ); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes feature-highlight">
                                <span class="dashicons dashicons-yes"></span>
                                <div class="feature-text">
                                    <strong><?php esc_html_e( 'Bulk Pricing', 'erapex-shipping' ); ?></strong>
                                    <span class="feature-desc"><?php esc_html_e('Buy more, save more, make more', 'erapex-shipping'); ?></span>
                                </div>
                            </li>
                            <li class="feature-yes feature-highlight">
                            <span class="dashicons dashicons-yes"></span>
                            <div class="feature-text">
                                <strong><?php esc_html_e( 'Dedicated Slack Support', 'erapex-shipping' ); ?></strong>
                                <span class="feature-desc"><?php esc_html_e( 'Direct channel to our technical team', 'erapex-shipping' ); ?></span>
                            </div>
                            </li>
                            <li class="feature-yes feature-highlight">
                            <span class="dashicons dashicons-yes"></span>
                            <div class="feature-text">
                                <strong><?php esc_html_e( '24-Hour Priority Response', 'erapex-shipping' ); ?></strong>
                                <span class="feature-desc"><?php esc_html_e( 'Guaranteed response within 24 hours', 'erapex-shipping' ); ?></span>
                            </div>
                            </li>
                        </ul>

                        <div class="erapex-business-use-case">
                            <h4><?php esc_html_e( '📦 Perfect for:', 'erapex-shipping' ); ?></h4>
                            <div class="use-case-grid">
                                <div>
                                    <strong>🏭 <?php esc_html_e( 'Multi-warehouse', 'erapex-shipping' ); ?></strong>
                                    <p><?php esc_html_e( 'Different shipping rules per warehouse location, centralized management.', 'erapex-shipping' ); ?></p>
                                </div>
                                <div>
                                    <strong>🤝 <?php esc_html_e( 'Agencies', 'erapex-shipping' ); ?></strong>
                                    <p><?php esc_html_e( 'One license covers all client sites. Make money vs per-site licensing.', 'erapex-shipping' ); ?></p>
                                </div>
                                <div>
                                    <strong>👨‍💻 <?php esc_html_e( 'Developers', 'erapex-shipping' ); ?></strong>
                                    <p><?php esc_html_e( 'Slack support when you need help.', 'erapex-shipping' ); ?></p>
                                </div>
                                <div>
                                    <strong>🏢 <?php esc_html_e( 'Enterprise', 'erapex-shipping' ); ?></strong>
                                    <p><?php esc_html_e( 'Multiple brands, multiple sites, one simple license.', 'erapex-shipping' ); ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="erapex-roi-calculator">
                            <h4><?php esc_html_e( '💰 See How Much You Save', 'erapex-shipping' ); ?></h4>
                            <table class="erapex-roi-table">
                                <tr>
                                    <td><?php esc_html_e( 'Sites you manage:', 'erapex-shipping' ); ?></td>
                                    <td><input type="number" id="roi-sites" value="5" min="1" max="100" class="erapex-roi-input"></td>
                                </tr>
                                <tr>
                                    <td><?php esc_html_e( 'Pro cost (per site):', 'erapex-shipping' ); ?></td>
                                    <td><strong>$79</strong></td>
                                </tr>
                                <tr>
                                    <td><?php esc_html_e( 'Total if buying Pro:', 'erapex-shipping' ); ?></td>
                                    <td><strong id="roi-pro-total">$395</strong></td>
                                </tr>
                                <tr>
                                    <td><?php esc_html_e( 'Enterprise cost:', 'erapex-shipping' ); ?></td>
                                    <td><strong>$199</strong></td>
                                </tr>
                                <tr class="erapex-roi-total-row">
                                    <td><strong><?php esc_html_e( 'Your annual savings:', 'erapex-shipping' ); ?></strong></td>
                                    <td><strong id="roi-savings" class="erapex-roi-savings">$196</strong></td>
                                </tr>
                            </table>
                            <p class="description" style="margin-top: 10px; text-align: center;">
                                ⚡ <?php esc_html_e( 'Enterprise pays for itself with just 3 sites!', 'erapex-shipping' ); ?>
                            </p>
                        </div>
                    </div>
                    <div class="erapex-plan-footer">
                        <a href="https://erapex.com/pricing/" target="_blank" rel="noopener noreferrer" class="button button-primary button-hero">
                            <?php esc_html_e( 'Learn More', 'erapex-shipping' ); ?> →
                        </a>
                    </div>
                </div>
            </div>

            <div class="erapex-compare-note">
                <p>💡 <strong><?php esc_html_e( 'Pro & Enterprise include:', 'erapex-shipping' ); ?></strong> <?php esc_html_e( 'Free updates, secure license management, and the ability to deactivate/reactivate on different sites.', 'erapex-shipping' ); ?></p>
            </div>
        </div>
        <?php
    }

    /**
     * Output FAQ section
     */
    public function output_faq_section() {
        ?>
        <div class="erapex-faq-section">
            <h4><?php esc_html_e( '❓ Frequently Asked Questions', 'erapex-shipping' ); ?></h4>

            <div class="erapex-faq-grid">

                <div class="erapex-faq-item">
                    <div class="erapex-faq-question">
                        <span class="dashicons dashicons-arrow-right-alt2"></span>
                        <?php esc_html_e( 'What shipping class options are in the Free version?', 'erapex-shipping' ); ?>
                    </div>
                    <div class="erapex-faq-answer">
                        <?php esc_html_e( 'The Free version includes full support for all shipping classes! You can create rules for "All Shipping Classes", "No Shipping Class", or any specific shipping class like Heavy, Fragile, etc. No restrictions.', 'erapex-shipping' ); ?>
                    </div>
                </div>

                <div class="erapex-faq-item">
                    <div class="erapex-faq-question">
                        <span class="dashicons dashicons-arrow-right-alt2"></span>
                        <?php esc_html_e( 'What happens when I upgrade to Pro?', 'erapex-shipping' ); ?>
                    </div>
                    <div class="erapex-faq-answer">
                        <?php esc_html_e( 'Your existing rules remain intact. Simply purchase a license, enter the key, and click "Activate". The Pro version adds new features like bulk edit and shipping simulator, but preserves all your current configurations. No reconfiguration needed!', 'erapex-shipping' ); ?>
                    </div>
                </div>

                <div class="erapex-faq-item">
                    <div class="erapex-faq-question">
                        <span class="dashicons dashicons-arrow-right-alt2"></span>
                        <?php esc_html_e( 'Can I bulk edit destination settings?', 'erapex-shipping' ); ?>
                    </div>
                    <div class="erapex-faq-answer">
                        <?php esc_html_e( 'Yes! Pro users can bulk edit destination settings, changing multiple rules from "Any Country" to specific countries (or vice versa) in one click, and add/remove countries from multiple rules simultaneously.', 'erapex-shipping' ); ?>
                    </div>
                </div>

                <div class="erapex-faq-item">
                    <div class="erapex-faq-question">
                        <span class="dashicons dashicons-arrow-right-alt2"></span>
                        <?php esc_html_e( 'Do I need to reconfigure my rules after upgrading?', 'erapex-shipping' ); ?>
                    </div>
                    <div class="erapex-faq-answer">
                        <?php esc_html_e( 'No! The Pro version is 100% backward compatible. It reads the same rule data and adds new features on top. Upgrade takes 2 minutes (enter license key → activate), and you\'re done.', 'erapex-shipping' ); ?>
                    </div>
                </div>

                <div class="erapex-faq-item">
                    <div class="erapex-faq-question">
                        <span class="dashicons dashicons-arrow-right-alt2"></span>
                        <?php esc_html_e( 'Can I try Pro before buying?', 'erapex-shipping' ); ?>
                    </div>
                    <div class="erapex-faq-answer">
                        <?php esc_html_e( 'Yes! We offer a 14-day money-back guarantee. Purchase Pro, test all features for 14 days, and if you\'re not satisfied, contact us for a full refund. No questions asked.', 'erapex-shipping' ); ?>
                    </div>
                </div>

                <div class="erapex-faq-item">
                    <div class="erapex-faq-question">
                        <span class="dashicons dashicons-arrow-right-alt2"></span>
                        <?php esc_html_e( 'How do I create shipping rules?', 'erapex-shipping' ); ?>
                    </div>
                    <div class="erapex-faq-answer">
                        <?php esc_html_e( 'Go to WooCommerce → Settings → Shipping → Shipping Zones. Add or edit a zone and select "Erapex Shipping" as shipping method. You\'ll see the rules table where you can add and configure rules. Each rule can have its own conditions for weight, value, destination, and shipping class.', 'erapex-shipping' ); ?>
                    </div>
                </div>

                <div class="erapex-faq-item">
                    <div class="erapex-faq-question">
                        <span class="dashicons dashicons-arrow-right-alt2"></span>
                        <?php esc_html_e( 'What payment methods do you accept?', 'erapex-shipping' ); ?>
                    </div>
                    <div class="erapex-faq-answer">
                        <?php esc_html_e( 'We accept all major credit cards (Visa, MasterCard, American Express), Stripe Link, GooglePay, ApplePay, and bank transfers. All payments are processed securely through Stripe.', 'erapex-shipping' ); ?>
                    </div>
                </div>

                <div class="erapex-faq-item">
                    <div class="erapex-faq-question">
                        <span class="dashicons dashicons-arrow-right-alt2"></span>
                        <?php esc_html_e( 'Can I use my license on multiple sites?', 'erapex-shipping' ); ?>
                    </div>
                    <div class="erapex-faq-answer">
                        <?php esc_html_e( 'Pro licenses are for a single site. Enterprise licenses include multi-site support. You can deactivate a license on one site and activate it on another at any time through your account dashboard.', 'erapex-shipping' ); ?>
                    </div>
                </div>

                <div class="erapex-faq-item">
                    <div class="erapex-faq-question">
                        <span class="dashicons dashicons-arrow-right-alt2"></span>
                        <?php esc_html_e( 'What if I need help setting up?', 'erapex-shipping' ); ?>
                    </div>
                    <div class="erapex-faq-answer">
                        <?php esc_html_e( 'Free users can access our documentation and community forum. Pro and Enterprise users get priority email support with 24-48 hour response time. Enterprise users also get dedicated slack support.', 'erapex-shipping' ); ?>
                    </div>
                </div>

                <div class="erapex-faq-item">
                    <div class="erapex-faq-question">
                        <span class="dashicons dashicons-arrow-right-alt2"></span>
                        <?php esc_html_e( 'How do updates work?', 'erapex-shipping' ); ?>
                    </div>
                    <div class="erapex-faq-answer">
                        <?php esc_html_e( 'With an active Pro or Enterprise license, you receive automatic updates directly in your WordPress admin. No need to manually download new versions. Free version updates are available through WordPress.org.', 'erapex-shipping' ); ?>
                    </div>
                </div>
            </div>

            <div class="erapex-faq-cta">
                <p><?php esc_html_e( 'Still have questions?', 'erapex-shipping' ); ?></p>
                <a href="https://wordpress.org/support/plugin/erapex-shipping/" target="_blank" rel="noopener noreferrer" class="button">
                    <?php esc_html_e( 'Contact Support', 'erapex-shipping' ); ?> →
                </a>
            </div>
        </div>
        <?php
    }
    
    /**
     * Data consent settings
     *
     * @since 2.0.0
     * @return void
     */
    public function output_usage_settings() {
       $enabled = get_option( 'erapex_shipping_usage_enabled', 1 );
       ?>
       <div class="erapex-usage-card">
           <div class="erapex-usage-content">
               <h4 class="erapex-usage-title">
                   <?php esc_html_e( '⚡Help Us Improve', 'erapex-shipping' ); ?> </h4>
               <div class="erapex-usage-field">
                   <label class="erapex-usage-checkbox">
                       <input type="checkbox" name="erapex_usage_enabled" value="1" 
                           <?php checked( $enabled, 1 ); ?>>
                       <?php esc_html_e( 'Yes, I\'d like to help make it better.', 'erapex-shipping' ); ?>
                   </label>
                   <p class="erapex-usage-hint">
                       <?php esc_html_e( 'Your privacy matters. No personal data is collected — only anonymous usage data (plugin version, PHP version, WordPress version, and WooCommerce version) to improve the plugin.', 'erapex-shipping' ); ?>
                       <a href="https://erapex.com/privacy-policy/" target="_blank">
                          <?php esc_html_e( 'Learn more →', 'erapex-shipping' );?>
                       </a>
                   </p>
               </div>
               <div class="erapex-usage-actions">
                   <button type="button" id="erapex-save-usage" class="button button-small">
                       <?php esc_html_e( 'Save', 'erapex-shipping' ); ?>
                   </button>
                   <span id="erapex-usage-saved" class="erapex-usage-saved" style="display: none;">
                       ✓ <?php esc_html_e( 'Saved', 'erapex-shipping' ); ?>
                   </span>
               </div>
           </div>
       </div>
       <?php
    }

    /**
     * Output upgrade CTA
     */
    public function output_upgrade_cta() {
        ?>
        <div class="erapex-upgrade-cta">
            <h3><?php esc_html_e( 'Ready to Supercharge Your Shipping?', 'erapex-shipping' ); ?></h3>
            <p><?php esc_html_e( 'Join thousands of stores using Erapex Shipping Pro', 'erapex-shipping' ); ?></p>
            <a href="https://erapex.com/pricing/" target="_blank" class="button button-hero">
                <?php esc_html_e( 'Buy Now', 'erapex-shipping' ); ?> →
            </a>
        </div>
        <?php
    }

}

Erapex_Shipping_Settings::get_instance();