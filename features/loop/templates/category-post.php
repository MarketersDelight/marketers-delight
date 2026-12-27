<?php

// Heading level: h2, or lower inside a labeled Query Loop

$h = md_loop_heading( 2, $loop );
$h_class = $h !== 'h2' ? ' h2' : '';

// The category's icon, color and description

$category_identity = md_category_identity( $category );
$category_style = $category_identity['color'] ? md_style( array( 'vars' => array( 'md-category-color' => $category_identity['color'], 'md-category-text' => $category_identity['text'] ) ) ) : '';
$category_description = term_description( $category->term_id );

// Archive Meta items, grouped by their position around the title

$meta = apply_filters( 'md_title_archive_meta', array(), 'category_entry', $category, $loop['post_type'] ?? '' );
$has_inside_entry = ! empty( $meta['inside_title'] );
$has_aside_entry = ! empty( $meta['byline_aside'] );

// Show the more link only when the category has more posts than are listed

$listed_types = ! empty( $loop['post_types'] ) ? $loop['post_types'] : array( $post_type );
$is_full = isset( $posts ) && $posts->query_vars['posts_per_page'] > 0 && $posts->post_count >= $posts->query_vars['posts_per_page'];
$term_count = $is_full ? md_term_post_count( $category, $listed_types ) : 0;
$has_more = $is_full && $term_count > $posts->post_count;

// The link sits beside the title in columns, otherwise after the posts

$scroll = ! empty( $loop['scroll'] );
$more_in_title = $has_more && $loop['columns'] > 1 && ! $scroll;

// Link text and URL, narrowed to one post type when the category is shared

$more_label = sprintf( __( 'All %1$s in %2$s', 'md' ), number_format_i18n( $term_count ), $category->name );
$more_url = get_term_link( $category->term_id );

if ( count( $listed_types ) === 1 && md_is_shared_taxonomy( $category->taxonomy ) )
	$more_url = add_query_arg( 'post_type', $post_type, $more_url );

$more = $more_in_title ? '<div class="category-more byline"><a href="' . esc_url( $more_url ) . '">' . esc_html( $more_label ) . ' &rarr;</a></div>' : '';

?>

<section id="<?php echo esc_attr( $category->slug ); ?>" class="<?php echo esc_attr( $loop['category_classes'] ); ?>">

	<div class="category-title category-title-wrap fl items-start"<?php echo $category_style; ?>>

		<?php if ( $category_identity['icon'] ) : ?>
			<a href="<?php echo esc_url( get_term_link( $category->term_id ) ); ?>" class="category-title-icon square-icon mid" aria-hidden="true" tabindex="-1"><?php echo md_icon( $category_identity['icon'] ); ?></a>
		<?php endif; ?>

		<div class="entry-title grow<?php echo $has_aside_entry ? ' has-aside' : ''; ?>">

			<?php if ( $has_aside_entry ) : ?>
				<div class="title-main">
			<?php endif; ?>

			<?php echo $meta['before_title'] ?? ''; ?>

			<?php if ( $has_inside_entry ) : ?>
				<div class="title-inline">
			<?php endif; ?>

			<<?php echo $h; ?> class="title<?php echo $h_class; ?>">
				<a href="<?php echo get_term_link( $category->term_id ); ?>"><?php echo esc_html( $category->name ); ?></a>
			</<?php echo $h; ?>>

			<?php if ( $has_inside_entry ) :  // ends .title-inline ?>

				<?php echo $meta['inside_title']; ?>

				</div>

			<?php endif; ?>

			<?php echo $meta['before_description'] ?? ''; ?>

			<?php echo $meta['after_title'] ?? ''; ?>

			<?php if ( $has_aside_entry ) : // ends .title-main ?>

				</div>

				<div class="title-aside">
					<?php echo $meta['byline_aside'] . $more; ?>
				</div>

			<?php endif; ?>

		</div>

		<?php echo ! $has_aside_entry ? $more : ''; ?>

	</div>

	<?php if ( $category_description && empty( $loop['category']['hide_description'] ) ) : ?>

	<div class="description">
		<?php echo wpautop( $category_description ); ?>
	</div>

	<?php endif; ?>

	<?php if ( isset( $posts ) ) : // Show subcategories on "list posts by category" view
		if ( $show_subcategory ) {
			$term = $category;
			include md_template( 'features', 'loop/subcategory', true );
		}
	?>

	<?php md_loop_scroller_open( $loop ); ?>

	<div class="<?php echo esc_attr( $loop_classes ); ?>"<?php echo $loop_columns_style; ?>>

		<?php while ( $posts->have_posts() ) {
			$posts->the_post();

			include md_template( 'features', 'loop/the-post', true );
		} ?>

		<?php if ( $has_more && ! $more_in_title ) : ?>

		<div class="category-more item byline<?php echo $scroll ? '' : ' mt-half'; ?>">
			<a href="<?php echo esc_url( $more_url ); ?>" class="clickable"><?php echo esc_html( $more_label ); ?> &rarr;</a>
		</div>

		<?php endif; ?>

	</div>

	<?php md_loop_scroller_close( $loop ); ?>

	<?php else : // Show listing of subcategories
		$term = $category;
		include md_template( 'features', 'loop/subcategory', true );

	endif; ?>

</section>
