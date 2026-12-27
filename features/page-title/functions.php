<?php

/**
 * Get the plaintext title of the current page based on content type.
 *
 * @since 6.0
 */

function md_get_title( $context = 'post' ) {
	$title = get_the_title();

	// A title inside a loop, like a blog post

	if ( $context == 'post' ) {
		$page_title = md_is_queried_post() ? md_post_meta( array( 'page_text', 'title' ) ) : '';

		if ( is_404() && ! md_has_custom_404() )
			$title = __( 'Page not found', 'md' );
		elseif ( $page_title )
			$title = wp_kses_post( $page_title );

		return $title;
	}

	// Titles outside a loop like post type archives, category, etc.

	if ( is_tax() || is_category() || is_tag() ) {
		$term_title = single_term_title( '', false );
		$title = md_parse_text( md_archive_value( 'archives_title', $term_title ), 'term' );
	}
	elseif ( is_home() || is_post_type_archive() || is_singular( 'post' ) ) {
		$post_type_title = post_type_archive_title( '', false );
		$title = md_parse_text( md_archive_value( 'archives_title', $post_type_title ), 'archive' );
	}
	elseif ( is_search() )
		$title = sprintf( esc_html__( 'Search Results For: %s', 'md' ), '<span class="search-query">' . get_search_query() . '</span>' );
	elseif ( is_author() ) {
		$author_name = get_the_author_meta( 'display_name', get_queried_object_id() );
		$title = md_parse_text( md_archive_value( 'archives_title', $author_name ), 'archive' );
	}
	elseif ( is_year() )
		$title = get_the_date( 'Y' ) ?: get_query_var( 'year' );
	elseif ( is_month() )
		$title = get_the_date( 'F Y' ) ?: date_i18n( 'F Y', mktime( 0, 0, 0, (int) get_query_var( 'monthnum' ), 1, (int) get_query_var( 'year' ) ) );
	elseif ( is_day() )
		$title = get_the_date( 'F j, Y' ) ?: date_i18n( 'F j, Y', mktime( 0, 0, 0, (int) get_query_var( 'monthnum' ), (int) get_query_var( 'day' ), (int) get_query_var( 'year' ) ) );

	return wp_kses_post( trim( (string) $title ) );
}

/**
 * An archive's Page Title setting (archives_title, archives_text...) for the page
 * being viewed: a term's own, then its taxonomy's; a post type's or author's. A
 * single post reads its post type's, for the archive header shown above it.
 *
 * @since 6.2.3
 */

function md_archive_value( $key, $default = '' ) {
	$value = '';
	$args = array(
		'key' => $key,
		'default' => $default,
		'page' => true,
		'inherit_post_type' => false
	);

	if ( is_singular() ) {
		$args['page'] = false;
		$args['post_type'] = md_get_post_type();
	}
	elseif ( is_category() || is_tag() || is_tax() )
		$value = md_term_meta( array( 'hero', $key ) );

	if ( ! $value )
		$value = md_value( $args );

	return $value;
}

/**
 * The Title size set for the current page title: 'huge' or empty. Posts in
 * a loop keep the default size.
 *
 * @since 6.2.3
 */

function md_title_size( $context = 'post' ) {
	$size = '';

	if ( $context === 'post' ) {
		if ( md_is_queried_post() )
			$size = md_post_meta( array( 'page_text', 'title_size' ) );
	}
	elseif ( is_home() || is_post_type_archive() || is_singular( 'post' ) || is_tax() || is_category() || is_tag() || is_author() )
		$size = md_archive_value( 'archives_title_size' );

	return $size === 'huge' ? 'huge' : '';
}

/**
 * A valet way to get all the needed data about a post/page title.
 *
 * @since 6.1
 */

