<?php

/**
 * A list of classes to add to the header.
 *
 * @since 4.1
 */

function md_header_classes() {
	$classes = array( 'header' );
	$has = count( array_filter( array(
		md_has_menu(),
		md_has_logo(),
		md_has_header_elements()
	) ) );

	if ( md_setting( array( 'header', 'display', 'sticky' ) ) )
		$classes[] = 'sticky';

	if ( $has > 1 )
		$classes[] = md_setting( array( 'header', 'layout' ), 'left' );
	else
		$classes[] = 'simple';

	if ( md_has_menu() && md_setting( array( 'header', 'layout_mobile' ) ) === 'scroll' )
		$classes[] = 'menu-scroll';

	$classes = apply_filters( 'md_filter_header_classes', $classes );

	return join( ' ', $classes );
}

/**
 * Add classes to the Header Wrap area.
 *
 * @since 4.6
 */

function md_header_wrap_classes() {
	$classes = array( 'wrap' );
	$classes = apply_filters( 'md_header_wrap_classes', $classes );

	return join( ' ', $classes );
}

/**
 * Checks if header is enabled.
 *
 * @since 4.1
 */

function md_has_header() {
	$show = ! md_value( array( 'key' => array( 'layout', 'header', 'remove' ), 'page' => true ) ) &&
		( md_has_logo() || md_has_menu() || md_has_header_elements() );

	return (bool) apply_filters( 'md_filter_has_header', $show );
}

/**
 * Check if removing all header elements.
 *
 * @since 6.0
 */

function md_has_header_elements() {
	$elements = md_get_header_builder( 'elements' );

	return (bool) ( $elements &&
		! md_value( array( 'key' => array( 'layout', 'header', 'remove' ), 'page' => true ) )
	);
}

/**
 * Get the header builder after applying layout visibility settings.
 *
 * @since 6.0
 */

function md_get_header_builder( $type = null ) {
	$builder = md_get_builder( 'header' );
	$remove_elements = md_value( array( 'key' => array( 'layout', 'header', 'elements' ), 'page' => true ) );
	$remove_menu = md_value( array( 'key' => array( 'layout', 'header', 'menu' ), 'page' => true ) );

	foreach ( $builder['data'] as $area => $items ) {
		$visible = array();

		foreach ( $items as $item ) {
			if ( $remove_elements && $item['type'] !== 'menu' )
				continue;

			if ( $remove_menu && $item['type'] === 'menu' )
				continue;

			$visible[] = $item;
		}

		if ( $visible )
			$builder['data'][$area] = $visible;
		else
			unset( $builder['data'][$area] );
	}

	$builder['elements'] = array();
	$builder['locations'] = array();

	foreach ( $builder['data'] as $area => $items ) {
		foreach ( $items as $item ) {
			$builder['elements'][$item['type']][] = $item['id'];
			$builder['locations'][$item['id']] = $area;
		}
	}

	return $type ? ( $builder[$type] ?? array() ) : $builder;
}

/**
 * Outputs the menu name assigned to the specified Menu area.
 *
 * @since 4.0
 */

function md_get_menu_name( $menu ) {
	$menus = get_nav_menu_locations();
	$menu_name = '';

	if ( ! empty( $menus[$menu] ) ) {
		$menu_object = wp_get_nav_menu_object( $menus[$menu] );
		$menu_name = isset( $menu_object->name ) ? $menu_object->name : '';
	}

	if ( empty( $menu_name ) )
		$menu_name = __( 'Menu', 'md' );

	return esc_html( $menu_name );
}

/**
 * Checks if menu is enabled.
 *
 * @since 4.1
 */

function md_has_menu() {
	$elements = md_get_header_builder( 'elements' );

	return (bool) (
		! md_value( array( 'key' => array( 'layout', 'header', 'remove' ), 'page' => true ) ) &&
		! md_value( array( 'key' => array( 'layout', 'header', 'menu' ), 'page' => true ) ) &&
		( ! empty( $elements['menu'] ) || ( empty( $elements ) && has_nav_menu( 'header' ) ) )
	);
}

/**
 * Mark one place as current on singular posts: the post type's archive link,
 * or the post's term links when the menu has no archive link.
 *
 * @since 6.0
 */

