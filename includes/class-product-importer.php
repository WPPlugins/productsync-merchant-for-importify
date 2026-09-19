<?php
/**
 * Product Importer Class for Importify Merchant
 * Handles importing products from suppliers into WooCommerce
 * 
 * Uses WooCommerce REST API exclusively for all product imports
 */

if (!defined('ABSPATH')) {
    exit;
}

class Importify_Merchant_Product_Importer {
    
    /**
     * Import a product from supplier data via WooCommerce REST API
     * 
     * @param array|object|string $product_data The product data from supplier (JSON format)
     * @param float $final_price The final price (with any markup/discount applied)
     * @param float $markup_percentage Markup applied to price
     * @param float $discount_percentage Discount applied to price
     * @param bool $enable_stock_sync Whether to enable stock sync (unused, kept for compatibility)
     * @param bool $publish Whether to publish immediately (true) or save as draft (false)
     * @return array Result with success/error status
     */
    public static function import_product($product_data, $final_price, $markup_percentage = null, $discount_percentage = null, $enable_stock_sync = true, $publish = false) {
        
        error_log('[IMPORTER] ========== STARTING PRODUCT IMPORT (REST API ONLY) ==========');
        error_log('[IMPORTER] Final price: ' . $final_price . ', Markup: ' . ($markup_percentage ?? 0) . '%, Discount: ' . ($discount_percentage ?? 0) . '%, Publish: ' . ($publish ? 'yes' : 'no'));
        
        try {
            // =============================================
            // STEP 1: Normalize the incoming product payload
            // =============================================
            if (is_string($product_data)) {
                error_log('[IMPORTER] Decoding JSON string...');
                $decoded = json_decode($product_data, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $product_data = $decoded;
                } else {
                    error_log('[IMPORTER] ERROR: Invalid JSON - ' . json_last_error_msg());
                    return [
                        'success' => false,
                        'error' => 'Invalid JSON product payload: ' . json_last_error_msg(),
                    ];
                }
            } elseif (is_object($product_data)) {
                $product_data = json_decode(json_encode($product_data), true);
            }
            
            error_log('[IMPORTER] Product data keys: ' . (is_array($product_data) ? implode(', ', array_keys($product_data)) : 'N/A'));
            
            // =============================================
            // STEP 2: Extract and validate required data
            // =============================================
            $wc_data = $product_data['woocommerce'] ?? [];
            $meta_data = $product_data['importify_meta'] ?? [];
            
            $product_name = $wc_data['title'] ?? $wc_data['name'] ?? '';
            if (empty($product_name)) {
                return ['success' => false, 'error' => 'Product name is required'];
            }
            
            if (empty($wc_data['sku'])) {
                return ['success' => false, 'error' => 'Product SKU is required'];
            }
            
            // Determine product type
            $has_variants = !empty($wc_data['variants']) && is_array($wc_data['variants']) && count($wc_data['variants']) > 0;
            $product_type = $has_variants ? 'variable' : ($wc_data['type'] ?? 'simple');
            
            error_log('[IMPORTER] Product: ' . $product_name . ' (SKU: ' . $wc_data['sku'] . ')');
            error_log('[IMPORTER] Type: ' . $product_type . ', Variants: ' . ($has_variants ? count($wc_data['variants']) : 0));
            
            // =============================================
            // STEP 3: Initialize REST API client
            // =============================================
            if (!class_exists('Importify_WC_REST_API')) {
                require_once IMPORTIFY_MERCHANT_PLUGIN_DIR . 'includes/class-wc-rest-api.php';
            }
            
            $rest_api = new Importify_WC_REST_API();
            
            if (!$rest_api->is_configured()) {
                error_log('[IMPORTER] ERROR: WooCommerce REST API not configured');
                return [
                    'success' => false,
                    'error' => 'WooCommerce REST API is not configured. Please set your Consumer Key and Consumer Secret in Importify Settings > WooCommerce API.',
                ];
            }
            
            // =============================================
            // STEP 4: Import via REST API
            // =============================================
            error_log('[IMPORTER] *** IMPORTING VIA WC REST API ***');
            
            $result = $rest_api->import_product($product_data, $final_price, [
                'publish' => $publish,
                'markup_percentage' => $markup_percentage ?? 0,
                'discount_percentage' => $discount_percentage ?? 0,
            ]);
            
            // =============================================
            // STEP 5: Handle result
            // =============================================
            if ($result['success'] && !empty($result['product_id'])) {
                $product_id = $result['product_id'];
                error_log('[IMPORTER] Product imported successfully with ID: ' . $product_id);
                
                // Add brand and tags (extras not handled by REST API)
                self::add_product_extras($product_id, $product_data);
                
                // Notify Importify backend about the import
                self::notify_importify_import($product_id, $product_data, $final_price, $markup_percentage, $discount_percentage, $publish);
                
                error_log('[IMPORTER] ========== IMPORT COMPLETE ==========');
                
                return [
                    'success' => true,
                    'product_id' => $product_id,
                    'message' => sprintf(esc_html__('%s product imported successfully via REST API', 'productsync-merchant-for-importify'), ucfirst($product_type)),
                    'method' => 'rest_api',
                ];
            }
            
            error_log('[IMPORTER] Import failed: ' . ($result['error'] ?? 'Unknown error'));
            return [
                'success' => false,
                'error' => $result['error'] ?? 'Failed to import product via REST API',
            ];
            
        } catch (Exception $e) {
            error_log('[IMPORTER] Exception: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Exception: ' . $e->getMessage(),
            ];
        }
    }
    
