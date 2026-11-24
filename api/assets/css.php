<?php
/**
 * This class generates MD CSS files and other actions.
 *
 * @since 4.9.4
 */

class md_css {

	public $files;
	public $site_width;
	private $compiled;
	private $source;
	private $style = 'default';
	private $design;

	/**
	 * Set properties. $style compiles that style instead of the active one;
	 * $other_styles are printed with it, so their values become variables.
	 *
	 * @since 4.9.4
	 * @since 6.3 $style, $other_styles.
	 */

	public function __construct( $style = null, $other_styles = array() ) {
		$styles = new md_styles;
		$this->style = md_active_style();
		$this->source = null;

		if ( $style && $style !== $this->style ) {
			$this->style = $style;
			$this->source = $styles->source( $style );
		}

		$this->design = new md_design( $this->source );
		$this->compiled = new md_compiled_assets;
		$this->files = $this->files();

		if ( $other_styles ) {
			$printed = array( $this );

			foreach ( $other_styles as $slug )
				$printed[] = new md_css( $slug );

			$this->share_variables( $printed );
		}
	}

	/**
	 * Give each printed style the variables any of them sets: its own value, or
	 * its unset value when it doesn't set one. Each style compiles once to see.
	 *
	 * @since 6.3
	 */

	private function share_variables( $styles ) {
		$used = array();

		foreach ( $styles as $css ) {
			$css->render( 'style' );

			foreach ( $css->design->css_values() as $name => $value )
				if ( $value[0] !== '' )
					$used[$name] = true;
		}

		foreach ( $styles as $css ) {
			$values = $css->design->css_values();
			$variables = array();

			foreach ( array_keys( $used ) as $name ) {
				$value = $values[$name] ?? array( '', 'inherit' );
				$variables[$name] = $value[0] !== '' ? $value[0] : $value[1];
			}

			$css->design->set_variables( $variables );
		}
	}

	/**
	 * A list of CSS files to generate from templates.
	 *
	 * @since 4.9
	 */

	public function files() {
		$templates = $this->css_templates();

		// All dynamically rendered CSS files

		$files = array(
			'style' => array(
				'output' => 'style.css',
				'templates' => $templates,
				'style_guide' => $this->style_guide( $templates )
			),
			'classic-editor' => array(
				'output' => 'classic-editor.css',
				'minify' => true,
				'templates' => $this->classic_editor_css(),
				'replace' => array(
					'.format' => '.mce-content-body'
				)
			),
			'block-editor' => array(
				'output' => 'block-editor.css',
				'minify' => true,
				'templates' => $this->block_editor_css( $templates ),
				'replace' => array(
					'.format' => '.editor-styles-wrapper'
				)
			),
			'font-icons' => array(
				'output' => 'font-icons.css',
				'templates' => array(
					'font-icons' => locate_template( 'css/font-icons.php' )
				)
			)
		);

		$files = array_merge( $files, apply_filters( 'md_css_files', array() ) );

		foreach ( $files as $file => $fields ) {
			if ( empty( $fields['output'] ) && ! empty( $fields['path'] ) )
				$files[$file]['output'] = basename( $fields['path'] );
		}

		// Return list of files by group

		return $files;
	}

	/**
	 * Build the complete ordered list of authored CSS templates.
	 *
	 * @since 6.0
	 */

