<?php
/**
 * Stable relationship management for Mod, Logical File, Version and Location records.
 *
 * @package ModPress
 * @subpackage Includes\ModManagement
 * @since 1.0.0
 */
namespace ModPress\Includes\ModManagement;

if (!defined("ABSPATH")) {
    exit();
}

final class FileRelationshipManager {
    /**
     * Entity Root
     *
     * @var string Entity type for the root modpress_file post.
     * @since 1.0.0
     */
    public const ENTITY_ROOT = "root";
    /**
     * Entity Logical File
     *
     * @var string Entity type for the logical file modpress_file post.
     * @since 1.0.0
     */
    public const ENTITY_LOGICAL_FILE = "logical_file";
    /**
     * Entity Version
     *
     * @var string Entity type for the version modpress_file post.
     * @since 1.0.0
     */
    public const ENTITY_VERSION = "version";
    /**
     * Entity Location
     *
     * @var string Entity type for the location modpress_file post.
     * @since 1.0.0
     */
    public const ENTITY_LOCATION = "location";
    /**
     * Entity types for modpress_file posts.
     *
     * @var string[] List of entity types for modpress_file posts.
     * @since 1.0.0
     */
    private function get_posts(array $args): array {
        if (!function_exists("get_posts")) {
            return [];
        }
        $posts = get_posts($args);
        return is_array($posts) ? $posts : [];
    }
    /**
     * Get post ID from a WP_Post object or other result.
     *
     * @param mixed $result WP_Post object, object with ID property, or post ID.
     * @return int Post ID or 0 if not found.
     * @since 1.0.0
     */
    private function post_id_from_result($result): int {
        if ($result instanceof \WP_Post) {
            return absint($result->ID);
        }
        if (is_object($result)) {
            return absint($result->ID ?? 0);
        }
        return absint($result);
    }
    /**
     * Get Entity Root for a given mod ID.
     *
     * @param int $mod_id Mod ID.
     * @return int Root post ID or 0 if not found.
     */
    public function get_mod_root(int $mod_id): int {
        $roots = $this->get_posts([
            "post_type" => "modpress_file",
            "post_status" => "any",
            "post_parent" => 0,
            "posts_per_page" => 1,
            "fields" => "ids",
            "meta_key" => "_mp_mod_id",
            "meta_value" => $mod_id,
        ]);
        foreach ($roots as $root) {
            $root_id = is_object($root) ? absint($root->ID ?? 0) : absint($root);
            if ($root_id > 0) {
                update_post_meta($root_id, "_mp_entity_type", self::ENTITY_ROOT);
                return $root_id;
            }
        }
        return 0;
    }
    /**
     * Ensure the mod root exists for a given mod ID, creating it if necessary.
     *
     * @param int $mod_id Mod ID.
     * @param string $title Post title for the root.
     * @param string $slug Post slug for the root.
     * @return int Root post ID.
     * @since 1.0.0
     */
    public function ensure_mod_root(int $mod_id, string $title, string $slug): int {
        $root_id = $this->get_mod_root($mod_id);
        $post_args = [
            "post_title" => $title,
            "post_name" => sanitize_title($slug),
            "post_status" => "publish",
            "post_type" => "modpress_file",
            "post_parent" => 0,
        ];
        if ($root_id > 0) {
            $post_args["ID"] = $root_id;
            $root_id = wp_insert_post($post_args, true);
        } else {
            $root_id = wp_insert_post($post_args, true);
        }
        if (is_wp_error($root_id) || absint($root_id) <= 0) {
            return 0;
        }
        $root_id = absint($root_id);
        update_post_meta($root_id, "_mp_mod_id", $mod_id);
        update_post_meta($root_id, "_mp_entity_type", self::ENTITY_ROOT);
        return $root_id;
    }
    /**
     * Ensure the default logical file exists for a given root ID, creating it if necessary.
     *
     * @param int $root_id Root post ID.
     * @param string $title Post title for the logical file.
     * @return int Logical file post ID.
     * @since 1.0.0
     */
    public function ensure_default_logical_file(int $root_id, string $title): int {
        if ($root_id <= 0) {
            return 0;
        }
        $logical_files = $this->get_posts([
            "post_type" => "modpress_file",
            "post_status" => "any",
            "post_parent" => $root_id,
            "posts_per_page" => 1,
            "fields" => "ids",
            "meta_key" => "_mp_entity_type",
            "meta_value" => self::ENTITY_LOGICAL_FILE,
        ]);
        foreach ($logical_files as $logical_file) {
            $logical_id = $this->post_id_from_result($logical_file);
            if ($logical_id > 0) {
                update_post_meta($logical_id, "_mp_entity_type", self::ENTITY_LOGICAL_FILE);
                return $logical_id;
            }
        }

        $logical_id = wp_insert_post(
            [
                "post_title" => $title,
                "post_name" => sanitize_title($title),
                "post_status" => "publish",
                "post_type" => "modpress_file",
                "post_parent" => $root_id,
            ],
            true,
        );
        if (is_wp_error($logical_id) || absint($logical_id) <= 0) {
            return 0;
        }
        $logical_id = absint($logical_id);
        $mod_id = absint(get_post_meta($root_id, "_mp_mod_id", true));
        update_post_meta($logical_id, "_mp_mod_id", $mod_id);
        update_post_meta($logical_id, "_mp_root_file_id", $root_id);
        update_post_meta($logical_id, "_mp_entity_type", self::ENTITY_LOGICAL_FILE);
        return $logical_id;
    }
    /**
     * Validate the chain of a mod entity.
     *
     * @param int $mod_id Mod ID.
     * @param int $post_id Post ID to validate.
     * @param string $entity_type Expected entity type.
     * @return bool True if valid, false otherwise.
     * @since 1.0.0
     */
    public function validate_chain(int $mod_id, int $post_id, string $entity_type): bool {
        if ($mod_id <= 0 || $post_id <= 0) {
            return false;
        }
        $post = get_post($post_id);
        if (!($post instanceof \WP_Post) || "modpress_file" !== $post->post_type) {
            return false;
        }
        if (absint(get_post_meta($post_id, "_mp_mod_id", true)) !== $mod_id) {
            return false;
        }
        return (string) get_post_meta($post_id, "_mp_entity_type", true) === $entity_type;
    }

