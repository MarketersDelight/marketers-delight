<?php
/**
 * Tests md_styles (api/styles/styles.php): reading style packages from md-styles
 * folders, refusing ones that can't be used, and trimming their values to Design.
 *
 * @since 6.3
 */

require_once dirname( __DIR__ ) . '/api/save/widgets.php';
require_once dirname( __DIR__ ) . '/api/save/settings-file.php';

if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url ) {
		return $url;
	}
}

if ( ! function_exists( 'add_option' ) ) {
	function add_option( $key, $value = '', $deprecated = '', $autoload = null ) {
		if ( ! array_key_exists( $key, $GLOBALS['__test_options'] ) ) {
			$GLOBALS['__test_options'][$key] = $value;
			$GLOBALS['__test_autoload'][$key] = $autoload;
		}

		return true;
	}
}

if ( ! defined( 'MD_URL' ) )
	define( 'MD_URL', 'https://example.test/wp-content/themes/marketers-delight/' );

if ( ! function_exists( 'has_filter' ) ) {
	function has_filter( $tag, $callback = false ) {
		return false;
	}
}

if ( ! function_exists( 'add_query_arg' ) ) {
	function add_query_arg( $key, $value, $url ) {
		return $url . ( strpos( $url, '?' ) === false ? '?' : '&' ) . $key . '=' . $value;
	}
}

if ( ! function_exists( 'content_url' ) ) {
	function content_url( $path = '' ) {
		return 'https://example.test/wp-content' . ( $path ? '/' . $path : '' );
	}
}

if ( ! function_exists( 'wp_make_link_relative' ) ) {
	function wp_make_link_relative( $link ) {
		return preg_replace( '|^(https?:)?//[^/]+(/?.*)|i', '$2', $link );
	}
}

if ( ! function_exists( 'get_stylesheet_directory_uri' ) ) {
	function get_stylesheet_directory_uri() {
		return 'https://example.test/wp-content/themes/marketers-delight';
	}
}

if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $url ) {
		return $url;
	}
}

if ( ! function_exists( 'md_setting_part' ) ) {
	function md_setting_part( $keys ) {
		$stored = get_option( 'marketers_delight', array() );
		$slice = array();

		foreach ( (array) $keys as $key )
			$slice[$key] = isset( $stored[$key] ) ? $stored[$key] : array();

		return $slice;
	}
}

if ( ! function_exists( 'md_update_setting_part' ) ) {
	function md_update_setting_part( $new ) {
		$option = (array) get_option( 'marketers_delight', array() );

		foreach ( $new as $key => $value )
			if ( $value === null )
				unset( $option[$key] );
			else
				$option[$key] = $value;

		update_option( 'marketers_delight', $option );
		$GLOBALS['__test_settings'] = $option;

		return true;
	}
}

class StylesTest extends MD_TestCase {

	private $dir;

	protected function setUp(): void {
		parent::setUp();

		$this->dir = WP_CONTENT_DIR . '/md-styles';
		@mkdir( $this->dir, 0777, true );
		$files = new ReflectionProperty( 'md_styles', 'files' );
		$files->setValue( null, array() );
		$GLOBALS['__test_autoload'] = array();

		md_test_set_filter( 'md_register', array( 'admin_pages' => array(
			'colors' => array( 'fields' => array(
				'palette' => array( 'primary' => array( 'hex' => array( 'type' => 'text' ) ) ),
				'site' => array( 'link_color' => array( 'type' => 'text' ) )
			) ),
			'typography' => array( 'fields' => array(
				'h1' => array( 'font_family' => array( 'type' => 'text' ), 'font_weight' => array( 'type' => 'text' ) )
			) ),
			'effects' => array( 'fields' => array(
				'border_radius' => array( 'type' => 'range' ),
				'button_case' => array( 'type' => 'select' )
			) ),
			'logo' => array( 'fields' => array(
				'logo' => array( 'type' => 'upload' ),
				'site_title' => array( 'text' => array( 'type' => 'text' ), 'text_transform' => array( 'type' => 'select' ) )
			) ),
			'header' => array( 'fields' => array( 'submenu_width' => array( 'type' => 'number' ) ) )
		) ) );
	}

