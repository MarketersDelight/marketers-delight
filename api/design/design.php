<?php
/**
 * Combine typography, layout, effects, and resolved colors into the final
 * values consumed by MD's CSS and theme.json compilers.
 *
 * @since 4.8
 */

class md_design {

	private $colors;
	private $logo_colors = array();
	private $source;
	private $from_site;
	private $letter_cases = array( 'uppercase', 'lowercase', 'capitalize' );
	public $font_family = 'system-ui, avenir next, avenir, segoe ui, helvetica neue, helvetica, Cantarell, Ubuntu, roboto, noto, arial, sans-serif';

	/**
	 * Build from the active style (the site's design settings for Default), or from
	 * $source: design groups (colors, typography, effects, logo text styles), where a
	 * group it doesn't set gets MD's defaults, never the site's values.
	 *
	 * @since 6.0
	 * @since 6.3 $source.
	 */

	public function __construct( $source = null ) {
		$styles = new md_styles;
		$this->from_site = $source === null;
		$this->source = $this->from_site ? $styles->active_source() : (array) $source;
		$colors = $this->from_site ? null : $this->source;
		$this->colors = new md_design_colors( $colors );
	}

	/**
	 * Each color role's palette key after values() resolved them, '' when typed.
	 *
	 * @since 6.3
	 */

	public function color_references() {
		return $this->colors->references();
	}

	/**
	 * The site title and tagline colors values() filled in, as the role variables
	 * they follow. Saved colors aren't listed.
	 *
	 * @since 6.3
	 */

	public function logo_colors() {
		return $this->logo_colors;
	}

	/**
	 * Merge saved design settings over the calculated defaults, then turn palette
	 * references into final colors. Typography is already resolved, so saved
	 * values can't replace its scale.
	 *
	 * @since 4.8
	 */

	public function values() {
		$values = $this->merge_defaults( $this->defaults(), array(
			'colors' => $this->saved( 'colors' ),
			'header' => md_value( 'header' ),
			'logo' => array_merge( (array) md_value( 'logo' ), $this->source['logo'] ?? array() ),
			'sidebar' => md_setting( 'sidebars' )
		) );

		// Resolve semantic color fallbacks and palette references.

		$palette = $this->colors->active_palette();
		$values['colors'] = $this->colors->resolve( $values['colors'], $palette, $this->saved( 'colors' ) );

		$this->logo_colors = array();

		if ( empty( $values['logo']['site_title']['color'] ) ) {
			$values['logo']['site_title']['color'] = $values['colors']['header']['text_color'];
			$this->logo_colors['site_title'] = 'var(--md-header-text)';
		}

		if ( empty( $values['logo']['site_tagline']['color'] ) ) {
			$values['logo']['site_tagline']['color'] = $values['colors']['site']['muted_text_color'];
			$this->logo_colors['site_tagline'] = 'var(--md-site-text-muted)';
		}

		foreach ( array( 'site_title', 'site_tagline' ) as $logo ) {
			$value = $values['logo'][$logo]['color'];

			if ( is_string( $value ) && isset( $palette[$value] ) )
				$values['logo'][$logo]['color'] = $palette[$value]['hex'];
		}

		foreach ( $palette as $key => $color )
			$values['colors']['palette'][$key] = $color['hex'];

		// Return final values

		return $values;
	}

	/**
	 * Default design values, with typography already merged. Body sets the scale:
	 * line height uses the golden ratio and h2-h6 are geometric steps up to h1.
	 *
	 * @since 4.8
	 * @since 6.2.2 Widths come from settings.width and return as their own branch.
	 * @since 6.3 Another style's widths are the active style's: layout stays per site.
	 */

	public function defaults() {
		$typography = $this->typography();
		$line_height = $typography['body']['line_height']['desktop'];
		$site_title = $this->saved( array( 'logo', 'site_title', 'font_size', 'desktop' ), $typography['h4']['font_size']['desktop'] );

		if ( $this->from_site )
			$widths = $this->layout( $line_height );
		else {
			$site = new md_design;
			$site_defaults = $site->defaults();
			$widths = $site_defaults['width'];
		}

		return array(
			'colors' => $this->colors->defaults(),
			'width' => $widths,
			'typography' => $typography,
			'logo' => array(
				'site_title' => array(
					'color' => '',
					'font_size' => array( 'desktop' => $site_title ),
					'line_height' => array( 'desktop' => round( $site_title * 1.1 ) )
				),
				'site_tagline' => array(
					'color' => ''
				)
			),
			'header' => array(),
			'sidebar' => array()
		);
	}