    /**
     * Get the relationships of a mod, including its root and logical files.
     *
     * @param int $mod_id Mod ID.
     * @return array Array containing mod relationships.
     * @since 1.0.0
     */
    public function get_mod_relationships(int $mod_id): array {
        $root_id = $this->get_mod_root($mod_id);
        if ($root_id <= 0) {
            return [
                "mod_id" => $mod_id,
                "root" => null,
                "logical_files" => [],
            ];
        }

        $logical_files = $this->get_posts([
            "post_type" => "modpress_file",
            "post_status" => "any",
            "post_parent" => $root_id,
            "posts_per_page" => -1,
            "fields" => "ids",
            "meta_key" => "_mp_entity_type",
            "meta_value" => self::ENTITY_LOGICAL_FILE,
        ]);
        $logical_output = [];
        foreach ($logical_files as $logical_file) {
            $logical_id = $this->post_id_from_result($logical_file);
            $logical_post = get_post($logical_id);
            if (!($logical_post instanceof \WP_Post)) {
                continue;
            }
            $versions_output = [];
            $versions = $this->get_posts([
                "post_type" => "modpress_file",
                "post_status" => "any",
                "post_parent" => $logical_id,
                "posts_per_page" => -1,
                "fields" => "ids",
                "meta_key" => "_mp_entity_type",
                "meta_value" => self::ENTITY_VERSION,
                "orderby" => "ID",
                "order" => "ASC",
            ]);
            foreach ($versions as $version) {
                $version_id = $this->post_id_from_result($version);
                $version_post = get_post($version_id);
                if (!($version_post instanceof \WP_Post)) {
                    continue;
                }
                $locations_output = [];
                $locations = $this->get_posts([
                    "post_type" => "modpress_file",
                    "post_status" => "any",
                    "post_parent" => $version_id,
                    "posts_per_page" => -1,
                    "fields" => "ids",
                    "meta_key" => "_mp_entity_type",
                    "meta_value" => self::ENTITY_LOCATION,
                ]);
                foreach ($locations as $location) {
                    $location_id = $this->post_id_from_result($location);
                    $location_type = sanitize_key((string) get_post_meta($location_id, "_mp_location_type", true));
                    $host_term_id =
                        "external" === $location_type
                            ? absint(get_post_meta($location_id, "_mp_host_term_id", true))
                            : 0;
                    $location_url =
                        "external" === $location_type
                            ? (string) get_post_meta($location_id, "_mp_location_url", true)
                            : "";
                    $provider = "";
                    if ("internal" === $location_type) {
                        $provider = sanitize_key((string) get_post_meta($location_id, "_mp_location_provider", true));
                        if ("" === $provider || "attachment" === $provider) {
                            $provider = "wp-attachment";
                        }
                    }
                    $locations_output[] = [
                        "id" => $location_id,
                        "post_id" => $location_id,
                        "title" => get_the_title($location_id),
                        "name" => get_the_title($location_id),
                        "type" => "external" === $location_type ? "external" : "internal",
                        "location_type" => "external" === $location_type ? "external" : "internal",
                        "enabled" => (bool) get_post_meta($location_id, "_mp_location_enabled", true),
                        "primary" => (bool) get_post_meta($location_id, "_mp_location_primary", true),
                        "host_term_id" => $host_term_id,
                        "host_id" => $host_term_id,
                        "url" => $location_url,
                        "url_suffix" => $location_url,
                        "provider" => $provider,
                        "attachment_id" =>
                            "internal" === $location_type
                                ? absint(get_post_meta($location_id, "_mp_location_attachment_id", true))
                                : 0,
                    ];
                }
                $versions_output[] = [
                    "id" => $version_id,
                    "post_id" => $version_id,
                    "title" => $version_post->post_title,
                    "version" => (string) get_post_meta($version_id, "_mp_file_version", true),
                    "name" => (string) get_post_meta($version_id, "_mp_file_name", true),
                    "description" => (string) get_post_meta($version_id, "_mp_file_description", true),
                    "current" => (bool) get_post_meta($version_id, "_mp_is_current_version", true),
                    "is_current" => (bool) get_post_meta($version_id, "_mp_is_current_version", true),
                    "locations" => $locations_output,
                ];
            }
            $logical_output[] = [
                "id" => $logical_id,
                "title" => $logical_post->post_title,
                "versions" => $versions_output,
            ];
        }
        $root_post = get_post($root_id);
        return [
            "mod_id" => $mod_id,
            "root" =>
                $root_post instanceof \WP_Post
                    ? [
                        "id" => $root_id,
                        "title" => $root_post->post_title,
                    ]
                    : null,
            "logical_files" => $logical_output,
        ];
    }
    /**
     * Check if a term has associated locations.
     *
     * @param int $host_term_id Host term ID.
     * @return bool True if the term has locations, false otherwise.
     * @since 1.0.0
     */
    public function term_has_locations(int $host_term_id): bool {
        if ($host_term_id <= 0) {
            return false;
        }
        $locations = $this->get_posts([
            "post_type" => "modpress_file",
            "post_status" => "any",
            "posts_per_page" => 1,
            "fields" => "ids",
            "meta_key" => "_mp_host_term_id",
            "meta_value" => $host_term_id,
        ]);
        return !empty($locations);
    }
    /**
     * Set the current version for a logical file.
     *
     * @param int $logical_file_id Logical file post ID.
     * @param int $version_id Version post ID to set as current.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public function set_current_version(int $logical_file_id, int $version_id): bool {
        if (!$this->validate_chain_for_logical($logical_file_id, $version_id)) {
            return false;
        }
        $versions = $this->get_posts([
            "post_type" => "modpress_file",
            "post_status" => "any",
            "post_parent" => $logical_file_id,
            "posts_per_page" => -1,
            "fields" => "ids",
            "meta_key" => "_mp_entity_type",
            "meta_value" => self::ENTITY_VERSION,
        ]);
        foreach ($versions as $version) {
            $version_id_value = is_object($version) ? absint($version->ID ?? 0) : absint($version);
            update_post_meta($version_id_value, "_mp_is_current_version", $version_id_value === $version_id);
        }
        update_post_meta($version_id, "_mp_is_current_version", true);
        return true;
    }
    /**
     * Validate the chain of a logical file and its version.
     *
     * @param int $logical_file_id Logical file post ID.
     * @param int $version_id Version post ID.
     * @return bool True if the chain is valid, false otherwise.
     * @since 1.0.0
     */
    private function validate_chain_for_logical(int $logical_file_id, int $version_id): bool {
        $logical = get_post($logical_file_id);
        $version = get_post($version_id);
        if (!($logical instanceof \WP_Post) || !($version instanceof \WP_Post)) {
            return false;
        }
        if (absint($version->post_parent) !== $logical_file_id) {
            return false;
        }
        if (self::ENTITY_LOGICAL_FILE !== (string) get_post_meta($logical_file_id, "_mp_entity_type", true)) {
            return false;
        }
        if (self::ENTITY_VERSION !== (string) get_post_meta($version_id, "_mp_entity_type", true)) {
            return false;
        }
        return absint(get_post_meta($logical_file_id, "_mp_mod_id", true)) ===
            absint(get_post_meta($version_id, "_mp_mod_id", true));
    }
    public function sync_logical_files(int $mod_id, int $root_id, array $raw_files): bool {
        if ($mod_id <= 0 || $root_id <= 0) {
            return false;
        }

        $existing_files = $this->get_posts([
            "post_type" => "modpress_file",
            "post_status" => "any",
            "post_parent" => $root_id,
            "posts_per_page" => -1,
            "fields" => "ids",
            "meta_key" => "_mp_entity_type",
            "meta_value" => self::ENTITY_LOGICAL_FILE,
        ]);
        $submitted_ids = [];

        foreach (array_values($raw_files) as $index => $raw_file) {
            if (!is_array($raw_file)) {
                continue;
            }

            $name = sanitize_text_field(wp_unslash((string) ($raw_file["name"] ?? "")));
            $category = sanitize_key((string) ($raw_file["category"] ?? ""));
            $status = sanitize_key((string) ($raw_file["status"] ?? ""));
            $description = sanitize_textarea_field(wp_unslash((string) ($raw_file["description"] ?? "")));
            if ("" === $name) {
                $name = __("Logical File", "modpress");
            }
            if (!in_array($category, ["main", "optional", "miscellaneous"], true)) {
                $category = "main";
            }
            if (!in_array($status, ["active", "deprecated", "archived"], true)) {
                $status = "active";
            }

            $logical_id = absint($raw_file["post_id"] ?? 0);
            if ($logical_id > 0) {
                $existing = get_post($logical_id);
                if (!($existing instanceof \WP_Post)
                    || absint($existing->post_parent) !== $root_id
                    || self::ENTITY_LOGICAL_FILE !== (string) get_post_meta($logical_id, "_mp_entity_type", true)) {
                    $logical_id = 0;
                }
            }

            if ($logical_id <= 0) {
                $logical_id = wp_insert_post([
                    "post_title" => $name,
                    "post_name" => sanitize_title($name),
                    "post_content" => $description,
                    "post_status" => "publish",
                    "post_type" => "modpress_file",
                    "post_parent" => $root_id,
                ], true);
            } else {
                $logical_id = wp_insert_post([
                    "ID" => $logical_id,
                    "post_title" => $name,
                    "post_name" => sanitize_title($name),
                    "post_content" => $description,
                    "post_status" => "publish",
                    "post_type" => "modpress_file",
                    "post_parent" => $root_id,
                ], true);
            }

            if (is_wp_error($logical_id) || absint($logical_id) <= 0) {
                continue;
            }

            $logical_id = absint($logical_id);
            $submitted_ids[] = $logical_id;
            update_post_meta($logical_id, "_mp_mod_id", $mod_id);
            update_post_meta($logical_id, "_mp_root_file_id", $root_id);
            update_post_meta($logical_id, "_mp_entity_type", self::ENTITY_LOGICAL_FILE);
            update_post_meta($logical_id, "_mp_file_category", $category);
            update_post_meta($logical_id, "_mp_file_status", $status);
            update_post_meta($logical_id, "_mp_file_description", $description);

            $raw_versions = $raw_file["versions"] ?? [];
            if (!is_array($raw_versions)) {
                $raw_versions = [];
            }
            $this->sync_versions($mod_id, $root_id, $logical_id, array_values($raw_versions));
        }

        foreach ($existing_files as $existing_file) {
            $existing_id = $this->post_id_from_result($existing_file);
            if ($existing_id > 0 && !in_array($existing_id, $submitted_ids, true)) {
                $this->delete_logical_tree($existing_id);
            }
        }
        return true;
    }

