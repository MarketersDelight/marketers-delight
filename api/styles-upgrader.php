<?php
/**
 * Install style .zip files into md-styles with MD's upgrader. Use
 * md_styles::install() rather than this class directly.
 *
 * @since 6.3
 */

require_once MD_DIR . 'api/upgrader.php';

class MD_Style_Upgrader extends MD_Upgrader {

	private $styles;
	protected $type = 'style';
	protected $backup = 'md-styles';

	/**
	 * Install into the folder of the given md_styles.
	 *
	 * @since 6.3
	 */

	public function __construct( $skin, $styles ) {
		parent::__construct( $skin );

		$this->styles = $styles;
	}

	/**
	 * Strings for the upgrader's messages.
	 *
	 * @since 6.3
	 */

	public function install_strings() {
		$this->strings['no_package'] = __( 'Installation package not available.', 'md' );
		$this->strings['downloading_package'] = sprintf( __( 'Downloading installation package from %s&#8230;', 'md' ), '<span class="code">%s</span>' );
		$this->strings['unpack_package'] = __( 'Unpacking the package&#8230;', 'md' );
		$this->strings['installing_package'] = __( 'Installing the style&#8230;', 'md' );
		$this->strings['remove_old'] = __( 'Removing the current style&#8230;', 'md' );
		$this->strings['remove_old_failed'] = __( 'Could not remove the current style.', 'md' );
		$this->strings['no_files'] = __( 'The style contains no files.', 'md' );
		$this->strings['process_failed'] = __( 'Style installation failed.', 'md' );
		$this->strings['process_success'] = __( 'Style installed successfully.', 'md' );
		$this->strings['process_success_specific'] = __( 'Successfully installed the style <strong>%1$s %2$s</strong>.', 'md' );
		$this->strings['one_folder'] = __( 'The ZIP must contain one style folder.', 'md' );
		$this->strings['valid_folder'] = __( 'The ZIP must contain one valid style folder.', 'md' );
	}

	/**
	 * Styles install into md-styles.
	 *
	 * @since 6.3
	 */

	protected function folder() {
		return $this->styles->dir();
	}

	/**
	 * A style folder is valid when its style.json checks out for its slug.
	 *
	 * @since 6.3
	 */

	protected function validate( $directory, $slug ) {
		return $this->styles->package( $directory, $slug );
	}

	/**
	 * The error for an upload of an installed style.
	 *
	 * @since 6.3
	 */

	protected function exists_error( $slug, $directory ) {
		$uploaded = $this->styles->package( trailingslashit( $directory ) . $slug, $slug );

		return $this->styles->exists_error( $slug, $uploaded );
	}
}
