<?php
/**
 * AFTER state, plain pages (PLAN T21): "About this project" and "Privacy Policy".
 *
 * No Elementor layout: the lk-child template prints the page title as the only H1 and the content in a 680 px prose
 * column (design.md: pages without a wireframe use .page-head.plain + .prose). Author = lan.nguyen (fictional),
 * comments closed, meta description in lk_meta_description (read by lk-core SEO).
 *
 * The before/after table of "About this project" is built from the measured files only (never typed by hand):
 * sites/lans-kitchen/audit/before/metrics.json (T06, frozen) and audit/after/metrics.json once T26 has measured it.
 * Run seed-after.sh again after T26 to fill the "After" column.
 *
 * Idempotent: a page is written only when its source hash (lk_seed_hash), title, author, status or meta differ. The existing draft
 * "privacy-policy" (WordPress default) is reused and published; its old content is kept in lk_before_content.
 * Nothing is deleted.
 *
 * Run: bash scripts/wp.sh lans-kitchen eval-file sites/lans-kitchen/seed/lib/pages-after.php
 *
 * @package lk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// T24: switching states re-saves layouts; keep every revision (WP_POST_REVISIONS = 5 would make core delete older ones).
add_filter( 'wp_revisions_to_keep', static fn() => -1, 99 );

if ( ! function_exists( 'lk_core_business' ) ) {
	WP_CLI::error( 'lk-core must be active.' );
}
$lk_author = get_user_by( 'login', 'lan.nguyen' );
if ( ! $lk_author ) {
	WP_CLI::error( 'User lan.nguyen is missing, run seed/setup.sh first.' );
}
$lk_site_dir = dirname( __DIR__, 2 );

/**
 * Read a metrics file (or null).
 *
 * @param string $file Path.
 * @return array|null
 */
function lk_pages_after_metrics( $file ) {
	if ( ! is_readable( $file ) ) {
		return null;
	}
	$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	return is_array( $data ) ? $data : null;
}

/**
 * Inner HTML of a DOM node.
 *
 * @param DOMNode $node Node.
 * @return string
 */
