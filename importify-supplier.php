<?php
/**
 * Plugin Name: Importify B2B Supplier Sync
 * Description: Sync and export unlimited products directly to B2B Merchants on WooCommerce and Shopify in real-time.
 * Version: 2.0.1
 * Author: Importify
 * Author URI: https://importify.co.za
 * License: GPL v2 or later
 * Text Domain: importify-b2b-supplier-sync
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// Define plugin constants
define('IMPORTIFY_SUPPLIER_VERSION', '2.0.1');
define('IMPORTIFY_SUPPLIER_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('IMPORTIFY_SUPPLIER_PLUGIN_URL', plugin_dir_url(__FILE__));

// Woocommerce Compatibility for HPOS
add_action( 'before_woocommerce_init', function() {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

// Include required files
require_once IMPORTIFY_SUPPLIER_PLUGIN_DIR . 'includes/class-settings.php';
require_once IMPORTIFY_SUPPLIER_PLUGIN_DIR . 'includes/class-api-client.php';
require_once IMPORTIFY_SUPPLIER_PLUGIN_DIR . 'includes/class-product-selector.php';
require_once IMPORTIFY_SUPPLIER_PLUGIN_DIR . 'includes/class-export-manager.php';
require_once IMPORTIFY_SUPPLIER_PLUGIN_DIR . 'includes/class-taxonomy-manager.php';
require_once IMPORTIFY_SUPPLIER_PLUGIN_DIR . 'includes/class-rest-api.php';
require_once IMPORTIFY_SUPPLIER_PLUGIN_DIR . 'includes/class-admin-ajax.php';
//require_once IMPORTIFY_SUPPLIER_PLUGIN_DIR . 'includes/product-migration-handler.php';

// Initialize the plugin
class Importify_Supplier {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Check if WooCommerce is active
        if (!$this->is_woocommerce_active()) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
            return;
        }
        
        // Initialize classes
        Importify_Supplier_Settings::init();
        Importify_Supplier_Product_Selector::init();
        Importify_Supplier_Export_Manager::init();
        Importify_Supplier_Taxonomy_Manager::init();
        Importify_Supplier_REST_API::init();
        
        // Add admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));
        
        // Enqueue admin scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        
        // AJAX handlers
        add_action('wp_ajax_importify_save_settings', array($this, 'ajax_save_settings'));
        add_action('wp_ajax_importify_clear_settings', array($this, 'ajax_clear_settings'));
        add_action('wp_ajax_importify_sync_token', array($this, 'ajax_sync_token'));
        add_action('wp_ajax_importify_test_connection', array($this, 'ajax_test_connection'));
        add_action('wp_ajax_importify_refresh_products', array($this, 'ajax_refresh_products'));
        add_action('wp_ajax_importify_save_product_selection', array($this, 'ajax_save_product_selection'));
        // DEPRECATED: ajax_sync_products - use Product Selector instead
        // add_action('wp_ajax_importify_sync_products', array($this, 'ajax_sync_products'));
        add_action('wp_ajax_importify_get_stats', array($this, 'ajax_get_stats'));
        add_action('wp_ajax_importify_get_connections', array($this, 'ajax_get_connections'));
        add_action('wp_ajax_importify_regenerate_token', array($this, 'ajax_regenerate_token'));
        
        // Add settings link on plugins page
        add_filter('plugin_action_links_' . plugin_basename(__FILE__), array($this, 'add_settings_link'));
    }
    
    public function is_woocommerce_active() {
        return in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')));
    }
    
    public function woocommerce_missing_notice() {
        ?>
        <div class="notice notice-error">
            <p><?php esc_html_e('Importify B2B Supplier Sync requires WooCommerce to be installed and active.', 'importify-b2b-supplier-sync'); ?></p>
        </div>
        <?php
    }
    
    
    public function add_admin_menu() {
        add_menu_page(
            __('Importify B2B Supplier Sync', 'importify-b2b-supplier-sync'),
            __('Importify B2B', 'importify-b2b-supplier-sync'),
            'manage_woocommerce', 'importify-supplier',
            array($this, 'render_dashboard_page'),
            'dashicons-share-alt',
            56
        );
        
        // Dashboard
        add_submenu_page(
            'importify-supplier',
            __('Dashboard', 'importify-b2b-supplier-sync'),
            __('Dashboard', 'importify-b2b-supplier-sync'),
            'manage_woocommerce', 'importify-supplier');
        
        // Products
        add_submenu_page(
            'importify-supplier',
            __('Products', 'importify-b2b-supplier-sync'),
            __('Products', 'importify-b2b-supplier-sync'),
            'manage_woocommerce',
            'importify-products',
            array($this, 'render_products_page')
        );
        
        // Product Migration (Shopify to WooCommerce)
        // add_submenu_page(
        //     'importify-supplier',
        //     __('Product Migration', 'importify-b2b-supplier-sync'),
        //     __('Product Migration', 'importify-b2b-supplier-sync'),
        //     'manage_woocommerce',
        //    'importify_product_migration',
        //    array($this, 'render_product_migration_page')
        // );

        // Product Distribution
        add_submenu_page(
            'importify-supplier',
            __('Product Distribution', 'importify-b2b-supplier-sync'),
            __('Product Distribution', 'importify-b2b-supplier-sync'),
            'manage_woocommerce',
            'importify-taxonomy-selection',
            array($this, 'render_taxonomy_selection_page')
        );

        // Marketplace 
        add_submenu_page(
            'importify-supplier',
            __('Marketplace', 'importify-b2b-supplier-sync'),
            __('Marketplace', 'importify-b2b-supplier-sync'),
            'manage_woocommerce',
            'importify-marketplace',
            array($this, 'render_marketplace_page')
        );

        // Export Your Products
        add_submenu_page(
            'importify-supplier',
            __('Export Your Products', 'importify-b2b-supplier-sync'),
            __('Export Your Products', 'importify-b2b-supplier-sync'),
            'manage_woocommerce',
            'importify-supplier-connections',
            array($this, 'render_connections_page')
        );

        // Bulk Editing
        add_submenu_page(
            'importify-supplier',
            __('Bulk Editing', 'importify-b2b-supplier-sync'),
            __('Bulk Editing', 'importify-b2b-supplier-sync'),
            'manage_woocommerce',
            'importify-bulk-editing',
            array($this, 'render_bulk_editing_page')
        );
        
        // Settings
        add_submenu_page(
            'importify-supplier',
            __('Settings', 'importify-b2b-supplier-sync'),
            __('Settings', 'importify-b2b-supplier-sync'),
            'manage_woocommerce',
            'importify-settings',
            array($this, 'render_settings_page')
        );

        // Help Center
        //add_submenu_page(
        //    'importify-supplier',
        //    __('Help Center', 'importify-b2b-supplier-sync'),
        //    __('Help Center', 'importify-b2b-supplier-sync'),
        //    'manage_woocommerce',
        //    'importify-help-center',
        //    array($this, 'render_help_center_page')
        //);
        
        // Upgrade - only show for non-premium users
        if (!Importify_Supplier_Settings::is_premium()) {
            add_submenu_page(
                'importify-supplier',
                __('Upgrade', 'importify-b2b-supplier-sync'),
                '<span style="color: #f59e0b; font-weight: bold;">⭐ Upgrade</span>',
                'manage_woocommerce',
                'importify-supplier-upgrade',
                array($this, 'render_upgrade_page')
            );
        }
    }
    
    
    public function enqueue_admin_assets($hook) {
        // Only load on our plugin pages
        if (strpos($hook, 'importify') === false) {
            return;
        }
        
        // 1. Bundled third-party assets (no remote CDN loading)
        wp_enqueue_style(
            'font-awesome',
            IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/vendor/fontawesome/css/all.min.css',
            array(),
            '6.4.0'
        );
        wp_enqueue_style(
            'tailwind-css',
            IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/vendor/tailwind/tailwind.min.css',
            array(),
            '2.2.19'
        );
        
        // 2. Plugin Specific Assets
        $handle = 'importify-supplier-admin';

        wp_enqueue_style(
            $handle,
            IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            IMPORTIFY_SUPPLIER_VERSION
        );

        wp_enqueue_script(
            $handle,
            IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            IMPORTIFY_SUPPLIER_VERSION,
            true
        );
        
        // Auto-sync tokens if missing (before localization)
        $account_api_token = Importify_Supplier_Settings::get('api_token', '');
        $supplier_api_endpoint = Importify_Supplier_Settings::get('supplier_api_endpoint', '');
        $supplier_id = Importify_Supplier_Settings::get('supplier_id', '');
        
        // Debug: Log current token state
        error_log("Importify Debug: account_api_token=" . (!empty($account_api_token) ? substr($account_api_token, 0, 20) . '...' : 'EMPTY'));
        error_log("Importify Debug: supplier_api_endpoint=" . (!empty($supplier_api_endpoint) ? $supplier_api_endpoint : 'EMPTY'));
        error_log("Importify Debug: supplier_id=" . $supplier_id);
        
        if (!empty($account_api_token) && (empty($supplier_api_endpoint) || empty($supplier_id))) {
            error_log("Importify: Attempting to auto-sync tokens...");
            $validation_result = Importify_Supplier_API_Client::validate_account_token($account_api_token);
            if ($validation_result['success']) {
                if (isset($validation_result['data']['supplier_id']) && !empty($validation_result['data']['supplier_id'])) {
                    $supplier_id = $validation_result['data']['supplier_id'];
                    Importify_Supplier_Settings::set('supplier_id', $supplier_id);
                }
                if (isset($validation_result['data']['supplier_api_endpoint']) && !empty($validation_result['data']['supplier_api_endpoint'])) {
                    $supplier_api_endpoint = $validation_result['data']['supplier_api_endpoint'];
                    Importify_Supplier_Settings::set('supplier_api_endpoint', $supplier_api_endpoint);
                }
                error_log("Importify: Auto-synced supplier tokens on page load");
            } else {
                error_log("Importify: Auto-sync failed - " . ($validation_result['error'] ?? 'Unknown error'));
            }
        }
        
        // Localize script with data
        wp_localize_script('importify-supplier-admin', 'importifySupplier', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('importify_supplier_nonce'),
            'apiUrl' => Importify_Supplier_Settings::get('api_url', 'https://importify.co.za/api'),
            'djangoBaseUrl' => preg_replace('#/api/?$#', '', Importify_Supplier_Settings::get('api_url', 'https://importify.co.za/api')),
            'restApiUrl' => rtrim(Importify_Supplier_Settings::get('api_url', 'https://importify.co.za/api'), '/') . '/v2/public/',
            'apiToken' => $account_api_token,
            'supplierId' => $supplier_id,
            'supplierApiEndpoint' => $supplier_api_endpoint,
            'currentCurrency' => Importify_Supplier_Settings::get('currency', '')
        ));

        // Page-specific assets extracted from admin PHP files.
        if (strpos($hook, 'importify-products') !== false) {
            wp_enqueue_style(
                'importify-supplier-products-admin',
                IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/css/products-admin.css',
                array($handle),
                IMPORTIFY_SUPPLIER_VERSION
            );
            wp_enqueue_script(
                'importify-supplier-products-admin',
                IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/js/products-admin.js',
                array('jquery', $handle),
                IMPORTIFY_SUPPLIER_VERSION,
                true
            );
        }

        if (strpos($hook, 'importify-bulk-editing') !== false) {
            wp_enqueue_style(
                'importify-supplier-bulk-editing-admin',
                IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/css/bulk-editing-admin.css',
                array($handle),
                IMPORTIFY_SUPPLIER_VERSION
            );
            wp_enqueue_script(
                'importify-supplier-bulk-editing-admin',
                IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/js/bulk-editing-admin.js',
                array('jquery', $handle),
                IMPORTIFY_SUPPLIER_VERSION,
                true
            );
        }

        if ($hook === 'toplevel_page_importify-supplier') {
            wp_enqueue_style(
                'importify-supplier-dashboard-admin',
                IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/css/dashboard-admin.css',
                array($handle),
                IMPORTIFY_SUPPLIER_VERSION
            );
            wp_enqueue_script(
                'importify-supplier-dashboard-admin',
                IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/js/dashboard-admin.js',
                array('jquery', $handle),
                IMPORTIFY_SUPPLIER_VERSION,
                true
            );
        }

        if (strpos($hook, 'importify-taxonomy-selection') !== false) {
            wp_enqueue_script(
                'importify-supplier-taxonomy-selection-admin',
                IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/js/taxonomy-selection-admin.js',
                array('jquery', $handle),
                IMPORTIFY_SUPPLIER_VERSION,
                true
            );
        }

        if (strpos($hook, 'importify-supplier-upgrade') !== false) {
            wp_enqueue_style(
                'importify-supplier-upgrade-admin',
                IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/css/upgrade-admin.css',
                array($handle),
                IMPORTIFY_SUPPLIER_VERSION
            );
        }

        if (strpos($hook, 'importify-marketplace') !== false) {
            wp_enqueue_style(
                'importify-supplier-marketplace-admin',
                IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/css/marketplace-admin.css',
                array($handle),
                IMPORTIFY_SUPPLIER_VERSION
            );
            wp_enqueue_script(
                'importify-supplier-marketplace-admin',
                IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/js/marketplace-admin.js',
                array('jquery', $handle),
                IMPORTIFY_SUPPLIER_VERSION,
                true
            );
        }

        if (strpos($hook, 'importify-settings') !== false) {
            wp_enqueue_script(
                'importify-supplier-settings-admin',
                IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/js/settings-admin.js',
                array('jquery', $handle),
                IMPORTIFY_SUPPLIER_VERSION,
                true
            );
        }

        if (strpos($hook, 'importify-supplier-connections') !== false) {
            wp_enqueue_style(
                'importify-supplier-export-connections-admin',
                IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/css/export-connections-admin.css',
                array($handle),
                IMPORTIFY_SUPPLIER_VERSION
            );
            wp_enqueue_script(
                'importify-supplier-export-connections-admin',
                IMPORTIFY_SUPPLIER_PLUGIN_URL . 'assets/js/export-connections-admin.js',
                array('jquery', $handle),
                IMPORTIFY_SUPPLIER_VERSION,
                true
            );
        }
    }
    
    public function add_settings_link($links) {
        $settings_link = '<a href="' . esc_url(admin_url('admin.php?page=importify-settings')) . '">' . esc_html__('Settings', 'importify-b2b-supplier-sync') . '</a>';
        array_unshift($links, $settings_link);
        return $links;
    }
    
    public function render_dashboard_page() {
        include IMPORTIFY_SUPPLIER_PLUGIN_DIR . 'admin/dashboard.php';
    }
    
    public function render_products_page() {
        include IMPORTIFY_SUPPLIER_PLUGIN_DIR . 'admin/products.php';
    }
    
    // public function render_product_migration_page() {
    //    include IMPORTIFY_SUPPLIER_PLUGIN_DIR . 'admin/product-migration.php';
    // }
    
    public function render_settings_page() {
        include IMPORTIFY_SUPPLIER_PLUGIN_DIR . 'admin/settings.php';
    }
    
    public function render_taxonomy_selection_page() {
        include IMPORTIFY_SUPPLIER_PLUGIN_DIR . 'admin/taxonomy-selection.php';
    }
    
    public function render_connections_page() {
        include IMPORTIFY_SUPPLIER_PLUGIN_DIR . 'admin/export-connections.php';
    }

    // Upgrade page
    public function render_upgrade_page() {
        include IMPORTIFY_SUPPLIER_PLUGIN_DIR . 'admin/upgrade.php';
    }

    // Marketplace Page
    public function render_marketplace_page() {
        include IMPORTIFY_SUPPLIER_PLUGIN_DIR . 'admin/marketplace.php';
    }

    // Help Center Page
    //public function render_help_center_page() {
    //    include IMPORTIFY_SUPPLIER_PLUGIN_DIR . 'admin/helpcenter.php';
    //}

    // Bulk Editing Page
    public function render_bulk_editing_page() {
        include IMPORTIFY_SUPPLIER_PLUGIN_DIR . 'admin/bulk_editing.php';
    }
    

    
    // AJAX Handlers
    
    public function ajax_save_settings() {
        try {
            check_ajax_referer('importify_supplier_nonce', 'nonce');
            
            if (!current_user_can('manage_woocommerce')) {
                wp_send_json_error('Unauthorized');
                return;
            }
            
            $fields = array('api_url', 'api_token', 'supplier_id', 'username', 'email', 'business_name', 'account_type', 'supplier_api_endpoint', 'is_premium');
            
            foreach ($fields as $field) {
                if (isset($_POST[$field])) {
                    Importify_Supplier_Settings::set($field, sanitize_text_field($_POST[$field]));
                }
            }
            
            wp_send_json_success('Settings saved');
        } catch (Exception $e) {
            wp_send_json_error('Error saving settings: ' . $e->getMessage());
        }
    }
    
    public function ajax_clear_settings() {
        try {
            check_ajax_referer('importify_supplier_nonce', 'nonce');
            
            if (!current_user_can('manage_woocommerce')) {
                wp_send_json_error('Unauthorized');
                return;
            }
            
            // Clear all supplier-related settings
            $fields = array('api_token', 'supplier_id', 'username', 'email', 'business_name', 'account_type', 'supplier_api_endpoint', 'is_premium');
            $old_supplier_id = Importify_Supplier_Settings::get('supplier_id');
            foreach ($fields as $field) {
                delete_option('importify_supplier_' . $field);
            }
            // Clear synced products for previous supplier
            if ($old_supplier_id) {
                delete_option('importify_synced_products_' . $old_supplier_id);
            }
            wp_send_json_success('Settings cleared');
        } catch (Exception $e) {
            wp_send_json_error('Error clearing settings: ' . $e->getMessage());
        }
    }
    
    public function ajax_sync_token() {
        try {
            check_ajax_referer('importify_supplier_nonce', 'nonce');
            
            if (!current_user_can('manage_woocommerce')) {
                wp_send_json_error('Unauthorized');
                return;
            }
            
            $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
            
            if (!$supplier_id) {
                wp_send_json_error('Supplier ID required');
                return;
            }
            
            // Get the stored API token
            $api_token = Importify_Supplier_Settings::get('api_token');
            $api_url = Importify_Supplier_Settings::get('api_url', 'https://importify.co.za/api');
            
            if (!$api_token) {
                wp_send_json_error('API token not configured');
                return;
            }
            
            // Verify token with backend to get updated sync stats
            $response = wp_remote_post(
                $api_url . '/auth/verify-token/',
                array(
                    'method' => 'POST',
                    'headers' => array(
                        'Content-Type' => 'application/json',
                    ),
                    'body' => wp_json_encode(array(
                        'token' => $api_token
                    )),
                    'timeout' => 10,
                )
            );
            
            if (is_wp_error($response)) {
                wp_send_json_error('Failed to sync token: ' . $response->get_error_message());
                return;
            }
            
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            
            if (!$data || !$data['valid']) {
                wp_send_json_error('Invalid token response');
                return;
            }
            
            // Update is_premium status
            if (isset($data['sync_stats']['is_premium'])) {
                Importify_Supplier_Settings::set('is_premium', $data['sync_stats']['is_premium'] ? 1 : 0);
            }
            
            wp_send_json_success('Token synchronized successfully');
        } catch (Exception $e) {
            wp_send_json_error('Error syncing token: ' . $e->getMessage());
        }
    }
    
    public function ajax_regenerate_token() {
        try {
            check_ajax_referer('importify_supplier_nonce', 'nonce');
            
            if (!current_user_can('manage_woocommerce')) {
                wp_send_json_error('Unauthorized');
                return;
            }
            
            $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
            
            if (!$supplier_id) {
                wp_send_json_error('Supplier ID required');
                return;
            }
            
            $api_client = new Importify_Supplier_API_Client();
            $result = $api_client->regenerate_token($supplier_id);
            
            if ($result['success']) {
                // Update the stored API token
                if (isset($result['data']['api_token'])) {
                    Importify_Supplier_Settings::set('api_token', $result['data']['api_token']);
                }
                wp_send_json_success($result['data']);
            } else {
                wp_send_json_error($result['error']);
            }
        } catch (Exception $e) {
            wp_send_json_error('Error regenerating token: ' . $e->getMessage());
        }
    }
    
    public function ajax_test_connection() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Unauthorized');
        }
        
        $api_client = new Importify_Supplier_API_Client();
        $response = $api_client->test_connection();
        
        if (is_wp_error($response)) {
            wp_send_json_error($response->get_error_message());
        }
        
        wp_send_json_success('Connection successful');
    }
    
    public function ajax_refresh_products() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Unauthorized');
        }
        
        $product_selector = new Importify_Supplier_Product_Selector();
        $products = $product_selector->get_products();
        
        wp_send_json_success($products);
    }
    
    public function ajax_save_product_selection() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Unauthorized');
        }
        $product_ids = isset($_POST['product_ids']) ? array_map('intval', $_POST['product_ids']) : array();
        $supplier_id = Importify_Supplier_Settings::get('supplier_id');
        if ($supplier_id) {
            update_option('importify_synced_products_' . $supplier_id, $product_ids);
        }
        wp_send_json_success('Selection saved');
    }
    
    // DEPRECATED: ajax_sync_products - functionality moved to Product Selector's ajax_sync_batch()
    // Kept as fallback only
    public function ajax_sync_products() {
        // This method is deprecated and should not be called
        // All product syncing is handled by Importify_Supplier_Product_Selector::ajax_sync_batch()
        wp_send_json_success('Products synced');
    }
    
    public function ajax_get_stats() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Unauthorized');
        }
        
        $supplier_id = isset($_POST['supplier_id']) ? intval($_POST['supplier_id']) : 0;
        
        if (!$supplier_id) {
            wp_send_json_error('Supplier ID required');
        }
        
        $api_client = new Importify_Supplier_API_Client();
        $result = $api_client->get_stats($supplier_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        
        if ($result['success']) {
            wp_send_json_success($result['data']);
        } else {
            wp_send_json_error($result['error']);
        }
    }
    
    public function ajax_get_connections() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Unauthorized');
        }
        
        $supplier_id = isset($_POST['supplier_id']) ? intval($_POST['supplier_id']) : 0;
        
        if (!$supplier_id) {
            wp_send_json_error('Supplier ID required');
        }
        
        $api_client = new Importify_Supplier_API_Client();
        $result = $api_client->get_connections($supplier_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        
        if ($result['success']) {
            wp_send_json_success($result['data']);
        } else {
            wp_send_json_error($result['error']);
        }
    }
}

// Initialize the plugin
function importify_supplier() {
    return Importify_Supplier::get_instance();
}

// Start the plugin
add_action('plugins_loaded', 'importify_supplier');

// Activation hook
register_activation_hook(__FILE__, 'importify_supplier_activate');
function importify_supplier_activate() {
    // Set default options
    add_option('importify_supplier_version', IMPORTIFY_SUPPLIER_VERSION);
    add_option('importify_selected_products', array());
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'importify_supplier_deactivate');
function importify_supplier_deactivate() {
    // Cleanup if needed
}