    /**
     * Add brand and tags to product (extras not handled by REST API)
     */
    private static function add_product_extras($product_id, $product_data) {
        try {
            $meta_data = $product_data['importify_meta'] ?? [];
            $filtering_meta = $meta_data['filtering_metadata'] ?? [];
            $wc_data = $product_data['woocommerce'] ?? [];
            
            // Add brand attribute
            $brand_name = $filtering_meta['brand'] ?? ($wc_data['brand'] ?? '');
            if (!empty($brand_name)) {
                error_log('[IMPORTER] Setting brand: ' . $brand_name);
                self::set_product_brand($product_id, $brand_name);
            }
            
            // Add tags - support multiple sources: tags_detailed, tags array, or tag string
            $tags_to_add = [];
            
            // First check for detailed tags (most complete data)
            if (!empty($filtering_meta['tags_detailed']) && is_array($filtering_meta['tags_detailed'])) {
                foreach ($filtering_meta['tags_detailed'] as $tag_data) {
                    if (is_array($tag_data) && !empty($tag_data['name'])) {
                        $tags_to_add[] = trim($tag_data['name']);
                    } elseif (is_string($tag_data)) {
                        $tags_to_add[] = trim($tag_data);
                    }
                }
            }
            
            // Also process tags array (comma-separated values)
            if (!empty($filtering_meta['tags']) && is_array($filtering_meta['tags'])) {
                foreach ($filtering_meta['tags'] as $tag) {
                    if (is_string($tag)) {
                        $tags_to_add = array_merge($tags_to_add, array_map('trim', explode(',', $tag)));
                    }
                }
            }
            
            // Also process single tag string
            if (!empty($filtering_meta['tag'])) {
                if (is_array($filtering_meta['tag'])) {
                    foreach ($filtering_meta['tag'] as $tag) {
                        $tags_to_add = array_merge($tags_to_add, array_map('trim', explode(',', $tag)));
                    }
                } else {
                    $tags_to_add = array_merge($tags_to_add, array_map('trim', explode(',', $filtering_meta['tag'])));
                }
            }
            $tags_to_add = array_filter(array_unique($tags_to_add));
            
            if (!empty($tags_to_add)) {
                error_log('[IMPORTER] Setting ' . count($tags_to_add) . ' tags: ' . implode(', ', $tags_to_add));
                $tag_ids = self::get_or_create_tags($tags_to_add);
                if (!empty($tag_ids)) {
                    wp_set_object_terms($product_id, $tag_ids, 'product_tag', false);
                }
            }
        } catch (Exception $e) {
            error_log('[IMPORTER] Error adding product extras: ' . $e->getMessage());
        }
    }
    
