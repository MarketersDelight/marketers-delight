<?php
/**
 * The main MD class performs high-level theme responsibilities like
 * loading theme files, setting constants, and registering WordPress APIs.
 *
 * @since 4.0
 */

final class marketers_delight {

	/**
	 * Setup directory constants for ease of use throughout theme.
	 *
	 * @since 4.9.4
	 */

	public function constants() {
		define( 'MD_VERSION', $this->theme_version() );
		define( 'MD_THEME_NAME', 'Marketers Delight' );
		define( 'MD_THEME_AUTHOR', 'Alex Mangini' );
		define( 'MD_THEME_UPDATER_URL', 'https://marketersdelight.com' );
		define( 'MD_DIR', trailingslashit( get_template_directory() ) );
		define( 'MD_URL', trailingslashit( get_template_directory_uri() ) );
		define( 'MD_PLUGIN_DIR', '' );

		if ( ! defined( 'MD_INSTALLED_DROPINS' ) )
			define( 'MD_INSTALLED_DROPINS', WP_CONTENT_DIR . '/md-dropins' ); #5.3

		if ( ! defined( 'MD_INSTALLED_DROPINS_URL' ) )
			define( 'MD_INSTALLED_DROPINS_URL', content_url() . '/md-dropins' ); #5.3

		define( 'MD_CSS_DIR', MD_DIR . 'css/' ); #4.9.4
	}

	/**
	 * Get the installed parent theme version directly from its stylesheet.
	 *
	 * @since 6.0
	 */

	private function theme_version() {
		$theme = get_file_data( get_template_directory() . '/style.css', array(
			'version' => 'Version'
		) );

		if ( ! empty( $theme['version'] ) )
			return $theme['version'];

		return wp_get_theme( get_template() )->get( 'Version' );
	}

	/**
	 * Load all required files.
	 *
	 * @since 4.9.4
	 */

	public function includes() {
		require_once MD_DIR . 'functions/option-functions.php';
		require_once MD_DIR . 'functions/meta-functions.php';
		include_once MD_DIR . 'functions/deprecated-functions.php';
		require_once MD_DIR . 'functions/dropin-functions.php';
		require_once MD_DIR . 'functions/asset-functions.php';
		require_once MD_DIR . 'functions/design-functions.php';
		require_once MD_DIR . 'api/assets/compile.php';
		require_once MD_DIR . 'api/assets/enqueue.php';
		require_once MD_DIR . 'api/assets/blocks.php';
		require_once MD_DIR . 'api/upgrade.php';
		require_once MD_DIR . 'api/values.php';
		require_once MD_DIR . 'api/collections/api.php';
		require_once MD_DIR . 'api/save/sanitize.php';
		require_once MD_DIR . 'api/save/validate.php';
		require_once MD_DIR . 'api/save/scope.php';
		require_once MD_DIR . 'api/save/save.php';
		require_once MD_DIR . 'api/design/colors.php';
		require_once MD_DIR . 'api/design/design.php';
		require_once MD_DIR . 'api/design/css.php';
		require_once MD_DIR . 'api/styles/styles.php';
		require_once MD_DIR . 'api/styles/palettes.php';
		require_once MD_DIR . 'api/assets/css.php';
		require_once MD_DIR . 'api/design/theme-json.php';
		require_once MD_DIR . 'api/assets/js.php';
		require_once MD_DIR . 'api/fields/data.php';
		require_once MD_DIR . 'api/fields/render.php';
		require_once MD_DIR . 'api/fields/fields.php';
		require_once MD_DIR . 'features/header/menu-walker.php';
		require_once MD_DIR . 'api/api.php';
		require_once MD_DIR . 'api/abilities/abilities.php';

		require_once MD_DIR . 'functions/link-functions.php';
		require_once MD_DIR . 'functions/template-functions.php';
		require_once MD_DIR . 'functions/page-functions.php';

		if ( is_admin() ) {
			require_once MD_DIR . 'api/license.php';
			require_once MD_DIR . 'api/save/widgets.php';
			require_once MD_DIR . 'api/save/settings-file.php';
			require_once MD_DIR . 'admin/admin.php';
		}

		$this->features();
		$this->dropins();

		require_once MD_DIR . 'features/author/author.php';
		require_once MD_DIR . 'functions/actions.php';

		if ( md_loads_settings() )
			do_action( 'md_load_settings' );
		else
			add_action( 'wp_abilities_api_init', array( $this, 'load_settings' ), 1 );
	}

