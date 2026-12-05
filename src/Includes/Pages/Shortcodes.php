<?php
/**
 * Shortcodes class for defining and registering built-in ModPress shortcodes.
 *
 * @package ModPress
 * @subpackage Includes\Pages
 * @since 1.0.0
 */
namespace ModPress\Includes\Pages;

use ModPress\Includes\Core\Shortcodes as ShortcodeCore;

if (!defined("ABSPATH")) {
    exit();
}

/**
 * Shortcodes class for defining and registering built-in ModPress shortcodes.
 *
 * @package ModPress
 * @subpackage Includes\Pages
 * @since 1.0.0
 */
final class Shortcodes {
    /**
     * Register all built-in ModPress shortcodes.
     *
     * @return void
     * @since 1.0.0
     */
    public static function register(): void {
        foreach (self::definitions() as $tag => $config) {
            ShortcodeCore::create((string) $tag, (array) $config);
        }
    }

    /**
     * Return the built-in ModPress shortcode definitions.
     *
     * @return array<string, array<string, mixed>>
     * @since 1.0.0
     */
    public static function definitions(): array {
        $definitions = [
            "modpress" => [
                "callback" => [self::class, "render_modpress"],
                "attributes" => [
                    "mod_id" => 0,
                    "sidebar" => "left",
                    "layout" => "cards",
                    "limit" => 25,
                ],
                "description" => __("Display ModPress content", "modpress"),
                "category" => "content",
                "enclosing" => false,
                "tinymce" => false,
            ],
        ];

        return apply_filters("modpress_shortcode_definitions", $definitions);
    }

    public static function render_modpress($atts, $content = null) {
        // Implement the rendering logic for the ModPress shortcode here.
        return "";
    }
}
