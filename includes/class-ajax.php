<?php
declare(strict_types=1);

namespace GMPro;

if ( ! defined( 'ABSPATH' ) ) {
	exit();
}

final class Ajax {

	private static string $last_upload_error =
		'';

	public static function register(): void {
		add_action(
			'wp_ajax_gmpro_generate',
			array(
				self::class,
				'generate',
			)
		);

		add_action(
			'wp_ajax_nopriv_gmpro_generate',
			array(
				self::class,
				'generate',
			)
		);

		add_action(
			'wp_ajax_gmpro_upload_temp',
			array(
				self::class,
				'upload_temp',
			)
		);

		add_action(
			'wp_ajax_nopriv_gmpro_upload_temp',
			array(
				self::class,
				'upload_temp',
			)
		);

		add_action(
			'wp_ajax_gmpro_clear_temp',
			array(
				self::class,
				'clear_temp',
			)
		);

		add_action(
			'wp_ajax_nopriv_gmpro_clear_temp',
			array(
				self::class,
				'clear_temp',
			)
		);

		add_action(
			'wp_ajax_gmpro_delete_media',
			array(
				self::class,
				'delete_media',
			)
		);

		add_action(
			'wp_ajax_gmpro_delete_media_bulk',
			array(
				self::class,
				'delete_media_bulk',
			)
		);
	}

