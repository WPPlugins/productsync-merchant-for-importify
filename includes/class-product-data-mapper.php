<?php
/**
 * Product Data Mapper for Supplier API to WooCommerce
 * Maps supplier API product data to WooCommerce product structure
 */

if (!defined('ABSPATH')) {
    exit;
}

class Importify_Product_Data_Mapper {
    
    /**
     * Map supplier product data to WooCommerce import format
     * 
     * @param array $supplier_product The product data from supplier API
     * @param array $options Additional mapping options
     * @return array Mapped product data ready for WooCommerce import
     */
    public static function map_product_for_import($supplier_product, $options = []) {
        
        $wc_data = $supplier_product['woocommerce'] ?? $supplier_product;
        
        if (empty($wc_data)) {
            return null;
        }
        
        // Extract supplier metadata
        $supplier = $supplier_product['supplier'] ?? [];
        $supplier_id = $supplier['id'] ?? '';
        $supplier_currency = $supplier['currency'] ?? 'USD';
        
        // Build the complete product data structure for import
        $mapped_product = [
            'woocommerce' => [
                'id' => $wc_data['id'] ?? '',
                'sku' => $wc_data['sku'] ?? '',
                'title' => $wc_data['title'] ?? $wc_data['name'] ?? '',
                'name' => $wc_data['name'] ?? $wc_data['title'] ?? '',
                'type' => $wc_data['product_type'] ?? 'simple',
                'description' => $wc_data['description'] ?? '',
                'short_description' => $wc_data['short_description'] ?? '',
                'regular_price' => floatval($wc_data['regular_price'] ?? 0),
                'sale_price' => $wc_data['sale_price'] ? floatval($wc_data['sale_price']) : null,
                'is_on_sale' => $wc_data['is_on_sale'] ?? false,
                'currency' => $wc_data['currency'] ?? $supplier_currency,
                'currency_symbol' => $wc_data['currency_symbol'] ?? '',
                'weight' => $wc_data['weight'] ?? '',
                'weight_unit' => $wc_data['weight_unit'] ?? 'lbs',
                'width' => $wc_data['width'] ?? '',
                'height' => $wc_data['height'] ?? '',
                'length' => $wc_data['length'] ?? '',
                'dimensions' => $wc_data['dimensions'] ?? [],
                'virtual' => $wc_data['virtual'] ?? false,
                'downloadable' => $wc_data['downloadable'] ?? false,
                'manage_stock' => $wc_data['manage_stock'] ?? true,
                'stock_quantity' => intval($wc_data['stock_quantity'] ?? 0),
                'stock_status' => $wc_data['stock_status'] ?? 'instock',
                'backorders' => $wc_data['backorders'] ?? 'no',
                'low_stock_amount' => $wc_data['low_stock_amount'] ?? '',
                'tax_status' => $wc_data['tax_status'] ?? 'taxable',
                'tax_class' => $wc_data['tax_class'] ?? 'standard',
                'shipping_class' => $wc_data['shipping_class'] ?? [],
                'featured' => $wc_data['featured'] ?? false,
                'catalog_visibility' => $wc_data['catalog_visibility'] ?? 'visible',
                'reviews_allowed' => $wc_data['reviews_allowed'] ?? true,
                'purchase_note' => $wc_data['purchase_note'] ?? '',
                'menu_order' => intval($wc_data['menu_order'] ?? 0),
                'cost' => floatval($wc_data['cost'] ?? 0),
                'brand' => $wc_data['brand'] ?? '',
                'images' => $wc_data['images'] ?? [],
                'images_detailed' => $wc_data['images_detailed'] ?? [],
                'fallback_images' => $wc_data['fallback_images'] ?? [],
                'variants' => self::map_variants($wc_data['variants'] ?? []),
                'categories_detailed' => $wc_data['categories_detailed'] ?? [],
                'tags_detailed' => $wc_data['tags_detailed'] ?? [],
                'upsell_ids' => $wc_data['upsell_ids'] ?? [],
                'cross_sell_ids' => $wc_data['cross_sell_ids'] ?? [],
            ],
            'importify_meta' => [
                'supplier_id' => $supplier_id,
                'supplier_name' => $supplier['business_name'] ?? '',
                'supplier_platform' => $supplier['platform'] ?? 'woocommerce',
                'pricing_info' => [
                    'base_price' => floatval($wc_data['regular_price'] ?? 0),
                    'sale_price' => $wc_data['sale_price'] ? floatval($wc_data['sale_price']) : null,
                    'currency' => $wc_data['currency'] ?? $supplier_currency,
                    'is_on_sale' => $wc_data['is_on_sale'] ?? false,
                ],
                'stock_info' => [
                    'quantity' => intval($wc_data['stock_quantity'] ?? 0),
                    'manage_stock' => $wc_data['manage_stock'] ?? true,
                    'status' => $wc_data['stock_status'] ?? 'instock',
                ],
                'filtering_metadata' => [
                    'categories_detailed' => $wc_data['categories_detailed'] ?? [],
                    'tags_detailed' => $wc_data['tags_detailed'] ?? [],
                    'brand' => $wc_data['brand'] ?? '',
                ],
                'seo_data' => [
                    'title' => $wc_data['seo_product_title'] ?? $wc_data['title'] ?? '',
                    'description' => $wc_data['seo_description'] ?? $wc_data['short_description'] ?? '',
                    'keyword' => $wc_data['seo_keyword'] ?? '',
                    'image' => $wc_data['seo_image_url'] ?? '',
                ],
                'sync_tracking' => [
                    'product_hash' => self::calculate_product_hash($wc_data),
                    'price_hash' => self::calculate_price_hash($wc_data),
                    'stock_hash' => self::calculate_stock_hash($wc_data),
                    'synced_at' => current_time('mysql'),
                ],
                'supplier_product_id' => $wc_data['id'] ?? '',
                'enable_stock_sync' => $options['enable_stock_sync'] ?? true,
            ],
        ];
        
        return $mapped_product;
    }
    
