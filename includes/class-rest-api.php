<?php
/**
 * REST API Endpoints for Importify B2B Supplier Sync Plugin
 * 
 * Provides endpoints for the Importify Server to fetch products for sync
 * 
 * Endpoints:
 * - GET /wp-json/importify-supplier/v1/products-for-sync - Get products matching selected taxonomies
 * - GET /wp-json/importify-supplier/v1/product/{id} - Get single product details
 * - GET /wp-json/importify-supplier/v1/sync-status - Get sync status and last sync time
 */

if (!defined('ABSPATH')) {
    exit;
}

class Importify_Supplier_REST_API {
    
    private static $instance = null;
    private $namespace = 'importify-supplier/v1';
    
    public static function init() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('rest_api_init', array($this, 'register_routes'));
    }
    
    /**
     * Register REST API routes
     */
    public function register_routes() {
        // Products for sync endpoint
        register_rest_route($this->namespace, '/products-for-sync', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_products_for_sync'),
            'permission_callback' => array($this, 'check_sync_permission'),
            'args' => array(
                'category' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'Comma-separated category IDs',
                ),
                'brand' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'Comma-separated brand IDs',
                ),
                'tag' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'Comma-separated tag IDs',
                ),
                'per_page' => array(
                    'required' => false,
                    'type' => 'integer',
                    'default' => 100,
                    'minimum' => 1,
                    'maximum' => 500,
                ),
                'page' => array(
                    'required' => false,
                    'type' => 'integer',
                    'default' => 1,
                    'minimum' => 1,
                ),
            ),
        ));
        
        // Single product endpoint
        register_rest_route($this->namespace, '/product/(?P<id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_single_product'),
            'permission_callback' => array($this, 'check_sync_permission'),
            'args' => array(
                'id' => array(
                    'required' => true,
                    'type' => 'integer',
                ),
            ),
        ));
        
        // Sync status endpoint
        register_rest_route($this->namespace, '/sync-status', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_sync_status'),
            'permission_callback' => array($this, 'check_sync_permission'),
        ));
        
        // Health check endpoint (no auth required)
        register_rest_route($this->namespace, '/health', array(
            'methods' => 'GET',
            'callback' => array($this, 'health_check'),
            'permission_callback' => '__return_true',
        ));
        
        // Test endpoint - verify all fields are being extracted (requires auth)
        register_rest_route($this->namespace, '/test-product-extraction', array(
            'methods' => 'GET',
            'callback' => array($this, 'test_product_extraction'),
            'permission_callback' => array($this, 'check_sync_permission'),
            'args' => array(
                'product_id' => array(
                    'required' => true,
                    'type' => 'integer',
                    'description' => 'WooCommerce product ID to test',
                ),
            ),
        ));
    }
    
    /**
     * Check if request has valid sync permission
     * Validates the API token from Authorization header
     */
    public function check_sync_permission($request) {
        // Get Authorization header
        $auth_header = $request->get_header('Authorization');
        
        if (empty($auth_header)) {
            return new WP_Error(
                'rest_forbidden',
                __('Authorization header is required.', 'importify-b2b-supplier-sync'),
                array('status' => 401)
            );
        }
        
        // Extract token from "Token <token>" format
        $parts = explode(' ', $auth_header);
        if (count($parts) !== 2 || strtolower($parts[0]) !== 'token') {
            return new WP_Error(
                'rest_forbidden',
                __('Invalid authorization format. Expected: Token <api_token>', 'importify-b2b-supplier-sync'),
                array('status' => 401)
            );
        }
        
        $token = $parts[1];
        
        // Verify token matches our stored API token
        $stored_token = get_option('importify_supplier_api_token', '');
        $merchant_token = get_option('importify_supplier_merchant_api_token', '');
        
        if (empty($stored_token) && empty($merchant_token)) {
            return new WP_Error(
                'rest_forbidden',
                __('Supplier not configured. Please complete setup in Settings.', 'importify-b2b-supplier-sync'),
                array('status' => 403)
            );
        }
        
        // Check if token matches either the account token or merchant token
        if ($token !== $stored_token && $token !== $merchant_token) {
            return new WP_Error(
                'rest_forbidden',
                __('Invalid API token.', 'importify-b2b-supplier-sync'),
                array('status' => 403)
            );
        }
        
        return true;
    }
    
    /**
     * Get products matching selected taxonomies for sync
     */
    public function get_products_for_sync($request) {
        // Check if WooCommerce is active
        if (!class_exists('WooCommerce')) {
            return new WP_Error(
                'woocommerce_not_active',
                __('WooCommerce is not active.', 'importify-b2b-supplier-sync'),
                array('status' => 500)
            );
        }
        
        // Get parameters
        $category_ids = $request->get_param('category');
        $brand_ids = $request->get_param('brand');
        $tag_ids = $request->get_param('tag');
        $per_page = min($request->get_param('per_page') ?: 100, 500);
        $page = $request->get_param('page') ?: 1;
        
        // Build WC query args
        $args = array(
            'status' => 'publish',
            'limit' => $per_page,
            'page' => $page,
            'return' => 'ids',
        );
        
        // Add taxonomy filters
        $tax_query = array('relation' => 'OR');
        $has_tax_filter = false;
        
        if (!empty($category_ids)) {
            $cat_ids = array_map('intval', explode(',', $category_ids));
            $tax_query[] = array(
                'taxonomy' => 'product_cat',
                'field' => 'term_id',
                'terms' => $cat_ids,
            );
            $has_tax_filter = true;
        }
        
        if (!empty($tag_ids)) {
            $tag_ids_array = array_map('intval', explode(',', $tag_ids));
            $tax_query[] = array(
                'taxonomy' => 'product_tag',
                'field' => 'term_id',
                'terms' => $tag_ids_array,
            );
            $has_tax_filter = true;
        }
        
        if (!empty($brand_ids)) {
            $brand_taxonomies = get_object_taxonomies('product', 'objects');
            $brand_taxonomy = null;
            foreach ($brand_taxonomies as $tax_obj) {
                if (stripos($tax_obj->name, 'brand') !== false || stripos($tax_obj->label, 'brand') !== false) {
                    $brand_taxonomy = $tax_obj->name;
                    break;
                }
            }

            if ($brand_taxonomy) {
                $brand_ids_array = array_map('intval', explode(',', $brand_ids));
                $tax_query[] = array(
                    'taxonomy' => $brand_taxonomy,
                    'field' => 'term_id',
                    'terms' => $brand_ids_array,
                );
                $has_tax_filter = true;
            } else {
                return new WP_Error(
                    'brand_taxonomy_not_found',
                    __('The selected brand taxonomy is no longer registered.', 'importify-b2b-supplier-sync'),
                    array('status' => 400)
                );
            }
        }
        
        // Only use tax_query if we have filters
        if ($has_tax_filter) {
            $args['tax_query'] = $tax_query;
        }
        
        // Query products
        $product_ids = wc_get_products($args);
        
        // Get total count for pagination
        $count_args = $args;
        $count_args['limit'] = -1;
        $count_args['return'] = 'ids';
        $total_products = count(wc_get_products($count_args));
        
        // Build product data array
        $products = array();
        foreach ($product_ids as $product_id) {
            $product_data = $this->format_product_for_sync($product_id);
            if ($product_data) {
                $products[] = $product_data;
            }
        }
        
        // Build response
        $response = array(
            'success' => true,
            'data' => array(
                'products' => $products,
                'total' => $total_products,
                'page' => $page,
                'per_page' => $per_page,
                'total_pages' => ceil($total_products / $per_page),
            ),
            'meta' => array(
                'supplier_id' => Importify_Supplier_Settings::get('supplier_id'),
                'store_url' => get_site_url(),
                'currency' => get_woocommerce_currency(),
                'timestamp' => current_time('c'),
            ),
        );
        
        return rest_ensure_response($response);
    }
    
    /**
     * Get single product details
     */
    public function get_single_product($request) {
        $product_id = $request->get_param('id');
        
        $product_data = $this->format_product_for_sync($product_id);
        
        if (!$product_data) {
            return new WP_Error(
                'product_not_found',
                __('Product not found.', 'importify-b2b-supplier-sync'),
                array('status' => 404)
            );
        }
        
        return rest_ensure_response(array(
            'success' => true,
            'data' => $product_data,
        ));
    }
    
    /**
     * Get sync status
     */
    public function get_sync_status($request) {
        $taxonomy_manager = Importify_Supplier_Taxonomy_Manager::init();
        $selection = $taxonomy_manager->get_taxonomy_selection();
        $stats = $taxonomy_manager->get_selected_products_stats();
        
        return rest_ensure_response(array(
            'success' => true,
            'data' => array(
                'supplier_id' => Importify_Supplier_Settings::get('supplier_id'),
                'is_configured' => !empty(Importify_Supplier_Settings::get('supplier_id')),
                'selection' => $selection,
                'stats' => $stats,
                'last_sync' => get_option('importify_supplier_last_sync_timestamp', null),
                'store_info' => array(
                    'url' => get_site_url(),
                    'currency' => get_woocommerce_currency(),
                    'timezone' => wp_timezone_string(),
                ),
            ),
        ));
    }
    
    /**
     * Health check endpoint
     */
    public function health_check($request) {
        return rest_ensure_response(array(
            'status' => 'ok',
            'plugin_version' => IMPORTIFY_SUPPLIER_VERSION,
            'woocommerce_active' => class_exists('WooCommerce'),
            'timestamp' => current_time('c'),
        ));
    }
    
    /**
     * Test endpoint to verify all WooCommerce fields are being extracted
     * 
     * This endpoint tests a single product to ensure all fields are being
     * correctly extracted and returned in the API response.
     * 
     * Response includes the full product data plus a fields_extracted report
     * showing which fields were successfully read.
     */
    public function test_product_extraction($request) {
        $product_id = $request->get_param('product_id');
        
        if (!$product_id) {
            return new WP_Error(
                'missing_param',
                __('product_id parameter is required', 'importify-b2b-supplier-sync'),
                array('status' => 400)
            );
        }
        
        $product = wc_get_product($product_id);
        if (!$product) {
            return new WP_Error(
                'product_not_found',
                sprintf(__('Product #%d not found', 'importify-b2b-supplier-sync'), $product_id),
                array('status' => 404)
            );
        }
        
        // Get the product data (same as format_product_for_sync)
        $product_data = $this->format_product_for_sync($product_id);
        
        // Check which critical fields are present
        $fields_extracted = array(
            // Critical fields
            'id' => isset($product_data['id']),
            'sku' => isset($product_data['sku']) && !empty($product_data['sku']),
            'name' => isset($product_data['name']) && !empty($product_data['name']),
            'type' => isset($product_data['type']),
            'barcode' => isset($product_data['barcode']),
            
            // Pricing - CRITICAL
            'regular_price' => isset($product_data['regular_price']) && $product_data['regular_price'] !== '',
            'sale_price' => isset($product_data['sale_price']),
            'sale_price_dates_from' => isset($product_data['sale_price_dates_from']),
            'sale_price_dates_to' => isset($product_data['sale_price_dates_to']),
            'cost' => isset($product_data['cost']),
            
            // Shipping & Tax - CRITICAL
            'shipping_class' => isset($product_data['shipping_class']),
            'shipping_class_id' => isset($product_data['shipping_class_id']),
            'tax_status' => isset($product_data['tax_status']) && !empty($product_data['tax_status']),
            'tax_class' => isset($product_data['tax_class']),
            'taxable' => isset($product_data['taxable']),
            'requires_shipping' => isset($product_data['requires_shipping']),
            
            // Dimensions & Weight - HIGH
            'weight' => isset($product_data['weight']),
            'weight_unit' => isset($product_data['weight_unit']) && !empty($product_data['weight_unit']),
            'dimensions' => isset($product_data['dimensions']) && is_array($product_data['dimensions']),
            'dimensions.unit' => isset($product_data['dimensions']['unit']) && !empty($product_data['dimensions']['unit']),
            
            // Stock Management
            'manage_stock' => isset($product_data['manage_stock']),
            'stock_quantity' => isset($product_data['stock_quantity']) || $product_data['stock_quantity'] === 0,
            'stock_status' => isset($product_data['stock_status']),
            'low_stock_amount' => isset($product_data['low_stock_amount']),
            'backorders' => isset($product_data['backorders']),
            
            // Visibility & Display
            'catalog_visibility' => isset($product_data['catalog_visibility']) && !empty($product_data['catalog_visibility']),
            'featured' => isset($product_data['featured']),
            'reviews_allowed' => isset($product_data['reviews_allowed']),
            'purchase_note' => isset($product_data['purchase_note']),
            'menu_order' => isset($product_data['menu_order']) || $product_data['menu_order'] === 0,
            
            // Type Flags
            'virtual' => isset($product_data['virtual']),
            'downloadable' => isset($product_data['downloadable']),
            
            // Media & Taxonomy
            'images' => isset($product_data['images']) && is_array($product_data['images']),
            'categories' => isset($product_data['categories']) && is_array($product_data['categories']),
            'tags' => isset($product_data['tags']) && is_array($product_data['tags']),
            'tags_string' => isset($product_data['tags_string']),
        );
        
        // For variable products, check variations
        if ($product->is_type('variable')) {
            $fields_extracted['variations'] = isset($product_data['variations']) && is_array($product_data['variations']);
            if ($fields_extracted['variations'] && !empty($product_data['variations'])) {
                $first_var = $product_data['variations'][0];
                $fields_extracted['variant_fields'] = array(
                    'id' => isset($first_var['id']),
                    'sku' => isset($first_var['sku']),
                    'barcode' => isset($first_var['barcode']),
                    'price' => isset($first_var['price']),
                    'regular_price' => isset($first_var['regular_price']),
                    'stock_quantity' => isset($first_var['stock_quantity']),
                    'weight' => isset($first_var['weight']),
                    'weight_unit' => isset($first_var['weight_unit']),
                    'shipping_class' => isset($first_var['shipping_class']),
                    'tax_class' => isset($first_var['tax_class']),
                    'taxable' => isset($first_var['taxable']),
                    'requires_shipping' => isset($first_var['requires_shipping']),
                    'low_stock_amount' => isset($first_var['low_stock_amount']),
                );
            }
        }
        
        // Count extracted fields
        $total_fields = count($fields_extracted) - (isset($fields_extracted['variant_fields']) ? 1 : 0);
        $extracted_count = array_sum(array_map(
            function($v) { return is_array($v) ? array_sum($v) : ($v ? 1 : 0); },
            $fields_extracted
        ));
        
        return rest_ensure_response(array(
            'success' => true,
            'product_id' => $product_id,
            'product_type' => $product->get_type(),
            'fields_extraction_report' => array(
                'total_fields_expected' => $total_fields,
                'fields_extracted' => $extracted_count,
                'extraction_rate' => round(($extracted_count / $total_fields) * 100, 1) . '%',
                'fields_present' => $fields_extracted,
            ),
            'sample_data' => array(
                'sku' => $product_data['sku'] ?? null,
                'name' => $product_data['name'] ?? null,
                'type' => $product_data['type'] ?? null,
                'regular_price' => $product_data['regular_price'] ?? null,
                'shipping_class' => $product_data['shipping_class'] ?? null,
                'tax_status' => $product_data['tax_status'] ?? null,
                'weight' => $product_data['weight'] ?? null,
                'weight_unit' => $product_data['weight_unit'] ?? null,
                'catalog_visibility' => $product_data['catalog_visibility'] ?? null,
            ),
            'full_product_data' => $product_data,
        ));
    }
    
    /**
     * Format a WooCommerce product for sync
     */
    private function format_product_for_sync($product_id) {
        $product = wc_get_product($product_id);
        
        if (!$product) {
            return null;
        }
        
        // Get product images
        $images = array();
        $attachment_ids = $product->get_gallery_image_ids();
        $main_image_id = $product->get_image_id();
        
        if ($main_image_id) {
            array_unshift($attachment_ids, $main_image_id);
        }
        
        foreach ($attachment_ids as $attachment_id) {
            $image_url = wp_get_attachment_url($attachment_id);
            if ($image_url) {
                $images[] = array(
                    'id' => $attachment_id,
                    'src' => $image_url,
                    'position' => count($images),
                );
            }
        }
        
        // Get categories
        $categories = array();
        $cat_terms = get_the_terms($product_id, 'product_cat');
        if ($cat_terms && !is_wp_error($cat_terms)) {
            foreach ($cat_terms as $term) {
                $categories[] = array(
                    'id' => $term->term_id,
                    'name' => $term->name,
                    'slug' => $term->slug,
                );
            }
        }
        
        // Get tags
        $tags = array();
        $tag_terms = get_the_terms($product_id, 'product_tag');
        if ($tag_terms && !is_wp_error($tag_terms)) {
            foreach ($tag_terms as $term) {
                $tags[] = array(
                    'id' => $term->term_id,
                    'name' => $term->name,
                    'slug' => $term->slug,
                );
            }
        }
        
        // Get brand (check multiple taxonomies)
        $brand = null;
        $brand_taxonomies = array('product_brand', 'pa_brand', 'pwb-brand');
        foreach ($brand_taxonomies as $brand_tax) {
            if (taxonomy_exists($brand_tax)) {
                $brand_terms = get_the_terms($product_id, $brand_tax);
                if ($brand_terms && !is_wp_error($brand_terms)) {
                    $brand = array(
                        'id' => $brand_terms[0]->term_id,
                        'name' => $brand_terms[0]->name,
                        'slug' => $brand_terms[0]->slug,
                    );
                    break;
                }
            }
        }
        
        // Get shipping class
        $shipping_class = $product->get_shipping_class();
        $shipping_class_id = '';
        if (!empty($shipping_class)) {
            $shipping_term = get_term_by('slug', $shipping_class, 'product_shipping_class');
            if ($shipping_term) {
                $shipping_class_id = $shipping_term->term_id;
            }
        }
        
        // Get sale dates
        $sale_from = $product->get_date_on_sale_from();
        $sale_to = $product->get_date_on_sale_to();
        
        // Get barcode/gtin (stored in _wc_gtin or _gtin post meta)
        $barcode = get_post_meta($product->get_id(), '_wc_gtin', true)
                  ?: get_post_meta($product->get_id(), '_gtin', true)
                  ?: get_post_meta($product->get_id(), 'barcode', true)
                  ?: '';
        
        // Get requires_shipping setting
        $requires_shipping = $product->get_shipping_class() !== 'no-shipping' && !$product->is_virtual();
        
        // Get taxable status (true if tax_status is 'taxable')
        $taxable = $product->get_tax_status() === 'taxable';
        
        // Get tags as comma-separated string
        $tags_string = '';
        if (!empty($tags)) {
            $tags_string = implode(', ', array_map(function($tag) { return $tag['name']; }, $tags));
        }
        
        // Build product data
        $product_data = array(
            'id' => $product->get_id(),
            'external_product_id' => (string) $product->get_id(),
            'name' => $product->get_name(),
            'title' => $product->get_name(),
            'slug' => $product->get_slug(),
            'permalink' => $product->get_permalink(),
            'sku' => $product->get_sku(),
            'type' => $product->get_type(),
            'status' => $product->get_status(),
            'description' => $product->get_description(),
            'short_description' => $product->get_short_description(),
            'barcode' => $barcode,
            
            // Pricing
            'price' => $product->get_price(),
            'regular_price' => $product->get_regular_price(),
            'sale_price' => $product->get_sale_price(),
            'sale_price_dates_from' => $sale_from ? $sale_from->format('c') : null,
            'sale_price_dates_to' => $sale_to ? $sale_to->format('c') : null,
            'cost' => get_post_meta($product->get_id(), '_wc_cost', true) ?: '',
            'currency' => get_woocommerce_currency(),
            
            // Stock
            'manage_stock' => $product->get_manage_stock(),
            'stock_quantity' => $product->get_stock_quantity(),
            'stock_status' => $product->get_stock_status(),
            'backorders' => $product->get_backorders(),
            'low_stock_amount' => $product->get_low_stock_amount() ?: '',
            'stock' => array(
                'quantity' => $product->get_stock_quantity(),
                'manage_stock' => $product->get_manage_stock(),
                'stock_status' => $product->get_stock_status(),
                'backorders' => $product->get_backorders(),
                'low_stock_amount' => $product->get_low_stock_amount() ?: '',
            ),
            
            // Taxonomy
            'categories' => $categories,
            'tags' => $tags,
            'tags_string' => $tags_string,
            'brand' => $brand,
            
            // Images
            'images' => $images,
            
            // Dimensions & Weight
            'weight' => $product->get_weight(),
            'weight_unit' => get_option('woocommerce_weight_unit'),
            'dimensions' => array(
                'length' => $product->get_length(),
                'width' => $product->get_width(),
                'height' => $product->get_height(),
                'unit' => get_option('woocommerce_dimension_unit'),
            ),
            
            // Shipping & Tax
            'shipping_class' => $shipping_class,
            'shipping_class_id' => $shipping_class_id,
            'tax_status' => $product->get_tax_status(),
            'tax_class' => $product->get_tax_class(),
            'taxable' => $taxable,
            'requires_shipping' => $requires_shipping,
            
            // Visibility & Display
            'catalog_visibility' => $product->get_catalog_visibility(),
            'featured' => $product->is_featured(),
            'reviews_allowed' => $product->get_reviews_allowed(),
            'purchase_note' => $product->get_purchase_note(),
            'menu_order' => $product->get_menu_order(),
            
            // Product Type Flags
            'virtual' => $product->is_virtual(),
            'downloadable' => $product->is_downloadable(),
            
            // Metadata
            'date_created' => $product->get_date_created() ? $product->get_date_created()->format('c') : null,
            'date_modified' => $product->get_date_modified() ? $product->get_date_modified()->format('c') : null,
        );
        
        // Add variation data for variable products
        if ($product->is_type('variable')) {
            $product_data['variations'] = $this->get_product_variations($product);
        }
        
        // Add attributes
        $product_data['attributes'] = $this->get_product_attributes($product);
        
        return $product_data;
    }
    
    /**
     * Get product variations for variable products
     */
    private function get_product_variations($product) {
        $variations = array();
        $variation_ids = $product->get_children();
        
        foreach ($variation_ids as $variation_id) {
            $variation = wc_get_product($variation_id);
            if (!$variation) {
                continue;
            }
            
            // Get shipping class for variation
            $var_shipping_class = $variation->get_shipping_class();
            $var_shipping_class_id = '';
            if (!empty($var_shipping_class)) {
                $shipping_term = get_term_by('slug', $var_shipping_class, 'product_shipping_class');
                if ($shipping_term) {
                    $var_shipping_class_id = $shipping_term->term_id;
                }
            }
            
            // Get sale dates
            $sale_from = $variation->get_date_on_sale_from();
            $sale_to = $variation->get_date_on_sale_to();
            
            // Get barcode/gtin for variation (stored in _wc_gtin or _gtin post meta)
            $var_barcode = get_post_meta($variation->get_id(), '_wc_gtin', true)
                          ?: get_post_meta($variation->get_id(), '_gtin', true)
                          ?: get_post_meta($variation->get_id(), 'barcode', true)
                          ?: '';
            
            // Get requires_shipping setting
            $var_requires_shipping = !$variation->is_virtual();
            
            // Get taxable status
            $var_taxable = $variation->get_tax_status() === 'taxable';
            
            $variation_data = array(
                'id' => $variation->get_id(),
                'sku' => $variation->get_sku(),
                'barcode' => $var_barcode,
                'price' => $variation->get_price(),
                'regular_price' => $variation->get_regular_price(),
                'sale_price' => $variation->get_sale_price(),
                'sale_price_dates_from' => $sale_from ? $sale_from->format('c') : null,
                'sale_price_dates_to' => $sale_to ? $sale_to->format('c') : null,
                'cost' => get_post_meta($variation->get_id(), '_wc_cost', true) ?: '',
                'stock_quantity' => $variation->get_stock_quantity(),
                'stock_status' => $variation->get_stock_status(),
                'manage_stock' => $variation->get_manage_stock(),
                'low_stock_amount' => $variation->get_low_stock_amount() ?: '',
                'stock' => array(
                    'quantity' => $variation->get_stock_quantity(),
                    'manage_stock' => $variation->get_manage_stock(),
                    'stock_status' => $variation->get_stock_status(),
                    'backorders' => $variation->get_backorders(),
                    'low_stock_amount' => $variation->get_low_stock_amount() ?: '',
                ),
                'weight' => $variation->get_weight(),
                'weight_unit' => get_option('woocommerce_weight_unit'),
                'dimensions' => array(
                    'length' => $variation->get_length(),
                    'width' => $variation->get_width(),
                    'height' => $variation->get_height(),
                    'unit' => get_option('woocommerce_dimension_unit'),
                ),
                'shipping_class' => $var_shipping_class,
                'shipping_class_id' => $var_shipping_class_id,
                'tax_status' => $variation->get_tax_status(),
                'tax_class' => $variation->get_tax_class(),
                'taxable' => $var_taxable,
                'requires_shipping' => $var_requires_shipping,
                'attributes' => $variation->get_attributes(),
                'image' => array(
                    'id' => $variation->get_image_id(),
                    'src' => wp_get_attachment_url($variation->get_image_id()),
                ),
            );
            
            $variations[] = $variation_data;
        }
        
        return $variations;
    }
    
    /**
     * Get product attributes
     */
    private function get_product_attributes($product) {
        $attributes = array();
        
        foreach ($product->get_attributes() as $attribute) {
            $attr_data = array(
                'id' => $attribute->get_id(),
                'name' => $attribute->get_name(),
                'position' => $attribute->get_position(),
                'visible' => $attribute->get_visible(),
                'variation' => $attribute->get_variation(),
            );
            
            if ($attribute->is_taxonomy()) {
                $attr_data['options'] = wc_get_product_terms($product->get_id(), $attribute->get_name(), array('fields' => 'names'));
            } else {
                $attr_data['options'] = $attribute->get_options();
            }
            
            $attributes[] = $attr_data;
        }
        
        return $attributes;
    }
}
