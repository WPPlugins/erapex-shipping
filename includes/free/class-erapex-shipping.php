<?php
/**
 * Main plugin class - Free VERSION
 *
 * Central coordinator for all plugin functionality.
 * Implements singleton pattern for global access.
 *
 * @package Erapex_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class Erapex_Shipping - Free VERSION
 *
 * Main plugin controller - coordinates all components.
 */
class Erapex_Shipping {

    /**
     * Plugin instance - Singleton
     *
     * @var Erapex_Shipping|null
     */
    private static $instance = null;

    /**
     * Plugin ID
     *
     * @var string
     */
    public $id = 'erapex_shipping';

    /**
     * Plugin version
     *
     * @var string
     */
    public $version = ERAPEX_SHIPPING_VERSION;

    /**
     * Admin instance
     *
     * @var Erapex_Shipping_Admin|null
     */
    private $admin = null;

    /**
     * AJAX instance
     *
     * @var Erapex_Shipping_Ajax|null
     */
    private $ajax = null;

    /**
     * Logger instance
     *
     * @var Erapex_Shipping_Logger|null
     */
    private $logger = null;

    /**
     * Feature definitions - Free VERSION ONLY
     *
     * @var array
     */
    private $feature_definitions = array(
        'free' => array(
            'limited_rules'        => true,
            'country_rules'        => true,
            'weight_rules'         => true,
            'value_rules'          => true,
            'shipping_class_basic' => true,
            'pricing_models'       => true,
            'basic_import_export'  => true,
            'bulk_enable_disable'  => true,
            'bulk_delete'          => true,
            'conflict_detection'   => true,
        )
    );

    /**
     * Get singleton instance
     *
     * @return Erapex_Shipping
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor - Private for singleton
     */
    private function __construct() {
        $this->init_hooks();
        $this->init_components();
    }

    /**
     * Initialize all hooks
     */
    private function init_hooks() {
        add_filter( 'woocommerce_shipping_methods', array( $this, 'register_shipping_method' ) );
        add_filter( 'plugin_action_links_' . ERAPEX_SHIPPING_PLUGIN_BASENAME, array( $this, 'add_plugin_action_links' ) );
        add_filter( 'plugin_row_meta', array( $this, 'add_plugin_row_meta' ), 10, 2 );
        add_action( 'admin_notices', array( $this, 'admin_notices' ) );

        // Register AJAX handlers
        add_action( 'wp_ajax_erapex_dismiss_notice', array( $this, 'ajax_dismiss_notice' ) );
    }

    /**
     * Initialize components
     */
    private function init_components() {
        // Initialize logger
        if ( class_exists( 'Erapex_Shipping_Logger' ) ) {
            $this->logger = new Erapex_Shipping_Logger();
        }

        // Initialize admin functionality
        if ( is_admin() && class_exists( 'Erapex_Shipping_Admin' ) ) {
            $this->admin = new Erapex_Shipping_Admin();
        }

        // Initialize AJAX handlers
        if ( class_exists( 'Erapex_Shipping_Ajax' ) ) {
            $this->ajax = new Erapex_Shipping_Ajax();
        }
    }

    /**
     * Register shipping method with WooCommerce
     *
     * @param array $methods Existing shipping methods.
     * @return array Modified shipping methods.
     */
    public function register_shipping_method( $methods ) {
        $methods[ $this->id ] = 'ERAPEX_Shipping_Method';
        return $methods;
    }

    /**
     * Check if a specific feature is available
     *
     * All features are fully available in the free version.
     *
     * @param string $feature Feature name.
     * @return bool Always true
     */
    public function can_use_feature( $feature ) {
        // All features are fully available in the free version
        return true;
    }

    /**
     * Unified feature access check
     * 
     * All features are accessible in the free version.
     * 
     * @param string $feature Feature key.
     * @return bool Always true
     */
    public function can_access( $feature ) {
        // All features are fully accessible in the free version
        return true;
    }

    /**
     * Get feature data for frontend (Free version only)
     *
     * @return array Feature data
     */
    public function get_feature_data() {
        $data = array();

        // Only include free features
        foreach ( $this->feature_definitions['free'] as $feature => $config ) {
            $data[ $feature ] = array(
                'accessible' => true,
                'level' => 'free',
                'label' => is_array( $config ) ? $config['label'] : ucwords( str_replace( '_', ' ', $feature ) ),
            );
        }

        return $data;
    }

    /**
     * Get feature definitions
     *
     * @return array Feature definitions (free only)
     */
    public function get_feature_definitions() {
        return $this->feature_definitions;
    }

