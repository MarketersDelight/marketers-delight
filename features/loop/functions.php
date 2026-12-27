<?php
/**
 * The Main Loop Logic loaded to all posts, pages, and archives.
 * Meant to mirror native WP page hierarchy and loop accordingly.
 *
 * @since 4.1
 * $args (Optional) set loop attributes
 */

function md_loop( $args = array() ) {
	$c = 1;
	$args = is_array( $args ) ? $args : array();
	$html = md_has_header_cover( 'post' ) ? 'div' : 'article';
	$loop = $loop_base = md_get_loop( $args );

	unset( $args['loop_defaults'] );

	$post_type = $loop['post_type'];
	$loops = md_loops();
	$args = array_merge( $args, array( 'loop' => $loop ) );
	$loop_template = $loop['loop'];
	$loop_classes = $loop['loop_classes'];
	$loop_columns_style = $loop['columns_style'];

	if ( in_array( $args['html'] ?? '', array( 'article', 'div' ), true ) )
		$html = $args['html'];

	md_hook_loop_before( $args );

	// Show subcategory listing on post types / categoriess

	$show_subcategory = is_category() || is_tax() ? empty( $loop['category']['hide_subcategory'] ) : ! empty( $loop['category']['show_subcategory'] );

	if ( ! is_singular() && ! isset( $loop['by_category'] ) && $show_subcategory && empty( $args['skip_subcategory'] ) )
		include md_template( 'features', 'loop/subcategory', true );

	// A loop called within a loop (see 404)

	if ( ! empty( $loop['in_loop'] ) )
		include md_template( 'features', 'loop/the-post', true );
	elseif ( isset( $loop['by_category'] ) )
		include md_template( 'features', 'loop/category-posts', true );
	elseif ( ! empty( $loop['by_type'] ) )
		include md_template( 'features', 'loop/type-posts', true );
	elseif ( ! empty( $loop['by_date'] ) )
		include md_template( 'features', 'loop/date-posts', true );
	elseif ( isset( $args['query'] ) )
		include md_template( 'features', 'loop/the-query', true );
	elseif ( have_posts() ) {
		if ( ! is_singular() ) {
			md_loop_scroller_open( $loop );

			echo '<div class="' . esc_attr( $loop_classes ) . '"' . $loop_columns_style . '>';
		}

		md_hook_loop_top();

		while ( have_posts() ) {
			the_post();

			include md_template( 'features', 'loop/the-post', true );
		}

		if ( ! is_singular() ) {
			echo '</div>';

			md_loop_scroller_close( $loop );
			md_pagination( $loop );
		}
	}

	// An empty archive says so with its post type's own "not found" label

	elseif ( is_404() )
		md_404();
	else {
		$empty = '';
		$post_type_object = get_post_type_object( md_get_post_type() );

		if ( is_search() )
			$empty = __( 'Nothing matched your search. Try different words.', 'md' );
		elseif ( $post_type_object )
			$empty = $post_type_object->labels->not_found;

		if ( $empty )
			echo '<p class="loop-empty has-muted-color">' . esc_html( $empty ) . '</p>';

		if ( is_search() )
			get_search_form();
	}

	md_hook_loop_after( $args );
}

/**
 * Open the arrow wrapper around a loop that scrolls sideways (the `scroll`
 * class), with its Previous button. Other loops print nothing.
 *
 * @since 6.3
 */

function md_loop_scroller_open( $loop ) {
	static $js_enqueued = false;

	if ( empty( $loop['scroll'] ) )
		return;

	if ( ! $js_enqueued ) {
		wp_add_inline_script( 'marketers-delight', 'MD.scrollerNav();' );
		$js_enqueued = true;
	}

	echo '<div class="scroller-nav scroller-loop">'.
		 '<button type="button" class="scroller-arrow scroller-arrow-prev arrow-hidden" aria-label="' . esc_attr__( 'Scroll left', 'md' ) . '">' . md_icon( 'angle-left' ) . '</button>';
}

/**
 * Print the Next button and close the arrow wrapper of a scrolling loop.
 *
 * @since 6.3
 */

