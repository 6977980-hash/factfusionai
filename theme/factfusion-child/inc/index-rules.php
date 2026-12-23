<?php
/**
 * Index rule for fact pages: facts are Noindex by default (Ali's choice, 23 Dec 2026).
 *
 * The site should rank through its guides, so a published fact is kept out of search engines
 * and the sitemap unless an editor sets it to Indexed by hand in FactFusion AI → Index rules.
 * The 32 facts first left open for their Bing impressions were closed too (inc/audit2-fixes.php).
 * Noindex facts still show on the site (category pages, quiz, daily challenge, related facts).
 *
 * The quality check below (official source, quoted "How we know", no filler text) no longer
 * decides indexing; it is shown to the editor as a guide to how good a fact page is.
 * Fact text is never changed here.
 */

defined( 'ABSPATH' ) || exit;

const FFC_INDEX_OVERRIDES = 'ffc_index_overrides';

/** Domain endings that count as official (matched against the end of the host name). */
function ffc_index_official_suffixes() {
	return (array) apply_filters(
		'ffc_index_official_suffixes',
		array(
			// Government, military, universities and intergovernmental bodies.
			'.gov', '.mil', '.edu', '.int',
			'.gov.uk', '.ac.uk', '.nhs.uk', '.gc.ca', '.gov.au', '.edu.au', '.govt.nz', '.ac.nz', '.gov.in', '.ac.in', '.ac.jp', '.go.jp', '.europa.eu',
			// Space and science agencies outside those endings.
			'esa.int', 'jaxa.jp', 'cnes.fr', 'dlr.de', 'csa-asc.gc.ca', 'eso.org', 'cern.ch', 'metoffice.gov.uk', 'bom.gov.au', 'iau.org', 'bipm.org',
			'who.int', 'un.org', 'unesco.org', 'fao.org', 'wmo.int', 'nhm.ac.uk', 'si.edu', 'mpg.de',
			// Major science journals and publishers of peer-reviewed research.
			'nature.com', 'science.org', 'sciencemag.org', 'pnas.org', 'cell.com', 'thelancet.com', 'nejm.org', 'bmj.com', 'jamanetwork.com',
			'sciencedirect.com', 'springer.com', 'wiley.com', 'royalsocietypublishing.org', 'academic.oup.com', 'iop.org', 'aps.org',
			'plos.org', 'agu.org', 'aaas.org', 'annualreviews.org', 'cambridge.org', 'tandfonline.com', 'acs.org', 'rsc.org', 'aanda.org',
			'cochranelibrary.com', 'doi.org',
		)
	);
}

