jQuery(document).ready(function($) {
    const nonce = $('[name="nonce"]').val();
    const accountToken = '<?php echo esc_js($merchant_settings['account_api_token'] ?? ''); ?>';
    const apiUrl = importifyMerchant.apiUrl;
    
    // Save merchant settings
    $('#merchant-settings-form').on('submit', function(e) {
        e.preventDefault();
        
        var $btn = $('#save-merchant-btn');
        var accountToken = $('#account_api_token').val();
        var apiUrl = importifyMerchant.apiUrl;
        
        if (!accountToken.trim()) {
            alert('<?php echo esc_js(__('Account API Token is required', 'productsync-merchant-for-importify')); ?>');
            return;
        }
        
        $btn.prop('disabled', true).text('<?php _e('Validating...', 'productsync-merchant-for-importify'); ?>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'importify_save_merchant_settings',
                nonce: nonce,
                account_api_token: accountToken,
                api_url: apiUrl,
            },
            success: function(response) {
                if (response.success) {
                    alert('<?php echo esc_js(__('Settings saved successfully!', 'productsync-merchant-for-importify')); ?>');
                    $btn.prop('disabled', false).text('<?php _e('Save Account Settings', 'productsync-merchant-for-importify'); ?>');
                    location.reload();
                } else {
                    alert('<?php _e('Validation failed:', 'productsync-merchant-for-importify'); ?> ' + response.data);
                    $btn.prop('disabled', false).text('<?php _e('Save Account Settings', 'productsync-merchant-for-importify'); ?>');
                }
            },
            error: function() {
                alert('<?php _e('Connection error', 'productsync-merchant-for-importify'); ?>');
                $btn.prop('disabled', false).text('<?php _e('Save Account Settings', 'productsync-merchant-for-importify'); ?>');
            }
        });
    });
    
    // Open add supplier modal
    $('#add-supplier-btn').on('click', function() {
        $('#modal-action').val('add');
        $('#modal-title').text('<?php _e('Add New Supplier', 'productsync-merchant-for-importify'); ?>');
        $('#supplier-form')[0].reset();
        $('#modal-supplier-id').prop('readonly', false);
        $('#save-supplier-btn').text('<?php _e('Add Supplier', 'productsync-merchant-for-importify'); ?>');
        $('#supplier-modal').addClass('show');
    });
    
    // Close modal
    $('.modal-close, #cancel-supplier-btn').on('click', function() {
        $('#supplier-modal').removeClass('show');
    });
    
    // Edit supplier
    $('.edit-supplier-btn').on('click', function() {
        var supplierId = $(this).data('supplier-id');
        var $row = $(this).closest('tr');
        var supplierName = $row.find('td:first').text();
        
        $('#modal-action').val('update');
        $('#modal-title').text('<?php _e('Edit Supplier', 'productsync-merchant-for-importify'); ?>');
        $('#modal_supplier_name').val(supplierName);
        $('#modal_supplier_id').val(supplierId).prop('readonly', true);
        $('#save-supplier-btn').text('<?php _e('Update Supplier', 'productsync-merchant-for-importify'); ?>');
        
        $('#supplier-modal').addClass('show');
    });
    
    // Delete supplier
    $('.delete-supplier-btn').on('click', function() {
        if (!confirm('<?php _e('Are you sure you want to delete this supplier?', 'productsync-merchant-for-importify'); ?>')) {
            return;
        }
        
        var supplierId = $(this).data('supplier-id');
        var $btn = $(this);
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'importify_delete_supplier',
                nonce: nonce,
                supplier_id: supplierId,
            },
            success: function(response) {
                if (response.success) {
                    $btn.closest('tr').fadeOut(function() {
                        $(this).remove();
                        if ($('.supplier-row').length === 0) {
                            location.reload();
                        }
                    });
                } else {
                    alert('<?php _e('Error:', 'productsync-merchant-for-importify'); ?> ' + response.data);
                }
            },
            error: function() {
                alert('<?php _e('Connection error', 'productsync-merchant-for-importify'); ?>');
            }
        });
    });
    
    // Test supplier connection
    $('#test-supplier-btn').on('click', function() {
        var $result = $('#modal-test-result');
        var $btn = $(this);
        
        var supplierId = $('#modal_supplier_id').val();
        var apiEndpoint = $('#modal_api_endpoint').val();
        
        if (!supplierId.trim() || !apiEndpoint.trim()) {
            $result.removeClass('success').addClass('error').text('✗ <?php _e('All fields required for test', 'productsync-merchant-for-importify'); ?>').show();
            return;
        }
        
        $btn.prop('disabled', true).text('<?php _e('Testing...', 'productsync-merchant-for-importify'); ?>');
        $result.hide();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'importify_test_supplier_connection',
                nonce: nonce,
                supplier_id: supplierId,
                api_endpoint: apiEndpoint,
            },
            success: function(response) {
                if (response.success) {
                    $result.removeClass('error').addClass('success').text('✓ ' + response.data.message).show();
                } else {
                    $result.removeClass('success').addClass('error').text('✗ ' + response.data).show();
                }
                $btn.prop('disabled', false).text('<?php _e('Test Connection', 'productsync-merchant-for-importify'); ?>');
            },
            error: function() {
                $result.removeClass('success').addClass('error').text('✗ <?php _e('Connection error', 'productsync-merchant-for-importify'); ?>').show();
                $btn.prop('disabled', false).text('<?php _e('Test Connection', 'productsync-merchant-for-importify'); ?>');
            }
        });
    });
    
    // Save supplier (add or update)
    $('#supplier-form').on('submit', function(e) {
        e.preventDefault();
        
        var action = $('#modal-action').val();
        var supplierId = $('#modal_supplier_id').val();
        var supplierName = $('#modal_supplier_name').val();
        var apiEndpoint = $('#modal_api_endpoint').val();
        var $btn = $('#save-supplier-btn');
        
        if (!supplierId.trim() || !supplierName.trim() || !apiEndpoint.trim()) {
            alert('<?php _e('All fields are required', 'productsync-merchant-for-importify'); ?>');
            return;
        }
        
        if (!accountToken.trim()) {
            alert('<?php _e('Account API Token not found. Please save account settings first.', 'productsync-merchant-for-importify'); ?>');
            return;
        }
        
        $btn.prop('disabled', true).text('<?php _e('Saving...', 'productsync-merchant-for-importify'); ?>');
        
        var ajaxAction = action === 'add' ? 'importify_add_supplier' : 'importify_update_supplier';
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: ajaxAction,
                nonce: nonce,
                account_api_token: accountToken,
                supplier_id: supplierId,
                supplier_name: supplierName,
                api_endpoint: apiEndpoint,
                api_url: apiUrl,
            },
            success: function(response) {
                if (response.success) {
                    $('#supplier-modal').removeClass('show');
                    location.reload();
                } else {
                    alert('<?php _e('Error:', 'productsync-merchant-for-importify'); ?> ' + response.data);
                    $btn.prop('disabled', false).text('<?php _e('Save', 'productsync-merchant-for-importify'); ?>');
                }
            },
            error: function() {
                alert('<?php _e('Connection error', 'productsync-merchant-for-importify'); ?>');
                $btn.prop('disabled', false).text('<?php _e('Save', 'productsync-merchant-for-importify'); ?>');
            }
        });
    });
    
    // ============================================================
    // WooCommerce REST API Settings
    // ============================================================
    
    // Test WooCommerce API connection
    $('#test-wc-api-btn').on('click', function() {
        var $btn = $(this);
        var $result = $('#wc-api-test-result');
        var consumerKey = $('#wc_consumer_key').val();
        var consumerSecret = $('#wc_consumer_secret').val();
        
        if (!consumerKey.trim() || !consumerSecret.trim()) {
            $result.removeClass('success').addClass('error').text('<?php _e('Please enter both Consumer Key and Consumer Secret', 'productsync-merchant-for-importify'); ?>').show();
            return;
        }
        
        $btn.prop('disabled', true).text('<?php _e('Testing...', 'productsync-merchant-for-importify'); ?>');
        $result.hide();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'importify_test_wc_api_connection',
                nonce: nonce,
                wc_consumer_key: consumerKey,
                wc_consumer_secret: consumerSecret,
            },
            success: function(response) {
                if (response.success) {
                    $result.removeClass('error').addClass('success').text('✓ ' + response.data.message).show();
                } else {
                    $result.removeClass('success').addClass('error').text('✗ ' + response.data).show();
                }
                $btn.prop('disabled', false).text('<?php _e('Test Connection', 'productsync-merchant-for-importify'); ?>');
            },
            error: function() {
                $result.removeClass('success').addClass('error').text('<?php _e('Connection error - could not reach WordPress', 'productsync-merchant-for-importify'); ?>').show();
                $btn.prop('disabled', false).text('<?php _e('Test Connection', 'productsync-merchant-for-importify'); ?>');
            }
        });
    });
    
    // Save WooCommerce API settings
    $('#wc-api-settings-form').on('submit', function(e) {
        e.preventDefault();
        
        var $btn = $('#save-wc-api-btn');
        var consumerKey = $('#wc_consumer_key').val();
        var consumerSecret = $('#wc_consumer_secret').val();
        
        if (!consumerKey.trim() || !consumerSecret.trim()) {
            alert('<?php _e('Both Consumer Key and Consumer Secret are required', 'productsync-merchant-for-importify'); ?>');
            return;
        }
        
        $btn.prop('disabled', true).text('<?php _e('Saving...', 'productsync-merchant-for-importify'); ?>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'importify_save_wc_api_settings',
                nonce: nonce,
                wc_consumer_key: consumerKey,
                wc_consumer_secret: consumerSecret,
            },
            success: function(response) {
                if (response.success) {
                    alert('<?php _e('WooCommerce API settings saved successfully!', 'productsync-merchant-for-importify'); ?>');
                    $btn.prop('disabled', false).text('<?php _e('Save API Settings', 'productsync-merchant-for-importify'); ?>');
                } else {
                    alert('<?php _e('Error:', 'productsync-merchant-for-importify'); ?> ' + response.data);
                    $btn.prop('disabled', false).text('<?php _e('Save API Settings', 'productsync-merchant-for-importify'); ?>');
                }
            },
            error: function() {
                alert('<?php _e('Connection error', 'productsync-merchant-for-importify'); ?>');
                $btn.prop('disabled', false).text('<?php _e('Save API Settings', 'productsync-merchant-for-importify'); ?>');
            }
        });
    });
});