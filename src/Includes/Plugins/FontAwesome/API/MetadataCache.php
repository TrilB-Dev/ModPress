<?php
/**
 * Metadata cache for FontAwesome API.
 *
 * @package ModPress
 * @subpackage Includes\Plugins\FontAwesome\API
 * @since 1.0.0
 */
namespace ModPress\Includes\Plugins\FontAwesome\API;

use ModPress\Includes\Plugins\FontAwesome\Includes\Settings\Settings;

final class MetadataCache {
    /**
     * Generate the cache key for a given context.
     *
     * @param array $context The context for which to generate the cache key.
     * @return string The generated cache key.
     * @since 1.0.0
     */
    private const PREFIX = "modpress_fa_meta_";
    /**
     * Generate the cache key for a given context.
     *
     * @param array $context The context for which to generate the cache key.
     * @return string The generated cache key.
     * @since 1.0.0
     */
    private function key(array $context): string {
        return self::PREFIX . md5(wp_json_encode($context));
    }
    /**
     * Get the cached value for a given context.
     *
     * @param array $context The context for which to get the cached value.
     * @return mixed The cached value or false if not found.
     * @since 1.0.0
     */
    public function get(array $context) {
        return get_transient($this->key($context));
    }
    /**
     * Set the cached value for a given context.
     *
     * @param array $context The context for which to set the cached value.
     * @param array $value The value to cache.
     * @return void
     * @since 1.0.0
     */
    public function set(array $context, array $value): void {
        set_transient($this->key($context), $value, Settings::get_metadata_cache_ttl());
    }
}
