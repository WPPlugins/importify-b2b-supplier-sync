<?php
/**
 * Product Selector for Importify B2B Supplier Sync Plugin
 * Handles WooCommerce product selection and syncing
 */

if (!defined('ABSPATH')) {
    exit;
}

class Importify_Supplier_Product_Selector {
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
        
        // AJAX handlers
        add_action('wp_ajax_importify_get_wc_products', array($this, 'ajax_get_wc_products'));
        add_action('wp_ajax_importify_sync_product', array($this, 'ajax_sync_product'));
        add_action('wp_ajax_importify_bulk_sync', array($this, 'ajax_bulk_sync'));
        add_action('wp_ajax_importify_toggle_product_status', array($this, 'ajax_toggle_product_status'));
        add_action('wp_ajax_importify_permanent_delete_product', array($this, 'ajax_permanent_delete_product'));
        add_action('wp_ajax_importify_bulk_delete_products', array($this, 'ajax_bulk_delete_products'));
        add_action('wp_ajax_importify_get_taxonomies', array($this, 'ajax_get_taxonomies'));
        add_action('wp_ajax_importify_sync_by_taxonomy', array($this, 'ajax_sync_by_taxonomy'));
        add_action('wp_ajax_importify_update_products', array($this, 'ajax_update_products'));
        
