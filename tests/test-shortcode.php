<?php
/**
 * Tests for the [jpkcom-bs-dark-mode] shortcode. Runs without WordPress.
 *
 * Red against 2.0.12, which printed the markup instead of returning it.
 *
 * @package JPKComBsDarkMode
 */

declare(strict_types=1);

define( 'WPINC', 'wp-includes' );

/** @var array<string, callable> $jpkcom_shortcodes Registered shortcodes. */
$jpkcom_shortcodes = [];

/** @var string $jpkcom_translation What the stubbed translation returns. */
$jpkcom_translation = 'Dark Mode';

function add_action( mixed ...$args ): void {}

function plugin_dir_path( string $file ): string {
	return dirname( $file ) . '/';
}

function add_shortcode( string $tag, callable $callback ): void {
	global $jpkcom_shortcodes;
	$jpkcom_shortcodes[ $tag ] = $callback;
}

function esc_html__( string $text, string $domain = 'default' ): string {
	global $jpkcom_translation;
	return $text === 'Dark Mode' && $domain === 'jpkcom-bs-dark-mode'
		? htmlspecialchars( $jpkcom_translation, ENT_QUOTES )
		: $text;
}

require dirname( __DIR__ ) . '/jpkcom-bs-dark-mode.php';

$pass = 0;
$fail = 0;

function chk( string $label, bool $ok, string $why = '' ): void {
	global $pass, $fail;

	if ( $ok ) {
		$pass++;
		echo "  PASS  {$label}\n";
		return;
	}

	$fail++;
	echo "  FAIL  {$label}" . ( $why === '' ? '' : "\n        why:  {$why}" ) . "\n";
}

/**
 * Run the shortcode the way do_shortcode() does.
 *
 * @return array{0: string, 1: string} Returned markup and printed output.
 */
function run_shortcode(): array {
	global $jpkcom_shortcodes;

	ob_start();
	$returned = $jpkcom_shortcodes['jpkcom-bs-dark-mode']( '', '', 'jpkcom-bs-dark-mode' );

	return [ is_string( $returned ) ? $returned : '', (string) ob_get_clean() ];
}

/**
 * Read id, label target and label text of the switch in some markup.
 *
 * @param string $html Shortcode output.
 * @return array{id: string, for: string, label: string, checked: bool, class: string}
 */
function read_switch( string $html ): array {
	$dom = new DOMDocument();
	@$dom->loadHTML( '<?xml encoding="UTF-8"><body>' . $html . '</body>' );
	$xpath = new DOMXPath( $dom );
	$input = $xpath->query( '//form//input[@type="checkbox"]' )->item( 0 );
	$label = $xpath->query( '//form//label' )->item( 0 );

	return [
		'id'      => $input instanceof DOMElement ? $input->getAttribute( 'id' ) : '',
		'for'     => $label instanceof DOMElement ? $label->getAttribute( 'for' ) : '',
		'label'   => $label instanceof DOMElement ? $label->textContent : '',
		'checked' => $input instanceof DOMElement && $input->hasAttribute( 'checked' ),
		'class'   => $input instanceof DOMElement ? $input->getAttribute( 'class' ) : '',
	];
}

echo "Output\n";

[ $first, $printed ] = run_shortcode();
$switch = read_switch( $first );

chk( 'nothing is printed', $printed === '', 'Printed output lands before the doctype and breaks REST responses and feeds.' );
chk( 'the markup is returned', $switch['class'] === 'form-check-input' );
chk( 'the first switch has the id darkModeSwitch', $switch['id'] === 'darkModeSwitch', 'Sites style this id. Got: ' . $switch['id'] );
chk( 'its label points at it', $switch['for'] === 'darkModeSwitch' );
chk( 'the label reads "Dark Mode"', $switch['label'] === 'Dark Mode' );
chk( 'it is checked before the script runs', $switch['checked'] );

echo "\nSecond instance\n";

$jpkcom_translation = '<b>Nachtmodus</b> & mehr';
[ $second ]         = run_shortcode();
$other              = read_switch( $second );

chk( 'it has an id of its own', $other['id'] !== '' && $other['id'] !== $switch['id'], 'Got: ' . $other['id'] );
chk( 'its label points at it', $other['id'] !== '' && $other['for'] === $other['id'] );
chk( 'the translated label is shown, escaped', $other['label'] === '<b>Nachtmodus</b> & mehr', 'Got: ' . $other['label'] );
chk(
	'it carries the script as well',
	str_contains( $second, '<script>' ),
	'The first rendering may be thrown away (excerpt, meta description), and the script with it.'
);

echo "\nBlock templates run wpautop() over the markup\n";

// wpautop() starts a paragraph at every blank line, inside a script too, and
// turns a remaining line break between inline elements into <br>.
chk( 'no blank line', $first !== '' && preg_match( '/\n\s*\n/', $first ) === 0 );
chk( 'input and label on one line', preg_match( '/<input[^>]*>[ ]*<label/', $first ) === 1 );

echo "\nGerman translation\n";

foreach ( [ 'de_DE', 'de_DE_formal' ] as $locale ) {
	$file = dirname( __DIR__ ) . '/languages/jpkcom-bs-dark-mode-' . $locale . '.l10n.php';
	$data = is_file( $file ) ? include $file : [];

	chk(
		$locale . ' keeps the wording "Dark Mode"',
		( $data['messages']['Dark Mode'] ?? null ) === 'Dark Mode',
		'The label is visible on customer sites and must not change with an update.'
	);
}

printf( "\n  %d passed, %d failed\n", $pass, $fail );

exit( $fail > 0 ? 1 : 0 );