	protected function tearDown(): void {
		foreach ( glob( $this->dir . '/*/*' ) as $file )
			unlink( $file );

		unset( $_GET['md_style'] );

		foreach ( glob( $this->dir . '/*' ) as $folder )
			rmdir( $folder );

		rmdir( $this->dir );
		( new ReflectionProperty( 'md_styles', 'files' ) )->setValue( null, array() );
		parent::tearDown();
	}

	private function style( $slug, $file = array() ) {
		$file = array_replace_recursive( array(
			'format' => 'md-style',
			'version' => 1,
			'style' => array( 'slug' => $slug, 'name' => ucfirst( $slug ), 'requires_md' => '6.0' ),
			'sections' => array( 'design' => array(
				array( 'scope' => 'site', 'group' => 'effects', 'values' => array( 'border_radius' => 0 ) )
			) )
		), $file );

		mkdir( "{$this->dir}/{$slug}" );
		file_put_contents( "{$this->dir}/{$slug}/style.json", json_encode( $file ) );
	}

	public function test_reads_details_and_design_values() {
		$this->style( 'broadsheet', array(
			'style' => array( 'description' => 'Editorial', 'tags' => array( 'serif', 3, '' ), 'license' => 'pro' ),
			'sections' => array( 'design' => array(
				array( 'scope' => 'site', 'group' => 'effects', 'values' => array( 'border_radius' => 0 ) ),
				array( 'scope' => 'site', 'group' => 'typography', 'values' => array( 'h1' => array( 'font_family' => 'Georgia, serif' ) ) )
			) )
		) );

		$style = ( new md_styles( $this->dir ) )->get( 'broadsheet' );

		$this->assertSame( 'Broadsheet', $style['name'] );
		$this->assertSame( 'Editorial', $style['description'] );
		$this->assertSame( array( 'serif' ), $style['tags'] );
		$this->assertSame( 'pro', $style['license'] );
		$this->assertSame( "{$this->dir}/broadsheet", $style['dir'] );
		$this->assertSame( array(
			'effects' => array( 'border_radius' => 0 ),
			'typography' => array( 'h1' => array( 'font_family' => 'Georgia, serif' ) )
		), $style['values'] );
	}

	public function test_values_keep_only_design() {
		$this->style( 'poster', array( 'sections' => array( 'design' => array(
			array( 'scope' => 'site', 'group' => 'logo', 'values' => array( 'logo' => 12, 'site_title' => array( 'text' => 'Mine', 'text_transform' => 'uppercase' ) ) ),
			array( 'scope' => 'site', 'group' => 'header', 'values' => array( 'submenu_width' => 300 ) ),
			array( 'scope' => 'post_type:post', 'group' => 'effects', 'values' => array( 'border_radius' => 9 ) ),
			array( 'scope' => 'site', 'group' => 'effects', 'values' => array( 'nope' => 1 ) )
		) ) ) );

		$values = ( new md_styles( $this->dir ) )->get( 'poster' )['values'];

		$this->assertSame( array( 'site_title' => array( 'text_transform' => 'uppercase' ) ), $values['logo'] );
		$this->assertArrayNotHasKey( 'effects', $values );
		$this->assertArrayNotHasKey( 'header', $values );
	}

	public function test_all_lists_readable_styles_only() {
		$this->style( 'studio' );
		$this->style( 'index' );
		$this->style( 'broken', array( 'format' => 'md-export' ) );

		$this->assertSame( array( 'index', 'studio' ), array_keys( ( new md_styles( $this->dir ) )->all() ) );
	}

	public function test_refuses_what_it_cant_use() {
		$this->style( 'export', array( 'format' => 'md-export' ) );
		$this->style( 'wrongslug', array( 'style' => array( 'slug' => 'other' ) ) );
		$this->style( 'default' );
		$this->style( 'noname', array( 'style' => array( 'name' => '' ) ) );
		$this->style( 'future', array( 'style' => array( 'requires_md' => '9.0' ) ) );
		$this->style( 'norequires', array( 'style' => array( 'requires_md' => '' ) ) );
		$this->style( 'newerfile', array( 'version' => 99 ) );
		$styles = new md_styles( $this->dir );

		$this->assertSame( 'md_style_format', $styles->get( 'export' )->get_error_code() );
		$this->assertSame( 'md_style_slug', $styles->get( 'wrongslug' )->get_error_code() );
		$this->assertSame( 'md_style_slug', $styles->get( 'default' )->get_error_code() );
		$this->assertSame( 'md_style_name', $styles->get( 'noname' )->get_error_code() );
		$this->assertSame( 'md_style_requires', $styles->get( 'future' )->get_error_code() );
		$this->assertSame( 'md_style_requires', $styles->get( 'norequires' )->get_error_code() );
		$this->assertSame( 'md_import_version', $styles->get( 'newerfile' )->get_error_code() );
		$this->assertSame( 'md_style_missing', $styles->get( 'nope' )->get_error_code() );
		$this->assertSame( array(), $styles->all() );
	}

