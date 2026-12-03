<?php
/**
 * Two small space calculators built on NASA's Planetary Fact Sheet:
 * - [ffc_planet_age]    "How old would you be on other planets?"
 * - [ffc_planet_weight] "How much would you weigh on other planets?"
 *
 * The pages are created by ffc_auth_create_pages() (see authority.php). Each page shows a worked
 * example table without JavaScript, so the answer is in the HTML; the calculator updates it.
 * Scripts print in the footer, because WordPress's content filters break scripts inside content
 * (that is what left the quiz empty until December 2026).
 */

defined( 'ABSPATH' ) || exit;

const FFC_NASA_FACTSHEET = 'https://nssdc.gsfc.nasa.gov/planetary/factsheet/';

/**
 * NASA Planetary Fact Sheet values: orbital period in Earth days and surface gravity in m/s².
 * For Jupiter, Saturn, Uranus and Neptune, which have no solid surface, NASA gives gravity at the
 * level where the pressure is 1 bar. The Moon orbits Earth, so it has no "year" here.
 */
function ffc_planets() {
	return array(
		array( 'n' => 'Mercury', 'orbit' => 88.0, 'g' => 3.7, 'fact' => 'one-day-on-mercury-lasts-two-mercury-years' ),
		array( 'n' => 'Venus', 'orbit' => 224.7, 'g' => 8.9, 'fact' => 'a-day-on-venus-is-longer-than-its-year' ),
		array( 'n' => 'Earth', 'orbit' => 365.25, 'g' => 9.8, 'fact' => '' ),
		array( 'n' => 'Moon', 'orbit' => 0, 'g' => 1.6, 'fact' => 'the-moon-always-shows-earth-the-same-face' ),
		array( 'n' => 'Mars', 'orbit' => 687.0, 'g' => 3.7, 'fact' => 'olympus-mons-on-mars-is-the-largest-volcano-in-the-solar-system' ),
		array( 'n' => 'Jupiter', 'orbit' => 4331, 'g' => 23.1, 'fact' => 'jupiter-has-the-shortest-day-of-any-planet' ),
		array( 'n' => 'Saturn', 'orbit' => 10747, 'g' => 9.0, 'fact' => 'saturn-is-less-dense-than-water' ),
		array( 'n' => 'Uranus', 'orbit' => 30589, 'g' => 8.7, 'fact' => 'uranus-is-tilted-almost-completely-on-its-side' ),
		array( 'n' => 'Neptune', 'orbit' => 59800, 'g' => 11.0, 'fact' => 'neptune-is-the-only-planet-you-cannot-see-with-the-naked-eye' ),
		array( 'n' => 'Pluto (dwarf planet)', 'orbit' => 90560, 'g' => 0.6, 'fact' => 'pluto-is-only-about-half-as-wide-as-the-united-states' ),
	);
}

/** Link to a fact page when it exists, else the plain name. */
function ffc_planet_name( $p ) {
	if ( '' !== $p['fact'] && class_exists( 'FactFusion_Facts' ) && method_exists( 'FactFusion_Facts', 'get_by_slug' ) ) {
		$fact = FactFusion_Facts::get_by_slug( $p['fact'] );
		if ( $fact && 'published' === ( $fact->status ?? 'published' ) ) {
			return '<a href="' . esc_url( FactFusion_Facts::url( $fact ) ) . '">' . esc_html( $p['n'] ) . '</a>';
		}
	}
	return esc_html( $p['n'] );
}

