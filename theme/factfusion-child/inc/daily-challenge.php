<?php
/**
 * Daily Myth or Fact challenge: [ffc_daily] plus GET /wp-json/factfusion/v1/daily?d=YYYY-MM-DD.
 *
 * Every visitor gets the same 5 statements on the same date. Facts are verified, published
 * facts whose title reads as a statement. Myths are popular beliefs listed below, each tied
 * to the published fact that corrects it; a myth whose fact is not published is skipped.
 * The answer shown is always the fact's own claim and source, so nothing here is a fact itself.
 *
 * The page HTML stays the same every day (page cache friendly); the day's questions come
 * from the REST endpoint, picked by a hash of the date, so the result is stable per date.
 *
 * @package FactFusionChild
 */

defined( 'ABSPATH' ) || exit;

const FFC_DAILY_START = '2026-12-04'; // Day 1.

/** Popular beliefs (myths) => slug of the published fact that corrects them. */
function ffc_daily_myths() {
	return array(
		'Cats were first tamed in ancient Egypt.'                                   => 'cat-domestication-began-in-the-near-east',
		'Cats can taste sweet foods.'                                               => 'why-cats-do-not-taste-sweet-things',
		'Several workers died while carving Mount Rushmore.'                        => 'no-one-died-carving-mount-rushmore',
		'Bleached coral is dead coral.'                                             => 'bleached-coral-is-not-dead-but-it-is-in-danger',
		'Sea sponges are plants.'                                                   => 'sea-sponges-are-animals-not-plants',
		'The "best by" date on U.S. food is a safety deadline.'                     => 'date-labels-on-u-s-food-are-not-safety-dates',
		'Honey is safe for babies of any age.'                                      => 'honey-is-not-safe-for-babies-under-one-year-old',
		'Most algal blooms in the ocean are harmful.'                               => 'most-algal-blooms-in-the-ocean-are-not-harmful',
		'The James Webb Space Telescope orbits the Earth.'                          => 'the-webb-telescope-orbits-the-sun-not-the-earth',
		'Jellyfish have a brain.'                                                   => 'jellyfish-have-no-brain-blood-or-heart',
		'We have summer because Earth gets closer to the Sun.'                      => 'earths-tilt-not-its-distance-from-the-sun-causes-seasons',
		'Viking warriors wore helmets with horns.'                                  => 'the-only-surviving-viking-helmet-has-no-horns',
		'The Emancipation Proclamation ended slavery across the whole United States.' => 'the-emancipation-proclamation-did-not-end-slavery-nationwide',
		'The Declaration of Independence was signed on July 4, 1776.'               => 'the-declaration-of-independence-was-not-signed-on-july-4',
		'The Great Wall of China can be seen from the Moon.'                        => 'the-great-wall-of-china-is-not-visible-from-the-moon',
		'The green turtle is named for the color of its shell.'                     => 'the-green-turtle-is-named-for-its-fat-not-its-shell',
		'Corals are plants.'                                                        => 'corals-are-animals-not-plants',
		'A starfish is a kind of fish.'                                             => 'starfish-are-not-fish-and-have-no-blood',
		'You can see Neptune in the night sky without a telescope.'                 => 'neptune-is-the-only-planet-you-cannot-see-with-the-naked-eye',
		'The top of Mount Everest is the farthest point from Earth\'s center.'      => 'mount-chimborazo-not-everest-is-the-farthest-point-from-earths-center',
		'Scientists have already described most species that live in the ocean.'    => 'about-91-percent-of-ocean-species-have-not-been-described',
	);
}

/**
 * The pools: myths with their correcting fact, and true statements. Cached for an hour.
 *
 * @return array{myths:array[],facts:array[]}
 */