	protected function css_templates() {
		$templates = array(
			'style' => locate_template( 'css/style.php' ),
			'format' => locate_template( 'css/format.php' ),
			'buttons' => locate_template( 'css/buttons.php' ),
			'forms' => locate_template( 'css/forms.php' ),
			'ui' => locate_template( 'css/ui.php' ),
			'menus' => locate_template( 'css/menus.php' ),
			'header' => locate_template( 'css/header.php' ),
			'title' => locate_template( 'css/title.php' ),
			'layout' => locate_template( 'css/layout.php' ),
			'loop' => locate_template( 'css/loop.php' ),
			'timeline' => locate_template( 'css/timeline.php' ),
			'alignments' => locate_template( 'css/alignments.php' ),
			'page' => locate_template( 'css/page.php' ),
			'comments' => locate_template( 'css/comments.php' ),
			'widgets' => locate_template( 'css/widgets.php' ),
			'panel' => locate_template( 'css/panel.php' ),
			'helpers' => locate_template( 'css/helpers.php' )
		);

		$templates = array_merge( $templates, apply_filters( 'md_dropins_css_templates', array() ) );
		$templates = apply_filters( 'md_style_css_templates', $templates );

		if ( $this->style !== 'default' )
			$templates['styles'] = array( 'path' => '', 'scope' => ':root' );

		$child = get_stylesheet_directory() . '/style.css';

		if ( is_child_theme() && file_exists( $child ) && md_setting( array( 'settings', 'css', 'child' ) ) ) {
			$templates['child'] = $child;

			$child_dynamic = get_stylesheet_directory() . '/style.php';

			if ( file_exists( $child_dynamic ) )
				$templates['child_dynamic'] = $child_dynamic;
		}

		return $templates;
	}

	/**
	 * Compile the full canonical stylesheet into the Block Editor,
	 * then load editor-only corrections last.
	 *
	 * @since 6.0
	 */

	protected function block_editor_css( $templates ) {
		unset( $templates['alignments'] );
		$templates['block-editor'] = locate_template( 'css/block-editor.php' );

		return $templates;
	}

	/**
	 * Build the intentionally limited Classic Editor stylesheet.
	 * Active Drop-ins may opt in with css/classic-editor.php.
	 *
	 * @since 6.0
	 */

	protected function classic_editor_css() {
		$templates = array(
			'classic-editor' => locate_template( 'css/classic-editor.php' )
		);

		foreach ( md_get_dropins( 'active' ) as $dropin ) {
			$dropin = sanitize_key( $dropin );
			$path = MD_INSTALLED_DROPINS . "/{$dropin}/css/classic-editor.php";

			if ( file_exists( $path ) )
				$templates["{$dropin}-classic-editor"] = $path;
		}

		return apply_filters( 'md_classic_editor_css_templates', $templates );
	}

	/**
	 * Compile CSS in the user designated manner on call.
	 *
	 * @since 4.8
	 */

	public function compile( $delete = null ) {
		$inline = md_setting( array( 'settings', 'css', 'inline' ) );

		foreach ( $this->files as $file => $fields ) {
			if ( $file === 'style' ) {
				if ( ! empty( $inline ) ) {
					update_option( 'marketers_delight_style_css', $this->minify( 'style' ), false );
					continue;
				}

				if ( isset( $delete ) )
					delete_option( 'marketers_delight_style_css' );
			}

			$css = $this->generate( $file );
			$result = $this->compiled->write( $fields['output'], $css );

			if ( is_wp_error( $result ) )
				return $result;
		}

		if ( class_exists( 'WP_Theme_JSON_Resolver' ) )
			WP_Theme_JSON_Resolver::clean_cached_data();

		return true;
	}

	/**
	 * Render CSS Templates into static CSS.
	 *
	 * @since 4.8
	 */

	public function generate( $file ) {
		if ( ! empty( $this->files[$file]['minify'] ) )
			$css = $this->minify( $file );
		else
			$css = $this->clean( $this->render( $file ) );

		return $this->prepend_theme_header( $css, $file );
	}

	/**
	 * Prepend parent theme metadata to the generated frontend stylesheet.
	 *
	 * @since 6.0
	 */

	private function prepend_theme_header( $css, $file ) {
		if ( $file !== 'style' )
			return $css;

		$header = is_readable( MD_DIR . 'style.css' ) ? trim( file_get_contents( MD_DIR . 'style.css' ) ) : '';

		return $header ? $header . "\n" . $css : $css;
	}

	/**
	 * Remove all whitespace, line breaks, unwanted characters,
	 * and other requirements for file minification.
	 *
	 * @since 4.9.1
	 */

