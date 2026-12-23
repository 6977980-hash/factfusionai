<?php
/**
 * Fixes from the second audit cross-check (23 Dec 2026):
 * - the last 32 indexed facts go Noindex, so no fact page is indexed by default;
 * - the space generator page no longer promises a NASA source for every fact;
 * - the Venus guide explains the sunrise-to-sunrise day;
 * - three facts move from Space to History;
 * - /random-fact-generator/ is merged into the homepage (301);
 * - the editor's page gets an introduction and a LinkedIn link;
 * - the header menu links the guides and the tools.
 * Fact text is not changed.
 */

defined( 'ABSPATH' ) || exit;

/** Retired page whose job the homepage does. */
const FFC_OLD_GENERATOR = 'random-fact-generator';

/*
 * One-time database changes. Runs once on the first request after deploy.
 */
add_action(
	'init',
	static function () {
		if ( get_option( 'ffc_audit2_v1' ) || ! class_exists( 'FactFusion_Facts' ) || ! class_exists( 'FactFusion_Profiles' ) || ! add_option( 'ffc_audit2_v1_lock', time(), '', false ) ) {
			return;
		}
		update_option( 'ffc_audit2_v1', ffc_audit2_run(), false );
		delete_option( 'ffc_audit2_v1_lock' );
	},
	99
);

/*
 * The first version of the introduction was replaced the same evening. Runs once, and only
 * while the profile still has that first version (or nothing).
 */
add_action(
	'init',
	static function () {
		if ( ! get_option( 'ffc_audit2_v1' ) || get_option( 'ffc_audit2_bio2' ) || ! add_option( 'ffc_audit2_bio2', gmdate( 'Y-m-d H:i' ), '', true ) ) {
			return;
		}
		$editor = FactFusion_Profiles::get_by_slug( FFC_EDITOR_SLUG );
		$bio    = $editor ? trim( (string) get_user_meta( $editor->ID, 'description', true ) ) : '';
		if ( $editor && ( '' === $bio || str_starts_with( $bio, 'I am the founder and editor of FactFusion AI, a free random fact generator' ) ) ) {
			update_user_meta( $editor->ID, 'description', ffc_audit2_bio() );
			ffc_purge( array( FactFusion_Profiles::url( $editor ) ) );
		}
	},
	100
);

/*
 * The space generator also picks facts about stars, galaxies and missions, so its text says so.
 * Runs once.
 */
add_action(
	'init',
	static function () {
		if ( ! get_option( 'ffc_audit2_v1' ) || get_option( 'ffc_audit2_space2' ) || ! add_option( 'ffc_audit2_space2', gmdate( 'Y-m-d H:i' ), '', true ) ) {
			return;
		}
		ffc_audit2_page_text( 'random-space-fact-generator', array( 'shows one fact about the planets, the Moon, the Sun or the solar system at a time, chosen at random.' => 'shows one fact at a time, chosen at random, about planets, moons, the Sun, stars, galaxies or space exploration.' ) );
		$page = get_page_by_path( 'random-space-fact-generator', OBJECT, 'page' );
		if ( $page ) {
			update_post_meta( $page->ID, FactFusion_Content::DESCRIPTION_META, 'Get a random space fact in one click, from planets and moons to stars and galaxies. Each one links to its source and shows the date it was last verified.' );
			ffc_purge( array( get_permalink( $page ), home_url( '/' ) ) ); // The homepage card shows the description.
			ffc_indexnow( array( get_permalink( $page ) ) );
		}
	},
	100
);

/** Old => new text of the space generator page. */
function ffc_audit2_space_text() {
	return array(
		'At the time of writing, every space fact here was checked against a page published by NASA, and each one links to that page.' => 'Each fact links to the source it was checked against. For many that is NASA or the European Space Agency; others cite a reference work or a science news site, and the tier next to the source tells you which kind it is.',
		'You can open the NASA page and compare the wording yourself.' => 'You can open the source and compare the wording yourself.',
		'An editor opens the NASA page, finds the sentence' => 'An editor opens the source page, finds the sentence',
		'with its NASA source, on any web page'             => 'with its source, on any web page',
		'Why are the sources all NASA?'                     => 'Are all the sources NASA?',
		'NASA runs many of the missions that measured these things and publishes the figures itself, which makes it a primary source. We rank it Tier A. Other space agencies and peer-reviewed studies qualify in the same way.' => 'No. NASA runs many of the missions that measured these things and publishes the figures itself, which makes it a primary source, so we rank it Tier A along with other space agencies and peer-reviewed studies. Some space facts here cite reference works such as Wikipedia (Tier B) or other sites (Tier C). The tier is shown under every fact.',
	);
}

