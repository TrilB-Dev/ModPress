<?php
/**
 * Core changelog management service.
 *
 * @package ModPress
 * @subpackage Includes\ModManagement
 * @since 1.0.0
 */
//prettier-ignore
namespace ModPress\Includes\ModManagement;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ChangeLogManager {
	/**
	 * Entity mod
	 * 
	 * @since 1.0.0
	 */
	public const ENTITY_MOD = 'changelog_mod';
	/**
	 * Entity file
	 * 
	 * @since 1.0.0
	 */
	public const ENTITY_FILE = 'changelog_file';
	/**
	 * Entity version
	 * 
	 * @since 1.0.0
	 */
	public const ENTITY_VERSION = 'changelog_version';
	/**
	 * Get Posts
	 * Retrieve posts based on the provided arguments.
	 * 
	 * @param array $args Arguments for retrieving posts.
	 * @return array Array of posts.
	 * @since 1.0.0
	 */
	private function get_posts( array $args ): array {
		if ( ! function_exists( 'get_posts' ) ) {
			return array();
		}
		$posts = get_posts( $args );
		return is_array( $posts ) ? $posts : array();
	}

	/**
	 * Get Post ID from Result
	 * 
	 * @param mixed $result The result to extract the post ID from.
	 * @return int The post ID.
	 * @since 1.0.0
	 */
	private function post_id_from_result( $result ): int {
		if ( $result instanceof \WP_Post ) {
			return absint( $result->ID );
		}
		if ( is_object( $result ) ) {
			return absint( $result->ID ?? 0 );
		}
		return absint( $result );
	}
	/**
	 * Ensure Mod Changelog
	 * 
	 * @param int $mod_id The mod ID.
	 * @param string $mod_title The mod title.
	 * @param string $mod_slug The mod slug.
	 * @return int The changelog post ID.
	 * @since 1.0.0
	 */
	public function ensure_mod_changelog( int $mod_id, string $mod_title, string $mod_slug ): int {
		if ( $mod_id <= 0 ) {
			return 0;
		}

		$parents = $this->get_posts( array(
			'post_type'      => 'modpress_changelog',
			'post_status'    => 'any',
			'post_parent'    => 0,
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_mp_mod_id',
			'meta_value'     => $mod_id,
		) );

		$changelog_id = 0;
		foreach ( $parents as $parent ) {
			$changelog_id = $this->post_id_from_result( $parent );
			if ( $changelog_id > 0 ) {
				break;
			}
		}

		$post_args = array(
			'post_title'   => $mod_title,
			'post_name'    => sanitize_title( $mod_slug ),
			'post_status'  => 'publish',
			'post_type'    => 'modpress_changelog',
			'post_parent'  => 0,
		);
		if ( $changelog_id > 0 ) {
			$post_args['ID'] = $changelog_id;
		}

		$changelog_id = wp_insert_post( $post_args, true );
		if ( is_wp_error( $changelog_id ) || absint( $changelog_id ) <= 0 ) {
			return 0;
		}

		$changelog_id = absint( $changelog_id );
		update_post_meta( $changelog_id, '_mp_mod_id', $mod_id );
		update_post_meta( $changelog_id, '_mp_entity_type', self::ENTITY_MOD );
		return $changelog_id;
	}
	/**
	 * Get Mod Hierarchy
	 * 
	 * @param int $mod_id The mod ID.
	 * @return array The mod hierarchy including parent and files.
	 * @since 1.0.0
	 */
	public function get_mod_hierarchy( int $mod_id ): array {
		if ( $mod_id <= 0 ) {
			return array(
				'mod_id' => $mod_id,
				'parent' => null,
				'files' => array(),
			);
		}

		$parents = $this->get_posts( array(
			'post_type'      => 'modpress_changelog',
			'post_status'    => 'any',
			'post_parent'    => 0,
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_mp_mod_id',
			'meta_value'     => $mod_id,
		) );
		$parent_id = 0;
		foreach ( $parents as $parent ) {
			$parent_id = $this->post_id_from_result( $parent );
			if ( $parent_id > 0 ) {
				break;
			}
		}
		if ( $parent_id <= 0 ) {
			return array(
				'mod_id' => $mod_id,
				'parent' => null,
				'files' => array(),
			);
		}

		$parent_post = get_post( $parent_id );
		$files_output = array();
		$file_posts = $this->get_posts( array(
			'post_type'      => 'modpress_changelog',
			'post_status'    => 'any',
			'post_parent'    => $parent_id,
			'posts_per_page' => -1,
			'fields'         => 'ids',
		) );
		foreach ( $file_posts as $file_post ) {
			$file_id = $this->post_id_from_result( $file_post );
			$file_post_object = get_post( $file_id );
			if ( ! $file_post_object instanceof \WP_Post ) {
				continue;
			}
			$entity_type = (string) get_post_meta( $file_id, '_mp_entity_type', true );
			$logical_file_id = absint( get_post_meta( $file_id, '_mp_logical_file_id', true ) );
			if ( self::ENTITY_FILE !== $entity_type && $logical_file_id <= 0 ) {
				continue;
			}
			if ( '' === $entity_type ) {
				update_post_meta( $file_id, '_mp_entity_type', self::ENTITY_FILE );
			}

			$version_output = array();
			$version_posts = $this->get_posts( array(
				'post_type'      => 'modpress_changelog',
				'post_status'    => 'any',
				'post_parent'    => $file_id,
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
			) );
			foreach ( $version_posts as $version_post ) {
				$version_id = $this->post_id_from_result( $version_post );
				$version_post_object = get_post( $version_id );
				if ( ! $version_post_object instanceof \WP_Post ) {
					continue;
				}
				$version_entity_type = (string) get_post_meta( $version_id, '_mp_entity_type', true );
				$version_value = (string) get_post_meta( $version_id, '_mp_file_version', true );
				$file_version_id = absint( get_post_meta( $version_id, '_mp_file_version_id', true ) );
				if ( self::ENTITY_VERSION !== $version_entity_type && '' === trim( $version_value ) && $file_version_id <= 0 ) {
					continue;
				}
				if ( '' === $version_entity_type ) {
					update_post_meta( $version_id, '_mp_entity_type', self::ENTITY_VERSION );
				}
				$version_output[] = array(
					'post_id' => $version_id,
					'file_version_id' => $file_version_id,
					'attached' => (bool) get_post_meta( $version_id, '_mp_attached_to_file_version', true ),
					'version' => (string) get_post_meta( $version_id, '_mp_file_version', true ),
					'description' => $version_post_object->post_content,
					'changes' => (array) get_post_meta( $version_id, '_mp_changes', true ),
				);
			}

			$files_output[] = array(
				'post_id' => $file_id,
				'logical_file_id' => absint( get_post_meta( $file_id, '_mp_logical_file_id', true ) ),
				'name' => $file_post_object->post_title,
				'versions' => $version_output,
			);
		}

		return array(
			'mod_id' => $mod_id,
			'parent' => $parent_post instanceof \WP_Post
				? array(
					'post_id' => $parent_id,
					'title' => $parent_post->post_title,
				)
				: null,
			'files' => $files_output,
		);
	}
	/**
	 * Sync from File Payload
	 * 
	 * @param int $mod_id The mod ID.
	 * @param array $raw_files The raw file payload.
	 * @return bool True on success, false on failure.
	 * @since 1.0.0
	 */
	public function sync_from_file_payload( int $mod_id, array $raw_files ): bool {
		$mod = get_post( $mod_id );
		if ( ! $mod instanceof \WP_Post ) {
			return false;
		}
		$parent_id = $this->ensure_mod_changelog( $mod_id, $mod->post_title, $mod->post_name );
		if ( $parent_id <= 0 ) {
			return false;
		}

		$submitted_file_ids = array();
		foreach ( array_values( $raw_files ) as $raw_file ) {
			if ( ! is_array( $raw_file ) ) {
				continue;
			}
			$name = sanitize_text_field( wp_unslash( (string) ( $raw_file['name'] ?? '' ) ) );
			$logical_file_id = absint( $raw_file['post_id'] ?? 0 );
			if ( '' === $name || $logical_file_id <= 0 ) {
				continue;
			}

			$file_id = 0;
			$matches = $this->get_posts( array(
				'post_type'      => 'modpress_changelog',
				'post_status'    => 'any',
				'post_parent'    => $parent_id,
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_mp_logical_file_id',
				'meta_value'     => $logical_file_id,
			) );
			foreach ( $matches as $match ) {
				$file_id = $this->post_id_from_result( $match );
				if ( $file_id > 0 ) {
					break;
				}
			}

			$post_args = array(
				'post_title'  => $name,
				'post_name'   => sanitize_title( $name ),
				'post_status' => 'publish',
				'post_type'   => 'modpress_changelog',
				'post_parent' => $parent_id,
			);
			if ( $file_id > 0 ) {
				$post_args['ID'] = $file_id;
			}
			$file_id = wp_insert_post( $post_args, true );
			if ( is_wp_error( $file_id ) || absint( $file_id ) <= 0 ) {
				continue;
			}
			$file_id = absint( $file_id );
			$submitted_file_ids[] = $file_id;
			update_post_meta( $file_id, '_mp_mod_id', $mod_id );
			update_post_meta( $file_id, '_mp_entity_type', self::ENTITY_FILE );
			update_post_meta( $file_id, '_mp_logical_file_id', $logical_file_id );

			$submitted_version_ids = array();
			$raw_versions = $raw_file['versions'] ?? array();
			foreach ( (array) $raw_versions as $raw_version ) {
				if ( ! is_array( $raw_version ) ) {
					continue;
				}
				$file_version_id = absint( $raw_version['post_id'] ?? 0 );
				$version = sanitize_text_field( wp_unslash( (string) ( $raw_version['version'] ?? '' ) ) );
				if ( $file_version_id <= 0 || '' === $version ) {
					continue;
				}

				$version_id = 0;
				$matches = $this->get_posts( array(
					'post_type'      => 'modpress_changelog',
					'post_status'    => 'any',
					'post_parent'    => $file_id,
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'meta_key'       => '_mp_file_version_id',
					'meta_value'     => $file_version_id,
				) );
				foreach ( $matches as $match ) {
					$version_id = $this->post_id_from_result( $match );
					if ( $version_id > 0 ) {
						break;
					}
				}

				$version_args = array(
					'post_title'  => $version,
					'post_name'   => sanitize_title( $name . '-' . $version ),
					'post_status' => 'publish',
					'post_type'   => 'modpress_changelog',
					'post_parent' => $file_id,
				);
				if ( $version_id > 0 ) {
					$version_args['ID'] = $version_id;
				}
				$version_id = wp_insert_post( $version_args, true );
				if ( is_wp_error( $version_id ) || absint( $version_id ) <= 0 ) {
					continue;
				}
				$version_id = absint( $version_id );
				$submitted_version_ids[] = $version_id;
				update_post_meta( $version_id, '_mp_mod_id', $mod_id );
				update_post_meta( $version_id, '_mp_entity_type', self::ENTITY_VERSION );
				update_post_meta( $version_id, '_mp_logical_file_id', $logical_file_id );
				update_post_meta( $version_id, '_mp_file_version_id', $file_version_id );
				update_post_meta( $version_id, '_mp_attached_to_file_version', true );
				update_post_meta( $version_id, '_mp_file_version', $version );
			}

			$existing_versions = $this->get_posts( array(
				'post_type'      => 'modpress_changelog',
				'post_status'    => 'any',
				'post_parent'    => $file_id,
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => '_mp_attached_to_file_version',
				'meta_value'     => true,
			) );
			foreach ( $existing_versions as $existing_version ) {
				$existing_id = $this->post_id_from_result( $existing_version );
				if ( $existing_id > 0 && ! in_array( $existing_id, $submitted_version_ids, true ) ) {
					wp_delete_post( $existing_id, true );
				}
			}
		}

		$existing_files = $this->get_posts( array(
			'post_type'      => 'modpress_changelog',
			'post_status'    => 'any',
			'post_parent'    => $parent_id,
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_mp_entity_type',
			'meta_value'     => self::ENTITY_FILE,
		) );
		foreach ( $existing_files as $existing_file ) {
			$existing_id = $this->post_id_from_result( $existing_file );
			if ( $existing_id > 0 && ! in_array( $existing_id, $submitted_file_ids, true ) ) {
				$this->delete_file( $existing_id );
			}
		}
		return true;
	}
	/**
	 * Sync Hierarchy
	 * 
	 * @param int $mod_id The mod ID.
	 * @param array $raw_files The raw file payload.
	 * @param array $deleted_file_ids The IDs of files to delete.
	 * @param array $deleted_version_ids The IDs of versions to delete.
	 * @return bool True on success, false on failure.
	 * @since 1.0.0
	 */
	public function sync_hierarchy( int $mod_id, array $raw_files, array $deleted_file_ids = [], array $deleted_version_ids = [] ): bool {
		$mod = get_post( $mod_id );
		if ( ! $mod instanceof \WP_Post ) {
			return false;
		}
		$parent_id = $this->ensure_mod_changelog( $mod_id, $mod->post_title, $mod->post_name );
		if ( $parent_id <= 0 ) {
			return false;
		}

		$deleted_file_ids = array_values(array_unique(array_filter(array_map('absint', $deleted_file_ids))));
		$deleted_version_ids = array_values(array_unique(array_filter(array_map('absint', $deleted_version_ids))));

		foreach ( $deleted_file_ids as $file_id ) {
			$this->delete_file( $file_id );
		}

		foreach ( $deleted_version_ids as $version_id ) {
			$this->delete_version( $version_id );
		}

		$submitted_file_ids = array();
		foreach ( array_values( $raw_files ) as $raw_file ) {
			if ( ! is_array( $raw_file ) ) {
				continue;
			}

			$name = sanitize_text_field( wp_unslash( (string) ( $raw_file['name'] ?? '' ) ) );
			$logical_file_id = absint( $raw_file['logical_file_id'] ?? $raw_file['post_id'] ?? 0 );
			$file_id = absint( $raw_file['post_id'] ?? 0 );
			if ( $file_id <= 0 || in_array( $file_id, $deleted_file_ids, true ) ) {
				$matches = $this->get_posts( array(
					'post_type'      => 'modpress_changelog',
					'post_status'    => 'any',
					'post_parent'    => $parent_id,
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'meta_key'       => '_mp_logical_file_id',
					'meta_value'     => $logical_file_id,
				) );
				foreach ( $matches as $match ) {
					$file_id = $this->post_id_from_result( $match );
					if ( $file_id > 0 ) {
						break;
					}
				}
			}
			if ( '' === $name && $file_id > 0 ) {
				$existing_file = get_post( $file_id );
				if ( $existing_file instanceof \WP_Post ) {
					$name = sanitize_text_field( $existing_file->post_title );
				}
			}
			if ( '' === $name ) {
				continue;
			}

			$file_args = array(
				'post_title'  => $name,
				'post_name'   => sanitize_title( $name ),
				'post_status' => 'publish',
				'post_type'   => 'modpress_changelog',
				'post_parent' => $parent_id,
			);
			if ( $file_id > 0 ) {
				$file_args['ID'] = $file_id;
			}
			$file_id = wp_insert_post( $file_args, true );
			if ( is_wp_error( $file_id ) || absint( $file_id ) <= 0 ) {
				continue;
			}
			$file_id = absint( $file_id );
			$submitted_file_ids[] = $file_id;
			update_post_meta( $file_id, '_mp_mod_id', $mod_id );
			update_post_meta( $file_id, '_mp_entity_type', self::ENTITY_FILE );
			if ( $logical_file_id > 0 ) {
				update_post_meta( $file_id, '_mp_logical_file_id', $logical_file_id );
			}

			$submitted_version_ids = array();
			foreach ( (array) ( $raw_file['versions'] ?? array() ) as $raw_version ) {
				if ( ! is_array( $raw_version ) ) {
					continue;
				}
				$version = sanitize_text_field( wp_unslash( (string) ( $raw_version['version'] ?? '' ) ) );
				if ( '' === $version ) {
					continue;
				}

				$attached = (bool) ( $raw_version['attached'] ?? false );
				$file_version_id = absint( $raw_version['file_version_id'] ?? $raw_version['file_post_id'] ?? 0 );
				$version_id = absint( $raw_version['post_id'] ?? 0 );

				if ( $attached && $file_version_id > 0 ) {
					$matches = $this->get_posts( array(
						'post_type'      => 'modpress_changelog',
						'post_status'    => 'any',
						'post_parent'    => $file_id,
						'posts_per_page' => 1,
						'fields'         => 'ids',
						'meta_key'       => '_mp_file_version_id',
						'meta_value'     => $file_version_id,
					) );
					foreach ( $matches as $match ) {
						$version_id = $this->post_id_from_result( $match );
						if ( $version_id > 0 ) {
							break;
						}
					}
				}

				if ( $attached
					&& $version_id > 0
					&& in_array( $version_id, $deleted_version_ids, true ) ) {
					continue;
				}

				$description = sanitize_textarea_field( wp_unslash( (string) ( $raw_version['description'] ?? '' ) ) );
				$changes = is_array( $raw_version['changes'] ?? null )
					? $raw_version['changes']
					: array();

				$version_args = array(
					'post_title'   => $version,
					'post_name'    => sanitize_title( $name . '-' . $version ),
					'post_content' => $description,
					'post_status'  => 'publish',
					'post_type'    => 'modpress_changelog',
					'post_parent'  => $file_id,
				);
				if ( $version_id > 0 ) {
					$version_args['ID'] = $version_id;
				}
				$version_id = wp_insert_post( $version_args, true );
				if ( is_wp_error( $version_id ) || absint( $version_id ) <= 0 ) {
					continue;
				}
				$version_id = absint( $version_id );
				$submitted_version_ids[] = $version_id;
				update_post_meta( $version_id, '_mp_mod_id', $mod_id );
				update_post_meta( $version_id, '_mp_entity_type', self::ENTITY_VERSION );
				update_post_meta( $version_id, '_mp_logical_file_id', $logical_file_id );
				update_post_meta( $version_id, '_mp_file_version', $version );
				update_post_meta( $version_id, '_mp_changes', $changes );
				update_post_meta( $version_id, '_mp_attached_to_file_version', $attached );
				if ( $attached && $file_version_id > 0 ) {
					update_post_meta( $version_id, '_mp_file_version_id', $file_version_id );
				}
				$category_ids = array();
				foreach ( (array) $changes as $change ) {
					if ( ! is_array( $change ) ) {
						continue;
					}
					$type = absint( $change['type'] ?? 0 );
					if ( $type > 0 ) {
						$category_ids[] = $type;
					}
				}
				if ( taxonomy_exists( 'modpress_changelog_category' ) && function_exists( 'wp_set_object_terms' ) ) {
					wp_set_object_terms( $version_id, array_values( array_unique( $category_ids ) ), 'modpress_changelog_category', false );
				}
			}

			$existing_versions = $this->get_posts( array(
				'post_type'      => 'modpress_changelog',
				'post_status'    => 'any',
				'post_parent'    => $file_id,
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => '_mp_entity_type',
				'meta_value'     => self::ENTITY_VERSION,
			) );
			foreach ( $existing_versions as $existing_version ) {
				$existing_id = $this->post_id_from_result( $existing_version );
				if ( $existing_id <= 0
					|| in_array( $existing_id, $submitted_version_ids, true )
					|| in_array( $existing_id, $deleted_version_ids, true ) ) {
					continue;
				}
				if ( (bool) get_post_meta( $existing_id, '_mp_attached_to_file_version', true ) ) {
					continue;
				}
				wp_delete_post( $existing_id, true );
			}
		}

		$existing_files = $this->get_posts( array(
			'post_type'      => 'modpress_changelog',
			'post_status'    => 'any',
			'post_parent'    => $parent_id,
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_mp_entity_type',
			'meta_value'     => self::ENTITY_FILE,
		) );
		foreach ( $existing_files as $existing_file ) {
			$existing_id = $this->post_id_from_result( $existing_file );
			if ( $existing_id > 0
				&& ! in_array( $existing_id, $submitted_file_ids, true )
				&& ! in_array( $existing_id, $deleted_file_ids, true ) ) {
				$this->delete_file( $existing_id );
			}
		}

		return true;
	}
	/**
	 * Delete File
	 * 
	 * @param int $file_id The file ID.
	 * @return bool True on success, false on failure.
	 * @since 1.0.0
	 */
	public function delete_file( int $file_id ): bool {
		$file = get_post( $file_id );
		if ( ! $file instanceof \WP_Post || self::ENTITY_FILE !== (string) get_post_meta( $file_id, '_mp_entity_type', true ) ) {
			return false;
		}
		$versions = $this->get_posts( array(
			'post_type'      => 'modpress_changelog',
			'post_status'    => 'any',
			'post_parent'    => $file_id,
			'posts_per_page' => -1,
			'fields'         => 'ids',
		) );
		foreach ( $versions as $version ) {
			wp_delete_post( $this->post_id_from_result( $version ), true );
		}
		$deleted = wp_delete_post( $file_id, true );
		return false !== $deleted && null !== $deleted;
	}
	/**
	 * Delete Version
	 * 
	 * @param int $version_id The version ID.
	 * @return bool True on success, false on failure.
	 * @since 1.0.0
	 */
	public function delete_version( int $version_id ): bool {
		$version = get_post( $version_id );
		if ( ! $version instanceof \WP_Post || self::ENTITY_VERSION !== (string) get_post_meta( $version_id, '_mp_entity_type', true ) ) {
			return false;
		}
		if ( (bool) get_post_meta( $version_id, '_mp_attached_to_file_version', true ) ) {
			return false;
		}
		$deleted = wp_delete_post( $version_id, true );
		return false !== $deleted && null !== $deleted;
	}
	/**
	 * Delete Mod Changelog
	 * 
	 * @param int $parent_id The parent ID of the mod changelog.
	 * @return bool True on success, false on failure.
	 * @since 1.0.0
	 */
	public function delete_mod_changelog( int $parent_id ): bool {
		$parent = get_post( $parent_id );
		if ( ! $parent instanceof \WP_Post || 'modpress_changelog' !== $parent->post_type ) {
			return false;
		}
		$files = $this->get_posts( array(
			'post_type' => 'modpress_changelog',
			'post_status' => 'any',
			'post_parent' => $parent_id,
			'posts_per_page' => -1,
			'fields' => 'ids',
		) );
		foreach ( $files as $file ) {
			$this->delete_file( $this->post_id_from_result( $file ) );
		}
		$deleted = wp_delete_post( $parent_id, true );
		return false !== $deleted && null !== $deleted;
	}
	/**
	 * Get changelog entries for a single mod.
	 *
	 * @param int $mod_id Mod identifier.
	 * @return array<int, array<string, mixed>>
	 * @since 1.0.0
	 */
	public function get_entries( int $mod_id ): array {
		$entries = get_post_meta( $mod_id, '_modpress_changelog', true );
		if ( ! is_array( $entries ) ) {
			return array();
		}

		$prepared = array();
		foreach ( $entries as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$prepared[] = array(
				'version'     => (string) ( $entry['version'] ?? '0.0.0' ),
				'date'        => (string) ( $entry['date'] ?? '' ),
				'notes'       => (string) ( $entry['notes'] ?? '' ),
				'category'    => (string) ( $entry['category'] ?? __( 'General', 'modpress' ) ),
			);
		}

		return $prepared;
	}
}
