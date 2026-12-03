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
					// Visitors send their own local date; allow one day either side of UTC, never before Day 1.
					if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) || abs( strtotime( $d . ' UTC' ) - strtotime( $today . ' UTC' ) ) > DAY_IN_SECONDS ) {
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
			. '<style>.ffc-daily__q{font-size:1.2em;font-weight:600;margin:.5rem 0 1rem}.ffc-daily__btns{display:flex;gap:.75rem;flex-wrap:wrap}.ffc-daily__btns button,.ffc-daily__next{font:inherit;font-weight:600;padding:.6rem 1.4rem;border-radius:10px;border:2px solid currentColor;background:transparent;color:inherit;cursor:pointer}.ffc-daily__btns button:disabled{opacity:.5;cursor:default}.ffc-daily__ans{margin:1rem 0;padding:.9rem 1rem;border-radius:10px;background:rgba(127,127,127,.1)}.ffc-daily__grid{font-size:1.6em;letter-spacing:.15em;margin:.5rem 0}.ffc-daily__meta{display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;font-size:.95em;opacity:.85}</style>'
			. '<div class="ffc-calc" data-ffc-daily>'
			. '<div class="ffc-daily__meta"><span data-day>Today\'s challenge</span><span data-progress></span><span data-streak></span></div>'
			. '<div data-stage><p class="ffc-calc__note">Loading today\'s 5 statements&hellip;</p></div>'
			. '<noscript><p>The challenge needs JavaScript. You can still try the <a href="' . esc_url( $quiz ? $quiz : home_url( '/' ) ) . '">fact quiz</a>.</p></noscript>'
			. '<div class="ffc-calc__row" data-name-row hidden>' . ( function_exists( 'ffc_planet_name_field' ) ? ffc_planet_name_field() : '' ) . '</div>'
			. $share
			. '</div>'
			. '<h2>How to play</h2>'
			. '<p>Every day you get five short statements. Some are true facts and some are popular myths. Tap <strong>Fact</strong> or <strong>Myth</strong> for each one. After every answer you see the verified fact behind it, with its source, so you learn something whether you are right or wrong.</p>'
			. '<p>Everyone gets the same five statements on the same day, so you can compare scores with friends. Share your result as a row of squares: 🟩 for a right answer and 🟥 for a wrong one. It does not give away the answers. A new challenge starts every day at midnight your time. Your streak is kept in your own browser only; we do not store your answers.</p>'
			. '<h2>Where the answers come from</h2>'
			. '<p>Every answer is a published, verified fact on this site, and each fact links to the source it was checked against, such as NASA, NOAA or the National Park Service. The myths are beliefs many people hold; each one is paired with the fact that corrects it. Nothing in the challenge is made up for the game.</p>'
			. ( $examples ? '<h2>Some myths we have checked</h2><ul>' . $examples . '</ul>' : '' )
			. '<h2>Questions and answers</h2>'
			. '<details><summary>When does the challenge change?</summary><p>At midnight in your own time zone. If you play just after midnight, you get the new day\'s statements.</p></details>'
			. '<details><summary>Can I play past challenges?</summary><p>Not yet. Each day has one challenge. Come back tomorrow for the next one, or try the <a href="' . esc_url( $quiz ? $quiz : home_url( '/' ) ) . '">guess-the-number quiz</a>, which you can play as often as you like.</p></details>'
			. '<details><summary>How many myths are in each challenge?</summary><p>Between one and three. It changes every day, so you cannot guess the answers from the pattern.</p></details>'
			. '<details><summary>I think an answer is wrong. What can I do?</summary><p>Open the fact and use the report link on its page. We check every report against the source and correct the fact if needed.</p></details>';
	}
);

function ffc_daily_script() {
	$api = rest_url( 'factfusion/v1/daily' );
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
	var now = new Date();
	function pad(n) { return (n < 10 ? '0' : '') + n; }
	function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
	var today = ymd(now);
	var yest = ymd(new Date(now.getFullYear(), now.getMonth(), now.getDate() - 1));
	function load(k) { try { return JSON.parse(localStorage.getItem(k) || 'null'); } catch (e) { return null; } }
	function save(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
	function el(tag, cls, text) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (text != null) { e.textContent = text; } return e; }

	var data, i = 0, marks = [];
	function showStreak() {
		var s = load('ffcDailyStreak');
		if (s && (s.last === today || s.last === yest) && s.n > 0) { streakEl.textContent = '🔥 Streak: ' + s.n + (s.n === 1 ? ' day' : ' days'); }
	}
	function finish() {
		var right = marks.filter(function (m) { return m; }).length;
		var grid = marks.map(function (m) { return m ? '🟩' : '🟥'; }).join('');
		var done = load('ffcDailyDone');
		if (!done || done.date !== today) {
			save('ffcDailyDone', { date: today, marks: marks });
			var s = load('ffcDailyStreak') || { n: 0, last: '' };
			s.n = s.last === yest ? s.n + 1 : (s.last === today ? s.n : 1);
			s.last = today;
			save('ffcDailyStreak', s);
		}
		showStreak();
		progEl.textContent = 'Score ' + right + '/5';
		stage.innerHTML = '';
		stage.appendChild(el('p', 'ffc-daily__q', right === 5 ? 'Perfect score!' : (right >= 3 ? 'Well done!' : 'Now you know a few more facts.')));
		stage.appendChild(el('p', 'ffc-daily__grid', grid));
		stage.appendChild(el('p', 'ffc-calc__note', 'You got ' + right + ' out of 5. A new challenge starts at midnight.'));
		nameRow.hidden = false;
		function share() {
			if (!window.ffcShare) { return; }
			var name = nameIn ? nameIn.value.trim() : '';
			window.ffcShare(root, (name ? name + ' scored ' : 'I scored ') + right + '/5 on FactFusion Daily Myth or Fact #' + data.day + ' ' + grid + ' Can you beat it?');
		}
		if (nameIn) { nameIn.oninput = share; }
		share();
	}
	function ask() {
		if (i >= data.items.length) { finish(); return; }
		var it = data.items[i];
		progEl.textContent = 'Statement ' + (i + 1) + ' of ' + data.items.length;
		stage.innerHTML = '';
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
	showStreak();
	fetch(api + (api.indexOf('?') > -1 ? '&' : '?') + 'd=' + today).then(function (r) { return r.json(); }).then(function (j) {
		data = j;
		if (!j.items || j.items.length < 5) { stage.innerHTML = '<p>Today\'s challenge is not ready yet. Please try again later.</p>'; return; }
		dayEl.textContent = 'Daily challenge #' + j.day;
		var done = load('ffcDailyDone');
		if (done && done.date === today && done.marks && done.marks.length === 5) { marks = done.marks; finish(); return; }
		ask();
	}).catch(function () { stage.innerHTML = '<p>Could not load today\'s challenge. Please refresh the page.</p>'; });
})();
</script>
	<?php
}
