<?php
/**
 * Tests md_api::loop_query_vars() (api/api.php:430-~460) — the main-archive-query
 * path of the Loop inheritance cascade (global default -> post type -> taxonomy
 * -> term), invoked directly via reflection since it's protected. Only
 * posts_per_page/order/orderby, archive-scoped exclusions and date grouping flow through this function;
 * the wider Loop field set is covered by GetLoopTest instead.
 *
 * Plain, unconditional cascade -- no render-mode gating. A taxonomy tab left
 * blank always inherits the post-type tier's resolved value, regardless of
 * loop_type or whether the term has children (that used to be gated by an
 * escape hatch; removed as a bug fix, see FINDINGS.md).
 *
 * @since 6.0
 */

class LoopQueryVarsTest extends MD_InheritanceTestCase {

	private function query_vars( $taxonomy = '', $term_id = 0 ) {
		$api = $this->make_api( 'post', 'category' );
		$wp = new stdClass;
		$wp->query_vars = array();

		$this->call( $api, 'loop_query_vars', array( $wp, $taxonomy, $term_id ) );

		return $wp->query_vars;
	}

	// With nothing set anywhere, posts_per_page falls all the way back to the
	// global "posts_per_page" WP option; order/orderby are left unset since
	// their $default is null.

	public function test_all_tiers_unset_uses_global_wp_option_default() {
		md_test_set_option( 'posts_per_page', 8 );

		$vars = $this->query_vars();

		$this->assertSame( 8, $vars['posts_per_page'] );
		$this->assertArrayNotHasKey( 'order', $vars );
	}

	// Post-type tier alone wins when no taxonomy/term context is present.

	public function test_post_type_tier_wins_with_no_taxonomy_or_term() {
		md_test_set_option( 'marketers_delight', array( 'post' => array( 'loop' => array( 'posts_per_page' => 6 ) ) ) );

		$vars = $this->query_vars();

		$this->assertSame( 6, $vars['posts_per_page'] );
	}

	// -1 is WordPress's "show all", not 1 post.

	public function test_negative_one_posts_per_page_means_show_all() {
		md_test_set_option( 'marketers_delight', array( 'post' => array( 'loop' => array( 'posts_per_page' => -1 ) ) ) );

		$this->assertSame( -1, $this->query_vars()['posts_per_page'] );
	}

	// A second instance on the same post type must not drop what the first
	// excluded, ex: sticky posts it's about to prepend.

	public function test_excluded_posts_add_to_earlier_exclusions() {
		md_test_set_option( 'marketers_delight', array( 'post' => array( 'loop' => array( 'exclude_posts' => '7,8' ) ) ) );
		$wp = new stdClass;
		$wp->query_vars = array( 'post__not_in' => array( 8, 9 ) );

		$this->call( $this->make_api( 'post', 'category' ), 'loop_query_vars', array( $wp ) );

		$this->assertSame( array( 8, 9, 7 ), $wp->query_vars['post__not_in'] );
	}

	// An explicit taxonomy-tier override wins over the post-type tier.

	public function test_explicit_taxonomy_tier_value_overrides_post_type_tier() {
		md_test_set_option( 'marketers_delight', array( 'post' => array(
			'loop' => array( 'posts_per_page' => 6 ),
			'category' => array( 'loop' => array( 'posts_per_page' => 9 ) )
		) ) );

		$vars = $this->query_vars( 'category' );

		$this->assertSame( 9, $vars['posts_per_page'] );
	}

	// A blank taxonomy tab inherits the post-type tier's value -- the bug fix:
	// this used to require a specific loop_type + child-term combination to
	// happen at all; now it's the plain, unconditional cascade.

	public function test_unset_taxonomy_tier_inherits_post_type_value() {
		md_test_set_option( 'marketers_delight', array( 'post' => array( 'loop' => array( 'posts_per_page' => 6 ) ) ) );

		$vars = $this->query_vars( 'category' );

		$this->assertSame( 6, $vars['posts_per_page'] );
	}

	// Term meta wins over every option-table tier when present.

	public function test_term_meta_wins_over_all_option_tiers() {
		md_test_set_option( 'marketers_delight', array( 'post' => array(
			'loop' => array( 'posts_per_page' => 6 ),
			'category' => array( 'loop' => array( 'posts_per_page' => 9 ) )
		) ) );
		md_test_set_term_meta( 42, array( 'loop' => array( 'posts_per_page' => 3 ) ) );

		$vars = $this->query_vars( 'category', 42 );

		$this->assertSame( 3, $vars['posts_per_page'] );
	}

	// A term with no term-meta override falls all the way back through
	// taxonomy -> post type, proving the full 4-tier chain threads correctly,
	// regardless of loop_type or child-term state (no gating anywhere now).

	public function test_term_falls_through_full_chain_when_unset() {
		md_test_set_option( 'marketers_delight', array( 'post' => array(
			'loop' => array( 'loop_type' => 'category', 'posts_per_page' => 6 )
		) ) );
		md_test_set_term_children( 42, 'category', array() );

		$vars = $this->query_vars( 'category', 42 );

		$this->assertSame( 6, $vars['posts_per_page'] );
	}

	public function test_term_falls_through_regardless_of_children_or_loop_type() {
		md_test_set_option( 'marketers_delight', array( 'post' => array(
			'loop' => array( 'loop_type' => 'post_listing', 'posts_per_page' => 6 )
		) ) );
		md_test_set_term_children( 42, 'category', array( 43 ) );

		$vars = $this->query_vars( 'category', 42 );

		$this->assertSame( 6, $vars['posts_per_page'] );
	}