	public function test_a_style_feeds_md_design() {
		$this->style( 'square' );
		$style = ( new md_styles( $this->dir ) )->get( 'square' );

		$this->assertSame( '0px', ( new md_design( $style['values'] ) )->effects()['border_radius'] );
		$this->assertSame( '8px', ( new md_design )->effects()['border_radius'] );
	}

	public function test_design_groups_are_one_public_list() {
		$groups = md_design_groups();

		$this->assertSame( array( 'colors', 'typography', 'effects', 'logo' ), array_keys( $groups ) );
		$this->assertTrue( $groups['effects'] );
		$this->assertArrayHasKey( 'logo_width', $groups['logo'] );
		$this->assertArrayNotHasKey( 'logo', $groups['logo'] );
	}

	private function site() {
		return array(
			'colors' => array( 'site' => array( 'link_color' => '#111111' ) ),
			'effects' => array( 'border_radius' => 4 ),
			'logo' => array( 'logo' => 12, 'site_title' => array( 'text' => 'Mine', 'text_transform' => 'lowercase' ) ),
			'header' => array( 'submenu_width' => 300 )
		);
	}

	public function test_style_scopes_parse() {
		$scope = md_scope::parse( 'style:broadsheet' );

		$this->assertSame( 'style', $scope->type );
		$this->assertSame( 'broadsheet', $scope->name );
		$this->assertSame( '', $scope->post_type );
		$this->assertTrue( is_wp_error( md_scope::parse( 'style:' ) ) );
		$this->assertTrue( is_wp_error( md_scope::parse( 'style:Bad Slug' ) ) );
	}

	public function test_style_scopes_target_design_only() {
		$this->style( 'broadsheet' );
		md_test_set_settings( $this->site() );
		$inactive = md_scope::parse( 'style:broadsheet' );
		$active = md_scope::parse( 'style:default' );

		$this->assertSame( 'marketers_delight_styles', $inactive->target( 'effects' )['option'] );
		$this->assertSame( array( 'edits', 'broadsheet', 'effects' ), $inactive->target( 'effects' )['path'] );
		$this->assertSame( 'marketers_delight', $active->target( 'effects' )['option'] );
		$this->assertSame( array( 'effects' ), $active->target( 'effects' )['path'] );
		$this->assertSame( array( 'site_title' => array( 'text_transform' => array( 'type' => 'select' ) ) ), $active->target( 'logo' )['fields'] );
		$this->assertSame( 'md_save_group', $inactive->target( 'header' )->get_error_code() );
		$this->assertSame( 'md_style_missing', md_scope::parse( 'style:nope' )->target( 'effects' )->get_error_code() );
	}

	public function test_saving_to_an_inactive_style_parks_the_edit() {
		$this->style( 'broadsheet' );
		md_test_set_settings( $this->site() );

		$result = ( new md_save )->apply( 'style:broadsheet', 'effects', array( 'border_radius' => 3 ) );

		$this->assertFalse( is_wp_error( $result ) );
		$this->assertSame( array( 'edits' => array( 'broadsheet' => array( 'effects' => array( 'border_radius' => 3 ) ) ) ), get_option( 'marketers_delight_styles' ) );
		$this->assertSame( array( 'border_radius' => 4 ), get_option( 'marketers_delight' )['effects'] );
	}

