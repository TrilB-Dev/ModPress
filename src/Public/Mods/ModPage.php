<?php
/**
 * WikiPage class for handling mod page functionality.
 *
 * @package ModPress
 * @subpackage Public\Wiki
 * @since 1.0.0
 */
namespace ModPress\Public\Wiki;

if (!defined("ABSPATH")) {
    exit();
}
final class WikiPage {
    /**
     * Initialize the mod page functionality.
     *
     * @return void
     * @since 1.0.0
     */
    public static function init(): void {
        // Initialization code for mod pages can go here.
    }
    public static function render($mod_id = 0, $page_id = 0): string {
        if (is_array($mod_id)) {
            $page_id = isset($mod_id["page_id"]) ? (int) $mod_id["page_id"] : $page_id;
            $mod_id = isset($mod_id["mod_id"]) ? (int) $mod_id["mod_id"] : 0;
        }

        $mod_id = absint($mod_id);
        $page_id = absint($page_id);
        if ($page_id <= 0) {
            $current = get_queried_object();
            if ($current && "wp_mod_page" === $current->post_type) {
                $page_id = (int) $current->ID;
            }
        }

        if ($page_id <= 0 && $mod_id > 0) {
            $page = get_posts([
                "post_type" => "wp_mod_page",
                "post_status" => "publish",
                "posts_per_page" => 1,
                "meta_key" => "_wp_mod_parent",
                "meta_value" => $mod_id,
                "orderby" => ["menu_order" => "ASC", "title" => "ASC"],
            ]);
            if (empty($page)) {
                $page = get_posts([
                    "post_type" => "wp_mod_page",
                    "post_status" => "publish",
                    "post_parent" => $mod_id,
                    "posts_per_page" => 1,
                    "orderby" => ["menu_order" => "ASC", "title" => "ASC"],
                ]);
            }
            $page_id = !empty($page) ? (int) $page[0]->ID : 0;
        }

        if ($page_id <= 0) {
            return "";
        }
        $page = get_post($page_id);
        if (!$page || "wp_mod_page" !== $page->post_type || "publish" !== $page->post_status) {
            return "";
        }

        $output = '<main class="modpress-mod-page">';
        $output .= "<h1>" . esc_html(get_the_title($page)) . "</h1>";
        $output .=
            '<div class="modpress-mod-page-content">' . apply_filters("the_content", $page->post_content) . "</div>";
        return $output . "</main>";
    }
}
