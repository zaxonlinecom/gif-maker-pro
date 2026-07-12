<?php
declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit();
}

global $wpdb;

wp_clear_scheduled_hook(
	'gmpro_cleanup_event'
);

$optionName =
	'gmpro_settings';

$dbVersionOption =
	'gmpro_db_version';

$totalCreatedOption =
	'gmpro_total_created_gifs';

$logsTable =
	$wpdb->prefix .
	'gmpro_logs';

$mediaTable =
	$wpdb->prefix .
	'gmpro_media';

$rateLimitsTable =
	$wpdb->prefix .
	'gmpro_rate_limits';

// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is controlled internally.
$wpdb->query(
	"DROP TABLE IF EXISTS {$logsTable}"
);

// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is controlled internally.
$wpdb->query(
	"DROP TABLE IF EXISTS {$mediaTable}"
);

// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is controlled internally.
$wpdb->query(
	"DROP TABLE IF EXISTS {$rateLimitsTable}"
);

delete_option( $optionName );
delete_option( $dbVersionOption );
delete_option( $totalCreatedOption );

$uploadDir = wp_upload_dir();

$baseDir =
	trailingslashit(
		$uploadDir['basedir']
	) .
	'gif-maker-pro';

if ( is_dir( $baseDir ) ) {
	$realBaseDir =
		realpath( $baseDir );

	if ( false !== $realBaseDir ) {
		$iterator =
			new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator(
					$realBaseDir,
					FilesystemIterator::SKIP_DOTS
				),
				RecursiveIteratorIterator::CHILD_FIRST
			);

		foreach ( $iterator as $item ) {
			$path =
				$item->getPathname();

			if ( $item->isDir() ) {
				rmdir( $path );
			} else {
				wp_delete_file( $path );
			}
		}

		rmdir( $realBaseDir );
	}
}