function ffc_daily_pool() {
	$cached = get_transient( 'ffc_daily_pool' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$pool = array( 'myths' => array(), 'facts' => array() );
	if ( ! function_exists( 'ffc_auth_verified_facts' ) || ! function_exists( 'ffc_auth_sources' ) ) {
		return $pool;
	}
	$sources = ffc_auth_sources();
	$by_slug = array();
	foreach ( ffc_auth_verified_facts() as $f ) {
		$by_slug[ $f->slug ] = $f;
	}
	$item = static function ( $f, $statement, $answer ) use ( $sources ) {
		$src = $sources[ (int) $f->id ][0] ?? null;
		return array(
			'k' => $f->slug,
			's' => $statement,
			'a' => $answer,
			'c' => wp_strip_all_tags( (string) $f->claim ),
			'u' => FactFusion_Facts::url( $f ),
			'sn' => $src ? $src['name'] : '',
			'su' => $src ? $src['url'] : '',
		);
	};
	$myth_slugs = array();
	foreach ( ffc_daily_myths() as $statement => $slug ) {
		$myth_slugs[ $slug ] = true;
		if ( isset( $by_slug[ $slug ] ) ) {
			$pool['myths'][] = $item( $by_slug[ $slug ], $statement, 'myth' );
		}
	}
	foreach ( $by_slug as $slug => $f ) {
		$t = trim( (string) $f->title );
		// Only titles that read as a plain true statement.
		if ( isset( $myth_slugs[ $slug ] ) || '' === $t || false !== strpos( $t, '?' ) || false !== strpos( $t, ':' ) || preg_match( '/^(why|how|what|when|where|who|which|sources|list|types|history)\b/i', $t ) || preg_match( '/\b(not|no|never|cannot|isn\'t|don\'t|doesn\'t)\b/i', $t ) || str_word_count( $t ) < 4 ) {
			continue;
		}
		$pool['facts'][] = $item( $f, rtrim( $t, '.' ), 'fact' );
	}
	set_transient( 'ffc_daily_pool', $pool, HOUR_IN_SECONDS );
	return $pool;
}
add_action(
	'factfusion_facts_changed',
	static function () {
		delete_transient( 'ffc_daily_pool' );
	}
);

/** Day number for a Y-m-d date (Day 1 = FFC_DAILY_START). */
function ffc_daily_number( $date ) {
	return (int) floor( ( strtotime( $date . ' 00:00:00 UTC' ) - strtotime( FFC_DAILY_START . ' 00:00:00 UTC' ) ) / DAY_IN_SECONDS ) + 1;
}

/**
 * The 5 items for a date: 1 to 3 myths, the rest facts, order fixed by the date.
 *
 * @param string $date Y-m-d.
 * @return array[]
 */
function ffc_daily_items( $date ) {
	$pool = ffc_daily_pool();
	if ( count( $pool['myths'] ) < 3 || count( $pool['facts'] ) < 4 ) {
		return array();
	}
	$rank = static function ( $list ) use ( $date ) {
		usort(
			$list,
			static function ( $x, $y ) use ( $date ) {
				return strcmp( md5( $date . '|' . $x['k'] ), md5( $date . '|' . $y['k'] ) );
			}
		);
		return $list;
	};
	$myths = 1 + ( hexdec( substr( md5( 'n|' . $date ), 0, 4 ) ) % 3 );
	$items = array_merge( array_slice( $rank( $pool['myths'] ), 0, $myths ), array_slice( $rank( $pool['facts'] ), 0, 5 - $myths ) );
	usort(
		$items,
		static function ( $x, $y ) use ( $date ) {
			return strcmp( md5( 'o|' . $date . $x['k'] ), md5( 'o|' . $date . $y['k'] ) );
		}
	);
	return $items;
}

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'factfusion/v1',
			'/daily',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'd' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'callback'            => static function ( $request ) {
					$d     = (string) $request['d'];
					$today = gmdate( 'Y-m-d' );
					// Visitors send their own local date, or a past challenge's date from a friend's link.
					// Allowed: Day 1 up to one day ahead of UTC (time zones). Never a future challenge.
					if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) || strtotime( $d . ' UTC' ) - strtotime( $today . ' UTC' ) > DAY_IN_SECONDS ) {
						$d = $today;
					}
					if ( $d < FFC_DAILY_START ) {
						$d = FFC_DAILY_START;
					}
					return rest_ensure_response(
						array(
							'date'  => $d,
							'day'   => ffc_daily_number( $d ),
							'items' => ffc_daily_items( $d ),
						)
					);
				},
			)
		);
	}
);

/* -------------------------------------------------------------------------
 * Friend challenges ("duels"): a small shared scoreboard per challenge link.
 *
 * Stored as a transient per code (30 days after the last write), at most 50
 * players each. A player is a random id kept in the browser, so playing again
 * replaces that player's row. Writes are rate limited per IP (hashed) and must
 * come from this site's own pages. Names are plain text, 30 characters at most.
 * ---------------------------------------------------------------------- */

