<?php
/**
 * FontAwesome Settings class.
 *
 * @package ModPress
 * @subpackage Includes\Plugins\FontAwesome\Includes\Settings
 * @since 1.0.0
 */
//prettier-ignore
namespace ModPress\Includes\Plugins\FontAwesome\Includes\Settings;
use ModPress\Includes\Settings\Settings as BaseSettings;
use ModPress\Includes\Functions\Helpers\SanitizationHelper;

final class Settings {
    /**
     * Register the FontAwesome settings.
     *
     * @since 1.0.0
     */
    public function register(): void {
        BaseSettings::register_group("fontawesome", [
            "fontawesome_type" => "cdn",
            "fontawesome_cdn_technology" => "webfont",
            "fontawesome_kit_id" => "",
            "fontawesome_enable_icon_picker" => true,
            "fontawesome_api_version" => "7.x",
            "fontawesome_api_token" => "",
            "fontawesome_metadata_cache_ttl" => DAY_IN_SECONDS,
        ]);
    }
    /**
     * Check if the icon picker is enabled.
     *
     * @return bool True if enabled, false otherwise.
     * @since 1.0.0
     */
    public static function enable_icon_picker(): bool {
        return BaseSettings::get_bool("fontawesome_enable_icon_picker", true) ||
            BaseSettings::get_bool("fontawesome_icon_picker", false);
    }
    /**
     * Get the FontAwesome type.
     *
     * @return string FontAwesome type.
     * @since 1.0.0
     */
    public static function get_type(): string {
        $v = BaseSettings::get_key("fontawesome_type", "cdn");
        return in_array($v, ["cdn", "kit"], true) ? $v : "cdn";
    }
    /**
     * Get the FontAwesome Kit ID.
     *
     * @return string Kit ID.
     * @since 1.0.0
     */
    public static function get_kit_id(): string {
        return BaseSettings::get_string("fontawesome_kit_id", "");
    }
    /**
     * Get the CDN technology for FontAwesome.
     *
     * @return string CDN technology.
     * @since 1.0.0
     */
    public static function get_cdn_technology(): string {
        $v = BaseSettings::get_key("fontawesome_cdn_technology", "webfont");
        return in_array($v, ["webfont", "svg"], true) ? $v : "webfont";
    }
    /**
     * Get the FontAwesome API version.
     *
     * @return string API version.
     * @since 1.0.0
     */
    public static function get_api_version(): string {
        return BaseSettings::get_string("fontawesome_api_version", "7.x");
    }
    /**
     * Get the FontAwesome API token.
     *
     * @return string API token.
     * @since 1.0.0
     */
    public static function get_api_token(): string {
        return BaseSettings::get_string("fontawesome_api_token", "");
    }
    /**
     * Get the metadata cache TTL for FontAwesome.
     *
     * @return int Cache TTL in seconds.
     * @since 1.0.0
     */
    public static function get_metadata_cache_ttl(): int {
        return max(HOUR_IN_SECONDS, absint(BaseSettings::get("fontawesome_metadata_cache_ttl", DAY_IN_SECONDS)));
    }
    /**
     * Get the FontAwesome settings page configuration.
     *
     * @return array Settings page configuration.
     * @since 1.0.0
     */
    public function get_settings_page(): array {
        return [
            "slug" => "fontawesome",
            "label" => __("FontAwesome", "modpress"),
            "title" => __("FontAwesome integration", "modpress"),
            "layout" => "table",
            "fields" => [
                [
                    "key" => "fontawesome_type",
                    "label" => __("FontAwesome Type", "modpress"),
                    "description" => __("Select how Font Awesome is loaded in ModPress.", "modpress"),
                    "type" => "select",
                    "class" => "w-100",
                    "options" => ["cdn" => __("CDN", "modpress"), "kit" => __("Kit", "modpress")],
                    "default" => "cdn",
                ],
                [
                    "key" => "fontawesome_cdn_technology",
                    "label" => __("CDN Technology", "modpress"),
                    "type" => "select",
                    "class" => "w-100",
                    "options" => ["svg" => __("SVG", "modpress"), "webfont" => __("Web Font", "modpress")],
                    "default" => "webfont",
                    "visible_when" => ["fontawesome_type" => "cdn"],
                ],
                [
                    "key" => "fontawesome_kit_id",
                    "label" => __("Kit ID", "modpress"),
                    "description" => __("The token used in the Font Awesome Kit embed URL.", "modpress"),
                    "type" => "text",
                    "class" => "w-100",
                    "default" => "",
                    "visible_when" => ["fontawesome_type" => "kit"],
                    "required" => ["fontawesome_type" => "kit"],
                ],
                [
                    "key" => "fontawesome_enable_icon_picker",
                    "label" => __("Enable icon picker", "modpress"),
                    "type" => "switch",
                    "default" => true,
                ],
                [
                    "key" => "fontawesome_api_version",
                    "label" => __("Metadata version", "modpress"),
                    "description" => __("Release or major range used for public metadata, such as 7.x.", "modpress"),
                    "type" => "text",
                    "class" => "w-100",
                    "default" => "7.x",
                ],
                [
                    "key" => "fontawesome_api_token",
                    "label" => __("Optional API token", "modpress"),
                    "description" => __(
                        "Optional. Enables metadata restricted to the configured Kit when the account supports API access.",
                        "modpress",
                    ),
                    "type" => "password",
                    "class" => "w-100",
                    "default" => "",
                    "visible_when" => ["fontawesome_type" => "kit"],
                ],
                [
                    "key" => "fontawesome_metadata_cache_ttl",
                    "label" => __("Metadata cache duration", "modpress"),
                    "description" => __("Cache duration in seconds. Minimum 3600.", "modpress"),
                    "type" => "number",
                    "class" => "w-100",
                    "default" => DAY_IN_SECONDS,
                ],
            ],
        ];
    }
    /**
     * Sanitize the FontAwesome settings input.
     *
     * @param array $input Input data.
     * @return array Sanitized settings.
     * @since 1.0.0
     */
    public function sanitize($input): array {
        $input = is_array($input) ? $input : [];
        $type = SanitizationHelper::key($input["fontawesome_type"] ?? "cdn", "cdn");
        $input["fontawesome_type"] = in_array($type, ["cdn", "kit"], true) ? $type : "cdn";
        $technology = SanitizationHelper::key($input["fontawesome_cdn_technology"] ?? "webfont", "webfont");
        $input["fontawesome_cdn_technology"] = in_array($technology, ["webfont", "svg"], true) ? $technology : "webfont";
        $input["fontawesome_kit_id"] = "kit" === $input["fontawesome_type"] ? sanitize_key($input["fontawesome_kit_id"] ?? "") : "";
        $input["fontawesome_enable_icon_picker"] = !empty($input["fontawesome_enable_icon_picker"]);
        $input["fontawesome_icon_picker"] = $input["fontawesome_enable_icon_picker"];
        $version = trim((string) ($input["fontawesome_api_version"] ?? "7.x"));
        $input["fontawesome_api_version"] = preg_match('/^\d+(?:\.\d+\.\d+|\.x)$/', $version) ? $version : "7.x";
        $input["fontawesome_api_token"] = trim((string) ($input["fontawesome_api_token"] ?? ""));
        $input["fontawesome_metadata_cache_ttl"] = max( HOUR_IN_SECONDS, absint($input["fontawesome_metadata_cache_ttl"] ?? DAY_IN_SECONDS),);
        BaseSettings::set_group("fontawesome", $input);
        delete_transient("modpress_fontawesome_access_token");
        return $input;
    }
}
