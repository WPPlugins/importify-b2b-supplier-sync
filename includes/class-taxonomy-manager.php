<?php
/**
 * Taxonomy Manager for Importify B2B Supplier Sync Plugin
 * Manages category, collection, and brand selection
 */

if (!defined('ABSPATH')) {
    exit;
}

class Importify_Supplier_Taxonomy_Manager {
    
    private static $instance = null;
    
    public static function init() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function __construct() {
        add_action('wp_ajax_importify_get_taxonomies', array($this, 'ajax_get_taxonomies'));
        add_action('wp_ajax_importify_save_taxonomy_selection', array($this, 'ajax_save_taxonomy_selection'));
        add_action('wp_ajax_importify_get_taxonomy_selection', array($this, 'ajax_get_taxonomy_selection'));
        
        // Marketplace AJAX handlers
        add_action('wp_ajax_importify_save_marketplace_settings', array($this, 'ajax_save_marketplace_settings'));
        add_action('wp_ajax_importify_get_marketplace_preview', array($this, 'ajax_get_marketplace_preview'));
    }
    
    /**
     * Get all available taxonomies with their terms
     */
    public function get_taxonomies() {
        $taxonomies = array();
        
        // Get WooCommerce product categories
        $categories = get_terms(array(
            'taxonomy' => 'product_cat',
            'hide_empty' => false,
            'orderby' => 'name'
        ));
        
        if (!is_wp_error($categories)) {
            $taxonomies['categories'] = array(
                'label' => __('Categories', 'importify-b2b-supplier-sync'),
                'terms' => wp_list_pluck($categories, 'name', 'term_id')
            );
        }
        
        // Get WooCommerce product tags
        $tags = get_terms(array(
            'taxonomy' => 'product_tag',
            'hide_empty' => false,
            'orderby' => 'name'
        ));
        
        if (!is_wp_error($tags)) {
            $taxonomies['tags'] = array(
                'label' => __('Tags', 'importify-b2b-supplier-sync'),
                'terms' => wp_list_pluck($tags, 'name', 'term_id')
            );
        }
        
        // Get all product taxonomies and look for brand-related ones
        $all_taxonomies = get_object_taxonomies('product', 'objects');
        
        // Filter for brand-related taxonomies
        $brand_taxonomy = null;
        foreach ($all_taxonomies as $tax_obj) {
            $tax_name = $tax_obj->name;
            // Look for any taxonomy with "brand" in the name or label
            if (stripos($tax_name, 'brand') !== false || stripos($tax_obj->label, 'brand') !== false) {
                $brand_taxonomy = $tax_name;
                break;
            }
        }
        
        // If no brand taxonomy found with keyword search, try common brand taxonomies
        if (!$brand_taxonomy) {
            $common_brand_taxes = array('product_brand', 'pwb-brand', 'brand', 'brands');
            foreach ($common_brand_taxes as $tax) {
                if (isset($all_taxonomies[$tax])) {
                    $brand_taxonomy = $tax;
                    break;
                }
            }
        }
        
        // Get brands from the detected taxonomy
        if ($brand_taxonomy) {
            $brands = get_terms(array(
                'taxonomy' => $brand_taxonomy,
                'hide_empty' => false,
                'orderby' => 'name'
            ));
            
            if (!is_wp_error($brands) && !empty($brands)) {
                $taxonomies['brands'] = array(
                    'label' => __('Brands', 'importify-b2b-supplier-sync'),
                    'terms' => wp_list_pluck($brands, 'name', 'term_id'),
                    'taxonomy_name' => $brand_taxonomy  // Store the actual taxonomy name for later use
                );
            }
        }
        
        return $taxonomies;
    }
    
    /**
     * Save taxonomy selection for supplier
     */
    public function save_taxonomy_selection($taxonomy_type, $selected_terms) {
        $supplier_id = Importify_Supplier_Settings::get('supplier_id');
        
        if (!$supplier_id) {
            return false;
        }
        
        $option_key = 'importify_supplier_' . $taxonomy_type . '_selection_' . $supplier_id;
        update_option($option_key, $selected_terms);
        
        return true;
    }
    
