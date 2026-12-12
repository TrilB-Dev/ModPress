<?php
/**
 * Files screen for the ModPress mod manager.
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
use ModPress\Includes\Functions\Helpers\WPMediaHelper;
use ModPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ModFiles extends ModManager {

	/**
	 * Render the files manager page with tabbed file, file type, and file host views.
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
				'key'       => 'files',
				'label'     => __( 'Files', 'modpress' ),
				'post_type' => $this->resolve_post_type( 'modpress_files', 'modpress_file' ),
			),
			array(
				'key'      => 'file-types',
				'label'    => __( 'File Types', 'modpress' ),
				'taxonomy' => $this->resolve_taxonomy( 'modpress_file_types', 'modpress_file_type' ),
			),
			array(
				'key'      => 'file-hosts',
				'label'    => __( 'File Hosts', 'modpress' ),
				'taxonomy' => $this->resolve_taxonomy( 'modpress_file_hosts', 'modpress_file_hosts' ),
			),
		);

		$active_tab = sanitize_key( wp_unslash( $_GET['files_tab'] ?? 'files' ) );
		$tab_keys   = array_map(
			static function ( array $tab ): string {
				return (string) ( $tab['key'] ?? '' );
			},
			$tabs
		);

		if ( ! in_array( $active_tab, $tab_keys, true ) ) {
			$active_tab = 'files';
		}
		?>
		<div class="modpress-files-page">
			<div class="card border-0 shadow-sm mb-4">
				<div class="card-body p-4">
					<div class="d-flex align-items-center justify-content-between gap-3 mb-4">
						<h2 class="h5 mb-0"><?php esc_html_e( 'Mod Files', 'modpress' ); ?></h2>
					</div>

					<ul class="nav nav-tabs" id="modpress-files-tabs" role="tablist">
						<?php foreach ( $tabs as $index => $tab ) : ?>
							<?php $tab_key = (string) ( $tab['key'] ?? '' ); ?>
							<li class="nav-item" role="presentation">
								<button
									type="button"
									class="nav-link <?php echo $active_tab === $tab_key ? 'active' : ''; ?>"
									id="modpress-file-tab-<?php echo esc_attr( $tab_key ); ?>"
									data-bs-toggle="tab"
									data-bs-target="#modpress-file-pane-<?php echo esc_attr( $tab_key ); ?>"
									role="tab"
									aria-controls="modpress-file-pane-<?php echo esc_attr( $tab_key ); ?>"
									aria-selected="<?php echo $active_tab === $tab_key ? 'true' : 'false'; ?>"
								>
									<?php echo esc_html( $tab['label'] ?? ucfirst( str_replace( array( '-', '_' ), ' ', $tab_key ) ) ); ?>
								</button>
							</li>
						<?php endforeach; ?>
					</ul>

					<div class="tab-content mt-4" id="modpress-file-tab-content">
						<?php foreach ( $tabs as $tab ) : ?>
							<?php $tab_key = (string) ( $tab['key'] ?? '' ); ?>
							<div
								class="tab-pane fade <?php echo $active_tab === $tab_key ? 'show active' : ''; ?>"
								id="modpress-file-pane-<?php echo esc_attr( $tab_key ); ?>"
								role="tabpanel"
								aria-labelledby="modpress-file-tab-<?php echo esc_attr( $tab_key ); ?>"
							>
								<?php if ( 'files' === $tab_key ) : ?>
									<?php $this->render_files_tab( (string) ( $tab['post_type'] ?? 'modpress_file' ) ); ?>
								<?php elseif ( 'file-types' === $tab_key ) : ?>
									<?php $this->render_file_types_tab( (string) ( $tab['taxonomy'] ?? '' ) ); ?>
								<?php elseif ( 'file-hosts' === $tab_key ) : ?>
									<?php $this->render_file_hosts_tab( (string) ( $tab['taxonomy'] ?? '' ) ); ?>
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
	 * Render the files table for the selected mod entries.
	 *
	 * @param string $post_type Post type slug.
	 * @return void
	 */
	private function render_files_tab( string $post_type ): void {
		$entries      = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'any',
				'posts_per_page' => 25,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		$file_host_options = array();
		$host_terms = get_terms( array(
			'taxonomy'   => 'modpress_file_hosts',
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		) );
		if ( ! is_wp_error( $host_terms ) ) {
			foreach ( (array) $host_terms as $host_term ) {
				$file_host_options[ (string) $host_term->term_id ] = $host_term->name;
			}
		}
		$mod_file_internal_options = array(
			'wp-attachment' => __( 'WordPress Attachment', 'modpress' )
		);
		$mod_options = array();
		$mods = get_posts( array(
			'post_type'      => 'modpress_mod',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		) );
		foreach ( (array) $mods as $mod ) {
			$mod_options[ (string) $mod->ID ] = $mod->post_title;
		}
		?>
		<div class="d-flex align-items-center justify-content-between gap-3 mb-3">
			<div class="text-muted small">
				<?php echo esc_html( sprintf( _n( '%s file', '%s files', count( $entries ), 'modpress' ), number_format_i18n( count( $entries ) ) ) ); ?>
			</div>
		</div>

		<div class="table-responsive">
			<?php echo DataTablesHelper::table(
				'modpress-files-table',
				array(
					array(
						'field' => 'checkbox',
						'title' => '',
						'searchable' => false,
						'orderable' => false
					),
					array(
						'field' => 'name',
						'title' => __( 'Name', 'modpress' )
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
						'orderable' => false
					),
				),
				array(),
				array(
					'class' => 'table align-middle mb-0',
					'source' => 'post',
					'post_type' => $post_type,
					'post_status' => 'any',
					'nonce_action' => 'modpress_files_table',
					'nonce_name' => 'nonce',
					'capability' => 'modpress_manager_mods_view',
					'query_args' => array(
						'post_parent' => 0,
						'orderby' => 'title',
						'order' => 'ASC',
					),
					'serverSide' => true,
					'processing' => true,
					'pageLength' => 25,
					'checkboxSelection' => true,
				)
			); ?>
		</div>

		<div class="modal fade" id="modpress-file-modal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-xl modal-dialog-centered">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="modpress_save_files" />
						<input type="hidden" name="modpress_file_id" value="0" />
						<?php wp_nonce_field( 'modpress_save_files', 'modpress_files_nonce' ); ?>
						<div class="modal-header">
							<h3 class="modal-title h5" data-modpress-file-modal-title><?php esc_html_e( 'Manage Files', 'modpress' ); ?></h3>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'modpress' ); ?>"></button>
						</div>
						<div class="modal-body">
							<div class="row g-3 mb-3">
								<div class="col-md-12" data-modpress-file-mod-field>
									<?php echo FormFieldHelper::label(
										'modpress-file-mod-id',
										__( 'Mod', 'modpress' ),
										array(
											'tooltip' => __( 'Select the Mod that owns these files.', 'modpress' ),
										)
									); ?>
									<?php echo FormFieldHelper::bootstrap_select(
										'modpress_file_mod_id',
										array(
											'data' => $mod_options,
											'selected' => '',
											'id' => 'modpress-file-mod-id',
											'class' => 'modpress-file-mod-id w-100',
											'live_search' => true,
											'placeholder' => __( 'Select Mod', 'modpress' ),
										)
									); ?>
								</div>
								<div class="d-flex justify-content-end mb-3">
									<?php echo FormFieldHelper::button(
										FAHelper::icon( 'plus' ) . ' ' . __( 'Add File', 'modpress' ),
										array(
											'type' => 'button',
											'class' => 'btn btn-sm btn-outline-primary',
											'attributes' => array(
												'data-modpress-file-add' => '',
											),
										)
									); ?>
								</div>
							</div>
							<div class="accordion" id="modpress-file-accordion" data-modpress-files></div>
							<template id="modpress-file-template">
								<div class="accordion-item modpress-file-item">
									<input type="hidden" name="files[template][post_id]" value="0" />
									<h2 class="accordion-header d-flex">
										<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" aria-expanded="false">
											<span data-modpress-file-title><?php esc_html_e( 'New File', 'modpress' ); ?></span>
										</button>
										<button type="button" class="btn btn-outline-danger border-0 rounded-0 modpress-file-remove" aria-label="<?php esc_attr_e( 'Remove file', 'modpress' ); ?>">
											<?php echo FAHelper::icon( 'trash' ); ?>
										</button>
									</h2>
									<div class="accordion-collapse collapse">
										<div class="accordion-body">
											<div class="row g-3">
												<div class="col-md-12" data-modpress-file-logical-field>
													<?php echo FormFieldHelper::label(
														'modpress-file-logical-name-template',
														__( 'Logical File Name', 'modpress' ),
														array(
															'tooltip' => __( 'Human-readable file names are forward-facing aliases, used for identification in the UI.', 'modpress' ),
														)
													); ?>
													<?php echo FormFieldHelper::text_input(
														'files[template][name]',
														'',
														array(
															'id' => 'modpress-file-logical-name-template',
															'class' => 'modpress-file-logical-name w-100',
															'placeholder' => __( 'Enter a human-readable file name', 'modpress' ),
														)
													); ?>
													<?php echo FormFieldHelper::form_text(
														__( 'Enter the human-readable name of the file.', 'modpress' ),
													); ?>
												</div>
												<div class="col-md-6" data-modpress-file-category-field>
													<?php echo FormFieldHelper::label(
														'modpress-file-category-template',
														__( 'Category', 'modpress' ),
													); ?>
													<?php echo FormFieldHelper::bootstrap_select(
														'files[template][category]',
														array(
															'data' => array(
																'main' => __( 'Main', 'modpress' ),
																'optional' => __( 'Optional', 'modpress' ),
																'miscellaneous' => __( 'Miscellaneous', 'modpress' ),
															),
															'selected' => '',
															'id' => 'modpress-file-category-template',
															'class' => 'modpress-file-category w-100',
															'live_search' => true,
															'placeholder' => __( 'Select Category', 'modpress' ),
														)
													); ?>
													<?php echo FormFieldHelper::form_text(
														__( 'Select the category of the file.', 'modpress' ),
													); ?>
												</div>
												<div class="col-md-6" data-modpress-file-status-field>
													<?php echo FormFieldHelper::label(
														'modpress-file-status-template',
														__( 'Status', 'modpress' ),
													); ?>
													<?php echo FormFieldHelper::bootstrap_select(
														'files[template][status]',
														array(
															'data' => array(
																'active' => __( 'Active', 'modpress' ),
																'deprecated' => __( 'Deprecated', 'modpress' ),
																'archived' => __( 'Archived', 'modpress' ),
															),
															'selected' => '',
															'id' => 'modpress-file-status-template',
															'class' => 'modpress-file-status w-100',
															'live_search' => true,
															'placeholder' => __( 'Select Status', 'modpress' ),
														)
													); ?>
													<?php echo FormFieldHelper::form_text(
														__( 'Select the status of the file.', 'modpress' ),
													); ?>
												</div>
												<div class="col-md-12" data-modpress-file-description-field>
													<?php echo FormFieldHelper::label(
														'modpress-file-description-template',
														__( 'Description', 'modpress' ),
													); ?>
													<?php echo FormFieldHelper::textarea(
														'files[template][description]',
														'',
														array(
															'id' => 'modpress-file-description-template',
															'class' => 'modpress-file-description w-100',
															'placeholder' => __( 'File description', 'modpress' ),
														)
													); ?>
													<?php echo FormFieldHelper::form_text(
														__( 'Enter a brief description of the file.', 'modpress' ),
													); ?>
												</div>
												<div class="d-flex justify-content-end mb-3">
													<?php echo FormFieldHelper::button(
														FAHelper::icon( 'plus' ) . ' ' . __( 'Add File Version', 'modpress' ),
														array(
															'type' => 'button',
															'class' => 'btn btn-sm btn-outline-primary',
															'attributes' => array(
																'data-modpress-file-version-add' => '',
															),
														)
													); ?>
												</div>
												<div class="accordion" id="modpress-file-versions-accordion" data-modpress-file-versions></div>
												<template id="modpress-file-version-template">
													<div class="accordion-item modpress-file-version-item">
														<h2 class="accordion-header d-flex">
															<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" aria-expanded="false">
																<span data-modpress-file-version-title><?php esc_html_e( 'New Version', 'modpress' ); ?></span>
															</button>
															<button type="button" class="btn btn-outline-danger border-0 rounded-0 modpress-file-version-remove" aria-label="<?php esc_attr_e( 'Remove file version', 'modpress' ); ?>">
																<?php echo FAHelper::icon( 'trash' ); ?>
															</button>
														</h2>
														<div class="accordion-collapse collapse">
															<div class="accordion-body">
																<input type="hidden" name="files[template][versions][template][post_id]" value="0" />
																<div class="row g-3">
																	<div class="col-md-6">
																		<?php echo FormFieldHelper::label(
																			'files[template][versions][template][name]',
																			__( 'File Version', 'modpress' ),
																			array(
																				'for' => 'modpress-file-version-name-template',
																			)
																		);?>
																		<?php echo FormFieldHelper::text_input(
																			'files[template][versions][template][name]',
																			'',
																			array( 
																				'class' => 'modpress-file-version-name w-100', 
																				'placeholder' => __( '1.0.0', 'modpress' ) 
																			)
																		); ?>
																		<?php echo FormFieldHelper::form_text(
																			__( 'Enter the next version number of this file', 'modpress' )
																		); ?>
																	</div>
																	<div class="col-md-3">
																		<label class="form-label"><?php esc_html_e( 'Version', 'modpress' ); ?></label>
																		<?php echo FormFieldHelper::text_input(
																			'files[template][versions][template][version]',
																			'',
																			array( 
																				'class' => 'modpress-file-version-value w-100', 
																				'placeholder' => '1.0.0' 
																			)
																		); ?>
																	</div>
																	<div class="col-md-3">
																		<?php echo FormFieldHelper::label(
																			'files[template][versions][template][is_current]',
																			__( 'Current Version', 'modpress' ),
																			array(
																				'id' => 'modpress-file-version-current-template',
																				'tooltip' => __( 'If this is the latest version of the file, mark it as current.', 'modpress' )
																			)
																		);?>
																		<?php echo FormFieldHelper::switch(
																			'files[template][versions][template][is_current]',
																			true,
																			__( 'Current', 'modpress' ),
																			array(
																				'id' => 'modpress-file-version-current-template',
																				'class' => 'modpress-file-version-current',
																			)
																		); ?>
																	</div>
																	<div class="col-md-12">
																		<?php echo FormFieldHelper::label(
																			'files[template][versions][template][description]',
																			__( 'Description', 'modpress' ),
																			array(
																				'id' => 'modpress-file-version-description-template',
																				'tooltip' => __( 'Sometimes you may want to provide additional context or instructions for a new file version.', 'modpress' )
																			)
																		);?>
																		<label class="form-label"><?php esc_html_e( 'Description', 'modpress' ); ?></label>
																		<?php echo FormFieldHelper::textarea(
																			'files[template][versions][template][description]',
																			'',
																			array( 
																				'class' => 'modpress-file-version-description w-100', 
																				'rows' => 3 
																			)
																		); ?>
																		<?php echo FormFieldHelper::form_text(
																			__('Provide a description or instructions for this version of the file.', 'modpress')
																		);?>
																	</div>
																	<div class="col-md-12">
																		<div class="d-flex justify-content-between align-items-center mb-2">
																			<?php echo FormFieldHelper::label(
																				'files[template][versions][template][locations]',
																				__( 'Locations', 'modpress' ),
																				array(
																					'id' => 'modpress-file-location-label-template',
																					'tooltip' => __( 'Add locations where this file version is available.', 'modpress' )
																				)
																			); ?>
																			<?php echo FormFieldHelper::button(
																				FAHelper::icon( 'plus' ) . ' ' . __( 'Add Location', 'modpress' ),
																				array(
																					'type' => 'button',
																					'class' => 'btn btn-sm btn-outline-primary',
																					'attributes' => array( 
																						'data-modpress-file-location-add' => '' 
																					),
																				)
																			); ?>
																		</div>
																		<div class="modpress-file-location-repeater" data-modpress-location-repeater></div>
																		<template data-modpress-file-location-template>
																			<div class="border rounded p-3 mb-2 modpress-file-location-item">
																				<input type="hidden" name="files[template][versions][template][locations][template][post_id]" value="0" />
																				<div class="row g-3">
																					<div class="col-md-7">
																						<?php echo FormFieldHelper::label(
																							'files[template][versions][template][locations][template][location_type]',
																							__( 'Location Type', 'modpress' ),
																							array( 
																								'tooltip' => __( 'Location types for the file location, help determine where the file is stored.', 'modpress' ) 
																							)
																						); ?>
																						<?php echo FormFieldHelper::bootstrap_select(
																							'files[template][versions][template][locations][template][location_type]',
																							array(
																								'data' => array(
																									'internal' => __( 'Internal', 'modpress' ),
																									'external' => __( 'External', 'modpress' ),
																								),
																								'selected' => 'internal',
																								'class' => 'modpress-file-location-type',
																							)
																						); ?>
																					</div>																	
																					<div class="col-md-2">
																						<?php echo FormFieldHelper::label(
																							'files[template][versions][template][locations][template][enabled]',
																							__( 'Enabled', 'modpress' ),
																							array( 
																								'tooltip' => __( 'Enable or disable this file location.', 'modpress' ) 
																							)
																						); ?>
																						<?php echo FormFieldHelper::switch(
																							'files[template][versions][template][locations][template][enabled]',
																							true,
																							__( 'Enabled', 'modpress' ),
																							array( 
																								'class' => 'modpress-file-location-enabled' 
																							)
																						); ?>
																					</div>
																					<div class="col-md-2">
																						<?php echo FormFieldHelper::label(
																							'files[template][versions][template][locations][template][primary]',
																							__( 'Primary', 'modpress' ),
																							array( 
																								'tooltip' => __( 'Tell ModPress if this location is the primary one.', 'modpress' ) 
																							)
																						); ?>
																						<?php echo FormFieldHelper::switch(
																							'files[template][versions][template][locations][template][primary]',
																							false,
																							__( 'Primary', 'modpress' ),
																							array( 
																								'class' => 'modpress-file-location-primary' 
																							)
																						); ?>
																					</div>
																					<div class="col-md-1 d-flex align-items-end justify-content-end">
																						<button type="button" class="btn btn-outline-danger modpress-file-location-remove" aria-label="<?php esc_attr_e( 'Remove location', 'modpress' ); ?>"><?php echo FAHelper::icon( 'trash' ); ?></button>
																					</div>
																					<div class="col-md-12 modpress-file-location-internal"
																						data-visible-when-field="location_type"
																						data-visible-when-value="internal">
																						<div class="row g-3">
																							<div class="col-md-4">
																								<?php echo FormFieldHelper::label(
																									'files[template][versions][template][locations][template][internal][provider]',
																									__( 'Provider', 'modpress' ),
																									array(
																										'tooltip' => __( 'Specify the provider for this internal location.', 'modpress' )
																									)
																								); ?>
																								<?php echo FormFieldHelper::bootstrap_select(
																									'files[template][versions][template][locations][template][internal][provider]',
																									array(
																										'data' => $mod_file_internal_options,
																										'class' => 'modpress-file-location-provider',
																										'id' => 'modpress-file-location-internal-provider'
																									)
																								); ?>
																							</div>
																						</div>
																						<div class="row g-3 d-none" data-file-location-provider-internal-attachment>
																							<div class="col-md-8">
																								<label class="form-label"><?php esc_html_e( 'Attachment ID', 'modpress' ); ?></label>
																								<?php echo WPMediaHelper::create(
																									'',
																									array(
																										'name' => 'files[template][versions][template][locations][template][attachment_id]',
																										'id' => 'modpress-file-location-attachment-template',
																										'button_text' => __( 'Select File', 'modpress' ),
																										'show_remove' => true,
																										'media_type' => 'file',
																										'return_value' => 'id',
																										'preview' => false,
																										'helper_text' => '',
																									),
																									array()
																								); ?>
																							</div>
																						</div>
																					</div>
																					<div class="col-md-12 modpress-file-location-external"
																						data-visible-when-field="location_type"
																						data-visible-when-value="external">
																						<div class="row g-3">
																							<div class="col-md-4">
																								<?php echo FormFieldHelper::label(
																									'files[template][versions][template][locations][template][host_id]',
																									__( 'External Location', 'modpress' )
																								); ?>
																								<?php echo FormFieldHelper::bootstrap_select(
																									'files[template][versions][template][locations][template][host_id]',
																									array(
																										'data' => $file_host_options,
																										'selected' => '',
																										'class' => 'modpress-file-location-host w-100',
																										'live_search' => true,
																									)
																								); ?>
																								<?php echo FormFieldHelper::form_text(
																									__( 'Select the mirror location for this file.', 'modpress' )
																								); ?>
																							</div>
																						</div>
																						<div class="row g-3">
																							<div class="col-md-12">
																								<?php echo FormFieldHelper::label(
																									'files[template][versions][template][locations][template][url]',
																									__( 'Mirror URL', 'modpress' ),
																									array( 
																										'tooltip' => __( 'Complete the url of the selected external mirror location.', 'modpress' )
																									)
																								); ?>
																								<?php echo FormFieldHelper::input_group(
																									'<span class="input-group-text" id="modpress-file-location-host-url"></span>'
																										.
																									FormFieldHelper::text_input(
																										'files[template][versions][template][locations][template][url]',
																										'',
																										array(
																											'class' => 'modpress-file-location-url'
																										)
																									)
																								);?>
																								<?php echo FormFieldHelper::form_text(
																									__( 'Complete the url of the selected external mirror location.', 'modpress' )
																								); ?>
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
													</div>
												</template>
											</div>
										</div>
									</div>
								</div>
							</template>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button(
								__( 'Cancel', 'modpress' ),
								array(
									'type' => 'button',
									'class' => 'btn btn-outline-secondary',
									'attributes' => array( 'data-bs-dismiss' => 'modal' )
								)
							); ?>
							<?php echo FormFieldHelper::button(
								__( 'Save File', 'modpress' ),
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
	 * Render the file type taxonomy tab.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @return void
	 */
	private function render_file_types_tab( string $taxonomy ): void {
		if ( '' === $taxonomy ) {
			return;
		}

		$terms_response = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);
		$total_terms = is_wp_error( $terms_response ) ? 0 : count( (array) $terms_response );
		?>
		<div class="d-flex align-items-center justify-content-between gap-3 mb-3">
			<div class="text-muted small"><?php echo esc_html( sprintf( _n( '%s entry', '%s entries', $total_terms, 'modpress' ), number_format_i18n( $total_terms ) ) ); ?></div>
			<div class="btn-group btn-group-sm" role="group" aria-label="<?php esc_attr_e( 'Taxonomy actions', 'modpress' ); ?>">
				<?php echo FormFieldHelper::button(
					FAHelper::icon( 'plus' ) . ' ' . __( 'Add New Type', 'modpress' ),
					array(
						'type' => 'button',
						'class' => 'btn btn-outline-primary',
						'raw' => true,
						'attributes' => array(
							'data-bs-toggle' => 'modal',
							'data-bs-target' => '#modpress-file-types-modal',
							'data-modpress-taxonomy-reset' => 'file_type',
						),
					)
				); ?>
			</div>
		</div>

		<div class="table-responsive">
			<?php echo DataTablesHelper::table(
				'modpress-file-type-table',
				array(
					array( 'field' => 'checkbox', 'title' => '', 'searchable' => false, 'orderable' => false ),
					array( 'field' => 'image', 'title' => __( 'Image', 'modpress' ), 'searchable' => false, 'orderable' => false ),
					array( 'field' => 'name', 'title' => __( 'Name', 'modpress' ) ),
					array( 'field' => 'slug', 'title' => __( 'Slug', 'modpress' ) ),
					array( 'field' => 'actions', 'title' => __( 'Actions', 'modpress' ), 'className' => 'text-end', 'searchable' => false, 'orderable' => false ),
				),
				array(),
				array(
					'class' => 'table align-middle mb-0',
					'source' => 'taxonomy',
					'taxonomy' => $taxonomy,
					'hide_empty' => false,
					'nonce_action' => 'modpress_file_type_table',
					'nonce_name' => 'nonce',
					'capability' => 'modpress_manager_mods_view',
					'serverSide' => true,
					'processing' => true,
					'pageLength' => 25,
					'checkboxSelection' => true,
				)
			); ?>
		</div>
		<div class="modal fade" id="modpress-file-types-modal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-lg modal-dialog-centered">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="modpress_save_file_type" />
						<input type="hidden" name="file_type_slug" value="<?php echo esc_attr( $taxonomy ); ?>" />
						<?php echo FormFieldHelper::input(
							'modpress-file-types-term-id',
							'',
							array(
								'type' => 'hidden',
								'id' => 'modpress-file-types-term-id',
							)
						); ?>
						<?php wp_nonce_field( 'modpress_save_file_type', 'modpress_file_type_nonce' ); ?>
						<div class="modal-header">
							<h3 class="modal-title h5"><?php esc_html_e( 'Add File Type', 'modpress' ); ?></h3>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'modpress' ); ?>"></button>
						</div>
						<div class="modal-body">
							<table class="table table-borderless mb-0">
								<tbody>
									<tr>
										<th scope="row" class="align-top text-nowrap pe-4">
											<?php echo FormFieldHelper::label(
												'modpress-file-types-name',
												__( 'File Type Uppercase', 'modpress' ),
												array(
													'description' => __( 'Enter the file type extension. e.g., "jpg", "png".', 'modpress' ),
													'tooltip'     => __( 'File type names are can be an uppercase version of file extensions.', 'modpress' ),
												)
										); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::text_input( 
												'modpress-file-types-name', 
												'', 
												array( 
													'id' => 'modpress-file-types-name', 
													'placeholder' => __( 'PNG', 'modpress' ),
													'class' => 'text-uppercase w-100'
												) 
											); ?>
										</td>
									</tr>
									<tr>
										<th scope="row" class="align-top text-nowrap pe-4">
											<?php echo FormFieldHelper::label(
												'modpress-file-types-slug',
												__( 'File Type Lowercase', 'modpress' ),
												array(
													'description' => __( 'Enter the lowercase file type extension. e.g., "jpg", "png".', 'modpress' ),
													'tooltip'     => __( 'File type slugs are generally lowercase versions of file extensions.', 'modpress' ),
												)
										); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::text_input( 
												'modpress-file-types-slug', 
												'', 
												array( 
													'id' => 'modpress-file-types-slug', 
													'placeholder' => __( 'png', 'modpress' ),
													'class' => 'text-lowercase w-100'
												) 
											); ?>
										</td>
									</tr>
									<tr>
										<th scope="row" class="align-top text-nowrap pe-4">
											<?php echo FormFieldHelper::label(
												'modpress-file-types-description',
												__( 'Description', 'modpress' ),
												array(
													'description' => __( 'Provide a description for the file type.', 'modpress' ),
													'tooltip'     => __( 'Provide a brief description for the file type, explaining which programs or contexts it is used in.', 'modpress' ),
												)
										); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::textarea( 
												'modpress-file-types-description', 
												'', 
												array( 
													'id' => 'modpress-file-types-description', 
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
												'modpress-file-types-image',
												__( 'Image', 'modpress' ),
												array(
													'description' => __( 'Please provide an image to represent the file type.', 'modpress' ),
													'tooltip'     => __( 'By providing an image, you help visually identify the file type.', 'modpress' ),
												)
										); ?>
										</th>
										<td>
											<?php echo WPMediaHelper::create(
												'',
												array(
													'name' => 'modpress-file-types-image',
													'id' => 'modpress-file-types-image',
													'button_text' => __( 'Choose Image', 'modpress' ),
													'show_remove' => true,
													'media_type' => 'image',
													'return_value' => 'url',
												),
												array(
													'alt' => __( 'File type image', 'modpress' ),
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
								FAHelper::icon( 'floppy-disk' ) . ' ' . __( 'Save', 'modpress' ), 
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
	 * Render the file host taxonomy tab.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @return void
	 */
	private function render_file_hosts_tab( string $taxonomy ): void {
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
			<div class="text-muted small"><?php echo esc_html( sprintf( _n( '%s entry', '%s entries', count( $terms ), 'modpress' ), number_format_i18n( count( $terms ) ) ) ); ?></div>
			<div class="btn-group btn-group-sm" role="group" aria-label="<?php esc_attr_e( 'Taxonomy actions', 'modpress' ); ?>">
				<?php echo FormFieldHelper::button(
					FAHelper::icon( 'plus' ) . ' ' . __( 'Add New Host', 'modpress' ),
					array(
						'type' => 'button',
						'class' => 'btn btn-outline-primary',
						'raw' => true,
						'attributes' => array(
							'data-bs-toggle' => 'modal',
							'data-bs-target' => '#modpress-file-hosts-modal',
							'data-modpress-taxonomy-reset' => 'file_host',
						),
					)
				); ?>
			</div>
		</div>

		<div class="table-responsive">
			<?php echo DataTablesHelper::table(
				'modpress-file-host-table',
				array(
					array( 
						'field' => 'checkbox', 
						'title' => '', 
						'searchable' => false, 
						'orderable' => false 
					),
					array( 
						'field' => 'image', 
						'title' => __( 'Image', 'modpress' ), 
						'searchable' => false, 
						'orderable' => false 
					),
					array( 
						'field' => 'name', 
						'title' => __( 'Name', 'modpress' ) 
					),
					array( 
						'field' => 'slug', 
						'title' => __( 'Slug', 'modpress' ) 
					),
					array( 
						'field' => 'url', 
						'title' => __( 'URL', 'modpress' ) 
					),
					array( 
						'field' => 'actions', 
						'title' => __( 'Actions', 'modpress' ), 
						'className' => 'text-end', 
						'searchable' => false, 
						'orderable' => false 
					),
				),
				array(),
				array(
					'class' => 'table align-middle mb-0',
					'source' => 'taxonomy',
					'taxonomy' => $taxonomy,
					'hide_empty' => false,
					'nonce_action' => 'modpress_file_host_table',
					'nonce_name' => 'nonce',
					'capability' => 'modpress_manager_mods_view',
					'serverSide' => true,
					'processing' => true,
					'pageLength' => 25,
					'checkboxSelection' => true,
				)
			); ?>
		</div>

		<div class="modal fade" id="modpress-file-hosts-modal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-lg modal-dialog-centered">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="modpress_save_file_host" />
						<input type="hidden" name="file_host_slug" value="<?php echo esc_attr( $taxonomy ); ?>" />
						<?php echo FormFieldHelper::input(
							'modpress-file-hosts-term-id',
							'',
							array(
								'type' => 'hidden',
								'id' => 'modpress-file-hosts-term-id',
							)
						); ?>
						<?php wp_nonce_field( 'modpress_save_file_host', 'modpress_file_host_nonce' ); ?>
						<div class="modal-header">
							<h3 class="modal-title h5"><?php esc_html_e( 'Add File Host', 'modpress' ); ?></h3>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'modpress' ); ?>"></button>
						</div>
						<div class="modal-body">
							<table class="table table-borderless mb-0">
								<tbody>
									<tr>
										<th scope="row" class="align-top text-nowrap pe-4">
											<?php echo FormFieldHelper::label(
												'modpress-file-hosts-name',
												__( 'Host Name', 'modpress' ),
												array(
													'description' => __( 'Enter the name of the host you want to add.', 'modpress' ),
													'tooltip'     => __( 'The name will be used to identify the host.', 'modpress' ),
												)
										); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::text_input( 
												'modpress-file-hosts-name', 
												'', 
												array( 
													'id' => 'modpress-file-hosts-name', 
													'placeholder' => __( 'Entry name', 'modpress' ),
													'class' => 'w-100'
												) 
											); ?>
										</td>
									</tr>
									<tr>
										<th scope="row" class="align-top text-nowrap pe-4">
											<?php echo FormFieldHelper::label(
												'modpress-file-hosts-slug',
												__( 'Slug', 'modpress' ),
												array(
													'description' => __( 'Enter a unique slug for the host.', 'modpress' ),
													'tooltip'     => __( 'The slug is a unique identifier for the host.', 'modpress' ),
												)
										); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::text_input( 
												'modpress-file-hosts-slug', 
												'', 
												array( 
													'id' => 'modpress-file-hosts-slug', 
													'placeholder' => __( 'entry-slug', 'modpress' ),
													'class' => 'text-lowercase w-100'
												) 
											); ?>
										</td>
									</tr>
									<tr>
										<th scope="row" class="align-top text-nowrap pe-4">
											<?php echo FormFieldHelper::label(
												'modpress-file-hosts-description',
												__( 'Host Description', 'modpress' ),
												array(
													'description' => __( 'Please provide a short description about the host.', 'modpress' ),
													'tooltip'     => __( 'This description will be used internally.', 'modpress' ),
												)
										); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::textarea( 
												'modpress-file-hosts-description', 
												'', 
												array( 
													'id' => 'modpress-file-hosts-description', 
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
												'modpress-file-hosts-url',
												__( 'Host URL', 'modpress' ),
												array(
													'description' => __( 'Please provide the first part of the host URL.', 'modpress' ),
													'tooltip'     => __( 'By providing the first part of the host URL, you ensure consistency when constructing full URLs for the files attached to your mods.', 'modpress' ),
												)
										); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::input( 
												'modpress-file-hosts-url', 
												'', 
												array( 
													'type' => 'url', 
													'id' => 'modpress-file-hosts-url', 
													'placeholder' => 'https://domain.com/base/path/url/',
													'class' => 'w-100' 
												) 
											); ?>
										</td>
									</tr>
									<tr>
										<th scope="row" class="align-top text-nowrap pe-4">
											<?php echo FormFieldHelper::label(
												'modpress-file-hosts-logo',
												__( 'Host Logo', 'modpress' ),
												array(
													'description' => __( 'Please provide a logo for the host.', 'modpress' ),
													'tooltip'     => __( 'This logo will be used to visually represent the host to users and will be a link to your file.', 'modpress' ),
												)
										); ?>
										</th>
										<td>
											<?php echo WPMediaHelper::create(
												'',
												array(
													'name' => 'modpress-file-hosts-logo',
													'id' => 'modpress-file-hosts-logo',
													'button_text' => __( 'Choose Image', 'modpress' ),
													'show_remove' => true,
													'media_type' => 'image',
													'return_value' => 'url',
												),
												array(
													'alt' => __( 'Host Logo', 'modpress' ),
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
								FAHelper::icon( 'floppy-disk' ) . ' ' . __( 'Save', 'modpress' ), 
								array( 
									'type' => 'submit', 
									'class' => 'btn btn-primary' 
								) 
							); ?>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Resolve the preferred post type when a pluralized custom post type is available.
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
	 * Resolve the preferred taxonomy when a custom pluralized taxonomy is available.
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
	 * Format file posts as DataTables rows.
	 *
	 * @param array<string,mixed> $row Post row.
	 * @param \WP_Post $post File post.
	 * @param array<string,mixed> $request DataTables request.
	 * @param array<string,mixed> $config Table configuration.
	 * @return array<string,mixed>
	 */
	public static function format_file_post_row( array $row, \WP_Post $post, array $request, array $config ): array {
		if ( 'modpress_file' !== (string) ( $config['post_type'] ?? $post->post_type ) ) {
			return $row;
		}
		$logical_files = get_posts( array(
			'post_type'      => 'modpress_file',
			'post_status'    => 'any',
			'post_parent'    => $post->ID,
			'posts_per_page' => -1,
			'meta_key'       => '_mp_entity_type',
			'meta_value'     => 'logical_file',
		) );
		$versions = array();
		$files_data = array();
		$logical_name = '';
		$first_logical_id = 0;
		foreach ( (array) $logical_files as $logical_file ) {
			if ( 0 === $first_logical_id ) {
				$first_logical_id = absint( $logical_file->ID );
			}
			$logical_name = $logical_file->post_title;
			$logical_versions_output = array();
			$logical_versions = get_posts( array(
				'post_type'      => 'modpress_file',
				'post_status'    => 'any',
				'post_parent'    => $logical_file->ID,
				'posts_per_page' => -1,
				'orderby'        => 'meta_value',
				'meta_key'       => '_mp_file_version',
				'order'          => 'DESC',
			) );
			foreach ( (array) $logical_versions as $child ) {
				$version = (string) get_post_meta( $child->ID, '_mp_file_version', true );
				$locations = array();
				$location_posts = get_posts( array(
					'post_type'      => 'modpress_file',
					'post_status'    => 'any',
					'post_parent'    => $child->ID,
					'posts_per_page' => -1,
					'meta_key'       => '_mp_entity_type',
					'meta_value'     => 'location',
				) );
				foreach ( (array) $location_posts as $location_post ) {
					$location_type = (string) get_post_meta( $location_post->ID, '_mp_location_type', true );
					$locations[] = array(
						'post_id' => $location_post->ID,
						'name' => $location_post->post_title,
						'location_type' => 'external' === $location_type ? 'external' : 'internal',
						'enabled' => (bool) get_post_meta( $location_post->ID, '_mp_location_enabled', true ),
						'primary' => (bool) get_post_meta( $location_post->ID, '_mp_location_primary', true ),
						'host_id' => absint( get_post_meta( $location_post->ID, '_mp_host_term_id', true ) ),
						'url' => (string) get_post_meta( $location_post->ID, '_mp_location_url', true ),
						'provider' => (string) get_post_meta( $location_post->ID, '_mp_location_provider', true ),
						'attachment_id' => absint( get_post_meta( $location_post->ID, '_mp_location_attachment_id', true ) ),
					);
				}
				$version_row = array(
					'post_id' => $child->ID,
					'name' => (string) get_post_meta( $child->ID, '_mp_file_name', true ) ?: $child->post_title,
					'version' => $version,
					'description' => (string) get_post_meta( $child->ID, '_mp_file_description', true ) ?: $child->post_content,
					'is_current' => (bool) get_post_meta( $child->ID, '_mp_is_current_version', true ),
					'locations' => $locations,
				);
				$logical_versions_output[] = $version_row;
				$versions[] = $version_row;
			}
			$files_data[] = array(
				'post_id' => $logical_file->ID,
				'name' => $logical_file->post_title,
				'category' => (string) get_post_meta( $logical_file->ID, '_mp_file_category', true ),
				'status' => (string) get_post_meta( $logical_file->ID, '_mp_file_status', true ),
				'description' => (string) get_post_meta( $logical_file->ID, '_mp_file_description', true ) ?: $logical_file->post_content,
				'versions' => $logical_versions_output,
			);
		}
		$row['checkbox'] = '<input type="checkbox" class="form-check-input modpress-row-checkbox" name="file_ids[]" value="' . esc_attr( (string) $post->ID ) . '" aria-label="' . esc_attr( sprintf( __( 'Select %s', 'modpress' ), $post->post_title ) ) . '" />';
		$row['mod'] = esc_html( $post->post_title );
		$row['files'] = esc_html( (string) count( $versions ) );
		$row['actions'] = '<div class="btn-group btn-group-sm" role="group" aria-label="' . esc_attr__( 'File actions', 'modpress' ) . '">'
			. FormFieldHelper::button(
				FAHelper::icon( 'box-archive' ),
				array(
					'type' => 'button',
					'class' => 'btn btn-outline-primary',
					'raw' => true,
					'attributes' => array(
						'data-bs-toggle' => 'modal',
						'data-bs-target' => '#modpress-file-modal',
						'data-modpress-file-id' => (string) $post->ID,
						'data-modpress-file-title' => $post->post_title,
						'data-modpress-file-logical-name' => $logical_name ?? '',
						'data-modpress-file-versions' => wp_json_encode( $versions ),
						'data-modpress-file-logical-id' => (string) $first_logical_id,
						'data-modpress-files' => wp_json_encode( $files_data ),
					),
				)
			)
			. '</div>';
		return $row;
	}
	/**
	 * Format file type terms as DataTables rows.
	 *
	 * @param array<string,mixed> $row Term row.
	 * @param \WP_Term $term Taxonomy term.
	 * @param array<string,mixed> $request DataTables request.
	 * @param array<string,mixed> $config Table configuration.
	 * @return array<string,mixed>
	 */
	public static function format_file_type_row( array $row, \WP_Term $term, array $request, array $config ): array {
		$taxonomy = (string) ( $config['taxonomy'] ?? 'modpress_file_type' );
		if ( 'modpress_file_type' !== $taxonomy ) {
			return $row;
		}
		$image_url = get_term_meta( $term->term_id, '_mp_image', true );
		$row['checkbox'] = '<input type="checkbox" class="form-check-input modpress-row-checkbox" data-taxonomy="' . esc_attr( $taxonomy ) . '" name="file_type_ids[]" value="' . esc_attr( (string) $term->term_id ) . '" aria-label="' . esc_attr( sprintf( __( 'Select %s', 'modpress' ), $term->name ) ) . '" />';
		$row['image'] = ! empty( $image_url )
			? '<img src="' . esc_url( $image_url ) . '" alt="' . esc_attr( $term->name ) . '" style="max-width:32px;max-height:32px;object-fit:cover;border-radius:4px;" />'
			: '<span class="text-muted">' . esc_html__( 'None', 'modpress' ) . '</span>';
		$row['name'] = esc_html( $term->name );
		$row['slug'] = esc_html( $term->slug );
		$row['actions'] = self::taxonomy_action_buttons(
			$taxonomy,
			$term,
			'image',
			'file_type'
		);
		return $row;
	}
	/**
	 * Format file host terms as DataTables rows.
	 *
	 * @param array<string,mixed> $row Term row.
	 * @param \WP_Term $term Taxonomy term.
	 * @param array<string,mixed> $request DataTables request.
	 * @param array<string,mixed> $config Table configuration.
	 * @return array<string,mixed>
	 */
	public static function format_file_host_row( array $row, \WP_Term $term, array $request, array $config ): array {
		$taxonomy = (string) ( $config['taxonomy'] ?? 'modpress_file_hosts' );
		if ( 'modpress_file_hosts' !== $taxonomy ) {
			return $row;
		}
		$image_url = get_term_meta( $term->term_id, '_mp_image', true );
		$term_url = get_term_meta( $term->term_id, '_mp_url', true );
		$row['checkbox'] = '<input type="checkbox" class="form-check-input modpress-row-checkbox" data-taxonomy="' . esc_attr( $taxonomy ) . '" name="file_host_ids[]" value="' . esc_attr( (string) $term->term_id ) . '" aria-label="' . esc_attr( sprintf( __( 'Select %s', 'modpress' ), $term->name ) ) . '" />';
		$row['image'] = ! empty( $image_url )
			? '<img src="' . esc_url( $image_url ) . '" alt="' . esc_attr( $term->name ) . '" style="max-width:32px;max-height:32px;object-fit:cover;border-radius:4px;" />'
			: '<span class="text-muted">' . esc_html__( 'None', 'modpress' ) . '</span>';
		$row['name'] = esc_html( $term->name );
		$row['slug'] = esc_html( $term->slug );
		$row['url'] = ! empty( $term_url )
			? '<a href="' . esc_url( $term_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( wp_parse_url( $term_url, PHP_URL_HOST ) ?: $term_url ) . '</a>'
			: '<span class="text-muted">' . esc_html__( 'No URL', 'modpress' ) . '</span>';
		$row['actions'] = self::taxonomy_action_buttons(
			$taxonomy,
			$term,
			$term_url,
			'file_host'
		);
		return $row;
	}
	/**
	 * Generate action buttons for taxonomy terms.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @param \WP_Term $term Taxonomy term.
	 * @param string $extra_value Extra value for the action (e.g., image URL or term URL).
	 * @param string $kind Kind of taxonomy ('file_type' or 'file_host').
	 * @return string HTML for action buttons.
	 */
	private static function taxonomy_action_buttons( string $taxonomy, \WP_Term $term, string $extra_value, string $kind ): string {
		$edit_modal = 'file_type' === $kind ? '#modpress-file-types-modal' : '#modpress-file-hosts-modal';
		$edit_action = 'file_type' === $kind ? 'file_type' : 'file_host';
		$image_url = get_term_meta( $term->term_id, '_mp_image', true );
		$delete_action = 'file_type' === $kind ? 'modpress_delete_file_type' : 'modpress_delete_file_host';
		$slug_field = 'file_type' === $kind ? 'file_type_slug' : 'file_host_slug';
		$ids_field = 'file_type' === $kind ? 'file_type_ids[]' : 'file_host_ids[]';
		$nonce_action = 'file_type' === $kind ? 'modpress_delete_file_type' : 'modpress_delete_file_host';
		$nonce_field = 'file_type' === $kind ? 'modpress_file_type_nonce' : 'modpress_file_host_nonce';
		$actions = '<div class="btn-group btn-group-sm" role="group">'
			. FormFieldHelper::button(
				FAHelper::icon( 'pen-to-square' ),
				array(
					'type' => 'button',
					'class' => 'btn btn-outline-secondary',
					'raw' => true,
					'attributes' => array(
						'data-bs-toggle' => 'modal',
						'data-bs-target' => $edit_modal,
						'data-modpress-taxonomy-edit' => $edit_action,
						'data-term-id' => (string) $term->term_id,
						'data-term-name' => $term->name,
						'data-term-slug' => $term->slug,
						'data-term-description' => $term->description,
						'data-term-image' => $image_url,
						'data-term-url' => 'file_host' === $kind ? $extra_value : '',
					),
				)
			)
			. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="btn-group btn-group-sm d-inline-flex">'
			. '<input type="hidden" name="action" value="' . esc_attr( $delete_action ) . '" />'
			. '<input type="hidden" name="' . esc_attr( $slug_field ) . '" value="' . esc_attr( $taxonomy ) . '" />'
			. '<input type="hidden" name="' . esc_attr( $ids_field ) . '" value="' . esc_attr( (string) $term->term_id ) . '" />'
			. wp_nonce_field( $nonce_action, $nonce_field, true, false )
			. FormFieldHelper::button(
				FAHelper::icon( 'trash' ),
				array(
					'type' => 'submit',
					'class' => 'btn btn-outline-danger',
					'raw' => true,
					'attributes' => array(
						'aria-label' => sprintf( __( 'Delete %s', 'modpress' ), $term->name ),
						'onclick' => 'return window.confirm(\'Delete this entry?\');',
					),
				)
			)
			. '</form></div>';
		return $actions;
	}
	/**
	 * Render the actions modal for a wiki or wiki page.
	 *
	 * @param string $action_type The type of action (e.g., 'delete-wiki').
	 * @param array $wiki The wiki data.
	 * @param array $wiki_page The wiki page data.
	 * @return void
	 * @since 1.0.0
	 */
	private function render_actions_modal(): void {

		?>

		<div class="modal fade" id="modpress-actions-modal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" data-actions-modal-title><?php esc_html_e( 'Confirm Action', 'modpress' ); ?></h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<form id="modpress-actions-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'modpress_delete_mod', '_wpnonce' ); ?>
						<input type="hidden" name="action" value="" />
						<input type="hidden" name="mod_id" value="0" />
						<div class="modal-body">
							<h5 data-actions-modal-body><?php esc_html_e( 'Are you sure you want to continue?', 'modpress' ); ?></h5>
							<div data-actions-mod-confirmation>
								<p>
									<?php echo FormFieldHelper::label(
										'confirm_delete_mod_data',
										__( 'Do you wish to delete the data attached to this mod?', 'modpress' ),
										array(
											'id' => 'confirm_delete_mod_data',
											'description' => __( 'By checking this, you will permanently delete all data attached to this mod.', 'modpress' ),
										)
									); ?>
								</p>
								<p>
									<?php echo FormFieldHelper::switch(
										'confirm_delete_mod_data',
										true,
										__( 'Delete attached data', 'modpress' ),
										array(
											'id' => 'confirm_delete_mod_data',
											'checked' => true,
										)
									); ?>
								</p>
							</div>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button(
								__( 'Cancel', 'modpress' ),
								array(
									'type' => 'button',
									'class' => 'btn btn-outline-secondary',
									'data-bs-dismiss' => 'modal',
								)
							); ?>
							<?php echo FormFieldHelper::button(
								__( 'Delete', 'modpress' ),
								array(
									'type' => 'submit',
									'class' => 'btn btn-outline-danger',
									'data-actions-modal-submit' => '',
								)
							);?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}
}
