# form-pdf-attachment

A lightweight WordPress plugin designed for Elementor Pro forms to automatically attach a PDF lead magnet file to outbound form emails.

## Features
- **Elementor Pro Form Hooking**: Listens to the `elementor_pro/forms/process` hook.
- **Form Targeting**: Filters form submissions by target form name (`University Guide Request`).
- **File Safety**: Verifies file existence (`file_exists`) before attaching.
- **WP Mail Filter Cleanup**: Automatically cleans up the `wp_mail` attachment filter after processing to prevent unwanted attachment leaks.

## Configuration & Usage
1. Set the form name in Elementor Pro to `University Guide Request` (or modify `TARGET_FORM_NAME` in `form-pdf-attachment.php`).
2. Upload your PDF to `wp-content/uploads/guides/university-application-guide.pdf` (or modify `PDF_PATH` in `form-pdf-attachment.php`).
3. Activate the plugin in your WordPress admin dashboard.
