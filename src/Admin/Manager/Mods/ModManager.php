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
use ModPress\Includes\Functions\Helpers\DataTablesHelper;
use ModPress\Includes\Functions\Helpers\PostHelper;
use ModPress\Includes\ModManagement\ModManagement;
use ModPress\Includes\ModManagement\GroupsManager;
use ModPress\Includes\ModManagement\FileRelationshipManager;
use ModPress\Includes\Functions\Helpers\DBHelper;
use ModPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;

if (!defined("ABSPATH")) {
    exit();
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
        add_filter(
            "modpress_datatables_taxonomy_row",
            ["\ModPress\Admin\Manager\Mods\ModGroups", "format_datatable_row"],
            10,
            4,
        );
        add_filter(
            "modpress_datatables_post_row",
            ["\ModPress\Admin\Manager\Mods\Mods", "format_datatable_row"],
            10,
            4,
        );
        add_filter(
            "modpress_datatables_post_row",
            ["\ModPress\Admin\Manager\Mods\ModChangeLogs", "format_changelog_post_row"],
            10,
            4,
        );
        add_filter(
            "modpress_datatables_taxonomy_row",
            ["\ModPress\Admin\Manager\Mods\ModChangeLogs", "format_changelog_category_row"],
            10,
            4,
        );
        add_filter(
            "modpress_datatables_post_row",
            ["\ModPress\Admin\Manager\Mods\ModFiles", "format_file_post_row"],
            10,
            4,
        );
        add_filter(
            "modpress_datatables_taxonomy_row",
            ["\ModPress\Admin\Manager\Mods\ModFiles", "format_file_type_row"],
            10,
            4,
        );
        add_filter(
            "modpress_datatables_taxonomy_row",
            ["\ModPress\Admin\Manager\Mods\ModFiles", "format_file_host_row"],
            10,
            4,
        );
        add_action("rest_api_init", [$this, "register_rest_routes"]);
        /**
         * Mod Manager Page
         * Initializes the mod manager page and its tabs.
         *
         * @since 1.0.0
         */
        $this->page = "mod-manager";
        /**
         * Supported mod tabs.
         *
         * @since 1.0.0
         */
        $this->tabs = ["dashboard", "groups", "changelog", "files", "mods", "tags"];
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

        $this->register_assets(new Assets());
        /**
         * Register the DataTables AJAX endpoint.
         *
         * @since 1.0.0
         */
        DataTablesHelper::register_ajax_endpoint();
    }
    /**
     * Register the mod manager admin-post handlers used by taxonomy forms.
     *
     * @return void
     * @since 1.0.0
     */
    public function register_rest_routes(): void {
        $permission = static function () {
            return current_user_can("manage_options") ||
                current_user_can("modpress_manager_files_edit") ||
                current_user_can("modpress_manager_groups_view") ||
                current_user_can("modpress_manager_groups_edit");
        };
        register_rest_route("modpress/v1", "/groups/(?P<group_key>[^/]+)", [
            "methods" => \WP_REST_Server::READABLE,
            "permission_callback" => $permission,
            "callback" => function ($request) {
                $group_key = sanitize_key($request->get_param("group_key"));
                return rest_ensure_response(["group_key" => $group_key]);
            },
        ]);
        register_rest_route("modpress/v1", "/groups/(?P<group_key>[^/]+)/entries/(?P<group_entry_id>\d+)", [
            "methods" => \WP_REST_Server::READABLE,
            "permission_callback" => $permission,
            "callback" => function ($request) {
                return rest_ensure_response([
                    "group_key" => sanitize_key($request->get_param("group_key")),
                    "group_entry_id" => absint($request->get_param("group_entry_id")),
                ]);
            },
        ]);
        register_rest_route("modpress/v1", "/files/(?P<mod_id>\d+)/relationships", [
            "methods" => \WP_REST_Server::READABLE,
            "permission_callback" => $permission,
            "callback" => function ($request) {
                $mod_id = absint($request->get_param("mod_id"));
                $relationships = new FileRelationshipManager();
                return rest_ensure_response($relationships->get_mod_relationships($mod_id));
            },
        ]);
        register_rest_route("modpress/v1", "/files/(?P<mod_id>\d+)/logical/(?P<logical_id>\d+)/versions", [
            "methods" => \WP_REST_Server::CREATABLE,
            "permission_callback" => $permission,
            "callback" => function ($request) {
                $mod_id = absint($request->get_param("mod_id"));
                $logical_id = absint($request->get_param("logical_id"));
                $logical = get_post($logical_id);
                if (!($logical instanceof \WP_Post) || "modpress_file" !== $logical->post_type) {
                    return new \WP_Error(
                        "invalid_logical_file",
                        __("The logical file could not be found.", "modpress"),
                        ["status" => 404],
                    );
                }
                if (absint(get_post_meta($logical_id, "_mp_mod_id", true)) !== $mod_id) {
                    return new \WP_Error(
                        "cross_mod_relationship",
                        __("The logical file belongs to another Mod.", "modpress"),
                        ["status" => 403],
                    );
                }
                $root_id = absint(get_post_meta($logical_id, "_mp_root_file_id", true));
                $versions = $request->get_param("versions");
                if (!is_array($versions)) {
                    $versions = [];
                }
                $relationships = new FileRelationshipManager();
                if (!$relationships->sync_versions($mod_id, $root_id, $logical_id, $versions)) {
                    return new \WP_Error(
                        "invalid_relationship",
                        __("The file relationship chain could not be synchronized.", "modpress"),
                        ["status" => 400],
                    );
                }
                return rest_ensure_response(["success" => true]);
            },
        ]);
        register_rest_route("modpress/v1", "/files/versions/(?P<version_id>\d+)/current", [
            "methods" => \WP_REST_Server::CREATABLE,
            "permission_callback" => $permission,
            "callback" => function ($request) {
                $version_id = absint($request->get_param("version_id"));
                $version = get_post($version_id);
                if (!($version instanceof \WP_Post)) {
                    return new \WP_Error(
                        "invalid_version",
                        __("The selected file version could not be found.", "modpress"),
                        ["status" => 404],
                    );
                }
                $logical_id = absint($version->post_parent);
                $relationships = new FileRelationshipManager();
                if (!$relationships->set_current_version($logical_id, $version_id)) {
                    return new \WP_Error(
                        "invalid_relationship",
                        __("The version does not belong to the selected logical file.", "modpress"),
                        ["status" => 400],
                    );
                }
                return rest_ensure_response(["success" => true]);
            },
        ]);
        register_rest_route("modpress/v1", "/files/locations/(?P<location_id>\d+)/primary", [
            "methods" => \WP_REST_Server::CREATABLE,
            "permission_callback" => $permission,
            "callback" => function ($request) {
                $location_id = absint($request->get_param("location_id"));
                $location = get_post($location_id);
                if (!($location instanceof \WP_Post)) {
                    return new \WP_Error(
                        "invalid_location",
                        __("The selected file location could not be found.", "modpress"),
                        ["status" => 404],
                    );
                }
                $version_id = absint($location->post_parent);
                $relationships = new FileRelationshipManager();
                if (!$relationships->set_primary_location($version_id, $location_id)) {
                    return new \WP_Error(
                        "invalid_relationship",
                        __("The location does not belong to the selected version.", "modpress"),
                        ["status" => 400],
                    );
                }
                return rest_ensure_response(["success" => true]);
            },
        ]);
        register_rest_route("modpress/v1", "/files/locations/(?P<location_id>\d+)", [
            "methods" => \WP_REST_Server::DELETABLE,
            "permission_callback" => $permission,
            "callback" => function ($request) {
                $location_id = absint($request->get_param("location_id"));
                $relationships = new FileRelationshipManager();
                if (!$relationships->delete_location($location_id)) {
                    return new \WP_Error(
                        "invalid_location",
                        __("The file location could not be deleted.", "modpress"),
                        ["status" => 404],
                    );
                }
                return rest_ensure_response(["success" => true]);
            },
        ]);
    }
    /**
     * Register admin actions.
     *
     * @since 1.0.0
     */
    public function register_actions(): void {
        /**
         * Initialize the FunctionsMod instance.
         *
         * @since 1.0.0
         */
        $this->functions_mod = $this->functions_mod ?? new FunctionsMod();

        //add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
        add_action("admin_post_modpress_save_group", [$this->functions_mod, "save_group"]);
        add_action("admin_post_modpress_delete_group", [$this->functions_mod, "delete_group"]);
        add_action("admin_post_modpress_save_group_entry", [$this->functions_mod, "save_group_entry"]);
        add_action("admin_post_modpress_delete_group_entry", [$this->functions_mod, "delete_group_entry"]);
        add_action("admin_post_modpress_save_tags", [$this->functions_mod, "save_tags"]);
        add_action("admin_post_modpress_save_files", [$this->functions_mod, "save_files"]);
        add_action("admin_post_modpress_save_file", [$this->functions_mod, "save_file"]);
        add_action("admin_post_modpress_delete_file", [$this->functions_mod, "delete_file"]);
        add_action("admin_post_modpress_save_file_type", [$this->functions_mod, "save_file_type"]);
        add_action("admin_post_modpress_delete_file_type", [$this->functions_mod, "delete_file_type"]);
        add_action("admin_post_modpress_save_file_host", [$this->functions_mod, "save_file_host"]);
        add_action("admin_post_modpress_delete_file_host", [$this->functions_mod, "delete_file_host"]);
        add_action("admin_post_modpress_save_changelog", [$this->functions_mod, "save_changelog"]);
        add_action("admin_post_modpress_delete_changelog", [$this->functions_mod, "delete_changelog"]);
        add_action("admin_post_modpress_save_changelog_category", [$this->functions_mod, "save_changelog_category"]);
        add_action("admin_post_modpress_delete_changelog_category", [
            $this->functions_mod,
            "delete_changelog_category",
        ]);
        add_action("admin_post_modpress_save_mod", [$this->functions_mod, "save_mod"]);
        add_action("admin_post_modpress_delete_mod", [$this->functions_mod, "delete_mod"]);
        add_action("admin_post_modpress_save_licence", [$this->functions_mod, "save_licence"]);
        add_action("admin_post_modpress_delete_licence", [$this->functions_mod, "delete_licence"]);
    }
    /**
     * Register the assets for the mod manager.
     *
     * @param Assets $assets Assets instance.
     * @return void
     * @since 1.0.0
     */
    public function register_assets(Assets $assets): void {
        /**
         * Register the assets for each tab.
         *
         * @since 1.0.0
         */
        $this->register_tab_assets($assets, ["mods"], "mods");
        /**
         * Register the assets for the groups tab.
         *
         * @since 1.0.0
         */
        $this->register_tab_assets($assets, ["groups"], "groups");
        /**
         * Register the assets for the changelog tab.
         *
         * @since 1.0.0
         */
        $this->register_tab_assets($assets, ["changelog"], "changelogs");
        /**
         * Register the assets for the files tab.
         *
         * @since 1.0.0
         */
        $this->register_tab_assets($assets, ["files"], "files");
        /**
         * Register the assets for the tags tab.
         *
         * @since 1.0.0
         */
        $this->register_tab_assets($assets, ["tags"], "tags");
        /**
         * Register the assets for the DataTables helper.
         *
         * @since 1.0.0
         */
        DataTablesHelper::register_assets($assets, "group", "mod-manager");
    }
    /**
     * Render the mod manager shell.
     *
     * @return void
     * @since 1.0.0
     */
    public function render(string $tab = "", string $form = ""): void {
        $tab =
            "" !== $tab
                ? SanitizationHelper::key($tab, "dashboard")
                : SanitizationHelper::key(wp_unslash($_GET["tab"] ?? "dashboard"), "dashboard");
        $tab = $this->normalize_tab($tab);
        $form = $this->normalize_form_state($form);
        if ("" === $form) {
            $form = $this->normalize_form_state(RequestHelper::get_key("form", ""));
        }
        $capabilities = [
            "dashboard" => "modpress_manager_dashboard",
            "groups" => "modpress_manager_groups_view",
            "tags" => "modpress_manager_tags_view",
            "changelog" => "modpress_manager_mods_view",
            "files" => "modpress_manager_mods_view",
            "mods" => "modpress_manager_mods_view",
        ];

        if (!PermissionHelper::can($capabilities[$tab] ?? "modpress_manager_dashboard")) {
            wp_die(esc_html__("You are not authorized to access this ModPress screen.", "modpress"));
        }

        $this->header($this->title($tab));
        $this->render_tab_content($tab, $form);
        $this->footer();
    }

    /**
     * Render the content for a specific tab.
     *
     * @param string $tab Tab slug.
     * @return void
     * @since 1.0.0
     */
    public function render_tab_content(string $tab, string $form = ""): void {
        $tab = $this->normalize_tab($tab);
        $form = $this->normalize_form_state($form);

        $view_capabilities = [
            "dashboard" => ["modpress_manager_mods_view"],
            "changelog" => ["modpress_manager_mods_view"],
            "mods" => ["modpress_manager_mods_view"],
            "groups" => ["modpress_manager_groups_view"],
            "files" => ["modpress_manager_mods_view"],
            "tags" => ["modpress_manager_tags_view"],
        ];

        $can_view = true;
        foreach ($view_capabilities[$tab] ?? [] as $capability) {
            if (current_user_can("manage_options") || current_user_can($capability)) {
                continue;
            }

            $can_view = false;
            break;
        }

        if (!$can_view) {
            wp_die(esc_html__("You are not authorized to view these Mod Manager pages.", "modpress"));
        }

        $screen = $this->get_tab_screen($tab);
        if (null === $screen) {
            return;
        }

        $screen_content = $screen;
        if ("mods" === $tab && in_array($form, ["new", "edit"], true) && $screen_content instanceof Mods) {
            $screen_content->render_page_content($form);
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
    private function get_tab_screen(string $tab): ?object {
        switch ($tab) {
            case "dashboard":
                return new ModDashboard();
            case "groups":
                return new ModGroups();
            case "changelog":
                return new ModChangeLogs();
            case "files":
                return new ModFiles();
            case "mods":
                return new Mods();
            case "tags":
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
    protected function normalize_tab(string $tab): string {
        $allowed = ["dashboard", "mods", "groups", "changelog", "files", "tags"];

        if (in_array($tab, $allowed, true)) {
            return $tab;
        }
        return "dashboard";
    }

    /**
     * Normalize a Mod Manager form state.
     *
     * @param string $form Raw form state.
     * @return string
     * @since 1.0.0
     */
    protected function normalize_form_state(string $form): string {
        $form = SanitizationHelper::key($form);
        return in_array($form, ["new", "edit"], true) ? $form : "";
    }

    /**
     * Get the page title for a given tab.
     *
     * @param string $tab Tab slug.
     * @return string
     * @since 1.0.0
     */
    protected function title(string $tab): string {
        $labels = [
            "dashboard" => __("Mod Manager - Dashboard", "modpress"),
            "groups" => __("Mod Manager - Groups", "modpress"),
            "changelog" => __("Mod Manager - Change Logs", "modpress"),
            "files" => __("Mod Manager - Files", "modpress"),
            "mods" => __("Mod Manager - Mods", "modpress"),
            "tags" => __("Mod Manager - Tags", "modpress"),
        ];

        return $labels[$tab] ?? $labels["dashboard"];
    }
}
