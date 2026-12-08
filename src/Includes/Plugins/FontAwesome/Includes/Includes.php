<?php
/**
 * Core includes for the FontAwesome plugin.
 *
 * @package ModPress
 * @subpackage Plugins\FontAwesome\Includes
 */
namespace ModPress\Includes\Plugins\FontAwesome\Includes;
use ModPress\Includes\Plugins\FontAwesome\Includes\Settings\Settings;

final class Includes {
    /**
     * Get the singleton instance of the Includes class.
     *
     * @return self Singleton instance of the Includes class
     * @since 1.0.0
     */
    private static ?self $instance = null;
    /**
     * Get the settings instance.
     *
     * @return Settings Settings instance.
     * @since 1.0.0
     */
    private Settings $settings;
    /**
     * Private constructor to prevent direct instantiation.
     *
     * @since 1.0.0
     */
    private function __construct() {
        $this->settings = new Settings();
    }
    /**
     * Get the singleton instance of the Includes class.
     *
     * @return self Singleton instance of the Includes class.
     * @since 1.0.0
     */
    public static function get_instance(): self {
        return self::$instance ??= new self();
    }
    /**
     * Initialize the includes.
     *
     * @return void
     * @since 1.0.0
     */
    public function init(): void {}
    /**
     * Get the settings instance.
     *
     * @return Settings Settings instance.
     * @since 1.0.0
     */
    public function settings(): Settings {
        return $this->settings;
    }
}
