<?php
/**
 * Create the admin page for the drag and drop Byline
 * builder that is available across various settings screens.
 *
 * @since 6.0
 */

class md_byline extends md_api {

	/**
	 * Register the core Byline builder items.
	 *
	 * @since 6.0
	 */

	public function actions() {
		add_filter( 'md_byline', array( $this, 'byline_items' ) );
	}

	/**
	 * A list of elements that can be added to Byline areas.
	 *
	 * @since 6.0
	 */

	public function byline_items( $items = array() ) {
		return array_merge( $items, array(
			'author' => array(
				'title' => __( 'Author', 'md' ),
				'hide_title' => false,
				'color' => '#a424ec',
				'icon' => 'admin-users',
				'admin_callback' => array( $this, 'author' )
			),
			'date' => array(
				'title' => __( 'Date', 'md' ),
				'hide_title' => false,
				'color' => '#d44c3c',
				'icon' => 'calendar',
				'admin_callback' => array( $this, 'date' )
			),
			'comments' => array(
				'title' => __( 'Comments', 'md' ),
				'hide_title' => false,
				'color' => '#ff6000',
				'icon' => 'admin-comments',
				'admin_callback' => array( $this, 'comments' )
			),
			'category' => array(
				'title' => __( 'Category', 'md' ),
				'hide_title' => false,
				'color' => '#7d695c',
				'icon' => 'category',
				'fields' => array(
					'style' => array(
						'type' => 'select',
						'label' => __( 'Style', 'md' ),
						'options' => array( 'icon', 'tag' )
					),
					'limit' => array(
						'type' => 'number',
						'label' => __( 'Archive tag limit', 'md' ),
						'min' => 0,
						'step' => 1
					)
				),
				'admin_callback' => array( $this, 'category' )
			),
			'post_type' => array(
				'title' => __( 'Post Type', 'md' ),
				'hide_title' => false,
				'color' => '#0f766e',
				'icon' => 'admin-post'
			),
			'badge' => array(
				'title' => __( 'Badge', 'md' ),
				'hide_title' => false,
				'color' => '#1eb54b',
				'icon' => 'warning',
				'admin_callback' => array( $this, 'badge' )
			),
			'edit' => array(
				'title' => __( 'Edit', 'md' ),
				'hide_title' => false,
				'color' => '#2772af',
				'icon' => 'edit'
			)
		) );
	}

	/**
	 * Create admin page and terms fields.
	 *
	 * @since 5.0
	 */

	public function register() {
		$this->name = __( 'Byline', 'md' );

		$fields = $this->fields();

		return array(
			'admin_page' => array(
				'name' => $this->name,
				'group' => 'page_settings',
				'position' => 15,
				'fields' => $fields
			),
			'meta_box' => array(
				'name' => $this->name,
				'edit_post' => true,
				'child_of' => 'page_settings',
				'fields' => $fields
			),
			'term' => array(
				'name' => $this->name,
				'group' => 'page_settings',
				'fields' => $fields
			)
		);
	}

	/**
	 * Register known custom fields data to save.
	 *
	 * @since 6.0
	 */

	public function fields() {
		$fields = array(
			'builder_type' => array(
				'type' => 'text',
				'options' => array_keys( md_byline_items() )
			),
			'builder_area' => array(
				'type' => 'text',
				'options' => array( 'archives', 'single' )
			),
			'name' => array( 'type' => 'text' ),
			'title' => array( 'type' => 'text' ),
			'position' => array(
				'type' => 'select',
				'options' => array( 'entry_top', 'before_title', 'inside_title', 'after_title', 'byline_aside', 'before_content', 'after_content', 'entry_footer' )
			),
			'settings' => array(
				'type' => 'checkbox',
				'options' => array( 'label', 'avatar', 'first_name', 'hide', 'relative', 'first', 'alt' )
			),
			'time' => array(
				'type' => 'number',
				'label' => __( 'New duration', 'md' )
			),
			'image_size' => array(
				'type' => 'number',
				'label' => __( 'Avatar size', 'md' )
			),
			'stack' => array(
				'type' => 'checkbox',
				'options' => array( 'author' )
			),
			'term' => array(
				'type' => 'select',
				'label' => __( 'Taxonomy', 'md' ),
				'options' => array_merge( array( 'all' ), array_values( get_taxonomies() ) )
			)
		);

		// Items can share a field: their options combine, so one item can't
		// narrow what another item's checkboxes or selects may save

		foreach ( md_byline_items() as $byline_id => $byline_fields )
			foreach ( $byline_fields['fields'] ?? array() as $key => $field ) {
				if ( isset( $fields[$key]['options'], $field['options'] ) && ( $fields[$key]['type'] ?? '' ) === ( $field['type'] ?? '' ) )
					$fields[$key]['options'] = array_values( array_unique( array_merge( $fields[$key]['options'], $field['options'] ) ) );
				else
					$fields[$key] = $field;
			}

		return array(
			'builder' => array(
				'type' => 'builder',
				'preserve_empty' => true,
				'fields' => $fields
			)
		);
	}

