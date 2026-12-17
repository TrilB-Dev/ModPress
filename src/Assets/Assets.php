<?php
/**
 * ModPress Assets
 *
 * @package ModPress
 * @subpackage Assets
 * @since 1.0.0
 */
namespace ModPress\Assets;

use ModPress\Includes\Functions\Helpers\ImageHelper;
use ModPress\Includes\Functions\Helpers\LoaderHelper;
use ModPress\Includes\Functions\Helpers\RequestHelper;
use ModPress\Includes\Functions\Helpers\SanitizationHelper;

if (!defined("ABSPATH")) {
    exit();
}

class Assets {
    /**
     * Array to hold registered assets for different pages.
     *
     * @var array
     * @since 1.0.0
     */
    private array $pages = [];
    /**
     * Array to hold registered asset groups.
     *
     * @var array
     * @since 1.0.0
     */
    private array $groups = [];
    /**
     * Array to hold registered asset tabs.
     *
     * @var array
     * @since 1.0.0
     */
    private array $tabs = [];
    /**
     * Registers the default assets for the plugin.
     *
     * @return void
     */
    public function register(): void {
        new LoaderHelper()
            ->register_component($this, [
                [
                    "type" => "filter",
                    "hook" => "modpress_base_assets",
                    "callback" => "default_assets",
                    "priority" => 90,
                    "accepted_args" => 2,
                ],
                [
                    "type" => "action",
                    "hook" => "wp_enqueue_scripts",
                    "callback" => "enqueue_frontend",
                ],
                [
                    "type" => "action",
                    "hook" => "admin_enqueue_scripts",
                    "callback" => "enqueue_admin",
                ],
            ])
            ->run();
    }
    /**
     * Registers assets for a specific page.
     *
     * @param string $page The page identifier.
     * @param array  $assets The assets to register for the page.
     * @return void
     */
    public function register_page(string $page, array $assets): void {
        $page = SanitizationHelper::key($page);
        $this->pages[$page] = [
            "styles" => array_merge($this->pages[$page]["styles"] ?? [], $assets["styles"] ?? []),
            "scripts" => array_merge($this->pages[$page]["scripts"] ?? [], $assets["scripts"] ?? []),
        ];
    }
    /**
     * Registers assets for a specific group.
     *
     * @param string $group The group identifier.
     * @param array  $assets The assets to register for the group.
     * @return void
     */
    public function register_group(string $group, array $assets): void {
        $group = SanitizationHelper::key($group);
        $this->groups[$group] = [
            "styles" => array_merge($this->groups[$group]["styles"] ?? [], $assets["styles"] ?? []),
            "scripts" => array_merge($this->groups[$group]["scripts"] ?? [], $assets["scripts"] ?? []),
        ];
    }
    /**
     * Registers assets for a specific tab.
     *
     * @param string $tab The tab identifier.
     * @param array  $assets The assets to register for the tab.
     * @return void
     */
    public function register_tab(string $tab, array $assets): void {
        $tab = SanitizationHelper::key($tab);
        $this->tabs[$tab] = [
            "styles" => array_merge($this->tabs[$tab]["styles"] ?? [], $assets["styles"] ?? []),
            "scripts" => array_merge($this->tabs[$tab]["scripts"] ?? [], $assets["scripts"] ?? []),
        ];
    }
    /**
     * Returns the default assets for the plugin.
     *
     * @param array  $assets The current assets.
     * @param string $context The context (e.g., 'frontend', 'admin').
     * @return array The default assets.
     */
    public function default_assets(array $assets, string $context): array {
        $defaults = [
            "styles" => [
                [
                    "handle" => "modpress-wp-override",
                    "src" => MODPRESS_ASSETS_URL . "/dist/css/wpoverride.css",
                    "deps" => ["forms"],
                ],
                [
                    "handle" => "modpress-bootstrap",
                    "src" => MODPRESS_ASSETS_URL . "/dist/css/bootstrap.css",
                    "version" => "5.3.8",
                    "deps" => ["modpress-wp-override"],
                ],
                [
                    "handle" => "modpress-bootstrap-select",
                    "src" => MODPRESS_ASSETS_URL . "/dist/css/bootstrap-select.min.css",
                    "version" => "1.2.2",
                    "deps" => ["modpress-bootstrap"],
                ],
                [
                    "handle" => "modpress-bs-country-data",
                    "src" => MODPRESS_ASSETS_URL . "/dist/css/bs-country-data.min.css",
                    "version" => "1.0.4",
                    "deps" => ["modpress-bootstrap-select"],
                ],
                [
                    "handle" => "modpress-admin-ui",
                    "src" => MODPRESS_ASSETS_URL . "/dist/css/admin.ui.css",
                    "version" => MODPRESS_VERSION,
                    "deps" => ["modpress-bootstrap"],
                ],
            ],
            "scripts" => [
                [
                    "handle" => "modpress-bootstrap",
                    "src" => MODPRESS_ASSETS_URL . "/dist/js/bootstrap.js",
                    "version" => "5.3.8",
                    "in_footer" => true,
                ],
                [
                    "handle" => "modpress-bootstrap-select",
                    "src" => MODPRESS_ASSETS_URL . "/dist/js/bootstrap-select.min.js",
                    "version" => "1.2.2",
                    "deps" => ["modpress-bootstrap"],
                    "in_footer" => true,
                ],
                [
                    "handle" => "modpress-bs-country-data",
                    "src" => MODPRESS_ASSETS_URL . "/dist/js/bs-country-data.min.js",
                    "version" => "1.0.4",
                    "deps" => ["modpress-bootstrap-select"],
                    "in_footer" => true,
                ],
                [
                    "handle" => "modpress-admin-ui",
                    "src" => MODPRESS_ASSETS_URL . "/dist/js/admin.ui.js",
                    "version" => MODPRESS_VERSION,
                    "deps" => ["modpress-bootstrap"],
                    "in_footer" => true,
                ],
            ],
        ];

        return ["base" => $defaults] + $defaults;
    }

