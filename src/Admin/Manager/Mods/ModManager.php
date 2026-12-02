<?php
/**
 * Base manager for ModPress mod admin screens.
 *
 * @package ModPress
 * @subpackage Admin\Manager\Mods
 * @since 1.0.0
 */
namespace ModPress\Admin\Manager\Mods;

use ModPress\Admin\Manager\Manager;
use ModPress\Assets\Assets;
use ModPress\Includes\Functions\Helpers\PermissionHelper;
use ModPress\Includes\Functions\Helpers\RequestHelper;
use ModPress\Includes\Functions\Admin\FunctionsMod;
use ModPress\Includes\Functions\Helpers\SanitizationHelper;
use ModPress\Includes\Functions\Helpers\FormFieldHelper;
use ModPress\Includes\Functions\Helpers\AlertHelper;
use ModPress\Includes\Functions\Helpers\DataTablesHelper;
use ModPress\Includes\Functions\Helpers\PostHelper;
use ModPress\Includes\ModManagement\ModManagement;
use ModPress\Includes\ModManagement\GroupsManager;
use ModPress\Includes\Functions\Helpers\DBHelper;
use ModPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;

if ( ! defined( 'ABSPATH' ) ) {
exit;
}

class ModManager extends Manager {
    /**
     * The Page variable.
     *
     * @since 1.0.0
     * @access protected
     * @var string $page
     */
    protected string $page;

    /**
     * The functions mod handler instance used for admin-post actions.
     *
     * @since 1.0.0
     * @var FunctionsMod|null
     */
    private ?FunctionsMod $functions_mod = null;

    /**
     * Supported mod tabs.
     *
     * @var array<int, string>
     * @since 1.0.0
     */
    protected array $tabs;

