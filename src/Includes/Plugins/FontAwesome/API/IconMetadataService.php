<?php
/**
 * Icon metadata service for FontAwesome API.
 *
 * @package ModPress
 * @subpackage Includes\Plugins\FontAwesome\API
 * @since 1.0.0
 */
namespace ModPress\Includes\Plugins\FontAwesome\API;
use ModPress\Includes\Plugins\FontAwesome\Includes\Settings\Settings;

final class IconMetadataService {
    /**
     * Icon metadata service for FontAwesome API.
     *
     * @since 1.0.0
     */
    private GraphQLClient $client;
    /**
     * Metadata cache for storing icon metadata.
     *
     * @since 1.0.0
     */
    private MetadataCache $cache;
    /**
     * Constructor for the icon metadata service.
     *
     * @param GraphQLClient|null $client The GraphQL client.
     * @param MetadataCache|null $cache The metadata cache.
     * @since 1.0.0
     */
    public function __construct(?GraphQLClient $client = null, ?MetadataCache $cache = null) {
        $this->client = $client ?? new GraphQLClient();
        $this->cache = $cache ?? new MetadataCache();
    }
    /**
     * Search for icons using the FontAwesome API.
     *
     * @param string $search The search query.
     * @param string $pack The icon pack.
     * @param string $style The icon style.
     * @param int $page The page number.
     * @param int $per_page The number of icons per page.
     * @return array|WP_Error The search results or WP_Error on failure.
     * @since 1.0.0
     */
    public function search(
        string $search = "",
        string $pack = "classic",
        string $style = "solid",
        int $page = 1,
        int $per_page = 48,
    ) {
        $page = max(1, $page);
        $per_page = min(50, max(1, $per_page));
        if ("brands" === $pack) {
            $family = "classic";
            $style = "brands";
        } else {
            $family = $pack;
        }
        $context = [
            "source" => Settings::get_type(),
            "version" => Settings::get_api_version(),
            "kit" => Settings::get_kit_id(),
            "search" => $search,
            "family" => $family,
            "style" => $style,
            "page" => $page,
            "per_page" => $per_page,
        ];
        $cached = $this->cache->get($context);
        if (is_array($cached)) {
            return $cached;
        }
        $result =
            "kit" === Settings::get_type() && "" !== Settings::get_kit_id() && "" !== Settings::get_api_token()
                ? $this->kit($search, $family, $style, $page, $per_page)
                : $this->free($search, $family, $style, $page, $per_page);
        if (!is_wp_error($result)) {
            $this->cache->set($context, $result);
        }
        return $result;
    }
    /**
     * Free icon search using the FontAwesome API.
     *
     * @param string $search The search query.
     * @param string $family The icon family.
     * @param string $style The icon style.
     * @param int $page The page number.
     * @param int $size The number of icons per page.
     * @return array|WP_Error The search results or WP_Error on failure.
     * @since 1.0.0
     */
    private function free(string $search, string $family, string $style, int $page, int $size) {
        $query = <<<'GQL'
        query Icons($version:String!,$query:String!,$page:Int!,$size:Int!){searchPaginated(version:$version,query:$query,page:$page,pageSize:$size){page pageSize totalIconCount totalPageCount icons{id label unicodeHex aliases{names} familyStylesByLicense{free{family style prefix shorthand}}}}}
        GQL;
        $data = $this->client->query($query, [
            "version" => Settings::get_api_version(),
            "query" => $search,
            "page" => $page,
            "size" => $size,
        ]);
        if (is_wp_error($data)) {
            return $data;
        }
        return $this->normalise($data["searchPaginated"] ?? [], $family, $style, "public-free");
    }
    /**
     * Kit icon search using the FontAwesome API.
     *
     * @param string $search The search query.
     * @param string $family The icon family.
     * @param string $style The icon style.
     * @param int $page The page number.
     * @param int $size The number of icons per page.
     * @return array|WP_Error The search results or WP_Error on failure.
     * @since 1.0.0
     */
    private function kit(string $search, string $family, string $style, int $page, int $size) {
        $query = <<<'GQL'
        query Kit($token:String!,$query:String!,$page:Int!,$size:Int!){me{kit(token:$token){searchKit(query:$query,page:$page,pageSize:$size,searchMode:OFFICIAL){page pageSize totalIconCount totalPageCount icons{__typename ... on IconWithVariants{name label unicodeHex variants{familyStyle{family style prefix shorthand}}}}}}}}
        GQL;
        $data = $this->client->query(
            $query,
            ["token" => Settings::get_kit_id(), "query" => $search, "page" => $page, "size" => $size],
            true,
        );
        if (is_wp_error($data)) {
            return $data;
        }
        $payload = $data["me"]["kit"]["searchKit"] ?? [];
        $out = [];
        foreach ((array) ($payload["icons"] ?? []) as $icon) {
            foreach ((array) ($icon["variants"] ?? []) as $entry) {
                $v = $entry["familyStyle"] ?? [];
                if (($v["family"] ?? "") === $family && ($v["style"] ?? "") === $style) {
                    $out[] = $this->icon($icon["name"], $icon["label"], $icon["unicodeHex"], $v);
                }
            }
        }
        return $this->page($out, $payload, "authenticated-kit");
    }
    /**
     * Normalise icon metadata from the FontAwesome API.
     *
     * @param array $payload The API response payload.
     * @param string $family The icon family.
     * @param string $style The icon style.
     * @param string $mode The metadata mode.
     * @return array The normalised icon metadata.
     * @since 1.0.0
     */
    private function normalise(array $payload, string $family, string $style, string $mode): array {
        $out = [];
        foreach ((array) ($payload["icons"] ?? []) as $icon) {
            foreach ((array) ($icon["familyStylesByLicense"]["free"] ?? []) as $v) {
                if (($v["family"] ?? "") === $family && ($v["style"] ?? "") === $style) {
                    $out[] = $this->icon(
                        $icon["id"],
                        $icon["label"],
                        $icon["unicodeHex"],
                        $v,
                        (array) ($icon["aliases"]["names"] ?? []),
                    );
                }
            }
        }
        return $this->page($out, $payload, $mode);
    }
    /**
     * Format icon metadata.
     *
     * @param string $name The icon name.
     * @param string $label The icon label.
     * @param string $unicode The icon unicode.
     * @param array $v The variant information.
     * @param array $aliases The icon aliases.
     * @return array The formatted icon metadata.
     * @since 1.0.0
     */
    private function icon(string $name, string $label, string $unicode, array $v, array $aliases = []): array {
        $prefix = (string) ($v["prefix"] ?? "fas");
        return [
            "name" => $name,
            "label" => $label,
            "unicode" => $unicode,
            "pack" => (string) ($v["family"] ?? "classic"),
            "style" => (string) ($v["style"] ?? "solid"),
            "prefix" => $prefix,
            "class" => $prefix . " fa-" . $name,
            "search_terms" => array_values(array_unique(array_merge([$name, $label], $aliases))),
        ];
    }
    /**
     * Format the paginated response for icon metadata.
     *
     * @param array $icons The list of icons.
     * @param array $payload The API response payload.
     * @param string $mode The metadata mode.
     * @return array The formatted paginated response.
     * @since 1.0.0
     */
    private function page(array $icons, array $payload, string $mode): array {
        return [
            "icons" => array_values($icons),
            "total" => absint($payload["totalIconCount"] ?? count($icons)),
            "page" => absint($payload["page"] ?? 1),
            "per_page" => absint($payload["pageSize"] ?? count($icons)),
            "total_pages" => absint($payload["totalPageCount"] ?? 1),
            "metadata_mode" => $mode,
        ];
    }
}
