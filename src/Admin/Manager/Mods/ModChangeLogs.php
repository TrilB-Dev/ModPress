<?php
/**
 * Changelog screen for the ModPress mod manager.
 *
 * @package ModPress
 * @subpackage Admin\Manager\Mods
 * @since 1.0.0
 */
//prettier-ignore
namespace ModPress\Admin\Manager\Mods;

use ModPress\Includes\Functions\Admin\FunctionsMod;
use ModPress\Includes\Functions\Helpers\AlertHelper;
use ModPress\Includes\Functions\Helpers\FormFieldHelper;
use ModPress\Includes\Functions\Helpers\DataTablesHelper;
use ModPress\Includes\ModManagement\ChangeLogManager;
use ModPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ModChangeLogs extends ModManager {
	/**
	 * Format changelog posts as DataTables rows.
	 *
	 * @param array<string,mixed> $row Post row.
	 * @param \WP_Post $post Changelog post.
	 * @param array<string,mixed> $request DataTables request.
	 * @param array<string,mixed> $config Table configuration.
	 * @return array<string,mixed>
	 */
	public static function format_changelog_post_row( array $row, \WP_Post $post, array $request, array $config ): array {
		if ( 'modpress_changelog' !== (string) ( $config['post_type'] ?? $post->post_type ) ) {
			return $row;
		}
		$term_names = array();
		$terms = wp_get_post_terms( $post->ID, 'modpress_changelog_category', array( 'fields' => 'names' ) );
		if ( ! is_wp_error( $terms ) && is_array( $terms ) ) {
			$term_names = array_map( 'strval', $terms );
		}
		$category_id = '';
		$category_terms = wp_get_post_terms( $post->ID, 'modpress_changelog_category', array( 'fields' => 'ids' ) );
		if ( ! is_wp_error( $category_terms ) && ! empty( $category_terms ) ) {
			$category_id = (string) absint( $category_terms[0] );
		}

		$date_display = get_the_date( 'Y-m-d', $post );
		$row['checkbox'] = '<input type="checkbox" class="form-check-input modpress-row-checkbox" name="changelog_ids[]" value="' . esc_attr( (string) $post->ID ) . '" aria-label="' . esc_attr( sprintf( __( 'Select %s', 'modpress' ), $post->post_title ) ) . '" />';
		$row['version'] = esc_html( $post->post_title );
		$row['date'] = esc_html( $date_display ?: __( '—', 'modpress' ) );
		$row['category'] = esc_html( ! empty( $term_names ) ? implode( ', ', $term_names ) : __( 'Uncategorized', 'modpress' ) );
		$row['actions'] = '<div class="btn-group btn-group-sm" role="group" aria-label="' . esc_attr__( 'Changelog actions', 'modpress' ) . '">'
			. FormFieldHelper::button(
				FAHelper::faicon( 'code-compare' ),
				array(
					'type' => 'button',
					'class' => 'btn btn-outline-secondary',
					'raw' => true,
					'attributes' => array(
						'data-bs-toggle' => 'modal',
						'data-bs-target' => '#modpress-changelog-modal',
						'data-modpress-changelog-id' => (string) $post->ID,
						'data-modpress-changelog-version' => $post->post_title,
						'data-modpress-changelog-date' => $date_display,
						'data-modpress-changelog-notes' => $post->post_content,
						'data-modpress-changelog-category' => $category_id,
					),
				)
			)
			. '</div>';
		return $row;
	}

	/**
	 * Format changelog category terms as DataTables rows.
	 *
	 * @param array<string,mixed> $row Term row.
	 * @param \WP_Term $term Taxonomy term.
	 * @param array<string,mixed> $request DataTables request.
	 * @param array<string,mixed> $config Table configuration.
	 * @return array<string,mixed>
	 */
	public static function format_changelog_category_row( array $row, \WP_Term $term, array $request, array $config ): array {
		$taxonomy = (string) ( $config['taxonomy'] ?? 'modpress_changelog_category' );
		if ( 'modpress_changelog_category' !== $taxonomy ) {
			return $row;
		}
		$term_color = get_term_meta( $term->term_id, 'category_color', true );
		$term_color = is_string( $term_color ) && '' !== trim( $term_color ) ? trim( $term_color ) : '#0d6efd';
		$row['checkbox'] = '<input type="checkbox" class="form-check-input modpress-row-checkbox" data-taxonomy="' . esc_attr( $taxonomy ) . '" name="changelog_category_ids[]" value="' . esc_attr( (string) $term->term_id ) . '" aria-label="' . esc_attr( sprintf( __( 'Select %s', 'modpress' ), $term->name ) ) . '" />';
		$row['name'] = '<span style="background-color:' . esc_attr( $term_color ) . ';color:#fff;padding:2px 8px;border-radius:4px;display:inline-block;line-height:1.6;">' . esc_html( $term->name ) . '</span>';
		$row['slug'] = esc_html( $term->slug );
		$row['description'] = esc_html( $term->description ?: __( 'No description', 'modpress' ) );
		$row['actions'] = '<div class="btn-group btn-group-sm" role="group" aria-label="' . esc_attr__( 'Changelog Category actions', 'modpress' ) . '">'
			. FormFieldHelper::button(
				FAHelper::faicon( 'pen-to-square' ),
				array(
					'type' => 'button',
					'class' => 'btn btn-outline-secondary',
					'raw' => true,
					'attributes' => array(
						'data-bs-toggle' => 'modal',
						'data-bs-target' => '#modpress-changelog-categories-modal',
						'data-modpress-taxonomy-edit' => 'changelog_category',
						'data-term-id' => (string) $term->term_id,
						'data-term-name' => $term->name,
						'data-term-slug' => $term->slug,
						'data-term-description' => $term->description,
						'data-term-color' => $term_color,
					),
				)
			)
			. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="btn-group btn-group-sm d-inline-flex">'
			. '<input type="hidden" name="action" value="modpress_delete_changelog_category" />'
			. '<input type="hidden" name="changelog_category_slug" value="' . esc_attr( $taxonomy ) . '" />'
			. '<input type="hidden" name="changelog_category_ids[]" value="' . esc_attr( (string) $term->term_id ) . '" />'
			. wp_nonce_field( 'modpress_delete_changelog_category', 'modpress_changelog_category_nonce', true, false )
			. FormFieldHelper::button(
				FAHelper::faicon( 'trash' ),
				array(
					'type' => 'submit',
					'class' => 'btn btn-outline-danger btn-sm',
					'raw' => true,
					'attributes' => array(
						'aria-label' => sprintf( __( 'Delete %s', 'modpress' ), $term->name ),
						'onclick' => 'return window.confirm(\'Delete this category?\');',
					),
				)
			)
			. '</form></div>';
		return $row;
	}
	/**
	 * Render the changelog manager page with changelog and category tabs.
	 *
	 * @return void
	 */
	public function render_page_content(): void {
		$flash_notice = FunctionsMod::consume_admin_notice_flash();
		if ( ! empty( $flash_notice['message'] ) ) {
			AlertHelper::render_admin_notice( $flash_notice['message'], $flash_notice['type'] );
		}

		$tabs = array(
			array(
				'key'       => 'changelogs',
				'label'     => __( 'Changelog Entries', 'modpress' ),
				'post_type' => $this->resolve_post_type( 'modpress_changelog', 'modpress_changelog' ),
			),
			array(
				'key'      => 'categories',
				'label'    => __( 'Categories', 'modpress' ),
				'taxonomy' => $this->resolve_taxonomy( 'modpress_changelog_category', 'modpress_changelog_category' ),
			),
		);

		$active_tab = sanitize_key( wp_unslash( $_GET['changelog_tab'] ?? 'changelogs' ) );
		$tab_keys   = array_map(
			static function ( array $tab ): string {
				return (string) ( $tab['key'] ?? '' );
			},
			$tabs
		);

		if ( ! in_array( $active_tab, $tab_keys, true ) ) {
			$active_tab = 'changelogs';
		}
		?>
		<div class="modpress-changelog-page">
			<div class="card border-0 shadow-sm mb-4">
				<div class="card-body p-4">
					<div class="d-flex align-items-center justify-content-between gap-3 mb-4">
						<h2 class="h5 mb-0"><?php esc_html_e( 'Mod Changelogs', 'modpress' ); ?></h2>
					</div>

					<ul class="nav nav-tabs" id="modpress-changelog-tabs" role="tablist">
						<?php foreach ( $tabs as $tab ) : ?>
							<?php $tab_key = (string) ( $tab['key'] ?? '' ); ?>
							<li class="nav-item" role="presentation">
								<button
									type="button"
									class="nav-link <?php echo $active_tab === $tab_key ? 'active' : ''; ?>"
									id="modpress-changelog-tab-<?php echo esc_attr( $tab_key ); ?>"
									data-bs-toggle="tab"
									data-bs-target="#modpress-changelog-pane-<?php echo esc_attr( $tab_key ); ?>"
									role="tab"
									aria-controls="modpress-changelog-pane-<?php echo esc_attr( $tab_key ); ?>"
									aria-selected="<?php echo $active_tab === $tab_key ? 'true' : 'false'; ?>"
								>
									<?php echo esc_html( $tab['label'] ?? ucfirst( str_replace( array( '-', '_' ), ' ', $tab_key ) ) ); ?>
								</button>
							</li>
						<?php endforeach; ?>
					</ul>

					<div class="tab-content mt-4" id="modpress-changelog-tab-content">
						<?php foreach ( $tabs as $tab ) : ?>
							<?php $tab_key = (string) ( $tab['key'] ?? '' ); ?>
							<div
								class="tab-pane fade <?php echo $active_tab === $tab_key ? 'show active' : ''; ?>"
								id="modpress-changelog-pane-<?php echo esc_attr( $tab_key ); ?>"
								role="tabpanel"
								aria-labelledby="modpress-changelog-tab-<?php echo esc_attr( $tab_key ); ?>"
							>
								<?php if ( 'changelogs' === $tab_key ) : ?>
									<?php $this->render_changelog_entries_tab( (string) ( $tab['post_type'] ?? 'modpress_changelog' ) ); ?>
								<?php elseif ( 'categories' === $tab_key ) : ?>
									<?php $this->render_changelog_categories_tab( (string) ( $tab['taxonomy'] ?? 'modpress_changelog_category' ) ); ?>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the changelog entries tab.
	 *
	 * @param string $post_type Changelog post type slug.
	 * @return void
	 */
	private function render_changelog_entries_tab( string $post_type ): void {
		$entries = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'any',
				'posts_per_page' => 25,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		?>
		<div class="d-flex align-items-center justify-content-between gap-3 mb-3">
			<div class="text-muted small">
				<?php echo esc_html( sprintf( _n( '%s changelog entry', '%s changelog entries', count( $entries ), 'modpress' ), number_format_i18n( count( $entries ) ) ) ); ?>
			</div>
			<div class="btn-group btn-group-sm" role="group" aria-label="<?php esc_attr_e( 'Changelog actions', 'modpress' ); ?>">
				<?php echo FormFieldHelper::button(
					FAHelper::faicon( 'plus' ) . ' ' .__( 'Add New Changelog', 'modpress' ),
					array(
						'type' => 'button',
						'class' => 'btn btn-outline-primary',
						'raw' => true,
						'attributes' => array(
							'data-bs-toggle' => 'modal',
							'data-bs-target' => '#modpress-changelog-modal',
						),
					)
				); ?>
			</div>
		</div>

		<div class="table-responsive">
			<?php echo DataTablesHelper::table(
				'modpress-changelog-table',
				array(
					array( 'field' => 'checkbox', 'title' => '', 'searchable' => false, 'orderable' => false ),
					array( 'field' => 'version', 'title' => __( 'Version', 'modpress' ) ),
					array( 'field' => 'date', 'title' => __( 'Date', 'modpress' ) ),
					array( 'field' => 'category', 'title' => __( 'Category', 'modpress' ) ),
					array( 'field' => 'actions', 'title' => __( 'Actions', 'modpress' ), 'className' => 'text-end', 'searchable' => false, 'orderable' => false ),
				),
				array(),
				array(
					'class' => 'table align-middle mb-0',
					'source' => 'post',
					'post_type' => $post_type,
					'post_status' => 'any',
					'nonce_action' => 'modpress_changelog_entries_table',
					'nonce_name' => 'nonce',
					'capability' => 'modpress_manager_mods_view',
					'query_args' => array( 'orderby' => 'date', 'order' => 'DESC' ),
					'serverSide' => true,
					'processing' => true,
					'pageLength' => 25,
					'checkboxSelection' => true,
				)
			); ?>
		</div>

		<div class="modal fade" id="modpress-changelog-modal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-lg modal-dialog-centered">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="modpress_save_changelog" />
						<?php wp_nonce_field( 'modpress_save_changelog', 'modpress_changelog_nonce' ); ?>
						<div class="modal-header">
							<h3 class="modal-title h5"><?php esc_html_e( 'Add Changelog Entry', 'modpress' ); ?></h3>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'modpress' ); ?>"></button>
						</div>
						<div class="modal-body">
							<input type="hidden" name="modpress-changelog-id" id="modpress-changelog-id" value="0" />
							<div class="row g-3">
								<div class="col-md-6">
									<label class="form-label" for="modpress-changelog-version"><?php esc_html_e( 'Version', 'modpress' ); ?></label>
									<?php echo FormFieldHelper::text_input( 'modpress-changelog-version', '', array( 'id' => 'modpress-changelog-version', 'placeholder' => '1.4.0' ) ); ?>
								</div>
								<div class="col-md-6">
									<label class="form-label" for="modpress-changelog-date"><?php esc_html_e( 'Date', 'modpress' ); ?></label>
									<?php echo FormFieldHelper::input( 'modpress-changelog-date', '', array( 'type' => 'date', 'id' => 'modpress-changelog-date' ) ); ?>
								</div>
								<div class="col-12">
									<label class="form-label" for="modpress-changelog-category"><?php esc_html_e( 'Category', 'modpress' ); ?></label>
									<?php
									$category_terms = get_terms(
										array(
											'taxonomy'   => 'modpress_changelog_category',
											'hide_empty' => false,
											'orderby'    => 'name',
											'order'      => 'ASC',
										)
									);
									if ( is_wp_error( $category_terms ) ) {
										$category_terms = array();
									}
									$category_options = array( '' => __( 'Uncategorized', 'modpress' ) );
									foreach ( $category_terms as $term ) {
										$category_options[ (string) $term->term_id ] = $term->name;
									}
									echo FormFieldHelper::select( 'modpress-changelog-category', $category_options, array(), array( 'id' => 'modpress-changelog-category', 'class' => 'form-select' ) );
									?>
								</div>
								<div class="col-12">
									<label class="form-label" for="modpress-changelog-notes"><?php esc_html_e( 'Notes', 'modpress' ); ?></label>
									<?php echo FormFieldHelper::textarea( 'modpress-changelog-notes', '', array( 'id' => 'modpress-changelog-notes', 'rows' => 6, 'placeholder' => __( 'Add the release notes for this version.', 'modpress' ) ) ); ?>
								</div>
							</div>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button( __( 'Cancel', 'modpress' ), array( 'type' => 'button', 'class' => 'btn btn-outline-secondary', 'attributes' => array( 'data-bs-dismiss' => 'modal' ) ) ); ?>
							<?php echo FormFieldHelper::button( __( 'Save Changelog', 'modpress' ), array( 'type' => 'submit', 'class' => 'btn btn-primary' ) ); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the changelog category taxonomy tab.
	 *
	 * @param string $taxonomy Changelog category taxonomy slug.
	 * @return void
	 */
	private function render_changelog_categories_tab( string $taxonomy ): void {
		if ( '' === $taxonomy ) {
			return;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);
		if ( is_wp_error( $terms ) ) {
			$terms = array();
		}
		?>
		<div class="d-flex align-items-center justify-content-between gap-3 mb-3">
			<div class="text-muted small"><?php echo esc_html( sprintf( _n( '%s category', '%s categories', count( $terms ), 'modpress' ), number_format_i18n( count( $terms ) ) ) ); ?></div>
			<div class="btn-group btn-group-sm" role="group" aria-label="<?php esc_attr_e( 'Category actions', 'modpress' ); ?>">
				<?php echo FormFieldHelper::button(
					FAHelper::faicon( 'plus' ) . ' ' . __( 'Add New Category', 'modpress' ),
					array(
						'type' => 'button',
						'class' => 'btn btn-outline-primary',
						'raw' => true,
						'attributes' => array(
							'data-bs-toggle' => 'modal',
							'data-bs-target' => '#modpress-changelog-categories-modal',
							'data-modpress-taxonomy-reset' => 'changelog_category',
						),
					)
				); ?>
			</div>
		</div>

		<div class="table-responsive">
			<?php echo DataTablesHelper::table(
				'modpress-changelog-category-table',
				array(
					array( 'field' => 'checkbox', 'title' => '', 'searchable' => false, 'orderable' => false ),
					array( 'field' => 'name', 'title' => __( 'Name', 'modpress' ) ),
					array( 'field' => 'slug', 'title' => __( 'Slug', 'modpress' ) ),
					array( 'field' => 'description', 'title' => __( 'Description', 'modpress' ) ),
					array( 'field' => 'actions', 'title' => __( 'Actions', 'modpress' ), 'className' => 'text-end', 'searchable' => false, 'orderable' => false ),
				),
				array(),
				array(
					'class' => 'table align-middle mb-0',
					'source' => 'taxonomy',
					'taxonomy' => $taxonomy,
					'hide_empty' => false,
					'nonce_action' => 'modpress_changelog_category_table',
					'nonce_name' => 'nonce',
					'capability' => 'modpress_manager_mods_view',
					'serverSide' => true,
					'processing' => true,
					'pageLength' => 25,
					'checkboxSelection' => true,
				)
			); ?>
		</div>

		<div class="modal fade" id="modpress-changelog-categories-modal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-lg modal-dialog-centered">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="modpress_save_changelog_category" />
						<input type="hidden" name="changelog_category_slug" value="<?php echo esc_attr( $taxonomy ); ?>" />
						<?php echo FormFieldHelper::input( 'modpress-changelog-category-term-id', '', array( 'type' => 'hidden', 'id' => 'modpress-changelog-category-term-id' ) ); ?>
						<?php wp_nonce_field( 'modpress_save_changelog_category', 'modpress_changelog_category_nonce' ); ?>
						<div class="modal-header">
							<h3 class="modal-title h5"><?php esc_html_e( 'Add Changelog Category', 'modpress' ); ?></h3>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'modpress' ); ?>"></button>
						</div>
						<div class="modal-body">
							<table class="table table-borderless mb-0">
								<tbody>
									<tr>
										<th scope="row" class="align-top text-nowrap pe-4">
											<?php echo FormFieldHelper::label(
												'modpress-changelog-category-name',
												__( 'Category Name', 'modpress' ),
												array(
													'description' => __( 'Enter the category name. e.g., "Removed", "Fixed".', 'modpress' ),
													'tooltip'     => __( 'Category names are generally capitalized and used to identify the category.', 'modpress' ),
												)
										); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::text_input( 
												'modpress-changelog-category-name', 
												'', 
												array( 
													'id' => 'modpress-changelog-category-name', 
													'placeholder' => __( 'PNG', 'modpress' ),
													'class' => 'w-100'
												) 
											); ?>
										</td>
									</tr>
									<tr>
										<th scope="row" class="align-top text-nowrap pe-4">
											<?php echo FormFieldHelper::label(
												'modpress-changelog-category-slug',
												__( 'Category Slug', 'modpress' ),
												array(
													'description' => __( 'Enter the category slug.', 'modpress' ),
													'tooltip'     => __( 'Category slugs are generally lowercase and used to identify the category.', 'modpress' ),
												)
										); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::text_input( 
												'modpress-changelog-category-slug', 
												'', 
												array( 
													'id' => 'modpress-changelog-category-slug', 
													'placeholder' => __( 'png', 'modpress' ),
													'class' => 'text-lowercase w-100'
												) 
											); ?>
										</td>
									</tr>
									<tr>
										<th scope="row" class="align-top text-nowrap pe-4">
											<?php echo FormFieldHelper::label(
												'modpress-changelog-category-description',
												__( 'Description', 'modpress' ),
												array(
													'description' => __( 'Provide a description for the category.', 'modpress' ),
													'tooltip'     => __( 'Provide a brief description for the category, explaining what it can be used for.', 'modpress' ),
												)
										); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::textarea( 
												'modpress-changelog-category-description', 
												'', 
												array( 
													'id' => 'modpress-changelog-category-description', 
													'rows' => 4, 
													'placeholder' => __( 'Optional description', 'modpress' ),
													'class' => 'w-100'
												) 
											); ?>
										</td>
									</tr>
									<tr>
										<th scope="row" class="align-top text-nowrap pe-4">
											<?php echo FormFieldHelper::label(
												'modpress-changelog-category-color',
												__( 'Colour', 'modpress' ),
												array(
													'description' => __( 'Please select a colour to represent the category.', 'modpress' ),
													'tooltip'     => __( 'By selecting a colour, you help visually identify the category.', 'modpress' ),
												)
										); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::input(
												'modpress-changelog-category-color',
												'#ffffff',
												array(
													'type' => 'color',
													'id' => 'modpress-changelog-category-color',
													'class' => 'w-50'
												)
											); ?>
										</td>
									</tr>
								</tbody>
							</table>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button( 
								__( 'Cancel', 'modpress' ), 
								array( 
									'type' => 'button', 
									'class' => 'btn btn-outline-secondary', 
									'attributes' => array( 
										'data-bs-dismiss' => 'modal' 
									) 
								) 
							); ?>
							<?php echo FormFieldHelper::button( 
								__( 'Save Category', 'modpress' ), 
								array( 
									'type' => 'submit', 
									'class' => 'btn btn-primary' 
								) 
							); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Resolve the preferred post type when a custom post type is available.
	 *
	 * @param string $preferred Preferred post type slug.
	 * @param string $fallback Fallback slug.
	 * @return string
	 */
	private function resolve_post_type( string $preferred, string $fallback ): string {
		if ( post_type_exists( $preferred ) ) {
			return $preferred;
		}

		if ( post_type_exists( $fallback ) ) {
			return $fallback;
		}

		return $preferred;
	}

	/**
	 * Resolve the preferred taxonomy when a custom taxonomy is available.
	 *
	 * @param string $preferred Preferred taxonomy slug.
	 * @param string $fallback Fallback slug.
	 * @return string
	 */
	private function resolve_taxonomy( string $preferred, string $fallback ): string {
		if ( taxonomy_exists( $preferred ) ) {
			return $preferred;
		}

		if ( taxonomy_exists( $fallback ) ) {
			return $fallback;
		}

		return $preferred;
	}

	/**
	 * Get the first term id for a given object and taxonomy.
	 *
	 * @param int    $object_id Object id.
	 * @param string $taxonomy Taxonomy slug.
	 * @return string
	 */
	private function get_first_term_id( int $object_id, string $taxonomy ): string {
		if ( ! function_exists( 'wp_get_post_terms' ) ) {
			return '';
		}

		$terms = wp_get_post_terms( $object_id, $taxonomy, array( 'fields' => 'ids' ) );
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return '';
		}

		return (string) absint( $terms[0] );
	}
}
