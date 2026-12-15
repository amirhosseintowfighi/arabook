/**
 * رفتار پنل «اطلاعات کتاب» در ویرایش محصول.
 * بدون وابستگی اضافه؛ فقط jQuery و کتابخانه رسانه وردپرس.
 */
( function ( $ ) {
	'use strict';

	var $panel = $( '#arabook_book_data' );
	if ( ! $panel.length ) {
		return;
	}

	function currentType() {
		return $panel.find( 'input[name="arabook_book_type"]:checked' ).val() || '';
	}

	function currentKind() {
		return $panel.find( 'input[name="_arabook_audio_kind"]:checked' ).val() || '';
	}

	function toggleSections() {
		var type = currentType();
		$panel.find( '.arabook-show-printed' ).toggle( 'printed' === type );
		$panel.find( '.arabook-show-audio' ).toggle( 'audio' === type );
		$panel.find( '.arabook-show-chaptered' ).toggle( 'audio' === type && 'chaptered' === currentKind() );

		// هماهنگی با گزینه «مجازی» ووکامرس تا تب حمل‌ونقل درست نمایش داده شود.
		var $virtual = $( '#_virtual' );
		if ( $virtual.length && type ) {
			var shouldBeVirtual = 'audio' === type;
			if ( $virtual.is( ':checked' ) !== shouldBeVirtual ) {
				$virtual.prop( 'checked', shouldBeVirtual ).trigger( 'change' );
			}
			if ( 'printed' === type && $( '#_downloadable' ).is( ':checked' ) ) {
				$( '#_downloadable' ).prop( 'checked', false ).trigger( 'change' );
			}
		}
	}

	function renumber() {
		$panel.find( '.arabook-chapters tbody tr' ).each( function ( i ) {
			$( this ).find( '.arabook-chapter-number' ).text( i + 1 );
		} );
	}

	$panel.on( 'change', 'input[name="arabook_book_type"], input[name="_arabook_audio_kind"]', toggleSections );

	// افزودن فصل با اندیس یکتا.
	var counter = Date.now();
	$panel.on( 'click', '.arabook-add-chapter', function () {
		var tmpl = $( '#tmpl-arabook-chapter-row' ).html();
		var $row = $( tmpl.replace( /__INDEX__/g, 'n' + ( counter++ ) ) );
		$panel.find( '.arabook-chapters tbody' ).append( $row );
		renumber();
		$row.find( 'input[type="text"]' ).trigger( 'focus' );
	} );

	$panel.on( 'click', '.arabook-remove-chapter', function () {
		var $row = $( this ).closest( 'tr' );
		var hasTitle = $.trim( $row.find( 'input[type="text"]' ).val() ) !== '';
		if ( hasTitle && ! window.confirm( window.arabookAdmin.confirmRemove ) ) {
			return;
		}
		var $focusTarget = $row.prev().length ? $row.prev() : $row.next();
		$row.remove();
		renumber();
		if ( $focusTarget.length ) {
			$focusTarget.find( 'input[type="text"]' ).trigger( 'focus' );
		} else {
			$panel.find( '.arabook-add-chapter' ).trigger( 'focus' );
		}
	} );

	$panel.on( 'click', '.arabook-move-up, .arabook-move-down', function () {
		var $btn = $( this );
		var $row = $btn.closest( 'tr' );
		if ( $btn.hasClass( 'arabook-move-up' ) ) {
			$row.prev().before( $row );
		} else {
			$row.next().after( $row );
		}
		renumber();
		$btn.trigger( 'focus' );
	} );

	// انتخاب نمونه صوتی از کتابخانه رسانه (فقط نوع audio).
	var frame;
	$panel.on( 'click', '#_arabook_sample_audio_button', function ( e ) {
		e.preventDefault();
		if ( frame ) {
			frame.open();
			return;
		}
		frame = wp.media( {
			title: window.arabookAdmin.chooseAudio,
			button: { text: window.arabookAdmin.useAudio },
			library: { type: 'audio' },
			multiple: false
		} );
		frame.on( 'select', function () {
			var file = frame.state().get( 'selection' ).first().toJSON();
			$( '#_arabook_sample_audio' ).val( file.id );
			$panel.find( '.arabook-sample-name' ).text( file.filename || file.title );
			$panel.find( '.arabook-sample-remove' ).prop( 'hidden', false );
		} );
		frame.open();
	} );

	$panel.on( 'click', '.arabook-sample-remove', function () {
		$( '#_arabook_sample_audio' ).val( '' );
		$panel.find( '.arabook-sample-name' ).text( '—' );
		$( this ).prop( 'hidden', true );
	} );

	toggleSections();
	renumber();
}( jQuery ) );