	/**
	 * Layout widths from settings.width, or worked out from the body line height.
	 *
	 * @since 6.3 From defaults().
	 */

	private function layout( $line_height ) {
		$width = (array) md_value( array( 'settings', 'width' ) );
		$post_width = ! empty( $width['content'] ) ? $width['content'] : round( 21 * $line_height );
		$gutter = md_value( array( 'effects', 'box_style', 'remove' ) ) ? 0 : ( $line_height + round( $line_height / 2 ) ) * 2;
		$content_width = apply_filters( 'md_filter_css_content_width', $post_width + $gutter, $post_width, $line_height );

		// Match theme.json wideSize to the frontend's percentage breakout.

		$spacers = $this->spacer_scale( $line_height );
		$alignwide_breakout = $content_width > 0 ? $spacers['quad'] / $content_width : 0;
		$alignwide_width = round( $post_width + ( $post_width * $alignwide_breakout * 2 ) );
		$sidebar_width = ! empty( $width['sidebar'] ) ? $width['sidebar'] : round( 12 * $line_height );
		$panel_width = ! empty( $width['panel'] ) ? $width['panel'] : round( 10 * $line_height );
		$site_width = ! empty( $width['site'] ) ? $width['site'] : round( $content_width + $sidebar_width + $spacers['single'] );
		$site_width_wide = $content_width + $sidebar_width + $panel_width + ( $line_height * 2 );
		$widths = array(
			'site' => $site_width,
			'site_wide' => $site_width_wide,
			'alignwide' => $alignwide_width,
			'alignwide_breakout' => $alignwide_breakout * 100,
			'alignwide_query' => $content_width + ( $spacers['quad'] * 2 ),
			'content_width' => $content_width,
			'panel_width' => $panel_width,
			'post' => $post_width,
			'sidebar' => $sidebar_width
		);

		return $widths;
	}

	/**
	 * Calculate typography defaults with relationships. The primary numbers
	 * are body font size and h1 font size, all with possible user overrides.
	 * The numbers 0-6 are treated as font hierarchy, 0 = body, ..., 6 = h6.
	 *
	 * @since 6.0
	 */

	private function typography() {
		$g = 1.618;
		$typography = (array) $this->saved( 'typography' );

		// Font size / line height

		$min_font_size = 16;
		$font_size = 20;

		if ( isset( $typography['body']['font_size']['desktop'] ) )
			$font_size = (int) $typography['body']['font_size']['desktop'];

		if ( $font_size > 0 )
			$font_size = max( $font_size, $min_font_size );
		else
			$font_size = 20;

		$default_font_size_mobile = max( round( $font_size * 0.9 ), $min_font_size );
		$font_size_mobile = isset( $typography['body']['font_size']['mobile'] ) ? (int) $typography['body']['font_size']['mobile'] : $default_font_size_mobile;
		$font_size_mobile = $font_size_mobile > 0 ? max( $font_size_mobile, $min_font_size ) : $default_font_size_mobile;

		$line_height = round( $font_size * $g );
		$line_height_mobile = round( $font_size_mobile * $g );

		// Headings

		$steps = 6;
		$h1_desktop = isset( $typography['h1']['font_size']['desktop'] ) ? (int) $typography['h1']['font_size']['desktop'] : round( $font_size * ( $g * 1.4 ) );
		$h1_desktop = max( $h1_desktop, $font_size + $steps );
		$h1_mobile = isset( $typography['h1']['font_size']['mobile'] ) ? (int) $typography['h1']['font_size']['mobile'] : round( $h1_desktop * 0.75 );
		$h1_mobile = max( $h1_mobile, $font_size_mobile + $steps );

		$h1 = array(
			'desktop' => $h1_desktop,
			'mobile' => $h1_mobile
		);

		$step_ratio = pow( $h1['desktop'] / $font_size, 1 / $steps );
		$step_ratio_mobile = pow( $h1['mobile'] / $font_size_mobile, 1 / $steps );

		// Saved heading sizes replace their scale steps, so line heights follow them

		$scale = array(
			'h2' => array( 'step' => 5, 'desktop' => 1.35, 'mobile' => 1.35 ),
			'h3' => array( 'step' => 4, 'desktop' => 1.4, 'mobile' => 1.4 ),
			'h4' => array( 'step' => 3, 'desktop' => 1.45, 'mobile' => 1.45 ),
			'h5' => array( 'step' => 2, 'desktop' => 1.5, 'mobile' => 1.5 ),
			'h6' => array( 'step' => 1, 'desktop' => 1.55, 'mobile' => 1.55 )
		);
		$headings = array();

		foreach ( $scale as $type => $heading ) {
			$sizes = $this->saved_font_size( $typography, $type, array(
				'desktop' => round( $font_size * pow( $step_ratio, $heading['step'] ) ),
				'mobile' => round( $font_size_mobile * pow( $step_ratio_mobile, $heading['step'] ) )
			) );

			$headings[$type] = array(
				'font_size' => $sizes,
				'line_height' => array(
					'desktop' => round( $sizes['desktop'] * $heading['desktop'] ),
					'mobile' => round( $sizes['mobile'] * $heading['mobile'] )
				)
			);
		}

		$huge = $this->saved_font_size( $typography, 'huge', array(
			'desktop' => round( $h1['desktop'] * pow( $step_ratio, 3 ) ),
			'mobile' => round( $h1['mobile'] * pow( $step_ratio_mobile, 3 ) )
		) );

		$typography['body']['font_size']['desktop'] = $font_size;
		$typography['body']['font_size']['mobile'] = $font_size_mobile;
		$typography['h1']['font_size']['desktop'] = $h1_desktop;
		$typography['h1']['font_size']['mobile'] = $h1_mobile;

		// Build typography list

		$base = array(
			'body' => array(
				'font_size' => array(
					'desktop' => $font_size,
					'mobile' => $font_size_mobile
				),
				'line_height' => array(
					'desktop' => $line_height,
					'mobile' => $line_height_mobile
				),
				'font_family' => $this->font_family
			),
			'huge' => array(
				'font_size' => $huge,
				'line_height' => array(
					'desktop' => round( $huge['desktop'] * 1.1 ),
					'mobile' => round( $huge['mobile'] * 1.1 )
				)
			),
			'h1' => array(
				'font_size' => $h1,
				'line_height' => array(
					'desktop' => round( $h1['desktop'] * 1.3 ),
					'mobile' => round( $h1['mobile'] * 1.3 )
				)
			)
		);

		$areas = array(
			'header' => array(
				'font_size' => array( 'desktop' => $font_size ),
				'line_height' => array( 'desktop' => $line_height )
			),
			'sidebar' => array(
				'font_size' => array( 'desktop' => round( $font_size * 0.9 ) ),
				'line_height' => array( 'desktop' => round( $line_height * 0.85 ) )
			),
			'footer' => array(
				'font_size' => array( 'desktop' => round( $font_size * 0.95 ) ),
				'line_height' => array( 'desktop' => round( $line_height * 0.9 ) )
			)
		);

		return $this->merge_defaults( array_merge( $base, $headings, $areas ), $typography );
	}