	public static function upload_temp(): void {
		check_ajax_referer(
			'gmpro_generate_nonce',
			'nonce'
		);

		$settings =
			Plugin::get_settings();

		if (
			! Plugin::is_access_allowed(
				$settings
			)
		) {
			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'permission_error'
						),
				),
				403
			);
		}

		if (
			(string) (
				$settings['upload_mode'] ?? 'generate'
			) !== 'immediate'
		) {
			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'upload_mode_error'
						),
				),
				403
			);
		}

		$captchaToken = isset(
			$_POST['captcha_token']
		)
			? sanitize_text_field(
				wp_unslash(
					(string) $_POST['captcha_token']
				)
			)
			: '';

		if (
			! Plugin::passes_captcha(
				$settings,
				$captchaToken,
				'gmpro_upload_temp'
			)
		) {
			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'captcha_error'
						),
				),
				403
			);
		}

		$files =
			self::normalize_files_array(
				$_FILES['files'] ?? array()
			);

		if ( array() === $files ) {
			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'upload_first'
						),
				),
				422
			);
		}

		if (
			count( $files ) >
			(int) $settings['max_images']
		) {
			wp_send_json_error(
				array(
					'message' =>
						sprintf(
							I18n::t(
								'max_files_error_with_count'
							),
							(int) $settings['max_images']
						),
				),
				422
			);
		}

		$fingerprint =
			Plugin::fingerprint();

		$rateFingerprint =
			Plugin::rate_limit_fingerprint();

		$uploadCount =
			count( $files );

		if (
			! Plugin::consume_temp_upload_rate_limit(
				$rateFingerprint,
				$uploadCount
			)
		) {
			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'upload_rate_limit_error'
						),
				),
				429
			);
		}

		$allowedMimes =
			Plugin::current_allowed_mimes(
				$settings
			);

		$uploaded    = array();
		$totalPixels = 0;

		foreach ( $files as $file ) {
			$validated =
				self::validate_uploaded_image(
					$file,
					$settings,
					$allowedMimes
				);

			if (
				! $validated['success']
			) {
				self::cleanup_uploaded_records(
					$uploaded
				);

				$errorKey =
					(string) $validated['error_key'];

				$message =
					'upload_temp_failed' ===
					$errorKey
						? self::upload_failure_message()
						: I18n::t(
							$errorKey
						);

				wp_send_json_error(
					array(
						'message' =>
							$message,
					),
					(int) $validated['status']
				);
			}

			$totalPixels +=
				(int) $validated['pixels'];

			if (
				self::total_pixels_limit_reached(
					$totalPixels,
					$settings
				)
			) {
				self::cleanup_uploaded_records(
					$uploaded
				);

				wp_send_json_error(
					array(
						'message' =>
							I18n::t(
								'total_pixels_limit_error'
							),
					),
					422
				);
			}

			$originalName =
				(string) $validated['original_name'];

			$destination =
				self::move_uploaded_image_to_temp(
					$file,
					$allowedMimes,
					$settings
				);

			if ( '' === $destination ) {
				self::cleanup_uploaded_records(
					$uploaded
				);

				wp_send_json_error(
					array(
						'message' =>
							self::upload_failure_message(),
					),
					500
				);
			}

			$mime =
				Plugin::detect_image_mime(
					$destination
				);

			if (
				'' === $mime ||
				! in_array(
					$mime,
					$allowedMimes,
					true
				)
			) {
				Plugin::delete_file_safely(
					$destination
				);

				self::cleanup_uploaded_records(
					$uploaded
				);

				wp_send_json_error(
					array(
						'message' =>
							I18n::t(
								'allowed_types_error'
							),
					),
					422
				);
			}

			$token = basename(
				$destination
			);

			$uploaded[] = array(
				'token'     => $token,
				'signature' =>
					Plugin::sign_temp_token(
						$token,
						$fingerprint
					),
				'name'      =>
					$originalName,
			);
		}

		wp_send_json_success(
			array(
				'files' => $uploaded,
			)
		);
	}

	public static function clear_temp(): void {
		check_ajax_referer(
			'gmpro_generate_nonce',
			'nonce'
		);

		$settings =
			Plugin::get_settings();

		if (
			! Plugin::is_access_allowed(
				$settings
			)
		) {
			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'permission_error'
						),
				),
				403
			);
		}

		$tempTokens = isset(
			$_POST['temp_tokens']
		)
			? (array) wp_unslash(
				$_POST['temp_tokens']
			)
			: array();

		$tempSignatures = isset(
			$_POST['temp_signatures']
		)
			? (array) wp_unslash(
				$_POST['temp_signatures']
			)
			: array();

		if (
			array() === $tempTokens ||
			count( $tempTokens ) !==
				count( $tempSignatures )
		) {
			wp_send_json_success(
				array(
					'cleared' => 0,
				)
			);
		}

		$fingerprint =
			Plugin::fingerprint();

		$tempDir =
			Plugin::temp_dir();

		$cleared = 0;

		foreach (
			$tempTokens as
			$index => $token
		) {
			$token =
				sanitize_file_name(
					(string) $token
				);

			$signature =
				sanitize_text_field(
					(string) (
						$tempSignatures[ $index ] ?? ''
					)
				);

			if (
				'' === $token ||
				'' === $signature
			) {
				continue;
			}

			if (
				! Plugin::verify_temp_token_signature(
					$token,
					$signature,
					$fingerprint
				)
			) {
				continue;
			}

			$path =
				trailingslashit(
					$tempDir
				) .
				$token;

			if (
				Plugin::is_managed_file_path(
					$path,
					$tempDir
				) &&
				is_file( $path ) &&
				Plugin::delete_file_safely(
					$path
				)
			) {
				++$cleared;
			}
		}

		wp_send_json_success(
			array(
				'cleared' => $cleared,
			)
		);
	}

	public static function generate(): void {
		check_ajax_referer(
			'gmpro_generate_nonce',
			'nonce'
		);

		$settings =
			Plugin::get_settings();

		if (
			! Plugin::is_access_allowed(
				$settings
			)
		) {
			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'permission_error'
						),
				),
				403
			);
		}

		$captchaToken = isset(
			$_POST['captcha_token']
		)
			? sanitize_text_field(
				wp_unslash(
					(string) $_POST['captcha_token']
				)
			)
			: '';

		if (
			! Plugin::passes_captcha(
				$settings,
				$captchaToken,
				'gmpro_generate'
			)
		) {
			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'captcha_error'
						),
				),
				403
			);
		}

		$fingerprint =
			Plugin::fingerprint();

		$rateFingerprint =
			Plugin::rate_limit_fingerprint();

		$dailyLimit =
			Plugin::current_daily_limit(
				$settings
			);

		if (
			! Plugin::consume_generation_attempt_rate_limit(
				$rateFingerprint
			)
		) {
			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'generation_attempt_rate_limit_error'
						),
				),
				429
			);
		}

		$intervals = isset(
			$_POST['intervals']
		)
			? (array) wp_unslash(
				$_POST['intervals']
			)
			: array();

		$tempTokens = isset(
			$_POST['temp_tokens']
		)
			? (array) wp_unslash(
				$_POST['temp_tokens']
			)
			: array();

		$tempSignatures = isset(
			$_POST['temp_signatures']
		)
			? (array) wp_unslash(
				$_POST['temp_signatures']
			)
			: array();

		$usingTempTokens =
			array() !== $tempTokens;

		$prepared = array();

		$allowedMimes =
			Plugin::current_allowed_mimes(
				$settings
			);

		$tempDir =
			Plugin::temp_dir();

		$totalPixels = 0;

		if (
			! wp_mkdir_p(
				$tempDir
			) ||
			! is_writable(
				$tempDir
			)
		) {
			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'generation_write_error'
						),
				),
				500
			);
		}

		if ( $usingTempTokens ) {
			if (
				(string) (
					$settings['upload_mode'] ?? 'generate'
				) !== 'immediate'
			) {
				wp_send_json_error(
					array(
						'message' =>
							I18n::t(
								'upload_mode_error'
							),
					),
					403
				);
			}

			if (
				count( $tempTokens ) < 2
			) {
				wp_send_json_error(
					array(
						'message' =>
							I18n::t(
								'upload_first'
							),
					),
					422
				);
			}

			if (
				count( $tempTokens ) >
				(int) $settings['max_images']
			) {
				wp_send_json_error(
					array(
						'message' =>
							sprintf(
								I18n::t(
									'max_files_error_with_count'
								),
								(int) $settings['max_images']
							),
					),
					422
				);
			}

			if (
				count( $tempTokens ) !==
					count( $intervals ) ||
				count( $tempTokens ) !==
					count( $tempSignatures )
			) {
				wp_send_json_error(
					array(
						'message' =>
							I18n::t(
								'generation_invalid_input_error'
							),
					),
					422
				);
			}

			foreach (
				$tempTokens as
				$index => $token
			) {
				$token =
					sanitize_file_name(
						(string) $token
					);

				$signature =
					sanitize_text_field(
						(string) (
							$tempSignatures[ $index ] ?? ''
						)
					);

				if (
					'' === $token ||
					'' === $signature ||
					! Plugin::verify_temp_token_signature(
						$token,
						$signature,
						$fingerprint
					)
				) {
					wp_send_json_error(
						array(
							'message' =>
								I18n::t(
									'invalid_temp_token_error'
								),
						),
						403
					);
				}

				$path =
					trailingslashit(
						$tempDir
					) .
					$token;

				if (
					! Plugin::is_managed_file_path(
						$path,
						$tempDir
					) ||
					! is_file( $path )
				) {
					wp_send_json_error(
						array(
							'message' =>
								I18n::t(
									'invalid_temp_token_error'
								),
						),
						422
					);
				}

				$mime =
					Plugin::detect_image_mime(
						$path
					);

				if (
					'' === $mime ||
					! in_array(
						$mime,
						$allowedMimes,
						true
					)
				) {
					wp_send_json_error(
						array(
							'message' =>
								I18n::t(
									'allowed_types_error'
								),
						),
						422
					);
				}

				$imageValidation =
					self::validate_existing_image_file(
						$path,
						$settings
					);

				if (
					! $imageValidation['success']
				) {
					wp_send_json_error(
						array(
							'message' =>
								I18n::t(
									(string) $imageValidation['error_key']
								),
						),
						(int) $imageValidation['status']
					);
				}

				$totalPixels +=
					(int) $imageValidation['pixels'];

				if (
					self::total_pixels_limit_reached(
						$totalPixels,
						$settings
					)
				) {
					wp_send_json_error(
						array(
							'message' =>
								I18n::t(
									'total_pixels_limit_error'
								),
						),
						422
					);
				}

				$interval =
					self::normalize_interval(
						$intervals[ $index ] ?? null,
						$settings
					);

				if (
					null === $interval
				) {
					wp_send_json_error(
						array(
							'message' =>
								I18n::t(
									'interval_limit_error'
								),
						),
						422
					);
				}

				$prepared[] = array(
					'path'     => $path,
					'interval' =>
						$interval,
				);
			}
		} else {
			$files =
				self::normalize_files_array(
					$_FILES['files'] ?? array()
				);

			if ( count( $files ) < 2 ) {
				wp_send_json_error(
					array(
						'message' =>
							I18n::t(
								'upload_first'
							),
					),
					422
				);
			}

			if (
				count( $files ) >
				(int) $settings['max_images']
			) {
				wp_send_json_error(
					array(
						'message' =>
							sprintf(
								I18n::t(
									'max_files_error_with_count'
								),
								(int) $settings['max_images']
							),
					),
					422
				);
			}

			if (
				count( $files ) !==
				count( $intervals )
			) {
				wp_send_json_error(
					array(
						'message' =>
							I18n::t(
								'generation_invalid_input_error'
							),
					),
					422
				);
			}

			foreach (
				$files as
				$index => $file
			) {
				$validated =
					self::validate_uploaded_image(
						$file,
						$settings,
						$allowedMimes
					);

				if (
					! $validated['success']
				) {
					self::cleanup_prepared(
						$prepared
					);

					$errorKey =
						(string) $validated['error_key'];

					$message =
						'upload_temp_failed' ===
						$errorKey
							? self::upload_failure_message()
							: I18n::t(
								$errorKey
							);

					wp_send_json_error(
						array(
							'message' =>
								$message,
						),
						(int) $validated['status']
					);
				}

				$totalPixels +=
					(int) $validated['pixels'];

				if (
					self::total_pixels_limit_reached(
						$totalPixels,
						$settings
					)
				) {
					self::cleanup_prepared(
						$prepared
					);

					wp_send_json_error(
						array(
							'message' =>
								I18n::t(
									'total_pixels_limit_error'
								),
						),
						422
					);
				}

				$destination =
					self::move_uploaded_image_to_temp(
						$file,
						$allowedMimes,
						$settings
					);

				if (
					'' === $destination
				) {
					self::cleanup_prepared(
						$prepared
					);

					wp_send_json_error(
						array(
							'message' =>
								self::upload_failure_message(),
						),
						500
					);
				}

				$mime =
					Plugin::detect_image_mime(
						$destination
					);

				if (
					'' === $mime ||
					! in_array(
						$mime,
						$allowedMimes,
						true
					)
				) {
					Plugin::delete_file_safely(
						$destination
					);

					self::cleanup_prepared(
						$prepared
					);

					wp_send_json_error(
						array(
							'message' =>
								I18n::t(
									'allowed_types_error'
								),
						),
						422
					);
				}

				$interval =
					self::normalize_interval(
						$intervals[ $index ] ?? null,
						$settings
					);

				if (
					null === $interval
				) {
					Plugin::delete_file_safely(
						$destination
					);

					self::cleanup_prepared(
						$prepared
					);

					wp_send_json_error(
						array(
							'message' =>
								I18n::t(
									'interval_limit_error'
								),
						),
						422
					);
				}

				$prepared[] = array(
					'path'     =>
						$destination,
					'interval' =>
						$interval,
				);
			}
		}

		$storeGif =
			(bool) $settings['store_gifs'];

		$gifFileName =
			wp_generate_uuid4() .
			'.gif';

		$gifDir = $storeGif
			? Plugin::stored_dir()
			: Plugin::temp_dir();

		$gifUrlBase = $storeGif
			? Plugin::stored_url()
			: Plugin::temp_url();

		if (
			! wp_mkdir_p(
				$gifDir
			) ||
			! is_writable(
				$gifDir
			)
		) {
			if ( ! $usingTempTokens ) {
				self::cleanup_prepared(
					$prepared
				);
			}

			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'generation_write_error'
						),
				),
				500
			);
		}

		$gifPath =
			trailingslashit(
				$gifDir
			) .
			$gifFileName;

		$gifUrl =
			trailingslashit(
				$gifUrlBase
			) .
			$gifFileName;

		$dailyReservation =
			Plugin::reserve_daily_generation(
				$rateFingerprint,
				$dailyLimit
			);

		if ( '' === $dailyReservation ) {
			if ( ! $usingTempTokens ) {
				self::cleanup_prepared(
					$prepared
				);
			}

			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'rate_limit_error'
						),
				),
				429
			);
		}

		$result =
			GifGenerator::generate(
				array_map(
					static fn(
						array $row
					): string => $row['path'],
					$prepared
				),
				array_map(
					static fn(
						array $row
					): int => $row['interval'],
					$prepared
				),
				$gifPath,
				$settings
			);

		if (
			empty(
				$result['success']
			)
		) {
			Plugin::release_daily_generation(
				$rateFingerprint,
				$dailyReservation
			);

			if ( is_file( $gifPath ) ) {
				Plugin::delete_file_safely(
					$gifPath
				);
			}

			if ( ! $usingTempTokens ) {
				self::cleanup_prepared(
					$prepared
				);
			}

			$errorKey =
				! empty(
					$result['error_key']
				)
					? (string) $result['error_key']
					: 'generation_error';

			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							$errorKey
						),
				),
				500
			);
		}

		$fileSize = is_file(
			$gifPath
		)
			? (int) filesize(
				$gifPath
			)
			: 0;

		$recorded =
			Plugin::insert_media_record(
				type: 'gif',
				originalName:
					$gifFileName,
				filePath:
					$gifPath,
				url:
					$gifUrl,
				mimeType:
					'image/gif',
				fileSize:
					$fileSize,
				fingerprint:
					$fingerprint,
				isStored:
					$storeGif
			);

		if ( ! $recorded ) {
			Plugin::release_daily_generation(
				$rateFingerprint,
				$dailyReservation
			);

			if ( is_file( $gifPath ) ) {
				Plugin::delete_file_safely(
					$gifPath
				);
			}

			if ( ! $usingTempTokens ) {
				self::cleanup_prepared(
					$prepared
				);
			}

			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'database_error'
						),
				),
				500
			);
		}

		if ( ! $usingTempTokens ) {
			self::cleanup_prepared(
				$prepared
			);
		}

		if (
			! Plugin::insert_log(
				$rateFingerprint
			)
		) {
			if (
				defined( 'WP_DEBUG' ) &&
				WP_DEBUG
			) {
				error_log(
					'[Gif Maker Pro] Failed to write the rate-limit log.'
				);
			}
		}

		Plugin::increment_total_created_gifs();

		wp_send_json_success(
			array(
				'download_url' =>
					$gifUrl,
				'filename'     =>
					$gifFileName,
			)
		);
	}

	public static function delete_media(): void {
		if (
			! current_user_can(
				'manage_options'
			)
		) {
			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'permission_error'
						),
				),
				403
			);
		}

		check_ajax_referer(
			'gmpro_admin_nonce',
			'nonce'
		);

		$id = isset(
			$_POST['id']
		)
			? (int) wp_unslash(
				$_POST['id']
			)
			: 0;

		if ( $id < 1 ) {
			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'generation_invalid_input_error'
						),
				),
				422
			);
		}

		global $wpdb;

		$table =
			Plugin::media_table();

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is controlled internally.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE id = %d",
				$id
			)
		);

		if ( ! $row ) {
			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'media_not_found_error'
						),
				),
				404
			);
		}

		$filePath =
			! empty(
				$row->file_path
			)
				? (string) $row->file_path
				: '';

		if (
			! self::delete_media_file(
				$filePath
			)
		) {
			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'delete_file_error'
						),
				),
				500
			);
		}

		$deleted = $wpdb->delete(
			$table,
			array(
				'id' => $id,
			),
			array(
				'%d',
			)
		);

		if ( false === $deleted ) {
			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'database_error'
						),
				),
				500
			);
		}

		wp_send_json_success(
			array(
				'message' =>
					I18n::t(
						'deleted'
					),
			)
		);
	}

	public static function delete_media_bulk(): void {
		if (
			! current_user_can(
				'manage_options'
			)
		) {
			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'permission_error'
						),
				),
				403
			);
		}

		check_ajax_referer(
			'gmpro_admin_nonce',
			'nonce'
		);

		$ids = isset(
			$_POST['ids']
		)
			? (array) wp_unslash(
				$_POST['ids']
			)
			: array();

		$ids = array_values(
			array_filter(
				array_map(
					'intval',
					$ids
				),
				static fn(
					int $id
				): bool => $id > 0
			)
		);

		if ( array() === $ids ) {
			wp_send_json_error(
				array(
					'message' =>
						I18n::t(
							'generation_invalid_input_error'
						),
				),
				422
			);
		}

		global $wpdb;

		$table =
			Plugin::media_table();

		$deletedCount = 0;
		$failedCount  = 0;

		foreach ( $ids as $id ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is controlled internally.
			$row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE id = %d",
					$id
				)
			);

			if ( ! $row ) {
				continue;
			}

			$filePath =
				! empty(
					$row->file_path
				)
					? (string) $row->file_path
					: '';

			if (
				! self::delete_media_file(
					$filePath
				)
			) {
				++$failedCount;
				continue;
			}

			$deleted =
				$wpdb->delete(
					$table,
					array(
						'id' => $id,
					),
					array(
						'%d',
					)
				);

			if (
				false === $deleted
			) {
				++$failedCount;
				continue;
			}

			++$deletedCount;
		}

		if ( $failedCount > 0 ) {
			wp_send_json_error(
				array(
					'message' =>
						sprintf(
							I18n::t(
								'bulk_delete_partial'
							),
							$deletedCount,
							$failedCount
						),
					'deleted' =>
						$deletedCount,
					'failed'  =>
						$failedCount,
				),
				500
			);
		}

		wp_send_json_success(
			array(
				'message' =>
					I18n::t(
						'deleted'
					),
				'deleted' =>
					$deletedCount,
			)
		);
	}

	private static function delete_media_file(
		string $filePath
	): bool {
		if (
			'' === $filePath ||
			! is_file( $filePath )
		) {
			return true;
		}

		if (
			! Plugin::is_managed_file_path(
				$filePath
			)
		) {
			return false;
		}

		return Plugin::delete_file_safely(
			$filePath
		);
	}

	private static function move_uploaded_image_to_temp(
		array $file,
		array $allowedMimes,
		array $settings
	): string {
		require_once ABSPATH .
			'wp-admin/includes/file.php';

		self::$last_upload_error =
			'';

		$uploadDir =
			wp_upload_dir();

		if (
			! empty(
				$uploadDir['error']
			)
		) {
			self::set_last_upload_error(
				(string) $uploadDir['error']
			);

			return '';
		}

		$tempDir =
			Plugin::temp_dir();

		if (
			! wp_mkdir_p(
				$tempDir
			) ||
			! is_dir( $tempDir ) ||
			! is_writable( $tempDir )
		) {
			self::set_last_upload_error(
				'The temporary upload directory could not be created or is not writable.'
			);

			return '';
		}

		if (
			! empty(
				$settings['randomize_temp_filenames']
			)
		) {
			$originalName =
				sanitize_file_name(
					(string) (
						$file['name'] ?? ''
					)
				);

			$extension =
				strtolower(
					(string) pathinfo(
						$originalName,
						PATHINFO_EXTENSION
					)
				);

			if (
				'' !== $extension &&
				isset(
					$allowedMimes[ $extension ]
				)
			) {
				$file['name'] =
					wp_generate_uuid4() .
					'.' .
					$extension;
			}
		}

		$tempUrl =
			Plugin::temp_url();

		$uploadDirFilter =
			static function (
				array $dirs
			) use (
				$tempDir,
				$tempUrl
			): array {
				$dirs['path'] =
					$tempDir;

				$dirs['url'] =
					$tempUrl;

				$dirs['subdir'] =
					'';

				return $dirs;
			};

		add_filter(
			'upload_dir',
			$uploadDirFilter
		);

		try {
			$uploaded =
				wp_handle_upload(
					$file,
					array(
						'test_form' =>
							false,
						'mimes'     =>
							$allowedMimes,
					)
				);
		} finally {
			remove_filter(
				'upload_dir',
				$uploadDirFilter
			);
		}

		if ( ! is_array( $uploaded ) ) {
			self::set_last_upload_error(
				'WordPress returned an invalid upload response.'
			);

			return '';
		}

		if (
			isset(
				$uploaded['error']
			)
		) {
			self::set_last_upload_error(
				(string) $uploaded['error']
			);

			return '';
		}

		if (
			empty(
				$uploaded['file']
			) ||
			! is_string(
				$uploaded['file']
			)
		) {
			self::set_last_upload_error(
				'WordPress did not return the uploaded file path.'
			);

			return '';
		}

		$destination =
			$uploaded['file'];

		if (
			! Plugin::is_managed_file_path(
				$destination,
				$tempDir
			)
		) {
			if (
				is_file(
					$destination
				)
			) {
				Plugin::delete_file_safely(
					$destination
				);
			}

			self::set_last_upload_error(
				'The uploaded file was written outside the managed temporary directory.'
			);

			return '';
		}

		return $destination;
	}

	private static function set_last_upload_error(
		string $message
	): void {
		self::$last_upload_error =
			sanitize_text_field(
				$message
			);

		if (
			defined( 'WP_DEBUG' ) &&
			WP_DEBUG
		) {
			error_log(
				'[Gif Maker Pro] Upload failed: ' .
					self::$last_upload_error
			);
		}
	}

	private static function upload_failure_message(): string {
		$message =
			I18n::t(
				'upload_temp_failed'
			);

		if (
			'' !==
				self::$last_upload_error &&
			current_user_can(
				'manage_options'
			)
		) {
			$message .=
				' ' .
				self::$last_upload_error;
		}

		return $message;
	}

	private static function php_upload_error_message(
		int $error
	): string {
		return match ( $error ) {
			UPLOAD_ERR_INI_SIZE =>
				'The file exceeds PHP upload_max_filesize (' .
				(string) ini_get(
					'upload_max_filesize'
				) .
				').',

			UPLOAD_ERR_FORM_SIZE =>
				'The file exceeds the upload size allowed by the form.',

			UPLOAD_ERR_PARTIAL =>
				'The file was only partially uploaded.',

			UPLOAD_ERR_NO_FILE =>
				'No file was received by PHP.',

			UPLOAD_ERR_NO_TMP_DIR =>
				'The PHP temporary upload directory is missing.',

			UPLOAD_ERR_CANT_WRITE =>
				'PHP could not write the uploaded file to disk.',

			UPLOAD_ERR_EXTENSION =>
				'A PHP extension stopped the file upload.',

			default =>
				'PHP upload error code: ' .
				$error .
				'.',
		};
	}

	private static function validate_uploaded_image(
		array $file,
		array $settings,
		array $allowedMimes
	): array {
		$uploadError =
			(int) (
				$file['error'] ??
				UPLOAD_ERR_NO_FILE
			);

		if (
			UPLOAD_ERR_OK !==
			$uploadError
		) {
			self::set_last_upload_error(
				self::php_upload_error_message(
					$uploadError
				)
			);

			return array(
				'success'   => false,
				'error_key' =>
					'upload_temp_failed',
				'status'    => 422,
			);
		}

		$maxBytes =
			(int) $settings['max_file_size_mb'] *
			MB_IN_BYTES;

		if (
			(int) (
				$file['size'] ?? 0
			) >
			$maxBytes
		) {
			return array(
				'success'   => false,
				'error_key' =>
					'max_file_size_error',
				'status'    => 422,
			);
		}

		$originalName =
			sanitize_file_name(
				(string) (
					$file['name'] ?? ''
				)
			);

		$extension =
			strtolower(
				(string) pathinfo(
					$originalName,
					PATHINFO_EXTENSION
				)
			);

		if (
			'' === $originalName ||
			! isset(
				$allowedMimes[ $extension ]
			)
		) {
			return array(
				'success'   => false,
				'error_key' =>
					'allowed_types_error',
				'status'    => 422,
			);
		}

		$tempName = (string) (
			$file['tmp_name'] ?? ''
		);

		if (
			'' === $tempName ||
			! is_uploaded_file(
				$tempName
			)
		) {
			self::set_last_upload_error(
				'PHP did not provide a valid temporary uploaded file.'
			);

			return array(
				'success'   => false,
				'error_key' =>
					'upload_temp_failed',
				'status'    => 422,
			);
		}

		$imageValidation =
			self::validate_existing_image_file(
				$tempName,
				$settings
			);

		if (
			! $imageValidation['success']
		) {
			return $imageValidation;
		}

		return array(
			'success'       => true,
			'original_name' =>
				$originalName,
			'tmp_name'      =>
				$tempName,
			'width'         =>
				(int) $imageValidation['width'],
			'height'        =>
				(int) $imageValidation['height'],
			'pixels'        =>
				(int) $imageValidation['pixels'],
		);
	}

	private static function validate_existing_image_file(
		string $path,
		array $settings
	): array {
		$size = @getimagesize(
			$path
		);

		if (
			! is_array( $size ) ||
			empty( $size[0] ) ||
			empty( $size[1] )
		) {
			return array(
				'success'   => false,
				'error_key' =>
					'allowed_types_error',
				'status'    => 422,
			);
		}

		$width  = (int) $size[0];
		$height = (int) $size[1];

		$maxWidth = max(
			1,
			(int) (
				$settings['max_image_width'] ??
				Plugin::default_settings()['max_image_width']
			)
		);

		$maxHeight = max(
			1,
			(int) (
				$settings['max_image_height'] ??
				Plugin::default_settings()['max_image_height']
			)
		);

		if (
			$width > $maxWidth ||
			$height > $maxHeight
		) {
			return array(
				'success'   => false,
				'error_key' =>
					'image_dimensions_limit_error',
				'status'    => 422,
			);
		}

		return array(
			'success' => true,
			'width'   => $width,
			'height'  => $height,
			'pixels'  =>
				$width * $height,
		);
	}

	private static function total_pixels_limit_reached(
		int $totalPixels,
		array $settings
	): bool {
		$maxTotalPixels = max(
			1,
			(int) (
				$settings['max_total_pixels'] ??
				Plugin::default_settings()['max_total_pixels']
			)
		);

		return $totalPixels >
			$maxTotalPixels;
	}

	private static function normalize_interval(
		mixed $value,
		array $settings
	): ?int {
		$interval =
			(int) $value;

		$maxIntervalMs = max(
			100,
			(int) (
				$settings['max_interval_ms'] ??
				Plugin::default_settings()['max_interval_ms']
			)
		);

		if (
			$interval < 100 ||
			$interval >
				$maxIntervalMs
		) {
			return null;
		}

		return $interval;
	}

	private static function normalize_files_array(
		array $files
	): array {
		$normalized = array();

		if (
			! isset(
				$files['name'],
				$files['type'],
				$files['tmp_name'],
				$files['error'],
				$files['size']
			) ||
			! is_array(
				$files['name']
			)
		) {
			return $normalized;
		}

		$count = count(
			$files['name']
		);

		for (
			$i = 0;
			$i < $count;
			$i++
		) {
			$normalized[] = array(
				'name'     =>
					$files['name'][ $i ] ?? '',
				'type'     =>
					$files['type'][ $i ] ?? '',
				'tmp_name' =>
					$files['tmp_name'][ $i ] ?? '',
				'error'    =>
					$files['error'][ $i ] ??
					UPLOAD_ERR_NO_FILE,
				'size'     =>
					$files['size'][ $i ] ?? 0,
			);
		}

		return $normalized;
	}

	private static function cleanup_prepared(
		array $prepared
	): void {
		foreach (
			$prepared as $row
		) {
			$path = isset(
				$row['path']
			)
				? (string) $row['path']
				: '';

			if (
				'' !== $path &&
				Plugin::is_managed_file_path(
					$path,
					Plugin::temp_dir()
				)
			) {
				Plugin::delete_file_safely(
					$path
				);
			}
		}
	}

	private static function cleanup_uploaded_records(
		array $uploaded
	): void {
		foreach (
			$uploaded as $row
		) {
			$token =
				sanitize_file_name(
					(string) (
						$row['token'] ?? ''
					)
				);

			$path =
				trailingslashit(
					Plugin::temp_dir()
				) .
				$token;

			if (
				'' !== $token &&
				Plugin::is_managed_file_path(
					$path,
					Plugin::temp_dir()
				)
			) {
				Plugin::delete_file_safely(
					$path
				);
			}
		}
	}
}
