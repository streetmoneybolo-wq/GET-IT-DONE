<?php
define( 'ABSPATH', __DIR__ );
function add_filter( ...$args ) {}
function add_action( ...$args ) {}
function wp_remote_retrieve_header( $response, $header ) { return $response[ $header ] ?? ''; }
require __DIR__ . '/../mu-plugins/sml-indexing-recovery.php';
function check_header( $actual, $expected ) { if ( $actual !== $expected ) { fwrite( STDERR, "Header normalization failed\n" ); exit( 1 ); } }
check_header( sml_ir_header_text( array( 'link' => '<a>' ), 'link' ), '<a>' );
check_header( sml_ir_header_text( array( 'link' => array( '<a>', '<b>' ) ), 'link' ), '<a>, <b>' );
check_header( sml_ir_header_text( array( 'link' => array( '<a>', array(), '<b>' ) ), 'link' ), '<a>, <b>' );
check_header( sml_ir_header_text( array(), 'link' ), '' );
echo "Indexing health header tests passed.\n";
