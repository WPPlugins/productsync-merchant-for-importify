<?php
/**
 * WooCommerce REST API Client for Importify Merchant Plugin
 * Handles product creation via WooCommerce REST API (especially variable products)
 * 
 * Uses internal REST calls instead of HTTP for reliability (avoids server config issues)
 */

if (!defined('ABSPATH')) {
    exit;
}

// Include S3 Image Handler
if (!class_exists('Importify_S3_Image_Handler')) {
    require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'includes/class-s3-image-handler.php';
}

class Importify_WC_REST_API {
    
    private $consumer_key;
    private $consumer_secret;
    private $store_url;
    private $api_version = 'wc/v3';
    private $api_user_id = null;
    
    /**
     * Constructor
     */
    public function __construct($consumer_key = null, $consumer_secret = null, $store_url = null) {
        $this->consumer_key = $consumer_key ?: get_option('importify_wc_consumer_key', '');
        $this->consumer_secret = $consumer_secret ?: get_option('importify_wc_consumer_secret', '');
        $this->store_url = $store_url ?: get_site_url();
        
        // Look up the user ID associated with this API key
        $this->resolve_api_user();
        
        error_log('[WC_REST_API] Initialized with store URL: ' . $this->store_url);
    }
    
    /**
     * Resolve the user ID from the API key
     */
    private function resolve_api_user() {
        if (empty($this->consumer_key) || empty($this->consumer_secret)) {
            return;
        }
        
        global $wpdb;
        $truncated_key = substr($this->consumer_key, -7);
        
        $key_data = $wpdb->get_row($wpdb->prepare(
            "SELECT key_id, user_id, permissions, consumer_secret FROM {$wpdb->prefix}woocommerce_api_keys WHERE truncated_key = %s",
            $truncated_key
        ));
        
        if ($key_data && hash_equals($key_data->consumer_secret, $this->consumer_secret)) {
            $this->api_user_id = (int) $key_data->user_id;
            error_log('[WC_REST_API] Resolved API user ID: ' . $this->api_user_id);
        } else {
            error_log('[WC_REST_API] Could not resolve API user - credentials may be invalid');
        }
    }
    
    /**
     * Check if WooCommerce REST API credentials are configured and valid
     */
    public function is_configured() {
        return !empty($this->consumer_key) && !empty($this->consumer_secret) && $this->api_user_id !== null;
    }
    
    /**
     * Make authenticated API request using internal REST (bypasses HTTP for reliability)
     */
    private function request($method, $endpoint, $data = null) {
        if ($this->api_user_id === null) {
            error_log('[WC_REST_API] Cannot make request - API user not resolved');
            return [
                'success' => false,
                'error' => 'Invalid API credentials - user not found',
            ];
        }
        
        // Parse endpoint to extract path and query params
        $parts = explode('?', $endpoint, 2);
        $path = '/wc/v3/' . ltrim($parts[0], '/');
        $query_string = isset($parts[1]) ? $parts[1] : '';
        
        error_log('[WC_REST_API] Making internal ' . $method . ' request to: ' . $path);
        
        // Save current user and switch to API user
        $original_user = get_current_user_id();
        wp_set_current_user($this->api_user_id);
        
        // Create the REST request
        $request = new WP_REST_Request($method, $path);
        
        // Parse query string params
        if ($query_string) {
            parse_str($query_string, $query_params);
            foreach ($query_params as $key => $value) {
                $request->set_param($key, $value);
            }
        }
        
        // Handle data based on method
        if ($data !== null) {
            if (in_array($method, ['POST', 'PUT', 'PATCH'])) {
                // For write operations, set body and params
                $request->set_header('Content-Type', 'application/json');
                $request->set_body(json_encode($data));
                
                // Also set params from data for WooCommerce compatibility
                foreach ($data as $key => $value) {
                    $request->set_param($key, $value);
                }
            } elseif ($method === 'GET' && is_array($data)) {
                // For GET requests, add data as query parameters
                foreach ($data as $key => $value) {
                    $request->set_param($key, $value);
                }
            }
        }
        
        // Execute the request
        $response = rest_do_request($request);
        $status_code = $response->get_status();
        $response_data = $response->get_data();
        
        // Restore original user
        wp_set_current_user($original_user);
        
        error_log('[WC_REST_API] Response status: ' . $status_code);
        
        if ($status_code >= 200 && $status_code < 300) {
            return [
                'success' => true,
                'data' => $response_data,
                'status_code' => $status_code,
            ];
        } else {
            $error_message = isset($response_data['message']) ? $response_data['message'] : 'Unknown error';
            $error_code = isset($response_data['code']) ? $response_data['code'] : 'unknown';
            error_log('[WC_REST_API] API error (code=' . $error_code . '): ' . $error_message);
            
            // Log more details for debugging
            if (!empty($response_data)) {
                error_log('[WC_REST_API] Response data: ' . json_encode($response_data));
            }
            
            return [
                'success' => false,
                'error' => $error_message,
                'error_code' => $error_code,
                'data' => $response_data,
                'status_code' => $status_code,
            ];
        }
    }
    
    /**
     * Test API connection
     */
    public function test_connection() {
        error_log('[WC_REST_API] Testing connection...');
        
        // Check if credentials resolve to a valid user
        if ($this->api_user_id === null) {
            return [
                'success' => false,
                'message' => 'Invalid API credentials. Please check your Consumer Key and Consumer Secret.',
            ];
        }
        
        // Verify user has WooCommerce permissions
        $user = get_user_by('id', $this->api_user_id);
        if (!$user || !user_can($user, 'manage_woocommerce')) {
            return [
                'success' => false,
                'message' => 'API user does not have WooCommerce management permissions.',
            ];
        }
        
        // Try to list products
        $result = $this->request('GET', 'products?per_page=1');
        
        if ($result['success']) {
            error_log('[WC_REST_API] Connection test SUCCESSFUL');
            return [
                'success' => true,
                'message' => 'WooCommerce REST API connection successful! Ready to import products.',
            ];
        }
        
        error_log('[WC_REST_API] Connection test FAILED: ' . ($result['error'] ?? 'Unknown error'));
        return [
            'success' => false,
            'message' => 'Connection failed: ' . ($result['error'] ?? 'Unknown error'),
        ];
    }
    
