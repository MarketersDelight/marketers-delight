<?php
/**
 * Read style packages: folders in wp-content/md-styles, each with a style.json
 * (format md-style) holding the style's details and its design values.
 *
 * @since 6.3
 */

class md_styles {

	private $dir;

	/**
	 * Read styles from wp-content/md-styles, or from $dir.
	 *
	 * @since 6.3
	 */

	public function __construct( $dir = null ) {
		$this->dir = untrailingslashit( $dir ? $dir : WP_CONTENT_DIR . '/md-styles' );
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
	 * One style: its details, folder and design values (group => values,
	 * ready for md_design). A WP_Error says why it can't be used.
	 *
	 * @since 6.3
	 */

	public function get( $slug ) {
		$reader = new md_settings_file;
		$path = $this->dir . '/' . sanitize_key( $slug ) . '/style.json';
		$style = new WP_Error( 'md_style_missing', sprintf( __( 'The `%s` style isn\'t installed.', 'md' ), $slug ) );

		if ( is_readable( $path ) ) {
			$file = $reader->read( (string) file_get_contents( $path ) );
			$style = is_wp_error( $file ) ? $file : $this->check( $file, $slug );
		}

		if ( ! is_wp_error( $style ) ) {
			$style['dir'] = dirname( $path );
			$style['values'] = $reader->design_values( $file['sections']['design'] ?? array() );
		}

		return $style;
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
			'tags' => isset( $style['tags'] ) && is_array( $style['tags'] ) ? array_values( array_filter( array_map( 'sanitize_text_field', array_filter( $style['tags'], 'is_string' ) ) ) ) : array(),
			'requires_md' => $requires,
			'license' => isset( $style['license'] ) && $style['license'] === 'pro' ? 'pro' : ''
		);

		if ( $file['format'] !== 'md-style' )
			$result = new WP_Error( 'md_style_format', sprintf( __( 'The `%s` folder doesn\'t hold a style file.', 'md' ), $slug ) );
		elseif ( $slug === 'default' || sanitize_key( $slug ) !== $slug || ! isset( $style['slug'] ) || $style['slug'] !== $slug )
			$result = new WP_Error( 'md_style_slug', sprintf( __( 'The `%s` style\'s slug must match its folder name, and can\'t be `default`.', 'md' ), $slug ) );
		elseif ( $result['name'] === '' )
			$result = new WP_Error( 'md_style_name', sprintf( __( 'The `%s` style needs a name.', 'md' ), $slug ) );
		elseif ( $requires === '' || version_compare( $requires, MD_VERSION, '>' ) )
			$result = new WP_Error( 'md_style_requires', sprintf( __( 'The `%1$s` style needs MD %2$s or newer.', 'md' ), $slug, $requires ? $requires : '?' ) );

		return $result;
	}
}