	public function test_a_styles_source_is_its_values_with_your_edits_on_top() {
		$this->style( 'broadsheet', array( 'sections' => array( 'design' => array(
			array( 'scope' => 'site', 'group' => 'effects', 'values' => array( 'border_radius' => 0, 'button_case' => 'uppercase' ) )
		) ) ) );
		md_test_set_settings( $this->site() );
		md_test_set_option( 'marketers_delight_styles', array( 'edits' => array( 'broadsheet' => array( 'effects' => array( 'border_radius' => 2 ) ) ) ) );
		$styles = new md_styles;

		$this->assertSame( array( 'effects' => array( 'border_radius' => 0, 'button_case' => 'uppercase' ) ), $styles->values( 'broadsheet' ) );
		$this->assertSame( array( 'effects' => array( 'border_radius' => 2, 'button_case' => 'uppercase' ) ), $styles->source( 'broadsheet' ) );
		$this->assertSame( array(), $styles->values( 'default' ) );
		$this->assertSame( array(), $styles->active_source() );
	}

	public function test_activating_a_style_and_back_restores_the_site_exactly() {
		$this->style( 'broadsheet' );
		md_test_set_settings( $this->site() );
		$styles = new md_styles;

		$this->assertTrue( $styles->make_default( 'broadsheet' ) );
		$site = get_option( 'marketers_delight' );

		$this->assertSame( 'broadsheet', md_active_style() );
		$this->assertArrayNotHasKey( 'effects', $site );
		$this->assertArrayNotHasKey( 'colors', $site );
		$this->assertSame( array( 'logo' => 12, 'site_title' => array( 'text' => 'Mine' ) ), $site['logo'] );
		$this->assertSame( array( 'submenu_width' => 300 ), $site['header'] );
		$this->assertSame( array(
			'colors' => array( 'site' => array( 'link_color' => '#111111' ) ),
			'effects' => array( 'border_radius' => 4 ),
			'logo' => array( 'site_title' => array( 'text_transform' => 'lowercase' ) )
		), get_option( 'marketers_delight_styles' )['edits']['default'] );
		$this->assertFalse( $GLOBALS['__test_autoload']['marketers_delight_styles'] );
		$this->assertSame( '0px', ( new md_design )->effects()['border_radius'] );

		$this->assertTrue( $styles->make_default( 'default' ) );

		$this->assertSame( 'default', md_active_style() );
		$this->assertEquals( $this->site(), get_option( 'marketers_delight' ) );
		$this->assertFalse( get_option( 'marketers_delight_styles' ) );
		$this->assertSame( '4px', ( new md_design )->effects()['border_radius'] );
	}

	public function test_your_edits_to_a_style_come_back_when_it_is_activated() {
		$this->style( 'broadsheet' );
		md_test_set_settings( $this->site() );
		( new md_save )->apply( 'style:broadsheet', 'effects', array( 'border_radius' => 3 ) );

		( new md_styles )->make_default( 'broadsheet' );

		$this->assertSame( array( 'border_radius' => 3 ), get_option( 'marketers_delight' )['effects'] );
		$this->assertSame( '3px', ( new md_design )->effects()['border_radius'] );
		$this->assertArrayNotHasKey( 'broadsheet', get_option( 'marketers_delight_styles' )['edits'] );
	}

	public function test_resetting_an_inactive_style_drops_its_parked_edits() {
		$this->style( 'broadsheet' );
		md_test_set_settings( $this->site() );
		( new md_save )->apply( 'style:broadsheet', 'effects', array( 'border_radius' => 3 ) );

		$this->assertTrue( ( new md_styles )->reset( 'broadsheet' ) );

		$this->assertFalse( get_option( 'marketers_delight_styles' ) );
		$this->assertSame( $this->site(), get_option( 'marketers_delight' ) );
	}

	public function test_resetting_the_active_style_clears_only_the_sites_design_values() {
		md_test_set_settings( $this->site() );

		$this->assertTrue( ( new md_styles )->reset( 'default' ) );
		$site = get_option( 'marketers_delight' );

		$this->assertArrayNotHasKey( 'effects', $site );
		$this->assertArrayNotHasKey( 'colors', $site );
		$this->assertSame( array( 'logo' => 12, 'site_title' => array( 'text' => 'Mine' ) ), $site['logo'] );
		$this->assertSame( array( 'submenu_width' => 300 ), $site['header'] );
	}

