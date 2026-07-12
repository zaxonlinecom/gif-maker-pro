<?php
declare(strict_types=1);

namespace GMPro;

if ( ! defined( 'ABSPATH' ) ) {
	exit();
}

final class Plugin {

	public const OPTION_NAME          = 'gmpro_settings';
	public const DB_VERSION_OPTION    =
		'gmpro_db_version';
	public const TOTAL_CREATED_OPTION =
		'gmpro_total_created_gifs';
	public const DB_VERSION           = '1.1.0';

	private static ?self $instance = null;

	private static bool $builder_assets_registered =
	false;

	private static bool $builder_style_enqueued =
	false;

	private static bool $builder_assets_enqueued =
	false;

	public static function instance(): self {
		if ( ! self::$instance instanceof self ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	public static function activate(): void {
		self::maybe_upgrade_database();
		self::ensure_directories();

		if (
			! wp_next_scheduled(
				'gmpro_cleanup_event'
			)
		) {
			wp_schedule_event(
				time(),
				'hourly',
				'gmpro_cleanup_event'
			);
		}

		if (
			false === get_option(
				self::OPTION_NAME,
				false
			)
		) {
			update_option(
				self::OPTION_NAME,
				self::default_settings()
			);
		}
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook(
			'gmpro_cleanup_event'
		);
	}

	private function __construct() {
		self::maybe_upgrade_database();

				add_action(
					'admin_init',
					array(
						self::class,
						'maybe_upgrade_database',
					)
				);

		add_action(
			'admin_init',
			array(
				self::class,
				'register_privacy_policy_content',
			)
		);

		add_action(
			'admin_menu',
			array(
				$this,
				'register_admin_menu',
			)
		);

		add_action(
			'admin_bar_menu',
			array(
				$this,
				'register_admin_toolbar',
			),
			90
		);

		add_action(
			'wp_enqueue_scripts',
			array(
				$this,
				'register_assets',
			)
		);

		add_action(
			'admin_enqueue_scripts',
			array(
				$this,
				'register_assets',
			)
		);

		add_action(
			'init',
			array(
				$this,
				'register_shortcode',
			)
		);

		add_action(
			'gmpro_cleanup_event',
			array(
				self::class,
				'cleanup_expired_files',
			)
		);

		Ajax::register();
	}

	public static function register_privacy_policy_content(): void {
		if (
		! function_exists(
			'wp_add_privacy_policy_content'
		)
		) {
			return;
		}

		$content =
		'<p class="privacy-policy-tutorial"><strong>' .
		esc_html__(
			'Suggested text:',
			'gif-maker-pro'
		) .
		'</strong></p>';

		$content .=
		'<p>' .
		esc_html__(
			"Gif Maker Pro allows visitors and registered users to upload images and create animated GIFs. Uploaded images and generated GIFs are processed on this website's server and stored in the WordPress uploads directory.",
			'gif-maker-pro'
		) .
		'</p>';

		$content .=
		'<p>' .
		esc_html__(
			'When a visitor uses the builder, the plugin sets an HTTP-only cookie named gmpro_user_token. The cookie lasts for one year, uses SameSite=Lax, is marked Secure on HTTPS sites, and is used only to recognize the visitor for access and generation limits. It is not used for advertising.',
			'gif-maker-pro'
		) .
		'</p>';

		$content .=
		'<p>' .
		esc_html__(
			"For abuse prevention and generation limits, the plugin creates pseudonymous fingerprints. For visitors, one fingerprint is derived from a random cookie token, and a separate rate-limit fingerprint is derived from the visitor's IP address and browser user-agent. The raw IP address and user-agent are used while creating the fingerprint but are not stored by the plugin. For signed-in users, the plugin may store their WordPress user ID.",
			'gif-maker-pro'
		) .
		'</p>';

		$content .=
		'<p>' .
		esc_html__(
			'Generation records become eligible for deletion after approximately 30 days and are removed during scheduled cleanup. Expired rate-limit counters are also removed during scheduled cleanup. Generated GIF records may include the generated filename, file type, file size, storage path and URL, creation time, expiration time, and pseudonymous fingerprint.',
			'gif-maker-pro'
		) .
		'</p>';

		$content .=
		'<p>' .
		esc_html__(
			'Uploaded source images are removed after generation when possible. If a request is interrupted, temporary source files may remain until scheduled cleanup. Temporary generated GIFs become eligible for deletion after 24 hours and are removed during the next WordPress scheduled cleanup run. Cleanup timing depends on WP-Cron and may occur later on low-traffic sites or when WP-Cron is disabled.',
			'gif-maker-pro'
		) .
		'</p>';

		$content .=
		'<p>' .
		esc_html__(
			'When permanent GIF storage is enabled, generated GIFs and their metadata remain until an administrator deletes them. Files are stored under the public WordPress uploads directory and may be accessible to anyone who knows the file URL. Users should not upload sensitive images unless the site owner has added appropriate access controls.',
			'gif-maker-pro'
		) .
		'</p>';

		$recaptchaText = sprintf(
			wp_kses(
				__(
					'If the site administrator enables Google reCAPTCHA v3, Google may receive data such as the visitor\'s IP address, browser information, and interaction data. Google\'s handling of that data is governed by the <a href="%1$s">Google Privacy Policy</a> and <a href="%2$s">Google Terms</a>.',
					'gif-maker-pro'
				),
				array(
					'a' => array(
						'href' => array(),
					),
				)
			),
			esc_url(
				'https://policies.google.com/privacy'
			),
			esc_url(
				'https://policies.google.com/terms'
			)
		);

		$content .=
		'<p>' .
		$recaptchaText .
		'</p>';

		$content .=
		'<p>' .
		esc_html__(
			'When Gif Maker Pro is uninstalled, its settings, database tables, generation records, rate-limit records, and files under its uploads directory are deleted.',
			'gif-maker-pro'
		) .
		'</p>';

		wp_add_privacy_policy_content(
			__(
				'Gif Maker Pro',
				'gif-maker-pro'
			),
			wp_kses_post(
				$content
			)
		);
	}

	public function register_admin_menu(): void {
		add_menu_page(
			I18n::t( 'plugin_name' ),
			I18n::t( 'plugin_name' ),
			'manage_options',
			'gmpro-stats',
			array(
				SettingsPage::class,
				'render_stats',
			),
			'dashicons-format-image',
			58
		);

		add_submenu_page(
			'gmpro-stats',
			I18n::t( 'stats' ),
			I18n::t( 'stats' ),
			'manage_options',
			'gmpro-stats',
			array(
				SettingsPage::class,
				'render_stats',
			)
		);

		add_submenu_page(
			'gmpro-stats',
			I18n::t( 'create_gifs' ),
			I18n::t( 'create_gifs' ),
			'manage_options',
			'gmpro-create-gifs',
			array(
				$this,
				'render_admin_builder_page',
			)
		);

		add_submenu_page(
			'gmpro-stats',
			I18n::t( 'settings' ),
			I18n::t( 'settings' ),
			'manage_options',
			'gmpro-settings',
			array(
				SettingsPage::class,
				'render',
			)
		);
	}

	public function register_admin_toolbar(
		\WP_Admin_Bar $adminBar
	): void {
		if (
			! current_user_can(
				'manage_options'
			)
		) {
			return;
		}

		$adminBar->add_node(
			array(
				'id'    => 'gmpro-root',
				'title' => I18n::t(
					'plugin_name'
				),
				'href'  => admin_url(
					'admin.php?page=gmpro-stats'
				),
			)
		);

		$adminBar->add_node(
			array(
				'id'     => 'gmpro-stats',
				'parent' => 'gmpro-root',
				'title'  => I18n::t( 'stats' ),
				'href'   => admin_url(
					'admin.php?page=gmpro-stats'
				),
			)
		);

		$adminBar->add_node(
			array(
				'id'     => 'gmpro-create',
				'parent' => 'gmpro-root',
				'title'  => I18n::t(
					'create_gifs'
				),
				'href'   => admin_url(
					'admin.php?page=gmpro-create-gifs'
				),
			)
		);

		$adminBar->add_node(
			array(
				'id'     => 'gmpro-settings',
				'parent' => 'gmpro-root',
				'title'  => I18n::t(
					'settings'
				),
				'href'   => admin_url(
					'admin.php?page=gmpro-settings'
				),
			)
		);
	}

	public function register_assets(
		string $hook = ''
	): void {
		$settings = self::get_settings();

		self::register_builder_assets(
			$settings
		);

		if ( is_admin() ) {
			self::register_admin_settings_assets();

			if (
			str_contains(
				$hook,
				'gmpro'
			)
			) {
				self::enqueue_builder_assets(
					$settings
				);
			}

			if (
			str_contains(
				$hook,
				'gmpro-settings'
			)
			) {
				wp_enqueue_script(
					'gmpro-admin-settings'
				);
			}

			return;
		}

		self::enqueue_builder_style(
			$settings
		);

		if (
		self::current_request_has_shortcode()
		) {
			self::enqueue_builder_assets(
				$settings
			);
		}
	}

	private static function register_builder_assets(
		array $settings
	): void {
		if (
		self::$builder_assets_registered
		) {
			return;
		}

		self::$builder_assets_registered =
		true;

		wp_register_style(
			'gmpro-style',
			GMPRO_URL .
				'assets/css/gmpro.css',
			array(),
			GMPRO_VERSION
		);

		wp_register_script(
			'gmpro-builder',
			GMPRO_URL .
				'assets/js/gmpro-builder.js',
			array(),
			GMPRO_VERSION,
			true
		);

		$frameLayout =
			(string) (
				$settings['frame_layout'] ?? 'grid'
			) === 'slider'
				? 'slider'
				: 'grid';

		$maxIntervalMs = max(
			100,
			(int) $settings['max_interval_ms']
		);

		$data = array(
			'ajaxUrl'           => admin_url(
				'admin-ajax.php'
			),
			'nonce'             => wp_create_nonce(
				'gmpro_generate_nonce'
			),
			'adminNonce'        => wp_create_nonce(
				'gmpro_admin_nonce'
			),
			'maxImages'         => (int) $settings['max_images'],
			'maxFileSize'       =>
				(int) $settings['max_file_size_mb'] * MB_IN_BYTES,
			'allowedFormats'    => array_values(
				$settings['allowed_formats']
			),
			'allowedMimeTypes'  =>
				array_values(
					self::current_allowed_mimes(
						$settings
					)
				),
			'uploadMode'        => (string) $settings['upload_mode'],
			'frameLayout'       => $frameLayout,
			'framesPerRow'      => (int) (
				$settings['frames_per_row'] ?? 3
			),
			'minIntervalMs'     => 100,
			'maxIntervalMs'     =>
				$maxIntervalMs,
			'defaultIntervalMs' => min(
				500,
				$maxIntervalMs
			),
			'dir'               => I18n::dir(),
			'locale'            => I18n::locale(),
			'strings'           =>
				I18n::jsStrings(),
			'recaptchaSiteKey'  =>
				self::recaptcha_is_configured(
					$settings
				)
					? (string) $settings['recaptcha_site_key']
					: '',
		);

		wp_localize_script(
			'gmpro-builder',
			'GMProData',
			$data
		);

		if (
			self::recaptcha_is_configured(
				$settings
			)
		) {
			wp_register_script(
				'google-recaptcha-v3',
				'https://www.google.com/recaptcha/api.js?render=' .
					rawurlencode(
						(string) $settings['recaptcha_site_key']
					),
				array(),
				null,
				true
			);
		}
	}

	private static function register_admin_settings_assets(): void {
		wp_register_script(
			'gmpro-admin-settings',
			GMPRO_URL .
			'assets/js/gmpro-admin-settings.js',
			array(),
			GMPRO_VERSION,
			true
		);
	}

	private static function enqueue_builder_style(
		array $settings
	): void {
		if (
		self::$builder_style_enqueued
		) {
			return;
		}

		self::$builder_style_enqueued = true;

		self::register_builder_assets(
			$settings
		);

		wp_enqueue_style(
			'gmpro-style'
		);

		wp_add_inline_style(
			'gmpro-style',
			self::build_plugin_style_css(
				$settings
			)
		);
	}

	private static function enqueue_builder_assets(
		array $settings
	): void {
		if (
		self::$builder_assets_enqueued
		) {
			return;
		}

		self::$builder_assets_enqueued = true;

		self::enqueue_builder_style(
			$settings
		);

		wp_enqueue_script(
			'gmpro-builder'
		);

		if (
		self::recaptcha_is_configured(
			$settings
		)
		) {
			wp_enqueue_script(
				'google-recaptcha-v3'
			);
		}
	}

	private static function current_request_has_shortcode(): bool {
		if ( ! is_singular() ) {
			return false;
		}

		$post = get_post();

		if (
			! $post instanceof \WP_Post
		) {
			return false;
		}

		return has_shortcode(
			(string) $post->post_content,
			'gif_maker_pro'
		);
	}

	public function register_shortcode(): void {
		add_shortcode(
			'gif_maker_pro',
			array(
				$this,
				'render_shortcode',
			)
		);
	}

	public function render_shortcode(): string {
		$settings =
			self::get_settings();

		self::enqueue_builder_assets(
			$settings
		);

		ob_start();

		$classes = array(
			'gmpro-shortcode-wrap',
			'gmpro-theme',
			(string) $settings['plugin_theme_variant'] === 'dark'
				? 'gmpro-theme-dark'
				: 'gmpro-theme-light',
		);

		echo '<div class="' .
			esc_attr(
				implode(
					' ',
					$classes
				)
			) .
			'" dir="' .
			esc_attr(
				I18n::dir()
			) .
			'">';

		if (
			! self::is_access_allowed(
				$settings
			)
		) {
			echo '<p>' .
				esc_html(
					I18n::t(
						'builder_disabled'
					)
				) .
				'</p>';
		} else {
			$this->render_builder();
		}

		echo '</div>';

		return (string) ob_get_clean();
	}

	public function render_admin_builder_page(): void {
		if (
			! current_user_can(
				'manage_options'
			)
		) {
			wp_die(
				esc_html(
					I18n::t(
						'admin_only'
					)
				)
			);
		}

		$settings =
			self::get_settings();

		$classes = array(
			'wrap',
			'gmpro-theme',
			(string) $settings['plugin_theme_variant'] === 'dark'
				? 'gmpro-theme-dark'
				: 'gmpro-theme-light',
		);

		echo '<div class="' .
			esc_attr(
				implode(
					' ',
					$classes
				)
			) .
			'" dir="' .
			esc_attr(
				I18n::dir()
			) .
			'">';

		echo '<h1>' .
			esc_html(
				I18n::t(
					'create_gifs'
				)
			) .
			'</h1>';

		$this->render_builder();

		echo '</div>';
	}

	private function render_builder(): void {
		$settings =
			self::get_settings();

		$allowedMimes =
			array_values(
				self::current_allowed_mimes(
					$settings
				)
			);

		$accept = implode(
			',',
			array_map(
				'sanitize_text_field',
				$allowedMimes
			)
		);

		$frameLayout =
			(string) (
				$settings['frame_layout'] ?? 'grid'
			) === 'slider'
				? 'slider'
				: 'grid';

		$framesPerRow = max(
			1,
			min(
				3,
				(int) (
					$settings['frames_per_row'] ?? 3
				)
			)
		);

		$shouldShowTitle = is_admin();

		$builderId = wp_unique_id(
			'gmpro-builder-'
		);

		$fileInputId =
			'gmpro-file-input-' .
			$builderId;
				?>
		<div
			class="gmpro-builder"
			<?php
			echo 'data-builder-id="' . esc_attr( $builderId ) . '" ';
			echo 'data-max-images="' . esc_attr( (string) $settings['max_images'] ) . '" ';
			echo 'data-frame-layout="' . esc_attr( $frameLayout ) . '" ';
			echo 'data-frames-per-row="' . esc_attr( (string) $framesPerRow ) . '" ';
			echo 'data-is-admin="' . ( is_admin() ? '1' : '0' ) . '" ';
			echo 'style="--gmpro-frames-per-row:' . esc_attr( (string) $framesPerRow ) . ';"';
			?>
		>
			<h2>
				<?php
				echo esc_html(
					I18n::t(
						'builder_title'
					)
				);
				?>
			</h2>

			<p class="description">
				<?php
				echo esc_html(
					I18n::t(
						'drag_help'
					)
				);
				?>
			</p>

			<div class="gmpro-field">
				<label
					<?php
					echo 'for="' . esc_attr( $fileInputId ) . '"';
					?>
				>
					<strong>
						<?php
						echo esc_html(
							I18n::t(
								'upload_images'
							)
						);
						?>
					</strong>
				</label>

				<input
					<?php
					echo 'id="' . esc_attr( $fileInputId ) . '" ';
					echo 'accept="' . esc_attr( $accept ) . '"';
					?>
					class="gmpro-file-input"
					type="file"
					multiple
				>

				<label
					class="gmpro-dropzone"
					<?php
					echo 'for="' . esc_attr( $fileInputId ) . '"';
					?>
					tabindex="0"
					role="button"
				>
					<span class="gmpro-dropzone-plus">
						+
					</span>

					<span class="gmpro-dropzone-title">
						<?php
						echo esc_html(
							I18n::t(
								'dropzone_title'
							)
						);
						?>
					</span>

					<span class="gmpro-dropzone-subtitle">
						<?php
						echo esc_html(
							I18n::t(
								'dropzone_subtitle'
							)
						);
						?>
					</span>
				</label>
			</div>

			<div class="gmpro-frames-wrap">
				<h3
					class="gmpro-frames-title"
					<?php
					echo $shouldShowTitle
						? ''
						: 'hidden';
					?>
				>
					<?php
					echo esc_html(
						I18n::t(
							'frames'
						)
					);
					?>
				</h3>

				<div
					class="gmpro-frames-slider-controls"
					hidden
				>
					<button
						type="button"
						class="button button-secondary gmpro-frames-nav gmpro-frames-prev"
						aria-label="
						<?php
						echo esc_attr(
							I18n::t(
								'previous'
							)
						);
						?>
									"
					>
						&lt;
					</button>

					<button
						type="button"
						class="button button-secondary gmpro-frames-nav gmpro-frames-next"
						aria-label="
						<?php
						echo esc_attr(
							I18n::t(
								'next'
							)
						);
						?>
									"
					>
						&gt;
					</button>
				</div>

				<div class="gmpro-frames"></div>
			</div>

			<div class="gmpro-actions">
				<button
					type="button"
					class="button button-primary gmpro-generate-btn"
				>
					<?php
					echo esc_html(
						I18n::t(
							'generate_gif'
						)
					);
					?>
				</button>

				<button
					type="button"
					class="button button-secondary gmpro-clear-btn"
					hidden
				>
					<?php
					echo esc_html(
						I18n::t(
							'clear_layers'
						)
					);
					?>
				</button>

				<span
					class="gmpro-status"
					aria-live="polite"
				></span>
			</div>

			<div class="gmpro-result"></div>
		</div>
		<?php
	}

	public static function default_settings(): array {
		return array(
			'access_mode'              => 'both',
			'max_images'               => 10,
			'allowed_formats'          => array(
				'jpg',
				'jpeg',
				'png',
				'webp',
			),
			'max_file_size_mb'         => 1,
			'max_image_width'          => 1920,
			'max_image_height'         => 1920,
			'max_total_pixels'         => 20000000,
			'max_interval_ms'          => 10000,
			'randomize_temp_filenames' => 1,
			'logged_in_daily_limit'    => 20,
			'visitor_daily_limit'      => 10,
			'upload_mode'              => 'generate',
			'frame_layout'             => 'grid',
			'frames_per_row'           => 3,
			'recaptcha_site_key'       => '',
			'recaptcha_secret_key'     => '',
			'store_gifs'               => 0,
			'plugin_theme_variant'     => 'light',
			'light_background_color'   => '#ffffff',
			'light_text_color'         => '#1d2327',
			'light_button_color'       => '#2271b1',
			'dark_background_color'    => '#101418',
			'dark_text_color'          => '#f0f3f6',
			'dark_button_color'        => '#2f81f7',
		);
	}

	public static function get_settings(): array {
		$saved = get_option(
			self::OPTION_NAME,
			array()
		);

		$saved = is_array( $saved )
			? $saved
			: array();

		$settings = wp_parse_args(
			$saved,
			self::default_settings()
		);

		return $settings;
	}

	public static function allowed_format_map(): array {
		return array(
			'jpg'  => 'image/jpeg',
			'jpeg' => 'image/jpeg',
			'png'  => 'image/png',
			'webp' => 'image/webp',
		);
	}

	public static function current_allowed_mimes(
		array $settings
	): array {
		$allowedMap =
			self::allowed_format_map();

		$mimes = array();

		foreach (
			(array) $settings['allowed_formats'] as $ext
		) {
			$ext = sanitize_key(
				(string) $ext
			);

			if (
				isset(
					$allowedMap[ $ext ]
				)
			) {
				$mimes[ $ext ] =
					$allowedMap[ $ext ];
			}
		}

		return $mimes;
	}

	public static function logs_table(): string {
		global $wpdb;

		return $wpdb->prefix .
			'gmpro_logs';
	}

	public static function media_table(): string {
		global $wpdb;

		return $wpdb->prefix .
			'gmpro_media';
	}

	public static function rate_limits_table(): string {
		global $wpdb;

		return $wpdb->prefix .
			'gmpro_rate_limits';
	}

	public static function maybe_upgrade_database(): void {
		$currentVersion =
			(string) get_option(
				self::DB_VERSION_OPTION,
				''
			);

		if (
			self::DB_VERSION !==
			$currentVersion
		) {
			self::create_tables();

			update_option(
				self::DB_VERSION_OPTION,
				self::DB_VERSION
			);
		}

		if (
			false === get_option(
				self::TOTAL_CREATED_OPTION,
				false
			)
		) {
			global $wpdb;

			$logsTable =
				self::logs_table();

			$tableExists =
				$wpdb->get_var(
					$wpdb->prepare(
						'SHOW TABLES LIKE %s',
						$logsTable
					)
				) === $logsTable;

			$existingTotal =
				$tableExists
					? (int) $wpdb->get_var(
						"SELECT COUNT(*) FROM {$logsTable}"
					)
					: 0;

			add_option(
				self::TOTAL_CREATED_OPTION,
				$existingTotal,
				'',
				false
			);
		}

		self::ensure_directories();
	}

	private static function create_tables(): void {
		global $wpdb;

		require_once ABSPATH .
			'wp-admin/includes/upgrade.php';

		$charset =
			$wpdb->get_charset_collate();

		$logs       = self::logs_table();
		$media      = self::media_table();
		$rateLimits =
			self::rate_limits_table();

		$sqlLogs = "CREATE TABLE {$logs} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            fingerprint VARCHAR(191) NOT NULL,
            user_id BIGINT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY fingerprint_created_at (fingerprint, created_at)
        ) {$charset};";

		$sqlMedia = "CREATE TABLE {$media} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            type VARCHAR(20) NOT NULL,
            original_name VARCHAR(255) NOT NULL,
            file_path TEXT NOT NULL,
            url TEXT NOT NULL,
            mime_type VARCHAR(100) NOT NULL,
            file_size BIGINT UNSIGNED NOT NULL,
            fingerprint VARCHAR(191) NULL,
            is_stored TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            expires_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY expires_at (expires_at),
            KEY type_created_at (type, created_at),
            KEY type_stored_created_at (type, is_stored, created_at)
        ) {$charset};";

		$sqlRateLimits = "CREATE TABLE {$rateLimits} (
            rate_key CHAR(64) NOT NULL,
            hits BIGINT UNSIGNED NOT NULL DEFAULT 0,
            expires_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (rate_key),
            KEY expires_at (expires_at)
        ) {$charset};";