	/**
	 * A heading's saved font size on each device, else its scale size.
	 *
	 * @since 6.1
	 */

	private function saved_font_size( $typography, $type, $sizes ) {
		foreach ( $sizes as $device => $size )
			if ( ! empty( $typography[$type]['font_size'][$device] ) )
				$sizes[$device] = (int) $typography[$type]['font_size'][$device];

		return $sizes;
	}

	/**
	 * A design setting from the values set this was built with, or the site's when
	 * built from the site. Like md_value(), a missing or null key gives $default.
	 *
	 * @since 6.3
	 */

	private function saved( $keys, $default = null ) {
		$keys = (array) $keys;

		if ( ! $this->from_site || isset( $this->source[$keys[0]] ) ) {
			$value = $this->source;

			foreach ( $keys as $key )
				$value = is_array( $value ) && isset( $value[$key] ) ? $value[$key] : $default;
		}
		else $value = md_value( $keys, $default );

		return $value;
	}

	/**
	 * Layer saved settings over computed defaults. A blank or null value counts
	 * as untouched, so the default shows through.
	 *
	 * @since 6.0
	 */

	private function merge_defaults( $defaults, $override ) {
		foreach ( $override as $key => $value ) {
			if ( is_array( $value ) ) {
				if ( isset( $defaults[$key] ) && is_array( $defaults[$key] ) )
					$defaults[$key] = $this->merge_defaults( $defaults[$key], $value );
				else
					$defaults[$key] = $value;
			}
			elseif ( $value !== '' && $value !== null )
				$defaults[$key] = $value;
		}

		return $defaults;
	}

	/**
	 * Set body and heading font properties, other than size/line height.
	 *
	 * @since 6.0
	 */