function md_title_data( $context = 'post', $args = array() ) {
	if ( ! apply_filters( "md_has_{$context}_title", true, $args ) )
		return array();

	$is_page = $context === 'page';
	$loop = ! empty( $args['loop'] ) ? $args['loop'] : md_get_loop();
	$is_queried_post = ! $is_page && empty( $loop['query'] ) && md_is_queried_post();

	// Don't show title under conditions

	if ( $is_page && md_value( array( 'key' => array( 'layout', 'content', 'headline' ), 'page' => true ) ) )
		return array();

	if ( $is_queried_post && md_meta( array( 'layout', 'content', 'headline' ) ) )
		return array();

	$title = md_get_title( $context );

	if ( $is_page && ! $title )
		return array();

	$cover = md_cover( $context );
	$has_header_cover = $is_page || $is_queried_post ? md_has_header_cover( $context, $cover ) : false;

	if ( $has_header_cover && in_the_loop() )
		return array();

	// With no content to read or click, an untitled post shows its first words, else its type's name

	if ( ! $title && ! $is_page && ! $is_queried_post && ( $loop['content'] ?? '' ) === 'hide' ) {
		$post_type = get_post_type_object( get_post_type() );
		$title = md_first_words( get_post(), 14 );

		if ( ! $title && $post_type )
			$title = $post_type->labels->singular_name;

		$title = esc_html( $title );
	}

	// Ok, show title. Posts in a loop use that loop's settings, like a Query Loop's

	$media = apply_filters( 'md_title_media', md_has_media( $context, array( 'loop' => $loop, 'in_title' => true ) ), $context );

	$data = array(
		'title' => $title,
		'size' => md_title_size( $context ),
		'description' => md_get_description( $context ),
		'media' => $media,
		'cover' => $cover,
		'cta' => md_get_cta( $context ),
		'identity' => $is_page ? md_category_identity() : array(),
		'archive_meta' => $is_page ? apply_filters( 'md_title_archive_meta', array(), 'archives' ) : array(),
		'header_cover' => $has_header_cover,
		'has_sidebar' => md_has_sidebar(),
		'loop' => $loop
	);

	if ( $is_page && is_paged() && apply_filters( 'md_title_slim_paged', true ) ) {
		$data['description'] = '';
		$data['media'] = null;
		$data['cta'] = array();
		$data['archive_meta'] = array();
	}

	return $data;
}

/**
 * Render the inner content of a title and heading itself.
 *
 * @since 6.0
 */

function md_the_title( $context = 'post', $args = array() ) {
	$h = ! empty( $args['heading'] ) ? $args['heading'] : 'h1';
	$h_class = ! empty( $args['title_class'] ) ? ' ' . $args['title_class'] : '';
	$h_style = ! empty( $args['title_style'] ) ? md_style( $args['title_style'] ) : '';
	$lede = ! empty( $args['data']['lede'] ) ? $args['data']['lede'] : '';
	$title = apply_filters( "md_{$context}_title", isset( $args['data']['title'] ) ? $args['data']['title'] : md_get_title( $context ) );

	if ( ! empty( $args['data']['size'] ) )
		$h_class .= ' ' . $args['data']['size'] . '-title';

	if ( $context !== 'post' && empty( $title ) && ! $lede )
		return;

	if ( $context == 'post' && ! md_is_queried_post() && ! is_404() ) {
		$level = ! empty( $args['loop']['by_category'] ) ? 3 : 2;
		$h = md_loop_heading( $level, $args['loop'] ?? array() );

		if ( $h !== "h$level" )
			$h_class = " h$level" . $h_class;

		if ( ! empty( $title ) ) {
			$link_class = '';

			if ( ( $args['loop']['content'] ?? '' ) !== 'full' )
				$link_class = ' class="clickable"';

			$title = '<a href="' . get_permalink() . '"' . $link_class . '>' . $title . '</a>';
		}
	}

	$has_inside = md_has_title_meta( 'inside_title', $context, $args );
	$is_inside_byline = $has_inside && $context === 'post';
	$inside_args = array_merge( $args, array( 'html' => 'span' ) );
	$has_category_icon = ! empty( $args['category_icon'] );

	include md_template( 'features', 'page-title/the-title', true );
}

