<?php
/**
 * FontAwesome Helper class.
 *
 * @package ModPress
 * @subpackage Includes\Plugins\FontAwesome\Includes\Functions\Helpers
 * @since 1.0.0
 */
namespace ModPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers;
use ModPress\Includes\Plugins\FontAwesome\Includes\IconPicker;

final class FAHelper {
    /**
     * Render the FontAwesome icon picker.
     *
     * @param string $name The name of the input field.
     * @param string $value The current value of the input field.
     * @param array $args Additional arguments for the picker.
     * @return string The rendered picker HTML.
     * @since 1.0.0
     */
    public static function picker(string $name, string $value = "", array $args = []): string {
        return IconPicker::get_instance()->render_picker($name, $value, $args);
    }
    /**
     * Render a FontAwesome icon.
     *
     * @param string $class The icon class.
     * @param array $attributes Additional HTML attributes for the icon.
     * @return string The rendered icon HTML.
     * @since 1.0.0
     */
    public static function icon(string $class, array $attributes = []): string {
        $attributes["class"] = trim(($attributes["class"] ?? "") . " " . $class);
        $html = "<i";
        foreach ($attributes as $key => $value) {
            $html .= " " . esc_attr($key) . '="' . esc_attr($value) . '"';
        }
        return $html . "></i>";
    }
}