	public function fonts( $values ) {
		$body = $values['typography']['body'];
		$bold = ! empty( $body['bold'] ) ? $body['bold'] : 'bold';

		// Body

		$fonts['body'] = array(
			'font_family' => $body['font_family'],
			'font_weight' => ! empty( $body['font_weight'] ) ? $body['font_weight'] : 'normal',
			'bold' => $bold,
			'letter_spacing' => $this->letter_spacing( $body ),
			'text_transform' => $this->text_transform( $body )
		);

		// Headings

		$heading = $values['typography']['h1'];
		$heading_font_family = ! empty( $heading['font_family'] ) ? $heading['font_family'] : $body['font_family'];
		$heading_font_weight = ! empty( $heading['font_weight'] ) ? $heading['font_weight'] : $bold;

		$fonts['heading'] = array(
			'font_family' => $heading_font_family,
			'font_weight' => $heading_font_weight,
			'letter_spacing' => $this->letter_spacing( $heading ),
			'text_transform' => $this->text_transform( $heading )
		);

		foreach ( array( 'huge', 'h2', 'h3', 'h4', 'h5', 'h6' ) as $type ) {
			$font = $values['typography'][$type];
			$spacing = $this->letter_spacing( $font );
			$case = $this->text_transform( $font );
			$override = array();

			if ( ! empty( $font['font_family'] ) && $font['font_family'] !== $heading_font_family )
				$override['font_family'] = $font['font_family'];

			if ( ! empty( $font['font_weight'] ) && $font['font_weight'] !== $heading_font_weight )
				$override['font_weight'] = $font['font_weight'];

			if ( $spacing !== '' && $spacing !== $fonts['heading']['letter_spacing'] )
				$override['letter_spacing'] = $spacing;

			if ( $case !== '' && $case !== $fonts['heading']['text_transform'] )
				$override['text_transform'] = $case;

			if ( ! empty( $override ) )
				$fonts['heading_overrides'][$type] = $override;
		}

		// Return font properties

		return $fonts;
	}

	/**
	 * A saved letter spacing in em, or empty when unset. Zero is a real value.
	 *
	 * @since 6.2.2
	 */

	public function letter_spacing( $font ) {
		$spacing = '';

		if ( isset( $font['letter_spacing'] ) && is_numeric( $font['letter_spacing'] ) )
			$spacing = (float) $font['letter_spacing'] . 'em';

		return $spacing;
	}

	/**
	 * A saved letter case, or empty when unset or not one of the offered cases.
	 *
	 * @since 6.2.2
	 */

	public function text_transform( $font ) {
		$case = '';

		if ( isset( $font['text_transform'] ) && in_array( $font['text_transform'], $this->letter_cases, true ) )
			$case = $font['text_transform'];

		return $case;
	}

	/**
	 * Button shape for every button and the variant form buttons use, from the
	 * effects group. Weight and case are empty until set, so nothing prints for them.
	 *
	 * @since 6.2.3
	 */

	public function buttons() {
		$saved = (array) $this->saved( 'effects' );
		$types = md_button_types();
		$form = $saved['form_button'] ?? '';

		return array(
			'radius' => isset( $saved['button_radius'] ) && is_numeric( $saved['button_radius'] ) ? (int) $saved['button_radius'] . 'px' : 'var(--md-border-radius)',
			'shadow' => ! empty( $saved['button_shadow']['remove'] ) ? 'none' : 'var(--md-box-shadow-small)',
			'font_weight' => ! empty( $saved['button_weight'] ) ? $saved['button_weight'] : '',
			'text_transform' => isset( $saved['button_case'] ) && in_array( $saved['button_case'], $this->letter_cases, true ) ? $saved['button_case'] : '',
			'form' => isset( $types[$form] ) ? $form : ''
		);
	}

	/**
	 * A button variant's variables as one CSS declaration list, or empty.
	 *
	 * @since 6.2.3
	 */

	public function button_vars( $type ) {
		$types = md_button_types();
		$css = '';

		foreach ( $types[$type]['vars'] ?? array() as $var => $value )
			$css .= " --md-button-$var: $value;";

		return $css;
	}

	/**
	 * Corners, borders, form fields and shadows from the saved effects over MD's
	 * defaults. Soft shadows in the default colour keep their original values.
	 *
	 * @since 6.0
	 * @since 6.2.2 Built from the effects settings.
	 */

