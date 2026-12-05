<?php
/**
 * Frontend class for the ModPress plugin.
 *
 * @package ModPress\Public
 */
namespace ModPress\Public;

if (!defined("ABSPATH")) {
    exit();
}

final class Frontend {
    /**
     * Filter frontend post content.
     *
     * @param string $content Post content.
     * @return string
     */
    public function filter_content(string $content): string {
        return $content;
    }

    /**
     * Add ModPress body classes for mod post types.
     *
     * @param array<string> $classes Existing body classes.
     * @return array<string>
     */
    public function body_classes(array $classes): array {
        $post_type = get_post_type();
        if (in_array($post_type, ["modpress_mod", "wp_mod_page"], true)) {
            $classes[] = "modpress";
            $classes[] = "modpress-mod";
        }
        return array_values(array_unique($classes));
    }
}
