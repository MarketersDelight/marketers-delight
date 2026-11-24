<?php
/**
 * Create Site Design admin page.
 *
 * @since 5.0
 */

class md_colors extends md_api {

	// Setup properties

	private $colors;
	private $palette;
	private $resolved;

	/**
	 * Register admin page.
	 *
	 * @since 5.0
	 */

	public function register() {
		$this->colors = new md_design_colors;
		$this->palette = $this->colors->base_palette();

		$fields = $this->build_color_fields( $this->colors->roles );
		foreach ( array_keys( $this->palette ) as $key )
			$fields['palette'][$key]['hex'] = array( 'type' => 'color', 'hex_only' => true );
		$fields['custom'] = array(
			'type' => 'group',
			'label' => __( 'Additional Colors', 'md' ),
			'fields' => array(
				'hex' => array(
					'type' => 'color',
					'hex_only' => true,
					'label' => __( 'Color', 'md' )
				),
				'name' => array(
					'type' => 'text',
					'label' => __( 'Name', 'md' )
				),
				'key' => array(
					'type' => 'text',
					'label' => __( 'Key', 'md' )
				)
			)
		);

		return array(
			'admin_page' => array(
				'name' => __( 'Customize', 'md' ),
				'parent' => 'md_styles',
				'admin_header' => true,
				'order' => 1,
				'hide_tab' => true,
				'fields' => $fields
			)
		);
	}

	/**
	 * Draw Styles › Customize as sections: the colors here, then the sections other
	 * screens add through md_customize_sections.
	 *
	 * @since 5.0
	 * @since 6.3 Sections.
	 */

	public function admin_page() {
		$source = $this->styles()->editing_source();
		$this->colors = new md_design_colors( $source );
		$values = $this->design()->values();
		$this->resolved = $values['colors'];
		$this->palette = $this->colors->base_palette();
		$colors = __( 'Colors', 'md' );
		$elements = __( 'Elements', 'md' );
		$layout = __( 'Layout', 'md' );
		$sections = array(
			'palette' => array(
				'group' => $colors,
				'label' => __( 'Palette', 'md' ),
				'description' => __( 'Your brand colors. Every other color starts from these.', 'md' ),
				'keys' => array( array( 'colors', 'palette' ), array( 'colors', 'custom' ) )
			),
			'site' => array(
				'group' => $colors,
				'label' => __( 'Site Colors', 'md' ),
				'description' => __( 'Text, links and headings across your site.', 'md' ),
				'keys' => array( array( 'colors', 'site' ), array( 'colors', 'actions', 'status' ) )
			),
			'buttons' => array(
				'group' => $elements,
				'label' => __( 'Buttons', 'md' ),
				'description' => __( 'Colors and shape for every button.', 'md' ),
				'keys' => array( array( 'colors', 'actions', 'primary' ), array( 'colors', 'actions', 'secondary' ), array( 'effects', 'button_radius' ), array( 'effects', 'button_weight' ), array( 'effects', 'button_case' ), array( 'effects', 'button_shadow' ) )
			),
			'header' => array(
				'group' => $elements,
				'label' => __( 'Header', 'md' ),
				'description' => __( 'Header bar colors.', 'md' ),
				'keys' => array( array( 'colors', 'header', 'bg_color' ), array( 'colors', 'header', 'text_color' ), array( 'colors', 'header', 'border_color' ) )
			),
			'header-menu' => array(
				'group' => $elements,
				'label' => __( 'Header Menu', 'md' ),
				'description' => __( 'Menu and submenu colors in your header.', 'md' ),
				'keys' => array( array( 'colors', 'header', 'menu' ), array( 'colors', 'header', 'submenu' ) )
			)
		);
		$areas = array(
			'content' => __( 'Content', 'md' ),
			'sidebar' => __( 'Sidebar', 'md' ),
			'panel' => __( 'Panel', 'md' ),
			'footer' => __( 'Footer', 'md' )
		);

		foreach ( $areas as $area => $label )
			$sections[$area] = array(
				'group' => $layout,
				'label' => $label,
				'description' => sprintf( __( 'Colors for your %s.', 'md' ), strtolower( $label ) ),
				'keys' => array( array( 'colors', $area ) )
			);

		$sections = apply_filters( 'md_customize_sections', $sections );
		$edits = $this->styles()->edits( $this->styles()->editing() );

		foreach ( $sections as $key => $section ) {
			$sections[$key]['callback'] = $section['callback'] ?? array( $this, 'section' );
			$sections[$key]['changed'] = $this->changed( $edits, $section['keys'] ?? array() );
		}

		$this->sections( $sections );
	}

	/**
	 * Draw one of the color sections.
	 *
	 * @since 6.3
	 */

