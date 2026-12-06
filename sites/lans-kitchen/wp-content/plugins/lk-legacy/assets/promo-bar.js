/* Lan's Kitchen – old "announcement bar" script (before state only, case study). */
/* DEFECT-9: waits for every image (27 MB of originals) and then inserts the bar at the very top of the
   page without reserving space, so all visible content jumps down (layout shift). */
( function () {
	window.addEventListener( 'load', function () {
		if ( ! window.lkLegacyPromo || document.querySelector( '.lk-legacy-promo' ) ) {
			return;
		}
		var bar = document.createElement( 'div' );
		bar.className = 'lk-legacy-promo';
		bar.textContent = window.lkLegacyPromo.text;
		document.body.insertBefore( bar, document.body.firstChild );
	} );
} )();