    /**
     * Initialize the mod manager.
     *
     * @since 1.0.0
     */
    public function __construct() {
        /**
         * Mod Manager Page
         * Initializes the mod manager page and its tabs.
         * 
         * @since 1.0.0
         */
        $this->page = 'mod-manager';
        /**
         * Supported mod tabs.
         * 
         * @since 1.0.0
         */
        $this->tabs = array(
            'dashboard',
            'groups',
            'changelog',
            'files',
            'mods',
            'tags',
        );
        /**
         * Register actions for Mod Manager.
         *
         * @since 1.0.0
         */
        $this->register_actions();
        /**
         * Register the assets for the Mod Manager.
         *
         * When the plugin bootstrap has not yet defined the asset URL constant,
         * we still want unit tests to exercise the REST registration without
         * tripping a fatal asset bootstrap error.
         *
         * @since 1.0.0
         */

        $this->register_assets( new Assets() );
    }
    /**
     * Register the mod manager admin-post handlers used by taxonomy forms.
     *
     * @return void
     * @since 1.0.0
     */
    public function register_actions(): void {
        /**
         * Initialize the FunctionsMod instance.
         * 
         * @since 1.0.0
         */
        $this->functions_mod = $this->functions_mod ?? new FunctionsMod();

        DataTablesHelper::register_ajax(
            'modpress_mods_table',
            function ( array $request ): array {
                return DataTablesHelper::server_response(
                    array(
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
                        'columns' => array(
                            array( 'field' => 'ID', 'data' => 'checkbox', 'title' => '', 'searchable' => false, 'orderable' => false ),
                            array( 'field' => 'post_title', 'data' => 'name', 'title' => __( 'Name', 'modpress' ) ),
                            array( 'field' => 'post_status', 'data' => 'status', 'title' => __( 'Status', 'modpress' ) ),
                            array( 'field' => '_modpress_version', 'data' => 'version', 'title' => __( 'Version', 'modpress' ), 'meta_key' => '_modpress_version' ),
                            array( 'field' => 'actions', 'data' => 'actions', 'title' => __( 'Actions', 'modpress' ), 'searchable' => false, 'orderable' => false ),
                        ),
                        'row_callback' => static function ( array $row, \WP_Post $post ): array {
                            $summary = ( new ModManagement() )->get_mod_summary( $post->ID );
                            $row['checkbox'] = '<input type="checkbox" class="form-check-input modpress-row-checkbox" name="mod_ids[]" value="' . esc_attr( (string) $post->ID ) . '" aria-label="' . esc_attr( sprintf( __( 'Select mod %s', 'modpress' ), $summary['title'] ) ) . '" />';
                            $row['name'] = esc_html( $summary['title'] );
                            $row['status'] = esc_html( ucfirst( $summary['status'] ) );
                            $row['version'] = esc_html( $summary['version'] );

                            $edit_url = admin_url( 'admin.php?page=modpress&group=mod-manager&tab=mods&view=table&mod_id=' . absint( $post->ID ) );
                            $row['actions'] = '<div class="btn-group" role="group" aria-label="' . esc_attr__( 'Mod actions', 'modpress' ) . '">'
                                . FormFieldHelper::button(
                                    FAHelper::faicon( 'pen-to-square' ),
                                    array(
                                        'href' => $edit_url,
                                        'type' => 'button',
                                        'class' => 'btn btn-outline-secondary btn-sm',
                                    )
                                )
                                . FormFieldHelper::button(
                                    FAHelper::faicon( 'trash' ),
                                    array(
                                        'type' => 'button',
                                        'class' => 'btn btn-outline-danger btn-sm',
                                        'data-bs-toggle' => 'modal',
                                        'data-bs-target' => '#modpress-actions-modal',
                                        'data-modpress-action' => 'delete-mod',
                                        'data-mod-id' => absint( $post->ID ),
                                        'data-mod-title' => get_the_title( $post ),
                                        'data-mod-pages-count' => PostHelper::count_pages( $post->ID, 'modpress_mod_page', 'any', '_modpress_mod_id' ),
                                        'data-mod-nonce' => wp_create_nonce( 'modpress_delete_mod' ),
                                    )
                                )
                                . '</div>';

                            return $row;
                        },
                    ),
                    $request
                );
            },
            array(
                'nonce_action' => 'modpress_mods_table',
                'nonce_name' => 'nonce',
                'nonce' => true,
                'capability' => 'modpress_manager_mods_view',
            )
        );

        DataTablesHelper::register_ajax(
            'modpress_group_terms_table',
            function ( array $request ): array {
                $taxonomy = SanitizationHelper::key( (string) ( $request['taxonomy'] ?? '' ) );
                $allowed_taxonomies = array_keys( ( new GroupsManager() )->get_group_definitions() );
                if ( '' === $taxonomy || ! in_array( $taxonomy, $allowed_taxonomies, true ) || ! taxonomy_exists( $taxonomy ) ) {
                    return array(
                        'draw' => absint( $request['draw'] ?? 0 ),
                        'recordsTotal' => 0,
                        'recordsFiltered' => 0,
                        'data' => array(),
                        'error' => __( 'The requested group does not exist.', 'modpress' ),
                    );
                }

                $group_fields = array();
                $group_rows = DBHelper::table_exists( 'groups' ) ? DBHelper::get_all( 'groups', array(), '*', 'id ASC' ) : array();
                foreach ( $group_rows as $group_row ) {
                    $row_taxonomy = (string) ( $group_row['group_key'] ?? '' );
                    if ( '' === $row_taxonomy ) {
                        $row_taxonomy = GroupsManager::get_group_key( (string) ( $group_row['group_slug'] ?? '' ) );
                    }
                    if ( $row_taxonomy !== $taxonomy ) {
                        continue;
                    }
                    $decoded_fields = is_string( $group_row['group_fields'] ?? null )
                        ? json_decode( (string) $group_row['group_fields'], true )
                        : (array) ( $group_row['group_fields'] ?? array() );
                    $group_fields = is_array( $decoded_fields ) ? $decoded_fields : array();
                    break;
                }

                $image_field = null;
                $icon_field = null;
                $url_field = null;
                $custom_color_field = null;
                $table_fields = array();
                foreach ( $group_fields as $field ) {
                    if ( ! is_array( $field ) ) {
                        continue;
                    }
                    $field_type = strtolower( (string) ( $field['type'] ?? 'text' ) );
                    $show_in_table = ! empty( $field['show_in_table'] );
                    if ( $show_in_table && 'image' === $field_type && null === $image_field ) {
                        $image_field = $field;
                    }
                    if ( $show_in_table && 'icon' === $field_type && null === $icon_field ) {
                        $icon_field = $field;
                    }
                    if ( $show_in_table && 'url' === $field_type && null === $url_field ) {
                        $url_field = $field;
                    }
                    if ( 'color' === $field_type && ! empty( $field['custom_color_use'] ) && null === $custom_color_field ) {
                        $custom_color_field = $field;
                    }
                    if ( $show_in_table && ! in_array( $field_type, array( 'image', 'icon', 'url' ), true ) ) {
                        $table_fields[] = $field;
                    }
                }

                $columns = array(
                    array( 'field' => 'checkbox', 'data' => 'checkbox', 'title' => '', 'searchable' => false, 'orderable' => false ),
                );
                if ( null !== $image_field ) {
                    $columns[] = array( 'field' => 'image', 'data' => 'image', 'title' => __( 'Image', 'modpress' ), 'searchable' => false, 'orderable' => false );
                }
                if ( null !== $icon_field ) {
                    $columns[] = array( 'field' => 'icon', 'data' => 'icon', 'title' => __( 'Icon', 'modpress' ), 'searchable' => false, 'orderable' => false );
                }
                if ( null !== $url_field ) {
                    $columns[] = array( 'field' => 'url', 'data' => 'url', 'title' => __( 'URL', 'modpress' ), 'searchable' => false, 'orderable' => false );
                }
                $columns[] = array( 'field' => 'name', 'data' => 'name', 'title' => __( 'Name', 'modpress' ) );
                $columns[] = array( 'field' => 'slug', 'data' => 'slug', 'title' => __( 'Slug', 'modpress' ) );
                $columns[] = array( 'field' => 'description', 'data' => 'description', 'title' => __( 'Description', 'modpress' ) );

                $meta_search_keys = array();
                foreach ( $table_fields as $field ) {
                    $field_slug = SanitizationHelper::key( (string) ( $field['slug'] ?? $field['id'] ?? $field['name'] ?? '' ) );
                    if ( '' !== $field_slug ) {
                        $columns[] = array(
                            'field' => $field_slug,
                            'data' => $field_slug,
                            'title' => (string) ( $field['name'] ?? $field['label'] ?? ucfirst( str_replace( array( '-', '_' ), ' ', $field_slug ) ) ),
                            'meta_key' => $field_slug,
                        );
                        $meta_search_keys[] = $field_slug;
                    }
                }

                $columns[] = array( 'field' => 'actions', 'data' => 'actions', 'title' => __( 'Actions', 'modpress' ), 'className' => 'text-end', 'searchable' => false, 'orderable' => false );

                return DataTablesHelper::server_response(
                    array(
                        'source' => 'taxonomy',
                        'taxonomy' => $taxonomy,
                        'hide_empty' => false,
                        'nonce_action' => 'modpress_group_terms_table',
                        'nonce_name' => 'nonce',
                        'capability' => 'modpress_manager_groups_view',
                        'meta_search_keys' => $meta_search_keys,
                        'columns' => $columns,
                        'row_callback' => static function ( array $row, \WP_Term $term ) use ( $taxonomy, $image_field, $icon_field, $url_field, $custom_color_field, $table_fields ): array {
                            $row['checkbox'] = '<input type="checkbox" class="form-check-input modpress-row-checkbox" data-taxonomy="' . esc_attr( $taxonomy ) . '" name="group_entry_ids[]" value="' . esc_attr( (string) $term->term_id ) . '" aria-label="' . esc_attr( sprintf( __( 'Select entry %s', 'modpress' ), $term->name ) ) . '" />';

                            if ( null !== $image_field ) {
                                $image_slug = SanitizationHelper::key( (string) ( $image_field['slug'] ?? $image_field['id'] ?? $image_field['name'] ?? '' ) );
                                $image_url = '' !== $image_slug ? (string) get_term_meta( $term->term_id, $image_slug . '_image', true ) : '';
                                $row['image'] = '' !== $image_url
                                    ? '<img src="' . esc_url( $image_url ) . '" alt="' . esc_attr( $term->name ) . '" style="max-width:30px;max-height:30px;object-fit:cover;" />'
                                    : '';
                            }

                            if ( null !== $icon_field ) {
                                $icon_slug = SanitizationHelper::key( (string) ( $icon_field['slug'] ?? $icon_field['id'] ?? $icon_field['name'] ?? '' ) );
                                $icon_value = '' !== $icon_slug ? (string) get_term_meta( $term->term_id, $icon_slug . '_icon', true ) : '';
                                $row['icon'] = '' !== $icon_value ? FAHelper::faicon( $icon_value, array( 'style' => 'solid' ) ) : '';
                            }

                            if ( null !== $url_field ) {
                                $url_slug = SanitizationHelper::key( (string) ( $url_field['slug'] ?? $url_field['id'] ?? $url_field['name'] ?? '' ) );
                                $url_value = '' !== $url_slug ? (string) get_term_meta( $term->term_id, $url_slug . '_url', true ) : '';
                                $row['url'] = '' !== $url_value
                                    ? '<a href="' . esc_url( $url_value ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $url_value ) . '</a>'
                                    : '';
                            }

                            $name_color = '';
                            if ( null !== $custom_color_field ) {
                                $color_slug = SanitizationHelper::key( (string) ( $custom_color_field['slug'] ?? $custom_color_field['id'] ?? $custom_color_field['name'] ?? 'color' ) );
                                $name_color = '' !== $color_slug ? (string) get_term_meta( $term->term_id, $color_slug, true ) : '';
                            }
                            $row['name'] = '' !== trim( $name_color )
                                ? '<span style="color:' . esc_attr( $name_color ) . ';">' . esc_html( $term->name ) . '</span>'
                                : esc_html( $term->name );
                            $row['slug'] = esc_html( $term->slug );
                            $row['description'] = esc_html( wp_trim_words( $term->description, 12 ) );

                            foreach ( $table_fields as $field ) {
                                $field_slug = SanitizationHelper::key( (string) ( $field['slug'] ?? $field['id'] ?? $field['name'] ?? '' ) );
                                if ( '' === $field_slug ) {
                                    continue;
                                }
                                $field_value = get_term_meta( $term->term_id, $field_slug, true );
                                $row[ $field_slug ] = esc_html( is_array( $field_value ) ? implode( ', ', array_map( 'strval', $field_value ) ) : (string) $field_value );
                            }

                            $row['actions'] = '<div class="btn-group btn-group-sm" role="group" aria-label="' . esc_attr__( 'Actions', 'modpress' ) . '">'
                                . FormFieldHelper::button(
                                    FAHelper::faicon( 'pen-to-square' ),
                                    array(
                                        'type' => 'button',
                                        'class' => 'btn btn-outline-secondary',
                                        'attributes' => array(
                                            'data-bs-toggle' => 'modal',
                                            'data-bs-target' => '#modpress-entry-modal-' . sanitize_html_class( $taxonomy ) . '-' . (int) $term->term_id,
                                            'data-taxonomy-key' => $taxonomy,
                                            'data-group-entry-id' => (int) $term->term_id,
                                        ),
                                    )
                                )
                                . FormFieldHelper::button(
                                    FAHelper::faicon( 'trash' ),
                                    array(
                                        'type' => 'button',
                                        'class' => 'btn btn-outline-danger',
                                        'style' => 'border-radius: 0px 5px 5px 0px',
                                        'attributes' => array(
                                            'data-role' => 'delete-mod-group-entry',
                                            'data-bs-toggle' => 'modal',
                                            'data-bs-target' => '#modpress-actions-modal',
                                            'data-modpress-action' => 'delete-mod-group-entry',
                                            'data-modpress-mod-group-entry-id' => (int) $term->term_id,
                                            'data-modpress-mod-group-entry-title' => $term->name,
                                            'data-modpress-mod-group-key' => $taxonomy,
											'aria-label' => __( 'Delete group entry', 'modpress' ),
                                        ),
                                    )
                                )
                                . '</div>';

                            return $row;
                        },
                    ),
                    $request
                );
            },
            array(
                'nonce_action' => 'modpress_group_terms_table',
                'nonce_name' => 'nonce',
                'nonce' => true,
                'capability' => 'modpress_manager_groups_view',
            )
        );

        //add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
        add_action( 'admin_post_modpress_save_group', array( $this->functions_mod, 'save_group' ) );
        add_action( 'admin_post_modpress_delete_group', array( $this->functions_mod, 'delete_group' ) );
        add_action( 'admin_post_modpress_save_group_entry', array( $this->functions_mod, 'save_group_entry' ) );
        add_action( 'admin_post_modpress_delete_group_entry', array( $this->functions_mod, 'delete_group_entry' ) );
        add_action( 'admin_post_modpress_save_tags', array( $this->functions_mod, 'save_tags' ) );
        add_action( 'admin_post_modpress_save_file', array( $this->functions_mod, 'save_file' ) );
        add_action( 'admin_post_modpress_delete_file', array( $this->functions_mod, 'delete_file' ) );
        add_action( 'admin_post_modpress_save_file_type', array( $this->functions_mod, 'save_file_type' ) );
        add_action( 'admin_post_modpress_delete_file_type', array( $this->functions_mod, 'delete_file_type' ) );
        add_action( 'admin_post_modpress_save_file_host', array( $this->functions_mod, 'save_file_host' ) );
        add_action( 'admin_post_modpress_delete_file_host', array( $this->functions_mod, 'delete_file_host' ) );
        add_action( 'admin_post_modpress_save_changelog', array( $this->functions_mod, 'save_changelog' ) );
        add_action( 'admin_post_modpress_delete_changelog', array( $this->functions_mod, 'delete_changelog' ) );
        add_action( 'admin_post_modpress_save_changelog_category', array( $this->functions_mod, 'save_changelog_category' ) );
        add_action( 'admin_post_modpress_delete_changelog_category', array( $this->functions_mod, 'delete_changelog_category' ) );
        add_action( 'admin_post_modpress_save_mod', array( $this->functions_mod, 'save_mod' ) );
        add_action( 'admin_post_modpress_delete_mod', array( $this->functions_mod, 'delete_mod' ) );
        add_action( 'admin_post_modpress_save_licence', array( $this->functions_mod, 'save_licence' ) );
        add_action( 'admin_post_modpress_delete_licence', array( $this->functions_mod, 'delete_licence' ) );
    }
    /**
     * Register the assets for the mod manager.
     *
     * @param Assets $assets Assets instance.
     * @return void
     * @since 1.0.0 
     */
    public function register_assets( Assets $assets ): void {
        $mod_assets = $this->assets("mods");
        $assets->register_group("mod-manager", $mod_assets);
        DataTablesHelper::register_assets( $assets, 'page', 'modpress' );
        DataTablesHelper::register_assets( $assets, 'page', 'mod-manager' );
    }
    /**
     * Render the mod manager shell.
     *
     * @return void
     * @since 1.0.0
     */
    public function render( string $tab = '', string $form = '' ): void {
        $tab = '' !== $tab ? SanitizationHelper::key( $tab, 'dashboard' ) : SanitizationHelper::key( wp_unslash( $_GET['tab'] ?? 'dashboard' ), 'dashboard' );
        $tab = $this->normalize_tab( $tab );
        $form = $this->normalize_form_state( $form );
        if ( '' === $form ) {
            $form = $this->normalize_form_state( RequestHelper::get_key( 'form', '' ) );
        }
        $capabilities = array(
            'dashboard' => 'modpress_manager_dashboard',
            'groups'    => 'modpress_manager_groups_view',
            'tags'      => 'modpress_manager_tags_view',
            'changelog' => 'modpress_manager_mods_view',
            'files'     => 'modpress_manager_mods_view',
            'mods'      => 'modpress_manager_mods_view',
        );

        if ( ! PermissionHelper::can( $capabilities[ $tab ] ?? 'modpress_manager_dashboard' ) ) {
            wp_die( esc_html__( 'You are not authorized to access this ModPress screen.', 'modpress' ) );
        }

        $this->header( $this->title( $tab ) );
        $this->render_tab_content( $tab, $form );
        $this->footer();
    }