    /**
     * Get saved taxonomy selection
     */
    public function get_taxonomy_selection($taxonomy_type = null) {
        $supplier_id = Importify_Supplier_Settings::get('supplier_id');
        
        if (!$supplier_id) {
            return array();
        }
        
        if ($taxonomy_type) {
            $option_key = 'importify_supplier_' . $taxonomy_type . '_selection_' . $supplier_id;
            return get_option($option_key, array());
        }
        
        // Get all taxonomy selections
        $all_selections = array();
        foreach (array('categories', 'tags', 'brands') as $type) {
            $option_key = 'importify_supplier_' . $type . '_selection_' . $supplier_id;
            $all_selections[$type] = get_option($option_key, array());
        }
        
        return $all_selections;
    }
    
    /**
     * Get products by selected taxonomies
     * Retrieves ALL products (old and new) that match selected categories, tags, or brands
     */
    public function get_products_by_taxonomy($taxonomy_type, $term_ids) {
        if (empty($term_ids)) {
            return array();
        }
        
        // Get the dynamic brand taxonomy name if needed
        $brand_taxonomy = 'product_brand';  // default
        if ($taxonomy_type === 'brands') {
            $all_taxonomies = get_object_taxonomies('product', 'objects');
            
            // Look for brand-related taxonomies
            foreach ($all_taxonomies as $tax_obj) {
                $tax_name = $tax_obj->name;
                if (stripos($tax_name, 'brand') !== false || stripos($tax_obj->label, 'brand') !== false) {
                    $brand_taxonomy = $tax_name;
                    break;
                }
            }
        }
        
        // Map taxonomy types to WooCommerce taxonomies
        $taxonomy_map = array(
            'categories' => 'product_cat',
            'tags' => 'product_tag',
            'brands' => $brand_taxonomy
        );
        
        $tax_query = array('relation' => 'OR');
        
        if (isset($taxonomy_map[$taxonomy_type])) {
            $taxonomy = $taxonomy_map[$taxonomy_type];
            $tax_query[] = array(
                'taxonomy' => $taxonomy,
                'field' => 'term_id',
                'terms' => $term_ids,
                'operator' => 'IN'
            );
        }
        
        // Query to get ALL products including old/archived ones
        $args = array(
            'post_type' => 'product',
            'posts_per_page' => -1,  // Get all products
            'post_status' => array('publish', 'pending', 'draft'),  // Include all statuses
            'tax_query' => $tax_query,
            'orderby' => 'date',
            'order' => 'DESC'
        );
        
        $products = get_posts($args);
        return $products;
    }
    
    /**
     * Get product data with taxonomy info
     */
    public function get_product_with_taxonomies($product_id) {
        $product = wc_get_product($product_id);
        
        if (!$product) {
            return null;
        }
        
        return array(
            'id' => $product->get_id(),
            'sku' => $product->get_sku(),
            'title' => $product->get_name(),
            'price' => $product->get_regular_price(),
            'categories' => $this->get_product_categories($product),
            'tags' => $this->get_product_tags($product),
            'brands' => $this->get_product_brands($product),
            'created' => $product->get_date_created() ? $product->get_date_created()->getTimestamp() : '',
            'variants' => $this->get_product_variants($product),
            'synced' => $this->is_product_synced($product->get_id())
        );
    }
    
    /**
     * Check if product is synced to the current supplier
     */
    private function is_product_synced($product_id) {
        $current_supplier_id = Importify_Supplier_Settings::get('supplier_id', '');
        if (empty($current_supplier_id)) {
            return false;
        }
        $synced_meta_key = '_importify_synced_' . $current_supplier_id;
        return get_post_meta($product_id, $synced_meta_key, true) === 'yes';
    }
    
    /**
     * Get product categories
     */
    private function get_product_categories($product) {
        $categories = get_the_terms($product->get_id(), 'product_cat');
        
        if (is_wp_error($categories) || empty($categories)) {
            return array();
        }
        
        return wp_list_pluck($categories, 'name', 'term_id');
    }
    