function md_loop_scroller_close( $loop ) {
	if ( empty( $loop['scroll'] ) )
		return;

	echo '<button type="button" class="scroller-arrow scroller-arrow-next arrow-hidden" aria-label="' . esc_attr__( 'Scroll right', 'md' ) . '">' . md_icon( 'angle-right' ) . '</button>'.
		 '</div>';
}

/**
 * Return loop data with context awareness and user-set options blended with
 * post type settings. Manual queries may provide their own loop_defaults, and
 * inherit_layout passes the page's columns and sidebar to a loop inside it.
 *
 * @since 6.0
 */

function md_get_loop( $args = array() ) {
	$loop = array();
	$loops = md_loops();
	$post_type = ! empty( $args['post_type'] ) ? $args['post_type'] : md_get_post_type();
	$settings_type = is_author() && empty( $args['query'] ) ? 'author' : $post_type;

	if ( ! empty( $args['query'] ) ) {
		$query_vars = $args['query'] instanceof WP_Query ? $args['query']->query : $args['query'];
		$key = ( $args['post_type'] ?? '' ) ?: ( $query_vars['post_type'] ?? '' );
		$key = is_array( $key ) ? reset( $key ) : $key;

		if ( $key ) {
			$post_type = $key;
			$loop = $args['loop_defaults'] ?? md_value( array(
				'key' => 'loop',
				'default' => array(),
				'post_type' => $key
			) );
		}
	}

	else {
		$post_type_loop = md_value( array(
			'key' => 'loop',
			'default' => array(),
			'post_type' => $settings_type
		) );
		$loop_template = md_value( array(
			'key' => array( 'loop', 'loop' ),
			'default' => 'article',
			'post_type' => $settings_type
		) );
		$single = is_author() ? array() : md_value( array(
			'key' => 'loop',
			'default' => array(),
			'page' => true,
			'inherit_post_type' => false
		) );

		// Determine main loop keys from contextual admin settings

		if ( is_singular() || is_404() ) {
			$single_loop = ! empty( $loops[$loop_template]['single'] ) ? $loop_template : 'article';
			$loop = array_merge( array( 'loop' => $single_loop ), $single );
		}
		else {
			$tax = array();

			if ( is_category() || is_tax() )
				$tax = md_value( array(
					'key' => 'loop',
					'default' => array(),
					'taxonomy' => get_queried_object()->taxonomy,
					'post_type' => md_get_post_type(),
					'inherit_post_type' => false
				) );

			// Blank single settings fall back to the taxonomy and post type settings

			foreach ( $single as $key => $value )
				if ( $value === '' || $value === false || $value === null || $value === array() )
					unset( $single[$key] );

			$loop = array_replace_recursive( $post_type_loop, $tax, $single );
		}

		$loop['paged'] = get_query_var( 'paged' ) ?: 1;

		$loop['posts_per_page'] = ( $loop['posts_per_page'] ?? 0 ) ?: get_option( 'posts_per_page' );

		$category_loop = in_array( $loop['loop_type'] ?? '', array( 'category_posts', 'category' ), true );

		// Term archives list categories only with children, and term-ID settings only from the term or taxonomy

		if ( is_category() || is_tax() ) {
			$queried = get_queried_object();

			if ( get_term_children( $queried->term_id, $queried->taxonomy ) ) {
				if ( $category_loop )
					$loop['by_category'] = true;

				if ( ! empty( $loop['category']['hide_subcategory'] ) )
					$loop['subcategory'] = true;
			}

			foreach ( array( 'category_include', 'category_exclude' ) as $key )
				$loop[$key] = md_value( array(
					'key' => array( 'loop', $key ),
					'page' => true,
					'inherit_post_type' => false
				) );
		}
		elseif ( $category_loop && ! is_date() && ! is_search() && ! is_tag() && ! is_author() )
			$loop['by_category'] = true;

		if ( md_has_builder() )
			$loop['has_builder'] = true;

		if ( md_has_sidebar() )
			$loop['has_sidebar'] = true;
	}

	// Passed args win, then the loop template fills in its defaults

	unset( $args['loop_defaults'] );

	$loop = array_merge( $loop, $args );
	$loop['loop'] = ! empty( $loop['loop'] ) ? $loop['loop'] : 'article';
	$template = $loops[$loop['loop']] ?? array();
	$loop = array_merge( $template['defaults'] ?? array(), $loop );
	$loop['post_type'] = $post_type;
	$loop['loop_type'] = $loop['loop_type'] ?? '';

	$layout = $loop['inherit_layout'] ?? array();
	$inherit_columns = $template['inherit_columns'] ?? true;

	if ( ! $inherit_columns )
		unset( $layout['columns'], $layout['columns_mobile'] );

	$loop = array_merge( $loop, $layout );

	// Month view groups posts by date, except on single pages

	if ( $loop['loop_type'] === 'month' && empty( $loop['by_category'] ) && ( ! is_singular() || ! empty( $args['query'] ) ) )
		$loop['by_date'] = true;

	// Listed post types: a manual query's own, a term page's from md_post::pre_get_posts(), else the loop's

	$query_vars = $loop['query'] ?? array();
	$query_vars = $query_vars instanceof WP_Query ? $query_vars->query : (array) $query_vars;
	$loop['post_types'] = array();

	if ( ! empty( $query_vars['post_type'] ) )
		$loop['post_types'] = (array) $query_vars['post_type'];
	elseif ( ! $query_vars && ( is_category() || is_tag() || is_tax() ) && get_query_var( 'post_type' ) )
		$loop['post_types'] = (array) get_query_var( 'post_type' );
	elseif ( $post_type )
		$loop['post_types'][] = $post_type;

	if ( ( $loop['loop_type'] === 'post_type' || ! empty( $loop['inherit']['post_type_loop'] ) ) && count( $loop['post_types'] ) > 1 ) {
		if ( $loop['loop_type'] === 'post_type' )
			$loop['by_type'] = true;
		else {
			$loop['post_type_loop'] = true;
			$loop['columns'] = $loop['columns_mobile'] = 1;
		}
	}

	$loop['columns'] = ( $loop['columns'] ?? 0 ) ?: 1;

	// Pick the box style: the template's archive style, else the site and post type setting

	if ( ! isset( $loop['style'] ) ) {
		if ( ! empty( $template['archive_style'] ) && ( is_archive() || is_home() ) )
			$loop['style'] = $template['archive_style'];
		else
			$loop['style'] = md_loop_style( ! empty( $args['query'] ) ? array( 'body' => true ) : array() );
	}

	// Narrow layouts get slim items

	if ( ! empty( $template['is_slim'] ) || ! empty( $loop['has_sidebar'] ) || $loop['columns'] >= 3 || ( ! empty( $loop['by_category'] ) && ( $loop['category_columns'] ?? 1 ) > 1 ) )
		$loop['is_slim'] = true;

	// The style wraps each entry, or the whole group in list views and category listings

	if ( ! empty( $template['style_target'] ) )
		$loop['style_target'] = $template['style_target'];
	elseif ( isset( $loop['by_category'] ) && $loop['loop_type'] !== 'category_posts' )
		$loop['style_target'] = 'group';
	else
		$loop['style_target'] = 'entry';

	if ( ! empty( $template['args'] ) )
		$loop['template'] = $template['args'];

	$loop['rows'] = md_loop_has_rows( $loop, $args );

	// Wrapper classes are built once here for the templates to read

	$classes = md_loop_classes( $loop );
	$loop['loop_classes'] = $classes['loop'];
	$loop['categories_classes'] = $classes['categories'];
	$loop['category_classes'] = $classes['category'];
	$loop['scroll'] = $classes['scroll'];
	$loop['columns_style'] = '';

	if ( $loop['columns'] > 1 || ( $loop['columns_mobile'] ?? 1 ) > 1 ) {
		$columns_mobile = ! empty( $loop['columns_mobile'] ) ? '; --md-loop-columns-mobile: ' . absint( $loop['columns_mobile'] ) : '';
		$loop['columns_style'] = ' style="--md-loop-columns: ' . absint( $loop['columns'] ) . $columns_mobile . '"';
	}

	// A manual query might want to inherit some settings

	if ( ! empty( $loop['query'] ) && is_array( $loop['query'] ) ) {
		foreach ( array( 'posts_per_page', 'orderby', 'order' ) as $key )
			if ( empty( $loop['query'][$key] ) && ! empty( $loop[$key] ) )
				$loop['query'][$key] = $loop[$key];

		if ( ! empty( $loop['by_date'] ) ) {
			$loop['query']['orderby'] = 'date';
			$loop['query']['ignore_sticky_posts'] = 1;
		}
	}

	return apply_filters( 'md_filter_set_loop', $loop );
}

