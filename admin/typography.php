<?php
/**
 * Create Site Design admin page.
 *
 * @since 5.0
 */

class md_typography extends md_api {

	/**
	 * Register admin page.
	 *
	 * @since 5.0
	 */

	public function register() {
		$fields = array();
		$groups = array( 'body', 'huge', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'sidebar', 'footer' );

		foreach ( $groups as $group ) {
			$fields[$group] = $this->fields->data->typography();

			if ( $group == 'body' ) {
				$fields[$group]['bold'] = array(
					'type' => 'select',
					'options' => array_keys( $this->fields->data->font_weights() )
				);
			}
		}

		return array(
			'admin_page' => array(
				'name' => __( 'Typography', 'md' ),
				'fields' => $fields
			)
		);
	}

	/**
	 * Add the Type sections to Styles › Customize.
	 *
	 * @since 6.3
	 */

	public function actions() {
		add_filter( 'md_customize_sections', array( $this, 'customize_sections' ), 10 );
	}

	/**
	 * The Type sections, each with desktop and mobile sizes.
	 *
	 * @since 6.3
	 */

	public function customize_sections( $sections ) {
		$group = __( 'Typography', 'md' );
		$type = array(
			'body' => array( __( 'Body', 'md' ), __( 'The main text across your site.', 'md' ), array( 'body' ) ),
			'headings' => array( __( 'Headings', 'md' ), __( 'H1 sets the font, weight, spacing and case that Huge and H2 to H6 inherit.', 'md' ), array( 'h1', 'huge' ) ),
			'smaller-headings' => array( __( 'H2 to H6', 'md' ), __( 'Sizes and overrides for smaller headings.', 'md' ), array( 'h2', 'h3', 'h4', 'h5', 'h6' ) ),
			'header-text' => array( __( 'Header Text', 'md' ), __( 'Text in your site header.', 'md' ), array( 'header' ) ),
			'sidebar-text' => array( __( 'Sidebar Text', 'md' ), __( 'Text in your sidebars.', 'md' ), array( 'sidebar' ) ),
			'footer-text' => array( __( 'Footer Text', 'md' ), __( 'Text in your site footer.', 'md' ), array( 'footer' ) )
		);

		foreach ( $type as $key => $section ) {
			$keys = array();

			foreach ( $section[2] as $area )
				$keys[] = array( 'typography', $area );

			$sections[$key] = array(
				'group' => $group,
				'label' => $section[0],
				'description' => $section[1],
				'keys' => $keys,
				'devices' => true,
				'callback' => array( $this, 'section' )
			);
		}

		return $sections;
	}

	/**
	 * Draw one Type section.
	 *
	 * @since 6.3
	 */

	public function section( $key ) {
		$design = $this->design();
		$values = $design->values();
		$defaults = $design->defaults();
		$defaults = $defaults['typography'];
		$own_values = $this->styles()->values( $this->styles()->editing() );
		$own = $own_values['typography'] ?? array();
		$areas = array(
			'header-text' => 'header',
			'sidebar-text' => 'sidebar',
			'footer-text' => 'footer'
		);
		$area = $areas[$key] ?? '';
		$template = $area ? 'type-area' : "type-$key";

		include md_template( "admin/customize/$template", true );
	}

}

new md_typography;