	public function test_resetting_paths_clears_only_those_edits_on_the_active_style() {
		md_test_set_settings( array_merge( $this->site(), array( 'colors' => array(
			'site' => array( 'link_color' => '#111111' ),
			'header' => array( 'bg_color' => '#222222', 'menu' => array( 'link_color' => '#333333' ) )
		) ) ) );

		$this->assertTrue( ( new md_styles )->reset( 'default', array( array( 'colors', 'header' ), array( 'effects', 'border_radius' ) ) ) );
		$site = get_option( 'marketers_delight' );

		$this->assertSame( array( 'site' => array( 'link_color' => '#111111' ) ), $site['colors'] );
		$this->assertArrayNotHasKey( 'effects', $site );
		$this->assertSame( array( 'logo' => 12, 'site_title' => array( 'text' => 'Mine', 'text_transform' => 'lowercase' ) ), $site['logo'], 'Other settings and design values outside the paths stay.' );
	}

	public function test_resetting_paths_on_an_inactive_style_trims_its_parked_edits() {
		$this->style( 'broadsheet' );
		md_test_set_settings( $this->site() );
		md_test_set_option( 'marketers_delight_styles', array( 'edits' => array( 'broadsheet' => array(
			'colors' => array( 'header' => array( 'bg_color' => '#222222' ), 'site' => array( 'link_color' => '#111111' ) ),
			'effects' => array( 'border_radius' => 2 )
		) ) ) );
		$styles = new md_styles;

		$styles->reset( 'broadsheet', array( array( 'colors', 'header' ) ) );

		$this->assertSame( array( 'colors' => array( 'site' => array( 'link_color' => '#111111' ) ), 'effects' => array( 'border_radius' => 2 ) ), $styles->edits( 'broadsheet' ) );

		$styles->reset( 'broadsheet', array( array( 'colors', 'site' ), array( 'effects', 'border_radius' ) ) );

		$this->assertFalse( get_option( 'marketers_delight_styles' ), 'Clearing the last edits removes the option.' );
	}

	public function test_the_active_or_a_missing_style_cant_be_deleted() {
		$this->style( 'broadsheet' );
		md_test_set_settings( $this->site() );
		( new md_styles )->make_default( 'broadsheet' );

		$this->assertSame( 'md_style_active', ( new md_styles )->delete( 'broadsheet' )->get_error_code() );
		$this->assertSame( 'md_style_missing', ( new md_styles )->delete( 'nope' )->get_error_code() );
	}

	public function test_active_styles_start_with_the_default_and_skip_missing_ones() {
		$this->style( 'broadsheet' );
		md_test_set_settings( array( 'styles' => array( 'chooser' => array( 'broadsheet', 'gone', 'default' ) ) ) );

		$this->assertSame( array( 'default', 'broadsheet' ), ( new md_styles )->active_styles() );
	}

	public function test_activating_adds_to_the_active_styles_and_the_default_stays() {
		$this->style( 'broadsheet' );
		md_test_set_settings( array() );
		$styles = new md_styles;

		$this->assertTrue( $styles->activate( 'broadsheet' ) );
		$this->assertSame( 'default', md_active_style() );
		$this->assertSame( array( 'default', 'broadsheet' ), $styles->active_styles() );
		$this->assertSame( 'md_style_default', $styles->activate( 'default', false )->get_error_code() );
		$this->assertSame( 'md_style_active', $styles->delete( 'broadsheet' )->get_error_code() );

		$this->assertTrue( $styles->activate( 'broadsheet', false ) );
		$this->assertSame( array( 'default' ), $styles->active_styles() );
		$this->assertArrayNotHasKey( 'styles', (array) get_option( 'marketers_delight' ) );
	}

	public function test_make_default_swaps_a_lone_default_and_keeps_others_active() {
		$this->style( 'broadsheet' );
		$this->style( 'square' );
		md_test_set_settings( array() );
		$styles = new md_styles;

		$styles->make_default( 'broadsheet' );

		$this->assertSame( array( 'broadsheet' ), $styles->active_styles(), 'A lone default swaps, so no chooser appears.' );

		$styles->activate( 'square' );
		$styles->make_default( 'square' );

		$this->assertSame( array( 'square', 'broadsheet' ), $styles->active_styles(), 'With others active, the old default stays active.' );
	}

