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

        const taxonomyTypes = ['categories', 'tags', 'brands'];
        let completed = 0;

        taxonomyTypes.forEach(function(type) {
            const selectedTerms = $('input[name="' + type + '[]"]:checked').map(function() {
                return $(this).val();
            }).get();

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'importify_save_taxonomy_selection',
                    nonce: $('input[name="nonce"]').val(),
                    type: type,
                    terms: selectedTerms
                },
                success: function() {
                    completed++;
                    if (completed === taxonomyTypes.length) {
                        $spinner.hide();
                        $button.prop('disabled', false);
                        alert('Selection saved successfully!');
                        location.reload();
                    }
                },
                error: function() {
                    alert('Error saving selection');
                    $spinner.hide();
                    $button.prop('disabled', false);
                }
            });
        });
    });
});