	/**
	 * Settings fields and the abilities that use them. Admin screens and
	 * WP-CLI load them with the theme, abilities requests on demand.
	 *
	 * @since 6.2.2
	 */

	public function settings() {
		if ( ! is_admin() ) {
			require_once MD_DIR . 'api/save/widgets.php';
			require_once MD_DIR . 'api/save/settings-file.php';
			require_once MD_DIR . 'api/dropins/manage.php';

			foreach ( array( 'dashboard', 'icons', 'page-settings', 'typography', 'design', 'effects' ) as $file )
				require_once MD_DIR . "admin/$file.php";
		}

		require_once MD_DIR . 'features/integrations/admin.php';
		require_once MD_DIR . 'features/page-title/admin.php';
		require_once MD_DIR . 'features/header/admin.php';
		require_once MD_DIR . 'features/header/logo.php';
		require_once MD_DIR . 'features/layout/admin.php';
		require_once MD_DIR . 'features/page-title/text.php';
		require_once MD_DIR . 'features/featured-media/admin.php';
		require_once MD_DIR . 'features/page-cta/admin.php';
		require_once MD_DIR . 'features/page-cover/admin.php';
		require_once MD_DIR . 'features/byline/admin.php';
		require_once MD_DIR . 'features/loop/admin.php';
		require_once MD_DIR . 'api/abilities/settings.php';
		require_once MD_DIR . 'api/abilities/items.php';
		require_once MD_DIR . 'api/abilities/content.php';
		require_once MD_DIR . 'api/abilities/site.php';
		require_once MD_DIR . 'api/abilities/dropins.php';
	}

	/**
	 * Load settings when something first asks for abilities. That's after
	 * init, so their fields and defaults register again.
	 *
	 * @since 6.2.2
	 */

	public function load_settings() {
		add_action( 'md_load_settings', array( $this, 'settings' ), 1 );
		do_action( 'md_load_settings' );
		md_refresh_fields();
		md_setting_defaults( true );
	}

	/**
	 * Load built-in MD features in dependency order.
	 *
	 * @since 6.0
	 */

	public function features() {
		require_once MD_DIR . 'features/layout/functions.php';
		require_once MD_DIR . 'features/integrations/functions.php';
		require_once MD_DIR . 'features/featured-media/functions.php';
		require_once MD_DIR . 'features/page-cover/functions.php';
		require_once MD_DIR . 'features/page-title/functions.php';
		require_once MD_DIR . 'features/page-title/document-title.php';
		require_once MD_DIR . 'features/wordpress.php';
		require_once MD_DIR . 'features/page-cta/functions.php';
		require_once MD_DIR . 'features/byline/functions.php';
		require_once MD_DIR . 'features/header/functions.php';
		require_once MD_DIR . 'features/loop/functions.php';
		require_once MD_DIR . 'features/loop/category-loop.php';
		require_once MD_DIR . 'features/loop/content.php';
		require_once MD_DIR . 'features/author/functions.php';
		require_once MD_DIR . 'features/loop/comments.php';

		if ( md_loads_settings() )
			$this->settings();

		require_once MD_DIR . 'features/blog.php';
	}

	/**
	 * Load active MD Drop-ins after theme is setup.
	 *
	 * @since 4.6
	 */