const FFC_DUEL_TTL = 30 * DAY_IN_SECONDS;
const FFC_DUEL_MAX = 50;

function ffc_duel_key( $code ) {
	return 'ffc_duel_' . $code;
}

/** Clean a player name: plain text, no links, 30 characters at most. */
function ffc_duel_name( $raw ) {
	$name = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( sanitize_text_field( (string) $raw ) ) ) );
	if ( preg_match( '#(https?:|www\.|\.(com|net|org|ru|xyz|info|top)\b|@|<|>)#i', $name ) ) {
		$name = '';
	}
	$name = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 30 ) : substr( $name, 0, 30 );
	return '' === $name ? 'Player' : $name;
}

/** Writes must come from this site's pages, and at most 20 per 10 minutes per IP. */
function ffc_duel_guard( $request ) {
	$origin = (string) ( $request->get_header( 'origin' ) ? $request->get_header( 'origin' ) : $request->get_header( 'referer' ) );
	$host   = wp_parse_url( home_url(), PHP_URL_HOST );
	if ( '' === $origin || wp_parse_url( $origin, PHP_URL_HOST ) !== $host ) {
		return new WP_Error( 'ffc_duel_origin', 'Please play on the challenge page.', array( 'status' => 403 ) );
	}
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'ffc_duel_rl_' . substr( md5( wp_salt( 'nonce' ) . $ip ), 0, 16 );
	$n   = (int) get_transient( $key );
	if ( $n >= 20 ) {
		return new WP_Error( 'ffc_duel_slow', 'Too many tries. Please wait a few minutes.', array( 'status' => 429 ) );
	}
	set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );
	return true;
}

/** Public view of a duel: players sorted by score, with a flag for the asking player. */
function ffc_duel_public( $code, $duel, $pid = '' ) {
	$players = array();
	foreach ( $duel['p'] as $id => $row ) {
		$players[] = array(
			'n'  => $row['n'],
			'm'  => $row['m'],
			's'  => substr_count( $row['m'], '1' ),
			't'  => (int) $row['t'],
			'me' => '' !== $pid && hash_equals( (string) $id, (string) $pid ),
		);
	}
	usort(
		$players,
		static function ( $a, $b ) {
			return $b['s'] <=> $a['s'] ?: $a['t'] <=> $b['t'];
		}
	);
	return array(
		'code'    => $code,
		'day'     => (int) $duel['day'],
		'players' => $players,
	);
}

/** Add or replace a player's row and save. */
function ffc_duel_put( $code, $duel, $pid, $name, $marks ) {
	if ( ! isset( $duel['p'][ $pid ] ) && count( $duel['p'] ) >= FFC_DUEL_MAX ) {
		return new WP_Error( 'ffc_duel_full', 'This challenge is full.', array( 'status' => 409 ) );
	}
	$duel['p'][ $pid ] = array(
		'n' => ffc_duel_name( $name ),
		'm' => $marks,
		't' => isset( $duel['p'][ $pid ] ) ? $duel['p'][ $pid ]['t'] : time(),
	);
	set_transient( ffc_duel_key( $code ), $duel, FFC_DUEL_TTL );
	return $duel;
}

function ffc_duel_nocache( $data, $status = 200 ) {
	$res = rest_ensure_response( $data );
	$res->set_status( $status );
	$res->header( 'Cache-Control', 'no-store, max-age=0' );
	$res->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
	return $res;
}

