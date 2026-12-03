<?php
/**
 * Space travel time calculator: [ffc_space_travel].
 *
 * Time = distance / speed, straight line, constant speed, no stops. Distances and spacecraft
 * speeds are from NASA pages linked on the page. Walking, car and plane speeds are round
 * everyday figures, labelled as such.
 *
 * Shares styles, the name field and the share box with inc/planet-tools.php.
 *
 * @package FactFusionChild
 */

defined( 'ABSPATH' ) || exit;

/** Destinations: average distance from Earth in km. */
function ffc_travel_places() {
	return array(
		'moon'    => array( 'n' => 'the Moon', 'label' => 'The Moon', 'km' => 384400, 'note' => 'average distance' ),
		'sun'     => array( 'n' => 'the Sun', 'label' => 'The Sun', 'km' => 149600000, 'note' => 'average distance' ),
		'mars'    => array( 'n' => 'Mars', 'label' => 'Mars', 'km' => 225000000, 'note' => 'average distance' ),
		'voyager' => array( 'n' => 'Voyager 1', 'label' => 'Voyager 1', 'km' => 25902068356, 'note' => 'one light-day, reached November 2026' ),
	);
}

/** Ways to travel: speed in km/h. */
function ffc_travel_modes() {
	return array(
		array( 'n' => 'Walking', 'kmh' => 5, 'note' => 'everyday pace' ),
		array( 'n' => 'Car on a highway', 'kmh' => 100, 'note' => 'everyday speed' ),
		array( 'n' => 'Passenger jet', 'kmh' => 900, 'note' => 'typical cruising speed' ),
		array( 'n' => 'Voyager 1', 'kmh' => 61000, 'note' => 'NASA' ),
		array( 'n' => 'Parker Solar Probe at top speed', 'kmh' => 700000, 'note' => 'NASA: 430,000 mph' ),
		array( 'n' => 'Light', 'kmh' => 1079252849, 'note' => '299,792 km per second' ),
	);
}

/** Human-readable duration from hours, two largest units. */
function ffc_travel_fmt( $hours ) {
	$s = $hours * 3600;
	if ( $s >= 60 ) {
		$s = round( $s );
	}
	if ( $s < 60 ) {
		return number_format( $s, $s < 10 ? 1 : 0 ) . ' seconds';
	}
	$units = array( array( 'year', 31557600 ), array( 'day', 86400 ), array( 'hour', 3600 ), array( 'minute', 60 ), array( 'second', 1 ) );
	if ( $s >= 31557600 * 100 ) {
		return number_format( floor( $s / 31557600 ) ) . ' years';
	}
	$parts = array();
	foreach ( $units as $u ) {
		if ( count( $parts ) >= 2 ) {
			break;
		}
		$n = (int) floor( $s / $u[1] );
		if ( $n > 0 || $parts ) {
			if ( $n > 0 ) {
				$parts[] = number_format( $n ) . ' ' . $u[0] . ( 1 === $n ? '' : 's' );
			} else {
				break;
			}
			$s -= $n * $u[1];
		}
	}
	return implode( ' ', $parts );
}