	/**
	 * Load HTML template for settings fields.
	 *
	 * @since 6.0
	 */

	public function admin_fields() {
		$active_tab = $description = '';
		$tabs = $areas = array();
		$screen = $this->_get_screen;
		$post_type = $this->fields->screen_post_type( true );

		if ( $screen['is_taxonomy'] || $screen['is_term'] ) {
			$active_tab = 'archives';
			$description = __( 'Replaces the post type\'s bylines on this taxonomy\'s archive pages.', 'md' );
			$tabs = array(
				'archives' => __( 'Archives', 'md' )
			);
			$areas = array(
				'archives' => array(
					'title' => __( 'Archives', 'md' ),
					'description' => __( 'Byline items shown in post listing loops.', 'md' ),
					'tab' => 'archives'
				)
			);
		}
		elseif ( $screen['is_admin'] && $post_type === 'author' ) {
			$active_tab = 'archives';
			$description = __( 'Add byline items to the posts on author pages.', 'md' );
			$tabs = array(
				'archives' => __( 'Author Loop', 'md' )
			);
			$areas = array(
				'archives' => array(
					'title' => __( 'Author Loop', 'md' ),
					'description' => __( 'Byline items shown on the primary author loop.', 'md' ),
					'tab' => 'archives'
				)
			);
		}
		elseif ( $screen['is_post'] ) {
			$active_tab = 'single';
			$description = __( 'Replaces the post type\'s Single byline on this post. Leave empty to keep it.', 'md' );
			$tabs = array(
				'single' => __( 'Single', 'md' )
			);
			$areas = array(
				'single' => array(
					'title' => __( 'Single', 'md' ),
					'description' => __( 'Shown on this post.', 'md' ),
					'tab' => 'single'
				)
			);
		}
		elseif ( $screen['is_admin'] ) {
			$active_tab = 'archives';
			$description = __( 'Add byline items to post listings and single posts.', 'md' );
			$tabs = array(
				'archives' => __( 'Archives', 'md' ),
				'single' => __( 'Single', 'md' )
			);
			$areas = array(
				'archives' => array(
					'title' => __( 'Archives', 'md' ),
					'description' => __( 'Byline items shown in post listing loops.', 'md' ),
					'tab' => 'archives'
				),
				'single' => array(
					'title' => __( 'Single', 'md' ),
					'description' => __( 'Byline items shown on single post pages.', 'md' ),
					'tab' => 'single'
				)
			);
		}

		// A post's Byline is a tab of its Page Settings; elsewhere it's a box of its own

		if ( $screen['is_post'] )
			echo '<div class="md-' . esc_attr( $this->_clean_id ) . ' md-tab-content">';
		else
			echo
				'<div class="md-widget md-toggle mb-single">'.
				'<h3 class="md-widget-title"><span>' . __( 'Byline', 'md' ) . '<span class="md-widget-description">' . __( 'Author, date and other post details', 'md' ) . '</span></span></h3>';

		$this->fields->field( 'builder', array(
			'populate' => ! $screen['is_term'] && ! $screen['is_post'] && ! $screen['is_taxonomy'],
			'defaults' => md_get_post_type_builder( 'byline', $post_type ),
			'title' => __( 'Edit Byline', 'md' ),
			'description' => $description,
			'wrap_classes' => $screen['is_post'] ? 'md-tabs' : 'md-widget-item md-tabs',
			'active_tab' => $active_tab,
			'tabs' => $tabs,
			'areas' => $areas,
			'elements' => $this->elements( $post_type )
		) );

		echo '</div>';
	}

	/**
	 * Byline items for the builder, each rendered through item_fields().
	 *
	 * @since 6.1
	 */

	private function elements( $post_type ) {
		$elements = md_byline_items( $post_type );

		foreach ( $elements as $id => $element )
			$elements[$id]['admin_callback'] = array( $this, 'item_fields' );

		return $elements;
	}

	/**
	 * Render every item's Position, then the item's own controls, then the
	 * option to show it under the author's name.
	 *
	 * @since 6.1
	 */

	public function item_fields( $group, $type, $fields, $row = array() ) {
		$items = md_byline_items();
		$callback = $items[$type]['admin_callback'] ?? null;
		$byline_args = array( 'position' => md_byline_position( $type, $items ) );

		$fields->byline_fields( $group, $byline_args );

		if ( is_callable( $callback ) )
			call_user_func( $callback, $group, $type, $fields, $row );

		if ( $type !== 'author' )
			$fields->field( array( 'builder', $group, 'stack' ), array(
				'type' => 'checkbox',
				'options' => array(
					'author' => __( 'Show under author name', 'md' )
				)
			) );
	}

