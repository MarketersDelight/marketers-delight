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

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data, $options = 0 ) {
		return json_encode( $data, $options );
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

if ( ! class_exists( 'MD_Test_Filesystem' ) ) {
	class MD_Test_Filesystem {
		public function exists( $path ) { return file_exists( $path ); }
		public function mkdir( $path, $chmod = false ) { return is_dir( $path ) || mkdir( $path, 0777, true ); }
		public function put_contents( $file, $contents, $mode = false ) { return file_put_contents( $file, $contents ) !== false; }
	}
}

if ( ! function_exists( 'md_dropin_filesystem' ) ) {
	function md_dropin_filesystem() {
		return new MD_Test_Filesystem;
	}
}

if ( ! function_exists( 'md_protect_dropin_directory' ) ) {
	function md_protect_dropin_directory( $directory, $filesystem ) {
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
		$this->assertTrue( $groups['effects']['border_radius'] );
		$this->assertArrayNotHasKey( 'box_style', $groups['effects'] );
		$this->assertArrayHasKey( 'logo_width', $groups['logo'] );
		$this->assertArrayNotHasKey( 'logo', $groups['logo'] );
	}

	public function test_box_style_is_layout_not_part_of_a_style() {
		$styles = new md_styles;
		$effects = array( 'border_radius' => 4, 'box_style' => array( 'remove' => 1 ) );

		$this->assertSame( array( 'border_radius' => 4 ), $styles->design_keys( 'effects', $effects ) );
		$this->assertSame( array( 'box_style' => array( 'remove' => 1 ) ), $styles->design_keys( 'effects', $effects, false ) );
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

		$this->assertStringStartsWith( ':root[data-md-style="square"] {', $layer );
		$this->assertStringContainsString( '--md-border-radius: 0px;', $layer );
		$this->assertStringNotContainsString( '--md-font-size:', $layer );
		$this->assertStringContainsString( '[data-md-style="square"] .post-title { border-bottom: 3px double; }', $layer );
	}

	public function test_save_as_moves_the_sites_design_into_a_new_default_style() {
		md_test_set_settings( array(
			'logo' => array( 'logo' => 12 ),
			'effects' => array( 'border_radius' => 6 ),
			'typography' => array( 'h1' => array( 'font_weight' => '700' ), 'h2' => array( 'font_weight' => '700' ) )
		) );

		$result = ( new md_styles )->save_as( 'Calm & Collected' );
		$styles = new md_styles;
		$file = json_decode( file_get_contents( "{$this->dir}/calm-collected/style.json" ), true );
		$groups = array_column( $file['sections']['design'], 'values', 'group' );

		$this->assertSame( array( 'slug' => 'calm-collected', 'name' => 'Calm & Collected' ), $result );
		$this->assertSame( 'calm-collected', md_active_style() );
		$this->assertSame( 6, $groups['effects']['border_radius'] );
		$this->assertArrayNotHasKey( 'h2', $groups['typography'], 'h2 only repeated h1, so it keeps following it' );
		$this->assertSame( array(), $styles->edits( 'calm-collected' ), 'The design is in the file, not left as edits' );
		$this->assertSame( array(), $styles->edits( 'default' ), 'Marketers Delight is left clean' );
		$this->assertSame( 12, get_option( 'marketers_delight' )['logo']['logo'], 'Settings outside Design stay' );
	}

	public function test_save_as_refuses_without_edits_a_name_or_a_free_folder() {
		md_test_set_settings( array() );
		$this->assertSame( 'md_style_save_empty', ( new md_styles )->save_as( 'Mine' )->get_error_code() );

		md_test_set_settings( array( 'effects' => array( 'border_radius' => 6 ) ) );
		$this->style( 'mine' );

		$this->assertSame( 'md_style_name', ( new md_styles )->save_as( '  ' )->get_error_code() );
		$this->assertSame( 'md_style_exists', ( new md_styles )->save_as( 'Mine' )->get_error_code() );
	}

	public function test_the_default_styles_css_stays_off_other_picks() {
		$this->style( 'square' );
		md_test_set_settings( array( 'styles' => array( 'active' => 'square' ) ) );

		$alone = ( new md_css )->files();

		md_test_set_settings( array( 'styles' => array( 'active' => 'square', 'chooser' => array( 'default' ) ) ) );

		$chooser = ( new md_css )->files();

		$this->assertSame( ':root', $alone['style']['templates']['styles']['scope'], 'Nothing else to pick: plain :root' );
		$this->assertSame( ':root:where(:not([data-md-style]))', $chooser['style']['templates']['styles']['scope'], 'With other picks, only when none is picked, at the same specificity' );
	}

	public function test_an_alternate_layer_scopes_its_variables_to_the_palette() {
		$this->style( 'square', array( 'sections' => array( 'design' => array(
			array( 'scope' => 'site', 'group' => 'effects', 'values' => array( 'border_radius' => 0 ) ),
			array( 'scope' => 'site', 'group' => 'colors', 'values' => array( 'alternate' => array( 'background' => array( 'hex' => '#101010' ) ) ) )
		) ) ) );
		md_test_set_settings( array() );

		$layer = ( new md_css )->layer( 'square', 'alternate' );
		$main = ( new md_css )->layer( 'square' );

		$this->assertStringStartsWith( ':root[data-md-style="square"][data-md-palette="alternate"] {', $layer );
		$this->assertStringContainsString( '#101010', $layer );
		$this->assertStringNotContainsString( '--md-border-radius', $layer, 'Only what the palette changes: the main layer carries the style.' );
		$this->assertStringContainsString( '--md-border-radius: 0px;', $main );
		$this->assertStringNotContainsString( '#101010', $main );
	}

	public function test_the_palette_layer_follows_the_device_and_a_pick() {
		md_test_set_settings( array() );

		$this->assertSame( '', ( new md_css )->palette_layer(), 'No alternate, no file.' );

		md_test_set_settings( array( 'colors' => array( 'alternate' => array( 'background' => array( 'hex' => '#101010' ), 'text-main' => array( 'hex' => '#EEEEEE' ) ) ) ) );
		$css = ( new md_css )->palette_layer();

		$this->assertStringStartsWith( "@media (prefers-color-scheme: dark) {\n\t:root:not([data-md-style]):not([data-md-palette]) {\n\t\t--md-color-", $css );
		$this->assertStringContainsString( ':root:not([data-md-style])[data-md-palette="alternate"] {', $css );
		$fallback = substr( $css, 0, strpos( $css, ':root:not([data-md-style])[data-md-palette="alternate"]' ) );
		preg_match_all( '/^\s*(--[\w-]+):/m', $fallback, $names );
		$this->assertSame( array(), array_values( array_filter( $names[1], function( $name ) { return strpos( $name, '--md-color-' ) !== 0; } ) ), 'The no-JavaScript fallback is palette colors only.' );
		$this->assertStringContainsString( '#101010', $css );
		$this->assertStringContainsString( '--md-color-scheme: dark;', $css );

		md_test_set_settings( array( 'colors' => array( 'alternate' => array( 'background' => array( 'hex' => '#101010' ) ), 'light_dark' => 'main' ) ) );
		$css = ( new md_css )->palette_layer();

		$this->assertStringNotContainsString( '@media', $css, 'Always the main palette: only a pick shows the alternate.' );
		$this->assertStringStartsWith( ':root:not([data-md-style])[data-md-palette="alternate"] {', $css );
	}

	public function test_compiling_writes_a_file_per_other_palette_and_drops_stale_ones() {
		$this->style( 'broadsheet' );
		$this->style( 'square', array( 'sections' => array( 'design' => array(
			array( 'scope' => 'site', 'group' => 'effects', 'values' => array( 'border_radius' => 0 ) ),
			array( 'scope' => 'site', 'group' => 'colors', 'values' => array( 'alternate' => array( 'background' => array( 'hex' => '#101010' ) ) ) )
		) ) ) );
		md_test_set_settings( array(
			'colors' => array( 'alternate' => array( 'background' => array( 'hex' => '#101010' ) ) ),
			'styles' => array( 'chooser' => array( 'square' ) )
		) );
		$recorder = new class extends md_compiled_assets {
			public $written = array();
			public $deleted = array();
			public function write( $file, $contents ) { $this->written[$file] = $contents; return true; }
			public function find( $pattern ) { return array( 'layer-square-main.css', 'layer-gone-main.css' ); }
			public function delete( $file ) { $this->deleted[] = $file; return true; }
		};
		$css = new md_css;
		$property = new ReflectionProperty( 'md_css', 'compiled' );
		$property->setAccessible( true );
		$property->setValue( $css, $recorder );
		$compile = new ReflectionMethod( 'md_css', 'compile_layers' );
		$compile->setAccessible( true );

		$compile->invoke( $css );

		$this->assertSame( array( 'layer-default-alternate.css', 'layer-square-main.css', 'layer-square-alternate.css' ), array_keys( $recorder->written ), 'Broadsheet isn\'t active, so it gets no file.' );
		$this->assertSame( array( 'layer-gone-main.css' ), $recorder->deleted );
		$this->assertStringContainsString( '@media (prefers-color-scheme: dark)', $recorder->written['layer-default-alternate.css'] );
		$this->assertStringContainsString( ':root[data-md-style="square"][data-md-palette="alternate"]', $recorder->written['layer-square-alternate.css'] );
	}

	private function chooser( $files ) {
		$chooser = new md_style_chooser;
		$stub = new class( $files ) extends md_compiled_assets {
			private $files;
			public function __construct( $files ) { $this->files = $files; }
			public function exists( $file ) { return in_array( $file, $this->files, true ); }
			public function url( $file = '' ) { return "https://example.com/md/$file"; }
			public function version( $file ) { return '7'; }
		};
		$property = new ReflectionProperty( 'md_style_chooser', 'compiled' );
		$property->setAccessible( true );
		$property->setValue( $chooser, $stub );

		return $chooser;
	}

	public function test_the_chooser_has_nothing_to_print_with_one_plain_style() {
		md_test_set_settings( array() );
		$chooser = $this->chooser( array() );

		$this->assertSame( array(), $chooser->data() );

		ob_start();
		$chooser->head_script();

		$this->assertSame( '', ob_get_clean() );
	}

	public function test_the_chooser_lists_other_active_styles_and_their_palettes() {
		$this->style( 'square', array( 'sections' => array( 'design' => array(
			array( 'scope' => 'site', 'group' => 'effects', 'values' => array( 'border_radius' => 0 ) ),
			array( 'scope' => 'site', 'group' => 'colors', 'values' => array( 'alternate' => array( 'background' => array( 'hex' => '#101010' ) ) ) )
		) ) ) );
		$this->style( 'broadsheet' );
		md_test_set_settings( array( 'styles' => array( 'chooser' => array( 'square', 'broadsheet' ) ) ) );
		$chooser = $this->chooser( array( 'layer-square-main.css', 'layer-square-alternate.css' ) );

		$this->assertSame( array(
			'default' => 'default',
			'name' => 'Marketers Delight',
			'base' => 'light',
			'scheme' => '',
			'start' => 'main',
			'styles' => array(
				'square' => array(
					'name' => 'Square',
					'main' => 'https://example.com/md/layer-square-main.css?ver=7',
					'base' => 'light',
					'start' => 'device',
					'alternate' => 'https://example.com/md/layer-square-alternate.css?ver=7',
					'scheme' => 'dark'
				)
			)
		), $chooser->data(), 'A style whose file isn\'t compiled yet is left out.' );

		ob_start();
		$chooser->head_script();
		$script = ob_get_clean();

		$this->assertStringStartsWith( '<script id="md-style-chooser">', $script );
		$this->assertStringContainsString( "document.write('<link rel=\"stylesheet\" id=\"md-layer\"", $script );
		$this->assertStringContainsString( '"main":"https:\\/\\/example.com\\/md\\/layer-square-main.css', $script, 'URLs are JSON-escaped, so no </script> can close the tag.' );
	}

	public function test_the_chooser_prints_for_a_lone_style_with_an_alternate() {
		md_test_set_settings( array( 'colors' => array( 'alternate' => array( 'background' => array( 'hex' => '#101010' ) ) ) ) );

		$this->assertSame( array( 'default' => 'default', 'name' => 'Marketers Delight', 'base' => 'light', 'scheme' => 'dark', 'start' => 'device', 'styles' => array() ), $this->chooser( array() )->data() );
	}

	public function test_a_style_can_start_on_either_palette() {
		$alternate = array( 'background' => array( 'hex' => '#101010' ) );
		$palettes = new md_palettes;

		md_test_set_settings( array( 'colors' => array( 'alternate' => $alternate, 'light_dark' => 'alternate' ) ) );
		$this->assertSame( 'alternate', $palettes->start( 'default' ) );
		$this->assertFalse( $palettes->follows( 'default' ) );

		md_test_set_settings( array( 'colors' => array( 'alternate' => $alternate, 'light_dark' => 'main' ) ) );
		$this->assertSame( 'main', $palettes->start( 'default' ) );

		md_test_set_settings( array( 'colors' => array( 'light_dark' => 'alternate' ) ) );
		$this->assertSame( 'main', $palettes->start( 'default' ), 'Without a second palette there is only main' );
	}

	public function test_a_dark_start_prints_its_palette_without_javascript() {
		md_test_set_settings( array( 'colors' => array( 'alternate' => array( 'background' => array( 'hex' => '#101010' ) ), 'light_dark' => 'alternate' ) ) );
		$css = ( new md_css )->palette_layer();

		$this->assertStringContainsString( ':root:not([data-md-style]):not([data-md-palette]) {', $css );
		$this->assertStringNotContainsString( '@media (prefers-color-scheme', $css, 'Not tied to the device' );
		$this->assertStringContainsString( '#101010', $css );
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

	public function test_a_font_split_by_script_prints_each_files_unicode_range() {
		$this->style( 'square', array( 'fonts' => array(
			array( 'fontFamily' => 'Newsreader', 'src' => 'fonts/newsreader-latin.woff2', 'unicodeRange' => 'U+0000-00FF, U+0131' ),
			array( 'fontFamily' => 'Newsreader', 'src' => 'fonts/newsreader-cyrillic.woff2', 'unicodeRange' => 'U+0400-045F; } body { color: red' ),
			array( 'fontFamily' => 'Plain', 'src' => 'fonts/plain.woff2' )
		) ) );

		$css = ( new md_styles )->font_faces( 'square' );

		$this->assertStringContainsString( "newsreader-latin.woff2\") format(\"woff2\");\n\tunicode-range: U+0000-00FF, U+0131;\n}", $css );
		$this->assertStringNotContainsString( 'color: red', $css, 'Only range characters survive' );
		$this->assertSame( substr_count( $css, '{' ), substr_count( $css, '}' ) );
		$this->assertStringContainsString( "plain.woff2\") format(\"woff2\");\n}", $css, 'No range, no line' );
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
