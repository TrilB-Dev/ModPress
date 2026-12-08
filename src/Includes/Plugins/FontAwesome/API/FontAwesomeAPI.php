<?php
/**
 * FontAwesome API class.
 * Provides an interface to the FontAwesome API for managing icon metadata and settings.
 *
 * @package ModPress
 * @subpackage Includes\Plugins\FontAwesome\API
 * @since 1.0.0
 */
//prettier-ignore
namespace ModPress\Includes\Plugins\FontAwesome\API;
use ModPress\Includes\Plugins\FontAwesome\Includes\Settings\Settings;

final class FontAwesomeAPI {
	/**
	 * Singleton instance of the IconMetadataService.
	 * 
	 * @var IconMetadataService|null
	 * @since 1.0.0
	 */
    private static ?IconMetadataService $instance = null;
	/**
	 * Configure the FontAwesome API.
	 *
	 * @since 1.0.0
	 */
    public static function configure(): void {}
	/**
	 * Register FontAwesome preferences.
	 *
	 * @since 1.0.0
	 */
    public static function register_preferences(): void {}
	/**
	 * Check if the FontAwesome API is available.
	 *
	 * @return bool True if available, false otherwise.
	 * @since 1.0.0
	 */
    public static function is_available(): bool {
        return Settings::enable_icon_picker();
    }
	/**
	 * Get the singleton instance of the IconMetadataService.
	 *
	 * @return IconMetadataService The instance of the service.
	 * @since 1.0.0
	 */
    public static function instance(): IconMetadataService {
        return self::$instance ??= new IconMetadataService();
    }
	/**
	 * Get the source type for FontAwesome icons.
	 *
	 * @return string The source type.
	 * @since 1.0.0
	 */
    public static function source(): string {
        return Settings::get_type();
    }
	/**
	 * Get the FontAwesome kit ID.
	 *
	 * @return string The kit ID.
	 * @since 1.0.0
	 */
    public static function kit_id(): string {
        return Settings::get_kit_id();
    }
}
