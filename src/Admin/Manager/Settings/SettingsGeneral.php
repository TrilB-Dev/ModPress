<?php
/**
 * Settings general fields.
 * @package ModPress
 * @subpackage Admin\Manager\Settings
 * @since 1.0.0
 */
//prettier-ignore
namespace ModPress\Admin\Manager\Settings;

use ModPress\Includes\Functions\Helpers\FormFieldHelper;
use ModPress\Includes\Functions\Helpers\PermalinkHelper;
use ModPress\Includes\Functions\Helpers\SanitizationHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SettingsGeneral {
	/**
	 * Render general ModPress settings fields.
	 *
	 * @param array<string, mixed> $values Current settings.
	 * @return void
	 * @since 1.0.0
	 */
	public function render( array $values ): void {
		$edit_capabilities = array(
			'general' => 'modpress_settings_general_edit',
		);
		$can_edit = isset( $edit_capabilities[ 'general' ] ) && current_user_can( $edit_capabilities[ 'general' ] );
		$root_name = isset( $values['root_name'] ) ? SanitizationHelper::text( (string) $values['root_name'] ) : '';
		$root_description = isset( $values['root_description'] ) ? SanitizationHelper::text( (string) $values['root_description'] ) : '';
		$mod_page_options     = $this->page_options( 'mod' );
		$mod_page_selected = isset( $values['mod_page'] ) ? SanitizationHelper::key( (string) $values['mod_page'] ) : '';
		$root_slug = isset( $values['root_slug'] ) ? SanitizationHelper::key( (string) $values['root_slug'] ) : '';
		$category_slug = isset( $values['category_slug'] ) ? SanitizationHelper::key( (string) $values['category_slug'] ) : '';
		$tag_slug = isset( $values['tag_slug'] ) ? SanitizationHelper::key( (string) $values['tag_slug'] ) : '';
		$permalink = isset( $values['permalink'] ) ? PermalinkHelper::sanitize_pattern( (string) $values['permalink'] ) : '';
		$token_definitions = array(
			'%mod_root%'   => __( 'The root of ModPress.', 'modpress' ),
			'%mod_type%'   => __( 'The Mod type taxonomy.', 'modpress' ),
			'%mod_tags%'   => __( 'The Mod tags taxonomy.', 'modpress' ),
			'%mod_groups%' => __( 'The custom Mod taxonomies.', 'modpress' ),
			'%mod_post%'   => __( 'The Mod post type.', 'modpress' ),
		);
		$enable_schema = ! empty( $values['enable_schema'] ?? true );
		?>
		<?php if ( $can_edit ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="modpress-settings-form">
			<input type="hidden" name="action" value="modpress_save_general_settings" />
			<input type="hidden" name="modpress_tab" value="general" />
			<?php wp_nonce_field( 'modpress_save_general_settings' ); ?>
		<?php endif; ?>
			<table class="form-table table align-middle modpress-settings-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label( 
								'modpress-root-name', 
								__( 'ModPress Root Name', 'modpress' ), 
								[
									'description' => __( 'The name used for the main ModPress area.', 'modpress' ),
									'tooltip' => __( 'This name appears in the admin interface and generated titles.', 'modpress' ),
								] 
							); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::text_input( 
								'modpress_general[root_name]', 
								$root_name, 
								[ 
									'id' => 'modpress-root-name',
									'class' => 'w-100',
								] 
							); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label( 
								'modpress-root-description', 
								__( 'ModPress Description', 'modpress' ), 
								[
									'description' => __( 'A short description for the ModPress knowledge base.', 'modpress' ),
									'tooltip' => __( 'This can be used by themes and integrations when describing the ModPress area.', 'modpress' ),
								] 
							); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::textarea( 
								'modpress_general[root_description]', 
								$root_description, 
								[ 
									'id' => 'modpress-root-description', 
									'rows' => 3,
									'class' => 'w-100',
								] 
							); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label( 
								'modpress-archive-title', 
								__( 'ModPress Archive Title', 'modpress' ), 
								[
									'description' => __( 'The title shown on ModPress archive and index views.', 'modpress' ),
									'tooltip' => __( 'Use a concise title that makes the documentation area clear to visitors.', 'modpress' ),
								] ); ?></th>
						<td>
							<?php echo FormFieldHelper::text_input( 
								'modpress_general[archive_title]', 
								$archive_title, 
								[ 
									'id' => 'modpress-archive-title',
									'class' => 'w-100',
								] 
							); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label( 
								'modpress-archive-description', 
								__( 'ModPress Archive Description', 'modpress' ), 
								[
									'description' => __( 'Supporting text shown on ModPress archive and index views.', 'modpress' ),
									'tooltip' => __( 'A short introduction helps visitors understand what they can find in the ModPress area.', 'modpress' ),
								] 
							); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::textarea( 
								'modpress_general[archive_description]', 
								$archive_description, 
								[ 
									'id' => 'modpress-archive-description', 
									'rows' => 3,
									'class' => 'w-100',
								] 
							); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label(
								'modpress-general-mod-page',
								__( 'Mod Page', 'modpress' ),
								array(
									'description' => __( 'Choose the page used to display the wiki content.', 'modpress' ),
									'tooltip'     => __( 'Choose the page that ModPress will use to display mod content.', 'modpress' ),
								)
							); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::bootstrap_select(
								'modpress_general[mod_page]',
								array(
									'data' => $mod_page_options,
									'selected' => $mod_page_selected,
									'id' => 'modpress-general-mod-page',
									'live_search' => true,
								)
							); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label( 
								'modpress-root-slug', 
								__( 'ModPress Root Slug', 'modpress' ), 
								[
									'description' => __( 'The URL slug for the ModPress root.', 'modpress' ),
									'tooltip' => __( 'Use lowercase letters, numbers, and hyphens for the most reliable URLs.', 'modpress' ),
								] 
							); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::text_input( 
								'modpress_general[root_slug]', 
								$root_slug, 
								[ 
									'id' => 'modpress-root-slug',
									'class' => 'w-100',
								] 
							); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label( 
								'modpress-category-slug', 
								__( 'Custom Category Slug', 'modpress' ), 
								[
									'description' => __( 'The URL slug used for ModPress categories.', 'modpress' ),
									'tooltip' => __( 'Changing this value flushes the WordPress rewrite rules.', 'modpress' ),
									'tooltip_type' => 'info',
								] 
							); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::text_input( 
								'modpress_general[category_slug]', 
								$category_slug, 
								[ 
									'id' => 'modpress-category-slug',
									'class' => 'w-100',
								] 
							); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label( 
								'modpress-tag-slug', 
								__( 'Custom Tags Slug', 'modpress' ), 
								[
									'description' => __( 'The URL slug used for ModPress tags.', 'modpress' ),
									'tooltip' => __( 'Changing this value flushes the WordPress rewrite rules.', 'modpress' ),
									'tooltip_type' => 'info',
								] 
							); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::text_input( 
								'modpress_general[tag_slug]', 
								$tag_slug, 
								[ 
									'id' => 'modpress-tag-slug',
									'class' => 'w-100',
								] 
							); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label( 
								'modpress-permalink', 
								__( 'ModPress Permalink', 'modpress' ), 
								[
									'description' => __( 'The permalink structure used by ModPress content.', 'modpress' ),
									'tooltip' => __( 'Choose a structure that remains readable and stable after publication.', 'modpress' ),
								] 
							); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::text_input( 
								'modpress_general[permalink]', 
								$permalink, 
								[ 
									'id' => 'modpress-permalink', 
									'data-permalink-field' => 'permalink',
									'class' => 'w-100',
								] 
							); ?>
							<div class="modpress-permalink-tokens mt-2" aria-label="<?php echo esc_attr__( 'Available permalink tokens', 'modpress' ); ?>">
								<?php foreach ( $token_definitions as $token => $description ) : ?>
									<?php echo FormFieldHelper::button(
										$token,
										[
											'class' => 'btn-sm btn-outline-secondary me-1 mb-1',
											'type' => 'button',
											'attributes' => [
												'data-permalink-token' => $token,
												'title' => $description,
											],
										]
									); ?>
								<?php endforeach; ?>
							</div>
							<div class="form-text"><?php echo esc_html__( 'Click a token to add it to the pattern. Tokens are inserted with a trailing slash and reappear when removed.', 'modpress' ); ?></div>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label( 
								'modpress-enable-schema', 
								__( 'Enable ModPress Schema', 'modpress' ), 
								[
									'description' => __( 'Allow themes and integrations to expose ModPress metadata.', 'modpress' ),
									'tooltip' => __( 'Keep this enabled when search engines and integrations should understand the ModPress structure.', 'modpress' ),
								] 
							); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::checkbox( 
								'modpress_general[enable_schema]', 
								'1', 
								__( 'Enable ModPress Schema', 'modpress' ), 
								[ 
									'id' => 'modpress-enable-schema', 
									'checked' => $enable_schema 
								] 
							); ?>
						</td>
					</tr>
				</tbody>
			</table>
			<?php if ( $can_edit ) : ?>
                <div class="modpress-settings-actions d-flex justify-content-end mt-3">
                    <?php echo FormFieldHelper::button( 
						__( 'Save Changes', 'modpress' ), 
						[
                            'type' => 'submit',
                            'name' => 'submit',
                            'class' => 'btn-primary',
                        ] 
					); ?>
                </div>
		</form>
        <?php endif; ?>
		
		<?php
	}
	/**
	 * Build a page select list with a create option when the page does not yet exist.
	 *
	 * @param string $page_key The page slug key to look up.
	 * @return array<int, array<string, string>>
	 */
	private function page_options( string $page_key ): array {
		$options = array(
			array(
				'value' => '',
				'label' => __( 'Select a page', 'modpress' ),
			),
		);

		if ( function_exists( 'get_pages' ) ) {
			$pages = get_pages( array( 'sort_column' => 'post_title', 'sort_order' => 'ASC' ) );
			if ( is_array( $pages ) ) {
				foreach ( $pages as $page ) {
					$options[] = array(
						'value' => (string) $page->ID,
						'label' => (string) get_the_title( $page ),
					);
				}
			}
		}

		$create_label = sprintf( __( 'Create %s page', 'modpress' ), ucfirst( str_replace( '-', ' ', $page_key ) ) );
		$options[] = array(
			'value' => 'create:' . $page_key,
			'label' => $create_label,
		);

		return $options;
	}
}
