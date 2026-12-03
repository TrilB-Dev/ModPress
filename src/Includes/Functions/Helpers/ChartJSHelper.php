<?php
/**
 * Shared Chart.js chart, canvas, Ajax, and asset helper.
 *
 * @package ModPress
 * @subpackage Includes\Functions\Helpers
 * @since 1.0.0
 */

namespace ModPress\Includes\Functions\Helpers;

use Bbsnly\ChartJs\BarChart;
use Bbsnly\ChartJs\BubbleChart;
use Bbsnly\ChartJs\Chart;
use Bbsnly\ChartJs\ChartInterface;
use Bbsnly\ChartJs\Config\Data;
use Bbsnly\ChartJs\Config\Dataset;
use Bbsnly\ChartJs\Config\Options;
use Bbsnly\ChartJs\DoughnutChart;
use Bbsnly\ChartJs\LineChart;
use Bbsnly\ChartJs\PieChart;
use Bbsnly\ChartJs\PolarAreaChart;
use Bbsnly\ChartJs\RadarChart;
use Bbsnly\ChartJs\ScatterChart;
use ModPress\Assets\Assets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Create and manage Chart.js charts through bbsnly/chartjs-php.
 */
final class ChartJSHelper {
	/**
	 * Supported Chart.js chart types and PHP wrapper classes.
	 *
	 * @since 1.0.0
	 * @return array<string,class-string<Chart>>
	 */
	public static function supported_types(): array {
		return array(
			'bar' => BarChart::class,
			'bubble' => BubbleChart::class,
			'doughnut' => DoughnutChart::class,
			'line' => LineChart::class,
			'pie' => PieChart::class,
			'polarArea' => PolarAreaChart::class,
			'radar' => RadarChart::class,
			'scatter' => ScatterChart::class,
		);
	}

	/**
	 * Check whether a chart type is supported.
	 *
	 * @since 1.0.0
	 * @param string $type Chart type.
	 * @return bool
	 */
	public static function is_supported( string $type ): bool {
		return isset( self::supported_types()[ self::normalize_type( $type ) ] );
	}

	/**
	 * Create a chart instance.
	 *
	 * @since 1.0.0
	 * @param string $type Chart type.
	 * @param array $labels Chart labels.
	 * @param array $datasets Dataset definitions or Dataset objects.
	 * @param array $options Chart options.
	 * @param bool $begin_at_zero Start the primary y scale at zero.
	 * @return ChartInterface
	 */
	public static function create( string $type = 'bar', array $labels = array(), array $datasets = array(), array $options = array(), bool $begin_at_zero = false ): ChartInterface {
		$type = self::normalize_type( $type );
		$class = self::supported_types()[ $type ] ?? BarChart::class;
		$chart = new $class();

		$data = new Data();
		$data->labels = array_values( $labels );
		foreach ( $datasets as $dataset ) {
			$data->datasets[] = $dataset instanceof Dataset ? $dataset : self::dataset(
				(string) ( $dataset['label'] ?? '' ),
				$dataset['data'] ?? array(),
				$dataset
			);
		}
		$chart->data( $data );

		$chart_options = self::options( $options );
		$chart->options( $chart_options );

		if ( $begin_at_zero ) {
			$chart->beginAtZero();
		}

		return $chart;
	}

	/**
	 * Create a dataset.
	 *
	 * @since 1.0.0
	 * @param string $label Dataset label.
	 * @param array $data Dataset values or points.
	 * @param array $properties Additional Dataset properties.
	 * @return Dataset
	 */
	public static function dataset( string $label, array $data, array $properties = array() ): Dataset {
		$dataset = new Dataset();
		if ( '' !== trim( $label ) ) {
			$dataset->label = SanitizationHelper::text( $label );
		}
		$dataset->data = array_values( $data );

		foreach ( $properties as $key => $value ) {
			$key = (string) $key;
			if ( ! preg_match( '/^[A-Za-z][A-Za-z0-9_]*$/', $key ) || 'label' === $key || 'data' === $key ) {
				continue;
			}
			if ( is_scalar( $value ) || is_array( $value ) ) {
				$dataset->{$key} = $value;
			}
		}

		return $dataset;
	}

	/**
	 * Create Chart.js options.
	 *
	 * @since 1.0.0
	 * @param array $properties Option properties.
	 * @return Options
	 */
	public static function options( array $properties = array() ): Options {
		$options = new Options();
		$options->responsive = true;
		$options->maintainAspectRatio = true;

		foreach ( $properties as $key => $value ) {
			$key = (string) $key;
			if ( ! preg_match( '/^[A-Za-z][A-Za-z0-9_]*$/', $key ) ) {
				continue;
			}
			$options->{$key} = $value;
		}

		return $options;
	}