    /**
     * Notify Importify backend about product import
     */
    private static function notify_importify_import($product_id, $product_data, $final_price, $markup_percentage, $discount_percentage, $publish) {
        try {
            $meta_data = $product_data['importify_meta'] ?? [];
            $supplier_id = $meta_data['supplier_id'] ?? '';
            
            if (empty($supplier_id)) {
                error_log('[IMPORTER] No supplier_id, skipping backend notification');
                return;
            }
            
            // Get credentials from settings
            $api_endpoint = get_option('importify_merchant_api_endpoint', '');
            $merchant_token = get_option('importify_merchant_api_token', '');
            
            if (empty($api_endpoint) || empty($merchant_token)) {
                error_log('[IMPORTER] Missing Importify API credentials, skipping notification');
                return;
            }
            
            $payload = [
                'woocommerce_product_id' => $product_id,
                'supplier_product_id' => $meta_data['supplier_product_id'] ?? '',
                'status' => $publish ? 'published' : 'draft',
                'price_applied' => $final_price,
                'markup_applied' => $markup_percentage ?? 0,
                'discount_applied' => $discount_percentage ?? 0,
                'imported_at' => current_time('mysql', true),
            ];
            
            $response = wp_remote_post(
                rtrim($api_endpoint, '/') . '/api/v2/merchant/import-confirmation/',
                [
                    'headers' => [
                        'Authorization' => 'Token ' . $merchant_token,
                        'Content-Type' => 'application/json',
                    ],
                    'body' => json_encode($payload),
                    'timeout' => 15,
                ]
            );
            
            if (is_wp_error($response)) {
                error_log('[IMPORTER] Backend notification failed: ' . $response->get_error_message());
            } else {
                $status = wp_remote_retrieve_response_code($response);
                error_log('[IMPORTER] Backend notification status: ' . $status);
            }
        } catch (Exception $e) {
            error_log('[IMPORTER] Backend notification exception: ' . $e->getMessage());
        }
    }
    
    /**
     * Get or create WooCommerce product category
     */
    private static function get_or_create_category($category_name) {
        if (empty($category_name)) {
            return null;
        }
        
        $category = get_term_by('name', $category_name, 'product_cat');
        
        if ($category) {
            return $category->term_id;
        }
        
        $result = wp_insert_term($category_name, 'product_cat', [
            'description' => sprintf(esc_html__('Imported from Importify: %s', 'productsync-merchant-for-importify'), $category_name),
        ]);
        
        return is_wp_error($result) ? null : $result['term_id'];
    }
    
    /**
     * Get or create tags from array or comma-separated string
     */
    private static function get_or_create_tags($tags_input) {
        if (empty($tags_input)) {
            return [];
        }
        
        $tag_ids = [];
        $tag_names = is_array($tags_input) ? $tags_input : array_map('trim', explode(',', $tags_input));
        
        foreach ($tag_names as $tag_name) {
            if (empty($tag_name)) {
                continue;
            }
            
            $tag = get_term_by('name', $tag_name, 'product_tag');
            
            if ($tag) {
                $tag_ids[] = $tag->term_id;
            } else {
                $result = wp_insert_term($tag_name, 'product_tag', [
                    'description' => sprintf(esc_html__('Imported from Importify: %s', 'productsync-merchant-for-importify'), $tag_name),
                ]);
                
                if (!is_wp_error($result)) {
                    $tag_ids[] = $result['term_id'];
                }
            }
        }
        
        return $tag_ids;
    }
    
    /**
     * Get or create attribute term (for brand, etc.)
     */
    private static function get_or_create_attribute_term($attribute_slug, $term_name) {
        if (empty($term_name) || empty($attribute_slug)) {
            return null;
        }
        
        $attribute_slug = wc_sanitize_taxonomy_name($attribute_slug);
        $attribute_taxonomy = 'pa_' . $attribute_slug;
        
        // Ensure the attribute exists
        $attr_id = wc_attribute_taxonomy_id_by_name($attribute_slug);
        
        if (!$attr_id) {
            $created = wc_create_attribute([
                'name' => ucfirst(str_replace('_', ' ', $attribute_slug)),
                'slug' => $attribute_slug,
                'type' => 'select',
                'orderby' => 'menu_order',
                'has_archives' => true,
            ]);
            
            if (is_wp_error($created)) {
                return null;
            }
            
            $attr_id = $created;
            
            // Register taxonomy so terms can be created
            if (!taxonomy_exists($attribute_taxonomy)) {
                register_taxonomy($attribute_taxonomy, 'product', [
                    'label' => ucfirst(str_replace('_', ' ', $attribute_slug)),
                    'public' => true,
                    'hierarchical' => false,
                ]);
            }
        }
        
        // Check if term exists
        $term = get_term_by('name', $term_name, $attribute_taxonomy);
        
        if ($term) {
            return $term->term_id;
        }
        
        // Create new term
        $result = wp_insert_term($term_name, $attribute_taxonomy);
        
        return is_wp_error($result) ? null : $result['term_id'];
    }
    