/**
 * The meta positions a title has, shared by byline and Archive Meta
 * items.
 *
 * @since 6.1
 */

function md_title_meta_positions() {
	return array(
		'before_title' => __( 'Before Title', 'md' ),
		'inside_title' => __( 'Inside Title', 'md' ),
		'before_description' => __( 'Before Description', 'md' ),
		'after_title' => __( 'After Title', 'md' ),
		'byline_aside' => __( 'Title Aside', 'md' )
	);
}

/**
 * Print a title's meta at one position: byline items on posts, the
 * title's Archive Meta everywhere else.
 *
 * @since 6.1
 */

function md_title_meta( $position, $context, $args = array() ) {
	if ( $context != 'post' )
		echo $args['data']['archive_meta'][$position] ?? '';
	elseif ( isset( $args['byline'] ) )
		md_byline( $position, $args );
}

/**
 * Check if a title has meta at one position.
 *
 * @since 6.1
 */

function md_has_title_meta( $position, $context, $args = array() ) {
	if ( $context != 'post' )
		return ! empty( $args['data']['archive_meta'][$position] );

	return isset( $args['byline'] ) && ! empty( md_get_byline( $position, $args ) );
}

/**
 * Get the title position the CTA is placed in. Titles rendered without
 * data, like bare md_the_title() calls, have no CTA.
 *
 * @since 6.1
 */

function md_get_title_cta_position( $args = array() ) {
	if ( ! isset( $args['data'] ) )
		return '';

	$cta = $args['data']['cta'] ?? array();
	$foot = $args['data']['foot'] ?? '';

	if ( ( empty( $cta['page_cta'] ) || $cta['page_cta'] === 'remove' ) && ! $foot )
		return '';

	return ! empty( $cta['title_position'] ) ? $cta['title_position'] : 'after_title';
}

/**
 * Print everything placed at one title position: its meta, then the CTA
 * and foot text. After an archive's title, the meta comes last instead.
 *
 * @since 6.1
 */

function md_title_position( $position, $context, $args = array() ) {
	$meta_last = $context != 'post' && $position === 'after_title';

	if ( ! $meta_last )
		md_title_meta( $position, $context, $args );

	if ( md_get_title_cta_position( $args ) === $position ) {
		md_cta( $context, $args['data']['cta'] ?? array() );

		if ( ! empty( $args['data']['foot'] ) )
			echo '<p class="foot">' . $args['data']['foot'] . '</p>';
	}

	if ( $meta_last )
		md_title_meta( $position, $context, $args );
}

/**
 * Check if anything is placed at one title position.
 *
 * @since 6.1
 */

function md_has_title_position( $position, $context, $args = array() ) {
	return md_has_title_meta( $position, $context, $args ) || md_get_title_cta_position( $args ) === $position;
}

/**
 * Call the title template with conditions in place.
 *
 * @since 6.0
 */

function md_title( $context = 'post', $args = array() ) {
	$data = md_title_data( $context, $args );

	if ( ! $data )
		return;

	md_title_template( $context, $data, $args );
}

/**
 * Build the full title template with surrounding markup.
 *
 * @since 6.1
 */

