<?php

/**
 * Resolve the active color palette, filterable for extensions. Design screens
 * editing another style get that style's palette.
 *
 * since 6.0
 * @since 6.3 The edited style.
 */

function md_color_palette() {
	$styles = new md_styles;
	$source = $styles->editing_source();
	$colors = new md_design_colors( $source );

	return apply_filters( 'md_color_palette', $colors->active_palette() );
}

/**
 * The one list of what Design is: whole groups, and trees of keys inside
 * groups that mix design with site content. Styles own exactly these; Box Style is layout.
 *
 * @since 6.2 As md_settings_file::design_groups().
 * @since 6.3 Public.
 */

function md_design_groups() {
	$type = array_fill_keys( array( 'color', 'font_family', 'font_type', 'font_weight', 'font_size', 'line_height', 'letter_spacing', 'text_transform' ), true );

	return array(
		'colors' => true,
		'typography' => true,
		'effects' => array_fill_keys( array( 'border_radius', 'border_width', 'dividers', 'button_radius', 'button_weight', 'button_case', 'button_shadow', 'form_button', 'field_style', 'field_radius', 'field_join', 'shadow_style', 'shadow_color' ), true ),
		'logo' => array(
			'logo_width' => true,
			'site_title' => $type,
			'site_tagline' => $type
		)
	);
}

/**
 * The active style's slug: the style the site is designed in.
 *
 * @since 6.3
 */

function md_active_style() {
	$active = md_setting( array( 'styles', 'active' ) );

	if ( ! is_string( $active ) || $active === '' )
		$active = 'default';

	return $active;
}

/**
 * Return a usable color value. Resolves palette key references to their hex.
 *
 * @since 6.0
 */

function md_color_hex( $value ) {
	$colors = new md_design_colors;

	return $colors->hex( $value );
}

/**
 * A palette color as its CSS variable, so it follows the color scheme. Any
 * other value comes back as its hex.
 *
 * @since 6.3
 */

function md_color_var( $value ) {
	$names = array( 'text-main' => 'text' );
	$color = md_color_hex( $value );

	if ( md_color_class( $value ) )
		$color = 'var(--md-color-' . ( $names[$value] ?? $value ) . ')';

	return $color;
}

/**
 * Button variants beside Primary (plain .button). Each sets only the button
 * variables, so a style restyles all of them; add your own with md_button_types.
 *
 * @since 6.2.3
 */

function md_button_types() {
	return apply_filters( 'md_button_types', array(
		'secondary' => array(
			'label' => __( 'Secondary', 'md' ),
			'selectors' => array( '.button-secondary', '.button-sec', '.is-style-secondary .wp-element-button' ),
			'vars' => array(
				'bg' => 'var(--md-action-secondary)',
				'text' => 'var(--md-action-secondary-text)'
			)
		),
		'outline' => array(
			'label' => __( 'Outline', 'md' ),
			'selectors' => array( '.button-outline', '.is-style-outline .wp-element-button' ),
			'vars' => array(
				'bg' => 'transparent',
				'text' => 'var(--md-action-outline)',
				'border' => '3px solid currentColor'
			)
		),
		'text' => array(
			'label' => __( 'Text', 'md' ),
			'selectors' => array( '.button-text', '.is-style-text .wp-element-button' ),
			'vars' => array(
				'bg' => 'transparent',
				'text' => 'var(--md-links)',
				'shadow' => 'none'
			)
		)
	) );
}

/**
 * Returns the block editor color class for a palette reference, e.g. has-primary-color.
 * Returns empty string for direct hex/rgba values.
 *
 * @since 6.0
 */

function md_color_class( $value = '', $type = 'color' ) {
	$palette = md_color_palette();

	if ( empty( $value ) || ! isset( $palette[$value] ) )
		return '';

	$suffixes = array(
		'color' => 'color',
		'bg_color' => 'background-color',
		'border_color' => 'border-color'
	);

	$suffix = isset( $suffixes[$type] ) ? $suffixes[$type] : $type;

	return 'has-' . sanitize_html_class( $value ) . '-' . $suffix;
}