	public function effects() {
		$saved = (array) $this->saved( 'effects' );
		$radius = isset( $saved['border_radius'] ) && $saved['border_radius'] !== '' ? (int) $saved['border_radius'] . 'px' : '8px';
		$border = isset( $saved['border_width'] ) && $saved['border_width'] !== '' ? (int) $saved['border_width'] . 'px' : '1px';
		$underline = ! empty( $saved['field_style'] ) && $saved['field_style'] === 'underline';
		$join = ! empty( $saved['field_join']['join'] );
		$field_radius = isset( $saved['field_radius'] ) && $saved['field_radius'] !== '' ? (int) $saved['field_radius'] . 'px' : $radius;
		$color = ! empty( $saved['shadow_color'] ) ? $this->colors->hex( $saved['shadow_color'] ) : '';
		$style = ! empty( $saved['shadow_style'] ) ? $saved['shadow_style'] : '';

		// Soft shadows: offset, blur and strength for each size

		$soft = array(
			'default' => array( '0 2px 8px', '0.15' ),
			'small' => array( '0 1px 3px', '0.15' ),
			'medium' => array( '0 4px 16px', '0.12' ),
			'large' => array( '0 8px 32px', '0.15' ),
			'huge' => array( '0 16px 48px', '0.20' )
		);
		$hard = array(
			'default' => '4px 4px 0',
			'small' => '2px 2px 0',
			'medium' => '6px 6px 0',
			'large' => '8px 8px 0',
			'huge' => '12px 12px 0'
		);
		$shadows = array();

		foreach ( $soft as $size => $shadow ) {
			if ( $style === 'none' )
				$shadows[$size] = 'none';
			elseif ( $style === 'hard' )
				$shadows[$size] = $hard[$size] . ' ' . ( $color ? $color : '#000' );
			elseif ( $color )
				$shadows[$size] = $shadow[0] . ' color-mix(in srgb, ' . $color . ' ' . ( (float) $shadow[1] * 100 ) . '%, transparent)';
			else
				$shadows[$size] = $shadow[0] . ' rgba(0, 0, 0, ' . $shadow[1] . ')';
		}

		return array(
			'border_radius' => $radius,
			'border_width' => $border,
			'dividers' => ! empty( $saved['dividers']['divide'] ),
			'field_radius' => $underline ? '0' : $field_radius,
			'field_border_width' => $underline ? "0 0 $border" : $border,
			'field_bg' => $underline ? 'var(--md-tint)' : 'var(--md-form-background)',
			'field_focus_outline' => $underline ? '0' : '2px',
			'field_focus_shadow' => $underline ? 'none' : 'var(--md-box-shadow-small)',
			'field_gap' => $join ? '0px' : 'var(--md-half)',
			'field_align' => $join ? 'stretch' : 'center',
			'field_inner_radius' => $join ? '0' : 'var(--md-field-radius)',
			'field_button_radius' => $join ? '0' : 'var(--md-button-radius)',
			'field_overlap' => $join && ! $underline ? "calc(-1 * $border)" : '0px',
			'shadow_color' => $color ? $color : '#000',
			'box_shadow' => $shadows
		);
	}

	/**
	 * Scale a body text value down to Small (step 1) or Tiny (step 2). Small is 0.9
	 * of body and Tiny 0.85 of Small, for font sizes and line heights alike.
	 *
	 * @since 6.0 As md_text_scale().
	 */

	public function text_scale( $value, $step = 1 ) {
		$ratios = array( 1, 0.9, 0.9 * 0.85 );

		return round( $value * $ratios[$step] );
	}

	/**
	 * Returns layout widths.
	 *
	 * @since 6.0
	 */

	public function widths( $values ) {
		$w = $values['width'];

		return array(
			'site_width' => $w['site'],
			'site_width_wide' => $w['site_wide'],
			'alignwide_width' => $w['alignwide'],
			'alignwide_breakout' => $w['alignwide_breakout'],
			'alignwide_query' => $w['alignwide_query'],
			'content_width' => $w['content_width'],
			'post_width' => $w['post'],
			'sidebar_width' => $w['sidebar'],
			'panel_width' => $w['panel_width']
		);
	}

	/**
	 * Calculate common spacing values from single line height,
	 * as desktop/mobile pairs for fluid scaling.
	 *
	 * @since 6.0
	 */

	public function spacers( $values ) {
		$lh_desktop = $values['typography']['body']['line_height']['desktop'];
		$lh_mobile = round( $lh_desktop * 0.65 );

		$desktop = $this->spacer_scale( $lh_desktop );
		$mobile = $this->spacer_scale( $lh_mobile );

		$spacers = array();

		foreach ( $desktop as $key => $value )
			$spacers[$key] = array( 'desktop' => $value, 'mobile' => $mobile[$key] );

		return $spacers;
	}

	/**
	 * Calculate the common spacing scale from a given line-height value.
	 *
	 * @since 6.0
	 */

	private function spacer_scale( $single ) {
		$half = round( $single / 2 );

		return array(
			'small' => round( $single / 6 ),
			'third' => round( $single / 3 ),
			'half' => $half,
			'single' => $single,
			'mid' => $single + $half,
			'double' => round( $single * 2 ),
			'triple' => round( $single * 3 ),
			'quad' => round( $single * 4 )
		);
	}

}