    /**
     * Create a product attribute (global attribute)
     */
    public function create_attribute($name, $slug = null) {
        $slug = $slug ?: sanitize_title($name);
        $slug_lower = strtolower($slug);
        
        // First check if attribute exists (case-insensitive comparison)
        $existing = $this->request('GET', 'products/attributes');
        if ($existing['success'] && is_array($existing['data'])) {
            foreach ($existing['data'] as $attr) {
                // Compare slugs case-insensitively
                if (strtolower($attr['slug']) === $slug_lower || strtolower($attr['name']) === $slug_lower) {
                    error_log('[WC_REST_API] Attribute already exists: ' . $attr['slug'] . ' (id=' . $attr['id'] . ')');
                    return [
                        'success' => true,
                        'data' => $attr,
                        'existed' => true,
                    ];
                }
            }
        }
        
        error_log('[WC_REST_API] Attribute not found in existing list, creating new: ' . $slug);
        
        // Create new attribute
        $result = $this->request('POST', 'products/attributes', [
            'name' => $name,
            'slug' => $slug,
            'type' => 'select',
            'order_by' => 'menu_order',
            'has_archives' => true,
        ]);
        
        if ($result['success']) {
            error_log('[WC_REST_API] Created attribute: ' . $slug . ' (id=' . $result['data']['id'] . ')');
        } elseif (isset($result['data']['code']) && $result['data']['code'] === 'woocommerce_rest_cannot_create') {
            // Attribute exists but wasn't found - try to get it by slug directly
            error_log('[WC_REST_API] Attribute creation failed (already exists), fetching by slug...');
            $all_attrs = $this->request('GET', 'products/attributes');
            if ($all_attrs['success'] && is_array($all_attrs['data'])) {
                foreach ($all_attrs['data'] as $attr) {
                    if (strtolower($attr['slug']) === $slug_lower) {
                        error_log('[WC_REST_API] Found attribute on retry: ' . $attr['slug'] . ' (id=' . $attr['id'] . ')');
                        return [
                            'success' => true,
                            'data' => $attr,
                            'existed' => true,
                        ];
                    }
                }
            }
        }
        
        return $result;
    }
    
    /**
     * Create attribute term using WordPress native functions
     * This is more reliable than REST API for internal calls because it
     * ensures the taxonomy is registered first
     */
    public function create_attribute_term($attribute_id, $term_name, $attribute_slug = null) {
        // Get attribute slug if not provided
        if (!$attribute_slug) {
            $attribute = wc_get_attribute($attribute_id);
            $attribute_slug = $attribute ? $attribute->slug : '';
        }
        
        if (empty($attribute_slug)) {
            error_log('[WC_REST_API] Cannot create term - attribute slug not found for ID: ' . $attribute_id);
            return ['success' => false, 'error' => 'Attribute slug not found'];
        }
        
        $taxonomy = 'pa_' . $attribute_slug;
        
        // Ensure the taxonomy is registered (WooCommerce sometimes doesn't register on AJAX)
        if (!taxonomy_exists($taxonomy)) {
            error_log('[WC_REST_API] Registering taxonomy: ' . $taxonomy);
            register_taxonomy($taxonomy, 'product', [
                'label' => ucfirst($attribute_slug),
                'public' => true,
                'hierarchical' => false,
                'show_ui' => true,
                'query_var' => true,
                'rewrite' => ['slug' => $taxonomy],
            ]);
        }
        
        // Check if term already exists
        $existing_term = get_term_by('name', $term_name, $taxonomy);
        if ($existing_term) {
            error_log('[WC_REST_API] Term already exists: ' . $term_name . ' (id=' . $existing_term->term_id . ')');
            return [
                'success' => true,
                'data' => ['id' => $existing_term->term_id, 'name' => $existing_term->name, 'slug' => $existing_term->slug],
                'existed' => true,
            ];
        }
        
        // Create term using WordPress native function
        $result = wp_insert_term($term_name, $taxonomy);
        
        if (is_wp_error($result)) {
            // Check if it's because term exists with different casing
            if ($result->get_error_code() === 'term_exists') {
                $term_id = $result->get_error_data();
                $term = get_term($term_id, $taxonomy);
                if ($term) {
                    error_log('[WC_REST_API] Term exists (different case): ' . $term_name . ' (id=' . $term->term_id . ')');
                    return [
                        'success' => true,
                        'data' => ['id' => $term->term_id, 'name' => $term->name, 'slug' => $term->slug],
                        'existed' => true,
                    ];
                }
            }
            error_log('[WC_REST_API] Failed to create term: ' . $term_name . ' - ' . $result->get_error_message());
            return ['success' => false, 'error' => $result->get_error_message()];
        }
        
        $term = get_term($result['term_id'], $taxonomy);
        error_log('[WC_REST_API] Created attribute term: ' . $term_name . ' (id=' . $result['term_id'] . ')');
        
        return [
            'success' => true,
            'data' => ['id' => $result['term_id'], 'name' => $term->name, 'slug' => $term->slug],
        ];
    }
    
    /**
     * Create a simple product via REST API
     */
    public function create_simple_product($product_data) {
        return $this->request('POST', 'products', $product_data);
    }
    