/**
 * A list of available loop templates, selectable from admin.
 *
 * @since 6.0
 */

function md_filter_loops() {
	return apply_filters( 'md_filter_loops', array(
		'article' => array(
			'name' => __( 'Article view (default)', 'md' ),
			'description' => __( 'A traditional blog with a flexible layout and styles.', 'md' )
		),
		'list' => array(
			'name' => __( 'List view', 'md' ),
			'description'  => __( 'A simple list with a condensed post listing.', 'md' ),
			'style_target' => 'group',
			'is_slim' => true
		),
		'timeline' => array(
			'name' => __( 'Timeline', 'md' ),
			'description' => __( 'A chronological timeline layout perfect for status updates and activity streams.', 'md' ),
			'single' => true
		)
	) );
}

/**
 * A list of Loops registered to MD's settings.
 *
 * @since 5.1
 */

function md_loops( $sort = null ) {
	$loops = md_filter_loops();

	if ( ! isset( $sort ) )
		return $loops;

	$data = array();

	foreach ( $loops as $id => $fields ) {
		if ( isset( $fields['hide'] ) )
			continue;

		if ( $sort == 'ids' )
			$data[] = $id;
		elseif ( $sort == 'options' )
			$data[$id] = $fields['name'];
	}

	return $data;
}

