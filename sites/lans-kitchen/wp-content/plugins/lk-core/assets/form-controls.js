/* Lan's Kitchen (lk-core) – port of the An Khang Dental reference (only NS differs).
   Form controls: themed select (WAI-ARIA APG "Select-Only Combobox") and date picker (APG "Date Picker
   Dialog") for front-end forms. Progressive enhancement, no library:
   - only on devices with a fine pointer that can hover; phones/tablets keep the native pickers (forms.css
     gives them `color-scheme: light` + `accent-color`, so they are never dark);
   - without JavaScript the native <select> / <input type="date"> work as before;
   - the real <select> stays in the DOM (submits, fires `change`/`input`, label[for] still points at it);
   - the real date input becomes type="hidden" (still submits YYYY-MM-DD under its name) and a text field
     with the same id takes its place, so label[for] and error-summary links (#id) keep working.
   Popups are moved to <body> (never clipped by an overflow:hidden parent), open under the field and flip up
   when there is no room below.
   Porting: change NS below (class / data-attribute / id prefix and the config global `<NS>FormControls`).
   Docs: docs/form-controls-ux.md. */
( function ( w, d ) {
	'use strict';

	var NS = 'lk';
	var C = NS + '-fc';                      // class and id prefix: lk-fc-…
	var ATTR = 'data-' + NS + '-fc';         // data-lk-fc="off" opts a field out; "on" marks a done field
	var CFG = w[ NS + 'FormControls' ] || {}; // printed by PHP before this file (strings, options)
	var T = CFG.i18n || {};
	// Selects already replaced by another library (Select2 / selectWoo) are left alone.
	var SEL_SELECT = 'form select:not([multiple]):not(.select2-hidden-accessible):not([' + ATTR + '])';
	var SEL_DATE = 'form input[type="date"]:not([' + ATTR + '])';
	var LANG = d.documentElement.lang || 'en-US';
	var uid = 0;
	var current = null;   // the one open popup (select or date instance)
	var instances = [];

	function t( key, fallback ) {
		return 'string' === typeof T[ key ] && T[ key ] ? T[ key ] : fallback;
	}

	function finePointer() {
		return !! ( w.matchMedia && w.matchMedia( '(hover: hover) and (pointer: fine)' ).matches );
	}

	function el( tag, cls, attrs ) {
		var node = d.createElement( tag );
		if ( cls ) {
			node.className = cls;
		}
		Object.keys( attrs || {} ).forEach( function ( k ) {
			node.setAttribute( k, attrs[ k ] );
		} );
		return node;
	}

	function nextId( base ) {
		uid += 1;
		return ( base || C ) + '-' + uid;
	}

	function fire( node, type ) {
		node.dispatchEvent( new Event( type, { bubbles: true } ) );
	}

	function signal( node, type ) {
		node.dispatchEvent( new CustomEvent( C + ':' + type, { bubbles: true } ) );
	}

	function labelFor( id ) {
		var labels = d.getElementsByTagName( 'label' );
		for ( var i = 0; i < labels.length; i++ ) {
			if ( labels[ i ].htmlFor === id ) {
				if ( ! labels[ i ].id ) {
					labels[ i ].id = id + '-label';
				}
				return labels[ i ];
			}
		}
		return null;
	}

	// ARIA state that the form helpers put on the native field is mirrored to the visible control.
	function mirrorAria( from, to ) {
		[ 'aria-invalid', 'aria-describedby' ].forEach( function ( a ) {
			if ( from.hasAttribute( a ) ) {
				to.setAttribute( a, from.getAttribute( a ) );
			} else {
				to.removeAttribute( a );
			}
		} );
		if ( from.required ) {
			to.setAttribute( 'aria-required', 'true' );
		} else {
			to.removeAttribute( 'aria-required' );
		}
	}

	/*
	 * Popup placement: under the anchor, same left edge; above when it does not fit below and there is
	 * more room above. Absolute position in <body> (document coordinates).
	 */
	function place( pop, anchor, matchWidth ) {
		var r = anchor.getBoundingClientRect();
		var vw = d.documentElement.clientWidth;
		var vh = w.innerHeight;
		var gap = 6;
		var edge = 8;
		// Coordinates are relative to the popup's containing block: the page (static <body>) or the
		// positioned element it sits in (<body>, or the popup host – see popupHost()).
		var parent = pop.offsetParent || d.body;
		var origin = { left: -w.scrollX, top: -w.scrollY };

		if ( parent !== d.body || 'static' !== w.getComputedStyle( parent ).position ) {
			var br = parent.getBoundingClientRect();
			origin = {
				left: br.left + parent.clientLeft - ( parent === d.body ? 0 : parent.scrollLeft ),
				top: br.top + parent.clientTop - ( parent === d.body ? 0 : parent.scrollTop ),
			};
		}

		pop.style.maxHeight = '';
		if ( matchWidth ) {
			pop.style.width = r.width + 'px';
		}
		var h = pop.offsetHeight;
		var pw = pop.offsetWidth;
		var below = vh - r.bottom - gap - edge;
		var above = r.top - gap - edge;
		var up = h > below && above > below;
		var room = up ? above : below;

		if ( h > room ) {
			pop.style.maxHeight = Math.max( 120, room ) + 'px';
			h = pop.offsetHeight;
		}

		var left = Math.min( r.left, vw - edge - pw );
		pop.style.left = Math.max( edge, left ) - origin.left + 'px';
		pop.style.top = ( up ? r.top - gap - h : r.bottom + gap ) - origin.top + 'px';
		pop.classList.toggle( 'is-above', up );
	}

	// Where popups live. Default <body> (never clipped by an overflow:hidden parent, e.g. Elementor).
	// `popupHost` in the config (a selector such as 'main') keeps them in the field's landmark instead,
	// so axe "region" (content outside landmarks) stays clean; use it only when that element does not
	// clip (no overflow:hidden / transform).
	function popupHost( field ) {
		var host = 'string' === typeof CFG.popupHost && CFG.popupHost && field.closest ? field.closest( CFG.popupHost ) : null;
		return host || d.body;
	}

	// The entry animation is pure CSS (it runs whenever the popup leaves display:none; off for reduced motion).
	function showPop( pop ) {
		pop.hidden = false;
		pop.classList.add( 'is-open' );
	}

	function hidePop( pop ) {
		pop.hidden = true;
		pop.classList.remove( 'is-open' );
	}

	/* =====================================================================================
	 * A. Select-only combobox
	 * ===================================================================================== */

	var selectProto = w.HTMLSelectElement && w.HTMLSelectElement.prototype;
	var valueDesc = selectProto && Object.getOwnPropertyDescriptor( selectProto, 'value' );
	var indexDesc = selectProto && Object.getOwnPropertyDescriptor( selectProto, 'selectedIndex' );

	function Combo( sel ) {
		var self = this;
		var id = sel.id || ( sel.id = nextId() );
		var label = labelFor( id );

		this.kind = 'select';
		this.sel = sel;
		this.isOpen = false;
		this.active = -1;
		this.typed = '';
		this.typedAt = 0;

		this.wrap = el( 'div', C + '-select' );
		sel.parentNode.insertBefore( this.wrap, sel );
		this.wrap.appendChild( sel );

		this.listId = id + '-' + C + '-list';
		// Same classes as the select (LK fields have none: form-controls.css styles the button like the
		// other inputs, invalid state from .field.has-error / aria-invalid included).
		this.btn = el( 'div', sel.className + ' ' + C + '-select__button', {
			id: id + '-' + C,
			role: 'combobox',
			tabindex: '0',
			'aria-haspopup': 'listbox',
			'aria-expanded': 'false',
			'aria-controls': this.listId,
		} );
		if ( label ) {
			this.btn.setAttribute( 'aria-labelledby', label.id );
		}
		this.value = el( 'span', C + '-select__value' );
		this.btn.appendChild( this.value );
		this.wrap.insertBefore( this.btn, sel );

		this.pop = el( 'div', C + '-pop ' + C + '-listbox', {
			id: this.listId,
			role: 'listbox',
			tabindex: '-1',
		} );
		if ( label ) {
			this.pop.setAttribute( 'aria-labelledby', label.id );
		}
		this.pop.hidden = true;
		popupHost( sel ).appendChild( this.pop );

		// The native select: out of the tab order and hidden from assistive tech, still submitted.
		sel.classList.add( C + '-native' );
		sel.setAttribute( 'tabindex', '-1' );
		sel.setAttribute( 'aria-hidden', 'true' );
		sel.setAttribute( ATTR, 'on' );

		this.build();
		this.syncAttrs();
		this.sync();

		// Programmatic changes (other scripts set select.value / selectedIndex) update the display.
		if ( valueDesc && indexDesc ) {
			[ [ 'value', valueDesc ], [ 'selectedIndex', indexDesc ] ].forEach( function ( pair ) {
				Object.defineProperty( sel, pair[ 0 ], {
					configurable: true,
					get: function () {
						return pair[ 1 ].get.call( this );
					},
					set: function ( v ) {
						pair[ 1 ].set.call( this, v );
						self.sync();
					},
				} );
			} );
		}
		sel.addEventListener( 'change', function () {
			self.sync();
		} );
		// label[for] and #id links land on the native select: hand focus to the visible control.
		sel.addEventListener( 'focus', function () {
			self.btn.focus();
		} );
		if ( sel.form ) {
			sel.form.addEventListener( 'reset', function () {
				w.setTimeout( function () {
					self.sync();
				}, 0 );
			} );
		}
		if ( w.MutationObserver ) {
			new MutationObserver( function ( list ) {
				var rebuild = list.some( function ( m ) {
					return 'childList' === m.type || 'OPTION' === m.target.nodeName || 'OPTGROUP' === m.target.nodeName;
				} );
				if ( rebuild ) {
					self.build();
				}
				self.syncAttrs();
				self.sync();
			} ).observe( sel, {
				attributes: true,
				attributeFilter: [ 'aria-invalid', 'aria-describedby', 'disabled', 'required', 'label', 'hidden', 'class' ],
				childList: true,
				subtree: true,
				characterData: true,
			} );
		}

		this.btn.addEventListener( 'click', function () {
			if ( self.disabled() ) {
				return;
			}
			if ( self.isOpen ) {
				self.close();
			} else {
				self.open( sel.selectedIndex );
			}
		} );
		this.btn.addEventListener( 'keydown', function ( e ) {
			self.onKey( e );
		} );
		this.btn.addEventListener( 'blur', function ( e ) {
			if ( self.isOpen && ! self.pop.contains( e.relatedTarget ) ) {
				self.close();
			}
		} );
		// Keep focus on the combobox while the pointer works in the list.
		this.pop.addEventListener( 'mousedown', function ( e ) {
			e.preventDefault();
		} );
		this.pop.addEventListener( 'click', function ( e ) {
			var opt = e.target.closest( '[role="option"]' );
			if ( ! opt || 'true' === opt.getAttribute( 'aria-disabled' ) ) {
				return;
			}
			self.choose( +opt.getAttribute( 'data-index' ) );
			self.close();
			self.btn.focus();
		} );
		this.pop.addEventListener( 'mousemove', function ( e ) {
			var opt = e.target.closest( '[role="option"]' );
			self.pop.setAttribute( 'data-input', 'pointer' );
			if ( opt && 'true' !== opt.getAttribute( 'aria-disabled' ) ) {
				self.setActive( +opt.getAttribute( 'data-index' ), false );
			}
		} );
	}

	Combo.prototype.disabled = function () {
		return this.sel.disabled;
	};

	// Placeholder = first option with an empty value. A required select does not list it (it can not be
	// chosen anyway); an optional one lists it so the choice can be cleared, as with the native select.
	Combo.prototype.isPlaceholder = function ( opt ) {
		return !! opt && 0 === opt.index && '' === opt.value;
	};

	Combo.prototype.listed = function ( opt ) {
		return ! opt.hidden && ! ( this.isPlaceholder( opt ) && this.sel.required );
	};

	Combo.prototype.build = function () {
		var self = this;
		var pop = this.pop;
		var base = this.listId + '-';

		this.items = [];
		pop.textContent = '';

		Array.prototype.forEach.call( this.sel.children, function ( child ) {
			if ( 'OPTGROUP' === child.nodeName ) {
				var gid = nextId( base + 'g' );
				var group = el( 'div', C + '-group', { role: 'group', 'aria-labelledby': gid } );
				var head = el( 'div', C + '-group__label', { id: gid, role: 'presentation' } );
				head.textContent = child.label;
				group.appendChild( head );
				Array.prototype.forEach.call( child.children, function ( opt ) {
					self.addOption( opt, group, child.disabled );
				} );
				pop.appendChild( group );
			} else if ( 'OPTION' === child.nodeName ) {
				self.addOption( child, pop, false );
			}
		} );
	};

	Combo.prototype.addOption = function ( opt, parent, groupDisabled ) {
		if ( ! this.listed( opt ) ) {
			return;
		}
		var item = el( 'div', C + '-option', {
			id: this.listId + '-' + opt.index,
			role: 'option',
			'aria-selected': 'false',
			'data-index': String( opt.index ),
		} );
		if ( opt.disabled || groupDisabled ) {
			item.setAttribute( 'aria-disabled', 'true' );
		}
		if ( this.isPlaceholder( opt ) ) {
			item.classList.add( 'is-placeholder' );
		}
		var text = el( 'span', C + '-option__text' );
		text.textContent = opt.label || opt.text;
		item.appendChild( el( 'span', C + '-option__check', { 'aria-hidden': 'true' } ) );
		item.appendChild( text );
		parent.appendChild( item );
		this.items[ opt.index ] = item;
	};

	Combo.prototype.syncAttrs = function () {
		mirrorAria( this.sel, this.btn );
		if ( this.disabled() ) {
			this.btn.setAttribute( 'aria-disabled', 'true' );
			this.btn.setAttribute( 'tabindex', '-1' );
		} else {
			this.btn.removeAttribute( 'aria-disabled' );
			this.btn.setAttribute( 'tabindex', '0' );
		}
		// The select's classes may change (e.g. a script adds an error class): keep the button in step.
		var keep = this.btn.className.split( ' ' ).filter( function ( c ) {
			return 0 === c.indexOf( C + '-' );
		} );
		var native = this.sel.className.split( ' ' ).filter( function ( c ) {
			return c && C + '-native' !== c;
		} );
		this.btn.className = native.concat( keep.filter( function ( c ) {
			return C + '-native' !== c;
		} ) ).join( ' ' );
	};

	Combo.prototype.sync = function () {
		var sel = this.sel;
		var opt = sel.options[ sel.selectedIndex ];
		this.value.textContent = opt ? opt.label || opt.text : '';
		this.btn.classList.toggle( 'is-placeholder', ! opt || this.isPlaceholder( opt ) );
		this.items.forEach( function ( item, i ) {
			if ( item ) {
				item.setAttribute( 'aria-selected', i === sel.selectedIndex ? 'true' : 'false' );
			}
		} );
	};

	// Indexes (in select.options) of the listed, enabled options in order.
	Combo.prototype.enabled = function () {
		var out = [];
		this.items.forEach( function ( item, i ) {
			if ( item && 'true' !== item.getAttribute( 'aria-disabled' ) ) {
				out.push( i );
			}
		} );
		return out;
	};

	Combo.prototype.setActive = function ( index, scroll ) {
		var prev = this.items[ this.active ];
		var item = this.items[ index ];
		if ( prev ) {
			prev.classList.remove( 'is-active' );
		}
		this.active = item ? index : -1;
		if ( ! item ) {
			this.btn.removeAttribute( 'aria-activedescendant' );
			return;
		}
		item.classList.add( 'is-active' );
		this.btn.setAttribute( 'aria-activedescendant', item.id );
		if ( false !== scroll ) {
			// Scroll the list only (scrollIntoView would also scroll the page).
			var top = item.offsetTop;
			var bottom = top + item.offsetHeight;
			if ( top < this.pop.scrollTop ) {
				this.pop.scrollTop = top - 6;
			} else if ( bottom > this.pop.scrollTop + this.pop.clientHeight ) {
				this.pop.scrollTop = bottom - this.pop.clientHeight + 6;
			}
		}
	};

	Combo.prototype.move = function ( step ) {
		var list = this.enabled();
		if ( ! list.length ) {
			return;
		}
		var pos = list.indexOf( this.active );
		if ( 'first' === step ) {
			pos = 0;
		} else if ( 'last' === step ) {
			pos = list.length - 1;
		} else if ( -1 === pos ) {
			pos = step > 0 ? 0 : list.length - 1;
		} else {
			pos = Math.max( 0, Math.min( list.length - 1, pos + step ) );
		}
		this.pop.setAttribute( 'data-input', 'keyboard' );
		this.setActive( list[ pos ] );
	};

	Combo.prototype.open = function ( index ) {
		if ( this.isOpen || this.disabled() ) {
			return;
		}
		closeCurrent();
		current = this;
		this.isOpen = true;
		this.sync();
		this.btn.setAttribute( 'aria-expanded', 'true' );
		this.wrap.classList.add( 'is-open' );
		this.pop.hidden = false;
		place( this.pop, this.btn, true );
		var list = this.enabled();
		this.setActive( -1 !== list.indexOf( index ) ? index : list.length ? list[ 0 ] : -1 );
		showPop( this.pop );
		signal( this.sel, 'open' );
	};

	Combo.prototype.close = function () {
		if ( ! this.isOpen ) {
			return;
		}
		this.isOpen = false;
		if ( current === this ) {
			current = null;
		}
		this.btn.setAttribute( 'aria-expanded', 'false' );
		this.btn.removeAttribute( 'aria-activedescendant' );
		this.wrap.classList.remove( 'is-open' );
		hidePop( this.pop );
		signal( this.sel, 'close' );
	};

	Combo.prototype.reposition = function () {
		place( this.pop, this.btn, true );
	};

	// Select an option on the real <select> and tell everyone (forms.js and front.js listen for `change`).
	Combo.prototype.choose = function ( index ) {
		var item = this.items[ index ];
		if ( ! item || 'true' === item.getAttribute( 'aria-disabled' ) ) {
			return;
		}
		if ( indexDesc.get.call( this.sel ) !== index ) {
			indexDesc.set.call( this.sel, index );
			this.sync();
			fire( this.sel, 'input' );
			fire( this.sel, 'change' );
		}
	};

	// Type-ahead: letters typed within 500 ms form a prefix; repeating one letter cycles through matches.
	Combo.prototype.typeahead = function ( ch ) {
		var now = Date.now();
		this.typed = now - this.typedAt > 500 ? ch : this.typed + ch;
		this.typedAt = now;
		var sel = this.sel;
		var list = this.enabled();
		var term = this.typed.toLowerCase();
		var same = term.split( '' ).every( function ( c ) {
			return c === term[ 0 ];
		} );
		var start = list.indexOf( this.isOpen ? this.active : sel.selectedIndex );
		// One letter (or the same letter again): search after the current option, wrapping around.
		// Several different letters: the current option may still match, so it is searched first.
		var from = -1 === start ? 0 : start + ( same ? 1 : 0 );
		var order = list.slice( from ).concat( list.slice( 0, from ) );
		var probe = same ? term[ 0 ] : term;
		for ( var i = 0; i < order.length; i++ ) {
			var opt = sel.options[ order[ i ] ];
			if ( ( opt.label || opt.text ).trim().toLowerCase().indexOf( probe ) === 0 ) {
				this.pop.setAttribute( 'data-input', 'keyboard' );
				this.setActive( order[ i ] );
				return;
			}
		}
	};

	Combo.prototype.onKey = function ( e ) {
		var k = e.key;
		if ( this.disabled() || e.ctrlKey || e.metaKey ) {
			return;
		}
		var printable = 1 === k.length && ' ' !== k;
		var typing = ' ' === k && this.typed && Date.now() - this.typedAt < 500;

		if ( ! this.isOpen ) {
			if ( 'ArrowDown' === k || 'Enter' === k || ( ' ' === k && ! typing ) ) {
				e.preventDefault();
				this.open( this.sel.selectedIndex );
			} else if ( 'ArrowUp' === k || 'Home' === k ) {
				e.preventDefault();
				this.open( this.sel.selectedIndex );
				this.move( 'first' );
			} else if ( 'End' === k ) {
				e.preventDefault();
				this.open( this.sel.selectedIndex );
				this.move( 'last' );
			} else if ( printable || typing ) {
				e.preventDefault();
				this.open( this.sel.selectedIndex );
				this.typeahead( k );
			}
			return;
		}

		switch ( k ) {
			case 'ArrowDown':
				e.preventDefault();
				this.move( 1 );
				break;
			case 'ArrowUp':
				e.preventDefault();
				if ( e.altKey ) {
					this.choose( this.active );
					this.close();
				} else {
					this.move( -1 );
				}
				break;
			case 'Home':
				e.preventDefault();
				this.move( 'first' );
				break;
			case 'End':
				e.preventDefault();
				this.move( 'last' );
				break;
			case 'PageUp':
				e.preventDefault();
				this.move( -10 );
				break;
			case 'PageDown':
				e.preventDefault();
				this.move( 10 );
				break;
			case 'Enter':
				e.preventDefault();
				this.choose( this.active );
				this.close();
				break;
			case 'Escape':
				e.preventDefault();
				this.close();
				break;
			case 'Tab':
				// APG: Tab keeps the highlighted option, closes the list and moves on (no preventDefault).
				this.choose( this.active );
				this.close();
				break;
			default:
				if ( typing ) {
					e.preventDefault();
					this.typeahead( k );
				} else if ( ' ' === k ) {
					e.preventDefault();
					this.choose( this.active );
					this.close();
				} else if ( printable ) {
					e.preventDefault();
					this.typeahead( k );
				}
		}
	};

	Combo.prototype.inside = function ( node ) {
		return this.wrap.contains( node ) || this.pop.contains( node );
	};

	/* =====================================================================================
	 * B. Date picker dialog
	 * ===================================================================================== */

	var ORDER = /^(mdy|dmy|ymd)$/.test( CFG.dateOrder ) ? CFG.dateOrder : 'mdy';
	var SEP = 'string' === typeof CFG.dateSeparator && 1 === CFG.dateSeparator.length ? CFG.dateSeparator : '/';
	var WEEK_START = Math.max( 0, Math.min( 6, parseInt( CFG.weekStart, 10 ) || 0 ) );
	var fmtLong = new Intl.DateTimeFormat( LANG, { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' } );
	var fmtMonth = new Intl.DateTimeFormat( LANG, { year: 'numeric', month: 'long' } );
	var fmtDayShort = new Intl.DateTimeFormat( LANG, { weekday: 'short' } );
	var fmtDayLong = new Intl.DateTimeFormat( LANG, { weekday: 'long' } );
	var monthNames = ( function () {
		var long = new Intl.DateTimeFormat( LANG, { month: 'long' } );
		var out = [];
		for ( var m = 0; m < 12; m++ ) {
			out.push( long.format( new Date( 2020, m, 1 ) ).toLowerCase() );
		}
		return out;
	}() );

	function pad( n, len ) {
		return String( n ).padStart( len || 2, '0' );
	}

	function iso( date ) {
		return date.getFullYear() + '-' + pad( date.getMonth() + 1 ) + '-' + pad( date.getDate() );
	}

	function makeDate( y, m, day ) {
		var date = new Date( y, m - 1, day );
		date.setFullYear( y ); // years below 100 would otherwise become 19xx
		return date.getFullYear() === y && date.getMonth() === m - 1 && date.getDate() === day ? date : null;
	}

	function fromIso( value ) {
		var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec( value || '' );
		return m ? makeDate( +m[ 1 ], +m[ 2 ], +m[ 3 ] ) : null;
	}

	function display( date ) {
		var parts = { y: String( date.getFullYear() ), m: pad( date.getMonth() + 1 ), d: pad( date.getDate() ) };
		return ORDER.split( '' ).map( function ( p ) {
			return parts[ p ];
		} ).join( SEP );
	}

	// Typed text → Date (or null). Accepts the display order with / . - or space, 2-digit years (20xx),
	// ISO YYYY-MM-DD, and month names ("Dec 14, 2026", "14 December 2026").
	function parse( text ) {
		var s = String( text || '' ).trim();
		var m = /^(\d{4})-(\d{1,2})-(\d{1,2})$/.exec( s );
		if ( m ) {
			return makeDate( +m[ 1 ], +m[ 2 ], +m[ 3 ] );
		}
		m = /^(\d{1,4})[\/.\-\s]+(\d{1,2})[\/.\-\s]+(\d{1,4})$/.exec( s );
		if ( m ) {
			var v = {};
			ORDER.split( '' ).forEach( function ( p, i ) {
				v[ p ] = +m[ i + 1 ];
			} );
			if ( v.y < 100 ) {
				v.y += 2000;
			}
			return v.y >= 1000 ? makeDate( v.y, v.m, v.d ) : null;
		}
		var words = s.toLowerCase().replace( /[,.]/g, ' ' ).split( /\s+/ );
		var month = -1;
		var nums = [];
		words.forEach( function ( word ) {
			if ( /^\d+$/.test( word ) ) {
				nums.push( +word );
			} else if ( word.length >= 3 ) {
				monthNames.forEach( function ( name, i ) {
					if ( 0 === name.indexOf( word ) ) {
						month = i;
					}
				} );
			}
		} );
		if ( month > -1 && 2 === nums.length ) {
			var year = nums[ 0 ] > 31 ? nums[ 0 ] : nums[ 1 ];
			var day = nums[ 0 ] > 31 ? nums[ 1 ] : nums[ 0 ];
			return makeDate( year < 100 ? year + 2000 : year, month + 1, day );
		}
		return null;
	}

	function addDays( date, n ) {
		return new Date( date.getFullYear(), date.getMonth(), date.getDate() + n );
	}

	function addMonths( date, n ) {
		var target = new Date( date.getFullYear(), date.getMonth() + n, 1 );
		var last = new Date( target.getFullYear(), target.getMonth() + 1, 0 ).getDate();
		target.setDate( Math.min( date.getDate(), last ) );
		return target;
	}

	function sameDay( a, b ) {
		return !! a && !! b && iso( a ) === iso( b );
	}

	var ICON_CAL = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>';
	var ICON_PREV = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6"/></svg>';
	var ICON_NEXT = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="m9 18 6-6-6-6"/></svg>';

	function Picker( input ) {
		var self = this;
		var id = input.id || ( input.id = nextId() );
		var closed = ( input.getAttribute( ATTR + '-closed-days' ) || '' ).split( ',' );
		var off = ( input.getAttribute( ATTR + '-disabled-dates' ) || '' ).split( ',' );

		this.kind = 'date';
		this.isOpen = false;
		this.min = fromIso( input.getAttribute( 'min' ) );
		this.max = fromIso( input.getAttribute( 'max' ) );
		this.closed = closed.filter( function ( v ) {
			return /^[0-6]$/.test( v.trim() );
		} ).map( Number );
		this.off = off.map( function ( v ) {
			return v.trim();
		} ).filter( Boolean );

		// The real input keeps its name and submits YYYY-MM-DD; the visible text field takes over the id.
		this.hidden = input;
		this.text = el( 'input', input.className + ' ' + C + '-date__input', {
			type: 'text',
			id: id,
			autocomplete: 'off',
			spellcheck: 'false',
			placeholder: t( 'placeholder', 'MM/DD/YYYY' ),
		} );
		this.formatId = id + '-' + C + '-format';
		input.id = id + '-value';
		input.setAttribute( ATTR, 'on' );

		this.wrap = el( 'div', C + '-date' );
		input.parentNode.insertBefore( this.wrap, input );
		this.wrap.appendChild( this.text );

		this.toggle = el( 'button', C + '-date__toggle', {
			type: 'button',
			'aria-haspopup': 'dialog',
			'aria-expanded': 'false',
		} );
		this.toggle.innerHTML = ICON_CAL;
		this.wrap.appendChild( this.toggle );

		var format = el( 'span', C + '-sr', { id: this.formatId } );
		format.textContent = t( 'format', 'Format: MM/DD/YYYY' );
		this.wrap.appendChild( format );
		this.wrap.appendChild( input );

		this.syncAttrs();
		input.type = 'hidden';
		this.text.value = this.hidden.value ? ( fromIso( this.hidden.value ) ? display( fromIso( this.hidden.value ) ) : this.hidden.value ) : '';
		this.buildDialog();
		this.updateToggle();

		if ( w.MutationObserver ) {
			new MutationObserver( function () {
				self.syncAttrs();
			} ).observe( input, { attributes: true, attributeFilter: [ 'aria-invalid', 'aria-describedby', 'required', 'disabled' ] } );
		}

		this.text.addEventListener( 'input', function () {
			var date = parse( self.text.value );
			self.hidden.value = date ? iso( date ) : '';
			self.updateToggle();
		} );
		this.text.addEventListener( 'change', function () {
			var date = parse( self.text.value );
			if ( date ) {
				self.text.value = display( date );
			}
			fire( self.hidden, 'change' );
		} );
		this.text.addEventListener( 'keydown', function ( e ) {
			if ( 'ArrowDown' === e.key && e.altKey ) {
				e.preventDefault();
				self.open();
			}
		} );
		this.toggle.addEventListener( 'click', function () {
			if ( self.isOpen ) {
				self.close( true );
			} else {
				self.open();
			}
		} );
	}

	Picker.prototype.syncAttrs = function () {
		mirrorAria( this.hidden, this.text );
		var described = ( this.text.getAttribute( 'aria-describedby' ) || '' ).split( ' ' ).filter( Boolean );
		if ( -1 === described.indexOf( this.formatId ) ) {
			described.push( this.formatId );
		}
		this.text.setAttribute( 'aria-describedby', described.join( ' ' ) );
		this.text.required = this.hidden.required;
		this.text.disabled = this.hidden.disabled;
		this.toggle.disabled = this.hidden.disabled;
	};

	Picker.prototype.value = function () {
		return fromIso( this.hidden.value );
	};

	Picker.prototype.updateToggle = function () {
		var date = this.value();
		this.toggle.setAttribute( 'aria-label', date ? t( 'change', 'Change date, %s' ).replace( '%s', fmtLong.format( date ) ) : t( 'choose', 'Choose date' ) );
	};

	Picker.prototype.allowed = function ( date ) {
		var key = iso( date );
		if ( this.min && key < iso( this.min ) ) {
			return false;
		}
		if ( this.max && key > iso( this.max ) ) {
			return false;
		}
		return -1 === this.closed.indexOf( date.getDay() ) && -1 === this.off.indexOf( key );
	};

	Picker.prototype.clamp = function ( date ) {
		if ( this.min && date < this.min ) {
			return new Date( this.min.getTime() );
		}
		if ( this.max && date > this.max ) {
			return new Date( this.max.getTime() );
		}
		return date;
	};

	Picker.prototype.buildDialog = function () {
		var self = this;
		var base = this.text.id + '-' + C;
		var dlg = el( 'div', C + '-pop ' + C + '-dialog', {
			id: base + '-dialog',
			role: 'dialog',
			'aria-modal': 'true',
			'aria-label': t( 'dialog', 'Choose date' ),
		} );
		dlg.hidden = true;

		var head = el( 'div', C + '-dialog__head' );
		this.prev = el( 'button', C + '-dialog__nav', { type: 'button', 'aria-label': t( 'prevMonth', 'Previous month' ) } );
		this.prev.innerHTML = ICON_PREV;
		this.next = el( 'button', C + '-dialog__nav', { type: 'button', 'aria-label': t( 'nextMonth', 'Next month' ) } );
		this.next.innerHTML = ICON_NEXT;
		this.title = el( 'h2', C + '-dialog__title', { id: base + '-title', 'aria-live': 'polite' } );
		head.appendChild( this.prev );
		head.appendChild( this.title );
		head.appendChild( this.next );

		var table = el( 'table', C + '-grid', { role: 'grid', 'aria-labelledby': base + '-title' } );
		var row = el( 'tr' );
		for ( var i = 0; i < 7; i++ ) {
			var day = new Date( 2024, 0, 7 + ( ( WEEK_START + i ) % 7 ) ); // 7 Jan 2024 was a Sunday
			var th = el( 'th', '', { scope: 'col', abbr: fmtDayLong.format( day ) } );
			th.textContent = fmtDayShort.format( day ).slice( 0, 2 );
			row.appendChild( th );
		}
		var thead = el( 'thead' );
		thead.appendChild( row );
		this.body = el( 'tbody' );
		table.appendChild( thead );
		table.appendChild( this.body );

		var foot = el( 'div', C + '-dialog__foot' );
		this.todayBtn = el( 'button', C + '-dialog__link', { type: 'button' } );
		this.todayBtn.textContent = t( 'today', 'Today' );
		this.clearBtn = el( 'button', C + '-dialog__link', { type: 'button' } );
		this.clearBtn.textContent = t( 'clear', 'Clear' );
		foot.appendChild( this.todayBtn );
		foot.appendChild( this.clearBtn );

		dlg.appendChild( head );
		dlg.appendChild( table );
		dlg.appendChild( foot );
		popupHost( this.wrap ).appendChild( dlg );
		this.pop = dlg;
		this.toggle.setAttribute( 'aria-controls', dlg.id );

		this.prev.addEventListener( 'click', function () {
			if ( 'true' !== self.prev.getAttribute( 'aria-disabled' ) ) {
				self.show( self.clamp( addMonths( self.focusDate, -1 ) ), false );
			}
		} );
		this.next.addEventListener( 'click', function () {
			if ( 'true' !== self.next.getAttribute( 'aria-disabled' ) ) {
				self.show( self.clamp( addMonths( self.focusDate, 1 ) ), false );
			}
		} );
		this.todayBtn.addEventListener( 'click', function () {
			// "Today" jumps to today (or the first bookable day after it); it does not select anything.
			self.show( self.firstAllowed( self.clamp( self.today() ) ), true );
		} );
		this.clearBtn.addEventListener( 'click', function () {
			self.set( null );
			self.close( false );
			self.text.focus();
		} );
		this.body.addEventListener( 'click', function ( e ) {
			var cell = e.target.closest( 'td[data-date]' );
			if ( cell && 'true' !== cell.getAttribute( 'aria-disabled' ) ) {
				self.set( fromIso( cell.getAttribute( 'data-date' ) ) );
				self.close( true );
			}
		} );
		this.body.addEventListener( 'keydown', function ( e ) {
			self.onGridKey( e );
		} );
		dlg.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				e.preventDefault();
				self.close( true );
			} else if ( 'Tab' === e.key ) {
				self.trap( e );
			}
		} );
	};

	Picker.prototype.today = function () {
		var now = new Date();
		return new Date( now.getFullYear(), now.getMonth(), now.getDate() );
	};

	// Draw the month of `date` (6 rows, empty cells outside the month) and make `date` the roving tab stop.
	Picker.prototype.show = function ( date, focus ) {
		var self = this;
		var y = date.getFullYear();
		var m = date.getMonth();
		var first = new Date( y, m, 1 );
		var lead = ( first.getDay() - WEEK_START + 7 ) % 7;
		var days = new Date( y, m + 1, 0 ).getDate();
		var selected = this.value();
		var today = this.today();

		this.focusDate = date;
		this.title.textContent = fmtMonth.format( first );
		this.body.textContent = '';

		for ( var r = 0; r < 6; r++ ) {
			var row = el( 'tr' );
			for ( var c = 0; c < 7; c++ ) {
				var n = r * 7 + c - lead + 1;
				var cell = el( 'td' );
				if ( n >= 1 && n <= days ) {
					var day = new Date( y, m, n );
					var key = iso( day );
					cell.setAttribute( 'data-date', key );
					cell.setAttribute( 'tabindex', sameDay( day, date ) ? '0' : '-1' );
					cell.setAttribute( 'aria-label', fmtLong.format( day ) );
					cell.setAttribute( 'aria-selected', sameDay( day, selected ) ? 'true' : 'false' );
					cell.textContent = String( n );
					if ( ! self.allowed( day ) ) {
						cell.setAttribute( 'aria-disabled', 'true' );
					}
					if ( sameDay( day, today ) ) {
						cell.setAttribute( 'aria-current', 'date' );
					}
				} else {
					cell.className = C + '-grid__empty';
				}
				row.appendChild( cell );
			}
			this.body.appendChild( row );
		}

		var firstMonth = new Date( y, m, 1 );
		var lastMonth = new Date( y, m + 1, 0 );
		this.prev.setAttribute( 'aria-disabled', this.min && firstMonth <= this.min ? 'true' : 'false' );
		this.next.setAttribute( 'aria-disabled', this.max && lastMonth >= this.max ? 'true' : 'false' );

		if ( focus ) {
			this.focusCell();
		}
		if ( this.isOpen ) {
			this.reposition();
		}
	};

	Picker.prototype.focusCell = function () {
		var cell = this.body.querySelector( 'td[tabindex="0"]' );
		if ( cell ) {
			cell.focus();
		}
	};

	Picker.prototype.onGridKey = function ( e ) {
		var date = this.focusDate;
		var next = null;
		var col = ( date.getDay() - WEEK_START + 7 ) % 7;

		switch ( e.key ) {
			case 'ArrowRight':
				next = addDays( date, 1 );
				break;
			case 'ArrowLeft':
				next = addDays( date, -1 );
				break;
			case 'ArrowDown':
				next = addDays( date, 7 );
				break;
			case 'ArrowUp':
				next = addDays( date, -7 );
				break;
			case 'PageUp':
				next = addMonths( date, e.shiftKey ? -12 : -1 );
				break;
			case 'PageDown':
				next = addMonths( date, e.shiftKey ? 12 : 1 );
				break;
			case 'Home':
				next = addDays( date, -col );
				break;
			case 'End':
				next = addDays( date, 6 - col );
				break;
			case 'Enter':
			case ' ':
				e.preventDefault();
				if ( this.allowed( date ) ) {
					this.set( date );
					this.close( true );
				}
				return;
			default:
				return;
		}
		e.preventDefault();
		this.show( this.clamp( next ), true );
	};

	// Focus trap: Tab / Shift+Tab cycle through the dialog's own controls.
	Picker.prototype.trap = function ( e ) {
		var cell = this.body.querySelector( 'td[tabindex="0"]' );
		var items = [ this.prev, this.next, cell, this.todayBtn, this.clearBtn ].filter( Boolean );
		var pos = items.indexOf( d.activeElement );
		e.preventDefault();
		pos = -1 === pos ? 0 : ( pos + ( e.shiftKey ? -1 : 1 ) + items.length ) % items.length;
		items[ pos ].focus();
	};

	Picker.prototype.set = function ( date ) {
		this.hidden.value = date ? iso( date ) : '';
		this.text.value = date ? display( date ) : '';
		this.updateToggle();
		fire( this.hidden, 'input' );
		fire( this.hidden, 'change' );
	};

	// First allowed day from `date` on (two weeks at most), so the calendar opens on a bookable day.
	Picker.prototype.firstAllowed = function ( date ) {
		for ( var i = 0; i < 14; i++ ) {
			var probe = addDays( date, i );
			if ( this.allowed( probe ) ) {
				return probe;
			}
		}
		return date;
	};

	Picker.prototype.open = function () {
		if ( this.isOpen || this.hidden.disabled ) {
			return;
		}
		closeCurrent();
		var typed = parse( this.text.value );
		var start = this.value() || typed;
		start = start ? this.clamp( start ) : this.firstAllowed( this.clamp( this.today() ) );
		current = this;
		this.isOpen = true;
		this.toggle.setAttribute( 'aria-expanded', 'true' );
		this.wrap.classList.add( 'is-open' );
		this.pop.hidden = false;
		this.show( start, false );
		this.reposition();
		showPop( this.pop );
		this.focusCell();
		signal( this.hidden, 'open' );
	};

	Picker.prototype.close = function ( refocus ) {
		if ( ! this.isOpen ) {
			return;
		}
		this.isOpen = false;
		if ( current === this ) {
			current = null;
		}
		this.toggle.setAttribute( 'aria-expanded', 'false' );
		this.wrap.classList.remove( 'is-open' );
		hidePop( this.pop );
		if ( refocus ) {
			this.toggle.focus();
		}
		signal( this.hidden, 'close' );
	};

	Picker.prototype.reposition = function () {
		place( this.pop, this.wrap, false );
	};

	Picker.prototype.inside = function ( node ) {
		return this.wrap.contains( node ) || this.pop.contains( node );
	};

	/* =====================================================================================
	 * Shared listeners (one set for the page) and init.
	 * ===================================================================================== */

	function closeCurrent() {
		if ( current ) {
			current.close( false );
		}
	}

	function bindGlobal() {
		var frame = 0;
		function follow() {
			if ( current && ! frame ) {
				frame = w.requestAnimationFrame( function () {
					frame = 0;
					if ( current ) {
						current.reposition();
					}
				} );
			}
		}
		// A press outside the open control closes it (no focus change: the press decides where focus goes).
		d.addEventListener( 'pointerdown', function ( e ) {
			if ( current && ! current.inside( e.target ) ) {
				closeCurrent();
			}
		}, true );
		// Focus moving outside (e.g. a screen reader jump) closes the date dialog too.
		d.addEventListener( 'focusin', function ( e ) {
			if ( current && 'date' === current.kind && ! current.inside( e.target ) ) {
				closeCurrent();
			}
		} );
		w.addEventListener( 'resize', follow );
		w.addEventListener( 'scroll', follow, { capture: true, passive: true } );
	}

	// Enhance every select / date field inside a <form> under `root` (default: the document). Safe to call
	// again (fields already done carry data-lk-fc="on"); popups of controls that left the DOM (Elementor
	// re-rendering a widget in the editor) are removed.
	function enhance( root ) {
		if ( ! finePointer() || ! w.Intl ) {
			return;
		}
		root = root && root.querySelectorAll ? root : d;

		instances = instances.filter( function ( inst ) {
			if ( d.contains( inst.wrap ) ) {
				return true;
			}
			if ( current === inst ) {
				current = null;
			}
			if ( inst.pop.parentNode ) {
				inst.pop.parentNode.removeChild( inst.pop );
			}
			return false;
		} );

		// Selectors are matched against the whole document, so `form select` also works when root is the
		// form itself or an element inside it.
		var selects = Array.prototype.slice.call( root.querySelectorAll( SEL_SELECT ) );
		var dates = Array.prototype.slice.call( root.querySelectorAll( SEL_DATE ) );

		selects.forEach( function ( sel ) {
			if ( ! sel.hasAttribute( ATTR ) && ( ! sel.size || sel.size <= 1 ) ) {
				instances.push( new Combo( sel ) );
			}
		} );
		dates.forEach( function ( input ) {
			if ( ! input.hasAttribute( ATTR ) && 'date' === input.type ) {
				instances.push( new Picker( input ) );
			}
		} );
		if ( instances.length ) {
			d.documentElement.classList.add( C + '-ready' );
		}
	}

	// Elementor: widgets rendered later (editor preview, popups) are enhanced when they are ready.
	var hooked = false;
	function hookElementor() {
		var ef = w.elementorFrontend;
		if ( hooked || ! ef || ! ef.hooks ) {
			return;
		}
		hooked = true;
		ef.hooks.addAction( 'frontend/element_ready/global', function ( $scope ) {
			enhance( $scope && $scope[ 0 ] ? $scope[ 0 ] : d );
		} );
	}

	CFG.enhance = enhance;
	w[ NS + 'FormControls' ] = CFG;

	bindGlobal();
	if ( 'loading' === d.readyState ) {
		d.addEventListener( 'DOMContentLoaded', function () {
			enhance( d );
		} );
	} else {
		enhance( d );
	}
	hookElementor();
	w.addEventListener( 'elementor/frontend/init', hookElementor );
}( window, document ) );