        // Batch sync handlers for progress tracking
        add_action('wp_ajax_importify_sync_batch', array($this, 'ajax_sync_batch'));
        add_action('wp_ajax_importify_get_taxonomy_products', array($this, 'ajax_get_taxonomy_products'));
        add_action('wp_ajax_importify_update_products_batch', array($this, 'ajax_update_products_batch'));
        add_action('wp_ajax_importify_get_synced_product_ids', array($this, 'ajax_get_synced_product_ids'));
    }
    
    /**
     * Get WooCommerce products
     */
    public function get_woocommerce_products($args = array()) {
        $default_args = array(
            'post_type' => 'product',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC'
        );
        
        $args = wp_parse_args($args, $default_args);
        $products = get_posts($args);
        
        $result = array();
        $currency = get_woocommerce_currency();
        $currency_symbol = get_woocommerce_currency_symbol();
        
        // Get current supplier ID to check supplier-specific sync status (outside loop for efficiency)
        $current_supplier_id = Importify_Supplier_Settings::get('supplier_id', '');
        $synced_meta_key = '_importify_synced_' . $current_supplier_id;
        
        foreach ($products as $post) {
            $product = wc_get_product($post->ID);
            
            if (!$product) {
                continue;
            }
            
            // Handle pricing for variable products
            $regular_price = $product->get_regular_price();
            $sale_price = $product->get_sale_price();
            $stock = $product->get_stock_quantity();
            
            if ($product->is_type('variable')) {
                $variation_prices = array();
                $total_stock = 0;
                
                foreach ($product->get_available_variations() as $variation_data) {
                    $variation = wc_get_product($variation_data['variation_id']);
                    if ($variation) {
                        $variation_prices[] = floatval($variation->get_regular_price());
                        if ($variation->managing_stock()) {
                            $total_stock += intval($variation->get_stock_quantity());
                        }
                    }
                }
                
                if (!empty($variation_prices)) {
                    $regular_price = min($variation_prices) . ' - ' . max($variation_prices);
                    $stock = $total_stock;
                }
            }
            
            // Get additional product fields for enhanced export
            $sale_price_from = $product->get_date_on_sale_from();
            $sale_price_to = $product->get_date_on_sale_to();
            
            $result[] = array(
                'id' => $product->get_id(),
                'sku' => $product->get_sku(),
                'title' => $product->get_name(),
                'description' => $product->get_description(),
                'short_description' => $product->get_short_description(),
                // Enhanced pricing data
                'price' => $regular_price,
                'regular_price' => $product->get_regular_price(),
                'sale_price' => $sale_price,
                'sale_price_dates_from' => $sale_price_from ? $sale_price_from->date('Y-m-d H:i:s') : null,
                'sale_price_dates_to' => $sale_price_to ? $sale_price_to->date('Y-m-d H:i:s') : null,
                'currency' => $currency,
                'currency_symbol' => $currency_symbol,
                'price_display' => $regular_price . ' ' . $currency_symbol,
                // Tax & Shipping info
                'tax_status' => $product->get_tax_status(), // taxable, shipping, none
                'tax_class' => $product->get_tax_class(),
                'shipping_class' => $product->get_shipping_class(),
                'shipping_class_id' => $product->get_shipping_class_id(),
                // Stock management
                'stock' => $stock,
                'manage_stock' => $product->managing_stock(),
                'stock_status' => $product->get_stock_status(), // instock, outofstock, onbackorder
                // Dimensions & Weight
                'weight' => $product->get_weight(),
                'dimensions' => array(
                    'length' => $product->get_length(),
                    'width' => $product->get_width(),
                    'height' => $product->get_height(),
                    'unit' => get_option('woocommerce_dimension_unit', 'cm'),
                ),
                'weight_unit' => get_option('woocommerce_weight_unit', 'kg'),
                'virtual' => $product->is_virtual(),
                'downloadable' => $product->is_downloadable(),
                // Visibility & Display
                'catalog_visibility' => $product->get_catalog_visibility(), // visible, catalog, search, hidden
                'featured' => $product->is_featured(),
                'menu_order' => $product->get_menu_order(),
                // Additional info
                'purchase_note' => $product->get_purchase_note(),
                'reviews_allowed' => $product->get_reviews_allowed(),
                // Product data
                'images' => $this->get_product_images($product),
                'categories' => array_map('intval', $product->get_category_ids()),
                'tags' => $this->get_product_tags($product),
                'variants' => $this->get_product_variants($product),
                'type' => $product->get_type(),
                'synced' => !empty($current_supplier_id) && get_post_meta($product->get_id(), $synced_meta_key, true) === 'yes'
            );
        }
        
        return $result;
    }
    
    /**
     * Get product images
     */
    private function get_product_images($product) {
        $images = array();
        
        // Main image
        if ($product->get_image_id()) {
            $images[] = wp_get_attachment_url($product->get_image_id());
        }
        
        // Gallery images
        $gallery_ids = $product->get_gallery_image_ids();
        foreach ($gallery_ids as $image_id) {
            $images[] = wp_get_attachment_url($image_id);
        }
        
        return $images;
    }
    
    /**
     * Get product categories with hierarchy (parent categories)
     * Returns structured array with category info including parent
     */
    private function get_product_categories($product) {
        $category_ids = $product->get_category_ids();
        $categories = array();
        
        foreach ($category_ids as $cat_id) {
            $term = get_term($cat_id, 'product_cat');
            if ($term && !is_wp_error($term)) {
                $categories[] = $term->name;
            }
        }
        
        return implode(', ', $categories);
    }
    
    /**
     * Get product categories with full hierarchy data
     * Returns detailed category structure including parent info
     */
    private function get_product_categories_detailed($product) {
        $category_ids = $product->get_category_ids();
        $categories = array();
        
        foreach ($category_ids as $cat_id) {
            $term = get_term($cat_id, 'product_cat');
            if ($term && !is_wp_error($term)) {
                $cat_data = array(
                    'id' => $term->term_id,
                    'name' => $term->name,
                    'slug' => $term->slug,
                    'parent_id' => $term->parent,
                    'parent_name' => null,
                    'parent_slug' => null,
                );
                
                // Get parent category info if exists
                if ($term->parent > 0) {
                    $parent_term = get_term($term->parent, 'product_cat');
                    if ($parent_term && !is_wp_error($parent_term)) {
                        $cat_data['parent_name'] = $parent_term->name;
                        $cat_data['parent_slug'] = $parent_term->slug;
                    }
                }
                
                $categories[] = $cat_data;
            }
        }
        
        return $categories;
    }
    
    /**
     * Get product tags as array
     */
    private function get_product_tags($product) {
        $tag_ids = $product->get_tag_ids();
        $tags = array();
        
        foreach ($tag_ids as $tag_id) {
            $term = get_term($tag_id, 'product_tag');
            if ($term && !is_wp_error($term)) {
                $tags[] = $term->name;
            }
        }
        
        return implode(', ', $tags);
    }
    
    /**
     * Get product tags with detailed info
     */
    private function get_product_tags_detailed($product) {
        $tag_ids = $product->get_tag_ids();
        $tags = array();
        
        foreach ($tag_ids as $tag_id) {
            $term = get_term($tag_id, 'product_tag');
            if ($term && !is_wp_error($term)) {
                $tags[] = array(
                    'id' => $term->term_id,
                    'name' => $term->name,
                    'slug' => $term->slug,
                );
            }
        }
        
        return $tags;
    }
    
    /**
     * Get product brand (from pa_brand attribute)
     */
    private function get_product_brand($product) {
        // Try multiple ways to get the brand
        
        // Method 1: Check for standard pa_brand attribute
        $brand_terms = $product->get_attribute('pa_brand');
        if (!empty($brand_terms)) {
            return is_array($brand_terms) ? implode(', ', $brand_terms) : $brand_terms;
        }
        
        // Method 2: Check for custom brand attribute (without 'pa_' prefix)
        $brand_terms = $product->get_attribute('brand');
        if (!empty($brand_terms)) {
            return is_array($brand_terms) ? implode(', ', $brand_terms) : $brand_terms;
        }
        
        // Method 3: Check for brand in product meta
        $brand = get_post_meta($product->get_id(), '_brand', true);
        if (!empty($brand)) {
            return $brand;
        }
        
        // Method 4: Check for brand in WooCommerce meta
        $brand = get_post_meta($product->get_id(), '_product_brand', true);
        if (!empty($brand)) {
            return $brand;
        }
        
        // Method 5: Check for Yoast brand (common plugin)
        $brand = get_post_meta($product->get_id(), '_yoast_wpseo_brand', true);
        if (!empty($brand)) {
            return $brand;
        }
        
        // Method 6: Get brand from a "brand" taxonomy if it exists
        $terms = wp_get_post_terms($product->get_id(), 'product_brand');
        if (!is_wp_error($terms) && !empty($terms)) {
            $brand_names = wp_list_pluck($terms, 'name');
            return implode(', ', $brand_names);
        }
        
        // Method 7: Try common brand variations
        $brand_taxonomies = array('pwb-brand', 'product-brand', 'brand');
        foreach ($brand_taxonomies as $tax) {
            if (taxonomy_exists($tax)) {
                $terms = wp_get_post_terms($product->get_id(), $tax);
                if (!is_wp_error($terms) && !empty($terms)) {
                    $brand_names = wp_list_pluck($terms, 'name');
                    return implode(', ', $brand_names);
                }
            }
        }
        
        return null;
    }
    
    /**
     * Get SEO data for product
     * Returns SEO-optimized fields for both WooCommerce and Shopify
     */
    private function get_product_seo_data($product) {
        // Get full description or short description
        $full_description = $product->get_description();
        $short_description = $product->get_short_description();
        
        // Use full description, fallback to short description
        $seo_text = !empty($full_description) ? $full_description : $short_description;
        
        // Strip HTML tags and decode entities
        $seo_text = wp_strip_all_tags($seo_text);
        $seo_text = html_entity_decode($seo_text, ENT_QUOTES, 'UTF-8');
        
        // Clean up whitespace and line breaks
        $seo_text = preg_replace('/\s+/', ' ', $seo_text);
        $seo_text = trim($seo_text);
        
        // Limit to 160 characters for SEO description
        $seo_description = substr($seo_text, 0, 160);
        if (strlen($seo_text) > 160) {
            // Try to break at last space before 160 chars
            $seo_description = substr($seo_description, 0, strrpos($seo_description, ' '));
        }
        
        // Get first image URL
        $image_urls = $this->get_product_images($product);
        $seo_image_url = !empty($image_urls) ? $image_urls[0] : null;
        
        return array(
            'seo_product_title' => $product->get_name(),
            'seo_description' => $seo_description,
            'seo_image_url' => $seo_image_url,
            'seo_keyword' => $product->get_name()
        );
    }
    
    /**
     * Format product data for Shopify
     * Maps WooCommerce product data to Shopify API format
     */
    private function format_product_for_shopify($product) {
        // Convert WooCommerce tags to Shopify collections
        $tags = $this->get_product_tags($product);
        $collections = !empty($tags) ? array_map('trim', explode(',', $tags)) : array();
        
        // Create URL-friendly handle from product title
        $handle = sanitize_title($product->get_name());
        
        // Get product images for Shopify
        $images = array();
        $image_urls = $this->get_product_images($product);
        foreach ($image_urls as $url) {
            $images[] = array(
                'src' => $url,
                'alt' => $product->get_name()
            );
        }
        
        // Format variants for Shopify
        $shopify_variants = array();
        
        if ($product->is_type('variable')) {
            // Variable product - use variations
            foreach ($product->get_available_variations() as $variation_data) {
                $variation = wc_get_product($variation_data['variation_id']);
                if ($variation) {
                    $shopify_variants[] = array(
                        'title' => $this->get_shopify_variant_title($variation),
                        'sku' => $variation->get_sku() ?: $variation->get_id(),
                        'price' => (float)$variation->get_regular_price(),
                        'compare_at_price' => (float)$variation->get_sale_price() ?: null,
                        'weight' => (float)$variation->get_weight() ?: null,
                        'weight_unit' => 'kg',
                        'inventory_quantity' => (int)$variation->get_stock_quantity() ?: 0,
                        'option1' => $this->get_shopify_variant_option($variation, 1),
                        'option2' => $this->get_shopify_variant_option($variation, 2),
                        'option3' => $this->get_shopify_variant_option($variation, 3)
                    );
                }
            }
        }
        
        // If no variants or simple product, create default variant
        if (empty($shopify_variants)) {
            $shopify_variants[] = array(
                'title' => 'Default Title',
                'sku' => $product->get_sku() ?: $product->get_id(),
                'price' => (float)$product->get_regular_price(),
                'compare_at_price' => (float)$product->get_sale_price() ?: null,
                'weight' => (float)$product->get_weight() ?: null,
                'weight_unit' => 'kg',
                'inventory_quantity' => (int)$product->get_stock_quantity() ?: 0,
                'option1' => null,
                'option2' => null,
                'option3' => null
            );
        }
        
        return array(
            'title' => $product->get_name(),
            'handle' => $handle,
            'body_html' => $product->get_description(),
            'product_type' => $this->get_product_categories($product),
            'vendor' => $this->get_product_brand($product) ?: 'Default',
            'tags' => implode(', ', $collections),
            'collections' => $collections,
            'status' => 'draft',
            'published_at' => null,
            'images' => $images,
            'variants' => $shopify_variants,
            'options' => $this->get_shopify_product_options($product),
            'weight' => array(
                'value' => (float)$product->get_weight() ?: 0,
                'unit' => 'kg'
            ),
            'metafields' => array(
                array(
                    'namespace' => 'importify',
                    'key' => 'source_product_id',
                    'value' => (string)$product->get_id(),
                    'type' => 'string'
                ),
                array(
                    'namespace' => 'importify',
                    'key' => 'source_platform',
                    'value' => 'woocommerce',
                    'type' => 'string'
                )
            )
        ) + $this->get_product_seo_data($product);
    }
    
    /**
     * Get Shopify variant title from variation attributes
     */
    private function get_shopify_variant_title($variation) {
        $attributes = $variation->get_attributes();
        if (empty($attributes)) {
            return 'Default Title';
        }
        
        $titles = array();
        foreach ($attributes as $key => $value) {
            if (!empty($value)) {
                $titles[] = ucfirst($value);
            }
        }
        
        return !empty($titles) ? implode(' / ', $titles) : 'Default Title';
    }
    
    /**
     * Get specific variant option value for Shopify
     */
    private function get_shopify_variant_option($variation, $option_index) {
        $attributes = $variation->get_attributes();
        if (empty($attributes)) {
            return null;
        }
        
        $values = array_values($attributes);
        return isset($values[$option_index - 1]) ? $values[$option_index - 1] : null;
    }
    
    /**
     * Get product options for Shopify (size, color, etc.)
     */
    private function get_shopify_product_options($product) {
        if (!$product->is_type('variable')) {
            return array();
        }
        
        $options = array();
        $attributes = $product->get_attributes();
        $option_index = 1;
        
        foreach ($attributes as $attr) {
            if ($option_index > 3) break;
            
            $option_name = wc_attribute_label($attr->get_name());
            $terms = $attr->get_terms();
            $values = array();
            
            // Ensure $terms is an array before iterating
            if (is_array($terms) || is_object($terms)) {
                foreach ($terms as $term) {
                    $values[] = $term->name;
                }
            }
            
            $options[] = array(
                'name' => $option_name,
                'position' => $option_index,
                'values' => $values
            );
            
            $option_index++;
        }
        
        return $options;
    }
    
    private function get_product_variants($product) {
        if (!$product->is_type('variable')) {
            return array();
        }
        
        $variants = array();
        $variations = $product->get_available_variations();
        
        foreach ($variations as $variation) {
            $wc_variation = wc_get_product($variation['variation_id']);
            $stock_quantity = 0;
            $variant_image = null;
            
            if ($wc_variation) {
                $stock = $wc_variation->get_stock_quantity();
                if ($stock !== null) {
                    $stock_quantity = (int)$stock;
                } else {
                    // If not managing stock, try to get stock from meta or fallback to 0
                    $meta_stock = get_post_meta($variation['variation_id'], '_stock', true);
                    $stock_quantity = is_numeric($meta_stock) ? (int)$meta_stock : 0;
                }
                
                // Get variant image
                $image_id = $wc_variation->get_image_id();
                if ($image_id) {
                    $variant_image = wp_get_attachment_url($image_id);
                }
            }
            
            $variants[] = array(
                // Basic variant data
                'id' => $variation['variation_id'],
                'sku' => $variation['sku'],
                'price' => $variation['display_price'],
                'regular_price' => $wc_variation ? $wc_variation->get_regular_price() : $variation['display_price'],
                'sale_price' => $wc_variation ? $wc_variation->get_sale_price() : null,
                'attributes' => $variation['attributes'],
                // Stock management
                'stock_quantity' => $stock_quantity,
                'manage_stock' => $wc_variation ? $wc_variation->managing_stock() : false,
                'stock_status' => $wc_variation ? $wc_variation->get_stock_status() : 'instock',
                'low_stock_amount' => $wc_variation ? $wc_variation->get_low_stock_amount() : null,
                'backorders' => $wc_variation ? $wc_variation->get_backorders() : 'no', // no, notify, yes
                // Dimensions & Weight
                'weight' => $wc_variation ? $wc_variation->get_weight() : null,
                'dimensions' => $wc_variation ? array(
                    'length' => $wc_variation->get_length(),
                    'width' => $wc_variation->get_width(),
                    'height' => $wc_variation->get_height(),
                    'unit' => get_option('woocommerce_dimension_unit', 'cm'),
                ) : null,
                'weight_unit' => get_option('woocommerce_weight_unit', 'kg'),
                // Tax & Shipping
                'tax_status' => $wc_variation ? $wc_variation->get_tax_status() : 'taxable',
                'tax_class' => $wc_variation ? $wc_variation->get_tax_class() : '',
                'shipping_class' => $wc_variation ? $wc_variation->get_shipping_class() : '',
                'shipping_class_id' => $wc_variation ? $wc_variation->get_shipping_class_id() : '',
                // Images
                'image' => $variant_image,  // Original WooCommerce URL
                's3_image' => null  // Will be populated after S3 upload
            );
        }
        
        return $variants;
    }
    
    /**
     * Get product tax status
     * Returns: 'taxable', 'shipping', or 'none'
     */
    private function get_product_tax_status($product) {
        return $product->get_tax_status() ?: 'taxable';
    }
    
    /**
     * Get product tax class
     * Returns the tax class slug (e.g., 'standard', 'reduced-rate', etc.)
     */
    private function get_product_tax_class($product) {
        return $product->get_tax_class() ?: 'standard';
    }
    
    /**
     * Get product shipping class
     * Returns shipping class ID and slug
     */
    private function get_product_shipping_class($product) {
        $shipping_class_id = $product->get_shipping_class_id();
        $shipping_class = $product->get_shipping_class();
        
        return array(
            'id' => $shipping_class_id ? intval($shipping_class_id) : null,
            'slug' => $shipping_class ?: 'standard-shipping',
            'name' => !empty($shipping_class) ? ucwords(str_replace('-', ' ', $shipping_class)) : 'Standard Shipping'
        );
    }
    
    /**
     * Get product catalog visibility
     * Returns: 'visible', 'catalog', 'search', or 'hidden'
     */
    private function get_product_catalog_visibility($product) {
        return $product->get_catalog_visibility() ?: 'visible';
    }
    
    /**
     * Check if product is featured
     */
    private function is_product_featured($product) {
        return $product->is_featured();
    }
    
    /**
     * Check if reviews are allowed
     */
    private function reviews_allowed($product) {
        return $product->get_reviews_allowed();
    }
    
    /**
     * Get product sale price with date ranges
     * Returns array with sale_price, sale_price_dates_from, sale_price_dates_to
     */
    private function get_product_sale_price_data($product) {
        $sale_price = $product->get_sale_price();
        $date_on_sale_from = $product->get_date_on_sale_from();
        $date_on_sale_to = $product->get_date_on_sale_to();
        
        return array(
            'price' => !empty($sale_price) ? floatval($sale_price) : null,
            'date_from' => $date_on_sale_from ? $date_on_sale_from->date('Y-m-d H:i:s') : null,
            'date_to' => $date_on_sale_to ? $date_on_sale_to->date('Y-m-d H:i:s') : null,
            'is_on_sale' => $product->is_on_sale()
        );
    }
    
    /**
     * Get enhanced variant data with all WooCommerce fields
     */
    private function get_product_variants_enhanced($product) {
        if (!$product->is_type('variable')) {
            return array();
        }
        
        $variants = array();
        $variations = $product->get_available_variations();
        
        foreach ($variations as $variation) {
            $var_product = wc_get_product($variation['variation_id']);
            if (!$var_product) {
                continue;
            }
            
            // Get variant image
            $variant_image_id = $var_product->get_image_id();
            $variant_image = $variant_image_id ? wp_get_attachment_url($variant_image_id) : '';
            
            // Get variant attributes
            $attributes = $var_product->get_attributes();
            $attr_string = array();
            foreach ($attributes as $key => $value) {
                $clean_key = str_replace('attribute_', '', $key);
                $attr_string[] = ucfirst(str_replace('-', ' ', $clean_key)) . ': ' . $value;
            }
            
            // Get sale price data
            $sale_price_data = $this->get_product_sale_price_data($var_product);
            
            // Get shipping class
            $shipping_class = $this->get_product_shipping_class($var_product);
            
            $variants[] = array(
                'id' => (string)$var_product->get_id(),
                'sku' => $var_product->get_sku() ?: 'variant-' . $var_product->get_id(),
                'title' => implode(' / ', $attr_string) ?: 'Variant',
                'description' => $var_product->get_description(),
                'price' => floatval($var_product->get_regular_price()),
                'regular_price' => floatval($var_product->get_regular_price()),
                'sale_price' => $sale_price_data['price'],
                'sale_price_dates_from' => $sale_price_data['date_from'],
                'sale_price_dates_to' => $sale_price_data['date_to'],
                'is_on_sale' => $sale_price_data['is_on_sale'],
                'cost' => floatval(get_post_meta($var_product->get_id(), '_wc_cost', true) ?: 0),  // Safe cost retrieval for variations
                'attributes' => $attributes,
                'weight' => $var_product->get_weight() ?: '',
                'weight_unit' => 'kg',
                'dimensions' => array(
                    'length' => $var_product->get_length() ?: '',
                    'width' => $var_product->get_width() ?: '',
                    'height' => $var_product->get_height() ?: '',
                    'unit' => 'cm'
                ),
                'stock_quantity' => intval($var_product->get_stock_quantity() ?: 0),
                'stock' => array(
                    'quantity' => intval($var_product->get_stock_quantity() ?: 0),
                    'manage_stock' => $var_product->managing_stock(),
                    'stock_status' => $var_product->get_stock_status(),
                    'backorders' => $var_product->get_backorders(),
                    'low_stock_amount' => $var_product->get_low_stock_amount(),
                ),
                'tax_status' => $this->get_product_tax_status($var_product),
                'tax_class' => $this->get_product_tax_class($var_product),
                'shipping_class' => $shipping_class,
                'backorders' => $var_product->get_backorders(),
                'low_stock_amount' => $var_product->get_low_stock_amount(),
                'image' => $variant_image,
                's3_image' => null
            );
        }
        
        return $variants;
    }
    
    /**
     * Get product menu order
     */
    private function get_product_menu_order($product) {
        $post = get_post($product->get_id());
        return intval($post->menu_order);
    }
    
    /**
     * Get product virtual/downloadable status
     */
    private function get_product_virtual_downloadable($product) {
        return array(
            'virtual' => $product->is_virtual(),
            'downloadable' => $product->is_downloadable(),
            'downloads' => $product->get_downloads()
        );
    }
    
    /**
     * Get product purchase note
     */
    private function get_product_purchase_note($product) {
        return $product->get_purchase_note() ?: '';
    }
    
    /**
     * Get upsell and cross-sell product IDs
     */
    private function get_product_related($product) {
        return array(
            'upsell_ids' => $product->get_upsell_ids(),
            'cross_sell_ids' => $product->get_cross_sell_ids()
        );
    }
    
    /**
     * Sync product to Importify
     */
    public function sync_to_importify($product_id, $supplier_id, $wholesale_price = null, $skip_sku_registration = false) {
        try {
            error_log("sync_to_importify: Starting for product {$product_id}");
            
            $product = wc_get_product($product_id);
            
            if (!$product) {
                error_log("sync_to_importify: Product {$product_id} not found");
                return array('success' => false, 'error' => 'Product not found');
            }
            
            error_log("sync_to_importify: Product found - {$product->get_name()}");
            
            // Handle pricing - for variable products, get min price from variations
            $base_price = $wholesale_price ?: $product->get_regular_price();
            $suggested_retail_price = $product->get_regular_price();
            $stock_quantity = $product->get_stock_quantity();
            
            if ($product->is_type('variable')) {
                // Get prices and stock from variations
                $variation_prices = array();
                $total_stock = 0;
                
                foreach ($product->get_available_variations() as $variation_data) {
                    $variation = wc_get_product($variation_data['variation_id']);
                    if ($variation) {
                        $variation_prices[] = floatval($variation->get_regular_price());
                        if ($variation->managing_stock()) {
                            $total_stock += intval($variation->get_stock_quantity());
                        }
                    }
                }
                
                // Use minimum price from variations as base price
                if (!empty($variation_prices)) {
                    $base_price = $wholesale_price ?: min($variation_prices);
                    $suggested_retail_price = max($variation_prices);
                    $stock_quantity = $total_stock;
                }
            }
            
            // Get detailed category and tag data with hierarchy
            $categories_detailed = $this->get_product_categories_detailed($product);
            $tags_detailed = $this->get_product_tags_detailed($product);
            
            // Get product images (original WooCommerce URLs)
            $image_urls = $this->get_product_images($product);
            
            // Upload images to S3 (async in background - Django will handle this)
            // Images are uploaded to: content.importify.co.za/productimages/<supplier_id>/<sku>/full_0.webp
            $sku = $product->get_sku() ?: 'product-' . $product->get_id();
            
            // Upload main product images to S3 via Importify Server
            $s3_image_result = $this->upload_images_to_s3($supplier_id, $sku, $image_urls);
            
            // Use S3 URLs if upload was successful, otherwise fallback to original URLs
            $final_image_urls = $image_urls;
            $s3_images_detailed = array();
            if ($s3_image_result['success'] && !empty($s3_image_result['data']['images'])) {
                $s3_images = $s3_image_result['data']['images'];
                $final_image_urls = array_filter(array_map(function($img) {
                    return isset($img['full']) ? $img['full'] : null;
                }, $s3_images));
                $s3_images_detailed = $s3_images;
                error_log("sync_to_importify: Using S3 image URLs for SKU {$sku}");
            } else {
                error_log("sync_to_importify: Using original image URLs for SKU {$sku}");
            }
            
            // Get variants and upload their images to S3
            $variants = $this->get_product_variants($product);
            $variants_with_s3 = $this->upload_variant_images_to_s3($supplier_id, $sku, $variants);
            
            // Get all missing WooCommerce fields
            $tax_status = $this->get_product_tax_status($product);
            $tax_class = $this->get_product_tax_class($product);
            $shipping_class = $this->get_product_shipping_class($product);
            $catalog_visibility = $this->get_product_catalog_visibility($product);
            $is_featured = $this->is_product_featured($product);
            $reviews_allowed = $this->reviews_allowed($product);
            $sale_price_data = $this->get_product_sale_price_data($product);
            $menu_order = $this->get_product_menu_order($product);
            $virtual_downloadable = $this->get_product_virtual_downloadable($product);
            $purchase_note = $this->get_product_purchase_note($product);
            $related = $this->get_product_related($product);
            $variants_enhanced = $this->get_product_variants_enhanced($product);
            
            // Get weight unit from WooCommerce settings
            $weight_unit = get_option('woocommerce_weight_unit') ?: 'kg';
            $dimensions_unit = get_option('woocommerce_dimension_unit') ?: 'cm';
            
            // Prepare product data
            $product_data = array(
                'id' => (string)$product->get_id(),  // FIXED: Use actual product ID, not SKU
                'external_product_id' => (string)$product->get_id(),
                'sku' => $sku,
                'title' => $product->get_name(),
                'description' => $product->get_description(),
                'base_price' => $base_price,
                'suggested_retail_price' => $suggested_retail_price,
                'currency' => get_woocommerce_currency(),
                'stock_quantity' => $stock_quantity,
                'manage_stock' => $product->managing_stock(),
                'stock_status' => $product->get_stock_status(),
                'backorders' => $product->get_backorders(),
                'low_stock_amount' => $product->get_low_stock_amount(),
                'stock' => array(
                    'quantity' => intval($stock_quantity),
                    'manage_stock' => $product->managing_stock(),
                    'stock_status' => $product->get_stock_status(),
                    'backorders' => $product->get_backorders(),
                    'low_stock_amount' => $product->get_low_stock_amount(),
                ),
                'enable_stock_sync' => $product->managing_stock(),
                'categories' => $this->get_product_categories($product),  // Comma-separated string for backward compat
                'tags' => $this->get_product_tags($product),  // Comma-separated string for backward compat
                'categories_detailed' => $categories_detailed,  // NEW: Detailed category structure with parent info
                'tags_detailed' => $tags_detailed,  // NEW: Detailed tag structure
                'product_data' => array_merge(
                    array(
                        'id' => (string)$product->get_id(),
                        'sku' => $sku,
                        'title' => $product->get_name(),
                        'images' => $final_image_urls,  // S3 URLs if available, otherwise original
                        'images_detailed' => $s3_images_detailed,  // Detailed S3 URLs with all sizes
                        'fallback_images' => $image_urls,  // Original URLs as fallback
                        'description' => $product->get_description(),
                        'short_description' => $product->get_short_description(),
                        'currency_symbol' => get_woocommerce_currency_symbol(),
                        
                        // Pricing fields (CRITICAL FIX)
                        'regular_price' => floatval($product->get_regular_price()),
                        'sale_price' => $sale_price_data['price'],
                        'sale_price_dates_from' => $sale_price_data['date_from'],
                        'sale_price_dates_to' => $sale_price_data['date_to'],
                        'is_on_sale' => $sale_price_data['is_on_sale'],
                        'cost' => floatval(get_post_meta($product->get_id(), '_wc_cost', true) ?: 0),  // Safe cost retrieval
                        
                        // Weight & Dimensions with units
                        'weight' => $product->get_weight() ?: '',
                        'weight_unit' => $weight_unit,
                        'dimensions' => array(
                            'length' => $product->get_length() ?: '',
                            'width' => $product->get_width() ?: '',
                            'height' => $product->get_height() ?: '',
                            'unit' => $dimensions_unit
                        ),
                        
                        // Tax & Shipping
                        'tax_status' => $tax_status,
                        'tax_class' => $tax_class,
                        'shipping_class' => $shipping_class,
                        
                        // Visibility & Display
                        'catalog_visibility' => $catalog_visibility,
                        'featured' => $is_featured,
                        'menu_order' => $menu_order,
                        'reviews_allowed' => $reviews_allowed,
                        'purchase_note' => $purchase_note,
                        
                        // Product Type
                        'product_type' => $product->get_type(),
                        'virtual' => $virtual_downloadable['virtual'],
                        'downloadable' => $virtual_downloadable['downloadable'],
                        
                        // Stock Management
                        'manage_stock' => $product->managing_stock(),
                        'stock_status' => $product->get_stock_status(),
                        'low_stock_amount' => $product->get_low_stock_amount(),
                        'backorders' => $product->get_backorders(),
                        
                        // Related products
                        'upsell_ids' => $related['upsell_ids'],
                        'cross_sell_ids' => $related['cross_sell_ids'],
                        
                        'brand' => $this->get_product_brand($product),

                        // Stock Management
                        'stock_quantity' => $stock_quantity,
                        'manage_stock' => $product->managing_stock(),
                        'stock_status' => $product->get_stock_status(),
                        'low_stock_amount' => $product->get_low_stock_amount(),
                        'backorders' => $product->get_backorders(),
                        'stock' => array(
                            'quantity' => intval($stock_quantity),
                            'manage_stock' => $product->managing_stock(),
                            'stock_status' => $product->get_stock_status(),
                            'backorders' => $product->get_backorders(),
                            'low_stock_amount' => $product->get_low_stock_amount(),
                        ),
                        
                        // Use enhanced variants with all fields
                        'variants' => !empty($variants_enhanced) ? $variants_enhanced : $variants_with_s3,
                        'categories_detailed' => $categories_detailed,  // Also include in product_data
                        'tags_detailed' => $tags_detailed,  // Also include in product_data
                    ),
                    $this->get_product_seo_data_with_s3($product, $final_image_urls)
                ),
                'shopify' => $this->format_product_for_shopify_with_s3_variants($product, $final_image_urls, !empty($variants_enhanced) ? $variants_enhanced : $variants_with_s3)
            );
            
            error_log("sync_to_importify: Product data prepared, SKU = {$product_data['sku']}");
            error_log("sync_to_importify: Categories detailed = " . json_encode($categories_detailed));
            error_log("sync_to_importify: Tags detailed = " . json_encode($tags_detailed));
            
            // Check if already synced
            $importify_product_id = get_post_meta($product_id, '_importify_product_id', true);
            
            if ($importify_product_id) {
                // Update existing
                error_log("sync_to_importify: Updating existing product {$importify_product_id}");
                $result = $this->api_client->update_product($importify_product_id, $product_data);
            } else {
                // Create new
                error_log("sync_to_importify: Creating new product for supplier {$supplier_id}");
                $result = $this->api_client->add_product($supplier_id, $product_data);
                
                if ($result['success'] && isset($result['data']['id'])) {
                    error_log("sync_to_importify: Product created with ID {$result['data']['id']}");
                    update_post_meta($product_id, '_importify_product_id', $result['data']['id']);
                }
            }
            
            error_log("sync_to_importify: API result = " . json_encode($result));
            
            if ($result['success']) {
                // Store sync status per-supplier so switching accounts shows products as unsynced
                $synced_meta_key = '_importify_synced_' . $supplier_id;
                update_post_meta($product_id, $synced_meta_key, 'yes');
                update_post_meta($product_id, '_importify_synced_at_' . $supplier_id, current_time('mysql'));
                // Also keep legacy key for backwards compatibility
                update_post_meta($product_id, '_importify_synced', 'yes');
                update_post_meta($product_id, '_importify_synced_at', current_time('mysql'));
                // Store S3 image URLs for reference
                if (!empty($s3_images_detailed)) {
                    update_post_meta($product_id, '_importify_s3_images', $s3_images_detailed);
                }
                
                // Register SKU as synced on the backend (skip in batch mode - done at end)
                if (!$skip_sku_registration) {
                    try {
                        error_log("sync_to_importify: Registering SKU {$sku} as synced for supplier {$supplier_id}");
                        $this->api_client->register_synced_sku($supplier_id, $sku);
                    } catch (Exception $e) {
                        error_log("sync_to_importify: Warning - Failed to register synced SKU: " . $e->getMessage());
                        // Don't fail the sync if SKU registration fails
                    }
                }
            }
            
            return $result;
        } catch (Exception $e) {
            error_log("EXCEPTION in sync_to_importify: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return array('success' => false, 'error' => 'Exception: ' . $e->getMessage());
        }
    }
    
    /**
     * Upload product images to S3 via Importify Server
     * 
     * @param string $supplier_id Supplier UUID
     * @param string $sku Product SKU
     * @param array $image_urls Array of image URLs
     * @return array Result with success status and uploaded image URLs
     */
    private function upload_images_to_s3($supplier_id, $sku, $image_urls) {
        if (empty($image_urls)) {
            return array('success' => true, 'data' => array('images' => array()));
        }
        
        try {
            $result = $this->api_client->upload_product_images($supplier_id, $sku, $image_urls);
            return $result;
        } catch (Exception $e) {
            error_log("upload_images_to_s3: Exception - " . $e->getMessage());
            return array('success' => false, 'error' => $e->getMessage());
        }
    }
    
    /**
     * Get product SEO data with S3 image URLs
     * 
     * @param WC_Product $product
     * @param array $s3_image_urls S3 image URLs (or original if S3 failed)
     * @return array SEO data
     */
    private function get_product_seo_data_with_s3($product, $s3_image_urls) {
        // Get first image URL (S3 or original)
        $seo_image_url = !empty($s3_image_urls) ? $s3_image_urls[0] : null;
        
        // Get SEO description
        $description = $product->get_short_description() ?: $product->get_description();
        $seo_description = wp_strip_all_tags($description);
        if (strlen($seo_description) > 160) {
            $seo_description = substr($seo_description, 0, strrpos($seo_description, ' '));
        }
        
        return array(
            'seo_product_title' => $product->get_name(),
            'seo_description' => $seo_description,
            'seo_image_url' => $seo_image_url,
            'seo_keyword' => $product->get_name()
        );
    }
    
    /**
     * Format product for Shopify with S3 image URLs
     * 
     * @param WC_Product $product
     * @param array $s3_image_urls S3 image URLs (or original if S3 failed)
     * @return array Shopify-formatted product data
     */
    private function format_product_for_shopify_with_s3($product, $s3_image_urls) {
        // Get original Shopify format
        $shopify_data = $this->format_product_for_shopify($product);
        
        // Replace images with S3 URLs
        $shopify_data['images'] = array_map(function($url) use ($product) {
            return array(
                'src' => $url,
                'alt' => $product->get_name()
            );
        }, $s3_image_urls);
        
        return $shopify_data;
    }
    
    /**
     * Upload variant images to S3 via Importify Server
     * 
     * @param string $supplier_id Supplier UUID
     * @param string $parent_sku Parent product SKU
     * @param array $variants Array of variants with image URLs
     * @return array Variants with S3 image URLs
     */
    private function upload_variant_images_to_s3($supplier_id, $parent_sku, $variants) {
        if (empty($variants)) {
            return array();
        }
        
        $variants_with_s3 = array();
        
        foreach ($variants as $variant) {
            $variant_copy = $variant;
            
            // Skip if no image
            if (empty($variant['image'])) {
                $variants_with_s3[] = $variant_copy;
                continue;
            }
            
            // Use variant SKU if available, otherwise use parent_sku-variant_id
            $variant_sku = !empty($variant['sku']) ? $variant['sku'] : $parent_sku . '-var-' . $variant['id'];
            
            try {
                // Upload variant image to S3
                $result = $this->api_client->upload_product_images(
                    $supplier_id,
                    $variant_sku,
                    array($variant['image'])  // Single image for variant
                );
                
                if ($result['success'] && !empty($result['data']['images'])) {
                    $s3_images = $result['data']['images'];
                    // Get the full size URL
                    $s3_full_url = isset($s3_images[0]['full']) ? $s3_images[0]['full'] : null;
                    
                    if ($s3_full_url) {
                        $variant_copy['s3_image'] = $s3_full_url;
                        $variant_copy['s3_images_detailed'] = $s3_images[0];
                        error_log("upload_variant_images_to_s3: Uploaded image for variant {$variant_sku}");
                    }
                }
            } catch (Exception $e) {
                error_log("upload_variant_images_to_s3: Exception for variant {$variant_sku} - " . $e->getMessage());
            }
            
            $variants_with_s3[] = $variant_copy;
        }
        
        return $variants_with_s3;
    }
    
    /**
     * Format product for Shopify with S3 image URLs and variant images
     * 
     * @param WC_Product $product
     * @param array $s3_image_urls S3 image URLs (or original if S3 failed)
     * @param array $variants_with_s3 Variants with S3 image URLs
     * @return array Shopify-formatted product data
     */
    private function format_product_for_shopify_with_s3_variants($product, $s3_image_urls, $variants_with_s3) {
        // Get original Shopify format
        $shopify_data = $this->format_product_for_shopify($product);
        
        // Replace main images with S3 URLs
        $shopify_data['images'] = array_map(function($url) use ($product) {
            return array(
                'src' => $url,
                'alt' => $product->get_name()
            );
        }, $s3_image_urls);
        
        // Update variants with S3 images
        if (!empty($variants_with_s3) && !empty($shopify_data['variants'])) {
            foreach ($shopify_data['variants'] as $idx => &$shopify_variant) {
                // Find matching variant by SKU
                foreach ($variants_with_s3 as $wc_variant) {
                    if ($shopify_variant['sku'] === $wc_variant['sku']) {
                        // Add image URL to variant (S3 if available, otherwise original)
                        $variant_image = isset($wc_variant['s3_image']) ? $wc_variant['s3_image'] : $wc_variant['image'];
                        if ($variant_image) {
                            $shopify_variant['image'] = array(
                                'src' => $variant_image,
                                'alt' => $product->get_name()
                            );
                        }
                        break;
                    }
                }
            }
        }
        
        return $shopify_data;
    }
    
    /**
     * AJAX: Get WooCommerce products
     */
    public function ajax_get_wc_products() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
        
        $args = array();
        if ($search) {
            $args['s'] = $search;
        }
        
        $products = $this->get_woocommerce_products($args);
        
        wp_send_json_success($products);
    }
    
    /**
     * AJAX: Sync single product
     */
    public function ajax_sync_product() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        $wholesale_price = isset($_POST['wholesale_price']) ? floatval($_POST['wholesale_price']) : null;
        
        if (!$product_id || empty($supplier_id)) {
            wp_send_json_error('Missing parameters');
        }
        
        try {
            error_log("DEBUG ajax_sync_product: Starting sync for product {$product_id}");
            $result = $this->sync_to_importify($product_id, $supplier_id, $wholesale_price);
            error_log("DEBUG ajax_sync_product: Result = " . json_encode($result));
            
            if ($result['success']) {
                wp_send_json_success($result['data']);
            } else {
                // Enhanced error message
                $error = $result['error'];
                
                // If token is missing, provide specific guidance
                if (isset($result['error_code']) && $result['error_code'] === 'MISSING_API_TOKEN') {
                    $error .= "\n\nTo fix this:\n1. Go to Importify B2B Supplier Sync → Settings\n2. Click \"Connect Your Account\"\n3. Enter your API Token from importify.co.za";
                }
                
                wp_send_json_error($error);
            }
        } catch (Exception $e) {
            error_log("EXCEPTION in ajax_sync_product: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            wp_send_json_error('An error occurred: ' . $e->getMessage());
        }
    }
    
    /**
     * AJAX: Bulk sync products
     */
    public function ajax_bulk_sync() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $product_ids = isset($_POST['product_ids']) ? array_map('intval', $_POST['product_ids']) : array();
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        
        if (empty($product_ids) || empty($supplier_id)) {
            wp_send_json_error('Missing parameters');
        }
        
        $success_count = 0;
        $errors = array();
        
        foreach ($product_ids as $product_id) {
            $result = $this->sync_to_importify($product_id, $supplier_id);
            
            if ($result['success']) {
                $success_count++;
            } else {
                $errors[] = array(
                    'product_id' => $product_id,
                    'error' => $result['error']
                );
            }
        }
        
        wp_send_json_success(array(
            'synced' => $success_count,
            'total' => count($product_ids),
            'errors' => $errors
        ));
    }
    
    /**
     * AJAX: Toggle product active/inactive status
     */
    public function ajax_toggle_product_status() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        // Product toggle is always done by SKU (from synced products list)
        $product_sku = isset($_POST['product_sku']) ? sanitize_text_field($_POST['product_sku']) : '';
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        $is_active = isset($_POST['is_active']) ? (bool)$_POST['is_active'] : true;
        
        if (!$product_sku || !$supplier_id) {
            wp_send_json_error('Missing required parameters: product_sku and supplier_id');
        }
        
        try {
            // Update the product's active status in Django via SKU-based endpoint
            $result = $this->api_client->toggle_product_status_by_sku($supplier_id, $product_sku, $is_active);
            
            if ($result['success']) {
                wp_send_json_success($result['data']);
            } else {
                wp_send_json_error($result['error']);
            }
        } catch (Exception $e) {
            error_log('Error toggling product status: ' . $e->getMessage());
            wp_send_json_error('Error toggling product status');
        }
    }
    
    /**
     * AJAX: Permanently delete a product from Importify
     * This removes the product from the database and regenerates products.json in S3
     */
    public function ajax_permanent_delete_product() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $product_sku = isset($_POST['product_sku']) ? sanitize_text_field($_POST['product_sku']) : '';
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        
        if (!$product_sku || !$supplier_id) {
            wp_send_json_error('Missing required parameters: product_sku and supplier_id');
        }
        
        try {
            // Call the API with permanent_delete flag
            $result = $this->api_client->permanent_delete_product_by_sku($supplier_id, $product_sku);
            
            if ($result['success']) {
                wp_send_json_success($result['data']);
            } else {
                wp_send_json_error($result['error']);
            }
        } catch (Exception $e) {
            error_log('Error permanently deleting product: ' . $e->getMessage());
            wp_send_json_error('Error permanently deleting product');
        }
    }
    
    /**
     * AJAX: Bulk delete multiple products by SKU
     * Deletes all products at once and regenerates products.json only once (not per product)
     */
    public function ajax_bulk_delete_products() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $product_skus = isset($_POST['product_skus']) ? array_map('sanitize_text_field', $_POST['product_skus']) : array();
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        
        if (empty($product_skus) || !$supplier_id) {
            wp_send_json_error('Missing required parameters: product_skus and supplier_id');
        }
        
        try {
            $deleted_count = 0;
            $failed_count = 0;
            $failed_skus = array();
            
            // Delete all products from the API endpoint
            foreach ($product_skus as $sku) {
                $result = $this->api_client->permanent_delete_product_by_sku($supplier_id, $sku);
                
                if ($result['success']) {
                    $deleted_count++;
                    error_log('✓ Bulk delete: Successfully deleted SKU ' . $sku);
                } else {
                    $failed_count++;
                    $failed_skus[] = array(
                        'sku' => $sku,
                        'error' => $result['error'] ?? 'Unknown error'
                    );
                    error_log('✗ Bulk delete: Failed to delete SKU ' . $sku . ' - ' . ($result['error'] ?? 'Unknown error'));
                }
            }
            
            // Return results
            wp_send_json_success(array(
                'deleted_count' => $deleted_count,
                'failed_count' => $failed_count,
                'failed_skus' => $failed_skus,
                'message' => $deleted_count . ' product(s) deleted successfully' . ($failed_count > 0 ? ', ' . $failed_count . ' failed' : '')
            ));
            
        } catch (Exception $e) {
            error_log('Error bulk deleting products: ' . $e->getMessage());
            wp_send_json_error('Error bulk deleting products: ' . $e->getMessage());
        }
    }
    
    /**
     * AJAX: Get taxonomies (categories, brands, tags)
     */
    public function ajax_get_taxonomies() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $taxonomy_manager = Importify_Supplier_Taxonomy_Manager::init();
        $taxonomies = $taxonomy_manager->get_taxonomies();
        
        wp_send_json_success($taxonomies);
    }
    
    /**
     * AJAX: Sync products by taxonomy (categories, brands, tags)
     * Syncs ONLY NEW products from selected taxonomies (not previously synced ones)
     */
    public function ajax_sync_by_taxonomy() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        $categories = isset($_POST['categories']) ? array_map('intval', $_POST['categories']) : array();
        $brands = isset($_POST['brands']) ? array_map('intval', $_POST['brands']) : array();
        $tags = isset($_POST['tags']) ? array_map('intval', $_POST['tags']) : array();
        
        if (empty($supplier_id)) {
            wp_send_json_error('Missing supplier ID');
        }
        
        if (empty($categories) && empty($brands) && empty($tags)) {
            wp_send_json_error('No selections provided');
        }
        
        try {
            $taxonomy_manager = Importify_Supplier_Taxonomy_Manager::init();
            $products_to_sync = array();
            $synced_count = 0;
            $errors = array();
            
            // Get products for each taxonomy type
            if (!empty($categories)) {
                $cat_products = $taxonomy_manager->get_products_by_taxonomy('categories', $categories);
                $products_to_sync = array_merge($products_to_sync, $cat_products);
            }
            
            if (!empty($brands)) {
                $brand_products = $taxonomy_manager->get_products_by_taxonomy('brands', $brands);
                $products_to_sync = array_merge($products_to_sync, $brand_products);
            }
            
            if (!empty($tags)) {
                $tag_products = $taxonomy_manager->get_products_by_taxonomy('tags', $tags);
                $products_to_sync = array_merge($products_to_sync, $tag_products);
            }
            
            // Remove duplicates
            $product_ids = array_unique(array_map(function($post) {
                return $post->ID;
            }, $products_to_sync));
            
            // Sync only NEW products (not previously synced to THIS supplier)
            $synced_meta_key = '_importify_synced_' . $supplier_id;
            foreach ($product_ids as $product_id) {
                $is_synced = get_post_meta($product_id, $synced_meta_key, true) === 'yes';
                
                if (!$is_synced) {
                    $result = $this->sync_to_importify($product_id, $supplier_id);
                    
                    if ($result['success']) {
                        $synced_count++;
                    } else {
                        $errors[] = array(
                            'product_id' => $product_id,
                            'error' => $result['error']
                        );
                    }
                }
            }
            
            error_log("ajax_sync_by_taxonomy: Synced {$synced_count} new products from taxonomies");
            
            wp_send_json_success(array(
                'synced' => $synced_count,
                'total' => count($product_ids),
                'new_only' => true,
                'errors' => $errors
            ));
        } catch (Exception $e) {
            error_log('Error syncing by taxonomy: ' . $e->getMessage());
            wp_send_json_error('Error syncing by taxonomy: ' . $e->getMessage());
        }
    }
    
    /**
     * AJAX: Update previously synced products
     * Syncs product changes for ALL previously synced products
     */
    public function ajax_update_products() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        
        if (empty($supplier_id)) {
            wp_send_json_error('Missing supplier ID');
        }
        
        try {
            // Get all products that have been synced to THIS supplier
            $synced_meta_key = '_importify_synced_' . $supplier_id;
            $args = array(
                'post_type' => 'product',
                'posts_per_page' => -1,
                'post_status' => 'publish',
                'meta_query' => array(
                    array(
                        'key' => $synced_meta_key,
                        'value' => 'yes',
                        'compare' => '='
                    )
                )
            );
            
            $synced_products = get_posts($args);
            $updated_count = 0;
            $errors = array();
            
            // Re-sync each product to update any changes
            foreach ($synced_products as $post) {
                $product_id = $post->ID;
                
                // For update, we want to sync to update the existing product
                $result = $this->sync_to_importify($product_id, $supplier_id);
                
                if ($result['success']) {
                    $updated_count++;
                } else {
                    $errors[] = array(
                        'product_id' => $product_id,
                        'error' => $result['error']
                    );
                }
            }
            
            error_log("ajax_update_products: Updated {$updated_count} previously synced products");
            
            wp_send_json_success(array(
                'updated' => $updated_count,
                'total' => count($synced_products),
                'errors' => $errors
            ));
        } catch (Exception $e) {
            error_log('Error updating products: ' . $e->getMessage());
            wp_send_json_error('Error updating products: ' . $e->getMessage());
        }
    }
    
    /**
     * AJAX: Sync a batch of products (for progress tracking)
     * Syncs 3 products at a time to avoid timeouts
     */
    public function ajax_sync_batch() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        // Increase limits for batch processing
        @set_time_limit(120);
        @ini_set('memory_limit', '512M');
        
        $product_ids = isset($_POST['product_ids']) ? array_map('intval', $_POST['product_ids']) : array();
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        
        if (empty($product_ids) || empty($supplier_id)) {
            wp_send_json_error('Missing parameters');
        }
        
        $results = array();
        $synced_skus = array(); // Track all synced SKUs for batch S3 regeneration
        
        foreach ($product_ids as $product_id) {
            try {
                $result = $this->sync_to_importify($product_id, $supplier_id, null, true); // Skip individual SKU registration
                
                if ($result['success']) {
                    $product = wc_get_product($product_id);
                    $sku = $product ? $product->get_sku() : '';
                    if ($sku) {
                        $synced_skus[] = $sku; // Collect SKU for batch registration
                    }
                    $results[] = array(
                        'product_id' => $product_id,
                        'success' => true,
                        'title' => $product ? $product->get_name() : 'Product #' . $product_id
                    );
                } else {
                    $results[] = array(
                        'product_id' => $product_id,
                        'success' => false,
                        'error' => $result['error']
                    );
                }
            } catch (Exception $e) {
                $results[] = array(
                    'product_id' => $product_id,
                    'success' => false,
                    'error' => $e->getMessage()
                );
            }
            
            // Clean up memory after each product
            if (function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }
        }
        
        // Register all synced SKUs in batch and regenerate S3 once
        if (!empty($synced_skus)) {
            try {
                error_log("ajax_sync_batch: Registering " . count($synced_skus) . " synced SKUs for supplier {$supplier_id}");
                $register_result = $this->api_client->register_synced_skus_batch($supplier_id, $synced_skus);
                
                if ($register_result['success']) {
                    error_log("ajax_sync_batch: Successfully registered batch SKUs and regenerated S3");
                } else {
                    error_log("ajax_sync_batch: Warning - Failed to register synced SKUs: " . ($register_result['error'] ?? 'Unknown error'));
                }
            } catch (Exception $e) {
                error_log("ajax_sync_batch: Warning - Exception during SKU registration: " . $e->getMessage());
                // Don't fail the response if batch registration fails
            }
        }
        
        wp_send_json_success(array(
            'results' => $results
        ));
    }
    
    /**
     * AJAX: Get product IDs from selected taxonomies (for progress calculation)
     * Returns only products that haven't been synced yet
     */
    public function ajax_get_taxonomy_products() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        $categories = isset($_POST['categories']) ? array_map('intval', $_POST['categories']) : array();
        $brands = isset($_POST['brands']) ? array_map('intval', $_POST['brands']) : array();
        $tags = isset($_POST['tags']) ? array_map('intval', $_POST['tags']) : array();
        
        if (empty($supplier_id)) {
            wp_send_json_error('Missing supplier ID');
        }
        
        if (empty($categories) && empty($brands) && empty($tags)) {
            wp_send_json_error('No selections provided');
        }
        
        try {
            $taxonomy_manager = Importify_Supplier_Taxonomy_Manager::init();
            $products_to_sync = array();
            
            // Get products for each taxonomy type
            if (!empty($categories)) {
                $cat_products = $taxonomy_manager->get_products_by_taxonomy('categories', $categories);
                $products_to_sync = array_merge($products_to_sync, $cat_products);
            }
            
            if (!empty($brands)) {
                $brand_products = $taxonomy_manager->get_products_by_taxonomy('brands', $brands);
                $products_to_sync = array_merge($products_to_sync, $brand_products);
            }
            
            if (!empty($tags)) {
                $tag_products = $taxonomy_manager->get_products_by_taxonomy('tags', $tags);
                $products_to_sync = array_merge($products_to_sync, $tag_products);
            }
            
            // Remove duplicates and get only IDs
            $product_ids = array_unique(array_map(function($post) {
                return $post->ID;
            }, $products_to_sync));
            
            // Filter out already synced products
            $synced_meta_key = '_importify_synced_' . $supplier_id;
            $unsynced_ids = array();
            
            foreach ($product_ids as $product_id) {
                $is_synced = get_post_meta($product_id, $synced_meta_key, true) === 'yes';
                if (!$is_synced) {
                    $unsynced_ids[] = $product_id;
                }
            }
            
            wp_send_json_success(array(
                'product_ids' => array_values($unsynced_ids),
                'total' => count($unsynced_ids),
                'already_synced' => count($product_ids) - count($unsynced_ids)
            ));
        } catch (Exception $e) {
            wp_send_json_error('Error: ' . $e->getMessage());
        }
    }
    
    /**
     * AJAX: Update batch of previously synced products (for progress tracking)
     */
    public function ajax_update_products_batch() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        // Increase limits for batch processing
        @set_time_limit(120);
        @ini_set('memory_limit', '512M');
        
        $product_ids = isset($_POST['product_ids']) ? array_map('intval', $_POST['product_ids']) : array();
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        
        if (empty($product_ids) || empty($supplier_id)) {
            wp_send_json_error('Missing parameters');
        }
        
        $results = array();
        
        foreach ($product_ids as $product_id) {
            try {
                $result = $this->sync_to_importify($product_id, $supplier_id);
                $product = wc_get_product($product_id);
                
                if ($result['success']) {
                    $results[] = array(
                        'product_id' => $product_id,
                        'success' => true,
                        'title' => $product ? $product->get_name() : 'Product #' . $product_id
                    );
                } else {
                    $results[] = array(
                        'product_id' => $product_id,
                        'success' => false,
                        'error' => $result['error']
                    );
                }
            } catch (Exception $e) {
                $results[] = array(
                    'product_id' => $product_id,
                    'success' => false,
                    'error' => $e->getMessage()
                );
            }
            
            if (function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }
        }
        
        wp_send_json_success(array(
            'results' => $results
        ));
    }
    
    /**
     * AJAX: Get all synced product IDs (for update progress)
     */
    public function ajax_get_synced_product_ids() {
        check_ajax_referer('importify_supplier_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Permission denied');
        }
        
        $supplier_id = isset($_POST['supplier_id']) ? sanitize_text_field($_POST['supplier_id']) : '';
        
        if (empty($supplier_id)) {
            wp_send_json_error('Missing supplier ID');
        }
        
        $synced_meta_key = '_importify_synced_' . $supplier_id;
        $args = array(
            'post_type' => 'product',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'fields' => 'ids',
            'meta_query' => array(
                array(
                    'key' => $synced_meta_key,
                    'value' => 'yes',
                    'compare' => '='
                )
            )
        );
        
        $product_ids = get_posts($args);
        
        wp_send_json_success(array(
            'product_ids' => $product_ids,
            'total' => count($product_ids)
        ));
    }
}
