/**
 * Amr Slider — admin media picker for slide images.
 */
( function ( $ ) {
	'use strict';

	function initField( field ) {
		var frame = null;
		var input = field.querySelector( '[data-amr-input]' );
		var preview = field.querySelector( '[data-amr-preview]' );
		var filename = field.querySelector( '[data-amr-filename]' );
		var selectBtn = field.querySelector( '[data-amr-select]' );
		var removeBtn = field.querySelector( '[data-amr-remove]' );

		if ( ! input || ! selectBtn || ! preview ) {
			return;
		}

		function open() {
			if ( ! frame ) {
				frame = wp.media( {
					title: ( window.amrSliderAdmin && window.amrSliderAdmin.title ) || 'Select image',
					button: { text: ( window.amrSliderAdmin && window.amrSliderAdmin.button ) || 'Use this image' },
					library: { type: 'image' },
					multiple: false,
				} );

				frame.on( 'select', function () {
					var attachment = frame.state().get( 'selection' ).first().toJSON();
					input.value = attachment.id;

					var url = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;
					var img = new Image();
					img.src = url;
					img.alt = '';

					preview.innerHTML = '';
					preview.appendChild( img );

					if ( filename ) {
						filename.textContent = attachment.filename || '';
					}
					field.classList.add( 'has-image' );
					if ( removeBtn ) {
						removeBtn.style.display = '';
					}
				} );
			}

			frame.open();
		}

		function clear() {
			input.value = '';
			preview.innerHTML = '<span class="amr-slider-image-field__empty">No image selected</span>';
			if ( filename ) {
				filename.textContent = '';
			}
			field.classList.remove( 'has-image' );
			if ( removeBtn ) {
				removeBtn.style.display = 'none';
			}
		}

		selectBtn.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			open();
		} );

		if ( removeBtn ) {
			removeBtn.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				clear();
			} );
		}
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var fields = document.querySelectorAll( '.amr-slider-image-field' );
		for ( var i = 0; i < fields.length; i++ ) {
			initField( fields[ i ] );
		}
	} );
} )( window.jQuery );
