<?php
/**
 * Design → Styles: every installed style as a card, Default first, then the other
 * active styles, then the rest. The work is md_styles' (api/styles/styles.php).
 *
 * @since 6.3
 */

class md_styles_screen extends md_api {

	private $menu_slug = 'admin.php?page=md_colors&tab=md_styles';

	/**
	 * Register Styles as a Design tab, after Design.
	 *
	 * @since 6.3
	 */

	public function register() {
		return array(
			'admin_page' => array(
				'name' => __( 'Styles', 'md' ),
				'tab_name' => __( 'Styles', 'md' ),
				'parent' => 'md_colors',
				'order' => -1,
				'form' => false,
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
		add_action( 'admin_post_md_style_default', array( $this, 'make_default' ) );
		add_action( 'admin_post_md_style_save', array( $this, 'save_as' ) );
		add_action( 'admin_post_md_style_install', array( $this, 'install' ) );
		add_action( 'admin_post_md_style_activate', array( $this, 'activate' ) );
		add_action( 'admin_post_md_style_deactivate', array( $this, 'deactivate' ) );
		add_action( 'admin_post_md_style_reset', array( $this, 'reset' ) );
		add_action( 'admin_post_md_style_delete', array( $this, 'delete' ) );
		add_action( 'wp_ajax_md_install_style', array( $this, 'ajax_install' ) );
		add_action( 'admin_menu', array( $this, 'redirect_moved_tabs' ), 999 );
		add_action( 'admin_enqueue_scripts', array( $this, 'theme_styles' ) );
		add_action( 'admin_menu', array( $this, 'menu_link' ), 19 );
		add_filter( 'submenu_file', array( $this, 'menu_current' ) );
	}

	/**
	 * Link to the Styles tab from the Theme menu, above Import & Export.
	 *
	 * @since 6.3
	 */

	public function menu_link() {
		$name = __( 'Styles', 'md' );

		add_submenu_page( 'md_settings', $name, $name, 'manage_options', $this->menu_slug );
	}

	/**
	 * Show the Theme menu link as current on the tab.
	 *
	 * @since 6.3
	 */

	public function menu_current( $submenu_file ) {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : '';

		if ( $tab === 'md_styles' )
			$submenu_file = $this->menu_slug;

		return $submenu_file;
	}

	/**
	 * Old addresses of the screens that moved in 6.3: Settings' Design, Typography,
	 * Logo, Header and Icons tabs go to Design. Runs before WordPress turns away
	 * pages that no longer exist.
	 *
	 * @since 6.3
	 */

	public function redirect_moved_tabs() {
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
		$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : '';
		$design = admin_url( 'admin.php?page=md_colors' );
		$moved = array(
			'md_colors' => '',
			'md_typography' => '',
			'md_logo' => 'md_logo',
			'md_header' => 'md_header',
			'md_icons' => 'md_icons'
		);
		$url = '';

		if ( $page === 'md_settings' && isset( $moved[$tab] ) )
			$url = $moved[$tab] ? add_query_arg( 'tab', $moved[$tab], $design ) : $design;
		elseif ( $page === 'md_typography' )
			$url = $design;

		if ( $url ) {
			wp_safe_redirect( $url );

			exit;
		}
	}

	/**
	 * The style cards use WordPress's Themes screen styles.
	 *
	 * @since 6.3
	 */

	public function theme_styles() {
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';

		$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : '';

		if ( $page === 'md_colors' && $tab === 'md_styles' )
			wp_enqueue_style( 'themes' );
	}

	/**
	 * Upload Styles, on the right of the save bar, for people who can upload.
	 *
	 * @since 6.3
	 */

	public function bar_actions() {
		$actions = '';

		if ( $this->can_upload() )
			$actions = '<div class="md-save-actions">' . md_admin::installer_toggle( 'md_style_upload', __( 'Upload Styles', 'md' ) ) . '</div>';

		return $actions;
	}

	/**
	 * The style cards: Default, then the other active styles, then the rest.
	 *
	 * @since 6.3
	 */

	public function admin_page() {
		$cards = $this->cards();
		$more = $this->more();
		$notice = get_transient( $this->key() );
		$installer = array();

		if ( $this->can_upload() )
			$installer = array(
				'id' => 'md_style_upload',
				'action' => 'md_install_style',
				'nonce' => wp_create_nonce( 'md_install_style' ),
				'accept' => '.zip,.json',
				'help' => __( 'If you have styles in a .zip or .json file, you may install or update them by uploading them here. Choose several at once to install them together.', 'md' ),
				'label' => __( 'Style files', 'md' ),
				'column' => __( 'Style', 'md' ),
				'list_url' => admin_url( $this->menu_slug ),
				'text' => array(
					'replaceAllConfirm' => __( 'NOTICE: You are about to update %d styles with the uploaded versions. Any changes made directly to these style files in /md-styles/ will be overwritten. Your edits to them are kept.', 'md' ),
					'failed' => __( 'Could not install the style.', 'md' )
				)
			);

		delete_transient( $this->key() );

		include md_template( 'admin/styles', true );
	}

	/**
	 * Styles MD.com lists for this license that aren't installed: Install for
	 * included ones, a link to a plan for upgrade ones.
	 *
	 * @since 6.3
	 */

	private function more() {
		$more = array();

		foreach ( $this->styles()->available() as $slug => $style ) {
			$included = $style['status'] === 'included';
			$more[$slug] = array(
				'name' => $style['name'] ?? $slug,
				'image' => $style['image'] ?? '',
				'included' => $included,
				'url' => $style['upgrade_url'] ?? MD_THEME_UPDATER_URL . '/pricing/'
			);

			if ( $included )
				$more[$slug]['url'] = $this->action_url( 'md_style_install', $slug );
		}

		return $more;
	}

	/**
	 * Install one uploaded style .zip or .json. `overwrite` replaces an installed
	 * copy (the Update button).
	 *
	 * @since 6.3
	 */

	public function ajax_install() {
		check_ajax_referer( 'md_install_style', 'nonce' );

		$file = isset( $_FILES['file'] ) ? $_FILES['file'] : array();
		$type = strtolower( pathinfo( sanitize_file_name( $file['name'] ?? '' ), PATHINFO_EXTENSION ) );
		$args = array(
			'overwrite' => ! empty( $_POST['overwrite'] ),
			'json' => $type === 'json'
		);

		if ( empty( $file['tmp_name'] ) || ( $file['error'] ?? null ) !== UPLOAD_ERR_OK || ! in_array( $type, array( 'zip', 'json' ), true ) )
			wp_send_json_error( array( 'message' => __( 'Choose a style .zip or .json file.', 'md' ) ), 400 );

		$result = $this->styles()->install( $file['tmp_name'], $args );

		if ( is_wp_error( $result ) )
			wp_send_json_error( array(
				'code' => $result->get_error_code(),
				'message' => wp_strip_all_tags( $result->get_error_message() ),
				'data' => $result->get_error_data()
			), $result->get_error_code() === 'md_style_exists' ? 409 : 400 );

		wp_send_json_success( $result );
	}

	/**
	 * Install a style the license includes.
	 *
	 * @since 6.3
	 */

	public function install() {
		$slug = $this->verify( 'md_style_install' );
		$available = $this->styles()->available();
		$name = $available[$slug]['name'] ?? $slug;
		$result = $this->styles()->install_available( $slug );
		$message = sprintf( __( '%s is installed.', 'md' ), $name );

		$this->back( $result, $message );
	}

	/**
	 * Make a style the default, the one the site is designed in.
	 *
	 * @since 6.3
	 */

	public function make_default() {
		$slug = $this->verify( 'md_style_default' );
		$result = $this->styles()->make_default( $slug );
		$message = sprintf( __( '%s is now your default style.', 'md' ), $this->name( $slug ) );

		$this->back( $result, $message );
	}

	/**
	 * Save the site's design as a new default style, leaving Marketers Delight clean.
	 *
	 * @since 6.3
	 */

	public function save_as() {
		$this->verify( 'md_style_save' );
		$name = isset( $_POST['md_style_name'] ) ? wp_unslash( $_POST['md_style_name'] ) : '';
		$result = $this->styles()->save_as( $name );
		$message = '';

		if ( ! is_wp_error( $result ) )
			$message = sprintf( __( '%s is now your default style, and Marketers Delight is back to its own look.', 'md' ), $result['name'] );

		$this->back( $result, $message );
	}

	/**
	 * Add a style to the active styles visitors can choose from.
	 *
	 * @since 6.3
	 */

	public function activate() {
		$slug = $this->verify( 'md_style_activate' );
		$result = $this->styles()->activate( $slug );
		$message = sprintf( __( '%s is now active.', 'md' ), $this->name( $slug ) );

		$this->back( $result, $message );
	}

	/**
	 * Take a style out of the active styles.
	 *
	 * @since 6.3
	 */

	public function deactivate() {
		$slug = $this->verify( 'md_style_deactivate' );
		$result = $this->styles()->activate( $slug, false );
		$message = sprintf( __( '%s was deactivated.', 'md' ), $this->name( $slug ) );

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
	 * Everything a card and its Style Details show: Default, then active, then inactive.
	 *
	 * @since 6.3
	 */

	private function cards() {
		$built_in = array(
			'slug' => 'default',
			'name' => __( 'Marketers Delight', 'md' ),
			'description' => __( 'Marketers Delight\'s own look.', 'md' ),
			'version' => MD_VERSION,
			'author' => 'Kolakube',
			'author_uri' => 'https://marketersdelight.com/',
			'uri' => 'https://marketersdelight.com/',
			'tags' => array(),
			'requires_md' => '',
			'dir' => ''
		);
		$styles = array_merge( array( 'default' => $built_in ), $this->styles()->all() );
		$default = md_active_style();
		$active = $this->styles()->active_styles();
		$palettes = new md_palettes;
		$cards = array();
		$inactive = array();

		foreach ( $active as $slug )
			$cards[$slug] = array();

		foreach ( $styles as $slug => $style ) {
			$card = $style;
			$card['default'] = $slug === $default;
			$card['active'] = in_array( $slug, $active, true );
			$card['edits'] = (bool) $this->styles()->edits( $slug );
			$card['image'] = $this->image( $style );
			$card['includes'] = $this->folder_files( $style );
			$card['look'] = $this->look( $slug );
			$card['details'] = "md_style_details_$slug";
			$card['edit'] = admin_url( 'admin.php?page=md_colors' );
			$card['preview'] = add_query_arg( 'md_style', $slug, home_url( '/' ) );
			$card['make_default'] = $this->action_url( 'md_style_default', $slug );
			$card['activate'] = $this->action_url( 'md_style_activate', $slug );
			$card['deactivate'] = $this->action_url( 'md_style_deactivate', $slug );
			$card['reset'] = $this->action_url( 'md_style_reset', $slug );
			$card['delete'] = $this->action_url( 'md_style_delete', $slug );
			$card['reset_confirm'] = sprintf( __( 'Clear your edits to %s? It goes back to its own values.', 'md' ), $card['name'] );
			$card['delete_confirm'] = sprintf( __( 'Delete %s and your edits to it? This can\'t be undone.', 'md' ), $card['name'] );
			$card['save_as'] = $slug === 'default' && $card['default'] && $card['edits'] && $this->can_upload();
			$card['palettes'] = array();

			if ( $palettes->alternate( $slug ) )
				$card['palettes'] = array(
					'main' => add_query_arg( array( 'md_style' => $slug, 'md_palette' => 'main' ), home_url( '/' ) ),
					'alternate' => add_query_arg( array( 'md_style' => $slug, 'md_palette' => 'alternate' ), home_url( '/' ) )
				);

			if ( ! $card['default'] )
				$card['edit'] = add_query_arg( 'md_style', $slug, $card['edit'] );

			if ( $card['active'] )
				$cards[$slug] = $card;
			else
				$inactive[$slug] = $card;
		}

		$cards = array_filter( $cards );

		return array_merge( $cards, $inactive );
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
		$name = __( 'Marketers Delight', 'md' );

		if ( $slug !== 'default' )
			$name = is_wp_error( $style ) ? $slug : $style['name'];

		return $name;
	}

	/**
	 * Uploads need the same rights as uploading a Drop-in, and file changes on.
	 *
	 * @since 6.3
	 */

	private function can_upload() {
		return current_user_can( 'install_plugins' ) && current_user_can( 'upload_plugins' );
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

		return isset( $_REQUEST['md_style'] ) ? sanitize_key( wp_unslash( $_REQUEST['md_style'] ) ) : '';
	}

	/**
	 * A nonce link to one of the admin-post actions for a style.
	 *
	 * @since 6.3
	 */

	private function action_url( $action, $slug ) {
		$url = add_query_arg( array(
			'action' => $action,
			'md_style' => $slug
		), admin_url( 'admin-post.php' ) );

		return wp_nonce_url( $url, $action );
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
		wp_safe_redirect( admin_url( $this->menu_slug ) );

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
