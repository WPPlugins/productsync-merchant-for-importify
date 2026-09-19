<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Helper functions for dynamic_pricing.php

/**
 * Create dynamic pricing tables if they don't exist
 */
function importify_merchant_create_dynamic_pricing_tables() {
    global $wpdb;
    
    $charset_collate = $wpdb->get_charset_collate();
    
    // Create dynamic pricing rules table
    $table_rules = $wpdb->prefix . 'dynamic_pricing_rules';
    $sql_rules = "CREATE TABLE $table_rules (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        rule_name VARCHAR(255) NOT NULL,
        sku VARCHAR(255),
        category_id BIGINT UNSIGNED,
        product_id BIGINT UNSIGNED,
        product_type VARCHAR(50) DEFAULT 'simple',
        original_price DECIMAL(10, 2),
        dynamic_price DECIMAL(10, 2),
        pricing_type VARCHAR(50) NOT NULL,
        adjustment_value DECIMAL(10, 2),
        schedule_type VARCHAR(50) NOT NULL,
        start_datetime DATETIME,
        end_datetime DATETIME,
        active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL,
        INDEX idx_sku (sku),
        INDEX idx_category_id (category_id),
        INDEX idx_product_id (product_id),
        INDEX idx_active (active),
        INDEX idx_created_at (created_at),
        INDEX idx_product_type (product_type)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql_rules);
    
    // Add missing columns to existing table if they don't exist
    $columns = $wpdb->get_results("SHOW COLUMNS FROM {$table_rules}");
    $column_names = wp_list_pluck($columns, 'Field');
    
    if (!in_array('product_id', $column_names)) {
        $wpdb->query("ALTER TABLE {$table_rules} ADD COLUMN product_id BIGINT UNSIGNED DEFAULT 0");
    }
    
    if (!in_array('product_type', $column_names)) {
        $wpdb->query("ALTER TABLE {$table_rules} ADD COLUMN product_type VARCHAR(50) DEFAULT 'simple'");
    }
    
    // Check and add indexes if they don't exist
    $indexes = $wpdb->get_results("SHOW INDEXES FROM {$table_rules}");
    $index_names = wp_list_pluck($indexes, 'Key_name');
    
    if (!in_array('idx_product_id', $index_names)) {
        $wpdb->query("ALTER TABLE {$table_rules} ADD INDEX idx_product_id (product_id)");
    }
    
    if (!in_array('idx_product_type', $index_names)) {
        $wpdb->query("ALTER TABLE {$table_rules} ADD INDEX idx_product_type (product_type)");
    }
    
    // Create table to track rule variations (for variable products)
    $table_variations = $wpdb->prefix . 'dynamic_pricing_rule_variations';
    $sql_variations = "CREATE TABLE $table_variations (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        rule_id BIGINT UNSIGNED NOT NULL,
        variation_id BIGINT UNSIGNED NOT NULL,
        variation_sku VARCHAR(255),
        variation_attributes LONGTEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_rule_variation (rule_id, variation_id),
        INDEX idx_rule_id (rule_id),
        INDEX idx_variation_id (variation_id)
    ) $charset_collate;";
    
    // Create dynamic price history table
    $table_history = $wpdb->prefix . 'dynamic_price_history';
    $sql_history = "CREATE TABLE $table_history (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        rule_id BIGINT UNSIGNED NOT NULL,
        product_id BIGINT UNSIGNED,
        variation_id BIGINT UNSIGNED,
        sku VARCHAR(255),
        applied_price DECIMAL(10, 2),
        original_price DECIMAL(10, 2),
        applied_at DATETIME NOT NULL,
        restored_at DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_rule_id (rule_id),
        INDEX idx_product_id (product_id),
        INDEX idx_variation_id (variation_id),
        INDEX idx_sku (sku),
        INDEX idx_applied_at (applied_at)
    ) $charset_collate;";
    
    dbDelta($sql_variations);
    dbDelta($sql_history);
    
    // Add missing columns to history table if they don't exist
    $history_columns = $wpdb->get_results("SHOW COLUMNS FROM {$table_history}");
    $history_column_names = wp_list_pluck($history_columns, 'Field');
    
    if (!in_array('product_id', $history_column_names)) {
        $wpdb->query("ALTER TABLE {$table_history} ADD COLUMN product_id BIGINT UNSIGNED DEFAULT 0");
    }
    
    if (!in_array('variation_id', $history_column_names)) {
        $wpdb->query("ALTER TABLE {$table_history} ADD COLUMN variation_id BIGINT UNSIGNED DEFAULT 0");
    }
    
    if (!in_array('original_price', $history_column_names)) {
        $wpdb->query("ALTER TABLE {$table_history} ADD COLUMN original_price DECIMAL(10, 2) DEFAULT 0");
    }
    
    // Check and add indexes if they don't exist
    $history_indexes = $wpdb->get_results("SHOW INDEXES FROM {$table_history}");
    $history_index_names = wp_list_pluck($history_indexes, 'Key_name');
    
    if (!in_array('idx_product_id', $history_index_names)) {
        $wpdb->query("ALTER TABLE {$table_history} ADD INDEX idx_product_id (product_id)");
    }
    
    if (!in_array('idx_variation_id', $history_index_names)) {
        $wpdb->query("ALTER TABLE {$table_history} ADD INDEX idx_variation_id (variation_id)");
    }
}

