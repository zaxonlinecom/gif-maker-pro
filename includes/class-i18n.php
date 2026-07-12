<?php
declare(strict_types=1);

namespace GMPro;

if ( ! defined( 'ABSPATH' ) ) {
	exit();
}

final class I18n {

	private static array $maps = array();

	public static function locale(): string {
		$locale = function_exists(
			'determine_locale'
		)
			? determine_locale()
			: get_locale();

		return (string) $locale;
	}

	public static function dir(): string {
		return is_rtl()
			? 'rtl'
			: 'ltr';
	}

	public static function t(
		string $key
	): string {
		$map = self::map();

		return $map[ $key ] ?? $key;
	}

	public static function jsStrings(): array {
		$keys = array(
			'upload_first',
			'processing',
			'download_gif',
			'remove',
			'remove_frame',
			'interval_ms',
			'allowed_types_error',
			'max_files_error',
			'max_files_error_with_count',
			'max_file_size_error',
			'image_dimensions_limit_error',
			'total_pixels_limit_error',
			'interval_limit_error',
			'rate_limit_error',
			'upload_rate_limit_error',
			'generation_attempt_rate_limit_error',
			'permission_error',
			'captcha_error',
			'generation_error',
			'generation_resource_error',
			'generation_invalid_input_error',
			'generation_requirements_error',
			'generation_write_error',
			'invalid_temp_token_error',
			'upload_temp_failed',
			'upload_mode_error',
			'drag_help',
			'deleted',
			'confirm_delete',
			'select_all',
			'delete_selected',
			'dropzone_title',
			'dropzone_subtitle',
			'uploading',
			'result_preview_alt',
			'generic_error',
			'previous',
			'next',
			'clear_layers',
		);

		$out = array();

		foreach ( $keys as $key ) {
			$out[ $key ] =
				self::t( $key );
		}

		return $out;
	}