/**
 * A list of available loop styles (applied to all templates),
 * selectable from admin.
 *
 * @since 6.0
 */

function md_filter_loop_styles() {
	return apply_filters( 'md_filter_loop_styles', array(
		'box' => __( 'Box style', 'md' ),
		'border' => __( 'Border style', 'md' ),
		'plain' => __( 'No style', 'md' )
	) );
}

/**
 * Whether content sits in boxes ('box') or on the background ('plain'). Pass a
 * post ID for the editor; exclude the single value for its inherited style.
 *
 * @since 5.1
 * @since 6.2.2 Remove Box Style checkboxes; an unsaved post's old No style still reads.
 */

function md_loop_style( $args = array() ) {
	$args = wp_parse_args( $args, array(
		'post_id' => null,
		'post_type' => null,
		'exclude_single' => false
	) );
	$style = md_value( array( 'effects', 'box_style', 'remove' ) ) ? 'plain' : 'box';
	$key = array( 'layout', 'content', 'box_style' );
	$body = isset( $args['body'] );
	$removed = $old = $saved = null;

	if ( ! $body && empty( $args['post_id'] ) && is_singular() )
		$args['post_id'] = get_queried_object_id();

	if ( ! $body && ! empty( $args['post_id'] ) ) {
		$post_type = $args['post_type'] ?: md_get_post_type( $args['post_id'] );
		$removed = md_value( array( 'key' => $key, 'post_type' => $post_type ) );

		if ( empty( $args['exclude_single'] ) ) {
			$old = md_post_meta( array( 'layout', 'content_style' ), $args['post_id'] );
			$saved = md_post_meta( $key, $args['post_id'] );
		}
	}
	elseif ( ! $body ) {
		$id = get_queried_object_id();
		$removed = md_value( array(
			'key' => $key,
			'page' => true,
			'id' => $id
		) );

		if ( is_category() || is_tag() || is_tax() ) {
			$old = md_term_meta( array( 'layout', 'content_style' ), $id );
			$saved = md_term_meta( $key, $id );
		}
		else
			$old = md_value( array(
				'key' => array( 'layout', 'content_style' ),
				'page' => true,
				'id' => $id
			) );
	}

	if ( ! empty( $old ) )
		$removed = $old !== 'box';

	if ( $saved !== null && $saved !== '' )
		$removed = $saved;

	if ( $removed !== null && $removed !== '' )
		$style = $removed ? 'plain' : 'box';

	return $style;
}

/**
 * Checks if the page's category sections print as full width rows
 * (.inner-row) instead of inside one site width column.
 *
 * @since 6.3
 */

