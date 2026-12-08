<?php
/**
 * FontAwesome I18n class.
 *
 * @package ModPress
 * @subpackage Includes\Plugins\FontAwesome\Includes\Core
 * @since 1.0.0
 */
namespace ModPress\Includes\Plugins\FontAwesome\Includes\Core;
final class I18n {
    /**
     * Load the plugin textdomain for translations.
     *
     * @since 1.0.0
     */
    public static function load_textdomain(): void {
        load_plugin_textdomain(
            "modpress",
            false,
            dirname(plugin_basename(MODPRESS_FILE)) . "/src/Includes/Plugins/FontAwesome/Language/",
        );
    }
}
