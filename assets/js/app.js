document.addEventListener('DOMContentLoaded', function () {
  var navbarToggler = document.querySelector('.navbar-toggler[data-mdb-target="#mainNav"]');
  var mainNav = document.querySelector('#mainNav');
  if (navbarToggler && mainNav) {
    navbarToggler.addEventListener('click', function () {
      var isOpen = mainNav.classList.toggle('show');
      navbarToggler.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    mainNav.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () {
        if (window.innerWidth < 992) {
          mainNav.classList.remove('show');
          navbarToggler.setAttribute('aria-expanded', 'false');
        }
      });
    });
  }

  document.querySelectorAll('[data-demo-fill]').forEach(function (button) {
    button.addEventListener('click', function () {
      var email = button.getAttribute('data-email');
      var password = button.getAttribute('data-password');
      var emailInput = document.querySelector('#email');
      var passwordInput = document.querySelector('#password');

      if (emailInput && passwordInput) {
        emailInput.value = email || '';
        passwordInput.value = password || '';
      }
    });
  });

  var orderItemsContainer = document.querySelector('#order-items-container');
  var supplierQuotesContainer = document.querySelector('#supplier-quotes-container');
  var orderItemTemplate = document.querySelector('#order-item-template');
  var supplierQuoteTemplate = document.querySelector('#supplier-quote-template');
  var addOrderItemButton = document.querySelector('[data-add-order-item]');
  var addSupplierQuoteButton = document.querySelector('[data-add-supplier-quote]');
  var trackingEventsContainer = document.querySelector('#tracking-events-container');
  var trackingEventTemplate = document.querySelector('#tracking-event-template');
  var addTrackingEventButton = document.querySelector('[data-add-tracking-event]');

  function getItemOptions() {
    return Array.from(document.querySelectorAll('[data-order-item-row]')).map(function (row, index) {
      var key = row.getAttribute('data-item-key') || String(index);
      var productInput = row.querySelector('input[name*="[product_name]"]');
      var label = (productInput && productInput.value.trim() !== '') ? productInput.value.trim() : 'Produit ' + (index + 1);
      return { key: key, label: label };
    });
  }

  function refreshItemLabels() {
    Array.from(document.querySelectorAll('[data-order-item-row]')).forEach(function (row, index) {
      var label = row.querySelector('[data-item-label]');
      if (label) {
        label.textContent = String(index + 1);
      }
      var removeButton = row.querySelector('[data-remove-order-item]');
      if (removeButton) {
        removeButton.disabled = false;
      }
    });
  }

  function refreshSupplierLabels() {
    Array.from(document.querySelectorAll('[data-supplier-quote-row]')).forEach(function (row, index) {
      var label = row.querySelector('[data-supplier-label]');
      if (label) {
        label.textContent = String(index + 1);
      }
      var removeButton = row.querySelector('[data-remove-supplier-quote]');
      if (removeButton) {
        removeButton.disabled = false;
      }
    });
  }

  function refreshSupplierItemSelects() {
    var options = getItemOptions();
    document.querySelectorAll('[data-item-association]').forEach(function (select) {
      var currentValue = select.value;
      select.innerHTML = '';
      options.forEach(function (option, index) {
        var element = document.createElement('option');
        element.value = option.key;
        element.textContent = 'Produit ' + (index + 1) + ' - ' + option.label;
        if (option.key === currentValue || (currentValue === '' && index === 0)) {
          element.selected = true;
        }
        select.appendChild(element);
      });
    });
  }

  function initializeMdbInputs(scope) {
    if (window.mdb && window.mdb.Input) {
      scope.querySelectorAll('.form-outline').forEach(function (element) {
        new window.mdb.Input(element).update();
      });
    }
  }

  function refreshTrackingLabels() {
    Array.from(document.querySelectorAll('[data-tracking-event-row]')).forEach(function (row, index) {
      var label = row.querySelector('[data-tracking-label]');
      if (label) {
        label.textContent = String(index + 1);
      }
      var removeButton = row.querySelector('[data-remove-tracking-event]');
      if (removeButton) {
        removeButton.disabled = document.querySelectorAll('[data-tracking-event-row]').length === 1;
      }
    });
  }

  function clearOrderItemRow(row) {
    row.querySelectorAll('input, textarea, select').forEach(function (field) {
      if (field.tagName === 'SELECT') {
        field.selectedIndex = 0;
        return;
      }

      if (field.type === 'number') {
        field.value = field.name.indexOf('[quantity]') !== -1 ? '1' : '';
        return;
      }

      field.value = field.name.indexOf('[unit]') !== -1 ? 'pcs' : '';
    });
    initializeMdbInputs(row);
  }

  function clearSupplierQuoteRow(row) {
    row.querySelectorAll('input, textarea, select').forEach(function (field) {
      if (field.tagName === 'SELECT') {
        field.selectedIndex = 0;
        return;
      }

      field.value = '';
    });
    initializeMdbInputs(row);
    refreshSupplierItemSelects();
  }

  if (addOrderItemButton && orderItemsContainer && orderItemTemplate) {
    addOrderItemButton.addEventListener('click', function () {
      var index = document.querySelectorAll('[data-order-item-row]').length;
      var html = orderItemTemplate.innerHTML
        .replaceAll('__INDEX__', String(index))
        .replaceAll('__LABEL__', String(index + 1));
      orderItemsContainer.insertAdjacentHTML('beforeend', html);
      var newRow = orderItemsContainer.lastElementChild;
      initializeMdbInputs(newRow);
      refreshItemLabels();
      refreshSupplierItemSelects();
    });
  }

  if (addSupplierQuoteButton && supplierQuotesContainer && supplierQuoteTemplate) {
    addSupplierQuoteButton.addEventListener('click', function () {
      var index = document.querySelectorAll('[data-supplier-quote-row]').length;
      var html = supplierQuoteTemplate.innerHTML
        .replaceAll('__INDEX__', String(index))
        .replaceAll('__LABEL__', String(index + 1));
      supplierQuotesContainer.insertAdjacentHTML('beforeend', html);
      var newRow = supplierQuotesContainer.lastElementChild;
      initializeMdbInputs(newRow);
      refreshSupplierLabels();
      refreshSupplierItemSelects();
    });
  }

  if (addTrackingEventButton && trackingEventsContainer && trackingEventTemplate) {
    addTrackingEventButton.addEventListener('click', function () {
      var index = document.querySelectorAll('[data-tracking-event-row]').length;
      var html = trackingEventTemplate.innerHTML
        .replaceAll('__INDEX__', String(index))
        .replaceAll('__LABEL__', String(index + 1));
      trackingEventsContainer.insertAdjacentHTML('beforeend', html);
      var newRow = trackingEventsContainer.lastElementChild;
      initializeMdbInputs(newRow);
      refreshTrackingLabels();
    });
  }

  document.addEventListener('click', function (event) {
    var removeOrderButton = event.target.closest('[data-remove-order-item]');
    if (removeOrderButton) {
      var row = removeOrderButton.closest('[data-order-item-row]');
      if (row) {
        if (document.querySelectorAll('[data-order-item-row]').length > 1) {
          row.remove();
        } else {
          clearOrderItemRow(row);
        }
        refreshItemLabels();
        refreshSupplierItemSelects();
      }
    }

    var removeSupplierButton = event.target.closest('[data-remove-supplier-quote]');
    if (removeSupplierButton) {
      var supplierRow = removeSupplierButton.closest('[data-supplier-quote-row]');
      if (supplierRow) {
        if (document.querySelectorAll('[data-supplier-quote-row]').length > 1) {
          supplierRow.remove();
        } else {
          clearSupplierQuoteRow(supplierRow);
        }
        refreshSupplierLabels();
      }
    }

    var removeTrackingButton = event.target.closest('[data-remove-tracking-event]');
    if (removeTrackingButton) {
      var trackingRow = removeTrackingButton.closest('[data-tracking-event-row]');
      if (trackingRow && document.querySelectorAll('[data-tracking-event-row]').length > 1) {
        trackingRow.remove();
        refreshTrackingLabels();
      }
    }
  });

  document.addEventListener('input', function (event) {
    if (event.target.matches('#order-items-container input[name*="[product_name]"]')) {
      refreshSupplierItemSelects();
    }
  });

  refreshItemLabels();
  refreshSupplierLabels();
  refreshSupplierItemSelects();
  refreshTrackingLabels();
});
