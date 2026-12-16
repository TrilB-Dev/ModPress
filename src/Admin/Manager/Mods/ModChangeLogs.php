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
	 * Render the changelog manager page with changelog and category tabs.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function render_page_content(): void {
		$flash_notice = FunctionsMod::consume_admin_notice_flash();
		if ( ! empty( $flash_notice['message'] ) ) {
			AlertHelper::render_admin_notice( $flash_notice['message'], $flash_notice['type'] );
		}

		$tabs = array(
			array(
				'key'       => 'changelogs',
				'label'     => __( 'Changelogs', 'modpress' ),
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
									<?php $this->render_changelogs_tab( (string) ( $tab['post_type'] ?? 'modpress_changelog' ) ); ?>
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
	 * Render the changelogs tab.
	 *
	 * @param string $post_type Changelog post type slug.
	 * @return void
	 * @since 1.0.0
	 */
	private function render_changelogs_tab( string $post_type ): void {
		$entries = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'any',
				'post_parent'    => 0,
				'meta_query'     => array(
					array(
						'key'     => '_mp_mod_id',
						'compare' => 'EXISTS',
					),
				),
				'posts_per_page' => 25,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		$change_types = array();
		if ( taxonomy_exists( 'modpress_changelog_category' ) ) {
			$change_type_terms = get_terms(
				array(
					'taxonomy'   => 'modpress_changelog_category',
					'hide_empty' => false,
					'orderby'    => 'name',
					'order'      => 'ASC',
				)
			);
			if ( ! is_wp_error( $change_type_terms ) ) {
				foreach ( (array) $change_type_terms as $change_type_term ) {
					if ( $change_type_term instanceof \WP_Term ) {
						$change_types[ (string) $change_type_term->term_id ] = $change_type_term->name;
					}
				}
			}
		}
		?>
		<div class="d-flex align-items-center justify-content-between gap-3 mb-3">
			<div class="text-muted small">
				<?php echo esc_html( sprintf( _n( '%s changelog entry', '%s changelog entries', count( $entries ), 'modpress' ), number_format_i18n( count( $entries ) ) ) ); ?>
			</div>
		</div>

		<div class="table-responsive">
			<?php echo DataTablesHelper::table(
				'modpress-changelog-table',
				array(
					array(
						'field' => 'checkbox',
						'title' => '',
						'searchable' => false,
						'orderable' => false
					),
					array(
						'field' => 'mod',
						'title' => __( 'Mod', 'modpress' )
					),
					array(
						'field' => 'files',
						'title' => __( 'Files', 'modpress' )
					),
					array(
						'field' => 'actions',
						'title' => __( 'Actions', 'modpress' ),
						'className' => 'text-end',
						'searchable' => false,
						'orderable' => false,
					),
				),
				array(),
				array(
					'class' => 'table align-middle mb-0',
					'source' => 'post',
					'post_type' => $post_type,
					'post_status' => 'any',
					'query_args' => array(
						'post_parent' => 0,
						'meta_query' => array(
							array(
								'key' => '_mp_mod_id',
								'compare' => 'EXISTS',
							),
						),
						'orderby' => 'title',
						'order' => 'ASC',
					),
					'nonce_action' => 'modpress_changelog_entries_table',
					'nonce_name' => 'nonce',
					'capability' => 'modpress_manager_mods_view',
					'serverSide' => true,
					'processing' => true,
					'pageLength' => 25,
					'checkboxSelection' => true,
				)
			); ?>
		</div>

		<div class="modal fade" id="modpress-changelog-modal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-xl modal-dialog-centered">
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
							<input type="hidden" name="modpress-changelog-mod-id" id="modpress-changelog-mod-id" value="0" />
							<div class="row g-3">
								<div class="accordion" id="modpress-changelog-file-accordion" data-modpress-changelog-files></div>
								<template id="modpress-changelog-file-template">
									<div class="accordion-item modpress-changelog-file-item">
										<input type="hidden" name="changelog_files[template][post_id]" value="0" />
										<input type="hidden" name="changelog_files[template][logical_file_id]" value="0" />
										<input type="hidden" name="changelog_files[template][name]" value="" />
										<h2 class="accordion-header">
											<button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#modpress-changelog-file-{{index}}" aria-expanded="true" aria-controls="collapseOne">
												<span data-modpress-file-title></span>
											</button>
										</h2>
										<div id="modpress-changelog-file-{{index}}" class="accordion-collapse collapse show" data-bs-parent="#modpress-changelog-file-accordion">
											<div class="accordion-body">
												<div class="row g-3">
													<div class="col-md-10" data-modpress-changelog-file-name-field>
														<?php echo FormFieldHelper::label(
															'modpress-changelog-file-name-template',
															__( 'File Name', 'modpress' ),
														); ?>
														<p><?php echo $changelog_file_name; ?></p>
													</div>
													<div class="col-md-2 ms-md-auto text-end" data-modpress-changelog-file-actions>
														<?php echo FormFieldHelper::button(
															__( 'Add Version', 'modpress' ),
															array(
																'class' => 'btn btn-outline-success',
																'attributes' => array(
																	'data-modpress-changelog-version-add' => '',
																),
															)
														); ?>
													</div>
													<div class="accordion" id="modpress-changelog-file-versions-accordion" data-modpress-changelog-file-versions></div>
													<template id="modpress-changelog-file-version-template">
														<div class="accordion-item modpress-changelog-file-version-item">
															<h2 class="accordion-header">
																<button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#modpress-changelog-file-version-{{index}}" aria-expanded="true" aria-controls="collapseOne">
																	<span data-modpress-file-version-title></span>
																</button>
																<button type="button" class="btn btn-outline-danger border-0 rounded-0 modpress-changelog-file-version-remove" aria-label="<?php esc_attr_e( 'Remove version', 'modpress' ); ?>">
																	<?php echo FAHelper::icon( 'trash' ); ?>
																</button>
															</h2>
															<div id="modpress-changelog-file-version-{{index}}" class="accordion-collapse collapse show" data-bs-parent="#modpress-changelog-file-versions-accordion">
																<div class="accordion-body">
																	<input type="hidden" name="changelog-files[template][versions][template][post_id]" value="0" />
																	<input type="hidden" name="changelog-files[template][versions][template][file_version_id]" value="0" />
																	<input type="hidden" name="changelog-files[template][versions][template][attached]" value="0" />
																	<div class="row g-3">
																		<div class="col-md-9">
																			<?php echo FormFieldHelper::label(
																				'changelog-files[template][versions][template][version]',
																				__( 'File Version', 'modpress' ),
																			);?>
																			<?php echo FormFieldHelper::text_input(
																				'changelog-files[template][versions][template][version]',
																				'',
																				array(
																					'class' => 'modpress-changelog-file-version-value w-100',
																					'placeholder' => '1.0.0'
																				)
																			); ?>
																			<?php echo FormFieldHelper::form_text(
																				__( 'Enter the next version number of this file', 'modpress' )
																			); ?>
																		</div>
																		<div class="col-md-12">
																			<?php echo FormFieldHelper::label(
																				'changelog-files[template][versions][template][description]',
																				__( 'Version Overview', 'modpress' ),
																				array(
																					'tooltip' => __( 'Provide a brief overview of the changes in this version.', 'modpress' )
																				)
																			);?>
																			<?php echo FormFieldHelper::textarea(
																				'changelog-files[template][versions][template][description]',
																				'',
																				array(
																					'class' => 'modpress-changelog-file-version-description w-100',
																					'rows' => 3
																				)
																			); ?>
																			<?php echo FormFieldHelper::form_text(
																				__('Add an overview of this version, highlighting the key changes.', 'modpress')
																			);?>
																		</div>
																		<div class="row g-3">
																			<div class="col-md-2 ms-md-auto text-end">
																				<?php echo FormFieldHelper::button(
																					__('Add Change', 'modpress' ),
																					array(
																						'class' => 'btn btn-outline-primary',
																						'attributes' => array(
																							'data-modpress-changelog-change-add' => '',
																						),
																					)
																				);?>
																			</div>
																			<div data-modpress-changelog-changes></div>
																			<template id="modpress-changelog-file-version-changes-template">
																				<div class="modpress-changelog-file-version-change">
																					<div class="row g-3">
																						<div class="col-md-3">
																							<?php echo FormFieldHelper::label(
																								'changelog-files[template][versions][template][changes][template][change]',
																								__( 'Change', 'modpress' ),
																							);?>
																							<?php echo FormFieldHelper::bootstrap_select(
																								'changelog-files[template][versions][template][changes][template][change]',
																								array(
																									'data' => $change_types,
																									'placeholder' => __( 'Select Change Type', 'modpress' ),
																									'selected' => '',
																									'class' => 'modpress-changelog-file-version-change-select',
																									'live_search' => true,
																								),
																							); ?>
																							<?php echo FormFieldHelper::form_text(
																								__( 'Select the type of change made.', 'modpress' )
																							); ?>
																						</div>
																						<div class="col-md-8">
																							<?php echo FormFieldHelper::label(
																								'changelog-files[template][versions][template][changes][template][change]',
																								__( 'Change', 'modpress' ),
																							);?>
																							<?php echo FormFieldHelper::textarea(
																								'changelog-files[template][versions][template][changes][template][change]',
																								'',
																								array(
																									'class' => 'modpress-changelog-file-version-change-change w-100',
																									'rows' => 2
																								)
																							); ?>
																							<?php echo FormFieldHelper::form_text(
																								__( 'Provide details around this change here.', 'modpress' )
																							); ?>
																						</div>
																						<div class="col-md-1 align-content-center">
																							<?php echo FormFieldHelper::button(
																								FAHelper::icon( 'trash' ),
																								array(
																									'type' => 'button',
																									'class' => 'btn btn-danger modpress-remove-changelog-file-version-change',
																									'attributes' => array(
																										'data-modpress-changelog-change-remove' => '',
																									),
																								)
																							); ?>
																						</div>
																					</div>
																				</div>
																			</template>
																		</div>
																	</div>
																</div>
															</div>
														</div>
													</template>
												</div>
											</div>
										</div>
									</div>
								</template>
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
	 * @since 1.0.0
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
					FAHelper::icon( 'plus' ) . ' ' . __( 'Add New Category', 'modpress' ),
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
	 * Format changelog posts as DataTables rows.
	 *
	 * @param array<string,mixed> $row Post row.
	 * @param \WP_Post $post Changelog post.
	 * @param array<string,mixed> $request DataTables request.
	 * @param array<string,mixed> $config Table configuration.
	 * @return array<string,mixed>
	 * @since 1.0.0
	 */
	public static function format_changelog_post_row( array $row, \WP_Post $post, array $request, array $config ): array {
		if ( 'modpress_changelog' !== (string) ( $config['post_type'] ?? $post->post_type ) ) {
			return $row;
		}
		if ( 0 !== absint( $post->post_parent ) ) {
			return $row;
		}
		$mod_id = absint( get_post_meta( $post->ID, '_mp_mod_id', true ) );
		if ( $mod_id <= 0 ) {
			return $row;
		}
		$mod = $mod_id > 0 ? get_post( $mod_id ) : null;
		$entity_type = (string) get_post_meta( $post->ID, '_mp_entity_type', true );
		if ( '' !== $entity_type && 'changelog_mod' !== $entity_type ) {
			return $row;
		}
		if ( '' === $entity_type ) {
			update_post_meta( $post->ID, '_mp_entity_type', ChangeLogManager::ENTITY_MOD );
		}
		$manager = new ChangeLogManager();
		$hierarchy = $manager->get_mod_hierarchy( $mod_id );
		$file_count = count( $hierarchy['files'] ?? array() );

		$row['checkbox'] = '<input type="checkbox" class="form-check-input modpress-row-checkbox" name="changelog_ids[]" value="' . esc_attr( (string) $post->ID ) . '" aria-label="' . esc_attr( sprintf( __( 'Select %s', 'modpress' ), $post->post_title ) ) . '" />';
		$row['mod'] = esc_html( $mod instanceof \WP_Post ? $mod->post_title : $post->post_title );
		$row['files'] = esc_html( (string) $file_count );
		$row['actions'] = '<div class="btn-group btn-group-sm" role="group" aria-label="' . esc_attr__( 'Changelog actions', 'modpress' ) . '">'
			. FormFieldHelper::button(
				FAHelper::icon( 'code-compare' ),
				array(
					'type' => 'button',
					'class' => 'btn btn-outline-secondary',
					'raw' => true,
					'attributes' => array(
						'data-bs-toggle' => 'modal',
						'data-bs-target' => '#modpress-changelog-modal',
						'data-modpress-changelog-mod-id' => (string) $mod_id,
						'data-modpress-changelog-id' => (string) $post->ID,
						'data-modpress-changelog-files' => wp_json_encode( $hierarchy['files'] ?? array() ),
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
	 * @since 1.0.0
	 */
	public static function format_changelog_category_row( array $row, \WP_Term $term, array $request, array $config ): array {
		$taxonomy = (string) ( $config['taxonomy'] ?? 'modpress_changelog_category' );
		if ( 'modpress_changelog_category' !== $taxonomy ) {
			return $row;
		}
		$term_color = get_term_meta( $term->term_id, '_mp_color', true );
		$term_color = is_string( $term_color ) && '' !== trim( $term_color ) ? trim( $term_color ) : '#0d6efd';
		$row['checkbox'] = '<input type="checkbox" class="form-check-input modpress-row-checkbox" data-taxonomy="' . esc_attr( $taxonomy ) . '" name="changelog_category_ids[]" value="' . esc_attr( (string) $term->term_id ) . '" aria-label="' . esc_attr( sprintf( __( 'Select %s', 'modpress' ), $term->name ) ) . '" />';
		$row['name'] = '<span style="background-color:' . esc_attr( $term_color ) . ';color:#fff;padding:2px 8px;border-radius:4px;display:inline-block;line-height:1.6;">' . esc_html( $term->name ) . '</span>';
		$row['slug'] = esc_html( $term->slug );
		$row['description'] = esc_html( $term->description ?: __( 'No description', 'modpress' ) );
		$row['actions'] = '<div class="btn-group btn-group-sm" role="group" aria-label="' . esc_attr__( 'Changelog Category actions', 'modpress' ) . '">'
			. FormFieldHelper::button(
				FAHelper::icon( 'pen-to-square' ),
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
				FAHelper::icon( 'trash' ),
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
	 * Resolve the preferred post type when a custom post type is available.
	 *
	 * @param string $preferred Preferred post type slug.
	 * @param string $fallback Fallback slug.
	 * @return string
	 * @since 1.0.0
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
	 * @since 1.0.0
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
	 * @since 1.0.0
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