/**
 * Get variation attributes in human-readable format
 */
function get_variation_attributes_display($variation_id) {
    $variation = wc_get_product($variation_id);
    if (!$variation || !is_a($variation, 'WC_Product_Variation')) {
        return '';
    }
    
    $attributes = $variation->get_attributes();
    $display = [];
    
    foreach ($attributes as $name => $value) {
        // Remove 'attribute_' prefix if present
        $label = str_replace('attribute_', '', $name);
        $label = str_replace('-', ' ', $label);
        $label = ucwords($label);
        $display[] = $label . ': ' . ucfirst($value);
    }
    
    return implode(', ', $display);
}

/**
 * Get all variations for a variable product
 */
function get_product_variations($product_id) {
    $product = wc_get_product($product_id);
    
    if (!$product || !$product->is_type('variable')) {
        return [];
    }
    
    $variations = $product->get_children();
    $variations_data = [];
    
    foreach ($variations as $variation_id) {
        $variation = wc_get_product($variation_id);
        if ($variation) {
            $variations_data[] = [
                'id' => $variation_id,
                'sku' => $variation->get_sku(),
                'price' => $variation->get_regular_price(),
                'attributes' => get_variation_attributes_display($variation_id),
                'stock' => $variation->get_stock_quantity(),
            ];
        }
    }
    
    return $variations_data;
}

function importify_merchant_handle_add_rule($wpdb, $table_rules) {
    check_admin_referer('dynamic_pricing_action', 'dp_nonce');
    
    $rule_name = sanitize_text_field($_POST['rule_name']);
    $apply_to = sanitize_text_field($_POST['apply_to']);
    $sku = $apply_to === 'sku' ? sanitize_text_field($_POST['sku']) : '';
    $category_id = $apply_to === 'category' ? intval($_POST['category_id']) : 0;
    $pricing_type = sanitize_text_field($_POST['pricing_type']);
    $schedule_type = sanitize_text_field($_POST['schedule_type']);
    
    // Calculate dynamic price
    $dynamic_price = 0;
    $adjustment_value = 0;
    
    if ($pricing_type === 'fixed') {
        $dynamic_price = floatval($_POST['dynamic_price']);
    } else {
        $adjustment_value = floatval($_POST['percentage_value']);
    }
    
    // Get original price and product info
    $original_price = 0;
    $product_id = 0;
    $product_type = 'simple';
    $variations_selected = [];
    
    if ($sku) {
        $product_id = wc_get_product_id_by_sku($sku);
        if ($product_id) {
            $product = wc_get_product($product_id);
            $original_price = $product->get_regular_price();
            $product_type = $product->get_type();
            
            // Handle variable products - get selected variations
            if ($product->is_type('variable')) {
                if (isset($_POST['variations']) && is_array($_POST['variations'])) {
                    $variations_selected = array_map('intval', $_POST['variations']);
                } else {
                    // If no specific variations selected, apply to all
                    $variations_selected = $product->get_children();
                }
            }
        }
    }
    
    // Set schedule
    $start_datetime = null;
    $end_datetime = null;
    
    if ($schedule_type === 'custom') {
        $start_datetime = sanitize_text_field($_POST['start_datetime']);
        $end_datetime = sanitize_text_field($_POST['end_datetime']);
    } else {
        // Calculate based on schedule type
        $start_datetime = current_time('mysql');
        $end_datetime = calculate_end_datetime($schedule_type);
    }
    
    // Insert rule
    $wpdb->insert($table_rules, [
        'rule_name' => $rule_name,
        'sku' => $sku,
        'category_id' => $category_id,
        'product_id' => $product_id,
        'product_type' => $product_type,
        'original_price' => $original_price,
        'dynamic_price' => $dynamic_price,
        'pricing_type' => $pricing_type,
        'adjustment_value' => $adjustment_value,
        'schedule_type' => $schedule_type,
        'start_datetime' => $start_datetime,
        'end_datetime' => $end_datetime,
        'active' => 1,
        'created_at' => current_time('mysql')
    ]);
    
    $rule_id = $wpdb->insert_id;
    
    // Handle variations for variable products
    if (!empty($variations_selected)) {
        $table_variations = $wpdb->prefix . 'dynamic_pricing_rule_variations';
        
        foreach ($variations_selected as $variation_id) {
            $variation = wc_get_product($variation_id);
            if ($variation) {
                $variation_attributes = get_variation_attributes_display($variation_id);
                
                $wpdb->insert($table_variations, [
                    'rule_id' => $rule_id,
                    'variation_id' => $variation_id,
                    'variation_sku' => $variation->get_sku(),
                    'variation_attributes' => $variation_attributes,
                ]);
            }
        }
    }
    
    // Apply the rule immediately
    apply_dynamic_price_rule_with_variations($rule_id);
    
    add_settings_error('dynamic_pricing', 'rule_added', 'Rule added successfully!', 'success');
}

