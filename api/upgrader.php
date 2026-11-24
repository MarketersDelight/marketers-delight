<?php

require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

/**
 * Install a folder from a ZIP into one of MD's folders with WordPress's
 * upgrader: Drop-ins (MD_Dropin_Upgrader) and styles (MD_Style_Upgrader).
 * Each type sets where it installs, what makes it valid and its wording.
 *
 * @since 6.3
 */

abstract class MD_Upgrader extends WP_Upgrader {

	public $new_data = array();
	public $installed = '';
	public $replaced = false;
	protected $expected = '';
	protected $type = '';
	protected $backup = '';
	private $staged_package = '';

	/**
	 * Messages, including `one_folder` and `valid_folder` for a ZIP that
	 * doesn't hold one valid folder.
	 *
	 * @since 6.3
	 */

	abstract public function install_strings();

	/**
	 * The folder packages install into, one subfolder each.
	 *
	 * @since 6.3
	 */

	abstract protected function folder();

	/**
	 * A staged package's details, or a WP_Error when it isn't a valid one.
	 *
	 * @since 6.3
	 */

	abstract protected function validate( $directory, $slug );

	/**
	 * The error for an upload of an installed one, with the current and
	 * uploaded details the installer compares.
	 *
	 * @since 6.3
	 */

	abstract protected function exists_error( $slug, $directory );

	/**
	 * Install from a local ZIP or a package URL. Without `overwrite_package`,
	 * an installed one returns the exists_error() of its type.
	 *
	 * @since 5.4
	 */

	public function install( $package, $args = array() ) {
		$parsed_args = wp_parse_args( $args, array( 'overwrite_package' => false ) );

		$this->installed = $this->expected = '';
		$this->replaced = false;

		$this->init();
		$this->install_strings();

		$connected = $this->fs_connect( array( WP_CONTENT_DIR, $this->folder() ) );

		if ( ! $connected || is_wp_error( $connected ) )
			return $connected;

		$downloaded = '';

		if ( preg_match( '#^https?://#i', (string) $package ) ) {
			$downloaded = $this->download_package( $package );

			if ( is_wp_error( $downloaded ) )
				return $downloaded;

			$package = $downloaded;
		}

		$working_directory = parent::unpack_package( $package, false );

		if ( is_wp_error( $working_directory ) ) {
			$this->delete_download( $downloaded );

			return $working_directory;
		}

		global $wp_filesystem;

		$directory = str_replace( trailingslashit( $wp_filesystem->wp_content_dir() ), trailingslashit( WP_CONTENT_DIR ), $working_directory );

		$slug = $this->discover_package( $directory );

		if ( ! is_wp_error( $slug ) && ! $parsed_args['overwrite_package'] && is_dir( $this->folder() . "/$slug" ) )
			$slug = $this->exists_error( $slug, $directory );

		if ( is_wp_error( $slug ) ) {
			$wp_filesystem->delete( $working_directory, true );
			$this->delete_download( $downloaded );

			return $slug;
		}

		$this->expected = $slug;
		$this->installed = $slug;
		$this->staged_package = $working_directory;
		$this->replaced = is_dir( $this->folder() . "/$slug" );

		add_filter( 'upgrader_source_selection', array( $this, 'check_package' ) );

		$hook_extra = array( 'type' => $this->type, 'action' => 'install' );

		if ( $this->replaced )
			$hook_extra['temp_backup'] = array( 'slug' => $slug, 'src' => $this->folder(), 'dir' => $this->backup );

		$result = $this->run( array(
			'package' => $package,
			'destination' => $this->folder() . '/' . $slug,
			'clear_destination' => $parsed_args['overwrite_package'],
			'clear_working' => true,
			'hook_extra' => $hook_extra
		) );

		remove_filter( 'upgrader_source_selection', array( $this, 'check_package' ) );

		if ( $wp_filesystem->exists( $working_directory ) )
			$wp_filesystem->delete( $working_directory, true );

		$this->staged_package = '';
		$this->delete_download( $downloaded );

		if ( ! $result || is_wp_error( $result ) )
			return $result;

		if ( $this->replaced )
			do_action( 'upgrader_overwrote_package', $package, $this->new_data, $this->type );

		return true;
	}

	/**
	 * Remove a package downloaded from a URL.
	 *
	 * @since 6.2
	 */

	private function delete_download( $file ) {
		if ( $file && is_file( $file ) )
			wp_delete_file( $file );
	}

	/**
	 * Identify a manual upload by its single top-level folder.
	 *
	 * @since 6.0.1
	 *
	 * @param string $directory Local path to the unpacked ZIP contents.
	 * @return string|WP_Error Validated slug or a package validation error.
	 */

	protected function discover_package( $directory ) {
		$entries = is_dir( $directory ) && ! is_link( $directory ) ? scandir( $directory ) : false;
		$entries = $entries === false ? array() : array_values( array_diff( $entries, array( '.', '..', '__MACOSX' ) ) );

		if ( count( $entries ) !== 1 )
			return new WP_Error( 'invalid_folder_structure', $this->strings['one_folder'] );

		$slug = $entries[0];
		$folder = trailingslashit( $directory ) . $slug;

		if ( ! preg_match( '/^[a-z0-9_-]+$/', $slug ) || ! is_dir( $folder ) || is_link( $folder ) )
			return new WP_Error( 'invalid_folder_structure', $this->strings['valid_folder'] );

		$details = $this->validate( $folder, $slug );

		return is_wp_error( $details ) ? $details : $slug;
	}

	/**
	 * Reuse the manual upload already unpacked for slug discovery.
	 *
	 * @since 6.0.1
	 */

	public function unpack_package( $package, $delete_package = true ) {
		if ( $this->staged_package ) {
			$directory = $this->staged_package;
			$this->staged_package = '';

			return $directory;
		}

		return parent::unpack_package( $package, $delete_package );
	}

	/**
	 * Make sure the staged package is valid before it's installed.
	 *
	 * @since 5.4
	 */

	public function check_package( $source ) {
		global $wp_filesystem;

		$this->new_data = array();

		if ( is_wp_error( $source ) )
			return $source;

		$content_dir = trailingslashit( $wp_filesystem->wp_content_dir() );
		$working_directory = str_replace( $content_dir, trailingslashit( WP_CONTENT_DIR ), $source );

		if ( $working_directory === $source && strpos( $source, trailingslashit( WP_CONTENT_DIR ) ) !== 0 )
			return new WP_Error( 'invalid_package_source', __( 'Could not inspect the package.', 'md' ) );

		$data = $this->validate( $working_directory, $this->expected );

		if ( is_wp_error( $data ) )
			return $data;

		$this->new_data = $data;

		return $source;
	}

}