function md_title_template( $context, $data, $args = array() ) {
	$args['data'] = $data;
	$classes = $style = array();
	$inline_images = array( 'left', 'right' );
	$title_images = array( 'title_left', 'title_right', 'title_center' );
	$full_width = array( 'center', 'above_headline', 'below_headline' );
	$loop = $data['loop'];
	$media = $data['media'];
	$cover = $data['cover'];
	$has_header_cover = $data['header_cover'];
	$has_inner = ( $has_header_cover || ! empty( $args['inner'] ) ) && ! md_in_inner();
	$has_sidebar = $data['has_sidebar'];
	$has_wrap = $context != 'post' && $media && ! in_array( $media['position'], $full_width, true );
	$title_full_media = $context != 'post' || $has_header_cover;
	$below_after_byline = $context == 'post';
	$args['loop'] = ! empty( $args['loop'] ) ? $args['loop'] : array();
	$media_position = $context == 'post' && empty( $media['author'] ) && ! empty( $loop['featured_image'] ) ? md_loop_media_position( $loop ) : ( $media['position'] ?? '' );

	// An untitled post keeps its title area only to hold an image beside the title

	if ( $context === 'post' && ! $data['title'] && ! ( $media && in_array( $media_position, $title_images, true ) ) ) {
		if ( ! md_is_queried_post() && ( $loop['content'] ?? '' ) !== 'full' ) {
			$label = md_first_words( get_post(), 10 );

			echo '<a class="clickable" href="' . esc_url( get_permalink() ) . '" aria-label="' . esc_attr( $label ) . '"></a>';
		}

		return;
	}

	// A CTA that prints nothing takes no room, so its HTML is built once here

	$cta = $args['data']['cta'] ?? array();
	$cta_type = $cta['page_cta'] ?? '';

	if ( $cta_type && $cta_type !== 'remove' && empty( $cta['html'] ) ) {
		$cta['html'] = md_get_cta_html( $context, $cta );
		$args['data']['cta'] = $cta['html'] === '' ? array() : $cta;
	}

	// Anything placed in Title Aside splits the title into main and side regions

	if ( $context == 'post' )
		$args['byline'] = true;

	$args['aside'] = md_has_title_position( 'byline_aside', $context, $args );

	// The regions always sit in .wrap, so full width images stay out of the split

	if ( $args['aside'] )
		$has_wrap = true;

	// With media beside the title, the inner top hook prints at the top of the text column

	$top_in_wrap = $has_inner && $has_wrap && ! $args['aside'] && $media && in_array( $media_position, array( 'left', 'right' ), true );

	// Category identity

	if ( $data['identity'] ) {
		$category_identity = $data['identity'];

		if ( $category_identity['icon'] )
			$args['category_icon'] = $category_identity['icon'];

		if ( $category_identity['color'] ) {
			$style['vars']['md-category-color'] = $category_identity['color'];
			$style['vars']['md-category-text'] = $category_identity['text'];
		}
	}

	// Layout type classes

	if ( ! $has_header_cover && ( ( $context !== 'post' && $has_sidebar ) || ( $context === 'post' && ! empty( $loop['is_slim'] ) ) ) )
		$classes[] = 'inline';
	else
		$classes[] = 'wide';

	// Featured media classes

	$mobile = $media['mobile'] ?? '';

	if ( $context === 'post' && ! $mobile && ! empty( $args['loop']['featured_image_mobile'] ) )
		$mobile = $args['loop']['featured_image_mobile'];

	if ( $media && ( $context != 'post' || in_array( $media_position, $title_images, true ) || ( $has_header_cover && in_array( $media_position, $full_width, true ) ) ) )
		$classes = array_merge( $classes, md_get_image_position_classes( $media_position, array( 'mobile' => $mobile ) ) );
	elseif ( ! $media && $context == 'post' && empty( $cover['position'] ) )
		$classes[] = 'no-media';

	// Page cover classes

	if ( $context == 'post' )
		$classes[] = 'item';

	if ( ! empty( $cover['position'] ) ) {
		$classes[] = md_cover_classes( $context, $cover );

		if ( ! empty( $cover['photo']['id'] ) ) {
			if ( ! empty( $cover['display']['bg_repeat'] ) )
				$style['bg_image'] = wp_get_attachment_image_url( $cover['photo']['id'], 'full' );
		}
		elseif ( ! empty( $cover['bg_color'] ) ) {
			$cover_color = md_get_color( $cover['bg_color'], 'bg_color' );

			if ( $cover_color['class'] )
				$classes[] = $cover_color['class'];

			$style = array_merge( $style, $cover_color['style'] );
		}
	}

	// A centered title image keeps its aside stacked under the title

	if ( $args['aside'] && $media_position !== 'title_center' )
		$classes[] = 'has-aside';

	// Caller's own wrapper attributes

	if ( ! empty( $args['classes'] ) )
		$classes[] = $args['classes'];

	if ( ! empty( $args['style'] ) && is_array( $args['style'] ) )
		$style = array_merge( $style, $args['style'] );

	$id = ! empty( $args['id'] ) ? ' id="' . esc_attr( $args['id'] ) . '"' : '';
	$classes = join( ' ', $classes );
	$style = md_style( $style );

	// Render title

	do_action( "md_hook_{$context}_title_before" );

	include md_template( 'features', 'page-title/title', true );

	do_action( "md_hook_{$context}_title_after" );
}

