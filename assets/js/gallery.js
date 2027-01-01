/* Photo gallery: thumbnails, previous and next. Without JavaScript a thumbnail opens the photo. */
( function () {
	function show( gallery, index ) {
		var links = gallery.querySelectorAll( '.autoflow-lite-gallery__thumbs a' );
		var main = gallery.querySelector( '.autoflow-lite-gallery__main img' );
		var counter = gallery.querySelector( '.autoflow-lite-counter' );
		if ( ! main || ! links.length ) {
			return;
		}
		index = ( index + links.length ) % links.length;
		main.removeAttribute( 'srcset' );
		main.src = links[ index ].href;
		main.alt = links[ index ].querySelector( 'img' ).alt;
		mark( gallery, links, index );
		if ( counter ) {
			counter.textContent = ( index + 1 ) + ' / ' + links.length;
		}
	}

	function mark( gallery, links, index ) {
		gallery.dataset.index = index;
		links.forEach( function ( link, i ) {
			if ( i === index ) {
				link.setAttribute( 'aria-current', 'true' );
			} else {
				link.removeAttribute( 'aria-current' );
			}
		} );
	}

	document.querySelectorAll( '.autoflow-lite-gallery' ).forEach( function ( gallery ) {
		var links = gallery.querySelectorAll( '.autoflow-lite-gallery__thumbs a' );
		if ( ! links.length ) {
			return;
		}
		mark( gallery, links, 0 );
		gallery.querySelectorAll( '.autoflow-lite-nav' ).forEach( function ( button ) {
			button.hidden = false;
		} );
		gallery.addEventListener( 'click', function ( event ) {
			var link = event.target.closest( '.autoflow-lite-gallery__thumbs a' );
			var button = event.target.closest( '.autoflow-lite-nav' );
			if ( button ) {
				show( gallery, Number( gallery.dataset.index ) + Number( button.dataset.step ) );
			} else if ( link && ! event.ctrlKey && ! event.metaKey && ! event.shiftKey ) {
				event.preventDefault();
				show( gallery, Array.prototype.indexOf.call( links, link ) );
			}
		} );
	} );
}() );
