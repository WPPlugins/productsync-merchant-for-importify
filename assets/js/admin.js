/**
* Importify Merchant Admin JavaScript
*/

(function($) {
    'use strict';
    
    // Initialize tooltips and other UI components
    $(document).ready(function() {
        initializeUI();
    });
    
    /**
    * Initialize UI components
    */
    function initializeUI() {
        // Add any global initialization code here
    }
    
    /**
    * Format currency
    */
    window.formatCurrency = function(value) {
        return '$' + parseFloat(value).toFixed(2);
    };
    
    /**
    * Format date
    */
    window.formatDate = function(date) {
        if (!date) return '-';
        return new Date(date).toLocaleDateString();
    };
    
    /**
    * Escape HTML special characters
    */
    window.escapeHtml = function(text) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    };
    
    /**
    * Show notification
    */
    window.showNotification = function(message, type) {
        type = type || 'info';
        
        var $notification = $('<div class="notice notice-' + type + '"><p>' + message + '</p></div>');
        
        $('.wrap').prepend($notification);
        
        setTimeout(function() {
            $notification.fadeOut(function() {
                $(this).remove();
            });
        }, 3000);
    };
    
    /**
    * Confirm action
    */
    window.confirmAction = function(message) {
        return confirm(message);
    };
    
    /**
    * Disable button with spinner
    */
    window.disableButton = function($button, text) {
        text = text || 'Loading...';
        $button.prop('disabled', true).data('original-text', $button.text()).text(text);
    };
    
    /**
    * Enable button
    */
    window.enableButton = function($button) {
        var originalText = $button.data('original-text') || 'Submit';
        $button.prop('disabled', false).text(originalText);
    };
    
})(jQuery);

