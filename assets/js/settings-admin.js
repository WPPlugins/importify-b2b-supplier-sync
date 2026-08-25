/* Settings page scripts extracted from admin/settings.php */
jQuery(document).ready(function($) {
    console.log('Importify B2B Supplier Sync Settings Loaded');

    if (importifySupplier.currentCurrency) {
        $('#supplier_currency').val(importifySupplier.currentCurrency);
        console.log('Loaded current currency:', importifySupplier.currentCurrency);
    }

    // Save currency
    $('#save-currency-btn').on('click', function() {
        const supplierId = importifySupplier.supplierId || '';
        const accountApiToken = importifySupplier.apiToken || '';
        const selectedCurrency = $('#supplier_currency').val();
        const apiUrl = importifySupplier.apiUrl || 'http://importify.co.za/api';

        const currencySymbols = {
            'AFN': '؋','ALL': 'L','DZD': 'دج','EUR': '€','AOA': 'Kz','XCD': '$','ARS': '$','AMD': '֏','AWG': 'ƒ','AUD': 'A$','AZN': '₼','BSD': '$','BHD': '.د.ب','BDT': '৳','BBD': '$','BYN': 'Br','BZD': '$','XOF': 'CFA','BTN': 'Nu.','BOB': 'Bs.','BAM': 'KM','BWP': 'P','BRL': 'R$','BND': '$','BGN': 'лв','BIF': 'FBu','KHR': '៛','XAF': 'FCFA','CAD': 'C$','CVE': '$','CLP': '$','CNY': '¥','COP': '$','KMF': 'CF','CDF': 'FC','CRC': '₡','HRK': 'kn','CUP': '$','CZK': 'Kč','DKK': 'kr','DJF': 'Fdj','DOP': '$','EGP': 'E£','SVC': '$','ERN': 'Nfk','SZL': 'L','ETB': 'Br','FJD': '$','GMD': 'D','GEL': '₾','GHS': '₵','GTQ': 'Q','GNF': 'FG','GYD': '$','HTG': 'G','HNL': 'L','HKD': 'HK$','HUF': 'Ft','ISK': 'kr','INR': '₹','IDR': 'Rp','IRR': '﷼','IQD': 'ع.د','ILS': '₪','JMD': '$','JPY': '¥','JOD': 'د.ا','KZT': '₸','KES': 'KSh','KPW': '₩','KRW': '₩','KWD': 'د.ك','KGS': 'с','LAK': '₭','LBP': 'ل.ل','LSL': 'L','LRD': '$','LYD': 'ل.د','CHF': 'Fr','MGA': 'Ar','MWK': 'MK','MYR': 'RM','MVR': 'Rf','MRU': 'UM','MUR': '₨','MXN': 'Mex$','MDL': 'L','MNT': '₮','MAD': 'د.م.','MZN': 'MT','MMK': 'K','NAD': '$','NPR': 'रु','NZD': 'NZ$','NIO': 'C$','NGN': '₦','MKD': 'ден','NOK': 'kr','OMR': 'ر.ع.','PKR': '₨','PAB': 'B/.','PGK': 'K','PYG': '₲','PEN': 'S/','PHP': '₱','PLN': 'zł','QAR': 'ر.ق','RON': 'lei','RUB': '₽','RWF': 'FRw','WST': 'T','STN': 'Db','SAR': '﷼','RSD': 'дин.','SCR': '₨','SLL': 'Le','SGD': 'S$','SBD': '$','SOS': 'Sh','ZAR': 'R','SSP': '£','LKR': 'Rs','SDG': 'ج.س.','SRD': '$','SEK': 'kr','SYP': '£S','TWD': 'NT$','TJS': 'ЅМ','TZS': 'TSh','THB': '฿','TOP': 'T$','TTD': '$','TND': 'د.ت','TRY': '₺','TMT': 'm','UGX': 'USh','UAH': '₴','AED': 'د.إ','GBP': '£','USD': '$','UYU': '$','UZS': 'сўм','VUV': 'VT','VES': 'Bs.','VND': '₫','YER': '﷼','ZMW': 'ZK','ZWL': '$'
        };

        if (!supplierId || !accountApiToken) {
            alert('Supplier ID or API token not found. Please set up your account first.');
            return;
        }

        if (!selectedCurrency) {
            alert('Please select a currency');
            return;
        }

        const $btn = $('#save-currency-btn');
        const $msg = $('#currency-message');
        const originalText = $btn.text();
        const currencySymbol = currencySymbols[selectedCurrency] || '$';

        $btn.prop('disabled', true).text('Saving...');
        $msg.hide();

        $.ajax({
            url: apiUrl + '/v2/supplier/' + supplierId + '/marketplace/',
            method: 'PATCH',
            contentType: 'application/json',
            headers: {
                'Authorization': 'Token ' + accountApiToken
            },
            data: JSON.stringify({
                currency: selectedCurrency,
                currency_symbol: currencySymbol
            }),
            timeout: 10000
        }).done(function(response) {
            if (response.success) {
                $.post(importifySupplier.ajaxUrl, {
                    action: 'importify_save_currency',
                    nonce: importifySupplier.nonce,
                    currency: selectedCurrency,
                    currency_symbol: currencySymbol
                }).done(function() {
                    $msg.html('<span style="color: #10b981; font-weight: bold;">✓ Currency updated successfully!</span>').show();
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                }).fail(function() {
                    $msg.html('<span style="color: #ef4444;">✗ Error saving to WordPress</span>').show();
                    $btn.prop('disabled', false).text(originalText);
                });
            } else {
                const errorMsg = response.message || 'Unknown error';
                $msg.html('<span style="color: #ef4444;">✗ ' + errorMsg + '</span>').show();
                $btn.prop('disabled', false).text(originalText);
            }
        }).fail(function(xhr) {
            let errorMessage = 'Failed to update currency';

            if (xhr.status === 401) {
                errorMessage = 'Authentication failed. Invalid or expired API token.';
            } else if (xhr.status === 400) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    errorMessage = response.error || errorMessage;
                } catch (e) {
                    errorMessage = 'Invalid request';
                }
            } else if (xhr.status === 0) {
                errorMessage = 'Connection failed. Check API URL and server status.';
            }

            $msg.html('<span style="color: #ef4444;">✗ ' + errorMessage + '</span>').show();
            $btn.prop('disabled', false).text(originalText);
        });
    });

    $('#connect-btn').on('click', function() {
        var apiUrl = $('#api_url').val();
        var apiToken = $('#api_token').val();

        if (!apiUrl || !apiToken) {
            alert('Please enter both API URL and API Token');
            return;
        }

        $(this).prop('disabled', true).text('Connecting...');

        $.ajax({
            url: apiUrl + '/auth/validate-account-token/',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ token: apiToken }),
            timeout: 10000,
            xhrFields: { withCredentials: false }
        }).done(function(data) {
            if (!data) {
                alert('Empty response from server. Please try again.');
                $('#connect-btn').prop('disabled', false).text('Connect Account');
                return;
            }

            if (data.valid && data.account_type === 'supplier') {
                $.post(importifySupplier.ajaxUrl, {
                    action: 'importify_clear_settings',
                    nonce: importifySupplier.nonce
                }).always(function() {
                    $.post(importifySupplier.ajaxUrl, {
                        action: 'importify_save_settings',
                        nonce: importifySupplier.nonce,
                        api_url: apiUrl,
                        api_token: apiToken,
                        username: data.username || '',
                        email: data.email || '',
                        business_name: data.business_name || '',
                        account_type: data.account_type,
                        supplier_id: data.supplier_id || '',
                        supplier_api_endpoint: data.supplier_api_endpoint || '',
                        is_premium: data.is_premium ? 1 : 0
                    }).done(function() {
                        alert('Account connected successfully!');
                        location.reload();
                    }).fail(function(xhr, status, error) {
                        alert('Connected but failed to save settings. Error: ' + error);
                        $('#connect-btn').prop('disabled', false).text('Connect Account');
                    });
                });
            } else if (data.valid && data.account_type !== 'supplier') {
                alert('This token is for a merchant account. Please use a supplier account token.');
                $('#connect-btn').prop('disabled', false).text('Connect Account');
            } else {
                alert('Invalid token. Please check and try again.');
                $('#connect-btn').prop('disabled', false).text('Connect Account');
            }
        }).fail(function(xhr) {
            var errorMessage = 'Failed to verify token. Please check your API URL and token.';
            if (xhr.status === 401) {
                errorMessage = 'Token authentication failed (401). The API token is invalid, expired, or does not have the required permissions. Please verify the token is correct and active on your Importify account.';
            } else if (xhr.status === 403) {
                errorMessage = 'Access forbidden (403). Your account does not have permission to perform this action. Please check your account status and permissions.';
            } else if (xhr.status === 404) {
                errorMessage = 'API endpoint not found (404). Please verify your API URL is correct. It should be something like https://importify.co.za/api';
            } else if (xhr.status === 0) {
                errorMessage = 'Network connection failed. Unable to reach the API server. Please verify:' +
                    '\n- Your API URL is correct (e.g., https://importify.co.za/api)\n' +
                    '- Your internet connection is working\n' +
                    '- The API server is available and responding';
            }
            alert(errorMessage);
            $('#connect-btn').prop('disabled', false).text('Connect Account');
        });
    });

    $('#disconnect-btn').on('click', function() {
        if (!confirm('Are you sure you want to disconnect? This will clear all settings.')) {
            return;
        }

        $(this).prop('disabled', true).text('Disconnecting...');

        $.post(importifySupplier.ajaxUrl, {
            action: 'importify_clear_settings',
            nonce: importifySupplier.nonce
        }).done(function() {
            alert('Disconnected successfully');
            location.reload();
        }).fail(function(xhr, status, error) {
            alert('Failed to disconnect. Error: ' + error);
            $('#disconnect-btn').prop('disabled', false).text('Disconnect Account');
        });
    });

    $('#sync-token-btn').on('click', function() {
        const supplierId = importifySupplier.supplierId || '';

        if (!supplierId) {
            alert('Supplier ID not found. Please set up your account first.');
            return;
        }

        $(this).prop('disabled', true).text('Syncing...');

        $.post(importifySupplier.ajaxUrl, {
            action: 'importify_sync_token',
            supplier_id: supplierId,
            nonce: importifySupplier.nonce
        }).done(function(response) {
            if (response.success) {
                alert('API token synchronized successfully!');
                location.reload();
            } else {
                alert('Failed to sync token: ' + (response.data || 'Unknown error'));
                $('#sync-token-btn').prop('disabled', false).text('Sync API Token');
            }
        }).fail(function(xhr, status, error) {
            alert('Failed to sync token. Error: ' + error);
            $('#sync-token-btn').prop('disabled', false).text('Sync API Token');
        });
    });
});
