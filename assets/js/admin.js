/**
 * Importify B2B Supplier Sync Admin JavaScript
 */

(function ($) {
  "use strict";

  // Initialize on document ready
  $(document).ready(function () {
    initDashboard();
    initProducts();
  });

  /**
   * Dashboard functionality
   */
  function initDashboard() {
    if ($(".importify-dashboard").length === 0) return;

    // Copy token button
    $(".copy-token-btn").on("click", function () {
      var tokenInput = $(this).siblings("input");
      tokenInput.select();
      document.execCommand("copy");

      var btn = $(this);
      btn.text("Copied!");
      setTimeout(function () {
        btn.text("Copy");
      }, 2000);
    });

    // Copy URL button
    $(".copy-url-btn").on("click", function () {
      var urlInput = $(this).siblings("input");
      urlInput.select();
      document.execCommand("copy");

      var btn = $(this);
      btn.text("Copied!");
      setTimeout(function () {
        btn.text("Copy");
      }, 2000);
    });

    // Sync products button
    $(".sync-products-btn").on("click", function () {
      var btn = $(this);
      btn.prop("disabled", true).text("Syncing...");

      $.post(
        importifySupplier.ajaxUrl,
        {
          action: "importify_sync_products",
          nonce: importifySupplier.nonce,
          supplier:
            importifySupplier.supplierId || importifySupplier.supplier_id || "",
        },
        function (response) {
          if (response.success) {
            alert("Products synced successfully!");
            location.reload();
          } else {
            alert("Error: " + response.data);
          }
          btn.prop("disabled", false).text("Sync Products to Backend");
        }
      );
    });
  }

  /**
   * Products page functionality
   */
  function initProducts() {
    if ($(".importify-products-page").length === 0) return;

    // Refresh products button
    $("#refresh-products-btn").on("click", function () {
      var btn = $(this);
      btn.prop("disabled", true).text("Refreshing...");

      $.post(
        importifySupplier.ajaxUrl,
        {
          action: "importify_refresh_products",
          nonce: importifySupplier.nonce,
        },
        function (response) {
          if (response.success) {
            location.reload();
          } else {
            alert("Error: " + response.data);
          }
          btn.prop("disabled", false).text("Refresh Products");
        }
      );
    });

    // Select all checkbox
    $("#select-all-products").on("change", function () {
      $(".product-checkbox").prop("checked", $(this).prop("checked"));
    });

    // Save selection button
    $("#save-selection-btn").on("click", function () {
      var selectedProducts = [];
      $(".product-checkbox:checked").each(function () {
        selectedProducts.push($(this).val());
      });

      var btn = $(this);
      btn.prop("disabled", true).text("Saving...");

      $.post(
        importifySupplier.ajaxUrl,
        {
          action: "importify_save_product_selection",
          nonce: importifySupplier.nonce,
          product_ids: selectedProducts,
        },
        function (response) {
          if (response.success) {
            alert("Selection saved successfully!");
            location.reload();
          } else {
            alert("Error: " + response.data);
          }
          btn.prop("disabled", false).text("Save Selection");
        }
      );
    });

    // Export CSV button
    $("#export-csv-btn").on("click", function () {
      var selectedProducts = [];
      $(".product-checkbox:checked").each(function () {
        selectedProducts.push($(this).val());
      });

      if (selectedProducts.length === 0) {
        alert("Please select at least one product");
        return;
      }

      // Create form and submit to download CSV
      var form = $("<form>", {
        method: "POST",
        action: importifySupplier.ajaxUrl,
      });

      form.append(
        $("<input>", {
          type: "hidden",
          name: "action",
          value: "importify_export_csv",
        })
      );

      form.append(
        $("<input>", {
          type: "hidden",
          name: "nonce",
          value: importifySupplier.nonce,
        })
      );

      form.append(
        $("<input>", {
          type: "hidden",
          name: "product_ids",
          value: selectedProducts.join(","),
        })
      );

      $("body").append(form);
      form.submit();
      form.remove();
    });

    // Sync selected products button
    $("#sync-selected-btn").on("click", function () {
      var selectedProducts = [];
      $(".product-checkbox:checked").each(function () {
        selectedProducts.push($(this).val());
      });

      if (selectedProducts.length === 0) {
        alert("Please select at least one product");
        return;
      }

      if (
        !confirm(
          "Sync " + selectedProducts.length + " selected products to Importify?"
        )
      ) {
        return;
      }

      var btn = $(this);
      btn.prop("disabled", true).text("Syncing...");

      $.post(
        importifySupplier.ajaxUrl,
        {
          action: "importify_sync_products",
          nonce: importifySupplier.nonce,
          product_ids: selectedProducts,
          supplier:
            importifySupplier.supplierId || importifySupplier.supplier_id || "",
        },
        function (response) {
          if (response.success) {
            alert("Products synced successfully!");
            location.reload();
          } else {
            alert("Error: " + response.data);
          }
          btn.prop("disabled", false).text("Sync Selected");
        }
      );
    });
  }
})(jQuery);
