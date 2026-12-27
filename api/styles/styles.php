<?php
/**
 * Style packages (wp-content/md-styles/SLUG/style.json, format md-style) and the
 * active style. Your edits to the active style are the site's Design values.
 *
 * @since 6.3
 */

class md_styles {

	private $dir;
	private static $files = array();

	/**
	 * Read styles from wp-content/md-styles, or from $dir.
	 *
	 * @since 6.3
	 */

	public function __construct( $dir = null ) {
		$this->dir = untrailingslashit( $dir ? $dir : WP_CONTENT_DIR . '/md-styles' );
	}

	/**
	 * Keep the parked edits option out of autoload, however it's first saved, and
	 * show a style with ?md_style=slug.
	 *
	 * @since 6.3
	 */

	public function init() {
		add_filter( 'md_save_marketers_delight_styles', array( $this, 'not_autoloaded' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'preview_css' ), 20 );
	}

	/**
	 * The style ?md_style asks to preview: installed, not the active one, and
	 * only for people who can change the site's design. Empty otherwise.
	 *
	 * @since 6.3
	 */

	public function preview() {
		$slug = isset( $_GET['md_style'] ) ? sanitize_key( wp_unslash( $_GET['md_style'] ) ) : '';
		$file = $slug ? $this->file( $slug ) : null;

		if ( ! $slug || $slug === md_active_style() || ! current_user_can( 'edit_theme_options' ) || is_wp_error( $file ) || is_wp_error( $this->check( $file, $slug ) ) )
			$slug = '';

		return $slug;
	}

	/**
	 * Show the previewed style's own full stylesheet in place of style.css, compiled
	 * fresh on each preview request.
	 *
	 * @since 6.3
	 */

	public function preview_css() {
		$slug = $this->preview();

		if ( $slug ) {
			$compiled = new md_compiled_assets;
			$css = new md_css( $slug );
			$file = "style-{$slug}.css";

			$compiled->write( $file, $css->generate( 'style' ) );
			wp_dequeue_style( 'marketers-delight' );
			wp_enqueue_style( 'md-style-preview', $compiled->url( $file ), array(), $compiled->version( $file ) );
		}
	}

	/**
	 * The style Design screens edit: ?md_style=slug when it's installed, else the
	 * active style.
	 *
	 * @since 6.3
	 */

	public function editing() {
		$slug = isset( $_GET['md_style'] ) ? sanitize_key( wp_unslash( $_GET['md_style'] ) ) : '';

		if ( ! is_admin() || ! $slug || ( $slug !== 'default' && is_wp_error( $this->get( $slug ) ) ) )
			$slug = md_active_style();

		return $slug;
	}

	/**
	 * The values Design screens show as placeholders: the edited style's own values
	 * when it isn't active, or null for the site's design.
	 *
	 * @since 6.3
	 */

	public function editing_source() {
		$slug = $this->editing();
		$source = null;

		if ( $slug !== md_active_style() )
			$source = $this->values( $slug );

		return $source;
	}

	/**
	 * A file in a style's folder.
	 *
	 * @since 6.3
	 */

	public function path( $slug, $file ) {
		return $this->dir . '/' . sanitize_key( $slug ) . '/' . $file;
	}

	/**
	 * @font-face rules for the fonts a style.json lists, served from its folder. A font
	 * split by script names each file's unicodeRange, so pages load only what they use.
	 *
	 * @since 6.3
	 */

	public function font_faces( $slug ) {
		$file = $slug === 'default' ? array() : $this->file( $slug );
		$fonts = $file && ! is_wp_error( $file ) && is_array( $file['fonts'] ?? null ) ? $file['fonts'] : array();
		$url = str_replace( WP_CONTENT_DIR, content_url(), $this->dir ) . '/' . sanitize_key( $slug ) . '/';
		$css = '';

		foreach ( $fonts as $font ) {
			$src = is_array( $font ) && is_string( $font['src'] ?? null ) ? ltrim( $font['src'], '/' ) : '';
			$range = is_array( $font ) && is_string( $font['unicodeRange'] ?? null ) ? preg_replace( '/[^uU+0-9a-fA-F?,\s-]/', '', $font['unicodeRange'] ) : '';

			if ( $src === '' || strpos( $src, '..' ) !== false || empty( $font['fontFamily'] ) || ! is_string( $font['fontFamily'] ) )
				continue;

			$css .= "@font-face {\n\tfont-display: swap;\n\tfont-family: \"" . esc_attr( $font['fontFamily'] ) . "\";\n";
			$css .= "\tfont-style: " . esc_attr( $font['fontStyle'] ?? 'normal' ) . ";\n\tfont-weight: " . esc_attr( $font['fontWeight'] ?? '400' ) . ";\n";
			$css .= "\tsrc: url(\"" . esc_url( $url . $src ) . "\") format(\"woff2\");\n";

			if ( $range )
				$css .= "\tunicode-range: $range;\n";

			$css .= "}\n\n";
		}

		return $css;
	}

