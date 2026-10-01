<?php
/**
 * API Client for Importify B2B Supplier Sync Plugin
 * Handles all communication with Importify Server
 */

if (!defined('ABSPATH')) {
    exit;
}

class Importify_Supplier_API_Client {
    
    private $api_url;
    // NOTE: We don't cache tokens - we read them fresh on each request
    // This ensures we always get the latest synced tokens
    
    public function __construct() {
        $this->api_url = Importify_Supplier_Settings::get('api_url');
    }
    
    /**
     * Get the current account API token (fresh from options)
     */
    private function get_account_token() {
        $token = get_option('importify_supplier_api_token', '');
        error_log("get_account_token: token = " . (empty($token) ? "EMPTY" : substr($token, 0, 20) . "..."));
        return $token;
    }
    
    /**
     * Get the current merchant API token (fresh from options)
     */
    private function get_merchant_token() {
        $token = get_option('importify_supplier_merchant_api_token', '');
        error_log("get_merchant_token: token = " . (empty($token) ? "EMPTY" : substr($token, 0, 20) . "..."));
        return $token;
    }
    
    /**
     * Make API request with account token (authenticated as supplier)
     */
    private function request($endpoint, $method = 'GET', $data = null) {
        error_log("request(): endpoint = {$endpoint}, method = {$method}");
        return $this->request_with_token($endpoint, $method, $data, $this->get_account_token());
    }
    
    /**
     * Make API request with merchant token (public endpoints for merchants)
     */
    private function request_public($endpoint, $method = 'GET', $data = null) {
        error_log("request_public(): endpoint = {$endpoint}, method = {$method}");
        return $this->request_with_token($endpoint, $method, $data, $this->get_merchant_token());
    }
    