	private static function map(): array {
		$locale = self::locale();

		if ( isset( self::$maps[ $locale ] ) ) {
			return self::$maps[ $locale ];
		}

		self::$maps[ $locale ] = array(
			'plugin_name'                         =>
				__( 'Gif Maker Pro', 'gif-maker-pro' ),

			'create_gifs'                         =>
				__( 'Create GIFs', 'gif-maker-pro' ),

			'settings'                            =>
				__( 'Settings', 'gif-maker-pro' ),

			'stats'                               =>
				__( 'Stats', 'gif-maker-pro' ),

			'shortcode'                           =>
				__( 'Shortcode', 'gif-maker-pro' ),

			'builder_title'                       =>
				__( 'GIF Builder', 'gif-maker-pro' ),

			'upload_images'                       =>
				__( 'Upload Images', 'gif-maker-pro' ),

			'frames'                              =>
				__( 'Frames', 'gif-maker-pro' ),

			'interval_ms'                         =>
				__( 'Interval (ms)', 'gif-maker-pro' ),

			'remove'                              =>
				__( 'Remove', 'gif-maker-pro' ),

			'remove_frame'                        =>
				__( 'Remove frame', 'gif-maker-pro' ),

			'generate_gif'                        =>
				__( 'Generate GIF', 'gif-maker-pro' ),

			'download_gif'                        =>
				__( 'Download GIF', 'gif-maker-pro' ),

			'clear_layers'                        =>
				__( 'Clear layers', 'gif-maker-pro' ),

			'processing'                          =>
				__( 'Processing...', 'gif-maker-pro' ),

			'max_images'                          =>
				__( 'Maximum number of images', 'gif-maker-pro' ),

			'allowed_formats'                     =>
				__( 'Allowed formats', 'gif-maker-pro' ),

			'max_file_size_mb'                    =>
				__( 'Maximum file size per image (MB)', 'gif-maker-pro' ),

			'server_side_limits'                  =>
				__( 'Image processing limits', 'gif-maker-pro' ),

			'max_image_width'                     =>
				__( 'Largest image width (pixels)', 'gif-maker-pro' ),

			'max_image_height'                    =>
				__( 'Largest image height (pixels)', 'gif-maker-pro' ),

			'max_total_pixels'                    =>
				__( 'Combined image limit (megapixels)', 'gif-maker-pro' ),

			'max_interval_ms'                     =>
				__( 'Longest frame delay (seconds)', 'gif-maker-pro' ),

			'server_side_limits_help'             =>
				__( 'These limits keep GIF creation responsive and prevent very large images from using too many server resources.', 'gif-maker-pro' ),

			'temp_filename_mode'                  =>
				__( 'Temporary upload filenames', 'gif-maker-pro' ),

			'temp_filename_randomized'            =>
				__( 'Randomize filenames', 'gif-maker-pro' ),

			'temp_filename_original'              =>
				__( 'Keep original filenames', 'gif-maker-pro' ),

			'temp_filename_mode_help'             =>
				__( 'Randomized filenames are safer for public builders. Original filenames are sanitized and WordPress may still append a suffix to avoid duplicates.', 'gif-maker-pro' ),

			'logged_in_daily_limit'               =>
				__( 'Daily GIF limit for logged-in users', 'gif-maker-pro' ),

			'logged_in_daily_limit_help'          =>
				__( 'Maximum number of GIFs a logged-in user can create per day.', 'gif-maker-pro' ),

			'visitor_daily_limit'                 =>
				__( 'Daily GIF limit for visitors', 'gif-maker-pro' ),

			'visitor_daily_limit_help'            =>
				__( 'Maximum number of GIFs a visitor can create per day.', 'gif-maker-pro' ),

			'access_mode'                         =>
				__( 'Who can use the builder', 'gif-maker-pro' ),

			'access_mode_both'                    =>
				__( 'Logged-in users and visitors', 'gif-maker-pro' ),

			'access_mode_logged_in'               =>
				__( 'Logged-in users only', 'gif-maker-pro' ),

			'access_mode_visitors'                =>
				__( 'Visitors only', 'gif-maker-pro' ),

			'upload_mode'                         =>
				__( 'Upload behavior', 'gif-maker-pro' ),

			'upload_mode_generate'                =>
				__( 'Upload files when Generate GIF is clicked', 'gif-maker-pro' ),

			'upload_mode_immediate'               =>
				__( 'Upload files immediately after selection', 'gif-maker-pro' ),

			'frame_layout'                        =>
				__( 'Frame layout', 'gif-maker-pro' ),

			'frame_layout_grid'                   =>
				__( 'Grid', 'gif-maker-pro' ),

			'frame_layout_slider'                 =>
				__( 'Carousel', 'gif-maker-pro' ),

			'frame_layout_help'                   =>
				__( 'Choose how uploaded images are displayed in the builder.', 'gif-maker-pro' ),

			'frames_per_row'                      =>
				__( 'Images per row', 'gif-maker-pro' ),

			'frames_per_row_help'                 =>
				__( 'Choose how many frame cards should be visible in each row.', 'gif-maker-pro' ),

			'recaptcha_site_key'                  =>
				__( 'Google reCAPTCHA v3 Site Key', 'gif-maker-pro' ),

			'recaptcha_secret_key'                =>
				__( 'Google reCAPTCHA v3 Secret Key', 'gif-maker-pro' ),

			'recaptcha_secret_saved'              =>
				__( 'A secret key is already saved', 'gif-maker-pro' ),

			'recaptcha_secret_help'               =>
				__( 'Leave this field empty to keep the saved key, or enter a new key to replace it.', 'gif-maker-pro' ),

			'recaptcha_pair_help'                 =>
				__( 'Enter both the site key and secret key to enable reCAPTCHA, or leave both empty to disable it.', 'gif-maker-pro' ),

			'recaptcha_keys_required_together'    =>
				__( 'Google reCAPTCHA requires both the site key and secret key. No settings were saved.', 'gif-maker-pro' ),

			'remove_recaptcha_secret'             =>
				__( 'Remove the saved reCAPTCHA keys', 'gif-maker-pro' ),

			'store_gifs'                          =>
				__( 'Store generated GIFs permanently', 'gif-maker-pro' ),

			'store_gifs_help'                     =>
				__( 'If enabled, generated GIFs are saved in the stored folder, shown in Stats, and remain there until an administrator deletes them. If disabled, generated GIFs are saved in the temp folder, shown in Stats, and removed automatically within 24 hours.', 'gif-maker-pro' ),

			'plugin_theme_variant'                =>
				__( 'Gif Maker style variant', 'gif-maker-pro' ),

			'plugin_theme_light'                  =>
				__( 'Light', 'gif-maker-pro' ),

			'plugin_theme_dark'                   =>
				__( 'Dark', 'gif-maker-pro' ),

			'light_mode_colors'                   =>
				__( 'Light mode colors', 'gif-maker-pro' ),

			'dark_mode_colors'                    =>
				__( 'Dark mode colors', 'gif-maker-pro' ),

			'background_color'                    =>
				__( 'Background color', 'gif-maker-pro' ),

			'text_color'                          =>
				__( 'Text color', 'gif-maker-pro' ),

			'button_color'                        =>
				__( 'Button color', 'gif-maker-pro' ),

			'save_settings'                       =>
				__( 'Save Settings', 'gif-maker-pro' ),

			'saved'                               =>
				__( 'Settings saved.', 'gif-maker-pro' ),

			'type'                                =>
				__( 'Type', 'gif-maker-pro' ),

			'name'                                =>
				__( 'Name', 'gif-maker-pro' ),

			'size'                                =>
				__( 'Size', 'gif-maker-pro' ),

			'created_at'                          =>
				__( 'Created', 'gif-maker-pro' ),

			'expires_at'                          =>
				__( 'Expires', 'gif-maker-pro' ),

			'actions'                             =>
				__( 'Actions', 'gif-maker-pro' ),

			'delete'                              =>
				__( 'Delete', 'gif-maker-pro' ),

			'no_media'                            =>
				__( 'No GIFs found.', 'gif-maker-pro' ),

			'copy_shortcode'                      =>
				__( 'Copy this shortcode:', 'gif-maker-pro' ),

			'allowed_types_error'                 =>
				__( 'One or more files have an invalid format.', 'gif-maker-pro' ),

			'max_files_error'                     =>
				__( 'Too many files selected.', 'gif-maker-pro' ),

			'max_files_error_with_count'          =>
				__( 'Too many files selected. Maximum allowed: %d.', 'gif-maker-pro' ),

			'max_file_size_error'                 =>
				__( 'One or more files exceed the maximum file size.', 'gif-maker-pro' ),

			'image_dimensions_limit_error'        =>
				__( 'One or more images exceed the allowed dimensions.', 'gif-maker-pro' ),

			'total_pixels_limit_error'            =>
				__( 'The selected images are too large to process together.', 'gif-maker-pro' ),

			'interval_limit_error'                =>
				__( 'One or more frame intervals are outside the allowed range.', 'gif-maker-pro' ),

			'rate_limit_error'                    =>
				__( 'Daily GIF creation limit reached.', 'gif-maker-pro' ),

			'upload_rate_limit_error'             =>
				__( 'Too many upload attempts. Please wait and try again.', 'gif-maker-pro' ),

			'generation_attempt_rate_limit_error' =>
				__( 'Too many GIF generation attempts. Please wait and try again.', 'gif-maker-pro' ),

			'permission_error'                    =>
				__( 'You are not allowed to use this builder.', 'gif-maker-pro' ),

			'captcha_error'                       =>
				__( 'Captcha verification failed.', 'gif-maker-pro' ),

			'generation_error'                    =>
				__( 'GIF generation failed.', 'gif-maker-pro' ),

			'generation_resource_error'           =>
				__( 'GIF generation failed because the server ran out of memory or processing resources.', 'gif-maker-pro' ),

			'generation_invalid_input_error'      =>
				__( 'The submitted files or frame timings are invalid.', 'gif-maker-pro' ),

			'generation_requirements_error'       =>
				__( 'GIF generation is unavailable because neither GD nor Imagick is enabled on the server.', 'gif-maker-pro' ),

			'generation_write_error'              =>
				__( 'GIF generation failed while writing the output file.', 'gif-maker-pro' ),

			'upload_temp_failed'                  =>
				__( 'Image upload failed. Please try again.', 'gif-maker-pro' ),

			'upload_mode_error'                   =>
				__( 'This upload method is not currently allowed.', 'gif-maker-pro' ),

			'invalid_temp_token_error'            =>
				__( 'One or more uploaded temporary files are invalid or no longer available.', 'gif-maker-pro' ),

			'media_not_found_error'               =>
				__( 'The selected GIF could not be found.', 'gif-maker-pro' ),

			'database_error'                      =>
				__( 'The operation could not be saved to the database.', 'gif-maker-pro' ),

			'delete_file_error'                   =>
				__( 'The GIF file could not be deleted from the server.', 'gif-maker-pro' ),

			'bulk_delete_partial'                 =>
				__( '%1$d GIFs were deleted, but %2$d could not be deleted.', 'gif-maker-pro' ),

			'upload_first'                        =>
				__( 'Upload at least two images.', 'gif-maker-pro' ),

			'drag_help'                           =>
				__( 'Drag and drop frames to reorder them.', 'gif-maker-pro' ),

			'admin_only'                          =>
				__( 'Administrator only', 'gif-maker-pro' ),

			'builder_disabled'                    =>
				__( 'The builder is currently unavailable for your access level.', 'gif-maker-pro' ),

			'list_gifs'                           =>
				__( 'Generated GIFs', 'gif-maker-pro' ),

			'status'                              =>
				__( 'Status', 'gif-maker-pro' ),

			'temporary'                           =>
				__( 'Temporary', 'gif-maker-pro' ),

			'stored'                              =>
				__( 'Stored', 'gif-maker-pro' ),

			'never'                               =>
				__( 'Never', 'gif-maker-pro' ),

			'deleted'                             =>
				__( 'Deleted.', 'gif-maker-pro' ),

			'confirm_delete'                      =>
				__( 'Delete this item?', 'gif-maker-pro' ),

			'total_created_gifs'                  =>
				__( 'Total created GIFs', 'gif-maker-pro' ),

			'requirements'                        =>
				__( 'Requirements', 'gif-maker-pro' ),

			'requirement'                         =>
				__( 'Requirement', 'gif-maker-pro' ),

			'required'                            =>
				__( 'Required', 'gif-maker-pro' ),

			'current'                             =>
				__( 'Current', 'gif-maker-pro' ),

			'result'                              =>
				__( 'Result', 'gif-maker-pro' ),

			'ok'                                  =>
				__( 'OK', 'gif-maker-pro' ),

			'not_ok'                              =>
				__( 'Not OK', 'gif-maker-pro' ),

			'php_version'                         =>
				__( 'PHP version', 'gif-maker-pro' ),

			'graphics_engine'                     =>
				__( 'Graphics engine', 'gif-maker-pro' ),

			'graphics_engine_required'            =>
				__( 'GD or Imagick', 'gif-maker-pro' ),

			'graphics_engine_current'             =>
				__( 'GD: %1$s — Imagick: %2$s', 'gif-maker-pro' ),

			'memory_limit'                        =>
				__( 'Memory limit', 'gif-maker-pro' ),

			'upload_max_filesize'                 =>
				__( 'Upload max filesize', 'gif-maker-pro' ),

			'post_max_size'                       =>
				__( 'Post max size', 'gif-maker-pro' ),

			'page'                                =>
				__( 'Page', 'gif-maker-pro' ),

			'previous'                            =>
				__( 'Previous', 'gif-maker-pro' ),

			'next'                                =>
				__( 'Next', 'gif-maker-pro' ),

			'select_all'                          =>
				__( 'Select all', 'gif-maker-pro' ),

			'delete_selected'                     =>
				__( 'Delete selected', 'gif-maker-pro' ),

			'dropzone_title'                      =>
				__( 'Choose images or drag them here', 'gif-maker-pro' ),

			'dropzone_subtitle'                   =>
				__( 'JPG, JPEG, PNG, WEBP', 'gif-maker-pro' ),

			'uploading'                           =>
				__( 'Uploading...', 'gif-maker-pro' ),

			'result_preview_alt'                  =>
				__( 'Generated GIF preview', 'gif-maker-pro' ),

			'generic_error'                       =>
				__( 'Error', 'gif-maker-pro' ),
		);

		return self::$maps[ $locale ];
	}
}