	/**
	 * Every readable style, slug => style, in folder order. Folders that
	 * fail to read are left out; get() says why.
	 *
	 * @since 6.3
	 */

	public function all() {
		$styles = array();

		foreach ( glob( $this->dir . '/*/style.json' ) ?: array() as $path ) {
			$style = $this->get( basename( dirname( $path ) ) );

			if ( ! is_wp_error( $style ) )
				$styles[$style['slug']] = $style;
		}

		return $styles;
	}

	/**
	 * Whether a style is installed and its style.json can be used. Works on every
	 * request, unlike get().
	 *
	 * @since 6.3
	 */

	public function installed( $slug ) {
		return $this->name( $slug ) !== '';
	}

	/**
	 * A style's name, or empty when it isn't installed or can't be used. Works on
	 * every request, unlike get().
	 *
	 * @since 6.3
	 */

	public function name( $slug ) {
		$file = $slug === 'default' ? array() : $this->file( $slug );
		$check = $file && ! is_wp_error( $file ) ? $this->check( $file, $slug ) : $file;
		$name = '';

		if ( $slug === 'default' )
			$name = __( 'Marketers Delight', 'md' );
		elseif ( ! is_wp_error( $check ) && $check )
			$name = $check['name'];

		return $name;
	}

	/**
	 * One style's details, folder and values trimmed to the registered Design
	 * fields, for admin screens. A WP_Error says why it can't be used.
	 *
	 * @since 6.3
	 */

	public function get( $slug ) {
		$file = $this->file( $slug );
		$style = is_wp_error( $file ) ? $file : $this->check( $file, $slug );

		if ( ! is_wp_error( $style ) ) {
			$reader = new md_settings_file;
			$style['dir'] = $this->dir . '/' . $slug;
			$style['values'] = $reader->design_values( $file['sections']['design'] );
		}

		return $style;
	}

	/**
	 * A style's own values, kept to the Design groups. Works on every request,
	 * without registered fields. Default has none; a missing style gives none.
	 *
	 * @since 6.3
	 */

	public function values( $slug ) {
		$file = $slug === 'default' ? array() : $this->file( $slug );
		$entries = array();
		$values = array();

		if ( $file && ! is_wp_error( $file ) && ! is_wp_error( $this->check( $file, $slug ) ) )
			$entries = $file['sections']['design'];

		foreach ( $entries as $entry ) {
			$group = is_array( $entry ) && ( $entry['scope'] ?? '' ) === 'site' && is_array( $entry['values'] ?? null ) ? (string) ( $entry['group'] ?? '' ) : '';
			$design = $this->design_keys( $group, $entry['values'] ?? array() );

			if ( $design )
				$values[$group] = array_replace_recursive( $values[$group] ?? array(), $design );
		}

		return $values;
	}

	/**
	 * Your edits to a style: the site's stored Design values for the active
	 * style (never registered defaults), parked ones for the others.
	 *
	 * @since 6.3
	 */

	public function edits( $slug ) {
		$edits = array();

		if ( $slug === md_active_style() ) {
			$stored = md_setting_part( array_keys( md_design_groups() ) );

			foreach ( $stored as $group => $values )
				$edits[$group] = $this->design_keys( $group, $values );
		}
		else {
			$parked = (array) get_option( 'marketers_delight_styles', array() );
			$edits = $parked['edits'][$slug] ?? array();
		}

		return array_filter( (array) $edits );
	}

	/**
	 * The design values a style prints: its own values with your edits on top,
	 * ready for md_design and md_css.
	 *
	 * @since 6.3
	 */