	public function test_activating_a_missing_style_changes_nothing() {
		md_test_set_settings( $this->site() );

		$this->assertSame( 'md_style_missing', ( new md_styles )->make_default( 'nope' )->get_error_code() );
		$this->assertSame( $this->site(), get_option( 'marketers_delight' ) );
	}

	public function test_colors_follow_the_active_style_unless_given_values() {
		$this->style( 'broadsheet', array( 'sections' => array( 'design' => array(
			array( 'scope' => 'site', 'group' => 'colors', 'values' => array( 'palette' => array( 'primary' => array( 'hex' => '#8B1E1E' ) ) ) )
		) ) ) );
		md_test_set_settings( array( 'colors' => array( 'palette' => array( 'primary' => array( 'hex' => '#AA0000' ) ) ) ) );
		( new md_styles )->make_default( 'broadsheet' );

		$this->assertSame( '#8B1E1E', ( new md_design_colors )->hex( 'primary' ) );
		$this->assertSame( '#8B1E1E', md_color_hex( 'primary' ) );
		$this->assertSame( '#8B1E1E', ( new md_design )->values()['colors']['palette']['primary'] );
		$this->assertSame( '#123456', ( new md_design_colors( array( 'colors' => array( 'palette' => array( 'primary' => array( 'hex' => '#123456' ) ) ) ) ) )->hex( 'primary' ) );
	}

	public function test_registered_defaults_never_become_your_edits() {
		$this->style( 'broadsheet' );
		md_test_set_filter( 'md_setting_defaults', array( 'effects' => array( 'border_radius' => 8 ), 'colors' => array( 'site' => array( 'link_color' => 'primary' ) ) ) );
		md_test_set_settings( array( 'logo' => array( 'logo' => 12 ) ) );

		$this->assertSame( 8, md_setting( array( 'effects', 'border_radius' ) ) );
		$this->assertSame( array(), ( new md_styles )->edits( 'default' ) );

		( new md_styles )->make_default( 'broadsheet' );

		$this->assertFalse( get_option( 'marketers_delight_styles' ) );
		$this->assertSame( array( 'logo' => array( 'logo' => 12 ), 'styles' => array( 'active' => 'broadsheet' ) ), get_option( 'marketers_delight' ) );
	}

	public function test_a_layer_is_the_changed_variables_and_the_styles_css_under_its_scope() {
		$this->style( 'square' );
		file_put_contents( "{$this->dir}/square/css.php", '<?php echo $scope; ?> .post-title { border-bottom: 3px double; }' );
		md_test_set_settings( array( 'effects' => array( 'border_radius' => 4 ) ) );

		$css = new md_css;
		$layer = $css->layer( 'square' );

		$this->assertStringStartsWith( '[data-md-style="square"] {', $layer );
		$this->assertStringContainsString( '--md-border-radius: 0px;', $layer );
		$this->assertStringNotContainsString( '--md-font-size:', $layer );
		$this->assertStringContainsString( '[data-md-style="square"] .post-title { border-bottom: 3px double; }', $layer );
	}

	public function test_the_active_styles_css_prints_in_style_css_under_root() {
		$this->style( 'square' );
		file_put_contents( "{$this->dir}/square/css.php", '<?php echo $scope; ?> .post-title { border-bottom: 3px double; }' );
		md_test_set_settings( array() );
		( new md_styles )->make_default( 'square' );

		$css = new md_css;
		$style_css = new ReflectionMethod( 'md_css', 'style_css' );

		$this->assertArrayHasKey( 'styles', $css->files['style']['templates'] );
		ob_start();
		$style_css->invoke( $css, ':root' );
		$this->assertSame( ":root .post-title { border-bottom: 3px double; }\n\n", ob_get_clean() );
	}

	public function test_default_adds_nothing_to_style_css() {
		md_test_set_settings( array() );
		$css = new md_css;

		$this->assertArrayNotHasKey( 'styles', $css->files['style']['templates'] );
	}

