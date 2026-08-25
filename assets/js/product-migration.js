/**
 * Product Migration - AJAX Handler
 */

jQuery(document).ready(function($) {
    const $importBtn = $('#import_btn');
    const $jsonUrlInput = $('#json_url');
    const $resultsSection = $('#results_section');
    
    $importBtn.on('click', function() {
        const jsonUrl = $jsonUrlInput.val().trim();
        
        if (!jsonUrl) {
            alert('Please enter a JSON URL');
            return;
        }
        
        if (!isValidUrl(jsonUrl)) {
            alert('Please enter a valid URL');
            return;
        }
        
        importProducts(jsonUrl);
    });
    
    // Allow Enter key to trigger import
    $jsonUrlInput.on('keypress', function(e) {
        if (e.which === 13) {
            $importBtn.click();
            e.preventDefault();
        }
    });
    
    function isValidUrl(string) {
        try {
            new URL(string);
            return true;
        } catch (_) {
            return false;
        }
    }
    
    function importProducts(jsonUrl) {
        // Disable button and show spinner
        $importBtn.prop('disabled', true);
        const $spinner = $importBtn.find('.spinner');
        const $btnText = $importBtn.find('.btn-text');
        
        $spinner.show();
        $btnText.text('Importing...');
        
        $.ajax({
            type: 'POST',
            url: importifyMigration.ajaxUrl,
            data: {
                action: 'importify_import_products_from_json',
                json_url: jsonUrl,
                nonce: importifyMigration.nonce,
            },
            success: function(response) {
                if (response.success) {
                    showResults(response.data);
                } else {
                    showError(response.data.message || 'Import failed');
                }
            },
            error: function(xhr, status, error) {
                showError('Network error: ' + error);
            },
            complete: function() {
                $spinner.hide();
                $btnText.text('Import Products');
                $importBtn.prop('disabled', false);
            },
        });
    }
    
    function showResults(data) {
        const $summary = $('#results_summary');
        const $successList = $('#success_list');
        const $failedList = $('#failed_list');
        const $successSection = $('#success_products');
        const $failedSection = $('#failed_products');
        
        // Build summary
        let summaryHtml = `
            <div class="importify-summary-item">
                <span class="importify-summary-label">Total Products:</span>
                <span class="importify-summary-value">${data.success + data.failed}</span>
            </div>
            <div class="importify-summary-item">
                <span class="importify-summary-label">Successfully Created:</span>
                <span class="importify-summary-value" style="color: #27ae60;">${data.success}</span>
            </div>
            <div class="importify-summary-item">
                <span class="importify-summary-label">Failed:</span>
                <span class="importify-summary-value" style="color: #e74c3c;">${data.failed}</span>
            </div>
        `;
        
        $summary.html(summaryHtml);
        
        // Show successful products
        if (data.products.length > 0) {
            let productsHtml = '';
            data.products.forEach(function(product) {
                const url = `/wp-admin/post.php?post=${product.id}&action=edit`;
                productsHtml += `
                    <div class="importify-product-item">
                        <span class="success-icon">✓</span>
                        <a href="${url}" target="_blank" style="color: #27ae60;">
                            ${escapeHtml(product.name)} (${product.type})
                        </a>
                    </div>
                `;
            });
            $successList.html(productsHtml);
            $successSection.show();
        } else {
            $successSection.hide();
        }
        
        // Show failed products
        if (data.errors.length > 0) {
            let errorsHtml = '';
            data.errors.forEach(function(error) {
                errorsHtml += `
                    <div class="importify-error-item">
                        <span class="error-icon">✗</span>
                        <strong>${escapeHtml(error.name)}</strong>: ${escapeHtml(error.error)}
                    </div>
                `;
            });
            $failedList.html(errorsHtml);
            $failedSection.show();
        } else {
            $failedSection.hide();
        }
        
        $resultsSection.show();
        $resultsSection[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    
    function showError(message) {
        alert('Error: ' + message);
        $resultsSection.hide();
    }
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});
