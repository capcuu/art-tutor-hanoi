<?php
/**
 * Pricing page — program rows and USD rates.
 *
 * VND is not stored here. Templates compute it from ath_pricing_usd2vnd_rate()
 * (booking VietQR setting, currently 26500).
 */
return array(
	'intro' => array(
		'Clear, simple rates for every way to study at our Hanoi studio.',
		'All prices are in USD. Long-term course packages are valid for 12 months.',
	),
	'faq_url'   => 'faq',
	'faq_label' => 'FAQ',
	'sections'  => array(
		array(
			'id'          => 'trial-art-class',
			'num'         => '01',
			'title'       => 'Trial Art Class',
			'url'         => 'workshops/trial-art-class',
			'description' => 'A 2-hour introductory session — try our teaching style before committing to a full course.',
			'price'       => '$20',
			'book_tab'    => 'adult',
		),
		array(
			'id'          => 'workshops',
			'num'         => '02',
			'title'       => 'Workshops',
			'url'         => 'workshops',
			'description' => 'One-off studio sessions with guided instruction — ideal for trying a new medium or skill.',
			'from_price'  => 'from $40',
			'items'       => array(
				array(
					'title' => 'Zine Making',
					'price' => '$40',
					'url'   => 'workshops/zine-making-workshop',
				),
				array(
					'title' => 'Figure Drawing',
					'price' => '$40',
					'url'   => 'workshops/life-drawing',
				),
				array(
					'title' => 'Silk Painting',
					'price' => '$40',
					'url'   => 'workshops/silk-painting',
				),
			),
			'book_tab'    => 'workshops',
		),
		array(
			'id'          => 'adult-classes',
			'num'         => '03',
			'title'       => 'Adult Classes',
			'url'         => 'courses/',
			'description' => 'Structured fine-art programs — pencil, charcoal, colour, and oil painting for adults.',
			'from_price'  => 'from $115',
			'items'       => array(
				array(
					'title' => '6-session class',
					'price' => '$115',
					'url'   => 'courses/',
				),
				array(
					'title' => '12-session class',
					'price' => '$183',
					'url'   => 'courses/',
				),
			),
			'book_tab'    => 'adult',
		),
		array(
			'id'          => 'kids-classes',
			'num'         => '04',
			'title'       => 'Kids Classes',
			'url'         => 'kids-courses/',
			'description' => 'Creative art programs for children aged 5–12, exploring drawing and painting in a supportive setting.',
			'items'       => array(
				array(
					'title' => 'Trial class',
					'price' => '$15',
					'url'   => 'kids-courses/',
				),
				array(
					'title' => '6-session class',
					'price' => '$115',
					'url'   => 'kids-courses/',
				),
				array(
					'title' => '12-session class',
					'price' => '$183',
					'url'   => 'kids-courses/',
				),
			),
			'book_tab'    => 'kids',
		),
		array(
			'id'          => 'artist-residency',
			'num'         => '05',
			'title'       => 'Artist Residency',
			'url'         => 'workshops/artist-residency',
			'description' => 'Dedicated studio time for independent practice, with optional guidance from our tutors.',
			'from_price'  => 'from $135',
			'items'       => array(
				array(
					'title' => '1 week',
					'price' => '$135',
					'url'   => 'workshops/artist-residency',
				),
				array(
					'title' => '2 weeks',
					'price' => '$250',
					'url'   => 'workshops/artist-residency',
				),
				array(
					'title' => '4 weeks',
					'price' => '$480',
					'url'   => 'workshops/artist-residency',
				),
			),
			'book_tab'    => 'workshops',
		),
		array(
			'id'          => 'home-tutoring',
			'num'         => '06',
			'title'       => 'Home Tutoring',
			'url'         => 'kids-courses/#home-tutoring',
			'description' => 'Private art tutor at home in Hanoi — flexible times, personalised instruction.',
			'price'       => '$28',
			'book_tab'    => 'kids',
		),
	),
);
