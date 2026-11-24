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
				'name' => __( 'Design', 'md' ),
				'parent_slug' => 'md_settings',
				'position' => 1,
				'admin_header' => true,
				'tab_name' => __( 'Design', 'md' ),
				'self_tab' => true,
				'bar_actions' => array( $this, 'bar_actions' ),
				'fields' => $fields
			)
		);
	}

	/**
	 * The style switcher, in the save bar of the Design tabs that edit a style:
	 * Design and Logo, not Header or Styles.
	 *
	 * @since 6.3
	 */

	public function bar_actions() {
		$groups = md_design_groups();
		$tab = isset( $_GET['tab'] ) ? md_clean_id( sanitize_key( $_GET['tab'] ) ) : 'colors';
		$switcher = '';

		if ( isset( $groups[$tab] ) )
			$switcher = $this->switcher();

		return $switcher;
	}

	/**
	 * The switcher's markup: the edited style's name, a menu, and Save and preview while
	 * it isn't active.
	 *
	 * @since 6.3
	 */

	private function switcher() {
		$active = md_active_style();
		$editing = $this->styles()->editing();
		$inactive = $editing !== $active;
		$request = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$url = remove_query_arg( array( 'md_style', 'settings-updated' ), $request );
		$names = array( 'default' => __( 'Default', 'md' ) );
		$title = __( 'The style these settings edit', 'md' );
		$class = 'md-style-switcher';
		$items = '';
		$preview = '';

		foreach ( $this->styles()->all() as $slug => $style )
			$names[$slug] = $style['name'];

		foreach ( $names as $slug => $name ) {
			$href = $slug === $active ? $url : add_query_arg( 'md_style', $slug, $url );
			$current = $slug === $editing ? ' is-current' : '';
			$label = $slug === $active ? '<span class="md-badge is-success">' . esc_html__( 'Active', 'md' ) . '</span>' : '';
			$items .= '<a href="' . esc_url( $href ) . '" class="md-style-switcher-item' . $current . '" title="' . esc_attr( $name ) . '" data-md-style-switch><span class="md-style-switcher-name">' . esc_html( $name ) . '</span>' . $label . '</a>';
		}

		if ( $inactive ) {
			$title = __( 'Not active: your changes save to this style without changing your site', 'md' );
			$class .= ' is-inactive';
			$link = add_query_arg( 'md_style', $editing, home_url( '/' ) );
			$preview = '<a href="' . esc_url( $link ) . '" class="md-style-switcher-preview" target="_blank" title="' . esc_attr__( 'Save and preview', 'md' ) . '" data-md-style-preview><span class="dashicons dashicons-visibility" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Save and preview', 'md' ) . '</span></a>';
		}

		return '<div class="' . $class . '">' .
			'<details class="md-style-switcher-menu">' .
				'<summary title="' . esc_attr( $title ) . '"><span class="dashicons dashicons-art" aria-hidden="true"></span><b>' . esc_html( $names[$editing] ?? $editing ) . '</b></summary>' .
				'<div class="md-style-switcher-list">' .
					'<span class="md-style-switcher-heading">' . esc_html__( 'Edit style', 'md' ) . '</span>' .
					$items .
					'<span class="md-style-switcher-divider"></span>' .
					'<a href="' . esc_url( home_url( '/' ) ) . '" class="md-style-switcher-item" target="_blank"><span class="md-style-switcher-name">' . esc_html__( 'View site', 'md' ) . '</span><span class="dashicons dashicons-external" aria-hidden="true"></span></a>' .
					'<a href="' . esc_url( admin_url( 'admin.php?page=md_colors&tab=md_styles' ) ) . '" class="md-style-switcher-item" data-md-style-switch><span class="md-style-switcher-name">' . esc_html__( 'All Styles', 'md' ) . '</span></a>' .
				'</div>' .
			'</details>' .
			$preview .
			'<dialog class="md-style-switch-dialog">' .
				'<p>' . esc_html__( 'You have unsaved changes.', 'md' ) . '</p>' .
				'<div class="md-style-switch-actions">' .
					'<button type="button" class="button button-primary" data-md-switch="save">' . esc_html__( 'Save and switch', 'md' ) . '</button>' .
					'<button type="button" class="button" data-md-switch="discard">' . esc_html__( 'Discard and switch', 'md' ) . '</button>' .
					'<button type="button" class="button-link" data-md-switch="cancel">' . esc_html__( 'Cancel', 'md' ) . '</button>' .
				'</div>' .
			'</dialog>' .
		'</div>';
	}

	/**
	 * Draw Design as sections: the colors here, then the sections other
	 * screens add through md_design_sections.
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
		$sections = $this->color_sections();
		$sections = apply_filters( 'md_design_sections', $sections );
		$edits = $this->styles()->edits( $this->styles()->editing() );

		foreach ( $sections as $key => $section ) {
			$sections[$key]['callback'] = $section['callback'] ?? array( $this->fields, 'section_rows' );
			$sections[$key]['changed'] = $this->changed( $edits, $section['keys'] ?? array() );
		}

		$this->sections( $sections );
	}

	/**
	 * The Colors, Elements and Layout sections, each as groups of rows.
	 *
	 * @since 6.3
	 */

	private function color_sections() {
		$values = $this->design()->values();
		$effects = $this->design()->effects();
		$fonts = $this->design()->fonts( $values );
		$colors = __( 'Colors', 'md' );
		$elements = __( 'Elements', 'md' );
		$layout = __( 'Layout', 'md' );
		$cases = array(
			'uppercase' => __( 'Uppercase', 'md' ),
			'lowercase' => __( 'Lowercase', 'md' ),
			'capitalize' => __( 'Capitalize', 'md' )
		);
		$primary = array(
			'bg_color' => __( 'Primary', 'md' ),
			'text_color' => __( 'Primary Text', 'md' )
		);
		$secondary = array(
			'bg_color' => __( 'Secondary', 'md' ),
			'text_color' => __( 'Secondary Text', 'md' )
		);
		$primary = $this->color_rows( array( 'actions', 'primary' ), $primary );
		$secondary = $this->color_rows( array( 'actions', 'secondary' ), $secondary );
		$sections = array(
			'palette' => array(
				'icon' => 'dashicons-art',
				'group' => $colors,
				'label' => __( 'Palette', 'md' ),
				'description' => __( 'The colors your style is built from.', 'md' ),
				'keys' => array( array( 'colors', 'palette' ), array( 'colors', 'custom' ) ),
				'callback' => array( $this, 'palette' )
			),
			'site' => array(
				'icon' => 'dashicons-admin-appearance',
				'group' => $colors,
				'label' => __( 'Site Colors', 'md' ),
				'description' => __( 'Text, links and headings across your site.', 'md' ),
				'keys' => array( array( 'colors', 'site' ), array( 'colors', 'actions', 'status' ) ),
				'groups' => array(
					array(
						'label' => __( 'Page and Text', 'md' ),
						'description' => __( 'The page background and the text on it.', 'md' ),
						'rows' => $this->color_rows( array( 'site' ), array( 'bg_color', 'text_color', 'muted_text_color', 'contrast_text_color' ) )
					),
					array(
						'label' => __( 'Links', 'md' ),
						'description' => __( 'Links in your content, and quieter links in meta and sidebars.', 'md' ),
						'rows' => $this->color_rows( array( 'site' ), array( 'link_color', 'muted_link_color' ) )
					),
					array(
						'label' => __( 'Headings', 'md' ),
						'description' => __( 'H1 to H6, and headings that link, like post titles.', 'md' ),
						'rows' => $this->color_rows( array( 'site' ), array( 'headline_color', 'headline_link_color' ) )
					),
					array(
						'label' => __( 'Status', 'md' ),
						'description' => __( 'Errors, warnings and delete buttons.', 'md' ),
						'rows' => $this->color_rows( array( 'actions', 'status' ) )
					)
				)
			),
			'buttons' => array(
				'icon' => 'dashicons-button',
				'group' => $elements,
				'label' => __( 'Buttons', 'md' ),
				'description' => __( 'Colors and shape for every button.', 'md' ),
				'keys' => array( array( 'colors', 'actions', 'primary' ), array( 'colors', 'actions', 'secondary' ), array( 'effects', 'button_radius' ), array( 'effects', 'button_weight' ), array( 'effects', 'button_case' ), array( 'effects', 'button_shadow' ) ),
				'groups' => array(
					array(
						'label' => __( 'Colors', 'md' ),
						'description' => __( 'Primary is your main button; Secondary is for quieter actions.', 'md' ),
						'rows' => array_merge( $primary, $secondary )
					),
					array(
						'label' => __( 'Shape', 'md' ),
						'description' => __( 'Corners, weight and case for every button.', 'md' ),
						'rows' => array(
							array(
								'field' => 'button_radius',
								'args' => array(
									'id' => 'effects',
									'type' => 'range',
									'label' => __( 'Corner Radius', 'md' ),
									'placeholder' => (int) $effects['border_radius'],
									'min' => 0,
									'max' => 48
								)
							),
							array(
								'field' => 'button_weight',
								'args' => array(
									'id' => 'effects',
									'type' => 'select',
									'label' => __( 'Font Weight', 'md' ),
									'empty_label' => sprintf( __( 'Bold Text (%s)', 'md' ), $fonts['body']['bold'] ),
									'options' => $this->fields->data->font_weights()
								)
							),
							array(
								'field' => 'button_case',
								'args' => array(
									'id' => 'effects',
									'type' => 'select',
									'label' => __( 'Letter Case', 'md' ),
									'empty_label' => __( 'Normal', 'md' ),
									'options' => $cases
								)
							),
							array(
								'field' => 'button_shadow',
								'args' => array(
									'id' => 'effects',
									'type' => 'checkbox',
									'label' => '',
									'options' => array( 'remove' => __( 'Remove <b>Shadow</b>', 'md' ) )
								)
							)
						)
					)
				)
			),
			'header' => array(
				'icon' => 'dashicons-table-row-before',
				'group' => $elements,
				'label' => __( 'Header', 'md' ),
				'description' => __( 'Header bar colors.', 'md' ),
				'keys' => array( array( 'colors', 'header', 'bg_color' ), array( 'colors', 'header', 'text_color' ), array( 'colors', 'header', 'border_color' ) ),
				'groups' => array(
					array( 'rows' => $this->color_rows( array( 'header' ), array( 'bg_color', 'text_color', 'border_color' ) ) )
				)
			),
			'header-menu' => array(
				'icon' => 'dashicons-menu',
				'group' => $elements,
				'label' => __( 'Header Menu', 'md' ),
				'description' => __( 'Menu and submenu colors in your header.', 'md' ),
				'keys' => array( array( 'colors', 'header', 'menu' ), array( 'colors', 'header', 'submenu' ) ),
				'groups' => array(
					array(
						'label' => __( 'Menu', 'md' ),
						'description' => __( 'Links in the header bar.', 'md' ),
						'rows' => $this->color_rows( array( 'header', 'menu' ) )
					),
					array(
						'label' => __( 'Submenu', 'md' ),
						'description' => __( 'Dropdowns under menu items.', 'md' ),
						'rows' => $this->color_rows( array( 'header', 'submenu' ) )
					)
				)
			),
			'content' => array(
				'icon' => 'dashicons-text-page',
				'group' => $layout,
				'label' => __( 'Content', 'md' ),
				'description' => __( 'Colors for your content.', 'md' ),
				'keys' => array( array( 'colors', 'content' ) ),
				'groups' => array(
					array(
						'label' => __( 'Page', 'md' ),
						'description' => __( 'The area behind your posts and pages.', 'md' ),
						'rows' => $this->color_rows( array( 'content' ), array( 'main_bg_color', 'border_color' ) )
					),
					array(
						'label' => __( 'Content Box', 'md' ),
						'description' => __( 'The box your post or page sits in.', 'md' ),
						'rows' => $this->color_rows( array( 'content' ), array( 'box_bg_color', 'box_border_color', 'box_text_color', 'box_muted_text_color', 'box_link_color' ) )
					),
					array(
						'label' => __( 'Page Cover', 'md' ),
						'description' => __( 'The shade over a cover image.', 'md' ),
						'rows' => $this->color_rows( array( 'content' ), array( 'page_cover_overlay_color' ) )
					)
				)
			)
		);
		$areas = array(
			'sidebar' => array(
				'label' => __( 'Sidebar', 'md' ),
				'icon' => 'dashicons-align-pull-right'
			),
			'panel' => array(
				'label' => __( 'Panel', 'md' ),
				'icon' => 'dashicons-align-pull-left'
			),
			'footer' => array(
				'label' => __( 'Footer', 'md' ),
				'icon' => 'dashicons-table-row-after'
			)
		);

		foreach ( $areas as $area => $info ) {
			$name = strtolower( $info['label'] );
			$rows = $this->color_rows( array( $area ) );
			$sections[$area] = array(
				'icon' => $info['icon'],
				'group' => $layout,
				'label' => $info['label'],
				'description' => sprintf( __( 'Colors for your %s.', 'md' ), $name ),
				'keys' => array( array( 'colors', $area ) ),
				'groups' => array(
					array( 'rows' => $rows )
				)
			);
		}

		return $sections;
	}

	/**
	 * Color role rows under a path in the role tree: every role there, or the keys
	 * given, as a list or key => label to rename them.
	 *
	 * @since 6.3
	 */

	private function color_rows( $path, $fields = array() ) {
		$roles = $this->colors->path_value( $this->colors->roles, $path );
		$labels = array();
		$rows = array();

		if ( ! $fields )
			$fields = array_keys( $roles );

		if ( ! isset( $fields[0] ) ) {
			$labels = $fields;
			$fields = array_keys( $fields );
		}

		foreach ( $fields as $field ) {
			$options = $roles[$field];

			if ( isset( $labels[$field] ) )
				$options['label'] = $labels[$field];

			$field_path = array_merge( $path, array( $field ) );
			$rows[] = array(
				'field' => $field_path,
				'args' => $this->color_args( $field_path, $options )
			);
		}

		return $rows;
	}

	/**
	 * Draw the Palette section: the palette as tiles, then additional colors.
	 *
	 * @since 6.3
	 */

	public function palette() {
		$palette = $this->palette;
		$own_values = $this->styles()->values( $this->styles()->editing() );
		$own_colors = new md_design_colors( $own_values );
		$palette_defaults = array();

		foreach ( $own_colors->base_palette() as $color_key => $color )
			$palette_defaults[$color_key] = $color['hex'];

		include md_template( 'admin/palette', true );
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
	 * A color role's field arguments: its label, palette, literal or inherited
	 * default, and the label of the role it inherits from.
	 *
	 * @since 6.0 As color_field().
	 * @since 6.3 Returns the arguments.
	 */

	private function color_args( $path, $options ) {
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
			$args['auto_label'] = __( 'Best contrast', 'md' );
		}

		return $args;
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