    /**
     * Map product variants/options to standard format
     * 
     * @param array $variants The variants array from supplier API
     * @return array Mapped variants
     */
    private static function map_variants($variants) {
        
        if (empty($variants) || !is_array($variants)) {
            return [];
        }
        
        $mapped = [];
        
        foreach ($variants as $variant) {
            $mapped[] = [
                'id' => $variant['id'] ?? '',
                'sku' => $variant['sku'] ?? '',
                'title' => $variant['title'] ?? '',
                'price' => floatval($variant['price'] ?? 0),
                'regular_price' => floatval($variant['regular_price'] ?? $variant['price'] ?? 0),
                'sale_price' => $variant['sale_price'] ? floatval($variant['sale_price']) : null,
                'is_on_sale' => $variant['is_on_sale'] ?? false,
                'attributes' => $variant['attributes'] ?? [],
                'stock_quantity' => intval($variant['stock']['quantity'] ?? $variant['stock_quantity'] ?? 0),
                'manage_stock' => $variant['stock']['manage_stock'] ?? $variant['manage_stock'] ?? true,
                'stock_status' => $variant['stock']['stock_status'] ?? $variant['stock_status'] ?? 'instock',
                'weight' => $variant['weight'] ?? '',
                'weight_unit' => $variant['weight_unit'] ?? 'kg',
                'dimensions' => $variant['dimensions'] ?? [],
                'image' => $variant['image'] ?? '',
                's3_image' => $variant['s3_image'] ?? '',
                'fallback_image' => $variant['fallback_image'] ?? '',
                'low_stock_amount' => intval($variant['low_stock_amount'] ?? 0),
            ];
        }
        
        return $mapped;
    }
    
    /**
     * Calculate hash for product data (for change detection)
     * 
     * @param array $product Product data
     * @return string Hash of product data
     */
    private static function calculate_product_hash($product) {
        $hash_data = [
            'title' => $product['title'] ?? '',
            'description' => $product['description'] ?? '',
            'short_description' => $product['short_description'] ?? '',
        ];
        return md5(json_encode($hash_data));
    }
    
    /**
     * Calculate hash for pricing data (for change detection)
     * 
     * @param array $product Product data
     * @return string Hash of pricing data
     */
    private static function calculate_price_hash($product) {
        $hash_data = [
            'regular_price' => $product['regular_price'] ?? 0,
            'sale_price' => $product['sale_price'] ?? null,
            'is_on_sale' => $product['is_on_sale'] ?? false,
        ];
        return md5(json_encode($hash_data));
    }
    
    /**
     * Calculate hash for stock data (for change detection)
     * 
     * @param array $product Product data
     * @return string Hash of stock data
     */
    private static function calculate_stock_hash($product) {
        $hash_data = [
            'stock_quantity' => $product['stock_quantity'] ?? 0,
            'stock_status' => $product['stock_status'] ?? 'instock',
        ];
        return md5(json_encode($hash_data));
    }
    
    /**
     * Extract simple product data for basic products
     * 
     * @param array $supplier_product Supplier product data
     * @return array Simple product format
     */
    public static function extract_simple_product($supplier_product) {
        $wc_data = $supplier_product['woocommerce'] ?? $supplier_product;
        
        return [
            'title' => $wc_data['title'] ?? $wc_data['name'] ?? '',
            'sku' => $wc_data['sku'] ?? '',
            'description' => $wc_data['description'] ?? '',
            'short_description' => $wc_data['short_description'] ?? '',
            'regular_price' => floatval($wc_data['regular_price'] ?? 0),
            'sale_price' => $wc_data['sale_price'],
            'stock_quantity' => intval($wc_data['stock_quantity'] ?? 0),
        ];
    }
    
    /**
     * Extract variable product data for products with variants
     * 
     * @param array $supplier_product Supplier product data
     * @return array Variable product format
     */
    public static function extract_variable_product($supplier_product) {
        $wc_data = $supplier_product['woocommerce'] ?? $supplier_product;
        
        return [
            'title' => $wc_data['title'] ?? $wc_data['name'] ?? '',
            'sku' => $wc_data['sku'] ?? '',
            'description' => $wc_data['description'] ?? '',
            'short_description' => $wc_data['short_description'] ?? '',
            'variants' => self::map_variants($wc_data['variants'] ?? []),
        ];
    }
    
    /**
     * Validate product data has required fields
     * 
     * @param array $product Product data
     * @return array Array with 'valid' => bool and 'errors' => array
     */
    public static function validate_product($product) {
        $wc_data = $product['woocommerce'] ?? $product;
        $errors = [];
        
        if (empty($wc_data['title']) && empty($wc_data['name'])) {
            $errors[] = 'Product title/name is required';
        }
        
        if (empty($wc_data['sku'])) {
            $errors[] = 'Product SKU is required';
        }
        
        // Validate variants if variable product
        if (!empty($wc_data['variants'])) {
            foreach ($wc_data['variants'] as $idx => $variant) {
                if (empty($variant['sku'])) {
                    $errors[] = 'Variant ' . ($idx + 1) . ' is missing SKU';
                }
                if (empty($variant['attributes'])) {
                    $errors[] = 'Variant ' . ($idx + 1) . ' has no attributes';
                }
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }
}
