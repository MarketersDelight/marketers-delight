<?php
/**
 * Palettes (api/styles/palettes.php): a style's main and alternate palettes, the light
 * or dark each gives the browser, the suggested draft, and previews.
 *
 * @since 6.3
 */

class PalettesTest extends MD_TestCase {

	private function palette( $source ) {
		$design = new md_design( $source );
		$values = $design->values();

		return $values['colors']['palette'];
	}

	private function dark_alternate() {
		return array(
			'background' => array( 'hex' => '#101010' ),
			'card' => array( 'hex' => '#181818' ),
			'text-main' => array( 'hex' => '#EEEEEE' )
		);
	}

	public function test_a_style_without_an_alternate_has_one_version() {
		md_test_set_settings( array() );
		$palettes = new md_palettes;

		$this->assertSame( 'light', $palettes->scheme( 'default' ) );
		$this->assertSame( array(), $palettes->alternate( 'default' ) );
		$this->assertSame( $this->palette( null ), $this->palette( $palettes->source( 'default', 'alternate' ) ) );
		$this->assertFalse( $palettes->differs( 'default' ) );
		$this->assertFalse( $palettes->follows( 'default' ) );
	}

	public function test_the_alternate_palette_replaces_only_the_colors_it_sets() {
		md_test_set_settings( array( 'colors' => array( 'alternate' => $this->dark_alternate() ) ) );
		$palettes = new md_palettes;
		$alternate = $this->palette( $palettes->source( 'default', 'alternate' ) );
		$main = $this->palette( $palettes->source( 'default' ) );

		$this->assertSame( array( 'background' => '#101010', 'card' => '#181818', 'text-main' => '#EEEEEE' ), $palettes->alternate( 'default' ) );
		$this->assertSame( '#101010', $alternate['background'] );
		$this->assertSame( $main['primary'], $alternate['primary'] );
		$this->assertSame( $this->palette( null ), $main );
		$this->assertSame( 'dark', $palettes->scheme( 'default', 'alternate' ) );
	}

	public function test_the_alternate_palette_sets_additional_colors_too() {
		md_test_set_settings( array( 'colors' => array(
			'custom' => array(
				array( 'name' => 'Blue Tint', 'key' => 'blue-tint', 'hex' => '#D6E6EF' ),
				array( 'name' => 'Sand', 'hex' => '#EFE1C2' )
			),
			'alternate' => array(
				'blue-tint' => array( 'hex' => '#14232C' ),
				'background' => array( 'hex' => '#101010' )
			)
		) ) );
		$palettes = new md_palettes;
		$main = $palettes->source( 'default' );
		$alternate = $palettes->source( 'default', 'alternate' );

		$this->assertSame( '#14232C', $alternate['colors']['custom'][0]['hex'] );
		$this->assertSame( '#EFE1C2', $alternate['colors']['custom'][1]['hex'] );
		$this->assertSame( '#D6E6EF', $main['colors']['custom'][0]['hex'] );
		$this->assertArrayNotHasKey( 'blue-tint', $alternate['colors']['palette'] );
		$this->assertSame( '#101010', $alternate['colors']['palette']['background']['hex'] );
	}

	public function test_a_dark_main_with_a_light_alternate_differs_too() {
		md_test_set_settings( array( 'colors' => array(
			'palette' => $this->dark_alternate(),
			'alternate' => array( 'background' => array( 'hex' => '#FAFAFA' ), 'text-main' => array( 'hex' => '#111111' ) )
		) ) );
		$palettes = new md_palettes;

		$this->assertSame( 'dark', $palettes->scheme( 'default' ) );
		$this->assertSame( 'light', $palettes->scheme( 'default', 'alternate' ) );
		$this->assertTrue( $palettes->differs( 'default' ) );
	}

	public function test_two_palettes_in_the_same_scheme_dont_follow_the_device() {
		md_test_set_settings( array( 'colors' => array( 'alternate' => array( 'primary' => array( 'hex' => '#0055AA' ) ) ) ) );
		$palettes = new md_palettes;

		$this->assertSame( array( 'primary' => '#0055AA' ), $palettes->alternate( 'default' ) );
		$this->assertFalse( $palettes->differs( 'default' ) );
		$this->assertFalse( $palettes->follows( 'default' ) );
	}

	public function test_differing_palettes_follow_the_device_unless_set_to_main() {
		md_test_set_settings( array( 'colors' => array( 'alternate' => $this->dark_alternate() ) ) );

		$this->assertTrue( ( new md_palettes )->follows( 'default' ) );

		md_test_set_settings( array( 'colors' => array( 'alternate' => $this->dark_alternate(), 'light_dark' => 'main' ) ) );

		$this->assertFalse( ( new md_palettes )->follows( 'default' ) );
	}