/** Old => new text of the Venus guide. */
function ffc_audit2_venus_text() {
	return array(
		"so a Venus day is longer than a Venus year.</p>\n<!-- /wp:paragraph -->" => "so a Venus day is longer than a Venus year.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:paragraph -->\n<p>That is one full spin, measured against the stars. From one sunrise to the next, a day on Venus is shorter, about 117 Earth days, because Venus spins backward while it travels around the Sun. NASA's <a href=\"https://nssdc.gsfc.nasa.gov/planetary/factsheet/venusfact.html\">Venus fact sheet</a> lists it as 2,802 hours.</p>\n<!-- /wp:paragraph -->",
		'so the day is longer than the year.</p>' => 'so the day is longer than the year. From one sunrise to the next takes about 117 Earth days.</p>',
	);
}

/** The editor's introduction: Ali's own reason for the site, and what the About and How we verify pages say. */
function ffc_audit2_bio() {
	return "I am the founder and editor of FactFusion AI. I am based in Pakistan, and I own and run the site myself.\n\nFacts are fun. The world is full of strange things, and reading about them is good entertainment. But some of the facts that get passed around are wrong. I built this site to collect facts and publish each one with its source, so that you can check it yourself and tell a myth from the real thing.\n\nBefore a fact is published, I open its source and check that it says the same thing. AI helps to draft headlines, short answers and explanations, but it never decides whether a fact is true and never adds a source.\n\nIf you find a mistake, please tell me. I check the fact against its source again and correct it.";
}

/** Replaces text in one page. Returns the old strings that were not found. */
function ffc_audit2_page_text( $slug, $map ) {
	global $wpdb;
	$page = get_page_by_path( $slug, OBJECT, 'page' );
	if ( ! $page ) {
		return array( 'page missing' );
	}
	$content = str_replace( "\r\n", "\n", $page->post_content );
	$missed  = array_values( array_filter( array_keys( $map ), static fn( $old ) => ! str_contains( $content, $old ) ) );
	$new     = strtr( $content, $map );
	if ( $new !== $content ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update( $wpdb->posts, array( 'post_content' => $new, 'post_modified' => current_time( 'mysql' ), 'post_modified_gmt' => current_time( 'mysql', true ) ), array( 'ID' => (int) $page->ID ) );
		clean_post_cache( (int) $page->ID );
	}
	return $missed;
}