/**
 * Handle toggling rule active/inactive
 */
function importify_merchant_handle_toggle_rule($wpdb, $table_rules) {
    check_admin_referer('dynamic_pricing_action', 'dp_nonce');
    
    $rule_id = intval($_POST['rule_id']);
    $rule = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_rules} WHERE id = %d", $rule_id));
    
    if ($rule) {
        $new_active = $rule->active ? 0 : 1;
        $wpdb->update($table_rules, ['active' => $new_active], ['id' => $rule_id]);
        
        add_settings_error('dynamic_pricing', 'rule_toggled', 'Rule ' . ($new_active ? 'activated' : 'deactivated') . ' successfully!', 'success');
    }
}

/**
 * Restore original prices from price history
 */
function handle_restore_prices($wpdb, $table_rules, $table_history) {
    check_admin_referer('dynamic_pricing_action', 'dp_nonce');
    
    // Find all expired rules and restore their prices
    $expired_rules = $wpdb->get_results($wpdb->prepare(
        "SELECT id FROM {$table_rules} WHERE active = 1 AND end_datetime < %s",
        current_time('mysql')
    ));
    
    $restored_count = 0;
    
    foreach ($expired_rules as $rule_row) {
        // Get all unrestored price changes for this rule
        $unrestored = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table_history} WHERE rule_id = %d AND restored_at IS NULL",
            $rule_row->id
        ));
        
        foreach ($unrestored as $change) {
            // Restore product/variation to original price
            if ($change->variation_id) {
                $variation = wc_get_product($change->variation_id);
                if ($variation) {
                    $variation->set_regular_price($change->original_price);
                    $variation->save();
                }
            } else {
                $product = wc_get_product($change->product_id);
                if ($product) {
                    $product->set_regular_price($change->original_price);
                    $product->save();
                }
            }
            
            // Mark as restored in history
            $wpdb->update($table_history, 
                ['restored_at' => current_time('mysql')],
                ['id' => $change->id]
            );
            
            $restored_count++;
        }
        
        // Deactivate the rule
        $wpdb->update($table_rules, ['active' => 0], ['id' => $rule_row->id]);
    }
    
    add_settings_error('dynamic_pricing', 'prices_restored', 'Restored prices for ' . $restored_count . ' product(s)!', 'success');
}

/**
 * Restore original prices for a specific rule
 */
function restore_products_for_rule($rule) {
    global $wpdb;
    
    $table_history = $wpdb->prefix . 'dynamic_price_history';
    
    // Get all unrestored price changes for this rule
    $unrestored = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$table_history} WHERE rule_id = %d AND restored_at IS NULL",
        $rule->id
    ));
    
    foreach ($unrestored as $change) {
        // Restore product/variation to original price
        if ($change->variation_id) {
            $variation = wc_get_product($change->variation_id);
            if ($variation) {
                $variation->set_regular_price($change->original_price);
                $variation->save();
            }
        } else {
            $product = wc_get_product($change->product_id);
            if ($product) {
                $product->set_regular_price($change->original_price);
                $product->save();
            }
        }
        
        // Mark as restored in history
        $wpdb->update($table_history, 
            ['restored_at' => current_time('mysql')],
            ['id' => $change->id]
        );
    }
}