/** Whether a source URL is on an official domain. */
function ffc_index_is_official( $url ) {
	$host = strtolower( (string) wp_parse_url( (string) $url, PHP_URL_HOST ) );
	if ( '' === $host ) {
		return false;
	}
	foreach ( ffc_index_official_suffixes() as $suffix ) {
		$suffix = strtolower( $suffix );
		if ( '.' === $suffix[0] ? str_ends_with( $host, $suffix ) : ( $host === $suffix || str_ends_with( $host, '.' . $suffix ) ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Generic filler that AI text falls back on: a label => regular expression. A fact whose text
 * has any of these fails the quality check. Add new ones here as they are found.
 */
function ffc_index_filler_phrases() {
	return (array) apply_filters(
		'ffc_index_filler_phrases',
		array(
			'for an ordinary reader'      => '/\bfor (?:an?|the) (?:ordinary|everyday|average|typical|general) (?:reader|person|individual)/i',
			'for everyday readers'        => '/\bfor (?:everyday|ordinary|average) (?:readers|people|folks)\b/i',
			'shifted the trajectory'      => '/\bshift(?:ed|s)? the trajectory\b/i',
			'paved the way'               => '/\bpav(?:ed|es|ing) the way\b/i',
			'a testament to'              => '/\b(?:a|is a|stands as a) testament to\b/i',
			'serves as a reminder'        => '/\bserves? as an? (?:\w+ )?reminder\b/i',
			'underscores the importance'  => '/\bunderscor(?:es|ed|ing) the (?:importance|significance)\b/i',
			'highlights the importance'   => '/\bhighlight(?:s|ed|ing) the (?:importance|significance)\b/i',
			'it is worth noting'          => '/\bit(?:\'s| is) worth noting\b/i',
			'delve'                       => '/\bdelv(?:e|es|ed|ing)\b/i',
			'in today\'s world'           => '/\bin today\'s (?:world|fast-paced)/i',
			'in the grand scheme'         => '/\bin the grand scheme\b/i',
			'tapestry'                    => '/\btapestry\b/i',
			'ever-evolving'               => '/\bever[- ]evolving\b/i',
			'foundational to understanding' => '/\bfoundational to (?:our )?understanding\b/i',
			'reminds us that'             => '/\breminds us (?:that|of|how)\b/i',
			'captures the imagination'    => '/\bcaptur(?:es|ed|ing) the imagination\b/i',
			'a fascinating glimpse'       => '/\ba (?:fascinating|unique|rare) glimpse\b/i',
			'sheds light on'              => '/\bshed(?:s|ding)? (?:new )?light on\b/i',
			'what this means for you'     => '/\bwhat (?:this|it) means for (?:you|us|readers)\b/i',
		)
	);
}

/** The filler phrases found in a fact's AI-written text (labels). */
function ffc_index_filler_found( $fact ) {
	$text  = wp_strip_all_tags( ( $fact->short_answer ?? '' ) . "\n" . ( $fact->explanation ?? '' ) . "\n" . ( $fact->how_we_know ?? '' ) );
	$found = array();
	foreach ( ffc_index_filler_phrases() as $label => $pattern ) {
		if ( preg_match( $pattern, $text ) ) {
			$found[] = $label;
		}
	}
	return $found;
}

/**
 * Sources for many facts in one query: fact id => source rows.
 *
 * @param int[] $ids Fact ids.
 */
function ffc_index_sources_for( $ids ) {
	global $wpdb;
	$ids = array_filter( array_map( 'intval', (array) $ids ) );
	$out = array_fill_keys( $ids, array() );
	foreach ( array_chunk( $ids, 500 ) as $chunk ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT l.fact_id, s.url, s.source_name, s.tier FROM %i l INNER JOIN %i s ON s.id = l.source_id WHERE l.fact_id IN (' . implode( ',', $chunk ) . ')', FactFusion_DB::table( 'fact_sources' ), FactFusion_DB::table( 'sources' ) ) );
		foreach ( (array) $rows as $row ) {
			$out[ (int) $row->fact_id ][] = $row;
		}
	}
	return $out;
}

/**
 * What the quality check says for one fact.
 *
 * @param object     $fact    Fact row (with how_we_know and source_quotes when the columns exist).
 * @param array|null $sources Its source rows, or null to load them.
 * @return array{index:bool,reasons:string[]}
 */
function ffc_index_verdict( $fact, $sources = null ) {
	if ( null === $sources ) {
		$sources = FactFusion_Sources::for_fact( (int) $fact->id );
	}
	$reasons  = array();
	$official = false;
	foreach ( $sources as $source ) {
		$official = $official || ffc_index_is_official( $source->url );
	}
	if ( ! $official ) {
		$hosts = array();
		foreach ( $sources as $source ) {
			$hosts[] = preg_replace( '/^www\./', '', (string) wp_parse_url( $source->url, PHP_URL_HOST ) );
		}
		$hosts     = array_values( array_unique( array_filter( $hosts ) ) );
		$reasons[] = $hosts ? 'No official source (only ' . implode( ', ', $hosts ) . ')' : 'No source';
	}
	$quotes = function_exists( 'ffc_depth_quotes' ) ? ffc_depth_quotes( $fact ) : array();
	$quoted = false;
	foreach ( $sources as $source ) {
		$quoted = $quoted || '' !== trim( (string) ( $quotes[ $source->url ] ?? '' ) );
	}
	if ( '' === trim( (string) ( $fact->how_we_know ?? '' ) ) ) {
		$reasons[] = 'No "How we know" section';
	} elseif ( ! $quoted ) {
		$reasons[] = '"How we know" has no source quote';
	}
	$filler = ffc_index_filler_found( $fact );
	if ( $filler ) {
		$reasons[] = 'Filler text: "' . implode( '", "', $filler ) . '"';
	}
	return array(
		'index'   => ! $reasons,
		'reasons' => $reasons,
	);
}

/** Manual choices: fact id => array( index => 0|1, by => user id, at => date ). */
function ffc_index_overrides() {
	return (array) get_option( FFC_INDEX_OVERRIDES, array() );
}

/** 1 or 0 for a fact being published: the editor's manual choice if any, else Noindex. */
function ffc_index_decide( $fact ) {
	$override = ffc_index_overrides()[ (int) $fact->id ] ?? null;
	return $override ? (int) $override['index'] : 0;
}

/* -------------------------------------------------------------------------
 * Admin: FactFusion AI → Index rules.
 * ---------------------------------------------------------------------- */

add_action(
	'admin_menu',
	static function () {
		if ( ! class_exists( 'FactFusion_Facts' ) ) {
			return;
		}
		add_submenu_page( 'factfusion', 'Index rules', 'Index rules', factfusion_capability(), 'ffc-index', 'ffc_index_page', 3 );
	},
	20
);

add_action(
	'admin_post_ffc_index_set',
	static function () {
		if ( ! current_user_can( factfusion_capability() ) ) {
			wp_die( 'Not allowed' );
		}
		check_admin_referer( 'ffc_index_set' );
		$id    = absint( $_POST['id'] ?? 0 );
		$index = absint( $_POST['index'] ?? 0 ) ? 1 : 0;
		$fact  = $id ? FactFusion_Facts::get( $id ) : null;
		if ( $fact ) {
			global $wpdb;
			// Only the index flag changes: no other field, and the fact text stays as it is.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->update( FactFusion_DB::table( 'facts' ), array( 'is_indexable' => $index ), array( 'id' => $id ) );
			$overrides        = ffc_index_overrides();
			$overrides[ $id ] = array(
				'index' => $index,
				'by'    => get_current_user_id(),
				'at'    => gmdate( 'Y-m-d H:i' ),
			);
			update_option( FFC_INDEX_OVERRIDES, $overrides, false );
			do_action( 'factfusion_facts_changed' ); // Clears the cached fact lists and sitemap.
		}
		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url( 'admin.php?page=ffc-index' ) );
		exit;
	}
);

/** Every published fact with its rule verdict. */
function ffc_index_report() {
	global $wpdb;
	$cols = function_exists( 'ffc_depth_db_ready' ) && ffc_depth_db_ready() ? ', how_we_know, source_quotes' : '';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
	$facts     = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, slug, title, category_id, is_indexable, verification_status, short_answer, explanation{$cols} FROM %i WHERE status = %s ORDER BY fact_number ASC", FactFusion_DB::table( 'facts' ), 'published' ) );
	$sources   = ffc_index_sources_for( wp_list_pluck( $facts, 'id' ) );
	$overrides = ffc_index_overrides();
	$rows      = array();
	foreach ( $facts as $fact ) {
		$verdict = ffc_index_verdict( $fact, $sources[ (int) $fact->id ] ?? array() );
		$rows[]  = array(
			'fact'     => $fact,
			'now'      => (bool) $fact->is_indexable && 'verified' === $fact->verification_status,
			'rule'     => $verdict['index'],
			'reasons'  => $verdict['reasons'],
			'override' => $overrides[ (int) $fact->id ] ?? null,
		);
	}
	return $rows;
}

function ffc_index_page() {
	$rows   = ffc_index_report();
	$view   = sanitize_key( $_GET['view'] ?? 'indexed' ); // phpcs:ignore WordPress.Security.NonceVerification
	$counts = array(
		'all'     => count( $rows ),
		'indexed' => 0,
		'noindex' => 0,
	);
	foreach ( $rows as $row ) {
		++$counts[ $row['now'] ? 'indexed' : 'noindex' ];
	}
	$views = array(
		'indexed' => 'Indexed now',
		'noindex' => 'Noindex now',
		'all'     => 'All published',
	);
	$cats = array();
	foreach ( FactFusion_Categories::all() as $cat ) {
		$cats[ (int) $cat->id ] = $cat->name;
	}
	?>
	<div class="wrap">
		<h1>Index rules</h1>
		<p style="font-size:14px;max-width:820px">Facts are <strong>Noindex by default</strong>: they show on the site, in category pages, the quiz and the daily challenge, but not in Google, Bing or the sitemap. The site ranks through its guides. Every new fact is published as Noindex, whichever way it is published.</p>
		<p style="font-size:14px;max-width:820px">Only facts set to <strong>Indexed</strong> here with the button are open to search engines. This button is the only switch: the "Search engines" box on the fact edit screen does not override it. "Quality check" shows whether the page has an official source, a quoted "How we know" section and no filler text.</p>
		<table class="widefat striped" style="max-width:820px;margin:12px 0">
			<tbody>
				<tr><td>Published facts</td><td><strong><?php echo (int) $counts['all']; ?></strong></td></tr>
				<tr><td>Indexed now</td><td><strong><?php echo (int) $counts['indexed']; ?></strong></td></tr>
				<tr><td>Noindex now</td><td><strong><?php echo (int) $counts['noindex']; ?></strong></td></tr>
			</tbody>
		</table>
		<ul class="subsubsub" style="float:none">
			<?php foreach ( $views as $key => $label ) : ?>
				<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=ffc-index&view=' . $key ) ); ?>"<?php echo $view === $key ? ' class="current"' : ''; ?>><?php echo esc_html( $label ); ?></a> |</li>
			<?php endforeach; ?>
		</ul>
		<table class="widefat striped" id="ffc-index-table">
			<thead><tr><th>Fact</th><th>Now</th><th>Quality check</th><th>Why</th><th>Set by hand</th></tr></thead>
			<tbody>
			<?php
			foreach ( $rows as $row ) :
				if ( ( 'indexed' === $view && ! $row['now'] ) || ( 'noindex' === $view && $row['now'] ) ) {
					continue;
				}
				$fact = $row['fact'];
				?>
				<tr>
					<td><a href="<?php echo esc_url( FactFusion_Facts::url( $fact ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $fact->title ); ?></a><br><span style="color:#646970"><?php echo esc_html( $cats[ (int) $fact->category_id ] ?? '' ); ?></span></td>
					<td><?php echo $row['now'] ? '<strong style="color:#00a32a">Indexed</strong>' : '<strong style="color:#b32d2e">Noindex</strong>'; ?><?php echo $row['override'] ? '<br><small>set by hand</small>' : ''; ?></td>
					<td><?php echo $row['rule'] ? 'Pass' : 'Not met'; ?></td>
					<td><?php echo esc_html( $row['reasons'] ? implode( '; ', $row['reasons'] ) : 'Meets all three' ); ?></td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'ffc_index_set' ); ?>
							<input type="hidden" name="action" value="ffc_index_set">
							<input type="hidden" name="id" value="<?php echo (int) $fact->id; ?>">
							<input type="hidden" name="index" value="<?php echo $row['now'] ? 0 : 1; ?>">
							<button class="button"><?php echo $row['now'] ? 'Make Noindex' : 'Make Indexed'; ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Noindex batch 1 (Ali's choice, 4 Dec 2026): 114 existing facts that fail the rule on
 * source or filler and have zero impressions in Google and Bing. Applied once; only the
 * index flag changes. Each fact is recorded as a manual choice, so it shows "set by hand"
 * on the Index rules page and can be put back one by one, or all at once with "Undo batch 1".
 * ---------------------------------------------------------------------- */

const FFC_INDEX_BATCH1 = 'ffc_index_batch1';

/** Ids of the published facts in batch 1. */
function ffc_index_batch1_ids() {
	global $wpdb;
	$slugs = (array) require __DIR__ . '/../data/noindex-batch-1.php';
	if ( ! $slugs || ! class_exists( 'FactFusion_DB' ) ) {
		return array();
	}
	$marks = implode( ',', array_fill( 0, count( $slugs ), '%s' ) );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
	return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE status = 'published' AND slug IN ($marks)", array_merge( array( FactFusion_DB::table( 'facts' ) ), $slugs ) ) ) );
}

/** Sets the batch 1 facts to Noindex (1 = apply) or back to Indexed (0 = undo). */
function ffc_index_batch1_set( $index ) {
	global $wpdb;
	$ids       = ffc_index_batch1_ids();
	$overrides = ffc_index_overrides();
	foreach ( $ids as $id ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update( FactFusion_DB::table( 'facts' ), array( 'is_indexable' => $index ), array( 'id' => $id ) );
		$overrides[ $id ] = array(
			'index' => $index,
			'by'    => get_current_user_id(),
			'at'    => gmdate( 'Y-m-d H:i' ),
			'batch' => 1,
		);
	}
	update_option( FFC_INDEX_OVERRIDES, $overrides, false );
	do_action( 'factfusion_facts_changed' );
	return count( $ids );
}

add_action(
	'init',
	static function () {
		if ( get_option( FFC_INDEX_BATCH1 ) || ! class_exists( 'FactFusion_DB' ) ) {
			return;
		}
		update_option( FFC_INDEX_BATCH1, array( 'applied' => gmdate( 'Y-m-d H:i' ), 'count' => 0 ), false ); // Saved first: runs once.
		$count = ffc_index_batch1_set( 0 );
		update_option( FFC_INDEX_BATCH1, array( 'applied' => gmdate( 'Y-m-d H:i' ), 'count' => $count ), false );
	},
	30
);

add_action(
	'admin_post_ffc_index_batch1_undo',
	static function () {
		if ( ! current_user_can( factfusion_capability() ) ) {
			wp_die( 'Not allowed' );
		}
		check_admin_referer( 'ffc_index_batch1_undo' );
		ffc_index_batch1_set( 1 );
		update_option( FFC_INDEX_BATCH1, array( 'undone' => gmdate( 'Y-m-d H:i' ) ) + (array) get_option( FFC_INDEX_BATCH1, array() ), false );
		wp_safe_redirect( admin_url( 'admin.php?page=ffc-index&view=noindex' ) );
		exit;
	}
);

add_action(
	'admin_notices',
	static function () {
		$batch = (array) get_option( FFC_INDEX_BATCH1, array() );
		if ( 'ffc-index' !== sanitize_key( $_GET['page'] ?? '' ) /* phpcs:ignore WordPress.Security.NonceVerification */ || empty( $batch['applied'] ) || ! empty( $batch['undone'] ) ) {
			return;
		}
		?>
		<div class="notice notice-info"><p>Batch 1: <?php echo (int) ( $batch['count'] ?? 0 ); ?> facts with no official source or filler text and zero impressions in Google and Bing were set to Noindex on <?php echo esc_html( $batch['applied'] ); ?> UTC. They are still on the site.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'ffc_index_batch1_undo' ); ?><input type="hidden" name="action" value="ffc_index_batch1_undo"><p><button class="button">Undo batch 1 (make them Indexed again)</button></p></form>
		</div>
		<?php
	}
);

/* -------------------------------------------------------------------------
 * Noindex by default (Ali's choice, 23 Dec 2026). On the first run the facts in
 * data/index-keep.php are recorded as Indexed by hand and every other published fact is set to
 * Noindex. After that the same sweep runs whenever facts change, so a fact published in any
 * way stays out of search engines. Only the index flag changes.
 * ---------------------------------------------------------------------- */

const FFC_INDEX_DEFAULT_OFF = 'ffc_index_default_off';

/** Sets every published fact without a manual "Indexed" choice to Noindex. Returns their ids. */
function ffc_index_sweep() {
	global $wpdb;
	$table = FactFusion_DB::table( 'facts' );
	$allow = array_keys( array_filter( ffc_index_overrides(), static fn( $choice ) => ! empty( $choice['index'] ) ) );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$open = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE status = %s AND is_indexable = %d', $table, 'published', 1 ) ) );
	$ids  = array_values( array_diff( $open, array_map( 'intval', $allow ) ) );
	foreach ( $ids as $id ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update( $table, array( 'is_indexable' => 0 ), array( 'id' => $id ) );
	}
	return $ids;
}

// Before the caches and the sitemap are refreshed (priority 10).
add_action(
	'factfusion_facts_changed',
	static function () {
		$state = (array) get_option( FFC_INDEX_DEFAULT_OFF, array() );
		if ( ! empty( $state['applied'] ) ) {
			ffc_index_sweep();
		}
	},
	1
);

add_action(
	'init',
	static function () {
		if ( ! class_exists( 'FactFusion_DB' ) || ! class_exists( 'FactFusion_Facts' ) || get_option( FFC_INDEX_DEFAULT_OFF ) ) {
			return;
		}
		$overrides = ffc_index_overrides();
		$keep      = 0;
		foreach ( (array) require __DIR__ . '/../data/index-keep.php' as $slug ) {
			$fact = FactFusion_Facts::get_by_slug( $slug );
			if ( ! $fact || 'published' !== $fact->status ) {
				continue;
			}
			++$keep;
			if ( ! isset( $overrides[ (int) $fact->id ] ) ) {
				$overrides[ (int) $fact->id ] = array(
					'index' => 1,
					'by'    => 0,
					'at'    => gmdate( 'Y-m-d H:i' ),
					'batch' => 2,
				);
			}
		}
		// add_option fails when another request got here first, so this runs once.
		if ( ! $keep || ! add_option( FFC_INDEX_DEFAULT_OFF, array( 'started' => gmdate( 'Y-m-d H:i' ) ), '', false ) ) {
			return;
		}
		update_option( FFC_INDEX_OVERRIDES, $overrides, false );
		// The ids are kept so the switch can be undone.
		$ids = ffc_index_sweep();
		update_option( FFC_INDEX_DEFAULT_OFF, array( 'applied' => gmdate( 'Y-m-d H:i' ), 'kept' => $keep, 'ids' => $ids ), false );
		do_action( 'factfusion_facts_changed' );
	},
	31
);

add_action(
	'admin_post_ffc_index_default_undo',
	static function () {
		if ( ! current_user_can( factfusion_capability() ) ) {
			wp_die( 'Not allowed' );
		}
		check_admin_referer( 'ffc_index_default_undo' );
		global $wpdb;
		$state     = (array) get_option( FFC_INDEX_DEFAULT_OFF, array() );
		$overrides = ffc_index_overrides();
		foreach ( (array) ( $state['ids'] ?? array() ) as $id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->update( FactFusion_DB::table( 'facts' ), array( 'is_indexable' => 1 ), array( 'id' => (int) $id ) );
			$overrides[ (int) $id ] = array(
				'index' => 1,
				'by'    => get_current_user_id(),
				'at'    => gmdate( 'Y-m-d H:i' ),
			);
		}
		update_option( FFC_INDEX_OVERRIDES, $overrides, false );
		$state['undone'] = gmdate( 'Y-m-d H:i' );
		update_option( FFC_INDEX_DEFAULT_OFF, $state, false );
		do_action( 'factfusion_facts_changed' );
		wp_safe_redirect( admin_url( 'admin.php?page=ffc-index' ) );
		exit;
	}
);

add_action(
	'admin_notices',
	static function () {
		$state = (array) get_option( FFC_INDEX_DEFAULT_OFF, array() );
		if ( 'ffc-index' !== sanitize_key( $_GET['page'] ?? '' ) /* phpcs:ignore WordPress.Security.NonceVerification */ || empty( $state['applied'] ) || ! empty( $state['undone'] ) ) {
			return;
		}
		?>
		<div class="notice notice-info"><p>Batch 2: <?php echo count( (array) $state['ids'] ); ?> older facts were set to Noindex on <?php echo esc_html( $state['applied'] ); ?> UTC. The facts with Bing impressions that first stayed Indexed were set to Noindex later the same day.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'ffc_index_default_undo' ); ?><input type="hidden" name="action" value="ffc_index_default_undo"><p><button class="button">Undo batch 2 (make them Indexed again; new facts stay Noindex)</button></p></form>
		</div>
		<?php
	}
);
