<?php
/**
 * Search titles and descriptions for fact pages, written from what people search in Search Console.
 *
 * Only the <title> tag and meta description change. The fact's own title, answer and text in the
 * database stay as they are, so its modified date and the Today's 5 workflow are not affected.
 * A description must say only what the fact page already states.
 *
 * 2026-11 CTR pass: these pages ranked 5-10 with almost no clicks because the title and
 * description gave the whole answer. Titles now use the searcher's question and name the
 * source; descriptions give the key context and say what the page adds (source, explanation).
 */

defined( 'ABSPATH' ) || exit;

/** Fact slug => search title and description. */
function ffc_seo_fact_overrides() {
	return array(
		'the-sun-always-lights-up-half-of-the-moon' => array(
			'title'       => 'How Much of the Moon Is Always Lit by the Sun? (NASA)',
			'description' => 'The Sun always lights one half of the Moon. So why do we see phases? See NASA\'s explanation of what changes from night to night, with the source.',
		),
		'people-have-lived-in-space-without-a-break-since-2000' => array(
			'title'       => 'How Long Have People Lived on the ISS Without a Break?',
			'description' => 'Someone has been aboard the International Space Station every day since November 2000. See what NASA says about this unbroken run, with the source.',
		),
		'your-heart-is-about-the-size-of-your-fist' => array(
			'title'       => 'Is Your Heart the Size of Your Fist? What the NIH Says',
			'description' => 'The fist rule is a real guide to heart size. See exactly what the US National Heart, Lung, and Blood Institute says, with a link to the source.',
		),
		'marss-moon-phobos-will-crash-into-mars-or-break-apart' => array(
			'title'       => 'Will Phobos Crash Into Mars? When and What Happens',
			'description' => 'Phobos is slowly moving toward Mars. NASA says it will crash or break apart in about 50 million years, maybe leaving a dusty ring. See the source.',
		),
		'no-one-died-carving-mount-rushmore' => array(
			'title'       => 'How Many People Died Making Mount Rushmore? (NPS)',
			'description' => 'Mount Rushmore took 14 years to carve, and 90 percent of the mountain was blasted with dynamite. See what the National Park Service says about deaths.',
		),
		'the-dna-in-a-single-human-cell-would-stretch-six-feet' => array(
			'title'       => 'How Long Is the DNA in One Human Cell? (NIH Answer)',
			'description' => 'Unwound and laid end to end, the DNA in one of your cells would stretch about six feet. See how the NIH genome institute puts it, with the source.',
		),
		'about-400-mg-of-caffeine-a-day-is-fine-for-most-adults' => array(
			'title'       => 'How Much Caffeine a Day Is Safe? The FDA\'s 400 mg Guide',
			'description' => 'The FDA cites about 400 mg of caffeine a day, roughly two to three 12-ounce cups of coffee, for most adults. See the FDA\'s exact wording and source.',
		),
		'the-suns-core-is-about-27-million-degrees-fahrenheit' => array(
			'title'       => 'How Hot Is the Sun\'s Core? 27 Million °F Explained',
			'description' => 'The Sun\'s core tops 27 million degrees Fahrenheit (15 million °C). See why it is that hot, in the words of NASA and the European Space Agency.',
		),
		'venus-is-the-hottest-planet-in-the-solar-system' => array(
			'title'       => 'Why Is Venus the Hottest Planet, Not Mercury? (NASA)',
			'description' => 'Venus reaches about 872°F, hot enough to melt lead, even though Mercury is closer to the Sun. See how NASA explains it, with the source.',
		),
		'neptune-is-the-only-planet-you-cannot-see-with-the-naked-eye' => array(
			'title'       => 'Which Planet Can\'t You See With the Naked Eye? (NASA)',
			'description' => 'NASA says only one planet in our solar system cannot be seen without a telescope. See which one, and how far from the Sun it is, with the source.',
		),
		'humans-have-46-chromosomes-in-23-pairs' => array(
			'title'       => 'How Many Chromosomes Do Humans Have? 46, in 23 Pairs',
			'description' => 'Humans have 46 chromosomes in 23 pairs. See how the X and Y chromosomes differ between females and males, according to the NIH genome institute.',
		),
		'the-air-you-breathe-is-78-percent-nitrogen' => array(
			'title'       => 'What Is Air Made Of? Nitrogen, Oxygen and the Rest',
			'description' => 'The air you breathe is mostly not oxygen. See NASA\'s breakdown of the air near Earth\'s surface: nitrogen, oxygen and the 1% of other gases.',
		),
		'earth-is-the-only-planet-not-named-for-a-greek-or-roman-god' => array(
			'title'       => 'Why Isn\'t Earth Named After a God? Where the Name Came From',
			'description' => 'Every other planet has a name from Greek or Roman mythology. Earth does not. See where its English name came from, according to NASA.',
		),
		'the-voyager-golden-record-carries-greetings-in-55-languages' => array(
			'title'       => 'Voyager Golden Record: How Many Languages Are on It?',
			'description' => 'Each Voyager spacecraft carries a 12-inch gold-plated record of sounds, images, music and spoken greetings from Earth. See how many languages, per NASA.',
		),
		'tsunami-waves-can-travel-as-fast-as-a-jet-plane' => array(
			'title'       => 'How Fast Can a Tsunami Travel? As Fast as a Jet (NOAA)',
			'description' => 'Over deep water a tsunami can move as fast as a jet plane. See what NOAA says about its speed and why it slows down only in shallow water.',
		),
		'the-earliest-forensic-science-manual' => array(
			'title'       => 'What Was the First Forensic Science Book? (1240s China)',
			'description' => 'Song Ci\'s Washing Away of Wrongs, from 1240s China, is the first known account of using medicine and insects to solve crimes. See why dates differ.',
		),
		'yellowstone-has-more-than-half-of-the-worlds-geysers' => array(
			'title'       => 'What Share of the World\'s Geysers Are in Yellowstone?',
			'description' => 'Yellowstone has more than 500 active geysers. See what share of all the world\'s geysers that is, according to the National Park Service.',
		),
		'jupiter-has-the-shortest-day-of-any-planet' => array(
			'title'       => 'Which Planet Has the Shortest Day? Jupiter, at 9.9 Hours',
			'description' => 'The largest planet spins the fastest. NASA says Jupiter turns once in about 9.9 hours, the shortest day in the solar system. See the source.',
		),
		'saturns-rings-are-vast-but-only-about-30-feet-thick' => array(
			'title'       => 'How Thick Are Saturn\'s Rings? Thinner Than You\'d Think',
			'description' => 'Saturn\'s rings reach up to 175,000 miles from the planet, yet NASA says the main rings are typically only about 30 feet thick. See the source.',
		),
		'a-pacific-bluefin-tuna-can-weigh-nearly-1000-pounds' => array(
			'title'       => 'How Much Does a Pacific Bluefin Tuna Weigh? Up to 990 lb',
			'description' => 'NOAA Fisheries lists the biggest reported Pacific bluefin tuna at 3 meters (9.8 feet) and 450 kilograms. See the source and the numbers in full.',
		),
		'water-pressure-rises-one-atmosphere-every-33-feet-down' => array(
			'title'       => 'How Much Does Water Pressure Increase With Depth?',
			'description' => 'Water pressure in the ocean rises by one atmosphere for every 33 feet you go down, NOAA says. See the source and what it means for the deep sea.',
		),
		'pluto-is-only-about-half-as-wide-as-the-united-states' => array(
			'title'       => 'How Big Is Pluto? Compared to the US and the Moon',
			'description' => 'Pluto is about 1,400 miles wide. NASA compares that to half the width of the United States, or two-thirds of our Moon. See the source.',
		),
		'skin-is-the-biggest-organ-of-the-human-body' => array(
			'title'       => 'What Is the Largest Organ of the Human Body? (NIH)',
			'description' => 'The US National Institutes of Health names the body\'s biggest organ and the three main layers it is made of. See the answer with its source.',
		),
		'mercury-and-venus-are-the-only-planets-without-moons' => array(
			'title'       => 'Which Planets Have No Moons? Mercury, Venus and Zoozve',
			'description' => 'Mercury and Venus are the only planets with no moons, NASA says. But Venus has a quasi-satellite named Zoozve. See what that is, with the source.',
		),

		/*
		 * 2026-12 pass: the other pages that still get impressions on Google (20+) or Bing (5+).
		 * Titles follow the question people search (Bing and Search Console queries) and name the
		 * source only when the page cites it.
		 */
		'the-great-wall-of-china-is-not-visible-from-the-moon' => array(
			'title'       => 'Can You See the Great Wall of China From the Moon? (NASA)',
			'description' => 'It is one of the best-known space myths. See what NASA says about seeing the Great Wall from the Moon and from Earth orbit, with the source.',
		),
		'every-snowflake-has-six-sides' => array(
			'title'       => 'How Many Sides Does a Snowflake Have? (NOAA)',
			'description' => 'Snowflake arms can branch in endless ways, but one shape never changes. See how NOAA explains why every snowflake has the same number of sides.',
		),
		'all-humans-are-99-9-percent-genetically-identical' => array(
			'title'       => 'What Percent of Human DNA Is Identical? (NIH)',
			'description' => 'All people share 99.9 percent of their genetic makeup. See what the NIH genome institute says the remaining 0.1 percent can tell us, with the source.',
		),
		'all-the-asteroids-together-weigh-less-than-the-moon' => array(
			'title'       => 'How Much Do All the Asteroids Weigh? Less Than the Moon',
			'description' => 'Put every asteroid in the solar system together and they still weigh less than Earth\'s Moon. See NASA\'s statement, with the source.',
		),
		'the-lowest-point-in-north-america-is-in-death-valley' => array(
			'title'       => 'What Is the Lowest Point in North America? (NPS)',
			'description' => 'Badwater Basin in Death Valley sits 282 feet (86 m) below sea level. See what the National Park Service says about North America\'s lowest point.',
		),
		'kelp-can-grow-up-to-18-inches-in-a-single-day' => array(
			'title'       => 'How Fast Does Kelp Grow? Up to 18 Inches a Day (NOAA)',
			'description' => 'In ideal conditions giant kelp can grow up to 18 inches in one day. See what NOAA says about kelp and the underwater forests it forms.',
		),
		'seawater-is-about-3-5-percent-salt' => array(
			'title'       => 'How Salty Is the Ocean, and Where Does the Salt Come From?',
			'description' => 'About 3.5 percent of seawater\'s weight is dissolved salt. See where NOAA says that salt comes from, with a link to the source.',
		),
		'the-curiosity-mars-rover-is-the-size-of-a-small-suv' => array(
			'title'       => 'How Big Is the Curiosity Rover? Size in Feet (NASA)',
			'description' => 'NASA compares Curiosity to a small SUV. See its length, width and height in feet, and what the numbers leave out, with the source.',
		),
		'mauna-loa-is-the-largest-active-volcano-on-earth' => array(
			'title'       => 'What Is the Largest Active Volcano on Earth? (NPS)',
			'description' => 'Measured from the sea floor, Hawaii\'s Mauna Loa rises about 30,000 feet, more than Mount Everest. See what the National Park Service says.',
		),
		'seawater-freezes-at-about-28-4-degrees-fahrenheit' => array(
			'title'       => 'At What Temperature Does Seawater Freeze? (NOAA)',
			'description' => 'Seawater freezes at about 28.4°F, colder than the 32°F of fresh water. See why salt lowers the freezing point, according to NOAA.',
		),
		'jellyfish-have-no-brain-blood-or-heart' => array(
			'title'       => 'Do Jellyfish Have a Brain, Heart or Blood? (NOAA)',
			'description' => 'A jellyfish has no brain, no heart and no blood, and is about 95 percent water. See what NOAA says, with a link to the source.',
		),
		'the-human-body-has-more-than-650-muscles' => array(
			'title'       => 'How Many Muscles Are in the Human Body? (NIH)',
			'description' => 'There are more than 650 muscles in the human body. See the three main types the US National Institutes of Health describes, with the source.',
		),
		'water-takes-about-three-months-to-travel-the-mississippi' => array(
			'title'       => 'How Long Does Water Take to Travel the Mississippi River?',
			'description' => 'Water leaving Lake Itasca takes about three months to reach the Gulf, a trip of about 2,350 miles. See what the National Park Service says.',
		),
		'most-diverse-animal-group' => array(
			'title'       => 'What Is the Most Diverse Group of Animals on Earth?',
			'description' => 'One group has more than a million described species, over half of all known animal species. See which group it is and how its diversity compares.',
		),
		'energy-drinks-can-hold-up-to-328-mg-of-caffeine-per-can' => array(
			'title'       => 'How Much Caffeine Is in an Energy Drink? (FDA Range)',
			'description' => 'The FDA says energy drinks hold 54 to 328 mg of caffeine per 16 ounces. See the range for 12-ounce cans and how it compares, with the source.',
		),
		'saturn-is-less-dense-than-water' => array(
			'title'       => 'Would Saturn Float in Water? Saturn\'s Density (NASA)',
			'description' => 'Saturn is the only planet less dense than water. See how NASA explains the famous bathtub comparison, with a link to the source.',
		),
		'the-parker-solar-probe-travels-at-about-430000-mph' => array(
			'title'       => 'How Fast Is the Parker Solar Probe? 430,000 mph (NASA)',
			'description' => 'At its closest pass by the Sun, NASA\'s Parker Solar Probe moves at about 430,000 miles per hour. See the speed in km/h and the source.',
		),
		'about-97-percent-of-earths-water-is-in-the-ocean' => array(
			'title'       => 'How Much of Earth\'s Water Is in the Ocean? (NOAA)',
			'description' => 'The ocean holds about 97 percent of Earth\'s water. See how little of the rest is fresh water, according to NOAA, with the source.',
		),
		'lightning-is-about-five-times-hotter-than-the-surface-of-the-sun' => array(
			'title'       => 'Is Lightning Hotter Than the Sun? How Hot It Gets',
			'description' => 'Lightning can heat the air to 50,000°F, about five times hotter than the Sun\'s surface. See what the US National Weather Service says.',
		),
		'starfish-are-not-fish-and-have-no-blood' => array(
			'title'       => 'Are Starfish Fish? Why Sea Stars Have No Blood (NOAA)',
			'description' => 'Sea stars have no gills, scales or fins, and seawater does the job of blood in their bodies. See what NOAA says, with the source.',
		),
		'magellan-named-the-pacific-ocean-for-its-calm-water' => array(
			'title'       => 'Who Named the Pacific Ocean, and Why? (NOAA)',
			'description' => 'Ferdinand Magellan named it in 1520. See what "pacific" means and why he chose the name, according to NOAA, with the source.',
		),
		'about-1-3-million-earths-could-fit-inside-the-sun' => array(
			'title'       => 'How Many Earths Can Fit Inside the Sun? (NASA)',
			'description' => 'NASA says it would take about 1.3 million Earths to fill the Sun\'s volume. See the comparison and the source.',
		),
		'more-than-150-asteroids-have-their-own-moons' => array(
			'title'       => 'Do Asteroids Have Moons? How Many We Know (NASA)',
			'description' => 'Yes. NASA says more than 150 asteroids are known to have small companion moons. See the statement, with a link to the source.',
		),
		'about-half-of-earths-oxygen-comes-from-the-ocean' => array(
			'title'       => 'How Much of Earth\'s Oxygen Comes From the Ocean?',
			'description' => 'Scientists estimate about half of Earth\'s oxygen is made in the ocean. See which tiny organisms make most of it, according to NOAA.',
		),
		'a-light-year-is-about-6-trillion-miles' => array(
			'title'       => 'How Far Is a Light-Year in Miles and Kilometers? (NASA)',
			'description' => 'A light-year is the distance light travels in one Earth year. See NASA\'s figure in miles and kilometers, with a link to the source.',
		),
		'bristlecone-pines-are-the-oldest-non-clonal-species-on-earth' => array(
			'title'       => 'What Is the Oldest Tree Species? Bristlecone Pines (NPS)',
			'description' => 'Great Basin bristlecone pines are the oldest non-clonal species on Earth, living for thousands of years. See what the National Park Service says.',
		),
		'the-statue-of-libertys-skin-is-as-thin-as-two-pennies' => array(
			'title'       => 'How Thick Is the Statue of Liberty\'s Copper Skin?',
			'description' => 'The copper is 3/32 of an inch thick, about two pennies, yet weighs 176,000 pounds in all. See what the National Park Service says.',
		),
		'one-day-on-mercury-lasts-two-mercury-years' => array(
			'title'       => 'How Long Is a Day on Mercury? Longer Than Its Year',
			'description' => 'One full day-night cycle on Mercury lasts 176 Earth days, just over two Mercury years. See how NASA explains it, with the source.',
		),
		'the-48-year-history-of-cans-without-openers' => array(
			'title'       => 'When Was the Can Opener Invented? 48 Years After the Can',
			'description' => 'The tin can was patented in 1810, the can opener in 1858. See how people opened cans in the 48 years between, and who patented the can.',
		),
		'most-adults-need-7-to-9-hours-of-sleep-even-older-people' => array(
			'title'       => 'How Much Sleep Do Adults Need, Including Older People?',
			'description' => 'Most adults need 7 to 9 hours of sleep a night, and the NIH says that does not change with age. See the source.',
		),
		'corals-are-animals-not-plants' => array(
			'title'       => 'Is Coral an Animal or a Plant? (NOAA)',
			'description' => 'Coral is an animal. NOAA says most coral structures are made of hundreds to thousands of tiny polyps. See the source.',
		),
		'pronghorn-shed-and-regrow-their-horn-sheaths-every-year' => array(
			'title'       => 'Do Pronghorn Shed Their Horns? How Often (NPS)',
			'description' => 'Pronghorn have true horns but shed the horn sheaths every year, unlike other horned animals. See what the National Park Service says.',
		),
		'richard-buckland-first-dna-exoneration' => array(
			'title'       => 'Who Was the First Person Freed by DNA Evidence?',
			'description' => 'In 1986 Richard Buckland was cleared by DNA even though he had confessed to murder. See how the same test later caught the real killer.',
		),
		'the-human-brain-weighs-about-three-pounds' => array(
			'title'       => 'How Much Does the Human Brain Weigh? (NIH)',
			'description' => 'The human brain weighs about three pounds. See why the US National Institutes of Health calls it the most complex part of the body.',
		),
		'the-blue-whale-is-the-largest-animal-ever-to-live' => array(
			'title'       => 'What Is the Largest Animal Ever? Blue Whale Size (NOAA)',
			'description' => 'Blue whales reach about 110 feet and 330,000 pounds, larger than any animal ever known. See what NOAA Fisheries says, with the source.',
		),
		'mercury-is-the-fastest-planet-in-the-solar-system' => array(
			'title'       => 'What Is the Fastest Planet in the Solar System? (NASA)',
			'description' => 'Mercury circles the Sun every 88 Earth days, faster than any other planet. See what NASA says, with a link to the source.',
		),
		'the-gulf-stream-moves-more-water-than-all-the-worlds-rivers' => array(
			'title'       => 'How Much Water Does the Gulf Stream Carry? (NOAA)',
			'description' => 'NOAA says the Gulf Stream moves more water than all the world\'s rivers combined. See its average speed and the source.',
		),
		'leftovers-keep-for-three-to-four-days-in-the-refrigerator' => array(
			'title'       => 'How Long Do Leftovers Last in the Fridge? (USDA)',
			'description' => 'The USDA says leftovers keep 3 to 4 days in the refrigerator. See how long they last in the freezer, with a link to the source.',
		),
		'brazil-nuts-contain-a-small-amount-of-radium' => array(
			'title'       => 'Are Brazil Nuts Radioactive? What the EPA Says',
			'description' => 'Brazil nuts take up a little radium from the soil. See why the US Environmental Protection Agency says the amount is too small to be a risk.',
		),
		'the-joshua-tree-belongs-to-the-agave-family' => array(
			'title'       => 'What Kind of Plant Is a Joshua Tree? (NPS)',
			'description' => 'The Joshua tree was once called a giant lily. See which plant family DNA research placed it in, according to the National Park Service.',
		),
		'a-day-on-venus-is-longer-than-its-year' => array(
			'title'       => 'Is a Day on Venus Longer Than a Year? (NASA)',
			'description' => 'Venus takes 243 Earth days to spin once but 225 to orbit the Sun. See NASA\'s figures and why Venus spins backward, with the sources.',
		),
		'voyager-1-is-the-farthest-human-made-object-from-earth' => array(
			'title'       => 'What Is the Farthest Human-Made Object From Earth?',
			'description' => 'Launched in 1977, Voyager 1 is the farthest spacecraft from Earth and entered interstellar space in 2012. See what NASA says.',
		),
		'bananas-are-slightly-radioactive' => array(
			'title'       => 'Are Bananas Radioactive? How Much Radiation (EPA)',
			'description' => 'A banana gives about 0.01 millirem of radiation. See why the US EPA says that poses no risk, and where it comes from, with the source.',
		),
		'saturn-has-274-confirmed-moons-more-than-any-other-planet' => array(
			'title'       => 'How Many Moons Does Saturn Have? 274 (NASA)',
			'description' => 'As of March 2025 NASA counted 274 confirmed moons around Saturn, far more than any other planet. See the source.',
		),
		'bleached-coral-is-not-dead-but-it-is-in-danger' => array(
			'title'       => 'Is Bleached Coral Dead? What Coral Bleaching Means',
			'description' => 'A bleached coral is not dead yet. See what NOAA says happens when corals expel their algae, and when bleaching turns deadly.',
		),
		'lightning-to-thunder-every-5-seconds-is-about-a-mile' => array(
			'title'       => 'How Far Away Is Lightning? The 5-Second Rule (NWS)',
			'description' => 'Count the seconds from flash to thunder and divide by 5 to get miles. See how the US National Weather Service explains it.',
		),
		'female-emperor-penguins-kidnap-chicks-after-losing-their-own' => array(
			'title'       => 'Do Emperor Penguins Kidnap Chicks? Why Females Do It',
			'description' => 'A female emperor penguin that loses her chick will often take an unrelated one. See what is known about this behavior, with the source.',
		),
		'about-91-percent-of-ocean-species-have-not-been-described' => array(
			'title'       => 'How Many Ocean Species Are Still Undiscovered?',
			'description' => 'A 2011 study estimated 2.2 million marine species, about 91 percent not yet described. See where the estimate comes from.',
		),
		'frozen-food-stays-safe-to-eat-indefinitely' => array(
			'title'       => 'How Long Is Frozen Food Safe to Eat? (USDA)',
			'description' => 'Food kept at 0°F stays safe indefinitely, the USDA says. See what does change with long freezer storage, with a link to the source.',
		),
		'ancient-chinese-magistrate-uses-blow-flies-to-solve-murder' => array(
			'title'       => 'How Flies Solved a Murder in 1235 China',
			'description' => 'A Chinese magistrate had villagers lay down their sickles, and blow flies picked out the killer\'s. See how this early forensic case worked.',
		),
		'there-is-only-one-global-ocean' => array(
			'title'       => 'How Many Oceans Are There in the World? (NOAA)',
			'description' => 'NOAA says there is only one global ocean, divided into named regions. See how many regions most countries now recognize.',
		),
		'astronauts-on-the-space-station-see-16-sunrises-a-day' => array(
			'title'       => 'How Many Sunrises Do Astronauts See a Day? (NASA)',
			'description' => 'The International Space Station circles Earth about every 90 minutes. See how many sunrises and sunsets its crew passes in 24 hours.',
		),
		'more-than-12-million-immigrants-passed-through-ellis-island' => array(
			'title'       => 'How Many Immigrants Came Through Ellis Island? (NPS)',
			'description' => 'Over 12 million immigrants were processed at Ellis Island from 1892 to 1924. See what the National Park Service says.',
		),
		'a-saguaro-cactus-waits-decades-before-growing-its-first-arm' => array(
			'title'       => 'How Old Is a Saguaro When It Grows Arms? (NPS)',
			'description' => 'A saguaro usually starts growing arms at 60 to 75 years old. See what the National Park Service says, with a link to the source.',
		),
		'the-science-of-fermentation' => array(
			'title'       => 'What Is the Science of Fermentation Called?',
			'description' => 'The study of fermentation has its own name, in fact two of them. See what they are and what they cover.',
		),
		'female-photuris-fireflies-practice-aggressive-mimicry' => array(
			'title'       => 'How Do Female Photuris Fireflies Lure and Eat Males?',
			'description' => 'Female Photuris fireflies copy the light signals of other species to lure males, then eat them. See how this aggressive mimicry works.',
		),
		'hyperion-the-tallest-living-tree' => array(
			'title'       => 'What Is the Tallest Tree in the World? Hyperion\'s Height',
			'description' => 'Hyperion, a coast redwood in California, is the tallest living tree ever reliably measured. See its height in meters and feet.',
		),
		'the-1888-great-salt-lake-whale-hoax' => array(
			'title'       => 'Were There Whales in the Great Salt Lake? The 1888 Hoax',
			'description' => 'In 1888 a story claimed a British scientist put two whales in the Great Salt Lake. See who supposedly did it and why, and what the story claimed.',
		),
	);
}