    /**
     * Get feature status for frontend
     *
     * All features are accessible in the free version.
     *
     * @return array Feature status array with all features marked accessible
     */
    public function get_feature_status() {
        $status = array();

        // Define features with their required levels
        $features = array(
            'conflict_detection'     => 'free',
            'specific_shipping_class' => 'free', 
        );

        foreach ( $features as $feature => $required_level ) {
            $status[ $feature ] = array(
                'accessible'     => true,
                'required_level' => $required_level,
                'label'          => ucwords( str_replace( '_', ' ', $feature ) ),
            );
        }

        return $status;
    }

    /**
     * Add settings link to plugin action links
     *
     * @param array $links Existing plugin action links.
     * @return array Modified plugin action links.
     */
    public function add_plugin_action_links( $links ) {
        $settings_url = admin_url( 'admin.php?page=wc-settings&tab=shipping' );

        $action_links = array(
            'settings' => sprintf(
                '<a href="%s">%s</a>',
                esc_url( $settings_url ),
                esc_html__( 'Shipping Zones', 'erapex-shipping' )
            ),
        );

        $action_links['upgrade'] = sprintf(
            '<a href="%s" target="_blank" rel="noopener" style="color:#46b450;font-weight:bold;">%s</a>',
            esc_url( 'https://erapex.com/pricing/' ),
            esc_html__( 'Upgrade to Pro', 'erapex-shipping' )
        );

        return array_merge( $action_links, $links );
    }

    /**
     * Add row meta links to plugin description
     *
     * @param array  $links Existing row meta links.
     * @param string $file  Plugin file.
     * @return array Modified links.
     */
    public function add_plugin_row_meta( $links, $file ) {
        if ( ERAPEX_SHIPPING_PLUGIN_BASENAME !== $file ) {
            return $links;
        }

        $row_meta = array(
            'support' => sprintf(
                '<a href="%s" target="_blank" rel="noopener">%s</a>',
                esc_url( 'https://wordpress.org/support/plugin/erapex-shipping/' ),
                esc_html__( 'Community Support', 'erapex-shipping' )
            ),
            'upgrade' => sprintf(
                '<a href="%s" target="_blank" rel="noopener" style="color:#2271b1;font-weight:bold;">%s</a>',
                esc_url( 'https://erapex.com/pricing/' ),
                '&#10024 ' . esc_html__( 'Upgrade to Pro', 'erapex-shipping' )
            ),
        );

        return array_merge( $links, $row_meta );
    }

