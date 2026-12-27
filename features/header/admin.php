<?php
/**
 * Create Header Options settings page.
 *
 * @since 5.0
 */

class md_header extends md_api {

	/**
	 * Create admin page with registered fields.
	 *
	 * @since 5.0
	 */

	public function register() {
		$menus = $this->fields->data->menus();
		$links = $this->fields->data->links( array( 'sort' => 'save' ) );
		$builder = array_merge( array(
			'builder_type' => array(
				'type' => 'text',
				'options' => array_keys( $this->builder_items() )
			),
			'builder_area' => array(
				'type' => 'text',
				'options' => array_keys( $this->builder_areas() )
			),
			'name' => array( 'type' => 'text' ),
			'placeholder' => array( 'type' => 'text' ),
			'submit_text' => array( 'type' => 'text' ),
			'submenu_width' => array( 'type' => 'number' ),
			'menu' => array(
				'type' => 'select',
				'options' => $menus['ids'],
				'ref' => 'nav_menu'
			),
			'button_text' => array( 'type' => 'text' ),
			'show_as' => array(
				'type' => 'select',
				'options' => array( 'name' )
			),
			'label' => array( 'type' => 'text' ),
			'palette_switch' => array(
				'type' => 'select',
				'options' => array( 'hide' )
			)
		), $links );
		$builder['toggle']['options'] = array_merge( array( 'search' ), $builder['toggle']['options'] );

		return array(
			'admin_page' => array(
				'name' => __( 'Header', 'md' ),
				'parent' => 'md_colors',
				'order' => 3,
				'hide_tab' => true,
				'admin_header' => true,
				'fields' => array(
					'builder' => array(
						'type' => 'builder',
						'fields' => $builder
					),
					'layout' => array(
						'type' => 'radio',
						'label' => __( 'Layout', 'md' ),
						'options' => array( 'left', 'right', 'center' )
					),
					'layout_mobile' => array(
						'type' => 'radio',
						'label' => __( 'Mobile Layout', 'md' ),
						'options' => array( 'standard', 'expanded', 'scroll' )
					),
					'display' => array(
						'type' => 'checkbox',
						'label' => __( 'Display', 'md' ),
						'options' => array(
							'sticky' => __( 'Use <strong>Sticky</strong> Header', 'md' ),
							'site_title' => __( 'Remove <strong>Title</strong>', 'md' ),
							'site_tagline' => __( 'Remove <strong>Tagline</strong>', 'md' ),
							'hide_title_mobile' => __( 'Hide <strong>Title</strong> on mobile', 'md' ),
							'hide_tagline_mobile' => __( 'Hide <strong>Tagline</strong> on mobile', 'md' ),
							'align_tagline' => __( 'Show Title and Tagline on one line', 'md' ),
							'align_logo' => __( 'Show Logo on one line', 'md' )
						)
					)
				)
			)
		);
	}

	/**
	 * Get elements available to the Header builder.
	 *
	 * @since 6.0
	 */

	public function builder_items() {
		return apply_filters( 'md_header_builder_elements', array(
			'link' => array(
				'title' => __( 'Link', 'md' ),
				'subtitle' => true,
				'color' => '#2772af',
				'icon' => 'admin-links',
				'admin_callback' => array( $this->fields, 'builder_link' )
			),
			'search' => array(
				'title' => __( 'Search', 'md' ),
				'placeholder' => __( 'Search', 'md' ),
				'color' => '#41b141',
				'icon' => 'search',
				'admin_callback' => array( $this->fields, 'builder_search' )
			),
			'menu' => array(
				'title' => __( 'Menu', 'md' ),
				'icon' => 'menu',
				'admin_callback' => array( $this->fields, 'builder_menu' )
			),
			'style_chooser' => array(
				'title' => __( 'Style Chooser', 'md' ),
				'color' => '#8a5cc7',
				'icon' => 'admin-appearance',
				'admin_callback' => array( $this->fields, 'builder_style_chooser' )
			)
		) );
	}

	/**
	 * Areas of the Header builder.
	 *
	 * @since 6.2.3
	 */

	public function builder_areas() {
		return array(
			'primary' => array(
				'title' => __( 'Header', 'md' ),
				'description' => __( 'The main branding and navigation area at the top of every page.', 'md' ),
				'tab' => 'header'
			),
			'aside' => array(
				'title' => __( 'Header Aside', 'md' ),
				'description' => __( 'A secondary content area for the header area.', 'md' ),
				'tab' => 'header'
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
		$header = $values['header'];
		$defaults = $this->design()->defaults();

		include md_template( 'features', 'header/admin/header', true );
	}

}

new md_header;