function ffc_audit2_run() {
	global $wpdb;
	$table = FactFusion_DB::table( 'facts' );
	$log   = array();
	$ping  = array( home_url( '/' ), home_url( '/' . FFC_OLD_GENERATOR . '/' ) );

	// 1. Facts still set to Indexed. The ids are kept in the log so this can be undone.
	$overrides = ffc_index_overrides();
	$open      = array_keys( array_filter( $overrides, static fn( $choice ) => ! empty( $choice['index'] ) ) );
	foreach ( $open as $id ) {
		$fact = FactFusion_Facts::get( (int) $id );
		if ( $fact && 'published' === $fact->status ) {
			$ping[] = FactFusion_Facts::url( $fact );
		}
		unset( $overrides[ $id ] );
	}
	update_option( FFC_INDEX_OVERRIDES, $overrides, false );
	ffc_index_sweep();
	$log['noindexed'] = $open;

	// 2. Space generator page.
	$log['space_missed'] = ffc_audit2_page_text( 'random-space-fact-generator', ffc_audit2_space_text() );
	$space               = get_page_by_path( 'random-space-fact-generator', OBJECT, 'page' );
	if ( $space ) {
		update_post_meta( $space->ID, FactFusion_Content::TITLE_META, 'Random Space Fact Generator With Sources' );
		$ping[] = get_permalink( $space );
	}

	// 3. Venus guide. An editor has reviewed it, so it is no longer refreshed from data/depth/pages.
	$log['venus_missed'] = ffc_audit2_page_text( 'facts-about-venus', ffc_audit2_venus_text() );
	$ping[]              = home_url( '/facts-about-venus/' );

	// 4. History and fiction that sat in Space.
	$history = FactFusion_Categories::get_by_slug( 'history' );
	foreach ( $history ? array( 'zenith-balloon-victims-tomb', 'neutron-stars-in-fiction', 'first-anti-gravity-in-science-fiction' ) : array() as $slug ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$log['moved'][ $slug ] = $wpdb->update( $table, array( 'category_id' => (int) $history->id ), array( 'slug' => $slug ) );
	}

	// 5. The generator page: out of menus and the sitemap; links to it go to the homepage.
	$old = get_page_by_path( FFC_OLD_GENERATOR, OBJECT, 'page' );
	if ( $old ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$wpdb->update( $wpdb->posts, array( 'post_status' => 'draft' ), array( 'ID' => (int) $old->ID ) );
		clean_post_cache( (int) $old->ID );
		$link = 'href="' . home_url( '/' . FFC_OLD_GENERATOR . '/' ) . '"';
		$ids  = $wpdb->get_col( $wpdb->prepare( 'SELECT ID FROM %i WHERE post_type = %s AND post_content LIKE %s', $wpdb->posts, 'page', '%' . $wpdb->esc_like( $link ) . '%' ) );
		foreach ( $ids as $id ) {
			$wpdb->query( $wpdb->prepare( 'UPDATE %i SET post_content = REPLACE(post_content, %s, %s) WHERE ID = %d', $wpdb->posts, $link, 'href="' . home_url( '/' ) . '"', (int) $id ) );
			clean_post_cache( (int) $id );
		}
		// phpcs:enable
		$log['links_moved'] = $ids;
	}

	// 6. The editor's introduction. Text already written in the profile is kept.
	$editor = FactFusion_Profiles::get_by_slug( FFC_EDITOR_SLUG );
	if ( $editor ) {
		if ( '' === trim( (string) get_user_meta( $editor->ID, 'description', true ) ) ) {
			update_user_meta( $editor->ID, 'description', ffc_audit2_bio() );
			$log['bio'] = 'added';
		}
		if ( '' === FactFusion_Profiles::linkedin( $editor ) ) {
			update_user_meta( $editor->ID, FactFusion_Profiles::LINKEDIN, 'https://www.linkedin.com/in/ali-ahmad-chaudhry-12777486/' );
			$log['linkedin'] = 'added';
		}
		$ping[] = FactFusion_Profiles::url( $editor );
	}

	delete_transient( FactFusion_Home::FOOTER_TRANSIENT );
	FactFusion_Facts::changed();
	ffc_purge( true ); // The menu and footer are on every page.
	ffc_indexnow( $ping );
	return $log;
}

/*
 * /random-fact-generator/ goes to the homepage while its page is not published.
 */
add_action(
	'template_redirect',
	static function () {
		if ( trim( ffc_request_path(), '/' ) !== FFC_OLD_GENERATOR || is_preview() ) {
			return;
		}
		$page = get_page_by_path( FFC_OLD_GENERATOR, OBJECT, 'page' );
		if ( ! $page || 'publish' !== $page->post_status ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	},
	1
);

/*
 * Header menu: Guides and Tools, which open those sections of the homepage. On small screens
 * the menu moves to its own row under the logo.
 */
add_filter(
	'render_block_core/navigation',
	static function ( $html, $block ) {
		$end = strrpos( $html, '</ul>' );
		if ( ! str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'ff-header__nav' ) || false === $end ) {
			return $html;
		}
		$items = '';
		foreach ( array( 'Guides' => '/#ffc-topic-guides', 'Tools' => '/#ffc-tools' ) as $label => $path ) {
			$items .= sprintf( '<li class="wp-block-navigation-item wp-block-navigation-link"><a class="wp-block-navigation-item__content" href="%s"><span class="wp-block-navigation-item__label">%s</span></a></li>', esc_url( home_url( $path ) ), esc_html( $label ) );
		}
		return substr_replace( $html, $items, $end, 0 );
	},
	10,
	2
);

add_action(
	'wp_head',
	static function () {
		echo '<style id="ffc-header-nav">@media (max-width:759px){.ff-header__inner{column-gap:.5rem;row-gap:0}.ff-header__inner .ff-brand{margin-right:auto}.ff-header__inner .ff-header__actions{display:contents}.ff-header__inner .ff-header__nav{order:9;flex:1 0 100%}.ff-header__inner .ff-header__nav .wp-block-navigation__container{column-gap:clamp(.875rem,5vw,1.25rem);row-gap:0}}</style>' . "\n";
	},
	20
);