	public function dropins() {
		$dropins = md_get_dropins( 'active' );

		if ( empty( $dropins ) )
			return;

		$missing = array();

		foreach ( $dropins as $dropin ) {
			$file = MD_INSTALLED_DROPINS . "/$dropin/$dropin.php";

			if ( ! file_exists( $file ) ) {
				$missing[] = $dropin;
				continue;
			}

			md_load_dropin_textdomain( $dropin );
			require_once $file;
		}

		if ( $missing ) {
			$state = md_dropins_setting();

			foreach ( $missing as $dropin )
				unset( $state['installed'][$dropin]['status']['enable'] );

			md_update_dropins( $state );
			update_option( 'md_missing_dropins', array_unique( array_merge( (array) get_option( 'md_missing_dropins', array() ), $missing ) ), false );
		}

		add_action( 'wp_loaded', array( $this, 'refresh_defaults' ), 99 );
	}

	/**
	 * Refresh setting defaults after WordPress and active Drop-ins register
	 * their post types.
	 *
	 * @since 6.2
	 */

	public function refresh_defaults() {
		md_setting_defaults( true );
	}

	/**
	 * Start the entire MD library.
	 *
	 * @since 4.9.4
	 */

	public function init() {
		$this->constants();
		$this->includes();

		$upgrade = new md_upgrade;
		$upgrade->init();

		$styles = new md_styles;
		$styles->init();

		$palettes = new md_palettes;
		$palettes->init();

		$enqueue = new md_enqueue;
		$enqueue->init();

		$blocks = new md_blocks;
		$blocks->init();

		$theme_json = new md_theme_json;
		$theme_json->init();

		$collections = new md_collections_api;
		$collections->init();

		add_action( 'after_setup_theme', array( $this, 'setup' ) );
		add_action( 'body_class', array( $this, 'body_class' ) );
		add_filter( 'user_contactmethods', array( $this, 'profile_fields' ) );
		add_action( 'widgets_init', array( $this, 'widgets' ) );
		add_filter( 'block_categories_all', array( $this, 'block_categories' ) );
	}

	/**
	 * Register the Marketers Delight block category used by Drop-in blocks.
	 * The block inserter hides it when no MD blocks are active.
	 *
	 * @since 6.0
	 */

	public function block_categories( $categories ) {
		$categories[] = array(
			'slug' => 'marketers-delight',
			'title' => __( 'Marketers Delight', 'md' )
		);

		return $categories;
	}

	/**
	 * Include some important theme files, register menus and add
	 * support for other WordPress features.
	 *
	 * @since 4.0
	 */

	public function setup() {
		// Load Textdomain
		load_theme_textdomain( 'md' );

		// Add WordPress Features
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'customize-selective-refresh-widgets' );
		add_theme_support( 'editor-styles' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'html5', array( 'navigation-widgets' ) );
		add_post_type_support( 'page', 'excerpt' );

		// Register Nav Menus
		register_nav_menus( array(
			'header' => __( 'Header Menu', 'md' ),
			'header_loggedin' => __( 'Header Menu (logged-in users only)', 'md' ),
			'main_menu' => __( 'Main Menu', 'md' )
		) );

		// Enable shortcodes in widgets
		add_shortcode( 'md_template', 'md_template_shortcode' );
		add_filter( 'widget_text', 'do_shortcode' );