    /**
     * Set brand attribute on a product
     */
    private static function set_product_brand($product_id, $brand_name) {
        error_log('[IMPORTER] Setting brand "' . $brand_name . '" for product ' . $product_id);
        
        // 1. First, set brand using WooCommerce Brands taxonomy (product_brand) if it exists
        // This makes the brand appear in WooCommerce > Products > Brands page
        if (taxonomy_exists('product_brand')) {
            $brand_term = term_exists($brand_name, 'product_brand');
            if (!$brand_term) {
                $brand_term = wp_insert_term($brand_name, 'product_brand', [
                    'slug' => sanitize_title($brand_name),
                ]);
            }
            
            if (!is_wp_error($brand_term)) {
                $term_id = is_array($brand_term) ? $brand_term['term_id'] : $brand_term;
                wp_set_object_terms($product_id, [(int)$term_id], 'product_brand', false);
                error_log('[IMPORTER] Brand set in product_brand taxonomy, term_id: ' . $term_id);
            } else {
                error_log('[IMPORTER] Failed to create product_brand term: ' . $brand_term->get_error_message());
            }
        } else {
            error_log('[IMPORTER] product_brand taxonomy does not exist');
        }
        
        // 2. Also set as product attribute (pa_brand) for frontend display in Additional Information
        // Create or get the brand term
        $brand_term_id = self::get_or_create_attribute_term('brand', $brand_name);
        if (!$brand_term_id) {
            error_log('[IMPORTER] Failed to create/get brand attribute term');
            return false;
        }
        
        // Ensure brand attribute exists
        $brand_attr_id = wc_attribute_taxonomy_id_by_name('brand');
        if (!$brand_attr_id) {
            $created = wc_create_attribute([
                'name' => 'Brand',
                'slug' => 'brand',
                'type' => 'select',
                'orderby' => 'menu_order',
                'has_archives' => true,
            ]);
            
            if (!is_wp_error($created)) {
                $brand_attr_id = $created;
            }
        }
        
        // Get product and set brand attribute
        $product = wc_get_product($product_id);
        if (!$product) {
            return false;
        }
        
        // Set the brand term on the product
        wp_set_object_terms($product_id, [$brand_term_id], 'pa_brand', false);
        
        // Create and set the brand attribute
        $brand_attr = new WC_Product_Attribute();
        $brand_attr->set_id($brand_attr_id);
        $brand_attr->set_name('pa_brand');
        
        $brand_term = get_term($brand_term_id);
        $brand_slug = $brand_term ? $brand_term->slug : sanitize_title($brand_name);
        $brand_attr->set_options([$brand_slug]);
        $brand_attr->set_visible(true);
        $brand_attr->set_variation(false);
        
        $attributes = $product->get_attributes();
        $attributes['pa_brand'] = $brand_attr;
        $product->set_attributes($attributes);
        $product->save();
        
        error_log('[IMPORTER] Brand attribute set successfully for product ' . $product_id);
        return true;
    }
    
    /**
     * Sync product with latest data from supplier
     */
    public static function sync_product($product_id) {
        $product = wc_get_product($product_id);
        if (!$product) {
            return ['success' => false, 'error' => 'Product not found'];
        }
        
        $supplier_id = get_post_meta($product_id, '_importify_supplier_id', true);
        if (empty($supplier_id)) {
            return ['success' => false, 'error' => 'Not an imported product'];
        }
        
        // Fetch latest product data from supplier
        if (!class_exists('Importify_Merchant_API_Client')) {
            return ['success' => false, 'error' => 'API client not available'];
        }
        
        $response = Importify_Merchant_API_Client::get_product($supplier_id);
        
        if (!$response['success']) {
            return ['success' => false, 'error' => $response['error']];
        }
        
        $product_data = $response['data'];
        $wc_data = $product_data['woocommerce'] ?? [];
        $meta_data = $product_data['importify_meta'] ?? [];
        
        // Check for changes
        $old_price_hash = get_post_meta($product_id, '_importify_price_hash', true);
        $old_stock_hash = get_post_meta($product_id, '_importify_stock_hash', true);
        
        $new_price_hash = $meta_data['sync_tracking']['price_hash'] ?? '';
        $new_stock_hash = $meta_data['sync_tracking']['stock_hash'] ?? '';
        
        $changes = [];
        
        // Price sync
        if ($old_price_hash !== $new_price_hash) {
            $changes[] = 'Price updated';
            
            $original_price = $wc_data['pricing']['original_price'] ?? 0;
            $markup = get_post_meta($product_id, '_importify_markup_percentage', true);
            $discount = get_post_meta($product_id, '_importify_discount_percentage', true);
            
            if ($markup) {
                $final_price = $original_price * (1 + $markup / 100);
            } elseif ($discount) {
                $final_price = $original_price * (1 - $discount / 100);
            } else {
                $final_price = $original_price;
            }
            
            $product->set_price($final_price);
            $product->set_regular_price($final_price);
            update_post_meta($product_id, '_importify_original_price', $original_price);
        }
        
        // Stock sync
        if ($old_stock_hash !== $new_stock_hash) {
            $changes[] = 'Stock updated';
            
            $enable_stock_sync = get_post_meta($product_id, '_importify_enable_stock_sync', true);
            if ($enable_stock_sync) {
                if ($product->is_type('variable') && !empty($wc_data['variants'])) {
                    // Sync variation stock
                    foreach ($wc_data['variants'] as $v) {
                        $vsku = $v['sku'] ?? '';
                        if (!empty($vsku)) {
                            $variation_id = wc_get_product_id_by_sku($vsku);
                            if ($variation_id) {
                                $variation = wc_get_product($variation_id);
                                if ($variation && $variation->is_type('variation') && $variation->get_parent_id() == $product_id) {
                                    if (isset($v['stock_quantity'])) {
                                        $vstock = intval($v['stock_quantity']);
                                        $variation->set_manage_stock(true);
                                        $variation->set_stock_quantity($vstock);
                                        $variation->set_stock_status($vstock > 0 ? 'instock' : 'outofstock');
                                        $variation->save();
                                    }
                                }
                            }
                        }
                    }
                } else {
                    $stock = $wc_data['stock_quantity'] ?? 0;
                    $product->set_stock_quantity($stock);
                    $product->set_stock_status($stock > 0 ? 'instock' : 'outofstock');
                }
            }
        }
        
        // Update hashes
        update_post_meta($product_id, '_importify_price_hash', $new_price_hash);
        update_post_meta($product_id, '_importify_stock_hash', $new_stock_hash);
        
        if (!empty($changes)) {
            $product->save();
        }
        
        return [
            'success' => true,
            'changes' => $changes,
            'message' => empty($changes) ? 'No changes detected' : 'Product updated: ' . implode(', ', $changes),
        ];
    }
    
