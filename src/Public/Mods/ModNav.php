<?php
namespace ModPress\Public\Wiki;

if (!defined("ABSPATH")) {
    exit();
}

final class WikiNav {
    public static function render($mod_id = 0): string {
        $mod_id = absint(is_array($mod_id) && isset($mod_id["mod_id"]) ? $mod_id["mod_id"] : $mod_id);
        if ($mod_id <= 0) {
            $current = get_queried_object();
            if ($current) {
                if ("wp_mod" === $current->post_type) {
                    $mod_id = (int) $current->ID;
                } elseif ("wp_mod_page" === $current->post_type) {
                    $mod_id = absint(get_post_meta($current->ID, "_wp_mod_parent", true));
                    if ($mod_id <= 0) {
                        $mod_id = (int) $current->post_parent;
                    }
                }
            }
        }
        if ($mod_id <= 0) {
            return "";
        }

        $menu_id = absint(get_post_meta($mod_id, "_wp_nav_menu_id", true));
        if ($menu_id > 0) {
            $menu = wp_nav_menu([
                "menu" => $menu_id,
                "container" => "nav",
                "container_class" => "modpress-mod-nav",
                "menu_class" => "modpress-mod-menu",
                "echo" => false,
                "fallback_cb" => false,
            ]);
            if (is_string($menu) && "" !== trim(wp_strip_all_tags($menu))) {
                return $menu;
            }
        }

        $pages = get_posts([
            "post_type" => "wp_mod_page",
            "post_status" => "publish",
            "posts_per_page" => -1,
            "orderby" => ["menu_order" => "ASC", "title" => "ASC"],
            "meta_query" => [
                [
                    "key" => "_wp_mod_parent",
                    "value" => $mod_id,
                    "compare" => "=",
                ],
            ],
        ]);

        if (empty($pages)) {
            $pages = get_posts([
                "post_type" => "wp_mod_page",
                "post_status" => "publish",
                "post_parent" => $mod_id,
                "posts_per_page" => -1,
                "orderby" => ["menu_order" => "ASC", "title" => "ASC"],
            ]);
        }

        $output = '<nav class="modpress-mod-nav"><ul class="modpress-mod-menu">';
        foreach ($pages as $page) {
            $output .=
                '<li><a href="' . esc_url(get_permalink($page)) . '">' . esc_html(get_the_title($page)) . "</a></li>";
        }
        $output .= "</ul></nav>";
        return $output;
    }
}