    /**
     * Create a variable product with variations via REST API
     * This is the RECOMMENDED way to create variable products in WooCommerce
     */
    public function create_variable_product($product_data, $variations_data) {
        error_log('[WC_REST_API] ========== CREATING VARIABLE PRODUCT ==========');
        error_log('[WC_REST_API] Product: ' . ($product_data['name'] ?? 'Unknown'));
        error_log('[WC_REST_API] Variations count: ' . count($variations_data));
        
        // Log incoming attribute data
        if (!empty($product_data['attributes'])) {
            error_log('[WC_REST_API] Incoming attributes: ' . json_encode($product_data['attributes']));
        }
        
        // Step 1: Ensure all attributes exist and get their IDs
        $attributes = [];
        $attribute_map = []; // Maps slug => id
        
        if (!empty($product_data['attributes'])) {
            foreach ($product_data['attributes'] as $attr) {
                $attr_name = $attr['name'];
                $attr_slug = isset($attr['slug']) ? $attr['slug'] : sanitize_title(str_replace('pa_', '', $attr_name));
                
                error_log('[WC_REST_API] Processing attribute: ' . $attr_name . ' (slug: ' . $attr_slug . ')');
                
                // Create/get attribute
                $attr_result = $this->create_attribute(ucfirst($attr_slug), $attr_slug);
                if (!$attr_result['success']) {
                    error_log('[WC_REST_API] Failed to create attribute: ' . $attr_slug . ' - ' . ($attr_result['error'] ?? 'Unknown error'));
                    continue;
                }
                
                $attr_id = $attr_result['data']['id'];
                $attribute_map[$attr_slug] = $attr_id;
                error_log('[WC_REST_API] Attribute ID: ' . $attr_id);
                
                // Create terms for this attribute (pass slug for reliable taxonomy registration)
                $term_names = [];
                if (!empty($attr['options'])) {
                    foreach ($attr['options'] as $option) {
                        $term_result = $this->create_attribute_term($attr_id, $option, $attr_slug);
                        if ($term_result['success']) {
                            $term_names[] = $option;
                            error_log('[WC_REST_API] Created/found term: ' . $option);
                        } else {
                            // Even if term creation fails, still add option to allow variation creation
                            $term_names[] = $option;
                            error_log('[WC_REST_API] Term creation issue for: ' . $option . ' - adding anyway for variation');
                        }
                    }
                }
                
                // Build attribute for product using GLOBAL attribute format
                // For global attributes (taxonomy-based): use 'id' without 'name'
                // The 'name' field is only for custom product-specific attributes
                $attributes[] = [
                    'id' => $attr_id,
                    'position' => count($attributes),
                    'visible' => true,
                    'variation' => true,
                    'options' => $term_names,
                ];
                
                error_log('[WC_REST_API] Added attribute to product: pa_' . $attr_slug . ' (id=' . $attr_id . ') with options: ' . implode(', ', $term_names));
            }
        }
        
        error_log('[WC_REST_API] Total attributes prepared: ' . count($attributes));
        
        // Step 2: Prepare parent product data
        // For variable products: parent should NOT manage stock, variations do
        // Parent stock_status must be 'instock' for variations to be purchasable
        $parent_data = [
            'name' => $product_data['name'],
            'type' => 'variable',
            'status' => $product_data['status'] ?? 'draft',
            'catalog_visibility' => 'visible',
            'description' => $product_data['description'] ?? '',
            'short_description' => $product_data['short_description'] ?? '',
            'sku' => $product_data['sku'] ?? '',
            'manage_stock' => false,  // Variations manage their own stock
            'stock_status' => 'instock',  // Required for variations to be purchasable
            'attributes' => $attributes,
        ];
        
        // Add weight if provided
        if (!empty($product_data['weight'])) {
            $parent_data['weight'] = (string)$product_data['weight'];
        }
        
        // Add dimensions if provided
        if (!empty($product_data['dimensions'])) {
            $parent_data['dimensions'] = $product_data['dimensions'];
        }
        
        // Add categories if provided
        if (!empty($product_data['categories'])) {
            $parent_data['categories'] = $product_data['categories'];
        }
        
        // Add images if provided
        if (!empty($product_data['images'])) {
            $parent_data['images'] = $product_data['images'];
        }
        
        // Add meta data if provided
        if (!empty($product_data['meta_data'])) {
            $parent_data['meta_data'] = $product_data['meta_data'];
        }
        
        error_log('[WC_REST_API] Creating parent product with ' . count($attributes) . ' attributes');
        
        // Step 3: Create parent product
        $parent_result = $this->request('POST', 'products', $parent_data);
        
        if (!$parent_result['success']) {
            error_log('[WC_REST_API] Failed to create parent product: ' . ($parent_result['error'] ?? 'Unknown error'));
            return $parent_result;
        }
        
        $parent_id = $parent_result['data']['id'];
        error_log('[WC_REST_API] Created parent product with ID: ' . $parent_id);
        
        // Step 3.5: Explicitly set product attribute terms using WordPress functions
        // This ensures the taxonomy terms are properly linked to the product
        if (!empty($product_data['attributes'])) {
            error_log('[WC_REST_API] Setting product attribute terms for parent ID: ' . $parent_id);
            
            foreach ($product_data['attributes'] as $attr) {
                $attr_slug = isset($attr['slug']) ? $attr['slug'] : sanitize_title(str_replace('pa_', '', $attr['name']));
                $taxonomy = 'pa_' . $attr_slug;
                
                error_log('[WC_REST_API] Processing taxonomy: ' . $taxonomy . ' with options: ' . json_encode($attr['options'] ?? []));
                
                if (!empty($attr['options'])) {
                    // Make sure taxonomy is registered
                    if (!taxonomy_exists($taxonomy)) {
                        error_log('[WC_REST_API] Taxonomy ' . $taxonomy . ' not registered, attempting to register...');
                        register_taxonomy($taxonomy, 'product', [
                            'hierarchical' => false,
                            'labels' => ['name' => ucfirst($attr_slug)],
                            'public' => true,
                            'query_var' => true,
                            'rewrite' => ['slug' => $attr_slug],
                        ]);
                    }
                    
                    // Get term IDs for the options
                    $term_ids = [];
                    $term_slugs = [];
                    foreach ($attr['options'] as $option) {
                        $term = get_term_by('name', $option, $taxonomy);
                        if (!$term) {
                            // Try by slug
                            $term = get_term_by('slug', sanitize_title($option), $taxonomy);
                        }
                        if ($term) {
                            $term_ids[] = $term->term_id;
                            $term_slugs[] = $term->slug;
                            error_log('[WC_REST_API]   Found term: ' . $option . ' -> ID ' . $term->term_id);
                        } else {
                            error_log('[WC_REST_API]   Term not found: ' . $option);
                        }
                    }
                    
                    if (!empty($term_ids)) {
                        $result = wp_set_object_terms($parent_id, $term_ids, $taxonomy);
                        if (is_wp_error($result)) {
                            error_log('[WC_REST_API] Failed to set terms: ' . $result->get_error_message());
                        } else {
                            error_log('[WC_REST_API] Set product terms for ' . $taxonomy . ': ' . implode(', ', $term_ids));
                        }
                    }
                }
            }
            
            // Clear any cached product data
            clean_post_cache($parent_id);
        }
        
        // Step 3.6: CRITICAL - Manually set _product_attributes meta for WooCommerce to recognize attributes
        // The REST API sometimes doesn't set this correctly for global taxonomy attributes
        $product_attributes = [];
        $position = 0;
        foreach ($product_data['attributes'] as $attr) {
            $attr_slug = isset($attr['slug']) ? $attr['slug'] : sanitize_title(str_replace('pa_', '', $attr['name']));
            $taxonomy = 'pa_' . $attr_slug;
            
            $product_attributes[$taxonomy] = [
                'name' => $taxonomy,
                'value' => '',  // Empty for taxonomy attributes - values come from term relationships
                'position' => $position,
                'is_visible' => 1,
                'is_variation' => 1,
                'is_taxonomy' => 1,
            ];
            $position++;
        }
        
        if (!empty($product_attributes)) {
            update_post_meta($parent_id, '_product_attributes', $product_attributes);
            error_log('[WC_REST_API] Set _product_attributes meta: ' . json_encode($product_attributes));
        }
        
        // Step 4: Create variations
        error_log('[WC_REST_API] ========== CREATING VARIATIONS ==========');
        $created_variations = [];
        foreach ($variations_data as $index => $variation) {
            $stock_qty = intval($variation['stock_quantity'] ?? 0);
            $variation_regular_price = isset($variation['regular_price']) && floatval($variation['regular_price']) > 0
                ? floatval($variation['regular_price'])
                : floatval($variation['price'] ?? 0);
            $var_data = [
                'regular_price' => (string)$variation_regular_price,
                'sku' => $variation['sku'] ?? '',
                'status' => 'publish',
                'manage_stock' => $variation['manage_stock'] ?? true,
                'stock_quantity' => $stock_qty,
                'stock_status' => $stock_qty > 0 ? 'instock' : 'outofstock',  // Explicit stock status
            ];
            
            // Build variation attributes
            $var_attributes = [];
            if (!empty($variation['attributes'])) {
                error_log('[WC_REST_API] Variation ' . ($index + 1) . ' raw attributes: ' . json_encode($variation['attributes']));
                foreach ($variation['attributes'] as $attr_name => $attr_value) {
                    // Clean attribute name (remove 'attribute_' prefix if present)
                    $clean_name = str_replace('attribute_', '', $attr_name);
                    $attr_slug = sanitize_title($clean_name);
                    
                    $var_attributes[] = [
                        'name' => 'pa_' . $attr_slug,
                        'option' => $attr_value,
                    ];
                    error_log('[WC_REST_API] Mapped attribute: ' . $attr_name . ' -> pa_' . $attr_slug . ' = ' . $attr_value);
                }
            }
            $var_data['attributes'] = $var_attributes;
            
            error_log('[WC_REST_API] Creating variation ' . ($index + 1) . '/' . count($variations_data));
            error_log('[WC_REST_API]   SKU: ' . ($var_data['sku'] ?? 'N/A'));
            error_log('[WC_REST_API]   Price: ' . $var_data['regular_price']);
            error_log('[WC_REST_API]   Stock: ' . $stock_qty . ' (' . $var_data['stock_status'] . ')');
            error_log('[WC_REST_API]   Attributes: ' . json_encode($var_attributes));
            
            $var_result = $this->request('POST', "products/{$parent_id}/variations", $var_data);
            
            if ($var_result['success']) {
                $variation_id = $var_result['data']['id'];
                $created_variations[] = $var_result['data'];
                error_log('[WC_REST_API] Created variation ID: ' . $variation_id);
                
                // CRITICAL: Directly set variation attribute meta using term slugs
                // WooCommerce stores variation attributes as: attribute_pa_size = "small" (slug, not name)
                if (!empty($variation['attributes'])) {
                    foreach ($variation['attributes'] as $attr_name => $attr_value) {
                        $clean_name = str_replace('attribute_', '', $attr_name);
                        $attr_slug = sanitize_title($clean_name);
                        $taxonomy = 'pa_' . $attr_slug;
                        $meta_key = 'attribute_' . $taxonomy;
                        
                        // Get the term slug (WooCommerce uses slug, not name)
                        $term = get_term_by('name', $attr_value, $taxonomy);
                        $term_slug = $term ? $term->slug : sanitize_title($attr_value);
                        
                        update_post_meta($variation_id, $meta_key, $term_slug);
                        error_log('[WC_REST_API]   Set variation meta: ' . $meta_key . ' = ' . $term_slug);
                    }
                }
            } else {
                error_log('[WC_REST_API] Failed to create variation: ' . ($var_result['error'] ?? 'Unknown error'));
            }
        }
        
        // Step 5: Sync product data and update transients
        // This ensures WooCommerce properly recognizes the variable product structure
        if (function_exists('wc_delete_product_transients')) {
            wc_delete_product_transients($parent_id);
        }
        
        // Update product lookup tables for proper variation display
        if (class_exists('WC_Product_Variable')) {
            $product = wc_get_product($parent_id);
            if ($product && $product->is_type('variable')) {
                // Sync the variable product - this updates variation_attributes_cache
                \WC_Product_Variable::sync($parent_id);
                
                // Force sync stock status based on children
                \WC_Product_Variable::sync_stock_status($parent_id);
                
                error_log('[WC_REST_API] Synced variable product data for ID: ' . $parent_id);
            }
        }
        
        return [
            'success' => true,
            'data' => [
                'product' => $parent_result['data'],
                'variations' => $created_variations,
            ],
            'product_id' => $parent_id,
            'message' => sprintf('Created variable product with %d variations', count($created_variations)),
        ];
    }
    
