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
 * NASA Planetary Fact Sheet values: orbital period in Earth days, surface gravity in m/s², mass in
 * 10^24 kg, diameter in km, escape velocity in km/s, length of day (sunrise to sunrise) in hours,
 * distance from the Sun in millions of km and orbital speed in km/s. The Moon's distance and speed are left at 0.
 * For Jupiter, Saturn, Uranus and Neptune, which have no solid surface, NASA gives gravity at the
 * level where the pressure is 1 bar. The Moon orbits Earth, so it has no "year" here.
 */
function ffc_planets() {
	return array(
		array( 'n' => 'Mercury', 'orbit' => 88.0, 'g' => 3.7, 'fact' => 'one-day-on-mercury-lasts-two-mercury-years' , 'mass' => 0.33, 'diam' => 4879, 'esc' => 4.3, 'day' => 4222.6, 'dist' => 57.9, 'vel' => 47.4 ),
		array( 'n' => 'Venus', 'orbit' => 224.7, 'g' => 8.9, 'fact' => 'a-day-on-venus-is-longer-than-its-year' , 'mass' => 4.87, 'diam' => 12104, 'esc' => 10.4, 'day' => 2802.0, 'dist' => 108.2, 'vel' => 35.0 ),
		array( 'n' => 'Earth', 'orbit' => 365.25, 'g' => 9.8, 'fact' => '' , 'mass' => 5.97, 'diam' => 12756, 'esc' => 11.2, 'day' => 24.0, 'dist' => 149.6, 'vel' => 29.8 ),
		array( 'n' => 'Moon', 'orbit' => 0, 'g' => 1.6, 'fact' => 'the-moon-always-shows-earth-the-same-face' , 'mass' => 0.073, 'diam' => 3475, 'esc' => 2.4, 'day' => 708.7, 'dist' => 0, 'vel' => 0 ),
		array( 'n' => 'Mars', 'orbit' => 687.0, 'g' => 3.7, 'fact' => 'olympus-mons-on-mars-is-the-largest-volcano-in-the-solar-system' , 'mass' => 0.642, 'diam' => 6792, 'esc' => 5.0, 'day' => 24.7, 'dist' => 228.0, 'vel' => 24.1 ),
		array( 'n' => 'Jupiter', 'orbit' => 4331, 'g' => 23.1, 'fact' => 'jupiter-has-the-shortest-day-of-any-planet' , 'mass' => 1898, 'diam' => 142984, 'esc' => 59.5, 'day' => 9.9, 'dist' => 778.5, 'vel' => 13.1 ),
		array( 'n' => 'Saturn', 'orbit' => 10747, 'g' => 9.0, 'fact' => 'saturn-is-less-dense-than-water' , 'mass' => 568, 'diam' => 120536, 'esc' => 35.5, 'day' => 10.7, 'dist' => 1432.0, 'vel' => 9.7 ),
		array( 'n' => 'Uranus', 'orbit' => 30589, 'g' => 8.7, 'fact' => 'uranus-is-tilted-almost-completely-on-its-side' , 'mass' => 86.8, 'diam' => 51118, 'esc' => 21.3, 'day' => 17.2, 'dist' => 2867.0, 'vel' => 6.8 ),
		array( 'n' => 'Neptune', 'orbit' => 59800, 'g' => 11.0, 'fact' => 'neptune-is-the-only-planet-you-cannot-see-with-the-naked-eye' , 'mass' => 102, 'diam' => 49528, 'esc' => 23.5, 'day' => 16.1, 'dist' => 4515.0, 'vel' => 5.4 ),
		array( 'n' => 'Pluto (dwarf planet)', 'orbit' => 90560, 'g' => 0.6, 'fact' => 'pluto-is-only-about-half-as-wide-as-the-united-states' , 'mass' => 0.013, 'diam' => 2376, 'esc' => 1.2, 'day' => 153.3, 'dist' => 5906.4, 'vel' => 4.7 ),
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
window.ffcShare = function (root, text, link) {
	var box = root.querySelector('[data-share]');
	if (!box) { return; }
	var url = link || location.origin + location.pathname;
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
	$travel = function_exists( 'ffc_auth_url' ) ? ffc_auth_url( 'space-travel-time' ) : '';
	if ( $travel ) {
		$links[] = '<a href="' . esc_url( $travel ) . '">Space travel time</a>';
	}
	foreach ( array( 'facts-about-venus' => 'Facts about Venus', 'mars-moons-phobos-and-deimos' => 'Mars moons', 'facts/space' => 'Space facts' ) as $path => $label ) {
		$links[] = '<a href="' . esc_url( home_url( '/' . $path . '/' ) ) . '">' . esc_html( $label ) . '</a>';
	}
	return '<p class="ff-meta">Source: <a href="' . esc_url( FFC_NASA_FACTSHEET ) . '">NASA Planetary Fact Sheet</a> (NASA Goddard Space Flight Center). More: ' . implode( ' · ', $links ) . '.</p>';
}

/** Format a number with a fixed count of decimals. */
function ffc_pn( $n, $d = 1 ) {
	return esc_html( number_format( (float) $n, $d ) );
}

/** Extra sections for the age page. */
function ffc_planet_age_more() {
	$rows = '';
	foreach ( ffc_planets() as $p ) {
		if ( ! $p['orbit'] ) {
			continue;
		}
		$yrs   = $p['orbit'] / 365.25;
		$rows .= '<tr><td>' . esc_html( $p['n'] ) . '</td><td>' . ffc_pn( $p['dist'], 1 ) . '</td><td>' . ffc_pn( $p['orbit'], $p['orbit'] >= 1000 ? 0 : ( 365.25 === $p['orbit'] ? 2 : 1 ) ) . '</td><td>' . ffc_pn( $yrs, $yrs < 10 ? 2 : 1 ) . '</td><td>' . ffc_pn( $p['vel'], 1 ) . '</td></tr>';
	}
	$ages  = array( 10, 18, 25, 40, 60 );
	$show  = array( 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn' );
	$heads = '';
	$cols  = array();
	foreach ( ffc_planets() as $p ) {
		if ( in_array( $p['n'], $show, true ) ) {
			$heads .= '<th>' . esc_html( $p['n'] ) . '</th>';
			$cols[] = $p['orbit'];
		}
	}
	$arows = '';
	foreach ( $ages as $a ) {
		$arows .= '<tr><td>' . (int) $a . '</td>';
		foreach ( $cols as $o ) {
			$v      = $a * 365.25 / $o;
			$arows .= '<td>' . ffc_pn( $v, $v < 10 ? 2 : 1 ) . '</td>';
		}
		$arows .= '</tr>';
	}
	return '<h2>How long is a year on each planet?</h2>'
		. '<p>A planet\'s year is the time it takes to go once around the Sun. The table lists each year in Earth days and in Earth years, with the planet\'s average distance from the Sun and its average speed along its orbit.</p>'
		. '<table class="ffc-calc__table"><thead><tr><th>Planet</th><th>Distance from Sun (million km)</th><th>Year (Earth days)</th><th>Year (Earth years)</th><th>Orbital speed (km/s)</th></tr></thead><tbody>' . $rows . '</tbody></table>'
		. '<p class="ff-meta">Source: NASA Planetary Fact Sheet. NASA lists Earth\'s orbit as 365.2 days; the calculator uses 365.25 so that leap years are counted.</p>'
		. '<h2>Why do faraway planets have such long years?</h2>'
		. '<p>Two reasons work together. A planet farther from the Sun has a much longer path to travel, and it also moves more slowly, because the Sun\'s pull is weaker out there. Mercury, 57.9 million km from the Sun, races along at 47.4 km per second and finishes a lap in 88 days. Neptune, 4,515 million km out, moves at only 5.4 km per second and needs 59,800 days, almost 164 Earth years. Johannes Kepler described this pattern in his third law of planetary motion, published in 1619.</p>'
		. '<p>Neptune\'s year is so long that it has gone around the Sun only once since it was discovered in 1846. NASA marked that first full orbit in 2011 (<a href="' . esc_url( 'https://science.nasa.gov/missions/hubble/neptune-completes-its-first-circuit-around-the-sun-since-its-discovery/' ) . '">NASA: Neptune completes its first circuit</a>). Pluto takes 90,560 days, about 248 Earth years, so no one alive today has reached a first birthday in Pluto years.</p>'
		. '<h2>Your age on other planets at common ages</h2>'
		. '<p>No birthday handy? Here are ready-made answers for some common Earth ages, in planet years.</p>'
		. '<table class="ffc-calc__table"><thead><tr><th>Earth age</th>' . $heads . '</tr></thead><tbody>' . $arows . '</tbody></table>'
		. '<h2>A day is not a year</h2>'
		. '<p>A year is one trip around the Sun. A day is one turn from sunrise to sunrise, and the two do not have to match the way they do on Earth. NASA gives Jupiter the shortest day, 9.9 hours, and Mars a day of 24.7 hours, very close to ours. On Mercury one sunrise-to-sunrise day lasts about 4,223 hours, or 176 Earth days, which is two Mercury years. Venus takes 243 Earth days to spin once, longer than its 224.7-day year, which is why a day on Venus is said to be longer than its year. Venus spins backward, so if you measure from one sunrise to the next instead of one full spin, the gap is shorter, about 117 Earth days.</p>';
}

/** Extra sections for the weight page. */
function ffc_planet_weight_more() {
	$rows  = '';
	$jumps = '';
	foreach ( ffc_planets() as $p ) {
		$rows  .= '<tr><td>' . esc_html( $p['n'] ) . '</td><td>' . ffc_pn( $p['g'], 1 ) . '</td><td>' . ffc_pn( $p['g'] / 9.8, 2 ) . '×</td><td>' . ffc_pn( $p['mass'], $p['mass'] < 1 ? 3 : ( $p['mass'] < 10 ? 2 : ( $p['mass'] < 100 ? 1 : 0 ) ) ) . '</td><td>' . esc_html( number_format( $p['diam'] ) ) . '</td><td>' . ffc_pn( $p['esc'], 1 ) . '</td></tr>';
		$h      = 50 * 9.8 / $p['g'];
		$jumps .= '<tr><td>' . esc_html( $p['n'] ) . '</td><td>' . ( $h >= 100 ? ffc_pn( $h / 100, 1 ) . ' m' : ffc_pn( $h, 0 ) . ' cm' ) . '</td></tr>';
	}
	return '<h2>Gravity on every planet, compared</h2>'
		. '<p>Surface gravity, mass, size and escape velocity for each world, all from NASA\'s Planetary Fact Sheet. Escape velocity is the speed something would need, with no further push, to leave that world for good.</p>'
		. '<table class="ffc-calc__table"><thead><tr><th>Where</th><th>Gravity (m/s²)</th><th>Compared with Earth</th><th>Mass (10²⁴ kg)</th><th>Diameter (km)</th><th>Escape velocity (km/s)</th></tr></thead><tbody>' . $rows . '</tbody></table>'
		. '<p class="ff-meta">For Jupiter, Saturn, Uranus and Neptune, NASA gives gravity and escape velocity at the level where the air pressure is 1 bar.</p>'
		. '<h2>Why is gravity different on each planet?</h2>'
		. '<p>Surface gravity depends on two things: how much mass a world has and how far its surface is from its center. More mass pulls harder, but a bigger radius puts you farther away, which weakens the pull. Saturn has about 95 times Earth\'s mass, yet it is about 9.4 times as wide, so its gravity at the 1 bar level, 9.0 m/s², is a little less than Earth\'s. Mars has about twice Mercury\'s mass but is also wider, and the two effects cancel out: both pull at 3.7 m/s².</p>'
		. '<h2>Mass and weight are not the same</h2>'
		. '<p>Your mass is how much matter you are made of, and it does not change when you travel. Your weight is the force gravity puts on that mass. Bathroom scales show kilograms or pounds, but they really measure that force and convert it using Earth\'s gravity. So a person with a mass of 70 kg is pushed down with about 686 newtons on Earth (70 × 9.8) and about 112 newtons on the Moon (70 × 1.6). An Earth scale on the Moon would read about 11.4 kg.</p>'
		. '<h2>How high could you jump?</h2>'
		. '<p>If you leave the ground at the same speed, the height you reach goes up as gravity goes down. Say you can jump 50 cm on Earth. Ignoring air and spacesuits, the same jump would take you about this high:</p>'
		. '<table class="ffc-calc__table"><thead><tr><th>Where</th><th>Height of a 50 cm Earth jump</th></tr></thead><tbody>' . $jumps . '</tbody></table>'
		. '<p class="ff-meta">Worked out as 50 cm × 9.8 ÷ the world\'s gravity. On the gas giants there is no ground to jump from.</p>';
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
			. ffc_planet_age_more()
			. '<h2>Questions and answers</h2>'
			. '<details><summary>How old would I be on Mars?</summary><p>About half your Earth age, a little more. A Mars year lasts 687 Earth days, so divide your age in days by 687. A 30-year-old is about 15.9 in Mars years.</p></details>'
			. '<details><summary>On which planet would I be oldest?</summary><p>Mercury. Its year is only 88 Earth days, the shortest of any planet, so you would have about four Mercury birthdays for every Earth birthday.</p></details>'
			. '<details><summary>Why is a day on Venus longer than its year?</summary><p>Venus spins very slowly. NASA lists its year as 224.7 Earth days but one rotation as about 243 Earth days. This calculator uses years, not days. <a href="' . esc_url( home_url( '/fact/a-day-on-venus-is-longer-than-its-year/' ) ) . '">Read the fact</a>.</p></details>'
			. '<details><summary>Does the Moon have its own year?</summary><p>Not in the same sense. The Moon goes around Earth every 27.3 days and travels around the Sun together with Earth, so on the Moon a year around the Sun is the same as Earth\'s.</p></details>'
			. '<details><summary>How old would a 10-year-old be on Jupiter?</summary><p>Not yet one. A Jupiter year lasts 4,331 Earth days, so a 10-year-old has lived about 0.84 Jupiter years. The first Jupiter birthday comes at about 11.9 Earth years.</p></details>'
			. '<details><summary>When is a baby\'s first Mars birthday?</summary><p>At 687 days old, about one year and ten months in Earth time.</p></details>'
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
			. ffc_planet_weight_more()
			. '<h2>Questions and answers</h2>'
			. '<details><summary>How much would I weigh on the Moon?</summary><p>About one sixth of your Earth weight. The Moon\'s surface gravity is 1.6 m/s² against Earth\'s 9.8, so a 70 kg person would read about 11.4 kg on a scale.</p></details>'
			. '<details><summary>On which planet would I weigh the most?</summary><p>Jupiter, at about 2.4 times your Earth weight. A 70 kg person would read about 165 kg.</p></details>'
			. '<details><summary>Would I weigh less on Saturn even though it is huge?</summary><p>Only slightly. Saturn\'s gravity at the 1 bar level is 9.0 m/s², a little less than Earth\'s 9.8. Saturn is huge but has a low density: it is <a href="' . esc_url( home_url( '/fact/saturn-is-less-dense-than-water/' ) ) . '">less dense than water</a>.</p></details>'
			. '<details><summary>Does my mass change on Mars?</summary><p>No. Your mass stays the same anywhere in the universe. Only your weight, the pull of gravity on that mass, changes. On Mars it would be about 38 percent of your Earth weight.</p></details>'
			. '<details><summary>Could I stand on Jupiter?</summary><p>No. Jupiter, Saturn, Uranus and Neptune are giant balls of gas and liquid with no solid ground to stand on. NASA notes that their surfaces lie deep in the atmosphere and that their location and pressure are not known, which is why their gravity is given at the 1 bar level instead.</p></details>'
			. '<details><summary>Why do I weigh the same on Mercury and Mars?</summary><p>Both pull at 3.7 m/s². Mars has about twice the mass of Mercury, but it is also wider, so its surface is farther from its center. The two effects balance out.</p></details>'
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
		// Simple line icons in the site's primary colour (same style as the subject tiles).
		$svg   = static function ( $paths ) {
			return '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths . '</svg>';
		};
		$icons = array(
			'daily'  => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M9 16l2 2 4-4"/>',
			'age'    => '<path d="M20 21v-8a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8M4 16s.5-1 2-1 2.5 2 4 2 2.5-2 4-2 2.5 2 4 2 2-1 2-1M2 21h20M7 8v3M12 8v3M17 8v3M7 4h.01M12 4h.01M17 4h.01"/>',
			'weight' => '<path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1ZM2 16l3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1ZM7 21h10M12 3v18M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/>',
			'travel' => '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09zM12 15l-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2zM9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>',
			'quiz'   => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
		);
		// slug => name, line, button, icon.
		$tools = array(
			'daily-myth-or-fact'      => array( 'Daily myth or fact', 'Five new statements every day. Beat your friends and keep your streak going.', 'Play now', 'daily' ),
			'age-on-other-planets'    => array( 'Age on other planets', 'How old would you be on Mars or Mercury?', 'Find my age', 'age' ),
			'weight-on-other-planets' => array( 'Weight on other planets', 'What would a scale read on the Moon or Jupiter?', 'Check my weight', 'weight' ),
			'space-travel-time'       => array( 'Space travel time', 'How long to drive, fly or beam to the Moon or Mars?', 'Plan a trip', 'travel' ),
			'quiz'                    => array( 'Fact quiz', 'Guess the number. Every answer comes from a sourced fact.', 'Start the quiz', 'quiz' ),
		);
		$tiles = '';
		$first = true;
		foreach ( $tools as $slug => $t ) {
			$url = ffc_auth_url( $slug );
			if ( ! $url ) {
				continue;
			}
			$tiles .= '<li class="ffc-tool' . ( $first ? ' ffc-tool--hero' : '' ) . '"><a class="ffc-tool__link" href="' . esc_url( $url ) . '">'
				. '<span class="ffc-tool__icon">' . $svg( $icons[ $t[3] ] ) . '</span>'
				. '<span class="ffc-tool__body">' . ( $first ? '<span class="ffc-tool__badge">New every day</span>' : '' )
				. '<span class="ffc-tool__name">' . esc_html( $t[0] ) . '</span>'
				. '<span class="ffc-tool__text">' . esc_html( $t[1] ) . '</span>'
				. '<span class="ffc-tool__cta">' . esc_html( $t[2] ) . ' <span aria-hidden="true">&rarr;</span></span></span></a></li>';
			$first = false;
		}
		if ( '' === $tiles ) {
			return $output;
		}
		// Same look as the site's subject tiles (.ff-tile): theme colours, 18px radius, border, lift on hover.
		$css = '<style>'
			// The quiz sits in a two-column grid (.ff-home-duo) next to Fact of the Day: keep that pair together and put this section on its own full-width row below.
			. '.ffc-tools-sec{grid-column:1/-1;order:9;margin-top:.5rem}'
			. '.ffc-tools{list-style:none;margin:0;padding:0;display:grid;gap:.875rem;grid-template-columns:minmax(0,1fr)}'
			. '@media (min-width:640px){.ffc-tools{grid-template-columns:repeat(2,minmax(0,1fr))}.ffc-tool--hero{grid-column:1/-1}}'
			. '@media (min-width:1000px){.ffc-tools{grid-template-columns:repeat(3,minmax(0,1fr))}.ffc-tool--hero{grid-column:span 2}}'
			. '.ffc-tool{margin:0}'
			. '.ffc-tool__link{display:flex;gap:1rem;align-items:flex-start;height:100%;box-sizing:border-box;padding:1.125rem 1.25rem;border:1px solid var(--wp--preset--color--border);border-radius:18px;background:var(--wp--preset--color--bg);color:var(--wp--preset--color--text);text-decoration:none;transition:transform .15s ease,border-color .15s ease,box-shadow .15s ease}'
			. '.ffc-tool__link:hover,.ffc-tool__link:focus-visible{border-color:var(--wp--preset--color--primary);box-shadow:0 12px 28px rgba(11,18,32,.1);color:var(--wp--preset--color--text);transform:translateY(-3px)}'
			. '.ffc-tool__link:focus-visible{outline:2px solid var(--wp--preset--color--primary);outline-offset:2px}'
			. '.ffc-tool__icon{flex:0 0 auto;display:grid;place-items:center;width:3rem;height:3rem;border-radius:14px;background:var(--wp--preset--color--soft);color:var(--wp--preset--color--primary)}'
			. '.ffc-tool__body{display:flex;flex-direction:column;gap:.3rem;min-width:0}'
			. '.ffc-tool__badge{align-self:flex-start;font-size:var(--wp--preset--font-size--small,.8rem);font-weight:600;color:var(--wp--preset--color--primary);border:1px solid var(--wp--preset--color--primary);padding:.05rem .55rem;border-radius:999px}'
			. '.ffc-tool__name{font-size:1.0625rem;font-weight:700;line-height:1.25}'
			. '.ffc-tool__text{color:var(--wp--preset--color--muted);font-size:var(--wp--preset--font-size--small,.95rem);line-height:1.45}'
			. '.ffc-tool__cta{margin-top:.3rem;font-weight:600;font-size:.95rem;color:var(--wp--preset--color--primary)}'
			. '.ffc-tool__cta span{display:inline-block;transition:transform .15s ease}'
			. '.ffc-tool__link:hover .ffc-tool__cta span{transform:translateX(3px)}'
			. '.ffc-tool--hero .ffc-tool__link{padding:1.375rem 1.5rem}'
			. '.ffc-tool--hero .ffc-tool__icon{width:3.5rem;height:3.5rem}'
			. '.ffc-tool--hero .ffc-tool__name{font-size:1.25rem}'
			. '.ffc-tool--hero .ffc-tool__cta{align-self:flex-start;color:var(--wp--preset--color--on-primary,#fff);background:var(--wp--preset--color--primary);padding:.45rem 1rem;border-radius:999px}'
			. '.ffc-tool--hero .ffc-tool__link:hover .ffc-tool__cta{background:var(--wp--preset--color--primary-dark,var(--wp--preset--color--primary))}'
			. '@media (prefers-reduced-motion:reduce){.ffc-tool__link,.ffc-tool__cta span{transition:none}.ffc-tool__link:hover{transform:none}}'
			. '</style>';
		return $output
			. $css
			. '<section class="ff-home-section ffc-tools-sec" aria-labelledby="ffc-tools"><div class="ff-home-head"><div><h2 class="wp-block-heading" id="ffc-tools">Try a tool</h2><p class="ff-home-head__lede">Free calculators built on NASA data, a daily challenge and a quiz, all from our checked facts.</p></div></div>'
			. '<ul class="ffc-tools">' . $tiles . '</ul></section>';
	},
	10,
	2
);
