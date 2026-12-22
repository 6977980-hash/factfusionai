<?php
/**
 * Fixes from the 23 Dec 2026 audit cross-check:
 * - brings the editor's public page back (/author/ali-ahmad-chaudhry/ was a 404);
 * - unpublishes four facts cut loose from their source's context;
 * - links every topic guide and myth page from the homepage.
 */

defined( 'ABSPATH' ) || exit;

/** The editor page address that the About and How we verify pages link to. */
const FFC_EDITOR_SLUG = 'ali-ahmad-chaudhry';

add_action(
	'init',
	static function () {
		if ( get_option( 'ffc_recovery_v1' ) || ! class_exists( 'FactFusion_Facts' ) || ! class_exists( 'FactFusion_Profiles' ) || ! add_option( 'ffc_recovery_v1_lock', time(), '', false ) ) {
			return;
		}
		update_option( 'ffc_recovery_v1', ffc_recovery_run(), false );
		delete_option( 'ffc_recovery_v1_lock' );
	},
	99
);

function ffc_recovery_run() {
	global $wpdb;
	$table = FactFusion_DB::table( 'facts' );
	$log   = array();

	// 1. The editor page. It hangs on a setting of the user account, which went missing with the
	// old account. The editor is the account that verified the most published facts.
	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	$editor  = 0;
	$missing = array();
	foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SELECT author_id FROM %i WHERE status = %s AND author_id > 0 GROUP BY author_id ORDER BY COUNT(*) DESC', $table, 'published' ) ) as $id ) {
		$user = get_userdata( (int) $id );
		if ( ! $user ) {
			$missing[] = (int) $id;
		} elseif ( ! $editor && user_can( $user, factfusion_capability() ) ) {
			$editor = (int) $id;
		}
	}
	$log['editor']           = $editor;
	$log['missing_accounts'] = $missing;
	if ( $editor && ! FactFusion_Profiles::get_by_slug( FFC_EDITOR_SLUG ) ) {
		update_user_meta( $editor, FactFusion_Profiles::SLUG, FFC_EDITOR_SLUG );
		if ( '' === FactFusion_Profiles::role( get_userdata( $editor ) ) ) {
			update_user_meta( $editor, FactFusion_Profiles::ROLE, 'Founder and editor' );
		}
		$log['profile'] = 'restored';
	}
	// Facts verified by the deleted account go to the editor's current one: the site has one editor.
	foreach ( $editor ? $missing : array() as $id ) {
		$log['moved'][ $id ] = $wpdb->update( $table, array( 'author_id' => $editor ), array( 'author_id' => $id ) );
	}

	// 2. Sentences copied without their context: "22 visible stars" counts only the stars nearest
	// to the Sun, and the other three never say what they are about. Draft keeps the text.
	foreach ( array( 'visible-stars-without-a-telescope', 'climate-disruptions-from-volcanic-eruptions', 'understanding-volcanic-eruptive-phases', 'cave-depth-measurement' ) as $slug ) {
		$log['unpublished'][ $slug ] = $wpdb->update( $table, array( 'status' => 'draft' ), array( 'slug' => $slug, 'status' => 'published' ) );
	}
	// phpcs:enable
	FactFusion_Facts::changed();
	return $log;
}

// Every topic guide and myth page, as compact cards under the homepage guide cards.
add_filter(
	'do_shortcode_tag',
	static function ( $output, $tag, $attr ) {
		if ( 'factfusion_guides' !== $tag || ! is_string( $output ) || 'cards' !== ( is_array( $attr ) ? ( $attr['layout'] ?? '' ) : '' ) || ! is_front_page() || ! function_exists( 'ffc_depth_live_pages' ) ) {
			return $output;
		}
		$cards = '';
		foreach ( ffc_depth_live_pages() as $def_page ) {
			list( $def, $page ) = $def_page;
			$cards .= sprintf(
				'<li><a class="ff-guide-card" href="%1$s"><span class="ff-guide-card__kind">%2$s</span><span class="ff-guide-card__title">%3$s</span></a></li>',
				esc_url( get_permalink( $page ) ),
				'hub' === $def['kind'] ? 'Topic guide' : 'Myth check',
				esc_html( get_the_title( $page ) )
			);
		}
		if ( '' === $cards ) {
			return $output;
		}
		return $output . '<section class="ff-home-section ff-guides" aria-labelledby="ffc-topic-guides"><div class="ff-home-head"><div><h2 class="wp-block-heading" id="ffc-topic-guides">Topic guides and myth checks</h2><p class="ff-home-head__lede">One subject at a time, with word-for-word quotes from the sources.</p></div></div><ul class="ff-guide-cards">' . $cards . '</ul></section>';
	},
	10,
	3
);
