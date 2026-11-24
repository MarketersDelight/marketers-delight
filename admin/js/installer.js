( function( $ ) {

	var MDInstaller = function( panel ) {
		this.panel = panel;
		this.config = panel.data( 'installer' );
		this.text = this.config.text;
		this.form = panel.find( '.md-installer-form' );
		this.input = this.form.find( 'input[type="file"]' );
		this.submit = this.form.find( 'input[type="submit"]' );
		this.results = panel.find( '.md-installer-results' );

		this.upload();
	};

	MDInstaller.format = function( string, value ) {
		return string.replace( '%s', value ).replace( '%d', value );
	};

	MDInstaller.queue = function( jobs ) {
		var done = $.Deferred(),
			index = 0;

		function next() {
			if ( index >= jobs.length ) {
				done.resolve();
				return;
			}

			jobs[index++]().always( next );
		}

		next();

		return done.promise();
	};

	MDInstaller.prototype = {

		install: function( data ) {
			var formData = new FormData();

			formData.append( 'action', this.config.action );
			formData.append( 'nonce', this.config.nonce );

			$.each( data, function( key, value ) {
				formData.append( key, value );
			} );

			return $.ajax( {
				url: ajaxurl,
				type: 'POST',
				dataType: 'json',
				data: formData,
				contentType: false,
				processData: false
			} );
		},

		error: function( request ) {
			var json = request.responseJSON;

			return json && json.data ? json.data : { message: this.text.failed };
		},

		upload: function() {
			var self = this,
				text = this.text;

			this.input.on( 'change', function() {
				self.submit.prop( 'disabled', ! this.files.length );
			} );

			this.form.on( 'submit', function( e ) {
				var files = $.makeArray( self.input.prop( 'files' ) );

				e.preventDefault();

				if ( ! files.length )
					return;

				self.submit.prop( 'disabled', true );
				self.input.prop( 'disabled', true );
				self.results.prop( 'hidden', false );

				MDInstaller.queue( $.map( files, function( file ) {
					var row = $( '<tr class="md-installer-result"><td><strong></strong></td><td class="md-installer-current">—</td><td class="md-installer-uploaded">—</td><td class="md-installer-requires">—</td><td><span class="md-installer-status"></span></td></tr>' );

					self.state( row, 'busy' );
					row.data( 'file', file ).find( 'strong' ).text( file.name );
					row.find( '.md-installer-status' ).text( text.installing );

					self.results.find( 'tbody' ).append( row );

					return function() {
						return self.uploadOne( file, row, false );
					};
				} ) ).always( function() {
					self.input.val( '' ).prop( 'disabled', false );
				} );
			} );

			this.results.on( 'click', '.md-installer-replace-all', function() {
				var waiting = self.results.find( '.md-installer-result.is-exists' );

				if ( text.replaceAllConfirm && ! confirm( MDInstaller.format( text.replaceAllConfirm, waiting.length ) ) )
					return;

				MDInstaller.queue( waiting.map( function() {
					var row = $( this );

					return function() {
						return self.uploadOne( row.data( 'file' ), row, true );
					};
				} ).get() );
			} );
		},

		actions: function() {
			var results = this.results,
				waiting = results.find( '.md-installer-result.is-exists' ).length,
				busy = results.find( '.md-installer-result.is-busy' ).length,
				all = results.find( '.md-installer-replace-all' ),
				refresh = results.find( '.md-installer-refresh' );

			all.text( MDInstaller.format( this.text.replaceAll, waiting ) ).prop( 'hidden', busy || waiting < 2 );
			refresh.prop( 'hidden', busy || ! results.find( '.is-new' ).length );
			results.find( '.md-installer-results-actions' ).prop( 'hidden', all.prop( 'hidden' ) && refresh.prop( 'hidden' ) );
			results.prop( 'hidden', ! results.find( '.md-installer-result' ).length );
		},

		uploadOne: function( file, row, overwrite ) {
			var self = this;

			this.state( row, 'busy' );
			row.find( '.md-installer-status' ).text( this.text.installing );
			row.find( '.md-installer-buttons' ).remove();
			this.actions();

			return this.install( { file: file, overwrite: overwrite ? 1 : '' } ).done( function( response ) {
				self.installed( row, response.data );
			} ).fail( function( request ) {
				var error = self.error( request );

				if ( request.status === 409 && error.data )
					self.compare( file, row, error.data );
				else {
					self.state( row, 'error' );
					row.find( '.md-installer-status' ).text( error.message );
				}
			} ).always( function() {
				self.actions();
			} );
		},

		state: function( row, state ) {
			row.removeClass( 'is-busy is-done is-error is-exists' ).addClass( 'is-' + state );
		},

		installed: function( row, data ) {
			var status = row.find( '.md-installer-status' );

			this.state( row, 'done' );
			row.toggleClass( 'is-new', ! data.replaced );
			row.find( 'strong' ).text( data.name );
			row.find( '.md-installer-uploaded' ).text( data.version );
			status.text( data.replaced ? this.text.replaced : this.text.installed );

			this.panel.trigger( 'md-installer-installed', [ row, data ] );
		},

		compare: function( file, row, data ) {
			var self = this,
				text = this.text;

			this.state( row, 'exists' );
			row.find( 'strong' ).text( data.current.Name || file.name );
			row.find( '.md-installer-current' ).text( data.current.Version || '—' );
			row.find( '.md-installer-uploaded' ).text( data.uploaded.Version || '—' );
			row.find( '.md-installer-requires' ).text( data.uploaded.RequiresMD || '—' );
			row.find( '.md-installer-status' ).text( text.exists ).after(
				$( '<span class="md-installer-buttons"></span>' ).append(
					$( '<button type="button" class="button button-small button-primary"></button>' ).text( text.replace ).on( 'click', function() {
						self.uploadOne( file, row, true );
					} ),
					$( '<button type="button" class="button button-small"></button>' ).text( text.cancel ).on( 'click', function() {
						row.remove();
						self.actions();
					} )
				)
			);
		}

	};

	window.MDInstaller = MDInstaller;

	$( function() {
		$( '.md-installer' ).each( function() {
			new MDInstaller( $( this ) );
		} );

		$( document ).on( 'click', '.md-installer-toggle', function() {
			var button = $( this ),
				panel = $( '#' + button.attr( 'aria-controls' ) ),
				open = button.attr( 'aria-expanded' ) !== 'true';

			button.attr( 'aria-expanded', open ? 'true' : 'false' );
			panel.prop( 'hidden', ! open );

			if ( open )
				panel.find( 'input[type="file"]' ).trigger( 'focus' );
		} );
	} );

} )( jQuery );
