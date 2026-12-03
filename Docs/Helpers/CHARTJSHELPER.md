# ChartJSHelper

`ModPress\Includes\Functions\Helpers\ChartJSHelper` creates Chart.js charts from PHP using the `bbsnly/chartjs-php` package and initializes them through the shared `admin.chart.js` asset.

The helper owns chart configuration, canvas markup, Ajax refresh, WordPress nonce/capability registration, and central asset registration. The owning plugin owns chart data, labels, colors, business rules, and endpoint authorization.

## Files

- PHP: `src/Includes/Functions/Helpers/ChartJSHelper.php`
- JavaScript: `src/Assets/js/admin.chart.js`
- Compiled asset: `src/Assets/dist/js/admin.chart.js`

The Chart.js npm package is registered in `package.json` and imported in `admin.chart.js`. No separate Chart.js CDN include is required for ModPress pages that register the Chart.js asset bundle.

## Supported chart types

| Key | PHP wrapper | Chart.js type |
| --- | --- | --- |
| `line` | `LineChart` | `line` |
| `bar` | `BarChart` | `bar` |
| `pie` | `PieChart` | `pie` |
| `doughnut` | `DoughnutChart` | `doughnut` |
| `polarArea` | `PolarAreaChart` | `polarArea` |
| `radar` | `RadarChart` | `radar` |
| `scatter` | `ScatterChart` | `scatter` |
| `bubble` | `BubbleChart` | `bubble` |

Use `supported_types()` to inspect or validate the available chart types:

```php
use ModPress\Includes\Functions\Helpers\ChartJSHelper;

$types = ChartJSHelper::supported_types();
$supported = ChartJSHelper::is_supported( 'line' );
```

Aliases `donut` and `polar` are normalized to `doughnut` and `polarArea`.

## Quick line chart

```php
use ModPress\Includes\Functions\Helpers\ChartJSHelper;

$chart = ChartJSHelper::create(
	'line',
	array( 'January', 'February', 'March' ),
	array(
		ChartJSHelper::dataset(
			'Sales',
			array( 12, 19, 3 ),
			array(
				'borderColor' => '#2563eb',
				'backgroundColor' => 'rgba(37, 99, 235, 0.15)',
				'fill' => true,
				'tension' => 0.35,
			)
		),
	),
	array(
		'responsive' => true,
		'maintainAspectRatio' => false,
		'plugins' => array(
			'legend' => array(
				'display' => true,
			),
		),
	),
	true
);

echo ChartJSHelper::canvas(
	'sales-chart',
	$chart,
	array(
		'height' => '320px',
		'class' => 'modpress-chart-canvas',
	)
);
```

`create()` parameters are:

1. Chart type.
2. Labels.
3. Datasets.
4. Chart.js options.
5. Whether the primary y scale begins at zero.

The fifth argument calls the package's `beginAtZero()` helper and is suitable for bar charts and many line charts.

## Dataset helper

```php
$dataset = ChartJSHelper::dataset(
	'Published',
	array( 8, 14, 21 ),
	array(
		'backgroundColor' => '#2563eb',
		'borderColor' => '#1d4ed8',
		'borderWidth' => 2,
	)
);
```

The third argument may contain Chart.js dataset properties such as:

- `backgroundColor`
- `borderColor`
- `borderWidth`
- `borderRadius`
- `fill`
- `hidden`
- `hoverBackgroundColor`
- `hoverBorderColor`
- `indexAxis`
- `order`
- `stack`
- `tension`
- `parsing`
- `type`

Property names are kept as supplied through the package's `Dataset` object. Use valid Chart.js property names for the chart type.

## Raw Chart.js configuration

The helper accepts a raw chart configuration when package wrapper methods are not enough:

```php
echo ChartJSHelper::canvas(
	'custom-chart',
	array(
		'type' => 'bar',
		'data' => array(
			'labels' => array( 'A', 'B', 'C' ),
			'datasets' => array(
				array(
					'label' => 'Value',
					'data' => array( 10, 20, 30 ),
				),
			),
		),
		'options' => array(
			'responsive' => true,
			'maintainAspectRatio' => false,
			'indexAxis' => 'y',
		),
	)
);
```

Raw configurations should use plain PHP arrays and valid Chart.js JSON values.

## Canvas markup

