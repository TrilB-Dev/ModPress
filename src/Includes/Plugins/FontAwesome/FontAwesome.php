<?php
/**
 * Font Awesome integration for ModPress.
 *
 * @package ModPress
 * @subpackage Plugins\FontAwesome
 */
namespace ModPress\Includes\Plugins\FontAwesome;

use ModPress\Includes\Plugins\AssetsProviderInterface;
use ModPress\Includes\Plugins\I18nProviderInterface;
use ModPress\Includes\Plugins\PluginInterface;
use ModPress\Includes\Plugins\SettingsProviderInterface;
use ModPress\Includes\Plugins\SettingsPageProviderInterface;
use ModPress\Includes\Plugins\FontAwesome\Assets\Assets;
use ModPress\Includes\Plugins\FontAwesome\Includes\IconPicker;
use ModPress\Includes\Plugins\FontAwesome\Includes\Core\I18n;
use ModPress\Includes\Plugins\FontAwesome\Includes\Includes;

final class FontAwesome implements
    PluginInterface,
    SettingsProviderInterface,
    SettingsPageProviderInterface,
    AssetsProviderInterface,
    I18nProviderInterface {
    /**
     * Singleton instance of the FontAwesome class.
     *
     * @var self|null
     * @since 1.0.0
     */
    private static ?self $instance = null;
    /**
     * Icon picker instance.
     *
     * @var IconPicker|null
     * @since 1.0.0
     */
    private ?IconPicker $icon_picker = null;
    /**
     * Private constructor to prevent direct instantiation.
     *
     * @since 1.0.0
     */
    private function __construct() {}
    /**
     * Get the singleton instance of the FontAwesome class.
     *
     * @return self Singleton instance of the FontAwesome class.
     * @since 1.0.0
     */
    public static function get_instance(): self {
        return self::$instance ??= new self();
    }
    /**
     * Get the slug of the plugin.
     *
     * @return string Plugin slug.
     * @since 1.0.0
     */
    public function get_slug(): string {
        return "modpress-fontawesome";
    }
    /**
     * Get the name of the plugin.
     *
     * @return string Plugin name.
     * @since 1.0.0
     */
    public function get_name(): string {
        return "FontAwesome";
    }
    /**
     * Get the icon of the plugin.
     *
     * @return array Plugin icon and color.
     * @since 1.0.0
     */
    public function get_icon(): array {
        return ["fab fa-font-awesome", "#74c1fcff"];
    }
    /**
     * Get the version of the plugin.
     *
     * @return string Plugin version.
     * @since 1.0.0
     */
    public function get_version(): string {
        return "1.1.0";
    }
    /**
     * Get the author of the plugin.
     *
     * @return string Plugin author.
     * @since 1.0.0
     */
    public function get_author(): string {
        return "TrilB.Dev Team";
    }
    /**
     * Get the author URI of the plugin.
     *
     * @return string Plugin author URI.
     * @since 1.0.0
     */
    public function get_author_uri(): string {
        return "https://trilb.dev/";
    }
    /**
     * Get the description of the plugin.
     *
     * @return string Plugin description.
     * @since 1.0.0
     */
    public function get_description(): string {
        return __("Provides Font Awesome CDN and Kit loading with a Bootstrap 5.3 shared icon picker.", "modpress");
    }
    /**
     * Get the URI of the plugin.
     *
     * @return string Plugin URI.
     * @since 1.0.0
     */
    public function get_uri(): string {
        return "https://trilb.dev/collection/web-extension/wordpress/modpress";
    }
    /**
     * Get the license of the plugin.
     *
     * @return string Plugin license.
     * @since 1.0.0
     */
    public function get_license(): string {
        return "GPL-2.0-or-later";
    }
    /**
     * Check if the plugin is active.
     *
     * @return bool True if the plugin is active, false otherwise.
     * @since 1.0.0
     */
    public function is_active(): bool {
        return true;
    }
    /**
     * Initialize the plugin.
     *
     * @return void
     * @since 1.0.0
     */
    public function init(): void {
        $this->icon_picker = IconPicker::get_instance();
        Includes::get_instance()->init();
    }
    /**
     * Register the plugin settings.
     *
     * @return void
     * @since 1.0.0
     */
    public function register_settings(): void {
        Includes::get_instance()->settings()->register();
    }
    /**
     * Get the settings page of the plugin.
     *
     * @return array Settings page configuration.
     * @since 1.0.0
     */
    public function get_settings_page(): array {
        return Includes::get_instance()->settings()->get_settings_page();
    }
    /**
     * Sanitize the plugin settings.
     *
     * @param array $input Input settings.
     * @return array Sanitized settings.
     * @since 1.0.0
     */
    public function sanitize_settings($input): array {
        return Includes::get_instance()->settings()->sanitize($input);
    }
    /**
     * Register the plugin assets.
     *
     * @return void
     * @since 1.0.0
     */
    public function register_assets(): void {
        new Assets()->register();
    }
    /**
     * Load the plugin textdomain for translations.
     *
     * @return void
     * @since 1.0.0
     */
    public function load_textdomain(): void {
        I18n::load_textdomain();
    }
    /**
     * Get the icon picker instance.
     *
     * @return IconPicker|null Icon picker instance or null if not initialized.
     * @since 1.0.0
     */
    public function get_icon_picker(): ?IconPicker {
        return $this->icon_picker;
    }
}