add_shortcode(
	'ffc_space_travel',
	static function () {
		if ( ! function_exists( 'ffc_planet_css' ) ) {
			return '';
		}
		if ( ! has_action( 'wp_footer', 'ffc_space_travel_script' ) ) {
			add_action( 'wp_footer', 'ffc_space_travel_script', 20 );
		}
		$places = ffc_travel_places();
		$modes  = ffc_travel_modes();
		$opts   = '';
		foreach ( $places as $key => $pl ) {
			$opts .= '<option value="' . esc_attr( $key ) . '" data-km="' . esc_attr( $pl['km'] ) . '" data-n="' . esc_attr( $pl['n'] ) . '"' . ( 'moon' === $key ? ' selected' : '' ) . '>' . esc_html( $pl['label'] . ' (' . number_format( $pl['km'] ) . ' km)' ) . '</option>';
		}
		$rows = '';
		foreach ( $modes as $m ) {
			$rows .= '<tr><td>' . esc_html( $m['n'] ) . ' <span class="ff-meta">(' . esc_html( $m['kmh'] > 100000000 ? '299,792 km/s' : number_format( $m['kmh'] ) . ' km/h' ) . ')</span></td><td data-kmh="' . esc_attr( $m['kmh'] ) . '">' . esc_html( ffc_travel_fmt( 384400 / $m['kmh'] ) ) . '</td></tr>';
		}
		$rows .= '<tr><td><label style="flex-direction:row;align-items:center;font-weight:400">Your own speed <input type="number" data-own min="1" step="1" placeholder="km/h" style="min-width:6em;width:7em"> km/h</label></td><td data-own-out>Enter a speed</td></tr>';

		// Full comparison table: every trip.
		$head = '';
		foreach ( $places as $pl ) {
			$head .= '<th>' . esc_html( $pl['label'] ) . '</th>';
		}
		$all = '';
		foreach ( $modes as $m ) {
			$all .= '<tr><td>' . esc_html( $m['n'] ) . '</td>';
			foreach ( $places as $pl ) {
				$all .= '<td>' . esc_html( ffc_travel_fmt( $pl['km'] / $m['kmh'] ) ) . '</td>';
			}
			$all .= '</tr>';
		}

		$moon_url  = 'https://science.nasa.gov/moon/facts/';
		$mars_url  = 'https://sservi.nasa.gov/articles/how-far-is-it-to-mars/';
		$earth_url = 'https://science.nasa.gov/earth/facts/';
		$psp_url   = 'https://science.nasa.gov/science-research/heliophysics/nasas-parker-solar-probe-makes-history-with-closest-pass-to-sun/';
		$voy_url   = 'https://science.nasa.gov/mission/voyager/voyager-1/voyager-1-what-is-a-light-day/';

		$related = array();
		foreach ( array( 'age-on-other-planets' => 'Age on other planets', 'weight-on-other-planets' => 'Weight on other planets' ) as $slug => $label ) {
			$u = function_exists( 'ffc_auth_url' ) ? ffc_auth_url( $slug ) : '';
			if ( $u ) {
				$related[] = '<a href="' . esc_url( $u ) . '">' . esc_html( $label ) . '</a>';
			}
		}
		foreach ( array( 'facts-about-the-moon' => 'Facts about the Moon', 'international-space-station-facts' => 'Space station facts', 'facts/space' => 'Space facts' ) as $path => $label ) {
			$related[] = '<a href="' . esc_url( home_url( '/' . $path . '/' ) ) . '">' . esc_html( $label ) . '</a>';
		}

		return ffc_planet_css()
			. '<div class="ffc-calc" data-ffc-travel>'
			. '<p class="ffc-auth__lead">Pick a destination to see how long the trip would take on foot, by car, by plane, on NASA\'s fastest spacecraft and at the speed of light. Add your own speed to try a bicycle, a train or anything else.</p>'
			. '<div class="ffc-calc__row">' . ffc_planet_name_field() . '<label>Destination <select data-place>' . $opts . '</select></label></div>'
			. '<p class="ffc-calc__note" data-summary aria-live="polite">Showing: the Moon, 384,400 km away on average.</p>'
			. '<table class="ffc-calc__table"><thead><tr><th>How you travel</th><th>Time to get there</th></tr></thead><tbody>' . $rows . '</tbody></table>'
			. ffc_planet_share_box()
			. '</div>'
			. '<h2>How the calculator works</h2>'
			. '<p>It divides the distance by the speed. That assumes a straight line, a steady speed and no stops, so it is a way to picture the distance, not a real flight plan. Real spacecraft speed up and slow down, and they follow curved paths that meet their target where it will be, not where it is today.</p>'
			. '<p>The distances are averages from NASA. The Moon is on average 384,400 km (238,855 miles) away. The Sun is about 150 million km away; the calculator uses NASA\'s fact-sheet figure of 149.6 million km. Earth and Mars circle the Sun at different speeds, so the distance between them changes a lot; NASA gives an average of about 225 million km (140 million miles).</p>'
			. '<h2>Every trip at a glance</h2>'
			. '<table class="ffc-calc__table"><thead><tr><th>How you travel</th>' . $head . '</tr></thead><tbody>' . $all . '</tbody></table>'
			. '<p class="ff-meta">Walking (5 km/h), car (100 km/h) and passenger jet (900 km/h) are round everyday speeds. Spacecraft speeds and distances are from NASA, linked below.</p>'
			. '<h2>How long does light take?</h2>'
			. '<p>Light is the fastest thing there is, about 299,792 km per second (NASA puts it at about 186,000 miles every second). Even so, space is big enough that you can measure the delay:</p>'
			. '<ul><li><strong>The Moon:</strong> about 1.3 seconds. NASA notes that a radio signal takes about 2 seconds to reach the Moon and come back.</li>'
			. '<li><strong>The Sun:</strong> about 8 minutes and 20 seconds. NASA lists the one-way light time as 8.35 minutes, so the Sun you see is the Sun as it was 8 minutes ago.</li>'
			. '<li><strong>Mars:</strong> about 12.5 minutes at its average distance. That is why rovers on Mars cannot be steered live with a joystick.</li>'
			. '<li><strong>Voyager 1:</strong> a full day. In November 2026 Voyager 1 became the first spacecraft to reach one light-day from Earth, about 25.9 billion km away, so a command sent from Earth takes 24 hours to reach it.</li></ul>'
			. '<h2>The fastest things people have built</h2>'
			. '<p>NASA\'s Parker Solar Probe set the speed record on December 24, 2024, when it flew closer to the Sun than any spacecraft before and reached about 430,000 miles per hour, which NASA gives as about 700,000 km/h. At that speed you could cross the distance to the Moon in about 33 minutes. Voyager 1, launched in 1977, cruises at nearly 61,000 km/h (38,000 mph) and is still moving away from us.</p>'
			. '<p>Real trips take longer than the straight-line numbers. Apollo 11 launched on July 16, 1969 and landed on the Moon four days later, on July 20. NASA\'s Perseverance rover launched on July 30, 2020 and landed on Mars on February 18, 2021, a trip of almost seven months, because it had to travel on a long curved path around the Sun to meet Mars.</p>'
			. '<h2>Questions and answers</h2>'
			. '<details><summary>How long would it take to drive to the Moon?</summary><p>About 160 days, driving nonstop at 100 km/h. The Moon is 384,400 km away on average, which is about 3,844 hours of driving.</p></details>'
			. '<details><summary>How long would it take to fly to Mars in a plane?</summary><p>About 28.5 years at 900 km/h, if a plane could fly in space, using NASA\'s average distance of 225 million km.</p></details>'
			. '<details><summary>How long does it take to get to Mars by spacecraft?</summary><p>About seven months. Perseverance took from July 30, 2020 to February 18, 2021. Launches line up with times when Earth and Mars are well placed, about every 26 months.</p></details>'
			. '<details><summary>How long does sunlight take to reach Earth?</summary><p>About 8 minutes and 20 seconds. NASA lists the one-way light time from the Sun as 8.35 minutes.</p></details>'
			. '<details><summary>What is the fastest spacecraft ever?</summary><p>NASA\'s Parker Solar Probe, which reached about 430,000 miles per hour (about 700,000 km/h) on its closest pass to the Sun on December 24, 2024.</p></details>'
			. '<p class="ff-meta">Sources: <a href="' . esc_url( $moon_url ) . '">NASA: Moon facts</a> · <a href="' . esc_url( $mars_url ) . '">NASA: How far is it to Mars?</a> · <a href="' . esc_url( $earth_url ) . '">NASA: Earth facts</a> · <a href="' . esc_url( $psp_url ) . '">NASA: Parker Solar Probe closest pass</a> · <a href="' . esc_url( $voy_url ) . '">NASA: Voyager 1 and the light-day</a>. More: ' . implode( ' · ', $related ) . '.</p>';
	}
);

