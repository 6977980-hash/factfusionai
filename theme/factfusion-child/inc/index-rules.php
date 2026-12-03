<?php
/**
 * Index rule for fact pages: which published facts search engines may index.
 *
 * A fact is indexed only when all three hold:
 * 1. At least one of its sources is an official site: a government, university or space agency
 *    domain, or a major science journal. Wikipedia or a magazine alone is not enough.
 * 2. It has a "How we know" section with at least one quote copied from a linked source.
 * 3. Its AI-written text (short answer, explanation, "How we know") has none of the generic
 *    filler phrases in ffc_index_filler_phrases().
 * Otherwise it is Noindex: kept out of the sitemap and search results, but still shown on the
 * site (category pages, quiz, daily challenge, related facts).
 *
 * The rule is applied when Today's 5 publishes a fact. Existing facts are only checked and
 * shown in FactFusion AI → Index rules; nothing already published is changed automatically.
 * An editor can set any fact to Indexed or Noindex there with one click (a manual override).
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
 * has any of these is not indexed. Add new ones here as they are found.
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
 * What the rule says for one fact.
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

/** 1 or 0 for a fact being published: the editor's manual choice if any, else the rule. */
function ffc_index_decide( $fact ) {
	$override = ffc_index_overrides()[ (int) $fact->id ] ?? null;
	if ( $override ) {
		return (int) $override['index'];
	}
	return ffc_index_verdict( $fact )['index'] ? 1 : 0;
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
	$view   = sanitize_key( $_GET['view'] ?? 'change' ); // phpcs:ignore WordPress.Security.NonceVerification
	$counts = array(
		'all'     => count( $rows ),
		'indexed' => 0,
		'rule'    => 0,
		'change'  => 0,
		'noindex' => 0,
	);
	$why = array();
	foreach ( $rows as $row ) {
		$counts['indexed'] += $row['now'] ? 1 : 0;
		$counts['noindex'] += $row['now'] ? 0 : 1;
		$counts['rule']    += $row['rule'] ? 1 : 0;
		if ( $row['now'] && ! $row['rule'] && ! $row['override'] ) {
			++$counts['change'];
			foreach ( $row['reasons'] as $reason ) {
				$key         = preg_replace( '/\s*[(:].*$/', '', $reason );
				$why[ $key ] = ( $why[ $key ] ?? 0 ) + 1;
			}
		}
	}
	arsort( $why );
	$views = array(
		'change'  => 'Indexed now, rule says Noindex',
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
		<p style="font-size:14px;max-width:820px">A fact is <strong>Indexed</strong> only when (1) one of its sources is an official site (government, university, space agency or science journal; Wikipedia alone does not count), (2) it has a "How we know" section with a quote from a linked source, and (3) its AI text has no generic filler phrases. Every fact still shows on the site, in category pages, the quiz and the daily challenge; Noindex only keeps it out of Google and the sitemap.</p>
		<p style="font-size:14px;max-width:820px"><strong>Today's 5</strong> applies this rule automatically when it publishes. Facts already published are <strong>not changed</strong> by the rule: this page only shows what it would do. Use the buttons to set a fact by hand.</p>
		<table class="widefat striped" style="max-width:820px;margin:12px 0">
			<tbody>
				<tr><td>Published facts</td><td><strong><?php echo (int) $counts['all']; ?></strong></td></tr>
				<tr><td>Indexed now</td><td><strong><?php echo (int) $counts['indexed']; ?></strong></td></tr>
				<tr><td>Would be indexed by the rule</td><td><strong><?php echo (int) $counts['rule']; ?></strong></td></tr>
				<tr><td>Indexed now but the rule says Noindex (not changed)</td><td><strong><?php echo (int) $counts['change']; ?></strong></td></tr>
				<?php foreach ( $why as $reason => $n ) : ?>
					<tr><td style="padding-left:28px">… <?php echo esc_html( $reason ); ?></td><td><?php echo (int) $n; ?></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<ul class="subsubsub" style="float:none">
			<?php foreach ( $views as $key => $label ) : ?>
				<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=ffc-index&view=' . $key ) ); ?>"<?php echo $view === $key ? ' class="current"' : ''; ?>><?php echo esc_html( $label ); ?></a> |</li>
			<?php endforeach; ?>
		</ul>
		<table class="widefat striped" id="ffc-index-table">
			<thead><tr><th>Fact</th><th>Now</th><th>Rule says</th><th>Why</th><th>Set by hand</th></tr></thead>
			<tbody>
			<?php
			foreach ( $rows as $row ) :
				if ( ( 'change' === $view && ! ( $row['now'] && ! $row['rule'] && ! $row['override'] ) ) || ( 'noindex' === $view && $row['now'] ) ) {
					continue;
				}
				$fact = $row['fact'];
				?>
				<tr>
					<td><a href="<?php echo esc_url( FactFusion_Facts::url( $fact ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $fact->title ); ?></a><br><span style="color:#646970"><?php echo esc_html( $cats[ (int) $fact->category_id ] ?? '' ); ?></span></td>
					<td><?php echo $row['now'] ? '<strong style="color:#00a32a">Indexed</strong>' : '<strong style="color:#b32d2e">Noindex</strong>'; ?><?php echo $row['override'] ? '<br><small>set by hand</small>' : ''; ?></td>
					<td><?php echo $row['rule'] ? 'Index' : 'Noindex'; ?></td>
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