	/**
	 * Build a chart configuration array.
	 *
	 * @since 1.0.0
	 * @param ChartInterface|array $chart Chart object or raw configuration.
	 * @return array<string,mixed>
	 */
	public static function config( $chart ): array {
		if ( $chart instanceof ChartInterface ) {
			return $chart->get();
		}
		if ( ! is_array( $chart ) ) {
			return array(
				'type' => 'bar',
				'data' => array(
					'labels' => array(),
					'datasets' => array(),
				),
				'options' => array(),
			);
		}

		return array(
			'type' => isset( $chart['type'] ) ? self::normalize_type( (string) $chart['type'] ) : 'bar',
			'data' => is_array( $chart['data'] ?? null ) ? $chart['data'] : array(
				'labels' => array(),
				'datasets' => array(),
			),
			'options' => is_array( $chart['options'] ?? null ) ? $chart['options'] : array(
				'responsive' => true,
				'maintainAspectRatio' => true,
			),
		);
	}

	/**
	 * Render a canvas initializer for a PHP chart or raw Chart.js config.
	 *
	 * @since 1.0.0
	 * @param string $id Canvas ID.
	 * @param ChartInterface|array $chart Chart object or raw config.
	 * @param array $options Canvas and Ajax options.
	 * @return string
	 */
	public static function canvas( string $id, $chart, array $options = array() ): string {
		$id = sanitize_html_class( $id );
		if ( '' === $id ) {
			$id = 'modpress-chart-' . wp_unique_id();
		}

		$config = self::config( $chart );
		$class = self::merge_classes(
			'modpress-chart-canvas',
			(string) ( $options['class'] ?? '' )
		);

		$wrapper_class = self::merge_classes(
			'modpress-chart-container',
			(string) ( $options['wrapper_class'] ?? '' )
		);
		$height = (string) ( $options['height'] ?? '' );
		$width = (string) ( $options['width'] ?? '' );
		$wrapper_style = array();
		if ( '' !== $height ) {
			$wrapper_style[] = 'height:' . esc_attr( $height );
		}
		if ( '' !== $width ) {
			$wrapper_style[] = 'width:' . esc_attr( $width );
		}
		if ( ! empty( $options['attributes'] ) && is_array( $options['attributes'] ) ) {
			$canvas_attributes = $options['attributes'];
		} else {
			$canvas_attributes = array();
		}
		$canvas_attributes['id'] = $id;
		$canvas_attributes['class'] = $class;
		$canvas_attributes['data-modpress-chart'] = 'true';
		$canvas_attributes['data-modpress-chart-config'] = wp_json_encode( $config );

		if ( ! empty( $options['ajax'] ) && is_array( $options['ajax'] ) ) {
			$ajax = self::ajax(
				(string) ( $options['ajax']['url'] ?? '' ),
				(array) ( $options['ajax']['data'] ?? array() ),
				(string) ( $options['ajax']['method'] ?? 'POST' )
			);
			$ajax['labels_path'] = (string) ( $options['ajax']['labels_path'] ?? 'labels' );
			$ajax['datasets_path'] = (string) ( $options['ajax']['datasets_path'] ?? 'datasets' );
			$ajax['options_path'] = (string) ( $options['ajax']['options_path'] ?? 'options' );
			$canvas_attributes['data-modpress-chart-ajax'] = wp_json_encode( $ajax );
		}
		if ( isset( $options['refresh'] ) ) {
			$refresh = absint( $options['refresh'] );
			if ( $refresh > 0 ) {
				$canvas_attributes['data-modpress-chart-refresh'] = (string) $refresh;
			}
		}

		$html = '<div class="' . esc_attr( $wrapper_class ) . '"';
		if ( ! empty( $wrapper_style ) ) {
			$html .= ' style="' . implode( ';', $wrapper_style ) . ';"';
		}
		$html .= '><canvas ' . self::attributes( $canvas_attributes ) . '></canvas></div>';

		return $html;
	}

	/**
	 * Render chart markup using chartjs-php's inline HTML/JavaScript support.
	 *
	 * Use this only when the chart needs JsExpression callbacks.
	 *
	 * @since 1.0.0
	 * @param string $id Canvas/element name.
	 * @param ChartInterface $chart Chart object.
	 * @param bool $unique_id Use a random canvas suffix.
	 * @return string
	 */
	public static function inline( string $id, ChartInterface $chart, bool $unique_id = false ): string {
		$id = sanitize_html_class( $id );
		if ( '' === $id ) {
			$id = 'modpress-chart-' . wp_unique_id();
		}
		return $chart->toHtml( $id, $unique_id );
	}

	/**
	 * Build an Ajax chart data source configuration.
	 *
	 * @since 1.0.0
	 * @param string $url Ajax URL.
	 * @param array $data Extra POST/GET data.
	 * @param string $method HTTP method.
	 * @return array<string,mixed>
	 */
	public static function ajax( string $url, array $data = array(), string $method = 'POST' ): array {
		return array(
			'url' => esc_url_raw( $url ),
			'type' => in_array( strtoupper( $method ), array( 'GET', 'POST' ), true ) ? strtoupper( $method ) : 'POST',
			'data' => $data,
		);
	}