	public function test_month_loop_type_forces_date_order_and_ignores_stickies() {
		md_test_set_option( 'marketers_delight', array( 'post' => array(
			'loop' => array(
				'orderby' => 'rand',
				'loop_type' => 'month'
			)
		) ) );

		$vars = $this->query_vars();

		$this->assertSame( 'date', $vars['orderby'] );
		$this->assertSame( 1, $vars['ignore_sticky_posts'] );
	}

	public function test_taxonomy_month_loop_type_inherits_from_the_post_type() {
		md_test_set_option( 'marketers_delight', array( 'post' => array(
			'loop' => array( 'loop_type' => 'month' )
		) ) );

		$vars = $this->query_vars( 'category' );

		$this->assertSame( 'date', $vars['orderby'] );
		$this->assertSame( 1, $vars['ignore_sticky_posts'] );
	}

	public function test_excluded_post_ids_are_parsed_into_post_not_in() {
		md_test_set_option( 'marketers_delight', array( 'post' => array(
			'loop' => array( 'exclude_posts' => '12, 48,, abc, 7' )
		) ) );

		$vars = $this->query_vars();

		$this->assertSame( array( 12, 48, 7 ), $vars['post__not_in'] );
	}

	public function test_no_excluded_posts_leaves_post_not_in_unset() {
		$vars = $this->query_vars();

		$this->assertArrayNotHasKey( 'post__not_in', $vars );
	}

	public function test_taxonomy_archive_does_not_inherit_post_type_excluded_posts() {
		md_test_set_option( 'marketers_delight', array( 'post' => array(
			'loop' => array( 'exclude_posts' => '12' )
		) ) );

		$vars = $this->query_vars( 'category' );

		$this->assertArrayNotHasKey( 'post__not_in', $vars );
	}

	public function test_taxonomy_excluded_posts_apply_and_inherit_to_terms() {
		md_test_set_option( 'marketers_delight', array( 'post' => array(
			'category' => array( 'loop' => array( 'exclude_posts' => '24' ) )
		) ) );

		$vars = $this->query_vars( 'category' );
		$this->assertSame( array( 24 ), $vars['post__not_in'] );

		$vars = $this->query_vars( 'category', 42 );
		$this->assertSame( array( 24 ), $vars['post__not_in'] );
	}

	public function test_taxonomy_archive_does_not_inherit_post_type_excluded_terms() {
		md_test_set_term( 3, 'category', 'News' );
		md_test_set_option( 'marketers_delight', array( 'post' => array(
			'loop' => array( 'exclude_terms' => '3' )
		) ) );

		$vars = $this->query_vars( 'category' );

		$this->assertArrayNotHasKey( 'tax_query', $vars );
	}

	public function test_taxonomy_excluded_terms_apply_and_inherit_to_terms() {
		md_test_set_term( 5, 'post_tag', 'Old' );
		md_test_set_option( 'marketers_delight', array( 'post' => array(
			'category' => array( 'loop' => array( 'exclude_terms' => '5' ) )
		) ) );

		$vars = $this->query_vars( 'category' );
		$this->assertSame( array( array(
			'taxonomy' => 'post_tag',
			'terms' => array( 5 ),
			'operator' => 'NOT IN'
		) ), $vars['tax_query'] );

		$vars = $this->query_vars( 'category', 42 );
		$this->assertSame( array( array(
			'taxonomy' => 'post_tag',
			'terms' => array( 5 ),
			'operator' => 'NOT IN'
		) ), $vars['tax_query'] );
	}

	public function test_term_excluded_posts_override_taxonomy_excluded_posts() {
		md_test_set_option( 'marketers_delight', array( 'post' => array(
			'loop' => array( 'exclude_posts' => '12' ),
			'category' => array( 'loop' => array( 'exclude_posts' => '24' ) )
		) ) );
		md_test_set_term_meta( 42, array( 'loop' => array( 'exclude_posts' => '99' ) ) );

		$vars = $this->query_vars( 'category', 42 );

		$this->assertSame( array( 99 ), $vars['post__not_in'] );
	}

	public function test_excluded_terms_become_not_in_tax_queries_per_taxonomy() {
		md_test_set_term( 3, 'category', 'News' );
		md_test_set_term( 5, 'category', 'Updates' );
		md_test_set_term( 17, 'post_tag', 'Old' );
		md_test_set_option( 'marketers_delight', array( 'post' => array(
			'loop' => array( 'exclude_terms' => '3, 17, 5, 999' )
		) ) );

		$vars = $this->query_vars();

		$this->assertSame( array(
			array( 'taxonomy' => 'category', 'terms' => array( 3, 5 ), 'operator' => 'NOT IN' ),
			array( 'taxonomy' => 'post_tag', 'terms' => array( 17 ), 'operator' => 'NOT IN' )
		), $vars['tax_query'] );
	}

	// The Latest post in the page title is left out of the list, but not the feed.

	private function skip_latest( $is_feed ) {
		$GLOBALS['__test_filters']['md_filter_loop_skip_latest'] = 12;
		$wp = new class {
			public $is_feed = false;
			public $vars = array( 'post__not_in' => array( 8 ) );

			public function is_feed() {
				return $this->is_feed;
			}

			public function get( $key ) {
				return $this->vars[$key] ?? '';
			}

			public function set( $key, $value ) {
				$this->vars[$key] = $value;
			}
		};
		$wp->is_feed = $is_feed;

		$this->call( $this->make_api( 'post', 'category' ), 'loop_skip_latest', array( $wp ) );

		return $wp->vars['post__not_in'];
	}

	public function test_latest_post_in_title_is_left_out_of_the_list() {
		$this->assertSame( array( 8, 12 ), $this->skip_latest( false ) );
	}

	public function test_latest_post_in_title_stays_in_the_feed() {
		$this->assertSame( array( 8 ), $this->skip_latest( true ) );
	}

}
