/* Marketplace page scripts extracted from admin/marketplace.php */
jQuery(document).ready(function($) {
    const nonceValue = importifySupplier && importifySupplier.nonce ? importifySupplier.nonce : '';

    $('#copy-endpoint-btn').on('click', function() {
        const endpoint = $('#marketplace-api-endpoint').text();

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(endpoint).then(function() {
                const $btn = $('#copy-endpoint-btn');
                const originalText = $btn.text();
                $btn.text('Copied!');
                setTimeout(function() {
                    $btn.text(originalText);
                }, 2000);
            });
        } else {
            const $temp = $('<textarea>').val(endpoint).appendTo('body');
            $temp.select();
            document.execCommand('copy');
            $temp.remove();

            const $btn = $('#copy-endpoint-btn');
            const originalText = $btn.text();
            $btn.text('Copied!');
            setTimeout(function() {
                $btn.text(originalText);
            }, 2000);
        }
    });

    $('#publish-to-marketplace').on('change', function() {
        const enabled = $(this).is(':checked');

        if (enabled) {
            $('#marketplace-selection, #marketplace-preview').slideDown();
            $('.benefits-info-box').slideUp();
        } else {
            $('#marketplace-selection, #marketplace-preview').slideUp();
            $('.benefits-info-box').slideDown();
        }

        saveMarketplaceSettings(false);
    });

    $('#select-all-marketplace-btn').on('click', function() {
        $('#marketplace-settings-form input[type="checkbox"]').prop('checked', true);
    });

    $('#deselect-all-marketplace-btn').on('click', function() {
        $('#marketplace-settings-form input[type="checkbox"]').prop('checked', false);
    });

    $('#marketplace-settings-form').on('submit', function(e) {
        e.preventDefault();
        saveMarketplaceSettings(true);
    });

    function saveMarketplaceSettings(showSuccess) {
        const $btn = $('#save-marketplace-btn');
        const $spinner = $btn.closest('div').find('.spinner-custom').first();

        $spinner.show();
        $btn.prop('disabled', true);

        const formData = {
            action: 'importify_save_marketplace_settings',
            nonce: nonceValue,
            publish_to_marketplace: $('#publish-to-marketplace').is(':checked'),
            marketplace_categories: $('input[name="marketplace_categories[]"]:checked').map(function() { return $(this).val(); }).get(),
            marketplace_tags: $('input[name="marketplace_tags[]"]:checked').map(function() { return $(this).val(); }).get(),
            marketplace_brands: $('input[name="marketplace_brands[]"]:checked').map(function() { return $(this).val(); }).get()
        };

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            success: function(response) {
                $spinner.hide();
                $btn.prop('disabled', false);

                if (response.success) {
                    if (showSuccess) {
                        alert('Marketplace settings saved successfully!');
                    }

                    if (response.data && response.data.product_count !== undefined) {
                        $('#marketplace-product-count').text(response.data.product_count);
                    }

                    if (response.data && response.data.supplier_api_endpoint) {
                        $('#marketplace-api-endpoint').text(response.data.supplier_api_endpoint);
                    }

                    loadMarketplacePreview();
                } else {
                    alert('Error: ' + (response.data || 'Failed to save settings'));
                }
            },
            error: function() {
                $spinner.hide();
                $btn.prop('disabled', false);
                alert('Network error. Please try again.');
            }
        });
    }

    function loadMarketplacePreview() {
        const $container = $('#preview-products-container');

        $container.html('<p class="loading-text">Loading preview...</p>');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'importify_get_marketplace_preview',
                nonce: nonceValue
            },
            success: function(response) {
                if (response.success && response.data) {
                    displayPreview(response.data);
                } else {
                    $container.html('<p class="no-items">No products selected for marketplace</p>');
                }
            },
            error: function() {
                $container.html('<p class="no-items">Failed to load preview</p>');
            }
        });
    }

    function displayPreview(data) {
        const $container = $('#preview-products-container');
        $('#marketplace-product-count').text(data.total_product_count || 0);

        const currencySymbol = data.currency_symbol || '$';

        if (!data.products || data.products.length === 0) {
            $container.html('<p class="no-items">No products match your marketplace selections</p>');
            return;
        }

        let html = '<div class="preview-products-grid">';
        let displayedCount = 0;

        data.products.forEach(function(product) {
            if (displayedCount >= 6) {
                return;
            }

            const image = product.woocommerce && product.woocommerce.images && product.woocommerce.images[0]
                ? product.woocommerce.images[0]
                : 'data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100"><rect fill="%23eee" width="100" height="100"/><text fill="%23666" font-size="12" x="50%" y="50%" dominant-baseline="middle" text-anchor="middle">No Image</text></svg>';
            const title = product.woocommerce ? product.woocommerce.title : 'Unknown';
            const price = product.woocommerce && product.woocommerce.pricing && product.woocommerce.pricing.regular_price
                ? parseFloat(product.woocommerce.pricing.regular_price).toFixed(2)
                : null;
            const sku = product.woocommerce ? product.woocommerce.sku : '';

            if (price === null || price === '0.00' || parseFloat(price) <= 0) {
                return;
            }

            html += `
                <div class="preview-product-card">
                    <img src="${image}" alt="${title}" class="preview-product-image">
                    <div class="preview-product-info">
                        <h4>${title}</h4>
                        <span class="preview-sku">${sku}</span>
                        <span class="preview-price">${currencySymbol} ${price}</span>
                    </div>
                </div>
            `;

            displayedCount++;
        });

        if (data.total_product_count > 6) {
            html += '<p class="more-products">... and ' + (data.total_product_count - 6) + ' more products</p>';
        }

        html += '</div>';
        $container.html(html);
    }

    if ($('#publish-to-marketplace').is(':checked')) {
        loadMarketplacePreview();
    }
});
