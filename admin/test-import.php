<?php
if (PHP_SAPI !== 'cli' && !defined('ABSPATH')) {
    exit;
}

if (PHP_SAPI !== 'cli') {
    exit;
}
/**
 * Test Import Harness
 * Place this file in your plugin folder and run from CLI or web (ensure WP is bootstrapped).
 * Usage (CLI): php test-import.php /full/path/to/variable_product.json
 * Usage (web): visit /wp-content/plugins/importify_merchant/admin/test-import.php?file=/full/path/to/variable_product.json
 */

// Try to locate wp-load.php by walking up the directory tree
$dir = __DIR__;
$found = false;
$wp_load = null;
for ($i = 0; $i < 8; $i++) {
    $candidate = $dir . str_repeat('/..', $i) . '/wp-load.php';
    $candidate = realpath($candidate);
    if ($candidate && file_exists($candidate)) {
        $wp_load = $candidate;
        $found = true;
        break;
    }
}

if (!$found) {
    echo "Unable to find wp-load.php automatically. Please place this file inside a WordPress installation or pass JSON via query param.\n";
    // Continue without WP - cannot run importer
}

if ($wp_load) {
    require_once $wp_load;
}

if (PHP_SAPI !== 'cli' && !defined('ABSPATH')) {
    exit;
}

if (PHP_SAPI !== 'cli') {
    $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';
    if (!current_user_can('manage_woocommerce') || !wp_verify_nonce($nonce, 'importify_test_import')) {
        wp_die(esc_html__('You are not authorized to run this test.', 'productsync-merchant-for-importify'), '', array('response' => 403));
    }
}

// Allow input via CLI or query param
$json_path = null;
if (PHP_SAPI === 'cli') {
    $argv = $_SERVER['argv'];
    $json_path = isset($argv[1]) ? $argv[1] : null;
} else {
    $json_path = isset($_GET['file']) ? sanitize_text_field(wp_unslash($_GET['file'])) : null;
}

// Fallback to a JSON file shipped alongside the plugin, if any
if (empty($json_path)) {
    $default = realpath(__DIR__ . '/test-fixtures/variable_product.json');
    if ($default && file_exists($default)) {
        $json_path = $default;
    }
}

if (empty($json_path) || !file_exists($json_path)) {
    echo "JSON file not found. Provide path as first CLI arg or ?file=/full/path.json\n";
    exit(1);
}

$raw = file_get_contents($json_path);
$data = json_decode($raw, true);
if (!is_array($data) || empty($data['products'])) {
    echo "Invalid JSON format or no products key.\n";
    exit(1);
}

// Take the first product for testing
$product = $data['products'][0];
$wc = $product['woocommerce'] ?? [];
$meta = $product['importify_meta'] ?? [];

// Determine final_price from either shopify or woocommerce pricing
$final_price = null;
if (!empty($product['shopify']['pricing']['regular_price'])) {
    $final_price = floatval($product['shopify']['pricing']['regular_price']);
} elseif (!empty($wc['price'])) {
    $final_price = floatval($wc['price']);
} elseif (!empty($wc['pricing']['regular_price'])) {
    $final_price = floatval($wc['pricing']['regular_price']);
} else {
    $final_price = floatval($wc['stock_quantity'] ?? 0);
}

$enable_stock_sync = $meta['enable_stock_sync'] ?? ($wc['manage_stock'] ?? true);
$publish = false; // keep draft

// Ensure importer class is available
if (!class_exists('Importify_Merchant_Product_Importer')) {
    echo "Importer class not loaded. Make sure this file runs within WordPress and the plugin is active.\n";
    exit(1);
}

try {
    echo "Running importer on product: " . esc_html($wc['title'] ?? $wc['name'] ?? $wc['sku'] ?? 'unknown') . "\n";
    $result = Importify_Merchant_Product_Importer::import_product($product, $final_price, null, null, $enable_stock_sync, $publish);
    echo "Result:\n";
    echo esc_html( wp_json_encode($result, JSON_PRETTY_PRINT) ) . "\n";
} catch (Exception $e) {
    echo esc_html("Exception while importing: " . $e->getMessage()) . "\n";
    echo esc_html($e->getTraceAsString());
}

return 0;
