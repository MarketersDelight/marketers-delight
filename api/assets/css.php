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
	private $design_css;

	/**
	 * Set properties. $style compiles that style instead of the active one, and
	 * $source compiles these design values with that style's fonts and css.php.
	 *
	 * @since 4.9.4
	 * @since 6.3 $style, $source.
	 */

	public function __construct( $style = null, $source = null ) {
		$styles = new md_styles;
		$this->style = md_active_style();
		$this->source = null;

		if ( $style && $style !== $this->style ) {
			$this->style = $style;
			$this->source = $styles->source( $style );
		}

		if ( $source !== null )
			$this->source = $source;

		$this->design = new md_design( $this->source );
		$this->design_css = new md_design_css( $this->design );
		$this->compiled = new md_compiled_assets;
		$this->files = $this->files();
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

		if ( $this->style !== 'default' ) {
			$styles = new md_styles;
			$scope = ':root';

			if ( count( $styles->active_styles() ) > 1 )
				$scope = ':root:where(:not([data-md-style]))';

			$templates['styles'] = array( 'path' => '', 'scope' => $scope );
		}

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

		$this->compile_layers();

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
	 * Render the CSS templates registered to one output file. The locals here are
	 * for MD's own templates; new CSS should use the --md-* variables (css/--vars.php).
	 *
	 * @since 4.9
	 */

	public function templates( $file ) {
		$g = 1.618;
		$design = $this->design;
		$design_css = $this->design_css;
		$design_colors = new md_design_colors( $this->source );
		$values = $design->values();
		$theme_url = wp_make_link_relative( get_stylesheet_directory_uri() );

		$colors = $values['colors'];
		$color_css = $this->color_css( $colors, $design->color_references() );
		$logo_colors = $design->logo_colors();
		$fonts = $design->fonts( $values );
		$fonts = $design_css->fonts( $fonts );
		$effects = $design->effects();
		$effects = $design_css->effects( $effects );
		$buttons = $design->buttons();
		$buttons = $design_css->buttons( $buttons );
		$logo = $values['logo'];

		$widths = $design->widths( $values );
		$site_width = $this->site_width = $widths['site_width'];
		$design_css->set_site_width( $site_width );
		$site_width_wide = $widths['site_width_wide'];
		$content_width = $widths['content_width'];
		$alignwide_width = $widths['alignwide_width'];
		$alignwide_breakout = $widths['alignwide_breakout'];
		$alignwide_query = $widths['alignwide_query'];
		$post_width = $widths['post_width'];
		$sidebar_width = $widths['sidebar_width'];
		$panel_width = $widths['panel_width'];

		$font_size = $values['typography']['body']['font_size'];
		$font_family = $design_css->css( 'font-family', $fonts['body']['font_family'] );
		$line_height = $values['typography']['body']['line_height'];
		$font_weight = $design_css->css( 'font-weight', $fonts['body']['font_weight'] );
		$bold = $fonts['body']['bold'];

		$h1 = $values['typography']['h1'];
		$h2 = $values['typography']['h2'];
		$h3 = $values['typography']['h3'];
		$h4 = $values['typography']['h4'];
		$h5 = $values['typography']['h5'];
		$h6 = $values['typography']['h6'];

		$h1_font_family = $design_css->css( 'heading-font-family', $fonts['heading']['font_family'] );
		$h1_font_weight = $design_css->css( 'heading-font-weight', $fonts['heading']['font_weight'] );
		$logo_desktop = ! empty( $logo['logo_width']['desktop'] ) ? $logo['logo_width']['desktop'] . 'px' : '';
		$logo_mobile = ! empty( $logo['logo_width']['mobile'] ) ? $logo['logo_width']['mobile'] . 'px' : '';
		$logo_flex = $logo_desktop ? "1 0 $logo_desktop" : '';
		$logo_flex = $design_css->css( 'logo-flex', $logo_flex, '0 1 auto' );
		$logo_width = $design_css->css( 'logo-width', $logo_desktop, 'none' );
		$logo_width_mobile = $design_css->css( 'logo-width-mobile', $logo_mobile, 'var(--md-logo-width)' );
		$sizes = $design_css->sizes( $values['typography'] );
		$typography = $values['typography'];
		$text_styles = array(
			'body' => $design_css->letters( $values['typography']['body'] ),
			'heading' => $design_css->letters( $h1, 'heading' ),
			'header' => $design_css->typography( $values['typography']['header'], 'header' ),
			'site_title' => $design_css->typography( $logo['site_title'], 'site-title' ),
			'tagline' => $design_css->typography( $logo['site_tagline'], 'tagline' ),
			'sidebar' => $design_css->typography( $values['typography']['sidebar'], 'sidebar', false ),
			'footer' => $design_css->typography( $values['typography']['footer'], 'footer', false )
		);
		$asides = array();

		foreach ( array( 'sidebar', 'footer' ) as $area )
			$asides[$area] = array(
				'font_size' => $design_css->css( "$area-font-size", $sizes[$area]['font_size'] ),
				'line_height' => $design_css->css( "$area-line-height", $sizes[$area]['line_height'] )
			);

		$spacers = $design->spacers( $values );
		$spacers = $design_css->fluid_spacers( $spacers );
		$header_size = $values['typography']['header']['font_size']['desktop'];
		$icon_size = $design_css->css( 'header-icon-size', round( $header_size * 1.3 ) . 'px' );
		$icon_mid_size = $design_css->css( 'icon-mid-size', $values['typography']['h3']['font_size']['mobile'] . 'px' );
		$comment_space = $design_css->css( 'comment-space', ( $values['typography']['body']['line_height']['mobile'] - $spacers['small']['desktop'] ) . 'px' );
		$submenu_px = md_setting( array( 'header', 'submenu_width' ), ( $spacers['double']['desktop'] * 5 ) );
		$submenu_width = $design_css->css( 'submenu-width', $submenu_px . 'px' );
		$chooser = new md_style_chooser;
		$style_chooser = $chooser->used();
		$palette = array();
		$palette_variables = array( 'background', 'surface', 'card', 'primary', 'secondary', 'tertiary', 'divider', 'highlight', 'text-main' => 'text', 'text-secondary', 'white' );

		$on_palette = array();

		foreach ( $design_colors->editor_colors() as $color ) {
			$slug = $color['slug'];
			$name = $palette_variables[$slug] ?? ( in_array( $slug, $palette_variables, true ) ? $slug : '' );

			if ( $name )
				$palette[$slug] = "var(--md-color-$name)";
			else
				$palette[$slug] = $design_css->css( "color-$slug", $color['color'] );

			$choices = array(
				array( $colors['site']['text_color'], $color_css['site']['text_color'] ),
				array( $colors['site']['link_color'], $color_css['site']['link_color'] ),
				array( $colors['palette']['text-main'], 'var(--md-color-text)' ),
				array( $colors['actions']['primary']['bg_color'], $color_css['actions']['primary']['bg_color'] ),
				array( $colors['actions']['primary']['text_color'], $color_css['actions']['primary']['text_color'] ),
				array( $color['color'], $palette[$slug] )
			);
			$on_text = $design_colors->text_on( $color['color'], $colors['site']['text_color'] );
			$on_link = $design_colors->text_on( $color['color'], $colors['site']['link_color'] );
			$on_button = $colors['actions']['primary']['bg_color'];
			$on_button_text = $colors['actions']['primary']['text_color'];

			if ( md_color_contrast( $on_button, $color['color'] ) < 3 ) {
				$on_button = $on_text;
				$on_button_text = $color['color'];
			}

			$on_palette[$slug] = array(
				'text' => $design_css->css( "on-$slug", $this->color_ref( $on_text, $choices ) ),
				'link' => $design_css->css( "on-$slug-link", $this->color_ref( $on_link, $choices ) ),
				'button' => $design_css->css( "on-$slug-button", $this->color_ref( $on_button, $choices ) ),
				'button_text' => $design_css->css( "on-$slug-button-text", $this->color_ref( $on_button_text, $choices ) )
			);
		}

		$status = $colors['actions']['status'];
		$fills = array(
			'accent' => $colors['site']['accent_color'],
			'danger' => $status['danger_color'],
			'warning' => $status['warning_color'],
			'success' => $status['success_color']
		);
		$text_choices = array(
			array( $colors['site']['contrast_text_color'], 'var(--md-site-text-contrast)' ),
			array( $colors['palette']['text-main'], 'var(--md-color-text)' )
		);

		foreach ( $fills as $fill => $hex ) {
			$on_fill = $design_colors->text_on( $hex, $colors['site']['contrast_text_color'] );
			$design_css->css( "on-$fill", $this->color_ref( $on_fill, $text_choices ) );
		}

		$outline = $color_css['actions']['primary']['bg_color'];

		if ( md_color_contrast( $colors['actions']['primary']['bg_color'], $colors['site']['bg_color'] ) < 4.5 )
			$outline = $color_css['site']['text_color'];

		$gradients = $design_colors->editor_gradients( $palette );
		$color_scheme = md_color_is_light( $colors['palette']['background'] ) ? 'light' : 'dark';
		$color_scheme = $design_css->css( 'color-scheme', $color_scheme, 'light' );
		$variables = $design_css->variables();
		$small = $spacers['small']['desktop'];
		$third = $spacers['third']['desktop'];
		$half = $spacers['half']['desktop'];
		$single = $spacers['single']['desktop'];
		$mid = $spacers['mid']['desktop'];
		$double = $spacers['double']['desktop'];
		$triple = $spacers['triple']['desktop'];

		$advanced_blocks = ! md_setting( array( 'settings', 'head', 'core_blocks' ) );
		$gutter_width = round( ( $site_width - $post_width ) / 2 );
		$breakout = ( $gutter_width / $post_width ) * 100;

		$values = array_merge( $values, apply_filters( 'md_filter_css_values', $values ) );
		$style_guide = '';

		if ( $file === 'style' )
			$style_guide = $this->files['style']['style_guide'] ?? '';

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
	 * Another style's main layer: its variables that differ from the active style's,
	 * its fonts and css.php. Its alternate layer holds only the variables its other
	 * palette changes, and loads after the main one.
	 *
	 * @since 6.3
	 */

	public function layer( $slug, $palette = 'main' ) {
		$palettes = new md_palettes;
		$main = $palettes->source( $slug, 'main' );
		$style = new md_css( $slug, $main );
		$style_variables = $style->variables();
		$scope = '[data-md-style="' . $slug . '"]';
		$selector = ":root$scope";
		$css = '';

		if ( $palette === 'alternate' ) {
			$alternate_source = $palettes->source( $slug, 'alternate' );
			$alternate = new md_css( $slug, $alternate_source );
			$alternate_variables = $alternate->variables();
			$changed = array_diff_assoc( $alternate_variables, $style_variables );
			$selector .= '[data-md-palette="alternate"]';
		}
		else {
			$active = new md_css;
			$active_variables = $active->variables();
			$changed = array_diff_assoc( $style_variables, $active_variables );
		}

		foreach ( $changed as $name => $value )
			$css .= "\t$name: $value;\n";

		if ( $css )
			$css = "$selector {\n$css}\n\n";

		if ( $palette === 'main' ) {
			$style->files['layer'] = array( 'templates' => array( 'styles' => array( 'path' => '', 'scope' => $scope ) ) );
			$css .= $style->render( 'layer' );
		}

		return $css;
	}

	/**
	 * The active style's alternate palette, once, for [data-md-palette="alternate"]
	 * (the head script sets it). Without JavaScript, a style that starts on it, or on the
	 * device's scheme, gets the palette colors. Empty without an alternate.
	 *
	 * @since 6.3
	 */

	public function palette_layer() {
		$palettes = new md_palettes;
		$source = $palettes->source( $this->style, 'alternate' );
		$alternate = new md_css( $this->style, $source );
		$alternate_variables = $alternate->variables();
		$variables = $this->variables();
		$changed = array_diff_assoc( $alternate_variables, $variables );
		$lines = '';
		$fallback = '';
		$colors = '';
		$css = '';

		foreach ( $changed as $name => $value ) {
			$lines .= "\n\t$name: $value;";

			if ( strpos( $name, '--md-color-' ) === 0 ) {
				$fallback .= "\n\t\t$name: $value;";
				$colors .= "\n\t$name: $value;";
			}
		}

		$start = $palettes->start( $this->style );

		if ( $fallback && $start === 'device' ) {
			$scheme = $palettes->scheme( $this->style, 'alternate' );
			$css .= "@media (prefers-color-scheme: $scheme) {\n\t:root:not([data-md-style]):not([data-md-palette]) {{$fallback}\n\t}\n}\n\n";
		}
		elseif ( $fallback && $start === 'alternate' )
			$css .= ":root:not([data-md-style]):not([data-md-palette]) {{$colors}\n}\n\n";

		if ( $lines ) {
			$css .= ":root:not([data-md-style])[data-md-palette=\"alternate\"] {{$lines}\n}\n";
			$main_scheme = $palettes->scheme( $this->style, 'main' );
			$css .= $this->cover_palette( $variables, $changed, $main_scheme );
		}

		return $css;
	}

	/**
	 * Covers with a fixed color that suits the main palette keep that palette under
	 * the alternate: its changed colors and every variable built on them.
	 *
	 * @since 6.3
	 */

	private function cover_palette( $variables, $changed, $scheme ) {
		$kept = $changed;
		$class = $scheme === 'light' ? 'text-dark' : 'text-white';
		$lines = '';

		do {
			$count = count( $kept );

			foreach ( $variables as $name => $value ) {
				if ( isset( $kept[$name] ) || ! preg_match_all( '/var\((--[\w-]+)/', $value, $used ) )
					continue;

				$uses = array_flip( $used[1] );

				if ( array_intersect_key( $uses, $kept ) )
					$kept[$name] = $value;
			}
		} while ( count( $kept ) !== $count );

		$main = array_intersect_key( $variables, $kept );

		foreach ( $main as $name => $value )
			$lines .= "\n\t$name: $value;";

		return "\n:where(:root:not([data-md-style])[data-md-palette=\"alternate\"] .cover.fixed-color.$class) {{$lines}\n}\n";
	}

	/**
	 * Write the files visitors load for other palettes and styles: the active
	 * style's alternate, and each other active style's palettes. Files for styles
	 * that are no longer active are deleted.
	 *
	 * @since 6.3
	 */

	private function compile_layers() {
		$styles = new md_styles;
		$palettes = new md_palettes;
		$written = array();
		$palette_css = $this->palette_layer();

		if ( $palette_css ) {
			$file = "layer-{$this->style}-alternate.css";
			$this->compiled->write( $file, $palette_css );
			$written[] = $file;
		}

		foreach ( $styles->active_styles() as $slug ) {
			if ( $slug === $this->style )
				continue;

			$names = array( 'main' );

			if ( $palettes->alternate( $slug ) )
				$names[] = 'alternate';

			foreach ( $names as $palette ) {
				$file = "layer-$slug-$palette.css";
				$layer = $this->layer( $slug, $palette );
				$layer = $this->clean( $layer );
				$this->compiled->write( $file, $layer );
				$written[] = $file;
			}
		}

		foreach ( $this->compiled->find( 'layer-*.css' ) as $file )
			if ( ! in_array( $file, $written, true ) )
				$this->compiled->delete( $file );
	}

	/**
	 * Color roles as CSS values: var(--md-color-*) where a role comes from a palette
	 * color, so palette files only change the palette, and the hex otherwise.
	 *
	 * @since 6.3
	 */

	private function color_css( $colors, $references ) {
		$names = array( 'text-main' => 'text' );

		foreach ( $colors as $key => $value ) {
			$reference = $references[$key] ?? '';

			if ( is_array( $value ) )
				$colors[$key] = $this->color_css( $value, (array) $reference );
			elseif ( is_string( $reference ) && $reference !== '' )
				$colors[$key] = 'var(--md-color-' . ( $names[$reference] ?? $reference ) . ')';
		}

		return $colors;
	}

	/**
	 * The CSS value for a chosen color: the reference paired with the first choice
	 * of the same color, or the color itself.
	 *
	 * @since 6.3
	 */

	private function color_ref( $hex, $choices ) {
		$ref = $hex;

		foreach ( $choices as $choice )
			if ( $ref === $hex && is_string( $choice[0] ) && strtolower( $choice[0] ) === strtolower( $hex ) )
				$ref = $choice[1];

		return $ref;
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

}