add_action(
	'rest_api_init',
	static function () {
		$code_re = '(?P<code>[a-z0-9]{8})';
		$input   = array(
			'marks' => array(
				'type'     => 'string',
				'required' => true,
				'pattern'  => '^[01]{5}$',
			),
			'name'  => array(
				'type'    => 'string',
				'default' => '',
			),
			'pid'   => array(
				'type'     => 'string',
				'required' => true,
				'pattern'  => '^[a-z0-9]{12,32}$',
			),
		);
		// Start a duel for a challenge day.
		register_rest_route(
			'factfusion/v1',
			'/daily/duel',
			array(
				'methods'             => 'POST',
				'permission_callback' => 'ffc_duel_guard',
				'args'                => $input + array(
					'day' => array(
						'type'     => 'integer',
						'required' => true,
						'minimum'  => 1,
					),
				),
				'callback'            => static function ( $request ) {
					$day = (int) $request['day'];
					if ( $day > ffc_daily_number( gmdate( 'Y-m-d', time() + DAY_IN_SECONDS ) ) ) {
						return new WP_Error( 'ffc_duel_day', 'Unknown challenge.', array( 'status' => 400 ) );
					}
					do {
						$code = strtolower( wp_generate_password( 8, false, false ) );
					} while ( false !== get_transient( ffc_duel_key( $code ) ) );
					$duel = ffc_duel_put( $code, array( 'day' => $day, 'p' => array() ), (string) $request['pid'], (string) $request['name'], (string) $request['marks'] );
					return is_wp_error( $duel ) ? $duel : ffc_duel_nocache( ffc_duel_public( $code, $duel, (string) $request['pid'] ), 201 );
				},
			)
		);
		// Read a duel's scoreboard.
		register_rest_route(
			'factfusion/v1',
			'/daily/duel/' . $code_re,
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => '__return_true',
					'args'                => array(
						'pid' => array(
							'type'    => 'string',
							'default' => '',
						),
					),
					'callback'            => static function ( $request ) {
						$duel = get_transient( ffc_duel_key( $request['code'] ) );
						if ( ! is_array( $duel ) ) {
							return new WP_Error( 'ffc_duel_gone', 'This challenge has expired.', array( 'status' => 404 ) );
						}
						$pid = preg_match( '/^[a-z0-9]{12,32}$/', (string) $request['pid'] ) ? (string) $request['pid'] : '';
						return ffc_duel_nocache( ffc_duel_public( $request['code'], $duel, $pid ) );
					},
				),
				// Join (or update your own row).
				array(
					'methods'             => 'POST',
					'permission_callback' => 'ffc_duel_guard',
					'args'                => $input,
					'callback'            => static function ( $request ) {
						$duel = get_transient( ffc_duel_key( $request['code'] ) );
						if ( ! is_array( $duel ) ) {
							return new WP_Error( 'ffc_duel_gone', 'This challenge has expired.', array( 'status' => 404 ) );
						}
						$duel = ffc_duel_put( $request['code'], $duel, (string) $request['pid'], (string) $request['name'], (string) $request['marks'] );
						return is_wp_error( $duel ) ? $duel : ffc_duel_nocache( ffc_duel_public( $request['code'], $duel, (string) $request['pid'] ) );
					},
				),
			)
		);
	}
);