    /**
     * Enqueues the frontend assets for the plugin.
     *
     * @return void
     * @since 1.0.0
     */
    public function enqueue_frontend(): void {
        if (!is_singular("modpress_page")) {
            return;
        }

        $assets = apply_filters("modpress_base_assets", [], "frontend");
        $this->enqueue_registered("frontend", [
            "styles" => array_merge($assets["base"]["styles"] ?? [], [
                [
                    "handle" => "modpress-public",
                    "src" => MODPRESS_ASSETS_URL . "/dist/css/public.css",
                    "version" => MODPRESS_VERSION,
                ],
            ]),
            "scripts" => array_merge($assets["base"]["scripts"] ?? [], [
                [
                    "handle" => "modpress-public",
                    "src" => MODPRESS_ASSETS_URL . "/dist/js/public.js",
                    "version" => MODPRESS_VERSION,
                    "in_footer" => true,
                ],
            ]),
        ]);
    }
    /**
     * Enqueues the admin assets for the plugin.
     *
     * @param string $hook_suffix The current admin page hook suffix.
     * @return void
     * @since 1.0.0
     */
    public function enqueue_admin(string $hook_suffix): void {
        if (false === strpos($hook_suffix, "modpress")) {
            return;
        }

        $page = RequestHelper::get_key("page", "modpress");
        $group = RequestHelper::get_key("group", "");
        $tab = RequestHelper::get_key("tab", "");
        $registered = [];
        $registered = $this->merge_registered_assets($registered, $this->pages[$page] ?? []);
        if ("" !== $group) {
            $registered = $this->merge_registered_assets($registered, $this->groups[$group] ?? []);
        }
        if ("" !== $tab) {
            $registered = $this->merge_registered_assets($registered, $this->tabs[$tab] ?? []);
        }
        $base = apply_filters("modpress_base_assets", [], "admin");
        $this->enqueue_registered("admin", [
            "styles" => array_merge($base["styles"] ?? [], $registered["styles"] ?? []),
            "scripts" => array_merge(
                $base["scripts"] ?? [],
                [
                    [
                        "handle" => "modpress-admin-ajax",
                        "src" => MODPRESS_ASSETS_URL . "/dist/js/admin.ajax.js",
                        "version" => MODPRESS_VERSION,
                        "deps" => ["modpress-bootstrap"],
                        "in_footer" => true,
                    ],
                ],
                $registered["scripts"] ?? [],
            ),
        ]);
    }
    /**
     * Enqueues the registered assets for a given context.
     *
     * @param string $context The context (e.g., 'frontend', 'admin').
     * @param array  $assets The assets  enqueue.
     * @return void
     * @since 1.0.0
     */
    protected function enqueue_registered(string $context, array $assets): void {
        $assets = apply_filters("modpress_" . $context . "_assets", $assets, $context);
        $this->enqueue_bundle($assets);
    }