/**
 * Guide pages whose stored meta title was set once when the page was created. Search Console
 * shows "random fact meaning" at position ~5 with no clicks, so the title now uses those words.
 */
function ffc_seo_page_overrides() {
	return array(
		'what-are-random-facts' => array(
			'title'       => 'Random Fact Meaning: What Is a Random Fact? | FactFusion AI',
			'description' => 'A random fact is a fact picked by chance. See what the term means, how it differs from a verified fact, and five questions to ask of any random fact.',
		),
	);
}

add_filter(
	'factfusion_seo_meta',
	static function ( $meta, $view ) {
		if ( 'article' !== $view || ! class_exists( 'FactFusion_Content' ) ) {
			return $meta;
		}
		$post      = FactFusion_Content::current();
		$overrides = ffc_seo_page_overrides();
		if ( $post && isset( $overrides[ $post->post_name ] ) ) {
			$meta = array_merge( $meta, $overrides[ $post->post_name ] );
		}
		return $meta;
	},
	20,
	2
);

add_filter(
	'factfusion_seo_meta',
	static function ( $meta, $view ) {
		if ( 'fact' !== $view ) {
			return $meta;
		}
		$fact      = FactFusion_Router::current_fact();
		$overrides = ffc_seo_fact_overrides();
		if ( $fact && isset( $overrides[ $fact->slug ] ) ) {
			$meta = array_merge( $meta, $overrides[ $fact->slug ] );
		}
		return $meta;
	},
	20,
	2
);