/**
 * It can be tedious to apply classes and styles separately, so get
 * your color value with this function to get a resolved state.
 *
 * @since 6.0
 */

function md_get_color( $value, $type = 'color' ) {
	$class = empty( $value ) ? '' : md_color_class( $value, $type );

	return array(
		'class' => $class,
		'style' => $class || empty( $value ) ? array() : array( $type => $value )
	);
}

/**
 * A color's relative luminance from 0 to 1, or null if it isn't a hex color.
 *
 * @since 6.2
 */

function md_color_luminance( $color ) {
	$hex = preg_replace( '/^#?([a-f0-9])([a-f0-9])([a-f0-9])$/i', '$1$1$2$2$3$3', md_color_hex( $color ) );

	if ( ! preg_match( '/^#?([a-f0-9]{6})/i', $hex, $match ) )
		return null;

	$luminance = 0;
	$weights = array( 0.2126, 0.7152, 0.0722 );

	foreach ( str_split( $match[1], 2 ) as $index => $channel ) {
		$value = hexdec( $channel ) / 255;
		$value = $value <= 0.03928 ? $value / 12.92 : pow( ( $value + 0.055 ) / 1.055, 2.4 );
		$luminance += $weights[$index] * $value;
	}

	return $luminance;
}

/**
 * The WCAG contrast ratio of two colors, from 1 to 21. A color that can't be
 * measured counts as readable (21), so nothing changes it.
 *
 * @since 6.3
 */

function md_color_contrast( $first, $second ) {
	$first = md_color_luminance( $first );
	$second = md_color_luminance( $second );
	$ratio = 21;

	if ( $first !== null && $second !== null )
		$ratio = ( max( $first, $second ) + 0.05 ) / ( min( $first, $second ) + 0.05 );

	return $ratio;
}

/**
 * A hex color as hue (0-360), saturation and lightness (0-1).
 *
 * @since 6.3
 */

function md_color_hsl( $hex ) {
	$hex = preg_replace( '/^#?([a-f0-9])([a-f0-9])([a-f0-9])$/i', '$1$1$2$2$3$3', ltrim( $hex, '#' ) );
	$channels = array_map( 'hexdec', str_split( substr( $hex, 0, 6 ), 2 ) );
	$r = $channels[0] / 255;
	$g = $channels[1] / 255;
	$b = $channels[2] / 255;
	$max = max( $r, $g, $b );
	$min = min( $r, $g, $b );
	$l = ( $max + $min ) / 2;
	$h = 0;
	$s = 0;

	if ( $max !== $min ) {
		$d = $max - $min;
		$s = $l > 0.5 ? $d / ( 2 - $max - $min ) : $d / ( $max + $min );

		if ( $max === $r )
			$h = ( $g - $b ) / $d + ( $g < $b ? 6 : 0 );
		elseif ( $max === $g )
			$h = ( $b - $r ) / $d + 2;
		else
			$h = ( $r - $g ) / $d + 4;

		$h *= 60;
	}

	return array( $h, $s, $l );
}

/**
 * A hue, saturation and lightness array (see md_color_hsl()) as a hex color.
 *
 * @since 6.3
 */

function md_color_from_hsl( $hsl ) {
	$h = $hsl[0];
	$s = $hsl[1];
	$l = $hsl[2];
	$c = ( 1 - abs( 2 * $l - 1 ) ) * $s;
	$x = $c * ( 1 - abs( fmod( $h / 60, 2 ) - 1 ) );
	$m = $l - $c / 2;
	$sector = (int) floor( $h / 60 ) % 6;
	$rgb = array(
		array( $c, $x, 0 ),
		array( $x, $c, 0 ),
		array( 0, $c, $x ),
		array( 0, $x, $c ),
		array( $x, 0, $c ),
		array( $c, 0, $x )
	);
	$hex = '#';

	foreach ( $rgb[$sector] as $channel )
		$hex .= sprintf( '%02X', (int) round( ( $channel + $m ) * 255 ) );

	return $hex;
}

/**
 * A color with its lightness flipped (light gray becomes dark gray), kept off
 * pure black and white.
 *
 * @since 6.3
 */

