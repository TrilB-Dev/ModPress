<?php
/**
 * Settings-related admin functions for ModPress.
 *
 * @package ModPress
 * @subpackage Includes\Functions\Admin
 * @since 1.0.0
 */
//prettier-ignore
namespace ModPress\Includes\Functions\Admin;

use ModPress\Includes\Functions\Admin\FunctionsPlugins;
use ModPress\Includes\Functions\Helpers\LoaderHelper;
use ModPress\Includes\Functions\Helpers\LoggerHelper;
use ModPress\Includes\Functions\Helpers\PermalinkHelper;
use ModPress\Includes\Settings\Settings;
use ModPress\Includes\Settings\SettingsManager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class FunctionsSettings {
    /**
     * Plugin functions used to collect provider-backed settings pages.
     *
     * @var FunctionsPlugins
     */
    private FunctionsPlugins $plugin_functions;

    public function __construct( FunctionsPlugins $plugin_functions ) {
        $this->plugin_functions = $plugin_functions;
    }

    /**
     * Register ModPress and provider-backed plugin settings.
     *
     * @return void
     */
    public function register_settings(): void {
        // ModPress stores settings in its own custom table rather than the default
        // WordPress options table. The regular settings API is intentionally not used
        // here; form submissions are handled through the custom admin-post flow.
    }

    /**
	 * Register the WordPress admin-post actions used by the settings forms.
	 *
	 * @param LoaderHelper $loader Loader instance used to register hooks.
	 * @return void
	 * @since 1.0.0
	 */
	public function register_admin_post_hooks( LoaderHelper $loader ): void {
		$loader->register_component(
			$this,
			array(
				array(
					'type'     => 'action',
					'hook'     => 'admin_post_modpress_save_general_settings',
					'callback' => 'handle_general_save',
				),
				array(
					'type'     => 'action',
					'hook'     => 'admin_post_modpress_save_access_settings',
					'callback' => 'handle_access_save',
				),
				array(
					'type'     => 'action',
					'hook'     => 'admin_post_modpress_save_layout_settings',
					'callback' => 'handle_layout_save',
				),
				array(
					'type'     => 'action',
					'hook'     => 'admin_post_modpress_save_billing_invoice_settings',
					'callback' => 'handle_billing_invoice_save',
				),
			)
		)->run();
	}
    /**
	 * Save settings using the direct admin POST flow used by the custom table store.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function save_settings(): void {
		$action = isset( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : '';
		if ( '' === $action ) {
			return;
		}

		if ( 'modpress_save_general_settings' === $action ) {
			$this->general_save();
		}

		if ( in_array( $action, array( 'modpress_save_access_settings' ), true ) ) {
			$this->access_save();
		}

		if ( 'modpress_save_layout_settings' === $action ) {
			$this->layout_save();
		}
	}

	/**
	 * Validate a save nonce against the standard WordPress field and the legacy plugin-specific field.
	 *
	 * @param string $action Nonce action.
	 * @return void
     * @since 1.0.0
	 */
	private function validate_save_nonce( string $action ): void {
		if ( isset( $_REQUEST['_wpnonce'] ) ) {
			check_admin_referer( $action, '_wpnonce' );
			return;
		}

		check_admin_referer( $action );
	}
    /**
	 * Save the general settings.
	 *
	 * @return void
     * @since 1.0.0
	 */
	public function general_save(): void {
		LoggerHelper::write_log( 'ModPress general settings save started.' );
		LoggerHelper::write_log( array(
			'request' => $_POST,
			'action' => 'modpress_save_general_settings',
		) );
		if ( ! user_can( get_current_user_id(), 'modpress_settings_general_edit' ) ) {
			LoggerHelper::write_log( 'ModPress general settings save denied: missing general_edit capability.' );
			$this->redirect_after_save( 'general', false, __( 'You are not allowed to save ModPress general settings.', 'modpress' ) );
		}

		$this->validate_save_nonce( 'modpress_save_general_settings' );
		$input = isset( $_POST['modpress_general'] ) && is_array( $_POST['modpress_general'] ) ? wp_unslash( $_POST['modpress_general'] ) : array();
		LoggerHelper::write_log( array(
			'general_input' => $input,
			'general_input_keys' => array_keys( $input ),
		) );

		try {
			$sanitized = $this->sanitize_general( $input );
			Settings::set_group( Settings::GENERAL, $sanitized );
			foreach ( $sanitized as $key => $value ) {
				Settings::set( $key, $value );
			}
			LoggerHelper::write_log( array(
				'general_sanitized' => $sanitized,
				'general_db_group' => Settings::get_group( Settings::GENERAL, array() ),
			) );
			$this->redirect_after_save( 'general', true, __( 'ModPress general settings saved successfully.', 'modpress' ) );
		} catch ( \Throwable $exception ) {
			LoggerHelper::write_log( array(
				'general_save_error' => $exception->getMessage(),
				'general_save_trace' => $exception->getTraceAsString(),
			) );
			$this->redirect_after_save( 'general', false, __( 'Failed to save ModPress general settings.', 'modpress' ) );
		}
	}

	/**
	 * Save the access settings.
	 *
	 * @return void
	 */
	public function access_save(): void {
		LoggerHelper::write_log( 'ModPress access settings save started.' );
		LoggerHelper::write_log( array(
			'request' => $_POST,
			'action' => 'modpress_save_access_settings',
		) );
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'modpress_settings_access_edit' ) ) {
			LoggerHelper::write_log( 'ModPress access settings save denied: missing access_edit capability.' );
			$this->redirect_after_save( 'access', false, __( 'You are not allowed to save ModPress access settings.', 'modpress' ) );
		}

		$this->validate_save_nonce( 'modpress_save_access_settings' );
		$input = isset( $_POST['modpress_access'] ) && is_array( $_POST['modpress_access'] ) ? wp_unslash( $_POST['modpress_access'] ) : array();
		LoggerHelper::write_log( array(
			'access_input' => $input,
			'access_input_keys' => array_keys( $input ),
		) );

		try {
			$sanitized = $this->sanitize_access( $input );
			Settings::set_group( Settings::ACCESS, $sanitized );
			foreach ( $sanitized as $key => $value ) {
				Settings::set( $key, $value );
			}
			LoggerHelper::write_log( array(
				'access_sanitized' => $sanitized,
				'access_db_group' => Settings::get_group( Settings::ACCESS, array() ),
			) );
			$this->redirect_after_save( 'access', true, __( 'ModPress access settings saved successfully.', 'modpress' ) );
		} catch ( \Throwable $exception ) {
			LoggerHelper::write_log( array(
				'access_save_error' => $exception->getMessage(),
				'access_save_trace' => $exception->getTraceAsString(),
			) );
			$this->redirect_after_save( 'access', false, __( 'Failed to save ModPress access settings.', 'modpress' ) );
		}
	}

	/**
	 * Save the layout settings.
	 *
	 * @return void
	 */
	public function layout_save(): void {
		LoggerHelper::write_log( 'ModPress layout settings save started.' );
		LoggerHelper::write_log( array(
			'request' => $_POST,
			'action' => 'modpress_save_layout_settings',
		) );
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'modpress_settings_layout_edit' ) ) {
			LoggerHelper::write_log( 'ModPress layout settings save denied: missing layout_edit capability.' );
			$this->redirect_after_save( 'layout', false, __( 'You are not allowed to save ModPress layout settings.', 'modpress' ) );
		}

		$this->validate_save_nonce( 'modpress_save_layout_settings' );
		$input = isset( $_POST['modpress_layout'] ) && is_array( $_POST['modpress_layout'] ) ? wp_unslash( $_POST['modpress_layout'] ) : array();
		LoggerHelper::write_log( array(
			'layout_input' => $input,
			'layout_input_keys' => array_keys( $input ),
		) );

		try {
			$section = sanitize_key( $input['layout_section'] ?? 'general' );
			$sanitized = $this->sanitize_layout( $input );
			Settings::set_group( Settings::LAYOUT, $sanitized );
			foreach ( $sanitized as $key => $value ) {
				Settings::set( $key, $value );
			}
			LoggerHelper::write_log( array(
				'layout_section' => $section,
				'layout_sanitized' => $sanitized,
				'layout_db_group' => Settings::get_group( Settings::LAYOUT, array() ),
			) );
			$this->redirect_after_save( 'layout', true, __( 'ModPress layout settings saved successfully.', 'modpress' ), array( 'layout_section' => $section ) );
		} catch ( \Throwable $exception ) {
			LoggerHelper::write_log( array(
				'layout_save_error' => $exception->getMessage(),
				'layout_save_trace' => $exception->getTraceAsString(),
			) );
			$this->redirect_after_save( 'layout', false, __( 'Failed to save ModPress layout settings.', 'modpress' ) );
		}
	}
    /**
     * Redirect back to the settings page with a success or error notification flag.
     *
     * @param string $tab The settings tab to return to.
     * @param bool $success Whether the save succeeded.
     * @param string $message Optional notice message.
     * @param array<string, string> $extra_query Extra query arguments.
     * @return void
     * @since 1.0.0
     */
    private function redirect_after_save( string $tab, bool $success, string $message = '', array $extra_query = array() ): void {
        $query = array(
            'page' => 'modpress',
            'group' => 'settings',
            'tab' => $tab,
            $success ? 'settings_saved' : 'settings_failed' => '1',
        );

        foreach ( $extra_query as $key => $value ) {
            $query[ $key ] = $value;
        }

        if ( '' !== $message ) {
            $query['settings_message'] = rawurlencode( $message );
        }

        wp_safe_redirect( admin_url( 'admin.php?' . build_query( $query ) ) );
        exit;
    }

    /**
	 * Sanitize the general settings input.
	 *
	 * @param array $input The input data to sanitize.
	 * @return array The sanitized general settings.
     * @since 1.0.0
	 */
    public function sanitize_general( $input ): array {
        LoggerHelper::write_log( 'ModPress general settings sanitization started.' );
        if ( ! current_user_can( 'modpress_settings_general_edit' ) ) {
            LoggerHelper::write_log( 'ModPress general settings sanitization skipped: missing general_edit capability.' );
            return (array) Settings::get_group( Settings::GENERAL, [] );
        }

        $input = is_array( $input ) ? $input : array();
        LoggerHelper::write_log( array( 'general_input_to_sanitize' => $input ) );

        $root_name = $input['root_name'] ?? '';
        $root_description = $input['root_description'] ?? '';
        $archive_title = $input['archive_title'] ?? '';
        $archive_description = $input['archive_description'] ?? '';
        $root_slug = $input['root_slug'] ?? '';
		$mod_page = isset( $input['mod_page'] ) ? sanitize_text_field( wp_unslash( $input['mod_page'] ) ) : '';
        $permalink = $input['permalink'] ?? '';
        $enable_schema = ! empty( $input['enable_schema'] );
        $rewrite_changed = false;

        if ( 'create:mod' === $mod_page ) {
            $root_name = sanitize_text_field( $root_name );
            $root_slug = sanitize_title( $root_slug );
            $page_title = '' !== $root_name ? $root_name : __( 'ModPress', 'wikipress' );
            $page_slug = '' !== $root_slug ? $root_slug : 'modpress';
            $existing_page = get_page_by_path( $page_slug, OBJECT, 'page' );

            if ( $existing_page instanceof \WP_Post ) {
                $mod_page = (string) $existing_page->ID;
            } else {
                $created_page = wp_insert_post(
                    array(
                        'post_type'    => 'page',
                        'post_title'   => $page_title,
                        'post_name'    => $page_slug,
                        'post_content' => '[modpress]',
                        'post_status'  => 'publish',
                    ),
                    true
                );
                $mod_page = ! is_wp_error( $created_page ) ? (string) absint( $created_page ) : '';
            }
        } elseif ( is_numeric( $mod_page ) ) {
            $mod_page = (string) absint( $mod_page );
        } else {
            $mod_page = '';
        }

		if ( $rewrite_changed ) {
            flush_rewrite_rules();
        }

        $general = array(
            'root_name' => sanitize_text_field( $root_name ),
            'root_description' => sanitize_textarea_field( $root_description ),
            'archive_title' => sanitize_text_field( $archive_title ),
            'archive_description' => sanitize_textarea_field( $archive_description ),
            'root_slug' => sanitize_title( $root_slug ),
            'mod_page' => $mod_page,
            'permalink' => PermalinkHelper::sanitize_pattern( $permalink ),
            'enable_schema' => $enable_schema,
        );

        foreach ( $general as $key => $value ) {
            $input[ $key ] = $value;
            Settings::set( $key, $value );
        }

        Settings::set_group( Settings::GENERAL, $general );
        LoggerHelper::write_log( array(
            'general_persisted' => $general,
            'general_storage_group' => Settings::GENERAL,
            'general_table_name' => SettingsManager::table_name(),
        ) );

        return $general;
    }
	/**
	 * Sanitize layout settings.
	 *
	 * @param array<string, mixed> $input Input values.
	 * @return array<string, mixed> Sanitized values.
	 * @since 1.0.0
	 */
    public function sanitize_layout( $input ): array {
        LoggerHelper::write_log( 'ModPress layout settings sanitization started.' );
        if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'modpress_settings_layout_edit' ) ) {
            LoggerHelper::write_log( 'ModPress layout settings sanitization skipped: missing layout_edit capability.' );
            return (array) Settings::get_group( Settings::LAYOUT, [] );
        }

        $input = is_array( $input ) ? $input : [];
        LoggerHelper::write_log( array( 'layout_input_to_sanitize' => $input ) );

        $section = sanitize_key( $input['layout_section'] ?? 'general' );
        unset( $input['layout_section'] );
        $section_keys = [
            'general' => [ 'show_search', 'show_breadcrumbs', 'show_sidebar' ],
            'search' => [ 'show_search', 'search_placeholder', 'search_button_text', 'search_scope', 'search_no_results_message', 'search_results_count', 'search_min_chars', 'search_live_results' ],
            'sidebar' => [ 'show_sidebar', 'sidebar_position', 'sidebar_width', 'sidebar_sticky', 'sidebar_show_categories', 'sidebar_show_category_count', 'sidebar_expand_categories', 'sidebar_show_page_count' ],
            'page' => [ 'page_show_title', 'show_breadcrumbs', 'page_show_toc', 'page_toc_position', 'toc_min_level', 'toc_max_level', 'show_last_updated', 'show_author', 'show_reading_time', 'reading_time_wpm', 'show_feedback', 'page_show_navigation', 'show_related_pages', 'related_pages_count' ],
        ];
        $active_keys = $section_keys[ $section ] ?? array_merge( ...array_values( $section_keys ) );

        foreach ( [ 'show_search', 'show_toc', 'show_breadcrumbs', 'show_last_updated', 'show_author', 'show_reading_time', 'show_feedback', 'show_related_pages', 'search_live_results', 'show_sidebar', 'sidebar_sticky', 'sidebar_show_categories', 'sidebar_show_category_count', 'sidebar_expand_categories', 'sidebar_show_page_count', 'page_show_title', 'page_show_toc', 'page_show_navigation' ] as $key ) {
            if ( ! in_array( $key, $active_keys, true ) ) {
                continue;
            }
            $value = ! empty( $input[ $key ] );
            $input[ $key ] = $value;
        }
        foreach ( [ 'search_placeholder', 'search_button_text', 'search_no_results_message' ] as $key ) {
            if ( ! in_array( $key, $active_keys, true ) ) {
                continue;
            }
            $input[ $key ] = sanitize_text_field( $input[ $key ] ?? '' );
        }
        if ( in_array( 'search_scope', $active_keys, true ) ) {
            $input['search_scope'] = in_array( $input['search_scope'] ?? '', [ 'all', 'title', 'content' ], true ) ? $input['search_scope'] : 'all';
        }
        if ( in_array( 'sidebar_position', $active_keys, true ) ) {
            $input['sidebar_position'] = in_array( $input['sidebar_position'] ?? '', [ 'left', 'right' ], true ) ? $input['sidebar_position'] : 'left';
        }
        if ( in_array( 'page_toc_position', $active_keys, true ) ) {
            $input['page_toc_position'] = in_array( $input['page_toc_position'] ?? '', [ 'sidebar', 'content' ], true ) ? $input['page_toc_position'] : 'sidebar';
        }
        foreach ( [ 'related_pages_count' => [ 1, 12 ], 'search_results_count' => [ 1, 50 ], 'search_min_chars' => [ 1, 5 ], 'sidebar_width' => [ 180, 480 ], 'toc_min_level' => [ 1, 5 ], 'toc_max_level' => [ 2, 6 ], 'reading_time_wpm' => [ 100, 400 ] ] as $key => [ $minimum, $maximum ] ) {
            if ( ! in_array( $key, $active_keys, true ) ) {
                continue;
            }
            $input[ $key ] = max( $minimum, min( $maximum, absint( $input[ $key ] ?? $minimum ) ) );
        }

        LoggerHelper::write_log( array(
            'layout_section' => $section,
            'layout_sanitized' => $input,
        ) );

        return $input;
    }
    /**
     * Sanitize access settings.
     *
     * @param array<string, mixed> $input Input values.
     * @return array<string, mixed> Sanitized values.
     * @since 1.0.0
     */
    public function sanitize_access( $input ): array {
        LoggerHelper::write_log( 'ModPress access settings sanitization started.' );
        if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'modpress_settings_access_edit' ) ) {
            LoggerHelper::write_log( 'ModPress access settings sanitization skipped: missing access_edit capability.' );
            return (array) Settings::get_group( Settings::ACCESS, [] );
        }

        $input = is_array( $input ) ? $input : [];
        LoggerHelper::write_log( array( 'access_input_to_sanitize' => $input ) );

        $allowed = [ 'manage_options', 'edit_posts', 'publish_posts' ];
        foreach ( [ 'create_mods', 'write_pages', 'view_analytics', 'manage_plugins' ] as $key ) {
            $values = is_array( $input[ $key ] ?? null ) ? $input[ $key ] : [ $input[ $key ] ?? 'manage_options' ];
            $values = array_values( array_unique( array_intersect( $allowed, array_map( 'sanitize_key', $values ) ) ) );
            $input[ $key ] = empty( $values ) ? [ 'manage_options' ] : $values;
        }

        LoggerHelper::write_log( array(
            'access_sanitized' => $input,
        ) );

        return $input;
    }
    /**
     * Sanitize tools settings.
     *
     * @param array<string, mixed> $input Input values.
     * @return array<string, mixed> Sanitized values.
     * @since 1.0.0
     */
    public function sanitize_tools( $input ): array {
        LoggerHelper::write_log( 'ModPress tools settings sanitization started.' );
        $input = is_array( $input ) ? $input : [];
        foreach ( [ 'debug_logging', 'console_logging' ] as $key ) {
            $input[ $key ] = ! empty( $input[ $key ] );
        }
        LoggerHelper::write_log( array(
            'tools_sanitized' => $input,
        ) );
        return $input;
    }
}
