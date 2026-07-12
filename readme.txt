=== Gif Maker Pro ===
Contributors: zaxonline
Plugin URI: https://zaxonline.com
Tags: gif, image, animation, media, generator
Requires at least: 6.0
Tested up to: 7.0
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create animated GIFs from uploaded images with drag-and-drop sorting, per-frame intervals, shortcode/frontend support, layout options, translations, and automatic cleanup.

== Description ==

Gif Maker Pro lets site owners provide a GIF builder inside WordPress.

Features include:

* Create animated GIFs from uploaded images
* Drag and drop image frames to reorder them
* Set frame interval for each image individually
* Download generated GIFs
* Use the same builder in wp-admin and on the frontend via shortcode
* Limit daily GIF generation per user and visitor separately
* Optional Google reCAPTCHA v3 support
* Optional immediate upload mode for selected images
* Optional permanent storage for generated GIFs
* Automatic cleanup for temporary GIFs after 24 hours
* English and Persian translation files
* RTL and LTR support
* Enhanced drag-and-drop upload area
* Grid or carousel frame layout
* Admin option to choose 1 to 3 images per row
* Bulk delete and single delete actions in the Stats page
* Requirements report for PHP and image engine support

Shortcode:

`[gif_maker_pro]`

== Third-party services ==

This plugin can optionally use Google reCAPTCHA v3 if the site administrator enters reCAPTCHA keys in the plugin settings.

When enabled, the plugin loads Google reCAPTCHA JavaScript from google.com and verifies submitted reCAPTCHA tokens with Google's verification API. This may send visitor data, including IP address and browser interaction data, to Google.

Google Privacy Policy: https://policies.google.com/privacy
Google Terms: https://policies.google.com/terms

Google reCAPTCHA is disabled by default.

== Privacy ==

Gif Maker Pro processes uploaded images on the site owner's server.

Source images are stored temporarily during GIF generation and are deleted after processing or during automatic cleanup. Generated GIFs are saved in the WordPress uploads directory. Temporary GIFs are cleaned up automatically after 24 hours. If the administrator enables permanent GIF storage, generated GIFs remain available until deleted by an administrator.

For visitor rate limiting, the plugin uses a browser cookie named `gmpro_user_token` and may use the visitor IP address to create a hashed rate-limit fingerprint. This is used only to enforce daily generation limits.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`
2. Activate the plugin through the WordPress plugins screen
3. Go to `Gif Maker Pro > Settings`
4. Configure upload formats, file size, limits, layout, storage, and optional reCAPTCHA
5. Add the shortcode `[gif_maker_pro]` to any page

== Frequently Asked Questions ==

= Does this work for visitors and logged-in users? =

Yes. The admin can choose whether the builder is available to:

* visitors only
* logged-in users only
* both

= Are uploaded images stored permanently? =

Source images are temporary and are removed after generation. Generated GIFs are temporary by default and are cleaned up automatically within 24 hours. If permanent GIF storage is enabled in the settings, generated GIFs are kept until an administrator deletes them.

= Can I change how frames are shown? =

Yes. The admin can choose how many images appear in each row from 1 to 3 and can display frames in either a grid or carousel layout.

= Does it support Persian and RTL? =

Yes. The plugin includes English and Persian translation files and supports RTL layouts.

= Does it require a specific PHP extension? =

Yes. At least one supported image engine must be available on the server:

* GD
* Imagick

= Does the plugin use any third-party services? =

Only if Google reCAPTCHA v3 is enabled by the administrator. reCAPTCHA is disabled by default.

== Screenshots ==

1. Frontend GIF builder
2. Admin builder page
3. Settings page
4. Stats page

== Changelog ==

= 1.0.0 =
* Initial release