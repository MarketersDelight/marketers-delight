<?php
/**
 * Tests building design values from a given set of design groups (6.3 step 1),
 * the seam styles compile through.
 *
 * @since 6.3
 */

class DesignSourceTest extends MD_TestCase {

	private function site() {
		return array(
			'colors' => array(
				'palette' => array( 'primary' => array( 'hex' => '#AA0000' ) ),
				'site' => array( 'link_color' => 'primary' )
			),
			'typography' => array(
				'h1' => array( 'font_family' => 'Georgia, serif', 'letter_spacing' => -1 )
			),
			'effects' => array(
				'border_radius' => 4,
				'shadow_color' => 'primary',
				'button_case' => 'uppercase'
			),
			'logo' => array(
				'image' => 'logo.png',
				'site_title' => array( 'font_size' => array( 'desktop' => 40 ) )
			),
			'settings' => array( 'width' => array( 'content' => 700 ) ),
			'header' => array( 'submenu_width' => 260 )
		);
	}

	private function everything( $design ) {
		$values = $design->values();

		return array(
			'values' => $values,
			'fonts' => $design->fonts( $values ),
			'effects' => $design->effects(),
			'buttons' => $design->buttons(),
			'widths' => $design->widths( $values )
		);
	}

	public function test_the_sites_own_design_groups_as_a_source_give_the_same_values() {
		$site = $this->site();
		md_test_set_settings( $site );
		$source = array(
			'colors' => $site['colors'],
			'typography' => $site['typography'],
			'effects' => $site['effects'],
			'logo' => array( 'site_title' => $site['logo']['site_title'] )
		);

		$this->assertSame( $this->everything( new md_design ), $this->everything( new md_design( $source ) ) );
	}

	public function test_a_source_gives_md_defaults_for_design_groups_it_doesnt_hold() {
		md_test_set_settings( $this->site() );
		$site = $this->everything( new md_design );
		$defaults = $this->everything( new md_design( array() ) );
		$style = $this->everything( new md_design( array(
			'colors' => array( 'palette' => array( 'primary' => array( 'hex' => '#123456' ) ) ),
			'effects' => array( 'border_radius' => 0 )
		) ) );

		$this->assertSame( '#123456', $style['values']['colors']['palette']['primary'] );
		$this->assertSame( '0px', $style['effects']['border_radius'] );
		$this->assertSame( '', $style['buttons']['text_transform'] );
		$this->assertSame( $defaults['values']['typography'], $style['values']['typography'] );
		$this->assertNotSame( $site['values']['typography'], $style['values']['typography'] );
		$this->assertSame( $site['widths'], $style['widths'] );
		$this->assertSame( $site['values']['header'], $style['values']['header'] );
		$this->assertSame( 'logo.png', $style['values']['logo']['image'] );
	}

	public function test_logo_text_styles_come_from_the_source_and_the_rest_from_the_site() {
		md_test_set_settings( $this->site() );
		$values = ( new md_design( array(
			'logo' => array( 'site_title' => array( 'font_size' => array( 'desktop' => 28 ) ) )
		) ) )->values();

		$this->assertEquals( 28, $values['logo']['site_title']['font_size']['desktop'] );
		$this->assertSame( 'logo.png', $values['logo']['image'] );
	}

	public function test_palette_keys_resolve_against_the_sources_palette() {
		md_test_set_settings( $this->site() );
		$style = new md_design_colors( array( 'colors' => array( 'palette' => array( 'primary' => array( 'hex' => '#123456' ) ) ) ) );

		$this->assertSame( '#123456', $style->hex( 'primary' ) );
		$this->assertSame( '#AA0000', ( new md_design_colors )->hex( 'primary' ) );
		$effects = ( new md_design( array(
			'colors' => array( 'palette' => array( 'primary' => array( 'hex' => '#123456' ) ) ),
			'effects' => array( 'shadow_color' => 'primary' )
		) ) )->effects();

		$this->assertSame( '#123456', $effects['shadow_color'] );
		$this->assertSame( '#AA0000', ( new md_design )->effects()['shadow_color'] );
	}

	public function test_md_color_hex_keeps_its_behaviour() {
		md_test_set_settings( $this->site() );

		$this->assertSame( '', md_color_hex( '' ) );
		$this->assertSame( '#abc', md_color_hex( '#abc' ) );
		$this->assertSame( '#AA0000', md_color_hex( 'primary' ) );
		$this->assertSame( 'no-such-key', md_color_hex( 'no-such-key' ) );
	}

	public function test_missing_keys_in_a_source_fall_to_defaults_not_the_site() {
		md_test_set_settings( $this->site() );
		$effects = ( new md_design( array( 'effects' => array( 'border_width' => 2 ) ) ) )->effects();

		$this->assertSame( '8px', $effects['border_radius'] );
	}
}
