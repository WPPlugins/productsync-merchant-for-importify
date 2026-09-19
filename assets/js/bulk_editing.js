jQuery(document).ready(function($) {
    // Clear individual product fields (with Font Awesome icon)
    $('.clear-product').on('click', function() {
        var $row = $(this).closest('tr');
        $row.find('.new-price-input, .new-stock-input').val('');
        $(this).find('i').addClass('text-red-400');
        setTimeout(() => { $(this).find('i').removeClass('text-red-400'); }, 200);
    });
    
    // Bulk apply price
    $('.apply-bulk-price').on('click', function() {
        var bulkPrice = $('#bulk_price').val();
        if (bulkPrice !== '' && !isNaN(bulkPrice)) {
            $('.new-price-input').val(bulkPrice);
            showTemporaryToast('Price applied to all products', 'indigo');
        }
    });
    
    // Bulk apply stock
    $('.apply-bulk-stock').on('click', function() {
        var bulkStock = $('#bulk_stock').val();
        if (bulkStock !== '' && !isNaN(bulkStock)) {
            $('.new-stock-input').val(bulkStock);
            showTemporaryToast('Stock quantity applied to all products', 'emerald');
        }
    });
    
    // Toast notification
    function showTemporaryToast(message, color = 'indigo') {
        var toast = $(`<div class="fixed bottom-20 right-6 bg-${color}-600 text-white px-5 py-2 rounded-lg shadow-lg z-50 text-sm font-medium flex items-center gap-2"><i class="fas fa-check-circle"></i> ${message}</div>`);
        $('body').append(toast);
        setTimeout(() => { toast.fadeOut(300, function() { $(this).remove(); }); }, 2000);
    }
    
    // Confirm before save with better UX
    $('.bulk-edit-form').on('submit', function(e) {
        var hasChanges = false;
        $('.new-price-input, .new-stock-input').each(function() {
            if ($(this).val() !== '' && $(this).val() !== null) {
                hasChanges = true;
                return false;
            }
        });
        if (!hasChanges) {
            e.preventDefault();
            alert('<?php _e('No changes to save.', 'productsync-merchant-for-importify'); ?>');
            return false;
        }
        return confirm('<?php _e('Are you sure? This will update selected products.', 'productsync-merchant-for-importify'); ?>');
    });
    
    // Visual feedback on input focus
    $('input, select').on('focus', function() {
        $(this).addClass('ring-2 ring-indigo-200');
    }).on('blur', function() {
        $(this).removeClass('ring-2 ring-indigo-200');
    });
});