function md_nav_menu_archive_context( $items ) {
	if ( ! is_singular() )
		return $items;

	$post_type = apply_filters( 'md_nav_menu_current', get_post_type() );
	$archive_urls = array_filter( array( get_post_type_archive_link( $post_type ) ) );
	$has_archive = false;

	foreach ( $items as $item )
		if ( $archive_urls && untrailingslashit( $item->url ) === untrailingslashit( $archive_urls[0] ) )
			$has_archive = true;

	$term_classes = array( 'current-menu-ancestor', 'current-menu-parent', 'current-post-ancestor', 'current-post-parent' );

	if ( $has_archive )
		foreach ( $items as $item )
			$item->classes = array_diff( (array) $item->classes, $term_classes );
	else {
		$current_type = get_post_type();
		$taxonomies = get_object_taxonomies( $current_type, 'objects' );

		foreach ( $taxonomies as $taxonomy ) {
			if ( ! $taxonomy->public )
				continue;

			$terms = get_the_terms( get_queried_object_id(), $taxonomy->name );

			if ( empty( $terms ) || is_wp_error( $terms ) )
				continue;

			foreach ( $terms as $term ) {
				$term_url = get_term_link( $term );

				if ( ! is_wp_error( $term_url ) )
					$archive_urls[] = $term_url;
			}
		}
	}

	if ( ! $archive_urls )
		return $items;

	$archive_urls = array_map( 'untrailingslashit', $archive_urls );
	$current_ids = array();

	foreach ( $items as $item ) {
		$is_match = in_array( untrailingslashit( $item->url ), $archive_urls, true );

		if ( $is_match )
			$item->classes[] = 'current-menu-item';

		if ( $is_match || ! empty( $item->current ) )
			$current_ids[] = $item->ID;
	}

	if ( ! $current_ids )
		return $items;

	$parents = array();

	foreach ( $items as $item )
		$parents[$item->ID] = (int) $item->menu_item_parent;

	$ancestors = array();

	foreach ( $current_ids as $id ) {
		$parent_id = $parents[$id] ?? 0;

		while ( $parent_id && ! isset( $ancestors[$parent_id] ) ) {
			$ancestors[$parent_id] = true;
			$parent_id = $parents[$parent_id] ?? 0;
		}
	}

	foreach ( $items as $item )
		if ( isset( $ancestors[$item->ID] ) && ! in_array( 'current-menu-ancestor', $item->classes, true ) )
			$item->classes[] = 'current-menu-ancestor';

	return $items;
}

add_filter( 'wp_nav_menu_objects', 'md_nav_menu_archive_context' );

/**
 * A term page filtered to one post type (?post_type=video) is still the
 * term's page, so post type archive links aren't current there.
 *
 * @since 6.2.4
 */

function md_nav_menu_term_context( $items ) {
	if ( is_category() || is_tag() || is_tax() )
		foreach ( $items as $item )
			if ( $item->type === 'post_type_archive' ) {
				$item->classes = array_diff( (array) $item->classes, array( 'current-menu-item' ) );
				$item->current = false;
			}

	return $items;
}

add_filter( 'wp_nav_menu_objects', 'md_nav_menu_term_context' );

/**
 * Markup for a WP nav menu that accepts customized parameters.
 *
 * @since 4.0
 */

function md_menu( $fields = array() ) {
	if ( ! md_has_menu() )
		return;

	$fields = wp_parse_args( $fields, array(
		'area' => 'primary',
		'menu' => '',
		'layout' => '',
		'location' => '',
		'wrap' => null
	) );

	$location = $fields['area'];
	$menu_id = $fields['menu'];
	$menu_class = 'menu nav-menu menu-' . esc_attr( $location );
	$menu_label = $location === 'secondary' ? __( 'Secondary', 'md' ) : __( 'Main', 'md' );

	if ( $fields['layout'] == 'right' || ( $fields['layout'] == 'center' && $fields['location'] == 'primary' ) )
		$menu_class .= ' sub-alt';

	$args = array(
		'menu' => md_value( array(
			'key' => array( 'layout', 'header_menu' ),
			'default' => $menu_id,
			'page' => true
		) ),
		'menu_class' => esc_attr( $menu_class ),
		'container' => 'nav',
		'container_class' => "header-menu $location-menu",
		'container_aria_label' => $menu_label,
		'echo' => false,
		'fallback_cb' => false,
		'walker' => new md_menu_walker( true, true )
	);

	if ( empty( $menu_id ) )
		$args['theme_location'] = is_user_logged_in() && has_nav_menu( 'header_loggedin' ) ? 'header_loggedin' : 'header';

	$menu = wp_nav_menu( $args );

	if ( ! $menu )
		return;

	if ( md_setting( array( 'header', 'layout_mobile' ) ) === 'scroll' )
		$menu = md_scroller_nav( array(
			'items' => array( $menu ),
			'classes' => 'menu-scroller',
			'echo' => false
		) );

	echo
		( $fields['wrap'] !== null ? '<div class="' . esc_attr( $fields['wrap'] ) . '">' : '' ).
		$menu.
		( $fields['wrap'] !== null ? '</div>' : '' );
}

/**
 * Render trigger elements to control states of header items.
 *
 * @since 6.0
 */

