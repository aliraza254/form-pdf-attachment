<?php
/**
 * Plugin Name: Elementor Form PDF Attachment
 * Description: Attaches a fixed or dynamically configured PDF (lead magnet) to the email sent by a specific Elementor form.
 * Version: 1.1
 * Author: Muhammad Ali Raza
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Stackians_Form_Pdf_Attachment {

    private $should_attach    = false;
    private $current_pdf_path = '';

    public function __construct() {
        // Elementor Pro hooks
        add_action( 'elementor_pro/forms/process', [ $this, 'check_form' ], 11, 2 );
        add_action( 'elementor_pro/forms/new_record', [ $this, 'cleanup' ], 5 );

        // Admin settings page hooks
        add_action( 'admin_menu', [ $this, 'add_admin_menu' ] );
        add_action( 'admin_init', [ $this, 'register_settings' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_scripts' ] );
    }

    /**
     * Get the absolute server path to the configured PDF file.
     */
    public function get_pdf_path() {
        $media_id = get_option( 'form_pdf_attachment_media_id', 0 );
        if ( $media_id > 0 && function_exists( 'get_attached_file' ) ) {
            $attached_file = get_attached_file( $media_id );
            if ( $attached_file && file_exists( $attached_file ) ) {
                return $attached_file;
            }
        }

        $pdf_path = get_option( 'form_pdf_attachment_pdf_path', '' );
        if ( empty( $pdf_path ) ) {
            $pdf_path = ABSPATH . 'wp-content/uploads/guides/university-application-guide.pdf';
        }

        return $pdf_path;
    }

    /**
     * Get target form name.
     */
    public function get_target_form_name() {
        return get_option( 'form_pdf_attachment_form_name', 'University Guide Request' );
    }

    /**
     * Check if submitted form matches target form and attach PDF.
     */
    public function check_form( $record, $ajax_handler ) {
        $form_name        = $record->get_form_settings( 'form_name' );
        $target_form_name = $this->get_target_form_name();

        if ( empty( $target_form_name ) || $form_name !== $target_form_name ) {
            return;
        }

        $pdf_path = $this->get_pdf_path();

        if ( empty( $pdf_path ) || ! file_exists( $pdf_path ) ) {
            return;
        }

        $this->should_attach    = true;
        $this->current_pdf_path = $pdf_path;

        add_filter( 'wp_mail', [ $this, 'attach_pdf' ] );
    }

    /**
     * Attach PDF to outgoing wp_mail args.
     */
    public function attach_pdf( $args ) {
        if ( ! $this->should_attach || empty( $this->current_pdf_path ) ) {
            return $args;
        }
        $args['attachments'][] = $this->current_pdf_path;
        return $args;
    }

    /**
     * Cleanup state after form processing.
     */
    public function cleanup() {
        $this->should_attach    = false;
        $this->current_pdf_path = '';
        remove_filter( 'wp_mail', [ $this, 'attach_pdf' ] );
    }

    /**
     * Register Admin Menu item under Settings.
     */
    public function add_admin_menu() {
        add_options_page(
            __( 'Form PDF Attachment Settings', 'form-pdf-attachment' ),
            __( 'Form PDF Attachment', 'form-pdf-attachment' ),
            'manage_options',
            'form-pdf-attachment',
            [ $this, 'render_admin_page' ]
        );
    }

    /**
     * Register Plugin Settings.
     */
    public function register_settings() {
        register_setting( 'form_pdf_attachment_settings', 'form_pdf_attachment_form_name', [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => 'University Guide Request',
        ] );

        register_setting( 'form_pdf_attachment_settings', 'form_pdf_attachment_pdf_path', [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => ABSPATH . 'wp-content/uploads/guides/university-application-guide.pdf',
        ] );

        register_setting( 'form_pdf_attachment_settings', 'form_pdf_attachment_media_id', [
            'type'              => 'integer',
            'sanitize_callback' => 'absint',
            'default'           => 0,
        ] );
    }

    /**
     * Enqueue WordPress Media Uploader script for admin settings page.
     */
    public function enqueue_admin_scripts( $hook ) {
        if ( 'settings_page_form-pdf-attachment' !== $hook ) {
            return;
        }

        wp_enqueue_media();
    }

    /**
     * Render Admin Settings Page HTML.
     */
    public function render_admin_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $form_name          = $this->get_target_form_name();
        $pdf_path           = get_option( 'form_pdf_attachment_pdf_path', ABSPATH . 'wp-content/uploads/guides/university-application-guide.pdf' );
        $media_id           = get_option( 'form_pdf_attachment_media_id', 0 );
        $file_exists_status = file_exists( $this->get_pdf_path() );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Elementor Form PDF Attachment Settings', 'form-pdf-attachment' ); ?></h1>
            <hr />

            <?php if ( isset( $_GET['settings-updated'] ) ) : ?>
                <div id="setting-error-settings_updated" class="notice notice-success is-dismissible">
                    <p><strong><?php esc_html_e( 'Settings saved successfully.', 'form-pdf-attachment' ); ?></strong></p>
                </div>
            <?php endif; ?>

            <form method="post" action="options.php">
                <?php
                settings_fields( 'form_pdf_attachment_settings' );
                do_settings_sections( 'form_pdf_attachment_settings' );
                ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">
                            <label for="form_pdf_attachment_form_name"><?php esc_html_e( 'Target Form Name', 'form-pdf-attachment' ); ?></label>
                        </th>
                        <td>
                            <input name="form_pdf_attachment_form_name" type="text" id="form_pdf_attachment_form_name" value="<?php echo esc_attr( $form_name ); ?>" class="regular-text" required />
                            <p class="description">
                                <?php esc_html_e( 'Must match the Form Name setting in Elementor Form widget settings exactly.', 'form-pdf-attachment' ); ?>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="form_pdf_attachment_pdf_path"><?php esc_html_e( 'PDF File Attachment', 'form-pdf-attachment' ); ?></label>
                        </th>
                        <td>
                            <input name="form_pdf_attachment_pdf_path" type="text" id="form_pdf_attachment_pdf_path" value="<?php echo esc_attr( $pdf_path ); ?>" class="large-text" placeholder="C:/path/to/file.pdf or /var/www/html/wp-content/uploads/..." />
                            <input name="form_pdf_attachment_media_id" type="hidden" id="form_pdf_attachment_media_id" value="<?php echo esc_attr( $media_id ); ?>" />
                            <br /><br />
                            <button type="button" class="button button-secondary" id="form_pdf_select_media_btn">
                                <?php esc_html_e( 'Select PDF from Media Library', 'form-pdf-attachment' ); ?>
                            </button>
                            <br /><br />
                            <p class="description">
                                <?php esc_html_e( 'Select a PDF from your WordPress Media Library or enter the absolute server path manually.', 'form-pdf-attachment' ); ?>
                            </p>
                            <div style="margin-top: 10px;">
                                <strong><?php esc_html_e( 'File Status:', 'form-pdf-attachment' ); ?></strong>
                                <?php if ( $file_exists_status ) : ?>
                                    <span style="color: #46b450; font-weight: bold;">&#10004; <?php esc_html_e( 'File found on server', 'form-pdf-attachment' ); ?></span>
                                <?php else : ?>
                                    <span style="color: #dc3232; font-weight: bold;">&#10008; <?php esc_html_e( 'File NOT found on server. Please verify path.', 'form-pdf-attachment' ); ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                </table>

                <?php submit_button(); ?>
            </form>
        </div>

        <script type="text/javascript">
            jQuery(document).ready(function($){
                var mediaUploader;
                $('#form_pdf_select_media_btn').click(function(e) {
                    e.preventDefault();
                    if (mediaUploader) {
                        mediaUploader.open();
                        return;
                    }
                    mediaUploader = wp.media({
                        title: '<?php esc_html_e( 'Select PDF File', 'form-pdf-attachment' ); ?>',
                        button: {
                            text: '<?php esc_html_e( 'Use this PDF', 'form-pdf-attachment' ); ?>'
                        },
                        multiple: false,
                        library: {
                            type: 'application/pdf'
                        }
                    });

                    mediaUploader.on('select', function() {
                        var attachment = mediaUploader.state().get('selection').first().toJSON();
                        $('#form_pdf_attachment_media_id').val(attachment.id);
                        if (attachment.url) {
                            $('#form_pdf_attachment_pdf_path').val(attachment.url);
                        }
                    });

                    mediaUploader.open();
                });
            });
        </script>
        <?php
    }
}

new Stackians_Form_Pdf_Attachment();