    /**
     * Get product tags
     */
    private function get_product_tags($product) {
        $tags = get_the_terms($product->get_id(), 'product_tag');
        
        if (is_wp_error($tags) || empty($tags)) {
            return array();
        }
        
        return wp_list_pluck($tags, 'name', 'term_id');
    }
    
    /**
     * Get product brands
     */
    private function get_product_brands($product) {
        // Detect the brand taxonomy dynamically
        $all_taxonomies = get_object_taxonomies('product', 'objects');
        $brand_taxonomy = null;
        
        // Look for brand-related taxonomies
        foreach ($all_taxonomies as $tax_obj) {
            $tax_name = $tax_obj->name;
            if (stripos($tax_name, 'brand') !== false || stripos($tax_obj->label, 'brand') !== false) {
                $brand_taxonomy = $tax_name;
                break;
            }
        }
        
        if (!$brand_taxonomy) {
            return array();
        }
        
        $brands = get_the_terms($product->get_id(), $brand_taxonomy);
        
        if (is_wp_error($brands) || empty($brands)) {
            return array();
        }
        
        return wp_list_pluck($brands, 'name', 'term_id');
    }
    
    /**
     * Get product variants (for variable products)
     */
    private function get_product_variants($product) {
        if (!$product->is_type('variable')) {
            return array();
        }
        
        $variants = array();
        $variation_ids = $product->get_children();
        
        foreach ($variation_ids as $variation_id) {
            $variation = wc_get_product($variation_id);
            
            if (!$variation) {
                continue;
            }
            
            $attributes = $variation->get_attributes();
            
            $variants[] = array(
                'id' => $variation->get_id(),
                'sku' => $variation->get_sku(),
                'attributes' => $attributes,
                'price' => $variation->get_regular_price(),
                'stock' => $variation->get_stock_quantity(),
                'image' => wp_get_attachment_url($variation->get_image_id())
            );
        }
        
        return $variants;
    }
    