	public function minify( $file ) {
		$css = $this->render( $file );
		$css = preg_replace( '!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $css );
		$s = array( "\r", "\n", "\t", ' }', '{ ', ' {', '; ', ': ', ', ', '   ' );
		$r = array( '', '', '', '}', '{', '{', ';', ':', ',', '' );

		$css = str_replace( $s, $r, $css );
		$css = $this->clean( $css );

		return $css;
	}

	/**
	 * Render and adapt all CSS templates registered to a file.
	 *
	 * @since 6.0
	 */

	private function render( $file ) {
		ob_start();

		$this->templates( $file );

		return $this->replace( ob_get_clean(), $file );
	}

	/**
	 * Print this style's own CSS: its fonts, then its css.php, which prefixes its
	 * rules with $scope (:root in style.css, [data-md-style="slug"] in a layer).
	 *
	 * @since 6.3
	 */

	private function style_css( $scope ) {
		$styles = new md_styles;
		$path = $styles->path( $this->style, 'css.php' );

		echo $styles->font_faces( $this->style );

		if ( $this->style !== 'default' && is_readable( $path ) ) {
			include $path;
			echo "\n\n";
		}
	}

	/**
	 * What a page needs to show another style too: its --md-* variables that
	 * differ from the active style's, its fonts and css.php, under its scope.
	 *
	 * @since 6.3
	 */

	public function layer( $slug ) {
		$active = new md_css;
		$style = new md_css( $slug );
		$active->share_variables( array( $active, $style ) );
		$scope = '[data-md-style="' . $slug . '"]';
		$changed = array_diff_assoc( $style->variables(), $active->variables() );
		$css = '';

		foreach ( $changed as $name => $value )
			$css .= "\t$name: $value;\n";

		if ( $css )
			$css = "$scope {\n$css}\n\n";

		$style->files['layer'] = array( 'templates' => array( 'styles' => array( 'path' => '', 'scope' => $scope ) ) );

		return $css . $style->render( 'layer' );
	}

	/**
	 * The --md-* variables css/--vars.php prints for this style, name => value.
	 *
	 * @since 6.3
	 */

	private function variables() {
		$this->files['variables'] = array( 'templates' => array( 'variables' => locate_template( 'css/--vars.php' ) ) );
		preg_match_all( '/^\s*(--[\w-]+):\s*(.*?);\s*$/m', $this->render( 'variables' ), $lines );

		return array_combine( $lines[1], $lines[2] );
	}

	/**
	 * Clean up CSS before saving.
	 *
	 * @since 4.9.4
	 */

	public function clean( $css ) {
		$css = str_replace( array( '<style type="text/css">', '<style type=\'text/css\'>', '<style>', '</style>' ), '', $css );
		$css = preg_replace( "/(^[\r\n]*|[\r\n]+)[\s\t]*[\r\n]+/", "\n", $css );

		return trim( $css );
	}

	/**
	 * Apply file-level string swaps to rendered CSS.
	 *
	 * @since 6.0
	 */

	private function replace( $css, $file ) {
		if ( empty( $this->files[$file]['replace'] ) )
			return $css;

		return str_replace( array_keys( $this->files[$file]['replace'] ), $this->files[$file]['replace'], $css );
	}

	/**
	 * Fluid font sizes and line heights for each typography area, plus the
	 * small, tiny and intro text sizes from the body size.
	 *
	 * @since 6.3
	 */

	public function sizes( $typography ) {
		$sizes = array();
		$body = $typography['body'];

		foreach ( array( 'body', 'huge', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'sidebar', 'footer' ) as $type ) {
			$font = $typography[$type];
			$sizes[$type] = array(
				'font_size' => $this->fluid( $font['font_size']['desktop'], $font['font_size']['mobile'] ?? null ),
				'line_height' => $this->fluid( $font['line_height']['desktop'], $font['line_height']['mobile'] ?? null )
			);
		}

		foreach ( array( 'small' => 1, 'tiny' => 2 ) as $scale => $step )
			$sizes[$scale] = array(
				'font_size' => $this->scaled( $body['font_size'], $step ),
				'line_height' => $this->scaled( $body['line_height'], $step )
			);

		$intro_desktop = round( $body['font_size']['desktop'] * 1.2 );
		$intro_mobile = round( $body['font_size']['mobile'] * 1.2 );
		$sizes['intro'] = array( 'font_size' => $this->fluid( $intro_desktop, $intro_mobile ) );

		return $sizes;
	}

	/**
	 * Adds each large spacer's fluid size, shrinking to the half spacer at 600px.
	 *
	 * @since 6.3
	 */

	public function fluid_spacers( $spacers ) {
		foreach ( array( 'single', 'mid', 'double', 'triple', 'quad' ) as $space )
			$spacers[$space]['fluid'] = $this->fluid( $spacers[$space]['desktop'], $spacers['half']['desktop'], 600 );

		return $spacers;
	}

	/**
	 * A fluid size from a desktop and mobile pair, scaled down $step text steps.
	 *
	 * @since 6.3
	 */

	private function scaled( $size, $step ) {
		$desktop = md_text_scale( $size['desktop'], $step );
		$mobile = md_text_scale( $size['mobile'], $step );

		return $this->fluid( $desktop, $mobile );
	}

	/**
	 * Calculate a fluid clamp CSS output between a floor/mobile and large/desktop value.
	 * Add a floor_width (like sidebar / content / panel) to change width of calculations
	 * there, or omit for site_width.
	 *
	 * @since 6.0
	 */

	public function fluid( $desktop, $floor, $floor_width = null, $desktop_width = null ) {
		if ( empty( $floor ) || $floor >= $desktop )
			return "{$desktop}px";

		$desktop_width = $desktop_width ?: $this->site_width;
		$floor_width = $floor_width ?: ( $floor * $desktop_width / $desktop );

		$vw = round( ( $desktop - $floor ) / ( $desktop_width - $floor_width ) * 100, 6 );
		$px = round( $floor - ( $vw * $floor_width / 100 ), 5 );
		$preferred = $px ? "{$px}px + {$vw}vw" : "{$vw}vw";

		return "clamp({$floor}px, {$preferred}, {$desktop}px)";
	}

	/**
	 * Render the authored stylesheet groups as a table of contents.
	 *
	 * @since 6.0
	 */

	private function style_guide( $css_files ) {
		$c = 1;
		$style_guide = '';

		foreach ( $css_files as $css_group => $css_path ) {
			$style_group_name = ucwords( str_replace( '-', ' ', $css_group ) );
			$style_guide .= "\t{$c}. {$style_group_name}\n";

			$c++;
		}

		return "\n{$style_guide}";
	}

	/**
	 * Print icons CSS styles by class names.
	 *
	 * @since 6.0
	 */

	private function icons_css() {
		foreach ( md_icons() as $icon => $fields ) {
			if ( ! isset( $fields['unicode'] ) )
				continue;

			$selectors = '';

			if ( isset( $fields['classes'] ) )
				foreach ( $fields['classes'] as $selector )
					$selectors .= ",{$selector}:before";

			echo '.md-icon-' . esc_attr( $icon ) . ":before{$selectors}{content:'\\" . esc_attr( $fields['unicode'] ) . '\'}';
		}
	}

	/**
	 * Render the CSS templates registered to one output file.
	 *
	 * @since 4.9
	 */

	public function templates( $file ) {
		$g = 1.618;
		$design = $this->design;
		$design_colors = new md_design_colors( $this->source );
		$values = $design->values();
		$theme_url = wp_make_link_relative( get_stylesheet_directory_uri() );
		$queries = array( 600 => 'mobile' );

		$colors = $values['colors'];
		$fonts = $design->fonts( $values );
		$effects = $design->effects();
		$buttons = $design->buttons();
		$header = $values['header'];
		$logo = $values['logo'];
		$sidebar = $values['sidebar'];

		$widths = $design->widths( $values );
		$site_width = $this->site_width = $widths['site_width'];
		$site_width_wide = $widths['site_width_wide'];
		$content_width = $widths['content_width'];
		$alignwide_width = $widths['alignwide_width'];
		$post_width = $widths['post_width'];
		$sidebar_width = $widths['sidebar_width'];
		$panel_width = $widths['panel_width'];

		$font_size = $values['typography']['body']['font_size'];
		$font_family = $design->css( 'font-family', $fonts['body']['font_family'] );
		$line_height = $values['typography']['body']['line_height'];
		$font_weight = $design->css( 'font-weight', $fonts['body']['font_weight'] );
		$bold = $fonts['body']['bold'];

		$h1 = $values['typography']['h1'];
		$h2 = $values['typography']['h2'];
		$h3 = $values['typography']['h3'];
		$h4 = $values['typography']['h4'];
		$h5 = $values['typography']['h5'];
		$h6 = $values['typography']['h6'];

		$h1_font_family = $design->css( 'heading-font-family', $fonts['heading']['font_family'] );
		$h1_font_weight = $design->css( 'heading-font-weight', $fonts['heading']['font_weight'] );
		$logo_width = $design->css( 'logo-width', ! empty( $logo['logo_width']['desktop'] ) ? $logo['logo_width']['desktop'] . 'px' : '', 'auto' );
		$logo_width_mobile = $design->css( 'logo-width-mobile', ! empty( $logo['logo_width']['mobile'] ) ? $logo['logo_width']['mobile'] . 'px' : '', 'var(--md-logo-width)' );
		$sizes = $this->sizes( $values['typography'] );
		$typography = array(
			'body' => $design->letters( $values['typography']['body'] ),
			'heading' => $design->letters( $h1, 'heading' ),
			'header' => $design->typography( $values['typography']['header'], 'header' ),
			'site_title' => $design->typography( $logo['site_title'], 'site-title' ),
			'tagline' => $design->typography( $logo['site_tagline'], 'tagline' ),
			'sidebar' => $design->typography( $values['typography']['sidebar'], 'sidebar', false ),
			'footer' => $design->typography( $values['typography']['footer'], 'footer', false )
		);
		$asides = array();

		foreach ( array( 'sidebar', 'footer' ) as $area )
			$asides[$area] = array(
				'font_size' => $design->css( "$area-font-size", $sizes[$area]['font_size'] ),
				'line_height' => $design->css( "$area-line-height", $sizes[$area]['line_height'] )
			);

		$spacers = $design->spacers( $values );
		$spacers = $this->fluid_spacers( $spacers );
		$small = $spacers['small']['desktop'];
		$third = $spacers['third']['desktop'];
		$half = $spacers['half']['desktop'];
		$single = $spacers['single']['desktop'];
		$mid = $spacers['mid']['desktop'];
		$double = $spacers['double']['desktop'];
		$triple = $spacers['triple']['desktop'];
		$quad = $spacers['quad']['desktop'];
		$alignwide_breakout = $content_width > 0 ? ( $quad / $content_width ) * 100 : 0;

		$advanced_blocks = md_setting( array( 'settings', 'head', 'blocks' ) );
		$submenu_width = md_setting( array( 'header', 'submenu_width' ), ( $double * 5 ) );
		$gutter_width = round( ( $site_width - $post_width ) / 2 );
		$breakout = ( $gutter_width / $post_width ) * 100;
		$breakout_full = ( $gutter_width / $site_width ) * 100;

		$values = array_merge( $values, apply_filters( 'md_filter_css_values', $values ) );
		$style_guide = '';

		if ( $file === 'style' )
			$style_guide = $this->files['style']['style_guide'] ?? '';

		$cover_colors = array(
			'default' => array(
				'class' => '',
				'color' => '#fff',
				'border' => 'rgba(255, 255, 255, 0.3)'
			),
			'alt' => array(
				'class' => '.alt',
				'color' => $colors['header']['text_color'],
				'border' => 'rgba(0, 0, 0, 0.2)'
			)
		);

		foreach ( $this->files[$file]['templates'] as $template => $fields ) {
			$path = is_array( $fields ) ? $fields['path'] : $fields;
			$data = is_array( $fields ) ? ( $fields['data'] ?? null ) : null;

			if ( isset( $fields['scope'] ) )
				$this->style_css( $fields['scope'] );

			if ( ! file_exists( $path ) )
				continue;

			include $path;

			echo "\n\n";
		}

		if ( in_array( $file, array( 'style', 'block-editor', 'font-icons' ) ) )
			$this->icons_css();
	}

}
