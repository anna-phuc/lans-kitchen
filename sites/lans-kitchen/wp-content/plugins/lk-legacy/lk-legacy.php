<?php
/**
 * Plugin Name:       Lan's Kitchen Legacy Defects (case study only)
 * Description:       Simulates the defects of the old Lan's Kitchen site for the "before" state of the maintenance case study. Never activate on a live site.
 * Version:           0.3.0
 * Requires at least: 6.8
 * Requires PHP:      8.2
 * Author:            Lan's Kitchen demo
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lk
 * Update URI:        false
 *
 * Defect map (matches the audit in docs/lans-kitchen-audit.md):
 * - DEFECT-1 includes/images.php      heavy images: no lazy-load, no srcset, no sub-sizes, no WebP, no width/height.
 * - DEFECT-2 includes/seo.php         no meta description, no Open Graph, bare title "Lans Kitchen".
 * - DEFECT-3 includes/mobile-menu.php broken mobile menu: menu overflows at <= 768 px, toggle has no handler, console error.
 * - DEFECT-4 includes/reservation.php reservation form shows a fake success; nothing is stored and the mail silently fails.
 * - DEFECT-5 (this file)              no HTTPS redirect and no HSTS header.
 * - DEFECT-6 seed/lib/elementor-before.php  two dead links (/events/, /catering-menu-2022/).
 * - DEFECT-7 seed/lib/elementor-before.php  five hard-coded font families and scattered hex colours per widget.
 * - DEFECT-8 seed/plugins-before.txt  16 active plugins, two sliders and two SEO plugins, page cache never switched on.
 * - DEFECT-9 includes/promo-bar.php  announcement bar injected after all images load (layout shift); with
 *            DEFECT-1h (no width/height on any image) and a third slider on Home (T06 calibration).
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LK_LEGACY_VERSION', '0.3.0' );
define( 'LK_LEGACY_DIR', plugin_dir_path( __FILE__ ) );
define( 'LK_LEGACY_URL', plugin_dir_url( __FILE__ ) );

require_once LK_LEGACY_DIR . 'includes/images.php';
require_once LK_LEGACY_DIR . 'includes/seo.php';
require_once LK_LEGACY_DIR . 'includes/mobile-menu.php';
require_once LK_LEGACY_DIR . 'includes/reservation.php';
require_once LK_LEGACY_DIR . 'includes/footer.php';
require_once LK_LEGACY_DIR . 'includes/promo-bar.php';

// DEFECT-5: the old site never forces HTTPS. There is deliberately no redirect to https:// and no
// Strict-Transport-Security header here; the fix is lk_core_maybe_force_https() in the "after" state.
