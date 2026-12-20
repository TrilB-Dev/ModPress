<?php
/**
 * Manager class for ModPress plugin.
 *
 * @package ModPress
 * @subpackage Admin\Manager
 * @since 1.0.0
 */
namespace ModPress\Admin\Manager;

use ModPress\Assets\Assets;
use ModPress\Admin\Manager\UI\Footer;
use ModPress\Admin\Manager\UI\Header;
use ModPress\Admin\Manager\UI\Sidebar;

if (!defined("ABSPATH")) {
    exit();
}

abstract class Manager {
    /**
     * The current manager section key.
     *
     * @var string
     * @since 1.0.0
     */
    protected string $page = "";

    /**
     * Get the manager section key.
     *
     * @return string
     * @since 1.0.0
     */
    public function get_page(): string {
        return $this->page;
    }

    /**
     * Register page assets for this manager.
     *
     * Subclasses should override this with their own asset registration.
     *
     * @param Assets $assets Asset registry.
     * @return void
     * @since 1.0.0
     */
    public function register_assets(Assets $assets): void {
        // Intentionally left empty; section managers override this when needed.
    }

    /**
     * Normalize a manager route alias to a canonical key.
     *
     * @param string $value Raw group or tab value.
     * @param array<string, string> $aliases Supported aliases.
     * @param string $fallback Default value.
     * @return string
     * @since 1.0.0
     */
    protected function normalize_route(string $value, array $aliases, string $fallback = ""): string {
        $key = sanitize_key($value);
        if ("" === $key) {
            return $fallback;
        }

        return $aliases[$key] ?? $fallback;
    }

    /**
     * Register one asset bundle for a group of admin pages.
     *
     * @param Assets             $assets Asset registry.
     * @param array<int, string> $pages Admin page slugs.
     * @param string             $bundle Compiled bundle name.
     * @return void
     * @since 1.0.0
     */
    protected function register_page_assets(Assets $assets, array $pages, string $bundle): void {
        foreach ($pages as $page) {
            $assets->register_page($page, $this->assets($bundle));
        }
    }

    /**
     * Register one asset bundle for an exact admin group.
     *
     * @param Assets $assets Asset registry.
     * @param array<int, string> $groups Admin group slugs.
     * @param string $bundle Compiled bundle name.
     * @return void
     */
    protected function register_group_assets(Assets $assets, array $groups, string $bundle): void {
        foreach ($groups as $group) {
            $assets->register_group($group, $this->assets($bundle));
        }
    }

    /**
     * Register one asset bundle for exact admin tabs.
     *
     * @param Assets $assets Asset registry.
     * @param array<int, string> $tabs Admin tab slugs.
     * @param string $bundle Compiled bundle name.
     * @return void
     */
    protected function register_tab_assets(Assets $assets, array $tabs, string $bundle): void {
        foreach ($tabs as $tab) {
            $assets->register_tab($tab, $this->assets($bundle));
        }
    }

    /**
     * Build the asset definition for an admin bundle.
     *
     * @param string $bundle Compiled bundle name.
     * @return array<string, array<int, array<string, mixed>>> Asset definition.
     * @since 1.0.0
     */
    protected function assets(string $bundle): array {
        $bundle_name = $this->resolve_bundle_name($bundle);
        $script_dependencies = ["modpress-bootstrap", "modpress-admin-ui"];
        if (in_array($bundle, ["settings", "plugins"], true)) {
            $script_dependencies[] = "modpress-admin-ajax";
        }

        return [
            "styles" => [],
            "scripts" => [
                [
                    "handle" => "modpress-admin-" . $bundle,
                    "src" => MODPRESS_ASSETS_URL . "/dist/js/" . $bundle_name . ".js",
                    "deps" => array_values(array_unique($script_dependencies)),
                    "in_footer" => true,
                ],
            ],
        ];
    }

    /**
     * Map the logical bundle name to the compiled asset file name.
     *
     * @param string $bundle Logical bundle name.
     * @return string Compiled bundle file name.
     * @since 1.0.0
     */
    protected function resolve_bundle_name(string $bundle): string {
        if (false !== strpos($bundle, ".")) {
            return $bundle;
        }

        $mapping = [
            "dashboard" => "admin.dashboard",
            "mod-manager" => "admin.mod.mods",
            "mods" => "admin.mod.mods",
            "groups" => "admin.mod.groups",
            "changelog" => "admin.mod.changelogs",
            "files" => "admin.mod.files",
            "tags" => "admin.mod.tags",
            "settings" => "admin.settings",
            "tools" => "admin.tools",
            "plugins" => "admin.plugins",
        ];

        return $mapping[$bundle] ?? "admin." . $bundle;
    }

    /**
     * Map the logical bundle to the shared compiled CSS file.
     *
     * All admin entry styles are emitted into the shared admin.ui.css bundle.
     *
     * @param string $bundle Logical bundle name.
     * @return string Compiled stylesheet bundle file name.
     * @since 1.0.0
     */
    protected function resolve_style_bundle_name(string $bundle): string {
        if ("" === trim($bundle)) {
            return "admin.ui";
        }

        return "admin.ui";
    }

    /**
     * Render the shared admin page header.
     *
     * @param string $title Page title.
     * @return void
     * @since 1.0.0
     */
    protected function header(string $title): void {
        echo '<div class="wrap modpress-admin">';
        Header::render();
        ?>
		<main class="modpress-admin-main">
			<div class="container-fluid modpress-shell px-3 px-lg-4 py-4">
				<div class="row g-4">
					<?php Sidebar::render(); ?>
					<section class="col-12 col-lg flex-grow-1" aria-labelledby="modpress-page-title">
		<?php
    }

    /**
     * Render the shared admin page footer.
     *
     * @return void
     * @since 1.0.0
     */
    protected function footer(): void {
        Footer::render();
        echo "</div>";
    }

    /**
     * Render a dashboard statistic card.
     *
     * @param string $label Card label.
     * @param mixed  $value Card value.
     * @param string $slug Destination admin page slug.
     * @return void
     * @since 1.0.0
     */
    protected function card(string $label, $value, string $slug): void {
        printf(
            '<div class="col-md-6 col-xl-3 mb-4"><div class="card modpress-dashboard-card h-100 shadow-sm"><div class="card-body"><h2 class="h6 text-muted">%s</h2><p class="display-6 mb-0"><a class="text-decoration-none" href="%s">%s</a></p></div></div></div>',
            esc_html($label),
            esc_url(admin_url("admin.php?page=" . $slug)),
            esc_html((string) $value),
        );
    }
}
