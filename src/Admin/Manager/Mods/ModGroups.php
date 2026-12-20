<?php
/**
 * ModGroups class file.
 * Handles the rendering and management of ModPress groups within the admin interface.
 *
 * @package ModPress
 * @subpackage Admin\Manager\Mods
 * @author TrilB.Dev
 * @version 1.0.0
 */
//prettier-ignore
namespace ModPress\Admin\Manager\Mods;

use ModPress\Includes\Functions\Admin\FunctionsMod;
use ModPress\Includes\Functions\Helpers\AlertHelper;
use ModPress\Includes\Functions\Helpers\DBHelper;
use ModPress\Includes\Functions\Helpers\FormFieldHelper;
use ModPress\Includes\Functions\Helpers\DataTablesHelper;
use ModPress\Includes\Functions\Helpers\SanitizationHelper;
use ModPress\Includes\ModManagement\GroupsManager;
use ModPress\Includes\Settings\Settings;
use ModPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;

if (!defined("ABSPATH")) {
    exit(); // Exit if accessed directly.
}

final class ModGroups extends ModManager {
    /**
     * Format taxonomy DataTables rows with ModPress group markup.
     *
     * @param array<string,mixed> $row      DataTables row.
     * @param \WP_Term            $term     Taxonomy term.
     * @param array<string,mixed> $request  DataTables request.
     * @param array<string,mixed> $config   Table configuration.
     * @return array<string,mixed>
     */
    public static function format_datatable_row(array $row, \WP_Term $term, array $request, array $config): array {
        $taxonomy_key = SanitizationHelper::key((string) ($config["taxonomy"] ?? $term->taxonomy));
        if ( in_array($taxonomy_key, ["modpress_changelog_category", "modpress_file_type", "modpress_file_hosts"], true)) {
            return $row;
        }
        $group_row = DBHelper::get_row("groups", ["group_key" => $taxonomy_key]);
        if (empty($group_row)) {
            $group_row = DBHelper::get_row("groups", [
                "group_slug" => SanitizationHelper::key(str_replace("modpress_", "", $taxonomy_key)),
            ]);
        }

        $fields = [];
        if (!empty($group_row["group_fields"])) {
            $decoded = json_decode((string) $group_row["group_fields"], true);
            if (is_array($decoded)) {
                $fields = $decoded;
            }
        }

        $image_field = null;
        $icon_field = null;
        $url_field = null;
        $table_fields = [];
        foreach ($fields as $field) {
            if (!is_array($field) || empty($field["show_in_table"])) {
                continue;
            }
            $field_type = strtolower((string) ($field["type"] ?? "text"));
            if ("image" === $field_type) {
                $image_types = array_map("strtolower", array_map("strval", (array) ($field["image_types"] ?? [])));
                if (null === $image_field && in_array("image", $image_types, true)) {
                    $image_field = $field;
                }
                if (null === $icon_field && in_array("icon", $image_types, true)) {
                    $icon_field = $field;
                }
                if (null === $url_field && in_array("url", $image_types, true)) {
                    $url_field = $field;
                }
            } else {
                $table_fields[] = $field;
            }
        }

        $row["checkbox"] = '<input type="checkbox" class="form-check-input modpress-row-checkbox" name="group_entry_ids[]" value="' . esc_attr((string) $term->term_id) . '" aria-label="' . esc_attr(sprintf(__("Select %s", "modpress"), $term->name)) .'" />';

        if ($image_field) {
            $field_slug = SanitizationHelper::key((string) ($image_field["slug"] ?? ($image_field["name"] ?? "")));
            $image_url = esc_url((string) get_term_meta($term->term_id, $field_slug . "_image", true));
            $row["image"] =
                "" !== $image_url
                    ? '<img src="' .$image_url .'" alt="' . esc_attr($term->name) . '" class="img-thumbnail modpress-group-entry-image" style="max-height:48px;max-width:48px;" />'
                    : "";
        }
        if ($icon_field) {
            $field_slug = SanitizationHelper::key((string) ($icon_field["slug"] ?? ($icon_field["name"] ?? "")));
            $icon = trim((string) get_term_meta($term->term_id, $field_slug . "_icon", true));
            $row["icon"] = "" !== $icon ? FAHelper::icon($icon) : "";
        }
        if ($url_field) {
            $field_slug = SanitizationHelper::key((string) ($url_field["slug"] ?? ($url_field["name"] ?? "")));
            $url = esc_url((string) get_term_meta($term->term_id, $field_slug . "_url", true));
            $row["url"] =
                "" !== $url
                    ? '<a href="' . $url . '" target="_blank" rel="noopener noreferrer">' . esc_html($url) . "</a>"
                    : "";
        }
        foreach ($table_fields as $field) {
            $field_slug = SanitizationHelper::key(
                (string) ($field["slug"] ?? ($field["id"] ?? ($field["name"] ?? ""))),
            );
            if ("" !== $field_slug) {
                $row[$field_slug] = esc_html((string) get_term_meta($term->term_id, $field_slug, true));
            }
        }

        $row["actions"] = '<div class="btn-group btn-group-sm" role="group" aria-label="' . esc_attr__("Entry actions", "modpress") . '">' .
            FormFieldHelper::button(FAHelper::icon("pen-to-square"), [
                "type" => "button",
                "class" => "btn btn-outline-secondary",
                "attributes" => [
                    "data-bs-toggle" => "modal",
                    "data-bs-target" => "#modpress-entry-modal-" . sanitize_html_class($taxonomy_key) . "-" . absint($term->term_id),
                ],
            ]) .
            FormFieldHelper::button(FAHelper::icon("trash"), [
                "type" => "button",
                "class" => "btn btn-outline-danger",
                "attributes" => [
                    "data-bs-toggle" => "modal",
                    "data-bs-target" => "#modpress-actions-modal",
                    "data-modpress-action" => "delete-mod-group-entry",
                    "data-modpress-mod-group-key" => $taxonomy_key,
                    "data-modpress-mod-group-entry-id" => absint($term->term_id),
                ],
            ]) .
            "</div>";

        return $row;
    }