	public function source( $slug ) {
		return array_replace_recursive( $this->values( $slug ), $this->edits( $slug ) );
	}

	/**
	 * The active style's source, or nothing for Default, whose values are
	 * the site's own.
	 *
	 * @since 6.3
	 */

	public function active_source() {
		$active = md_active_style();
		$source = array();

		if ( $active !== 'default' )
			$source = $this->source( $active );

		return $source;
	}

	/**
	 * The active styles, Default first: the default style, then the others in the
	 * Style Chooser (styles.chooser) that are still installed.
	 *
	 * @since 6.3
	 */

	public function active_styles() {
		$default = md_active_style();
		$stored = md_setting_part( array( 'styles' ) );
		$chooser = (array) ( $stored['styles']['chooser'] ?? array() );
		$active = array( $default );

		foreach ( $chooser as $slug )
			if ( is_string( $slug ) && ! in_array( $slug, $active, true ) && ( $slug === 'default' || $this->installed( $slug ) ) )
				$active[] = $slug;

		return $active;
	}

	/**
	 * Add a style to the active styles, or take it out ($on false). The default
	 * style stays active.
	 *
	 * @since 6.3
	 */

	public function activate( $slug, $on = true ) {
		$result = $slug === 'default' ? true : $this->get( $slug );

		if ( ! is_wp_error( $result ) && $slug === md_active_style() )
			$result = new WP_Error( 'md_style_default', __( 'Make another style the default before deactivating this one.', 'md' ) );

		if ( ! is_wp_error( $result ) ) {
			$active = $this->active_styles();
			$active = array_slice( $active, 1 );
			$active = array_diff( $active, array( $slug ) );
			$active = array_values( $active );
			$result = true;

			if ( $on )
				$active[] = $slug;

			$this->save_chooser( $active );
		}

		return $result;
	}

	/**
	 * Save the active styles besides the default.
	 *
	 * @since 6.3
	 */

	private function save_chooser( $chooser ) {
		$stored = md_setting_part( array( 'styles' ) );
		$styles = (array) $stored['styles'];
		$styles['chooser'] = $chooser;

		if ( ! $chooser )
			unset( $styles['chooser'] );

		if ( ! $styles )
			$styles = null;

		md_update_setting_part( array( 'styles' => $styles ) );
	}

	/**
	 * Make a style the default: the one the site is designed in. Your edits to the
	 * outgoing style are parked and the incoming style's come back, in one save.
	 * When the default was the only active style, the two swap; otherwise the
	 * outgoing style stays active.
	 *
	 * @since 6.3
	 */

	public function make_default( $slug ) {
		$current = md_active_style();
		$result = $slug === 'default' ? true : $this->get( $slug );

		if ( ! is_wp_error( $result ) && $slug !== $current ) {
			$result = true;
			$stored = md_setting_part( array_merge( array_keys( md_design_groups() ), array( 'styles' ) ) );
			$parked = (array) get_option( 'marketers_delight_styles', array() );
			$outgoing = $this->edits( $current );
			$incoming = $parked['edits'][$slug] ?? array();
			$styles = (array) $stored['styles'];
			$part = array();

			foreach ( array_keys( md_design_groups() ) as $group ) {
				$branch = array_replace_recursive( $this->design_keys( $group, $stored[$group], false ), $incoming[$group] ?? array() );
				$part[$group] = $branch ? $branch : null;
			}

			$chooser = $this->active_styles();
			$chooser = array_slice( $chooser, 1 );

			if ( $chooser )
				$chooser[] = $current;

			$chooser = array_diff( $chooser, array( $slug ) );
			$chooser = array_values( $chooser );
			$styles['active'] = $slug;
			$styles['chooser'] = $chooser;

			if ( $slug === 'default' )
				unset( $styles['active'] );

			if ( ! $chooser )
				unset( $styles['chooser'] );

			$part['styles'] = $styles ? $styles : null;

			unset( $parked['edits'][$slug] );
			$parked['edits'][$current] = $outgoing;

			md_update_setting_part( $part );
			$this->save_parked( $parked );
			update_option( 'md_compile_after_upgrade', true, false );
		}

		return $result;
	}