    /**
     * AJAX: Get taxonomies
     */
    public function ajax_get_taxonomies() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $taxonomies = $this->get_taxonomies();
        wp_send_json_success($taxonomies);
    }
    
    /**
     * AJAX: Save taxonomy selection
     */
    public function ajax_save_taxonomy_selection() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $selection_json = isset($_POST['selection']) ? json_decode(wp_unslash($_POST['selection']), true) : null;
        if (is_array($selection_json)) {
            foreach (array('categories', 'tags', 'brands') as $taxonomy_type) {
                $selected_terms = isset($selection_json[$taxonomy_type]) && is_array($selection_json[$taxonomy_type])
                    ? array_map('absint', $selection_json[$taxonomy_type])
                    : array();
                $this->save_taxonomy_selection($taxonomy_type, $selected_terms);
            }
        } else {
            $taxonomy_type = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : '';
            $selected_terms = isset($_POST['terms']) && is_array($_POST['terms'])
                ? array_map('absint', $_POST['terms'])
                : array();

            if (!in_array($taxonomy_type, array('categories', 'tags', 'brands'), true)) {
                wp_send_json_error('Invalid taxonomy type');
            }

            $this->save_taxonomy_selection($taxonomy_type, $selected_terms);
        }

        $backend_result = $this->sync_taxonomy_selection_to_backend();
        
        // Get updated stats
        $stats = $this->get_selected_products_stats();
        
        wp_send_json_success(array(
            'message' => __('Selection saved successfully', 'importify-b2b-supplier-sync'),
            'stats' => $stats,
            'sync_queued' => !empty($backend_result['task_triggered']),
            'sync_error' => $backend_result['error'] ?? '',
        ));
    }

    /**
     * Persist the local selection in Django and trigger an immediate WooCommerce sync.
     */
    private function sync_taxonomy_selection_to_backend() {
        $supplier_id = Importify_Supplier_Settings::get('supplier_id');
        if (!$supplier_id) {
            return array('success' => false, 'error' => __('Supplier ID is missing.', 'importify-b2b-supplier-sync'));
        }

        $selection = $this->get_taxonomy_selection();
        $api_client = new Importify_Supplier_API_Client();
        $response = $api_client->save_product_selection($supplier_id, array(
            'selected_categories' => array_values($selection['categories']),
            'selected_tags' => array_values($selection['tags']),
            'selected_brands' => array_values($selection['brands']),
        ));

        if (empty($response['success'])) {
            return array(
                'success' => false,
                'error' => $response['error'] ?? __('Could not queue the product sync.', 'importify-b2b-supplier-sync'),
            );
        }

        $body = $response['data'] ?? array();
        return array(
            'success' => true,
            'task_triggered' => !empty($body['task_triggered']),
            'error' => '',
        );
    }
    
    /**
     * AJAX: Get taxonomy selection
     */
    public function ajax_get_taxonomy_selection() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $selection = $this->get_taxonomy_selection();
        wp_send_json_success($selection);
    }
    
    /**
     * Get stats for selected products
     * Retrieves stats including total products from all selected taxonomies
     */
    public function get_selected_products_stats() {
        $selection = $this->get_taxonomy_selection();
        $all_product_ids = array();
        
        // Collect all products from all selected taxonomies
        foreach ($selection as $type => $term_ids) {
            if (!empty($term_ids)) {
                $products = $this->get_products_by_taxonomy($type, $term_ids);
                foreach ($products as $product) {
                    $all_product_ids[$product->ID] = true;  // Use ID as key to avoid duplicates
                }
            }
        }
        
        return array(
            'total_products' => count($all_product_ids),
            'categories' => count($selection['categories'] ?? array()),
            'tags' => count($selection['tags'] ?? array()),
            'brands' => count($selection['brands'] ?? array())
        );
    }
    
    // =========================================================================
    // MARKETPLACE METHODS
    // =========================================================================
    
    /**
     * Get marketplace settings for supplier
     */
    public function get_marketplace_settings() {
        $supplier_id = Importify_Supplier_Settings::get('supplier_id');
        
        if (!$supplier_id) {
            return array(
                'enabled' => false,
                'categories' => array(),
                'tags' => array(),
                'brands' => array()
            );
        }
        
        return array(
            'enabled' => get_option('importify_marketplace_enabled_' . $supplier_id, false),
            'categories' => get_option('importify_marketplace_categories_' . $supplier_id, array()),
            'tags' => get_option('importify_marketplace_tags_' . $supplier_id, array()),
            'brands' => get_option('importify_marketplace_brands_' . $supplier_id, array())
        );
    }
    
    /**
     * Save marketplace settings
     */
    public function save_marketplace_settings($settings) {
        $supplier_id = Importify_Supplier_Settings::get('supplier_id');
        
        if (!$supplier_id) {
            return false;
        }
        
        update_option('importify_marketplace_enabled_' . $supplier_id, $settings['enabled']);
        update_option('importify_marketplace_categories_' . $supplier_id, $settings['categories']);
        update_option('importify_marketplace_tags_' . $supplier_id, $settings['tags']);
        update_option('importify_marketplace_brands_' . $supplier_id, $settings['brands']);
        
        // Sync marketplace settings to Importify Server
        $this->sync_marketplace_settings_to_backend($settings);
        
        return true;
    }
    
    /**
     * Sync marketplace settings to Importify Server
     */
    private function sync_marketplace_settings_to_backend($settings) {
        $api_client = new Importify_Supplier_API_Client();
        $supplier_id = Importify_Supplier_Settings::get('supplier_id');
        $api_token = Importify_Supplier_Settings::get('api_token');
        
        if (!$supplier_id || !$api_token) {
            error_log("Importify: sync_marketplace_settings_to_backend - Missing supplier_id or api_token");
            return false;
        }
        
        // Prepare data for backend
        $data = array(
            'publish_to_marketplace' => $settings['enabled'],
            'marketplace_categories' => $settings['categories'],
            'marketplace_tags' => $settings['tags'],
            'marketplace_brands' => $settings['brands']
        );
        
        error_log("Importify: sync_marketplace_settings_to_backend - Sending to Django:");
        error_log("  supplier_id: " . $supplier_id);
        error_log("  data: " . json_encode($data));
        
        // Send to Importify Server using the API client method
        $response = $api_client->update_marketplace_settings($supplier_id, $data);
        
        error_log("Importify: sync_marketplace_settings_to_backend - Response: " . json_encode($response));
        
        if (isset($response['success']) && $response['success']) {
            error_log("Importify: Marketplace settings synced successfully to Django");
            return true;
        } else {
            error_log("Importify: Failed to sync marketplace settings to Django. Response: " . json_encode($response));
            return false;
        }
    }
    
    /**
     * Get products matching marketplace selections
     */
    public function get_marketplace_products($limit = -1) {
        $settings = $this->get_marketplace_settings();
        
        if (!$settings['enabled']) {
            return array();
        }
        
        $all_product_ids = array();
        
        // Get products from marketplace categories
        if (!empty($settings['categories'])) {
            $products = $this->get_products_by_taxonomy_name('categories', $settings['categories']);
            foreach ($products as $product) {
                $all_product_ids[$product->ID] = true;
            }
        }
        
        // Get products from marketplace tags
        if (!empty($settings['tags'])) {
            $products = $this->get_products_by_taxonomy_name('tags', $settings['tags']);
            foreach ($products as $product) {
                $all_product_ids[$product->ID] = true;
            }
        }
        
        // Get products from marketplace brands
        if (!empty($settings['brands'])) {
            $products = $this->get_products_by_taxonomy_name('brands', $settings['brands']);
            foreach ($products as $product) {
                $all_product_ids[$product->ID] = true;
            }
        }
        
        // Convert to product objects
        $products = array();
        $count = 0;
        foreach (array_keys($all_product_ids) as $product_id) {
            if ($limit > 0 && $count >= $limit) {
                break;
            }
            $product_data = $this->get_product_with_taxonomies($product_id);
            if ($product_data) {
                $products[] = $product_data;
                $count++;
            }
        }
        
        return $products;
    }
    
    /**
     * Get products by taxonomy name (instead of ID)
     */
    public function get_products_by_taxonomy_name($taxonomy_type, $term_names) {
        if (empty($term_names)) {
            return array();
        }
        
        // Map taxonomy types to WooCommerce taxonomies
        $taxonomy_map = array(
            'categories' => 'product_cat',
            'tags' => 'product_tag',
            'brands' => $this->get_brand_taxonomy()
        );
        
        if (!isset($taxonomy_map[$taxonomy_type])) {
            return array();
        }
        
        $taxonomy = $taxonomy_map[$taxonomy_type];
        
        $tax_query = array(
            array(
                'taxonomy' => $taxonomy,
                'field' => 'name',
                'terms' => $term_names,
                'operator' => 'IN'
            )
        );
        
        $args = array(
            'post_type' => 'product',
            'posts_per_page' => -1,
            'post_status' => array('publish'),
            'tax_query' => $tax_query,
            'orderby' => 'date',
            'order' => 'DESC'
        );
        
        return get_posts($args);
    }
    
    /**
     * Get the brand taxonomy name
     */
    private function get_brand_taxonomy() {
        $all_taxonomies = get_object_taxonomies('product', 'objects');
        
        foreach ($all_taxonomies as $tax_obj) {
            $tax_name = $tax_obj->name;
            if (stripos($tax_name, 'brand') !== false || stripos($tax_obj->label, 'brand') !== false) {
                return $tax_name;
            }
        }
        
        return 'product_brand';
    }
    
    /**
     * Check if a product should be visible on marketplace
     */
    public function is_product_in_marketplace($product_id) {
        $settings = $this->get_marketplace_settings();
        
        if (!$settings['enabled']) {
            return false;
        }
        
        $product = wc_get_product($product_id);
        if (!$product) {
            return false;
        }
        
        // Check categories
        if (!empty($settings['categories'])) {
            $product_cats = $this->get_product_categories($product);
            foreach ($product_cats as $cat_name) {
                if (in_array($cat_name, $settings['categories'])) {
                    return true;
                }
            }
        }
        
        // Check tags
        if (!empty($settings['tags'])) {
            $product_tags = $this->get_product_tags($product);
            foreach ($product_tags as $tag_name) {
                if (in_array($tag_name, $settings['tags'])) {
                    return true;
                }
            }
        }
        
        // Check brands
        if (!empty($settings['brands'])) {
            $product_brands = $this->get_product_brands($product);
            foreach ($product_brands as $brand_name) {
                if (in_array($brand_name, $settings['brands'])) {
                    return true;
                }
            }
        }
        
        return false;
    }
    
    /**
     * AJAX: Save marketplace settings
     */
    public function ajax_save_marketplace_settings() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        // Handle boolean coming as string 'true'/'false' or actual boolean
        $publish_value = isset($_POST['publish_to_marketplace']) ? $_POST['publish_to_marketplace'] : false;
        $is_enabled = ($publish_value === 'true' || $publish_value === '1' || $publish_value === true);
        
        $settings = array(
            'enabled' => $is_enabled,
            'categories' => isset($_POST['marketplace_categories']) ? array_map('sanitize_text_field', $_POST['marketplace_categories']) : array(),
            'tags' => isset($_POST['marketplace_tags']) ? array_map('sanitize_text_field', $_POST['marketplace_tags']) : array(),
            'brands' => isset($_POST['marketplace_brands']) ? array_map('sanitize_text_field', $_POST['marketplace_brands']) : array()
        );
        
        $this->save_marketplace_settings($settings);
        
        // Get product count
        $products = $this->get_marketplace_products();
        
        wp_send_json_success(array(
            'message' => __('Marketplace settings saved successfully', 'importify-b2b-supplier-sync'),
            'product_count' => count($products)
        ));
    }
    
    /**
     * AJAX: Get marketplace preview products
     */
    public function ajax_get_marketplace_preview() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        // Get total count of all marketplace products
        $all_marketplace_products = $this->get_marketplace_products(-1); // No limit
        $total_product_count = count($all_marketplace_products);
        
        // Get up to 10 products for preview display
        $preview_products = $this->get_marketplace_products(10);
        
        // Format products for preview
        $formatted_products = array();
        foreach ($preview_products as $product_data) {
            $product = wc_get_product($product_data['id']);
            if (!$product) {
                continue;
            }
            
            // Get valid price (use regular price, fall back to sale price, then price)
            $regular_price = $product->get_regular_price();
            $sale_price = $product->get_sale_price();
            $price = $product->get_price();
            
            // Use the first available price
            $display_price = $regular_price;
            if (empty($display_price)) {
                $display_price = $sale_price;
            }
            if (empty($display_price)) {
                $display_price = $price;
            }
            
            // Skip products without any pricing
            if (empty($display_price) || $display_price < 0) {
                continue;
            }
            
            // Get product image
            $image_id = $product->get_image_id();
            $image_url = $image_id ? wp_get_attachment_url($image_id) : wc_placeholder_img_src();
            
            // Format price with 2 decimal places
            $formatted_price = number_format((float)$display_price, 2, '.', '');
            
            $formatted_products[] = array(
                'woocommerce' => array(
                    'sku' => $product->get_sku(),
                    'title' => $product->get_name(),
                    'images' => array($image_url),
                    'pricing' => array(
                        'regular_price' => $formatted_price,
                        'raw_price' => $display_price
                    )
                )
            );
        }
        
        wp_send_json_success(array(
            'total_product_count' => $total_product_count,
            'preview_product_count' => count($formatted_products),
            'currency_symbol' => get_woocommerce_currency_symbol(),
            'products' => $formatted_products
        ));
    }
}