function ffc_planet_css() {
	static $done = false;
	if ( $done ) {
		return '';
	}
	$done = true;
	return '<style>.ffc-calc{padding:1.25rem;border:1px solid rgba(127,127,127,.3);border-radius:12px;margin:1rem 0}.ffc-calc__row{display:flex;flex-wrap:wrap;gap:.75rem;align-items:end}.ffc-calc label{display:flex;flex-direction:column;gap:.25rem;font-weight:600}.ffc-calc input,.ffc-calc select{font:inherit;padding:.5rem .6rem;border-radius:8px;border:1px solid rgba(127,127,127,.5);background:transparent;color:inherit;min-width:9em}.ffc-calc__note{margin:.75rem 0 0;font-size:.95em}.ffc-calc__table{width:100%;border-collapse:collapse;margin:1rem 0;font-size:1em}.ffc-calc__table th,.ffc-calc__table td{text-align:left;padding:.5rem;border-bottom:1px solid rgba(127,127,127,.3)}.ffc-calc__table td:nth-child(n+2),.ffc-calc__table th:nth-child(n+2){text-align:right}@media (max-width:600px){.ffc-calc__table{display:block;overflow-x:auto}}.ffc-share{margin:.5rem 0 0;padding:1rem;border-radius:10px;background:rgba(127,127,127,.08)}.ffc-share[hidden]{display:none}.ffc-share__text{margin:0 0 .75rem;font-weight:600}.ffc-share__btns{display:flex;flex-wrap:wrap;gap:.5rem}.ffc-share__btns a,.ffc-share__btns button{font:inherit;font-size:.95em;display:inline-block;padding:.45rem .8rem;border-radius:8px;border:1px solid rgba(127,127,127,.45);background:transparent;color:inherit;text-decoration:none;cursor:pointer}.ffc-share__btns a:hover,.ffc-share__btns button:hover{border-color:currentColor}</style>';
}

/** Share box shown under a result. Filled in by ffcShare() in the footer. */
function ffc_planet_share_box() {
	if ( ! has_action( 'wp_footer', 'ffc_planet_share_script' ) ) {
		add_action( 'wp_footer', 'ffc_planet_share_script', 19 );
	}
	return '<div class="ffc-share" data-share hidden><p class="ffc-share__text" data-share-text></p><div class="ffc-share__btns">'
		. '<a data-share-wa target="_blank" rel="noopener nofollow">WhatsApp</a>'
		. '<a data-share-fb target="_blank" rel="noopener nofollow">Facebook</a>'
		. '<a data-share-x target="_blank" rel="noopener nofollow">X</a>'
		. '<button type="button" data-share-copy>Copy link</button>'
		. '<button type="button" data-share-native hidden>Share</button>'
		. '</div></div>';
}

/** Name field. The name stays in the browser: it is never sent to the server or put in the link. */
function ffc_planet_name_field() {
	return '<label>Your name (optional) <input type="text" data-name maxlength="30" autocomplete="given-name" placeholder="e.g. Ali"></label>';
}

/**
 * Shared share helper. The link is always the clean page URL, with no name or date in it.
 */
function ffc_planet_share_script() {
	?>
<script>
window.ffcShare = function (root, text) {
	var box = root.querySelector('[data-share]');
	if (!box) { return; }
	var url = location.origin + location.pathname;
	var full = text + ' ' + url;
	box.querySelector('[data-share-text]').textContent = text;
	box.querySelector('[data-share-wa]').href = 'https://wa.me/?text=' + encodeURIComponent(full);
	box.querySelector('[data-share-fb]').href = 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(url);
	box.querySelector('[data-share-x]').href = 'https://twitter.com/intent/tweet?text=' + encodeURIComponent(text) + '&url=' + encodeURIComponent(url);
	var copy = box.querySelector('[data-share-copy]');
	copy.onclick = function () {
		var done = function () { copy.textContent = 'Copied!'; setTimeout(function () { copy.textContent = 'Copy link'; }, 2000); };
		if (navigator.clipboard) { navigator.clipboard.writeText(full).then(done, function () {}); }
	};
	var nat = box.querySelector('[data-share-native]');
	if (navigator.share) {
		nat.hidden = false;
		nat.onclick = function () { navigator.share({ title: document.title, text: text, url: url }).catch(function () {}); };
	}
	box.hidden = false;
};
</script>
	<?php
}

/** Footer for both tools: source, related tool, related pages. */
function ffc_planet_footer( $other_slug, $other_label ) {
	$links = array();
	$other = function_exists( 'ffc_auth_url' ) ? ffc_auth_url( $other_slug ) : '';
	if ( $other ) {
		$links[] = '<a href="' . esc_url( $other ) . '">' . esc_html( $other_label ) . '</a>';
	}
	foreach ( array( 'facts-about-venus' => 'Facts about Venus', 'mars-moons-phobos-and-deimos' => 'Mars moons', 'facts/space' => 'Space facts' ) as $path => $label ) {
		$links[] = '<a href="' . esc_url( home_url( '/' . $path . '/' ) ) . '">' . esc_html( $label ) . '</a>';
	}
	return '<p class="ff-meta">Source: <a href="' . esc_url( FFC_NASA_FACTSHEET ) . '">NASA Planetary Fact Sheet</a> (NASA Goddard Space Flight Center). More: ' . implode( ' · ', $links ) . '.</p>';
}