		dbDelta( $sqlLogs );
		dbDelta( $sqlMedia );
		dbDelta( $sqlRateLimits );
	}

	private static function ensure_directories(): void {
		$directories = array(
			self::base_dir(),
			self::temp_dir(),
			self::stored_dir(),
		);

		foreach (
			$directories as $directory
		) {
			if (
				wp_mkdir_p(
					$directory
				)
			) {
				self::ensure_index_file(
					$directory
				);
			}
		}
	}

	private static function ensure_index_file(
		string $directory
	): void {
		$indexPath =
			trailingslashit(
				$directory
			) .
			'index.php';

		if ( is_file( $indexPath ) ) {
			return;
		}

		$written = file_put_contents(
			$indexPath,
			"<?php\n// Silence is golden.\n"
		);

		if ( false !== $written ) {
			@chmod(
				$indexPath,
				0644
			);
		}
	}

	public static function base_dir(): string {
		$upload = wp_upload_dir();

		return trailingslashit(
			$upload['basedir']
		) .
			'gif-maker-pro';
	}

	public static function temp_dir(): string {
		return trailingslashit(
			self::base_dir()
		) .
			'temp';
	}

	public static function stored_dir(): string {
		return trailingslashit(
			self::base_dir()
		) .
			'stored';
	}

	public static function temp_url(): string {
		$upload = wp_upload_dir();

		return trailingslashit(
			$upload['baseurl']
		) .
			'gif-maker-pro/temp';
	}

	public static function stored_url(): string {
		$upload = wp_upload_dir();

		return trailingslashit(
			$upload['baseurl']
		) .
			'gif-maker-pro/stored';
	}

	public static function is_access_allowed(
		array $settings
	): bool {
		$mode = (string) (
			$settings['access_mode'] ?? 'both'
		);

		if ( 'both' === $mode ) {
			return true;
		}

		if ( 'logged_in' === $mode ) {
			return is_user_logged_in();
		}

		if ( 'visitors' === $mode ) {
			return ! is_user_logged_in();
		}

		return true;
	}

	public static function fingerprint(): string {
		$userId =
			get_current_user_id();

		if ( $userId > 0 ) {
			return 'user:' . $userId;
		}

		$cookieName =
			'gmpro_user_token';

		$token = isset(
			$_COOKIE[ $cookieName ]
		)
			? sanitize_text_field(
				wp_unslash(
					(string) $_COOKIE[ $cookieName ]
				)
			)
			: '';

		if ( '' === $token ) {
			$token =
				wp_generate_uuid4();

			if ( ! headers_sent() ) {
				setcookie(
					$cookieName,
					$token,
					array(
						'expires'  =>
							time() +
							YEAR_IN_SECONDS,
						'path'     =>
							COOKIEPATH ?: '/',
						'domain'   =>
							COOKIE_DOMAIN ?: '',
						'secure'   =>
							is_ssl(),
						'httponly' => true,
						'samesite' => 'Lax',
					)
				);

				$_COOKIE[ $cookieName ] =
					$token;
			}
		}

		return 'guest:' .
			hash_hmac(
				'sha256',
				$token,
				wp_salt( 'auth' )
			);
	}

	public static function rate_limit_fingerprint(): string {
		$userId =
			get_current_user_id();

		if ( $userId > 0 ) {
			return 'user:' . $userId;
		}

		$userAgent = isset(
			$_SERVER['HTTP_USER_AGENT']
		)
			? sanitize_text_field(
				wp_unslash(
					(string) $_SERVER['HTTP_USER_AGENT']
				)
			)
			: '';

		return 'guest-rate:' .
			hash_hmac(
				'sha256',
				self::user_ip() .
					'|' .
					$userAgent,
				wp_salt( 'auth' )
			);
	}

	private static function user_ip(): string {
		$value = isset(
			$_SERVER['REMOTE_ADDR']
		)
			? sanitize_text_field(
				wp_unslash(
					(string) $_SERVER['REMOTE_ADDR']
				)
			)
			: '';

		return false !== filter_var(
			$value,
			FILTER_VALIDATE_IP
		)
			? $value
			: '0.0.0.0';
	}

	public static function consume_temp_upload_rate_limit(
		string $fingerprint,
		int $amount = 1,
		int $limit = 30
	): bool {
		return self::consume_atomic_rate_limit(
			'uploads',
			$fingerprint,
			$amount,
			$limit,
			time() + HOUR_IN_SECONDS
		);
	}

	public static function consume_generation_attempt_rate_limit(
		string $fingerprint,
		int $limit = 20
	): bool {
		return self::consume_atomic_rate_limit(
			'generation_attempts',
			$fingerprint,
			1,
			$limit,
			time() + HOUR_IN_SECONDS
		);
	}

	public static function reserve_daily_generation(
		string $fingerprint,
		int $limit
	): string {
		$bucket =
			'daily_generations:' .
			gmdate( 'Y-m-d' );

		$tomorrow = new \DateTimeImmutable(
			'tomorrow',
			new \DateTimeZone( 'UTC' )
		);

		return self::consume_atomic_rate_limit(
			$bucket,
			$fingerprint,
			1,
			$limit,
			$tomorrow->getTimestamp()
		)
			? $bucket
			: '';
	}

	public static function release_daily_generation(
		string $fingerprint,
		string $bucket
	): void {
		if ( '' === $bucket ) {
			return;
		}

		self::release_atomic_rate_limit(
			$bucket,
			$fingerprint,
			1
		);
	}

	private static function consume_atomic_rate_limit(
		string $bucket,
		string $fingerprint,
		int $amount,
		int $limit,
		int $expiresTimestamp
	): bool {
		global $wpdb;

		$amount = max( 1, $amount );
		$limit  = max( 1, $limit );

		if ( $amount > $limit ) {
			return false;
		}

		$now = current_time(
			'mysql',
			true
		);

		$expiresAt = gmdate(
			'Y-m-d H:i:s',
			max(
				time() + 1,
				$expiresTimestamp
			)
		);

		$rateKey = hash(
			'sha256',
			$bucket . '|' . $fingerprint
		);

		$table = self::rate_limits_table();

		$initialized = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (rate_key, hits, expires_at, updated_at)
                VALUES (%s, 0, %s, %s)
                ON DUPLICATE KEY UPDATE
                    hits = IF(expires_at <= %s, 0, hits),
                    expires_at = IF(expires_at <= %s, %s, expires_at),
                    updated_at = %s",
				$rateKey,
				$expiresAt,
				$now,
				$now,
				$now,
				$expiresAt,
				$now
			)
		);

		if ( false === $initialized ) {
			return false;
		}

		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table}
                SET hits = hits + %d,
                    updated_at = %s
                WHERE rate_key = %s
                    AND expires_at > %s
                    AND hits + %d <= %d",
				$amount,
				$now,
				$rateKey,
				$now,
				$amount,
				$limit
			)
		);

		return 1 === $updated;
	}

	private static function release_atomic_rate_limit(
		string $bucket,
		string $fingerprint,
		int $amount
	): void {
		global $wpdb;

		$rateKey = hash(
			'sha256',
			$bucket . '|' . $fingerprint
		);

		$table = self::rate_limits_table();

		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table}
                SET hits = GREATEST(0, hits - %d),
                    updated_at = %s
                WHERE rate_key = %s",
				max( 1, $amount ),
				current_time(
					'mysql',
					true
				),
				$rateKey
			)
		);
	}

	public static function current_daily_limit(
		array $settings
	): int {
		if ( is_user_logged_in() ) {
			return max(
				1,
				(int) (
					$settings['logged_in_daily_limit'] ??
					self::default_settings()['logged_in_daily_limit']
				)
			);
		}

		return max(
			1,
			(int) (
				$settings['visitor_daily_limit'] ??
				self::default_settings()['visitor_daily_limit']
			)
		);
	}

	public static function insert_log(
		string $fingerprint
	): bool {
		global $wpdb;

		return false !== $wpdb->insert(
			self::logs_table(),
			array(
				'fingerprint' =>
					$fingerprint,
				'user_id'     =>
					get_current_user_id()
						?: null,
				'created_at'  =>
					current_time(
						'mysql',
						true
					),
			),
			array(
				'%s',
				'%d',
				'%s',
			)
		);
	}

	public static function insert_media_record(
		string $type,
		string $originalName,
		string $filePath,
		string $url,
		string $mimeType,
		int $fileSize,
		string $fingerprint,
		bool $isStored = false
	): bool {
		global $wpdb;

		$createdAt = current_time(
			'mysql',
			true
		);

		$expiresAt = $isStored
			? null
			: gmdate(
				'Y-m-d H:i:s',
				time() + DAY_IN_SECONDS
			);

		return false !== $wpdb->insert(
			self::media_table(),
			array(
				'type'          => $type,
				'original_name' =>
					$originalName,
				'file_path'     =>
					$filePath,
				'url'           => $url,
				'mime_type'     =>
					$mimeType,
				'file_size'     =>
					$fileSize,
				'fingerprint'   =>
					$fingerprint,
				'is_stored'     =>
					$isStored ? 1 : 0,
				'created_at'    =>
					$createdAt,
				'expires_at'    =>
					$expiresAt,
			),
			array(
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%d',
				'%s',
				'%d',
				'%s',
				'%s',
			)
		);
	}

	public static function get_media_items(
		int $page = 1,
		int $perPage = 10
	): array {
		global $wpdb;

		$page    = max( 1, $page );
		$perPage = max( 1, $perPage );

		$offset =
			( $page - 1 ) *
			$perPage;

		$sql = $wpdb->prepare(
			'SELECT * FROM ' .
				self::media_table() .
				' WHERE type = %s ORDER BY created_at DESC LIMIT %d OFFSET %d',
			'gif',
			$perPage,
			$offset
		);

		return $wpdb->get_results(
			$sql
		) ?: array();
	}

	public static function get_total_gifs(): int {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' .
					self::media_table() .
					' WHERE type = %s',
				'gif'
			)
		);
	}

	public static function get_total_created_gifs(): int {
		return max(
			0,
			(int) get_option(
				self::TOTAL_CREATED_OPTION,
				0
			)
		);
	}

	public static function increment_total_created_gifs(): void {
		update_option(
			self::TOTAL_CREATED_OPTION,
			self::get_total_created_gifs() +
				1,
			false
		);
	}

	public static function get_requirements_report(): array {
		$settings =
			self::get_settings();

		$phpVersion = PHP_VERSION;

		$gdLoaded =
			extension_loaded( 'gd' );

		$imagickLoaded =
			extension_loaded( 'imagick' );

		$memoryLimit =
			self::normalizeSize(
				(string) ini_get(
					'memory_limit'
				)
			);

		$uploadMax =
			self::normalizeSize(
				(string) ini_get(
					'upload_max_filesize'
				)
			);

		$postMax =
			self::normalizeSize(
				(string) ini_get(
					'post_max_size'
				)
			);

		$requiredUpload =
			max(
				1,
				(int) $settings['max_file_size_mb']
			) *
			MB_IN_BYTES;

		$requiredPost =
			$requiredUpload *
				max(
					2,
					(int) $settings['max_images']
				) +
			MB_IN_BYTES;

		$requiredMemory =
			GifGenerator::configuredMemoryRequirement(
				$settings
			);

		return array(
			array(
				'label'    =>
					I18n::t(
						'php_version'
					),
				'required' => '8.0+',
				'current'  =>
					$phpVersion,
				'ok'       =>
					version_compare(
						$phpVersion,
						'8.0.0',
						'>='
					),
			),
			array(
				'label'    =>
					I18n::t(
						'graphics_engine'
					),
				'required' =>
					I18n::t(
						'graphics_engine_required'
					),
				'current'  =>
					sprintf(
						I18n::t(
							'graphics_engine_current'
						),
						$gdLoaded
							? I18n::t( 'ok' )
							: I18n::t(
								'not_ok'
							),
						$imagickLoaded
							? I18n::t( 'ok' )
							: I18n::t(
								'not_ok'
							)
					),
				'ok'       =>
					$gdLoaded ||
					$imagickLoaded,
			),
			array(
				'label'    =>
					I18n::t(
						'memory_limit'
					),
				'required' =>
					self::formatBytes(
						$requiredMemory
					) .
					'+',
				'current'  =>
					(string) ini_get(
						'memory_limit'
					),
				'ok'       =>
					-1 === $memoryLimit ||
					$memoryLimit >=
						$requiredMemory,
			),
			array(
				'label'    =>
					I18n::t(
						'upload_max_filesize'
					),
				'required' =>
					self::formatBytes(
						$requiredUpload
					) .
					'+',
				'current'  =>
					(string) ini_get(
						'upload_max_filesize'
					),
				'ok'       =>
					$uploadMax >=
					$requiredUpload,
			),
			array(
				'label'    =>
					I18n::t(
						'post_max_size'
					),
				'required' =>
					self::formatBytes(
						$requiredPost
					) .
					'+',
				'current'  =>
					(string) ini_get(
						'post_max_size'
					),
				'ok'       =>
					$postMax >=
					$requiredPost,
			),
		);
	}

	private static function formatBytes( int $bytes ): string {
		if ( $bytes >= GB_IN_BYTES ) {
			return (string) ( (int) ceil( $bytes / GB_IN_BYTES ) ) . 'G';
		}

		if ( $bytes >= MB_IN_BYTES ) {
			return (string) ( (int) ceil( $bytes / MB_IN_BYTES ) ) . 'M';
		}

		if ( $bytes >= KB_IN_BYTES ) {
			return (string) ( (int) ceil( $bytes / KB_IN_BYTES ) ) . 'K';
		}

		return (string) max( 0, $bytes );
	}

	private static function normalizeSize(
		string $value
	): int {
		$value = trim( $value );

		if ( '-1' === $value ) {
			return -1;
		}

		$unit = strtolower(
			substr(
				$value,
				-1
			)
		);

		$number = (float) $value;

		return match ( $unit ) {
			'g' => (int) round(
				$number *
					1024 *
					1024 *
					1024
			),
			'm' => (int) round(
				$number *
					1024 *
					1024
			),
			'k' => (int) round(
				$number *
					1024
			),
			default => (int) round(
				$number
			),
		};
	}

	public static function cleanup_expired_files(): void {
		global $wpdb;

		$now = current_time(
			'mysql',
			true
		);

		$rows =
			$wpdb->get_results(
				$wpdb->prepare(
					'SELECT id, file_path FROM ' .
						self::media_table() .
						' WHERE type = %s AND is_stored = 0 AND expires_at IS NOT NULL AND expires_at <= %s',
					'gif',
					$now
				)
			) ?: array();

		foreach ( $rows as $row ) {
			$filePath =
				! empty(
					$row->file_path
				)
					? (string) $row->file_path
					: '';

			$fileRemoved =
				'' === $filePath ||
				! is_file( $filePath ) ||
				self::delete_file_safely(
					$filePath
				);

			if ( ! $fileRemoved ) {
				continue;
			}

			$wpdb->delete(
				self::media_table(),
				array(
					'id' =>
						(int) $row->id,
				),
				array(
					'%d',
				)
			);
		}

		self::cleanup_temp_directory_only(
			time() - DAY_IN_SECONDS
		);

		$wpdb->query(
			$wpdb->prepare(
				'DELETE FROM ' .
					self::logs_table() .
					' WHERE created_at < %s',
				gmdate(
					'Y-m-d H:i:s',
					strtotime( '-30 days' )
				)
			)
		);

		$wpdb->query(
			$wpdb->prepare(
				'DELETE FROM ' .
					self::rate_limits_table() .
					' WHERE expires_at < %s',
				current_time(
					'mysql',
					true
				)
			)
		);
	}

	public static function recaptcha_is_configured(
		array $settings
	): bool {
		return '' !== trim(
			(string) (
				$settings['recaptcha_site_key'] ?? ''
			)
		) &&
			'' !== trim(
				(string) (
					$settings['recaptcha_secret_key'] ?? ''
				)
			);
	}

	public static function passes_captcha(
		array $settings,
		string $token,
		string $expectedAction
	): bool {
		$siteKey = trim(
			(string) (
				$settings['recaptcha_site_key'] ?? ''
			)
		);

		$secretKey = trim(
			(string) (
				$settings['recaptcha_secret_key'] ?? ''
			)
		);

		if (
			'' === $siteKey &&
			'' === $secretKey
		) {
			return true;
		}

		if (
			'' === $siteKey ||
			'' === $secretKey
		) {
			return false;
		}

		if (
			'' === $token ||
			'' === $expectedAction
		) {
			return false;
		}

		$response = wp_remote_post(
			'https://www.google.com/recaptcha/api/siteverify',
			array(
				'timeout' => 15,
				'body'    => array(
					'secret'   =>
						$secretKey,
					'response' =>
						$token,
					'remoteip' =>
						self::user_ip(),
				),
			)
		);

		if (
			is_wp_error(
				$response
			)
		) {
			return false;
		}

		$json = json_decode(
			wp_remote_retrieve_body(
				$response
			),
			true
		);

		if ( ! is_array( $json ) ) {
			return false;
		}

		$action = (string) (
			$json['action'] ?? ''
		);

		return ! empty(
			$json['success']
		) &&
			(float) (
				$json['score'] ?? 0.0
			) >= 0.3 &&
			hash_equals(
				$expectedAction,
				$action
			);
	}

	public static function sign_temp_token(
		string $token,
		string $fingerprint
	): string {
		return hash_hmac(
			'sha256',
			$fingerprint .
				'|' .
				$token,
			wp_salt( 'auth' )
		);
	}

	public static function verify_temp_token_signature(
		string $token,
		string $signature,
		string $fingerprint
	): bool {
		return hash_equals(
			self::sign_temp_token(
				$token,
				$fingerprint
			),
			$signature
		);
	}

	public static function detect_image_mime(
		string $path
	): string {
		if (
			! is_file( $path ) ||
			! is_readable( $path )
		) {
			return '';
		}

		$mime = wp_get_image_mime(
			$path
		);

		return is_string( $mime )
			? $mime
			: '';
	}

	public static function is_managed_file_path(
		string $path,
		string $withinDir = ''
	): bool {
		if ( '' === $path ) {
			return false;
		}

		$dir = '' !== $withinDir
			? $withinDir
			: self::base_dir();

		$realDir  = realpath( $dir );
		$realPath = realpath( $path );

		if (
			false === $realDir ||
			false === $realPath
		) {
			return false;
		}

		$normalizedDir =
			wp_normalize_path(
				trailingslashit(
					$realDir
				)
			);

		$normalizedPath =
			wp_normalize_path(
				$realPath
			);

		return str_starts_with(
			$normalizedPath,
			$normalizedDir
		);
	}

	public static function delete_file_safely(
		string $path
	): bool {
		if (
			! self::is_managed_file_path(
				$path
			) ||
			! is_file( $path )
		) {
			return false;
		}

		$result = wp_delete_file(
			$path
		);

		if ( is_bool( $result ) ) {
			return $result;
		}

		return ! is_file( $path );
	}

	private static function cleanup_temp_directory_only(
		int $cutoff
	): void {
		$directory =
			self::temp_dir();

		if ( ! is_dir( $directory ) ) {
			return;
		}

		$iterator =
			new \FilesystemIterator(
				$directory,
				\FilesystemIterator::SKIP_DOTS
			);

		foreach ( $iterator as $item ) {
			if (
				! $item->isFile() ||
				'index.php' ===
					$item->getFilename()
			) {
				continue;
			}

			$path =
				$item->getPathname();

			if (
				$item->getMTime() <=
					$cutoff &&
				self::is_managed_file_path(
					$path,
					$directory
				)
			) {
				self::delete_file_safely(
					$path
				);
			}
		}
	}

	private static function sanitize_color(
		string $color,
		string $fallback
	): string {
		$sanitized =
			sanitize_hex_color(
				$color
			);

		return is_string( $sanitized )
			? $sanitized
			: $fallback;
	}

	private static function build_plugin_style_css(
		array $settings
	): string {
		$defaults =
			self::default_settings();

		$lightBackground =
			self::sanitize_color(
				(string) (
					$settings['light_background_color'] ?? ''
				),
				(string) $defaults['light_background_color']
			);

		$lightText =
			self::sanitize_color(
				(string) (
					$settings['light_text_color'] ?? ''
				),
				(string) $defaults['light_text_color']
			);

		$lightButton =
			self::sanitize_color(
				(string) (
					$settings['light_button_color'] ?? ''
				),
				(string) $defaults['light_button_color']
			);

		$darkBackground =
			self::sanitize_color(
				(string) (
					$settings['dark_background_color'] ?? ''
				),
				(string) $defaults['dark_background_color']
			);

		$darkText =
			self::sanitize_color(
				(string) (
					$settings['dark_text_color'] ?? ''
				),
				(string) $defaults['dark_text_color']
			);

		$darkButton =
			self::sanitize_color(
				(string) (
					$settings['dark_button_color'] ?? ''
				),
				(string) $defaults['dark_button_color']
			);

		return "
            .gmpro-theme-light {
                --gmpro-bg: {$lightBackground};
                --gmpro-text: {$lightText};
                --gmpro-button: {$lightButton};
            }

            .gmpro-theme-dark {
                --gmpro-bg: {$darkBackground};
                --gmpro-text: {$darkText};
                --gmpro-button: {$darkButton};
            }
        ";
	}
}