	/**
	 * Save the site's design as a new style named $name and make it the default.
	 * Your edits move into the style's file, so Marketers Delight is left clean.
	 *
	 * @since 6.3
	 */

	public function save_as( $name ) {
		$name = sanitize_text_field( $name );
		$slug = sanitize_key( sanitize_title( $name ) );
		$edits = $this->edits( 'default' );
		$filesystem = md_dropin_filesystem();
		$folder = $this->dir . '/' . $slug;
		$result = true;

		if ( ! current_user_can( 'install_plugins' ) || ! current_user_can( 'upload_plugins' ) )
			$result = new WP_Error( 'md_cannot_install', __( 'Sorry, you are not allowed to install styles.', 'md' ) );
		elseif ( md_active_style() !== 'default' )
			$result = new WP_Error( 'md_style_save_default', __( 'Only Marketers Delight can be saved as a style. Make it the default first.', 'md' ) );
		elseif ( ! $edits )
			$result = new WP_Error( 'md_style_save_empty', __( 'You haven\'t changed Marketers Delight, so there\'s nothing to save.', 'md' ) );
		elseif ( $slug === '' || $slug === 'default' )
			$result = new WP_Error( 'md_style_name', __( 'Give the style a name.', 'md' ) );
		elseif ( is_dir( $folder ) )
			$result = new WP_Error( 'md_style_exists', sprintf( __( 'A style in the `%s` folder already exists. Choose another name.', 'md' ), $slug ) );
		elseif ( ! $filesystem )
			$result = new WP_Error( 'md_filesystem', __( 'Could not access the file system.', 'md' ) );
		elseif ( ! $filesystem->exists( $this->dir ) && ! $filesystem->mkdir( $this->dir, FS_CHMOD_DIR ) )
			$result = new WP_Error( 'md_mkdir', __( 'Could not create the md-styles folder.', 'md' ) );

		if ( ! is_wp_error( $result ) ) {
			$entries = array();

			if ( isset( $edits['typography'] ) )
				$edits['typography'] = $this->without_inherited( $edits['typography'] );

			foreach ( array_filter( $edits ) as $group => $values )
				$entries[] = array(
					'scope' => 'site',
					'group' => $group,
					'values' => $values
				);

			$file = array(
				'format' => 'md-style',
				'version' => 1,
				'style' => array(
					'slug' => $slug,
					'name' => $name,
					'version' => '1.0',
					'requires_md' => MD_VERSION
				),
				'sections' => array( 'design' => $entries )
			);
			$json = wp_json_encode( $file, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			md_protect_dropin_directory( $this->dir, $filesystem );
			$written = $filesystem->mkdir( $folder, FS_CHMOD_DIR ) && $filesystem->put_contents( $folder . '/style.json', $json . "\n", FS_CHMOD_FILE );
			$result = new WP_Error( 'md_style_write', sprintf( __( 'The `%s` folder couldn\'t be written.', 'md' ), $slug ) );

			if ( $written ) {
				md_protect_dropin_directory( $folder, $filesystem );
				self::$files = array();
				$result = $this->make_default( $slug );
			}

			if ( $written && ! is_wp_error( $result ) ) {
				$this->reset( 'default' );
				$result = array(
					'slug' => $slug,
					'name' => $name
				);
			}
		}

		return $result;
	}

	/**
	 * Typography without Huge and h2–h6 fonts that only repeat what they inherit
	 * from h1, so a saved style's headings keep following h1 after it changes.
	 *
	 * @since 6.3
	 */

	private function without_inherited( $values ) {
		$design = new md_design;
		$body = $values['body'] ?? array();
		$h1 = $values['h1'] ?? array();
		$bold = empty( $body['bold'] ) ? 'bold' : $body['bold'];
		$family = empty( $body['font_family'] ) ? '' : $body['font_family'];
		$inherited = array(
			'font_family' => empty( $h1['font_family'] ) ? $family : $h1['font_family'],
			'font_weight' => empty( $h1['font_weight'] ) ? $bold : $h1['font_weight'],
			'letter_spacing' => $design->letter_spacing( $h1 ),
			'text_transform' => $design->text_transform( $h1 )
		);

		foreach ( array( 'huge', 'h2', 'h3', 'h4', 'h5', 'h6' ) as $type ) {
			if ( empty( $values[$type] ) || ! is_array( $values[$type] ) )
				continue;

			$font = $values[$type];
			$font_settings = array(
				'font_family' => $font['font_family'] ?? '',
				'font_weight' => $font['font_weight'] ?? '',
				'letter_spacing' => $design->letter_spacing( $font ),
				'text_transform' => $design->text_transform( $font )
			);

			foreach ( $font_settings as $key => $value )
				if ( $value !== '' && (string) $value === (string) $inherited[$key] )
					unset( $values[$type][$key] );

			if ( ! $values[$type] )
				unset( $values[$type] );
		}

		return $values;
	}

	/**
	 * Clear your edits to a style, so it shows its own values again: all of them,
	 * or only $paths (lists of keys, like array( 'colors', 'header' )). For the
	 * active style that clears the site's Design values.
	 *
	 * @since 6.3
	 */

	public function reset( $slug, $paths = array() ) {
		$result = $slug === 'default' ? true : $this->get( $slug );

		if ( ! is_wp_error( $result ) && $slug === md_active_style() ) {
			$result = true;
			$stored = md_setting_part( array_keys( md_design_groups() ) );
			$part = array();

			foreach ( array_keys( md_design_groups() ) as $group ) {
				if ( $paths )
					$branch = $this->without( $stored[$group], $paths, $group );
				else
					$branch = $this->design_keys( $group, $stored[$group], false );

				$part[$group] = $branch ? $branch : null;
			}

			md_update_setting_part( $part );
			update_option( 'md_compile_after_upgrade', true, false );
		}
		elseif ( ! is_wp_error( $result ) ) {
			$result = true;
			$parked = (array) get_option( 'marketers_delight_styles', array() );
			$edits = $this->edits( $slug );
			$kept = array();

			if ( $paths )
				foreach ( $edits as $group => $values )
					$kept[$group] = $this->without( $values, $paths, $group );

			$parked['edits'][$slug] = array_filter( $kept );
			$this->save_parked( $parked );
		}

		return $result;
	}

	/**
	 * A group's values without the paths that start in it, emptied branches
	 * dropped. Paths in other groups are skipped.
	 *
	 * @since 6.3
	 */

	private function without( $tree, $paths, $group ) {
		$tree = is_array( $tree ) ? $tree : array();

		foreach ( $paths as $path )
			if ( isset( $path[0] ) && $path[0] === $group )
				$tree = $this->unset_path( $tree, array_slice( $path, 1 ) );

		return $tree;
	}

	/**
	 * Remove one key path from a tree, dropping branches it leaves empty.
	 *
	 * @since 6.3
	 */

	private function unset_path( $tree, $path ) {
		$key = array_shift( $path );

		if ( ! $path )
			unset( $tree[$key] );
		elseif ( isset( $tree[$key] ) && is_array( $tree[$key] ) ) {
			$tree[$key] = $this->unset_path( $tree[$key], $path );

			if ( ! $tree[$key] )
				unset( $tree[$key] );
		}

		return $tree;
	}

	/**
	 * Delete an inactive style's folder and your edits to it.
	 *
	 * @since 6.3
	 */

	public function delete( $slug ) {
		global $wp_filesystem;

		$result = $this->get( $slug );

		if ( ! is_wp_error( $result ) && in_array( $slug, $this->active_styles(), true ) )
			$result = new WP_Error( 'md_style_active', __( 'Deactivate this style before deleting it.', 'md' ) );

		if ( ! is_wp_error( $result ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
			$this->reset( $slug );
			$deleted = $wp_filesystem && $wp_filesystem->delete( $result['dir'], true );
			$result = true;

			if ( ! $deleted )
				$result = new WP_Error( 'md_style_delete', sprintf( __( 'The `%s` folder couldn\'t be deleted.', 'md' ), $slug ) );
		}

		return $result;
	}

	/**
	 * Styles MD.com lists for this license that aren't installed, from the last
	 * update check: included ones (with a package) and upgrade ones.
	 *
	 * @since 6.3
	 */

	public function available() {
		$listed = md_license_setting( 'styles', array() );
		$installed = $this->all();
		$available = array();

		foreach ( (array) $listed as $slug => $style )
			if ( is_array( $style ) && ! isset( $installed[$slug] ) && $slug !== 'default' )
				$available[$slug] = $style;

		return $available;
	}

	/**
	 * Install a style the license includes, from its package on MD.com.
	 *
	 * @since 6.3
	 */

	public function install_available( $slug ) {
		$available = $this->available();
		$style = $available[$slug] ?? array();
		$result = new WP_Error( 'md_style_unavailable', __( 'That style is not available to install.', 'md' ) );

		if ( ( $style['status'] ?? '' ) === 'included' && ! empty( $style['package'] ) )
			$result = $this->install( $style['package'] );

		return $result;
	}

	/**
	 * Install a style from an uploaded .zip (one folder holding style.json) or
	 * .json ($args['json']). Without `overwrite`, an installed style returns a
	 * `md_style_exists` error holding both versions.
	 *
	 * @since 6.3
	 */

	public function install( $package, $args = array() ) {
		$args = wp_parse_args( $args, array(
			'overwrite' => false,
			'json' => false,
			'skin' => null
		) );
		$filesystem = md_dropin_filesystem();
		$result = true;

		if ( ! current_user_can( 'install_plugins' ) || ! current_user_can( 'upload_plugins' ) )
			$result = new WP_Error( 'md_cannot_install', __( 'Sorry, you are not allowed to install styles.', 'md' ) );
		elseif ( ! $filesystem )
			$result = new WP_Error( 'md_filesystem', __( 'Could not access the file system.', 'md' ) );
		elseif ( ! $filesystem->exists( $this->dir ) && ! $filesystem->mkdir( $this->dir, FS_CHMOD_DIR ) )
			$result = new WP_Error( 'md_mkdir', __( 'Could not create the md-styles folder.', 'md' ) );

		if ( ! is_wp_error( $result ) ) {
			md_protect_dropin_directory( $this->dir, $filesystem );

			if ( $args['json'] )
				$result = $this->install_json( $package, $args['overwrite'], $filesystem );
			else
				$result = $this->install_zip( $package, $args );
		}

		if ( ! is_wp_error( $result ) ) {
			md_protect_dropin_directory( $this->dir . '/' . $result['slug'], $filesystem );
			self::$files = array();
			$style = $this->get( $result['slug'] );
			$result['name'] = is_wp_error( $style ) ? $result['slug'] : $style['name'];
			$result['version'] = is_wp_error( $style ) ? '' : $style['version'];

			if ( $result['slug'] === md_active_style() )
				update_option( 'md_compile_after_upgrade', true, false );
		}

		return $result;
	}

	/**
	 * The folder styles install into.
	 *
	 * @since 6.3
	 */

	public function dir() {
		return $this->dir;
	}

	/**
	 * A style folder's details before it's installed, or a WP_Error when it
	 * isn't a style.
	 *
	 * @since 6.3
	 */

	public function package( $folder, $slug ) {
		$path = trailingslashit( $folder ) . 'style.json';
		$result = new WP_Error( 'md_style_package', __( 'The style folder must contain style.json.', 'md' ) );

		if ( is_file( $path ) && ! is_link( $path ) )
			$result = $this->read( $path, __( 'The style folder\'s style.json isn\'t an MD style.', 'md' ) );

		if ( ! is_wp_error( $result ) )
			$result = $this->check( $result, $slug );

		return $result;
	}

	/**
	 * The error for an upload of an installed style, with the current and
	 * uploaded details the upload panel compares.
	 *
	 * @since 6.3
	 */

	public function exists_error( $slug, $uploaded ) {
		$current = $this->get( $slug );
		$keys = array(
			'Name' => 'name',
			'Version' => 'version',
			'Author' => 'author',
			'RequiresMD' => 'requires_md'
		);
		$data = array(
			'slug' => $slug,
			'current' => array(),
			'uploaded' => array()
		);

		foreach ( $keys as $key => $field ) {
			$data['current'][$key] = is_wp_error( $current ) ? '' : $current[$field];
			$data['uploaded'][$key] = is_wp_error( $uploaded ) ? '' : $uploaded[$field];
		}

		return new WP_Error( 'md_style_exists', __( 'This style is already installed.', 'md' ), $data );
	}

	/**
	 * Write an uploaded style.json into its own folder, named by its slug.
	 *
	 * @since 6.3
	 */

	private function install_json( $package, $overwrite, $filesystem ) {
		$file = $this->read( $package, __( 'This file isn\'t an MD style.', 'md' ) );
		$slug = ! is_wp_error( $file ) && is_string( $file['style']['slug'] ?? null ) ? $file['style']['slug'] : '';
		$folder = $this->dir . '/' . $slug;
		$result = $file;

		if ( ! is_wp_error( $file ) && $slug === '' )
			$result = new WP_Error( 'md_style_slug', __( 'The style file needs a slug.', 'md' ) );
		elseif ( ! is_wp_error( $file ) )
			$result = $this->check( $file, $slug );

		if ( ! is_wp_error( $result ) && ! $overwrite && is_dir( $folder ) )
			$result = $this->exists_error( $slug, $result );

		if ( ! is_wp_error( $result ) ) {
			$replaced = is_dir( $folder );
			$written = ( $replaced || $filesystem->mkdir( $folder, FS_CHMOD_DIR ) ) && $filesystem->put_contents( $folder . '/style.json', (string) file_get_contents( $package ), FS_CHMOD_FILE );
			$result = array(
				'slug' => $slug,
				'replaced' => $replaced
			);

			if ( ! $written )
				$result = new WP_Error( 'md_style_write', sprintf( __( 'The `%s` folder couldn\'t be written.', 'md' ), $slug ) );
		}

		return $result;
	}

	/**
	 * Install a style .zip with WordPress's upgrader.
	 *
	 * @since 6.3
	 */

	private function install_zip( $package, $args ) {
		require_once MD_DIR . 'api/styles/upgrader.php';

		$skin = $args['skin'] ? $args['skin'] : new WP_Ajax_Upgrader_Skin();
		$upgrader = new MD_Style_Upgrader( $skin, $this );
		$result = $upgrader->install( $package, array( 'overwrite_package' => (bool) $args['overwrite'] ) );
		$errors = method_exists( $skin, 'get_errors' ) ? $skin->get_errors() : null;

		if ( ! is_wp_error( $result ) && ! $result && $errors && $errors->has_errors() )
			$result = $errors;
		elseif ( ! is_wp_error( $result ) && ! $result )
			$result = new WP_Error( 'md_style_install', __( 'Could not install the style.', 'md' ) );
		elseif ( ! is_wp_error( $result ) )
			$result = array(
				'slug' => $upgrader->installed,
				'replaced' => $upgrader->replaced
			);

		return $result;
	}

	/**
	 * Save the parked edits, deleting the option once nothing is parked.
	 *
	 * @since 6.3
	 */

	private function save_parked( $parked ) {
		$parked['edits'] = array_filter( (array) ( $parked['edits'] ?? array() ) );
		$parked = array_filter( $parked );

		if ( $parked )
			update_option( 'marketers_delight_styles', $this->not_autoloaded( $parked ) );
		else
			delete_option( 'marketers_delight_styles' );
	}

	/**
	 * Create the parked edits option unautoloaded before its first save.
	 *
	 * @since 6.3
	 */

	public function not_autoloaded( $value ) {
		add_option( 'marketers_delight_styles', array(), '', false );

		return $value;
	}

	/**
	 * A group's design part ($keep true) or the rest of it: the keys a style owns,
	 * from md_design_groups(). $tree is the group's values or its fields.
	 *
	 * @since 6.3
	 */

	public function design_keys( $group, $tree, $keep = true ) {
		$design = md_design_groups();
		$tree = is_array( $tree ) ? $tree : array();

		if ( ! isset( $design[$group] ) )
			$tree = $keep ? array() : $tree;
		elseif ( $design[$group] === true )
			$tree = $keep ? $tree : array();
		else
			$tree = $this->filter_keys( $tree, $design[$group], $keep );

		return $tree;
	}

	/**
	 * Keep ($keep true) or drop the parts of a tree named in a tree of keys.
	 *
	 * @since 6.2 As md_settings_file::filter_fields().
	 */

	private function filter_keys( $tree, $keys, $keep = true ) {
		$filtered = array();

		foreach ( $tree as $key => $value ) {
			if ( isset( $keys[$key] ) && is_array( $keys[$key] ) ) {
				$nested = is_array( $value ) ? $this->filter_keys( $value, $keys[$key], $keep ) : array();

				if ( $nested )
					$filtered[$key] = $nested;
			}
			elseif ( isset( $keys[$key] ) === $keep )
				$filtered[$key] = $value;
		}

		return $filtered;
	}

	/**
	 * A style's style.json, decoded once per request, or a WP_Error when it
	 * isn't installed or isn't a style file.
	 *
	 * @since 6.3
	 */

	private function file( $slug ) {
		$path = $this->dir . '/' . sanitize_key( $slug ) . '/style.json';

		if ( ! isset( self::$files[$path] ) ) {
			$file = new WP_Error( 'md_style_missing', sprintf( __( 'The `%s` style isn\'t installed.', 'md' ), $slug ) );
			$not_style = sprintf( __( 'The `%s` folder doesn\'t hold a style file.', 'md' ), $slug );

			if ( is_readable( $path ) )
				$file = $this->read( $path, $not_style );

			self::$files[$path] = $file;
		}

		return self::$files[$path];
	}

	/**
	 * Decode a style.json, or a WP_Error ($not_style as its message) when it
	 * isn't one, or a newer MD made it.
	 *
	 * @since 6.3
	 */

	private function read( $path, $not_style ) {
		$file = json_decode( (string) file_get_contents( $path ), true, 64 );

		if ( ! is_array( $file ) || ( $file['format'] ?? '' ) !== 'md-style' )
			$file = new WP_Error( 'md_style_format', $not_style );
		elseif ( ! is_numeric( $file['version'] ?? null ) || (int) $file['version'] > 1 )
			$file = new WP_Error( 'md_import_version', __( 'This file was made by a newer version of MD. Update MD, then upload it again.', 'md' ) );
		else
			$file['sections']['design'] = is_array( $file['sections']['design'] ?? null ) ? $file['sections']['design'] : array();

		return $file;
	}

	/**
	 * A file's style details, or a WP_Error when it isn't a style for this
	 * folder or needs a newer MD.
	 *
	 * @since 6.3
	 */

	private function check( $file, $slug ) {
		$style = isset( $file['style'] ) && is_array( $file['style'] ) ? $file['style'] : array();
		$requires = isset( $style['requires_md'] ) && is_string( $style['requires_md'] ) ? $style['requires_md'] : '';
		$result = array(
			'slug' => $slug,
			'name' => isset( $style['name'] ) && is_string( $style['name'] ) ? sanitize_text_field( $style['name'] ) : '',
			'description' => isset( $style['description'] ) && is_string( $style['description'] ) ? sanitize_text_field( $style['description'] ) : '',
			'version' => isset( $style['version'] ) && is_string( $style['version'] ) ? sanitize_text_field( $style['version'] ) : '',
			'author' => isset( $style['author'] ) && is_string( $style['author'] ) ? sanitize_text_field( $style['author'] ) : '',
			'author_uri' => isset( $style['author_uri'] ) && is_string( $style['author_uri'] ) ? esc_url_raw( $style['author_uri'] ) : '',
			'uri' => isset( $style['uri'] ) && is_string( $style['uri'] ) ? esc_url_raw( $style['uri'] ) : '',
			'tags' => isset( $style['tags'] ) && is_array( $style['tags'] ) ? array_values( array_filter( array_map( 'sanitize_text_field', array_filter( $style['tags'], 'is_string' ) ) ) ) : array(),
			'requires_md' => $requires,
			'license' => isset( $style['license'] ) && $style['license'] === 'pro' ? 'pro' : ''
		);

		if ( $slug === 'default' || sanitize_key( $slug ) !== $slug || ! isset( $style['slug'] ) || $style['slug'] !== $slug )
			$result = new WP_Error( 'md_style_slug', sprintf( __( 'The `%s` style\'s slug must match its folder name, and can\'t be `default`.', 'md' ), $slug ) );
		elseif ( $result['name'] === '' )
			$result = new WP_Error( 'md_style_name', sprintf( __( 'The `%s` style needs a name.', 'md' ), $slug ) );
		elseif ( $requires === '' || version_compare( $requires, MD_VERSION, '>' ) )
			$result = new WP_Error( 'md_style_requires', sprintf( __( 'The `%1$s` style needs MD %2$s or newer.', 'md' ), $slug, $requires ? $requires : '?' ) );

		return $result;
	}
}