/**
 * Apply dynamic pricing rule to products and variations
 */
function apply_dynamic_price_rule_with_variations($rule_id) {
    global $wpdb;
    
    $table_rules = $wpdb->prefix . 'dynamic_pricing_rules';
    $table_variations = $wpdb->prefix . 'dynamic_pricing_rule_variations';
    $table_history = $wpdb->prefix . 'dynamic_price_history';
    
    $rule = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_rules} WHERE id = %d", $rule_id));
    
    if (!$rule) {
        return;
    }
    
    // Handle variable product variations
    if ($rule->product_type === 'variable' && !empty($rule->product_id)) {
        $variations = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM {$table_variations} WHERE rule_id = %d", $rule_id)
        );
        
        foreach ($variations as $var_row) {
            $variation = wc_get_product($var_row->variation_id);
            if ($variation) {
                $base_price = $variation->get_regular_price();
                $calculated_price = calculate_product_price($rule, $base_price);
                
                // Update variation price
                $variation->set_regular_price($calculated_price);
                $variation->save();
                
                // Log this change
                $wpdb->insert($table_history, [
                    'rule_id' => $rule_id,
                    'product_id' => $rule->product_id,
                    'variation_id' => $var_row->variation_id,
                    'sku' => $var_row->variation_sku,
                    'applied_price' => $calculated_price,
                    'original_price' => $base_price,
                    'applied_at' => current_time('mysql'),
                ]);
            }
        }
    } elseif ($rule->sku) {
        // Handle simple products by SKU
        $product_id = wc_get_product_id_by_sku($rule->sku);
        if ($product_id) {
            $product = wc_get_product($product_id);
            $base_price = $product->get_regular_price();
            $calculated_price = calculate_product_price($rule, $base_price);
            
            // Update product price
            $product->set_regular_price($calculated_price);
            $product->save();
            
            // Log this change
            $wpdb->insert($table_history, [
                'rule_id' => $rule_id,
                'product_id' => $product_id,
                'sku' => $rule->sku,
                'applied_price' => $calculated_price,
                'original_price' => $base_price,
                'applied_at' => current_time('mysql'),
            ]);
        }
    } elseif ($rule->category_id) {
        // Handle category-based rules
        $batch_size = 200;
        $offset = 0;
        
        while (true) {
            $args = [
                'post_type' => 'product',
                'tax_query' => [
                    [
                        'taxonomy' => 'product_cat',
                        'field' => 'term_id',
                        'terms' => $rule->category_id,
                    ]
                ],
                'posts_per_page' => $batch_size,
                'offset' => $offset,
            ];
            
            $products = get_posts($args);
            
            if (empty($products)) {
                break;
            }
            
            foreach ($products as $post) {
            $product = wc_get_product($post->ID);
            
            if ($product->is_type('variable')) {
                // Apply to all variations
                foreach ($product->get_children() as $variation_id) {
                    $variation = wc_get_product($variation_id);
                    $base_price = $variation->get_regular_price();
                    $calculated_price = calculate_product_price($rule, $base_price);
                    
                    $variation->set_regular_price($calculated_price);
                    $variation->save();
                    
                    $wpdb->insert($table_history, [
                        'rule_id' => $rule_id,
                        'product_id' => $post->ID,
                        'variation_id' => $variation_id,
                        'sku' => $variation->get_sku(),
                        'applied_price' => $calculated_price,
                        'original_price' => $base_price,
                        'applied_at' => current_time('mysql'),
                    ]);
                }
            } else {
                // Apply to simple product
                $base_price = $product->get_regular_price();
                $calculated_price = calculate_product_price($rule, $base_price);
                
                $product->set_regular_price($calculated_price);
                $product->save();
                
                $wpdb->insert($table_history, [
                    'rule_id' => $rule_id,
                    'product_id' => $post->ID,
                    'sku' => $product->get_sku(),
                    'applied_price' => $calculated_price,
                    'original_price' => $base_price,
                    'applied_at' => current_time('mysql'),
                ]);
            }
            }
            
            $offset += $batch_size;
        }
    } else {
        // Handle all-products rules
        $batch_size = 200;
        $offset = 0;
        
        while (true) {
            $args = [
                'post_type' => 'product',
                'posts_per_page' => $batch_size,
                'offset' => $offset,
            ];
            
            $products = get_posts($args);
            
            if (empty($products)) {
                break;
            }
            
            foreach ($products as $post) {
            $product = wc_get_product($post->ID);
            
            if ($product && $product->is_type('variable')) {
                foreach ($product->get_children() as $variation_id) {
                    $variation = wc_get_product($variation_id);
                    if (!$variation) {
                        continue;
                    }
                    
                    $base_price = $variation->get_regular_price();
                    $calculated_price = calculate_product_price($rule, $base_price);
                    
                    $variation->set_regular_price($calculated_price);
                    $variation->save();
                    
                    $wpdb->insert($table_history, [
                        'rule_id' => $rule_id,
                        'product_id' => $post->ID,
                        'variation_id' => $variation_id,
                        'sku' => $variation->get_sku(),
                        'applied_price' => $calculated_price,
                        'original_price' => $base_price,
                        'applied_at' => current_time('mysql'),
                    ]);
                }
            } elseif ($product) {
                $base_price = $product->get_regular_price();
                $calculated_price = calculate_product_price($rule, $base_price);
                
                $product->set_regular_price($calculated_price);
                $product->save();
                
                $wpdb->insert($table_history, [
                    'rule_id' => $rule_id,
                    'product_id' => $post->ID,
                    'sku' => $product->get_sku(),
                    'applied_price' => $calculated_price,
                    'original_price' => $base_price,
                    'applied_at' => current_time('mysql'),
                ]);
            }
            }
            
            $offset += $batch_size;
        }
    }
}

