<?php
/**
 * Define the activation functionality for the plugin.
 *
 * Handles the registration and execution of activation callbacks.
 *
 * @since 1.0.0
 *
 * @package    ModPress
 * @subpackage ModPress/Includes/Core/WP
 */
namespace ModPress\Includes\Core\WP;

use ModPress\Includes\Core\Capabilities;
use ModPress\Includes\Core\Defaults;
use ModPress\Includes\Core\Roles;
use ModPress\Includes\ModManagement\GroupsManager;
use ModPress\Includes\Plugins\Plugins;
use ModPress\Includes\Settings\SettingsManager;
use ModPress\Includes\Settings\Settings;

if (!defined("ABSPATH")) {
    exit();
}

final class Activator {
    /**
     * Registered activation callbacks.
     *
     * @var array<int, callable>
     */
    private static array $callbacks = [];

    /**
     * Register extension activation callbacks.
     *
     * @param callable $callback Callback invoked during activation.
     * @return void
     */
    public static function register(callable $callback): void {
        self::$callbacks[] = $callback;
    }

    /**
     * Run ModPress and extension activation tasks.
     *
     * @param array<int, callable>|null $callbacks Optional callbacks for this run.
     * @return void
     */
    public static function activate(?array $callbacks = null): void {
        Settings::register_group("setup", [
            "first_install_complete" => false,
            "onboarding_steps_complete" => 0,
        ]);

        Plugins::get_instance()->init();
        Database::install();
        SettingsManager::install();
        Database::update();
        GroupsManager::create_default_group();
        Roles::install();
        Capabilities::install();
        Defaults::install_defaults();

        foreach ($callbacks ?? self::$callbacks as $callback) {
            call_user_func($callback);
        }

        flush_rewrite_rules();
    }
}
