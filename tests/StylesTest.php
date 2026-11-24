<?php
/**
 * Tests md_styles (api/styles.php): reading style packages from md-styles
 * folders, refusing ones that can't be used, and trimming their values to Design.
 *
 * @since 6.3
 */

require_once dirname( __DIR__ ) . '/api/save/widgets.php';
require_once dirname( __DIR__ ) . '/api/save/settings-file.php';
require_once dirname( __DIR__ ) . '/api/styles.php';

if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url ) {
		return $url;
	}
}

class StylesTest extends MD_TestCase {

	private $dir;

	protected function setUp(): void {
		parent::setUp();

		$this->dir = sys_get_temp_dir() . '/md-styles-test-' . uniqid();
		mkdir( $this->dir );

		md_test_set_filter( 'md_register', array( 'admin_pages' => array(
			'colors' => array( 'fields' => array(
				'palette' => array( 'primary' => array( 'hex' => array( 'type' => 'text' ) ) )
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
		foreach ( glob( $this->dir . '/*/style.json' ) as $file )
			unlink( $file );

		foreach ( glob( $this->dir . '/*' ) as $folder )
			rmdir( $folder );

		rmdir( $this->dir );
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
}