    /**
     * Render the content for a specific tab.
     *
     * @param string $tab Tab slug.
     * @return void
     * @since 1.0.0
     */
    public function render_tab_content( string $tab, string $form = '' ): void {
        $tab = $this->normalize_tab( $tab );
        $form = $this->normalize_form_state( $form );

        $view_capabilities = [
            'dashboard' => [
                'modpress_manager_mods_view',
            ],
            'changelog' => [
                'modpress_manager_mods_view',
            ],
            'mods' => [
                'modpress_manager_mods_view',
            ],
            'groups' => [
                'modpress_manager_groups_view',
            ],
            'files' => [
                'modpress_manager_mods_view',
            ],
            'tags' => [
                'modpress_manager_tags_view',
            ],
        ];

        $can_view = true;
        foreach ( $view_capabilities[ $tab ] ?? [] as $capability ) {
            if ( current_user_can( 'manage_options' ) || current_user_can( $capability ) ) {
                continue;
            }

            $can_view = false;
            break;
        }

        if ( ! $can_view ) {
            wp_die( esc_html__( 'You are not authorized to view these Mod Manager pages.', 'modpress' ) );
        }

        $screen = $this->get_tab_screen( $tab );
        if ( null === $screen ) {
            return;
        }

        $screen_content = $screen;
        if ( 'mods' === $tab && in_array( $form, array( 'new', 'edit' ), true ) && $screen_content instanceof Mods ) {
            $screen_content->render_page_content( $form );
            return;
        }
        ?>

        <div class="modpress-mod-manager-tab-content" role="tabpanel">
            <?php $screen_content->render_page_content(); ?>
        </div>
        <?php
    }

