<?php

require_once dirname( __DIR__ ) . '/upgrader.php';
require_once __DIR__ . '/upgrader-skin.php';

/**
 * Install and update Drop-ins with WordPress's upgrader. Use
 * md_install_dropin() and md_upgrade_dropins() rather than this class
 * directly.
 *
 * @since 5.4
 */

class MD_Dropin_Upgrader extends MD_Upgrader {

	protected $type = 'dropin';
	protected $backup = 'dropins';

	/**
	 * Set strings for various parts of the Upgrader interface (thanks, Core!)
	 *
	 * @since 5.4
	 */

	public function upgrade_strings() {
		$this->strings['up_to_date'] = __( 'The Drop-in is at the latest version.', 'md' );
		$this->strings['no_package'] = __( 'Update package not available.', 'md' );
		$this->strings['downloading_package'] = sprintf( __( 'Downloading update from %s&#8230;', 'md' ), '<span class="code">%s</span>' );
		$this->strings['unpack_package'] = __( 'Unpacking the update&#8230;', 'md' );
		$this->strings['remove_old'] = __( 'Removing the old version of the Drop-in&#8230;', 'md' );
		$this->strings['remove_old_failed'] = __( 'Could not remove the old Drop-in.', 'md' );
		$this->strings['process_failed'] = __( 'Drop-in update failed.', 'md' );
		$this->strings['process_success'] = __( 'Drop-in updated successfully.', 'md' );
		$this->strings['process_bulk_success'] = __( 'Drop-ins updated successfully.', 'md' );
		$this->strings['skin_before_update_header'] = __( 'Updating Drop-in %1$s (%2$d/%3$d)', 'md' );
	}

	/**
	 * Set strings for various parts of the Upgrader interface (thanks, Core!)
	 *
	 * @since 5.4
	 */

	public function install_strings() {
		$this->strings['no_package'] = __( 'Installation package not available.', 'md' );
		$this->strings['downloading_package'] = sprintf( __( 'Downloading installation package from %s&#8230;', 'md' ), '<span class="code">%s</span>' );
		$this->strings['unpack_package'] = __( 'Unpacking the package&#8230;', 'md' );
		$this->strings['installing_package'] = __( 'Installing the Drop-in&#8230;', 'md' );
		$this->strings['remove_old'] = __( 'Removing the current Drop-in&#8230;', 'md' );
		$this->strings['remove_old_failed'] = __( 'Could not remove the current Drop-in.', 'md' );
		$this->strings['no_files'] = __( 'The Drop-in contains no files.', 'md' );
		$this->strings['process_failed'] = __( 'Drop-in installation failed.', 'md' );
		$this->strings['process_success'] = __( 'Drop-in installed successfully.', 'md' );
		$this->strings['process_success_specific'] = __( 'Successfully installed the Drop-in <strong>%1$s %2$s</strong>.', 'md' );
		$this->strings['one_folder'] = __( 'The ZIP must contain one Drop-in folder.', 'md' );
		$this->strings['valid_folder'] = __( 'The ZIP must contain one valid Drop-in folder.', 'md' );
	}

	/**
	 * Drop-ins install into md-dropins.
	 *
	 * @since 6.3
	 */

	protected function folder() {
		return MD_INSTALLED_DROPINS;
	}

	/**
	 * A Drop-in is valid when its main file and details check out.
	 *
	 * @since 6.3
	 */

	protected function validate( $directory, $slug ) {
		return md_validate_dropin_package( $directory, $slug );
	}

	/**
	 * Update several Drop-ins in one run with one skin, with maintenance
	 * mode on while any active Drop-in's files are replaced.
	 *
	 * @since 6.2
	 */

	public function bulk_upgrade( $slugs, $args = array() ) {
		$this->init();
		$this->bulk = true;
		$this->upgrade_strings();

		$current = md_dropin_updates();
		$results = array();

		add_filter( 'upgrader_source_selection', array( $this, 'check_package' ) );

		$this->skin->header();
		$this->skin->done_header = true;

		$connected = $this->fs_connect( array( WP_CONTENT_DIR, MD_INSTALLED_DROPINS ) );

		if ( ! $connected ) {
			$this->skin->footer();
			remove_filter( 'upgrader_source_selection', array( $this, 'check_package' ) );

			return false;
		}

		$this->skin->bulk_header();

		$maintenance = false;

		foreach ( $slugs as $slug )
			if ( md_has( $slug ) && ! empty( $current["$slug/$slug.php"] ) )
				$maintenance = true;

		if ( $maintenance )
			$this->maintenance_mode( true );

		$this->update_count = count( $slugs );
		$this->update_current = 0;

		foreach ( $slugs as $slug ) {
			$this->update_current++;
			$path = "$slug/$slug.php";
			$details = md_get_dropin_details( $slug );

			if ( method_exists( $this->skin, 'set_dropin' ) )
				$this->skin->set_dropin( $slug, $details ? $details['Name'] : $slug );

			if ( ! $details || empty( $current[$path]['package'] ) || ! is_string( $current[$path]['package'] ) ) {
				$this->skin->set_result( 'up_to_date' );
				$this->skin->before();
				$this->skin->feedback( 'up_to_date' );
				$this->skin->after();
				$results[$slug] = true;

				continue;
			}

			$this->expected = $slug;

			$result = $this->run( array(
				'package' => $current[$path]['package'],
				'destination' => MD_INSTALLED_DROPINS . "/$slug",
				'clear_destination' => true,
				'clear_working' => true,
				'is_multi' => true,
				'hook_extra' => array(
					'dropin' => $path,
					'type' => 'dropin',
					'action' => 'update',
					'temp_backup' => array( 'slug' => $slug, 'src' => MD_INSTALLED_DROPINS, 'dir' => $this->backup )
				)
			) );

			$results[$slug] = is_array( $result ) ? true : $result;

			if ( false === $result )
				break;
		}

		$this->maintenance_mode( false );

		$this->skin->bulk_footer();
		$this->skin->footer();

		remove_filter( 'upgrader_source_selection', array( $this, 'check_package' ) );

		return $results;
	}

	/**
	 * The error for an upload of an installed Drop-in, with the current
	 * and uploaded details the replace screen compares.
	 *
	 * @since 6.2
	 */

	protected function exists_error( $slug, $directory ) {
		$current = md_get_dropin_details( $slug );
		$uploaded = md_read_dropin_details( trailingslashit( $directory ) . $slug, $slug );
		$keys = array( 'Name', 'Version', 'Author', 'RequiresWP', 'RequiresPHP', 'RequiresMD' );
		$data = array( 'slug' => $slug, 'current' => array(), 'uploaded' => array() );

		foreach ( $keys as $key ) {
			$data['current'][$key] = $current ? $current[$key] : '';
			$data['uploaded'][$key] = $uploaded ? $uploaded[$key] : '';
		}

		return new WP_Error( 'md_dropin_exists', __( 'This Drop-in is already installed.', 'md' ), $data );
	}


}