    /**
     * Import product from Importify JSON format
     * Routes to REST API for variable products, or can use for simple products too
     */
    public function import_product($product_data, $final_price, $options = []) {
        error_log('[WC_REST_API] ========== IMPORTING PRODUCT VIA REST API ==========');
        
        // Normalize incoming product payload
        if (is_string($product_data)) {
            $product_data = json_decode($product_data, true);
        } elseif (is_object($product_data)) {
            $product_data = json_decode(json_encode($product_data), true);
        }
        
        $wc_data = $product_data['woocommerce'] ?? [];
        $meta_data = $product_data['importify_meta'] ?? [];
        
        // Determine product type
        $has_variants = !empty($wc_data['variants']) && is_array($wc_data['variants']) && count($wc_data['variants']) > 0;
        $product_type = $has_variants ? 'variable' : ($wc_data['type'] ?? 'simple');
        
        error_log('[WC_REST_API] Product type: ' . $product_type);
        error_log('[WC_REST_API] Has variants: ' . ($has_variants ? 'yes (' . count($wc_data['variants'] ?? []) . ')' : 'no'));
        error_log('[WC_REST_API] Final price: ' . $final_price);
        
        // Log variant details if variable product
        if ($has_variants) {
            error_log('[WC_REST_API] Variants preview:');
            foreach ($wc_data['variants'] as $idx => $var) {
                error_log('[WC_REST_API]   Variant ' . ($idx + 1) . ': SKU=' . ($var['sku'] ?? 'N/A') . ', attrs=' . json_encode($var['attributes'] ?? []));
                if ($idx >= 2) {
                    error_log('[WC_REST_API]   ... and ' . (count($wc_data['variants']) - 3) . ' more');
                    break;
                }
            }
        }
        
        $product_name = $wc_data['title'] ?? $wc_data['name'] ?? '';
        if (empty($product_name)) {
            return ['success' => false, 'error' => 'Product name is required'];
        }
        
        error_log('[WC_REST_API] Product name: ' . $product_name);
        
        // Get category - create if needed (supports hierarchical categories)
        $categories = [];
        $filtering_meta = $meta_data['filtering_metadata'] ?? [];
        
        // Check for detailed categories with parent hierarchy first
        if (!empty($filtering_meta['categories_detailed']) && is_array($filtering_meta['categories_detailed'])) {
            // Process categories with parent-child relationships
            $categories = $this->process_hierarchical_categories($filtering_meta['categories_detailed']);
        } elseif (!empty($filtering_meta['category'])) {
            // Fallback to simple comma-separated category names
            $cat_names = is_array($filtering_meta['category']) ? $filtering_meta['category'] : array_map('trim', explode(',', $filtering_meta['category']));
            foreach ($cat_names as $cat_name) {
                if ($cat_name) {
                    $cat_id = $this->get_or_create_category($cat_name);
                    if ($cat_id) {
                        $categories[] = ['id' => $cat_id];
                    }
                }
            }
        }
        
        // Prepare images using S3 Image Handler for Importify S3 URLs
        $images = [];
        $image_attachment_ids = [];  // Track attachment IDs for post-creation setup
        
        if (!empty($wc_data['images']) && is_array($wc_data['images'])) {
            $product_name_for_alt = $wc_data['title'] ?? $wc_data['name'] ?? '';
            
            foreach ($wc_data['images'] as $index => $img) {
                $img_url = is_string($img) ? $img : ($img['src'] ?? $img['full'] ?? '');
                if (empty($img_url)) {
                    continue;
                }
                
                // Check if this is an Importify S3 URL
                if (class_exists('Importify_S3_Image_Handler') && Importify_S3_Image_Handler::is_importify_s3_url($img_url)) {
                    // Create external attachment (no download required)
                    $attachment_id = Importify_S3_Image_Handler::create_external_attachment(
                        $img_url,
                        0,  // Will attach to product after creation
                        $product_name_for_alt . ' - Image ' . ($index + 1),
                        $product_name_for_alt
                    );
                    
                    if ($attachment_id) {
                        $image_attachment_ids[] = $attachment_id;
                        $images[] = [
                            'id' => $attachment_id,
                            'position' => $index,
                        ];
                        error_log('[WC_REST_API] Created S3 attachment ' . $attachment_id . ' for: ' . $img_url);
                    }
                } else {
                    // For non-S3 URLs, let WooCommerce handle download
                    $images[] = [
                        'src' => $img_url,
                        'position' => $index,
                    ];
                }
            }
        }
        
        // Get currency from supplier data (importify_meta > pricing_info > currency)
        $supplier_currency = $meta_data['pricing_info']['currency'] ?? $wc_data['currency'] ?? get_woocommerce_currency();
        $supplier_currency_symbol = $wc_data['currency_symbol'] ?? '';
        error_log('[WC_REST_API] Using supplier currency: ' . $supplier_currency . ' (symbol: ' . $supplier_currency_symbol . ')');
        
        error_log('[WC_REST_API] Categories: ' . count($categories) . ', Images: ' . count($images) . ' (S3 attachments: ' . count($image_attachment_ids) . ')');

        $original_base_price = floatval($wc_data['regular_price'] ?? 0);
        if ($original_base_price <= 0 && !empty($wc_data['variants']) && is_array($wc_data['variants'])) {
            $variant_prices = [];
            foreach ($wc_data['variants'] as $variant_price_source) {
                $variant_regular = floatval($variant_price_source['regular_price'] ?? 0);
                $variant_base = floatval($variant_price_source['price'] ?? 0);
                $candidate = $variant_regular > 0 ? $variant_regular : $variant_base;
                if ($candidate > 0) {
                    $variant_prices[] = $candidate;
                }
            }
            if (!empty($variant_prices)) {
                sort($variant_prices);
                $original_base_price = floatval($variant_prices[0]);
            }
        }
        if ($original_base_price <= 0) {
            $original_base_price = floatval($meta_data['pricing_info']['base_price'] ?? 0);
        }

        // Prepare meta data for Importify tracking
        $import_meta = [
            ['key' => '_importify_supplier_id', 'value' => $meta_data['supplier_id'] ?? ''],
            ['key' => '_importify_product_hash', 'value' => $meta_data['sync_tracking']['product_hash'] ?? ''],
            ['key' => '_importify_price_hash', 'value' => $meta_data['sync_tracking']['price_hash'] ?? ''],
            ['key' => '_importify_stock_hash', 'value' => $meta_data['sync_tracking']['stock_hash'] ?? ''],
            ['key' => '_importify_original_price', 'value' => (string)$original_base_price],
            ['key' => '_importify_markup_percentage', 'value' => $options['markup_percentage'] ?? '0'],
            ['key' => '_importify_discount_percentage', 'value' => $options['discount_percentage'] ?? '0'],
            ['key' => '_importify_enable_stock_sync', 'value' => !empty($meta_data['enable_stock_sync']) ? '1' : '0'],
            ['key' => '_importify_supplier_product_id', 'value' => $meta_data['supplier_product_id'] ?? ''],
            ['key' => '_importify_supplier_currency', 'value' => $supplier_currency],
            ['key' => '_importify_supplier_currency_symbol', 'value' => $supplier_currency_symbol],
        ];
        
        if ($product_type === 'variable') {
            // VARIABLE PRODUCT - Use REST API
            
            // Collect unique attributes from variants
            $attr_options = [];
            foreach ($wc_data['variants'] as $variant) {
                if (!empty($variant['attributes']) && is_array($variant['attributes'])) {
                    foreach ($variant['attributes'] as $attr_name => $attr_value) {
                        $clean_name = str_replace('attribute_', '', $attr_name);
                        if (!isset($attr_options[$clean_name])) {
                            $attr_options[$clean_name] = [];
                        }
                        if (!in_array($attr_value, $attr_options[$clean_name])) {
                            $attr_options[$clean_name][] = $attr_value;
                        }
                    }
                }
            }
            
            // Build attributes array
            $attributes = [];
            foreach ($attr_options as $attr_name => $options_list) {
                $attributes[] = [
                    'name' => $attr_name,
                    'slug' => sanitize_title($attr_name),
                    'options' => $options_list,
                ];
            }
            
            // Prepare parent product data
            $parent_product = [
                'name' => $product_name,
                'sku' => $wc_data['sku'] ?? '',
                'description' => $wc_data['description'] ?? '',
                'short_description' => $wc_data['short_description'] ?? '',
                'status' => ($options['publish'] ?? false) ? 'publish' : 'draft',
                'categories' => $categories,
                'images' => $images,
                'attributes' => $attributes,
                'meta_data' => $import_meta,
            ];
            
            // Add weight if provided
            if (!empty($wc_data['weight'])) {
                $parent_product['weight'] = (string)$wc_data['weight'];
            }
            
            // Add dimensions if provided
            if (!empty($wc_data['dimensions'])) {
                $parent_product['dimensions'] = [
                    'length' => (string)($wc_data['dimensions']['length'] ?? ''),
                    'width' => (string)($wc_data['dimensions']['width'] ?? ''),
                    'height' => (string)($wc_data['dimensions']['height'] ?? ''),
                ];
            }
            
            // Prepare variations
            // Get parent-level stock info as fallback for variants without individual stock
            $parent_stock_total = 0;
            $parent_has_stock = false;
            if (!empty($meta_data['stock_info']['stock_quantity'])) {
                $parent_stock_total = intval($meta_data['stock_info']['stock_quantity']);
                $parent_has_stock = true;
                error_log('[WC_REST_API] Parent stock_info available: ' . $parent_stock_total . ' total');
            } elseif (!empty($wc_data['stock_quantity'])) {
                $parent_stock_total = intval($wc_data['stock_quantity']);
                $parent_has_stock = true;
                error_log('[WC_REST_API] Parent wc_data stock_quantity available: ' . $parent_stock_total . ' total');
            }
            
            // Calculate per-variant stock if we need to distribute parent stock
            $variant_count = count($wc_data['variants']);
            $per_variant_stock = $parent_has_stock && $variant_count > 0 
                ? max(1, intval($parent_stock_total / $variant_count)) 
                : 0;
            
            $variations = [];
            $variation_images = [];  // Track variant images for post-creation setup
            
            foreach ($wc_data['variants'] as $var_idx => $variant) {
                $variant_regular_price = floatval($variant['regular_price'] ?? 0);
                $variant_base_price = floatval($variant['price'] ?? 0);
                $var_price = $variant_regular_price > 0 ? $variant_regular_price : ($variant_base_price > 0 ? $variant_base_price : floatval($final_price));
                
                // Apply markup/discount to variation price if needed
                if (!empty($options['markup_percentage'])) {
                    $var_price = $var_price * (1 + floatval($options['markup_percentage']) / 100);
                } elseif (!empty($options['discount_percentage'])) {
                    $var_price = $var_price * (1 - floatval($options['discount_percentage']) / 100);
                }
                
                // Extract sale price if available
                $var_sale_price = floatval($variant['sale_price'] ?? 0);
                if ($var_sale_price > 0) {
                    // Apply same markup/discount to sale price
                    if (!empty($options['markup_percentage'])) {
                        $var_sale_price = $var_sale_price * (1 + floatval($options['markup_percentage']) / 100);
                    } elseif (!empty($options['discount_percentage'])) {
                        $var_sale_price = $var_sale_price * (1 - floatval($options['discount_percentage']) / 100);
                    }
                    error_log('[WC_REST_API] Variant ' . ($variant['sku'] ?? 'N/A') . ' has sale price: ' . $var_sale_price);
                }
                
                // Get stock quantity - check multiple possible fields
                // Priority: stock.quantity (nested object) > stock_quantity > inventory_quantity > stock > quantity > parent distributed
                $var_stock = 0;
                $stock_source = 'none';
                $var_manage_stock = true;  // Default to manage stock
                
                // Check for nested stock object (e.g., { "quantity": 245, "manage_stock": true, ... })
                if (isset($variant['stock']) && is_array($variant['stock']) && !empty($variant['stock']['quantity'])) {
                    $var_stock = intval($variant['stock']['quantity']);
                    $stock_source = 'variant.stock.quantity';
                    
                    // Extract manage_stock flag from the stock object if present
                    if (isset($variant['stock']['manage_stock'])) {
                        $var_manage_stock = (bool)$variant['stock']['manage_stock'];
                    }
                } elseif (isset($variant['stock_quantity']) && $variant['stock_quantity'] !== null && $variant['stock_quantity'] !== '') {
                    $var_stock = intval($variant['stock_quantity']);
                    $stock_source = 'variant.stock_quantity';
                } elseif (isset($variant['inventory_quantity']) && $variant['inventory_quantity'] !== null && $variant['inventory_quantity'] !== '') {
                    $var_stock = intval($variant['inventory_quantity']);
                    $stock_source = 'variant.inventory_quantity';
                } elseif (isset($variant['stock']) && !is_array($variant['stock']) && $variant['stock'] !== null && $variant['stock'] !== '') {
                    // stock is a scalar value (not a nested object)
                    $var_stock = intval($variant['stock']);
                    $stock_source = 'variant.stock';
                } elseif (isset($variant['quantity']) && $variant['quantity'] !== null && $variant['quantity'] !== '') {
                    $var_stock = intval($variant['quantity']);
                    $stock_source = 'variant.quantity';
                } elseif ($parent_has_stock) {
                    // Distribute parent stock evenly to variants
                    $var_stock = $per_variant_stock;
                    $stock_source = 'parent_distributed(' . $parent_stock_total . '/' . $variant_count . ')';
                }
                
                // Debug log variant stock data
                error_log('[WC_REST_API] Variant ' . ($variant['sku'] ?? 'N/A') . ' stock: ' . $var_stock . ' units, manage_stock: ' . ($var_manage_stock ? 'yes' : 'no') . ' (source: ' . $stock_source . ')');
                
                // Process variant image (S3 image support)
                $var_data = [
                    'sku' => $variant['sku'] ?? '',
                    'price' => (string)$var_price,
                    'regular_price' => (string)$var_price,
                    'stock_quantity' => $var_stock,
                    'manage_stock' => $var_manage_stock,
                    'attributes' => $variant['attributes'] ?? [],
                ];
                
                // Add sale price if available
                if ($var_sale_price > 0) {
                    $var_data['sale_price'] = (string)$var_sale_price;
                    
                    // Add sale dates if provided
                    if (!empty($variant['sale_price_dates_from'])) {
                        $var_data['date_on_sale_from'] = $variant['sale_price_dates_from'];
                    }
                    if (!empty($variant['sale_price_dates_to'])) {
                        $var_data['date_on_sale_to'] = $variant['sale_price_dates_to'];
                    }
                }
                
                // Add variant weight if provided
                if (!empty($variant['weight'])) {
                    $var_data['weight'] = (string)$variant['weight'];
                }
                
                // Add variant dimensions if provided
                if (!empty($variant['dimensions']) && is_array($variant['dimensions'])) {
                    $var_data['dimensions'] = [
                        'length' => (string)($variant['dimensions']['length'] ?? ''),
                        'width' => (string)($variant['dimensions']['width'] ?? ''),
                        'height' => (string)($variant['dimensions']['height'] ?? ''),
                    ];
                }
                
                // Add tax information if provided
                if (!empty($variant['tax_status'])) {
                    $var_data['tax_status'] = $variant['tax_status'];
                }
                if (!empty($variant['tax_class'])) {
                    $var_data['tax_class'] = $variant['tax_class'];
                }
                
                // Add shipping class if provided
                if (!empty($variant['shipping_class'])) {
                    if (is_array($variant['shipping_class'])) {
                        $var_data['shipping_class'] = $variant['shipping_class']['slug'] ?? $variant['shipping_class']['name'] ?? '';
                    } else {
                        $var_data['shipping_class'] = (string)$variant['shipping_class'];
                    }
                }
                
                // Add backorder setting if provided
                if (isset($variant['backorders'])) {
                    $var_data['backorders'] = $variant['backorders'];
                }
                
                // Add low stock amount if provided
                if (!empty($variant['low_stock_amount'])) {
                    $var_data['low_stock_amount'] = intval($variant['low_stock_amount']);
                }
                
                // Handle variant image - check for S3 image URL
                $variant_image_url = '';
                if (!empty($variant['s3_image'])) {
                    $variant_image_url = $variant['s3_image'];
                } elseif (!empty($variant['image'])) {
                    // Could be string URL or array with 'src'
                    if (is_string($variant['image'])) {
                        $variant_image_url = $variant['image'];
                    } elseif (is_array($variant['image']) && isset($variant['image']['src'])) {
                        $variant_image_url = $variant['image']['src'];
                    }
                }
                
                if (!empty($variant_image_url)) {
                    if (class_exists('Importify_S3_Image_Handler') && Importify_S3_Image_Handler::is_importify_s3_url($variant_image_url)) {
                        // Create attachment for S3 image
                        $var_attachment_id = Importify_S3_Image_Handler::create_external_attachment(
                            $variant_image_url,
                            0,
                            ($variant['sku'] ?? 'Variant') . ' Image'
                        );
                        
                        if ($var_attachment_id) {
                            $var_data['image'] = ['id' => $var_attachment_id];
                            $variation_images[$var_idx] = $var_attachment_id;
                            error_log('[WC_REST_API] Created S3 variant image attachment: ' . $var_attachment_id);
                        }
                    } else {
                        // Non-S3 URL - let WooCommerce handle it
                        $var_data['image'] = ['src' => $variant_image_url];
                    }
                }
                
                $variations[] = $var_data;
            }
            
            $result = $this->create_variable_product($parent_product, $variations);
            
            // After product creation, attach S3 images to the product
            if ($result['success'] && !empty($result['product_id'])) {
                $product_id = $result['product_id'];
                
                // Attach main product images
                if (!empty($image_attachment_ids)) {
                    foreach ($image_attachment_ids as $att_id) {
                        wp_update_post(['ID' => $att_id, 'post_parent' => $product_id]);
                    }
                    // Set featured image and gallery
                    Importify_S3_Image_Handler::set_product_images($product_id, $image_attachment_ids);
                }
                
                // Set variation images (if we have variation IDs from the result)
                if (!empty($result['data']['variations']) && !empty($variation_images)) {
                    foreach ($result['data']['variations'] as $var_idx => $created_var) {
                        if (isset($variation_images[$var_idx]) && !empty($created_var['id'])) {
                            Importify_S3_Image_Handler::set_variation_image($created_var['id'], $variation_images[$var_idx]);
                        }
                    }
                }
            }
            
            return $result;
            
        } else {
            // SIMPLE PRODUCT
            
            // Extract stock quantity - handle both direct field and nested object
            $simple_stock_quantity = 0;
            $simple_manage_stock = $wc_data['manage_stock'] ?? true;
            
            if (isset($wc_data['stock']) && is_array($wc_data['stock']) && !empty($wc_data['stock']['quantity'])) {
                // Nested stock object: { "quantity": X, "manage_stock": bool, ... }
                $simple_stock_quantity = intval($wc_data['stock']['quantity']);
                if (isset($wc_data['stock']['manage_stock'])) {
                    $simple_manage_stock = (bool)$wc_data['stock']['manage_stock'];
                }
                error_log('[WC_REST_API] Simple product stock from nested object: ' . $simple_stock_quantity . ' units');
            } else {
                // Direct field format
                $simple_stock_quantity = intval($wc_data['stock_quantity'] ?? 0);
                error_log('[WC_REST_API] Simple product stock from direct field: ' . $simple_stock_quantity . ' units');
            }
            
            $product = [
                'name' => $product_name,
                'type' => 'simple',
                'sku' => $wc_data['sku'] ?? '',
                'regular_price' => (string)$final_price,
                'description' => $wc_data['description'] ?? '',
                'short_description' => $wc_data['short_description'] ?? '',
                'status' => ($options['publish'] ?? false) ? 'publish' : 'draft',
                'manage_stock' => $simple_manage_stock,
                'stock_quantity' => $simple_stock_quantity,
                'categories' => $categories,
                'images' => $images,
                'meta_data' => $import_meta,
            ];
            
            // Add weight if provided
            if (!empty($wc_data['weight'])) {
                $product['weight'] = (string)$wc_data['weight'];
            }
            
            // Add dimensions if provided
            if (!empty($wc_data['dimensions'])) {
                $product['dimensions'] = [
                    'length' => (string)($wc_data['dimensions']['length'] ?? ''),
                    'width' => (string)($wc_data['dimensions']['width'] ?? ''),
                    'height' => (string)($wc_data['dimensions']['height'] ?? ''),
                ];
            }
            
            $result = $this->create_simple_product($product);
            
            if ($result['success']) {
                $product_id = $result['data']['id'];
                
                // Attach S3 images to the product and set featured/gallery
                if (!empty($image_attachment_ids)) {
                    foreach ($image_attachment_ids as $att_id) {
                        wp_update_post(['ID' => $att_id, 'post_parent' => $product_id]);
                    }
                    Importify_S3_Image_Handler::set_product_images($product_id, $image_attachment_ids);
                    error_log('[WC_REST_API] Attached ' . count($image_attachment_ids) . ' S3 images to product ' . $product_id);
                }
                
                return [
                    'success' => true,
                    'product_id' => $product_id,
                    'data' => $result['data'],
                    'message' => 'Simple product created successfully',
                ];
            }
            
            return $result;
        }
    }
    