		// Theme modifications to WordPress
		md_wordpress_setup();
	}

	/**
	 * Load custom classes to the body tag when necessary.
	 *
	 * @since 4.0
	 */

	public function body_class( $classes ) {
		$context = is_singular() || is_404() ? 'post' : 'page';
		$cover = md_cover( $context );
		$loop = md_get_loop();

		$classes[] = 'is-' . $loop['style'] . '-style';

		if ( md_has_panel() ) {
			$show_on_right = md_get_layout_toggle( array( 'panel', 'alt' ) );
			$closed = md_get_layout_toggle( array( 'panel', 'close' ) );

			$classes[] = 'has-panel';
			$classes[] = 'panel-' . ( $show_on_right ? 'right' : 'left' );

			if ( ! $closed )
				$classes[] = 'toggle-panel';
		}

		if ( ! empty( $cover['position'] ) && in_array( $cover['position'], array( 'header_cover', 'header_cover_full' ) ) ) {
			$classes[] = 'header-cover';

			if ( $cover['position'] == 'header_cover_full' ) {
				$classes[] = 'full-cover';

				if ( ! empty( $cover['display']['alternate'] ) || md_color_is_light( $cover['bg_color'] ?? '' ) )
					$classes[] = 'cover-alt';
				else
					$classes[] = 'cover-text';
			}
		}

		// A term narrowed to one post type (?post_type=) keeps its term classes

		$term = get_queried_object();

		if ( $term instanceof WP_Term && is_post_type_archive() ) {
			$slug = sanitize_html_class( $term->slug, $term->term_id );

			if ( $term->taxonomy === 'category' )
				$term_classes = array( 'category', "category-$slug", "category-$term->term_id" );
			elseif ( $term->taxonomy === 'post_tag' )
				$term_classes = array( 'tag', "tag-$slug", "tag-$term->term_id" );
			else
				$term_classes = array( 'tax-' . sanitize_html_class( $term->taxonomy ), "term-$slug", "term-$term->term_id" );

			$classes = array_unique( array_merge( $classes, $term_classes ) );
		}

		// Remove excess WP classes
		$classes = array_diff( $classes, array(
			'single-format-standard',
			'single-format-' . get_post_format()
		) );

		return $classes;
	}

	/**
	 * Register an X profile field until Author Extras, which keeps X with
	 * the author's other social profiles, is active. Moving out of MD.
	 *
	 * @since 4.1
	 */

	public function profile_fields( $fields ) {
		if ( ! md_has( 'author' ) )
			$fields['twitter'] = __( 'X username or URL', 'md' );

		return $fields;
	}

	/**
	 * Register custom MD widgets and areas.
	 *
	 * @since 4.0
	 */

	public function widgets() {
		// Main Sidebar
		register_sidebar( array(
			'name' => __( 'Sidebar: Default', 'md' ),
			'description' => __( 'The default sidebar used around your site.', 'md' ),
			'id' => 'sidebar-main',
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget' => '</div>',
			'before_title' => '<h3 class="widget-title">',
			'after_title' => '</h3>'
		) );

		// Custom Sidebars
		foreach ( md_layout_areas( 'sidebar' ) as $id => $name )
			register_sidebar( array(
				'name' => sprintf( __( 'Sidebar: %s', 'md' ), esc_html( $name ) ),
				'id' => $id,
				'before_widget' => '<div id="%1$s" class="widget %2$s">',
				'after_widget' => '</div>',
				'before_title' => '<h3 class="widget-title">',
				'after_title' => '</h3>'
			) );

		// Main Panel
		register_sidebar( array(
			'name' => __( 'Panel: Default', 'md' ),
			'description' => __( 'The default panel used around your site.', 'md' ),
			'id' => 'panel-main',
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget' => '</div>',
			'before_title' => '<h3 class="widget-title">',
			'after_title' => '</h3>'
		) );

		// Custom Panels
		foreach ( md_layout_areas( 'panel' ) as $id => $name )
			register_sidebar( array(
				'name' => sprintf( __( 'Panel: %s', 'md' ), esc_html( $name ) ),
				'id' => $id,
				'before_widget' => '<div id="%1$s" class="widget %2$s">',
				'after_widget' => '</div>',
				'before_title' => '<h3 class="widget-title">',
				'after_title' => '</h3>'
			) );

		// Footer Columns
		foreach ( md_filter_footer_columns() as $w ) {
			register_sidebar( array(
				'name' => __( "Footer $w", 'md' ),
				'description' => sprintf( __( 'You can create up to 3 columns of content in your site\'s footer. This is column %s.', 'md' ), $w ),
				'id' => "md-footer-col-$w",
				'before_widget' => '<div id="%1$s" class="widget %2$s">',
				'after_widget' => '</div>',
				'before_title' => '<h3 class="widget-title">',
				'after_title' => '</h3>'
			) );
		}

		// Footer Copyright
		register_sidebar( array(
			'name' => __( 'Footer Copy', 'md' ),
			'description' => __( 'Add text and site links to the bottom of the site footer.', 'md' ),
			'id' => 'footer-copy',
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget' => '</div>',
			'before_title' => '<h3 class="widget-title">',
			'after_title' => '</h3>'
		) );

	}

}

$marketers_delight = new marketers_delight;
$marketers_delight->init();
