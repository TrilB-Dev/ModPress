# DataTablesHelper

`ModPress\Includes\Functions\Helpers\DataTablesHelper` creates Bootstrap 5 DataTables and owns their WordPress server-side Ajax integration.

The public-facing PHP API is:

- `DataTablesHelper::table()` renders and configures a table.
- `DataTablesHelper::register_ajax_endpoint()` registers the generic `modpress_datatables` Ajax action.
- `DataTablesHelper::register_assets()` registers the DataTables CSS and JavaScript bundle.
- `DataTablesHelper::supported_extensions()` lists bundled DataTables extensions.
- `DataTablesHelper::is_extension_supported()` checks one extension key.

Ajax registration and server response processing are internal. Callers normally need only `table()` and `register_assets()`.

## Files

- PHP helper: `src/Includes/Functions/Helpers/DataTablesHelper.php`
- JavaScript initializer: `src/Assets/js/admin.datatables.js`
- Styles: `src/Assets/scss/admin.datatables.scss`
- Generated CSS: `src/Assets/dist/css/admin.datatables.css`
- Generated JavaScript: `src/Assets/dist/js/admin.datatables.js`

## Quick start

```php
use ModPress\Includes\Functions\Helpers\DataTablesHelper;

echo DataTablesHelper::table(
	'modpress-example',
	array(
		array(
			'field' => 'id',
			'title' => 'ID',
			'width' => '70px',
		),
		array(
			'field' => 'name',
			'title' => 'Name',
		),
	),
	array(
		array(
			'id' => 1,
			'name' => 'Example',
		),
	),
	array(
		'pageLength' => 25,
		'responsive' => true,
	)
);
```

Each rendered table receives:

- A caller-provided or generated HTML ID.
- Bootstrap 5 table markup.
- `data-modpress-datatable="true"`.
- JSON DataTables options in `data-modpress-datatable-options`.
- Automatic browser initialization through `admin.datatables.js`.

## Public methods

### `table()`

```php
DataTablesHelper::table(
	string $id,
	array $columns,
	array $rows = array(),
	array $options = array()
): string
```

Use `table()` for client-side and server-side tables. It is the only table rendering entry point.

For client-side tables, pass rows as the third argument.

For server-side tables, pass source configuration in the fourth argument. The helper will:

- Add the generic `modpress_datatables` Ajax URL.
- Generate the configured nonce.
- Register the generic endpoint when needed.
- Send table ID, source, columns, nonce, capability, and source-specific fields in the Ajax payload.
- Render the table markup.

### `register_ajax_endpoint()`

Registers the private generic Ajax handler for `modpress_datatables`.

Call this during bootstrap for managers that render server-side tables:

```php
DataTablesHelper::register_ajax_endpoint();
```

The endpoint verifies the nonce and capability supplied by the table configuration, then dispatches to the requested WordPress post, taxonomy, or database source.

### `register_assets()`

```php
DataTablesHelper::register_assets(
	Assets $assets,
	string $scope = 'page',
	string $key = 'modpress'
): void
```

Supported scopes:

| Scope | Registry |
| --- | --- |
| `page` | `register_page()` |
| `group` | `register_group()` |
| `tab` | `register_tab()` |

Example:

```php
DataTablesHelper::register_assets( $assets, 'group', 'mod-manager' );
```

The bundle contains:

- `modpress-admin-datatables.css`
- `modpress-admin-datatables.js`

Register assets through the central `Assets` service. Do not call `wp_enqueue_style()` or `wp_enqueue_script()` directly.

### `supported_extensions()`

Returns the DataTables extensions included in the ModPress asset bundle:

```php
$extensions = DataTablesHelper::supported_extensions();
```

Supported keys:

- `autofill`
- `buttons`
- `colreorder`
- `columncontrol`
- `datetime`
- `fixedcolumns`
- `fixedheader`
- `keytable`
- `responsive`
- `rowgroup`
- `rowreorder`
- `scroller`
- `searchbuilder`
- `select`

### `is_extension_supported()`

```php
$enabled = DataTablesHelper::is_extension_supported( 'responsive' );
```

The extension name is normalized with `SanitizationHelper::key()`.

## Column definitions

A column may be supplied as a field name:

```php
array( 'id', 'name', 'status' )
```

Or as a complete definition:

```php
array(
	'field'              => 'created_at',
	'data'               => 'created_at',
	'title'              => 'Created',
	'name'               => 'created_at',
	'className'          => 'text-nowrap',
	'width'              => '140px',
	'visible'            => true,
	'searchable'         => true,
	'orderable'          => true,
	'responsivePriority' => 1,
	'orderSequence'      => array( 'desc', 'asc' ),
	'defaultContent'     => 'Not set',
	'escape'             => true,
	'columnControl'      => array(),
)
```