function md_loop_has_rows( $loop, $args = array() ) {
	$rows = false;
	$category_columns = (int) ( $loop['category_columns'] ?? 1 );
	$is_page_loop = empty( $args['query'] ) && empty( $loop['in_loop'] ) && ! is_singular();
	$is_category_posts = $loop['loop_type'] === 'category_posts' && ! empty( $loop['by_category'] );
	$is_alone = empty( $loop['has_sidebar'] ) && empty( $loop['has_builder'] );

	if ( $is_page_loop && $is_category_posts && $is_alone && $category_columns <= 1 && $loop['style'] !== 'box' )
		$rows = true;

	return (bool) apply_filters( 'md_filter_loop_has_rows', $rows, $loop );
}

/**
 * Build loop wrapper classes.
 *
 * @since 6.0
 */

function md_loop_classes( $loop = array() ) {
	$loop = $loop ?: md_get_loop();
	$loops = md_loops();
	$post_type = str_replace( '_', '-', $loop['post_type'] );
	$style = $loop['style'];
	$target = $loop['style_target'];
	$category_box = $loop['loop_type'] === 'category_posts' && ! empty( $loop['by_category'] ) && $style === 'box';

	// When each category section is the box, its posts render Plain

	$loop_style = $category_box ? 'plain' : $style;

	$classes = array( 'loop', "loop-$post_type", 'loop-' . $loop['loop'], "{$loop_style}-style", "{$loop_style}-{$target}" );

	if ( $loop['columns'] > 1 || ( $loop['columns_mobile'] ?? 1 ) > 1 ) {
		$classes[] = 'columns';

		if ( $loop['columns'] > 2 )
			$classes[] = 'has-mobile-columns';

		$classes[] = ! empty( $loop['is_slim'] ) ? 'slim' : 'full';
	}
	else {
		$classes[] = 'row';
		$classes[] = ! empty( $loops[$loop['loop']]['is_slim'] ) ? 'slim' : 'full';
	}

	if ( ! empty( $loop['nested'] ) )
		$classes[] = 'nested';

	$classes = array_merge( $classes,
		(array) ( $loops[$loop['loop']]['classes'] ?? array() ),
		(array) ( $loop['classes'] ?? array() )
	);

	$classes = array_unique( apply_filters( 'md_filter_loop_classes', $classes ) );

	// Category wrapper classes

	$category_type = 'category-' . ( in_array( $loop['loop_type'], array( 'category_posts', 'post_type' ), true ) ? 'posts' : 'view' );
	$category_columns = (int) ( $loop['category_columns'] ?? 1 );
	$categories_classes = array( 'categories', $category_type, 'category-' . $loop['loop'], "{$style}-style" );

	$width = 'full';

	if ( $category_columns > 1 ) {
		$categories_classes[] = 'columns';
		$categories_classes[] = 'columns-' . $category_columns;

		if ( $category_columns >= 3 || ! empty( $loop['has_sidebar'] ) )
			$width = 'slim';
	}
	else
		$categories_classes[] = 'row';

	$categories_classes[] = $width;

	$categories_classes = array_unique( apply_filters( 'md_filter_category_loop_classes', $categories_classes ) );

	// Each category section

	$category_classes = array( 'entry' );

	if ( $loop['loop_type'] === 'category' )
		$category_classes[] = "{$style}-{$target}";
	elseif ( $category_box )
		$category_classes[] = 'box-group';

	if ( ! empty( $loop['rows'] ) )
		$category_classes[] = 'inner-row';

	return array(
		'loop' => join( ' ', $classes ),
		'categories' => join( ' ', $categories_classes ),
		'category' => join( ' ', $category_classes ),
		'scroll' => in_array( 'scroll', $classes, true )
	);
}

/**
 * Build per-item loop settings from page-level defaults.
 *
 * @since 6.0
 */

