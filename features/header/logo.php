<?php
/**
 * Create Logo Options settings page.
 *
 * @since 6.0
 */

class md_logo extends md_api {

	/**
	 * Add the site title and tagline look to Styles › Customize.
	 *
	 * @since 6.3
	 */

	public function actions() {
		add_filter( 'md_customize_sections', array( $this, 'customize_sections' ), 20 );
	}

	/**
	 * The Site Title & Tagline section, under Type.
	 *
	 * @since 6.3
	 */

	public function customize_sections( $sections ) {
		$sections['site-title'] = array(
			'group' => __( 'Typography', 'md' ),
			'label' => __( 'Site Title & Tagline', 'md' ),
			'description' => __( 'How your site title and tagline look when there\'s no logo image.', 'md' ),
			'keys' => array( array( 'logo', 'site_title' ), array( 'logo', 'site_tagline' ) ),
			'devices' => true,
			'callback' => array( $this, 'section' )
		);

		return $sections;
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
				'parent' => 'md_styles',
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
	 * Draw the Site Title & Tagline section.
	 *
	 * @since 6.3
	 */

	public function section() {
		$values = $this->design()->values();
		$defaults = $this->design()->defaults();

		include md_template( 'features', 'header/admin/logo-text', true );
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