`field` identifies the source field or database column. `data` identifies the JSON property returned to DataTables. `name` is the column name sent to server-side processing.

Use `checkbox` for a checkbox selection column:

```php
array(
	'field'      => 'checkbox',
	'title'      => '',
	'className'  => 'text-center',
	'searchable' => false,
	'orderable'  => false,
)
```

The helper creates the table header checkbox automatically.

## Table options

Options are a combination of DataTables options and ModPress helper options.

```php
array(
	'class'             => 'table table-striped table-hover align-middle',
	'caption'           => 'Mods',
	'footer'            => true,
	'attributes'        => array(
		'aria-label' => 'Mods table',
	),
	'pageLength'        => 25,
	'lengthMenu'        => array( 10, 25, 50, 100 ),
	'ordering'          => true,
	'searching'         => true,
	'paging'            => true,
	'info'              => true,
	'processing'        => true,
	'responsive'        => true,
	'stateSave'         => true,
	'checkboxSelection' => true,
)
```

Helper-only keys are removed from the JSON DataTables configuration:

- `class`
- `caption`
- `footer`
- `attributes`
- `rows`
- `server`
- `nonce`
- `nonce_action`
- `nonce_name`
- `capability`
- `checkboxSelection`

Set `checkboxSelection => true` to enable checkbox selection support and bind the table checkbox events.

## Client-side tables

Pass rows in the third argument:

```php
echo DataTablesHelper::table(
	'modpress-example',
	array(
		array( 'field' => 'id', 'title' => 'ID' ),
		array( 'field' => 'name', 'title' => 'Name' ),
	),
	array(
		array( 'id' => 1, 'name' => 'Example' ),
		array( 'id' => 2, 'name' => 'Second' ),
	),
	array(
		'pageLength' => 10,
	)
);
```

The helper adds the rows to the DataTables `data` option.

## Server-side WordPress post table example

```php
echo DataTablesHelper::table(
	'modpress-mods-table',
	array(
		array( 'field' => 'checkbox', 'title' => '', 'searchable' => false, 'orderable' => false ),
		array( 'field' => 'name', 'title' => 'Name' ),
		array( 'field' => 'status', 'title' => 'Status' ),
		array( 'field' => 'version', 'title' => 'Version' ),
		array( 'field' => 'actions', 'title' => 'Actions', 'searchable' => false, 'orderable' => false ),
	),
	array(),
	array(
		'class' => 'table align-middle mb-0',
		'source' => 'post',
		'post_type' => 'modpress_mod',
		'post_status' => 'any',
		'nonce_action' => 'modpress_mods_table',
		'nonce_name' => 'nonce',
		'capability' => 'modpress_manager_mods_view',
		'meta_search_keys' => array( '_modpress_version' ),
		'query_args' => array(
			'orderby' => 'title',
			'order' => 'ASC',
		),
		'serverSide' => true,
		'processing' => true,
		'pageLength' => 25,
		'checkboxSelection' => true,
	)
);
```

Supported post core fields:

- `ID`
- `post_title`
- `post_name`
- `post_status`
- `post_date`
- `post_modified`
- `post_author`
- `post_type`
- `post_excerpt`
- `menu_order`
- `permalink`

Post taxonomy values use `taxonomy:<taxonomy-slug>` or a direct taxonomy slug. The returned value is an array of term names.

This example is suitable for a custom post type, a normal WordPress post type, or `modpress_mod`.

## Server-side WordPress taxonomy table example

```php
echo DataTablesHelper::table(
	'modpress-group-table-modpress_assets',
	array(
		array( 'field' => 'checkbox', 'title' => '', 'searchable' => false, 'orderable' => false ),
		array( 'field' => 'image', 'title' => 'Image', 'searchable' => false, 'orderable' => false ),
		array( 'field' => 'name', 'title' => 'Name' ),
		array( 'field' => 'slug', 'title' => 'Slug' ),
		array( 'field' => 'actions', 'title' => 'Actions', 'searchable' => false, 'orderable' => false ),
	),
	array(),
	array(
		'class' => 'table table-hover align-middle mb-0',
		'source' => 'taxonomy',
		'taxonomy' => 'modpress_assets',
		'hide_empty' => false,
		'nonce_action' => 'modpress_group_terms_table',
		'nonce_name' => 'nonce',
		'capability' => 'modpress_manager_groups_view',
		'meta_search_keys' => array( 'asset_url', 'asset_icon' ),
		'serverSide' => true,
		'pageLength' => 10,
		'checkboxSelection' => true,
	)
);
```