/* -------------------------------------------------------------------------
 * Age on other planets
 * ---------------------------------------------------------------------- */

add_shortcode(
	'ffc_planet_age',
	static function () {
		if ( ! has_action( 'wp_footer', 'ffc_planet_age_script' ) ) {
			add_action( 'wp_footer', 'ffc_planet_age_script', 20 );
		}
		$rows = '';
		foreach ( ffc_planets() as $p ) {
			if ( ! $p['orbit'] ) {
				continue;
			}
			$age   = 30 * 365.25 / $p['orbit'];
			$rows .= '<tr><td>' . ffc_planet_name( $p ) . '</td><td data-age="' . esc_attr( $p['orbit'] ) . '">' . esc_html( number_format( $age, $age < 10 ? 2 : 1 ) ) . '</td><td data-next="' . esc_attr( $p['orbit'] ) . '">' . esc_html( number_format( $p['orbit'], $p['orbit'] >= 1000 ? 0 : ( 365.25 === $p['orbit'] ? 2 : 1 ) ) ) . ' Earth days</td></tr>';
		}
		$max = gmdate( 'Y-m-d' );
		return ffc_planet_css()
			. '<div class="ffc-calc" data-ffc-age>'
			. '<p class="ffc-auth__lead">A year is one trip around the Sun, and every planet takes a different time to make that trip. Enter your birthday to see how old you would be on each planet, and how long until your next birthday there.</p>'
			. '<div class="ffc-calc__row">' . ffc_planet_name_field() . '<label>Your birthday <input type="date" data-birth max="' . esc_attr( $max ) . '" min="1900-01-01"></label></div>'
			. '<p class="ffc-calc__note" data-summary aria-live="polite">Example below: someone who is 30 Earth years old.</p>'
			. '<table class="ffc-calc__table"><thead><tr><th>Planet</th><th>Your age (planet years)</th><th data-col3>One year there lasts</th></tr></thead><tbody>' . $rows . '</tbody></table>'
			. ffc_planet_share_box()
			. '</div>'
			. '<h2>How the calculator works</h2>'
			. '<p>It counts the days you have lived and divides them by the length of each planet\'s year, its orbital period, in Earth days. Mercury goes around the Sun in 88 days, so a 30-year-old has lived through about 124 Mercury years. Neptune takes 59,800 days, so the same person is not yet one fifth of a Neptune year old. All orbital periods come from NASA\'s Planetary Fact Sheet. An Earth year is counted as 365.25 days.</p>'
			. '<h2>Questions and answers</h2>'
			. '<details><summary>How old would I be on Mars?</summary><p>About half your Earth age, a little more. A Mars year lasts 687 Earth days, so divide your age in days by 687. A 30-year-old is about 15.9 in Mars years.</p></details>'
			. '<details><summary>On which planet would I be oldest?</summary><p>Mercury. Its year is only 88 Earth days, the shortest of any planet, so you would have about four Mercury birthdays for every Earth birthday.</p></details>'
			. '<details><summary>Why is a day on Venus longer than its year?</summary><p>Venus spins very slowly. NASA lists its year as 224.7 Earth days but one rotation as about 243 Earth days. This calculator uses years, not days. <a href="' . esc_url( home_url( '/fact/a-day-on-venus-is-longer-than-its-year/' ) ) . '">Read the fact</a>.</p></details>'
			. ffc_planet_footer( 'weight-on-other-planets', 'Weight on other planets' );
	}
);

