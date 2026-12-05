<?php
/**
 * Taxonomies class for registering plugin taxonomies.
 *
 * @package ModPress
 * @subpackage Includes\Pages
 * @since 1.0.0
 */
namespace ModPress\Includes\Pages;

use ModPress\Includes\Core\Taxonomy;
use ModPress\Includes\ModManagement\GroupsManager;

if (!defined("ABSPATH")) {
    exit();
}

final class Taxonomies {
    /**
     * Register the page-layer taxonomies.
     *
     * @return void
     * @since 1.0.0
     */
    public static function register(): void {
        self::tag_taxonomy();
        self::changelog_category_taxonomy();
        self::file_type_taxonomy();
        self::file_hosts_taxonomy();
        self::mod_status_taxonomy();
    }

    /**
     * Register the mod tag taxonomy.
     *
     * @return bool
     * @since 1.0.0
     */
    public static function tag_taxonomy(): bool {
        if (taxonomy_exists("modpress_tag")) {
            return false;
        }

        return Taxonomy::create("modpress_tag", [
            "label" => __("Mod Tags", "modpress"),
            "description" => __("Tags used to describe mods.", "modpress"),
            "post_type" => ["modpress_mod"],
            "hierarchical" => false,
            "public" => true,
            "show_ui" => true,
            "show_in_menu" => false,
            "show_admin_column" => true,
            "show_in_rest" => true,
            "show_in_nav_menus" => true,
            "rewrite" => ["slug" => "tags"],
        ]);
    }
    /**
     * Register the changelog category taxonomy.
     *
     * @return bool
     * @since 1.0.0
     */
    public static function changelog_category_taxonomy(): bool {
        if (taxonomy_exists("modpress_changelog_category")) {
            return false;
        }

        return Taxonomy::create("modpress_changelog_category", [
            "label" => __("Changelog Categories", "modpress"),
            "description" => __("Categories used to categorise changelogs.", "modpress"),
            "post_type" => ["modpress_changelog"],
            "hierarchical" => true,
            "public" => true,
            "show_ui" => true,
            "show_in_menu" => false,
            "show_admin_column" => true,
            "show_in_rest" => true,
            "rewrite" => ["slug" => "changelog-categories"],
            "map_meta_cap" => true,
            "meta" => [],
        ]);
    }
    /**
     * Register the file type taxonomy.
     *
     * @return bool
     * @since 1.0.0
     */
    public static function file_type_taxonomy(): bool {
        if (taxonomy_exists("modpress_file_type")) {
            return false;
        }

        return Taxonomy::create("modpress_file_type", [
            "label" => __("File Types", "modpress"),
            "description" => __("Types used to categorise files.", "modpress"),
            "post_type" => ["modpress_file", "modpress_mod"],
            "hierarchical" => true,
            "public" => true,
            "show_ui" => true,
            "show_in_menu" => false,
            "show_admin_column" => true,
            "show_in_rest" => true,
            "rewrite" => ["slug" => "file-types"],
            "map_meta_cap" => true,
            "meta" => [],
        ]);
    }
    /**
     * Register the file hosts taxonomy.
     *
     * @return bool
     * @since 1.0.0
     */
    public static function file_hosts_taxonomy(): bool {
        if (taxonomy_exists("modpress_file_hosts")) {
            return false;
        }

        return Taxonomy::create("modpress_file_hosts", [
            "label" => __("File Hosts", "modpress"),
            "description" => __("Hosts where files may be found.", "modpress"),
            "post_type" => ["modpress_file"],
            "hierarchical" => false,
            "public" => true,
            "show_ui" => true,
            "show_in_menu" => false,
            "show_admin_column" => true,
            "show_in_rest" => true,
            "rewrite" => ["slug" => "file-hosts"],
            "map_meta_cap" => true,
            "meta" => [],
        ]);
    }

    /**
     * Register the mod status taxonomy.
     *
     * @return bool
     * @since 1.0.0
     */
    public static function mod_status_taxonomy(): bool {
        if (taxonomy_exists("modpress_mod_status")) {
            return false;
        }

        return Taxonomy::create("modpress_mod_status", [
            "label" => __("Mod Statuses", "modpress"),
            "description" => __("Statuses used to describe mods.", "modpress"),
            "post_type" => ["modpress_mod"],
            "hierarchical" => true,
            "public" => true,
            "show_ui" => true,
            "show_in_menu" => false,
            "show_admin_column" => true,
            "show_in_rest" => true,
            "rewrite" => ["slug" => "mod-statuses"],
            "map_meta_cap" => true,
            "meta" => [],
        ]);
    }

    /**
     * Register the licence taxonomy.
     *
     * @return bool
     * @since 1.0.0
     */
    public static function licence_taxonomy(): bool {
        if (taxonomy_exists("modpress_licence_type")) {
            return false;
        }

        return Taxonomy::create("modpress_licence_type", [
            "label" => __("Licence Type", "modpress"),
            "description" => __("Licence types are groups of digital licence policies.", "modpress"),
            "post_type" => ["modpress_mod", "modpress_licence"],
            "hierarchical" => true,
            "public" => true,
            "show_ui" => true,
            "show_in_menu" => false,
            "show_admin_column" => true,
            "show_in_rest" => true,
            "rewrite" => ["slug" => "mod-licence-type"],
            "map_meta_cap" => true,
            "meta" => [],
        ]);
    }
}
