<?php
/**
 * Theme → Styles: every installed style as a card, with Activate, Customize and
 * Style Details (Reset, Delete). The work is md_styles' (api/styles.php).
 *
 * @since 6.3
 */

class md_styles_screen extends md_api {

	/**
	 * Register the admin page, next to Settings in the Theme menu.
	 *
	 * @since 6.3
	 */

	public function register() {
		$name = __( 'Styles', 'md' );

		return array(
			'admin_page' => array(
				'name' => $name,
				'parent_slug' => 'md_settings',
				'capability' => 'manage_options',
				'position' => 1,
				'admin_header' => true,
				'tab_name' => $name,
				'form' => false,
				'self_tab' => true,
				'bar_actions' => array( $this, 'bar_actions' )
			)
		);
	}

	/**
	 * Form handlers, through admin-post.php.
	 *
	 * @since 6.3
	 */

	public function actions() {
		add_action( 'admin_post_md_style_activate', array( $this, 'activate' ) );
		add_action( 'admin_post_md_style_reset', array( $this, 'reset' ) );
		add_action( 'admin_post_md_style_delete', array( $this, 'delete' ) );
		add_action( 'admin_init', array( $this, 'redirect_moved_tabs' ) );
	}

	/**
	 * Design, Typography and Logo moved from Settings to Styles in 6.3; their old
	 * addresses go to Customize and Logo.
	 *
	 * @since 6.3
	 */

	public function redirect_moved_tabs() {
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
		$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : '';
		$moved = array(
			'md_colors' => 'md_colors',
			'md_typography' => 'md_colors',
			'md_logo' => 'md_logo'
		);

		if ( ( $page === 'md_settings' && isset( $moved[$tab] ) ) || $page === 'md_typography' ) {
			$to = $moved[$tab] ?? 'md_colors';
			wp_safe_redirect( admin_url( "admin.php?page=md_styles&tab=$to" ) );

			exit;
		}
	}

	/**
	 * Draw the page: Default first, then the installed styles.
	 *
	 * @since 6.3
	 */

	public function admin_page() {
		$cards = $this->cards();
		$notice = get_transient( $this->key() );

		delete_transient( $this->key() );

		include md_template( 'admin/styles', true );
	}

	/**
	 * Make a style the one the site is designed in.
	 *
	 * @since 6.3
	 */

	public function activate() {
		$slug = $this->verify( 'md_style_activate' );
		$result = $this->styles()->activate( $slug );
		$message = sprintf( __( '%s is now your active style.', 'md' ), $this->name( $slug ) );

		$this->back( $result, $message );
	}

	/**
	 * Clear your edits to a style.
	 *
	 * @since 6.3
	 */

	public function reset() {
		$slug = $this->verify( 'md_style_reset' );
		$result = $this->styles()->reset( $slug );
		$message = sprintf( __( 'Your edits to %s were cleared.', 'md' ), $this->name( $slug ) );

		$this->back( $result, $message );
	}

	/**
	 * Delete an inactive style.
	 *
	 * @since 6.3
	 */

	public function delete() {
		$slug = $this->verify( 'md_style_delete' );
		$name = $this->name( $slug );
		$result = $this->styles()->delete( $slug );
		$message = sprintf( __( '%s was deleted.', 'md' ), $name );

		$this->back( $result, $message );
	}

	/**
	 * The style switcher, in the save bar of the Styles tabs that edit a style.
	 *
	 * @since 6.3
	 */

	public function bar_actions() {
		$admin_pages = md_register( 'admin_pages' );
		$tab = isset( $_GET['tab'] ) ? md_clean_id( sanitize_key( $_GET['tab'] ) ) : '';
		$switcher = '';

		if ( $tab && ! empty( $admin_pages[$tab]['fields'] ) )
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
					'<a href="' . esc_url( admin_url( 'admin.php?page=md_styles' ) ) . '" class="md-style-switcher-item" data-md-style-switch><span class="md-style-switcher-name">' . esc_html__( 'Manage styles', 'md' ) . '</span></a>' .
				'</div>' .
			'</details>' .
			$preview .
			'<dialog class="md-style-switch-dialog">' .
				'<p>' . esc_html__( 'You have unsaved changes.', 'md' ) . '</p>' .
				'<div class="md-style-details-actions">' .
					'<button type="button" class="button button-primary" data-md-switch="save">' . esc_html__( 'Save and switch', 'md' ) . '</button>' .
					'<button type="button" class="button" data-md-switch="discard">' . esc_html__( 'Discard and switch', 'md' ) . '</button>' .
					'<button type="button" class="button-link" data-md-switch="cancel">' . esc_html__( 'Cancel', 'md' ) . '</button>' .
				'</div>' .
			'</dialog>' .
		'</div>';
	}

	/**
	 * Everything a card and its Style Details show, Default first.
	 *
	 * @since 6.3
	 */

