<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Quick diagnostic script to check multi-supplier setup
 * Copy this to your WordPress root and access it in browser
 */

// Load WordPress
// Locate wp-load.php robustly relative to this plugin file instead of
// relying on the current working directory or a fixed directory layout.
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
    // Not inside a WordPress installation - nothing to diagnose.
    exit;
}

require_once $wp_load;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Check if user is logged in
if (!is_user_logged_in()) {
    die('Please log in to WordPress first.');
}

// Check permissions
if (!current_user_can('manage_woocommerce')) {
    die('You do not have permission to access this.');
}

global $wpdb;

echo '<h1>Importify Multi-Supplier Diagnostics</h1>';


// 1. Check table exists
echo '<h2>1. Database Table Check</h2>';
$table_name = $wpdb->prefix . 'importify_suppliers';
$table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'");

if ($table_exists) {
    echo '<p class="success">✓ Table <code>' . esc_html($table_name) . '</code> EXISTS</p>';

    // Check table structure
    $columns = $wpdb->get_results("DESCRIBE $table_name");
    echo '<p>Table columns:</p><ul>';
    foreach ($columns as $col) {
        echo '<li><code>' . esc_html($col->Field) . '</code> (' . esc_html($col->Type) . ')</li>';
    }
    echo '</ul>';
} else {
    echo '<p class="error">✗ Table <code>' . esc_html($table_name) . '</code> DOES NOT EXIST</p>';
    echo '<p class="info">Try reactivating the plugin to create the table.</p>';
}

echo '<hr>';

// 2. Check suppliers in database
echo '<h2>2. Suppliers in Database</h2>';
$suppliers = $wpdb->get_results("SELECT * FROM $table_name");

if (empty($suppliers)) {
    echo '<p class="error">✗ NO suppliers found in database</p>';
    echo '<p class="info">Go to Importify > Settings and add at least one supplier.</p>';
} else {
    echo '<p class="success">✓ Found ' . count($suppliers) . ' supplier(s)</p>';
    echo '<table border="1" cellpadding="10" style="border-collapse: collapse;">';
    echo '<tr><th>ID</th><th>Supplier Name</th><th>API Endpoint</th><th>Active</th><th>Created</th></tr>';
    foreach ($suppliers as $supplier) {
        echo '<tr>';
        echo '<td><code>' . esc_html($supplier->supplier_id) . '</code></td>';
        echo '<td>' . esc_html($supplier->supplier_name) . '</td>';
        echo '<td><code>' . esc_html($supplier->api_endpoint) . '</code></td>';
        echo '<td>' . ($supplier->is_active ? 'Yes' : 'No') . '</td>';
        echo '<td>' . esc_html($supplier->created_at) . '</td>';
        echo '</tr>';
    }
    echo '</table>';
}

echo '<hr>';

// 3. Test API connectivity
echo '<h2>3. API Connectivity Test</h2>';
if (!empty($suppliers)) {
    foreach ($suppliers as $supplier) {
        if (!$supplier->is_active) continue;

        echo '<p><strong>Testing: ' . esc_html($supplier->supplier_name) . '</strong></p>';

        $response = wp_remote_get(
            trailingslashit($supplier->api_endpoint),
            [
                'headers' => [
                    'Authorization' => 'Token ' . $supplier->merchant_api_token,
                    'Content-Type' => 'application/json'
                ],
                'timeout' => 30
            ]
        );

        if (is_wp_error($response)) {
            echo '<p class="error">✗ Error: ' . esc_html($response->get_error_message()) . '</p>';
        } else {
            $status = wp_remote_retrieve_response_code($response);
            echo '<p><strong>HTTP Status:</strong> <code>' . esc_html($status) . '</code></p>';

            if ($status === 200) {
                echo '<p class="success">✓ API is responding with 200 OK</p>';

                $body = json_decode(wp_remote_retrieve_body($response), true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    echo '<p class="success">✓ Response is valid JSON</p>';

                    // Check for products
                    if (isset($body['products'])) {
                        echo '<p class="success">✓ Has <strong>products</strong> key: ' . count($body['products']) . ' items</p>';
                    } elseif (isset($body['results'])) {
                        echo '<p class="success">✓ Has <strong>results</strong> key: ' . count($body['results']) . ' items</p>';
                    } else {
                        echo '<p class="error">✗ Response has no "products" or "results" key</p>';
                        echo '<p>Response keys: ' . esc_html(implode(', ', array_keys($body))) . '</p>';
                    }
                } else {
                    echo '<p class="error">✗ Response is not valid JSON: ' . esc_html(json_last_error_msg()) . '</p>';
                }
            } elseif ($status === 403) {
                echo '<p class="error">✗ HTTP 403 Forbidden - Check your API token</p>';
            } elseif ($status === 404) {
                echo '<p class="error">✗ HTTP 404 Not Found - Check your API endpoint URL</p>';
            } else {
                echo '<p class="error">✗ HTTP ' . esc_html($status) . ' - Unexpected error</p>';
            }
        }

        echo '<hr>';
    }
} else {
    echo '<p class="error">✗ No suppliers configured to test</p>';
}

// 4. Check class methods
echo '<h2>4. Class Methods Check</h2>';
$methods_ok = true;

if (!class_exists('Importify_Merchant_Settings')) {
    echo '<p class="error">✗ Importify_Merchant_Settings class NOT found</p>';
    $methods_ok = false;
} else {
    echo '<p class="success">✓ Importify_Merchant_Settings class found</p>';

    if (!method_exists('Importify_Merchant_Settings', 'get_all_suppliers')) {
        echo '<p class="error">✗ get_all_suppliers() method NOT found</p>';
        $methods_ok = false;
    } else {
        echo '<p class="success">✓ get_all_suppliers() method exists</p>';
    }
}

// 5. Check error log
echo '<h2>5. Recent Errors (debug.log)</h2>';
$debug_log = WP_CONTENT_DIR . '/debug.log';
if (file_exists($debug_log)) {
    $lines = file($debug_log);
    $importify_lines = array_filter($lines, function($line) {
        return strpos($line, 'Importify') !== false;
    });

    if (empty($importify_lines)) {
        echo '<p class="info">No Importify errors in debug.log</p>';
    } else {
        echo '<p class="info">Last 10 Importify messages:</p>';
        echo '<pre style="background: #f5f5f5; padding: 10px; overflow: auto;">';
        $recent = array_slice($importify_lines, -10);
        foreach ($recent as $line) {
            echo esc_html($line);
        }
        echo '</pre>';
    }
} else {
    echo '<p class="error">No debug.log found. Enable debugging in wp-config.php:</p>';
    echo '<pre>define("WP_DEBUG", true);
define("WP_DEBUG_LOG", true);</pre>';
}

echo '<hr>';
echo '<p><strong>What to do next:</strong></p>';
echo '<ol>';
if (!$table_exists) {
    echo '<li>Reactivate plugin to create table</li>';
} elseif (empty($suppliers)) {
    echo '<li>Add a supplier in Importify > Settings</li>';
} else {
    echo '<li>Go to Importify > Products</li>';
    echo '<li>Click "Refresh Products"</li>';
    echo '<li>Check this page again for any API errors in debug.log</li>';
}
echo '</ol>';
?>