	public function section( $key ) {
		$options = $this->colors->roles;
		$palette = $this->palette;
		$own_values = $this->styles()->values( $this->styles()->editing() );
		$own_colors = new md_design_colors( $own_values );
		$palette_defaults = array();
		$values = $this->design()->values();
		$effects = $this->design()->effects();
		$fonts = $this->design()->fonts( $values );
		$bold = $fonts['body']['bold'];
		$template = in_array( $key, array( 'content', 'sidebar', 'panel', 'footer' ), true ) ? 'area' : $key;

		foreach ( $own_colors->base_palette() as $color_key => $color )
			$palette_defaults[$color_key] = $color['hex'];

		include md_template( "admin/customize/$template", true );
	}

	/**
	 * Whether the edited style has saved values at any of a section's paths.
	 *
	 * @since 6.3
	 */

	private function changed( $edits, $paths ) {
		$changed = false;

		foreach ( $paths as $path ) {
			$value = $edits;

			foreach ( $path as $key )
				$value = is_array( $value ) && isset( $value[$key] ) ? $value[$key] : null;

			if ( ! empty( $value ) || $value === 0 || $value === '0' )
				$changed = true;
		}

		return $changed;
	}

	/**
	 * Turn the color roles into the field schema that sanitizes saved Design
	 * settings. Palette defaults keep a `palette` marker, so picking that swatch
	 * saves no override.
	 *
	 * @since 6.0
	 */

	private function build_color_fields( $roles ) {
		if ( array_key_exists( 'default', $roles ) ) {
			$field = array( 'type' => 'color' );
			$default = $roles['default'];

			if ( isset( $this->palette[$default] ) )
				$field['palette'] = $default;
			else
				$field['default'] = $default;

			return $field;
		}

		$fields = array();

		foreach ( $roles as $key => $children )
			$fields[$key] = $this->build_color_fields( $children );

		return $fields;
	}

	/**
	 * Turn one role into color picker arguments: its palette, literal or
	 * inherited default, and the label of the role it inherits from.
	 *
	 * @since 6.0
	 */

	public function color_field( $path, $options ) {
		$source = $options['default'];
		$palette = isset( $this->palette[$source] ) ? $source : '';

		if ( ! empty( $options['inherit'] ) )
			$default = $this->colors->path_value( $this->resolved, $options['inherit'] );
		elseif ( $palette )
			$default = $this->palette[$palette]['hex'];
		else
			$default = $source;

		$args = array(
			'label' => $this->role_label( $options['label'] ),
			'default' => $default
		);

		if ( $palette )
			$args['palette'] = $palette;

		if ( ! empty( $options['inherit'] ) )
			$args['fallback_label'] = $this->role_label( $this->colors->role_label( $options['inherit'] ) );

		if ( ! empty( $options['auto'] ) && in_array( md_setting( array_merge( array( 'colors' ), $path ) ), array( '', null ), true ) ) {
			$args['default'] = $this->colors->path_value( $this->resolved, $path );
			$args['auto_label'] = __( 'Best contrast on background', 'md' );
		}

		$this->fields->field( $path, $args );
	}

	/**
	 * A role's label, translated. Roles keep plain labels because they load
	 * outside the admin too; listing them here gets them translated.
	 *
	 * @since 6.2
	 */

	private function role_label( $label ) {
		$labels = array(
			'Background' => __( 'Background', 'md' ),
			'Border' => __( 'Border', 'md' ),
			'Box Border' => __( 'Box Border', 'md' ),
			'Content Border' => __( 'Content Border', 'md' ),
			'Content Box' => __( 'Content Box', 'md' ),
			'Contrast Text' => __( 'Contrast Text', 'md' ),
			'Danger' => __( 'Danger', 'md' ),
			'Headline Links' => __( 'Headline Links', 'md' ),
			'Headlines' => __( 'Headlines', 'md' ),
			'Hover Background' => __( 'Hover Background', 'md' ),
			'Links' => __( 'Links', 'md' ),
			'Links Active' => __( 'Links Active', 'md' ),
			'Links Hover' => __( 'Links Hover', 'md' ),
			'Main Background' => __( 'Main Background', 'md' ),
			'Muted Links' => __( 'Muted Links', 'md' ),
			'Muted Text' => __( 'Muted Text', 'md' ),
			'Page Cover Overlay' => __( 'Page Cover Overlay', 'md' ),
			'Text' => __( 'Text', 'md' ),
			'Title' => __( 'Title', 'md' ),
			'Title Link' => __( 'Title Link', 'md' ),
			'Warning' => __( 'Warning', 'md' )
		);

		return $labels[$label] ?? $label;
	}

}

new md_colors;
