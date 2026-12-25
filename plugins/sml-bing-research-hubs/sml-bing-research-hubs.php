<?php
/**
 * Plugin Name: SML Bing Research Hubs
 * Description: Server-rendered, source-led research pages for Bing AI opportunity topics.
 * Version: 1.0.1
 * Author: StockMarketLoop
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'SML_BRH_VERSION', '1.0.1' );
define( 'SML_BRH_FILE', __FILE__ );
define( 'SML_BRH_URL', plugin_dir_url( __FILE__ ) );

function sml_brh_forecasts() {
	return array(
		'nvda-2030' => array(
			'symbol' => 'NVDA', 'company' => 'Nvidia', 'cik' => '0001045810',
			'title' => 'Nvidia Stock Price Prediction 2030: NVDA Bear, Base and Bull Scenarios',
			'description' => 'A transparent Nvidia stock forecast for 2030 using current EPS, explicit growth assumptions and terminal valuation ranges instead of a single unsupported target.',
			'focus' => 'nvidia stock price prediction 2030',
			'growth' => array( -0.05, 0.15, 0.25 ), 'pe' => array( 15, 22, 30 ),
			'cases' => array(
				'AI infrastructure spending cools, export limits tighten and competition compresses margins.',
				'Data-center demand remains durable while growth normalizes and margins stay strong.',
				'Accelerated computing expands rapidly across cloud, enterprise and sovereign AI workloads.',
			),
			'catalysts' => array( 'Data-center accelerator demand', 'New architecture adoption', 'Networking and software growth', 'Sovereign and enterprise AI spending' ),
			'risks' => array( 'Export controls', 'Customer concentration', 'Custom silicon competition', 'Valuation compression and margin normalization' ),
			'queries' => array( 'nvidia stock price prediction 2030', 'nvidia stock forecast 2030', 'nvda stock price prediction 2030', 'nvda stock forecast 2030', 'what will nvidia stock be worth in 2030' ),
			'ir' => 'https://investor.nvidia.com/',
		),
		'tsla-2030' => array(
			'symbol' => 'TSLA', 'company' => 'Tesla', 'cik' => '0001318605',
			'title' => 'Tesla Stock Price Prediction 2030: TSLA Bear, Base and Bull Scenarios',
			'description' => 'A Tesla stock forecast for 2030 built from current EPS, explicit growth assumptions and terminal valuation ranges, with the variables investors need to monitor.',
			'focus' => 'tesla stock price prediction 2030',
			'growth' => array( 0.05, 0.35, 0.60 ), 'pe' => array( 30, 60, 100 ),
			'cases' => array(
				'Vehicle margins remain pressured and newer businesses do not offset slower auto growth.',
				'Auto earnings recover while energy storage and software make a larger contribution.',
				'Autonomy, energy and manufacturing scale create sustained high earnings growth.',
			),
			'catalysts' => array( 'Vehicle delivery and margin recovery', 'Energy-storage growth', 'Software and autonomy revenue', 'Manufacturing cost reductions' ),
			'risks' => array( 'Execution and regulatory risk', 'Electric-vehicle competition', 'Price cuts and margin pressure', 'A valuation that requires substantial future growth' ),
			'queries' => array( 'tesla stock price prediction 2030', 'tesla stock forecast 2030', 'tesla stock prediction 2030', 'tesla stock price forecast 2030', 'tsla stock price prediction 2030' ),
			'ir' => 'https://ir.tesla.com/',
		),
		'aapl-2030' => array(
			'symbol' => 'AAPL', 'company' => 'Apple', 'cik' => '0000320193',
			'title' => 'Apple Stock Price Prediction 2030: AAPL Scenario Forecast',
			'description' => 'Apple stock price scenarios for 2030 based on current EPS, earnings growth and terminal valuation assumptions, with catalysts and risks stated plainly.',
			'focus' => 'apple stock price prediction 2030',
			'growth' => array( 0.00, 0.06, 0.12 ), 'pe' => array( 22, 28, 34 ),
			'cases' => array( 'Hardware demand stagnates and valuation moves toward a mature-company range.', 'Services and the installed base support steady earnings growth.', 'New product categories and services lift growth while the premium valuation holds.' ),
			'catalysts' => array( 'Services growth', 'Installed-base monetization', 'Device upgrade cycles', 'Share repurchases and new product categories' ),
			'risks' => array( 'China exposure', 'App-store regulation', 'Hardware-cycle weakness', 'Premium valuation and product concentration' ),
			'queries' => array( 'apple stock price prediction 2030', 'aapl stock forecast 2030' ),
			'ir' => 'https://investor.apple.com/',
		),
		'msft-2030' => array(
			'symbol' => 'MSFT', 'company' => 'Microsoft', 'cik' => '0000789019',
			'title' => 'Microsoft Stock Forecast 2030: MSFT Price Scenarios',
			'description' => 'Microsoft stock price scenarios for 2030 using current EPS, explicit earnings-growth assumptions and terminal P/E ranges.',
			'focus' => 'microsoft stock forecast 2030',
			'growth' => array( 0.04, 0.10, 0.16 ), 'pe' => array( 22, 28, 34 ),
			'cases' => array( 'Cloud growth slows and AI infrastructure spending weighs on margins.', 'Azure and recurring software revenue support durable double-digit earnings growth.', 'AI products expand revenue faster than infrastructure and operating costs.' ),
			'catalysts' => array( 'Azure growth', 'Copilot monetization', 'Recurring enterprise software revenue', 'Operating leverage from AI services' ),
			'risks' => array( 'AI capital intensity', 'Cloud competition', 'Antitrust pressure', 'Execution risk across a broad product portfolio' ),
			'queries' => array( 'microsoft stock forecast 2030', 'microsoft stock price prediction 2030', 'msft stock price prediction 2030' ),
			'ir' => 'https://www.microsoft.com/en-us/Investor',
		),
		'meta-2030' => array(
			'symbol' => 'META', 'company' => 'Meta Platforms', 'cik' => '0001326801',
			'title' => 'Meta Stock Price Prediction 2030: Bear, Base and Bull Cases',
			'description' => 'Meta stock price scenarios for 2030 based on current EPS, advertising growth, AI investment and explicit terminal valuation assumptions.',
			'focus' => 'meta stock price prediction 2030',
			'growth' => array( 0.00, 0.08, 0.15 ), 'pe' => array( 14, 20, 26 ),
			'cases' => array( 'Advertising growth slows while AI and Reality Labs spending remains elevated.', 'Advertising efficiency and messaging monetization support steady earnings growth.', 'AI materially improves engagement and monetization while new platforms gain traction.' ),
			'catalysts' => array( 'Advertising demand', 'AI-driven recommendation gains', 'Messaging monetization', 'Capital-return discipline' ),
			'risks' => array( 'Regulation and litigation', 'High AI capital spending', 'Reality Labs losses', 'Advertising-cycle sensitivity' ),
			'queries' => array( 'meta stock price prediction 2030', 'meta stock forecast 2030' ),
			'ir' => 'https://investor.atmeta.com/',
		),
		'avgo-2030' => array(
			'symbol' => 'AVGO', 'company' => 'Broadcom', 'cik' => '0001730168',
			'title' => 'Broadcom Stock Price Prediction 2030: AVGO Forecast Scenarios',
			'description' => 'Broadcom and AVGO stock scenarios for 2030 using current EPS, earnings-growth ranges and terminal valuation assumptions.',
			'focus' => 'broadcom stock price prediction 2030',
			'growth' => array( 0.02, 0.10, 0.17 ), 'pe' => array( 18, 25, 32 ),
			'cases' => array( 'Semiconductor demand weakens and software integration produces limited leverage.', 'Custom accelerators, networking and infrastructure software support steady growth.', 'AI networking and custom silicon compound rapidly while software margins expand.' ),
			'catalysts' => array( 'Custom AI accelerators', 'Networking demand', 'VMware integration', 'Infrastructure software cash flow' ),
			'risks' => array( 'Customer concentration', 'Integration risk', 'Debt and capital allocation', 'Semiconductor cyclicality' ),
			'queries' => array( 'broadcom stock price prediction 2030', 'avgo stock price prediction 2030' ),
			'ir' => 'https://investors.broadcom.com/',
		),
		'orcl-2030' => array(
			'symbol' => 'ORCL', 'company' => 'Oracle', 'cik' => '0001341439',
			'title' => 'Oracle Stock Price Prediction 2030: ORCL Forecast Scenarios',
			'description' => 'Oracle and ORCL stock scenarios for 2030 based on current EPS, cloud growth and explicit terminal valuation assumptions.',
			'focus' => 'oracle stock price prediction 2030',
			'growth' => array( 0.00, 0.08, 0.14 ), 'pe' => array( 13, 18, 24 ),
			'cases' => array( 'Cloud infrastructure growth slows while capital needs and debt constrain valuation.', 'Database retention and cloud backlog support steady earnings growth.', 'OCI and AI workloads scale faster while operating leverage improves.' ),
			'catalysts' => array( 'OCI growth', 'Cloud backlog conversion', 'Database customer retention', 'AI infrastructure demand' ),
			'risks' => array( 'Capital intensity', 'Cloud competition', 'Debt load', 'Execution on large contracted commitments' ),
			'queries' => array( 'orcl stock forecast 2030', 'oracle stock price prediction 2030' ),
			'ir' => 'https://investor.oracle.com/',
		),
	);
}

function sml_brh_pages() {
	$pages = array(
		'hub' => array( 'path' => 'research', 'title' => 'Stock Market Research and Forecasts', 'description' => 'Transparent stock forecasts, market history, seasonality, watchlists and methodology-led research from StockMarketLoop.', 'focus' => 'stock market research' ),
		'best-stocks-2026' => array( 'path' => 'research/best-stocks-2026', 'title' => 'Best Performing Stocks 2026: A Transparent Research List', 'description' => 'A live, rules-based look at selected large-cap stocks in 2026, including year-to-date performance, valuation and trend context.', 'focus' => 'best performing stocks 2026' ),
		'best-dividend-stocks-2026' => array( 'path' => 'research/best-dividend-stocks-2026', 'title' => 'Best Dividend Stocks 2026: Yield and Quality Research List', 'description' => 'A live dividend-stock research screen for 2026 showing yield, valuation, performance and the risks behind unusually high yields.', 'focus' => 'best dividend stocks 2026' ),
		'seasonality' => array( 'path' => 'research/stock-market-seasonality', 'title' => 'Best and Worst Months for the Stock Market: 30-Year Study', 'description' => 'Monthly S&P 500 seasonality from 1996 through 2025, including average returns and positive-month frequency with a reproducible methodology.', 'focus' => 'best months for stocks historically' ),
		'annual-returns' => array( 'path' => 'research/sp-500-annual-returns-last-30-years', 'title' => 'S&P 500 Annual Returns: Last 30 Years, 1996-2025', 'description' => 'A reproducible table of S&P 500 calendar-year price returns for the last 30 complete years, with best, worst and long-run results.', 'focus' => 's&p 500 annual returns last 30 years' ),
		'market-outlook' => array( 'path' => 'market-outlook', 'title' => 'Stock Market Outlook Today: S&P 500, Nasdaq and Small Caps', 'description' => 'A live market-outlook dashboard using current index ETF prices, support, resistance and cost-position data with clear limitations.', 'focus' => 'today market prediction' ),
		'watch-tomorrow' => array( 'path' => 'stocks-to-watch-tomorrow', 'title' => 'Stocks to Watch Tomorrow: Live Next-Session Research List', 'description' => 'A live, rules-based list of stocks to watch next session, ranked by price gaps, relative volume and recent movement rather than unsupported tips.', 'focus' => 'stocks to watch tomorrow' ),
		'openai-stock' => array( 'path' => 'research/can-you-buy-openai-stock', 'title' => 'Can You Buy OpenAI Stock? IPO Status, Ticker and What to Watch', 'description' => 'OpenAI has filed a confidential draft S-1 but has not announced public trading terms. Here is what investors can and cannot verify today.', 'focus' => 'openai stock price prediction' ),
	);
	foreach ( sml_brh_forecasts() as $key => $cfg ) {
		$slug = strtolower( $cfg['company'] );
		$slug = sanitize_title( $slug . '-stock-forecast-2030' );
		if ( 'nvda-2030' === $key ) { $slug = 'nvidia-stock-forecast-2030'; }
		if ( 'tsla-2030' === $key ) { $slug = 'tesla-stock-forecast-2030'; }
		if ( 'aapl-2030' === $key ) { $slug = 'apple-stock-price-prediction-2030'; }
		if ( 'msft-2030' === $key ) { $slug = 'microsoft-stock-forecast-2030'; }
		if ( 'meta-2030' === $key ) { $slug = 'meta-stock-price-prediction-2030'; }
		if ( 'avgo-2030' === $key ) { $slug = 'broadcom-stock-price-prediction-2030'; }
		if ( 'orcl-2030' === $key ) { $slug = 'oracle-stock-price-prediction-2030'; }
		$pages[ $key ] = array( 'path' => 'research/' . $slug, 'title' => $cfg['title'], 'description' => $cfg['description'], 'focus' => $cfg['focus'] );
	}
	return $pages;
}

function sml_brh_author_id() {
	foreach ( array( 'stockmarketloop-markets-desk', 'smlnews' ) as $slug ) {
		$user = get_user_by( 'slug', $slug );
		if ( $user ) { return (int) $user->ID; }
	}
	$user = get_user_by( 'login', 'stockmarketloop' );
	if ( $user ) { return (int) $user->ID; }
	$current = get_current_user_id();
	return $current > 0 ? $current : 0;
}

function sml_brh_provision_pages() {
	$ids = array();
	foreach ( sml_brh_pages() as $key => $cfg ) {
		$existing = get_page_by_path( $cfg['path'], OBJECT, 'page' );
		$parent = 0;
		if ( false !== strpos( $cfg['path'], '/' ) ) {
			$parent_page = get_page_by_path( dirname( $cfg['path'] ), OBJECT, 'page' );
			$parent = $parent_page ? (int) $parent_page->ID : 0;
		}
		$postarr = array(
			'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $cfg['title'],
			'post_name' => basename( $cfg['path'] ), 'post_parent' => $parent,
			'post_content' => '[sml_bing_research key="' . $key . '"]',
			'post_excerpt' => $cfg['description'], 'post_author' => sml_brh_author_id(),
		);
		if ( $existing ) {
			if ( '1' !== (string) get_post_meta( $existing->ID, '_sml_brh_managed', true ) ) {
				continue;
			}
			$postarr['ID'] = (int) $existing->ID;
		}
		$id = wp_insert_post( wp_slash( $postarr ), true );
		if ( is_wp_error( $id ) ) { continue; }
		update_post_meta( $id, '_sml_brh_managed', '1' );
		update_post_meta( $id, '_sml_brh_key', $key );
		update_post_meta( $id, 'rank_math_title', $cfg['title'] . ' | StockMarketLoop' );
		update_post_meta( $id, 'rank_math_description', $cfg['description'] );
		update_post_meta( $id, 'rank_math_focus_keyword', $cfg['focus'] );
		$ids[ $key ] = (int) $id;
	}
	update_option( 'sml_brh_page_ids', $ids, false );
	update_option( 'sml_brh_version', SML_BRH_VERSION, false );
	flush_rewrite_rules( false );
	return $ids;
}

register_activation_hook( __FILE__, 'sml_brh_provision_pages' );

add_action( 'wp_enqueue_scripts', static function () {
	if ( ! is_singular( 'page' ) || '1' !== (string) get_post_meta( get_queried_object_id(), '_sml_brh_managed', true ) ) { return; }
	wp_enqueue_style( 'sml-bing-research-hubs', SML_BRH_URL . 'assets/research.css', array(), SML_BRH_VERSION );
} );

function sml_brh_current_key() {
	if ( ! is_singular( 'page' ) ) { return ''; }
	return sanitize_key( (string) get_post_meta( get_queried_object_id(), '_sml_brh_key', true ) );
}

add_filter( 'rank_math/frontend/title', static function ( $title ) {
	$key = sml_brh_current_key(); $pages = sml_brh_pages();
	return isset( $pages[ $key ] ) ? $pages[ $key ]['title'] . ' | StockMarketLoop' : $title;
} );
add_filter( 'rank_math/frontend/description', static function ( $description ) {
	$key = sml_brh_current_key(); $pages = sml_brh_pages();
	return isset( $pages[ $key ] ) ? $pages[ $key ]['description'] : $description;
} );
add_filter( 'rank_math/frontend/canonical', static function ( $canonical ) {
	return sml_brh_current_key() ? get_permalink( get_queried_object_id() ) : $canonical;
} );

function sml_brh_internal_get( $route, $params = array(), $ttl = 300 ) {
	$key = 'sml_brh_' . md5( $route . '|' . wp_json_encode( $params ) );
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) { return $cached; }
	$request = new WP_REST_Request( 'GET', $route );
	foreach ( $params as $name => $value ) { $request->set_param( $name, $value ); }
	$response = rest_do_request( $request );
	if ( is_wp_error( $response ) || $response->get_status() >= 400 ) { return array(); }
	$data = $response->get_data();
	if ( is_array( $data ) ) { set_transient( $key, $data, $ttl ); return $data; }
	return array();
}

function sml_brh_snapshot( $symbol ) {
	$quote = sml_brh_internal_get( '/sml/v1/quote', array( 'symbol' => $symbol ), 300 );
	$fund = sml_brh_internal_get( '/sml-massive/v1/market-data/fundamentals', array( 'symbol' => $symbol ), 1800 );
	$company = sml_brh_internal_get( '/sml/v1/company2', array( 'symbol' => $symbol ), DAY_IN_SECONDS );
	$ratios = isset( $fund['datasets']['ratios'][0] ) && is_array( $fund['datasets']['ratios'][0] ) ? $fund['datasets']['ratios'][0] : array();
	return array( 'quote' => $quote, 'ratios' => $ratios, 'company' => $company );
}

function sml_brh_money( $value ) {
	if ( ! is_numeric( $value ) ) { return '—'; }
	return '$' . number_format_i18n( (float) $value, 2 );
}
function sml_brh_pct( $value, $decimals = 1 ) {
	if ( ! is_numeric( $value ) ) { return '—'; }
	return ( (float) $value >= 0 ? '+' : '' ) . number_format_i18n( (float) $value, $decimals ) . '%';
}
function sml_brh_big_number( $value ) {
	if ( ! is_numeric( $value ) ) { return '—'; }
	$value = (float) $value;
	if ( abs( $value ) >= 1e12 ) { return '$' . number_format_i18n( $value / 1e12, 2 ) . 'T'; }
	if ( abs( $value ) >= 1e9 ) { return '$' . number_format_i18n( $value / 1e9, 1 ) . 'B'; }
	if ( abs( $value ) >= 1e6 ) { return '$' . number_format_i18n( $value / 1e6, 1 ) . 'M'; }
	return '$' . number_format_i18n( $value, 0 );
}

function sml_brh_header( $title, $dek, $kicker = 'STOCKMARKETLOOP RESEARCH' ) {
	$post = get_post();
	$updated = $post ? get_the_modified_date( 'F j, Y', $post ) : '';
	$revised = $updated ? 'Editorial page last revised ' . esc_html( $updated ) : 'Editorial revision date unavailable';
	return '<header class="sml-brh-head"><p class="sml-brh-kicker">' . esc_html( $kicker ) . '</p><h1>' . esc_html( $title ) . '</h1><p class="sml-brh-dek">' . esc_html( $dek ) . '</p><p class="sml-brh-byline">' . $revised . ' · StockMarketLoop Markets Desk · Educational research, not individualized investment advice</p></header>';
}

function sml_brh_sources( $items ) {
	$html = '<section class="sml-brh-sources"><h2>Sources and methodology</h2><ul>';
	foreach ( $items as $label => $url ) { $html .= '<li><a href="' . esc_url( $url ) . '" rel="nofollow noopener">' . esc_html( $label ) . '</a></li>'; }
	return $html . '</ul><p>Calculations are StockMarketLoop calculations from the cited observations. Figures can change after publication. Nothing on this page is a recommendation to buy, sell or hold a security.</p></section>';
}

function sml_brh_faq_html( $faqs ) {
	$html = '<section class="sml-brh-faq"><h2>Frequently asked questions</h2>';
	foreach ( $faqs as $question => $answer ) { $html .= '<details><summary>' . esc_html( $question ) . '</summary><p>' . wp_kses_post( $answer ) . '</p></details>'; }
	return $html . '</section>';
}

function sml_brh_forecast_faqs( $cfg, $low, $base, $high ) {
	$name = $cfg['company']; $symbol = $cfg['symbol'];
	return array(
		'What will ' . $name . ' stock be worth in 2030?' => 'This model produces an illustrative range of ' . sml_brh_money( $low ) . ' to ' . sml_brh_money( $high ) . ', with a base scenario of ' . sml_brh_money( $base ) . '. The range changes when the EPS-growth or terminal P/E assumptions change.',
		'Is the ' . $symbol . ' 2030 forecast a guaranteed price target?' => 'No. It is an assumption-driven scenario model, not a guaranteed target, analyst consensus or promise of future performance.',
		'What matters most to the ' . $name . ' forecast?' => 'The two largest mathematical drivers are earnings growth through 2030 and the valuation multiple investors are willing to pay at that time. Company execution, competition, regulation and the economic cycle affect both.',
	);
}

function sml_brh_ratios_snapshot_date( $ratio ) {
	$date = isset( $ratio['date'] ) && is_string( $ratio['date'] ) ? $ratio['date'] : '';
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) { return ''; }
	return $date;
}

function sml_brh_forecast_horizon( $ratio_date ) {
	if ( ! $ratio_date ) { return null; }
	$year = (int) substr( $ratio_date, 0, 4 );
	if ( $year < 2024 || $year >= 2030 || $ratio_date > wp_date( 'Y-m-d' ) ) { return null; }
	return 2030 - $year;
}

function sml_brh_forecast_faqs_unavailable( $cfg ) {
	$symbol = $cfg['symbol'];
	return array(
		'Is the ' . $symbol . ' 2030 forecast a guaranteed price target?' => 'No. It is an assumption-driven scenario model, not a guaranteed target, analyst consensus or promise of future performance.',
		'What matters most to the ' . $cfg['company'] . ' forecast?' => 'The two largest mathematical drivers are earnings growth through 2030 and the valuation multiple investors are willing to pay at that time. Company execution, competition, regulation and the economic cycle affect both.',
	);
}

function sml_brh_render_forecast( $key, $cfg ) {
	$snapshot = sml_brh_snapshot( $cfg['symbol'] );
	$quote = $snapshot['quote']; $ratio = $snapshot['ratios']; $company = $snapshot['company'];
	$price = isset( $quote['current'] ) ? (float) $quote['current'] : ( isset( $ratio['price'] ) ? (float) $ratio['price'] : 0 );
	$eps = isset( $ratio['earnings_per_share'] ) ? (float) $ratio['earnings_per_share'] : 0;
	$ratio_date = sml_brh_ratios_snapshot_date( $ratio );
	$ratio_date_label = $ratio_date ? $ratio_date : 'Unavailable';
	$years = sml_brh_forecast_horizon( $ratio_date );
	$ready = null !== $years && $eps > 0 && $price > 0;
	$labels = array( 'Bear', 'Base', 'Bull' ); $results = array();
	for ( $i = 0; $i < 3; $i++ ) {
		$future_eps = $ready ? $eps * pow( 1 + $cfg['growth'][ $i ], $years ) : 0;
		$future_price = $future_eps * $cfg['pe'][ $i ];
		$cagr = $price > 0 && $future_price > 0 ? ( pow( $future_price / $price, 1 / $years ) - 1 ) * 100 : null;
		$results[] = array( 'eps' => $future_eps, 'price' => $future_price, 'cagr' => $cagr );
	}
	$low = $results[0]['price']; $base = $results[1]['price']; $high = $results[2]['price'];
	$html = '<article class="sml-brh sml-brh-forecast">' . sml_brh_header( $cfg['title'], $cfg['description'], '$' . $cfg['symbol'] . ' · 2030 SCENARIO MODEL' );
	if ( ! $ready ) {
		$html .= '<div class="sml-brh-notice">The scenario is temporarily unavailable because the source EPS, price, or a valid dated ratios snapshot is missing. The methodology and decision variables remain below.</div>';
	} else {
		$html .= '<section class="sml-brh-answer"><h2>Direct answer</h2><p>A defensible 2030 forecast is a range, not one certain number. Using Massive-derived trailing earnings per share of <strong>' . esc_html( sml_brh_money( $eps ) ) . '</strong>, this model produces an illustrative 2030 range of <strong>' . esc_html( sml_brh_money( $low ) ) . ' to ' . esc_html( sml_brh_money( $high ) ) . '</strong>. The base scenario is <strong>' . esc_html( sml_brh_money( $base ) ) . '</strong>. None of the scenarios is probability-weighted.</p></section>';
	}
	$html .= '<section><h2>Current valuation snapshot</h2><div class="sml-brh-metrics">';
	$metrics = array(
		'Current price' => sml_brh_money( $price ), 'Massive-derived trailing EPS' => sml_brh_money( $eps ),
		'Trailing P/E' => isset( $ratio['price_to_earnings'] ) ? number_format_i18n( (float) $ratio['price_to_earnings'], 1 ) . '×' : '—',
		'Market cap' => sml_brh_big_number( $ratio['market_cap'] ?? ( $company['marketCap'] ?? null ) ), 'Massive ratios snapshot date' => $ratio_date_label,
	);
	foreach ( $metrics as $label => $value ) { $html .= '<div><span>' . esc_html( $label ) . '</span><strong>' . esc_html( $value ) . '</strong></div>'; }
	$html .= '</div></section>';
	if ( $ready ) {
	$html .= '<section><h2>2030 valuation scenarios</h2><div class="sml-brh-table-wrap"><table><thead><tr><th>Scenario</th><th>Annual EPS growth</th><th>2030 EPS</th><th>Terminal P/E</th><th>Implied price</th><th>Annualized price change</th></tr></thead><tbody>';
	for ( $i = 0; $i < 3; $i++ ) {
		$html .= '<tr><th>' . esc_html( $labels[ $i ] ) . '</th><td>' . esc_html( sml_brh_pct( 100 * $cfg['growth'][ $i ], 0 ) ) . '</td><td>' . esc_html( sml_brh_money( $results[ $i ]['eps'] ) ) . '</td><td>' . esc_html( number_format_i18n( $cfg['pe'][ $i ], 0 ) ) . '×</td><td><strong>' . esc_html( sml_brh_money( $results[ $i ]['price'] ) ) . '</strong></td><td>' . esc_html( sml_brh_pct( $results[ $i ]['cagr'] ) ) . '</td></tr>';
	}
	$html .= '</tbody></table></div><ol class="sml-brh-cases">';
	for ( $i = 0; $i < 3; $i++ ) { $html .= '<li><strong>' . esc_html( $labels[ $i ] ) . ':</strong> ' . esc_html( $cfg['cases'][ $i ] ) . '</li>'; }
	$html .= '</ol></section>';
	}
	$html .= '<section class="sml-brh-two"><div><h2>What could support the bull case</h2><ul>';
	foreach ( $cfg['catalysts'] as $item ) { $html .= '<li>' . esc_html( $item ) . '</li>'; }
	$html .= '</ul></div><div><h2>What could break the forecast</h2><ul>';
	foreach ( $cfg['risks'] as $item ) { $html .= '<li>' . esc_html( $item ) . '</li>'; }
	$html .= '</ul></div></section>';
	$html .= '<section><h2>How the model works</h2><p>Massive’s ratios snapshot combines trailing-twelve-month earnings with shares outstanding on its price date; this derived EPS may differ from reported basic or diluted EPS. Its snapshot date is not the financial reporting-period end. The quote may have a different observation time.</p><p>The calculation compounds the latest trailing EPS at each stated annual growth rate for ' . ( $ready ? esc_html( $years ) . ' years' : 'the remaining model horizon' ) . ', then multiplies the resulting 2030 EPS by the stated terminal P/E. It does not add dividends. Buybacks, dilution and margin changes matter only to the extent that they change EPS. This makes every assumption inspectable and replaceable.</p><p><code>2030 price = current EPS × (1 + EPS growth)<sup>' . ( $ready ? esc_html( $years ) : 'n' ) . '</sup> × terminal P/E</code></p></section>';
	$html .= sml_brh_faq_html( $ready ? sml_brh_forecast_faqs( $cfg, $low, $base, $high ) : sml_brh_forecast_faqs_unavailable( $cfg ) );
	$html .= sml_brh_sources( array(
		'StockMarketLoop ' . $cfg['symbol'] . ' ticker page' => home_url( '/stocks/' . strtolower( $cfg['symbol'] ) . '/' ),
		$cfg['company'] . ' investor relations' => $cfg['ir'],
		'SEC company filings' => 'https://www.sec.gov/edgar/browse/?CIK=' . ltrim( $cfg['cik'], '0' ) . '&owner=exclude',
		'Massive ratios calculation methodology' => 'https://massive.com/knowledge-base/article/how-does-massive-calculate-return-on-equity-and-its-other-ratios',
	) );
	return $html . '</article>';
}

function sml_brh_scanner_rows() {
	$data = sml_brh_internal_get( '/sml-scanner/v1/live', array(), 300 );
	return ! empty( $data['rows'] ) && is_array( $data['rows'] ) ? $data['rows'] : array();
}

function sml_brh_render_best_stocks() {
	$symbols = array_flip( array( 'NVDA', 'MSFT', 'AAPL', 'META', 'AVGO', 'ORCL', 'TSLA', 'AMZN', 'GOOGL', 'JPM' ) );
	$rows = array_values( array_filter( sml_brh_scanner_rows(), static function ( $row ) use ( $symbols ) { return ! empty( $row['sym'] ) && isset( $symbols[ $row['sym'] ] ); } ) );
	usort( $rows, static function ( $a, $b ) { return (float) ( $b['ytdPct'] ?? -999 ) <=> (float) ( $a['ytdPct'] ?? -999 ); } );
	$html = '<article class="sml-brh">' . sml_brh_header( 'Best Performing Stocks 2026: A Transparent Research List', 'A live performance and valuation comparison across a defined large-cap research universe. It is a screen, not a list of guaranteed winners.', '2026 LARGE-CAP RESEARCH SCREEN' );
	$html .= '<section class="sml-brh-answer"><h2>Direct answer</h2><p>This page ranks a disclosed ten-stock research universe by year-to-date price performance. It does not claim to rank every listed stock, and past performance is not a forecast. The value is the transparent comparison: performance, recent trend, relative volume, earnings and valuation appear together.</p></section>';
	$html .= '<section><h2>2026 performance table</h2><div class="sml-brh-table-wrap"><table><thead><tr><th>Rank</th><th>Company</th><th>Price</th><th>2026 YTD</th><th>20 sessions</th><th>Relative volume</th><th>Trailing P/E</th></tr></thead><tbody>';
	foreach ( $rows as $i => $row ) {
		$symbol = strtoupper( $row['sym'] );
		$html .= '<tr><td>' . esc_html( $i + 1 ) . '</td><th><a href="' . esc_url( home_url( '/stocks/' . strtolower( $symbol ) . '/' ) ) . '">$' . esc_html( $symbol ) . '</a><small>' . esc_html( $row['name'] ?? '' ) . '</small></th><td>' . esc_html( sml_brh_money( $row['last'] ?? null ) ) . '</td><td>' . esc_html( sml_brh_pct( $row['ytdPct'] ?? null ) ) . '</td><td>' . esc_html( sml_brh_pct( $row['chg20dPct'] ?? null ) ) . '</td><td>' . esc_html( is_numeric( $row['relV'] ?? null ) ? number_format_i18n( $row['relV'], 2 ) . '×' : '—' ) . '</td><td>' . esc_html( is_numeric( $row['peTtm'] ?? null ) ? number_format_i18n( $row['peTtm'], 1 ) . '×' : '—' ) . '</td></tr>';
	}
	if ( ! $rows ) { $html .= '<tr><td colspan="7">The live comparison feed is temporarily unavailable.</td></tr>'; }
	$html .= '</tbody></table></div></section>';
	$html .= '<section><h2>How to use this list</h2><div class="sml-brh-two"><div><h3>Evidence to favor</h3><ul><li>Positive earnings backed by filed statements</li><li>Growth that persists beyond one quarter</li><li>Valuation supported by cash generation</li><li>Price strength confirmed by liquidity</li></ul></div><div><h3>Reasons to slow down</h3><ul><li>Performance driven by multiple expansion alone</li><li>Falling estimates or weakening margins</li><li>Unusually high valuation versus growth</li><li>One-day movement presented as a durable trend</li></ul></div></div></section>';
	$html .= sml_brh_faq_html( array(
		'What are the best performing stocks in 2026?' => 'The answer depends on the eligible universe and measurement date. This table gives the current ranking for ten disclosed large-cap companies and updates from the live market feed.',
		'Are these the most profitable stocks of 2026?' => 'Not necessarily. Price performance and corporate profitability are different measures. Use the EPS and valuation context, then verify revenue, margins and cash flow in company filings.',
		'Is the top stock automatically the best stock to buy?' => 'No. A high year-to-date return can increase valuation and downside risk. The ranking is a research starting point, not a buy list.',
	) );
	$html .= sml_brh_sources( array( 'StockMarketLoop live scanner methodology and market feed' => home_url( '/live-market-scanner/' ), 'SEC EDGAR company filings' => 'https://www.sec.gov/edgar/search/' ) );
	return $html . '</article>';
}

function sml_brh_render_dividends() {
	$rows = array_values( array_filter( sml_brh_scanner_rows(), static function ( $row ) {
		return ! empty( $row['full'] ) && (float) ( $row['divYield'] ?? 0 ) > 0 && (float) ( $row['mcap'] ?? 0 ) >= 10000000000 && (float) ( $row['eps'] ?? 0 ) > 0;
	} ) );
	usort( $rows, static function ( $a, $b ) { return (float) $b['divYield'] <=> (float) $a['divYield']; } );
	$rows = array_slice( $rows, 0, 15 );
	$html = '<article class="sml-brh">' . sml_brh_header( 'Best Dividend Stocks 2026: Yield and Quality Research List', 'A live screen of profitable large-cap dividend payers, ordered by indicated yield and paired with valuation and performance context.', '2026 DIVIDEND RESEARCH SCREEN' );
	$html .= '<section class="sml-brh-answer"><h2>Direct answer</h2><p>The highest yield is not automatically the best dividend. This screen requires positive EPS and at least a $10 billion market capitalization, then orders the qualifying live-scanner universe by indicated yield. Investors should still verify payout coverage, free cash flow, debt and the latest dividend declaration.</p></section>';
	$html .= '<section><h2>Dividend stock screen</h2><div class="sml-brh-table-wrap"><table><thead><tr><th>Company</th><th>Indicated yield</th><th>Price</th><th>Trailing P/E</th><th>2026 YTD</th><th>20 sessions</th></tr></thead><tbody>';
	foreach ( $rows as $row ) {
		$symbol = strtoupper( $row['sym'] );
		$html .= '<tr><th><a href="' . esc_url( home_url( '/stocks/' . strtolower( $symbol ) . '/' ) ) . '">$' . esc_html( $symbol ) . '</a><small>' . esc_html( $row['name'] ?? '' ) . '</small></th><td><strong>' . esc_html( number_format_i18n( (float) $row['divYield'], 2 ) ) . '%</strong></td><td>' . esc_html( sml_brh_money( $row['last'] ?? null ) ) . '</td><td>' . esc_html( is_numeric( $row['peTtm'] ?? null ) ? number_format_i18n( $row['peTtm'], 1 ) . '×' : '—' ) . '</td><td>' . esc_html( sml_brh_pct( $row['ytdPct'] ?? null ) ) . '</td><td>' . esc_html( sml_brh_pct( $row['chg20dPct'] ?? null ) ) . '</td></tr>';
	}
	if ( ! $rows ) { $html .= '<tr><td colspan="6">The live dividend screen is temporarily unavailable.</td></tr>'; }
	$html .= '</tbody></table></div></section>';
	$html .= '<section><h2>Dividend quality checklist</h2><ul><li>Confirm the dividend through the company investor-relations site.</li><li>Compare annual dividends with free cash flow, not EPS alone.</li><li>Check debt maturities and refinancing costs.</li><li>Investigate a yield that rises because the share price collapsed.</li><li>Separate regular dividends from one-time special distributions.</li></ul></section>';
	$html .= sml_brh_faq_html( array(
		'What are the best dividend stocks for 2026?' => 'There is no universal best stock. The table identifies profitable large-cap dividend candidates in the current scanner universe, while the quality checklist identifies the follow-up work each candidate requires.',
		'Does a higher dividend yield mean a safer investment?' => 'No. A very high yield can signal that the market expects a dividend cut or business deterioration.',
		'Are dividends guaranteed?' => 'No. A board of directors can reduce, suspend or eliminate a dividend. Verify every declaration with the company.',
	) );
	$html .= sml_brh_sources( array( 'StockMarketLoop live scanner and market feed' => home_url( '/live-market-scanner/' ), 'SEC EDGAR company filings' => 'https://www.sec.gov/edgar/search/' ) );
	return $html . '</article>';
}

function sml_brh_annual_returns() {
	return array(
		1996=>20.26,1997=>31.01,1998=>26.67,1999=>19.53,2000=>-10.14,2001=>-13.04,2002=>-23.37,2003=>26.38,2004=>8.99,2005=>3.00,
		2006=>13.62,2007=>3.53,2008=>-38.49,2009=>23.45,2010=>12.78,2011=>0.00,2012=>13.41,2013=>29.60,2014=>11.39,2015=>-0.73,
		2016=>9.54,2017=>19.42,2018=>-6.24,2019=>28.88,2020=>16.26,2021=>26.89,2022=>-19.44,2023=>24.23,2024=>23.31,2025=>16.39,
	);
}

function sml_brh_monthly_seasonality() {
	return array(
		array('January',0.42,1.59,56.7),array('February',-0.26,0.59,53.3),array('March',1.10,1.11,63.3),array('April',1.75,1.34,73.3),
		array('May',0.70,1.16,70.0),array('June',0.42,0.48,66.7),array('July',1.30,1.62,63.3),array('August',-0.50,0.49,56.7),
		array('September',-0.67,0.69,53.3),array('October',1.61,2.22,63.3),array('November',2.49,2.81,80.0),array('December',0.87,0.98,66.7),
	);
}

function sml_brh_history_source_url() {
	return 'https://query1.finance.yahoo.com/v8/finance/chart/%5EGSPC?period1=817776000&period2=1767225600&interval=1d&events=history';
}

function sml_brh_render_annual_returns() {
	$returns = sml_brh_annual_returns();
	$html = '<article class="sml-brh">' . sml_brh_header( 'S&P 500 Annual Returns: Last 30 Years, 1996-2025', 'Calendar-year S&P 500 price returns calculated from the final daily close of each year. Dividends are excluded.', 'MARKET HISTORY · REPRODUCIBLE DATASET' );
	$html .= '<section class="sml-brh-answer"><h2>Thirty-year result</h2><p>From the end of 1995 through the end of 2025, the S&P 500 price index compounded at approximately <strong>8.36% annually</strong>, excluding dividends. The arithmetic average calendar-year return was <strong>9.90%</strong>. There were 22 positive years, seven negative years and one essentially flat year.</p></section>';
	$html .= '<section><div class="sml-brh-metrics"><div><span>Best year</span><strong>1997 · +31.01%</strong></div><div><span>Worst year</span><strong>2008 · -38.49%</strong></div><div><span>Positive years</span><strong>22 of 30</strong></div><div><span>Price-return CAGR</span><strong>8.36%</strong></div></div></section>';
	$html .= '<section><h2>Annual price returns</h2><div class="sml-brh-table-wrap"><table><thead><tr><th>Year</th><th>Return</th><th>Year</th><th>Return</th><th>Year</th><th>Return</th></tr></thead><tbody>';
	$years = array_keys( $returns );
	for ( $i = 0; $i < 10; $i++ ) {
		$html .= '<tr>';
		foreach ( array( $i, $i + 10, $i + 20 ) as $index ) {
			$year = $years[ $index ]; $value = $returns[ $year ];
			$html .= '<th>' . esc_html( $year ) . '</th><td class="' . ( $value >= 0 ? 'is-up' : 'is-down' ) . '">' . esc_html( sml_brh_pct( $value, 2 ) ) . '</td>';
		}
		$html .= '</tr>';
	}
	$html .= '</tbody></table></div></section><section><h2>Calculation notes</h2><p>For each year, StockMarketLoop divided the final available S&P 500 close by the final close of the prior year and subtracted one. The calculation measures index price change only. It excludes dividends, taxes, fees and the effect of investing throughout the year.</p><p>The 30-year CAGR uses the December 29, 1995 close of 615.93 and the December 31, 2025 close of 6,845.50.</p></section>';
	$html .= sml_brh_faq_html( array(
		'What is the S&P 500 average annual return over the last 30 years?' => 'For 1996 through 2025, the arithmetic average calendar-year price return was 9.90%, while the compounded annual price return was approximately 8.36%. Dividends are excluded.',
		'What was the best S&P 500 year in this table?' => '1997 was the strongest calendar year in this 30-year sample at +31.01%.',
		'Does the table include dividends?' => 'No. It uses the S&P 500 price index. A total-return index that reinvests dividends would produce higher long-run results.',
	) );
	$html .= sml_brh_sources( array( 'Yahoo Finance chart data for the S&P 500 (^GSPC)' => sml_brh_history_source_url(), 'S&P Dow Jones Indices index information' => 'https://www.spglobal.com/spdji/en/indices/equity/sp-500/' ) );
	return $html . '</article>';
}

function sml_brh_render_seasonality() {
	$rows = sml_brh_monthly_seasonality();
	$html = '<article class="sml-brh">' . sml_brh_header( 'Best and Worst Months for the Stock Market: 30-Year Study', 'S&P 500 monthly price-return seasonality from January 1996 through December 2025. Seasonality describes history; it does not predict the next month.', 'MARKET SEASONALITY · 360 MONTHS' );
	$html .= '<section class="sml-brh-answer"><h2>Direct answer</h2><p>In this 30-year sample, <strong>November</strong> had the highest average monthly price return at <strong>+2.49%</strong> and finished positive 80.0% of the time. <strong>September</strong> had the lowest average at <strong>-0.67%</strong>. April and October were also historically strong, but no month was consistently positive.</p></section>';
	$html .= '<section><h2>Monthly S&P 500 seasonality</h2><div class="sml-brh-table-wrap"><table><thead><tr><th>Month</th><th>Average return</th><th>Median return</th><th>Positive months</th><th>Sample</th></tr></thead><tbody>';
	foreach ( $rows as $row ) {
		$html .= '<tr><th>' . esc_html( $row[0] ) . '</th><td class="' . ( $row[1] >= 0 ? 'is-up' : 'is-down' ) . '">' . esc_html( sml_brh_pct( $row[1], 2 ) ) . '</td><td>' . esc_html( sml_brh_pct( $row[2], 2 ) ) . '</td><td>' . esc_html( number_format_i18n( $row[3], 1 ) ) . '%</td><td>30 years</td></tr>';
	}
	$html .= '</tbody></table></div></section><section><h2>How to interpret the pattern</h2><p>Monthly seasonality is a weak prior, not a trading signal. A positive average can be driven by a handful of large years, which is why the table also shows the median and positive-month frequency. Current earnings, valuation, rates, liquidity and unexpected events can dominate the calendar pattern.</p><p>Returns were calculated from one month-end S&P 500 close to the next for 360 months. Dividends, taxes and transaction costs are excluded.</p></section>';
	$html .= sml_brh_faq_html( array(
		'What are the best months for stocks historically?' => 'In the 1996-2025 S&P 500 price-return sample, November had the highest average return, followed by April and October.',
		'What is historically the worst month for the stock market?' => 'September had the lowest average monthly return in this sample at -0.67%. February and August were also negative on average.',
		'What is the best month to buy stocks?' => 'The data cannot identify a universally best purchase month. Entry price, valuation, time horizon and risk matter more than the calendar alone.',
	) );
	$html .= sml_brh_sources( array( 'Yahoo Finance chart data for the S&P 500 (^GSPC)' => sml_brh_history_source_url(), 'Related StockMarketLoop 30-year annual-return table' => home_url( '/research/sp-500-annual-returns-last-30-years/' ) ) );
	return $html . '</article>';
}

function sml_brh_render_market_outlook() {
	$symbols = array( 'SPY' => 'S&P 500', 'QQQ' => 'Nasdaq-100', 'IWM' => 'Russell 2000', 'DIA' => 'Dow Jones' );
	$data = array(); $positive = 0; $above_cost = 0;
	foreach ( $symbols as $symbol => $name ) {
		$quote = sml_brh_internal_get( '/sml/v1/quote', array( 'symbol' => $symbol ), 300 );
		$position = sml_brh_internal_get( '/sml/v1/market-position', array( 'symbol' => $symbol ), 300 );
		$current = (float) ( $quote['current'] ?? ( $position['current'] ?? 0 ) );
		$change = (float) ( $quote['percentChange'] ?? 0 ); $avg = (float) ( $position['avgCost'] ?? 0 );
		if ( $change > 0 ) { $positive++; } if ( $avg > 0 && $current > $avg ) { $above_cost++; }
		$state = $avg > 0 && $current >= $avg ? 'Above 90-day average cost' : 'Below 90-day average cost';
		$data[] = compact( 'symbol', 'name', 'current', 'change', 'avg', 'state', 'position' );
	}
	$regime = $positive >= 3 && $above_cost >= 3 ? 'constructive' : ( $positive <= 1 && $above_cost <= 1 ? 'defensive' : 'mixed' );
	$html = '<article class="sml-brh">' . sml_brh_header( 'Stock Market Outlook Today: S&P 500, Nasdaq and Small Caps', 'A live, rules-based market reading using price breadth and StockMarketLoop cost-position levels. It is conditional analysis, not a promise about the next move.', 'LIVE MARKET OUTLOOK · ' . strtoupper( $regime ) );
	$html .= '<section class="sml-brh-answer"><h2>Current reading</h2><p>The four-index dashboard is currently <strong>' . esc_html( $regime ) . '</strong>: ' . esc_html( $positive ) . ' of four index ETFs are positive on the session and ' . esc_html( $above_cost ) . ' trade above their 90-day average-cost estimate. Breadth should be confirmed over multiple sessions before treating it as a durable trend.</p></section>';
	$html .= '<section><h2>Index dashboard</h2><div class="sml-brh-table-wrap"><table><thead><tr><th>Index proxy</th><th>Price</th><th>Session</th><th>Average cost</th><th>Support</th><th>Resistance</th><th>Position</th></tr></thead><tbody>';
	foreach ( $data as $row ) {
		$p = $row['position'];
		$html .= '<tr><th><a href="' . esc_url( home_url( '/stocks/' . strtolower( $row['symbol'] ) . '/' ) ) . '">$' . esc_html( $row['symbol'] ) . '</a><small>' . esc_html( $row['name'] ) . '</small></th><td>' . esc_html( sml_brh_money( $row['current'] ) ) . '</td><td class="' . ( $row['change'] >= 0 ? 'is-up' : 'is-down' ) . '">' . esc_html( sml_brh_pct( $row['change'], 2 ) ) . '</td><td>' . esc_html( sml_brh_money( $row['avg'] ) ) . '</td><td>' . esc_html( sml_brh_money( $p['support'] ?? null ) ) . '</td><td>' . esc_html( sml_brh_money( $p['resistance'] ?? null ) ) . '</td><td>' . esc_html( $row['state'] ) . '</td></tr>';
	}
	$html .= '</tbody></table></div></section><section><h2>Three scenarios for the next one to two months</h2><div class="sml-brh-three"><div><h3>Bullish continuation</h3><p>Breadth expands, index ETFs reclaim average-cost levels and resistance becomes support.</p></div><div><h3>Range and repair</h3><p>Prices hold above support while leadership rotates and participation improves unevenly.</p></div><div><h3>Bearish continuation</h3><p>Support breaks across several indexes while rallies fail below average cost and resistance.</p></div></div></section>';
	$html .= sml_brh_faq_html( array(
		'What is today’s stock market prediction?' => 'StockMarketLoop does not present one certain prediction. The live dashboard classifies current breadth and positioning, then states the conditions for bullish, neutral and bearish paths.',
		'What is the current S&P 500 outlook?' => 'Use the SPY row for current price, session change, support, resistance and average-cost position. A durable outlook requires confirmation across more than one session.',
		'Can this dashboard predict a stock market crash?' => 'No. It can identify weakening breadth and broken levels, but crashes are rare events and cannot be forecast reliably from one indicator.',
	) );
	$html .= sml_brh_sources( array( 'StockMarketLoop Markets hub' => home_url( '/markets/' ), 'StockMarketLoop methodology and calculation notes' => home_url( '/market-research/' ) ) );
	return $html . '</article>';
}

function sml_brh_watch_score( $row ) {
	return abs( (float) ( $row['gapPct'] ?? 0 ) ) * 2 + abs( (float) ( $row['chgPct'] ?? 0 ) ) + max( 0, (float) ( $row['relV'] ?? 0 ) - 1 ) * 5 + abs( (float) ( $row['chg20dPct'] ?? 0 ) ) * 0.25;
}

function sml_brh_render_watchlist() {
	$rows = array_values( array_filter( sml_brh_scanner_rows(), static function ( $row ) { return ! empty( $row['full'] ) && (float) ( $row['mcap'] ?? 0 ) >= 100000000 && ! empty( $row['sym'] ); } ) );
	usort( $rows, static function ( $a, $b ) { return sml_brh_watch_score( $b ) <=> sml_brh_watch_score( $a ); } );
	$rows = array_slice( $rows, 0, 15 );
	$html = '<article class="sml-brh">' . sml_brh_header( 'Stocks to Watch Tomorrow: ' . wp_date( 'F j, Y' ), 'A live next-session attention list ranked by gap size, session movement, relative volume and 20-session movement. Candidates are not trade recommendations.', 'NEXT-SESSION WATCHLIST · LIVE SCREEN' );
	$html .= '<section class="sml-brh-answer"><h2>Direct answer</h2><p>The names below have the strongest combined attention score in the current scanner. The score rewards large gaps, unusual relative volume and meaningful recent movement. It identifies where price discovery may remain active next session; it does not predict direction.</p></section>';
	$html .= '<section><h2>Next-session watchlist</h2><div class="sml-brh-table-wrap"><table><thead><tr><th>Rank</th><th>Stock</th><th>Last</th><th>Gap</th><th>Session</th><th>Relative volume</th><th>20 sessions</th><th>YTD</th></tr></thead><tbody>';
	foreach ( $rows as $i => $row ) {
		$symbol = strtoupper( $row['sym'] );
		$html .= '<tr><td>' . esc_html( $i + 1 ) . '</td><th><a href="' . esc_url( home_url( '/stocks/' . strtolower( $symbol ) . '/' ) ) . '">$' . esc_html( $symbol ) . '</a><small>' . esc_html( $row['name'] ?? '' ) . '</small></th><td>' . esc_html( sml_brh_money( $row['last'] ?? null ) ) . '</td><td>' . esc_html( sml_brh_pct( $row['gapPct'] ?? null ) ) . '</td><td>' . esc_html( sml_brh_pct( $row['chgPct'] ?? null ) ) . '</td><td>' . esc_html( is_numeric( $row['relV'] ?? null ) ? number_format_i18n( $row['relV'], 2 ) . '×' : '—' ) . '</td><td>' . esc_html( sml_brh_pct( $row['chg20dPct'] ?? null ) ) . '</td><td>' . esc_html( sml_brh_pct( $row['ytdPct'] ?? null ) ) . '</td></tr>';
	}
	if ( ! $rows ) { $html .= '<tr><td colspan="8">The live scanner is temporarily unavailable.</td></tr>'; }
	$html .= '</tbody></table></div></section><section><h2>How the attention score works</h2><p><code>|gap %| × 2 + |session %| + max(relative volume − 1, 0) × 5 + |20-session %| × 0.25</code></p><p>The formula deliberately uses absolute movement because a watchlist should surface both upside and downside volatility. Before acting, check the catalyst, liquidity, nearby levels and whether the move occurred during regular or extended hours.</p></section>';
	$html .= sml_brh_faq_html( array(
		'What stocks should I watch tomorrow?' => 'The live table ranks the current scanner universe by a disclosed attention formula. It is designed to find active price discovery, not to label every candidate bullish.',
		'Is this a buy list?' => 'No. A large gap or high relative volume can precede continuation, reversal or disorderly trading.',
		'When does the watchlist update?' => 'The underlying scanner is cached briefly and the page updates as fresh scanner observations become available.',
	) );
	$html .= sml_brh_sources( array( 'StockMarketLoop live market scanner' => home_url( '/live-market-scanner/' ), 'StockMarketLoop Markets hub' => home_url( '/markets/' ) ) );
	return $html . '</article>';
}

function sml_brh_render_openai() {
	$html = '<article class="sml-brh">' . sml_brh_header( 'Can You Buy OpenAI Stock? IPO Status, Ticker and What to Watch', 'OpenAI has submitted a confidential draft S-1, but it has not announced a public ticker, IPO price or first trading date.', 'OPENAI IPO STATUS · VERIFIED SOURCES' );
	$html .= '<section class="sml-brh-answer"><h2>Direct answer</h2><p><strong>OpenAI stock is not yet trading on a public exchange.</strong> OpenAI announced on June 8, 2026 that it had confidentially submitted a draft S-1, while also saying it had not decided when to go public. Until a public registration statement, ticker, price range and exchange are announced, there is no verified public OpenAI share price to forecast.</p></section>';
	$html .= '<section><h2>What is confirmed</h2><div class="sml-brh-metrics"><div><span>Public ticker</span><strong>Not announced</strong></div><div><span>IPO price</span><strong>Not announced</strong></div><div><span>Exchange</span><strong>Not announced</strong></div><div><span>Draft filing</span><strong>Confidential S-1 submitted</strong></div></div></section>';
	$html .= '<section><h2>What investors should monitor</h2><ol><li>A publicly filed S-1 registration statement on SEC EDGAR.</li><li>The proposed exchange and ticker symbol.</li><li>The preliminary price range and fully diluted share count.</li><li>Revenue, operating loss, cash flow and infrastructure commitments disclosed in the filing.</li><li>Lockups, governance rights and the relationship between OpenAI Group PBC and the controlling Foundation.</li></ol></section>';
	$html .= '<section><h2>Why there is no responsible 2030 price prediction yet</h2><p>A stock-price model needs a share count, public financial statements and a starting market price. None of those public-market inputs has been finalized. Private-company valuation headlines are not interchangeable with a publicly traded share price.</p></section>';
	$html .= sml_brh_faq_html( array(
		'Can I buy OpenAI stock today?' => 'Not on a public stock exchange. Access to private-company interests can be restricted, illiquid and available only to eligible investors; it is not the same as buying a listed share.',
		'What is the OpenAI stock ticker?' => 'OpenAI has not announced a public ticker symbol.',
		'What is the OpenAI stock price prediction?' => 'There is no defensible public-share prediction before an IPO price, share count and public financial statements are available.',
	) );
	$html .= sml_brh_sources( array( 'OpenAI: confidential submission of draft S-1' => 'https://openai.com/index/openai-submits-confidential-s-1/', 'OpenAI corporate structure' => 'https://openai.com/our-structure/', 'SEC EDGAR company search' => 'https://www.sec.gov/edgar/search/' ) );
	return $html . '</article>';
}

function sml_brh_render_hub() {
	$pages = sml_brh_pages();
	$groups = array(
		'Long-term stock scenarios' => array( 'nvda-2030','tsla-2030','aapl-2030','msft-2030','meta-2030','avgo-2030','orcl-2030','openai-stock' ),
		'Market data and history' => array( 'annual-returns','seasonality','market-outlook' ),
		'Live research lists' => array( 'best-stocks-2026','best-dividend-stocks-2026','watch-tomorrow' ),
	);
	$html = '<article class="sml-brh">' . sml_brh_header( 'Stock Market Research and Forecasts', 'Transparent scenario models, reproducible market-history tables and live research screens. Every page states its assumptions, sources and limits.', 'STOCKMARKETLOOP · RESEARCH DIRECTORY' );
	$html .= '<section class="sml-brh-answer"><h2>Research built to be checked</h2><p>StockMarketLoop separates observations, calculations and scenarios. Forecast pages expose the inputs behind every range. Historical pages publish the calculation period and source. Live screens disclose the eligible universe and ranking formula.</p></section>';
	foreach ( $groups as $heading => $keys ) {
		$html .= '<section><h2>' . esc_html( $heading ) . '</h2><div class="sml-brh-link-grid">';
		foreach ( $keys as $key ) { if ( empty( $pages[ $key ] ) ) { continue; } $p = $pages[ $key ]; $html .= '<a href="' . esc_url( home_url( '/' . trailingslashit( $p['path'] ) ) ) . '"><strong>' . esc_html( $p['title'] ) . '</strong><span>' . esc_html( $p['description'] ) . '</span></a>'; }
		$html .= '</div></section>';
	}
	$html .= '<section><h2>Editorial standard</h2><p>These pages are educational research, not personalized financial advice. Live observations can change, forecasts can be wrong and historical patterns may not repeat. Verify company facts in primary filings before making a financial decision.</p></section>';
	return $html . '</article>';
}

function sml_brh_render( $key ) {
	$forecasts = sml_brh_forecasts();
	if ( isset( $forecasts[ $key ] ) ) { return sml_brh_render_forecast( $key, $forecasts[ $key ] ); }
	switch ( $key ) {
		case 'hub': return sml_brh_render_hub();
		case 'best-stocks-2026': return sml_brh_render_best_stocks();
		case 'best-dividend-stocks-2026': return sml_brh_render_dividends();
		case 'annual-returns': return sml_brh_render_annual_returns();
		case 'seasonality': return sml_brh_render_seasonality();
		case 'market-outlook': return sml_brh_render_market_outlook();
		case 'watch-tomorrow': return sml_brh_render_watchlist();
		case 'openai-stock': return sml_brh_render_openai();
		default: return '';
	}
}

add_shortcode( 'sml_bing_research', static function ( $atts ) {
	$atts = shortcode_atts( array( 'key' => '' ), $atts, 'sml_bing_research' );
	return sml_brh_render( sanitize_key( $atts['key'] ) );
} );

function sml_brh_schema_faqs( $key ) {
	$forecasts = sml_brh_forecasts();
	if ( isset( $forecasts[ $key ] ) ) {
		$s = sml_brh_snapshot( $forecasts[ $key ]['symbol'] ); $r = $s['ratios']; $q = $s['quote'];
		$price = (float) ( $q['current'] ?? ( $r['price'] ?? 0 ) ); $eps = (float) ( $r['earnings_per_share'] ?? 0 );
		$years = sml_brh_forecast_horizon( sml_brh_ratios_snapshot_date( $r ) );
		if ( null === $years || $price <= 0 || $eps <= 0 ) { return sml_brh_forecast_faqs_unavailable( $forecasts[$key] ); }
		$vals = array(); for ( $i=0; $i<3; $i++ ) { $vals[] = $eps * pow( 1 + $forecasts[$key]['growth'][$i], $years ) * $forecasts[$key]['pe'][$i]; }
		return sml_brh_forecast_faqs( $forecasts[$key], $vals[0], $vals[1], $vals[2] );
	}
	$map = array(
		'annual-returns' => array('What is the S&P 500 average annual return over the last 30 years?'=>'For 1996 through 2025, the arithmetic average calendar-year price return was 9.90%, while the compounded annual price return was approximately 8.36%. Dividends are excluded.','Does the table include dividends?'=>'No. It uses the S&P 500 price index.'),
		'seasonality' => array('What are the best months for stocks historically?'=>'In the 1996-2025 S&P 500 sample, November had the highest average monthly price return, followed by April and October.','What is historically the worst month for the stock market?'=>'September had the lowest average monthly return in this sample.'),
		'openai-stock' => array('Can I buy OpenAI stock today?'=>'OpenAI is not yet trading on a public stock exchange.','What is the OpenAI stock ticker?'=>'OpenAI has not announced a public ticker symbol.'),
	);
	return $map[ $key ] ?? array();
}

add_action( 'wp_head', static function () {
	$key = sml_brh_current_key(); if ( ! $key ) { return; }
	$pages = sml_brh_pages(); if ( empty( $pages[ $key ] ) ) { return; }
	$post = get_post(); $url = get_permalink();
	$graph = array(
		array('@type'=>'Article','@id'=>$url.'#article','headline'=>$pages[$key]['title'],'description'=>$pages[$key]['description'],'mainEntityOfPage'=>array('@id'=>$url),'datePublished'=>get_the_date('c',$post),'dateModified'=>get_the_modified_date('c',$post),'author'=>array('@type'=>'Organization','name'=>'StockMarketLoop Markets Desk'),'publisher'=>array('@id'=>home_url('/').'#organization')),
		array('@type'=>'BreadcrumbList','@id'=>$url.'#breadcrumb','itemListElement'=>array(array('@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>home_url('/')),array('@type'=>'ListItem','position'=>2,'name'=>'Research','item'=>home_url('/research/')),array('@type'=>'ListItem','position'=>3,'name'=>$pages[$key]['title'],'item'=>$url))),
	);
	$faqs = sml_brh_schema_faqs( $key );
	if ( $faqs ) { $entities=array(); foreach($faqs as $q=>$a){$entities[]=array('@type'=>'Question','name'=>wp_strip_all_tags($q),'acceptedAnswer'=>array('@type'=>'Answer','text'=>wp_strip_all_tags($a)));} $graph[]=array('@type'=>'FAQPage','@id'=>$url.'#faq','mainEntity'=>$entities); }
	if ( in_array( $key, array('annual-returns','seasonality'), true ) ) { $graph[]=array('@type'=>'Dataset','@id'=>$url.'#dataset','name'=>$pages[$key]['title'],'description'=>$pages[$key]['description'],'temporalCoverage'=>'1996/2025','creator'=>array('@id'=>home_url('/').'#organization'),'license'=>'https://creativecommons.org/licenses/by-nc/4.0/'); }
	echo '<script type="application/ld+json" id="sml-brh-schema">' . wp_json_encode( array('@context'=>'https://schema.org','@graph'=>$graph), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}, 30 );
