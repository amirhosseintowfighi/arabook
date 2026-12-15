/**
 * فرم ورود با کد پیامکی: ارسال شماره، دریافت کد، شمارش معکوس ارسال دوباره.
 * بدون جاوااسکریپت فرم پنهان می‌ماند و ورود با گذرواژه در دسترس است.
 */
( function () {
	'use strict';

	var cfg = window.arabookOtp;
	if ( ! cfg ) {
		return;
	}

	var toLatin = function ( value ) {
		return String( value || '' )
			.replace( /[۰-۹]/g, function ( d ) { return String( '۰۱۲۳۴۵۶۷۸۹'.indexOf( d ) ); } )
			.replace( /[٠-٩]/g, function ( d ) { return String( '٠١٢٣٤٥٦٧٨٩'.indexOf( d ) ); } );
	};

	document.querySelectorAll( '[data-ab-otp]' ).forEach( function ( root ) {
		var phoneForm = root.querySelector( '[data-ab-otp-phone]' );
		var codeForm  = root.querySelector( '[data-ab-otp-code]' );
		var msg       = root.querySelector( '[data-ab-otp-msg]' );
		var sentText  = root.querySelector( '[data-ab-otp-sent-text]' );
		var resendBtn = root.querySelector( '[data-ab-otp-resend]' );
		var mobileIn  = phoneForm.querySelector( 'input[name="mobile"]' );
		var codeIn    = codeForm.querySelector( 'input[name="code"]' );
		var timer     = null;
		var mobile    = '';

		root.hidden = false;
		root.closest( '.ab-auth__card' ) && root.closest( '.ab-auth__card' ).classList.add( 'has-otp' );

		var say = function ( text, isError ) {
			msg.textContent = text || '';
			msg.classList.toggle( 'is-error', !! isError );
		};

		var busy = function ( form, on, label ) {
			var btn = form.querySelector( 'button[type="submit"]' );
			if ( ! btn.dataset.label ) {
				btn.dataset.label = btn.textContent;
			}
			btn.disabled = on;
			btn.textContent = on ? label : btn.dataset.label;
		};

		var countdown = function ( seconds ) {
			clearInterval( timer );
			var left = Math.max( 0, parseInt( seconds, 10 ) || 0 );
			var tick = function () {
				if ( left <= 0 ) {
					clearInterval( timer );
					resendBtn.disabled = false;
					resendBtn.textContent = cfg.i18n.resend;
					return;
				}
				resendBtn.disabled = true;
				resendBtn.textContent = cfg.i18n.resendIn.replace( '%s', String( left ) );
				left--;
			};
			tick();
			timer = setInterval( tick, 1000 );
		};

		var post = function ( action, data ) {
			var body = new URLSearchParams();
			body.append( 'action', action );
			body.append( 'nonce', cfg.nonce );
			Object.keys( data ).forEach( function ( k ) { body.append( k, data[ k ] ); } );
			return fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
				.then( function ( r ) { return r.json(); } );
		};

		var send = function ( form ) {
			say( '' );
			busy( form, true, cfg.i18n.sending );
			post( 'arabook_otp_send', { mobile: mobile } )
				.then( function ( res ) {
					busy( form, false );
					var data = res && res.data ? res.data : {};
					if ( res && res.success ) {
						phoneForm.hidden = true;
						codeForm.hidden = false;
						sentText.textContent = data.message || '';
						countdown( data.wait );
						codeIn.value = '';
						codeIn.focus();
					} else {
						say( data.message || cfg.i18n.network, true );
						if ( data.wait && ! codeForm.hidden ) {
							countdown( data.wait );
						}
					}
				} )
				.catch( function () {
					busy( form, false );
					say( cfg.i18n.network, true );
				} );
		};

		phoneForm.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			mobile = toLatin( mobileIn.value ).replace( /\D/g, '' );
			send( phoneForm );
		} );

		resendBtn.addEventListener( 'click', function () {
			send( codeForm );
		} );

		root.querySelector( '[data-ab-otp-edit]' ).addEventListener( 'click', function () {
			clearInterval( timer );
			codeForm.hidden = true;
			phoneForm.hidden = false;
			say( '' );
			mobileIn.focus();
		} );

		codeIn.addEventListener( 'input', function () {
			var clean = toLatin( codeIn.value ).replace( /\D/g, '' ).slice( 0, 6 );
			if ( clean !== codeIn.value ) {
				codeIn.value = clean;
			}
			if ( 6 === clean.length && ! codeForm.dataset.busy ) {
				codeForm.requestSubmit ? codeForm.requestSubmit() : codeForm.dispatchEvent( new Event( 'submit', { cancelable: true } ) );
			}
		} );

		codeForm.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var code = toLatin( codeIn.value ).replace( /\D/g, '' );
			if ( 6 !== code.length || codeForm.dataset.busy ) {
				return;
			}
			codeForm.dataset.busy = '1';
			say( '' );
			busy( codeForm, true, cfg.i18n.checking );
			post( 'arabook_otp_verify', { mobile: mobile, code: code, redirect: codeForm.querySelector( 'input[name="redirect"]' ).value } )
				.then( function ( res ) {
					if ( res && res.success && res.data && res.data.redirect ) {
						window.location.assign( res.data.redirect );
						return;
					}
					delete codeForm.dataset.busy;
					busy( codeForm, false );
					say( res && res.data && res.data.message ? res.data.message : cfg.i18n.network, true );
					codeIn.select();
				} )
				.catch( function () {
					delete codeForm.dataset.busy;
					busy( codeForm, false );
					say( cfg.i18n.network, true );
				} );
		} );
	} );
}() );