    /**
     * Render the taxonomy manager screen with horizontal tabs, modal forms, and entry tables.
     *
     * @return void
     */
    public function render_page_content(): void {
        $flash_notice = FunctionsMod::consume_admin_notice_flash();
        if (!empty($flash_notice["message"])) {
            AlertHelper::render_admin_notice($flash_notice["message"], $flash_notice["type"]);
        }

        $taxonomy_tabs = [];
        $group_rows = DBHelper::table_exists("groups") ? DBHelper::get_all("groups", [], "*", "group_name ASC") : [];

        foreach ($group_rows as $group) {
            $group_slug = trim((string) ($group["group_slug"] ?? ""));
            if ("" === $group_slug) {
                continue;
            }

            $taxonomy_key = GroupsManager::get_group_key($group_slug);
            if ("" === $taxonomy_key) {
                continue;
            }

            if ("modpress_tag" === $taxonomy_key) {
                continue;
            }

            $group_key = trim((string) ($group["group_key"] ?? $taxonomy_key));
            $taxonomy_tabs[] = [
                "id" => isset($group["id"]) ? (int) $group["id"] : 0,
                "taxonomy" => $taxonomy_key,
                "key" => $taxonomy_key,
                "label" => (string) ($group["group_name"] ?? ucfirst(str_replace(["-", "_"], " ", $taxonomy_key))),
                "group_key" => $group_key,
                "group_name" => (string) ($group["group_name"] ?? ""),
                "group_slug" => (string) ($group["group_slug"] ?? ""),
                "group_singular_name" => (string) ($group["group_singular_name"] ?? ""),
                "group_description" => (string) ($group["group_description"] ?? ""),
                "group_hierarchical" => !empty($group["group_hierarchical"]),
                "group_multiselect" => !empty($group["group_multiselect"]),
                "group_parent" => FunctionsMod::normalize_group_parent_values($group["group_parent"] ?? []),
                "group_parent_entry" => FunctionsMod::normalize_group_parent_values($group["group_parent_entry"] ?? []),
                "group_fields" => isset($group["group_fields"]) ? $group["group_fields"] : null,
                "reserved" => "modpress_type" === $group_key,
                "deletable" => "modpress_type" !== $group_key,
                "hierarchical" => !empty($group["group_hierarchical"]),
            ];
        }

        usort($taxonomy_tabs, static function (array $a, array $b): int {
            $a_is_type =
                "modpress_type" === (string) ($a["taxonomy"] ?? ($a["key"] ?? "")) ||
                "modpress_type" === (string) ($a["group_key"] ?? "");
            $b_is_type =
                "modpress_type" === (string) ($b["taxonomy"] ?? ($b["key"] ?? "")) ||
                "modpress_type" === (string) ($b["group_key"] ?? "");

            if ($a_is_type !== $b_is_type) {
                return $a_is_type ? -1 : 1;
            }

            $a_name = strtolower((string) ($a["label"] ?? ($a["group_name"] ?? "")));
            $b_name = strtolower((string) ($b["label"] ?? ($b["group_name"] ?? "")));

            return strcmp($a_name, $b_name);
        });

        $group_entries = [];
        foreach ($taxonomy_tabs as $taxonomy) {
            $taxonomy_key = (string) ($taxonomy["taxonomy"] ?? ($taxonomy["key"] ?? ""));
            if ("" === $taxonomy_key) {
                continue;
            }

            $terms = taxonomy_exists($taxonomy_key)
                ? get_terms([
                    "taxonomy" => $taxonomy_key,
                    "hide_empty" => false,
                ])
                : [];

            if (!empty($terms) && !is_wp_error($terms)) {
                $group_entries[$taxonomy_key] = [];
                foreach ($terms as $term) {
                    $group_entries[$taxonomy_key][(string) $term->term_id] = $term->name;
                }
            }
        }
        ?>
		<div class="modpress-groups-page">
			<div class="card border-0 shadow-sm mb-4">
				<div class="card-body p-4">
					<div class="d-flex align-items-center justify-content-between gap-3 mb-4">
						<h2 class="h5 mb-0"><?php esc_html_e("Mod Groups", "modpress"); ?></h2>
						<?php echo FormFieldHelper::button(FAHelper::icon("plus") . " " . __("Add New Group", "modpress"), [
                            "type" => "button",
                            "class" => "btn btn-primary btn-sm",
                            "raw" => true,
                            "attributes" => [
                                "data-bs-toggle" => "modal",
                                "data-bs-target" => "#modpress-group-modal",
                                "data-group-add" => "true",
                            ],
                        ]); ?>
					</div>

					<ul class="nav nav-tabs" id="modpress-group-tabs" role="tablist">
						<?php
                            $active_group_index = 0;
                            foreach ($taxonomy_tabs as $taxonomy_index => $taxonomy_candidate) {
                                $candidate_key = (string) ($taxonomy_candidate["taxonomy"] ?? ($taxonomy_candidate["key"] ?? ""));
                                $candidate_group_key = (string) ($taxonomy_candidate["group_key"] ?? "");
                                if ("modpress_type" === $candidate_key || "modpress_type" === $candidate_group_key) {
                                    $active_group_index = $taxonomy_index;
                                    break;
                                }
                            }
                            ?>
						<?php foreach ($taxonomy_tabs as $index => $taxonomy): ?>
							<?php $taxonomy_key = (string) ($taxonomy["taxonomy"] ?? ($taxonomy["key"] ?? "")); ?>
							<li class="nav-item group-nav-item<?php echo $active_group_index === $index ? " is-active" : ""; ?>" role="presentation">
                                <?php echo FormFieldHelper::button(
                                    esc_html($taxonomy["label"] ?? ucfirst(str_replace(["-", "_"], " ", $taxonomy_key))),
                                    [
                                        "type" => "button",
                                        "class" => "nav-link" . ($active_group_index === $index ? " active" : ""),
                                        "raw" => true,
                                        "id" => "modpress-taxonomy-tab-" . esc_attr($taxonomy_key),
                                        "role" => "tab",
                                        "attributes" => [
                                            "data-bs-toggle" => "tab",
                                            "data-bs-target" => "#modpress-taxonomy-pane-" . esc_attr($taxonomy_key),
                                            "aria-controls" => "modpress-taxonomy-pane-" . esc_attr($taxonomy_key),
                                            "aria-selected" => $active_group_index === $index ? "true" : "false",
                                        ],
                                    ],
                                ); ?>
								<div class="modpress-tab-actions"<?php echo $active_group_index !== $index ? " hidden" : ""; ?>>
									<?php echo FormFieldHelper::button(FAHelper::icon("pen-to-square"), [
                                        "type" => "button",
                                        "class" => "btn btn-link btn-sm text-secondary modpress-tab-edit-btn",
                                        "raw" => true,
                                        "attributes" => [
                                            "data-bs-toggle" => "modal",
                                            "data-bs-target" =>
                                                "#modpress-group-modal-" . sanitize_html_class((string) ($taxonomy["group_key"] ?? $taxonomy_key)),
                                            "data-group-id" => $taxonomy["id"] ?? "",
                                            "data-group-key" => (string) ($taxonomy["group_key"] ?? $taxonomy_key),
                                            "data-group-label" => $taxonomy["label"] ?? ucfirst(str_replace(["-", "_"], " ", $taxonomy_key)),
                                            "aria-label" => __("Edit group", "modpress"),
                                        ],
                                    ]); ?>
									<?php echo FormFieldHelper::button(FAHelper::icon("trash"), [
                                        "type" => "button",
                                        "class" => "btn btn-link btn-sm text-danger modpress-tab-delete-btn",
                                        "raw" => true,
                                        "attributes" => [
                                            "data-role" => "delete-mod-group",
                                            "data-bs-toggle" => "modal",
                                            "data-bs-target" => "#modpress-actions-modal",
                                            "data-modpress-action" => "delete-mod-group",
                                            "data-modpress-mod-group-id" => $taxonomy["id"] ?? "",
                                            "data-modpress-mod-group-key" => (string) ($taxonomy["group_key"] ?? $taxonomy_key),
                                            "data-modpress-mod-group-title" =>
                                                $taxonomy["label"] ?? ucfirst(str_replace(["-", "_"], " ", $taxonomy_key)),
                                            "data-modpress-mod-group-count" => taxonomy_exists($taxonomy_key)
                                                ? count(get_terms(["taxonomy" => $taxonomy_key, "hide_empty" => false, "fields" => "ids"]))
                                                : 0,
                                            "aria-label" => __("Delete group", "modpress"),
                                        ],
                                    ]); ?>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>

					<div class="tab-content mt-4" id="modpress-group-tab-content">
						<?php foreach ($taxonomy_tabs as $index => $taxonomy): ?>
							<?php $taxonomy_key = (string) ($taxonomy["taxonomy"] ?? ($taxonomy["key"] ?? "")); ?>
							<?php
                                $group_page_key = "modpress_group_page_" . sanitize_key($taxonomy_key);
                                $current_page = absint($_GET[$group_page_key] ?? 1);
                                $per_page = 10;
                                $terms_response = taxonomy_exists($taxonomy_key)
                                    ? get_terms([
                                        "taxonomy" => $taxonomy_key,
                                        "hide_empty" => false,
                                        "fields" => "ids",
                                    ])
                                    : [];
                                $total_terms = is_wp_error($terms_response) ? 0 : count((array) $terms_response);
                                $total_pages = 0 === $total_terms ? 1 : (int) ceil($total_terms / $per_page);
                                $current_page = max(1, min($current_page, $total_pages));
                                $terms = taxonomy_exists($taxonomy_key)
                                    ? get_terms([
                                        "taxonomy" => $taxonomy_key,
                                        "hide_empty" => false,
                                        "number" => $per_page,
                                        "offset" => ($current_page - 1) * $per_page,
                                    ])
                                    : [];
                                $pagination_args = [];
                                foreach ($taxonomy_tabs as $taxonomy_nav) {
                                    $taxonomy_nav_key =
                                        "modpress_group_page_" .
                                        sanitize_key((string) ($taxonomy_nav["taxonomy"] ?? ($taxonomy_nav["key"] ?? "")));
                                    if ("" !== $taxonomy_nav_key) {
                                        $pagination_args[] = $taxonomy_nav_key;
                                    }
                                }
                                $pagination_base = remove_query_arg(
                                    $pagination_args,
                                    wp_unslash($_SERVER["REQUEST_URI"] ?? admin_url("admin.php")),
                                );
                                ?>
							<div
								class="tab-pane fade <?php echo $active_group_index === $index ? "show active" : ""; ?>"
								id="modpress-taxonomy-pane-<?php echo esc_attr($taxonomy_key); ?>"
								role="tabpanel"
								aria-labelledby="modpress-taxonomy-tab-<?php echo esc_attr($taxonomy_key); ?>"
							>
								<div class="d-flex justify-content-between align-items-center gap-3 mb-3">
									<div></div>
									<div class="btn-group btn-group-sm" role="group" aria-label="<?php esc_attr_e("Entry actions", "modpress"); ?>">
                                        <?php echo FormFieldHelper::button(
                                            FAHelper::icon("plus") . " " . __("Add New Entry", "modpress"),
                                            [
                                                "type" => "button",
                                                "class" => "btn btn-outline-primary",
                                                "raw" => true,
                                                "attributes" => [
                                                    "data-bs-toggle" => "modal",
                                                    "data-bs-target" =>
                                                        "#modpress-entry-modal-" .
                                                        sanitize_html_class($taxonomy_key) .
                                                        "-new",
                                                    "data-group-entry-id" => "",
                                                    "data-taxonomy-key" => $taxonomy_key,
                                                    "data-taxonomy-label" =>
                                                        $taxonomy["label"] ??
                                                        ucfirst(str_replace(["-", "_"], " ", $taxonomy_key)),
                                                ],
                                            ],
                                        ); ?>
                                        <form method="post" action="<?php echo esc_url(
                                            admin_url("admin-post.php"),
                                        ); ?>" class="modpress-bulk-delete-form btn-group btn-group-sm d-inline-flex" role="group" aria-label="<?php esc_attr_e(
                                                "Delete selected entries",
                                                "modpress",
                                            ); ?>">
                                            <input type="hidden" name="action" value="modpress_delete_group_entry" />
                                            <input type="hidden" name="group_slug" value="<?php echo esc_attr(
                                                $taxonomy_key,
                                            ); ?>" />
                                            <?php wp_nonce_field(
                                                "modpress_delete_group_entry",
                                                "modpress_group_entry_nonce",
                                            ); ?>
                                            <?php echo FormFieldHelper::button(
                                                FAHelper::icon("trash") . " " . __("Delete", "modpress"),
                                                [
                                                    "type" => "button",
                                                    "class" => "btn btn-outline-danger btn-sm btn-delete-selected",
                                                    "disabled" => true,
                                                    "raw" => true,
                                                    "attributes" => [
                                                        "data-role" => "bulk-delete-group-entry",
                                                        "data-taxonomy-key" => $taxonomy_key,
                                                        "data-bs-toggle" => "modal",
                                                        "data-bs-target" => "#modpress-actions-modal",
                                                        "data-modpress-action" => "delete-mod-group-entry",
                                                        "data-modpress-mod-group-key" => $taxonomy_key,
                                                    ],
                                                ],
                                            ); ?>
                                        </form>
									</div>
								</div>

								<?php
                                    $group_field_config = [];
                                    $group_fields_json = $taxonomy["group_fields"] ?? null;
                                    if (is_string($group_fields_json) && "" !== trim($group_fields_json)) {
                                        $decoded_group_fields = json_decode($group_fields_json, true);
                                        if (is_array($decoded_group_fields)) {
                                            $group_field_config = $decoded_group_fields;
                                        }
                                    }

                                    $show_in_table_image_field = null;
                                    $show_in_table_icon_field = null;
                                    $show_in_table_url_field = null;
                                    $show_in_table_fields = [];
                                    $custom_color_field = null;

                                    foreach ($group_field_config as $field) {
                                        if (!is_array($field)) {
                                            continue;
                                        }

                                        $field_type = strtolower((string) ($field["type"] ?? "text"));
                                        $show_in_table = !empty($field["show_in_table"]);
                                        if ("image" === $field_type && $show_in_table && null === $show_in_table_image_field) {
                                            $show_in_table_image_field = $field;
                                        }

                                        if ("icon" === $field_type && $show_in_table && null === $show_in_table_icon_field) {
                                            $show_in_table_icon_field = $field;
                                        }

                                        if ("url" === $field_type && $show_in_table && null === $show_in_table_url_field) {
                                            $show_in_table_url_field = $field;
                                        }

                                        if ("color" === $field_type && !empty($field["custom_color_use"]) && null === $custom_color_field) {
                                            $custom_color_field = $field;
                                        }

                                        if ($show_in_table && !in_array($field_type, ["image", "icon"], true)) {
                                            $show_in_table_fields[] = $field;
                                        }
                                    }

                                    $table_colspan =
                                        1 +
                                        ($show_in_table_image_field ? 1 : 0) +
                                        ($show_in_table_icon_field ? 1 : 0) +
                                        ($show_in_table_url_field ? 1 : 0) +
                                        3 +
                                        count($show_in_table_fields) +
                                        1;
                                    ?>

									<?php
                                        $group_table_columns = [["field" => "checkbox", "title" => "", "searchable" => false, "orderable" => false]];
                                        if ($show_in_table_image_field) {
                                            $group_table_columns[] = [
                                                "field" => "image",
                                                "title" => __("Image", "modpress"),
                                                "searchable" => false,
                                                "orderable" => false,
                                            ];
                                        }
                                        if ($show_in_table_icon_field) {
                                            $group_table_columns[] = [
                                                "field" => "icon",
                                                "title" => __("Icon", "modpress"),
                                                "searchable" => false,
                                                "orderable" => false,
                                            ];
                                        }
                                        if ($show_in_table_url_field) {
                                            $group_table_columns[] = [
                                                "field" => "url",
                                                "title" => __("URL", "modpress"),
                                                "searchable" => false,
                                                "orderable" => false,
                                            ];
                                        }
                                        $group_table_columns[] = ["field" => "name", "title" => __("Name", "modpress")];
                                        $group_table_columns[] = ["field" => "slug", "title" => __("Slug", "modpress")];
                                        $group_table_columns[] = ["field" => "description", "title" => __("Description", "modpress")];
                                        foreach ($show_in_table_fields as $column_field) {
                                            $field_slug = SanitizationHelper::key(
                                                (string) ($column_field["slug"] ?? ($column_field["id"] ?? ($column_field["name"] ?? ""))),
                                            );
                                            if ("" === $field_slug) {
                                                continue;
                                            }
                                            $column_label =
                                                (string) ($column_field["name"] ??
                                                    ($column_field["label"] ?? ucfirst(str_replace(["-", "_"], " ", $field_slug))));
                                            $group_table_columns[] = ["field" => $field_slug, "title" => $column_label];
                                        }
                                        $group_table_columns[] = [
                                            "field" => "actions",
                                            "title" => __("Actions", "modpress"),
                                            "className" => "text-end",
                                            "searchable" => false,
                                            "orderable" => false,
                                        ];
                                        ?>
									<?php echo DataTablesHelper::table(
                                        "modpress-group-table-" . sanitize_html_class($taxonomy_key),
                                        $group_table_columns,
                                        [],
                                        [
                                            "class" => "table table-hover align-middle mb-0",
                                            "action" => "modpress_group_terms_table",
                                            "source" => "taxonomy",
                                            "taxonomy" => $taxonomy_key,
                                            "hide_empty" => false,
                                            "nonce_action" => "modpress_group_terms_table",
                                            "nonce_name" => "nonce",
                                            "capability" => "modpress_manager_groups_view",
                                            "meta_search_keys" => array_values(
                                                array_filter(
                                                    array_map(static function (array $field): string {
                                                        return SanitizationHelper::key(
                                                            (string) ($field["slug"] ?? ($field["id"] ?? ($field["name"] ?? ""))),
                                                        );
                                                    }, $show_in_table_fields),
                                                ),
                                            ),
                                            "serverSide" => true,
                                            "processing" => true,
                                            "pageLength" => 10,
                                            "lengthMenu" => [10, 25, 50, 100],
                                            "responsive" => true,
                                            "checkboxSelection" => true,
                                        ],
                                    ); ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
			<?php $this->render_actions_modal(); ?>
		</div>

		<?php foreach ($taxonomy_tabs as $taxonomy): ?>
			<?php $this->render_group_modal($taxonomy_tabs, $taxonomy); ?>
		<?php endforeach; ?>
		<?php $this->render_group_modal($taxonomy_tabs); ?>
		<?php foreach ($taxonomy_tabs as $taxonomy): ?>
			<?php
                $taxonomy_key = (string) ($taxonomy["taxonomy"] ?? ($taxonomy["key"] ?? ""));
                if ("" === $taxonomy_key) {
                    continue;
                }
                $this->render_entry_modal($taxonomy_tabs, $taxonomy_key, []);
                $terms = taxonomy_exists($taxonomy_key)
                    ? get_terms([
                        "taxonomy" => $taxonomy_key,
                        "hide_empty" => false,
                    ])
                    : [];
                if (!empty($terms) && !is_wp_error($terms)) {
                    foreach ($terms as $term) {
                        $this->render_entry_modal($taxonomy_tabs, $taxonomy_key, $term);
                    }
                }
                ?>
		<?php endforeach; ?>

		<?php
    }
    /**
     * Render a single table row for a helper-driven form field.
     *
     * @param string        $field_name     Name/id for the field.
     * @param string        $label          Field label.
     * @param callable      $field_callback Field callback producing the field markup.
     * @param string        $description    Optional field description.
     * @param string        $tooltip       Optional tooltip copy.
     * @return void
     */
    private function render_form_row(
        string $field_name,
        string $label,
        callable $field_callback,
        string $description = "",
        string $tooltip = "",
        $condition = null,
        ?string $row_id = null,
    ): void {
        $field_id = "modpress-" . sanitize_key(str_replace(["[]", "[", "]"], "", $field_name));
        $field = call_user_func($field_callback);
        $meta = [
            "description" => $description,
            "tooltip" => $tooltip,
        ];
        $tr_attrs = "";
        if (null !== $condition && "" !== $condition) {
            $condition_values = is_array($condition)
                ? array_values(array_map(static fn($item) => (string) $item, $condition))
                : [(string) $condition];
            $condition_target = null;
            if (is_array($condition) && count($condition) > 1) {
                $condition_target = preg_replace('/_custom(?=\[\]|$)/', "", $field_name);
                if (is_string($condition_target) && "" !== trim($condition_target)) {
                    $condition_target = str_replace("[]", "", $condition_target) . "[]";
                }
            }
            $tr_attrs =
                ' data-custom-field-condition="' .
                esc_attr(wp_json_encode($condition_values) ?: "") .
                '" class="d-none"';
            if (null !== $condition_target && "" !== trim((string) $condition_target)) {
                $tr_attrs .= ' data-custom-field-condition-target="' . esc_attr($condition_target) . '"';
            }
        }
        if (null !== $row_id && "" !== trim($row_id)) {
            $tr_attrs .= ' id="' . esc_attr($row_id) . '"';
        }
        ?>
		<tr<?php echo $tr_attrs; ?>>
			<th scope="row" class="align-top text-nowrap pe-4">
				<?php echo wp_kses_post(FormFieldHelper::label($field_id, $label, $meta)); ?>
			</th>
			<td>
				<?php echo $field; ?>
			</td>
		</tr>
		<?php
    }
    /**
     * Render the taxonomy group modal.
     *
     * @param array<int, array<string, mixed>> $taxonomy_tabs Taxonomy tabs for the page.
     * @param array<string, mixed>             $selected_group Selected taxonomy group values.
     * @return void
     */
    private function render_group_modal(array $taxonomy_tabs, array $selected_group = []): void {
        $selected_group = array_merge(
            [
                "id" => 0,
                "taxonomy" => "",
                "key" => "",
                "group_key" => "",
                "group_name" => "",
                "group_slug" => "",
                "group_singular_name" => "",
                "group_description" => "",
                "group_hierarchical" => false,
                "group_multiselect" => false,
                "group_parent" => "",
                "group_parent_entry" => "",
            ],
            $selected_group,
        );
        $selected_group["group_parent"] = array_values(
            array_unique(
                array_filter(
                    array_map(static function ($value) {
                        $resolved_id = FunctionsMod::resolve_group_parent_id($value);
                        return (string) $resolved_id;
                    }, FunctionsMod::normalize_group_parent_values($selected_group["group_parent"] ?? [])),
                    static fn($value) => "" !== trim((string) $value) && "0" !== trim((string) $value),
                ),
            ),
        );
        $selected_group["group_parent_entry"] = FunctionsMod::normalize_group_parent_values(
            $selected_group["group_parent_entry"] ?? [],
        );

        $group_options = [
            "id" => $selected_group["id"] ?? 0,
            "taxonomy" => (string) ($selected_group["taxonomy"] ?? ($selected_group["key"] ?? "")),
            "key" => (string) ($selected_group["key"] ?? ($selected_group["taxonomy"] ?? "")),
            "group_key" =>
                (string) ($selected_group["group_key"] ??
                    ($selected_group["taxonomy"] ?? ($selected_group["key"] ?? ""))),
            "group_name" => (string) ($selected_group["group_name"] ?? ""),
            "group_slug" => (string) ($selected_group["group_slug"] ?? ""),
            "group_singular_name" => (string) ($selected_group["group_singular_name"] ?? ""),
            "group_description" => (string) ($selected_group["group_description"] ?? ""),
            "group_hierarchical" => !empty($selected_group["group_hierarchical"]),
            "group_multiselect" => !empty($selected_group["group_multiselect"]),
            "group_parent" => is_array($selected_group["group_parent"] ?? null)
                ? $selected_group["group_parent"]
                : (array) ($selected_group["group_parent"] ?? []),
            "group_parent_entry" => is_array($selected_group["group_parent_entry"] ?? null)
                ? $selected_group["group_parent_entry"]
                : (array) ($selected_group["group_parent_entry"] ?? []),
        ];

        $group_entries = [];
        $group_parent_options = [];
        $group_parent_key_lookup = [];
        $fa_settings = Settings::get_group("fontawesome");
        $fa_icon_picker = false;
        if (!empty($fa_settings["fontawesome_enable_icon_picker"]) || !empty($fa_settings["fontawesome_icon_picker"])) {
            $fa_icon_picker = true;
        }

        foreach ($taxonomy_tabs as $taxonomy) {
            $taxonomy_key = (string) ($taxonomy["taxonomy"] ?? ($taxonomy["key"] ?? ""));
            if ("" !== $taxonomy_key) {
                $taxonomy_id = absint($taxonomy["id"] ?? 0);
                $option_key = $taxonomy_id > 0 ? (string) $taxonomy_id : $taxonomy_key;
                $group_parent_options[$option_key] =
                    $taxonomy["label"] ?? ucfirst(str_replace(["-", "_"], " ", $taxonomy_key));
                $group_options[$option_key] =
                    $taxonomy["label"] ?? ucfirst(str_replace(["-", "_"], " ", $taxonomy_key));
                if ($taxonomy_id > 0) {
                    $group_parent_key_lookup[(string) $taxonomy_id] = $taxonomy_key;
                }

                $terms = taxonomy_exists($taxonomy_key)
                    ? get_terms(["taxonomy" => $taxonomy_key, "hide_empty" => false])
                    : [];
                if (!empty($terms) && !is_wp_error($terms)) {
                    $group_entries[$taxonomy_key] = [];
                    foreach ($terms as $term) {
                        $group_entries[$taxonomy_key][(string) $term->term_id] = $term->name;
                    }
                    if ($taxonomy_id > 0) {
                        $group_entries[(string) $taxonomy_id] = $group_entries[$taxonomy_key];
                    }
                }
            }
        }
        $selected_group_key =
            (string) ($selected_group["group_key"] ?? ($selected_group["taxonomy"] ?? ($selected_group["key"] ?? "")));
        $selected_group_key =
            "" !== $selected_group_key ? $selected_group_key : (string) ($selected_group["group_slug"] ?? "");
        $selected_group_fields = [];
        if (isset($selected_group["group_fields"])) {
            if (is_string($selected_group["group_fields"]) && "" !== trim($selected_group["group_fields"])) {
                $decoded_group_fields = json_decode($selected_group["group_fields"], true);
                if (is_array($decoded_group_fields)) {
                    $selected_group_fields = $decoded_group_fields;
                }
            } elseif (is_array($selected_group["group_fields"])) {
                $selected_group_fields = $selected_group["group_fields"];
            }
        }
        $modal_id =
            "" === $selected_group_key
                ? "modpress-group-modal"
                : "modpress-group-modal-" . sanitize_html_class($selected_group_key);
        $save_form_id =
            "modpress-group-save-form-" .
            ("" === $selected_group_key ? "new" : sanitize_html_class($selected_group_key));
        $delete_form_id =
            "modpress-group-delete-form-" .
            ("" === $selected_group_key ? "new" : sanitize_html_class($selected_group_key));
        $modal_title = "" === $selected_group_key ? __("Add Group", "modpress") : __("Edit Group", "modpress");
        $group_accordion_id = $modal_id . "-group-accordion";
        $group_info_heading_id = $modal_id . "-group-info-heading";
        $group_info_id = $modal_id . "-group-info";
        $group_parent_entry_row_id = $modal_id . "-group-parent-entry-row";
        $group_fields_heading_id = $modal_id . "-group-fields-heading";
        $group_fields_id = $modal_id . "-group-fields";
        $custom_fields_container_id = $modal_id . "-custom-fields-container";
        $custom_fields_accordion_id = $modal_id . "-custom-fields-accordion";
        $custom_field_template_id = $modal_id . "-custom-field-template";
        ?>
		<div class="modal fade" id="<?php echo esc_attr(
      $modal_id,
  ); ?>" tabindex="-1" aria-labelledby="<?php echo esc_attr($modal_id . "-title"); ?>" aria-hidden="true" data-group-key="<?php echo esc_attr($selected_group_key); ?>" data-group-fields="<?php echo esc_attr(wp_json_encode($selected_group_fields)); ?>" data-group-entries="<?php echo esc_attr(wp_json_encode($group_entries)); ?>">
			<div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable" role="document">
				<div class="modal-content" style="overflow-y: scroll;">
					<form method="post" action="<?php echo esc_url(
         admin_url("admin-post.php"),
     ); ?>" id="<?php echo esc_attr($save_form_id); ?>" data-role="group-save-form">
						<input type="hidden" name="action" value="modpress_save_group" />
						<?php wp_nonce_field("modpress_save_group", "modpress_group_nonce"); ?>
						<div class="modal-header">
							<h5 class="modal-title" id="<?php echo esc_attr($modal_id . "-title"); ?>"><?php echo esc_html($modal_title); ?></h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
						</div>
						<div class="modal-body">
							<input type="hidden" name="group_edit_key" value="<?php echo esc_attr($selected_group_key); ?>" />
							<input type="hidden" name="group_id" value="<?php echo esc_attr((string) ($selected_group["id"] ?? 0)); ?>" />
							<div class="accordion" id="<?php echo esc_attr($group_accordion_id); ?>">
								<div class="accordion-item">
									<h2 class="accordion-header" id="<?php echo esc_attr($group_info_heading_id); ?>">
										<button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo esc_attr(
              $group_info_id,
          ); ?>" aria-expanded="true" aria-controls="<?php echo esc_attr($group_info_id); ?>">
											<?php esc_html_e("Group Info", "modpress"); ?>
										</button>
									</h2>
									<div id="<?php echo esc_attr(
             $group_info_id,
         ); ?>" class="accordion-collapse collapse show" aria-labelledby="<?php echo esc_attr($group_info_heading_id); ?>" data-bs-parent="#<?php echo esc_attr($group_accordion_id); ?>">
										<div class="accordion-body">
											<table class="table table-borderless mb-0">
												<tbody>
													<?php $this->render_form_row(
                 "group_name",
                 __("Name", "modpress"),
                 function () use ($group_options, $modal_id) {
                     return FormFieldHelper::text_input("group_name", $group_options["group_name"] ?? "", [
                         "id" => $modal_id . "-group_name",
                         "class" => "w-100",
                     ]);
                 },
                 __("The display name for this group.", "modpress"),
                 __("Use a clear name that editors will recognise immediately.", "modpress"),
             ); ?>
													<?php $this->render_form_row(
                 "group_singular_name",
                 __("Singular Name", "modpress"),
                 function () use ($group_options, $modal_id) {
                     return FormFieldHelper::text_input(
                         "group_singular_name",
                         $group_options["group_singular_name"] ?? "",
                         [
                             "id" => $modal_id . "-group_singular_name",
                             "class" => "w-100",
                         ],
                     );
                 },
                 __("Single-item label for this group.", "modpress"),
                 __("This label is used when the group is shown as a single item.", "modpress"),
             ); ?>
													<?php $this->render_form_row(
                 "group_slug",
                 __("Slug", "modpress"),
                 function () use ($group_options, $modal_id) {
                     return FormFieldHelper::text_input("group_slug", $group_options["group_slug"] ?? "", [
                         "id" => $modal_id . "-group_slug",
                         "class" => "w-100",
                     ]);
                 },
                 __("Unique taxonomy slug.", "modpress"),
                 __("This is automatically created from the name when left blank.", "modpress"),
             ); ?>
													<?php $this->render_form_row(
                 "group_description",
                 __("Description", "modpress"),
                 function () use ($group_options, $modal_id) {
                     return FormFieldHelper::textarea("group_description", $group_options["group_description"] ?? "", [
                         "id" => $modal_id . "-group_description",
                         "rows" => 4,
                         "class" => "w-100",
                     ]);
                 },
                 __("Explain what this group is used for.", "modpress"),
                 __("This text helps editors understand how the taxonomy should be used.", "modpress"),
             ); ?>
													<?php $this->render_form_row(
                 "group_hierarchical",
                 __("Hierarchical", "modpress"),
                 function () use ($group_options, $modal_id) {
                     return FormFieldHelper::switch("group_hierarchical", true, __("Enabled", "modpress"), [
                         "id" => $modal_id . "-group_hierarchical",
                         "checked" => (bool) ($group_options["group_hierarchical"] ?? false),
                     ]);
                 },
                 __("Allow nested entries within this group.", "modpress"),
                 __("Enable this when the group should behave like a parent/child structure.", "modpress"),
             ); ?>
													<?php $this->render_form_row(
                 "group_multiselect",
                 __("Allow Multiple Selections", "modpress"),
                 function () use ($group_options, $modal_id) {
                     return FormFieldHelper::switch("group_multiselect", true, __("Enabled", "modpress"), [
                         "id" => $modal_id . "-group_multiselect",
                         "checked" => (bool) ($group_options["group_multiselect"] ?? false),
                     ]);
                 },
                 __("Allow multiple selections for this group.", "modpress"),
                 __("Enable this when editors should be able to select multiple entries for this group.", "modpress"),
             ); ?>
													<?php $this->render_form_row(
                 "group_parent",
                 __("Parent Group", "modpress"),
                 function () use (
                     $group_parent_options,
                     $group_entries,
                     $selected_group,
                     $modal_id,
                     $group_parent_entry_row_id,
                 ) {
                     $selected_parent_group_value = $selected_group["group_parent"] ?? [];
                     $selected_parent_group_values = array_values(
                         array_filter(array_map("strval", (array) $selected_parent_group_value)),
                     );
                     $parent_group_select = FormFieldHelper::bootstrap_multiselect("group_parent", [
                         "data" => $group_parent_options,
                         "selected" => $selected_parent_group_values,
                         "id" => $modal_id . "-group_parent",
                         "placeholder" => __("Select a parent group", "modpress"),
                     ]);
                     $selected_parent_group_values = array_values(
                         array_filter(array_map("strval", (array) ($selected_group["group_parent"] ?? []))),
                     );
                     $selected_parent_group = !empty($selected_parent_group_values)
                         ? $selected_parent_group_values[0]
                         : "";
                     $selected_parent_entry_values = array_values(
                         array_filter(array_map("strval", (array) ($selected_group["group_parent_entry"] ?? []))),
                     );
                     $parent_entry_data = [];
                     if ("" !== $selected_parent_group && isset($group_entries[$selected_parent_group])) {
                         $parent_entry_data = $group_entries[$selected_parent_group];
                     }
                     $parent_entry_select = FormFieldHelper::bootstrap_multiselect("group_parent_entry", [
                         "data" => $parent_entry_data,
                         "selected" => $selected_parent_entry_values,
                         "id" => $modal_id . "-group_parent_entry",
                         "placeholder" => __("Select a parent entry", "modpress"),
                     ]);

                     return '<div class="d-flex align-items-end flex-wrap gap-3 w-100">' .
                         '<div class="flex-fill min-width-0">' .
                         $parent_group_select .
                         "</div>" .
                         '<div id="' .
                         esc_attr($group_parent_entry_row_id) .
                         '" class="' .
                         ("" === $selected_parent_group ? "d-none " : "") .
                         'flex-fill min-width-0">' .
                         $parent_entry_select .
                         "</div>" .
                         "</div>";
                 },
                 __("Choose a parent taxonomy group if needed.", "modpress"),
                 __("This creates a hierarchy between related taxonomy groups.", "modpress"),
                 null,
                 "modpress-group-parent-row",
             ); ?>
												</tbody>
											</table>
										</div>
									</div>
								</div>
								<div class="accordion-item">
									<h2 class="accordion-header" id="<?php echo esc_attr($group_fields_heading_id); ?>">
										<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo esc_attr(
              $group_fields_id,
          ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr($group_fields_id); ?>">
											<?php esc_html_e("Group Fields", "modpress"); ?>
										</button>
									</h2>
									<div id="<?php echo esc_attr(
             $group_fields_id,
         ); ?>" class="accordion-collapse collapse" aria-labelledby="<?php echo esc_attr($group_fields_heading_id); ?>" data-bs-parent="#<?php echo esc_attr($group_accordion_id); ?>">
										<div class="accordion-body">
											<div class="d-flex justify-content-end mb-3">
												<?php echo FormFieldHelper::button(__("Add Custom Field", "modpress"), [
                "type" => "button",
                "class" => "btn btn-outline-primary btn-sm",
                "data-role" => "add-custom-field",
                "data-custom-field-container" => "#" . esc_attr($custom_fields_container_id),
            ]); ?>
											</div>
											<div id="<?php echo esc_attr($custom_fields_container_id); ?>" class="modpress-custom-fields-container">
												<div class="accordion" id="<?php echo esc_attr($custom_fields_accordion_id); ?>">
													<template id="<?php echo esc_attr($custom_field_template_id); ?>">
														<div class="accordion-item modpress-custom-field-row d-none">
															<input type="hidden" name="custom_field_id[]" value="" />
																					<div class="accordion-header d-flex justify-content-between align-items-center gap-2">
																<button class="accordion-button collapsed flex-grow-1 text-start" type="button" data-bs-toggle="collapse" aria-expanded="false">
																	<span data-custom-field-prefix><?php esc_html_e("Field", "modpress"); ?>:</span>
																	<span class="ms-1" data-custom-field-title><?php esc_html_e("Field", "modpress"); ?></span>
																</button>
																<?php echo FormFieldHelper::button(
                                                                    FAHelper::icon("trash"), 
                                                                    [
                                                                        "type" => "button",
                                                                        "class" => "btn btn-outline-danger btn-sm ms-2 modpress-remove-custom-field",
                                                                        "data-role" => "remove-custom-field",
                                                                        "id" => $modal_id . "-remove-custom-field-button",
                                                                        "style" => "border-radius: 0rem 0.375rem 0.375rem 0rem",
                                                                    ]
                                                                ); ?>
															</div>
															<div class="accordion-collapse collapse" data-bs-parent="#<?php echo esc_attr($custom_fields_accordion_id); ?>">
																<div class="accordion-body">
																	<table class="table table-borderless mb-0">
																		<tbody>
																			<?php $this->render_form_row(
                                                                                "custom_field_label[]",
                                                                                __("Field Label", "modpress"),
                                                                                function () {
                                                                                    return FormFieldHelper::text_input(
                                                                                        "custom_field_label[]", 
                                                                                        "", 
                                                                                        [
                                                                                            "placeholder" => __("Example: Groupe Subtitle", "modpress"),
                                                                                            "class" => "w-100",
                                                                                        ]
                                                                                    );
                                                                                },
                                                                                __("Human-readable label for the field.", "modpress"),
                                                                                __("This will be displayed in the form and table headers.", "modpress"),
                                                                            ); ?>
																			<?php $this->render_form_row(
                                                                                "custom_field_slug[]",
                                                                                __("Field Slug", "modpress"),
                                                                                function () {
                                                                                    return FormFieldHelper::text_input("custom_field_slug[]", "", [
                                                                                        "placeholder" => __("Example: group_subtitle", "modpress"),
                                                                                        "class" => "w-100",
                                                                                    ]);
                                                                                },
                                                                                __("Field slug used for storage and lookup.", "modpress"),
                                                                                __("Keep this safe and consistent with your mod metadata.", "modpress"),
                                                                            ); ?>
                                                                                                                                        <?php $this->render_form_row(
                                                                                    "custom_field_description[]",
                                                                                    __("Field Description", "modpress"),
                                                                                    function () {
                                                                                        return FormFieldHelper::text_input("custom_field_description[]", "", [
                                                                                            "placeholder" => __("Example: The subtitle for the group.", "modpress"),
                                                                                            "class" => "w-100",
                                                                                        ]);
                                                                                    },
                                                                                    __("Description for the field.", "modpress"),
                                                                                    __("This will be displayed as a hint or tooltip in the form.", "modpress"),
                                                                                ); ?>
																			<?php $this->render_form_row(
                                                                                "custom_field_type[]",
                                                                                __("Field Type", "modpress"),
                                                                                function () {
                                                                                    return FormFieldHelper::select(
                                                                                        "custom_field_type[]",
                                                                                        [
                                                                                            "text" => __("Text", "modpress"),
                                                                                            "textarea" => __("Text Area", "modpress"),
                                                                                            "number" => __("Number", "modpress"),
                                                                                            "color" => __("Colour", "modpress"),
                                                                                            "switch" => __("Switch", "modpress"),
                                                                                            "radio" => __("Radio button group", "modpress"),
                                                                                            "select" => __("Select", "modpress"),
                                                                                            "image" => __("Image/icon button", "modpress"),
                                                                                        ],
                                                                                        "text",
                                                                                        [
                                                                                            "class" => "form-select w-100",
                                                                                        ],
                                                                                    );
                                                                                },
                                                                                __("Choose how the field should be entered.", "modpress"),
                                                                                __("Different field types will change the editor experience.", "modpress"),
                                                                            ); ?>
																			<?php $this->render_form_row(
                                                                                "custom_field_type_textarea_rows[]",
                                                                                __("Text Area Rows", "modpress"),
                                                                                function () {
                                                                                    return FormFieldHelper::input("custom_field_type_textarea_rows[]", "", [
                                                                                        "type" => "number",
                                                                                        "min" => 1,
                                                                                        "class" => "w-100",
                                                                                    ]);
                                                                                },
                                                                                __("Text area for the field.", "modpress"),
                                                                                __("Use this for longer text input.", "modpress"),
                                                                                "textarea",
                                                                            ); ?>
																			<?php $this->render_form_row(
                                                                                "custom_field_type_switch[]",
                                                                                __("Switch Default", "modpress"),
                                                                                function () {
                                                                                    return FormFieldHelper::select(
                                                                                        "custom_field_type_switch[]",
                                                                                        [
                                                                                            "true" => __("True/False", "modpress"),
                                                                                            "yes" => __("Yes/No", "modpress"),
                                                                                            "1" => __("1/0", "modpress"),
                                                                                            "custom" => __("Custom", "modpress"),
                                                                                        ],
                                                                                        "true",
                                                                                        [
                                                                                            "class" => "form-select w-100",
                                                                                        ],
                                                                                    );
                                                                                },
                                                                                __("Default value for the switch.", "modpress"),
                                                                                __("Use this for longer text input.", "modpress"),
                                                                                "switch",
                                                                            ); ?>
																			<?php $this->render_form_row(
                                                                                "custom_field_type_switch_custom[]",
                                                                                __("Custom Switch Value", "modpress"),
                                                                                function () {
                                                                                    return FormFieldHelper::input("custom_field_type_switch_custom[]", "", [
                                                                                        "type" => "text",
                                                                                        "class" => "w-100",
                                                                                    ]);
                                                                                },
                                                                                __("Custom value for the switch. separate with comma. e.g. enable, disable", "modpress"),
                                                                                __('Enter the custom values for the switch when "Custom" is selected.', "modpress"),
                                                                                ["switch", "custom"],
                                                                            ); ?>
																			<?php $this->render_form_row(
                                                                                "custom_field_type_color[]",
                                                                                __("Apply colour to entry name", "modpress"),
                                                                                function () {
                                                                                    return FormFieldHelper::switch("custom_field_type_color[]", true, "", [
                                                                                        "checked" => false,
                                                                                    ]);
                                                                                },
                                                                                __(
                                                                                    "Apply colour to the entry name instead of placing the colour in a separate column.",
                                                                                    "modpress",
                                                                                ),
                                                                                __("This will determine if the entry name should have a colour applied.", "modpress"),
                                                                                "color",
                                                                            ); ?>
																			<?php $this->render_form_row(
                                                                                "custom_field_type_radio[]",
                                                                                __("Radio Button Options", "modpress"),
                                                                                function () {
                                                                                    return FunctionsMod::repeatable_option_row("radio");
                                                                                },
                                                                                __("Options for the radio button group.", "modpress"),
                                                                                __("Enter each option using the options repeater.", "modpress"),
                                                                                "radio",
                                                                            ); ?>
																			<?php $this->render_form_row(
                                                                                "custom_field_type_select[]",
                                                                                __("Select Options", "modpress"),
                                                                                function () {
                                                                                    return FunctionsMod::repeatable_option_row("select");
                                                                                },
                                                                                __("Options for the select dropdown.", "modpress"),
                                                                                __("Enter each option using the options repeater.", "modpress"),
                                                                                "select",
                                                                            ); ?>
																			<?php $this->render_form_row(
                                                                                    "custom_field_type_image_type[]",
                                                                                    __("Image Options", "modpress"),
                                                                                    function () use ($fa_icon_picker) {
                                                                                        $choices = [];
                                                                                        $choices[] = FormFieldHelper::switch(
                                                                                            "custom_field_type_image_type_image[]",
                                                                                            "image",
                                                                                            __("Image", "modpress"),
                                                                                            [
                                                                                                "checked" => false,
                                                                                            ],
                                                                                        );
                                                                                        if ($fa_icon_picker) {
                                                                                            $choices[] = FormFieldHelper::switch(
                                                                                                "custom_field_type_image_type_icon[]",
                                                                                                "icon",
                                                                                                __("Icon", "modpress"),
                                                                                                [
                                                                                                    "checked" => false,
                                                                                                ],
                                                                                            );
                                                                                        }
                                                                                        $choices[] = FormFieldHelper::switch(
                                                                                            "custom_field_type_image_type_url[]",
                                                                                            "url",
                                                                                            __("URL", "modpress"),
                                                                                            [
                                                                                                "checked" => false,
                                                                                            ],
                                                                                        );
                                                                                        return implode("", $choices);
                                                                                    },
                                                                                    __("Options for the image field.", "modpress"),
                                                                                    __(
                                                                                        "Image fields in ModPress have the option to choose between Images, Icons and URLs.",
                                                                                        "modpress",
                                                                                    ),
                                                                                    "image",
                                                                                ); ?>
																			<?php $this->render_form_row(
                                                                                "custom_field_show_in_table[]",
                                                                                __("Show In Table", "modpress"),
                                                                                function () {
                                                                                    return FormFieldHelper::switch(
                                                                                        "custom_field_show_in_table[]",
                                                                                        true,
                                                                                        __("Enabled", "modpress"),
                                                                                        [
                                                                                            "checked" => false,
                                                                                        ],
                                                                                    );
                                                                                },
                                                                                __("Display this field in the group table view.", "modpress"),
                                                                                __("Enable this when the field should remain visible in the listing.", "modpress"),
                                                                            ); ?>
																		</tbody>
																	</table>
																</div>
															</div>
														</div>
													</template>
												</div>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</form>
					<div class="modal-footer d-flex justify-content-between align-items-center w-100">
							<?php if (1 !== $group_options["id"]): ?>
								<div class="modpress-group-delete-wrap d-none me-auto">
									<form method="post" action="<?php echo esc_url(
             admin_url("admin-post.php"),
         ); ?>" class="d-inline-block m-0" id="<?php echo esc_attr($delete_form_id); ?>" data-role="group-delete-form">
										<input type="hidden" name="action" value="modpress_delete_group" />
										<input type="hidden" name="group_id" value="<?php echo esc_attr((string) ($group_options["id"] ?? 0)); ?>" />
										<input type="hidden" name="group_edit_key" value="<?php echo esc_attr(
                                            (string) ($group_options["group_key"] ?? ""),
                                        ); ?>" />
										<?php wp_nonce_field("modpress_delete_group", "modpress_group_nonce"); ?>
										<?php echo FormFieldHelper::button(
                                            __("Delete", "modpress"), 
                                            [
                                                "type" => "button",
                                                "class" => "btn btn-outline-danger",
                                                "attributes" => [
                                                    "data-role" => "delete-group",
                                                    "data-bs-toggle" => "modal",
                                                    "data-bs-target" => "#modpress-actions-modal",
                                                    "data-modpress-action" => "delete-group",
                                                    "data-modpress-group-id" => (int) ($group_options["id"] ?? 0),
                                                    "data-modpress-group-key" => (string) ($group_options["group_key"] ?? ""),
                                                    "data-modpress-group-title" => (string) ($group_options["group_name"] ?? ""),
                                                ],
                                            ]
                                        ); ?>
									</form>
								</div>
							<?php endif; ?>
							<div class="d-flex gap-2 align-self-end ms-auto">
								<?php echo FormFieldHelper::button(
                                    __("Cancel", "modpress"), 
                                    [
                                        "type" => "button",
                                        "class" => "btn btn-outline-secondary",
                                        "attributes" => [
                                            "data-bs-dismiss" => "modal",
                                        ],
                                    ]
                                ); ?>
								<?php echo FormFieldHelper::button(
                                    FAHelper::icon("floppy-disk") . " " . __("Save", "modpress"), 
                                    [
                                        "type" => "submit",
                                        "class" => "btn btn-primary",
                                        "raw" => true,
                                        "attributes" => [
                                            "form" => $save_form_id,
                                        ],
                                    ]
                                ); ?>
							</div>
						</div>
				</div>
			</div>
		</div>
		<?php
    }
    /**
     * Render the entry modal used to add or edit a taxonomy item.
     *
     * @param array<int, array<string, mixed>> $taxonomy_tabs Taxonomy tabs for the page.
     * @return void
     */
    private function render_entry_modal(
        array $taxonomy_tabs,
        string $selected_group_key = "",
        $selected_entry = [],
    ): void {
        $selected_group_key = sanitize_key((string) $selected_group_key);

        if (is_object($selected_entry) && isset($selected_entry->term_id)) {
            $selected_entry = [
                "term_id" => (int) ($selected_entry->term_id ?? 0),
                "name" => (string) ($selected_entry->name ?? ""),
                "slug" => (string) ($selected_entry->slug ?? ""),
                "description" => (string) ($selected_entry->description ?? ""),
                "parent" => (int) ($selected_entry->parent ?? 0),
                "taxonomy" => (string) ($selected_entry->taxonomy ?? $selected_group_key),
            ];
        }

        $selected_entry = array_merge(
            [
                "term_id" => 0,
                "name" => "",
                "slug" => "",
                "description" => "",
                "parent" => 0,
                "taxonomy" => $selected_group_key,
            ],
            is_array($selected_entry) ? $selected_entry : [],
        );
        $entry_parent_options = [
            "0" => __("None", "modpress"),
        ];
        $group_field_config = [];
        $default_group_key = "";

        foreach ($taxonomy_tabs as $taxonomy) {
            $taxonomy_key = (string) ($taxonomy["taxonomy"] ?? ($taxonomy["key"] ?? ""));
            if ("" === $taxonomy_key) {
                continue;
            }

            $group_fields = $taxonomy["group_fields"] ?? null;
            if (is_string($group_fields) && "" !== trim($group_fields)) {
                $decoded = json_decode($group_fields, true);
                if (is_array($decoded)) {
                    $group_field_config[$taxonomy_key] = $decoded;
                    if ("" === $default_group_key) {
                        $default_group_key = $taxonomy_key;
                    }
                }
            }
        }
        if ("" === $selected_group_key && "" !== $default_group_key) {
            $selected_group_key = $default_group_key;
        }

        if ("" !== $selected_group_key && taxonomy_exists($selected_group_key)) {
            $parent_terms = get_terms([
                "taxonomy" => $selected_group_key,
                "hide_empty" => false,
            ]);

            if (!is_wp_error($parent_terms) && !empty($parent_terms)) {
                foreach ($parent_terms as $parent_term) {
                    if (
                        (int) ($selected_entry["term_id"] ?? 0) > 0 &&
                        (int) $parent_term->term_id === (int) ($selected_entry["term_id"] ?? 0)
                    ) {
                        continue;
                    }
                    $entry_parent_options[(string) $parent_term->term_id] = $parent_term->name;
                }
            }
        }

        $modal_title =
            (int) ($selected_entry["term_id"] ?? 0) > 0 ? __("Edit Entry", "modpress") : __("Add Entry", "modpress");
        $selected_group_fields = $group_field_config[$selected_group_key] ?? [];
        $entry_field_values = [];
        if ("" !== $selected_group_key && (int) ($selected_entry["term_id"] ?? 0) > 0) {
            foreach ($selected_group_fields as $field) {
                if (!is_array($field)) {
                    continue;
                }
                $field_slug = trim((string) ($field["slug"] ?? ($field["name"] ?? "")));
                if ("" === $field_slug) {
                    continue;
                }
                $entry_field_values[$field_slug] = GroupsManager::get_group_entry(
                    (int) ($selected_entry["term_id"] ?? 0),
                    $selected_group_key,
                    $field_slug,
                    trim((string) ($field["id"] ?? "")),
                );
            }
        }
        ?>
		<?php $modal_suffix = (int) ($selected_entry["term_id"] ?? 0) > 0 ? "-" . (int) ($selected_entry["term_id"] ?? 0) : "-new"; ?>
        <?php $modal_id = "modpress-entry-modal-" . sanitize_html_class( (string) ($selected_group_key ?: $taxonomy_tabs[0]["taxonomy"] ?? ($taxonomy_tabs[0]["key"] ?? "default")),) . $modal_suffix; ?>
		<div class="modal fade" id="<?php echo esc_attr($modal_id); ?>" tabindex="-1" aria-labelledby="<?php echo esc_attr( $modal_id . "-title" ); ?>" aria-hidden="true" data-modpress-static-modal="true">
			<div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable" role="document">
				<div class="modal-content" style="overflow-y: scroll;">
					<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
						<input type="hidden" name="action" value="modpress_save_group_entry" />
						<input type="hidden" name="group_slug" value="<?php echo esc_attr($selected_group_key); ?>" />
						<input type="hidden" name="group_entry_id" value="<?php echo esc_attr( (string) ($selected_entry["term_id"] ?? 0)); ?>" />
						<input type="hidden" name="entry_group_taxonomy" value="<?php echo esc_attr( (string) ($selected_entry["taxonomy"] ?? $selected_group_key)); ?>" />
						<?php wp_nonce_field("modpress_save_group_entry", "modpress_group_entry_nonce"); ?>
						<div class="modal-header">
							<h5 class="modal-title" id="<?php echo esc_attr($modal_id . "-title"); ?>"><?php echo esc_html($modal_title); ?></h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
						</div>
						<div class="modal-body">
							<table class="table table-borderless mb-0">
								<tbody>
									<?php $this->render_form_row(
                                        "entry_name",
                                        __("Name", "modpress"),
                                        function () use ($selected_entry) {
                                            return FormFieldHelper::text_input("entry_name", (string) ($selected_entry["name"] ?? ""), [
                                                "id" => "entry_name",
                                                "class" => "w-100",
                                            ]);
                                        },
                                        __("Display name for the entry.", "modpress"),
                                        __("Use a human-friendly name that is easy to recognise.", "modpress"),
                                    ); ?>
									<?php $this->render_form_row(
                                        "entry_slug",
                                        __("Slug", "modpress"),
                                        function () use ($selected_entry) {
                                            return FormFieldHelper::text_input("entry_slug", (string) ($selected_entry["slug"] ?? ""), [
                                                "id" => "entry_slug",
                                                "class" => "w-100",
                                            ]);
                                        },
                                        __("Unique identifier used internally.", "modpress"),
                                        __("This should be stable and match the taxonomy slug pattern.", "modpress"),
                                    ); ?>
									<?php $this->render_form_row(
                                        "entry_description",
                                        __("Description", "modpress"),
                                        function () use ($selected_entry) {
                                            return FormFieldHelper::textarea(
                                                "entry_description",
                                                (string) ($selected_entry["description"] ?? ""),
                                                [
                                                    "id" => "entry_description",
                                                    "rows" => 4,
                                                    "class" => "w-100",
                                                ],
                                            );
                                        },
                                        __("Optional description for this entry.", "modpress"),
                                        __("Brief descriptions help editors understand what this entry represents.", "modpress"),
                                    ); ?>
									<?php $this->render_form_row(
                                        "entry_parent",
                                        __("Parent", "modpress"),
                                        function () use ($entry_parent_options, $selected_entry) {
                                            return FormFieldHelper::bootstrap_select(
                                                "entry_parent", 
                                                [
                                                    "data" => $entry_parent_options,
                                                    "selected" => (string) ($selected_entry["parent"] ?? "0"),
                                                    "id" => "entry_parent",
                                                ]
                                            );
                                        },
                                        __("Choose a parent entry if required.", "modpress"),
                                        __("This is useful for nested categories or grouped options.", "modpress"),
                                    ); ?>
								<tr class="modpress-entry-custom-fields-row">
									<th scope="row" class="align-top text-nowrap pe-4">
										<label for="modpress-entry-custom-fields">
											<?php esc_html_e("Custom Fields", "modpress"); ?>
										</label>
									</th>
									<td>
										<div class="modpress-entry-custom-fields-container">
											<?php foreach ($selected_group_fields as $field) {
                                                    echo FunctionsMod::render_group_custom_field(
                                                        $field, 
                                                        $entry_field_values, 
                                                        $selected_group_fields
                                                    );
                                            } ?>
										</div>
									</td>
								</tr>
								</tbody>
							</table>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button(__("Cancel", "modpress"), [
           "type" => "button",
           "class" => "btn btn-outline-secondary",
           "attributes" => [
               "data-bs-dismiss" => "modal",
           ],
       ]); ?>
							<?php echo FormFieldHelper::button(FAHelper::icon("floppy-disk") . " " . __("Save", "modpress"), [
           "type" => "submit",
           "class" => "btn btn-primary",
       ]); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
    }
    /**
     * Render the actions modal for a mod group or mod group entry.
     * @return void
     * @since 1.0.0
     */
    private function render_actions_modal(): void {
        ?>
		<div class="modal fade" id="modpress-actions-modal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" data-actions-modal-title><?php esc_html_e("Confirm Action", "modpress"); ?></h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<form id="modpress-actions-form" method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
						<input type="hidden" name="action" value="" />
						<input type="hidden" name="modpress_group_nonce" value="<?php echo esc_attr(
          wp_create_nonce("modpress_delete_group"),
      ); ?>" />
						<input type="hidden" name="modpress_group_entry_nonce" value="<?php echo esc_attr(
          wp_create_nonce("modpress_delete_group_entry"),
      ); ?>" />
						<input type="hidden" name="modpress_mod_group_id" value="0" />
						<input type="hidden" name="modpress_mod_group_entry_id" value="0" />
						<input type="hidden" name="modpress_mod_group_key" value="" />
						<div class="modal-body">
							<h5 data-actions-modal-body><?php esc_html_e("Are you sure you want to continue?", "modpress"); ?></h5>
							<div data-actions-mod-group-entry-confirmation hidden>
								<p>
                                    <?php echo FormFieldHelper::label(
                                        "confirm_delete_mod_group_entries",
                                        __("Do you wish to delete the entries attached to this group?", "modpress"),
                                        [
                                            "id" => "confirm_delete_mod_group_entries",
                                            "description" => __(
                                                "By checking this, you will permanently delete all entries attached to this group.",
                                                "modpress",
                                            ),
                                        ],
                                    ); ?>
                                </p>
								<p>
                                    <?php echo FormFieldHelper::switch(
                                        "confirm_delete_mod_group_entries",
                                        true,
                                        __("Delete group entries", "modpress"),
                                        [
                                            "id" => "confirm_delete_mod_group_entries",
                                            "checked" => true,
                                        ],
                                    ); ?>
                                </p>
							</div>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button(__("Cancel", "modpress"), [
           "type" => "button",
           "class" => "btn btn-outline-secondary",
           "data-bs-dismiss" => "modal",
       ]); ?>
							<?php echo FormFieldHelper::button(__("Delete", "modpress"), [
           "type" => "submit",
           "class" => "btn btn-outline-danger",
           "data-actions-modal-submit" => "",
       ]); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
    }
}
