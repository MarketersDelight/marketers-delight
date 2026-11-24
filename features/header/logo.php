<?php
/**
 * Create Logo Options settings page.
 *
 * @since 6.0
 */

class md_logo extends md_api {

	/**
	 * Add the site title and tagline look to Design.
	 *
	 * @since 6.3
	 */

	public function actions() {
		add_filter( 'md_design_sections', array( $this, 'design_sections' ), 20 );
	}

	/**
	 * The Site Title & Tagline section, under Type.
	 *
	 * @since 6.3
	 */

	public function design_sections( $sections ) {
		$values = $this->design()->values();
		$defaults = $this->design()->defaults();
		$title = $defaults['logo']['site_title'];
		$section = array(
			'icon' => 'dashicons-admin-site-alt3',
			'group' => __( 'Typography', 'md' ),
			'label' => __( 'Site Title & Tagline', 'md' ),
			'description' => __( 'How your site title and tagline look when there\'s no logo image.', 'md' ),
			'keys' => array( array( 'logo', 'site_title' ), array( 'logo', 'site_tagline' ) ),
			'devices' => true,
			'callback' => array( $this->fields, 'section_rows' ),
			'groups' => array(
				array(
					'label' => __( 'Site Title', 'md' ),
					'description' => __( 'Your site name in the header.', 'md' ),
					'rows' => array(
						array(
							'field' => array( 'site_title', 'color' ),
							'args' => array(
								'default' => $values['colors']['header']['text_color'],
								'fallback_label' => __( 'Header Text', 'md' )
							)
						),
						array(
							'typography' => 'site_title',
							'args' => array(
								'font_size' => array( 'desktop' => $title['font_size']['desktop'] ),
								'line_height' => array( 'desktop' => $title['line_height']['desktop'] )
							)
						)
					)
				),
				array(
					'label' => __( 'Site Tagline', 'md' ),
					'description' => __( 'The line under your site name.', 'md' ),
					'rows' => array(
						array(
							'field' => array( 'site_tagline', 'color' ),
							'args' => array(
								'default' => $values['colors']['site']['muted_text_color'],
								'fallback_label' => __( 'Site Muted Text', 'md' )
							)
						),
						array( 'typography' => 'site_tagline' )
					)
				)
			)
		);
		$position = array_search( 'body', array_keys( $sections ), true );
		$after = $position === false ? count( $sections ) : $position + 1;
		$before = array_slice( $sections, 0, $after, true );
		$rest = array_slice( $sections, $after, null, true );
		$before['site-title'] = $section;

		return array_merge( $before, $rest );
	}

	/**
	 * Register admin settings.
	 *
	 * @since 6.0
	 */

	public function register() {
		$typography = $this->fields->data->typography();
		$fields = array(
			'site_title' => array_merge( array(
				'text' => array(
					'type' => 'text',
					'label' => __( 'Site Title', 'md' )
				),
				'color' => array(
					'type' => 'color',
					'label' => __( 'Color', 'md' )
				)
			), $typography ),
			'site_tagline' => array_merge( array(
				'text' => array(
					'type' => 'text',
					'label' => __( 'Site Tagline', 'md' )
				),
				'color' => array(
					'type' => 'color',
					'label' => __( 'Color', 'md' )
				)
			), $typography ),
			'logo' => array(
				'type' => 'upload',
				'upload_type' => 'media',
				'label' => __( 'Logo', 'md' )
			),
			'logo_alt' => array(
				'type' => 'upload',
				'upload_type' => 'media',
				'label' => __( 'Logo on dark backgrounds', 'md' )
			),
			'logo_width' => array(
				'desktop' => array(
					'type' => 'range',
					'max' => 500,
					'label' => sprintf( __( 'Logo Width%s', 'md' ), ' (desktop)' )
				),
				'mobile' => array(
					'type' => 'range',
					'max' => 500,
					'label' => sprintf( __( 'Logo Width%s', 'md' ), ' (mobile)' )
				)
			),
			'logo_html' => array(
				'type' => 'code',
				'label' => __( 'Logo HTML code', 'md' )
			),
			'logo_html_display' => array(
				'type' => 'checkbox',
				'label' => __( 'Custom logo', 'md' ),
				'options' => array(
					'enable' => __( 'Enable custom logo HTML', 'md' )
				)
			)
		);
		return array(
			'admin_page' => array(
				'name' => __( 'Logo', 'md' ),
				'parent' => 'md_colors',
				'order' => 2,
				'admin_header' => true,
				'hide_tab' => true,
				'fields' => $fields
			)
		);
	}

	/**
	 * Build Layout admin page fields.
	 *
	 * @since 5.0
	 */

	public function admin_page() {
		$values = $this->design()->values();
		$defaults = $this->design()->defaults();;

		include md_template( 'features', 'header/admin/logo', true );
	}

	/**
	 * Extra JS for radio toggle fields on this page.
	 *
	 * @since 6.0
	 */

	public function admin_scripts() { ?>
		<script>
			document.getElementById( 'marketers_delight_logo_logo_html_display_enable' ).onchange = function( e ) {
				jQuery( '.md-header-logo' ).toggleClass( 'md-has-logo-html' );
			};
		</script>
	<?php }

}

new md_logo;