    public function delete_logical_tree(int $logical_id): bool {
        $logical = get_post($logical_id);
        if (!($logical instanceof \WP_Post)
            || "modpress_file" !== $logical->post_type
            || self::ENTITY_LOGICAL_FILE !== (string) get_post_meta($logical_id, "_mp_entity_type", true)) {
            return false;
        }

        $versions = $this->get_posts([
            "post_type" => "modpress_file",
            "post_status" => "any",
            "post_parent" => $logical_id,
            "posts_per_page" => -1,
            "fields" => "ids",
        ]);
        foreach ($versions as $version) {
            $version_id = $this->post_id_from_result($version);
            $locations = $this->get_posts([
                "post_type" => "modpress_file",
                "post_status" => "any",
                "post_parent" => $version_id,
                "posts_per_page" => -1,
                "fields" => "ids",
            ]);
            foreach ($locations as $location) {
                wp_delete_post($this->post_id_from_result($location), true);
            }
            wp_delete_post($version_id, true);
        }
        $deleted = wp_delete_post($logical_id, true);
        return false !== $deleted && null !== $deleted;
    }

    /**
     * Synchronize the versions of a logical file with the submitted raw versions.
     *
     * @param int $mod_id Mod ID.
     * @param int $root_id Root file post ID.
     * @param int $logical_file_id Logical file post ID.
     * @param array $raw_versions Array of raw version data.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public function sync_versions(int $mod_id, int $root_id, int $logical_file_id, array $raw_versions): bool {
        if ($mod_id <= 0 || $root_id <= 0 || $logical_file_id <= 0) {
            return false;
        }
        $logical_mod_id = absint(get_post_meta($logical_file_id, "_mp_mod_id", true));
        $root_mod_id = absint(get_post_meta($root_id, "_mp_mod_id", true));
        if ($logical_mod_id !== $mod_id || $root_mod_id !== $mod_id) {
            return false;
        }

        $existing_versions = $this->get_posts([
            "post_type" => "modpress_file",
            "post_status" => "any",
            "post_parent" => $logical_file_id,
            "posts_per_page" => -1,
            "fields" => "ids",
            "meta_key" => "_mp_entity_type",
            "meta_value" => self::ENTITY_VERSION,
        ]);
        $submitted_ids = [];
        $current_version_id = 0;

        foreach (array_values($raw_versions) as $index => $raw_version) {
            if (!is_array($raw_version)) {
                continue;
            }
            $name = sanitize_text_field(wp_unslash((string) ($raw_version["name"] ?? "")));
            $version = sanitize_text_field(wp_unslash((string) ($raw_version["version"] ?? "")));
            $description = sanitize_textarea_field(wp_unslash((string) ($raw_version["description"] ?? "")));
            $is_current = filter_var($raw_version["is_current"] ?? 0 === $index, FILTER_VALIDATE_BOOLEAN);
            $title = "" !== $name ? $name : ("" !== $version ? $version : __("File Version", "modpress"));

            $version_id = absint($raw_version["post_id"] ?? 0);
            if ($version_id > 0) {
                $existing = get_post($version_id);
                if (!($existing instanceof \WP_Post) || absint($existing->post_parent) !== $logical_file_id) {
                    $version_id = 0;
                }
            }
            if ($version_id <= 0) {
                $version_id = wp_insert_post(
                    [
                        "post_title" => $title,
                        "post_name" => sanitize_title("" !== $version ? $name . "-" . $version : $title),
                        "post_content" => $description,
                        "post_status" => "publish",
                        "post_type" => "modpress_file",
                        "post_parent" => $logical_file_id,
                    ],
                    true,
                );
            } else {
                $version_id = wp_insert_post(
                    [
                        "ID" => $version_id,
                        "post_title" => $title,
                        "post_name" => sanitize_title("" !== $version ? $name . "-" . $version : $title),
                        "post_content" => $description,
                        "post_status" => "publish",
                        "post_type" => "modpress_file",
                        "post_parent" => $logical_file_id,
                    ],
                    true,
                );
            }
            if (is_wp_error($version_id) || absint($version_id) <= 0) {
                continue;
            }
            $version_id = absint($version_id);
            $submitted_ids[] = $version_id;
            update_post_meta($version_id, "_mp_entity_type", self::ENTITY_VERSION);
            update_post_meta($version_id, "_mp_mod_id", $mod_id);
            update_post_meta($version_id, "_mp_root_file_id", $root_id);
            update_post_meta($version_id, "_mp_logical_file_id", $logical_file_id);
            update_post_meta($version_id, "_mp_file_version", $version);
            update_post_meta($version_id, "_mp_file_name", $name);
            update_post_meta($version_id, "_mp_file_description", $description);
            update_post_meta($version_id, "_mp_is_current_version", $is_current ? true : false);
            if ($is_current || 0 === $current_version_id) {
                $current_version_id = $version_id;
            }

            $this->sync_locations(
                $mod_id,
                $root_id,
                $logical_file_id,
                $version_id,
                $raw_version["locations"] ?? [],
            );
        }

        foreach ($existing_versions as $existing_version) {
            $existing_id = $this->post_id_from_result($existing_version);
            if ($existing_id > 0 && !in_array($existing_id, $submitted_ids, true)) {
                $locations = $this->get_posts([
                    "post_type" => "modpress_file",
                    "post_status" => "any",
                    "post_parent" => $existing_id,
                    "posts_per_page" => -1,
                    "fields" => "ids",
                ]);
                foreach ($locations as $location) {
                    $location_id = $this->post_id_from_result($location);
                    if ($location_id > 0) {
                        wp_delete_post($location_id, true);
                    }
                }
                wp_delete_post($existing_id, true);
            }
        }

        if ($current_version_id > 0) {
            $this->set_current_version($logical_file_id, $current_version_id);
        }
        return true;
    }
    /**
     * Synchronize the locations of a version with the submitted raw locations.
     *
     * @param int $mod_id Mod ID.
     * @param int $root_id Root file post ID.
     * @param int $logical_file_id Logical file post ID.
     * @param int $version_id Version post ID.
     * @param array $raw_locations Array of raw location data.
     * @return void
     * @since 1.0.0
     */
    private function sync_locations(
        int $mod_id,
        int $root_id,
        int $logical_file_id,
        int $version_id,
        $raw_locations,
    ): void {
        if (!is_array($raw_locations)) {
            $raw_locations = [];
        }

        $existing_locations = $this->get_posts([
            "post_type" => "modpress_file",
            "post_status" => "any",
            "post_parent" => $version_id,
            "posts_per_page" => -1,
            "fields" => "ids",
            "meta_key" => "_mp_entity_type",
            "meta_value" => self::ENTITY_LOCATION,
        ]);
        $submitted_location_ids = [];
        $primary_location_id = 0;

        foreach (array_values($raw_locations) as $location_index => $raw_location) {
            if (!is_array($raw_location)) {
                continue;
            }
            $location_type = sanitize_key(
                (string) ($raw_location["location_type"] ?? ($raw_location["type"] ?? "internal")),
            );
            $location_type = "external" === $location_type ? "external" : "internal";
            if ("external" === $location_type) {
                $host_id = absint($raw_location["host_id"] ?? 0);
                if (
                    $host_id <= 0 ||
                    (function_exists("term_exists") && !term_exists($host_id, "modpress_file_hosts"))
                ) {
                    continue;
                }
            }
            $enabled = filter_var($raw_location["enabled"] ?? true, FILTER_VALIDATE_BOOLEAN);
            $primary = filter_var($raw_location["primary"] ?? 0 === $location_index, FILTER_VALIDATE_BOOLEAN);

            $location_id = absint($raw_location["post_id"] ?? 0);
            if ($location_id > 0) {
                $location_post = get_post($location_id);
                if (!($location_post instanceof \WP_Post) || absint($location_post->post_parent) !== $version_id) {
                    $location_id = 0;
                }
            }
            $name = sanitize_text_field(
                wp_unslash(
                    (string) ($raw_location["name"] ??
                        ("external" === $location_type
                            ? __("External Location", "modpress")
                            : __("Internal Location", "modpress"))),
                ),
            );
            if ($location_id <= 0) {
                $location_id = wp_insert_post(
                    [
                        "post_title" => $name,
                        "post_status" => "publish",
                        "post_type" => "modpress_file",
                        "post_parent" => $version_id,
                    ],
                    true,
                );
            } else {
                $location_id = wp_insert_post(
                    [
                        "ID" => $location_id,
                        "post_title" => $name,
                        "post_status" => "publish",
                        "post_type" => "modpress_file",
                        "post_parent" => $version_id,
                    ],
                    true,
                );
            }
            if (is_wp_error($location_id) || absint($location_id) <= 0) {
                continue;
            }
            $location_id = absint($location_id);
            $submitted_location_ids[] = $location_id;

            update_post_meta($location_id, "_mp_entity_type", self::ENTITY_LOCATION);
            update_post_meta($location_id, "_mp_mod_id", $mod_id);
            update_post_meta($location_id, "_mp_root_file_id", $root_id);
            update_post_meta($location_id, "_mp_logical_file_id", $logical_file_id);
            update_post_meta($location_id, "_mp_version_id", $version_id);
            update_post_meta($location_id, "_mp_location_type", $location_type);
            update_post_meta($location_id, "_mp_location_enabled", $enabled);
            update_post_meta($location_id, "_mp_location_primary", false);

            if ("external" === $location_type) {
                $host_id = absint($raw_location["host_id"] ?? 0);
                if (
                    $host_id <= 0 ||
                    (function_exists("term_exists") && !term_exists($host_id, "modpress_file_hosts"))
                ) {
                    continue;
                }
                $url = sanitize_text_field(
                    wp_unslash((string) ($raw_location["url"] ?? ($raw_location["url_suffix"] ?? ""))),
                );
                update_post_meta($location_id, "_mp_host_term_id", $host_id);
                update_post_meta($location_id, "_mp_location_url", $url);
                update_post_meta($location_id, "_mp_location_url_suffix", ltrim($url, "/"));
            } else {
                $internal = is_array($raw_location["internal"] ?? null)
                    ? $raw_location["internal"]
                    : [];
                $provider = sanitize_key((string) (
                    $internal["provider"]
                    ?? $raw_location["provider"]
                    ?? "wp-attachment"
                ));
                $attachment_id = absint($raw_location["attachment_id"] ?? 0);
                update_post_meta($location_id, "_mp_location_provider", $provider);
                update_post_meta($location_id, "_mp_location_attachment_id", $attachment_id);
            }
            if ($enabled && ($primary || 0 === $primary_location_id)) {
                $primary_location_id = $location_id;
            }
        }

        foreach ($existing_locations as $existing_location) {
            $existing_location_id = $this->post_id_from_result($existing_location);
            if ($existing_location_id > 0 && !in_array($existing_location_id, $submitted_location_ids, true)) {
                wp_delete_post($existing_location_id, true);
            }
        }
        if ($primary_location_id > 0) {
            $this->set_primary_location($version_id, $primary_location_id);
        }
    }
    /**
     * Set the primary location for a version.
     *
     * @param int $version_id Version post ID.
     * @param int $location_id Location post ID to set as primary.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public function set_primary_location(int $version_id, int $location_id): bool {
        if ($version_id <= 0 || $location_id <= 0) {
            return false;
        }
        $locations = $this->get_posts([
            "post_type" => "modpress_file",
            "post_status" => "any",
            "post_parent" => $version_id,
            "posts_per_page" => -1,
            "fields" => "ids",
            "meta_key" => "_mp_entity_type",
            "meta_value" => self::ENTITY_LOCATION,
        ]);
        foreach ($locations as $candidate) {
            $candidate_id = is_object($candidate) ? absint($candidate->ID ?? 0) : absint($candidate);
            update_post_meta($candidate_id, "_mp_location_primary", $candidate_id === $location_id);
        }
        update_post_meta($location_id, "_mp_location_primary", true);
        return true;
    }
    /**
     * Delete a location.
     *
     * @param int $location_id Location post ID.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public function delete_location(int $location_id): bool {
        $location = get_post($location_id);
        if (!($location instanceof \WP_Post) || "modpress_file" !== $location->post_type) {
            return false;
        }
        if (self::ENTITY_LOCATION !== (string) get_post_meta($location_id, "_mp_entity_type", true)) {
            return false;
        }
        $deleted = wp_delete_post($location_id, true);
        return false !== $deleted && null !== $deleted;
    }
    /**
     * Delete a root tree, including all logical files, versions, and locations under it.
     *
     * @param int $root_id Root file post ID.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public function delete_root_tree(int $root_id): bool {
        $root = get_post($root_id);
        if (!($root instanceof \WP_Post) || "modpress_file" !== $root->post_type) {
            return false;
        }
        if (self::ENTITY_ROOT !== (string) get_post_meta($root_id, "_mp_entity_type", true)) {
            $root_entity = (string) get_post_meta($root_id, "_mp_entity_type", true);
            if ("" !== $root_entity) {
                return false;
            }
        }

        $logical_files = $this->get_posts([
            "post_type" => "modpress_file",
            "post_status" => "any",
            "post_parent" => $root_id,
            "posts_per_page" => -1,
            "fields" => "ids",
        ]);
        foreach ($logical_files as $logical_file) {
            $logical_id = $this->post_id_from_result($logical_file);
            $versions = $this->get_posts([
                "post_type" => "modpress_file",
                "post_status" => "any",
                "post_parent" => $logical_id,
                "posts_per_page" => -1,
                "fields" => "ids",
            ]);
            foreach ($versions as $version) {
                $version_id = $this->post_id_from_result($version);
                $locations = $this->get_posts([
                    "post_type" => "modpress_file",
                    "post_status" => "any",
                    "post_parent" => $version_id,
                    "posts_per_page" => -1,
                    "fields" => "ids",
                ]);
                foreach ($locations as $location) {
                    wp_delete_post($this->post_id_from_result($location), true);
                }
                wp_delete_post($version_id, true);
            }
            wp_delete_post($logical_id, true);
        }
        $deleted = wp_delete_post($root_id, true);
        return false !== $deleted && null !== $deleted;
    }
}