/**
 * Show Description of current page.
 *
 * @since 6.0
 */

function md_description( $context = 'post', $args = array() ) {
	if ( ! apply_filters( "md_has_{$context}_title_description", true ) )
		return;

	$description = array_key_exists( 'description', $args ) ? $args['description'] : md_get_description( $context );

	if ( empty( $description ) )
		return;

	include md_template( 'features', 'page-title/description', true );
}

/**
 * Get the description of the current page title: a single post's cover
 * text or excerpt, or the archive, term, or author description.
 *
 * @since 6.1
 */

function md_get_description( $context = 'post' ) {
	$description = '';

	if ( $context == 'post' && md_is_queried_post() ) {
		$excerpt = md_value( array( 'key' => array( 'page_cover', 'display', 'show_excerpt' ), 'post_type' => md_get_post_type() ) ) && has_excerpt() ? get_the_excerpt() : '';
		$description = md_post_meta( array( 'page_cover', 'title_content' ), null, $excerpt );
	}
	elseif ( $context == 'page' ) {
		if ( ( is_category() || is_tag() || is_tax() ) && get_queried_object() ) {
			$description = md_term_meta( array( 'hero', 'archives_text' ) );

			if ( ! $description )
				$description = category_description();

			if ( ! $description )
				$description = md_archive_value( 'archives_text' );

			$description = md_parse_text( $description, 'term' );
		}
		elseif ( is_post_type_archive() || is_home() )
			$description = md_parse_text( md_archive_value( 'archives_text' ), 'archive' );
		elseif ( is_author() ) {
			$description = get_the_author_meta( 'description', get_queried_object_id() );

			if ( empty( $description ) )
				$description = md_archive_value( 'archives_text' );

			$description = md_parse_text( $description, 'archive' );
		}
	}

	return $description;
}

/**
 * Get a category's icon, bg color, and best contrast color.
 *
 * @since 6.0
 */

function md_category_identity( $term = null ) {
	$term = $term ?: get_queried_object();

	if ( ! $term instanceof WP_Term )
		return array( 'icon' => '', 'color' => '', 'text' => '' );

	$icon = md_term_meta( array( 'hero', 'archives_icon' ), $term->term_id, '' );
	$color = md_color_hex( md_term_meta( array( 'hero', 'archives_color' ), $term->term_id, '' ) );

	return array(
		'icon' => $icon && isset( md_icons()[$icon] ) ? $icon : '',
		'color' => $color,
		'text' => md_contrast_text( $color )
	);
}

/**
 * A category's icon tile in its colors, when it has an icon. Pass a size class
 * to change it, ex: micro or mid.
 *
 * @since 6.2.4
 */

function md_category_icon( $term, $size = '' ) {
	$identity = md_category_identity( $term );
	$classes = 'category-title-icon square-icon';
	$icon = '';
	$style = '';

	if ( $size )
		$classes .= " $size";

	if ( $identity['color'] )
		$style = md_style( array(
			'vars' => array(
				'md-category-color' => $identity['color'],
				'md-category-text' => $identity['text']
			)
		) );

	if ( $identity['icon'] )
		$icon = '<span class="' . esc_attr( $classes ) . '" aria-hidden="true"' . $style . '>' . md_icon( $identity['icon'] ) . '</span>';

	return $icon;
}
