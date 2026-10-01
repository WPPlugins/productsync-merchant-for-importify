jQuery(document).ready(function($) {
    const nonce = $('[name="nonce"]').val();
    const apiUrl = importifyMerchant.apiUrl;
    
    // Save merchant settings
    $('#merchant-settings-form').on('submit', function(e) {
        e.preventDefault();
        
        var $btn = $('#save-merchant-btn');
        var accountToken = $('#account_api_token').val();
        var apiUrl = importifyMerchant.apiUrl;
        
        if (!accountToken.trim()) {
            alert('Account API Token is required');
            return;
        }
        
        $btn.prop('disabled', true).text('Validating...');
        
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
                    alert('Settings saved successfully!');
                    $btn.prop('disabled', false).text('Save Account Settings');
                    location.reload();
                } else {
                    alert('Validation failed: ' + response.data);
                    $btn.prop('disabled', false).text('Save Account Settings');
                }
            },
            error: function() {
                alert('Connection error');
                $btn.prop('disabled', false).text('Save Account Settings');
            }
        });
    });
    
    // Open add supplier modal
    $('#add-supplier-btn').on('click', function() {
        $('#modal-action').val('add');
        $('#modal-title').text('Add New Supplier');
        $('#supplier-form')[0].reset();
        $('#modal-supplier-id').prop('readonly', false);
        $('#save-supplier-btn').text('Add Supplier');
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
        $('#modal-title').text('Edit Supplier');
        $('#modal_supplier_name').val(supplierName);
        $('#modal_supplier_id').val(supplierId).prop('readonly', true);
        $('#save-supplier-btn').text('Update Supplier');
        
        $('#supplier-modal').addClass('show');
    });
    
    // Delete supplier
    $('.delete-supplier-btn').on('click', function() {
        if (!confirm('Are you sure you want to delete this supplier?')) {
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
                    alert('Error: ' + response.data);
                }
            },
            error: function() {
                alert('Connection error');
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
            $result.removeClass('success').addClass('error').text('✗ All fields required for test').show();
            return;
        }
        
        $btn.prop('disabled', true).text('Testing...');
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
                $btn.prop('disabled', false).text('Test Connection');
            },
            error: function() {
                $result.removeClass('success').addClass('error').text('✗ Connection error').show();
                $btn.prop('disabled', false).text('Test Connection');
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
            alert('All fields are required');
            return;
        }
        
        var accountToken = $('#account_api_token').val() || '';
        if (!accountToken.trim()) {
            alert('Account API Token not found. Please save account settings first.');
            return;
        }
        
        $btn.prop('disabled', true).text('Saving...');
        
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
                    alert('Error: ' + response.data);
                    $btn.prop('disabled', false).text('Save');
                }
            },
            error: function() {
                alert('Connection error');
                $btn.prop('disabled', false).text('Save');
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
            $result.removeClass('success').addClass('error').text('Please enter both Consumer Key and Consumer Secret').show();
            return;
        }
        
        $btn.prop('disabled', true).text('Testing...');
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
                $btn.prop('disabled', false).text('Test Connection');
            },
            error: function() {
                $result.removeClass('success').addClass('error').text('Connection error - could not reach WordPress').show();
                $btn.prop('disabled', false).text('Test Connection');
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
            alert('Both Consumer Key and Consumer Secret are required');
            return;
        }
        
        $btn.prop('disabled', true).text('Saving...');
        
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
                    alert('WooCommerce API settings saved successfully!');
                    $btn.prop('disabled', false).text('Save API Settings');
                } else {
                    alert('Error: ' + response.data);
                    $btn.prop('disabled', false).text('Save API Settings');
                }
            },
            error: function() {
                alert('Connection error');
                $btn.prop('disabled', false).text('Save API Settings');
            }
        });
    });
});