	public function test_font_faces_load_from_the_styles_folder() {
		$this->style( 'square', array( 'fonts' => array(
			array( 'fontFamily' => 'Newsreader', 'fontWeight' => '400 700', 'src' => 'fonts/newsreader.woff2' ),
			array( 'fontFamily' => 'Sneaky', 'src' => '../../evil.woff2' )
		) ) );

		$css = ( new md_styles )->font_faces( 'square' );

		$this->assertStringContainsString( 'font-family: "Newsreader";', $css );
		$this->assertStringContainsString( 'font-weight: 400 700;', $css );
		$this->assertStringContainsString( 'url("https://example.test/wp-content/md-styles/square/fonts/newsreader.woff2")', $css );
		$this->assertStringNotContainsString( 'Sneaky', $css );
		$this->assertSame( '', ( new md_styles )->font_faces( 'default' ) );
	}

	public function test_preview_is_only_for_people_who_can_change_the_design() {
		$this->style( 'square' );
		md_test_set_settings( array() );
		$styles = new md_styles;
		$_GET['md_style'] = 'square';

		$GLOBALS['__test_capabilities']['edit_theme_options'] = false;
		$this->assertSame( '', $styles->preview() );

		$GLOBALS['__test_capabilities']['edit_theme_options'] = true;
		$this->assertSame( 'square', $styles->preview() );

		$_GET['md_style'] = 'nope';
		$this->assertSame( '', $styles->preview() );
		$_GET['md_style'] = 'default';
		$this->assertSame( '', $styles->preview() );
	}

	public function test_design_values_are_always_variables() {
		$design = new md_design_css( new md_design );

		$this->assertSame( 'var(--md-heading-letter-spacing)', $design->css( 'heading-letter-spacing', '-1px' ) );
		$this->assertSame( 'var(--md-divider-width)', $design->css( 'divider-width', '', '0px' ) );
		$this->assertSame( array( 'heading-letter-spacing' => '-1px', 'divider-width' => '0px' ), $design->variables() );
	}

	public function test_a_layer_holds_the_variables_a_style_changes() {
		$this->style( 'square', array( 'sections' => array( 'design' => array(
			array( 'scope' => 'site', 'group' => 'effects', 'values' => array( 'border_radius' => 0, 'button_case' => 'uppercase' ) )
		) ) ) );
		md_test_set_settings( array() );

		$layer = ( new md_css )->layer( 'square' );

		$this->assertStringContainsString( '--md-button-text-transform: uppercase;', $layer );
		$this->assertStringContainsString( '--md-border-radius: 0px;', $layer );
		$this->assertStringNotContainsString( '--md-font-size:', $layer );
	}

	public function test_another_style_changes_only_variables() {
		mkdir( "{$this->dir}/probe" );
		copy( dirname( __FILE__ ) . '/fixtures/style-probe.json', "{$this->dir}/probe/style.json" );
		md_test_set_settings( array() );

		$render = new ReflectionMethod( 'md_css', 'render' );
		$active = $this->declarations( $render->invoke( new md_css, 'style' ) );
		$probe = $this->declarations( $render->invoke( new md_css( 'probe' ), 'style' ) );
		$changed = array();

		foreach ( $active as $key => $value )
			if ( strpos( $key, '{--' ) === false && ( $probe[$key] ?? null ) !== $value )
				$changed[] = $key;

		$added = array_keys( array_diff_key( $probe, $active ) );
		$dropped = array_keys( array_diff_key( $active, $probe ) );

		$this->assertSame( array(), array_merge( $added, $dropped ), 'Another style adds or drops rules.' );
		$this->assertSame( array(), $changed, 'These print a design value outside the variables.' );
		$this->assertNotSame( $active, $probe, 'The probe changes the variables.' );
	}

	private function declarations( $css ) {
		$css = preg_replace( '#/\*.*?\*/#s', '', $css );
		$stack = array();
		$buffer = '';
		$out = array();

		foreach ( str_split( $css ) as $char ) {
			if ( $char === '{' ) {
				$stack[] = trim( $buffer );
				$buffer = '';
			}
			elseif ( $char === '}' ) {
				foreach ( explode( ';', $buffer ) as $line )
					if ( strpos( $line, ':' ) !== false ) {
						list( $property, $value ) = explode( ':', $line, 2 );
						$out[implode( ' | ', $stack ) . '{' . trim( $property )] = trim( $value );
					}

				array_pop( $stack );
				$buffer = '';
			}
			else
				$buffer .= $char;
		}

		return $out;
	}

}