```php
echo ChartJSHelper::canvas(
	'dashboard-chart',
	$chart,
	array(
		'height' => '360px',
		'width' => '100%',
		'class' => 'border rounded',
		'wrapper_class' => 'position-relative',
		'attributes' => array(
			'aria-label' => __( 'Sales by month', 'modpress' ),
		),
	)
);
```

The rendered markup includes:

- A dedicated relative-positioned chart container.
- A canvas marked with `data-modpress-chart="true"`.
- An encoded Chart.js configuration.
- The chart ID and optional wrapper dimensions.

Chart.js responsiveness requires a dedicated container. Set `height` and/or `width` on the wrapper rather than setting relative height or width directly on the canvas.

Set `maintainAspectRatio` to `false` when a fixed wrapper height should control the chart.

## JavaScript API

The Chart.js asset creates `window.ModPressCharts`.

Initialize dynamically inserted charts:

```js
window.ModPressCharts.initializeAll();
```

Initialize one canvas:

```js
const canvas = document.querySelector('#dashboard-chart');
const chart = window.ModPressCharts.initializeChart(canvas);
```

Retrieve an instance:

```js
const chart = window.ModPressCharts.getInstance(canvas);
```

Refresh an Ajax chart immediately:

```js
await window.ModPressCharts.refresh(canvas);
```

Destroy an instance and remove its refresh timer:

```js
window.ModPressCharts.destroy(canvas);
```

## Ajax charts

Pass an `ajax` configuration to `canvas()`:

```php
echo ChartJSHelper::canvas(
	'live-chart',
	ChartJSHelper::create(
		'line',
		array(),
		array(),
		array(
			'responsive' => true,
			'maintainAspectRatio' => false,
		)
	),
	array(
		'height' => '320px',
		'ajax' => array(
			'url' => admin_url( 'admin-ajax.php?action=modpress_dashboard_chart' ),
			'method' => 'POST',
			'data' => array(
				'nonce' => wp_create_nonce( 'modpress_dashboard_chart' ),
			),
			'labels_path' => 'labels',
			'datasets_path' => 'datasets',
			'options_path' => 'options',
		),
		'refresh' => 30,
	)
);
```

The initial chart uses the supplied PHP chart configuration. The JavaScript loader performs an immediate Ajax request, and repeats it every `refresh` seconds.

The Ajax response shape is:

```json
{
  "labels": ["January", "February", "March"],
  "datasets": [
    {
      "label": "Sales",
      "data": [12, 19, 3],
      "borderColor": "#2563eb"
    }
  ],
  "options": {
    "responsive": true,
    "maintainAspectRatio": false
  }
}
```

`options` is optional. `labels_path`, `datasets_path`, and `options_path` may point into a nested response using dot notation, for example `result.labels`.

## Registering an Ajax endpoint

```php
ChartJSHelper::register_ajax(
	'modpress_dashboard_chart',
	static function ( array $request ): array {
		return array(
			'labels' => array( 'January', 'February', 'March' ),
			'datasets' => array(
				array(
					'label' => __( 'Sales', 'modpress' ),
					'data' => array( 12, 19, 3 ),
					'borderColor' => '#2563eb',
					'backgroundColor' => 'rgba(37, 99, 235, 0.15)',
					'fill' => true,
				),
			),
		);
	},
	array(
		'nonce_action' => 'modpress_dashboard_chart',
		'nonce_name' => 'nonce',
		'nonce' => true,
		'capability' => 'manage_options',
	)
);
```

The callback should validate all plugin-specific request values, then return a plain array containing Chart.js labels, datasets, and optional options.

Every privileged endpoint must:

1. Verify a nonce.
2. Check a named WordPress capability.
3. Sanitize request values with `RequestHelper` or `SanitizationHelper`.
4. Validate post types, taxonomies, meta keys, dates, and limits against allowlists.
5. Return only Chart.js-safe response data.

For publicly readable charts, set `allow_nopriv => true` only when the feature and returned data are intentionally public.

## WordPress data examples

Count posts by status with `WP_Query->found_posts`:

```php
foreach ( $statuses as $status ) {
	$query = new \WP_Query(
		array(
			'post_type' => 'modpress_mod',
			'post_status' => $status,
			'posts_per_page' => 1,
			'fields' => 'ids',
			'no_found_rows' => false,
		)
	);
	$counts[] = (int) $query->found_posts;
	wp_reset_postdata();
}
```

For taxonomy counts:

