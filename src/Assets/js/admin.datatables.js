/**
 * Admin DataTables initialization script
 * 
 * @since 1.0.0
 */
import DataTable from 'datatables.net-bs5';
import 'datatables.net-autofill-bs5';
import 'datatables.net-buttons-bs5';
import 'datatables.net-colreorder-bs5';
import 'datatables.net-columncontrol-bs5';
import DateTime from 'datatables.net-datetime';
import 'datatables.net-fixedcolumns-bs5';
import 'datatables.net-fixedheader-bs5';
import 'datatables.net-keytable-bs5';
import 'datatables.net-responsive-bs5';
import 'datatables.net-rowgroup-bs5';
import 'datatables.net-rowreorder-bs5';
import 'datatables.net-scroller-bs5';
import 'datatables.net-searchbuilder-bs5';
/**
 * Initialize DataTables for admin pages.
 *
 * @since 1.0.0
 */
const instances = new WeakMap();
/**
 * Store selected rows for each table instance.
 *
 * @since 1.0.0
 */
const selections = new WeakMap();
/**
 * Parse DataTables options from the table element's dataset.
 *
 * @param {HTMLTableElement} element Table element.
 * @returns {Object} Parsed options.
 * @since 1.0.0
 */
function parseOptions(element) {
  const raw = element.dataset.modpressDatatableOptions
    || element.dataset.modpressDatatablesOptions;

  if (!raw) {
    return {};
  }

  try {
    return JSON.parse(raw);
  } catch (error) {
    console.error('[modpress] Invalid DataTables options', {
      table: element.id || element,
      error,
    });
    return {};
  }
}
/**
 * Initialize a DataTable for the given table element.
 *
 * @param {HTMLTableElement} element Table element.
 * @returns {DataTable|null} Initialized DataTable instance or null on failure.
 * @since 1.0.0
 */
function initializeTable(element) {
  if (!(element instanceof HTMLTableElement)) {
    console.error('[modpress] DataTables target is not a table', element);
    return null;
  }

  if (instances.has(element)) {
    return instances.get(element);
  }

  const options = parseOptions(element);
  if (!options) {
    return null;
  }

  try {
    const browserOptions = { ...options };
    [
      'source',
      'taxonomy',
      'post_type',
      'post_status',
      'hide_empty',
      'meta_search_keys',
      'query_args',
      'table',
      'primary_key',
      'joins',
      'where',
      'row_callback',
      'row_group',
      'child_rows',
      'childRows',
      'server_config',
      'handler',
      'nonce_action',
      'nonce_name',
      'capability',
      'responsive',
      'rowGroup',
      'columnControl',
      'searchBuilder',
      'rowReorder',
      'fixedHeader',
      'fixedColumns',
      'colReorder',
      'keyTable',
      'scroller',
      'checkboxSelection',
    ].forEach((key) => {
      delete browserOptions[key];
    });

    const instance = new DataTable(element, browserOptions);
    instances.set(element, instance);
    selections.set(element, new Set());
    bindAvailabilityFilter(element, instance);
    bindCheckboxSelection(element, instance, options.checkboxSelection === true);
    element.dispatchEvent(new CustomEvent('modpress:datatables:initialized', {
      detail: { instance, table: element },
    }));
    return instance;
  } catch (error) {
    console.error('[modpress] DataTable initialization failed', {
      table: element.id || element,
      options,
      error,
    });
    element.classList.add('modpress-datatables-error');
    return null;
  }
}
/**
 * Bind the availability filter for a DataTable instance.
 *
 * @param {HTMLTableElement} element Table element.
 * @param {DataTable} instance DataTable instance.
 * @since 1.0.0
 */
function bindAvailabilityFilter(element, instance) {
  const pane = element.closest('.tab-pane');
  const filter = pane?.querySelector('select[name$="_available_filter"]');
  if (!filter) {
    return;
  }

  const headers = Array.from(element.querySelectorAll('thead th'));
  const availableIndex = headers.findIndex((header) => header.dataset.field === 'available');
  if (availableIndex < 0) {
    return;
  }

  const applyFilter = () => {
    const selected = filter.value ? String(filter.value) : '';
    const moduleLabel = selected
      ? String(filter.selectedOptions?.[0]?.textContent || '').trim()
      : '';
    instance.column(availableIndex).search(moduleLabel, false, true, true).draw();
  };

  filter.addEventListener('change', applyFilter);
  filter.addEventListener('changed.bs.select', applyFilter);
}
/**
 * Bind the checkbox selection for a DataTable instance.
 *
 * @param {HTMLTableElement} element Table element.
 * @param {DataTable} instance DataTable instance.
 * @param {boolean} enabled Whether checkbox selection is enabled.
 * @since 1.0.0
 */