    /**
     * Merge registered style and script bundles once by handle.
     *
     * @param array<string, array<itont, array<string, mixed>>> $target Current bundle.
     * @param array<string, array<int, array<string, mixed>>> $source Registered bundle.
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function merge_registered_assets(array $target, array $source): array {
        $target["styles"] = array_merge($target["styles"] ?? [], $source["styles"] ?? []);
        $target["scripts"] = array_merge($target["scripts"] ?? [], $source["scripts"] ?? []);

        foreach (["styles", "scripts"] as $type) {
            $seen = [];
            $unique = [];
            foreach ($target[$type] ?? [] as $asset) {
                $handle = (string) ($asset["handle"] ?? "");
                if ("" !== $handle && isset($seen[$handle])) {
                    continue;
                }
                if ("" !== $handle) {
                    $seen[$handle] = true;
                }
                $unique[] = $asset;
            }
            $target[$type] = $unique;
        }

        return $target;
    }
    /**
     * Enqueues a bundle of assets (styles and scripts).
     *
     * @param array $assets The assets to enqueue.
     * @return void
     * @since 1.0.0
     */
    protected function enqueue_bundle(array $assets): void {
        $enqueued_styles = [];
        foreach ($assets["styles"] ?? [] as $style) {
            $handle = (string) ($style["handle"] ?? "");
            if ("" === $handle || isset($enqueued_styles[$handle])) {
                continue;
            }
            $enqueued_styles[$handle] = true;
            LoaderHelper::enqueue_style(
                $style["handle"],
                $style["src"],
                $style["deps"] ?? [],
                $style["version"] ?? MODPRESS_VERSION,
                $style["media"] ?? "all",
            );
        }
        $enqueued_scripts = [];
        foreach ($assets["scripts"] ?? [] as $script) {
            $handle = (string) ($script["handle"] ?? "");
            if ("" === $handle || isset($enqueued_scripts[$handle])) {
                continue;
            }
            $enqueued_scripts[$handle] = true;
            LoaderHelper::enqueue_script(
                $script["handle"],
                $script["src"],
                $script["deps"] ?? [],
                $script["version"] ?? MODPRESS_VERSION,
                $script["in_footer"] ?? true,
            );
            if (isset($script["localize"]["object_name"], $script["localize"]["data"])) {
                LoaderHelper::localize_script(
                    $script["handle"],
                    $script["localize"]["object_name"],
                    $script["localize"]["data"],
                );
            }
        }

        if (wp_script_is("modpress-admin-ui", "enqueued")) {
            LoaderHelper::localize_script("modpress-admin-ui", "modpressOnboarding", [
                "ajaxUrl" => admin_url("admin-ajax.php"),
                "nonce" => wp_create_nonce("modpress_dismiss_onboarding"),
            ]);
        }

        $route = $this->current_admin_route();
        $settings_page = "modpress" === $route["page"] && "settings" === $route["group"];
        $plugin_tab = in_array($route["tab"], ["plugins", "third-party"], true);

        if ($settings_page && $plugin_tab) {
            $settings_config = [
                "ajaxUrl" => admin_url("admin-ajax.php"),
                "nonce" => wp_create_nonce("modpress_settings_tabs"),
                "pluginNonce" => wp_create_nonce("wp_rest"),
                "pluginSettingsNonce" => wp_create_nonce("wp_rest"),
                "restUrl" => rest_url("modpress/v1/"),
                "restNonce" => wp_create_nonce("wp_rest"),
            ];
            foreach (["modpress-admin-settings", "modpress-admin-plugins"] as $handle) {
                if (wp_script_is($handle, "enqueued")) {
                    LoaderHelper::localize_script($handle, "modpressSettingsTabs", $settings_config);
                }
            }
            if (wp_script_is("modpress-admin-ajax", "enqueued")) {
                LoaderHelper::localize_script("modpress-admin-ajax", "modpressManager", [
                    "restUrl" => rest_url("modpress/v1/"),
                    "restNonce" => wp_create_nonce("wp_rest"),
                    "nonce" => wp_create_nonce("wp_rest"),
                ]);
            }
        }
        if (
            "modpress" === $route["page"] &&
            in_array($route["group"], ["wiki-manager", "wikis"], true) &&
            wp_script_is("modpress-admin", "enqueued")
        ) {
            LoaderHelper::localize_script("modpress-admin", "modpressManager", [
                "ajaxUrl" => admin_url("admin-ajax.php"),
                "nonce" => wp_create_nonce("modpress_manage"),
            ]);
        }
    }

    /**
     * Get the current admin route values.
     *
     * @return array{page:string,group:string,tab:string}
     */
    private function current_admin_route(): array {
        return [
            "page" => RequestHelper::get_key("page", ""),
            "group" => RequestHelper::get_key("group", ""),
            "tab" => RequestHelper::get_key("tab", ""),
        ];
    }
    /**
     * Retrieves the URL of an image asset.
     *
     * @param string $file The image file name.
     * @return string The URL of the image asset.
     * @since 1.0.0
     */
    public static function get_image(string $file): string {
        return ImageHelper::get_image_url("core", $file);
    }
}
