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
//import 'datatables.net-select-bs5';

const instances = new WeakMap();
const selections = new WeakMap();

function parseOptions(element) {
  const raw = element.dataset.modpressDatatableOptions
    || element.dataset.modpressDatatablesOptions;

  if (!raw) {
    return {};
  }

  try {
    return JSON.parse(raw);
  } catch (error) {
    console.error('[ModPress] Invalid DataTables options', {
      table: element.id || element,
      error,
    });
    return {};
  }
}

function initializeTable(element) {
  if (!(element instanceof HTMLTableElement)) {
    console.error('[ModPress] DataTables target is not a table', element);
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
    const instance = new DataTable(element, options);
    instances.set(element, instance);
    selections.set(element, new Set());
    bindCheckboxSelection(element, instance);
    element.dispatchEvent(new CustomEvent('modpress:datatables:initialized', {
      detail: { instance, table: element },
    }));
    return instance;
  } catch (error) {
    console.error('[ModPress] DataTable initialization failed', {
      table: element.id || element,
      options,
      error,
    });
    element.classList.add('modpress-datatables-error');
    return null;
  }
}

function bindCheckboxSelection(element, instance) {
  if (!element.querySelector('.modpress-select-all')) {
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
      const row = checkbox.closest('tr');
      if (row && instance.row) {
        checkbox.checked ? instance.row(row).select() : instance.row(row).deselect();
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
        checkbox.checked ? selected.add(id) : selected.delete(id);
        const row = checkbox.closest('tr');
        if (row && instance.row) {
          checkbox.checked ? instance.row(row).select() : instance.row(row).deselect();
        }
      });
      header.indeterminate = false;
      dispatchSelection();
    }
  });

  instance.on('draw', syncCheckboxes);
  syncCheckboxes();
}

function initializeAll(root = document) {
  root.querySelectorAll('table[data-modpress-datatable="true"]').forEach((element) => {
    initializeTable(element);
  });
}

window.ModPressDataTables = Object.freeze({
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

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => initializeAll());
} else {
  initializeAll();
}