    /**
     * Resolve the page renderer for a specific mod manager tab.
     *
     * @param string $tab The tab slug.
     * @return object|null
     * @since 1.0.0
     */
    private function get_tab_screen( string $tab ): ?object {
        switch ( $tab ) {
            case 'dashboard':
                return new ModDashboard();
            case 'groups':
                return new ModGroups();
            case 'changelog':
                return new ModChangeLogs();
            case 'files':
                return new ModFiles();
            case 'mods':
                return new Mods();
            case 'tags':
                return new ModTags();
            default:
                return new ModDashboard();
        }
    }

    /**
     * Render the specific page content for a screen class.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_page_content(): void {
    // Intentionally left for concrete screen classes.
    }

    /**
     * Normalize a route alias.
     *
     * @param string $tab Raw tab.
     * @return string
     * @since 1.0.0
     */
    protected function normalize_tab( string $tab ): string {
        $allowed = [ 
            'dashboard', 
            'mods', 
            'groups', 
            'changelog', 
            'files', 
            'tags' 
        ];

        if ( in_array( $tab, $allowed, true ) ) {
            return $tab;
        }
        return 'dashboard';
    }

    /**
     * Normalize a Mod Manager form state.
     *
     * @param string $form Raw form state.
     * @return string
     * @since 1.0.0
     */
    protected function normalize_form_state( string $form ): string {
        $form = SanitizationHelper::key( $form );
        return in_array( $form, array( 'new', 'edit' ), true ) ? $form : '';
    }

    /**
     * Get the page title for a given tab.
     *
     * @param string $tab Tab slug.
     * @return string
     * @since 1.0.0
     */
    protected function title( string $tab ): string {
        $labels = array(
            'dashboard'     => __( 'Mod Manager - Dashboard', 'modpress' ),
            'groups'        => __( 'Mod Manager - Groups', 'modpress' ),
            'changelog'     => __( 'Mod Manager - Change Logs', 'modpress' ),
            'files'         => __( 'Mod Manager - Files', 'modpress' ),
            'mods'          => __( 'Mod Manager - Mods', 'modpress' ),
            'tags'          => __( 'Mod Manager - Tags', 'modpress' )
        );

        return $labels[ $tab ] ?? $labels['dashboard'];
    }
}