function lk_pages_after_inner( $node ) {
	$html = '';
	foreach ( $node->childNodes as $child ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
		$html .= $node->ownerDocument->saveHTML( $child ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
	}
	return $html;
}

/**
 * Restaurant details inside a paragraph: [lk_email link="yes"] / [lk_phone] become the "Restaurant detail" inline
 * format of lk-core (<span class="lk-field" data-lk-field="…">current value</span>). The block editor shows the
 * value (no raw shortcode) and lk-core replaces it with the value of Settings → Lan's Kitchen on every page view.
 *
 * @param string $html Paragraph HTML.
 * @return string
 */
function lk_pages_after_fields( $html ) {
	return (string) preg_replace_callback(
		'/\[lk_(phone|email)( link="yes")?\]/',
		static function ( $m ) {
			$link = ! empty( $m[2] );
			$text = wp_strip_all_tags( lk_core_business_field_html( $m[1], false ) );
			return '<span class="lk-field" data-lk-field="' . esc_attr( $m[1] ) . '" data-lk-link="' . ( $link ? 'yes' : 'no' ) . '">' . esc_html( $text ) . '</span>';
		},
		$html
	);
}

/**
 * Convert the seed HTML of a plain page (<div class="prose"> with p, h2, ul, div.table-scroll > table) into block
 * markup (QC-BACKEND BE-LK-08): one Group block with the class "prose" holding Paragraph, Heading, List and Table
 * blocks, so each part is edited as its own block in the block editor. The front-end markup keeps the same classes.
 *
 * @param string $html Seed HTML.
 * @return string Block markup.
 */
function lk_pages_after_blocks( $html ) {
	$doc = new DOMDocument();
	libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="utf-8"?><body>' . $html . '</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	$prose = $doc->getElementsByTagName( 'div' )->item( 0 );
	$out   = '';
	foreach ( $prose->childNodes as $node ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
		if ( XML_ELEMENT_NODE !== $node->nodeType ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
			continue;
		}
		$inner = lk_pages_after_inner( $node );
		switch ( $node->nodeName ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
			case 'p':
				$out .= "<!-- wp:paragraph -->\n<p>" . lk_pages_after_fields( $inner ) . "</p>\n<!-- /wp:paragraph -->\n\n";
				break;
			case 'h2':
				$out .= "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . $inner . "</h2>\n<!-- /wp:heading -->\n\n";
				break;
			case 'ul':
				$items = '';
				foreach ( $node->getElementsByTagName( 'li' ) as $li ) {
					$items .= "<!-- wp:list-item -->\n<li>" . lk_pages_after_inner( $li ) . "</li>\n<!-- /wp:list-item -->";
				}
				$out .= "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . $items . "</ul>\n<!-- /wp:list -->\n\n";
				break;
			case 'div':
				$table = $node->getElementsByTagName( 'table' )->item( 0 );
				if ( $table ) {
					$out .= "<!-- wp:table {\"hasFixedLayout\":false,\"className\":\"table-scroll\"} -->\n<figure class=\"wp-block-table table-scroll\"><table>"
						. lk_pages_after_inner( $table ) . "</table></figure>\n<!-- /wp:table -->\n\n";
				}
				break;
		}
	}
	return "<!-- wp:group {\"className\":\"prose\"} -->\n<div class=\"wp-block-group prose\">" . trim( $out ) . "</div>\n<!-- /wp:group -->";
}

$lk_before = lk_pages_after_metrics( $lk_site_dir . '/audit/before/metrics.json' );
$lk_after  = lk_pages_after_metrics( $lk_site_dir . '/audit/after/metrics.json' );
if ( ! $lk_before ) {
	WP_CLI::error( 'audit/before/metrics.json is missing (T06).' );
}

$lk_rows = array(
	'performance'    => array( 'Performance score (Home, mobile)', 'int' ),
	'accessibility'  => array( 'Accessibility score', 'int' ),
	'seo'            => array( 'SEO score', 'int' ),
	'best_practices' => array( 'Best practices score', 'int' ),
	'lcp'            => array( 'Largest Contentful Paint (s)', 'sec' ),
	'cls'            => array( 'Cumulative Layout Shift', 'cls' ),
	'bytes'          => array( 'Page weight (MB)', 'mb' ),
	'requests'       => array( 'Requests', 'int' ),
	'plugins'        => array( 'Active plugins', 'int' ),
);
$lk_fmt  = static function ( $value, $kind ) {
	if ( null === $value || '' === $value || ! is_numeric( $value ) ) {
		return '–';
	}
	switch ( $kind ) {
		case 'sec':
			return number_format( (float) $value, 1 );
		case 'cls':
			return number_format( (float) $value, 3 );
		case 'mb':
			return number_format( (float) $value / 1048576, 1 );
		default:
			return (string) (int) $value;
	}
};
// Without audit/after/metrics.json (before T26) the table has the Before column only, plus a sentence.
$lk_table = '<div class="table-scroll"><table><thead><tr><th scope="col">Measure</th><th scope="col">Before</th>' . ( $lk_after ? '<th scope="col">After</th>' : '' ) . '</tr></thead><tbody>';
foreach ( $lk_rows as $lk_key => $lk_row ) {
	$lk_table .= '<tr><th scope="row">' . esc_html( $lk_row[0] ) . '</th><td>' . esc_html( $lk_fmt( $lk_before[ $lk_key ] ?? null, $lk_row[1] ) ) . '</td>'
		. ( $lk_after ? '<td>' . esc_html( $lk_fmt( $lk_after[ $lk_key ] ?? null, $lk_row[1] ) ) . '</td>' : '' ) . '</tr>';
}
$lk_table .= '</tbody></table></div>';
if ( ! $lk_after ) {
	$lk_table .= '<p>The after numbers are added here once the redesign is finished and measured the same way.</p>';
}
$lk_tool   = isset( $lk_before['tool'] ) ? (string) $lk_before['tool'] : 'Lighthouse';

$lk_project = '<div class="prose">'
	. '<p><strong>This is a portfolio case study, not a real restaurant.</strong> Lan’s Kitchen, its address, phone number, reviews and people are fictional. The site shows how an old, slow restaurant website can be maintained and redesigned without changing its addresses.</p>'
	. '<h2>The brief</h2>'
	. '<p>The old site was built with Elementor and had grown messy: two image sliders and two SEO plugins doing the same job, fifteen active plugins, photos of 3 to 4 MB each, five different fonts, a mobile menu that did not open, two dead links and a reservation form that showed “thank you” but never saved or sent anything.</p>'
	. '<p>That “before” site was rebuilt on purpose for this case study: real plugins in older versions plus a small simulator plugin that reproduces the faults. After a first measurement it was still faster than a typical neglected site, so one more slider and a late announcement bar were added before the numbers were frozen. The before column below therefore describes a deliberately heavy, simulated old site.</p>'
	. '<h2>What was done</h2>'
	. '<ul><li>Audit of plugins, speed, accessibility, links and the PHP log, with the numbers saved before any change.</li>'
	. '<li>A full backup, then plugin and theme updates one at a time.</li>'
	. '<li>Clean-up: unused plugins switched off, one page builder, no sliders.</li>'
	. '<li>Redesign with Elementor global colors and fonts, a child theme for the header and footer, and two self-hosted fonts.</li>'
	. '<li>WebP images with lazy loading, the menu stored as real data, and Restaurant and Menu structured data for search engines.</li>'
	. '<li>Working forms for reservations, catering quotes, messages and the newsletter, each stored privately and sent to the restaurant’s inbox.</li>'
	. '<li>Security: login attempt limits, two-factor sign-in available, XML-RPC off, no file editor in the dashboard, user names hidden, old links redirected.</li>'
	. '<li>Speed: page cache, a smaller hero photo for phones, no page-builder scripts on pages that do not need them.</li></ul>'
	. '<p>Time: the project ran as 27 small tasks, each with a short log of what changed and how it was checked.</p>'
	. '<h2>Plugins and custom code</h2>'
	. '<p>Plugins kept: Elementor (free) as the page builder, UpdraftPlus for backups, and Two Factor, Limit Login Attempts Reloaded and WP Super Cache for the security and speed steps. Everything else is custom code: a small plugin for the menu data, structured data, SEO tags and the forms, and a child theme of Hello Elementor for the layout and the gentle animations.</p>'
	. '<h2>Before and after</h2>'
	. '<p>Home page on a simulated mobile phone, measured locally with ' . esc_html( $lk_tool ) . ' (median of three runs). The before numbers include very large photos on a slow simulated connection. Numbers from a real host (with compression and browser caching) will differ.</p>'
	. $lk_table
	. '<p>The work was done in small, logged steps, and every change can be switched back to the original state for comparison.</p>'
	. '</div>';

$lk_privacy = '<div class="prose">'
	. '<p><strong>This is a portfolio demo website, not a real business.</strong> Please do not send real personal details through its forms. This page explains what the forms on this demo would store.</p>'
	. '<h2>What we store</h2>'
	. '<ul><li><strong>Reservations:</strong> your name, phone, email, date, time, party size and any occasion or note.</li>'
	. '<li><strong>Catering quotes:</strong> your name, email, optional phone, event date, number of guests, package, notes and the price estimate.</li>'
	. '<li><strong>Messages:</strong> your name, email, topic and message.</li>'
	. '<li><strong>Newsletter:</strong> your email address only.</li></ul>'
	. '<p>Each form asks for your consent first. What you send is saved privately in the website, where only the site administrator can read it, and one notification is emailed to the restaurant’s own inbox. We do not send automatic emails to the address you type in.</p>'
	. '<h2>Spam protection</h2>'
	. '<p>To stop automated spam, the forms count how many times they are sent from one connection in ten minutes. For this we keep a one-way scrambled code made from your IP address for ten minutes. Your IP address itself is never saved. When a page with a form opens, it also asks this website for a signed time stamp (no cookie) so that forms sent within three seconds can be refused.</p>'
	. '<h2>What we do not use</h2>'
	. '<p>No analytics, no advertising and no tracking cookies. Fonts are served from this website, and the map is a simple picture: nothing loads from a map provider unless you press “Load interactive map”. Only then is a map from OpenStreetMap shown, and OpenStreetMap receives your IP address like any website you visit. Comments are switched off.</p>'
	. '<h2>Your choices</h2>'
	. '<p>To see, correct or delete what you sent, email [lk_email link="yes"] or call [lk_phone]. Newsletter records are kept until you ask us to remove them; other records are removed when they are no longer needed for your booking or question.</p>'
	. '</div>';

$lk_defs = array(
	array(
		'slug'  => 'about-this-project',
		'title' => 'About this project',
		'desc'  => 'How Lan’s Kitchen, a fictional restaurant site, was audited, cleaned up and redesigned: goals, plugins kept, custom code and before/after numbers.',
		'html'  => $lk_project,
	),
	array(
		'slug'  => 'privacy-policy',
		'title' => 'Privacy Policy',
		'desc'  => 'How the Lan’s Kitchen demo site handles reservation, catering, message and newsletter data, the hashed IP spam check, and what is never collected.',
		'html'  => $lk_privacy,
	),
);

foreach ( $lk_defs as $lk_def ) {
	$lk_len = mb_strlen( $lk_def['desc'] );
	if ( $lk_len < 70 || $lk_len > 160 ) {
		WP_CLI::warning( "Meta description of /{$lk_def['slug']}/ is $lk_len characters (70–160 expected)." );
	}
	$lk_found = get_posts(
		array(
			'post_type'        => 'page',
			'name'             => $lk_def['slug'],
			'post_status'      => array( 'publish', 'draft', 'private', 'pending' ),
			'numberposts'      => 1,
			'suppress_filters' => true,
		)
	);
	$lk_post    = $lk_found ? $lk_found[0] : null;
	$lk_content = true;
	// Hash of the SOURCE (block markup since QC-BACKEND BE-LK-08: prefix "after-blocks-"); the block markup itself also
	// holds the current phone/email text, so it is not hashed.
	$lk_hash  = 'after-blocks-' . md5( $lk_def['title'] . '|' . $lk_def['html'] );
	$lk_data  = array(
		'post_type'      => 'page',
		'post_name'      => $lk_def['slug'],
		'post_title'     => $lk_def['title'],
		'post_content'   => lk_pages_after_blocks( $lk_def['html'] ),
		'post_status'    => 'publish',
		'post_author'    => (int) $lk_author->ID,
		'comment_status' => 'closed',
		'ping_status'    => 'closed',
	);

	if ( ! $lk_post ) {
		$lk_id = wp_insert_post( wp_slash( $lk_data ), true );
		if ( is_wp_error( $lk_id ) ) {
			WP_CLI::error( $lk_id->get_error_message() );
		}
		WP_CLI::log( "• /{$lk_def['slug']}/ created (#$lk_id)" );
	} else {
		$lk_id   = (int) $lk_post->ID;
		$lk_old  = (string) get_post_meta( $lk_id, 'lk_seed_hash', true );
		$lk_md5  = (string) get_post_meta( $lk_id, 'lk_seed_content_md5', true );
		$lk_mine = '' === $lk_md5 || md5( $lk_post->post_content ) === $lk_md5;
		// Content and title: only while they are still what the seed wrote (lk_seed_content_md5); a page edited in the
		// block editor is kept. Pages written before this check existed have no md5 yet and are converted once.
		$lk_content = $lk_old !== $lk_hash && $lk_mine;
		if ( $lk_old !== $lk_hash && ! $lk_mine ) {
			WP_CLI::warning( "/{$lk_def['slug']}/ was edited in wp-admin: content kept, seed changes NOT applied." );
		}
		if ( ! $lk_content ) {
			unset( $lk_data['post_content'], $lk_data['post_title'] );
		}
		// Status (the BEFORE state of seed/state.sh sets a draft), author and comments are always put back.
		$lk_changed = $lk_content || 'publish' !== $lk_post->post_status || (int) $lk_post->post_author !== (int) $lk_author->ID || 'closed' !== $lk_post->comment_status;
		if ( $lk_changed ) {
			if ( '' === (string) get_post_meta( $lk_id, 'lk_before_content', true ) ) {
				update_post_meta( $lk_id, 'lk_before_content', wp_slash( $lk_post->post_content ) );
				update_post_meta( $lk_id, 'lk_before_status', $lk_post->post_status );
			}
			$lk_data['ID'] = $lk_id;
			$lk_res        = wp_update_post( wp_slash( $lk_data ), true );
			if ( is_wp_error( $lk_res ) ) {
				WP_CLI::error( $lk_res->get_error_message() );
			}
			WP_CLI::log( "• /{$lk_def['slug']}/ updated (#$lk_id)" . ( $lk_content ? ', content in block markup' : '' ) );
		}
	}
	// An edited page keeps its old hash too, so the warning shows again next time.
	$lk_keep = ! $lk_content;
	if ( ! $lk_keep && get_post_meta( $lk_id, 'lk_seed_hash', true ) !== $lk_hash ) {
		update_post_meta( $lk_id, 'lk_seed_hash', $lk_hash );
		update_post_meta( $lk_id, 'lk_seed_content_md5', md5( (string) get_post_field( 'post_content', $lk_id, 'raw' ) ) );
	}
	// Meta description: the "SEO" box edits it (BE-LK-07); written only while empty or still the seed's text.
	$lk_cur_desc  = (string) get_post_meta( $lk_id, 'lk_meta_description', true );
	$lk_prev_desc = (string) get_post_meta( $lk_id, 'lk_seed_meta_desc', true );
	if ( $lk_cur_desc !== $lk_def['desc'] && ( '' === $lk_cur_desc || $lk_cur_desc === $lk_prev_desc ) ) {
		update_post_meta( $lk_id, 'lk_meta_description', wp_slash( $lk_def['desc'] ) );
		WP_CLI::log( "• meta description /{$lk_def['slug']}/ ($lk_len characters)" );
		$lk_cur_desc = $lk_def['desc'];
	}
	if ( $lk_cur_desc === $lk_def['desc'] && $lk_prev_desc !== $lk_def['desc'] ) {
		update_post_meta( $lk_id, 'lk_seed_meta_desc', wp_slash( $lk_def['desc'] ) );
	}
	if ( 'privacy-policy' === $lk_def['slug'] && (int) get_option( 'wp_page_for_privacy_policy' ) !== $lk_id ) {
		update_option( 'wp_page_for_privacy_policy', $lk_id );
		WP_CLI::log( "• privacy policy page = #$lk_id" );
	}
}

WP_CLI::success( 'Plain AFTER pages ready (About this project, Privacy Policy).' );