Supported term fields:

- `term_id`
- `name`
- `slug`
- `term_group`
- `term_taxonomy_id`
- `taxonomy`
- `description`
- `parent`
- `count`
- `permalink`

The table remains feature-owned: feature-specific term markup can be added with `modpress_datatables_taxonomy_row`.

## Post and taxonomy metadata columns

Set `meta_key` on a column:

```php
array(
	'field' => '_modpress_version',
	'title' => 'Version',
	'meta_key' => '_modpress_version',
	'meta_type' => 'CHAR',
)
```

Scalar metadata is returned directly. Arrays and objects are converted to JSON.

Use `meta_search_keys` for keys that participate in global DataTables search:

```php
'meta_search_keys' => array(
	'_modpress_version',
	'_modpress_download_url',
)
```

Metadata keys must be configured explicitly. Request values are never used as metadata keys.

## Feature-owned row markup

Because closures cannot be safely reused across a separate `admin-ajax.php` request, feature-specific server row markup is registered as WordPress filters:

```php
add_filter(
	'modpress_datatables_post_row',
	'your_feature_format_post_row',
	10,
	4
);
```

Callback signature:

```php
function your_feature_format_post_row(
	array $row,
	\WP_Post $post,
	array $request,
	array $config
): array {
	$row['name'] = esc_html( get_the_title( $post ) );
	$row['actions'] = '<!-- feature-owned escaped action markup -->';
	return $row;
}
```

For taxonomy rows:

```php
add_filter(
	'modpress_datatables_taxonomy_row',
	'your_feature_format_taxonomy_row',
	10,
	4
);
```

Callback signature:

```php
function your_feature_format_taxonomy_row(
	array $row,
	\WP_Term $term,
	array $request,
	array $config
): array {
	$row['name'] = esc_html( $term->name );
	$row['actions'] = '<!-- feature-owned escaped action markup -->';
	return $row;
}
```

The helper passes the resolved table configuration as the fourth argument. Feature plugins should filter only their own table IDs, taxonomy keys, or post types and leave unrelated tables unchanged.

## Generic Ajax endpoint

The generic server-side action is:

```text
modpress_datatables
```

Each table sends:

- `table_id`
- `nonce`
- `modpress_datatables_nonce_action`
- `modpress_datatables_nonce_name`
- `modpress_datatables_capability`
- `modpress_datatables_source`
- `modpress_datatables_columns`
- `modpress_datatables_meta_search_keys`
- `modpress_datatables_query_args`
- `modpress_datatables_table`
- `modpress_datatables_primary_key`
- `modpress_datatables_joins`
- `modpress_datatables_where`
- Source-specific fields such as `taxonomy`, `post_type`, `post_status`, and `hide_empty`

Register the endpoint during plugin/admin bootstrap:

```php
DataTablesHelper::register_ajax_endpoint();
```

Nonce and capability values are resolved from the Ajax payload and checked before the private server response is dispatched.

## Server-side custom database table example

Use `table()` for a custom ModPress or plugin database table. The source is inferred from `table`; no `source` key is needed.

The full table name should use the WordPress/ModPress table prefix where applicable:

```php
echo DataTablesHelper::table(
	'modpress-records-table',
	array(
		array( 'field' => 'id', 'title' => 'ID', 'width' => '70px' ),
		array( 'field' => 'name', 'title' => 'Name' ),
		array( 'field' => 'status', 'title' => 'Status' ),
		array( 'field' => 'created_at', 'title' => 'Created', 'meta_type' => 'DATETIME' ),
		array( 'field' => 'actions', 'title' => 'Actions', 'searchable' => false, 'orderable' => false ),
	),
	array(),
	array(
		'class' => 'table table-striped table-hover align-middle',
		'table' => 'modpress_records',
		'primary_key' => 'id',
		'nonce_action' => 'modpress_records_table',
		'nonce_name' => 'nonce',
		'capability' => 'manage_options',
		'columns' => array(
			array( 'field' => 'id', 'title' => 'ID' ),
			array( 'field' => 'name', 'title' => 'Name' ),
			array( 'field' => 'status', 'title' => 'Status' ),
			array( 'field' => 'created_at', 'title' => 'Created' ),
			array( 'field' => 'actions', 'title' => 'Actions', 'searchable' => false, 'orderable' => false ),
		),
		'joins' => array(
			array(
				'table' => 'modpress_groups',
				'field1' => 'modpress_records.group_id',
				'field2' => 'modpress_groups.id',
				'operator' => '=',
			),
		),
		'where' => array(
			array(
				'field' => 'modpress_records.status',
				'operator' => '=',
				'value' => 'active',
			),
		),
		'serverSide' => true,
		'processing' => true,
		'pageLength' => 25,
	)
);
```

