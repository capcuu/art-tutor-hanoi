<?php
/**
 * Dry unit check for ath_af_v2_parse_form_data() consent_social handling.
 * Run on the WP host: wp eval-file scripts/test-consent-social-payload.php
 * Or: php -r 'require "wp-load.php"; include "scripts/test-consent-social-payload.php";'
 * Does not submit forms or touch quotas/emails.
 */
if ( ! function_exists( 'ath_af_v2_parse_form_data' ) ) {
	fwrite( STDERR, "ath_af_v2_parse_form_data missing\n" );
	exit( 1 );
}

$cases = array(
	'array_yes' => array( 'consent_social' => array( 'yes' ), 'expect' => 'yes' ),
	'scalar_yes' => array( 'consent_social' => 'yes', 'expect' => 'yes' ),
	'absent' => array( 'expect' => '' ),
	'empty_array' => array( 'consent_social' => array(), 'expect' => '' ),
);

$base = array(
	'email' => 'unit@example.com',
	'name' => 'Unit',
	'description' => 'd',
	'input_radio' => 'No, keep me anonymous',
	'image-upload' => 'https://example.com/x.jpg',
);

$failed = 0;
foreach ( $cases as $name => $case ) {
	$input = $base;
	if ( array_key_exists( 'consent_social', $case ) ) {
		$input['consent_social'] = $case['consent_social'];
	}
	$parsed = ath_af_v2_parse_form_data( $input );
	$got = isset( $parsed['consent_social'] ) ? (string) $parsed['consent_social'] : '';
	$ok = ( $got === $case['expect'] );
	echo ( $ok ? 'PASS' : 'FAIL' ) . " {$name} got=" . var_export( $got, true ) . " expect=" . var_export( $case['expect'], true ) . "\n";
	if ( ! $ok ) {
		$failed++;
	}
	$payload = array( 'consent_social' => $got );
	if ( ! array_key_exists( 'consent_social', $payload ) ) {
		echo "FAIL {$name} payload missing key\n";
		$failed++;
	}
}

exit( $failed ? 1 : 0 );
