<?php
/**
 * Free Art Feedback page — seed data (Gutenberg migration).
 *
 * Synced from live /free-art-feedback/ (Rate My Art Online Free).
 * Free = selected human review (aim 72h) + instant ATH AI.
 * Paid = Express $29 (24h) / Monthly $79 / Coaching $279.
 *
 * PayPal / external URLs are left empty here on purpose: the live
 * page already holds them in WP Admin. This seed is for first
 * import only — editors change content in WP Admin afterwards.
 */

defined( 'ABSPATH' ) || exit;

return array(
	'slug'  => 'free-art-feedback',
	'title' => 'Rate My Art Online Free',

	'banner' => array(
		'url' => 'https://arttutorhanoi.com/wp-content/uploads/2025/07/free-art-feedback-BANNER.png',
		'alt' => 'Art Critique by Real Artists',
	),

	'badges' => array(
		'Critique by real artists',
		'Free AI feedback + human request',
		'Up to 3 submissions per email',
		'Aim: within 72 hours if selected',
	),

	'submit' => array(
		'heading'    => 'Submit your artwork',
		'paragraphs' => array(
			'Free · no registration. Want to rate my art online free? Get instant ATH AI feedback below — or ask for human art critique. Traditional handmade art only (JPG or PNG, max 5MB). Up to 3 free submissions per email/month. For human feedback, selected works aim within 72 hours — free human reviews are selected, not guaranteed. Want a guaranteed human critique? Choose Express ($29) below.',
		),
		// Fluent Forms — "Free Feedback v2" (live form 41, was 10 in old backup).
		'form_id' => 41,
		'note'    => 'Every critique is emailed privately. Selected works may appear in the gallery below.',
	),

	'ai' => array(
		'heading'    => 'Get instant AI art feedback',
		'paragraphs' => array(
			'ATH AI. AI critique — trained by Art Tutor Hanoi artists over 2 years. Learned from hundreds of student artworks and thousands of studio sessions.',
			'Want a human art rater instead of AI? Choose Express ($29) for a guaranteed critique, or request free artist feedback below.',
		),
	),

	'paid_options_heading' => 'Paid options',

	'paid_options' => array(
		array(
			'title'    => 'Express Critique — $29',
			'desc'     => 'One artwork, guaranteed written critique with teacher paint-over.',
			'price'    => '29',
			'offer'    => 'express',
			'paypal_url' => '', // Fill in WP Admin — live PayPal link stays on live site.
		),
		array(
			'title'    => 'Subscribe — $79/month',
			'desc'     => 'Up to 8 artworks a month, each with teacher paint-over. Cancel anytime.',
			'price'    => '79',
			'offer'    => 'monthly',
			'paypal_url' => '',
		),
		array(
			'title'    => 'Artwork Completion Coaching — $279',
			'desc'     => '4–6 weeks of 1:1 coaching to finish one artwork.',
			'price'    => '279',
			'offer'    => 'coaching',
			'paypal_url' => '',
		),
	),

	'gallery' => array(
		'heading'  => 'Examples of past critiques',
		'paragraph' => 'Tap an artwork to read the artist\'s feedback.',
		// Same sheet as old backup — editors can change in WP Admin.
		'sheet_url' => 'https://docs.google.com/spreadsheets/d/1UireQG2H65giyRvK9VwXyohQsx2T2CYmQcbL67u7zcc/edit?gid=0#gid=0',
	),

	'faqs' => array(
		array(
			'q' => 'Where are some good places to get art feedback?',
			'a' => 'Artists look for specific, actionable art feedback — not a score. Here you can rate my art online free: get ATH AI feedback today, then request human art critique from real artists.',
		),
		array(
			'q' => 'What is an art rater?',
			'a' => 'An art rater looks at composition, value, color, and technique and explains what to improve next. Our human art raters are professionally trained artists — not a generic AI score.',
		),
		array(
			'q' => 'Is this AI art feedback or human critique?',
			'a' => 'Both. ATH AI gives instant AI art critique. Human artists review when you choose Express ($29), the Monthly Artist Review ($79/month), Coaching ($279), or request free artist feedback (selected, not guaranteed). AI art critique is trained by Art Tutor Hanoi artists over 2 years.',
		),
		array(
			'q' => 'How long does feedback take?',
			'a' => 'AI feedback is instant. Free human feedback: we review selected submissions and aim to reply within 72 hours when your piece is chosen — we cannot guarantee feedback on every free upload. Express Critique ($29) guarantees a written critique and aims for within 24 hours.',
		),
		array(
			'q' => 'Do you accept digital art or AI-generated images?',
			'a' => 'No. Traditional handmade art only — send a clear photo (JPG or PNG, max 5MB).',
		),
		array(
			'q' => 'What happens after 3 free submissions?',
			'a' => 'Choose Express Critique ($29) for a guaranteed written critique on one artwork per purchase (teacher paint-over and one private follow-up by email), the Monthly Artist Review ($79/month) for up to 8 artworks a month, or Artwork Completion Coaching ($279) for 4–6 weeks of 1:1 guidance to finish one piece from idea to completed artwork — multiple critique/paint-over rounds, technique guidance, and a submission checklist; optional open-call suggestions (acceptance into shows not guaranteed).',
		),
		array(
			'q' => 'How does the Monthly Artist Review plan work?',
			'a' => 'Subscribe for $79 a month and send up to 8 artworks a month. Each one is reviewed by a teacher with a paint-over. The plan renews automatically every month until you cancel. Cancel anytime in your PayPal account. When you submit, use the same email you subscribed with.',
		),
		array(
			'q' => 'Who reviews my art?',
			'a' => 'Artists trained at the Vietnam University of Fine Arts. Meet our teachers.',
		),
		array(
			'q' => 'Is every free submission reviewed by an artist?',
			'a' => 'No. Free human submissions are high volume, so artists select suitable works. Everyone gets instant ATH AI feedback. If you need a guaranteed human written critique, choose Express Critique ($29).',
		),
		array(
			'q' => 'How does AI art critique work?',
			'a' => 'ATH AI is trained by Art Tutor Hanoi artists over 2 years on hundreds of student artworks and thousands of studio sessions.',
		),
	),

	'footer_teacher_label' => 'Meet our teachers',
);