function md_color_flip( $hex ) {
	$hsl = md_color_hsl( $hex );
	$hsl[2] = 0.07 + ( 1 - $hsl[2] ) * 0.86;

	return md_color_from_hsl( $hsl );
}

/**
 * A color made lighter or darker, keeping its hue, until it reaches $ratio
 * contrast with $background.
 *
 * @since 6.3
 */

function md_color_readable( $hex, $background, $ratio = 4.5 ) {
	$hsl = md_color_hsl( $hex );
	$step = md_color_is_light( $background ) ? -0.02 : 0.02;
	$color = $hex;

	while ( md_color_contrast( $color, $background ) < $ratio && $hsl[2] > 0 && $hsl[2] < 1 ) {
		$hsl[2] = max( 0, min( 1, $hsl[2] + $step ) );
		$color = md_color_from_hsl( $hsl );
	}

	return $color;
}

/**
 * Check whether a palette color or hex is light enough for dark text. Dark
 * text reads better above a relative luminance of about 0.18, light text
 * below it. Anything that isn't a palette color or hex counts as dark.
 *
 * @since 6.0.3
 */

function md_color_is_light( $color ) {
	$luminance = md_color_luminance( $color );

	return $luminance !== null && $luminance > 0.18;
}

/**
 * Get the text color that reads best on a background: Text or Contrast Text for
 * palette colors, so it follows the scheme, and a fixed color for any other.
 *
 * @since 6.0.3
 */

function md_contrast_text( $bg ) {
	$text = '';

	if ( md_color_class( $bg ) )
		$text = md_color_is_light( $bg ) ? 'var(--md-site-text)' : 'var(--md-site-text-contrast)';
	elseif ( $bg ) {
		$colors = new md_design_colors;
		$text = $colors->text_on( $bg );
	}

	return $text;
}

/**
 * Read a block's colors into one setting per color: a palette slug or hex.
 * Older {color}Slug and {color}Class values win and are removed; empty takes
 * block.json's default.
 *
 * @since 6.0.3
 */

function md_block_colors( $attributes, $block_name, $colors ) {
	$palette = md_color_palette();
	$block = WP_Block_Type_Registry::get_instance()->get_registered( $block_name );

	foreach ( $colors as $color ) {
		$slug = $attributes["{$color}Slug"] ?? '';

		if ( ! isset( $palette[$slug] ) && preg_match( '/^has-(.+?)-(?:background-|border-)?color$/', $attributes["{$color}Class"] ?? '', $match ) )
			$slug = $match[1];

		if ( isset( $palette[$slug] ) )
			$attributes[$color] = $slug;

		if ( empty( $attributes[$color] ) )
			$attributes[$color] = $block->attributes[$color]['default'] ?? '';

		unset( $attributes["{$color}Slug"], $attributes["{$color}Class"] );
	}

	return $attributes;
}

/**
 * Return inline style selector with sanitized values.
 *
 * @since 5.0
 */

