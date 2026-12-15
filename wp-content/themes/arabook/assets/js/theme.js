/**
 * رفتارهای کوچک قالب آرابوک — بدون وابستگی (حدود ۳ کیلوبایت).
 *
 * - کشوی منوی موبایل و فیلترهای فروشگاه: aria-expanded، تله فوکوس، بستن با Esc و کلیک بیرون
 * - دکمه زیرمنو برای موارد دارای زیرمنو (صفحه‌کلید و لمس)
 * - سایه سربرگ هنگام پیمایش با IntersectionObserver (بدون شنونده scroll)
 */
( function () {
	'use strict';

	var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select, textarea, [tabindex]:not([tabindex="-1"])';
	var active = null;

	function isDesktopStatic( drawer ) {
		return drawer.classList.contains( 'ab-drawer--desktop-static' ) && window.matchMedia( '(min-width: 1024px)' ).matches;
	}

	function openDrawer( drawer, trigger ) {
		if ( ! drawer || isDesktopStatic( drawer ) ) {
			return;
		}
		active = { drawer: drawer, trigger: trigger };
		drawer.hidden = false;
		// یک فریم صبر تا انیمیشن ورود اجرا شود.
		window.requestAnimationFrame( function () {
			drawer.classList.add( 'is-open' );
		} );
		document.documentElement.classList.add( 'ab-lock-scroll' );
		document.querySelectorAll( '[aria-controls="' + drawer.id + '"]' ).forEach( function ( btn ) {
			btn.setAttribute( 'aria-expanded', 'true' );
		} );
		var first = drawer.querySelector( FOCUSABLE );
		if ( first ) {
			first.focus();
		}
	}

	function closeDrawer() {
		if ( ! active ) {
			return;
		}
		var drawer = active.drawer;
		var trigger = active.trigger;
		drawer.classList.remove( 'is-open' );
		document.documentElement.classList.remove( 'ab-lock-scroll' );
		document.querySelectorAll( '[aria-controls="' + drawer.id + '"]' ).forEach( function ( btn ) {
			btn.setAttribute( 'aria-expanded', 'false' );
		} );
		var reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		window.setTimeout( function () {
			if ( ! drawer.classList.contains( 'is-open' ) && ! drawer.classList.contains( 'ab-drawer--desktop-static' ) ) {
				drawer.hidden = true;
			}
		}, reduce ? 0 : 220 );
		active = null;
		if ( trigger ) {
			trigger.focus();
		}
	}

	// فیلترهای فروشگاه در موبایل به‌صورت کشو؛ در دسکتاپ همیشه دیده می‌شوند.
	function syncStaticDrawers() {
		document.querySelectorAll( '.ab-drawer--desktop-static' ).forEach( function ( drawer ) {
			if ( isDesktopStatic( drawer ) ) {
				if ( active && active.drawer === drawer ) {
					closeDrawer();
				}
				drawer.hidden = false;
				drawer.removeAttribute( 'role' );
				drawer.removeAttribute( 'aria-modal' );
			} else if ( ! drawer.classList.contains( 'is-open' ) ) {
				drawer.hidden = true;
				drawer.setAttribute( 'role', 'dialog' );
				drawer.setAttribute( 'aria-modal', 'true' );
			}
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		var opener = e.target.closest( '[data-ab-drawer-open]' );
		if ( opener ) {
			e.preventDefault();
			openDrawer( document.getElementById( opener.getAttribute( 'data-ab-drawer-open' ) ), opener );
			return;
		}
		if ( e.target.closest( '[data-ab-drawer-close]' ) ) {
			e.preventDefault();
			closeDrawer();
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( ! active ) {
			return;
		}
		if ( 'Escape' === e.key ) {
			closeDrawer();
			return;
		}
		if ( 'Tab' === e.key ) {
			var items = Array.prototype.filter.call( active.drawer.querySelectorAll( FOCUSABLE ), function ( el ) {
				return el.offsetParent !== null;
			} );
			if ( ! items.length ) {
				return;
			}
			var first = items[ 0 ];
			var last = items[ items.length - 1 ];
			if ( e.shiftKey && document.activeElement === first ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && document.activeElement === last ) {
				e.preventDefault();
				first.focus();
			}
		}
	} );

	// دکمه زیرمنو.
	var label = ( window.arabookTheme && window.arabookTheme.submenu ) || '%s';
	document.querySelectorAll( '.ab-menu .menu-item-has-children, .ab-mobile-menu .menu-item-has-children' ).forEach( function ( item, i ) {
		var link = item.querySelector( ':scope > a' );
		var sub = item.querySelector( ':scope > .sub-menu' );
		if ( ! link || ! sub ) {
			return;
		}
		sub.id = sub.id || 'ab-submenu-' + i;
		var btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'ab-submenu-toggle';
		btn.setAttribute( 'aria-expanded', 'false' );
		btn.setAttribute( 'aria-controls', sub.id );
		btn.setAttribute( 'aria-label', label.replace( '%s', link.textContent.trim() ) );
		btn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>';
		link.insertAdjacentElement( 'afterend', btn );
		btn.addEventListener( 'click', function () {
			var open = 'true' === btn.getAttribute( 'aria-expanded' );
			btn.setAttribute( 'aria-expanded', open ? 'false' : 'true' );
			item.classList.toggle( 'is-open', ! open );
		} );
		item.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && item.classList.contains( 'is-open' ) ) {
				item.classList.remove( 'is-open' );
				btn.setAttribute( 'aria-expanded', 'false' );
				btn.focus();
				e.stopPropagation();
			}
		} );
	} );

	// سایه سربرگ هنگام پیمایش.
	var header = document.getElementById( 'masthead' );
	if ( header && 'IntersectionObserver' in window ) {
		var sentinel = document.createElement( 'div' );
		sentinel.setAttribute( 'aria-hidden', 'true' );
		sentinel.style.cssText = 'position:absolute;top:0;height:1px;width:1px;';
		document.body.prepend( sentinel );
		new IntersectionObserver( function ( entries ) {
			header.classList.toggle( 'is-scrolled', ! entries[ 0 ].isIntersecting );
		} ).observe( sentinel );
	}

	// زبانه‌های ورود/عضویت در صفحه حساب کاربری.
	document.querySelectorAll( '[data-ab-tabs]' ).forEach( function ( card ) {
		var tablist = card.querySelector( '[role="tablist"]' );
		if ( ! tablist ) {
			return;
		}
		var tabs = Array.prototype.slice.call( tablist.querySelectorAll( '[role="tab"]' ) );
		var panels = card.querySelectorAll( '[data-ab-panel]' );
		var select = function ( name, focus ) {
			tabs.forEach( function ( tab ) {
				var on = tab.getAttribute( 'data-ab-tab' ) === name;
				tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				tab.tabIndex = on ? 0 : -1;
				if ( on && focus ) {
					tab.focus();
				}
			} );
			panels.forEach( function ( panel ) {
				panel.hidden = panel.getAttribute( 'data-ab-panel' ) !== name;
			} );
			card.setAttribute( 'data-ab-tabs', name );
		};
		tablist.hidden = false;
		card.classList.add( 'has-tabs' );
		select( card.getAttribute( 'data-ab-tabs' ) || 'login', false );

		card.addEventListener( 'click', function ( e ) {
			var trigger = e.target.closest( '[data-ab-tab]' );
			if ( trigger && card.contains( trigger ) ) {
				var name = trigger.getAttribute( 'data-ab-tab' );
				select( name, ! trigger.matches( '[role="tab"]' ) );
				if ( ! trigger.matches( '[role="tab"]' ) ) {
					var first = card.querySelector( '[data-ab-panel="' + name + '"] input:not([type="hidden"])' );
					if ( first ) {
						first.focus();
					}
				}
			}
		} );
		tablist.addEventListener( 'keydown', function ( e ) {
			var i = tabs.indexOf( document.activeElement );
			if ( -1 === i ) {
				return;
			}
			// در راست‌به‌چپ، فلش چپ به زبانه بعدی می‌رود.
			var step = { ArrowLeft: 1, ArrowRight: -1, Home: -i, End: tabs.length - 1 - i }[ e.key ];
			if ( undefined === step ) {
				return;
			}
			e.preventDefault();
			var next = tabs[ ( i + step + tabs.length ) % tabs.length ];
			select( next.getAttribute( 'data-ab-tab' ), true );
		} );
	} );

	// تسویه‌حساب دو مرحله‌ای: ۱) اطلاعات و ارسال ۲) پرداخت. بدون جاوااسکریپت همه‌چیز در یک صفحه می‌ماند.
	var checkout = document.querySelector( 'form.checkout' );
	var details  = checkout && checkout.querySelector( '#customer_details' );
	var ckText   = window.arabookCheckout;
	if ( checkout && details && ckText && window.jQuery ) {
		var $ = window.jQuery;
		var stepsNav = document.querySelector( '[data-ab-steps]' );
		var reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

		var nextWrap = document.createElement( 'div' );
		nextWrap.className = 'ab-checkout-next';
		nextWrap.innerHTML = '<p class="ab-checkout-next__msg" role="alert"></p><button type="button" class="button alt ab-checkout-next__btn"></button>';
		nextWrap.querySelector( 'button' ).textContent = ckText.next;
		details.appendChild( nextWrap );

		var summary = document.createElement( 'div' );
		summary.className = 'ab-checkout-summary';
		summary.hidden = true;
		summary.innerHTML = '<div class="ab-checkout-summary__body"></div><button type="button" class="ab-auth__link ab-checkout-summary__edit"></button>';
		summary.querySelector( 'button' ).textContent = ckText.edit;
		var reviewHeading = checkout.querySelector( '#order_review_heading' );
		checkout.insertBefore( summary, reviewHeading || checkout.firstChild );

		var val = function ( id ) {
			var el = checkout.querySelector( '#' + id );
			if ( ! el ) {
				return '';
			}
			if ( 'SELECT' === el.tagName ) {
				return el.value ? el.options[ el.selectedIndex ].text : '';
			}
			return el.value.trim();
		};
		var fillSummary = function () {
			var useShipping = checkout.querySelector( '#ship-to-different-address-checkbox' );
			var p = useShipping && useShipping.checked ? 'shipping' : 'billing';
			var name = [ val( p + '_first_name' ), val( p + '_last_name' ) ].join( ' ' ).trim();
			var addr = [ val( p + '_state' ), val( p + '_city' ), val( p + '_address_1' ), val( p + '_address_2' ) ].filter( Boolean ).join( '، ' );
			var contact = [ val( 'billing_phone' ), val( 'billing_email' ) ].filter( Boolean ).join( ' · ' );
			var body = summary.querySelector( '.ab-checkout-summary__body' );
			body.textContent = '';
			[ [ ckText.shipTo, [ name, addr, val( p + '_postcode' ) ].filter( Boolean ).join( ' — ' ) ], [ ckText.contact, contact ] ].forEach( function ( row ) {
				if ( ! row[ 1 ] ) {
					return;
				}
				var line = document.createElement( 'p' );
				var strong = document.createElement( 'strong' );
				strong.textContent = row[ 0 ] + ': ';
				line.appendChild( strong );
				line.appendChild( document.createTextNode( row[ 1 ] ) );
				body.appendChild( line );
			} );
		};

		var setStep = function ( step, scroll ) {
			checkout.setAttribute( 'data-ab-step', String( step ) );
			details.hidden = 2 === step;
			summary.hidden = 1 === step;
			if ( 2 === step ) {
				fillSummary();
			}
			if ( stepsNav ) {
				stepsNav.querySelectorAll( '.ab-steps__item' ).forEach( function ( li ) {
					var n = parseInt( li.getAttribute( 'data-step' ), 10 );
					var current = n === step + 1;
					li.classList.toggle( 'is-done', n < step + 1 );
					li.classList.toggle( 'is-current', current );
					if ( current ) {
						li.setAttribute( 'aria-current', 'step' );
					} else {
						li.removeAttribute( 'aria-current' );
					}
				} );
			}
			if ( scroll ) {
				var target = stepsNav || checkout;
				target.scrollIntoView( { behavior: reduce ? 'auto' : 'smooth', block: 'start' } );
				var focusEl = 2 === step ? reviewHeading : details.querySelector( 'h3' );
				if ( focusEl ) {
					focusEl.setAttribute( 'tabindex', '-1' );
					focusEl.focus( { preventScroll: true } );
				}
			}
		};

		var validateDetails = function () {
			var $fields = $( details ).find( '.input-text, select, input:checkbox' ).filter( ':visible' );
			$fields.trigger( 'validate' );
			var invalid = [];
			details.querySelectorAll( '.form-row.validate-required' ).forEach( function ( row ) {
				if ( ! row.offsetParent ) {
					return;
				}
				var input = row.querySelector( 'input:not([type="hidden"]), select, textarea' );
				if ( ! input ) {
					return;
				}
				var empty = 'checkbox' === input.type ? ! input.checked : ! String( input.value || '' ).trim();
				if ( empty || row.classList.contains( 'woocommerce-invalid' ) ) {
					row.classList.add( 'woocommerce-invalid', 'woocommerce-invalid-required-field' );
					invalid.push( input );
				}
			} );
			details.querySelectorAll( '.form-row.woocommerce-invalid' ).forEach( function ( row ) {
				var input = row.querySelector( 'input, select, textarea' );
				if ( row.offsetParent && input && invalid.indexOf( input ) < 0 ) {
					invalid.push( input );
				}
			} );
			return invalid;
		};

		nextWrap.querySelector( 'button' ).addEventListener( 'click', function () {
			var invalid = validateDetails();
			var msg = nextWrap.querySelector( '.ab-checkout-next__msg' );
			if ( invalid.length ) {
				msg.textContent = ckText.missing;
				invalid[ 0 ].focus();
				return;
			}
			msg.textContent = '';
			setStep( 2, true );
		} );
		summary.querySelector( 'button' ).addEventListener( 'click', function () {
			setStep( 1, true );
		} );

		// Enter در مرحله اول فرم را ثبت نکند؛ به مرحله بعد برود.
		document.addEventListener( 'submit', function ( e ) {
			if ( e.target === checkout && '1' === checkout.getAttribute( 'data-ab-step' ) ) {
				e.preventDefault();
				e.stopImmediatePropagation();
				nextWrap.querySelector( 'button' ).click();
			}
		}, true );

		// خطای سرور مربوط به فیلدهای مرحله اول ← بازگشت به همان مرحله.
		$( document.body ).on( 'checkout_error', function () {
			var back = false;
			document.querySelectorAll( '.woocommerce-NoticeGroup-checkout [data-id], .woocommerce-error [data-id]' ).forEach( function ( li ) {
				var id = li.getAttribute( 'data-id' );
				if ( id && details.querySelector( '[id="' + id.replace( /"/g, '' ) + '"]' ) ) {
					back = true;
				}
			} );
			if ( back ) {
				setStep( 1, false );
			}
		} );

		checkout.classList.add( 'ab-checkout--steps' );
		setStep( 1, false );
	}

	syncStaticDrawers();
	window.matchMedia( '(min-width: 1024px)' ).addEventListener( 'change', syncStaticDrawers );
}() );
