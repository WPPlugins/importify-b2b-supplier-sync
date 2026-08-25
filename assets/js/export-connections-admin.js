/* Export & Connections page scripts extracted from admin/export-connections.php */
jQuery(document).ready(function($) {
    const supplierId = importifySupplier.supplierId || "";
    const apiUrl = importifySupplier.apiUrl || "";

    function updateCopyButton($btn, copiedText, defaultText) {
        $btn.text(copiedText);
        setTimeout(function() {
            $btn.text(defaultText);
        }, 2000);
    }

    $(".tab-btn").on("click", function() {
        const tab = $(this).data("tab");
        $(".tab-btn").removeClass("active");
        $(this).addClass("active");
        $(".tab-content").removeClass("active");
        $("#tab-" + tab).addClass("active");

        if (tab === "connections") {
            loadConnections();
        }
    });

    $("#copy-api-url-btn").on("click", function() {
        const url = $("#public-api-url").text().trim();
        navigator.clipboard.writeText(url).then(function() {
            updateCopyButton($("#copy-api-url-btn"), "Copied!", "Copy URL");
        });
    });

    $("#copy-token-btn").on("click", function() {
        const token = $("#api-token").text().trim();
        navigator.clipboard.writeText(token).then(function() {
            updateCopyButton($("#copy-token-btn"), "Copied!", "Copy Token");
        });
    });

    $("#copy-merchant-token-btn").on("click", function() {
        const token = $("#merchant-api-token").text().trim();
        navigator.clipboard.writeText(token).then(function() {
            updateCopyButton($("#copy-merchant-token-btn"), "Copied!", "Copy Merchant Token");
        });
    });

    $("#test-export-btn").on("click", function() {
        const btn = $(this);
        btn.prop("disabled", true).text("Testing...");

        const proxyEndpoint = apiUrl + "/v2/public/supplier/" + supplierId + "/products-proxy/";

        $.ajax({
            url: proxyEndpoint,
            type: "GET",
            dataType: "json",
            success: function(response) {
                if (response.products) {
                    const products = response.products;
                    if (products.length === 0) {
                        alert("Success! But no products found. Please sync products first from the Products page.");
                        $("#export-json-preview").val('{\n  "message": "No products synced yet. Go to Products page and sync some products."\n}');
                    } else {
                        $("#export-json-preview").val(JSON.stringify(response, null, 2));
                        alert("Success! Found " + products.length + " products. See preview below.");
                    }
                    $("#export-test-result").slideDown();
                    $("#synced-count").text(products.length);
                    $("#active-count").text(products.length);
                } else {
                    alert("Success! But invalid response format. Check the endpoint.");
                    $("#export-json-preview").val(JSON.stringify(response, null, 2));
                    $("#export-test-result").slideDown();
                }
            },
            error: function(xhr, status, error) {
                let errorMsg = "Error fetching from marketplace endpoint:\n\n";
                if (xhr.status === 404) {
                    errorMsg += "Endpoint not found (404). Make sure:\n";
                    errorMsg += "- Supplier has products synced\n";
                    errorMsg += "- Django proxy endpoint is accessible\n";
                } else if (xhr.status === 0) {
                    errorMsg += "Network error. Check:\n";
                    errorMsg += "- Importify Server is running\n";
                    errorMsg += "- Your internet connection\n";
                } else {
                    errorMsg += "Status: " + xhr.status + "\n";
                    errorMsg += "Error: " + error + "\n";
                }
                errorMsg += "\nUsing proxy endpoint: " + proxyEndpoint;
                alert(errorMsg);
                console.error("Marketplace endpoint test error:", xhr, status, error);
            },
            complete: function() {
                btn.prop("disabled", false).text("Test JSON Export");
            }
        });
    });

    function refreshStats() {
        const proxyEndpoint = apiUrl + "/v2/public/supplier/" + supplierId + "/products-proxy/";

        $.ajax({
            url: proxyEndpoint,
            type: "GET",
            dataType: "json",
            success: function(response) {
                console.log("Marketplace stats response:", response);
                if (response.products && Array.isArray(response.products)) {
                    const totalProducts = response.products.length;
                    $("#synced-count").text(totalProducts);
                    $("#active-count").text(totalProducts);
                    console.log("Updated product count:", totalProducts);
                } else {
                    console.warn("Invalid response format from marketplace endpoint");
                    $("#synced-count").text("0");
                    $("#active-count").text("0");
                }
            },
            error: function(xhr, status, error) {
                console.warn("Marketplace endpoint fetch error:", error, xhr);
                $("#synced-count").text("0");
                $("#active-count").text("0");
            }
        });
    }

    $("#refresh-stats-btn").on("click", refreshStats);
    refreshStats();

    function loadConnections() {
        $("#connections-loading").show();
        $("#connections-table").hide();
        $("#no-connections").hide();

        $.ajax({
            url: importifySupplier.ajaxUrl,
            type: "POST",
            data: {
                action: "importify_get_connections",
                nonce: importifySupplier.nonce,
                supplier_id: supplierId
            },
            success: function(response) {
                if (response.success && response.data.length > 0) {
                    renderConnections(response.data);
                    $("#connections-table").show();
                } else {
                    $("#no-connections").show();
                }
            },
            error: function() {
                $("#no-connections").show();
            },
            complete: function() {
                $("#connections-loading").hide();
            }
        });
    }

    function renderConnections(connections) {
        const tbody = $("#connections-tbody");
        tbody.empty();

        connections.forEach(function(conn) {
            const row = $("<tr>");
            row.append($("<td>").text(conn.merchant_name || "N/A"));
            row.append($("<td>").text(conn.store_name || "N/A"));
            row.append($("<td>").text(conn.imported_products || 0));
            row.append($("<td>").text(conn.last_sync || "Never"));
            row.append($("<td>").html(
                conn.is_active
                    ? '<span style="color: #2e7d32;">● Active</span>'
                    : '<span style="color: #d32f2f;">● Inactive</span>'
            ));
            row.append($("<td>").html(
                '<button class="button button-small" onclick="viewConnection(' + conn.id + ')">View</button>'
            ));
            tbody.append(row);
        });
    }
});
