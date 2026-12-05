<?php
/**
 * PostTypes class for registering plugin post types.
 *
 * @package ModPress
 * @subpackage Includes\Pages
 * @since 1.0.0
 */
namespace ModPress\Includes\Pages;

use ModPress\Includes\Core\PostType;

if (!defined("ABSPATH")) {
    exit();
}

final class PostTypes {
    /**
     * Register all page-layer post types.
     *
     * @return void
     * @since 1.0.0
     */
    public static function register(): void {
        self::mods_posttype();
        self::changelog_posttype();
        self::file_posttype();
        self::licence_posttype();
    }

    /**
     * Register the core ModPress mod post type.
     *
     * @return bool
     * @since 1.0.0
     */
    public static function mods_posttype(): bool {
        if (post_type_exists("modpress_mod")) {
            return false;
        }
        return PostType::create("modpress_mod", [
            "label" => __("Mods", "modpress"),
            "description" => __("Mod entries managed by ModPress.", "modpress"),
            "supports" => [
                "title",
                "editor",
                "thumbnail",
                "comments",
                "trackbacks",
                "revisions",
                "custom-fields",
                "page-attributes",
                "post-formats",
            ],
            "taxonomies" => ["modpress_mod_status", "modpress_mod_tag", "modpress_file_type", "modpress_licence_type"],
            "public" => true,
            "show_ui" => true,
            "show_in_menu" => false,
            "menu_position" => 20,
            "menu_icon" => "dashicons-archive",
            "has_archive" => true,
            "show_in_rest" => true,
            "show_in_nav_menus" => true,
            "rewrite" => ["slug" => "mods"],
            "capability_type" => "post",
            "map_meta_cap" => true,
            "meta" => [],
        ]);
    }
    /**
     * Register the core ModPress changelog post type.
     *
     * @return bool
     * @since 1.0.0
     */
    public static function changelog_posttype(): bool {
        if (post_type_exists("modpress_changelog")) {
            return false;
        }
        return PostType::create("modpress_changelog", [
            "label" => __("Changelogs", "modpress"),
            "description" => __("Changelog entries managed by ModPress.", "modpress"),
            "supports" => [
                "title",
                "editor",
                "thumbnail",
                "comments",
                "trackbacks",
                "revisions",
                "custom-fields",
                "page-attributes",
                "post-formats",
            ],
            "taxonomies" => ["modpress_changelog_category"],
            "public" => true,
            "show_ui" => true,
            "show_in_menu" => false,
            "menu_position" => 21,
            "menu_icon" => "dashicons-archive",
            "has_archive" => true,
            "show_in_rest" => true,
            "show_in_nav_menus" => true,
            "rewrite" => ["slug" => "changelogs"],
            "capability_type" => "post",
            "hierarchical" => true,
            "map_meta_cap" => true,
            "meta" => [],
        ]);
    }
    /**
     * Register the core ModPress file post type.
     *
     * @return bool
     * @since 1.0.0
     */
    public static function file_posttype(): bool {
        if (post_type_exists("modpress_file")) {
            return false;
        }
        return PostType::create("modpress_file", [
            "label" => __("Files", "modpress"),
            "description" => __("File entries managed by ModPress.", "modpress"),
            "supports" => [
                "title",
                "editor",
                "thumbnail",
                "comments",
                "trackbacks",
                "revisions",
                "custom-fields",
                "page-attributes",
                "post-formats",
            ],
            "taxonomies" => ["modpress_file_type", "modpress_file_hosts"],
            "public" => true,
            "show_ui" => true,
            "show_in_menu" => false,
            "menu_position" => 22,
            "menu_icon" => "dashicons-archive",
            "has_archive" => true,
            "show_in_rest" => true,
            "show_in_nav_menus" => true,
            "rewrite" => ["slug" => "files"],
            "capability_type" => "post",
            "hierarchical" => true,
            "map_meta_cap" => true,
            "meta" => [],
        ]);
    }

    public static function licence_posttype(): bool {
        if (post_type_exists("modpress_licence")) {
            return false;
        }
        return PostType::create("modpress_licence", [
            "label" => __("Licences", "modpress"),
            "description" => __("Digital licences managed by ModPress.", "modpress"),
            "supports" => [
                "title",
                "editor",
                "thumbnail",
                "comments",
                "trackbacks",
                "revisions",
                "custom-fields",
                "page-attributes",
                "post-formats",
            ],
            "taxonomies" => ["modpress_licence_type"],
            "public" => true,
            "show_ui" => true,
            "show_in_menu" => false,
            "menu_position" => 23,
            "menu_icon" => "dashicons-archive",
            "has_archive" => true,
            "show_in_rest" => true,
            "show_in_nav_menus" => true,
            "rewrite" => ["slug" => "licence"],
            "capability_type" => "post",
            "map_meta_cap" => true,
            "meta" => [],
        ]);
    }
}
