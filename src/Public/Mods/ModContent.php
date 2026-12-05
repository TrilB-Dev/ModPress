<?php
namespace ModPress\Public\Wiki;

if (!defined("ABSPATH")) {
    exit();
}

final class WikiContent {
    public static function render($mod_id = 0, $page_id = 0, $sidebar = "left"): string {
        if (is_array($mod_id)) {
            $page_id = isset($mod_id["page_id"]) ? (int) $mod_id["page_id"] : $page_id;
            $sidebar = isset($mod_id["sidebar"])
                ? (string) $mod_id["sidebar"]
                : (isset($mod_id["sidebar_position"])
                    ? (string) $mod_id["sidebar_position"]
                    : $sidebar);
            $mod_id = isset($mod_id["mod_id"]) ? (int) $mod_id["mod_id"] : 0;
        }

        $mod_id = absint($mod_id);
        $page_id = absint($page_id);
        $current = get_queried_object();
        if ($mod_id <= 0 && $current && "wp_mod_page" === $current->post_type) {
            $mod_id = absint(get_post_meta($current->ID, "_wp_mod_parent", true));
            if ($mod_id <= 0) {
                $mod_id = (int) $current->post_parent;
            }
        } elseif ($mod_id <= 0 && $current && "wp_mod" === $current->post_type) {
            $mod_id = (int) $current->ID;
        }
        if ($page_id <= 0 && $current && "wp_mod_page" === $current->post_type) {
            $page_id = (int) $current->ID;
        }

        $sidebar = "right" === strtolower((string) $sidebar) ? "right" : "left";
        $output = '<div class="modpress-mod modpress-mod-sidebar-' . esc_attr($sidebar) . '">';
        $output .= WikiHeader::render($mod_id);
        $output .= '<div class="modpress-mod-layout">';
        if ("left" === $sidebar) {
            $output .= WikiSidebar::render($mod_id, "left");
        }
        $output .= WikiPage::render($mod_id, $page_id);
        if ("right" === $sidebar) {
            $output .= WikiSidebar::render($mod_id, "right");
        }
        return $output . "</div></div>";
    }
}