function md_loop_item( $loop = array(), $c = 1 ) {

	// Excerpt text, with defaults unless turned off

	if ( ! empty( $loop['excerpt_settings']['remove_text'] ) )
		$loop['read_more'] = '';
	elseif ( empty( $loop['read_more'] ) )
		$loop['read_more'] = __( 'Continue reading &rarr;', 'md' );

	$loop['excerpt_length'] = ( $loop['excerpt_length'] ?? 0 ) ?: 55;

	if ( ! empty( $loop['excerpt_settings']['remove_more'] ) )
		$loop['excerpt_more'] = '';
	elseif ( empty( $loop['excerpt_more'] ) )
		$loop['excerpt_more'] = '[...]';

	// Use the post's own media position when the loop doesn't set one

	if ( md_has_media( 'post', array( 'loop' => $loop ) ) && ! isset( $loop['featured_image'] ) ) {
		$media = md_get_media();
		$loop['featured_image'] = $media['position'];

		if ( ! empty( $media['image']['id'] ) )
			$loop['featured_image_id'] = $media['image']['id'];
	}
	else unset( $loop['featured_image_id'] );

	$loop['content'] = $loop['content'] ?? '';

	// The first X items use the Featured settings

	if ( ! empty( $loop['featured'] ) && $c <= $loop['featured'] )
		$loop = md_loop_featured( $loop );

	return $loop;
}

/**
 * One query per post type for a loop grouped by post type: the loop's own
 * query, else the term being viewed. The query's own post count wins over the
 * loop's Posts per page.
 *
 * @since 6.2.4
 */

function md_loop_type_queries( $loop ) {
	$queries = array();
	$query = $loop['query'] ?? array();
	$query = $query instanceof WP_Query ? $query->query : (array) $query;
	$term = get_queried_object();

	if ( ! $query && $term instanceof WP_Term )
		$query['tax_query'] = array( array(
			'taxonomy' => $term->taxonomy,
			'terms' => $term->term_id
		) );

	if ( empty( $query['posts_per_page'] ) )
		$query['posts_per_page'] = $loop['posts_per_page'] ?? get_option( 'posts_per_page' );

	$query['paged'] = 1;
	$query['ignore_sticky_posts'] = 1;

	foreach ( $loop['post_types'] as $post_type ) {
		$query['post_type'] = $post_type;
		$posts = new WP_Query( $query );

		if ( $posts->have_posts() )
			$queries[$post_type] = $posts;
	}

	return $queries;
}

/**
 * The loop settings a post uses when a loop mixes post types: the page's for its
 * own post type, else that post type's loop in one column, unless its template
 * sets inherit_columns to false.
 *
 * @since 6.2.4
 */

function md_post_type_loop( $loop ) {
	$post_type = md_get_post_type( get_the_ID() );
	$post_type = md_post_type_settings_parent( $post_type ) ?: $post_type;

	if ( $post_type !== $loop['post_type'] )
		$loop = md_get_loop( array(
			'post_type' => $post_type,
			'query' => array( 'post_type' => $post_type ),
			'loop_type' => 'post_listing',
			'inherit_layout' => array(
				'columns' => 1,
				'columns_mobile' => 1,
				'has_sidebar' => ! empty( $loop['has_sidebar'] )
			),
			'heading_offset' => $loop['heading_offset'] ?? 0,
			'nested' => true,
			'item_wrap' => true
		) );

	return $loop;
}

/**
 * Override portions of $loop when post is set to Featured.
 *
 * @since 6.0
 */

function md_loop_featured( $loop ) {
	$loop['is_featured'] = true;
	$featured = array(
		'featured_remove_byline' => 'remove_byline',
		'featured_content' => 'content',
		'featured_featured_image' => 'featured_image',
		'featured_featured_image_size' => 'featured_image_size',
		'featured_featured_image_mobile' => 'featured_image_mobile',
		'featured_image_ratio' => 'image_ratio',
		'featured_inherit' => 'inherit',
		'featured_excerpt_more' => 'excerpt_more',
		'featured_excerpt_length' => 'excerpt_length',
		'featured_read_more' => 'read_more',
		'featured_excerpt_settings' => 'excerpt_settings'
	);

	if ( empty( $loop['featured_featured_image_size'] ) )
		$loop['featured_image_size'] = 'full';

	// Each Featured setting that's set replaces its standard setting

	foreach ( $featured as $key => $loop_key ) {
		if ( empty( $loop[$key] ) )
			continue;

		$loop[$loop_key] = $loop[$key];
		unset( $loop[$key] );
	}

	if ( ! empty( $loop['featured_post_footer']['remove'] ) ) {
		$loop['post_footer']['remove'] = true;
		unset( $loop['featured_post_footer'] );
	}

	return $loop;
}