function ffc_space_travel_script() {
	?>
<script>
(function () {
	var root = document.querySelector('[data-ffc-travel]');
	if (!root) { return; }
	var sel = root.querySelector('[data-place]');
	var own = root.querySelector('[data-own]');
	var ownOut = root.querySelector('[data-own-out]');
	var nameIn = root.querySelector('[data-name]');
	var summary = root.querySelector('[data-summary]');
	var YEAR = 31557600;
	function n(v) { return Math.floor(v).toLocaleString('en-US'); }
	function fmt(hours) {
		var s = hours * 3600;
		if (s >= 60) { s = Math.round(s); }
		if (s < 60) { return s.toLocaleString('en-US', { maximumFractionDigits: s < 10 ? 1 : 0 }) + ' seconds'; }
		if (s >= YEAR * 100) { return n(s / YEAR) + ' years'; }
		var units = [['year', YEAR], ['day', 86400], ['hour', 3600], ['minute', 60], ['second', 1]];
		var parts = [];
		for (var i = 0; i < units.length && parts.length < 2; i++) {
			var c = Math.floor(s / units[i][1]);
			if (c > 0) {
				parts.push(n(c) + ' ' + units[i][0] + (c === 1 ? '' : 's'));
				s -= c * units[i][1];
			} else if (parts.length) { break; }
		}
		return parts.join(' ');
	}
	function update() {
		var o = sel.options[sel.selectedIndex];
		var km = parseFloat(o.getAttribute('data-km'));
		var place = o.getAttribute('data-n');
		summary.textContent = 'Showing: ' + place + ', ' + n(km) + ' km away.';
		var car = '';
		Array.prototype.forEach.call(root.querySelectorAll('[data-kmh]'), function (td) {
			var t = fmt(km / parseFloat(td.getAttribute('data-kmh')));
			td.textContent = t;
			if (td.getAttribute('data-kmh') === '100') { car = t; }
		});
		var sp = parseFloat(own.value);
		ownOut.textContent = sp > 0 ? fmt(km / sp) : 'Enter a speed';
		if (window.ffcShare) {
			var name = nameIn ? nameIn.value.trim() : '';
			var who = name ? name + ' found out that driving' : 'Driving';
			window.ffcShare(root, who + ' to ' + place + ' at highway speed would take ' + car + '! How long would your trip take?');
		}
	}
	sel.addEventListener('change', update);
	own.addEventListener('input', update);
	if (nameIn) { nameIn.addEventListener('input', update); }
})();
</script>
	<?php
}