add_shortcode(
	'ffc_daily',
	static function () {
		if ( ! has_action( 'wp_footer', 'ffc_daily_script' ) ) {
			add_action( 'wp_footer', 'ffc_daily_script', 20 );
		}
		$share = function_exists( 'ffc_planet_share_box' ) ? ffc_planet_share_box() : '';
		$css   = function_exists( 'ffc_planet_css' ) ? ffc_planet_css() : '';

		$examples = '';
		$shown    = 0;
		foreach ( ffc_daily_pool()['myths'] as $m ) {
			if ( $shown >= 5 ) {
				break;
			}
			if ( in_array( $m['k'], array( 'the-great-wall-of-china-is-not-visible-from-the-moon', 'the-only-surviving-viking-helmet-has-no-horns', 'earths-tilt-not-its-distance-from-the-sun-causes-seasons', 'honey-is-not-safe-for-babies-under-one-year-old', 'the-declaration-of-independence-was-not-signed-on-july-4' ), true ) ) {
				$examples .= '<li><strong>&ldquo;' . esc_html( $m['s'] ) . '&rdquo;</strong> Myth. ' . esc_html( $m['c'] ) . ' <a href="' . esc_url( $m['u'] ) . '">Read the fact</a></li>';
				++$shown;
			}
		}
		$quiz = function_exists( 'ffc_auth_url' ) ? ffc_auth_url( 'quiz' ) : '';

		return $css
			. '<style>.ffc-daily__q{font-size:1.2em;font-weight:600;margin:.5rem 0 1rem}.ffc-daily__btns{display:flex;gap:.75rem;flex-wrap:wrap}.ffc-daily__btns button,.ffc-daily__next{font:inherit;font-weight:600;padding:.6rem 1.4rem;border-radius:10px;border:2px solid currentColor;background:transparent;color:inherit;cursor:pointer}.ffc-daily__btns button:disabled{opacity:.5;cursor:default}.ffc-daily__ans{margin:1rem 0;padding:.9rem 1rem;border-radius:10px;background:rgba(127,127,127,.1)}.ffc-daily__grid{font-size:1.6em;letter-spacing:.15em;margin:.5rem 0}.ffc-daily__meta{display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;font-size:.95em;opacity:.85}.ffc-daily__vs{margin:.75rem 0 1rem;padding:.9rem 1rem;border-radius:10px;border:2px dashed rgba(127,127,127,.5)}.ffc-daily__vs strong{font-size:1.1em}.ffc-daily__cmp td:nth-child(n+2),.ffc-daily__cmp th:nth-child(n+2){text-align:center!important}.ffc-daily__score{font-size:1.4em;font-weight:700;margin:.25rem 0}</style>'
			. '<div class="ffc-calc" data-ffc-daily>'
			. '<div class="ffc-daily__meta"><span data-day>Today\'s challenge</span><span data-progress></span><span data-streak></span></div>'
			. '<div data-stage><p class="ffc-calc__note">Loading today\'s 5 statements&hellip;</p></div>'
			. '<noscript><p>The challenge needs JavaScript. You can still try the <a href="' . esc_url( $quiz ? $quiz : home_url( '/' ) ) . '">fact quiz</a>.</p></noscript>'
			. '<div class="ffc-calc__row" data-name-row hidden>' . ( function_exists( 'ffc_planet_name_field' ) ? ffc_planet_name_field() : '' ) . '</div>'
			. $share
			. '</div>'
			. '<h2>How to play</h2>'
			. '<p>Every day you get five short statements. Some are true facts and some are popular myths. Tap <strong>Fact</strong> or <strong>Myth</strong> for each one. After every answer you see the verified fact behind it, with its source, so you learn something whether you are right or wrong.</p>'
			. '<p>Everyone gets the same five statements on the same day, so you can compare scores with friends. Share your result as a row of squares: 🟩 for a right answer and 🟥 for a wrong one. It does not give away the answers. A new challenge starts every day at midnight your time. Your streak is kept in your own browser only.</p>'
			. '<h2>Challenge a friend</h2>'
			. '<p>When you finish, send your challenge link to friends. They get the same five statements, even if they open the link on a later day. Everyone who plays from the same link joins one small scoreboard, so you see their scores and they see yours, on any device. Open the page again later to see who else has played.</p>'
			. '<p>To run the scoreboard we keep only the name you type (or &ldquo;Player&rdquo;), your score and your right/wrong pattern, for 30 days after the last player joins. No account, no email, nothing else.</p>'
			. '<h2>Where the answers come from</h2>'
			. '<p>Every answer is a published, verified fact on this site, and each fact links to the source it was checked against, such as NASA, NOAA or the National Park Service. The myths are beliefs many people hold; each one is paired with the fact that corrects it. Nothing in the challenge is made up for the game.</p>'
			. ( $examples ? '<h2>Some myths we have checked</h2><ul>' . $examples . '</ul>' : '' )
			. '<h2>Questions and answers</h2>'
			. '<details><summary>When does the challenge change?</summary><p>At midnight in your own time zone. If you play just after midnight, you get the new day\'s statements.</p></details>'
			. '<details><summary>Can I play past challenges?</summary><p>Only through a friend\'s challenge link, which always opens the challenge they played. Otherwise each day has one challenge: come back tomorrow for the next one, or try the <a href="' . esc_url( $quiz ? $quiz : home_url( '/' ) ) . '">guess-the-number quiz</a>, which you can play as often as you like.</p></details>'
			. '<details><summary>How many myths are in each challenge?</summary><p>Between one and three. It changes every day, so you cannot guess the answers from the pattern.</p></details>'
			. '<details><summary>I think an answer is wrong. What can I do?</summary><p>Open the fact and use the report link on its page. We check every report against the source and correct the fact if needed.</p></details>';
	}
);

