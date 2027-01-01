/* global jQuery, wp, autoflowLitePhotos */
jQuery( function ( $ ) {
	var $list = $( '#autoflow-lite-photo-list' );
	var $ids = $( '#autoflow-lite-photo-ids' );
	var frame;

	function store() {
		$ids.val( $list.children().map( function () {
			return $( this ).data( 'id' );
		} ).get().join( ',' ) );
	}

	// The photos float and the helper is a copy, so jQuery UI sees a horizontal list.
	$list.sortable( { helper: 'clone', tolerance: 'pointer', update: store } );

	$list.on( 'click', '.autoflow-lite-remove', function () {
		$( this ).closest( 'li' ).remove();
		store();
	} );

	$( '#autoflow-lite-add-photos' ).on( 'click', function () {
		if ( ! frame ) {
			frame = wp.media( {
				title: autoflowLitePhotos.title,
				button: { text: autoflowLitePhotos.button },
				library: { type: 'image' },
				multiple: 'add'
			} );
			frame.on( 'select', function () {
				frame.state().get( 'selection' ).each( function ( photo ) {
					var data = photo.toJSON();
					var size = data.sizes && data.sizes.thumbnail ? data.sizes.thumbnail : data;
					if ( $list.children( '[data-id="' + data.id + '"]' ).length ) {
						return;
					}
					$( '<li>' ).attr( 'data-id', data.id )
						.append( $( '<img>' ).attr( { src: size.url, alt: '' } ) )
						.append( $( '<button type="button" class="autoflow-lite-remove">' ).attr( 'aria-label', autoflowLitePhotos.remove ).text( '×' ) )
						.appendTo( $list );
				} );
				store();
			} );
			frame.on( 'open', function () {
				frame.state().get( 'selection' ).reset();
			} );
		}
		frame.open();
	} );
} );
