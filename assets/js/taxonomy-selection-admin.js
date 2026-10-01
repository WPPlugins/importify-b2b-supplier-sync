/* Taxonomy selection page scripts extracted from admin/taxonomy-selection.php */
jQuery(document).ready(function($) {
    $('#select-all-btn').on('click', function() {
        $('input[name^="categories"], input[name^="tags"], input[name^="brands"]').prop('checked', true);
    });

    $('#deselect-all-btn').on('click', function() {
        $('input[name^="categories"], input[name^="tags"], input[name^="brands"]').prop('checked', false);
    });

    $('#taxonomy-selection-form').on('submit', function(e) {
        e.preventDefault();

        const $spinner = $('.spinner');
        const $button = $('#save-selection-btn');

        $spinner.show();
        $button.prop('disabled', true);

        const selection = {};
        ['categories', 'tags', 'brands'].forEach(function(type) {
            selection[type] = $('input[name="' + type + '[]"]:checked').map(function() {
                return $(this).val();
            }).get();
        });

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'importify_save_taxonomy_selection',
                nonce: $('input[name="nonce"]').val(),
                selection: JSON.stringify(selection)
            },
            success: function(response) {
                $spinner.hide();
                $button.prop('disabled', false);

                if (!response || !response.success) {
                    alert('Selection could not be saved.');
                    return;
                }

                const result = response.data || {};
                if (result.sync_queued) {
                    alert('Selection saved and product sync queued.');
                } else if (result.sync_error) {
                    alert('Selection saved, but the immediate sync was not queued: ' + result.sync_error);
                } else {
                    alert('Selection saved. The products will sync on the next scheduled run.');
                }
                location.reload();
            },
            error: function() {
                alert('Error saving selection');
                $spinner.hide();
                $button.prop('disabled', false);
            }
        });
    });
});
