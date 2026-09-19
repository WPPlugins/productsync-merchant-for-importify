<?php
/**
 * Integration Verification for Product Import Flow
 * 
 * This file verifies that all components are properly integrated:
 * 1. S3 Supplier API Client
 * 2. Product Data Mapper
 * 3. WooCommerce REST API
 * 4. Product Importer
 * 5. SEO Manager
 * 6. AJAX Handlers
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function verify_product_import_integration() {
    $checks = [];
    
    // Check 1: S3 Supplier API Client
    $checks['S3 API Client'] = class_exists('Importify_S3_Supplier_API_Client');
    
    // Check 2: Product Data Mapper
    $checks['Product Data Mapper'] = class_exists('Importify_Product_Data_Mapper');
    
    // Check 3: WooCommerce REST API
    $checks['WC REST API'] = class_exists('Importify_WC_REST_API');
    
    // Check 4: Product Importer
    $checks['Product Importer'] = class_exists('Importify_Merchant_Product_Importer');
    
    // Check 5: SEO Manager
    $checks['SEO Manager'] = class_exists('Importify_SEO_Manager');
    
    // Check 6: AJAX Handlers
    $checks['AJAX Handlers'] = class_exists('Importify_Merchant_AJAX_Handlers');
    
    return $checks;
}

// Test data structure for validation
function get_integration_test_data() {
    return [
        'test_product' => [
            'woocommerce' => [
                'id' => 'test-001',
                'sku' => 'TEST-SKU-001',
                'title' => 'Test Product',
                'description' => 'Test description',
                'short_description' => 'Short desc',
                'product_type' => 'simple',
                'regular_price' => 99.99,
                'sale_price' => 79.99,
                'is_on_sale' => true,
                'currency' => 'USD',
                'stock_quantity' => 50,
                'brand' => 'Test Brand',
                'categories_detailed' => [
                    ['id' => 1, 'name' => 'Test Category', 'slug' => 'test-category', 'parent_id' => 0]
                ],
                'tags_detailed' => [
                    ['id' => 1, 'name' => 'test-tag', 'slug' => 'test-tag']
                ],
                'seo_product_title' => 'Test Product | Best Price',
                'seo_description' => 'Premium test product with excellent features',
                'seo_keyword' => 'test product',
                'seo_image_url' => 'https://example.com/image.jpg',
                'images' => ['https://example.com/image.jpg'],
            ],
            'supplier' => [
                'id' => 'supplier-001',
                'business_name' => 'Test Supplier',
                'platform' => 'woocommerce',
                'currency' => 'USD',
            ],
            'importify_meta' => [
                'supplier_id' => 'supplier-001',
                'supplier_name' => 'Test Supplier',
                'pricing_info' => [
                    'base_price' => 99.99,
                    'sale_price' => 79.99,
                    'currency' => 'USD',
                ],
                'stock_info' => [
                    'quantity' => 50,
                    'manage_stock' => true,
                    'status' => 'instock',
                ],
                'filtering_metadata' => [
                    'brand' => 'Test Brand',
                    'categories_detailed' => [
                        ['id' => 1, 'name' => 'Test Category', 'slug' => 'test-category']
                    ],
                    'tags_detailed' => [
                        ['id' => 1, 'name' => 'test-tag', 'slug' => 'test-tag']
                    ],
                ],
                'seo_data' => [
                    'title' => 'Test Product | Best Price',
                    'description' => 'Premium test product with excellent features',
                    'keyword' => 'test product',
                    'image' => 'https://example.com/image.jpg',
                ],
                'sync_tracking' => [
                    'product_hash' => md5('Test Product'),
                    'price_hash' => md5('99.99'),
                    'stock_hash' => md5('50'),
                ],
            ],
        ],
        'api_endpoint_format' => 'https://items.importify.co.za/{supplier_id}/products.json',
        'expected_response_keys' => ['products', 'supplier'],
        'product_data_keys' => ['woocommerce', 'supplier', 'importify_meta'],
        'seo_fields' => ['seo_product_title', 'seo_description', 'seo_keyword', 'seo_image_url'],
    ];
}

// Return test data for verification
return get_integration_test_data();
