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
import 'datatables.net-select-bs5';

const instances = new WeakMap();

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
});

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => initializeAll());
} else {
  initializeAll();
}