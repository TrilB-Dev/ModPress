<?php
namespace ModPress\Public\Wiki;

if (!defined("ABSPATH")) {
    exit();
}

final class WikiHeader {
    public static function render($mod_id = 0): string {
        $mod_id = absint(is_array($mod_id) && isset($mod_id["mod_id"]) ? $mod_id["mod_id"] : $mod_id);
        if ($mod_id <= 0) {
            $current = get_queried_object();
            if ($current && "modpress_mod" === $current->post_type) {
                $mod_id = (int) $current->ID;
            } elseif ($current && "modpress_mod_group" === $current->post_type) {
                $mod_id = absint(get_post_meta($current->ID, "_wp_mod_parent", true));
                if ($mod_id <= 0) {
                    $mod_id = (int) $current->post_parent;
                }
            }
        }

        if ($mod_id <= 0) {
            return "";
        }

        $mod = get_post($mod_id);
        if (!$mod || "modpress_mod" !== $mod->post_type) {
            return "";
        }

        $output = '<header class="modpress-mod-header">';
        $output .= "<h1>" . esc_html(get_the_title($mod)) . "</h1>";
        $excerpt = get_the_excerpt($mod);
        if ("" !== $excerpt) {
            $output .= '<div class="modpress-mod-excerpt">' . wp_kses_post($excerpt) . "</div>";
        }
        return $output . "</header>";
    }
}