    /**
     * Get imported products list
     */
    public static function get_imported_products($page = 1, $per_page = 20) {
        $args = [
            'post_type' => 'product',
            'meta_query' => [
                ['key' => '_importify_supplier_id', 'compare' => 'EXISTS']
            ],
            'posts_per_page' => $per_page,
            'paged' => $page,
            'orderby' => 'date',
            'order' => 'DESC',
        ];
        
        $query = new WP_Query($args);
        
        $products = [];
        foreach ($query->posts as $post) {
            $product = wc_get_product($post->ID);
            if (!$product) {
                continue;
            }
            
            // Get stock quantity - handle different product types
            $stock = self::get_product_total_stock($product);
            
            $products[] = [
                'id' => $product->get_id(),
                'name' => $product->get_name(),
                'sku' => $product->get_sku(),
                'price' => $product->get_price(),
                'stock' => $stock,
                'manage_stock' => $product->get_manage_stock(),
                'stock_status' => $product->get_stock_status(),
                'status' => $product->get_status(),
                'type' => $product->get_type(),
                'supplier_id' => get_post_meta($post->ID, '_importify_supplier_id', true),
            ];
        }
        
        return [
            'products' => $products,
            'total' => $query->found_posts,
            'pages' => $query->max_num_pages,
        ];
    }
    
    /**
     * Get total stock for a product (handles variable products)
     */
    private static function get_product_total_stock($product) {
        // For variable products, sum up variation stock
        if ($product->is_type('variable')) {
            $total_stock = 0;
            $variations = $product->get_available_variations();
            
            if (!empty($variations)) {
                foreach ($variations as $variation_data) {
                    $variation = wc_get_product($variation_data['variation_id']);
                    if ($variation) {
                        $var_stock = $variation->get_stock_quantity();
                        if ($var_stock !== null && $var_stock !== '') {
                            $total_stock += (int) $var_stock;
                        }
                    }
                }
                return $total_stock;
            }
            
            // If no variations have stock, check parent
            $parent_stock = $product->get_stock_quantity();
            if ($parent_stock !== null && $parent_stock !== '') {
                return (int) $parent_stock;
            }
            
            // Check stock status as fallback
            return $product->is_in_stock() ? 1 : 0;
        }
        
        // For simple products
        $stock = $product->get_stock_quantity();
        
        // If stock management is disabled, check stock status
        if ($stock === null || $stock === '') {
            if (!$product->get_manage_stock()) {
                // Stock management disabled - use stock status
                return $product->is_in_stock() ? 999 : 0; // 999 indicates "in stock" but unmanaged
            }
            return 0;
        }
        
        return (int) $stock;
    }
}