function md_style( $fields ) {
	$attributes = array();

	if ( ! empty( $fields['vars'] ) )
		foreach ( $fields['vars'] as $prop => $val )
			$attributes[] = '--' . esc_attr( $prop ) . ': ' . esc_attr( $val ) . ';';

	if ( ! empty( $fields['bg_color'] ) ) {
		$val = md_color_hex( $fields['bg_color'] );
		if ( $val )
			$attributes[] = 'background-color: ' . esc_attr( $val ) . ';';
	}

	if ( ! empty( $fields['bg_image'] ) )
		$attributes[] = 'background-image: url(' . esc_url( $fields['bg_image'] ) . ');';

	if ( ! empty( $fields['bg_size'] ) )
		$attributes[] = 'background-size: ' . esc_attr( $fields['bg_size'] ) . ';';

	if ( ! empty( $fields['border'][0] ) ) {
		$border_style = ! empty( $fields['border'][1] ) ? $fields['border'][1] : 'solid';

		if ( ! empty( $fields['border'][2] ) )
			$attributes[] = 'border: ' . esc_attr( $fields['border'][0] ) . 'px ' . esc_attr( $border_style ) . ' ' . esc_attr( $fields['border'][2] ) . ';';
		else
			$attributes[] = 'border-width: ' . esc_attr( $fields['border'][0] ) . 'px; border-style: ' . esc_attr( $border_style ) . ';';
	}

	if ( ! empty( $fields['border_color'] ) ) {
		$val = md_color_hex( $fields['border_color'] );

		if ( $val )
			$attributes[] = 'border-color: ' . esc_attr( $val ) . ';';
	}

	if ( ! empty( $fields['border_radius'] ) )
		$attributes[] = 'border-radius: ' . intval( $fields['border_radius'] ) . 'px';

	if ( ! empty( $fields['color'] ) ) {
		$val = md_color_hex( $fields['color'] );
		if ( $val )
			$attributes[] = 'color: ' . esc_attr( $val ) . ';';
	}

	if ( ! empty( $fields['flex'] ) )
		$attributes[] = 'flex: ' . esc_attr( $fields['flex'] ) . ';';

	if ( ! empty( $fields['height'] ) )
		$attributes[] = 'height: ' . esc_attr( $fields['height'] ) . 'px;';

	if ( ! empty( $fields['max_width'] ) )
		$attributes[] = 'max-width: ' . esc_attr( $fields['max_width'] ) . ';';

	if ( ! empty( $fields['width'] ) )
		$attributes[] = 'width: ' . esc_attr( $fields['width'] ) . ( isset( $fields['width_unit'] ) ? $fields['width_unit'] : 'px' ) . ';';

	return ! empty( $attributes ) ? ' style="' . implode( '', $attributes ) . '"' : '';
}

/**
 * Return a full list of MD icons. Read documentation and see how to
 * filter in your own icons:
 * https://marketersdelight.com/font-icons/
 *
 * @since 4.9.3
 */

function md_icons( $show_defaults = null ) {
	$icons = include MD_DIR . 'api/icons.php';
	$data =md_setting( array( 'icons', 'data' ), array() );
	$custom = md_setting( 'custom_icons', array() );

	if ( $show_defaults !== true && ! empty( $custom ) ) {
		foreach ( $icons as $icon => $fields )
			if ( ! in_array( $icon, $custom ) )
				unset( $icons[$icon] );

		$icons = array_merge( $icons, $data );
	}

	return $icons;
}

/**
 * Get Icons data in various formats.
 *
 * @since 5.0
 */

function md_get_icons( $sort = null, $show_defaults = null, $prefix = null ) {
	$icons = array();
	$prefix = isset( $prefix ) ? $prefix : '';

	foreach ( md_icons( $show_defaults ) as $icon => $fields ) {
		$icon = "$prefix{$icon}";

		if ( isset( $fields['label'] ) )
			$icons['options'][$icon] = $fields['label'];

		$icons['ids'][] = $icon;
	}

	if ( isset( $sort ) )
		$icons = $icons[$sort];

	return $icons;
}

/**
 * Render an MD font icon.
 *
 * @since 5.2.3
 */

function md_icon( $icon, $args = null ) {
	$style = array();
	$title = '';
	$classes[] = "md-icon-{$icon}";

	if ( isset( $args['classes'] ) )
		$classes[] = $args['classes'];

	if ( isset( $args['color'] ) )
		$style['color'] = $args['color'];

	if ( isset( $args['title'] ) )
		$title = ' title="' . esc_attr( $args['title'] ) . '"';

	$classes = join( ' ', $classes );

	if ( is_bool( $args ) )
		return esc_attr( $classes );

	return '<i class="' . esc_attr( $classes ) . '"' . md_style( $style ) . $title . '></i>';
}

/**
 * Get MD font icons URL.
 *
 * @since 5.2.3
 */

function md_font_icons_url() {
	$path = MD_DIR . 'md.woff2';
	$file = MD_URL . 'md.woff2';

	if ( file_exists( get_stylesheet_directory() . '/md.woff2' ) ) {
		$path = get_stylesheet_directory() . '/md.woff2';
		$file = get_stylesheet_directory_uri() . '/md.woff2';
	}

	return add_query_arg( 'ver', filemtime( $path ), $file );
}
