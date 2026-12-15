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

	syncStaticDrawers();
	window.matchMedia( '(min-width: 1024px)' ).addEventListener( 'change', syncStaticDrawers );
}() );
