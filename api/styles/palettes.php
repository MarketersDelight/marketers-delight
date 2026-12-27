<?php
/**
 * A style's palettes: its main palette and an optional alternate (colors.alternate,
 * shipped or edited in Palette). Light and dark come only from each palette's page
 * color, for the browser.
 *
 * @since 6.3
 */

class md_palettes {

	private $styles;

	/**
	 * Read styles through md_styles.
	 *
	 * @since 6.3
	 */

	public function __construct() {
		$this->styles = new md_styles;
	}

	/**
	 * Show a style's main or alternate palette with ?md_palette=main|alternate (and
	 * ?md_style=slug for a style that isn't active).
	 *
	 * @since 6.3
	 */

	public function init() {
		add_action( 'wp_enqueue_scripts', array( $this, 'preview_css' ), 21 );
	}

	/**
	 * A style's alternate palette: color key => hex, only the colors it sets.
	 *
	 * @since 6.3
	 */

	public function alternate( $slug ) {
		$source = $this->styles->source( $slug );
		$alternate = array();

		foreach ( (array) ( $source['colors']['alternate'] ?? array() ) as $key => $color )
			if ( ! empty( $color['hex'] ) )
				$alternate[$key] = $color['hex'];

		return $alternate;
	}

	/**
	 * A style's design values with its main or alternate palette. Colors the
	 * alternate leaves out stay as in the main. Ready for md_design and md_css.
	 *
	 * @since 6.3
	 */

	public function source( $slug, $palette = 'main' ) {
		$source = $this->styles->source( $slug );

		if ( $palette === 'alternate' )
			foreach ( $this->alternate( $slug ) as $key => $hex )
				$source['colors'] = $this->set_hex( $source['colors'] ?? array(), $key, $hex );

		return $source;
	}

	/**
	 * Set one color's hex: an additional color when the key matches one, else the
	 * built-in palette color.
	 *
	 * @since 6.3
	 */

	private function set_hex( $colors, $key, $hex ) {
		$additional = false;

		foreach ( (array) ( $colors['custom'] ?? array() ) as $i => $color ) {
			$name = ! empty( $color['key'] ) ? $color['key'] : ( $color['name'] ?? '' );

			if ( $name !== '' && sanitize_title( $name ) === $key ) {
				$colors['custom'][$i]['hex'] = $hex;
				$additional = true;
			}
		}

		if ( ! $additional )
			$colors['palette'][$key]['hex'] = $hex;

		return $colors;
	}

	/**
	 * Light or dark, from a palette's page color: what the browser is told, and
	 * which palette a dark-mode device gets.
	 *
	 * @since 6.3
	 */

	public function scheme( $slug, $palette = 'main' ) {
		$source = $this->source( $slug, $palette );
		$colors = new md_design_colors( $source );
		$base = $colors->base_palette();
		$scheme = 'dark';

		if ( md_color_is_light( $base['background']['hex'] ) )
			$scheme = 'light';

		return $scheme;
	}

	/**
	 * Whether a style's two palettes are one light and one dark, so a visitor's
	 * device has something to choose between.
	 *
	 * @since 6.3
	 */

	public function differs( $slug ) {
		return $this->alternate( $slug ) && $this->scheme( $slug ) !== $this->scheme( $slug, 'alternate' );
	}

	/**
	 * The palette visitors see before they pick: device (their device's light or dark),
	 * main or alternate, from the Light and Dark setting (colors.light_dark).
	 *
	 * @since 6.3
	 */

	public function start( $slug ) {
		$source = $this->styles->source( $slug );
		$setting = $source['colors']['light_dark'] ?? '';
		$start = 'main';

		if ( $this->differs( $slug ) && in_array( $setting, array( 'main', 'alternate' ), true ) )
			$start = $setting;
		elseif ( $this->differs( $slug ) )
			$start = 'device';

		return $start;
	}

	/**
	 * Whether a style follows the visitor's device between its palettes until they pick.
	 *
	 * @since 6.3
	 */

	public function follows( $slug ) {
		return $this->start( $slug ) === 'device';
	}

	/**
	 * The style and palette ?md_palette asks to preview, for people who can change the
	 * site's design: the active style, or ?md_style when it's installed. Empty otherwise.
	 *
	 * @since 6.3
	 */

	public function preview() {
		$palette = isset( $_GET['md_palette'] ) ? sanitize_key( wp_unslash( $_GET['md_palette'] ) ) : '';
		$slug = isset( $_GET['md_style'] ) ? sanitize_key( wp_unslash( $_GET['md_style'] ) ) : md_active_style();
		$allowed = in_array( $palette, array( 'main', 'alternate' ), true ) && current_user_can( 'edit_theme_options' );
		$preview = array();

		if ( $allowed && ( $slug === 'default' || $this->styles->installed( $slug ) ) )
			$preview = array(
				'style' => $slug,
				'palette' => $palette
			);

		return $preview;
	}

	/**
	 * Show the previewed style and palette's full stylesheet in place of style.css,
	 * compiled fresh on each preview request.
	 *
	 * @since 6.3
	 */

	public function preview_css() {
		$preview = $this->preview();

		if ( $preview ) {
			$source = $this->source( $preview['style'], $preview['palette'] );
			$compiled = new md_compiled_assets;
			$css = new md_css( $preview['style'], $source );
			$file = "style-{$preview['style']}-{$preview['palette']}.css";

			$compiled->write( $file, $css->generate( 'style' ) );
			wp_dequeue_style( 'marketers-delight' );
			wp_dequeue_style( 'md-style-preview' );
			wp_enqueue_style( 'md-palette-preview', $compiled->url( $file ), array(), $compiled->version( $file ) );
		}
	}
}