function md_trigger( $type = 'menu', $args = array() ) {
	$attrs = '';
	$args = wp_parse_args( $args, array(
		'trigger' => $type,
		'icon' => $type,
		'parent' => 'header',
		'location' => '',
		'title' => '',
		'classes' => '',
		'hide_label' => null,
		'hide_label_mobile' => null,
		'builder' => null
	) );

	$trigger = $args['trigger'];
	$title = $args['title'];
	$location = $args['location'];
	$hide_label = $args['hide_label'];
	$hide_label_mobile = $args['hide_label_mobile'];

	$classes = array( 'trigger', "trigger-{$trigger}" );

	if ( ! empty( $args['builder'] ) ) {
		$builder = $args['builder'];
		$id = ! empty( $builder['elements'][$type][0] ) ? $builder['elements'][$type][0] : '';
		$fields = ! empty( $builder['fields'][$id] ) ? $builder['fields'][$id] : array();
		$location = ! empty( $builder['locations'][$id] ) ? $builder['locations'][$id] : '';

		if ( empty( $title ) && $type == 'menu' )
			$title = md_get_menu_name( 'header' );

		if ( is_null( $hide_label ) && ! empty( $fields['toggle']['hide_label'] ) )
			$hide_label = true;

		if ( is_null( $hide_label_mobile ) && ! empty( $fields['toggle']['hide_label_mobile'] ) )
			$hide_label_mobile = true;
	}

	if ( $hide_label )
		$classes[] = 'hide-label';
	elseif ( $hide_label_mobile )
		$classes[] = 'hide-label-mobile';

	if ( ! empty( $args['classes'] ) )
		$classes[] = $args['classes'];

	$classes = join( ' ', $classes );

	$attrs .= ' class="' . esc_attr( $classes ) . '"';
	$attrs .= ' data-md-trigger="' . esc_attr( $trigger ) . '"';
	$attrs .= ' data-md-parent="' . esc_attr( $args['parent'] ) . '"';

	if ( $location )
		$attrs .= ' data-md-location="' . esc_attr( $location ) . '"';

	if ( $title ) {
		$attrs .= ' title="' . esc_attr( $title ) . '"';
		$attrs .= ' aria-label="' . esc_attr( $title ) . '"';
	}

	$attrs .= ' aria-expanded="false"';

	if ( ! empty( $args['controls'] ) )
		$attrs .= ' aria-controls="' . esc_attr( $args['controls'] ) . '"';

	echo "<button$attrs>".
		 md_icon( $args['icon'], array( 'classes' => 'trigger-icon' ) ).
		 ( $title ? '<span class="trigger-text">' . wp_kses_data( $title ) . '</span>' : '' ).
		'</button>';
}

/**
 * Displays the logo, used in header by default.
 *
 * @since 4.1
 */

function md_logo() {
	include md_template( 'features', 'header/logo', true );
}

/**
 * Check for MD Site Title.
 *
 * @since 4.5.4
 */

function md_has_site_title() {
	return ! md_setting( array( 'header', 'display', 'site_title' ) );
}

/**
 * Render Site Title as default WP text or custom title.
 * Only use to display text on page, not recommended in <title>.
 *
 * @since 5.5.8
 */

function md_site_title() {
	return md_setting( array( 'logo', 'site_title', 'text' ), get_bloginfo( 'name' ) );
}

/**
 * Checks if page has tagline.
 *
 * @since 4.4.2
 */

function md_has_tagline() {
	return (bool) get_bloginfo( 'description' ) &&
		! md_setting( array( 'header', 'display', 'site_tagline' ) ) &&
		! md_value( array( 'key' => array( 'layout', 'header', 'tagline' ), 'page' => true ) );
}

/**
 * Render Site Tagline as default WP text or custom tagline.
 *
 * @since 5.5.8
 */

function md_site_tagline() {
	return md_setting( array( 'logo', 'site_tagline', 'text' ), get_bloginfo( 'description' ) );
}

/**
 * Checks if logo is enabled through custom options.
 *
 * @since 4.1
 */

function md_has_logo() {
	return (bool) ( md_custom_logo() || md_has_site_title() || md_has_tagline() ) &&
		! md_value( array( 'key' => array( 'layout', 'header', 'logo' ), 'page' => true ) );
}

/**
 * Render custom logo image/markup.
 *
 * @since 4.5.4
 * @renamed 6.0 (formerly md_has_custom_logo)
 */

function md_custom_logo() {
	$custom_logo = false;
	$logo = md_value( 'logo' );

	if ( ! empty( $logo['logo_html_display']['enable'] ) && ! empty( $logo['logo_html'] ) )
		$custom_logo = $logo['logo_html'];
	elseif ( ! empty( $logo['logo']['id'] ) ) {
        $logo_id = $logo['logo']['id'];
		$cover = md_cover();

		if ( ! empty( $logo['logo_alt']['id'] ) && ! empty( $cover['position'] ) && $cover['position'] == 'header_cover_full' )
			$logo_id = $logo['logo_alt']['id'];

		$custom_logo = wp_get_attachment_image( $logo_id, 'full' );
	}

	if ( $custom_logo ) {
		$has_site_title = md_has_site_title();
		$custom_logo =
        '<div class="logo">'.
        ( ! $has_site_title ? '<a href="' . home_url( '/' ) . '">' : '' ).
        $custom_logo.
        ( ! $has_site_title ? '</a>' : '' ).
        '</div>';
	}

	return $custom_logo;
}

/**
 * The Style Chooser header item, from its builder row.
 *
 * @since 6.3
 */

function md_style_chooser_item( $args ) {
	$chooser = new md_style_chooser;

	$chooser->render( $args );
}
