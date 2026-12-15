// Novapay Payment Module JavaScript for OpenCart 4
(function($) {
    'use strict';

    var Novapay = {
        init: function() {
            this.bindEvents();
        },

        bindEvents: function() {
            $('.novapay-module').on('click', 'button', this.handleClick.bind(this));
            $('.novapay-module').on('change', 'input, select', this.handleChange.bind(this));
        },

        handleClick: function(e) {
            e.preventDefault();
            var $target = $(e.currentTarget);
            
        },

        handleChange: function(e) {
            var $target = $(e.currentTarget);
            var value = $target.val();
        },

        ajax: function(url, data, callback) {
            $.ajax({
                url: url,
                type: 'POST',
                data: data,
                dataType: 'json',
                beforeSend: function() {
                    
                },
                success: function(response) {
                    if (callback && typeof callback === 'function') {
                        callback(response);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Novapay Payment AJAX error:', error);
                }
            });
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        Novapay.init();
    });

    // Make available globally
    window.Novapay = Novapay;

})(jQuery);