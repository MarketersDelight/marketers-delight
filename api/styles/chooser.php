<?php
/**
 * The Style Chooser's front end: the default style's alternate palette file, a
 * head script that applies a visitor's saved choice before the first paint, and
 * the header item. The layer files come from md_css::compile_layers().
 *
 * @since 6.3
 */

class md_style_chooser {

	private $compiled;

	/**
	 * Find layer files through the compiled assets.
	 *
	 * @since 6.3
	 */

	public function __construct() {
		$this->compiled = new md_compiled_assets;
	}

	/**
	 * Load the palette file with the stylesheets, and the head script after them.
	 *
	 * @since 6.3
	 */

	public function init() {
		add_action( 'wp_enqueue_scripts', array( $this, 'palette_file' ), 11 );
		add_action( 'wp_enqueue_scripts', array( $this, 'script' ), 20 );
		add_action( 'wp_head', array( $this, 'head_script' ), 11 );
		add_filter( 'md_js_templates', array( $this, 'js' ) );
	}

	/**
	 * Whether a Header builder row uses the Style Chooser.
	 *
	 * @since 6.3
	 */

	public function used() {
		$rows = md_setting( array( 'header', 'builder' ), array() );
		$used = false;

		foreach ( (array) $rows as $row )
			if ( is_array( $row ) && ( $row['builder_type'] ?? '' ) === 'style_chooser' )
				$used = true;

		return $used;
	}

	/**
	 * Add the switching script to scripts.js when the item is used.
	 *
	 * @since 6.3
	 */

	public function js( $templates ) {
		if ( $this->used() )
			$templates['style-chooser'] = MD_DIR . 'features/header/js/style-chooser.php';

		return $templates;
	}

	/**
	 * Start the switching script on pages that can switch.
	 *
	 * @since 6.3
	 */

	public function script() {
		if ( $this->used() && $this->data() )
			wp_add_inline_script( 'marketers-delight', 'MD.style_chooser();' );
	}

	/**
	 * The default style's alternate palette, for visitors who haven't picked another
	 * style: when it's the style's start, on their device's scheme, and when picked.
	 *
	 * @since 6.3
	 */

	public function palette_file() {
		$file = 'layer-' . md_active_style() . '-alternate.css';

		if ( $this->compiled->exists( $file ) )
			wp_enqueue_style( 'md-palette', $this->compiled->url( $file ), array(), $this->compiled->version( $file ) );
	}

	/**
	 * What the head script and the header item need: the default style and each
	 * other active style, with names, layer file URLs, light or dark for each
	 * palette and where it starts (device, main or alternate). Empty when there's nothing to choose.
	 *
	 * @since 6.3
	 */

	public function data() {
		$styles = new md_styles;
		$palettes = new md_palettes;
		$default = md_active_style();
		$data = array();
		$choices = array();

		foreach ( $styles->active_styles() as $slug ) {
			if ( $slug === $default )
				continue;

			$choice = array(
				'name' => $styles->name( $slug ),
				'main' => $this->file_url( "layer-$slug-main.css" ),
				'base' => $palettes->scheme( $slug ),
				'start' => $palettes->start( $slug )
			);

			if ( $palettes->differs( $slug ) ) {
				$choice['alternate'] = $this->file_url( "layer-$slug-alternate.css" );
				$choice['scheme'] = $palettes->scheme( $slug, 'alternate' );
			}

			if ( $choice['main'] )
				$choices[$slug] = $choice;
		}

		if ( $choices || $palettes->differs( $default ) )
			$data = array(
				'default' => $default,
				'name' => $styles->name( $default ),
				'base' => $palettes->scheme( $default ),
				'scheme' => $palettes->differs( $default ) ? $palettes->scheme( $default, 'alternate' ) : '',
				'start' => $palettes->start( $default ),
				'styles' => $choices
			);

		return $data;
	}

	/**
	 * A layer file's versioned URL, or empty when it hasn't been compiled.
	 *
	 * @since 6.3
	 */

	private function file_url( $file ) {
		$url = '';

		if ( $this->compiled->exists( $file ) ) {
			$version = $this->compiled->version( $file );
			$url = add_query_arg( 'ver', $version, $this->compiled->url( $file ) );
		}

		return $url;
	}

	/**
	 * Apply the visitor's saved style and light or dark pick (md-style, md-scheme), else the
	 * style's own start, before the page paints: mark <html> with data-md-style,
	 * data-md-palette and data-md-scheme, and write the chosen style's layer link.
	 *
	 * @since 6.3
	 */

	public function head_script() {
		$data = $this->data();

		if ( $data ) {
			$json = wp_json_encode( $data );

			echo "<script id=\"md-style-chooser\">\n" .
				"(function(c){\n" .
				"\tvar d=document.documentElement,s='',q='',o,p='';\n" .
				"\ttry{s=localStorage.getItem('md-style')||'';q=localStorage.getItem('md-scheme')||'';}catch(e){}\n" .
				"\to=c.styles[s]||c;\n" .
				"\tif(q==='light'||q==='dark')p=o.scheme===q?'alternate':'main';\n" .
				"\telse if(o.scheme&&(o.start==='alternate'||o.start==='device'&&matchMedia('(prefers-color-scheme: '+o.scheme+')').matches))p='alternate';\n" .
				"\tif(c.styles[s]){\n" .
				"\t\td.setAttribute('data-md-style',s);\n" .
				"\t\td.setAttribute('data-md-palette',p||'main');\n" .
				"\t\tdocument.write('<link rel=\"stylesheet\" id=\"md-layer\" href=\"'+o.main+'\">'+(p==='alternate'?'<link rel=\"stylesheet\" id=\"md-layer-palette\" href=\"'+o.alternate+'\">':''));\n" .
				"\t}\n" .
				"\telse if(p)d.setAttribute('data-md-palette',p);\n" .
				"\td.setAttribute('data-md-scheme',p==='alternate'?o.scheme:o.base);\n" .
				"\twindow.MDStyles=c;\n" .
				"})($json);\n" .
				"</script>\n";
		}
	}

	/**
	 * The header item: a light and dark toggle when the default style is the only
	 * choice, or a menu of styles with a light and dark switch. Nothing when
	 * visitors have nothing to choose.
	 *
	 * @since 6.3
	 */

	public function render( $field ) {
		$data = $this->data();
		$show_switch = ( $field['palette_switch'] ?? '' ) !== 'hide';
		$key = sanitize_key( $field['id'] ?? 'chooser' );
		$id = "md_style_menu_$key";
		$wrap_id = "md_style_chooser_$key";
		$trigger_only = ! empty( $field['trigger_only'] );
		$label = ! empty( $field['label'] ) ? $field['label'] : __( 'Style', 'md' );
		$show_name = ( $field['show_as'] ?? '' ) === 'name';
		$choices = array();
		$palettes = false;

		if ( $data ) {
			$choices[$data['default']] = $data['name'];
			$palettes = (bool) $data['scheme'];
		}

		foreach ( $data['styles'] ?? array() as $slug => $style ) {
			$choices[$slug] = $style['name'];
			$palettes = $palettes || ! empty( $style['scheme'] );
		}

		$palettes = $palettes && $show_switch;

		if ( count( $choices ) > 1 || $palettes )
			include md_template( 'features', 'header/style-chooser', true );
	}

}
