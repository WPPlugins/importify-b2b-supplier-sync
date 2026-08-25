/**
 * Importify B2B Supplier Sync Products page script
 * Extracted from admin/products.php to comply with WP enqueue requirements.
 */

jQuery(document).ready(function($) {
    var supplierId = importifySupplier.supplierId || "";
    var wcProducts = [];
    var syncedProducts = [];
    var taxonomies = {};
    
    // Sync performance tracking
    var syncPerformance = {
        totalTime: 0,
        productCount: 0,
        averageTimePerProduct: 0
    };
    
    // Pagination state for WC Products
    var wcPagination = {
        currentPage: 1,
        itemsPerPage: 20,
        totalItems: 0,
        totalPages: 0
    };
    
    // Update info banner (hide it - no longer needed since we show all products with status indicators)
    function updateInfoBanner() {
        var banner = $('.importify-info-banner');
        // Hide the banner - users can see synced status in the product table
        banner.hide();
    }
    
    // Pagination state for Synced Products
    var syncedPagination = {
        currentPage: 1,
        itemsPerPage: 20,
        totalItems: 0,
        totalPages: 0
    };
    
    // Load taxonomies (categories, brands, tags)
    function loadTaxonomies() {
        $.post(importifySupplier.ajaxUrl, {
            action: 'importify_get_taxonomies',
            nonce: importifySupplier.nonce
        }).done(function(response) {
            console.log('Taxonomies response:', response);
            
            if (response.success) {
                taxonomies = response.data;
                renderTaxonomiesUI();
            } else {
                alert('Error loading categories and brands');
            }
        }).fail(function(xhr, status, error) {
            console.error('Failed to load taxonomies:', xhr.responseText);
        });
    }
    
    // Render taxonomy checkboxes
    function renderTaxonomiesUI() {
        // Render categories
        if (taxonomies.categories && taxonomies.categories.terms) {
            var categoriesHtml = '';
            $.each(taxonomies.categories.terms, function(termId, termName) {
                categoriesHtml += '<label><input type="checkbox" class="category-checkbox" value="' + termId + '" data-type="categories"> ' + termName + '</label>';
            });
            $('#categories-checkboxes').html(categoriesHtml || '<p>No categories found</p>');
        }
        
        // Render brands
        if (taxonomies.brands && taxonomies.brands.terms) {
            var brandsHtml = '';
            $.each(taxonomies.brands.terms, function(termId, termName) {
                brandsHtml += '<label><input type="checkbox" class="brand-checkbox" value="' + termId + '" data-type="brands"> ' + termName + '</label>';
            });
            $('#brands-checkboxes').html(brandsHtml || '<p>No brands found</p>');
        }
        
        // Render tags
        if (taxonomies.tags && taxonomies.tags.terms) {
            var tagsHtml = '';
            $.each(taxonomies.tags.terms, function(termId, termName) {
                tagsHtml += '<label><input type="checkbox" class="tag-checkbox" value="' + termId + '" data-type="tags"> ' + termName + '</label>';
            });
            $('#tags-checkboxes').html(tagsHtml || '<p>No tags found</p>');
        }
        
        // Populate category filter dropdown for products table
        if (taxonomies.categories && taxonomies.categories.terms) {
            var $categoryDropdown = $('#filter-by-category');
            // Keep the default "All Categories" option
            $categoryDropdown.find('option:not(:first)').remove();
            
            $.each(taxonomies.categories.terms, function(categoryId, categoryName) {
                $categoryDropdown.append($('<option>').val(categoryId).text(categoryName));
            });
        }
    }
    
    // Handle "Select All" for categories
    $(document).on('click', '.select-all-categories', function(e) {
        e.preventDefault();
        var isChecked = $('#categories-checkboxes input[type="checkbox"].category-checkbox:checked').length > 0;
        $('#categories-checkboxes input[type="checkbox"].category-checkbox').prop('checked', !isChecked);
    });
    
    // Handle "Select All" for brands
    $(document).on('click', '.select-all-brands', function(e) {
        e.preventDefault();
        var isChecked = $('#brands-checkboxes input[type="checkbox"].brand-checkbox:checked').length > 0;
        $('#brands-checkboxes input[type="checkbox"].brand-checkbox').prop('checked', !isChecked);
    });
    
    // Handle "Select All" for tags
    $(document).on('click', '.select-all-tags', function(e) {
        e.preventDefault();
        var isChecked = $('#tags-checkboxes input[type="checkbox"].tag-checkbox:checked').length > 0;
        $('#tags-checkboxes input[type="checkbox"].tag-checkbox').prop('checked', !isChecked);
    });
    
    // Wire up filter checkbox for "Only display unsynced products"
    $('#filter-unsynced-only').on('change', function() {
        wcPagination.currentPage = 1;  // Reset to first page
        renderWCProducts();
    });
    
    // Wire up category filter dropdown
    $('#filter-by-category').on('change', function() {
        wcPagination.currentPage = 1;  // Reset to first page
        renderWCProducts();
    });
    
    // Compare WC products with synced products and mark synced status
    // This function uses SKU matching to determine which products have been synced
    function markSyncedProducts() {
        if (!syncedProducts || syncedProducts.length === 0) {
            // If no synced products, mark all as unsynced
            wcProducts.forEach(function(product) {
                product.synced = false;
            });
            console.log('No synced products, marking all WC products as unsynced');
            return;
        }
        
        console.log('===== markSyncedProducts() DEBUG =====');
        console.log('Synced products count:', syncedProducts.length);
        console.log('WC products count:', wcProducts.length);
        console.log('First synced product:', syncedProducts[0]);
        console.log('First WC product:', wcProducts[0]);
        
        // Build an array of synced SKUs for lookup (handles duplicate SKUs properly)
        var syncedSkus = [];
        syncedProducts.forEach(function(syncedProduct, index) {
            // Try multiple SKU paths - the data structure might vary
            var sku = syncedProduct.sku || 
                     (syncedProduct.woocommerce && syncedProduct.woocommerce.sku) ||
                     (syncedProduct.product && syncedProduct.product.sku) ||
                     null;
            
            if (sku) {
                syncedSkus.push(sku.toLowerCase());
                if (index < 4) console.log('Synced product #' + index + ' SKU:', sku);
            } else {
                console.warn('Synced product #' + index + ' has no SKU property. Structure:', Object.keys(syncedProduct));
            }
        });
        
        console.log('All synced SKUs (including duplicates):', syncedSkus);
        console.log('Total synced SKU entries:', syncedSkus.length);
        
        // Track which synced PRODUCTS were actually found in WC products
        var syncedProductsFound = [];
        syncedProducts.forEach(function(syncedProduct, productIndex) {
            var sku = syncedProduct.sku || 
                     (syncedProduct.woocommerce && syncedProduct.woocommerce.sku) ||
                     (syncedProduct.product && syncedProduct.product.sku) ||
                     null;
            if (sku) {
                syncedProductsFound[productIndex] = false; // Will mark as true if found
            }
        });
        
        // Mark each WC product as synced if its SKU exists in synced products
        var foundMatches = 0;
        var wcProductMatchCount = {}; // Track how many synced products match each WC product
        wcProducts.forEach(function(product, index) {
            var productSkuLower = (product.sku || '').toLowerCase();
            var isSynced = syncedSkus.indexOf(productSkuLower) !== -1;
            product.synced = isSynced;
            
            if (isSynced) {
                foundMatches++;
                wcProductMatchCount[index] = (wcProductMatchCount[index] || 0) + 1;
                // Mark which synced products had this SKU match
                syncedProducts.forEach(function(syncedProduct, syncProductIndex) {
                    var syncSku = syncedProduct.sku || 
                                 (syncedProduct.woocommerce && syncedProduct.woocommerce.sku) ||
                                 (syncedProduct.product && syncedProduct.product.sku) ||
                                 null;
                    if (syncSku && syncSku.toLowerCase() === productSkuLower) {
                        syncedProductsFound[syncProductIndex] = true;
                    }
                });
                console.log('Match found for WC product #' + index + ', SKU:', productSkuLower, '(match #' + wcProductMatchCount[index] + ')');
            } else if (index < 3 && productSkuLower) {
                console.log('No match for WC product #' + index + ', SKU:', productSkuLower);
            }
        });
        
        // Count how many synced PRODUCTS were actually matched (not unique SKUs)
        var matchedSyncedProducts = syncedProductsFound.filter(function(found) { return found; }).length;
        
        var syncedCount = wcProducts.filter(function(p) { return p.synced; }).length;
        console.log('===== markSyncedProducts() RESULT =====');
        console.log('Synced PRODUCTS found in WC products: ' + matchedSyncedProducts + ' out of ' + syncedProducts.length);
        console.log('WC products marked as synced: ' + syncedCount + ' out of ' + wcProducts.length);
        console.log('WC product match counts:', wcProductMatchCount);
        
        // Check for duplicate SKUs in synced products
        var skuCounts = {};
        syncedSkus.forEach(function(sku) {
            skuCounts[sku] = (skuCounts[sku] || 0) + 1;
        });
        var duplicateSkus = Object.keys(skuCounts).filter(function(sku) { return skuCounts[sku] > 1; });
        if (duplicateSkus.length > 0) {
            console.warn('[WARN] DUPLICATE SKUs in synced products:', duplicateSkus, skuCounts);
        }
        
        // Log which synced products were NOT found
        var notFoundProducts = [];
        syncedProductsFound.forEach(function(found, index) { if (!found) notFoundProducts.push(index); });
        if (notFoundProducts.length > 0) {
            console.log('Synced products NOT matched to WC:', notFoundProducts);
        } else {
            console.log('All synced products were matched to WC products [OK]');
        }
    }
    
    // Load WooCommerce products
    function loadWCProducts(search = '') {
        $('#wc-products-loading').show();
        $('#wc-products-container').hide();
        
        return $.post(importifySupplier.ajaxUrl, {
            action: 'importify_get_wc_products',
            nonce: importifySupplier.nonce,
            search: search,
            // Cache-busting: include timestamp to ensure fresh data
            timestamp: Date.now()
        }).done(function(response) {
            console.log('WC Products response:', response);
            $('#wc-products-loading').hide();
            
            if (response.success) {
                wcProducts = response.data;
                wcPagination.currentPage = 1;
                
                // Mark products as synced using already-loaded syncedProducts data
                // This comparison is safe here because we wait for syncedProducts to load first
                // in the initial page load (see $.when() at bottom)
                if (syncedProducts && syncedProducts.length > 0) {
                    markSyncedProducts();
                }
                
                // Pagination will be calculated in renderWCProducts based on whether API is available
                renderWCProducts();
                $('#wc-products-container').show();
            } else {
                alert('Error loading products');
            }
        }).fail(function(xhr, status, error) {
            console.error('Failed to load WC products:', xhr.responseText);
            $('#wc-products-loading').hide();
            alert('Failed to load products. Error: ' + error);
        });
    }
    
    // Render WooCommerce products with pagination
    function renderWCProducts() {
        var tbody = $('#wc-products-tbody');
        tbody.empty();
        
        // Show ALL products (both synced and unsynced), but apply filters
        if (!wcProducts || wcProducts.length === 0) {
            tbody.append('<tr><td colspan="7">No WooCommerce products found.</td></tr>');
            updateWCPagination();
            return;
        }
        
        // Apply filters
        var productsToShow = wcProducts.filter(function(product) {
            // ========== DEDUPLICATION STRATEGY ==========
            // DEFAULT: "Only display unsynced products" is CHECKED
            // This is the PRIMARY protection against duplicate SKU issues:
            // 
            // WHAT IT DOES:
            // 1. Shows ONLY unsynced products by default
            // 2. Hides all products that have already been synced to the supplier API
            // 3. Prevents accidental re-syncing of products without deletion first
            // 
            // WHY THIS MATTERS:
            // - If a supplier re-syncs a product without deleting it first, 
            //   the supplier API endpoint will have duplicate SKUs
            // - WooCommerce/Shopify won't allow duplicate SKUs when merchants import
            // - Importify Server also validates and filters duplicate SKUs
            //
            // HOW TO RE-SYNC:
            // 1. UNCHECK "Only display unsynced products" to see synced products
            // 2. DELETE the product from "Synced to Importify" tab
            // 3. WAIT for CloudFront cache to clear (30 minutes) OR check page again
            // 4. THEN sync the product again (now it will show as unsynced)
            // ==========================================
            
            if ($('#filter-unsynced-only').is(':checked') && product.synced) {
                return false;
            }
            
            // Filter: by category
            var selectedCategory = $('#filter-by-category').val();
            if (selectedCategory && product.categories) {
                var hasCategory = product.categories.some(function(cat) {
                    return cat.toString() === selectedCategory;
                });
                if (!hasCategory) {
                    return false;
                }
            }
            
            return true;
        });
        
        // SORT: Unsynced products first (top of table), then synced products (bottom)
        // This gives suppliers immediate visual feedback of what needs to be synced
        productsToShow.sort(function(a, b) {
            // Sort by synced status: false (unsynced) comes before true (synced)
            if (a.synced === b.synced) {
                // If same sync status, sort by title alphabetically
                return (a.title || '').localeCompare(b.title || '');
            }
            return (a.synced ? 1 : 0) - (b.synced ? 1 : 0);
        });
        
        // Calculate pagination
        wcPagination.totalItems = productsToShow.length;
        wcPagination.totalPages = Math.ceil(wcPagination.totalItems / wcPagination.itemsPerPage);
        
        // Ensure current page is valid
        if (wcPagination.currentPage > wcPagination.totalPages) {
            wcPagination.currentPage = wcPagination.totalPages;
        }
        
        var startIndex = (wcPagination.currentPage - 1) * wcPagination.itemsPerPage;
        var endIndex = startIndex + wcPagination.itemsPerPage;
        var pageProducts = productsToShow.slice(startIndex, endIndex);
        
        if (pageProducts.length === 0) {
            tbody.append('<tr><td colspan="7">No products match the selected filters.</td></tr>');
            updateWCPagination();
            return;
        }
        
        // Separate synced and unsynced for section headers
        var unsyncedProducts = pageProducts.filter(function(p) { return !p.synced; });
        var syncedProducts = pageProducts.filter(function(p) { return p.synced; });
        
        // Render unsynced products section with header
        if (unsyncedProducts.length > 0) {
            // Add section header
            tbody.append('<tr class="product-section-header"><td colspan="7" style="background: #f8f9fa; padding: 12px 8px; border-top: 2px solid #0073aa; font-weight: 600; color: #0073aa;"><i class="fa-solid fa-arrow-up-from-bracket"></i>  Products Not Synced Yet (' + unsyncedProducts.length + ')</td></tr>');
            
            $.each(unsyncedProducts, function(i, product) {
                renderProductRow(tbody, product);
            });
        }
        
        // Render synced products section with header
        if (syncedProducts.length > 0) {
            // Add section header
            tbody.append('<tr class="product-section-header"><td colspan="7" style="background: #f0f9ff; padding: 12px 8px; border-top: 2px solid #28a745; font-weight: 600; color: #28a745;">[OK] Synced Products (' + syncedProducts.length + ')</td></tr>');
            
            $.each(syncedProducts, function(i, product) {
                renderProductRow(tbody, product);
            });
        }
        
        updateWCPagination();
    }

    // Helper function to render a single product row
    function renderProductRow(tbody, product) {
        var syncStatus = product.synced ? '<span class="status-badge synced">[OK] Synced</span>' : '<span class="status-badge">-</span>';
        // 1. Get and clean the symbol (trim spaces)
        var currencySymbol = (product.currency_symbol || product.currency || '$').trim();
        // Decode HTML entities (e.g., &#82; to R)
        var decodedSymbol = $('<div/>').html(currencySymbol).text();
        // 2. Format the price correctly
        var formattedPrice = parseFloat(product.price).toFixed(2);
        // 3. Force Symbol + Price (ignore price_display if it's incorrectly formatted)
        var priceDisplay = decodedSymbol + formattedPrice;
        
        // Get primary category name
        var categoryDisplay = '-';
        if (product.categories && product.categories.length > 0) {
            // Find the category name from taxonomies
            var categoryId = product.categories[0];
            if (taxonomies.categories && taxonomies.categories.terms) {
                // Convert to string since JSON keys are always strings
                categoryDisplay = taxonomies.categories.terms[String(categoryId)] || '-';
            }
        }
        
        var row = '<tr>' +
            '<td><input type="checkbox" class="product-checkbox" value="' + product.id + '"></td>' +
            '<td>' + (product.sku || '-') + '</td>' +
            '<td>' + product.title + '<br><small>' + (product.type || 'simple') + '</small></td>' +
            '<td>' + categoryDisplay + '</td>' +
            '<td>' + priceDisplay + '</td>' +
            '<td>' + (product.stock !== null && product.stock !== undefined ? product.stock : '-') + '</td>' +
            '<td>' + syncStatus + '</td>' +
            '</tr>';
        
        tbody.append(row);
    }
    
    // Update WC pagination controls
    function updateWCPagination() {
        var infoText = 'Showing ' + 
                      (wcPagination.totalItems === 0 ? '0' : ((wcPagination.currentPage - 1) * wcPagination.itemsPerPage + 1)) + 
                      ' to ' + 
                      Math.min(wcPagination.currentPage * wcPagination.itemsPerPage, wcPagination.totalItems) + 
                      ' of ' + wcPagination.totalItems;
        
        $('#wc-products-info').text(infoText);
        
        // Update pagination buttons
        $('#wc-prev-page').prop('disabled', wcPagination.currentPage === 1);
        $('#wc-next-page').prop('disabled', wcPagination.currentPage === wcPagination.totalPages);
        
        // Generate page numbers
        var pageNumbersHtml = '';
        var maxPageButtons = 5;
        var startPage = Math.max(1, wcPagination.currentPage - Math.floor(maxPageButtons / 2));
        var endPage = Math.min(wcPagination.totalPages, startPage + maxPageButtons - 1);
        
        if (startPage > 1) {
            pageNumbersHtml += '<button class="page-number-btn" data-page="1">1</button>';
            if (startPage > 2) pageNumbersHtml += '<span class="page-number-separator">...</span>';
        }
        
        for (var i = startPage; i <= endPage; i++) {
            var active = i === wcPagination.currentPage ? ' active' : '';
            pageNumbersHtml += '<button class="page-number-btn' + active + '" data-page="' + i + '">' + i + '</button>';
        }
        
        if (endPage < wcPagination.totalPages) {
            if (endPage < wcPagination.totalPages - 1) pageNumbersHtml += '<span class="page-number-separator">...</span>';
            pageNumbersHtml += '<button class="page-number-btn" data-page="' + wcPagination.totalPages + '">' + wcPagination.totalPages + '</button>';
        }
        
        $('#wc-page-numbers').html(pageNumbersHtml);
    }
    
    // Load synced products from Importify via Django proxy endpoint
    function loadSyncedProducts() {
        $('#synced-products-loading').show();
        $('#synced-products-container').hide();
        
        // Use Django proxy endpoint instead of direct S3 call
        // This avoids CORS issues and provides better control over authentication and caching
        // The endpoint at /api/v2/public/supplier/{id}/products-proxy/ fetches from S3 server-side
        var apiUrl = importifySupplier.djangoBaseUrl + '/api/v2/public/supplier/' + supplierId + '/products-proxy/';
        
        console.log('Loading synced products from:', apiUrl);
        
        // Add cache-busting timestamp to ensure fresh data is fetched
        // This is critical for deleted products to reappear in the Products tab
        var cacheBuster = '?t=' + Date.now();
        
        return $.ajax({
            url: apiUrl + cacheBuster,
            method: 'GET',
            timeout: 30000,
            cache: false,
            success: function(data, textStatus, xhr) {
                console.log('Synced products loaded successfully:', data);
                $('#synced-products-loading').hide();
                
                // Handle both response formats:
                // 1. If response has 'products' property, use that
                // 2. If response is directly an array, use it as is
                if (data.products && Array.isArray(data.products)) {
                    syncedProducts = data.products;
                } else if (Array.isArray(data)) {
                    syncedProducts = data;
                } else {
                    syncedProducts = [];
                }
                
                console.log('Synced products count:', syncedProducts.length);
                
                // Update info banner
                updateInfoBanner();
                
                // Remark WC products based on updated synced products
                // This ensures the Products tab shows correct sync status after deletions
                markSyncedProducts();
                
                // If WC products are visible, re-render to show updated sync status
                if ($('#tab-woocommerce').hasClass('active')) {
                    renderWCProducts();
                }
                
                syncedPagination.currentPage = 1;
                syncedPagination.totalItems = syncedProducts.length;
                syncedPagination.totalPages = Math.ceil(syncedPagination.totalItems / syncedPagination.itemsPerPage);
                renderSyncedProducts();
                $('#synced-products-container').show();
            },
            error: function(xhr, status, error) {
                console.error('Failed to load synced products:', {
                    status: status,
                    error: error,
                    httpStatus: xhr.status,
                    response: xhr.responseText
                });
                
                $('#synced-products-loading').hide();
                var errorMsg = 'Error loading synced products. ';
                
                if (xhr.status === 0) {
                    errorMsg += 'Network error - please check your connection.';
                } else if (xhr.status === 404 || xhr.status === 403) {
                    errorMsg += 'Supplier API endpoint not accessible. Please refresh the page or contact support.';
                } else if (status === 'timeout') {
                    errorMsg += 'Request timeout - server is not responding.';
                } else {
                    errorMsg += 'Please try again or contact support.';
                }
                
                console.log(errorMsg);
                
                // Update info banner and don't show any products (no fallback to show all)
                updateInfoBanner();
                
                $('#synced-products-tbody').html('<tr><td colspan="7"><div style="color: #d32f2f; padding: 20px; text-align: center;"><strong>[WARN] ' + errorMsg + '</strong></div></td></tr>');
                $('#synced-products-container').show();
            }
        });
    }
    
    // Render synced products with pagination
    function renderSyncedProducts() {
        var tbody = $('#synced-products-tbody');
        tbody.empty();
        
        if (!syncedProducts || syncedProducts.length === 0) {
            tbody.append('<tr><td colspan="5">No synced products, Please sync your products.</td></tr>');
            updateSyncedPagination();
            return;
        }
        
        // Calculate pagination
        syncedPagination.totalItems = syncedProducts.length;
        syncedPagination.totalPages = Math.ceil(syncedPagination.totalItems / syncedPagination.itemsPerPage);
        
        // Ensure current page is valid
        if (syncedPagination.currentPage > syncedPagination.totalPages) {
            syncedPagination.currentPage = syncedPagination.totalPages;
        }
        
        var startIndex = (syncedPagination.currentPage - 1) * syncedPagination.itemsPerPage;
        var endIndex = startIndex + syncedPagination.itemsPerPage;
        var pageProducts = syncedProducts.slice(startIndex, endIndex);
        
        $.each(pageProducts, function(i, product) {
            // Handle both old format and new format with importify_meta
            // Try multiple SKU paths - the data structure might vary
            var sku = product.sku || 
                     (product.woocommerce && product.woocommerce.sku) ||
                     (product.product && product.product.sku) ||
                     null;
            
            if (!sku) {
                sku = '-';
            }
            
            // Ensure SKU is a string and escape HTML
            sku = String(sku).trim();
            if (!sku || sku === '') {
                sku = '-';
                console.warn('Product #' + i + ' has empty SKU. Product:', product);
            }
            
            // Get title from root level (new format) or fallback to woocommerce section
            var title = product.title || 
                        (product.woocommerce && product.woocommerce.title) || 
                        '-';
            
            var isActive = product.is_active !== undefined ? product.is_active : true;
            
            // Use unique index-based identifier to ensure we can look up the correct product
            // Store product reference globally for later lookup
            var productIndex = i + Math.floor(Math.random() * 100000); // Unique identifier for this page load
            window.syncedProductsMap = window.syncedProductsMap || {};
            window.syncedProductsMap[productIndex] = product;
            
            var statusBadge = isActive ? 
                '<span class="status-badge active">Active</span>' :
                '<span class="status-badge inactive">Discontinued</span>';
            
            // Escape SKU for safe HTML output
            var skuDisplay = $('<div/>').text(sku).html();
            var titleDisplay = $('<div/>').text(title).html();
            
            console.log('Rendering synced product:', {
                originalSku: product.sku,
                nestedWcSku: product.woocommerce && product.woocommerce.sku,
                nestedProductSku: product.product && product.product.sku,
                processedSku: sku,
                skuDisplay: skuDisplay,
                title: title,
                titleDisplay: titleDisplay,
                isActive: isActive
            });
            
            var row = '<tr>' +
                '<td><input type="checkbox" class="product-checkbox" value="' + productIndex + '" data-sku="' + skuDisplay + '"></td>' +
                '<td><strong>' + skuDisplay + '</strong></td>' +
                '<td>' + titleDisplay + '</td>' +
                '<td>' + statusBadge + '</td>' +
                '<td>' +
                '<button class="button button-small button-link-delete permanent-delete-btn" data-index="' + productIndex + '" data-sku="' + sku + '" title="Permanently delete this product">' +
                'Delete' +
                '</button>' +
                '</td>' +
                '</tr>';
            
            tbody.append(row);
        });
        
        updateSyncedPagination();
    }
    
    // Update synced pagination controls
    function updateSyncedPagination() {
        var infoText = 'Showing ' + 
                      (syncedPagination.totalItems === 0 ? '0' : ((syncedPagination.currentPage - 1) * syncedPagination.itemsPerPage + 1)) + 
                      ' to ' + 
                      Math.min(syncedPagination.currentPage * syncedPagination.itemsPerPage, syncedPagination.totalItems) + 
                      ' of ' + syncedPagination.totalItems;
        
        $('#synced-products-info').text(infoText);
        
        // Update pagination buttons
        $('#synced-prev-page').prop('disabled', syncedPagination.currentPage === 1);
        $('#synced-next-page').prop('disabled', syncedPagination.currentPage === syncedPagination.totalPages);
        
        // Generate page numbers
        var pageNumbersHtml = '';
        var maxPageButtons = 5;
        var startPage = Math.max(1, syncedPagination.currentPage - Math.floor(maxPageButtons / 2));
        var endPage = Math.min(syncedPagination.totalPages, startPage + maxPageButtons - 1);
        
        if (startPage > 1) {
            pageNumbersHtml += '<button class="page-number-btn" data-page="1">1</button>';
            if (startPage > 2) pageNumbersHtml += '<span class="page-number-separator">...</span>';
        }
        
        for (var i = startPage; i <= endPage; i++) {
            var active = i === syncedPagination.currentPage ? ' active' : '';
            pageNumbersHtml += '<button class="page-number-btn' + active + '" data-page="' + i + '">' + i + '</button>';
        }
        
        if (endPage < syncedPagination.totalPages) {
            if (endPage < syncedPagination.totalPages - 1) pageNumbersHtml += '<span class="page-number-separator">...</span>';
            pageNumbersHtml += '<button class="page-number-btn" data-page="' + syncedPagination.totalPages + '">' + syncedPagination.totalPages + '</button>';
        }
        
        $('#synced-page-numbers').html(pageNumbersHtml);
    }
    
    // Tab switching with lazy loading
    $('.tab-btn').on('click', function() {
        var tab = $(this).data('tab');
        
        $('.tab-btn').removeClass('active');
        $(this).addClass('active');
        
        $('.tab-content').removeClass('active');
        $('#tab-' + tab).addClass('active');
        
        if (tab === 'categories' && Object.keys(taxonomies).length === 0) {
            loadTaxonomies();
        }
        
        if (tab === 'synced') {
            // Always refresh synced products when clicking synced tab
            // to ensure we have the latest data after deletions
            loadSyncedProducts();
        }
        
        if (tab === 'woocommerce') {
            // When returning to Products tab, remark products to show updated sync status
            // This ensures deleted products reappear as available for syncing
            markSyncedProducts();
            renderWCProducts();
        }
    });
    
    // Search
    $('#search-btn').on('click', function() {
        var search = $('#product-search').val();
        loadWCProducts(search);
    });
    
    // Refresh
    $('#refresh-btn').on('click', function() {
        loadWCProducts();
    });
    
    // WC Products per page
    $('#wc-products-per-page').on('change', function() {
        wcPagination.itemsPerPage = parseInt($(this).val());
        wcPagination.currentPage = 1;
        wcPagination.totalPages = Math.ceil(wcPagination.totalItems / wcPagination.itemsPerPage);
        renderWCProducts();
    });
    
    // Synced Products per page
    $('#synced-products-per-page').on('change', function() {
        syncedPagination.itemsPerPage = parseInt($(this).val());
        syncedPagination.currentPage = 1;
        syncedPagination.totalPages = Math.ceil(syncedPagination.totalItems / syncedPagination.itemsPerPage);
        renderSyncedProducts();
    });
    
    // WC pagination buttons
    $(document).on('click', '#wc-prev-page', function() {
        if (wcPagination.currentPage > 1) {
            wcPagination.currentPage--;
            renderWCProducts();
            $('#wc-products-table').get(0).scrollIntoView({ behavior: 'smooth' });
        }
    });
    
    $(document).on('click', '#wc-next-page', function() {
        if (wcPagination.currentPage < wcPagination.totalPages) {
            wcPagination.currentPage++;
            renderWCProducts();
            $('#wc-products-table').get(0).scrollIntoView({ behavior: 'smooth' });
        }
    });
    
    $(document).on('click', '#wc-page-numbers .page-number-btn', function() {
        wcPagination.currentPage = parseInt($(this).data('page'));
        renderWCProducts();
        $('#wc-products-table').get(0).scrollIntoView({ behavior: 'smooth' });
    });
    
    // Synced pagination buttons
    $(document).on('click', '#synced-prev-page', function() {
        if (syncedPagination.currentPage > 1) {
            syncedPagination.currentPage--;
            renderSyncedProducts();
            $('#synced-products-table').get(0).scrollIntoView({ behavior: 'smooth' });
        }
    });
    
    $(document).on('click', '#synced-next-page', function() {
        if (syncedPagination.currentPage < syncedPagination.totalPages) {
            syncedPagination.currentPage++;
            renderSyncedProducts();
            $('#synced-products-table').get(0).scrollIntoView({ behavior: 'smooth' });
        }
    });
    
    $(document).on('click', '#synced-page-numbers .page-number-btn', function() {
        syncedPagination.currentPage = parseInt($(this).data('page'));
        renderSyncedProducts();
        $('#synced-products-table').get(0).scrollIntoView({ behavior: 'smooth' });
    });
    
    // Select all
    $('#select-all-wc, #select-all-synced').on('change', function() {
        var checked = $(this).is(':checked');
        $(this).closest('table').find('.product-checkbox').prop('checked', checked);
        updateSyncedBulkActions();
    });
    
    // Update synced bulk actions button state based on selected products
    function updateSyncedBulkActions() {
        var selectedCount = $('#synced-products-tbody .product-checkbox:checked').length;
        
        if (selectedCount > 0) {
            $('#delete-selected-btn').prop('disabled', false);
        } else {
            $('#delete-selected-btn').prop('disabled', true);
        }
    }
    
    // Handle product checkbox changes to update bulk action buttons
    $(document).on('change', '#synced-products-tbody .product-checkbox', function() {
        updateSyncedBulkActions();
    });
    
    
    // Bulk sync products with optimized batch processing
    var SYNC_BATCH_SIZE = 5;   // Process 5 products per request for better performance
    var SYNC_RETRY_MAX = 2;    // Retry failed products up to 2 times
    var SYNC_TIMEOUT = 120000; // 120 second timeout for larger batches
    var RETRY_DELAY_MS = 1000; // Initial retry delay in milliseconds
    var SYNC_START_TIME = 0;   // Track sync start time for ETA
    
    var syncState = {
        productIds: [],
        currentIndex: 0,
        successCount: 0,
        failedCount: 0,
        failedProducts: [],
        retriedProducts: [],
        isRunning: false,
        retryAttempts: {} // Track retry attempts per product
    };
    
    function resetSyncState() {
        syncState = {
            productIds: [],
            currentIndex: 0,
            successCount: 0,
            failedCount: 0,
            failedProducts: [],
            retriedProducts: [],
            isRunning: false,
            retryAttempts: {}
        };
    }
    
    // Validate product data before sync
    function validateProductData(product) {
        var errors = [];
        
        if (!product.id) errors.push('Missing product ID');
        if (!product.title || product.title.trim() === '') errors.push('Missing product title');
        if (product.price === undefined || product.price === null || product.price === '') errors.push('Missing product price');
        if (!product.sku || product.sku.trim() === '') errors.push('Missing product SKU');
        
        // Validate price is a valid number
        var price = parseFloat(product.price);
        if (isNaN(price) || price < 0) errors.push('Invalid price format');
        
        // Validate stock if present
        if (product.stock !== null && product.stock !== undefined) {
            var stock = parseInt(product.stock);
            if (isNaN(stock) || stock < 0) errors.push('Invalid stock quantity');
        }
        
        return errors;
    }
    
    // Pre-sync validation of all products
    function validateAllProducts(productIds) {
        var validationErrors = {};
        var validProducts = [];
        
        productIds.forEach(function(productId) {
            var product = wcProducts.find(function(p) { return p.id == productId; });
            if (!product) {
                validationErrors[productId] = ['Product not found'];
                return;
            }
            
            var errors = validateProductData(product);
            if (errors.length > 0) {
                validationErrors[productId] = errors;
            } else {
                validProducts.push(productId);
            }
        });
        
        return {
            valid: validProducts,
            errors: validationErrors
        };
    }
    
    function showSyncProgress(title, subtitle) {
        resetSyncState();
        SYNC_START_TIME = Date.now();
        $('#sync-progress-title').text(title || 'Syncing Products to Importify');
        $('#sync-progress-subtitle').text(subtitle || 'Please wait while your products are being synced...');
        $('#sync-progress-current').text('0');
        $('#sync-progress-total').text('0');
        $('#sync-success-count').text('0');
        $('#sync-failed-count').text('0');
        $('#sync-progress-fill').css('width', '0%');
        $('#sync-current-product').text('');
        $('#sync-eta-time').text('');
        $('#sync-complete-section').hide();
        $('#sync-errors-section').hide();
        $('#sync-errors-list').empty();
        $('#sync-retry-failed-btn').hide();
        $('#sync-progress-modal').show();
    }
    
    function updateSyncProgress() {
        var current = syncState.currentIndex;
        var total = syncState.productIds.length;
        var percent = total > 0 ? Math.round((current / total) * 100) : 0;
        var elapsedSeconds = Math.floor((Date.now() - SYNC_START_TIME) / 1000);
        var remaining = total - current;
        
        // Calculate average time per product (from successfully synced products)
        var successfulProducts = syncState.successCount + syncState.currentIndex - syncState.failedCount;
        var avgTimePerProduct = successfulProducts > 0 ? elapsedSeconds / successfulProducts : 0;
        var estimatedSecondsRemaining = Math.ceil(remaining * avgTimePerProduct);
        
        $('#sync-progress-current').text(current);
        $('#sync-progress-total').text(total);
        $('#sync-progress-fill').css('width', percent + '%');
        $('#sync-success-count').text(syncState.successCount);
        $('#sync-failed-count').text(syncState.failedCount);
        
        // Update ETA display
        if (estimatedSecondsRemaining > 0 && current > 0) {
            var minutes = Math.floor(estimatedSecondsRemaining / 60);
            var seconds = estimatedSecondsRemaining % 60;
            var etaText = minutes > 0 ? minutes + 'm ' + seconds + 's remaining' : seconds + 's remaining';
            $('#sync-eta-time').text('~ ' + etaText);
        }
    }
    
    function completeSyncProgress() {
        syncState.isRunning = false;
        
        var message = 'Sync complete! ';
        message += syncState.successCount + ' synced';
        if (syncState.failedCount > 0) {
            message += ', ' + syncState.failedCount + ' failed';
        }
        
        $('#sync-complete-text').text(message);
        $('#sync-complete-section').show();
        $('#sync-current-product').text('');
        
        if (syncState.failedCount > 0) {
            $('#sync-retry-failed-btn').show();
            $('#sync-errors-section').show();
            var $list = $('#sync-errors-list');
            $list.empty();
            syncState.failedProducts.forEach(function(item) {
                var errorMsg = item.error;
                if (item.details) {
                    errorMsg += ' (' + item.details.join(', ') + ')';
                }
                $list.append('<li><strong>' + (item.title || 'Product #' + item.product_id) + '</strong>: ' + errorMsg + '</li>');
            });
        }
    }
    
    function processSyncBatch() {
        if (!syncState.isRunning || syncState.currentIndex >= syncState.productIds.length) {
            completeSyncProgress();
            return;
        }
        
        var batch = syncState.productIds.slice(syncState.currentIndex, syncState.currentIndex + SYNC_BATCH_SIZE);
        
        if (batch.length === 0) {
            completeSyncProgress();
            return;
        }
        
        var productId = batch[0];
        var product = wcProducts.find(function(p) { return p.id == productId; });
        var productTitle = product ? product.title : 'Product #' + productId;
        
        $('#sync-current-product').text('Syncing: ' + productTitle);
        
        // Get retry count for this product
        var retryCount = syncState.retryAttempts[productId] || 0;
        
        // Log the sync attempt
        console.log('Syncing product #' + productId + ' (attempt ' + (retryCount + 1) + ' of ' + (SYNC_RETRY_MAX + 1) + ')', product);
        
        $.ajax({
            url: importifySupplier.ajaxUrl,
            type: 'POST',
            dataType: 'json',
            timeout: SYNC_TIMEOUT,
            data: {
                action: 'importify_sync_batch',
                nonce: importifySupplier.nonce,
                product_ids: batch,
                supplier_id: supplierId
            }
        }).done(function(response) {
            console.log('Batch response:', response);
            
            if (response.success && response.data && response.data.results) {
                response.data.results.forEach(function(result) {
                    if (result.success) {
                        syncState.successCount++;
                        syncState.retryAttempts[result.product_id] = 0;
                        console.log('[OK] Product #' + result.product_id + ' synced successfully');
                    } else {
                        // Retry failed products automatically
                        retryCount = syncState.retryAttempts[result.product_id] || 0;
                        
                        if (retryCount < SYNC_RETRY_MAX) {
                            syncState.retryAttempts[result.product_id] = retryCount + 1;
                            // Add back to queue for retry
                            syncState.productIds.push(result.product_id);
                            console.log('[RETRY] Product #' + result.product_id + ' queued for retry (attempt ' + (retryCount + 1) + ')');
                        } else {
                            syncState.failedCount++;
                            syncState.failedProducts.push({
                                product_id: result.product_id,
                                title: result.title || result.product_id,
                                error: result.error || 'Unknown error',
                                details: result.details || result.field_errors || null
                            });
                            console.log('[FAILED] Product #' + result.product_id + ' failed after ' + (retryCount + 1) + ' attempts:', result.error);
                        }
                    }
                });
            } else {
                // Handle network/server errors with retry
                retryCount = syncState.retryAttempts[productId] || 0;
                
                if (retryCount < SYNC_RETRY_MAX) {
                    syncState.retryAttempts[productId] = retryCount + 1;
                    syncState.productIds.push(productId);
                    console.log('[RETRY] Product #' + productId + ' queued for retry due to server error');
                } else {
                    syncState.failedCount++;
                    syncState.failedProducts.push({
                        product_id: productId,
                        title: productTitle,
                        error: response.data ? response.data : 'Server error - invalid response',
                        details: null
                    });
                }
            }
            
            syncState.currentIndex += batch.length;
            updateSyncProgress();
            
            // Add delay between batches to prevent server overload
            setTimeout(processSyncBatch, 500);
        }).fail(function(xhr, status, error) {
            console.error('AJAX Error:', status, error, xhr.responseText);
            
            // Retry on network errors
            retryCount = syncState.retryAttempts[productId] || 0;
            var errorMsg = error;
            
            if (status === 'timeout') {
                errorMsg = 'Request timeout - server too slow';
            } else if (xhr.status === 500) {
                errorMsg = 'Server Error';
            } else if (xhr.status === 0) {
                errorMsg = 'Network error';
            }
            
            if (retryCount < SYNC_RETRY_MAX) {
                syncState.retryAttempts[productId] = retryCount + 1;
                syncState.productIds.push(productId);
                console.log('[RETRY] Product #' + productId + ' queued for retry due to: ' + errorMsg);
            } else {
                // Final failure after all retries
                syncState.failedCount++;
                syncState.failedProducts.push({
                    product_id: productId,
                    title: productTitle,
                    error: errorMsg + ' (after ' + (retryCount + 1) + ' attempts)',
                    details: null
                });
                console.log('[FAILED] Product #' + productId + ' failed after ' + (retryCount + 1) + ' attempts: ' + errorMsg);
            }
            
            syncState.currentIndex += batch.length;
            updateSyncProgress();
            
            // Add delay before retry
            setTimeout(processSyncBatch, RETRY_DELAY_MS * Math.pow(2, retryCount));
        });
    }
    
    // Products tab: Sync selected button
    $('#sync-selected-btn').on('click', function() {
        var productIds = [];
        $('#wc-products-tbody .product-checkbox:checked').each(function() {
            productIds.push(parseInt($(this).val()));
        });
        
        if (productIds.length === 0) {
            alert('Please select products to sync');
            return;
        }
        
        // Validate all products before syncing
        var validation = validateAllProducts(productIds);
        if (Object.keys(validation.errors).length > 0) {
            var errorMsg = 'Cannot sync - the following products have missing or invalid data:\n\n';
            for (var productId in validation.errors) {
                errorMsg += 'Product #' + productId + ':\n  - ' + validation.errors[productId].join('\n  - ') + '\n\n';
            }
            alert(errorMsg);
            return;
        }
        
        if (!confirm('Sync ' + productIds.length + ' new products to Importify?')) {
            return;
        }
        
        showSyncProgress('Syncing Selected Products', 'Adding new products to your supplier API...');
        syncState.productIds = validation.valid;
        syncState.isRunning = true;
        $('#sync-progress-total').text(validation.valid.length);
        
        processSyncBatch();
    });
    
    // Categories tab: Sync by category/brand/tag with batch processing
    $('#sync-by-category-btn').on('click', function() {
        var selectedCategories = [];
        var selectedBrands = [];
        var selectedTags = [];
        
        $('.category-checkbox:checked').each(function() {
            selectedCategories.push(parseInt($(this).val()));
        });
        
        $('.brand-checkbox:checked').each(function() {
            selectedBrands.push(parseInt($(this).val()));
        });
        
        $('.tag-checkbox:checked').each(function() {
            selectedTags.push(parseInt($(this).val()));
        });
        
        if (selectedCategories.length === 0 && selectedBrands.length === 0 && selectedTags.length === 0) {
            alert('Please select at least one category, brand, or tag');
            return;
        }
        
        var totalSelected = selectedCategories.length + selectedBrands.length + selectedTags.length;
        if (!confirm('Sync products from ' + totalSelected + ' selections?')) {
            return;
        }
        
        var $btn = $(this);
        $btn.prop('disabled', true).text('Loading products...');
        $('.category-status').text('Fetching products...');
        
        // Show modal immediately to provide visual feedback
        showSyncProgress(
            'Preparing Category/Brand/Tag Sync',
            'Searching for products in selected categories, brands, and tags...'
        );
        $('#sync-current-product').text('Loading product list...');
        $('#sync-progress-fill').css('width', '10%');
        
        // First, get all product IDs that need syncing
        $.post(importifySupplier.ajaxUrl, {
            action: 'importify_get_taxonomy_products',
            nonce: importifySupplier.nonce,
            supplier_id: supplierId,
            categories: selectedCategories,
            brands: selectedBrands,
            tags: selectedTags
        }).done(function(response) {
            $btn.prop('disabled', false).text('Sync Selected Categories & Brands');
            $('.category-status').text('');
            
            if (!response.success) {
                $('#sync-progress-modal').hide();
                alert('Error: ' + response.data);
                return;
            }
            
            var productIds = response.data.product_ids || [];
            var alreadySynced = response.data.already_synced || 0;
            
            if (productIds.length === 0) {
                $('#sync-progress-modal').hide();
                if (alreadySynced > 0) {
                    alert('All products from selected taxonomies are already synced! (' + alreadySynced + ' products)');
                } else {
                    alert('No products found in selected taxonomies.');
                }
                return;
            }
            
            var msg = productIds.length + ' new products to sync';
            if (alreadySynced > 0) {
                msg += ' (' + alreadySynced + ' already synced)';
            }
            
            if (!confirm(msg + '. Continue?')) {
                $('#sync-progress-modal').hide();
                return;
            }
            
            // Update modal heading for actual sync progress
            $('#sync-progress-title').text('Syncing by Categories/Brands/Tags');
            $('#sync-progress-subtitle').text('Validating and syncing products with automatic retry...');
            $('#sync-current-product').text('');
            $('#sync-progress-fill').css('width', '0%');
            
            // Validate products before syncing
            var validation = validateAllProducts(productIds);
            var productsToSync = validation.valid;
            
            if (Object.keys(validation.errors).length > 0) {
                console.warn('Validation errors found:', validation.errors);
                // Show warning but continue with valid products
                $('#sync-progress-subtitle').text('Found ' + Object.keys(validation.errors).length + ' products with validation errors - continuing with valid ones...');
            }
            
            if (productsToSync.length === 0) {
                $('#sync-progress-modal').hide();
                alert('No valid products to sync after validation.');
                return;
            }
            
            syncState.productIds = productsToSync;
            syncState.isRunning = true;
            $('#sync-progress-total').text(productsToSync.length);
            $('#sync-current-product').text('');
            
            processSyncBatch();
        }).fail(function(xhr, status, error) {
            $btn.prop('disabled', false).text('Sync Selected Categories & Brands');
            $('.category-status').text('[FAILED] Failed');
            $('#sync-progress-modal').hide();
            alert('Error: ' + error);
        });
    });
    
    // Categories tab: Update previously synced products with batch processing
    $('#update-products-btn').on('click', function() {
        if (!confirm('Update changes to all previously synced products?')) {
            return;
        }
        
        var $btn = $(this);
        $btn.prop('disabled', true).text('Loading products...');
        $('.category-status').text('Fetching synced products...');
        
        // Show modal immediately to provide visual feedback
        showSyncProgress(
            'Preparing Update of Synced Products',
            'Loading list of previously synced products...'
        );
        $('#sync-current-product').text('Loading synced products list...');
        $('#sync-progress-fill').css('width', '10%');
        
        // First, get all synced product IDs
        $.post(importifySupplier.ajaxUrl, {
            action: 'importify_get_synced_product_ids',
            nonce: importifySupplier.nonce,
            supplier_id: supplierId
        }).done(function(response) {
            $btn.prop('disabled', false).text('Update Synced Products');
            $('.category-status').text('');
            
            if (!response.success) {
                $('#sync-progress-modal').hide();
                alert('Error: ' + response.data);
                return;
            }
            
            var productIds = response.data.product_ids || [];
            
            if (productIds.length === 0) {
                $('#sync-progress-modal').hide();
                alert('No synced products found to update.');
                return;
            }
            
            if (!confirm(productIds.length + ' products to update. Continue?')) {
                $('#sync-progress-modal').hide();
                return;
            }
            
            // Update modal heading for actual sync progress
            $('#sync-progress-title').text('Updating Previously Synced Products');
            $('#sync-progress-subtitle').text('Re-syncing all previously synced products with latest details...');
            $('#sync-current-product').text('');
            $('#sync-progress-fill').css('width', '0%');
            
            syncState.productIds = productIds;
            syncState.isRunning = true;
            $('#sync-progress-total').text(productIds.length);
            $('#sync-current-product').text('');
            
            // Use update batch processor
            processUpdateBatch();
        }).fail(function(xhr, status, error) {
            $btn.prop('disabled', false).text('Update Synced Products');
            $('.category-status').text('[FAILED] Failed');
            $('#sync-progress-modal').hide();
            alert('Error: ' + error);
        });
    });
    
    function processUpdateBatch() {
        if (!syncState.isRunning || syncState.currentIndex >= syncState.productIds.length) {
            completeSyncProgress();
            // Refresh synced products list
            syncedProducts = [];
            loadSyncedProducts();
            return;
        }
        
        var batch = syncState.productIds.slice(syncState.currentIndex, syncState.currentIndex + SYNC_BATCH_SIZE);
        
        if (batch.length === 0) {
            completeSyncProgress();
            syncedProducts = [];
            loadSyncedProducts();
            return;
        }
        
        $('#sync-current-product').text('Updating batch ' + (Math.floor(syncState.currentIndex / SYNC_BATCH_SIZE) + 1) + '...');
        
        $.post(importifySupplier.ajaxUrl, {
            action: 'importify_update_products_batch',
            nonce: importifySupplier.nonce,
            product_ids: batch,
            supplier_id: supplierId
        }).done(function(response) {
            if (response.success && response.data.results) {
                response.data.results.forEach(function(result) {
                    if (result.success) {
                        syncState.successCount++;
                    } else {
                        syncState.failedCount++;
                        syncState.failedProducts.push({
                            product_id: result.product_id,
                            title: result.title || result.product_id,
                            error: result.error || 'Unknown error'
                        });
                    }
                });
            }
            
            syncState.currentIndex += batch.length;
            updateSyncProgress();
            
            setTimeout(processUpdateBatch, 200);
        }).fail(function(xhr, status, error) {
            batch.forEach(function(id) {
                syncState.failedCount++;
                syncState.failedProducts.push({
                    product_id: id,
                    error: error || 'Network error'
                });
            });
            
            syncState.currentIndex += batch.length;
            updateSyncProgress();
            
            setTimeout(processUpdateBatch, 200);
        });
    }
    
    // Bulk delete selected synced products
    $('#delete-selected-btn').on('click', function() {
        var selectedProducts = [];
        var selectedSkus = [];
        $('#synced-products-tbody .product-checkbox:checked').each(function() {
            var sku = $(this).data('sku');
            if (sku) {
                selectedProducts.push({ sku: sku, checkbox: $(this) });
                selectedSkus.push(sku);
            }
        });
        
        if (selectedProducts.length === 0) {
            alert('Please select products to delete');
            return;
        }
        
        if (!confirm('WARNING: This will PERMANENTLY DELETE ' + selectedProducts.length + ' products from Importify.\n\nThis action cannot be undone.\n\nClick OK to permanently delete or Cancel to go back.')) {
            return;
        }
        
        var $btn = $(this);
        var originalText = $btn.text();
        $btn.prop('disabled', true).text('Deleting...');
        
        // Make a single bulk delete request for all selected products
        console.log('Bulk deleting ' + selectedSkus.length + ' products:', selectedSkus);
        
        $.post(importifySupplier.ajaxUrl, {
            action: 'importify_bulk_delete_products',
            nonce: importifySupplier.nonce,
            product_skus: selectedSkus,
            supplier_id: supplierId
        }).done(function(response) {
            console.log('Bulk delete response:', response);
            
            if (response.success) {
                var data = response.data;
                
                // Remove deleted products from table immediately
                selectedProducts.forEach(function(item) {
                    item.checkbox.closest('tr').fadeOut(300, function() {
                        $(this).remove();
                    });
                });
                
                // Reload synced products AND WC products to ensure deleted products reappear in Products tab
                // Clear WC products cache to force refresh
                wcProducts = [];
                setTimeout(function() {
                    loadSyncedProducts();
                    loadWCProducts();  // Reload WC products so deleted items reappear
                }, 300);
                
                $btn.prop('disabled', false).text(originalText);
                updateSyncedBulkActions();
                
                var message = 'Deleted: ' + data.deleted_count + ' products';
                if (data.failed_count > 0) {
                    var failedSkus = data.failed_skus.map(function(item) { return item.sku; }).join(', ');
                    message += '\nFailed: ' + data.failed_count + '\nSKUs: ' + failedSkus;
                }
                alert(message);
            } else {
                $btn.prop('disabled', false).text(originalText);
                updateSyncedBulkActions();
                alert('Error: ' + response.data);
            }
        }).fail(function(xhr, status, error) {
            $btn.prop('disabled', false).text(originalText);
            updateSyncedBulkActions();
            console.error('Bulk delete AJAX failed:', status, error, xhr);
            alert('Error deleting products: ' + error);
        });
    });
    
    // Permanent delete product - with confirmation
    $(document).on('click', '.permanent-delete-btn', function() {
        var btn = $(this);
        var productSku = btn.data('sku');
        var productIndex = btn.data('index');
        
        if (!productSku) {
            alert('Error: Could not identify product. Please refresh and try again.');
            return;
        }
        
        // Show confirmation dialog
        if (!confirm('WARNING: Permanently delete this product from Importify? This action cannot be undone. The product will be removed from the API and will no longer appear in available products.')) {
            return; // User cancelled
        }
        
        btn.prop('disabled', true).text('Deleting...');
        
        $.post(importifySupplier.ajaxUrl, {
            action: 'importify_permanent_delete_product',
            nonce: importifySupplier.nonce,
            product_sku: productSku,
            supplier_id: supplierId
        }, function(response) {
            if (response.success) {
                // Remove the row from the table
                btn.closest('tr').fadeOut(300, function() {
                    $(this).remove();
                    
                    // Update pagination and product count
                    // Clear WC products cache to force refresh and make deleted product reappear in Products tab
                    wcProducts = [];
                    loadSyncedProducts();
                    loadWCProducts();  // Reload WC products so deleted items reappear
                    
                    alert('Product permanently deleted! The product has been removed from Importify and your products have been updated.');
                });
            } else {
                btn.prop('disabled', false).text('Delete');
                alert('Error permanently deleting product: ' + response.data);
            }
        }).fail(function(xhr, status, error) {
            btn.prop('disabled', false).text('Delete');
            var errorMsg = error;
            try {
                var response = JSON.parse(xhr.responseText);
                errorMsg = response.error || response.detail || error;
            } catch (e) {
                // Already have error text
            }
            alert('Error permanently deleting product: ' + errorMsg);
        });
    });
    
    // Sync progress modal: Done button
    $('#sync-done-btn').on('click', function() {
        $('#sync-progress-modal').hide();
        
        // CRITICAL: After sync completes, refresh both synced products AND WC products
        // to ensure recently synced products are immediately marked as synced in the UI
        console.log('Sync complete - updating product sync status across all tabs...');
        
        // Clear WC products to force fresh fetch
        wcProducts = [];
        
        // Load WC products and synced products in parallel, then remark and render
        $.when(
            // Load WC products
            $.post(importifySupplier.ajaxUrl, {
                action: 'importify_get_wc_products',
                nonce: importifySupplier.nonce,
                search: '',
                timestamp: Date.now()
            }).done(function(response) {
                if (response.success) {
                    wcProducts = response.data || [];
                    console.log('[OK] WC products refreshed: ' + wcProducts.length + ' products');
                } else {
                    console.error('Failed to load WC products:', response.error);
                    wcProducts = [];
                }
            }).fail(function(xhr, status, error) {
                console.error('AJAX error loading WC products:', error);
                wcProducts = [];
            })
        ).done(function() {
            // After WC products loaded, refresh synced products
            // This will also trigger markSyncedProducts() and renderWCProducts()
            loadSyncedProducts();
        });
    });
    
    // Sync progress modal: Retry Failed button
    $('#sync-retry-failed-btn').on('click', function() {
        if (syncState.failedProducts.length === 0) {
            alert('No failed products to retry.');
            return;
        }
        
        var failedIds = syncState.failedProducts.map(function(item) {
            return item.product_id;
        });
        
        // Reset validation errors for retry
        failedIds.forEach(function(id) {
            syncState.retryAttempts[id] = 0;
        });
        
        // Reset state for retry
        showSyncProgress('Retrying Failed Products', 'Attempting to sync failed products again...');
        syncState.productIds = failedIds;
        syncState.successCount = 0;  // Reset success count for fresh retry
        syncState.isRunning = true;
        $('#sync-progress-total').text(failedIds.length);
        
        processSyncBatch();
    });
    
    // Initial load
    updateInfoBanner();
    
    // Load all data in parallel:
    // 1. Taxonomies (for category filter and category display)
    // 2. Synced products (for comparison with WC products)
    // 3. WC products (for Products tab display)
    loadTaxonomies();
    
    // IMPORTANT: Wait for BOTH synced products AND WC products to load before marking synced status
    // This ensures syncedProducts is populated before markSyncedProducts() is called, avoiding the race condition
    // where WC products get marked as unsynced when syncedProducts is still empty
    $.when(
        loadSyncedProducts(),
        loadWCProducts()
    ).done(function() {
        // Both AJAX calls have completed - now mark products as synced and render
        console.log('Both WC and synced products loaded. Marking products as synced...');
        markSyncedProducts();
        renderWCProducts();
    }).fail(function(error) {
        console.error('Failed to load products during initial page load:', error);
    });
});