/**
 * Calculate price based on rule
 */
function calculate_product_price($rule, $base_price) {
    if ($rule->pricing_type === 'fixed') {
        return $rule->dynamic_price;
    } elseif ($rule->pricing_type === 'percentage') {
        return $base_price * (1 - ($rule->adjustment_value / 100));
    } elseif ($rule->pricing_type === 'increase_percentage') {
        return $base_price * (1 + ($rule->adjustment_value / 100));
    }
    
    return $base_price;
}

function handle_delete_rule($wpdb, $table_rules) {
    check_admin_referer('dynamic_pricing_action', 'dp_nonce');
    
    $rule_id = intval($_POST['rule_id']);
    $rule = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_rules} WHERE id = %d", $rule_id));
    
    if ($rule) {
        // Restore original prices before deleting
        restore_products_for_rule($rule);
        
        // Delete the rule
        $wpdb->delete($table_rules, ['id' => $rule_id]);
        
        add_settings_error('dynamic_pricing', 'rule_deleted', 'Rule deleted successfully!', 'success');
    }
}

function handle_sync_products($wpdb, $table_rules) {
    check_admin_referer('dynamic_pricing_action', 'dp_nonce');
    
    // Get all active rules
    $rules = $wpdb->get_results("SELECT * FROM {$table_rules} WHERE active = 1");
    $updated_count = 0;
    
    foreach ($rules as $rule) {
        // Check if SKU still exists and price hasn't changed
        if ($rule->sku) {
            $product_id = wc_get_product_id_by_sku($rule->sku);
            if ($product_id) {
                $product = wc_get_product($product_id);
                $current_price = $product->get_regular_price();
                
                // Update if price changed
                if ($current_price != $rule->original_price) {
                    $wpdb->update($table_rules, 
                        ['original_price' => $current_price],
                        ['id' => $rule->id]
                    );
                    
                    // Re-apply rule with new base price
                    apply_dynamic_price_rule_with_variations($rule->id);
                    $updated_count++;
                }
            }
        } elseif ($rule->category_id) {
            // Sync category-based rules
            apply_dynamic_price_rule_with_variations($rule->id);
            $updated_count++;
        }
    }
    
    add_settings_error('dynamic_pricing', 'products_synced', 'Synced ' . $updated_count . ' pricing rule(s)!', 'success');
}

function calculate_end_datetime($schedule_type) {
    $current = current_time('timestamp');
    
    switch ($schedule_type) {
        case 'hourly':
            return date('Y-m-d H:i:s', $current + HOUR_IN_SECONDS);
        case 'daily':
            return date('Y-m-d H:i:s', $current + DAY_IN_SECONDS);
        case 'weekly':
            return date('Y-m-d H:i:s', $current + WEEK_IN_SECONDS);
        case 'monthly':
            return date('Y-m-d H:i:s', strtotime('+1 month', $current));
        default:
            return null;
    }
}