    /**
     * Display admin notices
     */
    public function admin_notices() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }
        
        // Allow add-ons to disable marketing notices
        if ( apply_filters( 'erapex_shipping_show_marketing', true ) === false ) {
            return;
        }

        $screen = get_current_screen();
        if ( ! $screen || ! is_object( $screen ) || ! isset( $screen->id ) ) {
            return;
        }

        // Hide global notice on pages that already have banners
        if ( $screen->id === 'woocommerce_page_wc-settings' ) {
            // Get section and instance_id from request - properly sanitized
            // phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            $section = isset( $_GET['section'] ) ? sanitize_text_field( wp_unslash( $_GET['section'] ) ) : '';
            $instance_id = isset( $_GET['instance_id'] ) ? intval( $_GET['instance_id'] ) : 0;
            // phpcs:enable
        
            // Hide on settings page OR rules management page
            if ( $section === 'erapex_shipping_settings' || $instance_id > 0 ) {
                return;
            }
        }

        $user_id           = get_current_user_id();
        $dismissed_notices = get_user_meta( $user_id, 'erapex_shipping_dismissed_notices', true );
        if ( ! is_array( $dismissed_notices ) ) {
            $dismissed_notices = array();
        }

        // Show marketing notices for Free version
        $this->maybe_show_marketing_notices( $screen, $dismissed_notices );
    }

    /**
     * Maybe show marketing notices based on screen
     *
     * @param WP_Screen $screen            Current screen.
     * @param array     $dismissed_notices Already dismissed notices.
     */
    private function maybe_show_marketing_notices( $screen, $dismissed_notices ) {
        // Check if notice is permanently dismissed
        if ( in_array( 'upgrade_marketing', $dismissed_notices, true ) ) {
                return;
        }
    
        // Check if notice is temporarily hidden (time-based)
        $user_id = get_current_user_id();
        $hidden_until = get_user_meta( $user_id, 'erapex_marketing_hidden_until', true );
        if ( $hidden_until && time() < $hidden_until ) {
            return;
        }
    
        // Show on relevant pages
        $show_on_pages = array( 'dashboard', 'plugins', 'woocommerce_page_wc-settings', 'woocommerce_page_wc-admin' );
        if ( ! in_array( $screen->id, $show_on_pages, true ) ) {
            return;
        }
    
        // Generate nonce for AJAX request
        $nonce = wp_create_nonce( 'erapex_dismiss_notice' );
        $ajax_url = admin_url( 'admin-ajax.php' );
    
        ?>
        <div class="notice notice-info is-dismissible erapex-shipping-notice" 
             data-notice="upgrade_marketing" 
             data-nonce="<?php echo esc_attr( $nonce ); ?>"
             data-ajaxurl="<?php echo esc_url( $ajax_url ); ?>">
            <div class="notice-container">
                <div class="notice-icon-wrapper">ðŸšš</div>
                <div class="notice-content">
                    <strong class="notice-title"><?php esc_html_e( 'Erapex Shipping', 'erapex-shipping' ); ?></strong>
                    <span class="notice-text"><?php esc_html_e( 'ðŸš€ Pro: Catch advanced rule conflicts before they cost you â€¢ Simulate shipping rates before launch â€¢ Save 10+ hours/month', 'erapex-shipping' ); ?></span>
                </div>
                <div class="notice-actions">
                    <a href="https://erapex.com/pricing/" target="_blank" rel="noopener noreferrer" class="button button-primary notice-button">
                        <?php esc_html_e( 'Upgrade to Pro', 'erapex-shipping' ); ?>&nbsp;&rarr;
                    </a>
                </div>
            </div>
        </div>
    <script type="text/javascript">
    (function() {
        function bindDismissEvent(notice) {
            var dismissBtn = notice.querySelector('.notice-dismiss');
            if (!dismissBtn) return false;
        
            if (dismissBtn.getAttribute('data-erapex-bound') === 'true') return true;
            var newBtn = dismissBtn.cloneNode(true);
            dismissBtn.parentNode.replaceChild(newBtn, dismissBtn);
        
            newBtn.setAttribute('data-erapex-bound', 'true');
        
            newBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
            
                var noticeId = notice.getAttribute('data-notice');
                var nonce = notice.getAttribute('data-nonce');
                var ajaxUrl = notice.getAttribute('data-ajaxurl');
            
                if (noticeId && nonce && ajaxUrl) {
                    var xhr = new XMLHttpRequest();
                    xhr.open('POST', ajaxUrl, true);
                    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                    xhr.send('action=erapex_dismiss_notice&nonce=' + encodeURIComponent(nonce) + '&notice_id=' + encodeURIComponent(noticeId));
                    notice.style.display = 'none';
                }
                return false;
            });
        
            return true;
        }
    
        function init() {
            var notice = document.querySelector('.erapex-shipping-notice');
            if (!notice) return;
            if (bindDismissEvent(notice)) return;
            var observer = new MutationObserver(function(mutations) {
                if (bindDismissEvent(notice)) {
                    observer.disconnect();
                }
            });
        
            observer.observe(notice, { childList: true, subtree: true });
            setTimeout(function() {
                observer.disconnect();
            }, 5000);
        }
    
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }
    })();
    </script>
    <?php
    }

    /**
     * AJAX handler for notice dismissal
     */
    public function ajax_dismiss_notice() {
        try {
            // phpcs:disable WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
            // phpcs:enable
            if ( ! wp_verify_nonce( $nonce, 'erapex_dismiss_notice' ) ) {
                wp_send_json_error( array( 'message' => __( 'Security check failed.', 'erapex-shipping' ) ) );
                return;
            }
    
            if ( ! current_user_can( 'manage_woocommerce' ) ) {
                wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'erapex-shipping' ) ) );
                return;
            }

            $notice_id = '';
            // phpcs:disable WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            if ( isset( $_POST['notice_id'] ) ) {
                $notice_id = sanitize_text_field( wp_unslash( $_POST['notice_id'] ) );
            }
            // phpcs:enable

            if ( ! empty( $notice_id ) ) {
                $user_id = get_current_user_id();
            
                // Check if this is a marketing notice
                if ( $notice_id === 'upgrade_marketing' ) {
                    $duration = ERAPEX_MARKETING_NOTICE_DURATION;
                    $hidden_until = time() + $duration;
                    update_user_meta( $user_id, 'erapex_marketing_hidden_until', $hidden_until );
                } else {
                    // For other notices, permanent dismissal
                    $dismissed_notices = get_user_meta( $user_id, 'erapex_shipping_dismissed_notices', true );
                    if ( ! is_array( $dismissed_notices ) ) {
                        $dismissed_notices = array();
                    }
                    if ( ! in_array( $notice_id, $dismissed_notices, true ) ) {
                        $dismissed_notices[] = $notice_id;
                        update_user_meta( $user_id, 'erapex_shipping_dismissed_notices', $dismissed_notices );
                    }
                }

                wp_send_json_success();
            }

            wp_send_json_error( array( 'message' => __( 'Invalid notice ID.', 'erapex-shipping' ) ) );
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'message' => __( 'An error occurred: ', 'erapex-shipping' ) . $e->getMessage() ) );
        }
    }

    /**
     * Log error message
     *
     * @param string $message Error message.
     */
    private function log_error( $message ) {
        if ( $this->logger ) {
            $this->logger->error( $message );
        } elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log( 'Erapex Shipping: ' . $message );
        }
    }
}