function bindCheckboxSelection(element, instance, enabled) {
  if (!enabled) {
    return;
  }

  const selected = selections.get(element) || new Set();
  selections.set(element, selected);

  const dispatchSelection = () => {
    element.dispatchEvent(new CustomEvent('modpress:datatables:selectionchange', {
      detail: {
        instance,
        table: element,
        ids: Array.from(selected),
      },
    }));
  };

  const syncCheckboxes = () => {
    const checkboxes = Array.from(element.querySelectorAll('tbody .modpress-row-checkbox'));
    checkboxes.forEach((checkbox) => {
      checkbox.checked = selected.has(String(checkbox.value || '').trim());
    });

    const header = element.querySelector('thead .modpress-select-all');
    if (header) {
      header.checked = checkboxes.length > 0 && checkboxes.every((checkbox) => checkbox.checked);
      header.indeterminate = !header.checked && checkboxes.some((checkbox) => checkbox.checked);
    }
  };

  element.addEventListener('change', (event) => {
    const checkbox = event.target.closest('.modpress-row-checkbox');
    if (checkbox) {
      const id = String(checkbox.value || '').trim();
      if (checkbox.checked) {
        selected.add(id);
      } else {
        selected.delete(id);
      }
      syncCheckboxes();
      dispatchSelection();
      return;
    }

    const header = event.target.closest('.modpress-select-all');
    if (header) {
      element.querySelectorAll('tbody .modpress-row-checkbox').forEach((checkbox) => {
        const id = String(checkbox.value || '').trim();
        checkbox.checked = header.checked;
        if (header.checked) {
          selected.add(id);
        } else {
          selected.delete(id);
        }
      });
      header.indeterminate = false;
      dispatchSelection();
    }
  });

  instance.on('draw', syncCheckboxes);
  syncCheckboxes();
}
/**
 * Initialize all DataTables within the given root element.
 *
 * @param {HTMLElement} root Root element to search for tables.
 * @since 1.0.0
 */
function initializeAll(root = document) {
  root.querySelectorAll('table[data-modpress-datatable="true"]').forEach((element) => {
    if (element.dataset.modpressDatatableLazy === 'true') {
      return;
    }
    initializeTable(element);
  });
}
/**
 * Initialize lazy DataTables when a collapsible section is shown.
 *
 * @param {Event} event The collapse event.
 * @since 1.0.0
 */
document.addEventListener('shown.bs.collapse', (event) => {
  event.target.querySelectorAll(
    'table[data-modpress-datatable="true"][data-modpress-datatable-lazy="true"]',
  ).forEach((element) => {
    initializeTable(element);
  });
});
/**
 * Expose the DataTables API for ModPress.
 *
 * @property {Function} initializeAll Initialize all DataTables within a root element.
 * @property {Function} initializeTable Initialize a single DataTable.
 * @property {Function} getInstance Get the DataTable instance for a table element.
 * @property {Function} getSelectedIds Get the selected row IDs for a table element.
 * @property {Function} clearSelection Clear the selection for a table element.
 * @since 1.0.0
 */
window.modpressDataTables = Object.freeze({
  initializeAll,
  initializeTable,
  getInstance(element) {
    return instances.get(element) || null;
  },
  getSelectedIds(element) {
    return element ? Array.from(selections.get(element) || []) : [];
  },
  clearSelection(element) {
    if (!element) {
      return;
    }
    selections.get(element)?.clear();
    element.querySelectorAll('.modpress-row-checkbox').forEach((checkbox) => {
      checkbox.checked = false;
    });
    const header = element.querySelector('thead .modpress-select-all');
    if (header) {
      header.checked = false;
      header.indeterminate = false;
    }
  },
});
/**
 * Initialize all DataTables on page load.
 *
 * @since 1.0.0
 */
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => initializeAll());
} else {
  initializeAll();
}