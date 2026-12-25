<?php
/** Isolated smoke tests: php tools/test-apple-search-site-health.php */
define( 'ABSPATH', __DIR__ );
define( 'DAY_IN_SECONDS', 86400 );
$admin = false;
$snapshot = array();
function current_user_can( $capability ) { global $admin; return $admin && 'manage_options' === $capability; }
function add_filter( $hook, $callback ) {}
function add_action( $hook, $callback, $priority = 10 ) {}
function get_option( $key, $default ) { global $snapshot; return $snapshot; }
function update_option( $key, $value, $autoload ) { global $snapshot; $snapshot = $value; }
function is_wp_error( $response ) { return false; }
function wp_remote_retrieve_response_code( $response ) { return $response['status']; }
function wp_remote_retrieve_body( $response ) { return $response['body']; }
function wp_safe_remote_get( $url, $args ) {
	global $requests, $responses;
	$requests[] = array( $url, $args );
	return $responses[ $url ];
}
function home_url( $path ) { return 'https://stockmarketloop.com' . $path; }
function esc_url( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
require dirname( __DIR__ ) . '/mu-plugins/sml-apple-search-site-health.php';

function verify( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, "FAIL: $message\n" ); exit( 1 ); }
}

$snapshot = array( 'checked_at' => gmdate( 'c' ), 'results' => array( '/news/' => array( 'status' => 200 ) ) );
verify( ! isset( sml_apple_search_site_health_register( array( 'direct' => array() ) )['direct']['sml_apple_search_local_probe'] ), 'non-admin cannot register the check' );
$result = sml_apple_search_local_probe();
verify( 'recommended' === $result['status'] && false === strpos( $result['description'], '/news/' ), 'non-admin callback reveals no snapshot' );
$admin = true;
verify( isset( sml_apple_search_site_health_register( array( 'direct' => array() ) )['direct']['sml_apple_search_local_probe'] ), 'admin registration' );
$snapshot = array();
verify( 'recommended' === sml_apple_search_local_probe()['status'], 'missing snapshot is not good' );
$snapshot = array( 'checked_at' => gmdate( 'c' ), 'results' => array( '/news/' => array( 'status' => 200, 'canonical' => 'Array' ) ) );
$result = sml_apple_search_local_probe();
verify( 'good' === $result['status'] && false !== strpos( $result['description'], 'HTTP 200' ), 'valid recent 200 snapshot' );
verify( false !== strpos( $result['description'], 'not verified Applebot' ) && false !== strpos( $result['description'], 'unavailable from Apple' ), 'no fabricated crawler or indexing claims' );
verify( false === strpos( $result['description'], 'Array' ), 'invalid canonical header is not displayed' );
$snapshot['results']['/news/']['status'] = 429;
$result = sml_apple_search_local_probe();
verify( 'recommended' === $result['status'] && false !== strpos( $result['description'], 'HTTP 429' ), 'rate-limited probe requires review' );
$snapshot['results']['/news/']['status'] = 0;
verify( 'recommended' === sml_apple_search_local_probe()['status'], 'request failure requires review' );
$snapshot['results']['/news/']['status'] = 200;
$snapshot['checked_at'] = gmdate( 'c', time() - 3 * DAY_IN_SECONDS );
verify( 'recommended' === sml_apple_search_local_probe()['status'], 'stale results require review' );
$snapshot['checked_at'] = gmdate( 'c' );
$snapshot['results'] = array( '//evil.example/' => array( 'status' => 200 ) );
$result = sml_apple_search_local_probe();
verify( 'recommended' === $result['status'] && false === strpos( $result['description'], 'evil.example' ), 'unsafe path is rejected and zero valid entries are not good' );
$snapshot['results'] = array( '/news/' => 'invalid' );
verify( 'recommended' === sml_apple_search_local_probe()['status'], 'malformed entries are not good' );
$snapshot['checked_at'] = array( 'invalid' );
verify( 'recommended' === sml_apple_search_local_probe()['status'], 'malformed timestamp is not good' );
$requests = array();
$responses = array(
	'https://stockmarketloop.com/robots.txt' => array( 'status' => 200, 'body' => "User-agent: *\nDisallow: /wp-admin/\n" ),
	'https://stockmarketloop.com/sitemap_index.xml' => array( 'status' => 200, 'body' => '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></sitemapindex>' ),
);
sml_search_discovery_files_probe();
verify( 2 === count( $requests ) && 0 === $requests[0][1]['redirection'] && 1048576 === $requests[1][1]['limit_response_size'], 'bounded fixed URLs and no redirects' );
verify( 'good' === sml_search_discovery_files_status()['status'], 'nonempty robots and parsed sitemap' );
$admin = false;
verify( 'recommended' === sml_search_discovery_files_status()['status'], 'file probe callback requires admin' );
$admin = true;
$responses['https://stockmarketloop.com/sitemap_index.xml']['body'] = '<sitemapindex>';
sml_search_discovery_files_probe();
verify( 'recommended' === sml_search_discovery_files_status()['status'], 'invalid XML requires review' );
verify( 'unsupported_doctype' === sml_search_discovery_xml_check( '<!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]><urlset>&e;</urlset>' ), 'external entity DTD rejected' );
$responses['https://stockmarketloop.com/robots.txt']['status'] = 429;
sml_search_discovery_files_probe();
verify( 'recommended' === sml_search_discovery_files_status()['status'], 'file probe rate limit requires review' );
$responses['https://stockmarketloop.com/robots.txt'] = array( 'status' => 200, 'body' => str_repeat( 'x', 1048576 ) );
sml_search_discovery_files_probe();
verify( 'size_limit' === $snapshot['results']['robots']['check'], 'oversize response is inconclusive' );
echo "PASS: admin authorization, sample statuses, stale/malformed data, paths, and honest attribution\n";