	/**
	 * Register a Chart.js WordPress Ajax endpoint.
	 *
	 * @since 1.0.0
	 * @param string $action Ajax action.
	 * @param callable $handler Handler callback.
	 * @param array $permissions Permission configuration.
	 * @return void
	 */
	public static function register_ajax( string $action, callable $handler, array $permissions = array() ): void {
		$action = SanitizationHelper::key( $action );
		if ( '' === $action ) {
			return;
		}

		$callback = static function () use ( $handler, $permissions ): void {
			$nonce_action = (string) ( $permissions['nonce_action'] ?? '' );
			$nonce_name = (string) ( $permissions['nonce_name'] ?? 'nonce' );
			if ( '' !== $nonce_action ) {
				$request = array_merge( $_GET, $_POST );
				$nonce = (string) ( $request[ $nonce_name ] ?? '' );
				if ( '' === $nonce || ! wp_verify_nonce( $nonce, $nonce_action ) ) {
					wp_send_json_error( array( 'message' => __( 'Security validation failed.', 'modpress' ) ), 403 );
				}
			}

			$capability = (string) ( $permissions['capability'] ?? '' );
			if ( '' !== $capability && ! current_user_can( $capability ) ) {
				wp_send_json_error( array( 'message' => __( 'You are not authorized.', 'modpress' ) ), 403 );
			}

			$request = array_merge( $_GET, $_POST );
			$result = call_user_func( $handler, $request );
			if ( is_wp_error( $result ) ) {
				wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
			}
			if ( is_array( $result ) ) {
				wp_send_json( $result );
			}

			wp_send_json( array( 'error' => __( 'Invalid Chart.js response.', 'modpress' ) ), 500 );
		};

		add_action( 'wp_ajax_' . $action, $callback );
		if ( ! empty( $permissions['allow_nopriv'] ) ) {
			add_action( 'wp_ajax_nopriv_' . $action, $callback );
		}
	}

	/**
	 * Normalize a chart type.
	 *
	 * @since 1.0.0
	 * @param string $type Chart type.
	 * @return string
	 */
	public static function normalize_type( string $type ): string {
		$type = trim( $type );
		$type_map = array(
			'bar' => 'bar',
			'bubble' => 'bubble',
			'doughnut' => 'doughnut',
			'donut' => 'doughnut',
			'line' => 'line',
			'pie' => 'pie',
			'polar' => 'polarArea',
			'polararea' => 'polarArea',
			'radar' => 'radar',
			'scatter' => 'scatter',
		);
		return $type_map[ strtolower( str_replace( array( '-', '_' ), '', $type ) ) ] ?? 'bar';
	}

	/**
	 * Register Chart.js assets with the central Assets service.
	 *
	 * @since 1.0.0
	 * @param Assets $assets Asset registry.
	 * @param string $scope page|group|tab.
	 * @param string $key Registry key.
	 * @return void
	 */
	public static function register_assets( Assets $assets, string $scope = 'page', string $key = 'modpress' ): void {
		$bundle = self::asset_bundle();
		if ( 'tab' === $scope ) {
			$assets->register_tab( $key, $bundle );
		} elseif ( 'group' === $scope ) {
			$assets->register_group( $key, $bundle );
	} else {
			$assets->register_page( $key, $bundle );
		}
	}

	/**
	 * Chart.js asset bundle.
	 *
	 * @since 1.0.0
	 * @return array<string,array<int,array<string,mixed>>>
	 */
	public static function asset_bundle(): array {
		return array(
			'scripts' => array(
				array(
					'handle' => 'modpress-admin-chart',
					'src' => MODPRESS_ASSETS_URL . '/dist/js/admin.chart.js',
					'deps' => array(),
					'in_footer' => true,
				),
			),
		);
	}

	/**
	 * Merge CSS classes.
	 *
	 * @since 1.0.0
	 * @param string ...$classes Class lists.
	 * @return string
	 */
	private static function merge_classes( ...$classes ): string {
		$merged = array();
		foreach ( $classes as $class_list ) {
			foreach ( preg_split( '/\s+/', trim( (string) $class_list ) ) as $class_name ) {
				if ( '' !== trim( (string) $class_name ) ) {
					$merged[ $class_name ] = true;
				}
			}
		}
		return implode( ' ', array_keys( $merged ) );
	}

	/**
	 * Render escaped HTML attributes.
	 *
	 * @since 1.0.0
	 * @param array<string,mixed> $attributes Attributes.
	 * @return string
	 */
	private static function attributes( array $attributes ): string {
		$html = array();
		foreach ( $attributes as $name => $value ) {
			$name = SanitizationHelper::key( (string) $name );
			if ( '' === $name || null === $value || false === $value ) {
				continue;
			}
			if ( true === $value ) {
				$html[] = esc_attr( $name );
				continue;
			}
			$html[] = esc_attr( $name ) . '="' . esc_attr( (string) $value ) . '"';
		}
		return implode( ' ', $html );
	}
}
