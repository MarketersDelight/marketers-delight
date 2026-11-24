( function( $ ) {

	var text = MDDropins.text,
		MDDropinsScreen = {

		init: function() {
			this.filters();
			this.installed();
			this.updates();
		},

		format: function( string, value ) {
			return string.replace( '%s', value ).replace( '%d', value );
		},

		filters: function() {
			var self = this,
				views = $( '.md-dropins-views' ),
				search = $( '#md_dropin_search' ),
				table = $( '.md-dropins-table' ),
				status = views.find( '.md-submenu-active' ).data( 'view' ) || 'all';

			if ( ! table.length )
				return;

			views.on( 'click', '[data-local]', function( e ) {
				if ( ! views.find( '.md-submenu-active' ).is( '[data-local]' ) )
					return;

				e.preventDefault();

				views.find( '.md-submenu-item' ).removeClass( 'md-submenu-active' ).removeAttr( 'aria-current' );

				$( this ).addClass( 'md-submenu-active' ).attr( 'aria-current', 'page' );

				status = $( this ).data( 'view' );

				self.filter( table, status, search.val() );
			} );

			search.on( 'input', function() {
				self.filter( table, status, search.val() );
			} );

			search.closest( 'form' ).on( 'submit', function( e ) {
				e.preventDefault();

				self.filter( table, status, search.val() );
			} );
		},

		filter: function( table, status, term ) {
			var shown = 0,
				url = new URL( window.location.href );

			term = $.trim( term || '' ).toLowerCase();

			table.find( 'tbody tr.md-dropin-row' ).each( function() {
				var row = $( this ),
					show = ( status === 'active' ? row.hasClass( 'is-active' ) : status === 'inactive' ? row.hasClass( 'is-inactive' ) : status === 'upgrade' ? row.hasClass( 'has-update' ) : true ) &&
						( ! term || String( row.attr( 'data-search' ) ).indexOf( term ) !== -1 );

				row.prop( 'hidden', ! show );
				row.next( '.md-dropin-notice-row' ).prop( 'hidden', ! show );

				if ( ! show )
					row.find( '.check-column input' ).prop( 'checked', false );

				shown += show ? 1 : 0;
			} );

			table.find( '.md-dropins-empty' ).prop( 'hidden', shown > 0 );
			table.find( 'thead .check-column input, tfoot .check-column input' ).prop( 'checked', false );

			$( '.md-dropins .displaying-num' ).text( this.format( shown === 1 ? text.item : text.items, shown ) );
			$( 'input[name="dropin_status"]' ).val( status );

			if ( status === 'all' )
				url.searchParams.delete( 'dropin_status' );
			else
				url.searchParams.set( 'dropin_status', status );

			if ( term )
				url.searchParams.set( 's', term );
			else
				url.searchParams.delete( 's' );

			window.history.replaceState( null, '', url.toString() );
		},

		installed: function() {
			$( '#md_dropin_upload' ).on( 'md-installer-installed', function( e, row, data ) {
				var status = row.find( '.md-installer-status' );

				if ( data.replaced )
					$( '.md-dropins-table tr[data-slug="' + data.slug + '"] .md-dropin-title .md-badge' ).text( data.version );
				else if ( data.active )
					status.text( text.activated );

				if ( data.activate_url )
					status.append( ' ', $( '<a class="button button-small"></a>' ).attr( 'href', data.activate_url ).text( text.activate ) );
			} );
		},

		updates: function() {
			var self = this;

			$( document ).on( 'click', '.md-update-row .md-update-button, .md-update-row .md-update-retry', function( e ) {
				var button = $( this ),
					row = button.closest( '.md-update-row' ),
					alert = button.data( 'md-alert' );

				e.preventDefault();

				if ( row.hasClass( 'is-updating' ) || ( alert && ! confirm( alert ) ) )
					return;

				self.updateRow( row ).done( function() {
					if ( row.data( 'md-update' ) === 'theme' || ! self.remaining().length )
						window.location.reload();
				} );
			} );

			$( document ).on( 'click', '.md-update-all', function( e ) {
				var button = $( this ),
					card = button.closest( '.md-updates-card' ),
					dropins = card.find( '.md-update-row[data-md-update="dropin"]' ).not( '.is-updated' ),
					theme = card.find( '.md-update-row[data-md-update="theme"]' ).not( '.is-updated' ),
					jobs = [];

				e.preventDefault();

				if ( button.prop( 'disabled' ) || ! confirm( text.updateAllConfirm ) )
					return;

				button.prop( 'disabled', true ).addClass( 'is-busy' ).text( text.updating );

				dropins.add( theme ).each( function() {
					var row = $( this );

					jobs.push( function() {
						return self.updateRow( row );
					} );
				} );

				MDInstaller.queue( jobs ).always( function() {
					if ( card.find( '.md-update-row.is-error' ).length ) {
						button.prop( 'disabled', false ).removeClass( 'is-busy' );
						self.counts( card );

						return;
					}

					window.location.reload();
				} );
			} );
		},

		remaining: function() {
			return $( '.md-update-row' ).not( '.is-updated' );
		},

		updateRow: function( row ) {
			var self = this,
				type = row.data( 'md-update' ),
				slug = row.data( 'slug' ),
				meta = row.find( '.md-update-meta' ),
				data = type === 'theme' ?
					{ action: 'update-theme', slug: slug, _ajax_nonce: MDDropins.updatesNonce } :
					{ action: 'md_update_dropin', slug: slug, nonce: MDDropins.nonce };

			row.removeClass( 'is-error' ).addClass( 'is-updating' ).attr( 'aria-busy', 'true' );
			row.find( '.md-update-error, .md-update-retry' ).remove();
			row.find( '.md-update-button' ).after( '<span class="md-spinner" aria-hidden="true"></span>' );

			return $.post( ajaxurl, data, null, 'json' ).then( function( response ) {
				if ( ! response || ! response.success )
					return $.Deferred().reject( { responseJSON: response } );

				var version = type === 'theme' ? response.data.newVersion : response.data.version;

				row.removeClass( 'is-updating' ).addClass( 'is-updated' ).removeAttr( 'aria-busy' );
				row.find( '.md-spinner' ).replaceWith( '<span class="md-status-icon" aria-hidden="true"></span>' );

				if ( version )
					meta.text( self.format( text.updated, version ) );

				self.counts( row.closest( '.md-updates-card' ) );

				return response;
			} ).fail( function( request ) {
				var json = request && request.responseJSON,
					message = json && json.data ? ( json.data.message || json.data.errorMessage ) : '';

				row.removeClass( 'is-updating' ).addClass( 'is-error' ).removeAttr( 'aria-busy' );
				row.find( '.md-spinner' ).remove();
				meta.after( $( '<span class="md-update-error" role="alert"></span>' ).text( message || text.updateFailed ) );
				row.find( '.md-update-button' ).after( $( '<button type="button" class="button md-update-retry"></button>' ).text( text.retry ) );
			} );
		},

		counts: function( card ) {
			var left = card.find( '.md-update-row' ).not( '.is-updated' ).length,
				all = card.find( '.md-update-all' );

			card.find( '.md-updates-head .md-badge' ).toggleClass( 'is-warning', left > 0 ).toggleClass( 'is-success', ! left ).text( left === 1 ? text.update : ( left ? MDDropinsScreen.format( text.updates, left ) : text.upToDate ) );

			if ( ! all.hasClass( 'is-busy' ) )
				all.text( MDDropinsScreen.format( text.updateAll, left ) ).toggle( left > 0 );
		}

	};

	$( function() {
		MDDropinsScreen.init();
	} );

} )( jQuery );