/**
 * Calculate classes to apply to post box.
 * Returns a string ($classes) to be used in post_class( $classes ) in template.
 *
 * @since 6.0
 */

function md_post_class( $loop = array(), $c = 1 ) {
	$classes = array( 'entry' );
	$cover = md_cover( 'post' );
	$loop = $loop ?: md_get_loop();
	$classes[] = ! empty( $loop['featured'] ) && isset( $loop['is_featured'] ) ? 'featured' : 'standard';

	if ( ! md_is_queried_post() ) {
		$classes[] = $c % 2 == 0 ? 'even' : 'odd';

		if ( is_sticky() )
			$classes[] = 'sticky';
	}

	// Image position classes, except for positions set beside the title

	$position = isset( $loop['featured_image'] ) ? md_loop_media_position( $loop ) : '';

	if ( $position && ! in_array( $position, array( 'remove', 'title_left', 'title_right', 'title_center' ), true ) )
		$classes = array_merge( $classes, md_get_image_position_classes( $position, array( 'mobile' => md_is_queried_post() ? md_post_meta( array( 'featured_media', 'mobile' ) ) : ( $loop['featured_image_mobile'] ?? '' ) ) ) );

	if ( ! md_is_queried_post() && ! empty( $loop['image_ratio'] ) )
		$classes[] = 'ratio-' . sanitize_html_class( $loop['image_ratio'] );

	if ( isset( $cover['position'] ) )
		$classes[] = 'has-cover';

	return join( ' ', $classes );
}

/**
 * Get a Loop heading's tag. A loop with heading_offset (a labeled Query Loop)
 * drops each heading that many levels, so an h2 becomes an h3.
 *
 * @since 6.0.3
 */

function md_loop_heading( $level, $loop = array() ) {
	$offset = (int) apply_filters( 'md_loop_heading_offset', (int) ( $loop['heading_offset'] ?? 0 ), $loop );

	return 'h' . min( 6, $level + $offset );
}

/**
 * Checks if the post content is enabled on page.
 *
 * @since 6.0
 */

function md_has_post_content() {
	if ( ( is_singular() || is_404() ) && md_value( array( 'key' => array( 'layout', 'content', 'the_content' ), 'page' => true ) ) )
		return false;

	return (bool) apply_filters( 'md_filter_has_the_content', true );
}

/**
 * Outputs the_content with option enhancements.
 *
 * @since 6.0
 */

function md_the_content( $loop ) {
	$has_text = get_the_content() || get_the_excerpt() || is_404();
	$has_media = md_has_media( 'post', array(
		'loop' => $loop,
		'show_image' => array( 'left', 'right', 'center' )
	) );

	if ( $loop['content'] === 'hide' || ( ! $has_text && ! $has_media ) )
		return;

	$has_wrap = ! isset( $loop['is_slim'] );
	$has_builder = isset( $loop['has_builder'] );
	$id = md_is_queried_post() ? ' id="the_content"' : '';
	$has_excerpt = ( empty( $loop['content'] ) || $loop['content'] == 'excerpt' ) && get_the_excerpt();
	$show_full_content = $loop['content'] == 'full' || ( empty( $loop['query'] ) && ( is_singular() || is_404() ) && ( in_the_loop() || isset( $loop['in_loop'] ) ) );

	include md_template( 'features', 'loop/the-content', true );
}

/**
 * Outputs the WordPress excerpt with read more and
 * length enhancements.
 *
 * @since 6.0
 */

function md_excerpt( $loop ) {
	$excerpt = wp_trim_words( get_the_excerpt(), $loop['excerpt_length'], $loop['excerpt_more'] );

	return ( $excerpt !== '' ? "<p class=\"excerpt\">$excerpt</p>\n" : '' ).
		( empty( $loop['excerpt_settings']['remove_text'] ) ?
			'<p class="read-more"><a href="' . get_permalink() . '" class="more-link">' . wp_kses_post( $loop['read_more'] ) . '</a></p>'
		: '' );
}

/**
 * Hook custom content after Loop Item X.
 *
 * @since 5.1
 */

function md_hook_x_loop( $loop, $c ) {
	if ( ! empty( $loop['cta_x_loop'] ) && $c == $loop['cta_x_loop'] && $loop['paged'] == 1 )
		do_action( 'md_hook_x_loop', $loop );
}

