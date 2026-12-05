<?php
namespace WikiPress\Public\Wiki;

if (!defined("ABSPATH")) {
    exit();
}

final class WikiSidebar {
    public static function render($mod_id = 0, $position = "left"): string {
        if (is_array($mod_id)) {
            $position = isset($mod_id["sidebar"])
                ? (string) $mod_id["sidebar"]
                : (isset($mod_id["sidebar_position"])
                    ? (string) $mod_id["sidebar_position"]
                    : $position);
            $mod_id = isset($mod_id["mod_id"]) ? (int) $mod_id["mod_id"] : 0;
        }
        $position = "right" === strtolower((string) $position) ? "right" : "left";
        return '<aside class="modpress-mod-sidebar modpress-mod-sidebar-' .
            esc_attr($position) .
            '">' .
            WikiNav::render($mod_id) .
            "</aside>";
    }
}