    /**
     * Process hierarchical categories with parent-child relationships
     * 
     * @param array $categories_detailed Array of detailed category data
     * @return array Array of category IDs suitable for WooCommerce API
     */
    private function process_hierarchical_categories($categories_detailed) {
        $category_ids = [];
        $parent_cache = []; // Cache parent category IDs to avoid duplicate creation
        
        foreach ($categories_detailed as $cat_data) {
            $cat_name = $cat_data['name'] ?? '';
            if (empty($cat_name)) {
                continue;
            }
            
            $parent_id = 0;
            
            // If this category has a parent, create/get parent first
            if (!empty($cat_data['parent_name'])) {
                $parent_name = $cat_data['parent_name'];
                
                // Check cache first
                if (isset($parent_cache[$parent_name])) {
                    $parent_id = $parent_cache[$parent_name];
                } else {
                    // Create or get parent category (no parent of its own)
                    $parent_id = $this->get_or_create_category_with_parent($parent_name, 0);
                    $parent_cache[$parent_name] = $parent_id;
                }
            }
            
            // Create or get the child category with parent reference
            $cat_id = $this->get_or_create_category_with_parent($cat_name, $parent_id);
            if ($cat_id) {
                $category_ids[] = ['id' => $cat_id];
            }
        }
        
        return $category_ids;
    }
    