function ffc_planet_age_script() {
	?>
<script>
(function () {
	var root = document.querySelector('[data-ffc-age]');
	if (!root) { return; }
	var input = root.querySelector('[data-birth]');
	var summary = root.querySelector('[data-summary]');
	var col3 = root.querySelector('[data-col3]');
	var nameIn = root.querySelector('[data-name]');
	var DAY = 86400000;
	function fmt(n, d) { return n.toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d }); }
	function update() {
		if (!input.value) { return; }
		var born = new Date(input.value + 'T00:00:00');
		var now = new Date();
		var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
		var days = Math.round((today.getTime() - born.getTime()) / DAY);
		if (!(days >= 0)) { return; }
		summary.textContent = 'You have lived ' + fmt(days, 0) + ' days on Earth.';
		col3.textContent = 'Next birthday there';
		Array.prototype.forEach.call(root.querySelectorAll('[data-age]'), function (td) {
			var orbit = parseFloat(td.getAttribute('data-age'));
			var age = days / orbit;
			td.textContent = fmt(age, age < 10 ? 2 : 1);
			var when, left;
			if (orbit === 365.25) {
				/* Earth: use the calendar date, not 365.25-day steps. */
				when = new Date(today.getFullYear(), born.getMonth(), born.getDate());
				if (when.getTime() < today.getTime()) { when = new Date(today.getFullYear() + 1, born.getMonth(), born.getDate()); }
				left = Math.round((when.getTime() - today.getTime()) / DAY);
			} else {
				left = Math.ceil(orbit - (days % orbit));
				when = new Date(today.getTime() + left * DAY);
			}
			var label = left === 0 ? 'today' : 'in ' + fmt(left, 0) + (left === 1 ? ' day' : ' days');
			td.nextElementSibling.textContent = label + ' (' + when.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }) + ')';
		});
		if (window.ffcShare) {
			var name = nameIn ? nameIn.value.trim() : '';
			var mars = fmt(days / 687, days / 687 < 10 ? 2 : 1);
			var merc = fmt(days / 88, days / 88 < 10 ? 2 : 1);
			var who = name ? name + ' is' : 'I am';
			window.ffcShare(root, who + ' ' + mars + ' years old on Mars and ' + merc + ' on Mercury! How old are you on other planets?');
		}
	}
	input.addEventListener('change', update);
	input.addEventListener('input', update);
	if (nameIn) { nameIn.addEventListener('input', update); }
})();
</script>
	<?php
}

/* -------------------------------------------------------------------------
 * Weight on other planets
 * ---------------------------------------------------------------------- */

add_shortcode(
	'ffc_planet_weight',
	static function () {
		if ( ! has_action( 'wp_footer', 'ffc_planet_weight_script' ) ) {
			add_action( 'wp_footer', 'ffc_planet_weight_script', 20 );
		}
		$rows = '';
		foreach ( ffc_planets() as $p ) {
			$w     = 70 * $p['g'] / 9.8;
			$rows .= '<tr><td>' . ffc_planet_name( $p ) . '</td><td data-g="' . esc_attr( $p['g'] ) . '">' . esc_html( number_format( $w, 1 ) ) . ' kg</td><td>' . esc_html( number_format( $p['g'] / 9.8, 2 ) ) . '×</td></tr>';
		}
		return ffc_planet_css()
			. '<div class="ffc-calc" data-ffc-weight>'
			. '<p class="ffc-auth__lead">Your mass is the same everywhere, but your weight depends on how hard a planet pulls on you. Enter your weight on Earth to see what a scale would read on each planet, the Moon and Pluto.</p>'
			. '<div class="ffc-calc__row">' . ffc_planet_name_field() . '<label>Your weight on Earth <input type="number" data-w min="1" max="1000" step="0.1" value="70" inputmode="decimal"></label><label>Unit <select data-unit><option value="kg">kg</option><option value="lb">lb</option></select></label></div>'
			. '<p class="ffc-calc__note" data-summary aria-live="polite">Example below: a person who weighs 70 kg on Earth.</p>'
			. '<table class="ffc-calc__table"><thead><tr><th>Where</th><th>Your weight there</th><th>Compared with Earth</th></tr></thead><tbody>' . $rows . '</tbody></table>'
			. ffc_planet_share_box()
			. '</div>'
			. '<h2>How the calculator works</h2>'
			. '<p>Weight is mass times the pull of gravity. The calculator multiplies your Earth weight by each world\'s surface gravity divided by Earth\'s (9.8 m/s²). Mars and Mercury both pull at 3.7 m/s², so you would weigh a bit more than a third of your Earth weight on either one. Jupiter pulls at 23.1 m/s², more than twice as hard as Earth. Jupiter, Saturn, Uranus and Neptune have no solid surface, so NASA gives their gravity at the height where the air pressure is 1 bar, the same as at sea level on Earth. All values are from NASA\'s Planetary Fact Sheet.</p>'
			. '<h2>Questions and answers</h2>'
			. '<details><summary>How much would I weigh on the Moon?</summary><p>About one sixth of your Earth weight. The Moon\'s surface gravity is 1.6 m/s² against Earth\'s 9.8, so a 70 kg person would read about 11.4 kg on a scale.</p></details>'
			. '<details><summary>On which planet would I weigh the most?</summary><p>Jupiter, at about 2.4 times your Earth weight. A 70 kg person would read about 165 kg.</p></details>'
			. '<details><summary>Would I weigh less on Saturn even though it is huge?</summary><p>Only slightly. Saturn\'s gravity at the 1 bar level is 9.0 m/s², a little less than Earth\'s 9.8. Saturn is huge but has a low density: it is <a href="' . esc_url( home_url( '/fact/saturn-is-less-dense-than-water/' ) ) . '">less dense than water</a>.</p></details>'
			. ffc_planet_footer( 'age-on-other-planets', 'Age on other planets' );
	}
);

