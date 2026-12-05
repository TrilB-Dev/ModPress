<?php
namespace ModPress\Public\Wiki;

if (!defined("ABSPATH")) {
    exit();
}

final class WikiArchive {
    public static function render($layout = "cards", $limit = 12): string {
        if (is_array($layout)) {
            $limit = isset($layout["limit"]) ? (int) $layout["limit"] : 12;
            $layout = isset($layout["layout"]) ? (string) $layout["layout"] : "cards";
        }

        $layout = "list" === strtolower((string) $layout) ? "list" : "cards";
        $limit = max(1, min(100, (int) $limit));

        $mods = get_posts([
            "post_type" => "modpress_mod",
            "post_status" => "publish",
            "posts_per_page" => $limit,
            "orderby" => "title",
            "order" => "ASC",
        ]);

        $output = '<div class="modpress-mod-archive modpress-mod-archive-' . esc_attr($layout) . '">';
        if (empty($mods)) {
            $output .= "<p>" . esc_html__("No mods found.", "modpress") . "</p>";
            return $output . "</div>";
        }

        foreach ($mods as $mod) {
            $output .= '<article class="modpress-mod-card">';
            $output .=
                '<h2><a href="' . esc_url(get_permalink($mod)) . '">' . esc_html(get_the_title($mod)) . "</a></h2>";
            $excerpt = get_the_excerpt($mod);
            if ("" !== $excerpt) {
                $output .= '<div class="modpress-mod-excerpt">' . wp_kses_post($excerpt) . "</div>";
            }
            $output .= "</article>";
        }

        return $output . "</div>";
    }
}
