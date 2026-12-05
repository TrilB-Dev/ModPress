<?php
/**
 * Wiki class for handling mod functionality.
 *
 * @package ModPress
 * @subpackage Public\Wiki
 * @since 1.0.0
 */
namespace ModPress\Public\Wiki;

if (!defined("ABSPATH")) {
    exit();
}

final class Wiki {
    /**
     * Initialize the mod functionality.
     *
     * @return void
     * @since 1.0.0
     */
    public static function init(): void {
        // Initialization code for mods can go here.
    }
    public static function render($mod_id = 0, $page_id = 0, $sidebar = "left", $layout = "cards"): string {
        if (is_array($mod_id)) {
            $layout = isset($mod_id["layout"]) ? (string) $mod_id["layout"] : $layout;
            $sidebar = isset($mod_id["sidebar"]) ? (string) $mod_id["sidebar"] : $sidebar;
            $page_id = isset($mod_id["page_id"]) ? (int) $mod_id["page_id"] : $page_id;
            $mod_id = isset($mod_id["mod_id"]) ? (int) $mod_id["mod_id"] : 0;
        }

        $mod_id = absint($mod_id);
        $page_id = absint($page_id);
        $current = get_queried_object();
        if ($mod_id <= 0 && $current && "wp_mod" === $current->post_type) {
            $mod_id = (int) $current->ID;
        } elseif ($mod_id <= 0 && $current && "wp_mod_page" === $current->post_type) {
            $mod_id = absint(get_post_meta($current->ID, "_wp_mod_parent", true));
            if ($mod_id <= 0) {
                $mod_id = (int) $current->post_parent;
            }
            $page_id = $page_id > 0 ? $page_id : (int) $current->ID;
        }

        if ($mod_id <= 0 && $page_id <= 0) {
            return WikiArchive::render($layout);
        }

        return WikiContent::render($mod_id, $page_id, $sidebar);
    }
}