    /**
     * Make API request with specified token
     */
    private function request_with_token($endpoint, $method = 'GET', $data = null, $token = '') {
        $url = trailingslashit($this->api_url) . ltrim($endpoint, '/');
        
        // Log the request for debugging
        error_log("Importify API Request: {$method} {$url}");
        if (!empty($token)) {
            error_log("  Token: " . substr($token, 0, 20) . "...");
        } else {
            error_log("  Token: EMPTY - Check if API token is configured in Importify B2B Supplier Sync Settings");
        }
        if ($data) {
            error_log("  Data: " . json_encode($data));
        }
        
        // Check if token is empty and this is an authenticated endpoint
        if (empty($token) && !in_array($endpoint, array('auth/register/', 'auth/login/', 'auth/verify-token/'))) {
            error_log("ERROR: Attempting to call authenticated endpoint {$endpoint} without API token");
            return array(
                'success' => false,
                'error' => 'API Token is not configured. Please go to Importify B2B Supplier Sync Settings and connect your account.',
                'error_code' => 'MISSING_API_TOKEN'
            );
        }
        
        $args = array(
            'method' => $method,
            'headers' => array(
                'Content-Type' => 'application/json'
            ),
            'timeout' => 30
        );
        
        // Only add Authorization header if token is not empty
        if (!empty($token)) {
            $args['headers']['Authorization'] = 'Token ' . $token;
        }
        
        if ($data && in_array($method, array('POST', 'PUT', 'PATCH'))) {
            $args['body'] = json_encode($data);
        }
        
        $response = wp_remote_request($url, $args);
        
        if (is_wp_error($response)) {
            error_log("Importify API Error: " . $response->get_error_message());
            return array(
                'success' => false,
                'error' => $response->get_error_message()
            );
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        error_log("Importify API Response: HTTP {$status_code}");
        if (!empty($body)) {
            error_log("  Body: " . json_encode($body));
        }
        
        if ($status_code >= 200 && $status_code < 300) {
            return array(
                'success' => true,
                'data' => $body
            );
        }
        
        // Provide helpful error messages for specific status codes
        $error_message = isset($body['error']) ? $body['error'] : 'Request failed';
        
        if ($status_code === 403) {
            $error_message = 'Access Forbidden (403). Your API Token may be invalid or missing. Please verify your account settings at Importify B2B Supplier Sync Settings → Connect Your Account.';
        } elseif ($status_code === 401) {
            $error_message = 'Unauthorized (401). Your API Token is invalid. Please get a new token from your Importify account and update settings.';
        }
        
        return array(
            'success' => false,
            'error' => $error_message,
            'status_code' => $status_code,
            'data' => $body
        );
    }
    
    /**
     * Register merchant account
     */
    public function register_account($username, $email, $password, $business_name) {
        return $this->request('auth/register/', 'POST', array(
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'password_confirm' => $password,
            'business_name' => $business_name
        ));
    }
    
    /**
     * Login to get API token
     */
    public function login($username, $password) {
        return $this->request('auth/login/', 'POST', array(
            'username' => $username,
            'password' => $password
        ));
    }
    
    /**
     * Register as supplier
     */
    public function register_supplier($data) {
        return $this->request('v2/suppliers/', 'POST', $data);
    }
    
    /**
     * Get supplier profiles
     */
    public function get_suppliers() {
        return $this->request('v2/suppliers/', 'GET');
    }
    
    /**
     * Get supplier by ID (public endpoint)
     */
    public function get_supplier($supplier_id) {
        return $this->request("v2/public/suppliers/{$supplier_id}/", 'GET');
    }
    
    /**
     * Update supplier
     */
    public function update_supplier($supplier_id, $data) {
        // Always include current WooCommerce currency
        $data['currency'] = get_woocommerce_currency();
        $data['currency_symbol'] = get_woocommerce_currency_symbol();
        
        return $this->request("v2/suppliers/{$supplier_id}/", 'PUT', $data);
    }
    
    /**
     * Update supplier currency only
     */
    public function update_supplier_currency($supplier_id) {
        return $this->request("v2/supplier/{$supplier_id}/marketplace/", 'PATCH', array(
            'currency' => get_woocommerce_currency(),
            'currency_symbol' => get_woocommerce_currency_symbol()
        ));
    }
    
    /**
     * Regenerate API token
     */
    public function regenerate_token($supplier_id) {
        return $this->request("v2/suppliers/{$supplier_id}/regenerate_token/", 'POST');
    }
    
    /**
     * Get supplier products (uses merchant token for public endpoint)
     */
    public function get_products($supplier_id = null, $filters = array()) {
        // Use public API endpoint for product fetching
        $endpoint = "v2/public/suppliers/{$supplier_id}/products/";
        
        $query_params = array();
        
        if (!empty($filters['search'])) {
            $query_params['search'] = $filters['search'];
        }
        
        if (isset($filters['is_active'])) {
            $query_params['is_active'] = $filters['is_active'] ? 'true' : 'false';
        }
        
        if (!empty($query_params)) {
            $endpoint .= '?' . http_build_query($query_params);
        }
        
        return $this->request_public($endpoint, 'GET');
    }
    
    /**
     * Add product to export
     */
    public function add_product($supplier_id, $product_data) {
        $product_data['supplier'] = $supplier_id;
        return $this->request('v2/supplier-products/', 'POST', $product_data);
    }
    
    /**
     * Update product
     */
    public function update_product($product_id, $product_data) {
        return $this->request("v2/supplier-products/{$product_id}/", 'PUT', $product_data);
    }
    
    /**
     * Delete product
     */
    public function delete_product($product_id) {
        return $this->request("v2/supplier-products/{$product_id}/", 'DELETE');
    }
    
    /**
     * Bulk update product status
     */
    public function bulk_update_status($product_ids, $is_active) {
        return $this->request('v2/supplier-products/bulk_update_status/', 'POST', array(
            'product_ids' => $product_ids,
            'is_active' => $is_active
        ));
    }
    
    /**
     * Export products as JSON
     */
    public function export_json($supplier_id, $product_ids = array()) {
        $filters = array('supplier_id' => $supplier_id);
        
        if (!empty($product_ids)) {
            $filters['product_ids'] = implode(',', $product_ids);
        }
        
        return $this->get_products($supplier_id, $filters);
    }
    
    /**
     * Get public products endpoint for merchants (JSON)
     */
    public function get_public_products_url($supplier_id) {
        return trailingslashit($this->api_url) . 'v2/public/supplier/' . $supplier_id . '/products/';
    }
    
    /**
     * Get merchant connections
     */
    public function get_connections($supplier_id) {
        return $this->request("v2/suppliers/{$supplier_id}/connections/", 'GET');
    }
    
    /**
     * Toggle connection approval
     */
    public function toggle_connection($supplier_id, $connection_id, $is_approved) {
        return $this->request("v2/suppliers/{$supplier_id}/toggle_connection/", 'POST', array(
            'connection_id' => $connection_id,
            'is_approved' => $is_approved
        ));
    }
    
    /**
     * Get supplier statistics from CloudFront endpoint
     * Fetches the products.json file and counts active products
     */
    public function get_stats($supplier_id) {
        // Get the CloudFront endpoint URL from settings
        $supplier_api_endpoint = get_option('importify_supplier_api_endpoint', '');
        
        if (empty($supplier_api_endpoint)) {
            // Fallback to constructing the default CloudFront URL
            $supplier_api_endpoint = "https://items.importify.co.za/{$supplier_id}/products.json";
        }
        
        error_log("get_stats: Fetching from CloudFront endpoint: {$supplier_api_endpoint}");
        
        // Fetch the products.json file from CloudFront
        $response = wp_remote_get($supplier_api_endpoint, array(
            'timeout' => 15,
            'headers' => array(
                'Accept-Encoding' => 'gzip, deflate',
            )
        ));
        
        if (is_wp_error($response)) {
            error_log("get_stats: Error fetching from CloudFront: " . $response->get_error_message());
            return array(
                'success' => false,
                'error' => 'Unable to fetch products from CDN: ' . $response->get_error_message()
            );
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        if ($status_code !== 200) {
            error_log("get_stats: CloudFront returned status {$status_code}");
            return array(
                'success' => false,
                'error' => "CDN returned status {$status_code}"
            );
        }
        
        $body = wp_remote_retrieve_body($response);
        
        // Check if response is gzipped and decompress if needed
        $response_headers = wp_remote_retrieve_headers($response);
        $content_encoding = isset($response_headers['content-encoding'])
            ? strtolower((string) $response_headers['content-encoding'])
            : '';
        $is_gzip_encoded = strpos($content_encoding, 'gzip') !== false;
        $has_gzip_signature = substr($body, 0, 2) === "\x1f\x8b";

        // WordPress may already decompress the body while retaining the response header.
        if ($is_gzip_encoded && $has_gzip_signature) {
            if (function_exists('gzdecode')) {
                $decoded_body = @gzdecode($body);
            } else {
                $decoded_body = @gzinflate(substr($body, 10, -8));
            }

            if ($decoded_body !== false) {
                $body = $decoded_body;
            }
        }
        
        // Parse the JSON
        $products_data = json_decode($body, true);
        
        if (empty($products_data)) {
            error_log("get_stats: Invalid JSON or no products");
            return array(
                'success' => true,
                'data' => array(
                    'total_products' => 0
                )
            );
        }
        
        // Count products (handle both array and object with 'products' key)
        $product_count = 0;
        if (is_array($products_data)) {
            if (isset($products_data['products']) && is_array($products_data['products'])) {
                $product_count = count($products_data['products']);
            } else if (isset($products_data[0]) && is_array($products_data[0])) {
                // Direct array of products
                $product_count = count($products_data);
            }
        }
        
        error_log("get_stats: Found {$product_count} products");
        
        return array(
            'success' => true,
            'data' => array(
                'total_products' => $product_count
            )
        );
    }
    
    /**
     * Toggle product active/inactive status by SKU
     * Uses SKU-based endpoint instead of product ID
     * 
     * @param string $supplier_id Supplier UUID
     * @param string $sku Product SKU
     * @param bool $is_active New active status
     * @return array Result with success status
     */
    public function toggle_product_status_by_sku($supplier_id, $sku, $is_active) {
        // URL-encode the SKU in case it contains special characters
        $sku_encoded = urlencode($sku);
        return $this->request(
            "/v2/supplier/{$supplier_id}/products-by-sku/{$sku_encoded}/",
            'PATCH',
            array('is_active' => $is_active)
        );
    }
    
    /**
     * Permanently delete a product by SKU
     * This removes the product from the database and regenerates products.json in S3/CloudFront
     * 
     * @param string $supplier_id Supplier UUID
     * @param string $sku Product SKU
     * @return array Result with success status and details
     */
    public function permanent_delete_product_by_sku($supplier_id, $sku) {
        // URL-encode the SKU in case it contains special characters
        $sku_encoded = urlencode($sku);
        return $this->request(
            "/v2/supplier/{$supplier_id}/products-by-sku/{$sku_encoded}/",
            'DELETE',
            array()
        );
    }
    
    /**
     * Upload product images to S3
     * 
     * @param string $supplier_id Supplier UUID
     * @param string $sku Product SKU
     * @param array $image_urls Array of image URLs to upload
     * @param bool $force_update Whether to re-upload even if images exist
     * @return array Result with success status and uploaded image URLs
     */
    public function upload_product_images($supplier_id, $sku, $image_urls, $force_update = false) {
        return $this->request('v2/images/upload/', 'POST', array(
            'supplier_id' => $supplier_id,
            'sku' => $sku,
            'image_urls' => $image_urls,
            'force_update' => $force_update
        ));
    }
    
    /**
     * Bulk upload images for multiple products
     * 
     * @param string $supplier_id Supplier UUID
     * @param array $products Array of products with sku and image_urls
     * @param bool $force_update Whether to re-upload even if images exist
     * @return array Result with success status and uploaded images per product
     */
    public function bulk_upload_product_images($supplier_id, $products, $force_update = false) {
        return $this->request('v2/images/bulk-upload/', 'POST', array(
            'supplier_id' => $supplier_id,
            'products' => $products,
            'force_update' => $force_update
        ));
    }
    
    /**
     * Get S3 image URLs for a product
     * 
     * @param string $supplier_id Supplier UUID
     * @param string $sku Product SKU
     * @return array Result with image URLs
     */
    public function get_product_images($supplier_id, $sku) {
        return $this->request("v2/images/{$supplier_id}/{$sku}/", 'GET');
    }
    
    /**
     * Update marketplace settings for a supplier
     * 
     * @param string $supplier_id Supplier UUID
     * @param array $settings Marketplace settings (publish_to_marketplace, marketplace_categories, etc.)
     * @return array Result with success status
     */
    public function update_marketplace_settings($supplier_id, $settings) {
        // Include WooCommerce currency info
        $settings['currency'] = get_woocommerce_currency();
        $settings['currency_symbol'] = get_woocommerce_currency_symbol();
        
        return $this->request("v2/supplier/{$supplier_id}/marketplace/", 'PATCH', $settings);
    }

    /**
     * Save product distribution selections and queue a sync.
     */
    public function save_product_selection($supplier_id, $selection) {
        return $this->request("v2/public/supplier/{$supplier_id}/product-selection/", 'POST', $selection);
    }
    
    /**
     * Validate Account API Token with Importify Server
     * Returns account info including plan details
     * 
     * @param string $token Account API token to validate
     * @return array Result with success status and account data
     */
    public static function validate_account_token($token) {
        $api_url = Importify_Supplier_Settings::get('api_url');
        
        $response = wp_remote_post(
            trailingslashit($api_url) . 'auth/validate-account-token/',
            array(
                'method' => 'POST',
                'headers' => array(
                    'Content-Type' => 'application/json',
                ),
                'body' => json_encode(array(
                    'token' => $token,
                )),
                'timeout' => 10,
            )
        );
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'error' => 'Failed to validate token: ' . $response->get_error_message(),
            );
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if ($status_code === 200 && isset($data['valid']) && $data['valid']) {
            return array(
                'success' => true,
                'data' => $data,
            );
        } else {
            $error = is_array($data)
                ? ($data['error'] ?? $data['detail'] ?? $data['message'] ?? '')
                : '';
            if ($error === '') {
                $response_excerpt = sanitize_text_field(wp_strip_all_tags($body));
                $error = $response_excerpt !== ''
                    ? sprintf('Importify API returned HTTP %d: %s', $status_code, substr($response_excerpt, 0, 400))
                    : sprintf('Importify API returned HTTP %d with an empty or unrecognized response.', $status_code);
            }

            return array(
                'success' => false,
                'error' => $error,
                'expired' => is_array($data) ? ($data['expired'] ?? false) : false,
                'status_code' => $status_code,
            );
        }
    }

    /**
     * Register a synced SKU with the backend
     * Called after a product is successfully synced to notify the backend
     * 
     * @param string $supplier_id Supplier UUID
     * @param string $sku Product SKU to register
     * @return array Result with success status
     */
    public function register_synced_sku($supplier_id, $sku) {
        return $this->request(
            "/v2/supplier/{$supplier_id}/synced-products/",
            'POST',
            array('skus' => array($sku))
        );
    }

    /**
     * Register multiple synced SKUs with the backend in batch
     * Called after batch product sync to register all SKUs at once and regenerate S3 once
     * 
     * @param string $supplier_id Supplier UUID
     * @param array $skus Array of product SKUs to register
     * @return array Result with success status
     */
    public function register_synced_skus_batch($supplier_id, $skus) {
        if (empty($skus)) {
            return array('success' => true, 'message' => 'No SKUs to register');
        }
        
        return $this->request(
            "/v2/supplier/{$supplier_id}/synced-products/",
            'POST',
            array('skus' => array_values($skus)) // Array of SKU strings
        );
    }
}