<script>

style_chooser: function() {
	const c = window.MDStyles,
		root = document.documentElement,
		dark = window.matchMedia( '(prefers-color-scheme: dark)' );

	if ( ! c || ! this.once( 'style_chooser' ) )
		return;

	function read( key ) {
		try {
			return localStorage.getItem( key ) || '';
		} catch ( e ) {
			return '';
		}
	}

	function save( key, value ) {
		try {
			if ( value )
				localStorage.setItem( key, value );
			else
				localStorage.removeItem( key );
		} catch ( e ) {}
	}

	function picked() {
		const pick = read( 'md-scheme' );

		return pick === 'light' || pick === 'dark' ? pick : '';
	}

	function style( slug ) {
		return c.styles[slug] || c;
	}

	function current() {
		return root.getAttribute( 'data-md-style' ) || c.default;
	}

	function palette( slug ) {
		const o = style( slug ),
			pick = picked();

		if ( pick )
			return o.scheme === pick ? 'alternate' : 'main';

		if ( o.scheme && ( o.start === 'alternate' || o.start === 'device' && window.matchMedia( '(prefers-color-scheme: ' + o.scheme + ')' ).matches ) )
			return 'alternate';

		return 'main';
	}

	function load( id, url ) {
		const old = document.getElementById( id ),
			link = document.createElement( 'link' );

		if ( ! url ) {
			if ( old )
				old.remove();

			return Promise.resolve();
		}

		if ( old && old.href === url )
			return Promise.resolve();

		return new Promise( function( resolve ) {
			link.rel = 'stylesheet';
			link.href = url;
			link.onload = link.onerror = resolve;
			document.head.appendChild( link );
		} ).then( function() {
			link.id = id;

			if ( old )
				old.remove();
		} );
	}

	function apply( slug ) {
		const o = style( slug ),
			other = !! c.styles[slug],
			name = palette( slug ),
			main = other ? o.main : '',
			alternate = other && name === 'alternate' ? o.alternate : '';

		return Promise.all( [ load( 'md-layer', main ), load( 'md-layer-palette', alternate ) ] ).then( function() {
			if ( other ) {
				root.setAttribute( 'data-md-style', slug );
				root.setAttribute( 'data-md-palette', name );
			}
			else {
				root.removeAttribute( 'data-md-style' );

				if ( picked() || name === 'alternate' )
					root.setAttribute( 'data-md-palette', name );
				else
					root.removeAttribute( 'data-md-palette' );
			}

			root.setAttribute( 'data-md-scheme', name === 'alternate' ? o.scheme : o.base );
			sync();

			for ( const animation of document.getAnimations() )
				if ( animation instanceof CSSTransition )
					animation.finish();

			document.dispatchEvent( new CustomEvent( 'md:style', { detail: {
				style: slug,
				palette: name,
				scheme: root.getAttribute( 'data-md-scheme' )
			} } ) );
		} );
	}

	function sync() {
		const slug = current(),
			o = style( slug ),
			shown = root.getAttribute( 'data-md-scheme' ) === 'dark' ? 'dark' : 'light';

		document.querySelectorAll( '[data-md-palette-toggle]' ).forEach( function( toggle ) {
			const label = toggle.getAttribute( 'data-md-label-' + shown );

			toggle.setAttribute( 'aria-label', label );
			toggle.setAttribute( 'title', label );
		} );

		document.querySelectorAll( '[data-md-style-pick]' ).forEach( function( item ) {
			item.setAttribute( 'aria-checked', item.getAttribute( 'data-md-style-pick' ) === slug ? 'true' : 'false' );
		} );

		document.querySelectorAll( '[data-md-scheme-pick]' ).forEach( function( item ) {
			item.setAttribute( 'aria-checked', item.getAttribute( 'data-md-scheme-pick' ) === shown ? 'true' : 'false' );
		} );

		document.querySelectorAll( '.md-style-menu-palettes' ).forEach( function( group ) {
			group.hidden = ! o.scheme;
			group.previousElementSibling.hidden = ! o.scheme;
		} );

		document.querySelectorAll( '.md-style-current' ).forEach( function( label ) {
			label.textContent = o.name;
		} );
	}

	function items( menu ) {
		return Array.prototype.filter.call( menu.querySelectorAll( '[role="menuitemradio"]' ), function( item ) {
			return item.offsetParent !== null;
		} );
	}

	function focusMenu( button ) {
		const menu = document.getElementById( button.getAttribute( 'aria-controls' ) ),
			checked = menu.querySelector( '[data-md-style-pick][aria-checked="true"]' );

		if ( button.getAttribute( 'aria-expanded' ) === 'true' )
			( checked || items( menu )[0] ).focus();
	}

	document.addEventListener( 'click', function( e ) {
		const toggle = e.target.closest( '[data-md-palette-toggle]' ),
			button = e.target.closest( '.md-style-chooser-button' ),
			stylePick = e.target.closest( '[data-md-style-pick]' ),
			schemePick = e.target.closest( '[data-md-scheme-pick]' );

		if ( toggle ) {
			save( 'md-scheme', root.getAttribute( 'data-md-scheme' ) === 'dark' ? 'light' : 'dark' );
			apply( current() );
		}

		if ( button )
			setTimeout( focusMenu, 0, button );

		if ( stylePick ) {
			const slug = stylePick.getAttribute( 'data-md-style-pick' );

			save( 'md-style', slug === c.default ? '' : slug );
			apply( slug );
		}

		if ( schemePick ) {
			const pick = schemePick.getAttribute( 'data-md-scheme-pick' );

			save( 'md-scheme', pick );
			apply( current() );
		}

	} );

	document.addEventListener( 'keydown', function( e ) {
		const menu = e.target.closest ? e.target.closest( '.md-style-menu' ) : null;

		if ( ! menu )
			return;

		const list = items( menu ),
			index = list.indexOf( e.target );

		if ( e.key === 'Tab' )
			document.querySelector( '[aria-controls="' + menu.id + '"][aria-expanded="true"]' ).click();

		if ( e.key === 'ArrowDown' || e.key === 'ArrowUp' ) {
			e.preventDefault();
			list[( index + ( e.key === 'ArrowDown' ? 1 : list.length - 1 ) ) % list.length].focus();
		}

		if ( e.key === 'Home' || e.key === 'End' ) {
			e.preventDefault();
			list[e.key === 'Home' ? 0 : list.length - 1].focus();
		}
	} );

	dark.addEventListener( 'change', function() {
		if ( ! picked() )
			apply( current() );
	} );

	sync();
},