function ffc_daily_script() {
	$api  = rest_url( 'factfusion/v1/daily' );
	$duel = rest_url( 'factfusion/v1/daily/duel' );
	?>
<script>
(function () {
	var root = document.querySelector('[data-ffc-daily]');
	if (!root) { return; }
	var stage = root.querySelector('[data-stage]');
	var dayEl = root.querySelector('[data-day]');
	var progEl = root.querySelector('[data-progress]');
	var streakEl = root.querySelector('[data-streak]');
	var nameRow = root.querySelector('[data-name-row]');
	var nameIn = root.querySelector('[data-name]');
	var api = <?php echo wp_json_encode( $api ); ?>;
	var duelApi = <?php echo wp_json_encode( $duel ); ?>;
	var START = [2026, 11, 4]; // Day 1 = 4 Dec 2026 (month is 0-based).
	var now = new Date();
	function pad(n) { return (n < 10 ? '0' : '') + n; }
	function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
	function dayDate(n) { return ymd(new Date(START[0], START[1], START[2] + n - 1)); }
	var today = ymd(now);
	var yest = ymd(new Date(now.getFullYear(), now.getMonth(), now.getDate() - 1));
	var tomorrow = ymd(new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1));
	var mem = {};
	function load(k) { try { return JSON.parse(localStorage.getItem(k) || 'null'); } catch (e) { return mem[k] || null; } }
	function save(k, v) { mem[k] = v; try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
	function el(tag, cls, text) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (text != null) { e.textContent = text; } return e; }
	function count(m) { return m.filter(function (x) { return x; }).length; }
	function grid(m) { return m.map(function (x) { return x ? '🟩' : '🟥'; }).join(''); }
	function bits(m) { return m.map(function (x) { return x ? '1' : '0'; }).join(''); }
	function q(url, params) { return url + (url.indexOf('?') > -1 ? '&' : '?') + params; }

	// This browser's anonymous player id (random, no personal data).
	var pid = load('ffcPid');
	if (!pid || !/^[a-z0-9]{12,32}$/.test(pid)) {
		pid = '';
		for (var r = 0; r < 20; r++) { pid += 'abcdefghijklmnopqrstuvwxyz0123456789'.charAt(Math.floor(Math.random() * 36)); }
		save('ffcPid', pid);
	}
	if (nameIn) { var savedName = load('ffcName'); if (savedName) { nameIn.value = savedName; } }

	// Links: #d-<code> (shared scoreboard) or the older #c<day>-<marks>-<name>.
	var duelCode = null, legacy = null;
	var dm = /^#d-([a-z0-9]{8})$/.exec(location.hash);
	var cm = /^#c(\d{1,5})-([01]{5})(?:-(.{0,40}))?$/.exec(location.hash);
	if (dm) { duelCode = dm[1]; }
	else if (cm) {
		var ln = '';
		try { ln = decodeURIComponent(cm[3] || '').replace(/[<>]/g, '').trim().slice(0, 30); } catch (e) {}
		legacy = { day: parseInt(cm[1], 10), marks: cm[2].split('').map(function (c) { return c === '1'; }), name: ln || 'Your friend' };
	}

	var data, i = 0, marks = [], board = null, playDate = today, isToday = true;

	function showStreak() {
		var s = load('ffcDailyStreak');
		if (s && (s.last === today || s.last === yest) && s.n > 0) { streakEl.textContent = '🔥 Streak: ' + s.n + (s.n === 1 ? ' day' : ' days'); }
	}
	function post(url, body) {
		return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) }).then(function (r) { return r.json().then(function (j) { if (!r.ok) { throw j; } return j; }); });
	}
	function getBoard(code) {
		return fetch(q(duelApi + '/' + code, 'pid=' + pid + '&t=' + Date.now()), { cache: 'no-store' }).then(function (r) { return r.json().then(function (j) { if (!r.ok) { throw j; } return j; }); });
	}
	function myName() { return nameIn ? nameIn.value.trim().slice(0, 30) : ''; }
	function shareLink() {
		return location.origin + location.pathname + (board ? '#d-' + board.code : '#c' + data.day + '-' + bits(marks));
	}
	function share() {
		if (!window.ffcShare || !data) { return; }
		var right = count(marks);
		var text;
		var others = board ? board.players.filter(function (p) { return !p.me; }) : [];
		if (others.length) {
			var top = board.players.slice(0, 3).map(function (p) { return (p.me ? (myName() || 'me') : p.n) + ' ' + p.s + '/5'; }).join(', ');
			text = top + ' on FactFusion Daily Myth or Fact #' + data.day + '. Can you beat us?';
		} else {
			text = (myName() ? myName() + ' scored ' : 'I scored ') + right + '/5 on FactFusion Daily Myth or Fact #' + data.day + ' ' + grid(marks) + ' Can you beat ' + (myName() || 'me') + '?';
		}
		window.ffcShare(root, text, shareLink());
	}
	function renderBoard(box) {
		box.innerHTML = '';
		if (!board) { return; }
		var others = board.players.filter(function (p) { return !p.me; });
		var meRow = board.players.filter(function (p) { return p.me; })[0];
		if (others.length === 1 && meRow) {
			var o = others[0];
			var v = meRow.s > o.s ? 'You win!' : (meRow.s < o.s ? o.n + ' wins this one.' : 'It\'s a tie!');
			box.appendChild(el('strong', '', o.n + ' ' + o.s + '/5 vs You ' + meRow.s + '/5. ' + v));
		} else if (others.length > 1 && meRow) {
			var rank = board.players.indexOf(meRow) + 1;
			box.appendChild(el('strong', '', 'You are #' + rank + ' of ' + board.players.length + ' players.'));
		} else {
			box.appendChild(el('strong', '', 'No friends have played yet. Send them your link below!'));
		}
		var t = el('table', 'ffc-calc__table ffc-daily__cmp');
		var hr = el('tr');
		['#', 'Player', 'Score', 'Answers'].forEach(function (h) { hr.appendChild(el('th', '', h)); });
		var th = el('thead'); th.appendChild(hr); t.appendChild(th);
		var tb = el('tbody');
		board.players.forEach(function (p, k) {
			var tr = el('tr');
			tr.appendChild(el('td', '', String(k + 1)));
			tr.appendChild(el('td', '', p.me ? p.n + ' (you)' : p.n));
			tr.appendChild(el('td', '', p.s + '/5'));
			tr.appendChild(el('td', '', grid(p.m.split('').map(function (c) { return c === '1'; }))));
			if (p.me) { tr.style.fontWeight = '700'; }
			tb.appendChild(tr);
		});
		t.appendChild(tb);
		box.appendChild(t);
		var rf = el('button', 'ffc-daily__next', 'Refresh scores');
		rf.type = 'button';
		rf.onclick = function () { rf.disabled = true; getBoard(board.code).then(function (b) { board = b; renderBoard(box); share(); }).catch(function () { rf.disabled = false; }); };
		box.appendChild(rf);
	}
	function syncDuel(box) {
		var body = { marks: bits(marks), name: myName(), pid: pid };
		var known = duelCode || load('ffcDuel' + data.day);
		var req = known ? post(duelApi + '/' + known, body) : post(duelApi, Object.assign({ day: data.day }, body));
		return req.then(function (b) {
			board = b;
			save('ffcDuel' + data.day, b.code); // Reopening the page later shows this scoreboard.
			renderBoard(box); share();
		}).catch(function (err) {
			if (known && !duelCode && err && err.code === 'ffc_duel_gone') { save('ffcDuel' + data.day, null); }
			box.innerHTML = '';
			box.appendChild(el('p', 'ffc-calc__note', (err && err.message) ? err.message : 'The scoreboard is not available right now. You can still share your score.'));
			share();
		});
	}
	function finish() {
		var right = count(marks);
		if (isToday) {
			var done = load('ffcDailyDone');
			if (!done || done.date !== today) {
				save('ffcDailyDone', { date: today, marks: marks });
				var s = load('ffcDailyStreak') || { n: 0, last: '' };
				s.n = s.last === yest ? s.n + 1 : (s.last === today ? s.n : 1);
				s.last = today;
				save('ffcDailyStreak', s);
			}
			showStreak();
		}
		progEl.textContent = 'Score ' + right + '/5';
		stage.innerHTML = '';
		stage.appendChild(el('p', 'ffc-daily__q', right === 5 ? 'Perfect score!' : (right >= 3 ? 'Well done!' : 'Now you know a few more facts.')));
		stage.appendChild(el('p', 'ffc-daily__score', 'You got ' + right + ' right and ' + (5 - right) + ' wrong.'));
		stage.appendChild(el('p', 'ffc-daily__grid', grid(marks)));
		var box = el('div', 'ffc-daily__vs');
		box.appendChild(el('p', 'ffc-calc__note', 'Loading the scoreboard…'));
		stage.appendChild(box);
		stage.appendChild(el('p', 'ffc-calc__note', 'Type your name so friends know who to beat, then send them your challenge link.'));
		nameRow.hidden = false;
		var timer = null;
		if (nameIn) {
			nameIn.oninput = function () {
				save('ffcName', myName());
				share();
				clearTimeout(timer);
				timer = setTimeout(function () { syncDuel(box); }, 900);
			};
		}
		share();
		syncDuel(box);
	}
	function ask() {
		if (i >= data.items.length) { finish(); return; }
		var it = data.items[i];
		progEl.textContent = 'Statement ' + (i + 1) + ' of ' + data.items.length;
		stage.innerHTML = '';
		if (i === 0 && (board || legacy)) {
			var b0 = el('div', 'ffc-daily__vs');
			if (board && board.players.length) {
				var tp = board.players[0];
				b0.appendChild(el('strong', '', tp.n + ' scored ' + tp.s + '/5 on challenge #' + board.day + (board.players.length > 1 ? ' (' + board.players.length + ' players so far)' : '') + '. Can you beat it?'));
			} else if (legacy) {
				b0.appendChild(el('strong', '', legacy.name + ' scored ' + count(legacy.marks) + '/5 on challenge #' + legacy.day + '. Can you beat it?'));
			}
			stage.appendChild(b0);
		}
		stage.appendChild(el('p', 'ffc-daily__q', '“' + it.s + '”'));
		var btns = el('div', 'ffc-daily__btns');
		['fact', 'myth'].forEach(function (g) {
			var b = el('button', '', g === 'fact' ? 'Fact' : 'Myth');
			b.type = 'button';
			b.onclick = function () {
				Array.prototype.forEach.call(btns.children, function (x) { x.disabled = true; });
				var ok = g === it.a;
				marks.push(ok);
				var ans = el('div', 'ffc-daily__ans');
				ans.appendChild(el('strong', '', (ok ? '✅ Right! ' : '❌ Not quite. ') + (it.a === 'myth' ? 'It is a myth. ' : 'It is a fact. ')));
				ans.appendChild(document.createTextNode(it.c + ' '));
				var meta = el('p', 'ff-meta');
				if (it.su) { var s = el('a', '', 'Source: ' + it.sn); s.href = it.su; s.rel = 'nofollow noopener'; s.target = '_blank'; meta.appendChild(s); meta.appendChild(document.createTextNode(' · ')); }
				var f = el('a', '', 'Read the fact'); f.href = it.u; meta.appendChild(f);
				ans.appendChild(meta);
				stage.appendChild(ans);
				var nx = el('button', 'ffc-daily__next', i + 1 < data.items.length ? 'Next statement' : 'See my score');
				nx.type = 'button';
				nx.onclick = function () { i++; ask(); };
				stage.appendChild(nx);
				nx.focus();
			};
			btns.appendChild(b);
		});
		stage.appendChild(btns);
	}
	function start() {
		isToday = playDate === today;
		return fetch(q(api, 'd=' + playDate)).then(function (r) { return r.json(); }).then(function (j) {
			data = j;
			if (!j.items || j.items.length < 5) { stage.innerHTML = '<p>This challenge is not ready yet. Please try again later.</p>'; return; }
			dayEl.textContent = (isToday ? 'Daily challenge #' : 'Challenge #') + j.day + (isToday ? '' : ' (from a friend)');
			var mine = board ? board.players.filter(function (p) { return p.me; })[0] : null;
			if (mine) { marks = mine.m.split('').map(function (c) { return c === '1'; }); finish(); return; }
			if (isToday) {
				var done = load('ffcDailyDone');
				if (done && done.date === today && done.marks && done.marks.length === 5) { marks = done.marks; finish(); return; }
			}
			ask();
		});
	}
	showStreak();
	var ready;
	if (duelCode) {
		ready = getBoard(duelCode).then(function (b) {
			board = b;
			var d = dayDate(b.day);
			if (d <= tomorrow) { playDate = d; }
		}).catch(function () {
			duelCode = null;
			stage.innerHTML = '';
			stage.appendChild(el('p', 'ffc-calc__note', 'That challenge link has expired. Here is today\'s challenge instead.'));
		}).then(start);
	} else {
		if (legacy && legacy.day >= 1 && dayDate(legacy.day) <= tomorrow) { playDate = dayDate(legacy.day); }
		ready = start();
	}
	ready.catch(function () { stage.innerHTML = '<p>Could not load the challenge. Please refresh the page.</p>'; });
})();
</script>
	<?php
}
