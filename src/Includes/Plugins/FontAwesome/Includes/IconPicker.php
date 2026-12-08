<?php
/**
 * IconPicker class for the FontAwesome plugin.
 *
 * @package ModPress
 * @subpackage Plugins\FontAwesome\Includes
 */
//prettier-ignore
namespace ModPress\Includes\Plugins\FontAwesome\Includes;
use ModPress\Includes\Functions\Helpers\AjaxHelper;
use ModPress\Includes\Functions\Helpers\FormFieldHelper;
use ModPress\Includes\Functions\Helpers\LoaderHelper;
use ModPress\Includes\Functions\Helpers\RequestHelper;
use ModPress\Includes\Plugins\FontAwesome\API\FontAwesomeAPI;

final class IconPicker {
    /**
     * Get the singleton instance of the IconPicker class.
     *
     * @return self Singleton instance of the IconPicker class.
     * @since 1.0.0
     */
    private static ?self $instance = null;
    /**
     * Get the loader helper instance.
     *
     * @return LoaderHelper Loader helper instance.
     * @since 1.0.0
     */
    private LoaderHelper $loader;
    /**
     * Indicates whether the modal is required.
     *
     * @since 1.0.0
     */
    private bool $modal_required = false;
    /**
     * Private constructor to prevent direct instantiation.
     *
     * @since 1.0.0
     */
    private function __construct() {
        $this->loader = new LoaderHelper();
        $this->loader->register_component(
            $this, 
            [
                [
                    "type" => "action",
                    "hook" => "wp_ajax_modpress_fontawesome_search_icons",
                    "callback" => "ajax_search_icons",
                ],
                [
                    "type" => "action",
                    "hook" => "wp_ajax_modpress_fontawesome_get_icon_data",
                    "callback" => "ajax_get_icon_data",
                ],
                [
                    "type" => "action", 
                    "hook" => "admin_footer", 
                    "callback" => "render_shared_modal"
                ],
            ])->run();
    }
    /**
     * Get the singleton instance of the IconPicker class.
     *
     * @return self Singleton instance of the IconPicker class.
     * @since 1.0.0
     */
    public static function get_instance(): self {
        return self::$instance ??= new self();
    }
    /**
     * AJAX handler for searching icons.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_search_icons(): void {
        if (!AjaxHelper::has_valid_nonce("modpress_fontawesome_picker")) {
            AjaxHelper::unauthorized(__("Security check failed.", "modpress"));
        }
        $result = $this->search_icons(
            RequestHelper::text($_POST, "search"),
            RequestHelper::text($_POST, "pack", "classic"),
            RequestHelper::text($_POST, "style", "solid"),
            RequestHelper::integer($_POST, "page", 1),
            RequestHelper::integer($_POST, "per_page", 48),
        );
        AjaxHelper::success($result);
    }
    /**
     * AJAX handler for getting icon data.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_get_icon_data(): void {
        if (!AjaxHelper::has_valid_nonce("modpress_fontawesome_picker")) {
            AjaxHelper::unauthorized(__("Security check failed.", "modpress"));
        }
        $data = $this->get_icon_data(
            RequestHelper::text($_POST, "icon_name"),
            RequestHelper::text($_POST, "pack", "classic"),
            RequestHelper::text($_POST, "style", "solid"),
            RequestHelper::text($_POST, "prefix", ""),
        );
        $data ? AjaxHelper::success($data) : AjaxHelper::error(__("Icon not found.", "modpress"));
    }
    /**
     * Search for icons.
     *
     * @param string $search Search query.
     * @param string $pack Icon pack.
     * @param string $style Icon style.
     * @param int $page Page number.
     * @param int $per_page Number of icons per page.
     * @return array Search results.
     * @since 1.0.0
     */
    public function search_icons($search = "", $pack = "classic", $style = "solid", $page = 1, $per_page = 48): array {
        $result = FontAwesomeAPI::instance()->search(
            (string) $search,
            (string) $pack,
            (string) $style,
            max(1, (int) $page),
            min(50, max(1, (int) $per_page)),
        );
        if (!is_wp_error($result)) {
            return $result;
        }
        $fallback = $this->filter_fallback((string) $search, (string) $pack, (string) $style);
        $total = count($fallback);
        $page = max(1, (int) $page);
        $per_page = min(50, max(1, (int) $per_page));
        return [
            "icons" => array_values(array_slice($fallback, ($page - 1) * $per_page, $per_page)),
            "total" => $total,
            "page" => $page,
            "per_page" => $per_page,
            "total_pages" => (int) ceil($total / $per_page),
            "metadata_mode" => "local-fallback",
            "error" => $result->get_error_message(),
        ];
    }
    /**
     * Get icon data.
     *
     * @param string $name Icon name.
     * @param string $pack Icon pack.
     * @param string $style Icon style.
     * @param string $prefix Icon prefix.
     * @return array|null Icon data or null if not found.
     * @since 1.0.0
     */
    public function get_icon_data($name, $pack = "classic", $style = "solid", $prefix = ""): ?array {
        $name = sanitize_key((string) $name);
        if ("" === $name) {
            return null;
        }
        $prefix = $prefix ?: $this->prefix((string) $pack, (string) $style);
        return [
            "name" => $name,
            "pack" => $pack,
            "style" => $style,
            "prefix" => $prefix,
            "class" => $prefix . " fa-" . $name,
        ];
    }
    /**
     * Render the icon picker.
     *
     * @param string $input_name Name of the input field.
     * @param string $selected_icon Selected icon.
     * @param array $args Additional arguments.
     * @return string HTML output of the icon picker.
     * @since 1.0.0
     */
    public function render_picker($input_name, $selected_icon = "", $args = []): string {
        $this->modal_required = true;
        $args = wp_parse_args($args, [
            "id" => wp_unique_id("modpress-fa-picker-"),
            "input_id" => "",
            "class" => "",
            "button_text" => __("Choose icon", "modpress"),
            "preview_size" => "1.25rem",
        ]);
        if ("" === $args["input_id"]) {
            $args["input_id"] = $args["id"] . "-input";
        }
        $parsed = $this->parse((string) $selected_icon);
        ob_start();
        ?>
            <div class="modpress-fa-picker <?php echo esc_attr($args["class"]); ?>" id="<?php echo esc_attr($args["id"]); ?>">
            <?php echo wp_kses_post(
                FormFieldHelper::input($input_name, $selected_icon, [
                    "type" => "hidden",
                    "id" => $args["input_id"],
                    "class" => "modpress-fa-picker-input",
                ]),
            ); ?>
            <div class="input-group">
                <span class="input-group-text modpress-fa-picker-preview" aria-hidden="true">
                    <?php if ( $parsed ): ?>
                        <i class="<?php echo esc_attr($parsed["class"]); ?>" style="font-size:<?php echo esc_attr( $args["preview_size"], ); ?>"></i>
                    <?php else: ?>
                        <i class="fa-regular fa-square"></i>
                    <?php endif; ?>
                </span>
                <input type="text" class="form-control modpress-fa-picker-display" value="<?php echo esc_attr( $selected_icon,); ?>" readonly aria-label="<?php esc_attr_e("Selected Font Awesome icon", "modpress"); ?>">
                <button type="button" class="btn btn-outline-secondary modpress-fa-picker-open" data-bs-toggle="modal" data-bs-target="#modpress-fa-picker-modal" data-picker-id="<?php echo esc_attr( $args["id"],); ?>">
                    <?php echo esc_html($args["button_text"]); ?>
                </button>
                <?php if ( !empty($args["allow_clear"]) ): ?>
                    <button type="button" class="btn btn-outline-danger modpress-fa-picker-clear" aria-label="<?php esc_attr_e( "Clear selected icon", "modpress",); ?>">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                <?php endif; ?>
                </div>
            </div>
    <?php return ob_get_clean();
    }
    /**
     * Render the shared modal for the icon picker.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_shared_modal(): void {
        if (!$this->modal_required) {
            return;
        } ?>
        <div class="modal fade" id="modpress-fa-picker-modal" tabindex="-1" aria-labelledby="modpress-fa-picker-title" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="modpress-fa-picker-title">
                        <?php esc_html_e( "Choose a Font Awesome icon", "modpress", ); ?>
                    </h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( "Close","modpress",); ?>"></button>
                </div>
                <div class="modal-body">
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        </span>
                        <input type="search" class="form-control modpress-fa-search" placeholder="<?php esc_attr_e( "Search icons...","modpress",); ?>" autocomplete="off">
                        <button type="button" class="btn btn-primary modpress-fa-search-button">
                            <?php esc_html_e( "Search", "modpress" ); ?>
                        </button>
                    </div>
                    <div class="d-flex flex-column flex-lg-row gap-3 justify-content-between align-items-lg-center mt-3">
                        <ul class="nav nav-pills flex-wrap gap-1 modpress-fa-packs" aria-label="<?php esc_attr_e( "Icon family", "modpress",); ?>">
                            <?php foreach (
                                [
                                    "classic" => __("Classic", "modpress"),
                                    "duotone" => __("Duotone", "modpress"),
                                    "sharp" => __("Sharp", "modpress"),
                                    "sharp-duotone" => __("Sharp Duotone", "modpress"),
                                    "brands" => __("Brands", "modpress"),
                                ]
                                as $value => $label
                            ): ?>
                                <li class="nav-item">
                                    <button type="button" class="nav-link<?php echo "classic" === $value ? " active" : ""; ?>" data-pack="<?php echo esc_attr($value); ?>"<?php echo "classic" === $value ? ' aria-current="true"' : ""; ?>>
                                        <?php echo esc_html($label); ?>
                                    </button>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="d-flex gap-2 align-items-center">
                            <label for="modpress-fa-style" class="form-label mb-0">
                                <?php esc_html_e( "Style","modpress",); ?>
                            </label>
                            <select id="modpress-fa-style" class="form-select modpress-fa-style">
                                <option value="solid">
                                    <?php esc_html_e( "Solid", "modpress",); ?>
                                </option>
                                <option value="regular">
                                    <?php esc_html_e( "Regular", "modpress",); ?>
                                </option>
                                <option value="light">
                                    <?php esc_html_e( "Light", "modpress",); ?>
                                </option>
                                <option value="thin">
                                    <?php esc_html_e( "Thin",  "modpress",); ?>
                                </option>
                            </select>
                            <span class="badge text-bg-secondary text-nowrap modpress-fa-count">0</span>
                        </div>
                    </div>
                    <div class="modpress-fa-status mt-3" aria-live="polite">

                    </div>
                    <div class="modpress-fa-results mt-3" role="listbox" aria-label="<?php esc_attr_e( "Font Awesome icons", "modpress",); ?>"></div>
                            <nav class="mt-3 modpress-fa-pagination-wrap d-none" aria-label="<?php esc_attr_e( "Icon search result pages","modpress",); ?>">
                                <ul class="pagination pagination-sm justify-content-center mb-0 modpress-fa-pagination"></ul>
                            </nav>
                    </div>
                    <div class="modal-footer">
                        <div class="me-auto d-flex align-items-center gap-2 modpress-fa-selection">
                            <span class="modpress-fa-selection-preview"></span>
                            <span class="modpress-fa-selection-text text-body-secondary">
                                <?php esc_html_e( "No icon selected","modpress",); ?>
                            </span>
                        </div>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <?php esc_html_e( "Cancel","modpress",); ?>
                        </button>
                        <button type="button" class="btn btn-primary modpress-fa-select" disabled>
                            <?php esc_html_e("Select icon","modpress",); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    <?php
    }
    /**
     * Parse an icon class string into its components.
     *
     * @param string $value Icon class string.
     * @return array|null Parsed icon data or null if invalid.
     * @since 1.0.0
     */
    private function parse(string $value): ?array {
        if (preg_match('/^(fa[a-z0-9-]+)\s+fa-([a-z0-9-]+)$/', $value, $m)) {
            return ["prefix" => $m[1], "name" => $m[2], "class" => $value];
        }
        return null;
    }
    /**
     * Get the prefix for a given icon pack and style.
     *
     * @param string $pack Icon pack.
     * @param string $style Icon style.
     * @return string Icon prefix.
     * @since 1.0.0
     */
    private function prefix(string $pack, string $style): string {
        $map = [
            "classic" => ["solid" => "fas", "regular" => "far", "light" => "fal", "thin" => "fat"],
            "duotone" => ["solid" => "fad", "regular" => "fadr", "light" => "fadl", "thin" => "fadt"],
            "sharp" => ["solid" => "fass", "regular" => "fasr", "light" => "fasl", "thin" => "fast"],
            "sharp-duotone" => ["solid" => "fasd", "regular" => "fasdr", "light" => "fasdl", "thin" => "fasdt"],
            "brands" => ["solid" => "fab", "brands" => "fab"],
        ];
        return $map[$pack][$style] ?? "fas";
    }
    /**
     * Get the default icon catalog.
     *
     * @return array Default icon catalog.
     * @since 1.0.0
     */
    public static function get_default_icon_catalog(): array {
        $names = [
            "address-book",
            "bell",
            "bookmark",
            "calendar",
            "camera",
            "check",
            "circle-info",
            "clock",
            "cloud",
            "code",
            "comment",
            "database",
            "discord",
            "download",
            "envelope",
            "facebook",
            "file",
            "folder",
            "gear",
            "github",
            "globe",
            "heart",
            "house",
            "image",
            "instagram",
            "key",
            "link",
            "linkedin",
            "lock",
            "magnifying-glass",
            "music",
            "pen",
            "phone",
            "play",
            "plus",
            "save",
            "server",
            "shield",
            "star",
            "tag",
            "trash",
            "trophy",
            "upload",
            "user",
            "users",
            "wordpress",
            "xmark",
            "youtube",
        ];
        return array_map(
            static fn($n) => ["name" => $n, "label" => ucwords(str_replace("-", " ", $n)), "search_terms" => [$n]],
            $names,
        );
    }
    /**
     * Filter the default icon catalog based on search query, pack, and style.
     *
     * @param string $search Search query.
     * @param string $pack Icon pack.
     * @param string $style Icon style.
     * @return array Filtered icons.
     * @since 1.0.0
     */
    private function filter_fallback(string $search, string $pack, string $style): array {
        $prefix = $this->prefix($pack, $style);
        $out = [];
        foreach (self::get_default_icon_catalog() as $icon) {
            if ("" !== $search && false === stripos($icon["name"] . " " . $icon["label"], $search)) {
                continue;
            }
            $icon["prefix"] = $prefix;
            $icon["class"] = $prefix . " fa-" . $icon["name"];
            $icon["pack"] = $pack;
            $icon["style"] = $style;
            $out[] = $icon;
        }
        return $out;
    }
}
