<?php
if (PHP_SAPI !== 'cli' && !defined('ABSPATH')) {
    exit;
}

if (PHP_SAPI !== 'cli') {
    exit;
}
/**
 * Test Import Dry-Run
 * Reads a JSON file and prints the product payload the importer would use.
 * Usage (CLI): php test-import-dryrun.php /full/path/to/variable_product.json
 */

if (PHP_SAPI !== 'cli' && !defined('ABSPATH')) {
    exit;
}

if (PHP_SAPI !== 'cli') {
    // Locate wp-load.php robustly by walking up the directory tree,
    // instead of assuming a fixed WordPress directory layout.
    $wp_load = null;
    $dir = __DIR__;
    for ($i = 0; $i < 8; $i++) {
        $candidate = realpath($dir . str_repeat('/..', $i) . '/wp-load.php');
        if ($candidate && file_exists($candidate)) {
            $wp_load = $candidate;
            break;
        }
    }

    if (!$wp_load) {
        wp_die(esc_html__('Unable to locate wp-load.php. This test file must run inside a WordPress installation.', 'productsync-merchant-for-importify'), '', array('response' => 500));
    }

    require_once $wp_load;

    $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';
    if (!current_user_can('manage_woocommerce') || !wp_verify_nonce($nonce, 'importify_test_import_dryrun')) {
        wp_die(esc_html__('You are not authorized to run this test.', 'productsync-merchant-for-importify'), '', array('response' => 403));
    }
}

$json_path = null;
if (PHP_SAPI === 'cli') {
    $argv = $_SERVER['argv'];
    $json_path = isset($argv[1]) ? $argv[1] : null;
} else {
    $json_path = isset($_GET['file']) ? sanitize_text_field(wp_unslash($_GET['file'])) : null;
}

if (empty($json_path)) {
    // Fall back to a JSON file shipped alongside the plugin, if any.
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

$product = $data['products'][0];
$wc = $product['woocommerce'] ?? [];
$meta = $product['importify_meta'] ?? [];

$final_price = null;
if (!empty($product['shopify']['pricing']['regular_price'])) {
    $final_price = floatval($product['shopify']['pricing']['regular_price']);
} elseif (!empty($wc['price'])) {
    $final_price = floatval($wc['price']);
} elseif (!empty($wc['pricing']['regular_price'])) {
    $final_price = floatval($wc['pricing']['regular_price']);
} else {
    $final_price = 0.0;
}

$payload = [
    'name' => $wc['title'] ?? $wc['name'] ?? '',
    'type' => (!empty($wc['variants']) && is_array($wc['variants'])) ? 'variable' : ($wc['type'] ?? 'simple'),
    'status' => 'draft',
    'sku' => $wc['sku'] ?? '',
    'description' => $wc['description'] ?? '',
    'short_description' => $wc['short_description'] ?? '',
    'regular_price' => (string) $final_price,
    'manage_stock' => $wc['manage_stock'] ?? true,
    'stock_quantity' => intval($wc['stock_quantity'] ?? 0),
    'images' => [],
    'categories' => [],
    'meta_data' => $wc['meta_data'] ?? [],
    'variants' => []
];

if (!empty($wc['images']) && is_array($wc['images'])) {
    foreach ($wc['images'] as $index => $img) {
        if (is_string($img)) {
            $payload['images'][] = ['src' => $img, 'alt' => $payload['name'], 'position' => $index];
        } elseif (is_array($img) && !empty($img['src'])) {
            $payload['images'][] = ['src' => $img['src'], 'alt' => $img['alt'] ?? '', 'position' => $index];
        }
    }
}

if (!empty($meta['filtering_metadata']['category'])) {
    $payload['categories'][] = ['id' => 'cat_0', 'name' => $meta['filtering_metadata']['category']];
}

if (!empty($wc['variants']) && is_array($wc['variants'])) {
    foreach ($wc['variants'] as $v) {
        $variant = [];
        $variant['id'] = $v['id'] ?? null;
        $variant['sku'] = $v['sku'] ?? null;
        $variant['price'] = $v['price'] ?? $final_price;
        $variant['stock_quantity'] = isset($v['stock_quantity']) ? intval($v['stock_quantity']) : null;
        $variant['attributes'] = [];
        if (!empty($v['attributes']) && is_array($v['attributes'])) {
            foreach ($v['attributes'] as $an => $av) {
                $variant['attributes'][$an] = $av;
            }
        }
        $payload['variants'][] = $variant;
    }
}

echo "Dry-run importer payload:\n";
echo wp_json_encode($payload, JSON_PRETTY_PRINT) . "\n";

exit(0);