    /**
     * Get or create a category with optional parent
     * 
     * @param string $category_name Category name
     * @param int $parent_id Parent category ID (0 for top-level)
     * @return int|null Category ID or null on failure
     */
    private function get_or_create_category_with_parent($category_name, $parent_id = 0) {
        // Search for existing category
        $result = $this->request('GET', 'products/categories', ['search' => $category_name]);
        
        if ($result['success'] && !empty($result['data'])) {
            foreach ($result['data'] as $cat) {
                // Match by name and parent to get exact category in hierarchy
                if (strtolower($cat['name']) === strtolower($category_name)) {
                    // If parent_id is specified, ensure it matches
                    if ($parent_id > 0) {
                        if (isset($cat['parent']) && $cat['parent'] == $parent_id) {
                            return $cat['id'];
                        }
                    } else {
                        // No parent specified, return first match (or one without parent)
                        if (empty($cat['parent']) || $cat['parent'] == 0) {
                            return $cat['id'];
                        }
                    }
                }
            }
        }
        
        // Create new category with parent
        $create_data = ['name' => $category_name];
        if ($parent_id > 0) {
            $create_data['parent'] = $parent_id;
        }
        
        $create_result = $this->request('POST', 'products/categories', $create_data);
        
        if ($create_result['success']) {
            error_log('[WC_REST_API] Created category: ' . $category_name . ' with parent: ' . $parent_id . ', ID: ' . $create_result['data']['id']);
            return $create_result['data']['id'];
        }
        
        error_log('[WC_REST_API] Failed to create category: ' . $category_name . ' with parent: ' . $parent_id);
        return null;
    }
    
