/* Lan's Kitchen – old site custom script (before state only, case study). */
/* DEFECT-3c: the mobile menu used to be built by the "SlickNav" jQuery plugin, which was removed in a
   theme update years ago. The call below now throws "slicknav is not a function" on every page, and the
   theme's own toggle script is dequeued, so the hamburger button has no click handler at all. */
jQuery( function ( $ ) {
	$( '.site-navigation .menu' ).slicknav( { label: '', prependTo: '.site-header' } );
} );