/**
 * Handle manual reverse pricing for a specific rule
 * This allows merchants to manually revert prices back to original
 */
function handle_reverse_rule($wpdb, $table_rules, $table_history) {
    check_admin_referer('dynamic_pricing_action', 'dp_nonce');
    
    $rule_id = intval($_POST['rule_id']);
    $rule = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_rules} WHERE id = %d", $rule_id));
    
    if (!$rule) {
        add_settings_error('dynamic_pricing', 'rule_not_found', 'Rule not found!', 'error');
        return;
    }
    
    // Get all unrestored price changes for this rule
    $unrestored = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$table_history} WHERE rule_id = %d AND restored_at IS NULL",
        $rule_id
    ));
    
    $restored_count = 0;
    
    foreach ($unrestored as $change) {
        $restored = false;
        
        // Restore product/variation to original price
        if ($change->variation_id) {
            $variation = wc_get_product($change->variation_id);
            if ($variation) {
                $variation->set_regular_price($change->original_price);
                $variation->save();
                $restored = true;
            }
        } elseif ($change->product_id) {
            $product = wc_get_product($change->product_id);
            if ($product) {
                $product->set_regular_price($change->original_price);
                $product->save();
                $restored = true;
            }
        }
        
        if ($restored) {
            // Mark as restored in history
            $wpdb->update($table_history, 
                ['restored_at' => current_time('mysql')],
                ['id' => $change->id]
            );
            $restored_count++;
        }
    }
    
    // Deactivate the rule after reversing
    $wpdb->update($table_rules, ['active' => 0], ['id' => $rule_id]);
    
    if ($restored_count > 0) {
        add_settings_error('dynamic_pricing', 'prices_reversed', 
            'Successfully reversed prices for ' . $restored_count . ' product(s). Rule has been deactivated.', 'success');
    } else {
        add_settings_error('dynamic_pricing', 'no_prices_to_reverse', 
            'No prices to reverse for this rule (may have already been restored).', 'info');
    }
}

/**
 * Check for expired rules and automatically restore original prices
 * This should be called on page load or via cron
 */
function check_and_restore_expired_rules() {
    global $wpdb;
    
    $table_rules = $wpdb->prefix . 'dynamic_pricing_rules';
    $table_history = $wpdb->prefix . 'dynamic_price_history';
    
    // Find all active rules that have expired
    $expired_rules = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$table_rules} WHERE active = 1 AND end_datetime IS NOT NULL AND end_datetime < %s",
        current_time('mysql')
    ));
    
    $total_restored = 0;
    
    foreach ($expired_rules as $rule) {
        // Get all unrestored price changes for this rule
        $unrestored = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table_history} WHERE rule_id = %d AND restored_at IS NULL",
            $rule->id
        ));
        
        foreach ($unrestored as $change) {
            $restored = false;
            
            // Restore product/variation to original price
            if ($change->variation_id) {
                $variation = wc_get_product($change->variation_id);
                if ($variation) {
                    $variation->set_regular_price($change->original_price);
                    $variation->save();
                    $restored = true;
                }
            } elseif ($change->product_id) {
                $product = wc_get_product($change->product_id);
                if ($product) {
                    $product->set_regular_price($change->original_price);
                    $product->save();
                    $restored = true;
                }
            }
            
            if ($restored) {
                // Mark as restored in history
                $wpdb->update($table_history, 
                    ['restored_at' => current_time('mysql')],
                    ['id' => $change->id]
                );
                $total_restored++;
            }
        }
        
        // Deactivate the expired rule
        $wpdb->update($table_rules, ['active' => 0], ['id' => $rule->id]);
    }
    
    return [
        'expired_rules_count' => count($expired_rules),
        'restored_products_count' => $total_restored
    ];
}

/**
 * Register cron hook for automatic price restoration 
 */
function register_dynamic_pricing_cron() {
    if (!wp_next_scheduled('importify_check_expired_pricing_rules')) {
        wp_schedule_event(time(), 'hourly', 'importify_check_expired_pricing_rules');
    }
}

/**
 * Cron callback to check and restore expired rules
 */
function cron_check_expired_rules() {
    check_and_restore_expired_rules();
}

// Hook the cron event
add_action('importify_check_expired_pricing_rules', 'cron_check_expired_rules');

// Schedule cron on plugin load
add_action('init', 'register_dynamic_pricing_cron');
