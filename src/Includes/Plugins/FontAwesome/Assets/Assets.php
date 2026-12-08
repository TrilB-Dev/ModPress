<?php
/**
 * FontAwesome Assets class.
 *
 * @package ModPress
 * @subpackage Includes\Plugins\FontAwesome\Assets
 * @since 1.0.0
 */
//prettier-ignore
namespace ModPress\Includes\Plugins\FontAwesome\Assets;

use ModPress\Assets\Assets as RootAssets;
use ModPress\Includes\Functions\Helpers\LoaderHelper;
use ModPress\Includes\Plugins\FontAwesome\Includes\Settings\Settings;

final class Assets extends RootAssets {
    /**
     * Register the FontAwesome assets.
     *
     * @since 1.0.0
     */
    public function register(): void {
        new LoaderHelper()->register_component($this, [
                [
                    "type" => "filter",
                    "hook" => "modpress_admin_assets",
                    "callback" => "register_admin_assets",
                    "accepted_args" => 2,
                ],
                [
                    "type" => "filter",
                    "hook" => "modpress_frontend_assets",
                    "callback" => "register_frontend_assets",
                    "accepted_args" => 2,
                ],
            ])->run();
        add_filter("script_loader_tag", [$this, "add_crossorigin_attribute"], 10, 3);
    }
    /**
     * Register the admin assets for FontAwesome.
     *
     * @param array $assets The current assets array.
     * @param string $context The context in which the assets are being registered.
     * @return array The modified assets array.
     * @since 1.0.0
     */
    public function register_admin_assets(array $assets, string $context = "admin"): array {
        if ("admin" !== $context) {
            return $assets;
        }
        $assets = $this->fontawesome($assets);
        if (Settings::enable_icon_picker()) {
            $assets["styles"][] = [
                "handle" => "modpress-fontawesome-icon-picker",
                "src" => MODPRESS_PLUGINS_URL . "/FontAwesome/Assets/dist/css/fontawesome.icon-picker.css",
                "deps" => ["modpress-bootstrap"],
                "version" => MODPRESS_VERSION,
            ];
            $assets["scripts"][] = [
                "handle" => "modpress-fontawesome-icon-picker",
                "src" => MODPRESS_PLUGINS_URL . "/FontAwesome/Assets/dist/js/fontawesome.icon-picker.js",
                "deps" => ["modpress-bootstrap"],
                "version" => MODPRESS_VERSION,
                "in_footer" => true,
                "localize" => [
                    "object_name" => "modpress_fa_picker",
                    "data" => [
                        "ajax_url" => admin_url("admin-ajax.php"),
                        "nonce" => wp_create_nonce("modpress_fontawesome_picker"),
                        "per_page" => 48,
                        "strings" => [
                            "loading" => __("Loading icons...", "modpress"),
                            "no_icons_found" => __("No icons found.", "modpress"),
                            "request_failed" => __("Unable to load Font Awesome metadata.", "modpress"),
                            "previous" => __("Previous", "modpress"),
                            "next" => __("Next", "modpress"),
                            "fallback" => __(
                                "Font Awesome metadata is unavailable. Showing the local fallback catalogue.",
                                "modpress",
                            ),
                        ],
                    ],
                ],
            ];
        }
        return $assets;
    }
    /**
     * Register the frontend assets for FontAwesome.
     *
     * @param array $assets The current assets array.
     * @param string $context The context in which the assets are being registered.
     * @return array The modified assets array.
     * @since 1.0.0
     */
    public function register_frontend_assets(array $assets, string $context = "frontend"): array {
        return "frontend" === $context ? $this->fontawesome($assets) : $assets;
    }
    /**
     * Get the FontAwesome assets based on the current settings.
     *
     * @param array $assets The current assets array.
     * @return array The modified assets array.
     * @since 1.0.0
     */
    private function fontawesome(array $assets): array {
        $type = Settings::get_type();
        $kit = trim(Settings::get_kit_id());
        $tech = Settings::get_cdn_technology();
        if ("kit" === $type && "" !== $kit) {
            $assets["scripts"][] = [
                "handle" => "modpress-fontawesome-kit",
                "src" => "https://kit.fontawesome.com/" . rawurlencode($kit) . ".js",
                "deps" => [],
                "version" => null,
                "in_footer" => false,
            ];
            return $assets;
        }
        if ("svg" === $tech) {
            foreach (["fontawesome", "solid", "brands"] as $name) {
                $assets["scripts"][] = [
                    "handle" => "modpress-fontawesome-" . $name,
                    "src" => "https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/js/" . $name . ".min.js",
                    "deps" => "fontawesome" === $name ? [] : ["modpress-fontawesome-fontawesome"],
                    "in_footer" => true,
                ];
            }
        } else {
            foreach (["fontawesome", "solid", "brands"] as $name) {
                $assets["styles"][] = [
                    "handle" => "modpress-fontawesome-" . $name,
                    "src" => "https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/" . $name . ".min.css",
                    "deps" => "fontawesome" === $name ? [] : ["modpress-fontawesome-fontawesome"],
                ];
            }
        }
        return $assets;
    }
    /**
     * Add the crossorigin attribute to the FontAwesome kit script tag.
     *
     * @param string $tag The HTML tag for the script.
     * @param string $handle The script handle.
     * @param string $src The script source URL.
     * @return string The modified HTML tag.
     * @since 1.0.0
     */
    public function add_crossorigin_attribute($tag, $handle, $src) {
        return "modpress-fontawesome-kit" === $handle
            ? '<script src="' . esc_url($src) . '" crossorigin="anonymous"></script>' . "\n"
            : $tag;
    }
}
