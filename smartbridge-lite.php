<?php
/**
 * Plugin Name: SmartBridge Lite
 * Plugin URI:  https://wordpress.org/plugins/smartbridge-lite
 * Description: Suggests internal links for your posts automatically using lightweight keyword matching.
 * Version:     1.1
 * Author:      Emmett Rushin
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: smartbridge-lite
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'SMARLI_VERSION', '1.1' );
define( 'SMARLI_DIR', plugin_dir_path( __FILE__ ) );
define( 'SMARLI_URL', plugin_dir_url( __FILE__ ) );


add_action( 'enqueue_block_editor_assets', function () {
	if ( ! is_admin() ) return;

	global $post;
	if ( ! isset( $post->ID ) ) return;

	wp_enqueue_script(
		'smarli_sidebar',
		SMARLI_URL . 'assets/smarli-sidebar.js',
		array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-data' ),
		filemtime( SMARLI_DIR . 'assets/smarli-sidebar.js' ),
		true
	);

	wp_localize_script( 'smarli_sidebar', 'SMARLI_DATA', array(
		'ajax_url' => admin_url( 'admin-ajax.php' ),
		'post_id'  => (int) $post->ID,
		'nonce'    => wp_create_nonce( 'smarli_nonce' ),
	) );
} );

function smarli_extract_keywords( $text, $limit = 12 ) {
	$text = strtolower( wp_strip_all_tags( $text ) );
	$words = preg_split( '/[\s,\.!?:;()\[\]"\'\-\/]+/', $text, -1, PREG_SPLIT_NO_EMPTY );

	$stop = array(
		'the','and','is','a','in','of','to','with','on','for','by','an','at','from','that','as','it','this','be','or','are','was','were','has','have','had','but','not','your','you','we','our'
	);

	$filtered = array();
	foreach ( $words as $w ) {
		if ( strlen( $w ) < 3 ) continue;
		if ( in_array( $w, $stop, true ) ) continue;
		$filtered[] = $w;
	}

	if ( empty( $filtered ) ) return array();

	$counted = array_count_values( $filtered );
	arsort( $counted );
	return array_slice( array_keys( $counted ), 0, $limit );
}


function smarli_jaccard_similarity( array $a, array $b ) {
	if ( empty( $a ) || empty( $b ) ) return 0.0;
	$ia = array_intersect( $a, $b );
	$ua = array_unique( array_merge( $a, $b ) );
	return count( $ia ) / max( count( $ua ), 1 );
}


add_action( 'wp_ajax_smarli_get_links', function () {
	check_ajax_referer( 'smarli_nonce', 'nonce' );

	if ( ! isset( $_POST['post_id'] ) ) {
		wp_send_json_error( 'Missing post_id' );
	}
	$post_id = (int) $_POST['post_id'];
	$post    = get_post( $post_id );
	if ( ! $post || 'publish' !== $post->post_status ) {
		wp_send_json_success( array() );
	}

	$current_keywords = smarli_extract_keywords( $post->post_title . ' ' . $post->post_content );

	$q = new WP_Query( array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'post__not_in'   => array( $post_id ),
		'fields'         => 'ids',
	) );

	$scores = array();

	if ( $q->have_posts() ) {
		foreach ( $q->posts as $other_id ) {
			$other_post = get_post( $other_id );
			if ( ! $other_post ) continue;

			$other_keywords = smarli_extract_keywords( $other_post->post_title . ' ' . $other_post->post_content );
			$score = smarli_jaccard_similarity( $current_keywords, $other_keywords );
			if ( $score > 0 ) {
				$scores[ $other_id ] = $score;
			}
		}
	}

	arsort( $scores );
	$top = array_slice( $scores, 0, 5, true );

	$out = array();
	foreach ( $top as $id => $score ) {
		$out[] = array(
			'title' => get_the_title( $id ),
			'link'  => get_permalink( $id ),
			'score' => round( $score, 2 ),
		);
	}

	wp_send_json_success( $out );
} );