function ffc_planet_weight_script() {
	?>
<script>
(function () {
	var root = document.querySelector('[data-ffc-weight]');
	if (!root) { return; }
	var input = root.querySelector('[data-w]');
	var unit = root.querySelector('[data-unit]');
	var summary = root.querySelector('[data-summary]');
	var nameIn = root.querySelector('[data-name]');
	function f1(v) { return v.toLocaleString('en-US', { minimumFractionDigits: 1, maximumFractionDigits: 1 }); }
	function update() {
		var w = parseFloat(input.value);
		if (!(w > 0)) { return; }
		var u = unit.value;
		summary.textContent = 'Your weight on Earth: ' + w + ' ' + u + '.';
		Array.prototype.forEach.call(root.querySelectorAll('[data-g]'), function (td) {
			var v = w * parseFloat(td.getAttribute('data-g')) / 9.8;
			td.textContent = f1(v) + ' ' + u;
		});
		if (window.ffcShare) {
			var name = nameIn ? nameIn.value.trim() : '';
			var who = name ? name + ' would' : 'I would';
			window.ffcShare(root, who + ' weigh ' + f1(w * 1.6 / 9.8) + ' ' + u + ' on the Moon and ' + f1(w * 23.1 / 9.8) + ' ' + u + ' on Jupiter! What would you weigh on other planets?');
		}
	}
	input.addEventListener('input', update);
	unit.addEventListener('change', update);
	if (nameIn) { nameIn.addEventListener('input', update); }
})();
</script>
	<?php
}

/* -------------------------------------------------------------------------
 * Homepage: "Try a tool" section, shown right after the Myth or fact quiz.
 * ---------------------------------------------------------------------- */

add_filter(
	'do_shortcode_tag',
	static function ( $output, $tag ) {
		if ( 'factfusion_home_quiz' !== $tag || ! is_string( $output ) || ! function_exists( 'ffc_auth_url' ) ) {
			return $output;
		}
		$tools = array(
			'age-on-other-planets'    => array( 'Age on other planets', 'How old would you be on Mars or Mercury?' ),
			'weight-on-other-planets' => array( 'Weight on other planets', 'What would a scale read on the Moon or Jupiter?' ),
			'quiz'                    => array( 'Fact quiz', 'Guess the number. Every answer comes from a sourced fact.' ),
		);
		$tiles = '';
		foreach ( $tools as $slug => $t ) {
			$url = ffc_auth_url( $slug );
			if ( $url ) {
				$tiles .= '<li><a class="ff-tile" href="' . esc_url( $url ) . '"><span class="ff-tile__name">' . esc_html( $t[0] ) . '</span><span class="ff-tile__count">' . esc_html( $t[1] ) . '</span></a></li>';
			}
		}
		if ( '' === $tiles ) {
			return $output;
		}
		return $output
			. '<style>.ffc-tools-tiles{grid-template-columns:minmax(0,1fr)!important}@media (min-width:640px){.ffc-tools-tiles{grid-template-columns:repeat(3,minmax(0,1fr))!important}}</style>'
			. '<section class="ff-home-section" aria-labelledby="ffc-tools"><div class="ff-home-head"><div><h2 class="wp-block-heading" id="ffc-tools">Try a tool</h2><p class="ff-home-head__lede">Free calculators built on NASA data, and a quiz from our checked facts.</p></div></div>'
			. '<ul class="ff-tiles ffc-tools-tiles">' . $tiles . '</ul></section>';
	},
	10,
	2
);