```php
$terms = get_terms(
	array(
		'taxonomy' => 'modpress_mod_status',
		'hide_empty' => false,
	)
);

$labels = array();
$counts = array();

foreach ( is_array( $terms ) ? $terms : array() as $term ) {
	$labels[] = $term->name;
	$counts[] = (int) $term->count;
}
```

Do not expose unrestricted taxonomy or post type names from request input. Validate them against registered post types and taxonomies before querying.

## Chart types

### Line

Line charts are suitable for trends and time-series data. Include labels and one or more numeric datasets.

```php
ChartJSHelper::create( 'line', $labels, $datasets );
```

### Bar

Bar charts can display category comparisons and support vertical or horizontal layout:

```php
ChartJSHelper::create(
	'bar',
	$labels,
	$datasets,
	array(
		'indexAxis' => 'y',
		'responsive' => true,
	)
);
```

### Pie and doughnut

Pie and doughnut charts usually use one dataset and a label for each value.

```php
ChartJSHelper::create(
	'doughnut',
	array( 'Published', 'Draft', 'Private' ),
	array(
		ChartJSHelper::dataset(
			'Mods',
			array( 12, 5, 3 ),
			array(
				'backgroundColor' => array( '#2563eb', '#f4b400', '#d93025' ),
			)
		),
	)
);
```

### Radar

Radar charts work for multidimensional comparisons:

```php
ChartJSHelper::create( 'radar', $labels, $datasets );
```

### Polar area

Polar area charts use category labels and numeric values:

```php
ChartJSHelper::create( 'polarArea', $labels, $datasets );
```

### Scatter

Scatter datasets use `{x, y}` point objects:

```php
ChartJSHelper::dataset(
	'Values',
	array(
		array( 'x' => 10, 'y' => 20 ),
		array( 'x' => 15, 'y' => 30 ),
	),
);
```

### Bubble

Bubble datasets use `{x, y, r}` point objects:

```php
ChartJSHelper::dataset(
	'Bubbles',
	array(
		array( 'x' => 10, 'y' => 20, 'r' => 5 ),
		array( 'x' => 15, 'y' => 25, 'r' => 8 ),
	),
);
```

## JavaScript callbacks

`bbsnly/chartjs-php` supports raw JavaScript callbacks through `JsExpression`.

```php
use Bbsnly\ChartJs\Config\JsExpression;
use Bbsnly\ChartJs\Config\Options;

$options = ChartJSHelper::options(
	array(
		'plugins' => array(
			'tooltip' => array(
				'callbacks' => array(
					'label' => new JsExpression(
						'function(context) { return context.dataset.label + ": " + context.parsed.y; }'
					),
				),
			),
		),
	)
);
```

Only wrap trusted PHP-owned JavaScript expressions. Never place request input or database text inside `JsExpression`.

Use `inline()` only when the chart includes raw JavaScript callbacks:

```php
echo ChartJSHelper::inline( 'tooltip-chart', $chart, false );
```

Ordinary chart markup should use `canvas()`, because canvas markup is initialized by the ModPress Chart.js asset and can be refreshed dynamically.

## Asset registration

Register the chart bundle through the central asset service:

```php
use ModPress\Includes\Functions\Helpers\ChartJSHelper;

ChartJSHelper::register_assets( $assets, 'page', 'modpress' );
ChartJSHelper::register_assets( $assets, 'group', 'dashboard' );
ChartJSHelper::register_assets( $assets, 'tab', 'analytics' );
```

Do not call `wp_enqueue_script()` or `wp_enqueue_style()` directly for Chart.js. The central Assets service owns script registration and page/group/tab loading.

The chart bundle registers `modpress-admin-chart`, which loads `src/Assets/dist/js/admin.chart.js`.

## JavaScript events

Initialized chart:

```js
canvas.addEventListener('modpress:chart:initialized', (event) => {
	console.log(event.detail.instance);
});
```

Updated by Ajax:

```js
canvas.addEventListener('modpress:chart:updated', (event) => {
	console.log(event.detail.response);
});
```

## Lifecycle

- Initialize all charts after the DOM is ready.
- Dynamic page or tab markup should call `window.ModPressCharts.initializeAll()`.
- Ajax refreshes update existing Chart.js instances instead of recreating them.
- `destroy()` removes the instance and its timer.
- The package's inline renderer destroys/recreates same-ID instances safely when rerendered.