	public function test_the_opposite_palette_is_a_readable_other_scheme() {
		md_test_set_settings( array() );
		$draft = ( new md_design_colors )->opposite();

		$this->assertArrayNotHasKey( 'white', $draft );
		$this->assertFalse( md_color_is_light( $draft['background'] ) );
		$this->assertTrue( md_color_is_light( $draft['text-main'] ) );
		$this->assertGreaterThanOrEqual( 4.5, md_color_contrast( $draft['primary'], $draft['background'] ) );
	}

	public function test_the_dark_draft_keeps_links_fills_and_cards_readable() {
		md_test_set_settings( array() );
		$draft = ( new md_design_colors )->opposite();

		foreach ( array( 'background', 'surface', 'card' ) as $area ) {
			$this->assertGreaterThanOrEqual( 4.5, md_color_contrast( $draft['primary'], $draft[$area] ), "Links on $area" );
			$this->assertGreaterThanOrEqual( 4.5, md_color_contrast( $draft['button'], $draft[$area] ), "Outline buttons on $area" );
		}

		$this->assertGreaterThanOrEqual( 4.5, md_color_contrast( '#1E1E1E', $draft['button'] ), 'Dark label on Button' );
		$this->assertGreaterThanOrEqual( 3, md_color_contrast( $draft['secondary'], $draft['background'] ), 'Secondary on the page' );
		$this->assertGreaterThanOrEqual( 4.5, md_color_contrast( '#FFFFFF', $draft['secondary'] ), 'White text on Secondary' );

		$this->assertGreaterThanOrEqual( 1.12, md_color_contrast( $draft['card'], $draft['background'] ) );
	}

	public function test_outline_buttons_use_the_button_color_only_when_it_reads_on_the_page() {
		$render = new ReflectionMethod( 'md_css', 'render' );
		md_test_set_settings( array() );

		$this->assertStringContainsString( '--md-action-outline: var(--md-color-button);', $render->invoke( new md_css, 'style' ) );

		md_test_set_settings( array( 'colors' => array( 'palette' => array( 'button' => array( 'hex' => '#FFD21F' ) ) ) ) );

		$this->assertStringContainsString( '--md-action-outline: var(--md-color-text);', $render->invoke( new md_css, 'style' ) );
	}

	public function test_the_alternate_and_light_and_dark_setting_change_no_css() {
		$render = new ReflectionMethod( 'md_css', 'render' );
		md_test_set_settings( array() );
		$plain = $render->invoke( new md_css, 'style' );
		md_test_set_settings( array( 'colors' => array( 'alternate' => $this->dark_alternate(), 'light_dark' => 'main' ) ) );

		$this->assertSame( $plain, $render->invoke( new md_css, 'style' ) );
	}

	public function test_a_scheme_compiles_its_colors_and_color_scheme() {
		md_test_set_settings( array( 'colors' => array( 'alternate' => $this->dark_alternate() ) ) );
		$palettes = new md_palettes;
		$render = new ReflectionMethod( 'md_css', 'render' );
		$dark = $render->invoke( new md_css( 'default', $palettes->source( 'default', 'alternate' ) ), 'style' );
		$light = $render->invoke( new md_css, 'style' );

		$this->assertStringContainsString( '--md-color-scheme: dark;', $dark );
		$this->assertStringContainsString( '--md-color-scheme: light;', $light );
	}

	public function test_flip_and_readable() {
		$this->assertFalse( md_color_is_light( md_color_flip( '#F4F1EA' ) ) );
		$this->assertTrue( md_color_is_light( md_color_flip( '#1C1A17' ) ) );
		$this->assertGreaterThanOrEqual( 4.5, md_color_contrast( md_color_readable( '#AE2525', '#121212' ), '#121212' ) );
		$this->assertSame( '#1E1E1E', md_color_readable( '#1E1E1E', '#FFFFFF' ), 'A color that already reads is left alone.' );
	}

	public function test_hsl_round_trips() {
		foreach ( array( '#AE2525', '#1C1A17', '#FFFFFF', '#000000' ) as $hex )
			$this->assertSame( $hex, md_color_from_hsl( md_color_hsl( $hex ) ) );

		$this->assertSame( '#FFFFFF', md_color_from_hsl( md_color_hsl( '#fff' ) ) );
	}

	public function test_preview_needs_a_palette_and_the_right_to_edit() {
		md_test_set_settings( array() );
		$palettes = new md_palettes;
		$_GET['md_palette'] = 'alternate';

		$GLOBALS['__test_capabilities']['edit_theme_options'] = false;
		$this->assertSame( array(), $palettes->preview() );

		$GLOBALS['__test_capabilities']['edit_theme_options'] = true;
		$this->assertSame( array( 'style' => 'default', 'palette' => 'alternate' ), $palettes->preview() );

		$_GET['md_palette'] = 'dark';
		$this->assertSame( array(), $palettes->preview() );
		unset( $_GET['md_palette'] );
	}
}
