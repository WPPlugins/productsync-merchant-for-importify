(function($) {
    'use strict';

    $(document).on('click', '.test-connection', function(e) {
        e.preventDefault();
        var $btn = $(this);
        var supplierId = $btn.data('supplier-id');
        var $message = $btn.closest('.supplier-card').find('.supplier-message');

        $btn.prop('disabled', true).text('Testing...');

        $.ajax({
            url: importifyMerchant.ajaxUrl,
            type: 'POST',
            data: {
                action: 'importify_merchant_test_supplier',
                nonce: importifyMerchant.nonce,
                supplier_id: supplierId
            },
            success: function() {
                $message.removeClass('error').addClass('success');
                $message.text('Connection successful!');
                $message.show();
            },
            error: function(response) {
                $message.removeClass('success').addClass('error');
                var errorMsg = 'Connection failed';
                if (response.responseJSON && response.responseJSON.data && response.responseJSON.data.error) {
                    errorMsg += ': ' + response.responseJSON.data.error;
                }
                $message.text(errorMsg);
                $message.show();
            },
            complete: function() {
                $btn.prop('disabled', false).text('Test Connection');
                setTimeout(function() {
                    $message.fadeOut();
                }, 3000);
            }
        });
    });
})(jQuery);