    /**
     * Get or create a product category (simple, no parent support - legacy)
     */
    private function get_or_create_category($category_name) {
        // Search for existing category
        $result = $this->request('GET', 'products/categories', ['search' => $category_name]);
        
        if ($result['success'] && !empty($result['data'])) {
            foreach ($result['data'] as $cat) {
                if (strtolower($cat['name']) === strtolower($category_name)) {
                    return $cat['id'];
                }
            }
        }
        
        // Create new category
        $create_result = $this->request('POST', 'products/categories', ['name' => $category_name]);
        
        if ($create_result['success']) {
            return $create_result['data']['id'];
        }
        
        return null;
    }
    
    /**
     * Update an existing product
     */
    public function update_product($product_id, $data) {
        return $this->request('PUT', "products/{$product_id}", $data);
    }
    
    /**
     * Update a variation
     */
    public function update_variation($product_id, $variation_id, $data) {
        return $this->request('PUT', "products/{$product_id}/variations/{$variation_id}", $data);
    }
    
    /**
     * Get a product by ID
     */
    public function get_product($product_id) {
        return $this->request('GET', "products/{$product_id}");
    }
    
    /**
     * Get product variations
     */
    public function get_variations($product_id) {
        return $this->request('GET', "products/{$product_id}/variations");
    }
    
    /**
     * Delete a product
     */
    public function delete_product($product_id, $force = false) {
        return $this->request('DELETE', "products/{$product_id}", ['force' => $force]);
    }
}
