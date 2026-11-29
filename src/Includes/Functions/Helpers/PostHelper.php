<?php
/**
 * Post identity and ModPress post-type helpers.
 *
 * @package ModPress
 * @subpackage Includes\Functions\Helpers
 * @since 1.0.0
 */

namespace ModPress\Includes\Functions\Helpers;
use ModPress\Includes\Functions\Helpers\QueryHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


final class PostHelper {
	/**
	 * Get the current post object.
	 *
	 * @return \WP_Post|null The current post object or null if not available.
	 * @since 1.0.0
	 */
	public static function current(): ?\WP_Post {
		$query = QueryHelper::current();
		return $query instanceof \WP_Query && $query->post instanceof \WP_Post ? $query->post : null;
	}
	/**
	 * Get the ID of the current post.
	 *
	 * @return int The ID of the current post or 0 if not available.
	 * @since 1.0.0
	 */
	public static function current_id(): int {
		return self::current() ? absint( self::current()->ID ) : 0;
	}
	/**
	 * Get the post type of the current post.
	 *
	 * @return string The post type of the current post or an empty string if not available.
	 * @since 1.0.0
	 */
	public static function current_type(): string {
		return self::current() ? (string) self::current()->post_type : '';
	}

	/**
	 * Get a post object by ID or WP_Post instance.
	 *
	 * @param int|\WP_Post|null $post The post ID, WP_Post instance, or null for the current post.
	 * @return \WP_Post|null The post object or null if not found.
	 * @since 1.0.0
	 */
	public static function get( $post = null ): ?\WP_Post {
		if ( $post instanceof \WP_Post ) {
			return $post;
		}

		if ( is_numeric( $post ) && absint( $post ) > 0 ) {
			$post = get_post( absint( $post ) );
		} elseif ( null === $post ) {
			$post = get_post();
		}

		return $post instanceof \WP_Post ? $post : null;
	}

	/**
	 * Get the ID of a post.
	 *
	 * @param int|\WP_Post|null $post The post ID, WP_Post instance, or null for the current post.
	 * @return int The post ID or 0 if not found.
	 * @since 1.0.0
	 */
	public static function id( $post = null ): int {
		$post = self::get( $post );
		return $post ? absint( $post->ID ) : 0;
	}

	/**
	 * Check if a post is of a specific post type.
	 *
	 * @param int|\WP_Post|null $post The post ID, WP_Post instance, or null for the current post.
	 * @param string $post_type The post type to check.
	 * @return bool True if the post is of the specified post type, false otherwise.
	 * @since 1.0.0
	 */
	public static function is_type( $post, string $post_type ): bool {
		$post = self::get( $post );
		return null !== $post && $post->post_type === $post_type;
	}

	/**
	 * Get the permalink of a post.
	 *
	 * @param int|\WP_Post|null $post The post ID, WP_Post instance, or null for the current post.
	 * @return string The permalink of the post or an empty string if not available.
	 * @since 1.0.0
	 */
	public static function permalink( $post = null ): string {
		$post_id = self::id( $post );
		return $post_id > 0 ? (string) get_permalink( $post_id ) : '';
	}
	/**
	 * Count the number of pages associated with a post.
	 *
	 * @param int $post_id The ID of the post.
	 * @param string $post_type The post type to count.
	 * @param string $meta_key The meta key to filter by.
	 * @param string $meta_value The meta value to filter by.
	 * @return int The number of pages found.
	 * @since 1.0.0
	 */
	public static function count_pages( int $post_id, string $post_type, string $post_status = 'any', string $meta_key = '', string $meta_value = '' ): int {
		if ( $post_id <= 0 ) {
			return 0;
		}
		if( ( '' === $meta_value ) && ( '' !== $meta_key ) ) {
			$meta_value = $post_id;
		}

		$query = QueryHelper::posts( [
			'post_type'      => $post_type,
			'post_status'    => $post_status,
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => false,
			'meta_key'       => $meta_key,
			'meta_value'     => $meta_value,
		] );
		return $query->found_posts;
	}
}