	/**
	 * Badge fields.
	 *
	 * @since 6.0
	 */

	public function badge( $group ) {
		$this->fields->field( array( 'builder', $group, 'time' ), array(
			'placeholder' => 7,
			'unit' => __( 'days', 'md' )
		) );
	}

	/**
	 * Post date fields.
	 *
	 * @since 6.0
	 */

	public function date( $group, $type, $fields, $row ) {
		$this->fields->field( array( 'builder', $group, 'settings' ), array(
			'default' => $row['settings'] ?? array(),
			'label' => __( 'Settings', 'md' ),
			'wrap_classes' => 'mb-third',
			'options' => array(
				'label' => __( 'Show label', 'md' ),
				'relative' => __( 'Show relative date', 'md' ),
				'alt' => __( 'Show as <strong>Last Updated</strong> date', 'md' ),
				'hide' => __( 'Hide <strong>Last Updated</strong> if date is unchanged', 'md' )
			)
		) );
	}

	/**
	 * Author fields.
	 *
	 * @since 6.0
	 */

	public function author( $group ) {
		$this->fields->field( array( 'builder', $group, 'settings' ), array(
			'label' => __( 'Settings', 'md' ),
			'description' => __( 'In a Timeline, an avatar at Entry Top takes the place of the entry&rsquo;s dot.', 'md' ),
			'wrap_classes' => 'mb-third',
			'options' => array(
				'label' => __( 'Hide label', 'md' ),
				'avatar' => __( 'Show avatar', 'md' ),
				'first_name' => __( 'Show author first name', 'md' )
			)
		) );

		$this->fields->field( array( 'builder', $group, 'image_size' ), array(
			'unit' => 'px',
			'placeholder' => 30
		) );
	}

	/**
	 * Comments fields.
	 *
	 * @since 6.0
	 */

	public function comments( $group ) {
		$this->fields->field( array( 'builder', $group, 'settings' ), array(
			'label' => __( 'Settings', 'md' ),
			'wrap_classes' => 'mb-third',
			'options' => array(
				'label' => __( 'Show label', 'md' ),
				'hide' => __( 'Hide if zero comments', 'md' )
			)
		) );

		$this->fields->field( array( 'builder', $group, 'title' ), array(
			'label' => __( 'Zero comments label', 'md' ),
			'style' => 'width: 30%',
			'wrap_classes' => 'mb-single'
		) );

		echo
			'<p><b>Available tokens for use in comment labels:</b></p>'.
			'<p class="description"><code>{count}</code> the number of comments</p>'.
			'<p class="description"><code>{label}</code> the singular or plural label of <i>comment(s)</i></p>'.
			'<p class="description"><code>{comments}</code> the full default comments text string</p>';
	}

	/**
	 * Category fields.
	 *
	 * @since 6.0
	 */

	public function category( $group, $type, $fields, $row ) {
		$style = $row['style'] ?? '';

		if ( is_array( $style ) )
			$style = ! empty( $style['tag'] ) ? 'tag' : '';

		$terms = get_object_taxonomies( $this->fields->screen_post_type() );

		$options = array();

		foreach ( $terms as $order => $term )
			$options[$term] = ucwords( str_replace( '_', ' ', $term ) );

		$options['all'] = __( 'Show all', 'md' );

		$this->fields->field( array( 'builder', $group, 'term' ), array(
			'default' => $row['term'] ?? '',
			'empty_label' => __( 'Use default category', 'md' ),
			'wrap_classes' => 'mb-third',
			'options' => $options
		) );

		$this->fields->field( array( 'builder', $group, 'limit' ), array(
			'description' => __( 'Defaults to 3. Enter 0 to show all tags on archives.', 'md' ),
			'placeholder' => 3,
			'wrap_classes' => 'mb-third'
		) );

		$this->fields->field( array( 'builder', $group, 'settings' ), array(
			'label' => __( 'Only show', 'md' ),
			'wrap_classes' => 'mb-third',
			'options' => array(
				'first' => __( 'Only show first category', 'md' )
			)
		) );

		$this->fields->field( array( 'builder', $group, 'style' ), array(
			'default' => $style,
			'wrap_classes' => 'mb-third',
			'empty_label' => __( 'Show links', 'md' ),
			'options' => array(
				'icon' => __( 'Show with icon', 'md' ),
				'tag' => __( 'Show as tags', 'md' )
			)
		) );
	}

}

new md_byline;
