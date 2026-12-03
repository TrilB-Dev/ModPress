/**
 * ModPress Chart.js initializer
 *
 * @since 1.0.0
 */
import Chart from 'chart.js/auto';

window.Chart = Chart;

const instances = new WeakMap();
const refreshTimers = new WeakMap();

function parseJsonAttribute(canvas, name) {
  const raw = canvas.getAttribute(name);
  if (!raw) {
    return null;
  }

  try {
    return JSON.parse(raw);
  } catch (error) {
    console.error('[ModPress] Invalid Chart.js JSON.', {
      canvas: canvas.id || null,
      attribute: name,
      error,
    });
    return null;
  }
}

function getNestedValue(source, path) {
  if (!path) {
    return undefined;
  }
  return String(path).split('.').reduce((value, key) => (
    value !== null && value !== undefined ? value[key] : undefined
  ), source);
}

function normalizeConfig(canvas, baseConfig) {
  let config;
  try {
    config = baseConfig && typeof baseConfig === 'object'
      ? JSON.parse(JSON.stringify(baseConfig))
      : { type: 'bar', data: { labels: [], datasets: [] }, options: { responsive: true } };
  } catch (error) {
    config = { type: 'bar', data: { labels: [], datasets: [] }, options: { responsive: true } };
  }

  config.type = String(config.type || 'bar');
  config.data = config.data && typeof config.data === 'object'
    ? config.data
    : { labels: [], datasets: [] };
  config.data.labels = Array.isArray(config.data.labels) ? config.data.labels : [];
  config.data.datasets = Array.isArray(config.data.datasets) ? config.data.datasets : [];
  config.options = config.options && typeof config.options === 'object'
    ? config.options
    : { responsive: true };
  config.options.responsive = true;

  return config;
}

function applyAjaxData(instance, canvas, response, ajax) {
  if (!response || typeof response !== 'object') {
    throw new Error('Chart.js Ajax response must be an object.');
  }

  const labels = getNestedValue(response, ajax.labels_path || 'labels');
  const datasets = getNestedValue(response, ajax.datasets_path || 'datasets');
  const options = getNestedValue(response, ajax.options_path || 'options');

  if (!Array.isArray(labels) || !Array.isArray(datasets)) {
    throw new Error('Chart.js Ajax response must contain array labels and datasets.');
  }

  instance.data.labels = labels;
  instance.data.datasets = datasets;
  if (options && typeof options === 'object') {
    instance.config.options = options;
  }
  instance.update();

  canvas.dispatchEvent(new CustomEvent('modpress:chart:updated', {
    detail: { instance, canvas, response },
  }));
}

async function refreshChart(instance, canvas, ajax) {
  if (!ajax || !ajax.url) {
    return;
  }

  const method = String(ajax.type || 'POST').toUpperCase();
  const extraData = ajax.data && typeof ajax.data === 'object' ? ajax.data : {};
  let request;

  if (method === 'POST') {
    const body = new URLSearchParams();
    Object.entries(extraData).forEach(([key, value]) => {
      if (Array.isArray(value)) {
        value.forEach((item) => body.append(key + '[]', String(item)));
      } else if (value !== null && value !== undefined) {
        body.append(key, String(value));
      }
    });
    request = fetch(ajax.url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body,
    });
  } else {
    const url = new URL(ajax.url, window.location.href);
    Object.entries(extraData).forEach(([key, value]) => {
      if (Array.isArray(value)) {
        value.forEach((item) => url.searchParams.append(key + '[]', String(item)));
      } else if (value !== null && value !== undefined) {
        url.searchParams.set(key, String(value));
      }
    });
    request = fetch(url.toString(), {
      method: 'GET',
      credentials: 'same-origin',
    });
  }

  try {
    const response = await request;
    if (!response.ok) {
      throw new Error(`Chart.js Ajax request failed with HTTP ${response.status}.`);
    }
    const payload = await response.json();
    applyAjaxData(instance, canvas, payload, ajax);
  } catch (error) {
    console.error('[ModPress] Chart.js Ajax refresh failed.', {
      canvas: canvas.id || null,
      url: ajax.url,
      error,
    });
  }
}

function bindRefresh(instance, canvas, ajax) {
  const seconds = Number.parseInt(canvas.dataset.modpressChartRefresh || '0', 10);
  if (!ajax || !seconds || seconds < 1) {
    return;
  }

  const timer = window.setInterval(() => refreshChart(instance, canvas, ajax), seconds * 1000);
  refreshTimers.set(canvas, timer);
}

function initializeChart(canvas) {
  if (!(canvas instanceof HTMLCanvasElement)) {
    console.error('[ModPress] Chart.js target is not a canvas.', canvas);
    return null;
  }

  if (instances.has(canvas)) {
    return instances.get(canvas);
  }

  const baseConfig = parseJsonAttribute(canvas, 'data-modpress-chart-config');
  if (!baseConfig) {
    console.error('[ModPress] Missing Chart.js configuration.', canvas.id || null);
    return null;
  }

  const config = normalizeConfig(canvas, baseConfig);
  const ajax = parseJsonAttribute(canvas, 'data-modpress-chart-ajax');

  try {
    const instance = new Chart(canvas, config);
    instances.set(canvas, instance);
    bindRefresh(instance, canvas, ajax);

    canvas.dispatchEvent(new CustomEvent('modpress:chart:initialized', {
      detail: { instance, canvas },
    }));

    if (ajax) {
      refreshChart(instance, canvas, ajax);
    }

    return instance;
  } catch (error) {
    console.error('[ModPress] Chart.js initialization failed.', {
      canvas: canvas.id || null,
      config,
      error,
    });
    canvas.classList.add('modpress-chart-error');
    return null;
  }
}

function initializeAll(root = document) {
  root.querySelectorAll('canvas[data-modpress-chart="true"]').forEach((canvas) => {
    initializeChart(canvas);
  });
}

window.ModPressCharts = Object.freeze({
  initializeAll,
  initializeChart,
  getInstance(canvas) {
    return instances.get(canvas) || null;
  },
  refresh(canvas) {
    const instance = instances.get(canvas);
    if (!instance) {
      return Promise.resolve(false);
    }
    const ajax = parseJsonAttribute(canvas, 'data-modpress-chart-ajax');
    if (!ajax) {
      return Promise.resolve(false);
    }
    return refreshChart(instance, canvas, ajax).then(() => true);
  },
  destroy(canvas) {
    const instance = instances.get(canvas);
    if (instance) {
      instance.destroy();
      instances.delete(canvas);
    }
    const timer = refreshTimers.get(canvas);
    if (timer) {
      window.clearInterval(timer);
      refreshTimers.delete(canvas);
    }
  },
});

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => initializeAll());
} else {
  initializeAll();
}