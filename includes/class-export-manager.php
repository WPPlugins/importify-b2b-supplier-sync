<?php
/**
 * Export Manager for Importify B2B Supplier Sync Plugin
 */

if (!defined('ABSPATH')) {
    exit;
}

class Importify_Supplier_Export_Manager {
    
    private static $instance = null;
    private $api_client;
    
    public static function init() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->api_client = new Importify_Supplier_API_Client();
        
        add_action('wp_ajax_importify_export_json', array($this, 'ajax_export_json'));
        add_action('wp_ajax_importify_get_export_history', array($this, 'ajax_get_export_history'));
        add_action('wp_ajax_importify_get_public_url', array($this, 'ajax_get_public_url'));
        add_action('wp_ajax_importify_get_stats', array($this, 'ajax_get_stats'));
        add_action('wp_ajax_importify_get_connections', array($this, 'ajax_get_connections'));
        add_action('wp_ajax_importify_sync_token', array($this, 'ajax_sync_token'));
    }
    
    /**
     * AJAX: Export JSON
     */
    public function ajax_export_json() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        $product_ids = isset($_POST['product_ids']) ? array_map('intval', $_POST['product_ids']) : array();
        
        if (!$supplier_id) {
            wp_send_json_error('Supplier ID required. Please complete setup in Settings first.');
        }
        
        $result = $this->api_client->export_json($supplier_id, $product_ids);
        
        if ($result['success']) {
            // Check if data exists
            if (empty($result['data'])) {
                wp_send_json_success(array(
                    'products' => array(),
                    'count' => 0,
                    'message' => 'No products found. Please sync products from the Products page first.'
                ));
            }
            
            // Save export history
            $product_count = is_array($result['data']) ? count($result['data']) : 0;
            if ($product_count > 0) {
                $this->save_export_history($supplier_id, $product_count);
            }
            
            wp_send_json_success(array(
                'products' => $result['data'],
                'count' => $product_count
            ));
        } else {
            $error_msg = $result['error'] ?? 'Unknown error';
            $detailed_error = $error_msg . ' | Check: 1) Importify Server running, 2) API credentials correct, 3) Products synced';
            wp_send_json_error($detailed_error);
        }
    }
    
    /**
     * AJAX: Get public URL for merchant imports
     */
    public function ajax_get_public_url() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $supplier_id = isset($_POST['supplier_id']) ? intval($_POST['supplier_id']) : 0;
        
        if (!$supplier_id) {
            wp_send_json_error('Supplier ID required');
        }
        
        $public_url = $this->api_client->get_public_products_url($supplier_id);
        
        wp_send_json_success(array(
            'url' => $public_url
        ));
    }
    
    /**
     * Save export history
     */
    private function save_export_history($supplier_id, $product_count) {
        $history = get_option('importify_export_history', array());
        
        $history[] = array(
            'supplier_id' => $supplier_id,
            'product_count' => $product_count,
            'timestamp' => current_time('mysql'),
            'user' => wp_get_current_user()->user_login
        );
        
        // Keep only last 50 exports
        if (count($history) > 50) {
            $history = array_slice($history, -50);
        }
        
        update_option('importify_export_history', $history);
    }
    
    /**
     * AJAX: Get export history
     */
    public function ajax_get_export_history() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $history = get_option('importify_export_history', array());
        wp_send_json_success(array_reverse($history));
    }
    
    /**
     * AJAX: Get supplier statistics
     */
    public function ajax_get_stats() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        
        if (!$supplier_id) {
            wp_send_json_error('Supplier ID required');
        }
        
        $result = $this->api_client->get_stats($supplier_id);
        
        if ($result['success']) {
            wp_send_json_success($result['data']);
        } else {
            wp_send_json_error($result['error'] ?? 'Failed to fetch stats');
        }
    }
    
    /**
     * AJAX: Get merchant connections
     */
    public function ajax_get_connections() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        
        if (!$supplier_id) {
            wp_send_json_error('Supplier ID required');
        }
        
        $result = $this->api_client->get_connections($supplier_id);
        
        if ($result['success']) {
            // Format connections for display
            $connections = $result['data'];
            if (!is_array($connections)) {
                $connections = array();
            }
            
            $formatted = array();
            foreach ($connections as $conn) {
                $formatted[] = array(
                    'id' => isset($conn['id']) ? $conn['id'] : 0,
                    'merchant_name' => isset($conn['merchant']) ? $conn['merchant'] : 'Unknown',
                    'store_name' => isset($conn['merchant']) ? $conn['merchant'] : 'N/A',
                    'imported_products' => isset($conn['total_products_imported']) ? $conn['total_products_imported'] : 0,
                    'last_sync' => isset($conn['last_sync_at']) ? $conn['last_sync_at'] : 'Never',
                    'is_active' => isset($conn['is_active']) ? $conn['is_active'] : true
                );
            }
            
            wp_send_json_success($formatted);
        } else {
            wp_send_json_error($result['error'] ?? 'Failed to fetch connections');
        }
    }
    
    /**
     * AJAX: Sync API token from Django server
     * Used when token is out of sync or needs to be retrieved from server
     */
    public function ajax_sync_token() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        
        if (!$supplier_id) {
            wp_send_json_error('Supplier ID required');
        }
        
        // Call the sync endpoint (no authentication required)
        $api_url = get_option('importify_supplier_api_url', 'http://importify.co.za/api');
        $url = trailingslashit($api_url) . "v2/public/suppliers/{$supplier_id}/sync-token/";
        
        error_log("DEBUG ajax_sync_token: Calling endpoint: $url");
        
        $response = wp_remote_get($url, array(
            'timeout' => 10,
            'sslverify' => apply_filters('importify_supplier_https_local_over_ssl', false)
        ));
        
        if (is_wp_error($response)) {
            error_log("DEBUG ajax_sync_token: wp_remote_get error: " . $response->get_error_message());
            wp_send_json_error('Failed to connect to server: ' . $response->get_error_message());
        }
        
        $status = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        error_log("DEBUG ajax_sync_token: Status = $status, Body = " . json_encode($body));
        
        if ($status === 200 && !empty($body['success'])) {
            // Save both tokens from the response
            $account_token = $body['api_token'] ?? '';
            $merchant_token = $body['merchant_api_token'] ?? '';
            
            if ($account_token) {
                error_log("DEBUG ajax_sync_token: Saving account token to database: " . substr($account_token, 0, 20) . "...");
                update_option('importify_supplier_api_token', $account_token);
                
                // Verify it was saved
                $saved_token = get_option('importify_supplier_api_token', '');
                error_log("DEBUG ajax_sync_token: Verified saved account token: " . substr($saved_token, 0, 20) . "...");
            }
            
            if ($merchant_token) {
                error_log("DEBUG ajax_sync_token: Saving merchant token to database: " . substr($merchant_token, 0, 20) . "...");
                update_option('importify_supplier_merchant_api_token', $merchant_token);
                
                // Verify it was saved
                $saved_merchant = get_option('importify_supplier_merchant_api_token', '');
                error_log("DEBUG ajax_sync_token: Verified saved merchant token: " . substr($saved_merchant, 0, 20) . "...");
            }
            
            if ($account_token || $merchant_token) {
                wp_send_json_success(array(
                    'message' => 'API tokens synchronized successfully',
                    'api_token' => $account_token,
                    'merchant_api_token' => $merchant_token
                ));
            } else {
                error_log("DEBUG ajax_sync_token: Tokens received but empty");
                wp_send_json_error('Tokens received but empty');
            }
        } else {
            $error = isset($body['error']) ? $body['error'] : 'Unknown error';
            error_log("DEBUG ajax_sync_token: Failed with status $status: $error");
            wp_send_json_error('Failed to sync token: ' . $error);
        }
    }
}
