<?php
/**
 * Settings Manager for Importify B2B Supplier Sync Plugin
 */

if (!defined('ABSPATH')) {
    exit;
}

class Importify_Supplier_Settings {
    
    private static $instance = null;
    
    public static function init() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_init', array($this, 'register_settings'));
        add_action('wp_ajax_importify_save_settings', array($this, 'ajax_save_settings'));
        add_action('wp_ajax_importify_clear_settings', array($this, 'ajax_clear_settings'));
        add_action('wp_ajax_importify_sync_token', array($this, 'ajax_sync_token'));
        add_action('wp_ajax_importify_test_connection', array($this, 'ajax_test_connection'));
        add_action('wp_ajax_importify_save_currency', array($this, 'ajax_save_currency'));
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('importify_supplier_settings', 'importify_supplier_api_url', array(
            'type' => 'string',
            'sanitize_callback' => array($this, 'sanitize_url_setting'),
        ));
        register_setting('importify_supplier_settings', 'importify_supplier_api_token', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ));
        register_setting('importify_supplier_settings', 'importify_supplier_supplier_api_endpoint', array(
            'type' => 'string',
            'sanitize_callback' => array($this, 'sanitize_url_setting'),
        ));
        register_setting('importify_supplier_settings', 'importify_supplier_username', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ));
        register_setting('importify_supplier_settings', 'importify_supplier_email', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_email',
        ));
        register_setting('importify_supplier_settings', 'importify_supplier_id', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ));
        register_setting('importify_supplier_settings', 'importify_supplier_business_name', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ));
        register_setting('importify_supplier_settings', 'importify_supplier_account_type', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ));
        register_setting('importify_supplier_settings', 'importify_supplier_is_premium', array(
            'type' => 'boolean',
            'sanitize_callback' => array($this, 'sanitize_boolean_setting'),
        ));
        register_setting('importify_supplier_settings', 'importify_supplier_currency', array(
            'type' => 'string',
            'sanitize_callback' => array($this, 'sanitize_currency_code'),
        ));
        register_setting('importify_supplier_settings', 'importify_supplier_currency_symbol', array(
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ));
    }

    /**
     * Sanitize URL settings.
     */
    public function sanitize_url_setting($value) {
        return esc_url_raw((string) $value);
    }

    /**
     * Sanitize boolean settings.
     */
    public function sanitize_boolean_setting($value) {
        return rest_sanitize_boolean($value);
    }

    /**
     * Sanitize currency code to a 3-letter uppercase value.
     */
    public function sanitize_currency_code($value) {
        $value = strtoupper(sanitize_text_field((string) $value));
        return preg_match('/^[A-Z]{3}$/', $value) ? $value : '';
    }
    
    /**
     * Get setting
     */
    public static function get($key, $default = '') {
        if ($key === 'api_url') {
            return 'https://importify.co.za/api';
        }

        return get_option('importify_supplier_' . $key, $default);
    }
    
    /**
     * Update setting
     */
    public static function update($key, $value) {
        return update_option('importify_supplier_' . $key, $value);
    }
    
    /**
     * Set setting (alias for update)
     */
    public static function set($key, $value) {
        return self::update($key, $value);
    }
    
    /**
     * AJAX: Save settings
     */
    public function ajax_save_settings() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_options') && !current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $fields = array('api_token', 'supplier_api_endpoint', 'business_name', 'username', 'email', 'supplier_id', 'account_type', 'is_premium', 'currency', 'currency_symbol');
        foreach ($fields as $key) {
            if (isset($_POST[$key])) {
                $value = sanitize_text_field($_POST[$key]);
                self::update($key, $value);
            }
        }
        
        wp_send_json_success('Settings saved successfully');
    }
    
    /**
     * AJAX: Clear all settings
     */
    public function ajax_clear_settings() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_options') && !current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $fields = array('api_url', 'api_token', 'supplier_api_token', 'merchant_api_token', 'business_name', 'username', 'email', 'supplier_id', 'account_type', 'is_premium', 'currency', 'currency_symbol');
        foreach ($fields as $key) {
            delete_option('importify_supplier_' . $key);
        }
        
        wp_send_json_success('Settings cleared successfully');
    }
    
    /**
     * AJAX: Sync token from Django
     */
    public function ajax_sync_token() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_options') && !current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        if (empty($supplier_id)) {
            wp_send_json_error('Supplier ID is required');
        }
        
        $api_url = self::get('api_url');
        
        // Call the sync-token endpoint
        $response = wp_remote_get(
            trailingslashit($api_url) . "v2/public/suppliers/{$supplier_id}/sync-token/",
            array('timeout' => 10)
        );
        
        if (is_wp_error($response)) {
            wp_send_json_error('Failed to sync token: ' . $response->get_error_message());
        }
        
        $response_body = wp_remote_retrieve_body($response);
        $body = json_decode($response_body, true);
        $status_code = wp_remote_retrieve_response_code($response);
        
        if ($status_code === 200 && isset($body['api_token'])) {
            // Save the synced tokens
            // Note: api_token from sync-token endpoint is the Supplier's api_token, NOT the DRF token
            // Save to supplier_api_token, NOT api_token (which is the DRF user token)
            self::update('supplier_api_token', $body['api_token']);
            if (isset($body['merchant_api_token'])) {
                self::update('merchant_api_token', $body['merchant_api_token']);
            }
            
            // Also sync currency to backend
            $api_client = new Importify_Supplier_API_Client();
            $api_client->update_supplier_currency($supplier_id);
            
            wp_send_json_success('Token synced successfully');
        } else {
            $error = is_array($body)
                ? ($body['error'] ?? $body['detail'] ?? $body['message'] ?? '')
                : '';
            if ($error === '') {
                $response_excerpt = sanitize_text_field(wp_strip_all_tags($response_body));
                $error = $response_excerpt !== ''
                    ? sprintf(
                        __('Importify API returned HTTP %1$d: %2$s', 'importify-b2b-supplier-sync'),
                        $status_code,
                        substr($response_excerpt, 0, 400)
                    )
                    : sprintf(
                        __('Importify API returned HTTP %d with an empty or unrecognized response.', 'importify-b2b-supplier-sync'),
                        $status_code
                    );
            }

            if (!empty($body['expired'])) {
                $upgrade_url = 'https://importify.co.za/pricing/';
                $error .= ' ' . sprintf(
                    __('Upgrade your Importify plan to sync supplier tokens: %s', 'importify-b2b-supplier-sync'),
                    $upgrade_url
                );
            }

            wp_send_json_error($error);
        }
    }
    
    /**
     * AJAX: Test API connection
     */
    public function ajax_test_connection() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permission denied');
        }
        
        $api_client = new Importify_Supplier_API_Client();
        $result = $api_client->get_suppliers();
        
        if ($result['success']) {
            wp_send_json_success('Connection successful!');
        } else {
            wp_send_json_error($result['error']);
        }
    }
    
    /**
     * AJAX: Save currency setting
     */
    public function ajax_save_currency() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_options') && !current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $currency = isset($_POST['currency']) ? sanitize_text_field($_POST['currency']) : '';
        $currency_symbol = isset($_POST['currency_symbol']) ? sanitize_text_field($_POST['currency_symbol']) : '$';
        
        if (empty($currency) || strlen($currency) !== 3) {
            wp_send_json_error('Invalid currency code');
        }
        
        self::update('currency', strtoupper($currency));
        self::update('currency_symbol', $currency_symbol);
        
        wp_send_json_success('Currency saved successfully');
    }
    
    /**
     * Check if current user has premium status
     * Returns cached value from transient, or fetches from API if not cached
     * @return bool True if user is premium, false otherwise
     */
    public static function is_premium() {
        // Check transient cache first
        $is_premium = get_transient('importify_supplier_is_premium');
        
        if ($is_premium !== false) {
            return $is_premium === 'yes';
        }
        
        // Not cached, try to fetch from API
        $account_api_token = self::get('api_token', '');
        if (empty($account_api_token)) {
            return false;
        }
        
        $validation_result = Importify_Supplier_API_Client::validate_account_token($account_api_token);
        if ($validation_result['success'] && isset($validation_result['data']['is_premium'])) {
            $premium = $validation_result['data']['is_premium'];
            self::set_premium_status($premium);
            return $premium;
        }
        
        return false;
    }
    
    /**
     * Set premium status in transient cache
     * @param bool $is_premium Whether user is premium
     */
    public static function set_premium_status($is_premium) {
        // Cache for 1 hour
        set_transient('importify_supplier_is_premium', $is_premium ? 'yes' : 'no', HOUR_IN_SECONDS);
    }
    
    /**
     * Clear premium status cache (call when settings change)
     */
    public static function clear_premium_cache() {
        delete_transient('importify_supplier_is_premium');
    }
}
