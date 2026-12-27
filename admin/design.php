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
	private $palettes;

	/**
	 * The Reset links, through admin-post.php.
	 *
	 * @since 6.3
	 */

	public function actions() {
		add_action( 'admin_post_md_design_reset', array( $this, 'reset' ) );
	}

	/**
	 * Register admin page.
	 *
	 * @since 5.0
	 */

	public function register() {
		$this->colors = new md_design_colors;
		$this->palette = $this->colors->base_palette();

		$fields = $this->build_color_fields( $this->colors->roles );

		foreach ( array_keys( $this->palette ) as $key ) {
			$fields['palette'][$key]['hex'] = array( 'type' => 'color', 'hex_only' => true );
			$fields['alternate'][$key]['hex'] = array( 'type' => 'color', 'hex_only' => true );
		}

		$fields['light_dark'] = array(
			'type' => 'select',
			'options' => array( 'main', 'alternate' )
		);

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
	 * Design and Logo, not Header or Icons.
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
		$names = array( 'default' => __( 'Marketers Delight', 'md' ) );
		$title = __( 'The style these settings edit', 'md' );
		$class = 'md-style-switcher';
		$items = '';
		$preview = '';
		$reset = '';

		foreach ( $this->styles()->all() as $slug => $style )
			$names[$slug] = $style['name'];

		foreach ( $names as $slug => $name ) {
			$href = $slug === $active ? $url : add_query_arg( 'md_style', $slug, $url );
			$current = $slug === $editing ? ' is-current' : '';
			$label = $slug === $active ? '<span class="md-badge is-success">' . esc_html__( 'Default', 'md' ) . '</span>' : '';
			$items .= '<a href="' . esc_url( $href ) . '" class="md-style-switcher-item' . $current . '" title="' . esc_attr( $name ) . '" data-md-style-switch><span class="md-style-switcher-name">' . esc_html( $name ) . '</span>' . $label . '</a>';
		}

		if ( $this->styles()->edits( $editing ) ) {
			$confirm = sprintf( __( 'Clear every change to %s? It goes back to the style\'s own values.', 'md' ), $names[$editing] ?? $editing );
			$reset = '<a href="' . esc_url( $this->reset_url( $editing, array() ) ) . '" class="md-style-switcher-item md-style-switcher-reset" data-md-confirm="' . esc_attr( $confirm ) . '"><span class="md-style-switcher-name">' . esc_html__( 'Reset All Changes', 'md' ) . '</span></a>';
		}

		if ( $inactive ) {
			$title = __( 'Not your default: your changes save to this style without changing your site', 'md' );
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
					$reset .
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
		$this->palettes = new md_palettes;
		$sections = $this->color_sections();
		$sections = apply_filters( 'md_design_sections', $sections );
		$sections = $this->add_buttons( $sections );
		$editing = $this->styles()->editing();
		$edits = $this->styles()->edits( $editing );

		foreach ( $sections as $key => $section ) {
			$sections[$key]['callback'] = $section['callback'] ?? array( $this->fields, 'section_rows' );
			$sections[$key]['changed'] = $this->changed( $edits, $section['keys'] ?? array() );
			$sections[$key]['reset'] = '';
			$sections[$key]['reset_confirm'] = sprintf( __( 'Clear your changes to %s?', 'md' ), $section['label'] );

			if ( $sections[$key]['changed'] )
				$sections[$key]['reset'] = $this->reset_url( $editing, $section['keys'] );
		}

		md_admin::sections( $sections, $this->fields );
	}

	/**
	 * The Colors, Elements and Site sections, each as groups of rows.
	 *
	 * @since 6.3
	 */

	private function color_sections() {
		$colors = __( 'Colors', 'md' );
		$site = __( 'Site', 'md' );
		$editing = $this->styles()->editing();
		$starts = array(
			'main' => __( 'Light', 'md' ),
			'alternate' => __( 'Dark', 'md' )
		);
		$light_dark = array();

		if ( $this->palettes->scheme( $editing ) === 'dark' )
			$starts = array(
				'alternate' => __( 'Light', 'md' ),
				'main' => __( 'Dark', 'md' )
			);

		if ( $this->palettes->differs( $editing ) )
			$light_dark = array(
				'label' => __( 'Light and Dark', 'md' ),
				'description' => __( 'One of this style\'s palettes is light and the other dark.', 'md' ),
				'rows' => array(
					array(
						'field' => 'light_dark',
						'args' => array(
							'type' => 'select',
							'label' => __( 'Visitors See First', 'md' ),
							'description' => __( 'What visitors see until they pick light or dark with the Style Chooser. Their device\'s setting shows dark to visitors whose device is in dark mode, and light to everyone else.', 'md' ),
							'empty_label' => __( 'Their device\'s setting', 'md' ),
							'options' => $starts
						)
					)
				)
			);

		$sections = array(
			'palette' => array(
				'icon' => 'dashicons-art',
				'group' => $colors,
				'label' => __( 'Palette', 'md' ),
				'description' => __( 'The colors your style is built from.', 'md' ),
				'keys' => array( array( 'colors', 'palette' ), array( 'colors', 'alternate' ), array( 'colors', 'custom' ) ),
				'head' => array( $this, 'palette_switch' ),
				'callback' => array( $this, 'palette' )
			),
			'site' => array(
				'icon' => 'dashicons-admin-appearance',
				'group' => $colors,
				'label' => __( 'Global', 'md' ),
				'description' => __( 'Text, links and headings across your site.', 'md' ),
				'keys' => array( array( 'colors', 'site' ), array( 'colors', 'light_dark' ), array( 'colors', 'actions', 'status' ) ),
				'groups' => array(
					array( 'rows' => $this->color_rows( array( 'site' ), array( 'bg_color', 'text_color', 'muted_text_color', 'contrast_text_color' ) ) ),
					array(
						'label' => __( 'Links', 'md' ),
						'description' => __( 'Links in your content, and quieter links in meta and sidebars.', 'md' ),
						'rows' => $this->color_rows( array( 'site' ), array( 'link_color', 'muted_link_color' ) )
					),
					array(
						'label' => __( 'Accent', 'md' ),
						'description' => __( 'Emphasized words, ledes and your logo\'s accent.', 'md' ),
						'rows' => $this->color_rows( array( 'site' ), array( 'accent_color' ) )
					),
					array(
						'label' => __( 'Headings', 'md' ),
						'description' => __( 'H1 to H6, and headings that link, like post titles.', 'md' ),
						'rows' => $this->color_rows( array( 'site' ), array( 'headline_color', 'headline_link_color' ) )
					),
					array(
						'label' => __( 'Status', 'md' ),
						'description' => __( 'Errors, warnings, delete buttons and good news.', 'md' ),
						'rows' => $this->color_rows( array( 'actions', 'status' ) )
					)
				)
			),
			'header' => array(
				'icon' => 'dashicons-table-row-before',
				'group' => $site,
				'label' => __( 'Header', 'md' ),
				'description' => __( 'Header bar, menu and submenu colors.', 'md' ),
				'keys' => array( array( 'colors', 'header' ) ),
				'groups' => array(
					array( 'rows' => $this->color_rows( array( 'header' ), array( 'bg_color', 'text_color', 'border_color' ) ) ),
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
				'group' => $site,
				'label' => __( 'Content', 'md' ),
				'description' => __( 'Colors for your content.', 'md' ),
				'keys' => array( array( 'colors', 'content' ) ),
				'groups' => array(
					array( 'rows' => $this->color_rows( array( 'content' ), array( 'main_bg_color', 'border_color' ) ) ),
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
		$sections['sidebar'] = array(
			'icon' => 'dashicons-align-pull-right',
			'group' => $site,
			'label' => __( 'Sidebar and Panel', 'md' ),
			'description' => __( 'Colors for your sidebar and widget panel.', 'md' ),
			'keys' => array( array( 'colors', 'sidebar' ), array( 'colors', 'panel' ) ),
			'groups' => array(
				array(
					'label' => __( 'Sidebar', 'md' ),
					'description' => __( 'The column beside your content.', 'md' ),
					'rows' => $this->color_rows( array( 'sidebar' ) )
				),
				array(
					'label' => __( 'Panel', 'md' ),
					'description' => __( 'The widget panel on the left or right edge of the page.', 'md' ),
					'rows' => $this->color_rows( array( 'panel' ) )
				)
			)
		);
		$sections['footer'] = array(
			'icon' => 'dashicons-table-row-after',
			'group' => $site,
			'label' => __( 'Footer', 'md' ),
			'description' => __( 'Colors for your footer.', 'md' ),
			'keys' => array( array( 'colors', 'footer' ) ),
			'groups' => array(
				array( 'rows' => $this->color_rows( array( 'footer' ) ) )
			)
		);

		if ( $light_dark )
			array_splice( $sections['site']['groups'], 1, 0, array( $light_dark ) );

		return $sections;
	}

	/**
	 * Put Buttons before the first section in the Elements group, or last.
	 *
	 * @since 6.3
	 */

	private function add_buttons( $sections ) {
		$elements = __( 'Elements', 'md' );
		$groups = array_column( $sections, 'group' );
		$position = array_search( $elements, $groups, true );

		if ( $position === false )
			$position = count( $sections );

		$before = array_slice( $sections, 0, $position, true );
		$after = array_slice( $sections, $position, null, true );
		$before['buttons'] = $this->button_section();

		return array_merge( $before, $after );
	}

	/**
	 * The Buttons section, first in the Elements group with Forms and Effects.
	 *
	 * @since 6.3
	 */

	private function button_section() {
		$values = $this->design()->values();
		$effects = $this->design()->effects();
		$fonts = $this->design()->fonts( $values );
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
		$section = array(
			'icon' => 'dashicons-button',
			'group' => __( 'Elements', 'md' ),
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
								'options' => $this->fields->data->letter_cases()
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
		);

		return $section;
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
		$editing = $this->styles()->editing();
		$style_values = $this->styles()->values( $editing );
		$style_colors = new md_design_colors( $style_values );
		$alternate = $this->palettes->alternate( $editing );
		$source = $this->styles()->editing_source();
		$hex_roles = $this->hex_roles( $this->colors->roles, $source['colors'] ?? array(), array() );
		$palette_defaults = array();
		$alternate_defaults = array();
		$current = array();

		foreach ( $style_colors->base_palette() as $color_key => $color )
			$palette_defaults[$color_key] = $color['hex'];

		foreach ( $palette as $color_key => $color )
			$alternate_defaults[$color_key] = $style_values['colors']['alternate'][$color_key]['hex'] ?? $color['hex'];

		$views = array(
			'palette' => $palette_defaults,
			'alternate' => $alternate_defaults
		);
		$labels = $this->palette_labels( $editing );
		$name = $labels['alternate']['label'];
		$after = $name;

		if ( $this->palettes->differs( $editing ) )
			$after = $labels['palette']['label'];

		$actions = array(
			'swap' => sprintf( __( 'Make %s the Main Palette', 'md' ), $name ),
			'swap_after' => sprintf( __( 'Make %s the Main Palette', 'md' ), $after ),
			'remove' => sprintf( __( 'Remove %s Palette', 'md' ), $name ),
			'remove_after' => sprintf( __( 'Remove %s Palette', 'md' ), $after )
		);
		$start = __( 'This style has one palette. Copy it or suggest a draft in the opposite scheme to start another, then adjust the colors and save.', 'md' );
		$hex_note = sprintf( __( 'These colors are set to a hex value, so they stay the same with either palette. Pick a palette color for them to change too: %s.', 'md' ), implode( ', ', $hex_roles ) );
		$remove = __( 'Remove this palette? This saves right away.', 'md' );
		$printed = $this->colors;

		if ( $editing !== md_active_style() )
			$printed = new md_design_colors( $this->styles()->source( $editing ) );

		foreach ( $printed->base_palette() as $color_key => $color )
			$current[$color_key] = $color['hex'];

		$fills = array(
			'copy' => $current,
			'draft' => $printed->opposite()
		);

		include md_template( 'admin/palette', true );
	}

	/**
	 * The Light and Dark switch in the Palette section's header, like the desktop
	 * and mobile switch. Make Main swaps its labels when the palettes differ.
	 *
	 * @since 6.3
	 */

	public function palette_switch() {
		$editing = $this->styles()->editing();
		$labels = $this->palette_labels( $editing );
		$swap_labels = $this->palettes->differs( $editing );

		include md_template( 'admin/palette-switch', true );
	}

	/**
	 * Switch labels and sun or moon icons for the main and alternate palettes: Light
	 * and Dark from their page colors, or Main and Alternate when both come out the
	 * same. An empty alternate is named for the opposite scheme, which a draft fills.
	 *
	 * @since 6.3
	 */

	private function palette_labels( $editing ) {
		$names = array(
			'light' => __( 'Light', 'md' ),
			'dark' => __( 'Dark', 'md' )
		);
		$icons = array(
			'light' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>',
			'dark' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>'
		);
		$main = $this->palettes->scheme( $editing );
		$alternate = $main === 'light' ? 'dark' : 'light';

		if ( $this->palettes->alternate( $editing ) )
			$alternate = $this->palettes->scheme( $editing, 'alternate' );

		$labels = array(
			'palette' => array(
				'label' => $names[$main],
				'icon' => $icons[$main]
			),
			'alternate' => array(
				'label' => $names[$alternate],
				'icon' => $icons[$alternate]
			)
		);

		if ( $main === $alternate ) {
			$labels['palette']['label'] = __( 'Main', 'md' );
			$labels['alternate']['label'] = __( 'Alternate', 'md' );
		}

		return $labels;
	}

	/**
	 * Roles set to a typed hex color rather than a palette color, labeled with
	 * their area: these stay the same with either palette.
	 *
	 * @since 6.3
	 */

	private function hex_roles( $roles, $values, $path ) {
		$labels = array();

		foreach ( $roles as $key => $role ) {
			$role_path = array_merge( $path, array( $key ) );
			$value = is_array( $values ) && isset( $values[$key] ) ? $values[$key] : null;

			if ( isset( $role['label'] ) && is_string( $value ) && preg_match( '/^#[0-9a-f]{3,8}$/i', $value ) )
				$labels[] = $this->area( $role_path ) . ': ' . $role['label'];
			elseif ( ! isset( $role['label'] ) && is_array( $role ) )
				$labels = array_merge( $labels, $this->hex_roles( $role, $value, $role_path ) );
		}

		return $labels;
	}

	/**
	 * The Design area a role path belongs to, for labels.
	 *
	 * @since 6.3
	 */

	private function area( $path ) {
		$areas = array(
			'site' => __( 'Global', 'md' ),
			'actions.primary' => __( 'Primary Button', 'md' ),
			'actions.secondary' => __( 'Secondary Button', 'md' ),
			'actions.status' => __( 'Status', 'md' ),
			'header' => __( 'Header', 'md' ),
			'header.menu' => __( 'Header Menu', 'md' ),
			'header.submenu' => __( 'Submenu', 'md' ),
			'content' => __( 'Content', 'md' ),
			'sidebar' => __( 'Sidebar', 'md' ),
			'panel' => __( 'Panel', 'md' ),
			'footer' => __( 'Footer', 'md' )
		);
		$parent = implode( '.', array_slice( $path, 0, -1 ) );
		$area = ucfirst( $path[0] );

		if ( isset( $areas[$parent] ) )
			$area = $areas[$parent];
		elseif ( isset( $areas[$path[0]] ) )
			$area = $areas[$path[0]];

		return $area;
	}

	/**
	 * A nonce link that clears a style's edits at $paths, or all of them when
	 * $paths is empty. The nonce covers the exact list.
	 *
	 * @since 6.3
	 */

	private function reset_url( $slug, $paths ) {
		$keys = array();

		foreach ( $paths as $path )
			$keys[] = implode( '.', $path );

		$keys = implode( ',', $keys );
		$url = add_query_arg( array(
			'action' => 'md_design_reset',
			'md_style' => $slug,
			'md_keys' => $keys
		), admin_url( 'admin-post.php' ) );

		return wp_nonce_url( $url, "md_design_reset|$slug|$keys" );
	}

	/**
	 * Clear the edits a Reset link names, then go back to the screen it was on.
	 *
	 * @since 6.3
	 */

	public function reset() {
		$slug = isset( $_GET['md_style'] ) ? sanitize_key( wp_unslash( $_GET['md_style'] ) ) : '';
		$keys = isset( $_GET['md_keys'] ) ? sanitize_text_field( wp_unslash( $_GET['md_keys'] ) ) : '';
		$back = wp_get_referer();
		$paths = array();

		if ( ! current_user_can( 'manage_options' ) )
			wp_die( esc_html__( 'Sorry, you are not allowed to change styles.', 'md' ), 403 );

		check_admin_referer( "md_design_reset|$slug|$keys" );

		$list = explode( ',', $keys );

		foreach ( $list as $key )
			if ( $key !== '' )
				$paths[] = explode( '.', $key );

		$this->styles()->reset( $slug, $paths );

		if ( ! $back )
			$back = admin_url( 'admin.php?page=md_colors' );

		$back = remove_query_arg( 'settings-updated', $back );

		wp_safe_redirect( $back );

		exit;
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