/**
 * Create pagination for use on home and archives pages.
 *
 * @since 4.0
 */

function md_pagination( $loop = array() ) {
	if ( ! empty( $loop['no_pagination'] ) )
		return;

	$loop = $loop ?: md_get_loop();
	$query = ( $loop['query'] ?? null ) instanceof WP_Query ? $loop['query'] : null;

	// Singles only paginate their own queries; array queries never borrow the main query's pages

	if ( ! $query && ( is_singular() || ( isset( $loop['query'] ) && ! isset( $loop['by_category'] ) ) ) )
		return;

	$big = 999999999;
	$type = $loop['pagination_type'] ?? md_value( array( 'key' => array( 'loop', 'pagination' ), 'page' => true ) );
	$classes = $type == 'prev_next' ? 'prev-next' : 'numbers';

	// Count pages from categories, the loop's own query, or the main query

	if ( isset( $loop['by_category'] ) ) {
		$per_page = (int) ( $loop['category_per_page'] ?? 0 );
		$total = $per_page > 0 ? ceil( md_category_loop_count( $loop ) / $per_page ) : 1;
	}
	elseif ( $query )
		$total = $query->max_num_pages;
	else {
		global $wp_query;
		$total = $wp_query->max_num_pages;
	}

	if ( $total <= 1 )
		return;

	$page = $query ? max( 1, (int) $query->get( 'paged' ) ) : max( 1, get_query_var( 'paged' ) );
	$page_arg = ! empty( $loop['pagination_arg'] ) ? sanitize_key( $loop['pagination_arg'] ) : '';

	include md_template( 'features', 'loop/pagination', true );
}

/**
 * Get a list of Sticky posts by post type.
 *
 * @since 6.0
 */

function md_get_sticky( $post_type = null ) {
	$post_type = $post_type ?: get_post_type();
	$sticky = array();

	foreach ( get_option( 'sticky_posts', array() ) as $id )
		if ( $post_type === get_post_type( $id ) )
			$sticky[] = $id;

	return $sticky;
}

/**
 * Build a date archive URL that retains the active content context.
 *
 * @since 6.0
 */

function md_get_date_archive_link( $year, $month = 0, $day = 0, $args = array() ) {
	$args = wp_parse_args( $args, array(
		'post_type' => '',
		'taxonomy' => '',
		'term' => ''
	) );
	$url = $day ? get_day_link( $year, $month, $day ) : ( $month ? get_month_link( $year, $month ) : get_year_link( $year ) );
	$query_args = array();
	$post_type = $args['post_type'] ?: get_query_var( 'post_type' ) ?: md_get_post_type();

	// Posts use plain date links; other post types add their own

	if ( $post_type && $post_type !== 'post' )
		$query_args['post_type'] = $post_type;

	// On a term archive, keep the date link inside that term

	if ( ! $args['taxonomy'] && ( is_category() || is_tag() || is_tax() ) ) {
		$term = get_queried_object();
		$args['taxonomy'] = $term->taxonomy;
		$args['term'] = $term->slug;
	}

	$taxonomy = $args['term'] ? get_taxonomy( $args['taxonomy'] ) : false;

	if ( $taxonomy && $taxonomy->query_var )
		$query_args[$taxonomy->query_var] = $args['term'];

	return $query_args ? add_query_arg( $query_args, $url ) : $url;
}

/**
 * Build the month key and label used to section a date-based Loop.
 *
 * @since 6.0
 */

function md_get_loop_date( $post = null, $args = array() ) {
	$timestamp = get_post_time( 'U', true, $post );

	if ( ! $timestamp )
		return array();

	$year = absint( wp_date( 'Y', $timestamp ) );
	$month = absint( wp_date( 'n', $timestamp ) );
	$url = md_get_date_archive_link( $year, $month, 0, $args );

	// Don't link a month heading to the month archive already being viewed

	if ( is_month() && absint( get_query_var( 'year' ) ) === $year && absint( get_query_var( 'monthnum' ) ) === $month )
		$url = '';

	return apply_filters( 'md_filter_loop_date', array(
		'month' => wp_date( 'Y-m', $timestamp ),
		'label' => wp_date( 'F Y', $timestamp ),
		'url' => $url
	), $post, $args );
}
