<?php
/**
 * Plugin Name: Elementor Form PDF Attachment
 * Description: Attaches a fixed PDF (lead magnet) to the email sent by a specific Elementor form.
 * Version: 1.0
 * Author: Muhammad Ali Raza
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Stackians_Form_Pdf_Attachment {

    // Must match the form's "Name" setting exactly, set in the form widget's General settings in Elementor.
    const TARGET_FORM_NAME = 'University Guide Request';

    // Absolute server path to the PDF, not the public URL.
    // Example: if the file is at https://applicodes.com/wp-content/uploads/guides/file.pdf
    // then the path below is correct as-is, just update the filename.
    const PDF_PATH = ABSPATH . 'wp-content/uploads/guides/university-application-guide.pdf';

    private $should_attach = false;

    public function __construct() {
        add_action( 'elementor_pro/forms/process', [ $this, 'check_form' ], 11, 2 );
        add_action( 'elementor_pro/forms/new_record', [ $this, 'cleanup' ], 5 );
    }

    public function check_form( $record, $ajax_handler ) {
        $form_name = $record->get_form_settings( 'form_name' );

        if ( $form_name !== self::TARGET_FORM_NAME ) {
            return;
        }

        if ( ! file_exists( self::PDF_PATH ) ) {
            return;
        }

        $this->should_attach = true;
        add_filter( 'wp_mail', [ $this, 'attach_pdf' ] );
    }

    public function attach_pdf( $args ) {
        if ( ! $this->should_attach ) {
            return $args;
        }
        $args['attachments'][] = self::PDF_PATH;
        return $args;
    }

    public function cleanup() {
        $this->should_attach = false;
        remove_filter( 'wp_mail', [ $this, 'attach_pdf' ] );
    }
}

new Stackians_Form_Pdf_Attachment();