The generic Ajax endpoint serializes `table`, `primary_key`, `joins`, and `where` with the table request. The server response uses the DataTables PHP library to process paging, search, ordering, joins, and fixed conditions.

Supported simple `where` operators:

- `=`
- `!=`
- `<`
- `<=`
- `>`
- `>=`
- `LIKE`
- `NOT LIKE`

Table, join, field, and operator values are validated. Do not build SQL strings from request values.

### Custom database connection

Supply a DataTables `Database` instance:

```php
use DataTables\Database;

'database' => new Database(
	array(
		'type' => 'Mysql',
		'pdo' => $pdo,
	)
),
```

Or supply a PDO connection:

```php
'database' => array(
	'type' => 'Mysql',
	'pdo' => $pdo,
),
```

By default, the helper uses `$wpdb->dbh` when it is a PDO instance and otherwise creates a PDO connection from WordPress database constants.

## Security

Every server-side table should configure:

```php
'nonce_action' => 'unique_nonce_action',
'nonce_name' => 'nonce',
'capability' => 'required_modpress_capability',
```

The generic endpoint:

1. Resolves the nonce action and nonce field name.
2. Verifies `wp_verify_nonce()`.
3. Checks `current_user_can()` when a capability is configured.
4. Binds DataTables values through the server implementation.
5. Bounds length to `1-1000`.
6. Returns a zero-result DataTables envelope on authorization failure.

Database table names and fields are identifier-validated. Search text and fixed request values are not inserted as identifiers.

## Core JavaScript API

The browser initializer is available through:

```js
window.ModPressDataTables
```

Initialize all tables:

```js
window.ModPressDataTables.initializeAll();
```

Initialize one table:

```js
const instance = window.ModPressDataTables.initializeTable(
	document.querySelector('#modpress-mods-table')
);
```

Retrieve an existing instance:

```js
const instance = window.ModPressDataTables.getInstance(tableElement);
```

Get selected checkbox IDs:

```js
const ids = window.ModPressDataTables.getSelectedIds(tableElement);
```

Clear checkbox selection:

```js
window.ModPressDataTables.clearSelection(tableElement);
```

Selection changes dispatch:

```js
tableElement.addEventListener(
	'modpress:datatables:selectionchange',
	(event) => {
		console.log(event.detail.ids);
	}
);
```

Initialization dispatches:

```js
tableElement.addEventListener(
	'modpress:datatables:initialized',
	(event) => {
		console.log(event.detail.instance);
	}
);
```

Initialization errors are logged and add `modpress-datatables-error` to the table.

## Extensions

| Key | Extension | Example option |
| --- | --- | --- |
| `autofill` | AutoFill | `autoFill: true` |
| `buttons` | Buttons | `layout: { topStart: { buttons: ['copy', 'csv', 'print', 'colvis'] } }` |
| `colreorder` | ColReorder | `colReorder: true` |
| `columncontrol` | ColumnControl | `columnControl: true` |
| `datetime` | DateTime | Use with date/date-time columns |
| `fixedcolumns` | FixedColumns | `fixedColumns: { left: 1 }` |
| `fixedheader` | FixedHeader | `fixedHeader: true` |
| `keytable` | KeyTable | `keys: true` |
| `responsive` | Responsive | `responsive: true` |
| `rowgroup` | RowGroup | `rowGroup: { dataSrc: 'type' }` |
| `rowreorder` | RowReorder | `rowReorder: true` |
| `scroller` | Scroller | `scrollY: '400px', scroller: true` |
| `searchbuilder` | SearchBuilder | `searchBuilder: true` |
| `select` | Select | `select: { style: 'multi' }` |

Excel and PDF button types require dependencies outside the installed free package set. Do not enable those types unless those dependencies are installed and included in the asset pipeline.

## Responsive tables

```php
'responsive' => array(
	'details' => array(
		'type' => 'column',
		'target' => 'tr',
	),
),
```

Use `responsivePriority` on important columns:

```php
array(
	'field' => 'name',
	'title' => 'Name',
	'responsivePriority' => 1,
)
```

## Fixed headers and columns

```php
'fixedHeader' => true,
'fixedColumns' => array(
	'left' => 1,
),
'scrollX' => true,
```

Enable fixed columns only for sufficiently wide layouts.

## Row grouping

```php
'rowGroup' => array(
	'dataSrc' => 'type',
)
```

The `dataSrc` field must exist in each returned row.