	private function cards() {
		$default = array(
			'slug' => 'default',
			'name' => __( 'Default', 'md' ),
			'description' => __( 'Marketers Delight\'s own look.', 'md' ),
			'version' => MD_VERSION,
			'author' => 'Kolakube',
			'author_uri' => 'https://marketersdelight.com/',
			'tags' => array(),
			'requires_md' => '',
			'dir' => ''
		);
		$styles = array_merge( array( 'default' => $default ), $this->styles()->all() );
		$active = md_active_style();
		$cards = array();

		foreach ( $styles as $slug => $style ) {
			$card = $style;
			$card['active'] = $slug === $active;
			$card['edits'] = (bool) $this->styles()->edits( $slug );
			$card['image'] = $this->image( $style );
			$card['includes'] = $this->folder_files( $style );
			$card['look'] = $this->look( $slug );
			$cards[$slug] = $card;
		}

		if ( isset( $cards[$active] ) )
			$cards = array_merge( array( $active => $cards[$active] ), $cards );

		return $cards;
	}

	/**
	 * A style's screenshot.png, or empty to draw its values card.
	 *
	 * @since 6.3
	 */

	private function image( $style ) {
		$image = '';

		if ( $style['dir'] && is_readable( $style['dir'] . '/screenshot.png' ) )
			$image = content_url( 'md-styles/' . $style['slug'] . '/screenshot.png' );

		return $image;
	}

	/**
	 * What a style's folder holds beyond its values.
	 *
	 * @since 6.3
	 */

	private function folder_files( $style ) {
		$includes = array();
		$files = array(
			'css.php' => __( 'Custom CSS', 'md' ),
			'js.php' => __( 'Custom JavaScript', 'md' )
		);

		foreach ( $files as $file => $label )
			if ( $style['dir'] && is_readable( $style['dir'] . '/' . $file ) )
				$includes[] = $label;

		return $includes;
	}

	/**
	 * The values a values card draws: colors, corners and font names, from the
	 * style's values with your edits.
	 *
	 * @since 6.3
	 */

	private function look( $slug ) {
		$source = $this->styles()->source( $slug );
		$design = new md_design( $source );
		$values = $design->values();
		$effects = $design->effects();
		$colors = $values['colors'];
		$typography = $values['typography'];
		$heading = ! empty( $typography['h1']['font_family'] ) ? $typography['h1']['font_family'] : $typography['body']['font_family'];
		$palette = array_unique( array_filter( $colors['palette'] ) );
		$palette = array_slice( array_values( $palette ), 0, 8 );

		return array(
			'vars' => array(
				'page' => $colors['site']['bg_color'],
				'card' => $colors['content']['box_bg_color'],
				'text' => $colors['site']['text_color'],
				'heading' => $colors['site']['headline_color'],
				'link' => $colors['site']['link_color'],
				'button' => $colors['actions']['primary']['bg_color'],
				'button-text' => $colors['actions']['primary']['text_color'],
				'radius' => $effects['border_radius']
			),
			'body_font' => $this->font_name( $typography['body']['font_family'] ),
			'heading_font' => $this->font_name( $heading ),
			'palette' => $palette
		);
	}

	/**
	 * A font stack's first family, as its name.
	 *
	 * @since 6.3
	 */

	private function font_name( $stack ) {
		$families = explode( ',', (string) $stack );
		$name = trim( $families[0], " \t\"'" );

		if ( $name === '' || $name === 'system-ui' )
			$name = __( 'System font', 'md' );

		return $name;
	}

	/**
	 * A style's name, for notices.
	 *
	 * @since 6.3
	 */

	private function name( $slug ) {
		$style = $this->styles()->get( $slug );
		$name = __( 'Default', 'md' );

		if ( $slug !== 'default' )
			$name = is_wp_error( $style ) ? $slug : $style['name'];

		return $name;
	}

	/**
	 * Check the request and return the posted style's slug.
	 *
	 * @since 6.3
	 */

	private function verify( $action ) {
		if ( ! current_user_can( 'manage_options' ) )
			wp_die( esc_html__( 'Sorry, you are not allowed to change styles.', 'md' ), 403 );

		check_admin_referer( $action );

		return isset( $_POST['md_style'] ) ? sanitize_key( wp_unslash( $_POST['md_style'] ) ) : '';
	}

	/**
	 * Back to the page, with a notice for the next page load.
	 *
	 * @since 6.3
	 */

	private function back( $result, $message ) {
		$notice = array(
			'type' => 'success',
			'message' => $message
		);

		if ( is_wp_error( $result ) )
			$notice = array(
				'type' => 'error',
				'message' => $result->get_error_message()
			);

		set_transient( $this->key(), $notice, HOUR_IN_SECONDS );
		wp_safe_redirect( admin_url( 'admin.php?page=md_styles' ) );

		exit;
	}

	/**
	 * This user's notice transient.
	 *
	 * @since 6.3
	 */

	private function key() {
		return 'md_styles_notice_' . get_current_user_id();
	}

}

new md_styles_screen( 'md_styles' );
