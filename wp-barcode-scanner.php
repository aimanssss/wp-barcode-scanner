<?php
/**
 * Plugin Name: WP Barcode Scanner
 * Description: Scan barcodes using device camera and create posts with barcode data and optional photo.
 * Version: 1.0.1
 * Author: ChatGPT
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

/**
 * Enqueue scripts and styles for the scanner.
 */
function wpbs_enqueue_scripts() {
    // ZXing library for barcode scanning.
    // Use the UMD build so the global `ZXing` object is available.
    wp_enqueue_script(
        'zxing',
        'https://unpkg.com/@zxing/library@0.18.6/umd/index.min.js',
        array(),
        null,
        true
    );

    // Our scanner script.
    wp_enqueue_script(
        'wpbs-scanner',
        plugin_dir_url( __FILE__ ) . 'js/scanner.js',
        array(),
        '1.0.0',
        true
    );

    wp_localize_script( 'wpbs-scanner', 'wpbs', array(
        'ajax_url' => admin_url( 'admin-ajax.php' ),
        'nonce'    => wp_create_nonce( 'wpbs_nonce' ),
    ) );
}
add_action( 'wp_enqueue_scripts', 'wpbs_enqueue_scripts' );

/**
 * Render the barcode scanner form.
 *
 * @return string
 */
function wpbs_render_scanner() {
    ob_start();
    ?>
    <div id="wpbs-scanner">
        <video id="wpbs-video" style="width:100%;max-width:400px;border:1px solid #ccc"></video>
        <p>
            <button id="wpbs-start-scan" type="button">Start Scan</button>
        </p>
        <form id="wpbs-form">
            <input type="hidden" name="barcode" id="wpbs-barcode">
            <p>
                <label for="wpbs-photo">Photo:</label>
                <input type="file" id="wpbs-photo" name="photo" accept="image/*" capture="environment">
            </p>
            <p>
                <button type="submit">Create Post</button>
            </p>
        </form>
        <p id="wpbs-result"></p>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'barcode_scanner', 'wpbs_render_scanner' );

/**
 * Handle AJAX request to create a post.
 */
function wpbs_handle_submission() {
    check_ajax_referer( 'wpbs_nonce', 'nonce' );

    $barcode = isset( $_POST['barcode'] ) ? sanitize_text_field( wp_unslash( $_POST['barcode'] ) ) : '';

    if ( empty( $barcode ) ) {
        wp_send_json_error( 'No barcode supplied.' );
    }

    $post_id = wp_insert_post( array(
        'post_title'  => $barcode,
        'post_status' => 'publish',
        'post_content'=> '',
    ) );

    if ( is_wp_error( $post_id ) ) {
        wp_send_json_error( $post_id->get_error_message() );
    }

    if ( ! empty( $_FILES['photo']['tmp_name'] ) ) {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $attachment_id = media_handle_upload( 'photo', $post_id );
        if ( ! is_wp_error( $attachment_id ) ) {
            set_post_thumbnail( $post_id, $attachment_id );
        }
    }

    wp_send_json_success( array( 'post_id' => $post_id ) );
}
add_action( 'wp_ajax_wpbs_submit_barcode', 'wpbs_handle_submission' );
add_action( 'wp_ajax_nopriv_wpbs_submit_barcode', 'wpbs_handle_submission' );
