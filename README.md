# Gif Maker Pro

**Gif Maker Pro** is a free WordPress plugin for creating animated GIFs from uploaded images. Users can upload images, reorder frames, set timing for each frame, generate a GIF, and download the final file.

![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-blue)
![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4)
![License](https://img.shields.io/badge/License-GPLv2%20or%20later-green)

---

## Features

- Image-to-GIF generation
- Drag-and-drop frame ordering
- Per-frame timing control
- Frontend shortcode support
- Admin GIF builder page
- Guest and logged-in user access options
- Daily generation limits
- Optional Google reCAPTCHA v3
- Admin-configurable server-side generation limits
- Optional temporary or permanent GIF storage
- Scheduled cleanup for temporary GIFs after their 24-hour retention period
- Admin-configurable temporary upload filename mode
- English and Persian translations
- RTL and LTR support
- Enhanced drag-and-drop builder interface
- Grid and carousel frame layouts
- Admin Stats page with delete and bulk delete actions

---

## Requirements

- WordPress **6.0+**
- PHP **8.0+**
- GD or Imagick

Imagick is recommended when available. GD is supported as a fallback.

---

## Installation

1. Upload the plugin folder to:

   ```text
   /wp-content/plugins/gif-maker-pro/
   ```

2. Activate **Gif Maker Pro** from the WordPress **Plugins** screen.
3. Go to **Gif Maker Pro > Settings**.
4. Add the shortcode below to any page or post.

---

## Shortcode

```text
[gif_maker_pro]
```

---

## Storage and Privacy

Gif Maker Pro processes uploaded images on the site owner's server. It does not send image contents to ZaxOnline.

### Files and metadata

Uploaded source images are written temporarily under the WordPress uploads directory while the GIF is being prepared. They are removed after generation when the request completes normally. If a request is interrupted, temporary source files may remain until scheduled cleanup.

Generated GIFs are stored under:

```text
/wp-content/uploads/gif-maker-pro/
```

The plugin may retain generated filenames, MIME types, file sizes, storage paths and URLs, creation and expiration timestamps, and pseudonymous fingerprints in its database. Temporary generated GIFs become eligible for deletion after 24 hours. They are removed during the next scheduled cleanup run, so actual deletion can occur later when a site has little traffic or WP-Cron is disabled.

When permanent GIF storage is enabled, generated GIFs and their metadata remain until an administrator deletes them. Files in the WordPress uploads directory may be reachable by anyone who knows their URL. Sensitive images should not be uploaded unless the site owner has added suitable access controls.

### Visitor identification and rate limiting

For visitors, the plugin sets an HTTP-only cookie named:

```text
gmpro_user_token
```

The cookie lasts for one year, uses `SameSite=Lax`, and is marked `Secure` when the site uses HTTPS. It is used only to recognize the visitor for access and generation limits and is not used for advertising.

The plugin creates pseudonymous fingerprints for generation records and abuse prevention. A visitor fingerprint is derived from the random cookie token. A separate rate-limit fingerprint is derived from the visitor's IP address and browser user-agent. The raw IP address and user-agent are used while creating that fingerprint but are not stored by the plugin. For signed-in users, the plugin may store their WordPress user ID.

Generation records become eligible for deletion after approximately 30 days and are removed during scheduled cleanup. Expired rate-limit counters are also removed during scheduled cleanup.

### WordPress Privacy Policy Guide

The plugin registers suggested privacy-policy wording through WordPress. Site administrators can review it under:

```text
Settings > Privacy > Policy Guide
```

The site owner remains responsible for reviewing and adapting that wording to the site's actual configuration, legal requirements, and retention practices.

### Uninstall behavior

Uninstalling Gif Maker Pro deletes its settings, database tables, generation records, rate-limit records, and files stored under its own uploads directory.

---

## Third-party Services

Google reCAPTCHA v3 is optional and disabled by default.

When enabled by the site administrator, the plugin loads Google reCAPTCHA and verifies submitted tokens with Google's verification API.

- [Google Privacy Policy](https://policies.google.com/privacy)
- [Google Terms](https://policies.google.com/terms)

---

## Translations

The plugin includes English and Persian translation files and supports both LTR and RTL layouts.

---

## License

Gif Maker Pro is licensed under the **GPLv2 or later**.

See [`license.txt`](license.txt) for details.

---

## Author

Developed by **ZaxOnline**.

Website: [https://zaxonline.com](https://zaxonline.com)
